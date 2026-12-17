// SPDX-License-Identifier: GPL-3.0-or-later
(() => {
    'use strict';
    function init() {
        const nav = document.querySelector('.tl-bar');
        if (!nav || nav.dataset.bound) {return;}
        nav.dataset.bound = '1';
        const toggle = nav.querySelector('.tl-toggle');
        const panel = nav.querySelector('#tl-nav');
        const small = matchMedia('(max-width: 980px)');
        const edit = nav.querySelector('.tl-edit');
        const user = nav.querySelector('#usernavigation');
        const setMenu = open => {
            toggle.setAttribute('aria-expanded', String(open));
            nav.classList.toggle('tl-open', open);
            if (open) {window.dispatchEvent(new Event('resize'));}
        };
        const adapt = () => {
            setMenu(false);
            (small.matches ? panel : user).append(edit);
        };
        const enroll = document.querySelector('.tl-enroll-link');
        const alignShell = () => {
            const clearance = Math.ceil(nav.getBoundingClientRect().bottom + 14);
            document.body.style.setProperty('--top', clearance + 'px');
        };
        const syncEnroll = () => {
            if (!enroll) {return;}
            const source = [...nav.querySelectorAll('a[href]')].find(a =>
                /^(?:enroll|enrol) now$/i.test(a.textContent.trim()) && /^https?:$/.test(a.protocol) &&
                !a.hasAttribute('data-toggle') && a.getAttribute('href') !== '#');
            if (source) {enroll.href = source.href;}
        };
        if (window.ResizeObserver) {new ResizeObserver(alignShell).observe(nav);}
        syncEnroll();
        if (enroll) {new MutationObserver(syncEnroll).observe(nav, {childList:true, subtree:true, attributes:true, attributeFilter:['href']});}
        adapt();
        small.addEventListener?.('change', adapt);
        toggle.addEventListener('click', () => setMenu(!nav.classList.contains('tl-open')));
        document.addEventListener('click', event => {
            if (!nav.contains(event.target) || event.target.closest('#tl-nav a:not([data-toggle])')) {setMenu(false);}
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && nav.classList.contains('tl-open')) {setMenu(false); toggle.focus();}
        });
        const link = nav.querySelector('[data-tl-mail]');
        if (!link) {return;}
        // Navbar Plus installs its own button next to the notification bell after load.
        const own = () => Array.from(nav.querySelectorAll('#tl-mail-button, a, button, [role="button"]'))
            .find(el => el !== link && !link.contains(el) && el.getClientRects().length &&
                (el.id === 'tl-mail-button' || /^mailing list\b/i.test(el.textContent.trim())));
        const sync = () => {link.hidden = !!own();};
        sync();
        new MutationObserver(sync).observe(nav, {childList:true, subtree:true});
        window.addEventListener('load', sync);
        window.addEventListener('resize', sync, {passive:true});
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) {return;}
            const original = own();
            if (original) {event.preventDefault(); original.click(); return;}
            const existing = document.getElementById('tl-mail-modal');
            const close = existing?.querySelector('.tl-mail-close');
            if (close) {
                event.preventDefault();
                existing.hidden = false;
                document.body.classList.add('tl-mail-open');
                close.focus();
                const dismiss = () => {
                    existing.hidden = true;
                    document.body.classList.remove('tl-mail-open');
                    document.removeEventListener('keydown', keys);
                    existing.removeEventListener('click', click);
                    link.focus();
                };
                const click = e => {
                    if (e.target === existing || e.target.closest('.tl-mail-close,[data-tl-mail-close],.tl-mail-backdrop')) {dismiss();}
                };
                const keys = e => {
                    if (e.key === 'Escape') {dismiss();}
                    if (e.key === 'Tab') {
                        const focus = [...existing.querySelectorAll('button,a[href],iframe,[tabindex="0"]')].filter(el => el.offsetWidth);
                        const first = focus[0], last = focus[focus.length-1];
                        if (document.activeElement === (e.shiftKey ? first : last)) {e.preventDefault(); (e.shiftKey ? last : first)?.focus();}
                    }
                };
                existing.addEventListener('click', click);
                document.addEventListener('keydown', keys);
                return;
            }
            if (!window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) {return;}
            event.preventDefault();
            const dlg = document.createElement('dialog');
            dlg.className = 'tl-dialog';
            dlg.setAttribute('aria-label', 'Join our mailing list');
            const exit = document.createElement('button');
            exit.type = 'button';
            exit.textContent = 'Close ×';
            exit.onclick = () => dlg.close();
            const frame = document.createElement('iframe');
            frame.title = 'TrueLearners Mailing List Signup';
            frame.src = link.href;
            const full = document.createElement('a');
            full.textContent = 'Open form in a new tab';
            full.href = link.href;
            full.target = '_blank';
            full.rel = 'noopener';
            dlg.append(exit, full, frame);
            document.body.append(dlg);
            dlg.onclose = () => {dlg.remove(); link.focus();};
            dlg.showModal();
        });
    }
    if (document.readyState === 'loading') {document.addEventListener('DOMContentLoaded', init);} else {init();}
})();
