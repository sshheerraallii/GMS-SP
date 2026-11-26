import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            // V9: deliberately unchanged. The new shell's stylesheet is built
            // separately by vite.v2.config.js to public/css/v2.css, so this
            // build and public/build/manifest.json stay exactly as the classic
            // look has always had them.
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        host: '127.0.0.1', // Force IPv4
    },
});
