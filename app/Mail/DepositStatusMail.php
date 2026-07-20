<?php

namespace App\Mail;

use App\Models\Deposit;
use App\Models\Member;
use App\Support\DepositReceiptPdf;
use App\Support\MemberNotificationCopy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DepositStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public Deposit $deposit,
        public string $outcome,
    ) {}

    public function envelope(): Envelope
    {
        $copy = MemberNotificationCopy::deposit($this->outcome, $this->deposit);

        return new Envelope(
            subject: $copy['title'] ?? 'Deposit Update',
        );
    }

    public function content(): Content
    {
        $copy = MemberNotificationCopy::deposit($this->outcome, $this->deposit);
        $hasPdf = $this->outcome === 'confirmed'
            && DepositReceiptPdf::disk()->exists(DepositReceiptPdf::path($this->deposit));

        $actionLabel = match ($this->outcome) {
            'confirmed' => 'View receipt',
            'rejected' => 'View deposit',
            default => 'Track deposit',
        };

        return new Content(
            markdown: 'emails.deposit-status',
            with: [
                'recipientName' => $this->member->name,
                'title' => $copy['title'] ?? 'Deposit Update',
                'message' => $copy['message'] ?? '',
                'amount' => number_format((float) $this->deposit->amount, 2),
                'method' => $this->deposit->method->label(),
                'reference' => $this->deposit->reference,
                'outcome' => $this->outcome,
                'hasPdfAttachment' => $hasPdf,
                'actionLabel' => $actionLabel,
                'actionUrl' => url('/deposits/'.$this->deposit->id),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $path = DepositReceiptPdf::path($this->deposit);

        if (! DepositReceiptPdf::disk()->exists($path)) {
            return [];
        }

        return [
            Attachment::fromStorage($path)
                ->as(DepositReceiptPdf::filename($this->deposit))
                ->withMime('application/pdf'),
        ];
    }
}
