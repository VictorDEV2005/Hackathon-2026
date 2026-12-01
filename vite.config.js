import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/landing.css'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        rollupOptions: {
            output: {
                // DRACOLoader requests its decoder files by their original names.
                assetFileNames: ({ names }) => names.some((name) => /^(draco_decoder\.(js|wasm)|draco_wasm_wrapper\.js)$/.test(name))
                    ? 'assets/draco/[name][extname]'
                    : 'assets/[name]-[hash][extname]',
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
