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
                'message' => "We've received your deposit of \${$amount}. It is under review — we'll notify you when it's confirmed or if we need anything else.",
            ],
            'confirmed' => [
                'title' => 'Deposit Confirmed',
                'message' => "Your deposit of \${$amount} was confirmed and added to your wallet balance. Open the receipt anytime from Deposits.",
            ],
            'rejected' => [
                'title' => 'Deposit Not Approved',
                'message' => $deposit->admin_note
                    ? "Your deposit of \${$amount} was not approved. Reason: {$deposit->admin_note}"
                    : "Your deposit of \${$amount} was not approved. You can start a new deposit or contact support if you need help.",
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
                'title' => 'Upgrade Approved',
                'message' => 'Your tier upgrade has been approved. Your new membership level is now active.',
            ],
            UpgradeRequestStatus::Rejected->value => [
                'title' => 'Upgrade Not Approved',
                'message' => $adminNotes
                    ? "Your upgrade request was not approved. Reason: {$adminNotes}"
                    : 'Your upgrade request could not be approved at this time. Please contact support or try again later.',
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
                'title' => 'Upgrade Payment Proof Accepted',
                'message' => 'Your upgrade payment proof was verified. Check Upgrades for your funding progress.',
            ],
            PaymentReceiptStatus::Rejected => [
                'title' => 'Upgrade Payment Proof Not Verified',
                'message' => $adminNote
                    ? "We couldn't verify this payment proof. Reason: {$adminNote}. Please upload a clearer proof or contact support."
                    : "We couldn't verify this payment proof. Please upload a clearer file or contact support.",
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
