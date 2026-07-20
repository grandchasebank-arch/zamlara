<?php

namespace App\Support;

use App\Models\Settings;
use Illuminate\Support\Facades\Schema;

class SiteBranding
{
    public static function settings(): ?Settings
    {
        try {
            if (! Schema::hasTable('settings')) {
                return null;
            }

            return Settings::current();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function name(): string
    {
        $siteName = static::settings()?->site_name;

        return filled($siteName) ? $siteName : (string) config('app.name');
    }

    public static function tagline(): ?string
    {
        return static::settings()?->site_tagline;
    }

    /** Iconify icon used when no custom logo is uploaded. */
    public static function defaultIcon(): string
    {
        return (string) config('branding.default_icon', 'simple-icons:spacex');
    }

    /** Public path to the packaged default mark SVG. */
    public static function defaultLogoPath(): string
    {
        return (string) config('branding.default_logo', '/branding/default-mark.svg');
    }

    public static function hasCustomLogo(): bool
    {
        return filled(static::settings()?->logo_url);
    }

    /**
     * Browser-relative logo URL: uploaded logo, else packaged default mark.
     */
    public static function logoUrl(): string
    {
        $logo = static::settings()?->logo_url;

        return filled($logo) ? $logo : static::defaultLogoPath();
    }

    public static function logoAbsoluteUrl(): string
    {
        $url = static::logoUrl();

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return url($url);
    }

    public static function companyName(): string
    {
        $company = static::settings()?->company_name;

        return filled($company) ? $company : static::name();
    }

    public static function companyAddress(): ?string
    {
        return static::settings()?->company_address;
    }

    public static function companyPhone(): ?string
    {
        return static::settings()?->company_phone;
    }

    public static function companyWebsite(): ?string
    {
        return static::settings()?->company_website;
    }

    public static function supportEmail(): ?string
    {
        return static::settings()?->support_email;
    }

    /**
     * @return array<string, mixed>
     */
    public static function toInertiaArray(): array
    {
        return [
            'site_name' => static::name(),
            'site_tagline' => static::tagline(),
            'logo_url' => static::logoUrl(),
            'default_icon' => static::defaultIcon(),
            'has_custom_logo' => static::hasCustomLogo(),
            'company_name' => static::companyName(),
            'company_address' => static::companyAddress(),
            'company_phone' => static::companyPhone(),
            'company_website' => static::companyWebsite(),
            'support_email' => static::supportEmail(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function toReceiptArray(): array
    {
        return [
            'siteName' => static::name(),
            'companyName' => static::companyName(),
            'companyAddress' => static::companyAddress(),
            'companyPhone' => static::companyPhone(),
            'companyWebsite' => static::companyWebsite(),
        ];
    }
}
