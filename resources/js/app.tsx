import '../css/app.css';

import { FlashToaster } from '@/components/flash-toaster';
import { Toaster } from '@/components/ui/sonner';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';
import { initializeTheme } from './hooks/use-appearance';

declare global {
    const route: typeof routeFn;
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(
            <App {...props}>
                {({ Component, props: pageProps, key }) => (
                    <>
                        <Component key={key} {...pageProps} />
                        <FlashToaster />
                        <Toaster />
                    </>
                )}
            </App>,
        );

        // Hard refresh / first paint: remove the Blade boot loader once React is mounted.
        document.getElementById('app-boot-loader')?.remove();
    },
    // Top progress bar disabled on purpose — feedback comes from skeletons
    // (GET navigations) and button/upload spinners (form submits) instead.
    progress: false,
});

// This will set light / dark mode on load...
initializeTheme();
