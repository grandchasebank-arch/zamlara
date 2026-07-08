<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\ProfitDistribution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfitDistribution>
 */
class ProfitDistributionFactory extends Factory
{
    /**
     * @var list<string>
     */
    private const STATUSES = ['PENDING', 'PAID', 'PROCESSING'];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tier = fake()->randomElement(['Explorer', 'Pioneer', 'Vanguard']);
        $status = fake()->randomElement(self::STATUSES);
        $period = fake()->dateTimeBetween('-18 months', '-1 month');

        return [
            'member_id' => Member::factory(),
            'amount' => fake()->randomFloat(2, 250, 15000),
            'period_month' => $period->format('Y-m-01'),
            'tier_at_time' => $tier,
            'status' => $status,
            'paid_at' => $status === 'PAID' ? fake()->dateTimeBetween($period, 'now') : null,
            'notes' => fake()->optional(0.4)->sentence(),
            'created_at' => $period,
        ];
    }

    public function paid(): static
    {
        return $this->state(function (array $attributes): array {
            $period = $attributes['period_month'] ?? now()->subMonths(2);

            return [
                'status' => 'PAID',
                'paid_at' => fake()->dateTimeBetween($period, 'now'),
            ];
        });
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => 'PENDING',
            'paid_at' => null,
        ]);
    }
}
