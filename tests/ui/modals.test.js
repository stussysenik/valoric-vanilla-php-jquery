import { describe, it, expect, beforeEach } from 'vitest';
import { readFileSync } from 'fs';
import { resolve } from 'path';
import { JSDOM } from 'jsdom';

describe('Valoric UI & Modals Test Suite', () => {
    let dom;
    let document;
    let window;

    beforeEach(() => {
        const html = readFileSync(resolve(__dirname, '../../public/index.php'), 'utf-8');
        // Extract body / template from PHP file
        dom = new JSDOM(html, { runScripts: 'dangerously' });
        document = dom.window.document;
        window = dom.window;
    });

    it('modals are completely hidden on initial page load and do not overlap', () => {
        const settingsModal = document.getElementById('modal-settings');
        const registerModal = document.getElementById('modal-register-prompt');

        expect(settingsModal).not.toBeNull();
        expect(registerModal).not.toBeNull();

        // Must have 'dn' class to stay hidden initially
        expect(settingsModal.classList.contains('dn')).toBe(true);
        expect(registerModal.classList.contains('dn')).toBe(true);

        // Must NOT have conflicting flex class in initial HTML
        expect(settingsModal.classList.contains('flex')).toBe(false);
        expect(registerModal.classList.contains('flex')).toBe(false);
    });

    it('modal cards do not have squished mw4 (128px) max-width', () => {
        const registerModalCard = document.querySelector('#modal-register-prompt .valoric-modal-card');
        const settingsModalCard = document.querySelector('#modal-settings .valoric-modal-card');

        expect(registerModalCard).not.toBeNull();
        expect(settingsModalCard).not.toBeNull();

        // Ensure mw4 is removed so the modal does not render as a narrow column
        expect(registerModalCard.classList.contains('mw4')).toBe(false);
        expect(registerModalCard.classList.contains('valoric-modal-card')).toBe(true);
        expect(settingsModalCard.classList.contains('valoric-modal-card')).toBe(true);
    });

    it('cookie banner exists and is properly structured', () => {
        const cookieBanner = document.getElementById('cookie-banner');
        expect(cookieBanner).not.toBeNull();
        expect(cookieBanner.classList.contains('cookie-banner')).toBe(true);

        const acceptBtn = document.getElementById('btn-accept-cookies');
        expect(acceptBtn).not.toBeNull();
        expect(acceptBtn.textContent).toContain('Got it');
    });

    it('top navigation contains branding and link container', () => {
        const topnav = document.getElementById('topnav');
        const navLinks = document.getElementById('nav-links');
        expect(topnav).not.toBeNull();
        expect(navLinks).not.toBeNull();
    });
});
