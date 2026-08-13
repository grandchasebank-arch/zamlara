export type Appearance = 'light' | 'dark' | 'system';

declare global {
    interface Window {
        __PWA_BOOT__?: {
            statusBar?: {
                mobile?: { light?: string; dark?: string };
                desktop?: { light?: string; dark?: string };
            };
        };
    }
}

const prefersDark = () => window.matchMedia('(prefers-color-scheme: dark)').matches;

export function resolveIsDark(appearance: Appearance): boolean {
    return appearance === 'dark' || (appearance === 'system' && prefersDark());
}

export function applyBodyTheme(appearance: Appearance): void {
    const isDark = resolveIsDark(appearance);

    document.documentElement.classList.toggle('dark', isDark);
    document.body.id = isDark ? 'body-dark' : 'body-light';
    syncThemeColorMeta(isDark);
}

/** Cobalt-style dynamic theme-color (mobile vs desktop × light vs dark). */
export function syncThemeColorMeta(isDark: boolean): void {
    const meta = document.getElementById('meta-theme-color');
    if (!meta) {
        return;
    }

    const boot = window.__PWA_BOOT__?.statusBar;
    const mobile = window.matchMedia('(max-width: 767px)').matches;
    const palette = mobile ? boot?.mobile : boot?.desktop;
    const color = isDark ? palette?.dark : palette?.light;

    if (color) {
        meta.setAttribute('content', color);
    }
}

export function markAppShellLoaded(): void {
    document.getElementById('app-shell')?.classList.add('loaded');
    document.getElementById('app-boot-loader')?.remove();
}
