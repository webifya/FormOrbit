/* FormOrbit: Import Public Form. Detects fields on a public page and lets the admin map them before creating a form. */
(function () {
    'use strict';
    const cfg = window.FormOrbitImportUrl || {};
    const analyze = document.getElementById('fo-import-analyze');
    if (!analyze) return;
    const input = document.getElementById('fo-import-source');
    const status = document.getElementById('fo-import-status');
    const review = document.getElementById('fo-import-review');
    const create = document.getElementById('fo-import-create');
    const tbody = review.querySelector('tbody');
    const chooser = review.querySelector('.fo-import-choose');
    const which = document.getElementById('fo-import-which');
    const summary = review.querySelector('.fo-import-summary');
    let result = null;

    function esc(value) { const d = document.createElement('div'); d.textContent = String(value == null ? '' : value); return d.innerHTML; }
    function say(message, kind) { status.className = 'fo-import-status' + (kind ? ' is-' + kind : ''); status.textContent = message; }
    function typeOptions(selected) { return Object.entries(cfg.types || {}).map(([value, label]) => `<option value="${esc(value)}"${value === selected ? ' selected' : ''}>${esc(label)}</option>`).join(''); }
    function updateSummary() {
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const included = rows.filter(row => row.querySelector('[data-k="include"]').checked).length;
        summary.textContent = `${included} of ${rows.length} fields will be imported.`;
        create.querySelector('button[type=submit]').disabled = included === 0;
    }
    function renderForm(index) {
        const form = result.forms[index];
        tbody.innerHTML = form.fields.map((field, i) => `<tr data-i="${i}">
            <td><input type="checkbox" data-k="include" checked aria-label="Include ${esc(field.label)}"></td>
            <td><input type="text" data-k="label" value="${esc(field.label)}" aria-label="Label" maxlength="200"></td>
            <td><select data-k="type" aria-label="Field type">${typeOptions(field.type)}</select></td>
            <td><input type="checkbox" data-k="required" ${field.required ? 'checked' : ''} aria-label="Required"></td>
            <td><code>${esc(field.detected || field.type)}</code>${field.options && field.options.length ? `<small>${esc(field.options.slice(0, 4).join(', '))}${field.options.length > 4 ? ` +${field.options.length - 4}` : ''}</small>` : ''}</td>
        </tr>`).join('');
        updateSummary();
    }

    input.addEventListener('input', function () { input.setCustomValidity(''); });
    analyze.addEventListener('submit', function (event) {
        event.preventDefault();
        const url = input.value.trim();
        if (!/^https?:\/\/[^\s/$.?#].[^\s]*$/i.test(url)) {
            input.setCustomValidity('Enter a full address starting with https://');
            input.reportValidity();
            say('Enter a full address starting with https:// — for example https://example.com/contact/.', 'error');
            return;
        }
        const button = analyze.querySelector('button');
        button.disabled = true;
        say('Reading the page…', 'busy');
        review.hidden = true;
        const body = new URLSearchParams({ action: 'formorbit_analyze_public_form', nonce: cfg.nonce, source_url: url });
        fetch(cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
            .then(response => response.json().catch(() => ({ success: false, data: { message: 'The server returned an unexpected response.' } })))
            .then(function (response) {
                if (!response.success) { say((response.data && response.data.message) || 'The page could not be analysed.', 'error'); return; }
                result = response.data;
                const total = result.forms.reduce((sum, form) => sum + form.fields.length, 0);
                say(`Found ${result.forms.length === 1 ? 'a form' : result.forms.length + ' forms'} with ${total} importable field${total === 1 ? '' : 's'}.`, 'ok');
                chooser.hidden = result.forms.length < 2;
                which.innerHTML = result.forms.map((form, i) => `<option value="${i}">${esc(form.name)} — ${form.fields.length} fields</option>`).join('');
                create.elements.source_url.value = result.url;
                create.elements.form_name.value = result.title || '';
                renderForm(0);
                review.hidden = false;
                review.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(function () { say('The request failed. Check your connection and try again.', 'error'); })
            .finally(function () { button.disabled = false; });
    });
    which.addEventListener('change', function () { renderForm(Number(which.value)); });
    tbody.addEventListener('change', updateSummary);
    create.addEventListener('submit', function (event) {
        if (!result) { event.preventDefault(); return; }
        const form = result.forms[Number(which.value || 0)];
        const mapping = Array.from(tbody.querySelectorAll('tr')).map(function (row) {
            const field = form.fields[Number(row.dataset.i)];
            return { id: field.id, include: row.querySelector('[data-k="include"]').checked, label: row.querySelector('[data-k="label"]').value, type: row.querySelector('[data-k="type"]').value, required: row.querySelector('[data-k="required"]').checked, options: field.options || [], placeholder: field.placeholder || '' };
        });
        create.elements.mapping.value = JSON.stringify(mapping);
    });
})();
