<?php

namespace App\Mail;

use App\Enums\UpgradeRequestStatus;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Support\MemberNotificationCopy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UpgradeStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public UpgradeRequest $upgradeRequest,
        public UpgradeRequestStatus|string $status,
        public ?string $adminNotes = null,
    ) {}

    public function envelope(): Envelope
    {
        $copy = MemberNotificationCopy::upgrade($this->status, $this->adminNotes);

        return new Envelope(
            subject: $copy['title'] ?? 'Upgrade Request Update',
        );
    }

    public function content(): Content
    {
        $copy = MemberNotificationCopy::upgrade($this->status, $this->adminNotes);

        return new Content(
            markdown: 'emails.upgrade-status',
            with: [
                'recipientName' => $this->member->name,
                'title' => $copy['title'] ?? 'Upgrade Request Update',
                'message' => $copy['message'] ?? '',
                'fromTier' => $this->upgradeRequest->from_tier,
                'toTier' => $this->upgradeRequest->to_tier,
                'actionUrl' => url('/upgrades'),
                'actionLabel' => 'View upgrades',
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
