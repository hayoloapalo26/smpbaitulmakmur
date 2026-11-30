<?php

namespace App\Observers;

use App\Models\EmptyClassLog;
use App\Services\SchoolNotificationService;

class EmptyClassLogObserver
{
    /**
     * Saat ada laporan kelas kosong baru
     */
    public function created(EmptyClassLog $emptyClass): void
    {
        SchoolNotificationService::notifyNewEmptyClass($emptyClass);
    }
}
