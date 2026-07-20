<?php

namespace Tests\Feature\Api;

use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_settings_returns_branding_and_gates_without_secrets(): void
    {
        $this->seed(SettingsSeeder::class);

        $response = $this->getJson('/api/settings/public');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'site_name' => 'Zamlara Member Portal',
                    'maintenance_mode' => false,
                    'upgrade_enabled' => true,
                ],
            ])
            ->assertJsonMissingPath('data.mail_from_email')
            ->assertJsonMissingPath('data.id');
    }
}
