<?php

namespace Tests\Unit;

use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Models\Member;
use App\Models\Settings;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\Services\UpgradeRequestService;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpgradeRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    private UpgradeRequestService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, SettingsSeeder::class]);
        $this->service = new UpgradeRequestService;
    }

    public function test_submit_creates_awaiting_payment_request(): void
    {
        $member = $this->createMember();

        $request = $this->service->submit($member, 'Explorer', 'Pioneer');

        $this->assertSame(UpgradeRequestStatus::AwaitingPayment, $request->status);
        $this->assertSame('4000.00', $request->total_amount);
    }

    public function test_submit_rejects_when_upgrades_disabled(): void
    {
        Settings::current()->update(['upgrade_enabled' => false]);
        $member = $this->createMember();

        $this->expectException(ApiDomainException::class);
        $this->expectExceptionMessage('Upgrades are temporarily disabled.');

        $this->service->submit($member, 'Explorer', 'Pioneer');
    }

    public function test_submit_rejects_lower_or_equal_tier_rank(): void
    {
        $member = $this->createMember();

        try {
            $this->service->submit($member, 'Pioneer', 'Explorer');
            $this->fail('Expected ApiDomainException was not thrown.');
        } catch (ApiDomainException $exception) {
            $this->assertSame('TIER_RANK_TOO_LOW', $exception->errorCode);
        }
    }

    public function test_submit_rejects_duplicate_in_flight_request_for_same_tier(): void
    {
        $member = $this->createMember();

        $this->service->submit($member, 'Explorer', 'Pioneer');

        try {
            $this->service->submit($member, 'Explorer', 'Pioneer');
            $this->fail('Expected ApiDomainException was not thrown.');
        } catch (ApiDomainException $exception) {
            $this->assertSame('CONFLICT', $exception->errorCode);
            $this->assertSame(409, $exception->status);
        }
    }

    public function test_cancel_only_allows_early_stage_statuses(): void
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

        $this->expectException(ApiDomainException::class);

        $this->service->cancel($member, $request);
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
