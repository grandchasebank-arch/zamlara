<?php

namespace Database\Factories;

use App\Enums\UpgradeRequestStatus;
use App\Models\Member;
use App\Models\Tier;
use App\Models\UpgradeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UpgradeRequest>
 */
class UpgradeRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fromTier = fake()->randomElement(['Explorer', 'Pioneer']);
        $toTier = $fromTier === 'Explorer' ? 'Pioneer' : 'Vanguard';
        $tierPrice = (float) (Tier::query()->where('name', $toTier)->value('price') ?? 4000);

        return [
            'member_id' => Member::factory(),
            'reviewed_by' => null,
            'from_tier' => $fromTier,
            'to_tier' => $toTier,
            'status' => fake()->randomElement(UpgradeRequestStatus::cases()),
            'funded_amount' => fake()->randomFloat(2, 0, $tierPrice),
            'fully_funded' => false,
            'admin_notes' => null,
            'reviewed_at' => null,
        ];
    }

    public function underReview(): static
    {
        return $this->state(fn (): array => [
            'status' => UpgradeRequestStatus::UnderReview,
        ]);
    }

    public function fullyFunded(): static
    {
        return $this->state(function (array $attributes): array {
            $toTier = $attributes['to_tier'] ?? 'Pioneer';
            $tierPrice = (float) (Tier::query()->where('name', $toTier)->value('price') ?? 4000);

            return [
                'status' => UpgradeRequestStatus::UnderReview,
                'funded_amount' => $tierPrice,
                'fully_funded' => true,
            ];
        });
    }

    public function approved(): static
    {
        return $this->state(function (array $attributes): array {
            $toTier = $attributes['to_tier'] ?? 'Pioneer';
            $tierPrice = (float) (Tier::query()->where('name', $toTier)->value('price') ?? 4000);

            return [
                'status' => UpgradeRequestStatus::Approved,
                'funded_amount' => $tierPrice,
                'fully_funded' => true,
                'reviewed_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        });
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => UpgradeRequestStatus::Rejected,
            'admin_notes' => fake()->sentence(),
            'reviewed_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ]);
    }
}
