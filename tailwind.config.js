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
                semantic: {
                    page: 'rgb(var(--color-page) / <alpha-value>)',
                    surface: 'rgb(var(--color-surface) / <alpha-value>)',
                    'surface-muted': 'rgb(var(--color-surface-muted) / <alpha-value>)',
                    'text-primary': 'rgb(var(--color-text-primary) / <alpha-value>)',
                    'text-secondary': 'rgb(var(--color-text-secondary) / <alpha-value>)',
                    'text-muted': 'rgb(var(--color-text-muted) / <alpha-value>)',
                    border: 'rgb(var(--color-border) / <alpha-value>)',
                    brand: 'rgb(var(--color-brand) / <alpha-value>)',
                    'brand-text': 'rgb(var(--color-brand-text) / <alpha-value>)',
                    'brand-hover': 'rgb(var(--color-brand-hover) / <alpha-value>)',
                    focus: 'rgb(var(--color-focus) / <alpha-value>)',
                    glass: 'rgb(var(--color-glass) / <alpha-value>)',
                },
                status: {
                    success: {
                        background: 'rgb(var(--color-status-success-bg) / <alpha-value>)',
                        border: 'rgb(var(--color-status-success-border) / <alpha-value>)',
                        foreground: 'rgb(var(--color-status-success-text) / <alpha-value>)',
                    },
                    warning: {
                        background: 'rgb(var(--color-status-warning-bg) / <alpha-value>)',
                        border: 'rgb(var(--color-status-warning-border) / <alpha-value>)',
                        foreground: 'rgb(var(--color-status-warning-text) / <alpha-value>)',
                    },
                    danger: {
                        background: 'rgb(var(--color-status-danger-bg) / <alpha-value>)',
                        border: 'rgb(var(--color-status-danger-border) / <alpha-value>)',
                        foreground: 'rgb(var(--color-status-danger-text) / <alpha-value>)',
                    },
                    info: {
                        background: 'rgb(var(--color-status-info-bg) / <alpha-value>)',
                        border: 'rgb(var(--color-status-info-border) / <alpha-value>)',
                        foreground: 'rgb(var(--color-status-info-text) / <alpha-value>)',
                    },
                },
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                heading: ['Plus Jakarta Sans', 'sans-serif'],
                inter: ['Inter', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
