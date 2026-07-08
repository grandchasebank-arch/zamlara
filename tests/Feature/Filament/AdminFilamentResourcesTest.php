<?php

namespace Tests\Feature\Filament;

use App\Enums\MemberRole;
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

    private function adminUser(): User
    {
        return User::factory()->create([
            'is_admin' => true,
            'email' => 'filament-admin@example.com',
        ]);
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

    public function test_admin_seeder_creates_linked_admin_member(): void
    {
        $this->seed(AdminSeeder::class);

        $user = User::query()->where('email', 'admin@example.com')->first();
        $member = Member::query()->where('user_id', $user->id)->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->is_admin);
        $this->assertNotNull($member);
        $this->assertSame(MemberRole::Admin, $member->role);
        $this->assertSame('admin@example.com', $member->email);
    }
}
