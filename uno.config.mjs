import { defineConfig, presetUno, presetAttributify } from 'unocss';

export default defineConfig({
    presets: [
        presetUno(),
        presetAttributify()
    ],
    theme: {
        colors: {
            brand: 'var(--color-brand, #4f46e5)',
            'brand-hover': 'var(--color-brand-hover, #4338ca)',
            ink: 'var(--color-ink, #1f2937)',
            muted: 'var(--color-muted, #6b7280)',
            canvas: 'var(--color-canvas, #f9fafb)',
            surface: 'var(--color-surface, #f3f4f6)',
            success: 'var(--color-success, #10b981)',
            danger: 'var(--color-danger, #ef4444)',
            accent: 'var(--accent, #4f46e5)',
            'accent-dark': 'var(--accent-dark, #4338ca)',
            'accent-glow': 'var(--accent-glow, #818cf8)'
        },
        borderRadius: {
            control: 'var(--radius-control, 8px)',
            pill: 'var(--radius-pill, 9999px)'
        }
    }
});
