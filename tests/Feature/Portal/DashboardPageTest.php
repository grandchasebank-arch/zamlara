<?php

namespace Tests\Feature\Portal;

use App\Enums\UpgradeRequestStatus;
use App\Models\AppNotification;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
    }

    public function test_dashboard_shares_member_flags_and_unread_count(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'system',
            'title' => 'Welcome',
            'message' => 'Hello',
            'read' => false,
            'created_at' => now(),
        ]);

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'system',
            'title' => 'Read note',
            'message' => 'Done',
            'read' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/dashboard')
                ->where('member.email', $user->email)
                ->where('member.tier', 'Explorer')
                ->where('unreadNotificationCount', 1)
                ->has('featureFlags')
                ->has('upgradeRequests')
                ->has('recentDeposits')
                ->has('portalTheme.colors.primary')
                ->has('portalTheme.layout.max_width')
                ->has('portalTheme.mobile_nav.items')
                ->has('portalTheme.dashboard.stats')
                ->has('portalTheme.dashboard.quick_actions')
                ->where('portalTheme.mobile_nav.variant', 'flat')
            );
    }

    public function test_dashboard_includes_recent_deposits(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Deposit::factory()->for($member)->create([
            'amount' => 100,
            'status' => 'confirmed',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/dashboard')
                ->has('recentDeposits', 1)
                ->where('recentDeposits.0.amount', fn ($amount) => (float) $amount === 100.0)
            );
    }

    public function test_dashboard_includes_member_upgrade_requests(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/dashboard')
                ->has('upgradeRequests', 1)
                ->where('upgradeRequests.0.to_tier', 'Pioneer')
            );
    }
}
