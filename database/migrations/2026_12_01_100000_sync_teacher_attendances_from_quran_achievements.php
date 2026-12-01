<?php

use App\Models\QuranAchievement;
use App\Models\TeacherAttendance;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sinkronkan data Penilaian & Capaian Al-Qur'an yang sudah ada menjadi presensi kehadiran Guru Al-Qur'an.
     */
    public function up(): void
    {
        if (!Schema::hasTable('quran_achievements') || !Schema::hasTable('teacher_attendances')) {
            return;
        }

        $rows = DB::table('quran_achievements')
            ->selectRaw('teacher_id, DATE(tanggal) as tgl, MAX(institution_id) as inst_id')
            ->whereNotNull('teacher_id')
            ->whereNotNull('tanggal')
            ->groupBy('teacher_id', DB::raw('DATE(tanggal)'))
            ->get();

        foreach ($rows as $row) {
            // Jangan menimpa izin/sakit resmi yang sudah memiliki surat izin pada tanggal lampau
            $hasApprovedLeave = TeacherAttendance::withoutGlobalScopes()
                ->where('teacher_id', $row->teacher_id)
                ->whereDate('tanggal', $row->tgl)
                ->whereIn('status', ['izin', 'sakit'])
                ->whereNotNull('teacher_leave_request_id')
                ->exists();

            if ($hasApprovedLeave) {
                continue;
            }

            QuranAchievement::syncTeacherAttendanceFor(
                (int) $row->teacher_id,
                $row->tgl,
                $row->inst_id ? (int) $row->inst_id : null
            );
        }
    }

    public function down(): void
    {
        // Tidak menghapus presensi agar integritas data kehadiran guru tetap terjaga
    }
};
