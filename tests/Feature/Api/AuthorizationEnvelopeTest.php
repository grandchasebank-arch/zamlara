<?php

namespace Tests\Feature\Api;

use App\Enums\UpgradeRequestStatus;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationEnvelopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, SettingsSeeder::class]);
    }

    public function test_policy_denial_on_api_uses_envelope(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $otherMember = Member::query()->create([
            'email' => 'other@example.com',
            'name' => 'Other Member',
            'tier' => 'Explorer',
        ]);

        $upgradeRequest = UpgradeRequest::query()->create([
            'member_id' => $otherMember->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::AwaitingPayment,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/upgrade-requests/{$upgradeRequest->id}")
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'error' => 'You do not have permission to perform this action.',
                'code' => 'FORBIDDEN',
            ]);
    }
}
