<?php

namespace App\Services;

use App\Models\User;
use App\Models\Schedule;
use App\Models\TeachingJournal;
use App\Models\TeacherLeaveRequest;
use App\Models\TeacherAttendance;
use App\Models\EmptyClassLog;
use App\Models\StudentViolationLog;
use App\Models\StudentAchievement;
use App\Models\TeacherSupervision;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SchoolNotificationService
{
    /**
     * Dapatkan daftar Kepala Sekolah dan Superadmin untuk suatu institusi
     */
    public static function getKsUsers(?int $institutionId = 2)
    {
        $instId = $institutionId ?? 2;

        return User::withoutGlobalScopes()
            ->where(function ($q) use ($instId) {
                $q->where(function ($sub) use ($instId) {
                    $sub->whereHas('roles', fn ($r) => $r->where('name', 'kepala_sekolah'))
                        ->where(function ($i) use ($instId) {
                            $i->where('institution_id', $instId)
                              ->orWhereNull('institution_id');
                        });
                })
                ->orWhereHas('roles', fn ($r) => $r->where('name', 'superadmin'));
            })
            ->get();
    }

    /**
     * Dapatkan daftar Waka Kurikulum dan Superadmin
     */
    public static function getWakaKurikulumUsers(?int $institutionId = 2)
    {
        $instId = $institutionId ?? 2;

        return User::withoutGlobalScopes()
            ->where(function ($q) use ($instId) {
                $q->where(function ($sub) use ($instId) {
                    $sub->whereHas('roles', fn ($r) => $r->where('name', 'waka_kurikulum'))
                        ->where(function ($i) use ($instId) {
                            $i->where('institution_id', $instId)
                              ->orWhereNull('institution_id');
                        });
                })
                ->orWhereHas('roles', fn ($r) => $r->where('name', 'superadmin'));
            })
            ->get();
    }

    /**
     * Dapatkan daftar Waka Kesiswaan dan Superadmin
     */
    public static function getWakaKesiswaanUsers(?int $institutionId = 2)
    {
        $instId = $institutionId ?? 2;

        return User::withoutGlobalScopes()
            ->where(function ($q) use ($instId) {
                $q->where(function ($sub) use ($instId) {
                    $sub->whereHas('roles', fn ($r) => $r->where('name', 'waka_kesiswaan'))
                        ->where(function ($i) use ($instId) {
                            $i->where('institution_id', $instId)
                              ->orWhereNull('institution_id');
                        });
                })
                ->orWhereHas('roles', fn ($r) => $r->where('name', 'superadmin'));
            })
            ->get();
    }

    /**
     * Kirim notifikasi database jika belum dikirimkan pada hari yang sama (Deduplikasi Cerdas)
     */
    public static function sendNotificationIfNotExists(
        User $user,
        string $key,
        string $title,
        string $body,
        string $color = 'info',
        string $icon = 'heroicon-o-bell',
        ?string $actionLabel = null,
        ?string $actionUrl = null
    ): void {
        try {
            $today = Carbon::today()->toDateString();

            // Cek apakah notifikasi dengan key ini sudah pernah dibuat untuk user pada hari ini
            $exists = $user->notifications()
                ->whereDate('created_at', $today)
                ->where(function ($q) use ($key, $title) {
                    $q->where('data', 'like', '%"notification_key":"' . $key . '"%')
                      ->orWhere('data', 'like', '%"title":"' . addslashes($title) . '"%');
                })
                ->exists();

            if ($exists) {
                return;
            }

            $notification = Notification::make()
                ->title($title)
                ->body($body)
                ->icon($icon)
                ->viewData(['notification_key' => $key]);

            if ($color === 'danger') {
                $notification->danger();
            } elseif ($color === 'warning') {
                $notification->warning();
            } elseif ($color === 'success') {
                $notification->success();
            } else {
                $notification->info();
            }

            if ($actionLabel && $actionUrl) {
                $notification->actions([
                    Action::make('view')
                        ->label($actionLabel)
                        ->url($actionUrl)
                        ->button()
                        ->markAsRead(),
                ]);
            }

            $notification->sendToDatabase($user, isEventDispatched: true);
        } catch (\Throwable $e) {
            Log::warning("Gagal mengirim notifikasi database: {$e->getMessage()}");
        }
    }

    /**
     * Jalankan pengecekan operasional harian dan kirimkan pengingat ke KS dan Guru
     */
    public static function checkAndSendDailyReminders(?int $institutionId = 2, ?User $currentUser = null): void
    {
        $instId = $institutionId ?? 2;
        $today = Carbon::today()->toDateString();
        $hariName = Schedule::getIndonesianDayName($today);

        // Throttling pengecekan per-user agar tidak membebani server saat navigasi cepat (5 menit)
        $userId = $currentUser?->id ?? 'system';
        $cacheKey = "school_daily_reminders_checked_{$instId}_{$userId}_{$today}";
        if (Cache::has($cacheKey)) {
            return;
        }
        Cache::put($cacheKey, true, now()->addMinutes(5));

        // Sinkronisasi otomatis jadwal mengajar yang tidak memiliki Jurnal Mengajar (menjadi Alpha setelah batas waktu)
        \App\Services\TeacherMissingJournalAttendanceService::syncIfNeeded($instId);

        $ksUsers = static::getKsUsers($instId);
        $wakakurUsers = static::getWakaKurikulumUsers($instId);

        // =========================================================================
        // 1. PENGINGAT JURNAL MENGAJAR (GURU BELUM INPUT JURNAL HARI INI)
        // =========================================================================
        // Ambil seluruh jadwal pada hari ini
        $schedulesToday = Schedule::withoutGlobalScopes()
            ->where('institution_id', $instId)
            ->where('hari', $hariName)
            ->whereNotNull('teacher_id')
            ->with(['teacher', 'subject', 'classroom'])
            ->get();

        if ($schedulesToday->isNotEmpty()) {
            $groupedByTeacher = $schedulesToday->groupBy('teacher_id');
            $missingTeachers = [];

            foreach ($groupedByTeacher as $teacherId => $teacherSchedules) {
                $teacher = $teacherSchedules->first()?->teacher;
                if (!$teacher) {
                    continue;
                }

                // Abaikan jika akun sistem/piket atau guru SD
                $nameLower = strtolower($teacher->name);
                if (str_contains($nameLower, 'piket') || str_contains($nameLower, 'sd islam') || str_contains($nameLower, 'sd baitul')) {
                    continue;
                }

                // Cek apakah guru sedang izin yang telah di-ACC pada hari ini
                $isOnLeave = TeacherLeaveRequest::withoutGlobalScopes()
                    ->where('teacher_id', $teacherId)
                    ->whereIn('status', ['disetujui', 'disetujui_kepsek', 'disetujui_wakakur'])
                    ->whereDate('tanggal_mulai', '<=', $today)
                    ->whereDate('tanggal_selesai', '>=', $today)
                    ->exists();

                if ($isOnLeave) {
                    continue;
                }

                // Cek apakah guru sudah menginput jurnal mengajar pada hari ini
                $hasJournal = TeachingJournal::withoutGlobalScopes()
                    ->where('teacher_id', $teacherId)
                    ->whereDate('tanggal', $today)
                    ->exists();

                // Khusus Guru Al-Qur'an: dianggap sudah melaporkan pengajaran apabila telah menginput Penilaian & Capaian Al-Qur'an
                if (!$hasJournal && $teacher->isQuranTeacher()) {
                    $hasJournal = \App\Models\QuranAchievement::withoutGlobalScopes()
                        ->where('teacher_id', $teacherId)
                        ->whereDate('tanggal', $today)
                        ->exists();
                }

                if (!$hasJournal) {
                    $missingTeachers[$teacherId] = $teacher;

                    // Kirim notifikasi pengingat langsung ke guru yang bersangkutan
                    $isPureQuran = $teacher->isPureQuranTeacher();
                    static::sendNotificationIfNotExists(
                        $teacher,
                        "missing_journal_reminder_{$teacherId}_{$today}",
                        $isPureQuran ? '⚠️ Pengingat: Penilaian Al-Qur\'an Belum Diisi' : '⚠️ Pengingat: Jurnal Mengajar Belum Diisi',
                        $isPureQuran
                            ? "Bpk/Ibu {$teacher->name}, Anda belum menginput Penilaian & Capaian Al-Qur'an hari ini ({$hariName}) yang menjadi bukti presensi kehadiran Anda. Mohon segera melengkapi."
                            : "Bpk/Ibu {$teacher->name}, Anda memiliki jadwal mengajar hari ini ({$hariName}) namun belum menginput Jurnal Mengajar. Mohon segera melengkapi.",
                        'warning',
                        'heroicon-o-book-open',
                        $isPureQuran ? 'Input Penilaian Al-Qur\'an' : 'Isi Jurnal Sekarang',
                        $isPureQuran ? url('/staff/quran-achievements') : url('/staff/teaching-journals/create')
                    );
                }
            }

            // Jika terdapat guru yang belum mengisi jurnal, kirim notifikasi rekapitulasi ke Kepala Sekolah & Wakakur
            if (!empty($missingTeachers)) {
                $count = count($missingTeachers);
                $names = array_map(fn($t) => $t->name, array_values($missingTeachers));
                $nameSnippet = implode(', ', array_slice($names, 0, 4));
                if ($count > 4) {
                    $nameSnippet .= ' dan ' . ($count - 4) . ' lainnya';
                }

                $title = "⚠️ Monitoring KS: {$count} Guru Belum Input Jurnal Hari Ini";
                $body = "Perhatian Kepala Sekolah: Terdapat {$count} guru yang terjadwal mengajar hari ini ({$hariName}) namun belum menginput Jurnal Mengajar: {$nameSnippet}. Harap lakukan monitoring/pembinaan.";

                $managementRecipients = $ksUsers->merge($wakakurUsers)->unique('id');
                foreach ($managementRecipients as $leader) {
                    static::sendNotificationIfNotExists(
                        $leader,
                        "ks_missing_journals_{$today}",
                        $title,
                        $body,
                        'warning',
                        'heroicon-o-exclamation-triangle',
                        'Lihat Jurnal Guru',
                        url('/staff/teaching-journals')
                    );
                }
            }
        }

        // =========================================================================
        // 2. PENGAJUAN IZIN / CUTI GURU MENUNGGU PERSETUJUAN KEPALA SEKOLAH
        // =========================================================================
        $pendingLeaves = TeacherLeaveRequest::withoutGlobalScopes()
            ->where('institution_id', $instId)
            ->where('status', 'diajukan')
            ->with('teacher')
            ->get();

        if ($pendingLeaves->isNotEmpty()) {
            $count = $pendingLeaves->count();
            $teacherNames = $pendingLeaves->pluck('teacher.name')->filter()->unique()->values()->toArray();
            $snippet = implode(', ', array_slice($teacherNames, 0, 4));
            if (count($teacherNames) > 4) {
                $snippet .= ' dan ' . (count($teacherNames) - 4) . ' lainnya';
            }

            $title = "📝 {$count} Pengajuan Cuti/Izin Menunggu Persetujuan KS";
            $body = "Terdapat pengajuan perizinan dari {$snippet} yang memerlukan verifikasi dan persetujuan Kepala Sekolah.";

            $managementRecipients = $ksUsers->merge($wakakurUsers)->unique('id');
            foreach ($managementRecipients as $leader) {
                static::sendNotificationIfNotExists(
                    $leader,
                    "ks_pending_leaves_{$today}_{$count}",
                    $title,
                    $body,
                    'info',
                    'heroicon-o-document-text',
                    'Tinjau Perizinan',
                    url('/staff/teacher-leave-requests')
                );
            }
        }

        // =========================================================================
        // 3. REKAPITULASI KETIDAKHADIRAN GURU HARI INI
        // =========================================================================
        $absences = TeacherAttendance::withoutGlobalScopes()
            ->where('institution_id', $instId)
            ->whereDate('tanggal', $today)
            ->whereIn('status', ['sakit', 'izin', 'alpa', 'dinas_luar'])
            ->with('teacher')
            ->get()
            ->groupBy('teacher_id');

        if ($absences->isNotEmpty()) {
            $count = $absences->count();
            $details = [];
            foreach ($absences as $tAttendances) {
                $att = $tAttendances->first();
                $tName = $att->teacher?->name;
                if ($tName) {
                    $details[] = "{$tName} (" . strtoupper($att->status) . ")";
                }
            }

            if (!empty($details)) {
                $snippet = implode(', ', array_slice($details, 0, 4));
                if (count($details) > 4) {
                    $snippet .= ' dan ' . (count($details) - 4) . ' lainnya';
                }

                $title = "📋 Rekap Kehadiran: {$count} Guru Tidak Hadir Hari Ini";
                $body = "Monitoring KS: {$snippet}. Harap pastikan koordinasi penugasan kelas pengganti (inval) berjalan lancar.";

                foreach ($ksUsers as $ks) {
                    static::sendNotificationIfNotExists(
                        $ks,
                        "ks_absent_teachers_{$today}_{$count}",
                        $title,
                        $body,
                        'warning',
                        'heroicon-o-user-group',
                        'Cek Presensi Guru',
                        url('/staff/teacher-attendances')
                    );
                }
            }
        }

        // =========================================================================
        // 4. LAPORAN KELAS KOSONG HARI INI
        // =========================================================================
        $emptyClasses = EmptyClassLog::withoutGlobalScopes()
            ->where('institution_id', $instId)
            ->whereDate('created_at', $today)
            ->count();

        if ($emptyClasses > 0) {
            $title = "🚨 {$emptyClasses} Laporan Kelas Kosong Terdeteksi Hari Ini";
            $body = "Perhatian Kepala Sekolah: Terdapat {$emptyClasses} laporan kelas kosong hari ini. Segera koordinasikan dengan Guru Piket/Wakakur.";

            $recipients = $ksUsers->merge($wakakurUsers)->unique('id');
            foreach ($recipients as $leader) {
                static::sendNotificationIfNotExists(
                    $leader,
                    "ks_empty_classes_{$today}_{$emptyClasses}",
                    $title,
                    $body,
                    'danger',
                    'heroicon-o-exclamation-circle',
                    'Tinjau Laporan Piket',
                    url('/staff/empty-class-logs')
                );
            }
        }
    }

    // =========================================================================
    // EVENT-DRIVEN NOTIFICATIONS (REAL-TIME SAAT ADA DATA BARU)
    // =========================================================================

    /**
     * Notifikasi saat ada pengajuan izin/cuti baru dari guru
     */
    public static function notifyNewLeaveRequest(TeacherLeaveRequest $leave): void
    {
        $teacherName = $leave->teacher?->name ?? 'Guru';
        $tglMulai = $leave->tanggal_mulai ? Carbon::parse($leave->tanggal_mulai)->translatedFormat('d M Y') : '-';
        $kategori = ucfirst(str_replace('_', ' ', $leave->kategori_izin ?? 'Izin'));
        $alasan = $leave->alasan ? " ({$leave->alasan})" : '';

        $title = "📝 Pengajuan Izin Baru: {$teacherName}";
        $body = "Bpk/Ibu {$teacherName} telah mengajukan {$kategori}{$alasan} untuk tanggal {$tglMulai}. Memerlukan persetujuan Kepala Sekolah.";

        $recipients = static::getKsUsers($leave->institution_id ?: 2)
            ->merge(static::getWakaKurikulumUsers($leave->institution_id ?: 2))
            ->unique('id');

        foreach ($recipients as $recipient) {
            try {
                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->info()
                    ->icon('heroicon-o-document-text')
                    ->actions([
                        Action::make('view')
                            ->label('Tinjau Pengajuan')
                            ->url(url('/staff/teacher-leave-requests'))
                            ->button()
                            ->markAsRead(),
                    ])
                    ->sendToDatabase($recipient, isEventDispatched: true);
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim notif pengajuan izin: {$e->getMessage()}");
            }
        }
    }

    /**
     * Notifikasi ke guru saat status izinnya disetujui atau ditolak
     */
    public static function notifyLeaveRequestStatus(TeacherLeaveRequest $leave): void
    {
        $teacher = $leave->teacher;
        if (!$teacher) return;

        $isApproved = $leave->isApproved();
        $isRejected = $leave->status === 'ditolak';
        if (!$isApproved && !$isRejected) return;

        $tglMulai = $leave->tanggal_mulai ? Carbon::parse($leave->tanggal_mulai)->translatedFormat('d M Y') : '-';
        $title = $isApproved ? '✅ Pengajuan Izin Disetujui' : '❌ Pengajuan Izin Ditolak';
        $body = $isApproved
            ? "Pengajuan izin Anda untuk tanggal {$tglMulai} telah disetujui oleh Kepala Sekolah/Wakakur."
            : "Pengajuan izin Anda untuk tanggal {$tglMulai} tidak disetujui. Silakan hubungi bagian kurikulum.";

        try {
            $notif = Notification::make()
                ->title($title)
                ->body($body)
                ->icon($isApproved ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle');

            if ($isApproved) {
                $notif->success();
            } else {
                $notif->danger();
            }

            $notif->sendToDatabase($teacher, isEventDispatched: true);
        } catch (\Throwable $e) {
            Log::warning("Gagal kirim status izin ke guru: {$e->getMessage()}");
        }
    }

    /**
     * Notifikasi saat guru berhasil menginput jurnal mengajar baru
     */
    public static function notifyNewTeachingJournal(TeachingJournal $journal): void
    {
        $teacherName = $journal->teacher?->name ?? 'Guru';
        $mapelName = $journal->subject?->name ?? 'Mata Pelajaran';
        $className = $journal->classroom?->name ?? 'Kelas';
        $jamKe = $journal->jam_ke ? " (Jam Ke-{$journal->jam_ke})" : '';

        $title = "📖 Jurnal Mengajar Masuk: {$teacherName}";
        $body = "Bpk/Ibu {$teacherName} telah menginput jurnal mengajar {$mapelName} di {$className}{$jamKe}. Menunggu peninjauan Kepala Sekolah.";

        $recipients = static::getKsUsers($journal->institution_id ?: 2);
        foreach ($recipients as $recipient) {
            try {
                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->success()
                    ->icon('heroicon-o-book-open')
                    ->actions([
                        Action::make('view')
                            ->label('Periksa Jurnal')
                            ->url(url('/staff/teaching-journals'))
                            ->button()
                            ->markAsRead(),
                    ])
                    ->sendToDatabase($recipient, isEventDispatched: true);
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim notif jurnal baru: {$e->getMessage()}");
            }
        }
    }

    /**
     * Notifikasi saat ada laporan kelas kosong dari guru piket
     */
    public static function notifyNewEmptyClass(EmptyClassLog $emptyClass): void
    {
        $className = $emptyClass->classroom?->name ?? 'Kelas';
        $jamKe = $emptyClass->jam_ke ? "Jam Ke-{$emptyClass->jam_ke}" : 'Jam Pelajaran';
        $teacherName = $emptyClass->teacherAbsenceReport?->teacher?->name ?? 'Guru Terkait';

        $title = "🚨 Laporan Kelas Kosong: {$className}";
        $body = "{$className} pada {$jamKe} dilaporkan kosong ({$teacherName}). Mohon segera koordinasikan guru piket/inval.";

        $recipients = static::getKsUsers($emptyClass->institution_id ?: 2)
            ->merge(static::getWakaKurikulumUsers($emptyClass->institution_id ?: 2))
            ->unique('id');

        foreach ($recipients as $recipient) {
            try {
                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->danger()
                    ->icon('heroicon-o-exclamation-circle')
                    ->actions([
                        Action::make('view')
                            ->label('Cek Laporan')
                            ->url(url('/staff/empty-class-logs'))
                            ->button()
                            ->markAsRead(),
                    ])
                    ->sendToDatabase($recipient, isEventDispatched: true);
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim notif kelas kosong: {$e->getMessage()}");
            }
        }
    }

    /**
     * Notifikasi saat ada pelanggaran siswa baru
     */
    public static function notifyNewViolation(StudentViolationLog $violation): void
    {
        $studentName = $violation->student?->name ?? 'Siswa';
        $className = $violation->student?->classroom?->name ?? '';
        $classText = $className ? " ({$className})" : '';
        $bentuk = $violation->bentuk_pelanggaran ?? 'Pelanggaran Disiplin';
        $poin = abs((int) $violation->poin);

        $title = "⚠️ Catatan Pelanggaran: {$studentName}{$classText}";
        $body = "Siswa {$studentName}{$classText} tercatat melakukan pelanggaran: {$bentuk} (-{$poin} poin).";

        $recipients = static::getKsUsers($violation->institution_id ?: 2)
            ->merge(static::getWakaKesiswaanUsers($violation->institution_id ?: 2))
            ->unique('id');

        foreach ($recipients as $recipient) {
            try {
                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->warning()
                    ->icon('heroicon-o-shield-exclamation')
                    ->actions([
                        Action::make('view')
                            ->label('Detail Kasus')
                            ->url(url('/staff/student-cases'))
                            ->button()
                            ->markAsRead(),
                    ])
                    ->sendToDatabase($recipient, isEventDispatched: true);
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim notif pelanggaran siswa: {$e->getMessage()}");
            }
        }
    }

    /**
     * Notifikasi saat ada prestasi siswa baru
     */
    public static function notifyNewAchievement(StudentAchievement $achievement): void
    {
        $studentName = $achievement->student?->name ?? 'Siswa';
        $className = $achievement->student?->classroom?->name ?? '';
        $classText = $className ? " ({$className})" : '';
        $judul = $achievement->nama_prestasi ?? 'Prestasi';
        $tingkat = $achievement->tingkat ? " tingkat " . ucfirst($achievement->tingkat) : '';

        $title = "🏆 Prestasi Siswa Baru: {$studentName}";
        $body = "Alhamdulillah! {$studentName}{$classText} berhasil meraih prestasi: {$judul}{$tingkat}.";

        $recipients = static::getKsUsers($achievement->institution_id ?: 2)
            ->merge(static::getWakaKesiswaanUsers($achievement->institution_id ?: 2))
            ->unique('id');

        foreach ($recipients as $recipient) {
            try {
                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->success()
                    ->icon('heroicon-o-trophy')
                    ->actions([
                        Action::make('view')
                            ->label('Lihat Prestasi')
                            ->url(url('/staff/student-achievements'))
                            ->button()
                            ->markAsRead(),
                    ])
                    ->sendToDatabase($recipient, isEventDispatched: true);
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim notif prestasi siswa: {$e->getMessage()}");
            }
        }
    }
}
