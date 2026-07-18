<?php

namespace App\Services;

use App\Enums\PaymentReceiptStatus;
use App\Exceptions\ApiDomainException;
use App\Models\Member;
use App\Models\PaymentReceipt;

class ReceiptReviewService
{
    public function accept(PaymentReceipt $receipt, Member $reviewer, ?string $adminNote = null): PaymentReceipt
    {
        return $this->review($receipt, $reviewer, PaymentReceiptStatus::Accepted, $adminNote);
    }

    public function reject(PaymentReceipt $receipt, Member $reviewer, ?string $adminNote = null): PaymentReceipt
    {
        return $this->review($receipt, $reviewer, PaymentReceiptStatus::Rejected, $adminNote);
    }

    private function review(
        PaymentReceipt $receipt,
        Member $reviewer,
        PaymentReceiptStatus $status,
        ?string $adminNote,
    ): PaymentReceipt {
        if ($receipt->status !== PaymentReceiptStatus::PendingReview) {
            throw new ApiDomainException(
                errorCode: 'BAD_REQUEST',
                message: 'Only pending receipts can be reviewed.',
                status: 400,
            );
        }

        $receipt->update([
            'status' => $status,
            'admin_note' => $adminNote,
            'reviewed_at' => now(),
            'reviewed_by' => $reviewer->id,
        ]);

        return $receipt->fresh();
    }
}
