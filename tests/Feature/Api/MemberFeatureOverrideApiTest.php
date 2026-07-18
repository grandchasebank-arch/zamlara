<?php

namespace Tests\Feature\Api;

use App\Enums\MemberRole;
use App\Models\Admin;
use App\Models\Member;
use App\Models\MemberFeatureOverride;
use App\Models\User;
use App\Services\FeatureFlagService;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MemberFeatureOverrideApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
    }

    public function test_admin_can_set_and_clear_member_feature_override(): void
    {
        $adminUser = User::factory()->create();
        Admin::factory()->create(['email' => $adminUser->email, 'name' => $adminUser->name]);
        $adminMember = Member::query()->create([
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

        $this->putJson("/api/admin/members/{$target->id}/feature-overrides/receipt_upload", [
            'enabled' => true,
            'note' => 'Early access',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'flag_key' => 'receipt_upload',
                    'enabled' => true,
                    'set_by' => $adminMember->id,
                ],
            ]);

        $this->assertDatabaseHas('member_feature_overrides', [
            'member_id' => $target->id,
            'flag_key' => 'receipt_upload',
            'enabled' => true,
            'set_by' => $adminMember->id,
        ]);

        $service = new FeatureFlagService;
        $this->assertTrue($service->isEnabled('receipt_upload', $target));

        $this->getJson("/api/admin/members/{$target->id}/feature-overrides")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/admin/members/{$target->id}/feature-overrides/receipt_upload")
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['ok' => true],
            ]);

        $this->assertDatabaseMissing('member_feature_overrides', [
            'member_id' => $target->id,
            'flag_key' => 'receipt_upload',
        ]);
    }

    public function test_feature_override_routes_require_portal_admin(): void
    {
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

        $this->putJson("/api/admin/members/{$target->id}/feature-overrides/receipt_upload", [
            'enabled' => true,
        ])->assertForbidden();

        $this->assertSame(0, MemberFeatureOverride::query()->count());
    }
}
