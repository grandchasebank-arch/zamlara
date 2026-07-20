<?php

namespace App\Models;

use App\Support\AvatarStorage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Settings extends Model
{
    public $incrementing = false;

    protected $keyType = 'int';

    public const CREATED_AT = null;

    protected $fillable = [
        'id',
        'site_name',
        'support_email',
        'maintenance_mode',
        'upgrade_enabled',
        'logo_url',
        'site_tagline',
        'company_name',
        'company_address',
        'company_phone',
        'company_website',
        'mail_from_email',
        'mail_from_name',
        'mail_reply_to',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_mode' => 'boolean',
            'upgrade_enabled' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => AvatarStorage::publicUrl($value),
            set: fn (?string $value): ?string => AvatarStorage::normalizeStoredPath($value),
        );
    }

    public static function current(): static
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'site_name' => 'Zamlara Member Portal',
                'maintenance_mode' => false,
                'upgrade_enabled' => true,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'site_name' => $this->site_name,
            'site_tagline' => $this->site_tagline,
            'logo_url' => \App\Support\SiteBranding::logoUrl(),
            'default_icon' => \App\Support\SiteBranding::defaultIcon(),
            'company_name' => $this->company_name,
            'company_address' => $this->company_address,
            'company_phone' => $this->company_phone,
            'company_website' => $this->company_website,
            'support_email' => $this->support_email,
            'maintenance_mode' => $this->maintenance_mode,
            'upgrade_enabled' => $this->upgrade_enabled,
        ];
    }
}
