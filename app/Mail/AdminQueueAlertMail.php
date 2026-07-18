<?php

namespace App\Mail;

use App\Models\Deposit;
use App\Models\Member;
use App\Models\Settings;
use App\Models\UpgradeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminQueueAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $alertType,
        public Member $member,
        public ?Deposit $deposit = null,
        public ?UpgradeRequest $upgradeRequest = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->alertType) {
            'deposit_submitted' => 'New deposit awaiting review',
            'upgrade_requested' => 'New upgrade request awaiting review',
            default => 'New item awaiting review',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $siteName = Settings::current()->site_name ?? config('app.name');

        return new Content(
            markdown: 'emails.admin-queue-alert',
            with: [
                'alertType' => $this->alertType,
                'memberName' => $this->member->name,
                'memberEmail' => $this->member->email,
                'deposit' => $this->deposit,
                'upgradeRequest' => $this->upgradeRequest,
                'siteName' => $siteName,
                'actionUrl' => url('/admin'),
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
