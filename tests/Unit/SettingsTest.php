<?php

namespace Tests\Unit;

use App\Models\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_returns_singleton_row(): void
    {
        $settings = Settings::current();

        $this->assertSame(1, $settings->id);
        $this->assertSame('Zamlara Member Portal', $settings->site_name);
        $this->assertDatabaseCount('settings', 1);

        $again = Settings::current();

        $this->assertTrue($settings->is($again));
    }
}
