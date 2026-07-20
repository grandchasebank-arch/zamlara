<?php

namespace App\Mail;

use App\Enums\PaymentReceiptStatus;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Support\MemberNotificationCopy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReceiptReviewMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public PaymentReceipt $receipt,
        public PaymentReceiptStatus $status,
        public ?string $adminNote = null,
    ) {}

    public function envelope(): Envelope
    {
        $copy = MemberNotificationCopy::receipt($this->status, $this->adminNote);

        return new Envelope(
            subject: $copy['title'] ?? 'Payment Receipt Update',
        );
    }

    public function content(): Content
    {
        $copy = MemberNotificationCopy::receipt($this->status, $this->adminNote);

        return new Content(
            markdown: 'emails.receipt-review',
            with: [
                'recipientName' => $this->member->name,
                'title' => $copy['title'] ?? 'Payment Receipt Update',
                'message' => $copy['message'] ?? '',
                'amount' => number_format((float) $this->receipt->amount_claimed, 2),
                'actionUrl' => url('/receipts'),
                'actionLabel' => 'View upgrade payment proofs',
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
