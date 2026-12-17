// SPDX-License-Identifier: GPL-3.0-or-later
define('theme_truelearners/public-lazy', ['theme_truelearners/runtime-lazy'], function(runtime) {
    'use strict';
    const {React, ReactDOM} = runtime;
    const h = React.createElement;

    function Filter({section}) {
        const [term, setTerm] = React.useState('');
        const [count, setCount] = React.useState('');
        React.useLayoutEffect(() => {
            const query = term.trim().toLowerCase();
            const apply = () => {
                const rows = section.querySelectorAll('.coursebox');
                let matched = 0;
                rows.forEach(row => {
                    const visible = row.textContent.toLowerCase().includes(query);
                    row.classList.toggle('tl-filtered-out', !visible);
                    if (visible) {matched++;}
                });
                setCount(query ? matched + ' of ' + rows.length : '');
            };
            apply();
            const observer = new MutationObserver(changes => {
                if (changes.some(change => !change.target.parentElement?.closest('.tl-filter') &&
                    !change.target.closest?.('.tl-filter'))) {apply();}
            });
            observer.observe(section, {childList:true, subtree:true, characterData:true});
            return () => {
                observer.disconnect();
                section.querySelectorAll('.tl-filtered-out').forEach(row => row.classList.remove('tl-filtered-out'));
            };
        }, [section, term]);
        return h(React.Fragment, null,
            h('input', {type:'search', 'aria-label':'Search courses', placeholder:'Search courses', value:term,
                onChange:e => setTerm(e.target.value)}),
            h('span', {role:'status'}, count));
    }

    function init() {
        const main = document.getElementById('region-main');
        if (!main) {return;}
        function mount() {
            const section = main.querySelector('#frontpage-available-course-list');
            const heading = section?.querySelector('h2');
            if (!heading || !section.querySelector('.coursebox') || section.querySelector('.tl-filter')) {return;}
            const bar = document.createElement('div');
            bar.className = 'tl-filter';
            heading.after(bar);
            ReactDOM.createRoot(bar).render(h(Filter, {section}));
        }
        mount();
        new MutationObserver(changes => {
            if (changes.some(change => Array.from(change.addedNodes).some(node => node.nodeType === 1 &&
                (node.matches('h2,.coursebox,#frontpage-available-course-list') || node.querySelector('.coursebox,h2'))))) {mount();}
        }).observe(main, {subtree:true, childList:true});
    }
    return {init};
});
