<?php

namespace App\Observers;

use App\Enums\PaymentReceiptStatus;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Services\NotificationService;

class PaymentReceiptObserver
{
    public function __construct(private NotificationService $notifications) {}

    public function creating(PaymentReceipt $paymentReceipt): void
    {
        if ($paymentReceipt->member_id !== null) {
            return;
        }

        $memberId = UpgradeRequest::query()
            ->whereKey($paymentReceipt->upgrade_request_id)
            ->value('member_id');

        if ($memberId !== null) {
            $paymentReceipt->member_id = $memberId;
        }
    }

    public function updated(PaymentReceipt $paymentReceipt): void
    {
        if (! $paymentReceipt->wasChanged('status')) {
            return;
        }

        if (! in_array($paymentReceipt->status, [
            PaymentReceiptStatus::Accepted,
            PaymentReceiptStatus::Rejected,
        ], true)) {
            return;
        }

        $paymentReceipt->loadMissing('member');

        if ($paymentReceipt->member === null) {
            return;
        }

        $this->notifications->notifyReceiptReview(
            $paymentReceipt->member,
            $paymentReceipt->status,
            $paymentReceipt->admin_note,
            $paymentReceipt,
        );
    }
}
