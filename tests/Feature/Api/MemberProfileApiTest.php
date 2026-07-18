<?php

namespace Tests\Feature\Api;

use App\Models\Member;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MemberProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_profile_requires_authentication(): void
    {
        $this->getJson('/api/members/me')->assertUnauthorized();
    }

    public function test_member_can_view_own_profile(): void
    {
        $this->seed(TierSeeder::class);

        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
            'title' => 'Mission Specialist',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/members/me')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => $user->email,
                    'name' => $user->name,
                    'tier' => 'Explorer',
                    'title' => 'Mission Specialist',
                ],
            ]);
    }

    public function test_member_can_update_own_profile(): void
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

        $this->patchJson('/api/members/me', [
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'location' => 'Starbase',
            'avatar_url' => 'https://cdn.example.com/avatar.png',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'first_name' => 'Updated',
                    'last_name' => 'Name',
                    'name' => 'Updated Name',
                    'location' => 'Starbase',
                    'avatar_url' => 'https://cdn.example.com/avatar.png',
                ],
            ]);

        $this->assertDatabaseHas('members', [
            'user_id' => $user->id,
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'name' => 'Updated Name',
            'location' => 'Starbase',
        ]);
    }

    public function test_member_profile_update_returns_validation_errors_in_envelope(): void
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

        $this->patchJson('/api/members/me', [
            'avatar_url' => 'not-a-url',
        ])
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'code' => 'VALIDATION_ERROR',
            ])
            ->assertJsonStructure([
                'data' => ['fields' => ['avatar_url']],
            ]);
    }
}
