<?php

namespace Database\Seeders;

use App\Enums\MemberClearance;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUser = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => 'password',
                'email_verified_at' => now(),
                'is_admin' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'email_verified_at' => now(),
                'is_admin' => false,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'email_verified_at' => now(),
                'is_admin' => false,
            ],
        );

        $testUser = User::query()->where('email', 'test@example.com')->firstOrFail();

        Member::query()->updateOrCreate(
            ['email' => $testUser->email],
            [
                'user_id' => $testUser->id,
                'name' => $testUser->name,
                'tier' => 'Explorer',
                'status' => MemberStatus::Active,
                'role' => MemberRole::Member,
                'clearance' => MemberClearance::Full,
            ],
        );

        Member::query()->updateOrCreate(
            ['email' => $adminUser->email],
            [
                'user_id' => $adminUser->id,
                'name' => $adminUser->name,
                'tier' => 'Explorer',
                'status' => MemberStatus::Active,
                'role' => MemberRole::Admin,
                'clearance' => MemberClearance::Internal,
            ],
        );

        $categories = [
            ['name' => 'General', 'slug' => 'general', 'sort_order' => 1],
            ['name' => 'News', 'slug' => 'news', 'sort_order' => 2],
            ['name' => 'Guides', 'slug' => 'guides', 'sort_order' => 3],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'sort_order' => $category['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}
