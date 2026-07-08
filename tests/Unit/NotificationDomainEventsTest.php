<?php

namespace Tests\Unit;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Models\AppNotification;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationDomainEventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_upgrade_status_change_emits_notification(): void
    {
        $member = $this->createMember();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::AwaitingPayment,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Awaiting Payment',
        ]);

        $request->update(['status' => UpgradeRequestStatus::UnderReview]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Your Request Is Under Review',
        ]);
    }

    public function test_admin_notes_only_update_does_not_emit_notification(): void
    {
        $member = $this->createMember();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $before = AppNotification::query()->where('member_id', $member->id)->count();

        $request->update(['admin_notes' => 'Checking payment reference']);

        $this->assertSame($before, AppNotification::query()->where('member_id', $member->id)->count());
    }

    public function test_receipt_review_emits_notification(): void
    {
        $member = $this->createMember();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::PaymentSubmitted,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        AppNotification::query()->where('member_id', $member->id)->delete();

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
            'title' => 'Payment Receipt Update',
            'message' => "We couldn't verify this receipt. Admin note: Amount mismatch",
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
