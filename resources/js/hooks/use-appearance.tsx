import { useEffect, useState } from 'react';

export type Appearance = 'light' | 'dark' | 'system';

const prefersDark = () => window.matchMedia('(prefers-color-scheme: dark)').matches;

const applyTheme = (appearance: Appearance) => {
    const isDark = appearance === 'dark' || (appearance === 'system' && prefersDark());

    document.documentElement.classList.toggle('dark', isDark);
};

const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

const handleSystemThemeChange = () => {
    const currentAppearance = localStorage.getItem('appearance') as Appearance;
    applyTheme(currentAppearance || 'system');
};

/** Ref-count so multiple useAppearance() callers share one listener. */
let systemThemeListenerCount = 0;

export function initializeTheme() {
    const savedAppearance = (localStorage.getItem('appearance') as Appearance) || 'system';

    applyTheme(savedAppearance);
}

export function useAppearance() {
    const [appearance, setAppearance] = useState<Appearance>('system');

    const updateAppearance = (mode: Appearance) => {
        setAppearance(mode);
        localStorage.setItem('appearance', mode);
        applyTheme(mode);
    };

    useEffect(() => {
        const savedAppearance = localStorage.getItem('appearance') as Appearance | null;
        updateAppearance(savedAppearance || 'system');

        if (systemThemeListenerCount === 0) {
            mediaQuery.addEventListener('change', handleSystemThemeChange);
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
