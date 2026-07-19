<?php

namespace App\Observers;

use App\Models\Deposit;
use App\Services\NotificationService;
use App\States\Deposit\Confirmed;
use App\States\Deposit\Pending;
use App\Support\DepositReceiptPdf;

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

        $this->storeReceiptIfConfirmed($deposit);
        $this->notifyIfPossible($deposit);
    }

    /** Store the receipt PDF before notifying so the status email can attach it. */
    private function storeReceiptIfConfirmed(Deposit $deposit): void
    {
        if (! $deposit->status->equals(Confirmed::class)) {
            return;
        }

        try {
            DepositReceiptPdf::store($deposit);
        } catch (\Throwable $exception) {
            report($exception); // Never block the status transition on PDF generation
        }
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
