<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use App\Support\AdminMember;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMemberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, SettingsSeeder::class]);
    }

    public function test_resolves_member_from_admin_guard_by_email(): void
    {
        $admin = Admin::factory()->create(['email' => 'staff@example.com']);

        $user = User::factory()->create(['email' => 'staff@example.com']);
        $member = Member::factory()->forUser($user)->create(['email' => 'staff@example.com']);

        $this->actingAs($admin, 'admin');

        $this->assertTrue($member->is(AdminMember::resolve()));
    }

    public function test_returns_null_when_admin_has_no_linked_member(): void
    {
        $admin = Admin::factory()->create(['email' => 'orphan-admin@example.com']);

        $this->actingAs($admin, 'admin');

        $this->assertNull(AdminMember::resolve());
    }
}
