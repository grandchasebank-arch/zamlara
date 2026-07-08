<?php

namespace Tests\Feature\Api;

use App\Enums\UpgradeRequestStatus;
use App\Models\Member;
use App\Models\Settings;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpgradeRequestApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, SettingsSeeder::class]);
    }

    public function test_member_can_submit_list_and_cancel_upgrade_request(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Sanctum::actingAs($user);

        $create = $this->postJson('/api/upgrade-requests', [
            'to_tier' => 'Pioneer',
        ])
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'from_tier' => 'Explorer',
                    'to_tier' => 'Pioneer',
                    'status' => UpgradeRequestStatus::AwaitingPayment->value,
                ],
            ]);

        $requestId = $create->json('data.id');

        $this->getJson('/api/upgrade-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/upgrade-requests/{$requestId}")
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['message' => 'Request cancelled.'],
            ]);

        $this->assertDatabaseMissing('upgrade_requests', ['id' => $requestId]);
    }

    public function test_submit_returns_conflict_for_duplicate_in_flight_request(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/upgrade-requests', ['to_tier' => 'Pioneer'])->assertCreated();

        $this->postJson('/api/upgrade-requests', ['to_tier' => 'Pioneer'])
            ->assertStatus(409)
            ->assertJson([
                'success' => false,
                'code' => 'CONFLICT',
            ]);
    }

    public function test_submit_returns_forbidden_when_upgrades_disabled(): void
    {
        Settings::current()->update(['upgrade_enabled' => false]);

        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/upgrade-requests', ['to_tier' => 'Pioneer'])
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'code' => 'UPGRADE_DISABLED',
            ]);
    }
}
