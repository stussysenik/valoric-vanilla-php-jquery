import { describe, it, expect } from 'vitest';
import { readFileSync } from 'fs';
import { resolve } from 'path';

describe('Design System Contract & Tokens', () => {
    const styleCss = readFileSync(resolve(__dirname, '../../public/assets/style.css'), 'utf-8');
    const designMd = readFileSync(resolve(__dirname, '../../DESIGN.md'), 'utf-8');

    it('style.css defines all core DESIGN.md CSS custom properties', () => {
        const requiredTokens = [
            '--color-brand',
            '--color-ink',
            '--color-muted',
            '--color-canvas',
            '--color-surface',
            '--color-success',
            '--color-danger',
            '--space-unit',
            '--radius-control',
            '--radius-pill'
        ];

        requiredTokens.forEach((token) => {
            expect(styleCss).toContain(token);
        });
    });

    it('style.css contains modal backdrop and card styling', () => {
        expect(styleCss).toContain('.valoric-modal-backdrop');
        expect(styleCss).toContain('.valoric-modal-card');
        expect(styleCss).toContain('backdrop-filter');
        expect(styleCss).toContain('display: none !important');
    });

    it('style.css contains cookie banner styles', () => {
        expect(styleCss).toContain('.cookie-banner');
    });
});
