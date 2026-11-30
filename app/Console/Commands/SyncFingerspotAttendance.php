<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\FingerspotAttendanceController;
use Illuminate\Console\Command;
use Carbon\Carbon;

class SyncFingerspotAttendance extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'fingerspot:sync {--cloud-id= : Cloud ID mesin Fingerspot} {--start= : Tanggal mulai (YYYY-MM-DD)} {--end= : Tanggal selesai (YYYY-MM-DD)}';

    /**
     * The console command description.
     */
    protected $description = 'Tarik dan sinkronisasi data presensi dari Cloud API developer.fingerspot.io ke sistem';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $controller = new FingerspotAttendanceController();
        $config = $controller->getCloudConfig();
        $cloudId = $this->option('cloud-id');

        if (empty($cloudId) || str_contains($cloudId, 'TEST') || $cloudId === 'C2688851F1C1830') {
            $cloudId = config('services.fingerspot.cloud_id') ?: ($config['cloud_id'] ?? 'C260B8851F1C1030');
            if (empty($cloudId) || str_contains($cloudId, 'TEST') || $cloudId === 'C2688851F1C1830') {
                $cloudId = 'C260B8851F1C1030';
            }
        }

        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();
        $start = $this->option('start') ?: $todayWib;
        $end = $this->option('end') ?: $todayWib;

        $this->info("Menghubungi Cloud Fingerspot (Cloud ID: {$cloudId}, Rentang: {$start} s/d {$end})...");

        $result = $controller->pullFromCloudApi(
            $cloudId,
            $start,
            $end
        );

        if ($result['success'] ?? false) {
            $this->info($result['message'] ?? 'Sinkronisasi berhasil.');
            $this->line("• Total log scan ditarik : " . ($result['total_logs'] ?? 0));
            $this->line("• Presensi berhasil masuk: " . ($result['inserted'] ?? 0));
            $this->line("• Duplikat / Terkunci    : " . ($result['duplicates_locked'] ?? 0));
            if (!empty($result['unmatched_pins'])) {
                $this->warn("• PIN belum terdaftar   : " . implode(', ', array_slice($result['unmatched_pins'], 0, 10)));
            }
            return self::SUCCESS;
        }

        $this->error($result['message'] ?? 'Gagal sinkronisasi Fingerspot.');
        return self::FAILURE;
    }
}
