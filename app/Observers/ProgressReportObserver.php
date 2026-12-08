<?php

namespace App\Observers;

use App\Concerns\NotifiesSubmission;
use App\Models\User;

class ProgressReportObserver
{
    use NotifiesSubmission;

    protected function notificationType(): string
    {
        return 'progress_report';
    }

    protected function authorOf(object $model): ?User
    {
        return $model->proposal?->author;
    }
}
