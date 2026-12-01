<?php

namespace App\Console\Commands;

use App\Services\TeacherMissingJournalAttendanceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncMissingJournalAlpaCommand extends Command
{
    protected $signature = 'app:sync-missing-journal-alpa
                            {--date= : Sinkronkan tanggal spesifik (YYYY-MM-DD)}
                            {--start= : Tanggal mulai rentang sinkronisasi (YYYY-MM-DD)}
                            {--end= : Tanggal akhir rentang sinkronisasi (YYYY-MM-DD)}
                            {--institution= : ID lembaga spesifik}
                            {--force : Paksa sinkronisasi termasuk tanggal hari ini sebelum 15:30 atau hari tanpa jurnal lain}';

    protected $description = 'Tandai kehadiran guru menjadi Alpha secara otomatis apabila tidak menginput Jurnal Mengajar sesuai jadwal';

    public function handle(): int
    {
        $institutionId = $this->option('institution') ? (int) $this->option('institution') : null;
        $force = (bool) $this->option('force');

        if ($this->option('date')) {
            $date = Carbon::parse($this->option('date'), 'Asia/Jakarta')->toDateString();
            $res = TeacherMissingJournalAttendanceService::syncDate($date, $institutionId, $force);

            if ($res['skipped_reason']) {
                $this->warn("Tanggal {$date} dilewati ({$res['skipped_reason']}).");
            } else {
                $this->info("Sinkronisasi Alpha tanggal {$date} selesai: {$res['synced']} jadwal tanpa jurnal ditandai Alpha.");
            }

            return self::SUCCESS;
        }

        if ($this->option('start') || $this->option('end')) {
            $start = Carbon::parse($this->option('start') ?: Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString(), 'Asia/Jakarta');
            $end = Carbon::parse($this->option('end') ?: Carbon::now('Asia/Jakarta')->toDateString(), 'Asia/Jakarta');

            $total = 0;
            $cursor = $start->copy();
            while ($cursor->lessThanOrEqualTo($end)) {
                $res = TeacherMissingJournalAttendanceService::syncDate($cursor->toDateString(), $institutionId, $force);
                $total += $res['synced'];
                $cursor->addDay();
            }

            $this->info("Sinkronisasi rentang {$start->toDateString()} s/d {$end->toDateString()} selesai: {$total} jadwal ditandai Alpha.");
            return self::SUCCESS;
        }

        $total = TeacherMissingJournalAttendanceService::syncRecentRange($institutionId, 14, true, $force);
        $this->info("Sinkronisasi Alpha otomatis selesai: {$total} jadwal guru tanpa jurnal ditandai Alpha.");

        return self::SUCCESS;
    }
}
