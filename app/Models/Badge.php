<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Badge extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'tier_required',
        'description',
        'icon_url',
        'allows_event_booking',
        'allows_guest_pass',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'allows_event_booking' => 'boolean',
            'allows_guest_pass' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function requiredTier(): BelongsTo
    {
        return $this->belongsTo(Tier::class, 'tier_required', 'name');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tier_required' => $this->tier_required,
            'description' => $this->description,
            'icon_url' => $this->icon_url,
            'allows_event_booking' => $this->allows_event_booking,
            'allows_guest_pass' => $this->allows_guest_pass,
        ];
    }
}
