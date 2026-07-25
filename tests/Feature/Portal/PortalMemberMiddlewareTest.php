<?php

namespace Tests\Feature\Portal;

use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TESTING_CHECKLIST §1 / item 52 — portal.member middleware.
 */
class PortalMemberMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_dashboard_is_accessible_without_linked_member(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_portal_routes_redirect_to_dashboard_without_member(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect(route('dashboard'));
    }

    public function test_account_hub_is_accessible_without_linked_member(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/account')
                ->has('links')
            );
    }
}
