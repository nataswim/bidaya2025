import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // Points d'entrée : styles (Bootstrap, CoreUI, styles du site), icônes et scripts
            input: ['resources/scss/app.scss', 'resources/css/icons.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                // Bootstrap 5.3 et CoreUI utilisent encore @import : on masque les avertissements de leurs fichiers
                quietDeps: true,
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'legacy-js-api'],
            },
        },
    },
});
