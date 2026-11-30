<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SchoolNotificationService;

class SendDailySchoolNotificationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-daily-reminders {institution=2}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pemeriksaan operasional harian dan pengiriman notifikasi pengingat ke lonceng KS dan Guru';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $institutionId = (int) $this->argument('institution');
        $this->info("Menjalankan pemeriksaan pengingat harian untuk institusi ID {$institutionId}...");

        SchoolNotificationService::checkAndSendDailyReminders($institutionId);

        $this->info("Notifikasi pengingat operasional berhasil diperiksa dan disinkronisasikan ke sistem.");

        return Command::SUCCESS;
    }
}
