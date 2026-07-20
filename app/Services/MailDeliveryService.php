<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Settings;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailDeliveryService
{
    public function __construct(private FeatureFlagService $featureFlags) {}

    public function canSend(): bool
    {
        if (! $this->featureFlags->isEnabled('email_notifications')) {
            return false;
        }

        return filled(config('mail.default'));
    }

    public function canSendToMember(?Member $member): bool
    {
        if ($member === null || blank($member->email)) {
            return false;
        }

        return $this->canSend();
    }

    public function sendToMember(Member $member, Mailable $mailable): void
    {
        if (! $this->canSendToMember($member)) {
            return;
        }

        $this->sendSafely(fn () => Mail::to($member->email)->send($mailable));
    }

    public function sendToSupport(Mailable $mailable): void
    {
        if (! $this->canSend()) {
            return;
        }

        $supportEmail = Settings::current()->support_email;

        if (blank($supportEmail)) {
            return;
        }

        $this->sendSafely(fn () => Mail::to($supportEmail)->send($mailable));
    }

    public function sendToAddress(string $email, Mailable $mailable): void
    {
        if (! $this->canSend() || blank($email)) {
            return;
        }

        $this->sendSafely(fn () => Mail::to($email)->send($mailable));
    }

    /**
     * Never let SMTP / queue mail failures break domain actions (deposits, upgrades, etc.).
     * Failures are reported so they still show up in logs.
     */
    private function sendSafely(callable $send): void
    {
        try {
            $send();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
