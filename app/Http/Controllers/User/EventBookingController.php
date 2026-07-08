<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreEventBookingRequest;
use App\Models\EventBooking;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventBookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = EventBooking::query()
            ->where('member_id', $request->member()->id)
            ->orderByDesc('event_date')
            ->get()
            ->map(fn (EventBooking $booking) => $booking->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($items);
    }

    public function store(StoreEventBookingRequest $request): JsonResponse
    {
        $member = $request->member();

        $booking = EventBooking::query()->create([
            'member_id' => $member->id,
            'event_name' => $request->validated('event_name'),
            'event_date' => $request->validated('event_date'),
            'includes_guest_pass' => $request->boolean('includes_guest_pass'),
            'booking_status' => 'CONFIRMED',
            'booked_at' => now(),
        ]);

        return ApiResponse::created($booking->toApiArray());
    }

    public function destroy(Request $request, EventBooking $eventBooking): JsonResponse
    {
        if ($eventBooking->member_id !== $request->member()->id) {
            return ApiResponse::error('Event booking not found.', 'NOT_FOUND', 404);
        }

        if ($eventBooking->booking_status === 'CANCELLED') {
            return ApiResponse::error('Event booking is already cancelled.', 'BAD_REQUEST', 400);
        }

        $eventBooking->update([
            'booking_status' => 'CANCELLED',
        ]);

        return ApiResponse::success($eventBooking->fresh()->toApiArray());
    }
}
