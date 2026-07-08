<?php

namespace App\Services;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;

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

    public function recomputeAmountPaid(UpgradeRequest $upgradeRequest): UpgradeRequest
    {
        $amountPaid = PaymentReceipt::query()
            ->where('upgrade_request_id', $upgradeRequest->id)
            ->where('status', PaymentReceiptStatus::Accepted)
            ->sum('amount_claimed');

        $updates = [
            'amount_paid' => $amountPaid,
        ];

        if (! in_array($upgradeRequest->status, [
            UpgradeRequestStatus::Approved,
            UpgradeRequestStatus::Rejected,
        ], true)) {
            $total = (float) $upgradeRequest->total_amount;

            if ($amountPaid > 0 && $amountPaid < $total) {
                $updates['status'] = UpgradeRequestStatus::PartiallyPaid;
            }
        }

        $upgradeRequest->update($updates);

        return $upgradeRequest->fresh();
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

        $upgradeRequest = $receipt->upgradeRequest;

        if ($status === PaymentReceiptStatus::Accepted) {
            $this->recomputeAmountPaid($upgradeRequest);
        }

        return $receipt->fresh();
    }
}
