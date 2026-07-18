<?php

namespace App\Mail;

use App\Models\Member;
use App\Models\Settings;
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
        $siteName = Settings::current()->site_name ?? config('app.name');

        return new Envelope(
            subject: "Welcome to {$siteName}",
        );
    }

    public function content(): Content
    {
        $settings = Settings::current();

        return new Content(
            markdown: 'emails.welcome',
            with: [
                'recipientName' => $this->member->name,
                'siteName' => $settings->site_name ?? config('app.name'),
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
