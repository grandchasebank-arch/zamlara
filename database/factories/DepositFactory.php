<?php

namespace Database\Factories;

use App\Enums\DepositMethod;
use App\Models\Deposit;
use App\Models\Member;
use App\States\Deposit\Pending;
use App\States\Deposit\UnderReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deposit>
 */
class DepositFactory extends Factory
{
    protected $model = Deposit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'amount' => fake()->randomFloat(2, 100, 5000),
            'method' => fake()->randomElement(DepositMethod::selectable()),
            'proof_path' => fake()->uuid().'.jpg',
            'reference' => strtoupper(fake()->bothify('ZAML/????????-????')),
            'admin_note' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'open_slot' => null,
        ];
    }

    public function underReview(): static
    {
        return $this->state(function (array $attributes): array {
            return [
                'status' => UnderReview::class,
                'open_slot' => $attributes['member_id'] instanceof Member
                    ? $attributes['member_id']->id
                    : $attributes['member_id'],
            ];
        });
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => Pending::class,
        ]);
    }
}
