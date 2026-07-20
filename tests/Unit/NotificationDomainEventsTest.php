<?php

namespace Tests\Unit;

use App\Enums\DepositMethod;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Mail\AdminQueueAlertMail;
use App\Mail\DepositStatusMail;
use App\Mail\ReceiptReviewMail;
use App\Mail\UpgradeStatusMail;
use App\Models\AppNotification;
use App\Models\Deposit;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\Settings;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\States\Deposit\Confirmed;
use App\States\Deposit\Rejected;
use App\States\Deposit\UnderReview;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationDomainEventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);

        FeatureFlag::query()->updateOrCreate(
            ['key' => 'email_notifications'],
            [
                'label' => 'Email notifications',
                'description' => 'Send member and admin emails for domain events and bulk messages',
                'category' => 'ADMIN',
                'enabled' => true,
            ],
        );

        Settings::current()->update([
            'support_email' => 'admin@example.com',
        ]);

        Mail::fake();
    }

    public function test_upgrade_status_change_emits_notification(): void
    {
        $member = $this->createMember();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::Requested,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Upgrade Request Received',
        ]);

        Mail::assertQueued(UpgradeStatusMail::class, fn (UpgradeStatusMail $mail): bool => $mail->hasTo($member->email));
        Mail::assertQueued(AdminQueueAlertMail::class);

        Mail::fake();

        $request->update(['status' => UpgradeRequestStatus::UnderReview]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Upgrade Request Under Review',
        ]);

        Mail::assertQueued(UpgradeStatusMail::class);
        Mail::assertNotQueued(AdminQueueAlertMail::class);
    }

    public function test_admin_notes_only_update_does_not_emit_notification(): void
    {
        $member = $this->createMember();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        Mail::fake();

        $before = AppNotification::query()->where('member_id', $member->id)->count();

        $request->update(['admin_notes' => 'Checking membership fit']);

        $this->assertSame($before, AppNotification::query()->where('member_id', $member->id)->count());
        Mail::assertNothingQueued();
    }

    public function test_receipt_review_emits_notification(): void
    {
        $member = $this->createMember();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        AppNotification::query()->where('member_id', $member->id)->delete();
        Mail::fake();

        $receipt = PaymentReceipt::query()->create([
            'upgrade_request_id' => $request->id,
            'member_id' => $member->id,
            'file_url' => 'member/request/receipt.pdf',
            'file_type' => 'pdf',
            'amount_claimed' => 4000,
            'status' => PaymentReceiptStatus::PendingReview,
            'submitted_at' => now(),
        ]);

        $receipt->update([
            'status' => PaymentReceiptStatus::Rejected,
            'admin_note' => 'Amount mismatch',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'receipt',
            'title' => 'Upgrade Payment Proof Not Verified',
            'message' => "We couldn't verify this payment proof. Reason: Amount mismatch. Please upload a clearer proof or contact support.",
        ]);

        Mail::assertQueued(ReceiptReviewMail::class);
    }

    public function test_deposit_status_change_emits_notification(): void
    {
        $member = $this->createMember();

        $deposit = Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 250,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proofs/test.jpg',
            'reference' => 'ZAML/TESTREF1-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'deposit',
            'title' => 'Deposit Received',
            'icon' => DepositMethod::BankTransfer->icon(),
        ]);

        Mail::assertQueued(DepositStatusMail::class);
        Mail::assertQueued(AdminQueueAlertMail::class);

        Mail::fake();

        $deposit->status->transitionTo(Confirmed::class);
        $deposit->save();

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'deposit',
            'title' => 'Deposit Confirmed',
        ]);

        Mail::assertQueued(DepositStatusMail::class);
        Mail::assertNotQueued(AdminQueueAlertMail::class);
    }

    public function test_deposit_reject_emits_notification_with_admin_note(): void
    {
        $member = $this->createMember();

        $deposit = Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 100,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proofs/test.jpg',
            'reference' => 'ZAML/TESTREF2-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        AppNotification::query()->where('member_id', $member->id)->delete();
        Mail::fake();

        $deposit->fill(['admin_note' => 'Unreadable proof']);
        $deposit->status->transitionTo(Rejected::class);
        $deposit->save();

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'deposit',
            'title' => 'Deposit Not Approved',
            'message' => 'Your deposit of $100.00 was not approved. Reason: Unreadable proof',
        ]);

        Mail::assertQueued(DepositStatusMail::class);
    }

    public function test_email_notifications_respect_feature_flag(): void
    {
        FeatureFlag::query()->where('key', 'email_notifications')->update(['enabled' => false]);

        $member = $this->createMember();
        Mail::fake();

        Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 50,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proofs/test.jpg',
            'reference' => 'ZAML/FLAGTEST-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        Mail::assertNothingQueued();
        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'deposit',
        ]);
    }

    private function createMember(): Member
    {
        $user = User::factory()->create();

        return Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);
    }
}
