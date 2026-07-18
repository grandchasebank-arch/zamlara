<?php

namespace Tests\Unit;

use App\Enums\MemberRole;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\Services\ReceiptReviewService;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReceiptReviewService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
        $this->service = new ReceiptReviewService;
    }

    public function test_accept_updates_receipt_only(): void
    {
        [$member, $reviewer, $request] = $this->createRequestPair();

        $receipt = $this->createReceipt($request, $member, 1500);

        $this->service->accept($receipt, $reviewer);

        $request->refresh();

        $this->assertSame(UpgradeRequestStatus::UnderReview, $request->status);
        $this->assertDatabaseHas('payment_receipts', [
            'id' => $receipt->id,
            'status' => PaymentReceiptStatus::Accepted->value,
            'reviewed_by' => $reviewer->id,
        ]);
    }

    public function test_reject_updates_receipt_only(): void
    {
        [$member, $reviewer, $request] = $this->createRequestPair();

        $receipt = $this->createReceipt($request, $member, 1500);

        $this->service->reject($receipt, $reviewer, 'Mismatch');

        $request->refresh();

        $this->assertSame(UpgradeRequestStatus::UnderReview, $request->status);
        $this->assertDatabaseHas('payment_receipts', [
            'id' => $receipt->id,
            'status' => PaymentReceiptStatus::Rejected->value,
            'reviewed_by' => $reviewer->id,
        ]);
    }

    /**
     * @return array{0: Member, 1: Member, 2: UpgradeRequest}
     */
    private function createRequestPair(): array
    {
        $memberUser = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $memberUser->id,
            'email' => $memberUser->email,
            'name' => $memberUser->name,
            'tier' => 'Explorer',
        ]);

        $adminUser = User::factory()->create();
        $reviewer = Member::query()->create([
            'user_id' => $adminUser->id,
            'email' => $adminUser->email,
            'name' => $adminUser->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        return [$member, $reviewer, $request];
    }

    private function createReceipt(UpgradeRequest $request, Member $member, float $amount): PaymentReceipt
    {
        return PaymentReceipt::query()->create([
            'upgrade_request_id' => $request->id,
            'member_id' => $member->id,
            'file_url' => 'member/request/receipt.jpg',
            'file_type' => 'image',
            'amount_claimed' => $amount,
            'status' => PaymentReceiptStatus::PendingReview,
            'submitted_at' => now(),
        ]);
    }
}
