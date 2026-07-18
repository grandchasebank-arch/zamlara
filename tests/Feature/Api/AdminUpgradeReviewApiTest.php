<?php

namespace Tests\Feature\Api;

use App\Enums\MemberRole;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Models\Admin;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\TierChangeHistory;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUpgradeReviewApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_admin_can_list_upgrade_queue_and_review_receipt(): void
    {
        $admin = $this->createAdmin();
        $member = Member::query()->create([
            'email' => 'member@example.com',
            'name' => 'Member User',
            'tier' => 'Explorer',
        ]);

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        $receipt = PaymentReceipt::query()->create([
            'upgrade_request_id' => $request->id,
            'member_id' => $member->id,
            'file_url' => 'member/request/receipt.jpg',
            'file_type' => 'image',
            'amount_claimed' => 1500,
            'status' => PaymentReceiptStatus::PendingReview,
            'submitted_at' => now(),
        ]);

        Sanctum::actingAs($admin['user']);

        $this->getJson('/api/admin/upgrade-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/admin/receipts/{$receipt->id}", [
            'status' => PaymentReceiptStatus::Accepted->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.request.status', UpgradeRequestStatus::UnderReview->value)
            ->assertJsonPath('data.receipt.status', PaymentReceiptStatus::Accepted->value);
    }

    public function test_admin_can_reject_receipt(): void
    {
        $admin = $this->createAdmin();
        $member = Member::query()->create([
            'email' => 'member@example.com',
            'name' => 'Member User',
            'tier' => 'Explorer',
        ]);

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        $receipt = PaymentReceipt::query()->create([
            'upgrade_request_id' => $request->id,
            'member_id' => $member->id,
            'file_url' => 'member/request/receipt.jpg',
            'file_type' => 'image',
            'amount_claimed' => 1500,
            'status' => PaymentReceiptStatus::PendingReview,
            'submitted_at' => now(),
        ]);

        Sanctum::actingAs($admin['user']);

        $this->patchJson("/api/admin/receipts/{$receipt->id}", [
            'status' => PaymentReceiptStatus::Rejected->value,
            'admin_note' => 'Amount mismatch',
        ])
            ->assertOk()
            ->assertJsonPath('data.receipt.status', PaymentReceiptStatus::Rejected->value)
            ->assertJsonPath('data.request.status', UpgradeRequestStatus::UnderReview->value);
    }

    public function test_admin_approval_writes_tier_change_history_and_updates_member_tier(): void
    {
        $admin = $this->createAdmin();
        $member = Member::query()->create([
            'email' => 'member@example.com',
            'name' => 'Member User',
            'tier' => 'Explorer',
        ]);
        $member->depositFloat(4000);
        $member->refresh();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 4000,
            'fully_funded' => true,
        ]);

        Sanctum::actingAs($admin['user']);

        $this->patchJson("/api/admin/upgrade-requests/{$request->id}", [
            'status' => UpgradeRequestStatus::Approved->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', UpgradeRequestStatus::Approved->value);

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'tier' => 'Pioneer',
        ]);

        $this->assertDatabaseHas('tier_change_history', [
            'member_id' => $member->id,
            'changed_by' => $admin['member']->id,
            'previous_tier' => 'Explorer',
            'new_tier' => 'Pioneer',
        ]);

        $this->assertSame(1, TierChangeHistory::query()->count());

        $member->refresh();
        $this->assertSame(0.0, $member->balanceFloatNum);
    }

    /**
     * @return array{user: User, member: Member}
     */
    private function createAdmin(): array
    {
        $user = User::factory()->create();
        Admin::factory()->create(['email' => $user->email, 'name' => $user->name]);
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);

        return ['user' => $user, 'member' => $member];
    }
}
