import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './app/**/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/Livewire/**/*.php',
        './storage/framework/views/*.php',
    ],
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
                mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'monospace'],
            },
            colors: {
                // Brand + semantic colors driven by CSS vars for instant theme switching.
                // Each token maps to --color-* defined in resources/css/app.css.
                canvas: 'rgb(var(--canvas) / <alpha-value>)',
                surface: 'rgb(var(--surface) / <alpha-value>)',
                'surface-2': 'rgb(var(--surface-2) / <alpha-value>)',
                'surface-3': 'rgb(var(--surface-3) / <alpha-value>)',
                border: 'rgb(var(--border) / <alpha-value>)',
                'border-strong': 'rgb(var(--border-strong) / <alpha-value>)',
                ink: 'rgb(var(--ink) / <alpha-value>)',
                'ink-muted': 'rgb(var(--ink-muted) / <alpha-value>)',
                'ink-subtle': 'rgb(var(--ink-subtle) / <alpha-value>)',
                brand: {
                    50: 'rgb(var(--brand-50) / <alpha-value>)',
                    100: 'rgb(var(--brand-100) / <alpha-value>)',
                    200: 'rgb(var(--brand-200) / <alpha-value>)',
                    300: 'rgb(var(--brand-300) / <alpha-value>)',
                    400: 'rgb(var(--brand-400) / <alpha-value>)',
                    500: 'rgb(var(--brand-500) / <alpha-value>)',
                    600: 'rgb(var(--brand-600) / <alpha-value>)',
                    700: 'rgb(var(--brand-700) / <alpha-value>)',
                    800: 'rgb(var(--brand-800) / <alpha-value>)',
                    900: 'rgb(var(--brand-900) / <alpha-value>)',
                    950: 'rgb(var(--brand-950) / <alpha-value>)',
                },
                ok: 'rgb(var(--ok) / <alpha-value>)',
                'ok-bg': 'rgb(var(--ok-bg) / <alpha-value>)',
                warn: 'rgb(var(--warn) / <alpha-value>)',
                'warn-bg': 'rgb(var(--warn-bg) / <alpha-value>)',
                danger: 'rgb(var(--danger) / <alpha-value>)',
                'danger-bg': 'rgb(var(--danger-bg) / <alpha-value>)',
                info: 'rgb(var(--info) / <alpha-value>)',
                'info-bg': 'rgb(var(--info-bg) / <alpha-value>)',
            },
            borderRadius: {
                xl: '0.875rem',
                '2xl': '1.125rem',
            },
            boxShadow: {
                'soft': '0 1px 2px 0 rgb(0 0 0 / 0.04), 0 1px 3px 0 rgb(0 0 0 / 0.06)',
                'card': '0 1px 3px 0 rgb(0 0 0 / 0.07), 0 1px 2px -1px rgb(0 0 0 / 0.04)',
                'lift': '0 4px 12px -2px rgb(0 0 0 / 0.08), 0 2px 6px -2px rgb(0 0 0 / 0.05)',
                'pop': '0 12px 32px -8px rgb(0 0 0 / 0.18), 0 4px 12px -4px rgb(0 0 0 / 0.10)',
                'cmdk': '0 16px 48px -12px rgb(0 0 0 / 0.28), 0 6px 16px -6px rgb(0 0 0 / 0.14)',
            },
            spacing: {
                '18': '4.5rem',
                '22': '5.5rem',
                '30': '7.5rem',
            },
            transitionTimingFunction: {
                'out-expo': 'cubic-bezier(0.16, 1, 0.3, 1)',
                'spring': 'cubic-bezier(0.34, 1.56, 0.64, 1)',
            },
            transitionDuration: {
                '150': '150ms',
                '250': '250ms',
            },
            keyframes: {
                'fade-in': { '0%': { opacity: 0 }, '100%': { opacity: 1 } },
                'slide-up': { '0%': { opacity: 0, transform: 'translateY(8px)' }, '100%': { opacity: 1, transform: 'translateY(0)' } },
                'slide-in-right': { '0%': { opacity: 0, transform: 'translateX(16px)' }, '100%': { opacity: 1, transform: 'translateX(0)' } },
                'scale-in': { '0%': { opacity: 0, transform: 'scale(0.96)' }, '100%': { opacity: 1, transform: 'scale(1)' } },
                'shimmer': { '100%': { transform: 'translateX(100%)' } },
            },
            animation: {
                'fade-in': 'fade-in 200ms cubic-bezier(0.16, 1, 0.3, 1)',
                'slide-up': 'slide-up 250ms cubic-bezier(0.16, 1, 0.3, 1)',
                'slide-in-right': 'slide-in-right 250ms cubic-bezier(0.16, 1, 0.3, 1)',
                'scale-in': 'scale-in 150ms cubic-bezier(0.16, 1, 0.3, 1)',
                'shimmer': 'shimmer 1.6s infinite',
            },
            typography: {
                DEFAULT: {
                    css: {
                        color: 'rgb(var(--ink))',
                        a: { color: 'rgb(var(--brand-600))' },
                        code: { backgroundColor: 'rgb(var(--surface-2))' },
                    },
                },
            },
        },
    },
    plugins: [
        forms,
        typography,
    ],
};
