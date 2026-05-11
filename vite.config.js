import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
        VitePWA({
            strategies: 'injectManifest',
            srcDir:     'resources/js',
            filename:   'sw.js',
            injectRegister: null,
            manifest: {
                name:             'MeasurePOS',
                short_name:       'MeasurePOS',
                description:      'Measurement-aware POS for hardware stores',
                theme_color:      '#4f46e5',
                background_color: '#f1f5f9',
                display:          'standalone',
                start_url:        '/pos',
                icons: [
                    { src: '/favicon.ico', sizes: '48x48', type: 'image/x-icon' },
                ],
            },
            devOptions: {
                enabled: false,
            },
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
