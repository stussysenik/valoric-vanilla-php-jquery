import { describe, it, expect } from 'vitest';
import { readFileSync } from 'fs';
import { resolve } from 'path';
import { JSDOM } from 'jsdom';

describe('Responsive Layout & Typography Checks', () => {
    const html = readFileSync(resolve(__dirname, '../../public/index.php'), 'utf-8');
    const appJs = readFileSync(resolve(__dirname, '../../public/assets/app.js'), 'utf-8');
    const dom = new JSDOM(html);
    const document = dom.window.document;

    it('main layout container adapts with flex-column on mobile and flex-row on desktop', () => {
        const app = document.getElementById('app');
        expect(app).not.toBeNull();
        expect(app.classList.contains('flex-column')).toBe(true);
        expect(app.classList.contains('flex-row-ns')).toBe(true);
    });

    it('topnav is responsive and wrapped', () => {
        const topnav = document.getElementById('topnav');
        expect(topnav).not.toBeNull();
        expect(topnav.classList.contains('flex-wrap')).toBe(true);
    });

    it('login and register views use responsive mw6 instead of squished mw4', () => {
        expect(appJs).not.toContain("mw4 w-100");
        expect(appJs).toContain("mw6 w-100");
    });

    it('views enforce Tachyons typography line-heights for legibility', () => {
        expect(appJs).toContain('lh-title');
        expect(appJs).toContain('lh-copy');
        expect(appJs).toContain('lh-solid');
        expect(appJs).toContain('measure');
    });

    it('editor aside uses responsive width breakpoints', () => {
        expect(appJs).toContain('w-100 w-40-m w-30-l');
    });
});
