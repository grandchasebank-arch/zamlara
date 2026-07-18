<?php

namespace App\Support;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Models\Deposit;

class MemberNotificationCopy
{
    /**
     * @return array{title: string, message: string, type: string, icon?: string}|null
     */
    public static function deposit(string $outcome, Deposit $deposit): ?array
    {
        $amount = number_format((float) $deposit->amount, 2);

        $content = match ($outcome) {
            'under_review' => [
                'title' => 'Deposit Received',
                'message' => "We've received your deposit of \${$amount} and it is queued for review.",
            ],
            'confirmed' => [
                'title' => 'Deposit Confirmed',
                'message' => "Your deposit of \${$amount} was confirmed and added to your wallet balance.",
            ],
            'rejected' => [
                'title' => 'Deposit Update',
                'message' => $deposit->admin_note
                    ? "Your deposit of \${$amount} was not approved. Admin note: {$deposit->admin_note}"
                    : "Your deposit of \${$amount} was not approved. Please contact support if you have questions.",
            ],
            default => null,
        };

        if ($content === null) {
            return null;
        }

        return [
            ...$content,
            'type' => 'deposit',
            'icon' => $deposit->method->icon(),
        ];
    }

    /**
     * @return array{title: string, message: string, type: string}|null
     */
    public static function upgrade(UpgradeRequestStatus|string $status, ?string $adminNotes = null): ?array
    {
        $statusValue = $status instanceof UpgradeRequestStatus ? $status->value : $status;

        $content = match ($statusValue) {
            UpgradeRequestStatus::Requested->value => [
                'title' => 'Upgrade Request Received',
                'message' => "We've received your upgrade request and it is queued for review.",
            ],
            UpgradeRequestStatus::UnderReview->value => [
                'title' => 'Upgrade Request Under Review',
                'message' => 'An administrator is reviewing your upgrade request. Top up your wallet if you still need to cover the tier price.',
            ],
            UpgradeRequestStatus::Approved->value => [
                'title' => 'Upgrade Request Approved',
                'message' => 'Your tier upgrade has been approved. Your new membership level is now active.',
            ],
            UpgradeRequestStatus::Rejected->value => [
                'title' => 'Upgrade Request Update',
                'message' => $adminNotes
                    ? "Your upgrade request was not approved. Admin note: {$adminNotes}"
                    : 'Your upgrade request could not be approved at this time. Please contact support.',
            ],
            default => null,
        };

        if ($content === null) {
            return null;
        }

        return [
            ...$content,
            'type' => 'upgrade',
        ];
    }

    /**
     * @return array{title: string, message: string, type: string}|null
     */
    public static function receipt(PaymentReceiptStatus $status, ?string $adminNote = null): ?array
    {
        $content = match ($status) {
            PaymentReceiptStatus::Accepted => [
                'title' => 'Payment Receipt Accepted',
                'message' => 'Your payment receipt was verified.',
            ],
            PaymentReceiptStatus::Rejected => [
                'title' => 'Payment Receipt Update',
                'message' => $adminNote
                    ? "We couldn't verify this receipt. Admin note: {$adminNote}"
                    : "We couldn't verify this receipt. Please resubmit or contact support.",
            ],
            default => null,
        };

        if ($content === null) {
            return null;
        }

        return [
            ...$content,
            'type' => 'receipt',
        ];
    }
}
