<?php

namespace App\Support;

use App\Models\Member;

class PortalTheme
{
    /**
     * @param  array<string, bool>  $featureFlags
     * @return array<string, mixed>
     */
    public static function toInertiaArray(?Member $member, array $featureFlags = []): array
    {
        return [
            'colors' => config('portal-theme.colors', []),
            'typography' => [
                'font_family' => config('portal-theme.typography.font_family'),
            ],
            'layout' => config('portal-theme.layout', []),
            'mobile_nav' => [
                'variant' => config('portal-theme.mobile_nav.variant', 'fab'),
                'fab_icon' => config('portal-theme.mobile_nav.fab_icon', 'grid'),
                'visible_on_components' => array_values(
                    config('portal-theme.mobile_nav.visible_on_components', [])
                ),
                'items' => self::resolveNavItems(
                    config('portal-theme.mobile_nav.items', []),
                    $member,
                    $featureFlags
                ),
            ],
            'dashboard' => [
                'hero' => config('portal-theme.dashboard.hero', []),
                'stats' => config('portal-theme.dashboard.stats', []),
                'quick_actions' => self::resolveNavItems(
                    config('portal-theme.dashboard.quick_actions', []),
                    $member,
                    $featureFlags
                ),
                'quick_actions_title' => config('portal-theme.dashboard.quick_actions_title'),
                'quick_actions_subtitle' => config('portal-theme.dashboard.quick_actions_subtitle'),
            ],
        ];
    }

    public static function cssVariablesBlock(): string
    {
        $colors = config('portal-theme.colors', []);
        $typography = config('portal-theme.typography', []);
        $layout = config('portal-theme.layout', []);

        $primary = self::hexToHslCss((string) ($colors['primary'] ?? '#0ea5e9'));
        $primaryForeground = self::hexToHslCss((string) ($colors['primary_foreground'] ?? '#ffffff'));
        $pageBg = self::hexToHslCss((string) ($colors['page_bg'] ?? '#f9fafb'));
        $cardBg = self::hexToHslCss((string) ($colors['card_bg'] ?? '#ffffff'));
        $foreground = self::hexToHslCss((string) ($colors['foreground'] ?? '#111827'));
        $muted = self::hexToHslCss((string) ($colors['muted'] ?? '#6b7280'));
        $border = self::hexToHslCss((string) ($colors['border'] ?? '#e5e7eb'));
        $secondary = self::hexToHslCss((string) ($colors['secondary'] ?? '#14b8a6'));
        $accent = self::hexToHslCss((string) ($colors['accent'] ?? '#ec4899'));

        $fontFamily = (string) ($typography['font_family'] ?? 'ui-sans-serif, system-ui, sans-serif');
        $cardRadius = (string) ($layout['card_radius'] ?? '0.75rem');
        $sidebarWidth = (string) ($layout['sidebar_width'] ?? '16rem');

        return <<<CSS
.portal-theme {
  --background: {$pageBg};
  --foreground: {$foreground};
  --card: {$cardBg};
  --card-foreground: {$foreground};
  --popover: {$cardBg};
  --popover-foreground: {$foreground};
  --primary: {$primary};
  --primary-foreground: {$primaryForeground};
  --secondary: {$pageBg};
  --secondary-foreground: {$foreground};
  --muted: {$pageBg};
  --muted-foreground: {$muted};
  --accent: {$pageBg};
  --accent-foreground: {$foreground};
  --border: {$border};
  --input: {$border};
  --ring: {$primary};
  --radius: {$cardRadius};
  --sidebar-background: {$cardBg};
  --sidebar-foreground: {$foreground};
  --sidebar-primary: {$primary};
  --sidebar-primary-foreground: {$primaryForeground};
  --sidebar-accent: {$pageBg};
  --sidebar-accent-foreground: {$foreground};
  --sidebar-border: {$border};
  --sidebar-ring: {$primary};
  --portal-secondary: {$secondary};
  --portal-accent: {$accent};
  --portal-sidebar-width: {$sidebarWidth};
  font-family: {$fontFamily};
}
.dark .portal-theme,
.portal-theme.dark {
  --background: hsl(240, 10%, 3.9%);
  --foreground: hsl(0, 0%, 98%);
  --card: hsl(240, 10%, 9%);
  --card-foreground: hsl(0, 0%, 98%);
  --popover: hsl(240, 10%, 9%);
  --popover-foreground: hsl(0, 0%, 98%);
  --primary: {$primary};
  --primary-foreground: {$primaryForeground};
  --secondary: hsl(240, 4%, 16%);
  --secondary-foreground: hsl(0, 0%, 98%);
  --muted: hsl(240, 4%, 16%);
  --muted-foreground: hsl(240, 5%, 64.9%);
  --accent: hsl(240, 4%, 16%);
  --accent-foreground: hsl(0, 0%, 98%);
  --border: hsl(240, 4%, 16%);
  --input: hsl(240, 4%, 16%);
  --ring: {$primary};
  --sidebar-background: hsl(240, 10%, 7%);
  --sidebar-foreground: hsl(0, 0%, 80%);
  --sidebar-primary: {$primary};
  --sidebar-primary-foreground: {$primaryForeground};
  --sidebar-accent: hsl(240, 4%, 16%);
  --sidebar-accent-foreground: hsl(0, 0%, 98%);
  --sidebar-border: hsl(240, 4%, 16%);
  --sidebar-ring: {$primary};
}
CSS;
    }

    public static function fontUrl(): ?string
    {
        $url = config('portal-theme.typography.font_url');

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * Convert #RRGGBB (or #RGB) to `hsl(H, S%, L%)` for CSS custom properties.
     */
    public static function hexToHslCss(string $hex): string
    {
        [$h, $s, $l] = self::hexToHsl($hex);

        return sprintf('hsl(%d, %d%%, %d%%)', $h, $s, $l);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function hexToHsl(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [199, 89, 48];
        }

        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;

        if ($max === $min) {
            $h = 0;
            $s = 0;
        } else {
            $d = $max - $min;
            $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);

            $h = match ($max) {
                $r => (($g - $b) / $d + ($g < $b ? 6 : 0)) / 6,
                $g => (($b - $r) / $d + 2) / 6,
                default => (($r - $g) / $d + 4) / 6,
            };
        }

        return [
            (int) round($h * 360),
            (int) round($s * 100),
            (int) round($l * 100),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, bool>  $featureFlags
     * @return list<array<string, mixed>>
     */
    protected static function resolveNavItems(array $items, ?Member $member, array $featureFlags): array
    {
        $resolved = [];

        foreach ($items as $item) {
            if (($item['requires_member'] ?? false) && $member === null) {
                continue;
            }

            $flag = $item['feature_flag'] ?? null;
            if (is_string($flag) && $flag !== '' && empty($featureFlags[$flag])) {
                continue;
            }

            unset($item['requires_member'], $item['feature_flag']);
            $resolved[] = $item;
        }

        return array_values($resolved);
    }
}
