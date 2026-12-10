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
    window.FormOrbitUI = { toast: toast };
}());
