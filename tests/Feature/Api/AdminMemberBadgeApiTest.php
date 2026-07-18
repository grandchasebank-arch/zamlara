<?php

namespace Tests\Feature\Api;

use App\Enums\MemberRole;
use App\Models\Admin;
use App\Models\Badge;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminMemberBadgeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_badge_assign_requires_portal_admin(): void
    {
        $this->seed(TierSeeder::class);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $target = Member::query()->create([
            'email' => 'target@example.com',
            'name' => 'Target Member',
            'tier' => 'Explorer',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/admin/members/{$target->id}/badge", [
            'badge_id' => '00000000-0000-0000-0000-000000000001',
        ])->assertForbidden();

        $this->assertNull($member->fresh()->badge_id);
    }

    public function test_admin_can_assign_and_clear_member_badge(): void
    {
        $this->seed([TierSeeder::class, BadgeSeeder::class]);

        $badgeId = Badge::query()->value('id');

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
        ]);

        Sanctum::actingAs($adminUser);

        $this->putJson("/api/admin/members/{$target->id}/badge", [
            'badge_id' => $badgeId,
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'badge_id' => $badgeId,
                ],
            ]);

        $this->assertDatabaseHas('members', [
            'id' => $target->id,
            'badge_id' => $badgeId,
        ]);

        $this->deleteJson("/api/admin/members/{$target->id}/badge")
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'badge_id' => null,
                ],
            ]);

        $this->assertDatabaseHas('members', [
            'id' => $target->id,
            'badge_id' => null,
        ]);
    }

    public function test_badge_assign_validates_badge_id(): void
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
        ]);

        Sanctum::actingAs($adminUser);

        $this->putJson("/api/admin/members/{$target->id}/badge", [
            'badge_id' => '00000000-0000-0000-0000-000000009999',
        ])
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'code' => 'VALIDATION_ERROR',
            ]);
    }
}
