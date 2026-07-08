<?php

namespace Tests\Unit;

use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\MemberFeatureOverride;
use App\Models\User;
use App\Services\FeatureFlagService;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureFlagServiceTest extends TestCase
{
    use RefreshDatabase;

    private FeatureFlagService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
        $this->service = new FeatureFlagService;
    }

    public function test_global_flag_value_is_used_without_override(): void
    {
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => true]);

        $this->assertTrue($this->service->isEnabled('receipt_upload'));
    }

    public function test_member_override_wins_over_global_flag(): void
    {
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => false]);

        $member = $this->createMember();

        MemberFeatureOverride::query()->create([
            'member_id' => $member->id,
            'flag_key' => 'receipt_upload',
            'enabled' => true,
            'created_at' => now(),
        ]);

        $this->assertTrue($this->service->isEnabled('receipt_upload', $member));
    }

    public function test_resolved_for_member_excludes_admin_flags(): void
    {
        $member = $this->createMember();

        $resolved = $this->service->resolvedForMember($member);

        $this->assertArrayHasKey('receipt_upload', $resolved);
        $this->assertArrayNotHasKey('receipt_review_inbox', $resolved);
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
