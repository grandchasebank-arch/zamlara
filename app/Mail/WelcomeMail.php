<?php

namespace App\Mail;

use App\Models\Member;
use App\Support\SiteBranding;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
    ) {}

    public function envelope(): Envelope
    {
        $siteName = SiteBranding::name();

        return new Envelope(
            subject: "Welcome to {$siteName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.welcome',
            with: [
                'recipientName' => $this->member->name,
                'siteName' => SiteBranding::name(),
                'actionUrl' => url('/dashboard'),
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
