<?php

namespace App\Services;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Mail\AdminQueueAlertMail;
use App\Mail\DepositStatusMail;
use App\Mail\MemberMessageMail;
use App\Mail\ReceiptReviewMail;
use App\Mail\UpgradeStatusMail;
use App\Mail\WelcomeMail;
use App\Models\AccountCloseRequest;
use App\Models\AppNotification;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Support\MemberNotificationCopy;
use Illuminate\Support\Collection;

class NotificationService
{
    public function __construct(private MailDeliveryService $mail) {}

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

    public function create(Member $member, string $type, string $title, string $message, ?string $icon = null): AppNotification
    {
        return AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => $type,
            'icon' => $icon,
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

    public function notifyWelcome(Member $member): void
    {
        $this->mail->sendToMember($member, new WelcomeMail($member));
    }

    public function notifyMemberMessage(Member $member, string $title, string $message): void
    {
        $this->create($member, 'system', $title, $message);
        $this->sendMemberEmail($member, $title, $message);
    }

    public function sendMemberEmail(Member $member, string $title, string $message): void
    {
        $this->mail->sendToMember($member, new MemberMessageMail($member, $title, $message));
    }

    public function notifyUpgradeStatus(
        Member $member,
        UpgradeRequestStatus|string $status,
        ?string $adminNotes = null,
        ?UpgradeRequest $upgradeRequest = null,
    ): void {
        $statusValue = $status instanceof UpgradeRequestStatus ? $status->value : $status;
        $content = MemberNotificationCopy::upgrade($statusValue, $adminNotes);

        if ($content === null) {
            return;
        }

        $this->create($member, $content['type'], $content['title'], $content['message']);

        if ($upgradeRequest !== null) {
            $this->mail->sendToMember(
                $member,
                new UpgradeStatusMail($member, $upgradeRequest, $statusValue, $adminNotes),
            );
        }

        if ($statusValue === UpgradeRequestStatus::Requested->value) {
            $this->mail->sendToSupport(new AdminQueueAlertMail(
                'upgrade_requested',
                $member,
                upgradeRequest: $upgradeRequest,
            ));
        }
    }

    public function notifyReceiptReview(
        Member $member,
        PaymentReceiptStatus $status,
        ?string $adminNote = null,
        ?PaymentReceipt $receipt = null,
    ): void {
        $content = MemberNotificationCopy::receipt($status, $adminNote);

        if ($content === null) {
            return;
        }

        $this->create($member, $content['type'], $content['title'], $content['message']);

        if ($receipt !== null) {
            $this->mail->sendToMember(
                $member,
                new ReceiptReviewMail($member, $receipt, $status, $adminNote),
            );
        }
    }

    public function notifyDepositStatus(Member $member, string $outcome, Deposit $deposit): void
    {
        $content = MemberNotificationCopy::deposit($outcome, $deposit);

        if ($content === null) {
            return;
        }

        $this->create(
            $member,
            $content['type'],
            $content['title'],
            $content['message'],
            $content['icon'] ?? null,
        );

        $this->mail->sendToMember($member, new DepositStatusMail($member, $deposit, $outcome));

        if ($outcome === 'under_review') {
            $this->mail->sendToSupport(new AdminQueueAlertMail(
                'deposit_submitted',
                $member,
                deposit: $deposit,
            ));
        }
    }

    public function notifyAccountCloseRequest(Member $member, AccountCloseRequest $request): void
    {
        $this->create(
            $member,
            'system',
            'Close account request sent',
            'We received your request to close your account. An administrator will review it shortly.',
        );

        $this->mail->sendToSupport(new AdminQueueAlertMail(
            'account_close_requested',
            $member,
            note: $request->note,
        ));
    }
}
