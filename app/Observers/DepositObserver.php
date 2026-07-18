<?php

namespace App\Observers;

use App\Models\Deposit;
use App\Services\NotificationService;
use App\States\Deposit\Pending;

class DepositObserver
{
    public function __construct(private NotificationService $notifications) {}

    public function created(Deposit $deposit): void
    {
        $this->notifyIfPossible($deposit);
    }

    public function updated(Deposit $deposit): void
    {
        if (! $deposit->wasChanged('status')) {
            return;
        }

        $this->notifyIfPossible($deposit);
    }

    private function notifyIfPossible(Deposit $deposit): void
    {
        if ($deposit->status->equals(Pending::class)) {
            return;
        }

        $deposit->loadMissing('member');

        if ($deposit->member === null) {
            return;
        }

        $this->notifications->notifyDepositStatus(
            $deposit->member,
            $deposit->status->getValue(),
            $deposit,
        );
    }
}
