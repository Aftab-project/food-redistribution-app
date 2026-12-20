// This file tells Vite how to build my CSS and JavaScript files for the browser.
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // The two files to build.
            input: ['resources/css/app.css', 'resources/js/app.js'],
            // Reload the browser automatically when I change a page while working.
            refresh: true,
        }),
    ],
});
