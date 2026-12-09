import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['css/app.css', 'js/app.js'],
            publicDirectory: '../backend/public',
            buildDirectory: 'build',
            refresh: [
                'views/**/*.blade.php',
                '../backend/app/**/*.php',
                '../backend/routes/**/*.php',
            ],
        }),
        tailwindcss(),
    ],
    build: {
        emptyOutDir: true,
    },
    server: {
        watch: {
            ignored: ['**/backend/storage/framework/views/**'],
        },
    },
});
