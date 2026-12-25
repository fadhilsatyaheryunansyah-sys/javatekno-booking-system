import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Figtree', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                clearday: {
                    primary: '#1257E3',
                    surface: '#FCFCFE',
                    tray: '#EEF2F8',
                    ink: '#0B1220',
                    muted: '#5A6475',
                    tint: '#DCEBFD',
                },
            },
        },
    },

    plugins: [forms],
};
