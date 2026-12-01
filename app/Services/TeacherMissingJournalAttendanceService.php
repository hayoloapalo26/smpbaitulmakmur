<?php

namespace App\Services;

use App\Models\Institution;
use App\Models\QuranAchievement;
use App\Models\Schedule;
use App\Models\TeacherAttendance;
use App\Models\TeacherLeaveRequest;
use App\Models\TeachingJournal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class TeacherMissingJournalAttendanceService
{
    /**
     * Jam batas selesai KBM harian (WIB) sebelum jadwal hari ini yang belum diisi jurnalnya ditandai Alpha.
     */
    public const TODAY_CUTOFF_TIME = '15:30';

    /**
     * Jalankan sinkronisasi otomatis dengan cache throttle (agar ringan dipanggil dari dashboard/halaman Filament).
     */
    public static function syncIfNeeded(?int $institutionId = null, int $daysBack = 14): int
    {
        $instKey = $institutionId ?: 'all';
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $cacheKey = "missing_journal_alpa_sync_{$instKey}_{$today}";

        if (Cache::has($cacheKey)) {
            return 0;
        }

        Cache::put($cacheKey, true, now()->addMinutes(10));

        return static::syncRecentRange($institutionId, $daysBack, true, false);
    }

    /**
     * Sinkronisasi rentang hari terakhir hingga hari ini (jika sudah melewati batas waktu selesai KBM).
     */
    public static function syncRecentRange(
        ?int $institutionId = null,
        int $daysBack = 14,
        bool $includeTodayAfterCutoff = true,
        bool $force = false
    ): int {
        $now = Carbon::now('Asia/Jakarta');
        $todayStr = $now->toDateString();

        $startDate = $now->copy()->subDays(max(0, $daysBack))->startOfDay();
        $endDate = $now->copy()->startOfDay();

        if (!$force && !$includeTodayAfterCutoff) {
            $endDate->subDay();
        }

        $totalSynced = 0;
        $cursor = $startDate->copy();

        while ($cursor->lessThanOrEqualTo($endDate)) {
            $dateStr = $cursor->toDateString();

            if ($dateStr === $todayStr && !$force) {
                if (!$includeTodayAfterCutoff || $now->format('H:i') < self::TODAY_CUTOFF_TIME) {
                    $cursor->addDay();
                    continue;
                }
            }

            $result = static::syncDate($dateStr, $institutionId, $force);
            $totalSynced += $result['synced'] ?? 0;
            $cursor->addDay();
        }

        return $totalSynced;
    }

    /**
     * Sinkronisasi satu tanggal tertentu: setiap jadwal mengajar guru yang tidak memiliki
     * Jurnal Mengajar (atau Penilaian Al-Qur'an untuk guru Qur'an) dan tidak sedang izin/sakit/dinas luar
     * otomatis dicatat ke TeacherAttendance dengan status 'alpa'.
     *
     * @return array{synced: int, skipped_reason: ?string}
     */
    public static function syncDate(string $date, ?int $institutionId = null, bool $force = false): array
    {
        if (!Schema::hasTable('schedules') || !Schema::hasTable('teacher_attendances') || !Schema::hasTable('teaching_journals')) {
            return ['synced' => 0, 'skipped_reason' => 'tables_missing'];
        }

        $now = Carbon::now('Asia/Jakarta');
        $todayStr = $now->toDateString();
        $targetDate = Carbon::parse($date, 'Asia/Jakarta')->startOfDay();
        $dateStr = $targetDate->toDateString();

        // Jangan pernah menandai alpha untuk tanggal masa depan
        if ($dateStr > $todayStr) {
            return ['synced' => 0, 'skipped_reason' => 'future_date'];
        }

        // Jika tanggal hari ini dan belum melewati jam pulang sekolah (15:30 WIB) tanpa paksaan manual, tunda dulu
        if ($dateStr === $todayStr && !$force && $now->format('H:i') < self::TODAY_CUTOFF_TIME) {
            return ['synced' => 0, 'skipped_reason' => 'before_cutoff'];
        }

        $institutionIds = [];
        if ($institutionId && $institutionId !== 1) {
            $institutionIds = [$institutionId];
        } else {
            $institutionIds = Schedule::withoutGlobalScopes()
                ->whereNotNull('institution_id')
                ->where('institution_id', '!=', 1)
                ->distinct()
                ->pluck('institution_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if (empty($institutionIds)) {
                $fallbackInst = Institution::getActiveInstitutionId();
                $institutionIds = [$fallbackInst !== 1 ? $fallbackInst : 2];
            }
        }

        $hariName = Schedule::getIndonesianDayName($targetDate);
        $totalSynced = 0;

        foreach ($institutionIds as $instId) {
            // Pengaman hari libur / tanggal merah / masa sebelum KBM aktif:
            // Jika tidak dijalankan secara paksa (--force), hanya proses tanggal di mana sekolah terbukti
            // menjalankan aktivitas KBM (ada minimal 1 Jurnal Mengajar atau Penilaian Al-Qur'an di lembaga tsb).
            if (!$force) {
                $hasSchoolJournalActivity = TeachingJournal::withoutGlobalScopes()
                    ->where('institution_id', $instId)
                    ->whereDate('tanggal', $dateStr)
                    ->exists();

                $hasSchoolQuranActivity = Schema::hasTable('quran_achievements') && QuranAchievement::withoutGlobalScopes()
                    ->where('institution_id', $instId)
                    ->whereDate('tanggal', $dateStr)
                    ->exists();

                if (!$hasSchoolJournalActivity && !$hasSchoolQuranActivity) {
                    continue;
                }
            }

            $validTeacherIds = User::getTeachersQuery($instId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($validTeacherIds)) {
                continue;
            }

            $schedules = Schedule::withoutGlobalScopes()
                ->where('institution_id', $instId)
                ->where('hari', $hariName)
                ->whereIn('teacher_id', $validTeacherIds)
                ->with(['teacher.roles', 'subject', 'classroom'])
                ->get();

            if ($schedules->isEmpty()) {
                continue;
            }

            // Preload data harian agar minim query
            $journalsOnDate = TeachingJournal::withoutGlobalScopes()
                ->whereDate('tanggal', $dateStr)
                ->whereIn('teacher_id', $validTeacherIds)
                ->get(['id', 'teacher_id', 'schedule_id', 'jam_ke', 'classroom_id', 'subject_id']);

            $existingAttendances = TeacherAttendance::withoutGlobalScopes()
                ->whereDate('tanggal', $dateStr)
                ->whereIn('teacher_id', $validTeacherIds)
                ->get();

            $quranTeachersToday = Schema::hasTable('quran_achievements')
                ? QuranAchievement::withoutGlobalScopes()
                    ->whereDate('tanggal', $dateStr)
                    ->whereIn('teacher_id', $validTeacherIds)
                    ->distinct()
                    ->pluck('teacher_id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            foreach ($schedules as $schedule) {
                $teacher = $schedule->teacher;
                $teacherId = (int) $schedule->teacher_id;
                if (!$teacher) {
                    continue;
                }

                // Jangan menandai Alpha pada tanggal sebelum jadwal ini dibuat di sistem
                if ($schedule->created_at) {
                    $schedCreatedDate = $schedule->created_at->copy()->timezone('Asia/Jakarta')->toDateString();
                    if ($dateStr < $schedCreatedDate) {
                        continue;
                    }
                }

                // 1. Cek apakah guru sudah menginput Jurnal Mengajar pada jadwal/jam ini
                $hasJournal = $journalsOnDate->contains(function ($j) use ($teacherId, $schedule) {
                    if ((int) $j->teacher_id !== $teacherId) {
                        return false;
                    }
                    if (!empty($j->schedule_id) && (int) $j->schedule_id === (int) $schedule->id) {
                        return true;
                    }
                    if ($j->jam_ke !== null && (int) $j->jam_ke === (int) $schedule->jam_ke) {
                        return ((int) $j->classroom_id === (int) $schedule->classroom_id)
                            || ((int) $j->subject_id === (int) $schedule->subject_id);
                    }
                    return false;
                });

                if ($hasJournal) {
                    continue;
                }

                // 2. Cek apakah ini slot Guru Al-Qur'an / Jam Mengaji dan guru sudah menginput Penilaian & Capaian Al-Qur'an
                $subjectName = strtolower((string) ($schedule->subject?->name ?? ''));
                $isQuranSlot = in_array((int) $schedule->jam_ke, [-1, 0], true)
                    || str_contains($subjectName, 'qur')
                    || str_contains($subjectName, 'tahfidz')
                    || str_contains($subjectName, 'tahsin')
                    || str_contains($subjectName, 'yanbu')
                    || str_contains($subjectName, 'mengaji')
                    || $teacher->isPureQuranTeacher();

                if ($isQuranSlot && in_array($teacherId, $quranTeachersToday, true)) {
                    continue;
                }

                // 3. Cek perizinan resmi (Izin / Sakit / Dinas Luar) yang aktif untuk guru & jam ini
                $activeLeave = TeacherLeaveRequest::getActiveLeaveFor($teacherId, $dateStr, $schedule->jam_ke !== null ? (int) $schedule->jam_ke : null);
                if ($activeLeave) {
                    continue;
                }

                // 4. Cek apakah sudah ada presensi sah (masuk, hadir, izin, sakit, dinas_luar) pada slot jadwal ini
                $existingSlotAtt = $existingAttendances->first(function ($att) use ($teacherId, $schedule) {
                    if ((int) $att->teacher_id !== $teacherId) {
                        return false;
                    }
                    if (!empty($att->schedule_id) && (int) $att->schedule_id === (int) $schedule->id) {
                        return true;
                    }
                    if ($att->jam_ke !== null && (int) $att->jam_ke === (int) $schedule->jam_ke) {
                        return true;
                    }
                    return false;
                });

                if ($existingSlotAtt && in_array($existingSlotAtt->status, ['masuk', 'hadir', 'izin', 'sakit', 'dinas_luar'], true)) {
                    continue;
                }

                if ($existingSlotAtt && $existingSlotAtt->status === 'alpa') {
                    continue;
                }

                // 5. Catat Alpha otomatis karena guru tidak menginput Jurnal Mengajar pada jadwalnya
                $jamLabel = Schedule::getJamLabelWithTime($schedule->jam_ke);
                $mapelLabel = $schedule->subject?->name ?? 'Mata Pelajaran';
                $kelasLabel = $schedule->classroom?->name ?? 'Kelas';

                TeacherAttendance::withoutGlobalScopes()->updateOrCreate(
                    [
                        'teacher_id'  => $teacherId,
                        'tanggal'     => $dateStr,
                        'schedule_id' => $schedule->id,
                    ],
                    [
                        'institution_id' => $schedule->institution_id ?: $instId,
                        'classroom_id'   => $schedule->classroom_id,
                        'subject_id'     => $schedule->subject_id,
                        'jam_ke'         => $schedule->jam_ke,
                        'status'         => 'alpa',
                        'keterangan'     => "Alpha otomatis: Tidak menginput Jurnal Mengajar ({$mapelLabel} - {$kelasLabel}, {$jamLabel})",
                    ]
                );

                $totalSynced++;
            }
        }

        return ['synced' => $totalSynced, 'skipped_reason' => null];
    }
}
