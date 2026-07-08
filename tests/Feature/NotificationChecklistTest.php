<?php

namespace Tests\Feature;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Filament\Resources\AppNotifications\Pages\CreateAppNotification;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Models\AppNotification;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Section 5 of TESTING_CHECKLIST.md — notifications.
 */
class NotificationChecklistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_awaiting_payment_status_creates_upgrade_notification(): void
    {
        $member = $this->createMember();

        UpgradeRequest::query()->create([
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
    }

    public function test_partially_paid_status_creates_upgrade_notification(): void
    {
        $member = $this->createMember();
        AppNotification::query()->where('member_id', $member->id)->delete();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::PaymentSubmitted,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $request->update(['status' => UpgradeRequestStatus::PartiallyPaid]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Partial Payment Received',
        ]);
    }

    public function test_approved_status_creates_upgrade_notification(): void
    {
        $member = $this->createMember();
        AppNotification::query()->where('member_id', $member->id)->delete();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'total_amount' => 4000,
            'amount_paid' => 4000,
        ]);

        $request->update(['status' => UpgradeRequestStatus::Approved]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Upgrade Request Approved',
        ]);
    }

    public function test_rejected_status_creates_upgrade_notification_with_admin_notes(): void
    {
        $member = $this->createMember();
        AppNotification::query()->where('member_id', $member->id)->delete();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $request->update([
            'status' => UpgradeRequestStatus::Rejected,
            'admin_notes' => 'Insufficient documentation',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Upgrade Request Update',
            'message' => 'Your upgrade request was not approved. Admin note: Insufficient documentation',
        ]);
    }

    public function test_receipt_accept_creates_receipt_notification(): void
    {
        $member = $this->createMember();
        AppNotification::query()->where('member_id', $member->id)->delete();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::PaymentSubmitted,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $receipt = PaymentReceipt::query()->create([
            'upgrade_request_id' => $request->id,
            'member_id' => $member->id,
            'file_url' => 'member/request/receipt.pdf',
            'file_type' => 'pdf',
            'amount_claimed' => 1500,
            'status' => PaymentReceiptStatus::PendingReview,
            'submitted_at' => now(),
        ]);

        $receipt->update(['status' => PaymentReceiptStatus::Accepted]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'receipt',
            'title' => 'Payment Receipt Accepted',
        ]);
    }

    public function test_filament_bulk_notify_creates_notifications_for_selected_members(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $first = Member::query()->create([
            'email' => 'first@example.com',
            'name' => 'First Member',
            'tier' => 'Explorer',
        ]);

        $second = Member::query()->create([
            'email' => 'second@example.com',
            'name' => 'Second Member',
            'tier' => 'Explorer',
        ]);

        Livewire::test(ListMembers::class)
            ->callTableBulkAction('notify', [$first, $second], [
                'title' => 'System update',
                'message' => 'Scheduled maintenance tonight.',
            ])
            ->assertHasNoTableBulkActionErrors();

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $first->id,
            'type' => 'system',
            'title' => 'System update',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $second->id,
            'type' => 'system',
            'title' => 'System update',
        ]);
    }

    public function test_filament_create_notification_delivers_to_chosen_member(): void
    {
        $admin = User::factory()->admin()->create();
        $member = Member::query()->create([
            'email' => 'notify@example.com',
            'name' => 'Notify Member',
            'tier' => 'Explorer',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateAppNotification::class)
            ->fillForm([
                'member_id' => $member->id,
                'type' => 'system',
                'title' => 'Welcome',
                'message' => 'Thanks for joining.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'type' => 'system',
            'title' => 'Welcome',
            'message' => 'Thanks for joining.',
            'read' => false,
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
