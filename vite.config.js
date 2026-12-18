import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

// Vite hanya membangun Tailwind (resources/css/app.css) dan font.
// JS/CSS custom ada di public/js/<folder>/ dan public/css/<folder>/ (dipanggil lewat asset_v() di Blade);
// library (jQuery, DataTables, SweetAlert2) dari CDN berversi + SRI di layouts/.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css'],
            refresh: ['resources/views/**', 'public/js/**', 'public/css/**'],
            // Font di-host sendiri saat build (tanpa CDN). Variabel: --font-inter, --font-plus-jakarta-sans, --font-jetbrains-mono.
            fonts: [
                bunny('Inter', { weights: [400, 500, 600, 700] }),
                bunny('Plus Jakarta Sans', { weights: [600, 700, 800] }),
                bunny('JetBrains Mono', { weights: [500, 600], preload: false }),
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
