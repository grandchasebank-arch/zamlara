<?php

namespace Database\Factories;

use App\Models\AppNotification;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppNotification>
 */
class AppNotificationFactory extends Factory
{
    /**
     * @var list<string>
     */
    private const TYPES = ['system', 'upgrade', 'receipt'];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(self::TYPES);

        return [
            'member_id' => Member::factory(),
            'type' => $type,
            'title' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'read' => fake()->boolean(40),
            'created_at' => fake()->dateTimeBetween('-90 days', 'now'),
        ];
    }

    public function unread(): static
    {
        return $this->state(fn (): array => [
            'read' => false,
        ]);
    }

    public function read(): static
    {
        return $this->state(fn (): array => [
            'read' => true,
        ]);
    }

    public function upgrade(): static
    {
        return $this->state(fn (): array => [
            'type' => 'upgrade',
            'title' => fake()->randomElement([
                'Awaiting Payment',
                'Your Request Is Under Review',
                'Upgrade Request Approved',
                'Partial Payment Received',
            ]),
        ]);
    }

    public function receipt(): static
    {
        return $this->state(fn (): array => [
            'type' => 'receipt',
            'title' => fake()->randomElement([
                'Payment Receipt Accepted',
                'Payment Receipt Update',
            ]),
        ]);
    }
}
