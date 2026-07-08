<?php

namespace Tests\Feature\Auth;

use App\Enums\MemberRole;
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
        $staff = User::factory()->admin()->create();

        $this->assertNull($staff->member);

        $this->actingAs($staff, 'admin')
            ->get('/admin')
            ->assertSuccessful();
    }

    public function test_filament_only_staff_receives_403_on_portal_admin_api(): void
    {
        $staff = User::factory()->admin()->create();

        $this->assertNull($staff->member);

        Sanctum::actingAs($staff);

        $this->getJson('/api/admin/members')
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'code' => 'FORBIDDEN',
            ]);
    }

    public function test_staff_with_admin_member_can_access_filament_and_portal_admin_api(): void
    {
        $user = User::factory()->admin()->create();

        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);

        $this->actingAs($user, 'admin')
            ->get('/admin')
            ->assertSuccessful();

        Sanctum::actingAs($user);

        $this->getJson('/api/admin/members')
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_non_admin_user_cannot_access_filament(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get('/admin');

        $this->assertTrue(
            $response->isRedirect() || $response->getStatusCode() === 403,
            'Expected redirect or 403 for non-admin Filament access.',
        );
    }

    public function test_member_role_member_receives_403_on_portal_admin_api(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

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
