<?php

namespace Tests\Unit;

use App\Enums\DepositMethod;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\User;
use App\States\Deposit\UnderReview;
use App\Support\MemberNotificationCopy;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberNotificationCopyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TierSeeder::class);
    }

    public function test_deposit_copy_covers_review_confirm_and_reject(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $deposit = Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 2500,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proofs/a.jpg',
            'reference' => 'ZAML/COPY-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
            'admin_note' => 'Blurry photo',
        ]);

        $review = MemberNotificationCopy::deposit('under_review', $deposit);
        $this->assertSame('Deposit Received', $review['title']);
        $this->assertStringContainsString('under review', $review['message']);

        $confirmed = MemberNotificationCopy::deposit('confirmed', $deposit);
        $this->assertSame('Deposit Confirmed', $confirmed['title']);
        $this->assertStringContainsString('wallet balance', $confirmed['message']);

        $rejected = MemberNotificationCopy::deposit('rejected', $deposit);
        $this->assertSame('Deposit Not Approved', $rejected['title']);
        $this->assertStringContainsString('Reason: Blurry photo', $rejected['message']);
    }

    public function test_upgrade_and_receipt_copy_use_clear_titles(): void
    {
        $approved = MemberNotificationCopy::upgrade(UpgradeRequestStatus::Approved);
        $this->assertSame('Upgrade Approved', $approved['title']);

        $rejected = MemberNotificationCopy::upgrade(UpgradeRequestStatus::Rejected, 'Missing docs');
        $this->assertSame('Upgrade Not Approved', $rejected['title']);
        $this->assertStringContainsString('Reason: Missing docs', $rejected['message']);

        $accepted = MemberNotificationCopy::receipt(PaymentReceiptStatus::Accepted);
        $this->assertSame('Upgrade Payment Proof Accepted', $accepted['title']);
        $this->assertStringContainsString('Upgrades', $accepted['message']);

        $denied = MemberNotificationCopy::receipt(PaymentReceiptStatus::Rejected, 'Unreadable');
        $this->assertSame('Upgrade Payment Proof Not Verified', $denied['title']);
        $this->assertStringContainsString('Reason: Unreadable', $denied['message']);
    }
}
