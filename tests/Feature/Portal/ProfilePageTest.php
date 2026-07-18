<?php

namespace Tests\Feature\Portal;

use App\Models\Member;
use App\Models\User;
use App\Support\MemberName;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
    }

    public function test_profile_page_renders_for_member(): void
    {
        [$user] = $this->createPortalUser();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('portal/profile')->has('member'));
    }

    public function test_member_can_update_profile(): void
    {
        [$user, $member] = $this->createPortalUser();

        $this->actingAs($user)
            ->patch('/profile', [
                'first_name' => 'Updated',
                'last_name' => 'Name',
                'title' => 'Engineer',
                'location' => 'Texas',
            ])
            ->assertRedirect(route('portal.profile'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'name' => 'Updated Name',
            'title' => 'Engineer',
            'location' => 'Texas',
        ]);
    }

    public function test_member_can_upload_avatar(): void
    {
        [$user, $member] = $this->createPortalUser();
        Storage::fake('public');

        $file = \Illuminate\Http\UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $this->actingAs($user)
            ->patch('/profile', [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'title' => null,
                'location' => null,
                'avatar' => $file,
            ])
            ->assertRedirect(route('portal.profile'));

        $member->refresh();
        $this->assertNotNull($member->avatar_url);
        $this->assertStringContainsString('avatars/', $member->avatar_url);
    }

    /**
     * @return array{0: User, 1: Member}
     */
    private function createPortalUser(): array
    {
        $user = User::factory()->create();
        $parts = MemberName::split($user->name);

        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'first_name' => $parts['first_name'],
            'last_name' => $parts['last_name'],
            'tier' => 'Explorer',
        ]);

        return [$user, $member];
    }
}
