// SPDX-License-Identifier: GPL-3.0-or-later
(() => {
    function init() {
        const form = document.querySelector('[data-tl-studio]');
        if (!form) return;
        const list = form.querySelector('ol');
        let dragged;
        function announce(row) {
            const rows = [...list.children];
            form.elements.order.value = rows.map(child => child.dataset.section).join(',');
            form.querySelector('[data-studio-status]').textContent =
                row.querySelector('label').textContent.trim() + ' moved to position ' + (rows.indexOf(row) + 1) + '.';
        }
        list.addEventListener('click', event => {
            const button = event.target.closest('[data-move]');
            if (!button) return;
            const row = button.closest('li');
            if (button.dataset.move === 'up' && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
            } else if (button.dataset.move === 'down' && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
            } else {
                return;
            }
            button.focus();
            announce(row);
        });
        list.addEventListener('dragstart', event => {
            dragged = event.target.closest('li');
            if (dragged) event.dataTransfer.setData('text/plain', dragged.dataset.section);
        });
        list.addEventListener('dragend', () => { dragged = null; });
        list.addEventListener('dragover', event => { if (dragged) event.preventDefault(); });
        list.addEventListener('drop', event => {
            const target = event.target.closest('li');
            if (!dragged || !target || dragged === target) return;
            event.preventDefault();
            const bounds = target.getBoundingClientRect();
            const before = event.clientY < bounds.top + bounds.height / 2;
            list.insertBefore(dragged, before ? target : target.nextElementSibling);
            announce(dragged);
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
