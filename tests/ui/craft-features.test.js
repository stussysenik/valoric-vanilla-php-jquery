import { describe, it, expect } from 'vitest';
import { readFileSync } from 'fs';
import { resolve } from 'path';
import { JSDOM } from 'jsdom';

describe('Valoric Craftsmanship & Linear/Notion UX Standards', () => {
    const html = readFileSync(resolve(__dirname, '../../public/index.php'), 'utf-8');
    const dom = new JSDOM(html);
    const document = dom.window.document;

    it('command palette modal exists and is hidden by default', () => {
        const cmdModal = document.getElementById('modal-command-palette');
        expect(cmdModal).not.toBeNull();
        expect(cmdModal.classList.contains('dn')).toBe(true);
        expect(cmdModal.querySelector('#cmd-search')).not.toBeNull();
        expect(cmdModal.querySelector('#cmd-results')).not.toBeNull();
    });

    it('html source viewer modal exists and is hidden by default', () => {
        const sourceModal = document.getElementById('modal-view-source');
        expect(sourceModal).not.toBeNull();
        expect(sourceModal.classList.contains('dn')).toBe(true);
        expect(sourceModal.querySelector('#source-code-view')).not.toBeNull();
        expect(sourceModal.querySelector('#btn-copy-source-code')).not.toBeNull();
    });

    it('toast notification container exists', () => {
        const toast = document.getElementById('valoric-toast');
        expect(toast).not.toBeNull();
        expect(toast.classList.contains('dn')).toBe(true);
    });

    it('app.js includes keyboard shortcuts and viewport switching logic', () => {
        const appJs = readFileSync(resolve(__dirname, '../../public/assets/app.js'), 'utf-8');
        expect(appJs).toContain('initCommandPalette');
        expect(appJs).toContain('setViewport');
        expect(appJs).toContain('applyRecipePreset');
        expect(appJs).toContain('copyHtmlToClipboard');
        expect(appJs).toContain('openViewSource');
        expect(appJs).toContain('showToast');
    });

    it('style.css defines tactile keyboard tags and viewport framing', () => {
        const styleCss = readFileSync(resolve(__dirname, '../../public/assets/style.css'), 'utf-8');
        expect(styleCss).toContain('.valoric-kbd');
        expect(styleCss).toContain('.valoric-cmd-card');
        expect(styleCss).toContain('.preview-canvas.device-tablet');
        expect(styleCss).toContain('.preview-canvas.device-mobile');
        expect(styleCss).toContain('.section-pill');
        expect(styleCss).toContain('.recipe-pill');
    });
});
