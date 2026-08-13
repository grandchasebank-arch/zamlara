<?php

namespace App\Support;

class PwaManifest
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(): array
    {
        if (! config('pwa.enabled', true)) {
            return [];
        }

        $name = SiteBranding::name();
        $shortName = config('pwa.short_name') ?: $name;

        $icons = collect(config('pwa.icons.sizes', []))
            ->map(function (array $icon): array {
                return [
                    'src' => static::assetUrl($icon['src']),
                    'sizes' => $icon['sizes'],
                    'type' => $icon['type'],
                    'purpose' => $icon['purpose'] ?? 'any',
                ];
            })
            ->values()
            ->all();

        return [
            'name' => $name,
            'short_name' => $shortName,
            'start_url' => config('pwa.start_url', '/dashboard'),
            'scope' => config('pwa.scope', '/'),
            'display' => config('pwa.display', 'standalone'),
            'theme_color' => config('pwa.theme_color.dark', '#0a0a0a'),
            'background_color' => config('pwa.background_color.dark', '#0a0a0a'),
            'icons' => $icons,
        ];
    }

    public static function assetUrl(string $path): string
    {
        return url('/'.ltrim($path, '/'));
    }

    public static function faviconUrl(): string
    {
        return static::assetUrl((string) config('pwa.icons.favicon', 'icons/favicon.png'));
    }

    public static function appleTouchIconUrl(): string
    {
        return static::assetUrl((string) config('pwa.icons.apple_touch', 'icons/apple-touch-icon.png'));
    }

    /**
     * @return array{mobile: array{light: string, dark: string}, desktop: array{light: string, dark: string}}
     */
    public static function statusBarColors(): array
    {
        /** @var array{mobile: array{light: string, dark: string}, desktop: array{light: string, dark: string}} $colors */
        $colors = config('pwa.status_bar');

        return $colors;
    }

    /**
     * Inline JSON for the Cobalt-style theme + theme-color preloader script.
     */
    public static function bootScriptJson(): string
    {
        return json_encode([
            'statusBar' => static::statusBarColors(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
