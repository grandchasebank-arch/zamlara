import '../css/app.css';

import { FlashToaster } from '@/components/flash-toaster';
import { Toaster } from '@/components/ui/sonner';
import i18n from '@/i18n';
import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { I18nextProvider } from 'react-i18next';
import { route as routeFn } from 'ziggy-js';
import { initializeTheme } from './hooks/use-appearance';
import { markAppShellLoaded } from '@/lib/pwa-boot';

declare global {
    const route: typeof routeFn;
}

let siteName = import.meta.env.VITE_APP_NAME || 'Laravel';
let navigateSubscribed = false;

createInertiaApp({
    title: (title) => (title ? `${title} - ${siteName}` : siteName),
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        siteName = String(props.initialPage.props.name ?? siteName);

        if (!navigateSubscribed) {
            navigateSubscribed = true;
            router.on('navigate', (event) => {
                siteName = String(event.detail.page.props.name ?? siteName);
            });
        }

        const root = createRoot(el);

        root.render(
            <I18nextProvider i18n={i18n}>
                <App {...props}>
                    {({ Component, props: pageProps, key }) => (
                        <>
                            <Component key={key} {...pageProps} />
                            <FlashToaster />
                            <Toaster />
                        </>
                    )}
                </App>
            </I18nextProvider>,
        );

        // Hard refresh / first paint: fade in shell and remove boot loader once React mounts.
        markAppShellLoaded();
    },
    // Top progress bar disabled on purpose — feedback comes from skeletons
    // (GET navigations) and button/upload spinners (form submits) instead.
    progress: false,
});

// This will set light / dark mode on load...
initializeTheme();
