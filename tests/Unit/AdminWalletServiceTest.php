<?php

namespace Tests\Unit;

use App\Exceptions\ApiDomainException;
use App\Models\Admin;
use App\Models\Member;
use App\Services\AdminWalletService;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWalletServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_fund_increases_balance(): void
    {
        $admin = Admin::factory()->create();
        $member = Member::factory()->create();

        app(AdminWalletService::class)->fund($member, 50.0, 'Manual top-up', $admin);

        $this->assertSame(50.0, $member->fresh()->balanceFloatNum);
    }

    public function test_debit_decreases_balance(): void
    {
        $admin = Admin::factory()->create();
        $member = Member::factory()->create();
        $member->depositFloat(100.0);

        app(AdminWalletService::class)->debit($member, 40.0, 'Manual debit', $admin);

        $this->assertSame(60.0, $member->fresh()->balanceFloatNum);
    }

    public function test_debit_blocks_insufficient_balance(): void
    {
        $member = Member::factory()->create();
        $member->depositFloat(10.0);

        $this->expectException(ApiDomainException::class);

        app(AdminWalletService::class)->debit($member, 40.0, 'Too much');
    }

    public function test_transfer_moves_funds_between_members(): void
    {
        $admin = Admin::factory()->create();
        $from = Member::factory()->create();
        $to = Member::factory()->create();
        $from->depositFloat(80.0);

        app(AdminWalletService::class)->transfer($from, $to, 25.0, 'Staff transfer', $admin);

        $this->assertSame(55.0, $from->fresh()->balanceFloatNum);
        $this->assertSame(25.0, $to->fresh()->balanceFloatNum);
    }

    public function test_clear_zeros_wallet_balance(): void
    {
        $admin = Admin::factory()->create();
        $member = Member::factory()->create();
        $member->depositFloat(75.0);

        app(AdminWalletService::class)->clear($member, 'Wipe balance', $admin);

        $this->assertSame(0.0, $member->fresh()->balanceFloatNum);
    }
}
