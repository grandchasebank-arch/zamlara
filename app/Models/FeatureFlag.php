<?php

namespace App\Models;

use App\Enums\FeatureFlagCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureFlag extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public const CREATED_AT = null;

    protected $fillable = [
        'key',
        'label',
        'description',
        'category',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'category' => FeatureFlagCategory::class,
            'enabled' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    public function memberOverrides(): HasMany
    {
        return $this->hasMany(MemberFeatureOverride::class, 'flag_key', 'key');
    }
}
