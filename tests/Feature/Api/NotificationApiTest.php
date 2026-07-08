<?php

namespace Tests\Feature\Api;

use App\Models\AppNotification;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_require_authentication(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
    }

    public function test_member_can_list_own_notifications(): void
    {
        $this->seed(TierSeeder::class);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Upgrade Request Approved',
            'message' => 'Your tier upgrade has been approved.',
            'read' => false,
            'created_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kind', 'upgrade')
            ->assertJsonPath('data.0.unread', true);
    }

    public function test_member_can_mark_notification_read(): void
    {
        $this->seed(TierSeeder::class);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $notification = AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'Awaiting Payment',
            'message' => 'Upload your receipt once paid.',
            'read' => false,
            'created_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->patchJson("/api/notifications/{$notification->id}", ['read' => true])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'unread' => false,
                ],
            ]);

        $this->assertTrue($notification->fresh()->read);
    }

    public function test_member_can_mark_all_notifications_read(): void
    {
        $this->seed(TierSeeder::class);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'upgrade',
            'title' => 'One',
            'message' => 'First',
            'read' => false,
            'created_at' => now(),
        ]);

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'receipt',
            'title' => 'Two',
            'message' => 'Second',
            'read' => false,
            'created_at' => now()->subMinute(),
        ]);

        Sanctum::actingAs($user);

        $this->patchJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['ok' => true],
            ]);

        $this->assertSame(0, AppNotification::query()->where('member_id', $member->id)->where('read', false)->count());
    }

    public function test_member_cannot_update_another_members_notification(): void
    {
        $this->seed(TierSeeder::class);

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

        $notification = AppNotification::query()->create([
            'member_id' => $otherMember->id,
            'type' => 'upgrade',
            'title' => 'Private',
            'message' => 'Not yours',
            'read' => false,
            'created_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->patchJson("/api/notifications/{$notification->id}", ['read' => true])
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'code' => 'NOT_FOUND',
            ]);
    }
}
