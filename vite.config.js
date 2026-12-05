import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // The storefront bundle is deliberately separate from app.css/app.js:
            // it carries the client's hand-written prototype CSS, which must not
            // be served alongside Tailwind's preflight reset. See
            // docs/04-storefront/design-source.md.
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/storefront.css',
                'resources/js/storefront.js',
                // The admin panel's Cuba skin - its own bundle, so neither
                // Bootstrap nor Tailwind leaks into the other surface.
                'resources/scss/admin/style.scss',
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
    css: {
        preprocessorOptions: {
            scss: {
                // Cuba's SCSS is third-party and written for older Sass
                // (@import, global colour functions); keep the build quiet.
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'mixed-decls', 'slash-div'],
                quietDeps: true,
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
