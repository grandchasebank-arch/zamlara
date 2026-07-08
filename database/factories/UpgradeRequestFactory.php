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
        $totalAmount = Tier::query()->where('name', $toTier)->value('price') ?? 4000;

        return [
            'member_id' => Member::factory(),
            'reviewed_by' => null,
            'from_tier' => $fromTier,
            'to_tier' => $toTier,
            'status' => fake()->randomElement(UpgradeRequestStatus::cases()),
            'payment_reference' => fake()->optional(0.4)->bothify('PAY-####-????'),
            'payment_verified' => false,
            'admin_notes' => null,
            'reviewed_at' => null,
            'total_amount' => $totalAmount,
            'amount_paid' => 0,
        ];
    }

    public function awaitingPayment(): static
    {
        return $this->state(fn (): array => [
            'status' => UpgradeRequestStatus::AwaitingPayment,
            'amount_paid' => 0,
        ]);
    }

    public function paymentSubmitted(): static
    {
        return $this->state(fn (): array => [
            'status' => UpgradeRequestStatus::PaymentSubmitted,
            'amount_paid' => 0,
        ]);
    }

    public function partiallyPaid(): static
    {
        return $this->state(function (array $attributes): array {
            $total = (float) ($attributes['total_amount'] ?? 4000);

            return [
                'status' => UpgradeRequestStatus::PartiallyPaid,
                'amount_paid' => fake()->randomFloat(2, $total * 0.2, $total * 0.8),
            ];
        });
    }

    public function underReview(): static
    {
        return $this->state(fn (): array => [
            'status' => UpgradeRequestStatus::UnderReview,
        ]);
    }

    public function approved(): static
    {
        return $this->state(function (array $attributes): array {
            $total = (float) ($attributes['total_amount'] ?? 4000);

            return [
                'status' => UpgradeRequestStatus::Approved,
                'amount_paid' => $total,
                'payment_verified' => true,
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
