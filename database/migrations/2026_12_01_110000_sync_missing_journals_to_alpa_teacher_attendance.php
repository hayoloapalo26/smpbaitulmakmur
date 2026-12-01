<?php

use App\Services\TeacherMissingJournalAttendanceService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Sinkronisasi otomatis jadwal mengajar 14 hari terakhir yang aktif KBM tetapi belum diisi Jurnal Mengajarnya menjadi Alpa.
     */
    public function up(): void
    {
        TeacherMissingJournalAttendanceService::syncRecentRange(null, 14, true, false);
    }

    public function down(): void
    {
        // Tidak menghapus presensi alpa historis agar integritas rekap tetap terjaga
    }
};
