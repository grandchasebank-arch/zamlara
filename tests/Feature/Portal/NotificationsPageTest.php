<?php

namespace Tests\Feature\Portal;

use App\Models\AppNotification;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
    }

    public function test_notifications_json_returns_member_notifications(): void
    {
        [$user, $member] = $this->createPortalUser();

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'system',
            'title' => 'Hello',
            'message' => 'Welcome',
            'read' => false,
            'created_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson('/notifications')
            ->assertOk()
            ->assertJsonPath('notifications.0.title', 'Hello')
            ->assertJsonCount(1, 'notifications');
    }

    public function test_notifications_browser_visit_redirects_to_dashboard(): void
    {
        [$user] = $this->createPortalUser();

        $this->actingAs($user)
            ->get('/notifications')
            ->assertRedirect(route('dashboard'));
    }

    public function test_member_can_mark_notification_read_and_read_all(): void
    {
        [$user, $member] = $this->createPortalUser();

        $first = AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'system',
            'title' => 'One',
            'message' => 'First',
            'read' => false,
            'created_at' => now(),
        ]);

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'system',
            'title' => 'Two',
            'message' => 'Second',
            'read' => false,
            'created_at' => now(),
        ]);

        $this->actingAs($user)
            ->patchJson("/notifications/{$first->id}")
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('app_notifications', [
            'id' => $first->id,
            'read' => true,
        ]);

        $this->actingAs($user)
            ->patchJson('/notifications/read-all')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(
            0,
            AppNotification::query()->where('member_id', $member->id)->where('read', false)->count(),
        );
    }

    /**
     * @return array{0: User, 1: Member}
     */
    private function createPortalUser(): array
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        return [$user, $member];
    }
}
