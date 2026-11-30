<?php

namespace App\Observers;

use App\Models\TeachingJournal;
use App\Services\SchoolNotificationService;

class TeachingJournalObserver
{
    /**
     * Saat guru menginput jurnal mengajar baru
     */
    public function created(TeachingJournal $journal): void
    {
        SchoolNotificationService::notifyNewTeachingJournal($journal);
    }
}
