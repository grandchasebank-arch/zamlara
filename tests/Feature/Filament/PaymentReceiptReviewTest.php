<?php

namespace Tests\Feature\Filament;

use App\Enums\MemberRole;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Filament\Resources\UpgradeRequests\Pages\EditUpgradeRequest;
use App\Filament\Resources\UpgradeRequests\RelationManagers\PaymentReceiptsRelationManager;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * TESTING_CHECKLIST §3 — Filament receipt accept/reject via relation manager.
 */
class PaymentReceiptReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_admin_can_accept_pending_receipt_in_filament(): void
    {
        [$admin, $member, $receipt] = $this->pendingReceiptFixture();

        $this->actingAs($admin);

        Livewire::test(PaymentReceiptsRelationManager::class, [
            'ownerRecord' => $receipt->upgradeRequest,
            'pageClass' => EditUpgradeRequest::class,
        ])
            ->callTableAction('accept', $receipt, data: ['admin_note' => 'Verified'])
            ->assertNotified();

        $this->assertDatabaseHas('payment_receipts', [
            'id' => $receipt->id,
            'status' => PaymentReceiptStatus::Accepted->value,
        ]);
    }

    public function test_admin_can_reject_pending_receipt_in_filament(): void
    {
        [$admin, $member, $receipt] = $this->pendingReceiptFixture();

        $this->actingAs($admin);

        Livewire::test(PaymentReceiptsRelationManager::class, [
            'ownerRecord' => $receipt->upgradeRequest,
            'pageClass' => EditUpgradeRequest::class,
        ])
            ->callTableAction('reject', $receipt, data: ['admin_note' => 'Mismatch'])
            ->assertNotified();

        $this->assertDatabaseHas('payment_receipts', [
            'id' => $receipt->id,
            'status' => PaymentReceiptStatus::Rejected->value,
        ]);
    }

    /**
     * @return array{0: User, 1: Member, 2: PaymentReceipt}
     */
    private function pendingReceiptFixture(): array
    {
        $admin = User::factory()->admin()->create();
        $adminMember = Member::query()->create([
            'user_id' => $admin->id,
            'email' => $admin->email,
            'name' => $admin->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);

        $member = Member::query()->create([
            'email' => 'member@example.com',
            'name' => 'Member User',
            'tier' => 'Explorer',
        ]);

        $upgradeRequest = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::PaymentSubmitted,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $receipt = PaymentReceipt::query()->create([
            'upgrade_request_id' => $upgradeRequest->id,
            'member_id' => $member->id,
            'file_url' => 'demo/receipt.jpg',
            'file_type' => 'image',
            'amount_claimed' => 1500,
            'status' => PaymentReceiptStatus::PendingReview,
            'submitted_at' => now(),
        ]);

        return [$admin, $adminMember, $receipt];
    }
}
