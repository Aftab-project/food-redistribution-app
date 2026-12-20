// This file tells Vite how to build my CSS and JavaScript files for the browser.
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // The files to build. search-map.js is only loaded on the search page (issue #7).
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/search-map.js'],
            // Reload the browser automatically when I change a page while working.
            refresh: true,
        }),
    ],
});
