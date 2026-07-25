import {
    applyDocumentLocale,
    DEFAULT_LOCALE,
    isAppLocale,
    LOCALE_STORAGE_KEY,
    normalizeLocale,
    type AppLocale,
} from '@/i18n';
import i18n from '@/i18n';
import { useCallback, useEffect, useState } from 'react';

export function useLocale() {
    const [locale, setLocaleState] = useState<AppLocale>(() => normalizeLocale(i18n.language));

    const updateLocale = useCallback((next: AppLocale) => {
        if (!isAppLocale(next)) {
            return;
        }

        localStorage.setItem(LOCALE_STORAGE_KEY, next);
        setLocaleState(next);
        applyDocumentLocale(next);
        void i18n.changeLanguage(next);
    }, []);

    useEffect(() => {
        const sync = (lng: string) => setLocaleState(normalizeLocale(lng));

        sync(i18n.language || DEFAULT_LOCALE);
        i18n.on('languageChanged', sync);

        return () => {
            i18n.off('languageChanged', sync);
        };
    }, []);

    return { locale, updateLocale, supportedLocales: ['en', 'es'] as const };
}
