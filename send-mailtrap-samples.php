<?php

/**
 * Local-only: send every member-facing email through Mailtrap for visual QA.
 * Usage: php send-mailtrap-samples.php
 */

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Mail\AdminQueueAlertMail;
use App\Mail\DepositStatusMail;
use App\Mail\MemberMessageMail;
use App\Mail\ReceiptReviewMail;
use App\Mail\TestEmail;
use App\Mail\UpgradeStatusMail;
use App\Mail\WelcomeMail;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\Support\DepositReceiptPdf;
use Illuminate\Support\Facades\Mail;

abort_unless(app()->environment('local'), 1, 'Only allowed in local.');

$user = User::query()->first();
$member = $user?->member ?? Member::query()->first();

if ($member === null) {
    fwrite(STDERR, "No member found. Create a user/member first.\n");
    exit(1);
}

$to = $member->email ?: ($user?->email ?? config('mail.from.address'));

echo "Mailer: ".config('mail.default').PHP_EOL;
echo "Host:   ".config('mail.mailers.smtp.host').PHP_EOL;
echo "To:     {$to}".PHP_EOL;
echo "Member: {$member->name} ({$member->id})".PHP_EOL;
echo str_repeat('-', 48).PHP_EOL;

$deposit = Deposit::query()->where('member_id', $member->id)->latest()->first()
    ?? Deposit::factory()->underReview()->create(['member_id' => $member->id]);

$upgrade = UpgradeRequest::query()->where('member_id', $member->id)->latest()->first();
if ($upgrade === null) {
    $upgrade = UpgradeRequest::query()->create([
        'member_id' => $member->id,
        'from_tier' => $member->tier ?? 'Explorer',
        'to_tier' => 'Pioneer',
        'status' => UpgradeRequestStatus::UnderReview,
        'funded_amount' => 0,
        'fully_funded' => false,
    ]);
}

$receipt = PaymentReceipt::query()
    ->whereHas('upgradeRequest', fn ($q) => $q->where('member_id', $member->id))
    ->orderByDesc('submitted_at')
    ->first();

$sent = [];

$send = function (string $label, object $mailable) use ($to, &$sent): void {
    // Mailtrap free testing plan throttles hard — wait between sends
    sleep(6);

    try {
        Mail::to($to)->send($mailable);
        echo "OK  {$label}".PHP_EOL;
        $sent[] = $label;
    } catch (Throwable $e) {
        echo "FAIL {$label}: ".$e->getMessage().PHP_EOL;
        sleep(5);
        try {
            Mail::to($to)->send($mailable);
            echo "OK  {$label} (retry)".PHP_EOL;
            $sent[] = $label;
        } catch (Throwable $retry) {
            echo "FAIL {$label} (retry): ".$retry->getMessage().PHP_EOL;
        }
    }
};

$send('1. Test email', new TestEmail);

$send('2. Welcome', new WelcomeMail($member));

$send('3. Deposit — under review', new DepositStatusMail($member, $deposit, 'under_review'));

// Ensure a PDF exists so confirmed mail shows the attachment path users get in prod
try {
    DepositReceiptPdf::store($deposit);
} catch (Throwable $e) {
    echo "NOTE PDF store skipped: ".$e->getMessage().PHP_EOL;
}

$send('4. Deposit — confirmed (+ PDF if stored)', new DepositStatusMail($member, $deposit, 'confirmed'));

$send('5. Deposit — rejected', new DepositStatusMail($member, $deposit, 'rejected'));

$send('6. Upgrade — requested', new UpgradeStatusMail($member, $upgrade, UpgradeRequestStatus::Requested->value));
$send('7. Upgrade — under review', new UpgradeStatusMail($member, $upgrade, UpgradeRequestStatus::UnderReview->value));
$send('8. Upgrade — approved', new UpgradeStatusMail($member, $upgrade, UpgradeRequestStatus::Approved->value));
$send('9. Upgrade — rejected', new UpgradeStatusMail($member, $upgrade, UpgradeRequestStatus::Rejected->value, 'Missing documents'));

if ($receipt !== null) {
    $send('10. Receipt — accepted', new ReceiptReviewMail($member, $receipt, PaymentReceiptStatus::Accepted));
    $send('11. Receipt — rejected', new ReceiptReviewMail($member, $receipt, PaymentReceiptStatus::Rejected, 'Unreadable image'));
} else {
    echo "SKIP receipt mails — no payment receipt for this member.".PHP_EOL;
}

$send('12. Admin message to member', new MemberMessageMail($member, 'A note from support', 'Thanks for your patience — your account is all set.'));

$send('13. Admin queue alert (deposit)', new AdminQueueAlertMail('deposit_submitted', $member, deposit: $deposit));
$send('14. Admin queue alert (upgrade)', new AdminQueueAlertMail('upgrade_requested', $member, upgradeRequest: $upgrade));

echo str_repeat('-', 48).PHP_EOL;
echo 'Sent '.count($sent).' emails to Mailtrap. Open Email Testing → your inbox.'.PHP_EOL;
