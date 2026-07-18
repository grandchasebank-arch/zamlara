<?php

namespace Tests\Feature\Auth;

use App\Enums\MemberRole;
use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Section 1 of TESTING_CHECKLIST.md — auth / gate separation.
 */
class GateSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_filament_only_staff_can_access_filament_without_member_row(): void
    {
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin')
            ->get('/admin')
            ->assertSuccessful();
    }

    public function test_portal_user_without_admin_row_receives_403_on_portal_admin_api(): void
    {
        $user = User::factory()->create();

        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/admin/members')
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'code' => 'FORBIDDEN',
            ]);
    }

    public function test_staff_with_matching_admin_email_can_access_filament_and_portal_admin_api(): void
    {
        $user = User::factory()->create();
        Admin::factory()->create([
            'email' => $user->email,
            'name' => $user->name,
        ]);

        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Member,
        ]);

        $admin = Admin::query()->where('email', $user->email)->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertSuccessful();

        Sanctum::actingAs($user);

        $this->getJson('/api/admin/members')
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_non_admin_user_cannot_access_filament(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin');

        $this->assertTrue(
            $response->isRedirect() || $response->getStatusCode() === 403,
            'Expected redirect or 403 for non-admin Filament access.',
        );
    }

    public function test_member_without_staff_row_receives_403_on_portal_admin_api(): void
    {
        $user = User::factory()->create();

        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Member,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/admin/members')
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'code' => 'FORBIDDEN',
            ]);
    }
}
