<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberFeatureOverride extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'member_id',
        'flag_key',
        'enabled',
        'set_by',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function featureFlag(): BelongsTo
    {
        return $this->belongsTo(FeatureFlag::class, 'flag_key', 'key');
    }

    public function setByMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'set_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'flag_key' => $this->flag_key,
            'enabled' => $this->enabled,
            'set_by' => $this->set_by,
            'note' => $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
