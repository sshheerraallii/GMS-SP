import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

// V9: builds resources/css/v2.css to a plain file at public/css/v2.css.
// Deliberately NOT part of the app's vite build: public/build/ and its
// manifest belong to the classic look and must never be rewritten.
export default defineConfig({
    plugins: [tailwindcss()],
    publicDir: false,
    build: {
        outDir: 'public/css',
        emptyOutDir: false,
        rollupOptions: {
            input: 'resources/css/v2.css',
            output: { assetFileNames: 'v2.css' },
        },
    },
});
