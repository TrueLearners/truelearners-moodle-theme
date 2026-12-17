// SPDX-License-Identifier: GPL-3.0-or-later
(() => {
    const markMissing = image => {
        if (!image.matches?.('.login-identityprovider-btn img')) {return;}
        image.hidden = true;
        image.parentElement.classList.add('tl-provider-fallback');
    };
    document.addEventListener('error', event => markMissing(event.target), true);
    const check = () => document.querySelectorAll('.login-identityprovider-btn img').forEach(image => {
        if (image.complete && !image.naturalWidth) {markMissing(image);}
    });
    if (document.readyState === 'loading') {document.addEventListener('DOMContentLoaded', check);} else {check();}
})();
