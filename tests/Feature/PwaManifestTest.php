<?php

namespace Tests\Feature;

use App\Support\SiteBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_route_returns_standalone_manifest_json(): void
    {
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJson([
                'name' => SiteBranding::name(),
                'display' => 'standalone',
                'start_url' => '/dashboard',
            ])
            ->assertJsonStructure([
                'icons' => [
                    ['src', 'sizes', 'type'],
                ],
            ]);
    }

    public function test_app_shell_includes_pwa_meta_and_manifest_link(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('mobile-web-app-capable', false)
            ->assertSee('apple-mobile-web-app-status-bar-style', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('id="app-shell"', false)
            ->assertSee('meta-theme-color', false);
    }
}
