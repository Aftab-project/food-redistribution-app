// This file sets up Tailwind, which gives me ready-made styles like "mt-4" or "text-sm".
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // Where Tailwind looks for the styles I use, so it only includes those.
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // Use the Figtree font, with the usual fonts as a backup.
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    // Nicer default styles for form boxes.
    plugins: [forms],
};
