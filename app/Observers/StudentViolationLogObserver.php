<?php

namespace App\Observers;

use App\Models\StudentViolationLog;
use App\Services\SchoolNotificationService;

class StudentViolationLogObserver
{
    /**
     * Saat ada pencatatan pelanggaran siswa baru
     */
    public function created(StudentViolationLog $violation): void
    {
        SchoolNotificationService::notifyNewViolation($violation);
    }
}
