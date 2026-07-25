<?php

namespace Tests\Feature\Portal;

use App\Models\Member;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
    }

    public function test_account_hub_lists_profile_and_settings_links_for_member(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/account')
                ->has('links')
                ->where('links.0.key', 'profile')
                ->where('links.0.href', '/profile')
            );
    }

    public function test_mobile_nav_includes_four_flat_tabs_for_member(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('portalTheme.mobile_nav.variant', 'flat')
                ->where('portalTheme.mobile_nav.items.0.key', 'home')
                ->where('portalTheme.mobile_nav.items.1.key', 'deposits')
                ->where('portalTheme.mobile_nav.items.2.key', 'upgrades')
                ->where('portalTheme.mobile_nav.items.3.key', 'account')
                ->where('portalTheme.mobile_nav.visible_on_components', fn ($components) => collect($components)->contains('portal/account')
                    && ! collect($components)->contains('portal/profile'))
            );
    }
}
