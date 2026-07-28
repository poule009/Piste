import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // carte.js est une entrée SÉPARÉE : elle embarque Leaflet et son
            // plugin de regroupement, que seul l'écran de carte charge. Les
            // autres écrans n'en paient pas le poids (Phase 7).
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/carte.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
