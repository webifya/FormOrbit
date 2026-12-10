/* FormOrbit admin UI helpers: toasts and copy buttons, shared by Free and Pro screens. */
(function () {
    'use strict';
    function region() {
        let host = document.querySelector('.fo-toasts');
        if (!host) {
            host = document.createElement('div');
            host.className = 'fo-toasts';
            host.setAttribute('role', 'status');
            host.setAttribute('aria-live', 'polite');
            document.body.appendChild(host);
        }
        return host;
    }
    function toast(message, type) {
        const node = document.createElement('div');
        node.className = 'fo-toast' + (type === 'error' ? ' is-error' : '');
        node.textContent = String(message || '');
        region().appendChild(node);
        window.setTimeout(function () { node.classList.add('is-leaving'); window.setTimeout(function () { node.remove(); }, 220); }, type === 'error' ? 5200 : 2600);
    }
    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-fo-copy]');
        if (!button || !navigator.clipboard) return;
        event.preventDefault();
        navigator.clipboard.writeText(button.getAttribute('data-fo-copy')).then(function () { toast(button.getAttribute('data-fo-copied') || 'Copied to clipboard'); });
    });
    // Entries bulk selection.
    function syncBulk() {
        const boxes = document.querySelectorAll('#fo-entries-bulk input[name="entries[]"]');
        const checked = Array.prototype.filter.call(boxes, function (box) { return box.checked; }).length;
        const bar = document.getElementById('fo-bulkbar');
        if (!bar) return;
        bar.classList.toggle('is-visible', checked > 0);
        const label = document.getElementById('fo-bulk-count');
        if (label) label.textContent = checked + ' selected';
        const all = document.getElementById('fo-check-all');
        if (all) { all.checked = checked > 0 && checked === boxes.length; all.indeterminate = checked > 0 && checked < boxes.length; }
    }
    document.addEventListener('change', function (event) {
        if (event.target.id === 'fo-check-all') {
            document.querySelectorAll('#fo-entries-bulk input[name="entries[]"]').forEach(function (box) { box.checked = event.target.checked; });
        }
        if (event.target.closest && event.target.closest('#fo-entries-bulk')) syncBulk();
    });
    // Forms list search.
    document.addEventListener('input', function (event) {
        if (event.target.id !== 'webform-form-search') return;
        const term = event.target.value.trim().toLowerCase();
        let visible = 0;
        document.querySelectorAll('.webform-forms-table tbody tr[data-form-title]').forEach(function (row) {
            const match = !term || row.getAttribute('data-form-title').indexOf(term) !== -1;
            row.hidden = !match;
            if (match) visible++;
        });
        const empty = document.querySelector('.webform-no-search-results');
        if (empty) empty.hidden = visible > 0;
    });
    document.addEventListener('change', function (event) {
        const bar = event.target.closest && event.target.closest('form.fo-filterbar');
        if (bar && event.target.matches('select, input[type=date]')) bar.submit();
    });
    // Template gallery: category, search and feature filters, plus full preview dialog.
    (function () {
        const grid = document.querySelector('.fo-template-grid');
        if (!grid) return;
        const cards = Array.prototype.slice.call(grid.querySelectorAll('.fo-template'));
        const realCount = cards.filter(function (card) { return !card.classList.contains('fo-template-upsell'); }).length;
        const search = document.getElementById('fo-template-search');
        const count = document.querySelector('.fo-gallery-count');
        const empty = document.querySelector('.fo-gallery-empty');
        const state = { cat: '', term: '', features: [], edition: '' };
        function apply() {
            let shown = 0;
            cards.forEach(function (card) {
                const features = (card.getAttribute('data-features') || '').split(' ');
                if (card.classList.contains('fo-template-upsell')) { card.hidden = !!(state.cat || state.term || state.features.length || state.edition === 'pro'); return; }
                const ok = (!state.edition || card.getAttribute('data-edition') === state.edition)
                    && (!state.cat || card.getAttribute('data-category') === state.cat)
                    && (!state.term || card.getAttribute('data-search').indexOf(state.term) !== -1)
                    && state.features.every(function (f) { return features.indexOf(f) !== -1; });
                card.hidden = !ok;
                if (ok) shown++;
            });
            if (count) count.textContent = shown === realCount ? '' : shown + (shown === 1 ? ' template' : ' templates');
            if (empty) empty.hidden = shown > 0;
        }
        document.querySelectorAll('[data-fo-cat]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelectorAll('[data-fo-cat]').forEach(function (b) { b.classList.toggle('is-active', b === button); });
                state.cat = button.getAttribute('data-fo-cat');
                apply();
            });
        });
        document.querySelectorAll('[data-fo-feature]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                const on = chip.getAttribute('aria-pressed') !== 'true';
                chip.setAttribute('aria-pressed', on ? 'true' : 'false');
                const f = chip.getAttribute('data-fo-feature');
                state.features = on ? state.features.concat(f) : state.features.filter(function (x) { return x !== f; });
                apply();
            });
        });
        if (search) search.addEventListener('input', function () { state.term = search.value.trim().toLowerCase(); apply(); });
        document.querySelectorAll('[data-fo-edition]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelectorAll('[data-fo-edition]').forEach(function (b) { b.setAttribute('aria-pressed', b === button ? 'true' : 'false'); });
                state.edition = button.getAttribute('data-fo-edition');
                apply();
            });
        });
        const reset = document.getElementById('fo-gallery-reset');
        if (reset) reset.addEventListener('click', function () {
            state.cat = ''; state.term = ''; state.features = []; state.edition = '';
            document.querySelectorAll('[data-fo-edition]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-fo-edition') ? 'false' : 'true'); });
            if (search) search.value = '';
            document.querySelectorAll('[data-fo-feature]').forEach(function (c) { c.setAttribute('aria-pressed', 'false'); });
            document.querySelectorAll('[data-fo-cat]').forEach(function (b) { b.classList.toggle('is-active', !b.getAttribute('data-fo-cat')); });
            apply();
        });
        const dialog = document.getElementById('fo-template-dialog');
        let opener = null;
        function close() { if (!dialog) return; dialog.hidden = true; document.body.classList.remove('fo-modal-open'); if (opener) opener.focus(); }
        grid.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-fo-preview]');
            if (!trigger || !dialog) return;
            const card = trigger.closest('.fo-template');
            const data = JSON.parse(card.querySelector('.fo-template-data').textContent);
            opener = trigger;
            dialog.querySelector('h2').textContent = data.name;
            dialog.querySelector('header p').textContent = data.description;
            dialog.querySelector('.fo-template-dialog-cat').textContent = data.category;
            const install = dialog.querySelector('.fo-template-dialog-install');
            install.href = data.install;
            install.textContent = data.installLabel || 'Use this template';
            if (data.locked && data.install.indexOf(window.location.origin) !== 0) { install.target = '_blank'; install.rel = 'noopener noreferrer'; } else { install.removeAttribute('target'); install.removeAttribute('rel'); }
            const body = dialog.querySelector('.fo-template-dialog-body');
            body.innerHTML = '';
            body.appendChild(card.querySelector('template.fo-template-full').content.cloneNode(true));
            body.scrollTop = 0;
            dialog.hidden = false;
            document.body.classList.add('fo-modal-open');
            dialog.querySelector('.fo-template-dialog-install').focus();
        });
        if (dialog) {
            dialog.addEventListener('click', function (event) { if (event.target === dialog || event.target.closest('[data-fo-close]')) close(); });
            document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !dialog.hidden) close(); });
        }
        apply();
    }());
    window.FormOrbitUI = { toast: toast };
}());
