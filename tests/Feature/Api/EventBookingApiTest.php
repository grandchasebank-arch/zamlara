<?php

namespace Tests\Feature\Api;

use App\Models\EventBooking;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventBookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_member_can_create_list_and_cancel_own_event_bookings(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $other = Member::query()->create([
            'email' => 'other@example.com',
            'name' => 'Other',
            'tier' => 'Explorer',
        ]);

        Sanctum::actingAs($user);

        $create = $this->postJson('/api/event-bookings', [
            'event_name' => 'Starbase Tour',
            'event_date' => now()->addWeek()->toDateString(),
            'includes_guest_pass' => true,
        ])
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'event_name' => 'Starbase Tour',
                    'booking_status' => 'CONFIRMED',
                    'member_id' => $member->id,
                ],
            ]);

        $bookingId = $create->json('data.id');

        EventBooking::query()->create([
            'member_id' => $other->id,
            'event_name' => 'Private Event',
            'event_date' => now()->addWeeks(2)->toDateString(),
            'booking_status' => 'CONFIRMED',
            'booked_at' => now(),
        ]);

        $this->getJson('/api/event-bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/event-bookings/{$bookingId}")
            ->assertOk()
            ->assertJsonPath('data.booking_status', 'CANCELLED');
    }

    public function test_member_cannot_cancel_another_members_booking(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $other = Member::query()->create([
            'email' => 'other@example.com',
            'name' => 'Other',
            'tier' => 'Explorer',
        ]);

        $booking = EventBooking::query()->create([
            'member_id' => $other->id,
            'event_name' => 'Private Event',
            'event_date' => now()->addWeek()->toDateString(),
            'booking_status' => 'CONFIRMED',
            'booked_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/event-bookings/{$booking->id}")
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'code' => 'NOT_FOUND',
            ]);
    }
}
