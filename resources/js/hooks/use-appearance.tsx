import { useEffect, useState } from 'react';

import { applyBodyTheme, resolveIsDark, syncThemeColorMeta, type Appearance } from '@/lib/pwa-boot';

export type { Appearance };

const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

const handleSystemThemeChange = () => {
    const currentAppearance = (localStorage.getItem('appearance') as Appearance) || 'system';
    applyBodyTheme(currentAppearance);
};

/** Ref-count so multiple useAppearance() callers share one listener. */
let systemThemeListenerCount = 0;

export function initializeTheme() {
    const savedAppearance = (localStorage.getItem('appearance') as Appearance) || 'system';
    applyBodyTheme(savedAppearance);
}

export function useAppearance() {
    const [appearance, setAppearance] = useState<Appearance>('system');

    const updateAppearance = (mode: Appearance) => {
        setAppearance(mode);
        localStorage.setItem('appearance', mode);
        applyBodyTheme(mode);
    };

    useEffect(() => {
        const savedAppearance = localStorage.getItem('appearance') as Appearance | null;
        updateAppearance(savedAppearance || 'system');

        if (systemThemeListenerCount === 0) {
            mediaQuery.addEventListener('change', handleSystemThemeChange);
            window.matchMedia('(max-width: 767px)').addEventListener('change', () => {
                syncThemeColorMeta(resolveIsDark((localStorage.getItem('appearance') as Appearance) || 'system'));
            });
        }
        systemThemeListenerCount += 1;

        return () => {
            systemThemeListenerCount = Math.max(0, systemThemeListenerCount - 1);
            if (systemThemeListenerCount === 0) {
                mediaQuery.removeEventListener('change', handleSystemThemeChange);
            }
        };
    }, []);

    return { appearance, updateAppearance };
}
