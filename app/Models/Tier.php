<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tier extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'label',
        'price',
        'description',
        'benefits',
        'rank',
        'is_active',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'benefits' => 'array',
            'rank' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'tier', 'name');
    }

    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class, 'tier_required', 'name');
    }

    public function upgradeRequestsFrom(): HasMany
    {
        return $this->hasMany(UpgradeRequest::class, 'from_tier', 'name');
    }

    public function upgradeRequestsTo(): HasMany
    {
        return $this->hasMany(UpgradeRequest::class, 'to_tier', 'name');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $priceNum = (float) $this->price;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => $this->label,
            'price' => '$'.number_format($priceNum, 0),
            'description' => $this->description ?? '',
            'benefits' => $this->benefits ?? [],
            'rank' => $this->rank,
            'price_cents' => (int) round($priceNum * 100),
            'priceValue' => $priceNum,
            'clearance' => $this->label,
            'features' => $this->benefits ?? [],
            'variant' => match ($this->rank) {
                1 => 'explorer',
                2 => 'pioneer',
                default => 'vanguard',
            },
        ];
    }
}
