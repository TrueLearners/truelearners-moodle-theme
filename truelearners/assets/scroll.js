// SPDX-License-Identifier: GPL-3.0-or-later
(() => {
    'use strict';
    function init() {
        const hero = document.querySelector('.tl-hero');
        const explore = document.querySelector('[data-tl-explore]');
        const reduced = matchMedia('(prefers-reduced-motion: reduce)');
        const motion = document.body.classList.contains('tl-motion');
        const plane = hero?.querySelector('.tl-flight-plane');
        const path = hero?.querySelector('.tl-flight-path');
        const length = path?.getTotalLength();
        const clamp = value => Math.min(1, Math.max(0, value));
        const selector = '[data-tl-reveal],.tl-home .coursebox,.tl-home #site-news-forum,.tl-dashboard .block_timeline,.tl-calendar .calendarmonth';
        const observer = motion && window.IntersectionObserver && new IntersectionObserver(entries => {
            for (const entry of entries) {
                entry.target.classList.toggle('tl-in-view', entry.isIntersecting);
            }
        }, {rootMargin: '0px 0px -5% 0px'});
        function observe(root) {
            if (!observer || !root.querySelectorAll) {return;}
            const watch = element => {
                element.classList.add('tl-observed');
                observer.observe(element);
            };
            if (root.matches?.(selector)) {watch(root);}
            root.querySelectorAll(selector).forEach(watch);
        }
        function targetCourses() {
            const list = document.querySelector('#frontpage-available-course-list, #frontpage-course-list');
            if (explore && list) {
                explore.href = '#' + list.id;
                list.tabIndex = -1;
            }
        }
        targetCourses();
        observe(document);
        const main = document.querySelector('#page-content');
        if (main) {
            new MutationObserver(changes => {
                changes.forEach(change => change.addedNodes.forEach(observe));
                if (explore) {targetCourses();}
            }).observe(main, {childList:true, subtree:true});
        }
        if (!motion) {return;}
        if (!hero) {
            const heading = document.querySelector('#page-header');
            if (heading) {
                const update = () => heading.style.setProperty('--tl-header-scroll',
                    String(reduced.matches ? 0 : clamp(-heading.getBoundingClientRect().top / Math.max(1, heading.offsetHeight))));
                window.addEventListener('scroll', update, {passive:true, capture:true});
                reduced.addEventListener('change', update);
                update();
            }
            return;
        }
        document.body.setAttribute('data-theme-ready', '');
        const enroll = document.querySelector('.tl-enroll');
        const reading = document.getElementById('tl-reading-progress');
        const cover = document.querySelector('.tl-cover-run');
        const feature = document.querySelector('.tl-fieldnotes');
        const stage = feature?.querySelector('.tl-notes-stage');
        const frames = stage ? Array.from(stage.querySelectorAll('.tl-scene-frame')) : [];
        const colours = [[255,220,114],[255,249,226],[206,231,214],[255,218,133],[232,239,219]];
        function fitFeature() {
            if (!feature) {return;}
            const top = parseFloat(getComputedStyle(document.body).getPropertyValue('--top')) || 0;
            const height = innerHeight - top;
            const distance = Math.max(0, frames.length - 1) * Math.max(300, height * .72);
            feature.style.setProperty('--scene-height', height + 'px');
            feature.style.setProperty('--scene-distance', distance + 'px');
            // Keep long custom copy and interactive Moodle content in normal reading order.
            const eligible = !reduced.matches && frames.length > 1 && height > 340 &&
                !stage.querySelector('a,button,input,iframe,video,audio,[tabindex]');
            feature.classList.toggle('is-pinned', eligible);
            if (eligible && frames.some(panel => panel.offsetHeight > height)) {
                feature.classList.remove('is-pinned');
            }
        }
        function drawFeature() {
            if (!feature?.classList.contains('is-pinned')) {return;}
            const distance = feature.offsetHeight - stage.offsetHeight;
            const pinnedTop = parseFloat(getComputedStyle(stage).top);
            const position = clamp((pinnedTop - feature.getBoundingClientRect().top) / distance) * (frames.length - 1);
            const index = Math.floor(position);
            const fraction = position - index;
            // Let each title settle before moving both sheets through the viewport.
            const mix = clamp((fraction - .12) / .76);
            const turn = mix * mix * (3 - 2 * mix);
            const from = colours[index % colours.length];
            const to = colours[(index + 1) % colours.length];
            stage.style.setProperty('--scene-paper', 'rgb(' + from.map((c,i) => Math.round(c + (to[i]-c)*turn)).join(',') + ')');
            frames.forEach((panel,i) => {
                const offset = i - index - turn;
                const away = Math.min(1, Math.abs(offset));
                panel.style.setProperty('--offset', String(Math.max(-1,Math.min(1,offset))));
                panel.style.setProperty('--away', String(away));
                panel.style.setProperty('--ink-alpha', String(1 - away));
            });
        }
        const letters = new Set(document.querySelectorAll('.tl-letter'));
        for (const heading of document.querySelectorAll('.tl-home :is(h2,h3,h4)')) {
            if (/^Improve your student now\.?$/i.test(heading.textContent.trim())) {
                const section = heading.closest('.tl-slide,.tl-sponsor,.summarytext,.no-overflow') || heading.parentElement;
                section.classList.add('tl-letter');
                if (!document.getElementById('student-letter')) {section.id = 'student-letter';}
                letters.add(section);
            }
        }
        fitFeature();
        let frame = 0;
        function draw() {
            frame = 0;
            drawFeature();
            for (const letter of letters) {
                const progress = clamp((innerHeight - letter.getBoundingClientRect().top) / (innerHeight * .68));
                letter.style.setProperty('--letter', reduced.matches ? 1 : progress);
            }
            if (enroll) {
                const travel = (innerHeight - enroll.getBoundingClientRect().top) / Math.max(1, innerHeight * .55);
                enroll.style.setProperty('--tl-invite', String(reduced.matches ? 1 : clamp(travel)));
            }
            if (reading) {
                const page = document.scrollingElement;
                const distance = page.scrollHeight - page.clientHeight;
                reading.style.setProperty('--tl-read', String(distance > 0 ? clamp(page.scrollTop / distance) : 0));
            }
            if (cover) {
                const travel = Math.max(1, cover.offsetHeight - cover.firstElementChild.offsetHeight);
                const turn = reduced.matches ? 0 : clamp(-cover.getBoundingClientRect().top / travel);
                cover.style.setProperty('--tl-turn', String(turn));
            }
            const progress = reduced.matches ? 0 : clamp(-hero.getBoundingClientRect().top / hero.offsetHeight);
            hero.style.setProperty('--tl-shift', String(progress));
            if (plane && length) {
                const position = length * progress;
                const point = path.getPointAtLength(position);
                const ahead = path.getPointAtLength(Math.min(length, position + 1));
                const behind = path.getPointAtLength(Math.max(0, position - 1));
                const angle = Math.atan2(ahead.y - behind.y, ahead.x - behind.x) * 180 / Math.PI;
                plane.setAttribute('transform', 'translate(' + point.x + ' ' + point.y + ') rotate(' + angle + ')');
            }
        }
        const schedule = () => {if (!frame) {frame = requestAnimationFrame(draw);}};
        window.addEventListener('scroll', schedule, {passive:true, capture:true});
        const refit = () => {fitFeature(); schedule();};
        window.addEventListener('resize', refit);
        reduced.addEventListener('change', refit);
        document.fonts?.ready.then(refit);
        draw();
    }
    if (document.readyState === 'loading') {document.addEventListener('DOMContentLoaded', init);} else {init();}
})();
