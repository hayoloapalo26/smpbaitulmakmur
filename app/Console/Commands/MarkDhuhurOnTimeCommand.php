<?php

namespace App\Console\Commands;

use App\Models\DailyAttendance;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkDhuhurOnTimeCommand extends Command
{
    protected $signature = 'attendance:dhuhur-on-time {date=2026-12-07 : Tanggal dalam format YYYY-MM-DD}';

    protected $description = 'Ubah status terlambat absensi Sholat Dhuhur / Keputrian menjadi Tepat Waktu untuk tanggal kegiatan khusus';

    public function handle(): int
    {
        $date = Carbon::parse($this->argument('date'))->toDateString();

        $records = DailyAttendance::withoutGlobalScopes()
            ->whereDate('tanggal', $date)
            ->whereIn('tipe_absen', ['sholat_dhuhur', 'keputrian'])
            ->where('status', 'hadir')
            ->get();

        $updated = 0;
        foreach ($records as $record) {
            $ket = (string) ($record->keterangan ?? '');
            $newKet = $ket;
            if ($ket === '' || stripos($ket, 'Terlambat') !== false) {
                $jam = $record->waktu_kedatangan ? Carbon::parse($record->waktu_kedatangan)->format('H:i') : null;
                $label = $record->tipe_absen === 'keputrian' ? 'Keputrian' : 'Sholat Dhuhur';
                $newKet = $jam
                    ? "{$label} - Tepat Waktu ({$jam}) [Penyesuaian Kegiatan]"
                    : "{$label} - Tepat Waktu [Penyesuaian Kegiatan]";
            }

            $record->is_late = false;
            $record->late_penalty_points = 0;
            $record->late_approval_status = null;
            $record->keterangan = $newKet;
            $record->save();

            $updated++;
        }

        $this->info("Berhasil memperbarui {$updated} data absensi Sholat Dhuhur tanggal {$date} menjadi Tepat Waktu.");

        return self::SUCCESS;
    }
}
