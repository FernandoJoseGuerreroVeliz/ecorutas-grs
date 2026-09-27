import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/login/login.css',
                'resources/js/login/login.js',
                'resources/css/login/register.css',
                'resources/js/login/register.js',
                'resources/css/layout/layout.css',
                'resources/js/layout/layout.js',
                'resources/css/vehiculos/vehiculos.css',
                'resources/js/vehiculos/vehiculos.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
