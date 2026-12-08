<?php

namespace App\Observers;

use App\Concerns\NotifiesSubmission;
use App\Models\User;

class FinalReportObserver
{
    use NotifiesSubmission;

    protected function notificationType(): string
    {
        return 'final_report';
    }

    protected function authorOf(object $model): ?User
    {
        return $model->proposal?->author;
    }
}
