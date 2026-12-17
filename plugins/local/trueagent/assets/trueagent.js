// SPDX-License-Identifier: GPL-3.0-or-later
(() => {
    function init() {
        const dialog = document.querySelector('#tl-agent');
        let toggle = document.querySelector('.tl-agent-toggle');
        if (dialog && !toggle) {
            const template = document.querySelector('#tl-agent-launcher');
            toggle = template?.content.firstElementChild.cloneNode(true);
            const nav = document.querySelector('#usernavigation');
            if (toggle && nav) nav.prepend(toggle);
            if (toggle && !nav) {
                toggle.classList.add('tl-agent-toggle--floating');
                document.body.append(toggle);
            }
        }
        if (!dialog || !toggle || !dialog.showModal) return;
        const form = dialog.querySelector('form');
        const field = dialog.querySelector('input');
        const status = dialog.querySelector('[data-agent-status]');
        const results = dialog.querySelector('[data-agent-results]');
        const more = dialog.querySelector('[data-agent-more]');
        const answer = dialog.querySelector('[data-agent-answer]');
        const handle = dialog.querySelector('[data-agent-handle]');
        let request, answerRequest, timer, overviewTimer, drag, moved = false;
        const safeUrl = value => {
            try {
                const url = new URL(value, location.href);
                return ['http:', 'https:', 'file:'].includes(url.protocol) ? url.href : '';
            } catch {
                return '';
            }
        };
        // Spectrum UI Command Search keeps one persistent highlight and remeasures its active row.
        // Adapted from arihantcodes/spectrum-ui (Apache-2.0), see spectrum-ui-LICENSE.txt.
        const groups = results.querySelector('[data-agent-groups]');
        const highlight = results.querySelector('[data-agent-highlight]');
        let activeRow = null;
        function moveHighlight(row) {
            activeRow = row;
            highlight.style.opacity = row ? '1' : '0';
            if (row) {
                highlight.style.transform = 'translateY(' + row.offsetTop + 'px)';
                highlight.style.height = row.offsetHeight + 'px';
            }
        }
        function renderGroups(items) {
            groups.replaceChildren();
            const categories = new Map();
            for (const {title, url, kind} of items) {
                const href = safeUrl(url);
                if (!href) continue;
                if (!categories.has(kind)) {
                    const group = document.createElement('div');
                    const heading = document.createElement('h3');
                    heading.textContent = kind;
                    group.append(heading);
                    groups.append(group);
                    categories.set(kind, group);
                }
                const link = document.createElement('a');
                link.href = href;
                link.textContent = title;
                link.addEventListener('pointerenter', () => moveHighlight(link));
                link.addEventListener('focus', () => moveHighlight(link));
                categories.get(kind).append(link);
            }
            moveHighlight(groups.querySelector('a'));
        }
        results.addEventListener('pointerleave', () => moveHighlight(groups.querySelector('a:focus') || groups.querySelector('a')));
        results.addEventListener('keydown', event => {
            if (!['ArrowDown','ArrowUp'].includes(event.key)) return;
            const links = [...groups.querySelectorAll('a')];
            if (!links.length) return;
            const index = links.indexOf(activeRow);
            event.preventDefault();
            links[(index + (event.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length].focus();
        });
        async function search(committed = false) {
            clearTimeout(timer);
            clearTimeout(overviewTimer);
            answerRequest?.abort();
            if (answer) answer.hidden = true;
            request?.abort();
            renderGroups([]);
            more.hidden = true;
            const query = field.value.trim();
            if (query.length < 2) {
                status.textContent = 'Enter at least two characters.';
                return;
            }
            status.textContent = 'Searching…';
            const active = new AbortController();
            request = active;
            try {
                const endpoint = new URL(dialog.dataset.endpoint, location.href);
                endpoint.searchParams.set('q', query);
                const response = await fetch(endpoint, {signal: active.signal});
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (active.signal.aborted) return;
                renderGroups(data.results);
                if (data.more && safeUrl(data.more)) {
                    more.href = safeUrl(data.more);
                    more.hidden = false;
                }
                status.textContent = data.results.length ? data.results.length + ' results' : 'No matching pages or courses.';
                if (answer && query.length >= 3) {
                    if (committed) requestOverview(query);
                    else overviewTimer = setTimeout(() => requestOverview(query), 850);
                }
            } catch {
                if (!active.signal.aborted) status.textContent = 'Search is temporarily unavailable.';
            }
        }
        async function requestOverview(query) {
            if (!dialog.open || field.value.trim() !== query) return;
            const active = new AbortController();
            answerRequest = active;
            answer.hidden = false;
            const message = answer.querySelector('p');
            message.textContent = 'Reading approved site sources…';
            try {
                const response = await fetch(dialog.dataset.endpoint, {
                    method: 'POST', signal: active.signal,
                    body: new URLSearchParams({q: query, overview: '1', sesskey: dialog.dataset.overviewKey}),
                });
                const data = await response.json();
                if (!active.signal.aborted) {
                    if (response.status === 429) answer.hidden = true;
                    else if (data.answer?.trim()) message.textContent = data.answer;
                    else answer.hidden = true;
                }
            } catch {
                if (!active.signal.aborted) answer.hidden = true;
            }
        }
        function place(x, y) {
            const {width, height} = dialog.getBoundingClientRect();
            dialog.style.left = Math.max(4, Math.min(innerWidth - width - 4, x)) + 'px';
            dialog.style.top = Math.max(4, Math.min(innerHeight - height - 4, y)) + 'px';
            moved = true;
        }
        handle.addEventListener('pointerdown', event => {
            if (event.button !== 0) return;
            const rect = dialog.getBoundingClientRect();
            drag = [event.clientX - rect.left, event.clientY - rect.top];
            handle.setPointerCapture(event.pointerId);
        });
        handle.addEventListener('pointermove', event => {
            if (drag) place(event.clientX - drag[0], event.clientY - drag[1]);
        });
        handle.addEventListener('lostpointercapture', () => { drag = null; });
        handle.addEventListener('keydown', event => {
            const delta = {ArrowUp:[0,-24], ArrowDown:[0,24], ArrowLeft:[-24,0], ArrowRight:[24,0]}[event.key];
            if (!delta) return;
            event.preventDefault();
            const rect = dialog.getBoundingClientRect();
            place(rect.left + delta[0], rect.top + delta[1]);
        });
        const fit = () => {
            if (dialog.open && moved) {
                const rect = dialog.getBoundingClientRect();
                place(rect.left, rect.top);
            }
        };
        window.addEventListener('resize', fit);
        new ResizeObserver(fit).observe(dialog);
        toggle.addEventListener('click', () => {
            if (!dialog.open) dialog.showModal();
            field.focus();
        });
        document.addEventListener('keydown', event => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]:not(#tl-agent)')) {
                event.preventDefault();
                toggle.click();
            }
        });
        dialog.querySelector('[data-agent-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('keydown', event => {
            if (event.key === 'Escape' && dialog.open) {
                event.preventDefault();
                dialog.close();
            }
        });
        dialog.addEventListener('close', () => {
            clearTimeout(timer);
            request?.abort();
            answerRequest?.abort();
            if (answer) answer.hidden = true;
            clearTimeout(overviewTimer);
            toggle.focus();
        });
        field.addEventListener('input', () => {
            clearTimeout(timer);
            request?.abort();
            answerRequest?.abort();
            if (answer) answer.hidden = true;
            clearTimeout(overviewTimer);
            timer = setTimeout(search, 280);
        });
        field.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown' && results.querySelector('a')) {
                event.preventDefault();
                results.querySelector('a').focus();
            }
        });
        form.addEventListener('submit', event => {event.preventDefault(); search(true);});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
