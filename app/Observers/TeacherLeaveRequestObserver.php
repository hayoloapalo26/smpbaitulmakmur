<?php

namespace App\Observers;

use App\Models\TeacherLeaveRequest;
use App\Services\SchoolNotificationService;

class TeacherLeaveRequestObserver
{
    /**
     * Saat pengajuan izin/cuti baru dibuat oleh guru
     */
    public function created(TeacherLeaveRequest $leave): void
    {
        SchoolNotificationService::notifyNewLeaveRequest($leave);
    }

    /**
     * Saat status pengajuan izin diperbarui (disetujui atau ditolak)
     */
    public function updated(TeacherLeaveRequest $leave): void
    {
        if ($leave->wasChanged('status')) {
            SchoolNotificationService::notifyLeaveRequestStatus($leave);
        }
    }
}
