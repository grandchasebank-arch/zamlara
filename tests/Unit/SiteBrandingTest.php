<?php

namespace Tests\Unit;

use App\Models\Settings;
use App\Support\SiteBranding;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_and_company_fallbacks_use_seeded_settings(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertSame('Zamlara Member Portal', SiteBranding::name());
        $this->assertSame('Zamlara Holdings', SiteBranding::companyName());
        $this->assertSame('Deposits, upgrades, and membership in one place', SiteBranding::tagline());
    }

    public function test_logo_falls_back_to_packaged_default_mark(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertFalse(SiteBranding::hasCustomLogo());
        $this->assertSame('/branding/default-mark.svg', SiteBranding::logoUrl());
        $this->assertSame('simple-icons:spacex', SiteBranding::defaultIcon());
        $this->assertSame(url('/branding/default-mark.svg'), SiteBranding::logoAbsoluteUrl());
    }

    public function test_logo_absolute_url_uses_app_url_for_storage_paths(): void
    {
        $this->seed(SettingsSeeder::class);

        Settings::current()->update(['logo_url' => 'logos/demo.png']);

        Storage::fake('public');
        Storage::disk('public')->put('logos/demo.png', 'logo');

        $this->assertTrue(SiteBranding::hasCustomLogo());
        $this->assertSame(url('/storage/logos/demo.png'), SiteBranding::logoAbsoluteUrl());
    }

    public function test_inertia_array_exposes_public_branding_fields(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertSame([
            'site_name' => 'Zamlara Member Portal',
            'site_tagline' => 'Deposits, upgrades, and membership in one place',
            'logo_url' => '/branding/default-mark.svg',
            'default_icon' => 'simple-icons:spacex',
            'has_custom_logo' => false,
            'company_name' => 'Zamlara Holdings',
            'company_address' => "100 Mission Street\nSan Francisco, CA 94105",
            'company_phone' => '+1 (555) 010-2000',
            'company_website' => 'https://zamlara.test',
            'support_email' => 'support@zamlara.test',
        ], SiteBranding::toInertiaArray());
    }
}
