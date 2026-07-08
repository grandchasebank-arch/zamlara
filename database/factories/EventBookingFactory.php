<?php

namespace Database\Factories;

use App\Models\EventBooking;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventBooking>
 */
class EventBookingFactory extends Factory
{
    /**
     * @var list<string>
     */
    private const STATUSES = ['CONFIRMED', 'CANCELLED', 'WAITLIST'];

    /**
     * @var list<string>
     */
    private const EVENTS = [
        'Annual Member Summit',
        'Innovation Workshop',
        'Networking Gala',
        'Leadership Roundtable',
        'Product Launch Preview',
        'Community Open House',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'event_name' => fake()->randomElement(self::EVENTS),
            'event_date' => fake()->dateTimeBetween('+1 week', '+6 months'),
            'includes_guest_pass' => fake()->boolean(35),
            'booking_status' => fake()->randomElement(self::STATUSES),
            'booked_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => [
            'booking_status' => 'CONFIRMED',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'booking_status' => 'CANCELLED',
        ]);
    }
}
