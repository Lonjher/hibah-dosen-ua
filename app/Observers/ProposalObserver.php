<?php

namespace App\Observers;

use App\Concerns\NotifiesSubmission;
use App\Models\User;

class ProposalObserver
{
    use NotifiesSubmission;

    protected function notificationType(): string
    {
        return 'proposal';
    }

    protected function authorOf(object $model): ?User
    {
        return $model->author;
    }
}
