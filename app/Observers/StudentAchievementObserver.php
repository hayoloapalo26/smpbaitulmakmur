<?php

namespace App\Observers;

use App\Models\StudentAchievement;
use App\Services\SchoolNotificationService;

class StudentAchievementObserver
{
    /**
     * Saat ada pencatatan prestasi siswa baru
     */
    public function created(StudentAchievement $achievement): void
    {
        SchoolNotificationService::notifyNewAchievement($achievement);
    }
}
