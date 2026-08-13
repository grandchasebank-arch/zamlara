import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import {
    defineConfig
} from 'vite';
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.jsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    esbuild: {
        jsx: 'automatic',
    },
    // Listen on all interfaces, but never put 0.0.0.0 in public/hot (browsers reject it).
    // For ngrok, prefer `npm run build` (delete public/hot) so assets ride the same tunnel.
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        cors: true,
        origin: process.env.VITE_DEV_SERVER_URL || 'http://127.0.0.1:5173',
        hmr: {
            host: process.env.VITE_HMR_HOST || '127.0.0.1',
        },
    },
});