<?php

namespace App\Services;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Models\AppNotification;
use App\Models\Member;
use Illuminate\Support\Collection;

class NotificationService
{
    /**
     * @return Collection<int, AppNotification>
     */
    public function listForMember(Member $member): Collection
    {
        return AppNotification::query()
            ->where('member_id', $member->id)
            ->orderByDesc('created_at')
            ->get();
    }

    public function create(Member $member, string $type, string $title, string $message): AppNotification
    {
        return AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'read' => false,
            'created_at' => now(),
        ]);
    }

    public function markRead(Member $member, AppNotification $notification): AppNotification
    {
        if ($notification->member_id !== $member->id) {
            abort(404);
        }

        if (! $notification->read) {
            $notification->update(['read' => true]);
        }

        return $notification->fresh();
    }

    public function markAllRead(Member $member): void
    {
        AppNotification::query()
            ->where('member_id', $member->id)
            ->where('read', false)
            ->update(['read' => true]);
    }

    public function notifyUpgradeStatus(
        Member $member,
        UpgradeRequestStatus|string $status,
        ?string $adminNotes = null,
    ): void {
        $statusValue = $status instanceof UpgradeRequestStatus ? $status->value : $status;
        $content = $this->upgradeContent($statusValue, $adminNotes);

        if ($content === null) {
            return;
        }

        $this->create($member, 'upgrade', $content['title'], $content['message']);
    }

    public function notifyReceiptReview(
        Member $member,
        PaymentReceiptStatus $status,
        ?string $adminNote = null,
    ): void {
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
            return;
        }

        $this->create($member, 'receipt', $content['title'], $content['message']);
    }

    /**
     * @return array{title: string, message: string}|null
     */
    private function upgradeContent(string $status, ?string $adminNotes): ?array
    {
        return match ($status) {
            UpgradeRequestStatus::Requested->value => [
                'title' => 'Upgrade Request Received',
                'message' => "We've received your request. Next step: payment instructions.",
            ],
            UpgradeRequestStatus::AwaitingPayment->value => [
                'title' => 'Awaiting Payment',
                'message' => 'Contact our team for secure payment instructions. Upload your receipt once you\'ve paid.',
            ],
            UpgradeRequestStatus::PaymentSubmitted->value => [
                'title' => 'Receipt Received',
                'message' => "Your receipt is in. We'll review it within 24 hours.",
            ],
            UpgradeRequestStatus::Pending->value => [
                'title' => 'Upgrade Request Submitted',
                'message' => 'Your upgrade request has been received and is in queue for review.',
            ],
            UpgradeRequestStatus::UnderReview->value => [
                'title' => 'Your Request Is Under Review',
                'message' => "An administrator is checking your payment now. We'll notify you once a decision is made.",
            ],
            UpgradeRequestStatus::PartiallyPaid->value => [
                'title' => 'Partial Payment Received',
                'message' => 'Part of your payment was confirmed. Upload another receipt to complete your upgrade.',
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
    }
}
