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
        $this->service = app(UpgradeRequestService::class);
    }

    public function test_submit_creates_under_review_request_with_wallet_snapshot(): void
    {
        $member = $this->createMember(['wallet_balance' => 1500]);

        $request = $this->service->submit($member, 'Explorer', 'Pioneer');

        $this->assertSame(UpgradeRequestStatus::UnderReview, $request->status);
        $this->assertSame('1500.00', $request->funded_amount);
        $this->assertFalse($request->fully_funded);
    }

    public function test_submit_marks_fully_funded_when_wallet_covers_tier_price(): void
    {
        $member = $this->createMember(['wallet_balance' => 5000]);

        $request = $this->service->submit($member, 'Explorer', 'Pioneer');

        $this->assertTrue($request->fully_funded);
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

    public function test_cancel_only_allows_in_flight_statuses(): void
    {
        $member = $this->createMember();

        $request = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::Approved,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        $this->expectException(ApiDomainException::class);

        $this->service->cancel($member, $request);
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
}
