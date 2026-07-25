import i18n from 'i18next';
import LanguageDetector from 'i18next-browser-languagedetector';
import { initReactI18next } from 'react-i18next';

import enCommon from '@/locales/en/common.json';
import enPortal from '@/locales/en/portal.json';
import esCommon from '@/locales/es/common.json';
import esPortal from '@/locales/es/portal.json';

export const SUPPORTED_LOCALES = ['en', 'es'] as const;
export type AppLocale = (typeof SUPPORTED_LOCALES)[number];
export const DEFAULT_LOCALE: AppLocale = 'en';
export const LOCALE_STORAGE_KEY = 'zamlara_locale';

export function isAppLocale(value: string | null | undefined): value is AppLocale {
    return value === 'en' || value === 'es';
}

export function normalizeLocale(value: string | null | undefined): AppLocale {
    if (!value) {
        return DEFAULT_LOCALE;
    }

    const base = value.toLowerCase().split('-')[0];

    return isAppLocale(base) ? base : DEFAULT_LOCALE;
}

export function applyDocumentLocale(locale: AppLocale): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.lang = locale;
}

void i18n
    .use(LanguageDetector)
    .use(initReactI18next)
    .init({
        resources: {
            en: { common: enCommon, portal: enPortal },
            es: { common: esCommon, portal: esPortal },
        },
        fallbackLng: DEFAULT_LOCALE,
        supportedLngs: [...SUPPORTED_LOCALES],
        nonExplicitSupportedLngs: true,
        defaultNS: 'common',
        ns: ['common', 'portal'],
        interpolation: {
            escapeValue: false,
        },
        detection: {
            order: ['localStorage', 'navigator'],
            lookupLocalStorage: LOCALE_STORAGE_KEY,
            caches: ['localStorage'],
            convertDetectedLanguage: (lng) => normalizeLocale(lng),
        },
    })
    .then(() => {
        applyDocumentLocale(normalizeLocale(i18n.language));
    });

i18n.off('languageChanged');
i18n.on('languageChanged', (lng) => {
    applyDocumentLocale(normalizeLocale(lng));
});

export default i18n;
