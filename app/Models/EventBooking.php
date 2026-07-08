<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventBooking extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'member_id',
        'event_name',
        'event_date',
        'includes_guest_pass',
        'booking_status',
        'booked_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'includes_guest_pass' => 'boolean',
            'booked_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'event_name' => $this->event_name,
            'event_date' => $this->event_date?->toDateString(),
            'includes_guest_pass' => $this->includes_guest_pass,
            'booking_status' => $this->booking_status,
            'booked_at' => $this->booked_at?->toIso8601String(),
        ];
    }
}
