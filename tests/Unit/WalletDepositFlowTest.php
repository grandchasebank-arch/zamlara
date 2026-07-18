<?php

namespace Tests\Unit;

use App\Enums\DepositMethod;
use App\Enums\MemberRole;
use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Models\Deposit;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\Services\DepositService;
use App\Services\UpgradeFundingService;
use App\Services\UpgradeRequestService;
use App\States\Deposit\UnderReview;
use Bavix\Wallet\Exceptions\InsufficientFunds;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WalletDepositFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
        Storage::fake(config('deposits.disk'));
    }

    public function test_confirmed_deposit_credits_wallet_and_marks_upgrade_fully_funded(): void
    {
        $member = $this->createMember();
        $reviewer = $this->createReviewer();

        $upgrade = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        $deposit = Deposit::factory()->for($member)->create([
            'amount' => 4000,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proof.jpg',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        app(DepositService::class)->approve($deposit, $reviewer);

        $member->refresh();
        $upgrade->refresh();

        $this->assertSame(4000.0, $member->balanceFloatNum);
        $this->assertTrue($upgrade->fully_funded);
    }

    public function test_wallet_withdraw_blocks_insufficient_balance(): void
    {
        $member = $this->createMember(['wallet_balance' => 100]);

        $this->expectException(InsufficientFunds::class);

        $member->withdrawFloat(4000);
    }

    public function test_deposit_submit_blocks_second_open_deposit_when_concurrent_disabled(): void
    {
        FeatureFlag::query()->where('key', 'concurrent_deposits')->update(['enabled' => false]);

        $member = $this->createMember();

        Deposit::factory()->for($member)->create([
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $file = UploadedFile::fake()->image('proof.jpg');

        $this->expectException(ApiDomainException::class);

        app(DepositService::class)->submit(
            $member,
            DepositMethod::BankTransfer,
            500,
            $file,
            'REF-123',
        );
    }

    public function test_deposit_submit_allows_second_open_deposit_when_concurrent_enabled(): void
    {
        FeatureFlag::query()->where('key', 'concurrent_deposits')->update(['enabled' => true]);

        $member = $this->createMember();

        Deposit::factory()->for($member)->create([
            'method' => DepositMethod::BankTransfer,
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $file = UploadedFile::fake()->image('proof.jpg');

        $second = app(DepositService::class)->submit(
            $member,
            DepositMethod::Usdt,
            500,
            $file,
            'REF-456',
        );

        $this->assertNotNull($second->open_slot);
        $this->assertSame(2, Deposit::query()->where('member_id', $member->id)->whereNotNull('open_slot')->count());
    }

    public function test_upgrade_funding_shortfall_uses_live_wallet_balance(): void
    {
        $member = $this->createMember(['wallet_balance' => 500]);

        $upgrade = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        $shortfall = app(UpgradeFundingService::class)->shortfall($upgrade, $member);

        $this->assertSame(3500.0, $shortfall);
    }

    public function test_deposit_confirm_then_upgrade_approve_debits_wallet(): void
    {
        $member = $this->createMember();
        $reviewer = $this->createReviewer();

        $member->depositFloat(1000);

        $deposit = Deposit::factory()->for($member)->create([
            'amount' => 3000,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proof.jpg',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        app(DepositService::class)->approve($deposit, $reviewer);

        $member->refresh();
        $this->assertSame(4000.0, $member->balanceFloatNum);

        $upgrade = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 4000,
            'fully_funded' => true,
        ]);

        app(UpgradeRequestService::class)->applyApprovedUpgrade($upgrade, $reviewer);

        $member->refresh();

        $this->assertSame(0.0, $member->balanceFloatNum);
        $this->assertSame('Pioneer', $member->tier);
        $this->assertDatabaseCount('transactions', 3);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createMember(array $overrides = []): Member
    {
        $user = User::factory()->create();
        $initialBalance = (float) ($overrides['wallet_balance'] ?? 0);
        unset($overrides['wallet_balance']);

        $member = Member::query()->create(array_merge([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ], $overrides));

        if ($initialBalance > 0) {
            $member->depositFloat($initialBalance);
            $member->refresh();
        }

        return $member;
    }

    private function createReviewer(): Member
    {
        $user = User::factory()->create();

        return Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);
    }
}
