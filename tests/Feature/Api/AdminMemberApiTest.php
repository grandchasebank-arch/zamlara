<?php

namespace Tests\Feature\Api;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminMemberApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_member_routes_require_portal_admin(): void
    {
        $this->seed(TierSeeder::class);

        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/admin/members')->assertForbidden();
    }

    public function test_admin_can_list_and_search_members(): void
    {
        $this->seed(TierSeeder::class);

        $adminUser = User::factory()->create();
        Admin::factory()->create(['email' => $adminUser->email, 'name' => $adminUser->name]);
        Member::query()->create([
            'user_id' => $adminUser->id,
            'email' => $adminUser->email,
            'name' => $adminUser->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);

        Member::query()->create([
            'email' => 'alice@example.com',
            'name' => 'Alice Member',
            'tier' => 'Explorer',
        ]);

        Member::query()->create([
            'email' => 'bob@example.com',
            'name' => 'Bob Member',
            'tier' => 'Pioneer',
        ]);

        Sanctum::actingAs($adminUser);

        $this->getJson('/api/admin/members')
            ->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/admin/members?search=alice')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'alice@example.com');
    }

    public function test_admin_can_change_status_and_tier_but_not_role_via_api(): void
    {
        $this->seed(TierSeeder::class);

        $adminUser = User::factory()->create();
        Admin::factory()->create(['email' => $adminUser->email, 'name' => $adminUser->name]);
        Member::query()->create([
            'user_id' => $adminUser->id,
            'email' => $adminUser->email,
            'name' => $adminUser->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);

        $target = Member::query()->create([
            'email' => 'target@example.com',
            'name' => 'Target Member',
            'tier' => 'Explorer',
            'status' => MemberStatus::Inactive,
            'role' => MemberRole::Member,
        ]);

        Sanctum::actingAs($adminUser);

        $this->patchJson("/api/admin/members/{$target->id}", [
            'role' => MemberRole::Admin->value,
            'status' => MemberStatus::Active->value,
            'tier' => 'Pioneer',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'role' => MemberRole::Member->value,
                    'status' => MemberStatus::Active->value,
                    'tier' => 'Pioneer',
                    'display_level' => 'Level 2 Pioneer',
                ],
            ]);

        $this->assertDatabaseHas('members', [
            'id' => $target->id,
            'role' => MemberRole::Member->value,
            'status' => MemberStatus::Active->value,
            'tier' => 'Pioneer',
            'display_level' => 'Level 2 Pioneer',
        ]);
    }
}
