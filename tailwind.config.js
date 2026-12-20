// This file sets up Tailwind, which gives me ready-made styles like "mt-4" or "text-sm".
import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // Where Tailwind looks for the styles I use, so it only includes those.
    // The module pages live in app/Modules, so Tailwind needs to look there too.
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Modules/**/resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            // Use the Nunito font (loaded from Bunny Fonts), with the usual fonts as a backup.
            fontFamily: {
                sans: ['Nunito', ...defaultTheme.fontFamily.sans],
            },

            // The app's colours, with names that say what they're for.
            // brand: deep green for buttons and links. White text on brand-800 (#166534) has a
            //   contrast of about 7:1, which passes WCAG AA (4.5:1 needed).
            // accent: warm amber for highlights, like the unread badge and the focus outline.
            // cream: the soft warm off-white page background.
            // Red (warnings and errors) and yellow (the best-before notice) use Tailwind's own colours.
            colors: {
                brand: colors.green,
                accent: colors.amber,
                cream: '#fbf7f0',
            },
        },
    },

    // Nicer default styles for form boxes.
    plugins: [forms],
};
