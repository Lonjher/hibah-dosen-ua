<?php

namespace App\Observers;

use App\Concerns\NotifiesSubmission;
use App\Models\User;

class OutcomeObserver
{
    use NotifiesSubmission;

    protected function notificationType(): string
    {
        return 'outcome';
    }

    protected function authorOf(object $model): ?User
    {
        return $model->proposal?->author;
    }
}
