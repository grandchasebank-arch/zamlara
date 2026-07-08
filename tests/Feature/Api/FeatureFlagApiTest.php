<?php

namespace Tests\Feature\Api;

use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\MemberFeatureOverride;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeatureFlagApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_feature_flags_require_authentication(): void
    {
        $this->getJson('/api/feature-flags')->assertUnauthorized();
    }

    public function test_feature_flags_require_linked_member(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/feature-flags')
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'code' => 'FORBIDDEN',
            ]);
    }

    public function test_feature_flags_return_resolved_values_for_current_member(): void
    {
        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => false]);

        MemberFeatureOverride::query()->create([
            'member_id' => $member->id,
            'flag_key' => 'receipt_upload',
            'enabled' => true,
            'created_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/feature-flags')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'receipt_upload' => true,
                ],
            ])
            ->assertJsonMissingPath('data.receipt_review_inbox');
    }
}
