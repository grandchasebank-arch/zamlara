<?php

namespace Tests\Feature\Filament;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFilamentResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            TierSeeder::class,
            SettingsSeeder::class,
        ]);
    }

    private function adminUser(): Admin
    {
        return Admin::factory()->create([
            'email' => 'filament-admin@example.com',
        ]);
    }

    public function test_dashboard_shows_grandbank_style_stats_and_quick_actions(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin')
            ->assertSuccessful()
            ->assertSee('Users')
            ->assertSee('Pending deposits')
            ->assertSee('Pending applications')
            ->assertSee('Pending receipts')
            ->assertSee('Unread notifications')
            ->assertSee('Quick actions')
            ->assertSee('Manage Users')
            ->assertSee('Review Upgrades')
            ->assertSee('Send Notification');
    }

    public function test_tier_resource_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/tiers')
            ->assertSuccessful();
    }

    public function test_badge_resource_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/badges')
            ->assertSuccessful();
    }

    public function test_member_resource_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/members')
            ->assertSuccessful();
    }

    public function test_upgrade_request_resource_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/upgrade-requests')
            ->assertSuccessful();
    }

    public function test_deposit_resource_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/deposits')
            ->assertSuccessful();
    }

    public function test_feature_flag_resource_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/feature-flags')
            ->assertSuccessful();
    }

    public function test_settings_page_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/settings')
            ->assertSuccessful();
    }

    public function test_notification_resource_is_accessible(): void
    {
        $this->actingAs($this->adminUser(), 'admin')
            ->get('/admin/app-notifications')
            ->assertSuccessful();
    }

    public function test_admin_seeder_creates_staff_and_linked_portal_member(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = Admin::query()->where('email', 'admin@example.com')->first();
        $user = User::query()->where('email', 'admin@example.com')->first();
        $member = Member::query()->where('email', 'admin@example.com')->first();

        $this->assertNotNull($admin);
        $this->assertSame('active', $admin->status);
        $this->assertNotNull($user);
        $this->assertNotNull($member);
        $this->assertSame($user->id, $member->user_id);
    }
}
