<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserImpersonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_filament_staff_can_impersonate_user_without_losing_admin_session(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['name' => 'Portal User']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.switch-user', $target))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'You are logged in as Portal User!');

        $this->assertAuthenticatedAs($target, 'web');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_portal_user_cannot_impersonate_without_admin_guard(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get(route('admin.switch-user', $target))
            ->assertRedirect();

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($user, 'web');
    }
}
