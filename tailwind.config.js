import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                luxe: {
                    primary: '#0F172A',
                    secondary: '#1E293B',
                    bg: '#F8F9FA',
                    accent: '#B49155',
                    card: '#FFFFFF',
                    text: '#0F172A',
                    muted: '#64748B',
                    border: '#E2E8F0',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                heading: ['Plus Jakarta Sans', 'sans-serif'],
                inter: ['Inter', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
