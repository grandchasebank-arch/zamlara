<?php

namespace Database\Factories;

use App\Enums\MemberClearance;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @var array<string, string>
     */
    private const TIER_LABELS = [
        'Explorer' => 'Level 1 Applicant',
        'Pioneer' => 'Level 2 Pioneer',
        'Vanguard' => 'Level 3 Vanguard',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tier = fake()->randomElement(array_keys(self::TIER_LABELS));

        return [
            'user_id' => User::factory(),
            'badge_id' => null,
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'tier' => $tier,
            'display_level' => self::TIER_LABELS[$tier],
            'status' => fake()->randomElement(MemberStatus::cases()),
            'role' => MemberRole::Member,
            'clearance' => fake()->randomElement(MemberClearance::cases()),
            'title' => fake()->optional(0.7)->jobTitle(),
            'location' => fake()->optional(0.6)->city().', '.fake()->stateAbbr(),
            'member_since' => fake()->optional(0.8)->dateTimeBetween('-4 years', '-1 month'),
            'avatar_url' => fake()->optional(0.3)->imageUrl(256, 256, 'people'),
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
        ]);
    }

    public function explorer(): static
    {
        return $this->tier('Explorer');
    }

    public function pioneer(): static
    {
        return $this->tier('Pioneer');
    }

    public function vanguard(): static
    {
        return $this->tier('Vanguard');
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => MemberStatus::Active,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => MemberStatus::Inactive,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => MemberRole::Admin,
            'status' => MemberStatus::Active,
        ]);
    }

    public function tier(string $tierName): static
    {
        return $this->state(fn (): array => [
            'tier' => $tierName,
            'display_level' => self::TIER_LABELS[$tierName] ?? $tierName,
        ]);
    }
}
