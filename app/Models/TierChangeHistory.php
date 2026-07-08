<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TierChangeHistory extends Model
{
    use HasUuids;

    protected $table = 'tier_change_history';

    public $timestamps = false;

    protected $fillable = [
        'member_id',
        'changed_by',
        'previous_tier',
        'new_tier',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function changedByMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'changed_by');
    }

    public function previousTier(): BelongsTo
    {
        return $this->belongsTo(Tier::class, 'previous_tier', 'name');
    }

    public function newTier(): BelongsTo
    {
        return $this->belongsTo(Tier::class, 'new_tier', 'name');
    }
}
