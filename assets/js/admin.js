(function ($) {
    'use strict';

    const fieldLabels = {
        name: 'Name',
        text: 'Text',
        email: 'Email',
        textarea: 'Long text',
        select: 'Dropdown',
        radio: 'Radio',
        checkbox: 'Checkbox',
        number: 'Number',
        date: 'Date',
        time: 'Time',
        phone: 'Phone',
        url: 'Website',
        file: 'File upload',
        consent: 'Consent',
        poll: 'Poll question',
        quiz: 'Quiz question',
        rating: 'Rating',
        slider: 'Slider',
        hidden: 'Hidden field',
        html: 'HTML content',
        captcha: 'Security check',
        heading: 'Heading'
    };
    const choiceTypes = ['select', 'radio', 'checkbox', 'poll', 'quiz'];
    const conversionFamilies = [
        ['text', 'email', 'phone', 'url'],
        ['textarea', 'post_body', 'post_excerpt'],
        ['select', 'radio', 'checkbox'],
        ['poll', 'quiz'],
        ['number', 'currency', 'quantity', 'donation'],
        ['date', 'time', 'appointment'],
        ['rating', 'slider', 'nps'],
        ['field_group', 'repeater'],
        ['product', 'product_option', 'shipping']
    ];
    const fieldExtensions = {};
    const registeredFieldIcons = {};
    let layoutToolsEnabled = false;
    let fieldDropHandler = null;
    let sortablePointer = null;
    let externalDropHandled = false;
    let schema = [];
    let activeStage = 0;
    let selectedId = null;
    let dirty = false;
    let history = [];
    let historyIndex = -1;
    let historyTimer = null;
    let multi = new Set();
    let autosaveTimer = null;
    let saving = false;
    let lastSavedAt = null;
    const icons = {
        up: '<path d="M12 19V5M6 11l6-6 6 6"/>', down: '<path d="M12 5v14M6 13l6 6 6-6"/>',
        copy: '<rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6.5A2.5 2.5 0 0 0 13.5 4h-7A2.5 2.5 0 0 0 4 6.5v7A2.5 2.5 0 0 0 6.5 16H8"/>',
        trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4.5h6V7"/>',
        drag: '<circle cx="9" cy="6" r="1.3"/><circle cx="15" cy="6" r="1.3"/><circle cx="9" cy="12" r="1.3"/><circle cx="15" cy="12" r="1.3"/><circle cx="9" cy="18" r="1.3"/><circle cx="15" cy="18" r="1.3"/>',
        plus: '<path d="M12 5v14M5 12h14"/>', x: '<path d="M6 6l12 12M18 6 6 18"/>', edit: '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/>',
        eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
        logic: '<path d="M6 4v6a4 4 0 0 0 4 4h8M14 10l4 4-4 4"/>'
    };
    function ico(name) { return `<svg class="fo-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[name] || ''}</svg>`; }
    function notify(message, type) { if (window.FormOrbitUI) window.FormOrbitUI.toast(message, type); else if (type === 'error') window.alert(message); }

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function uid(prefix) {
        return prefix + '_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    }

    function snapshot() {
        return JSON.stringify({ schema, activeStage, selectedId });
    }

    function updateHistoryButtons() {
        $('#webform-undo').prop('disabled', historyIndex <= 0);
        $('#webform-redo').prop('disabled', historyIndex < 0 || historyIndex >= history.length - 1);
    }

    function pushHistory() {
        const next = snapshot();
        if (history[historyIndex] === next) return;
        if (historyIndex >= 0 && JSON.parse(next).schema && history[historyIndex] && JSON.stringify(JSON.parse(history[historyIndex]).schema) !== JSON.stringify(JSON.parse(next).schema)) markChanged();
        history = history.slice(0, historyIndex + 1);
        history.push(next);
        if (history.length > 60) history.shift();
        historyIndex = history.length - 1;
        updateHistoryButtons();
    }

    function scheduleHistory() {
        window.clearTimeout(historyTimer);
        historyTimer = window.setTimeout(pushHistory, 180);
    }

    function applyHistory(index) {
        if (!history[index]) return;
        const state = JSON.parse(history[index]);
        schema = state.schema;
        activeStage = Math.max(0, Math.min(state.activeStage, schema.length - 1));
        selectedId = state.selectedId;
        historyIndex = index;
        dirty = true;
        markChanged();
        render();
        updateHistoryButtons();
    }

    function load() {
        const raw = $('#webform-schema').val();
        try {
            schema = raw ? JSON.parse(raw) : [];
        } catch (error) {
            schema = [];
        }
        if (!Array.isArray(schema) || !schema.length) {
            schema = [{ id: uid('stage'), title: 'Page 1', fields: [] }];
        }
        schema.forEach(page => { if (/^Stage \d+$/.test(page.title || '')) page.title = page.title.replace(/^Stage /, 'Page '); });
        pushHistory();
        render();
    }

    function selectedField() {
        return (schema[activeStage].fields || []).find((field) => field.id === selectedId);
    }

    function compatibleFieldTypes(type) {
        const family = conversionFamilies.find((types) => types.includes(type));
        return (family || [type]).filter((candidate) => fieldLabels[candidate]);
    }

    function countryName(code) {
        try { return new Intl.DisplayNames([document.documentElement.lang || 'en'], { type: 'region' }).of(code) || code; }
        catch (error) { return code; }
    }

    function phoneCountryOptions(selected) {
        return Object.entries(WebformAdmin.phoneCountries || {}).sort((a, b) => countryName(a[0]).localeCompare(countryName(b[0]))).map(([code, prefix]) => `<option value="${code}" ${code === selected ? 'selected' : ''}>${escapeHtml(countryName(code))} (${escapeHtml(prefix)})</option>`).join('');
    }

    function nameParts(format) {
        const formats = {
            full: ['Full name'], first: ['First name'], middle: ['Middle name'], last: ['Last name'],
            first_middle: ['First name', 'Middle name'], first_last: ['First name', 'Last name'],
            middle_last: ['Middle name', 'Last name'], first_middle_last: ['First name', 'Middle name', 'Last name']
        };
        return formats[format] || formats.first_last;
    }

    function preview(field) {
        if (fieldExtensions[field.type] && typeof fieldExtensions[field.type].preview === 'function') {
            return fieldExtensions[field.type].preview(field, escapeHtml);
        }
        const placeholder = escapeHtml(field.placeholder || field.label || '');
        if (!fieldLabels[field.type]) {
            return '<span class="webform-preview-unsupported">This field requires the plugin that created it.</span>';
        }
        if (field.type === 'name') {
            return `<span class="webform-preview-name webform-preview-name-${nameParts(field.name_format).length}">${nameParts(field.name_format).map((part) => `<i>${part}</i>`).join('')}</span>`;
        }
        if (field.type === 'textarea') return `<span class="webform-preview-control webform-preview-textarea">${placeholder}</span>`;
        if (field.type === 'select') return `<span class="webform-preview-control">${escapeHtml((field.options || [])[0] || 'Select an option')} ▾</span>`;
        if (['radio', 'checkbox', 'poll', 'quiz'].includes(field.type)) {
            const columns = Math.max(1, Math.min(4, Number(field.choice_columns || 1)));
            const marker = field.type === 'checkbox' ? '□' : '○';
            return `<span class="webform-preview-options webform-preview-choices webform-choice-columns-${columns}">${(field.options || []).slice(0, 8).map((option) => `<i>${marker} ${escapeHtml(option)}</i>`).join('')}</span>`;
        }
        if (field.type === 'consent') return `<span class="webform-preview-control">□ ${escapeHtml(field.consent_text || field.label || 'I agree')}</span>`;
        if (field.type === 'rating') {
            const max = Math.min(10, Math.max(3, Number(field.rating_max) || 5));
            const icon = field.rating_icon || 'star';
            const glyph = icon === 'heart' ? '♥' : icon === 'circle' ? '●' : '★';
            const items = Array.from({ length: max }, (_, i) => icon === 'number' ? `<b>${i + 1}</b>` : glyph).join('');
            return `<span class="webform-preview-rating is-${escapeHtml(icon)} is-${escapeHtml(field.rating_size || 'md')}" style="color:${/^#[0-9a-f]{6}$/i.test(field.rating_color || '') ? field.rating_color : '#f5a524'}">${items}</span>`;
        }
        if (field.type === 'slider') {
            const min = Number(field.min || 0), max = Number(field.max ?? 100), start = field.slider_default !== '' && field.slider_default != null ? Number(field.slider_default) : min;
            const pct = max > min ? Math.max(0, Math.min(100, (start - min) / (max - min) * 100)) : 0;
            return `<span class="webform-preview-slider" style="--fill:${pct}%"><em>${escapeHtml((field.slider_prefix || '') + start + (field.slider_suffix || ''))}</em><i></i></span>`;
        }
        if (field.type === 'file') return '<span class="webform-preview-control">Choose file</span>';
        if (field.type === 'html') return `<span class="webform-preview-html">${escapeHtml($(field.html || '').text() || 'HTML content')}</span>`;
        if (field.type === 'heading') return '';
        if (field.type === 'captcha') return '<span class="webform-preview-control">Google reCAPTCHA</span>';
        if (field.type === 'hidden') return '<span class="webform-preview-control">Hidden value</span>';
        const previewIcons = {
            email: '✉', number: '#', date: '▣', time: '◷', phone: '☎', url: '↗'
        };
        const icon = previewIcons[field.type] ? `<i class="webform-preview-icon">${previewIcons[field.type]}</i>` : '';
        return `<span class="webform-preview-control webform-preview-${escapeHtml(field.type)}">${placeholder}${icon}</span>`;
    }

    function fieldCard(field) {
        const width = field.style && field.style.width ? String(field.style.width) : '100';
        const widthValues = { auto: 'auto', 100: '100%', 75: '74%', 50: '49%', 33: '32%' };
        const widthStyle = layoutToolsEnabled ? ` style="--preview-width:${widthValues[width] || '100%'}"` : '';
        const widthClass = (layoutToolsEnabled && width === 'auto' ? 'is-width-auto' : '') + (['50', '33', '25'].includes(String(width)) ? ' is-narrow' : '');
        const iconClass = field.icon && registeredFieldIcons[field.icon] ? registeredFieldIcons[field.icon] : '';
        const icon = iconClass ? `<span class="dashicons ${escapeHtml(iconClass)} webform-field-icon" aria-hidden="true"></span>` : '';
        const layoutControls = layoutToolsEnabled && field.id === selectedId ? `<div class="webform-card-widths" role="group" aria-label="Field layout"><button type="button" data-card-resize="-1" title="Make field narrower" aria-label="Make field narrower">−</button><button type="button" data-card-width="auto" class="${width === 'auto' ? 'is-active' : ''}" title="Fill available row space"><span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>${width === 'auto' ? 'Auto' : width + '%'}</button><button type="button" data-card-resize="1" title="Make field wider" aria-label="Make field wider">＋</button><button type="button" data-card-row="1" class="${field.row_start ? 'is-active' : ''}" title="Start a new row" aria-label="Start a new row"><span class="dashicons dashicons-arrow-down-alt" aria-hidden="true"></span></button></div>` : '';
        const isSelected = field.id === selectedId;
        const hasLogic = field.condition && field.condition.enabled;
        const tools = `<div class="fo-card-tools" role="toolbar" aria-label="Field actions">
                <button type="button" data-card-act="up" title="Move up (Alt+↑)" aria-label="Move field up">${ico('up')}</button>
                <button type="button" data-card-act="down" title="Move down (Alt+↓)" aria-label="Move field down">${ico('down')}</button>
                <button type="button" class="webform-duplicate-field" title="Duplicate (Ctrl+D)" aria-label="Duplicate field">${ico('copy')}</button>
                <button type="button" class="webform-remove-field" title="Delete (Del)" aria-label="Delete field">${ico('trash')}</button>
            </div>`;
        return `${field.row_start && layoutToolsEnabled ? '<span class="webform-row-break" aria-hidden="true"></span>' : ''}<div class="webform-field-card webform-field-card-${escapeHtml(field.type)} ${widthClass} ${isSelected ? 'is-selected' : ''} ${multi.has(field.id) ? 'is-multi' : ''}" data-id="${escapeHtml(field.id)}"${widthStyle} tabindex="0" aria-label="${escapeHtml((fieldLabels[field.type] || field.type) + ': ' + (field.label || ''))}">
            <span class="webform-drag" aria-hidden="true" title="Drag to reorder">${ico('drag')}</span>
            <div class="webform-field-preview" style="${fieldPreviewStyle(field)}"><strong>${icon}${escapeHtml(field.label)}${field.required ? ' <em>*</em>' : ''}</strong>${preview(field)}${field.help ? `<small class="fo-card-help">${escapeHtml(field.help)}</small>` : ''}</div>
            <span class="webform-type">${hasLogic ? `<i class="fo-logic-flag" title="Has conditional logic">${ico('logic')}</i>` : ''}${escapeHtml(fieldLabels[field.type] || field.type)}</span>
            ${tools}
            ${layoutControls}
        </div>`;
    }

    function render() {
        if (activeStage >= schema.length) activeStage = schema.length - 1;
        $('#webform-stage-tabs').html(schema.map((stage, index) =>
            `<button type="button" class="webform-stage-tab ${index === activeStage ? 'is-active' : ''}" data-stage="${index}"><i class="fo-step-num">${index + 1}</i><span>${escapeHtml(stage.title)}</span><small>${(stage.fields || []).length}</small><span class="dashicons dashicons-edit webform-edit-stage" title="Rename page" role="button" aria-label="Rename page"></span>${schema.length > 1 ? '<span class="webform-remove-stage" title="Remove page" role="button" aria-label="Remove page">×</span>' : ''}</button>`
        ).join(''));
        $('#webform-canvas').html(schema.map((stage, index) => '<section class="formorbit-builder-stage ' + (index === activeStage ? 'is-current' : '') + '" data-stage="' + index + '">' + (schema.length > 1 ? '<header class="fo-stage-head"><span>Page ' + (index + 1) + ' of ' + schema.length + '</span><h3>' + escapeHtml(stage.title) + '</h3></header>' : '<h3 class="screen-reader-text">' + escapeHtml(stage.title) + '</h3>') + '<div class="formorbit-stage-fields ' + ((stage.fields || []).length ? '' : 'is-empty') + '" data-stage="' + index + '">' + (stage.fields || []).map(fieldCard).join('') + '</div>' + ((stage.fields || []).length ? '' : '<div class="fo-stage-empty"><strong>Drag fields here</strong><span>or pick one from the field library</span></div>') + '<button type="button" class="formorbit-stage-add" data-stage="' + index + '">' + ico('plus') + 'Add field</button></section>').join(''));
        $('.formorbit-stage-fields').sortable({
            connectWith: '.formorbit-stage-fields',
            items: '.webform-field-card',
            handle: '.webform-drag',
            tolerance: 'pointer',
            forcePlaceholderSize: true,
            placeholder: 'webform-sort-placeholder',
            start: function (event, ui) {
                activeStage = Number($(this).data('stage'));
                $(this).addClass('is-sorting');
                externalDropHandled = false;
                ui.placeholder.css({ width: ui.item.outerWidth(), height: ui.item.outerHeight() });
                ui.item.data('sort-original-style', ui.item.attr('style') || '');
                sortablePointer = { pageX: event.pageX, pageY: event.pageY };
            },
            sort: function (event, ui) {
                sortablePointer = { pageX: event.pageX, pageY: event.pageY };
                const canvas = $(this);
                const relativeX = Math.max(0, Math.min(1, (event.pageX - canvas.offset().left) / Math.max(1, canvas.innerWidth())));
                const columnIntent = relativeX > 0.14 && (relativeX <= 0.34 || relativeX >= 0.66);
                canvas.toggleClass('is-column-sorting', columnIntent);
                if (columnIntent) {
                    ui.item.css({ '--preview-width': '49%', 'flex-basis': '49%', 'max-width': '49%' });
                    ui.placeholder.addClass('is-column-preview').css('width', '49%');
                } else {
                    ui.item.attr('style', ui.item.data('sort-original-style'));
                    ui.placeholder.removeClass('is-column-preview').css('width', ui.item.outerWidth());
                }
                if (fieldDropHandler) fieldDropHandler({ phase: 'move', fieldId: String(ui.item.data('id')), pageX: event.pageX, pageY: event.pageY, stage: schema[activeStage] });
            },
            beforeStop: function (event, ui) {
                const pointer = sortablePointer || { pageX: event.pageX, pageY: event.pageY };
                externalDropHandled = !!(fieldDropHandler && fieldDropHandler({ phase: 'drop', fieldId: String(ui.item.data('id')), pageX: pointer.pageX, pageY: pointer.pageY, stage: schema[activeStage] }));
            },
            stop: function (event, ui) {
                $(this).removeClass('is-sorting is-column-sorting');
                if (ui && ui.item) ui.item.attr('style', ui.item.data('sort-original-style'));
                if (!externalDropHandled) {
                    // Commit connected lists together, after receive/update have finished.
                    const fields = new Map(schema.flatMap(stage => stage.fields || []).map(field => [field.id, field]));
                    $('.formorbit-stage-fields').each(function () {
                        schema[Number($(this).data('stage'))].fields = $(this).children('.webform-field-card').map(function () { return fields.get(String($(this).data('id'))); }).get().filter(Boolean);
                    });
                    activeStage = Number(ui.item.closest('.formorbit-stage-fields').data('stage'));
                }
                const pointer = sortablePointer || { pageX: event.pageX, pageY: event.pageY };
                if (!externalDropHandled && layoutToolsEnabled && ui && ui.item) {
                    const moved = schema[activeStage].fields.find((field) => field.id === String(ui.item.data('id')));
                    const position = schema[activeStage].fields.indexOf(moved);
                    if (moved) {
                        const target = ui.item.closest('.formorbit-stage-fields');
                        const canvasOffset = target.offset();
                        const pointerX = pointer.pageX || (canvasOffset.left + ui.item.position().left);
                        const relativeX = Math.max(0, Math.min(1, (pointerX - canvasOffset.left) / Math.max(1, target.innerWidth())));
                        moved.row_start = position > 0 && relativeX <= 0.14;
                        if (position > 0 && !moved.row_start && (relativeX <= 0.34 || relativeX >= 0.66)) {
                            moved.style = moved.style || {};
                            if (!moved.style.width || moved.style.width === '100') moved.style.width = '50';
                            const neighbour = schema[activeStage].fields[position - 1];
                            if (neighbour) {
                                neighbour.style = neighbour.style || {};
                                if (!neighbour.style.width || neighbour.style.width === '100') neighbour.style.width = '50';
                            }
                        }
                    }
                }
                dirty = true;
                externalDropHandled = false;
                sortablePointer = null;
                pushHistory();
                render();
            }
        });
        renderSettings();
        if (!$('#webform-live-preview-modal').prop('hidden')) renderLivePreview();
    }

    const operators = [['equals', 'is'], ['not_equals', 'is not'], ['contains', 'contains'], ['not_contains', 'does not contain'], ['starts_with', 'starts with'], ['ends_with', 'ends with'], ['greater_than', 'is greater than'], ['less_than', 'is less than'], ['not_empty', 'is filled in'], ['empty', 'is empty']];
    function conditionSources(field) {
        // Fields on this page before the field, and every field on earlier pages.
        const sources = [];
        schema.forEach((stage, stageIndex) => {
            if (stageIndex > activeStage) return;
            (stage.fields || []).forEach(candidate => {
                if (candidate.id === field.id || ['heading', 'html', 'captcha', 'page_break', 'divider', 'rich_text'].includes(candidate.type) || !fieldLabels[candidate.type]) return;
                sources.push({ field: candidate, page: stageIndex });
            });
        });
        return sources;
    }
    function conditionRules(field) {
        const condition = field.condition || {};
        if (Array.isArray(condition.rules) && condition.rules.length) return condition.rules;
        return condition.field_id ? [{ field_id: condition.field_id, operator: condition.operator || 'equals', value: condition.value || '' }] : [{ field_id: '', operator: 'equals', value: '' }];
    }
    function syncCondition(field, rules) {
        field.condition = field.condition || {};
        field.condition.rules = rules;
        const first = rules[0] || { field_id: '', operator: 'equals', value: '' };
        field.condition.field_id = first.field_id; field.condition.operator = first.operator; field.condition.value = first.value;
    }
    function conditionEditor(field) {
        const condition = field.condition || {};
        const sources = conditionSources(field);
        const rules = conditionRules(field);
        const ruleRow = (rule, index) => {
            const source = sources.find(item => item.field.id === rule.field_id);
            const options = source && Array.isArray(source.field.options) && source.field.options.length ? source.field.options : null;
            const noValue = ['not_empty', 'empty'].includes(rule.operator);
            const valueControl = noValue ? '' : (options
                ? `<select data-rule-prop="value" data-rule="${index}" aria-label="Value"><option value="">Choose…</option>${options.map(option => `<option value="${escapeHtml(option)}" ${rule.value === option ? 'selected' : ''}>${escapeHtml(option)}</option>`).join('')}</select>`
                : `<input type="text" data-rule-prop="value" data-rule="${index}" value="${escapeHtml(rule.value || '')}" placeholder="Value" aria-label="Value">`);
            return `<div class="fo-rule">
                <span class="fo-rule-join">${index === 0 ? 'If' : (condition.match === 'any' ? 'or' : 'and')}</span>
                <select data-rule-prop="field_id" data-rule="${index}" aria-label="Field"><option value="">Choose a field…</option>${sources.map(item => `<option value="${escapeHtml(item.field.id)}" ${rule.field_id === item.field.id ? 'selected' : ''}>${escapeHtml((schema.length > 1 ? 'P' + (item.page + 1) + ' · ' : '') + (item.field.label || item.field.type))}</option>`).join('')}</select>
                <select data-rule-prop="operator" data-rule="${index}" aria-label="Comparison">${operators.map(([key, label]) => `<option value="${key}" ${rule.operator === key ? 'selected' : ''}>${label}</option>`).join('')}</select>
                ${valueControl}
                ${rules.length > 1 ? `<button type="button" class="fo-rule-remove" data-rule-remove="${index}" aria-label="Remove rule">${ico('x')}</button>` : ''}
            </div>`;
        };
        return `<section class="fo-logic ${condition.enabled ? 'is-on' : ''}">
            <label class="fo-switch"><input type="checkbox" data-condition-prop="enabled" ${condition.enabled ? 'checked' : ''}><span></span><b>Conditional logic</b></label>
            <p class="description">Show or hide this field based on answers given earlier in the form.</p>
            <div class="fo-logic-body" ${condition.enabled ? '' : 'hidden'}>
                ${sources.length ? `<div class="fo-logic-head"><select data-condition-prop="action" aria-label="Action"><option value="show" ${condition.action !== 'hide' ? 'selected' : ''}>Show</option><option value="hide" ${condition.action === 'hide' ? 'selected' : ''}>Hide</option></select><span>this field when</span><select data-condition-prop="match" aria-label="Match"><option value="all" ${condition.match !== 'any' ? 'selected' : ''}>all</option><option value="any" ${condition.match === 'any' ? 'selected' : ''}>any</option></select><span>rules match</span></div>
                <div class="fo-rules">${rules.map(ruleRow).join('')}</div>
                ${rules.length < 10 ? `<button type="button" class="fo-link-btn" data-rule-add>${ico('plus')}Add rule</button>` : ''}` : '<p class="fo-hint">Add another field above this one to build a rule.</p>'}
            </div>
        </section>`;
    }
    function bulkPanel() {
        const fields = stageFields().filter(field => multi.has(field.id));
        const requiredCapable = fields.filter(field => !['heading', 'hidden', 'html'].includes(field.type));
        return `<div class="fo-bulk-panel">
            <div class="fo-bulk-head"><strong>${fields.length} fields selected</strong><button type="button" class="fo-link-btn" data-bulk="clear">Clear selection</button></div>
            <p class="description">Shift- or Ctrl-click fields on this page to add or remove them from the selection.</p>
            <div class="fo-bulk-grid">
                <button type="button" class="button" data-bulk="required" ${requiredCapable.length ? '' : 'disabled'}>Make required</button>
                <button type="button" class="button" data-bulk="optional" ${requiredCapable.length ? '' : 'disabled'}>Make optional</button>
                <button type="button" class="button" data-bulk="duplicate">${ico('copy')}Duplicate</button>
                <button type="button" class="button fo-btn-danger" data-bulk="delete">${ico('trash')}Delete</button>
            </div>
            ${schema.length > 1 ? `<label>Move to page<select data-bulk-move><option value="">Choose a page…</option>${schema.map((stage, index) => index === activeStage ? '' : `<option value="${index}">${index + 1}. ${escapeHtml(stage.title)}</option>`).join('')}</select></label>` : ''}
            <ul class="fo-bulk-list">${fields.map(field => `<li><span>${escapeHtml(fieldLabels[field.type] || field.type)}</span>${escapeHtml(field.label)}</li>`).join('')}</ul>
        </div>`;
    }

    function renderSettings() {
        if (multi.size > 1) {
            $('#webform-field-settings').html(bulkPanel());
            return;
        }
        const field = selectedField();
        if (!field) {
            $('#webform-field-settings').html('<div class="fo-panel-empty"><strong>No field selected</strong><p>Select a field on the canvas to edit its label, validation and logic, or drag a new field in from the library.</p><dl class="fo-shortcuts"><div><dt>Ctrl Z / Ctrl Shift Z</dt><dd>Undo / redo</dd></div><div><dt>Ctrl S</dt><dd>Save</dd></div><div><dt>Ctrl D</dt><dd>Duplicate field</dd></div><div><dt>Alt ↑ / Alt ↓</dt><dd>Move field</dd></div><div><dt>Delete</dt><dd>Remove field</dd></div><div><dt>Shift click</dt><dd>Select several fields</dd></div><div><dt>/</dt><dd>Search fields</dd></div></dl></div>');
            return;
        }
        if (!fieldLabels[field.type] && !fieldExtensions[field.type]) {
            $('#webform-field-settings').html(`
                <div class="notice notice-warning inline webform-unsupported-notice">
                    <p><strong>Unsupported field type:</strong> ${escapeHtml(field.type)}</p>
                    <p>Activate the plugin that created this field, remove it, or convert it to a supported Free field.</p>
                </div>
                <label>Convert field to
                    <select data-field-type>
                        <option value="">Choose a field type</option>
                        ${Object.entries(fieldLabels).map(([type, label]) => `<option value="${type}">${escapeHtml(label)}</option>`).join('')}
                    </select>
                </label>
            `);
            return;
        }
        const compatibleTypes = compatibleFieldTypes(field.type);
        const options = compatibleTypes.map((type) => `<option value="${type}" ${field.type === type ? 'selected' : ''}>${escapeHtml(fieldLabels[type])}</option>`).join('');
        const choices = choiceTypes.includes(field.type);
        $('#webform-field-settings').html(`
            <p class="description">Field ID: <code>${escapeHtml(field.id)}</code></p>
            <label>Field type<select data-field-type ${compatibleTypes.length === 1 ? 'disabled' : ''}>${options}</select>${compatibleTypes.length > 1 ? '<small class="description">Only compatible field types are available so existing settings and values remain valid.</small>' : '<small class="description">This specialized field cannot be safely converted to another type.</small>'}</label>
            <label>Label<input type="text" data-prop="label" value="${escapeHtml(field.label)}"></label>
            ${!['hidden', 'html', 'heading', 'consent', 'captcha'].includes(field.type) ? `<label class="webform-check"><input type="checkbox" data-prop="hide_label" ${field.hide_label ? 'checked' : ''}> Hide label on public form</label>` : ''}
            ${!['name', 'heading', 'consent', 'file', 'hidden', 'html', 'captcha', 'rating', 'slider'].includes(field.type) && !choices ? `<label>Placeholder<input type="text" data-prop="placeholder" value="${escapeHtml(field.placeholder || '')}"></label>` : ''}
            ${!['hidden', 'html', 'heading', 'divider'].includes(field.type) ? `<label>Help text <small>Optional</small><input type="text" data-prop="help" maxlength="300" value="${escapeHtml(field.help || '')}" placeholder="Shown under the field"></label>` : ''}
            ${choices ? `<label>Options <small>One per line</small><textarea rows="6" data-prop="options">${escapeHtml((field.options || []).join('\n'))}</textarea></label>` : ''}
            ${['radio', 'checkbox', 'poll', 'quiz'].includes(field.type) ? `<label>Option columns<select data-prop="choice_columns">${[1, 2, 3, 4].map((column) => `<option value="${column}" ${Number(field.choice_columns || 1) === column ? 'selected' : ''}>${column}</option>`).join('')}</select></label>` : ''}
            ${field.type === 'quiz' ? `<label>Correct answer<select data-prop="correct_answer"><option value="">Choose answer</option>${(field.options || []).map((option) => `<option value="${escapeHtml(option)}" ${field.correct_answer === option ? 'selected' : ''}>${escapeHtml(option)}</option>`).join('')}</select></label><label>Points<input type="number" min="1" max="100" data-prop="points" value="${Number(field.points || 1)}"></label>` : ''}
            ${field.type === 'file' ? `<label>Allowed extensions<input type="text" data-prop="allowed_extensions" value="${escapeHtml(field.allowed_extensions || 'jpg,jpeg,png,pdf,doc,docx')}"></label><label>Maximum size (MB)<input type="number" min="1" max="20" data-prop="max_size" value="${Number(field.max_size || 5)}"></label>` : ''}
            ${['hidden', 'text', 'number', 'email', 'url', 'phone'].includes(field.type) ? `<label>Default value<input type="text" data-prop="default_value" value="${escapeHtml(field.default_value || '')}"></label>` : ''}
            ${field.type === 'html' ? `<label>Safe HTML content<textarea rows="8" data-prop="html">${escapeHtml(field.html || '')}</textarea></label>` : ''}
            ${field.type === 'textarea' ? `<label>Visible rows<input type="number" min="2" max="30" data-prop="rows" value="${Number(field.rows || 5)}"></label>` : ''}
            ${field.type === 'date' ? `<label>Date availability<select data-prop="date_rule"><option value="any" ${field.date_rule === 'any' || !field.date_rule ? 'selected' : ''}>Any date</option><option value="future" ${field.date_rule === 'future' ? 'selected' : ''}>Today and future dates</option><option value="past" ${field.date_rule === 'past' ? 'selected' : ''}>Today and past dates</option><option value="custom" ${field.date_rule === 'custom' ? 'selected' : ''}>Custom range</option></select></label><div class="webform-date-range" ${field.date_rule === 'custom' ? '' : 'hidden'}><label>Earliest date<input type="date" data-prop="date_min" value="${escapeHtml(field.date_min || '')}"></label><label>Latest date<input type="date" data-prop="date_max" value="${escapeHtml(field.date_max || '')}"></label></div>` : ''}
            ${field.type === 'phone' ? `<label>Default country<select data-prop="phone_country">${phoneCountryOptions(String(field.phone_country || 'US'))}</select></label><label class="webform-check"><input type="checkbox" data-prop="phone_country_selector" ${field.phone_country_selector !== false ? 'checked' : ''}> Let visitors choose a country code</label>` : ''}
            ${field.type === 'name' ? `<label>Name fields<select data-prop="name_format">${[['full','Full name (one field)'],['first','First name only'],['middle','Middle name only'],['last','Last name only'],['first_middle','First + middle'],['first_last','First + last'],['middle_last','Middle + last'],['first_middle_last','First + middle + last']].map(([value, label]) => `<option value="${value}" ${String(field.name_format || 'first_last') === value ? 'selected' : ''}>${label}</option>`).join('')}</select><small class="description">Choose exactly which name inputs visitors should complete.</small></label>` : ''}
            ${field.type === 'consent' ? `<label>Consent text<textarea rows="4" data-prop="consent_text">${escapeHtml(field.consent_text || field.label || 'I agree')}</textarea><small class="description">The complete statement visitors must accept.</small></label><label>Policy or terms URL <small>Optional</small><input type="url" data-prop="consent_url" value="${escapeHtml(field.consent_url || '')}" placeholder="https://example.com/privacy-policy"></label><label>Link text<input type="text" data-prop="consent_link_text" value="${escapeHtml(field.consent_link_text || 'Read the policy')}"></label>` : ''}
            ${field.type === 'slider' ? `<div class="fo-prop-grid"><label>Minimum<input type="number" data-prop="min" value="${Number(field.min || 0)}"></label><label>Maximum<input type="number" data-prop="max" value="${Number(field.max ?? 100)}"></label><label>Step<input type="number" min="0.01" step="0.01" data-prop="step" value="${Number(field.step || 1)}"></label><label>Starting value<input type="number" data-prop="slider_default" value="${escapeHtml(field.slider_default ?? '')}" placeholder="${Number(field.min || 0)}"></label><label>Prefix<input type="text" maxlength="12" data-prop="slider_prefix" value="${escapeHtml(field.slider_prefix || '')}" placeholder="$"></label><label>Suffix<input type="text" maxlength="12" data-prop="slider_suffix" value="${escapeHtml(field.slider_suffix || '')}" placeholder="%"></label></div><label class="webform-check"><input type="checkbox" data-prop="slider_show_bounds" ${field.slider_show_bounds !== false ? 'checked' : ''}> Show minimum and maximum labels</label>` : ''}
            ${field.type === 'rating' ? `<div class="fo-prop-grid"><label>Scale<select data-prop="rating_max">${[3,4,5,6,7,8,9,10].map((n) => `<option value="${n}" ${Number(field.rating_max || 5) === n ? 'selected' : ''}>1 – ${n}</option>`).join('')}</select></label><label>Icon<select data-prop="rating_icon">${[['star','Stars'],['heart','Hearts'],['circle','Dots'],['number','Numbers']].map(([v,l]) => `<option value="${v}" ${(field.rating_icon || 'star') === v ? 'selected' : ''}>${l}</option>`).join('')}</select></label><label>Size<select data-prop="rating_size">${[['sm','Small'],['md','Medium'],['lg','Large'],['xl','Extra large']].map(([v,l]) => `<option value="${v}" ${(field.rating_size || 'md') === v ? 'selected' : ''}>${l}</option>`).join('')}</select></label><label>Color<input type="color" data-prop="rating_color" value="${escapeHtml(field.rating_color || '#f5a524')}"></label><label>Low label <small>Optional</small><input type="text" maxlength="60" data-prop="rating_low_label" value="${escapeHtml(field.rating_low_label || '')}" placeholder="Poor"></label><label>High label <small>Optional</small><input type="text" maxlength="60" data-prop="rating_high_label" value="${escapeHtml(field.rating_high_label || '')}" placeholder="Excellent"></label></div>` : ''}
            <label class="webform-check"><input type="checkbox" data-prop="row_start" ${field.row_start ? 'checked' : ''}> Start a new row before this field</label>
            ${!['heading', 'hidden', 'html'].includes(field.type) ? `<label class="webform-check"><input type="checkbox" data-prop="required" ${field.required ? 'checked' : ''}> Required field</label>` : ''}
            ${conditionEditor(field)}
        `);
        if (fieldExtensions[field.type] && typeof fieldExtensions[field.type].settings === 'function') {
            fieldExtensions[field.type].settings(field, $('#webform-field-settings'), escapeHtml);
        }
        document.dispatchEvent(new CustomEvent('formorbit:field-settings-rendered', {
            detail: { field, panel: document.getElementById('webform-field-settings') }
        }));
    }

    function createField(type) {
        const extensionDefaults = fieldExtensions[type] && typeof fieldExtensions[type].defaults === 'function' ? fieldExtensions[type].defaults() : {};
        return Object.assign({
            id: uid('field'), type, label: fieldLabels[type], placeholder: '', help: '', hide_label: false,
            required: ['consent', 'captcha'].includes(type), options: choiceTypes.includes(type) ? ['Option 1', 'Option 2'] : [],
            choice_columns: 1, allowed_extensions: 'jpg,jpeg,png,pdf,doc,docx', max_size: 5,
            correct_answer: '', points: 1, default_value: '', html: '<p>Add your content here.</p>',
            rows: 5, min: 0, max: 100, step: 1, name_format: 'first_last', consent_text: type === 'consent' ? 'I agree' : '', consent_url: '', consent_link_text: 'Read the policy',
            condition: { enabled: false, action: 'show', match: 'all', field_id: '', operator: 'equals', value: '', rules: [] }
        }, extensionDefaults);
    }

    function addField(type, stageIndex, position) {
        if (type === 'page_break') {
            const at = typeof stageIndex === 'number' ? stageIndex + 1 : schema.length;
            schema.splice(at, 0, { id: uid('stage'), title: `Page ${schema.length + 1}`, fields: [] });
            activeStage = at;
            selectedId = null;
        } else if (fieldLabels[type]) {
            const field = createField(type);
            const stage = typeof stageIndex === 'number' ? stageIndex : activeStage;
            const fields = schema[stage].fields;
            let index = typeof position === 'number' ? position : fields.length;
            if (typeof position !== 'number' && stage === activeStage && selectedId) {
                const selectedIndex = fields.findIndex(item => item.id === selectedId);
                if (selectedIndex > -1) index = selectedIndex + 1;
            }
            fields.splice(Math.max(0, Math.min(fields.length, index)), 0, field);
            activeStage = stage;
            selectedId = field.id;
            multi.clear();
        }
        dirty = true;
        pushHistory();
        render();
        activatePropertyPanel('field');
        focusSelected();
        $('#webform-field-picker').removeClass('is-open').attr('aria-hidden', $(window).width() > 1100 ? 'false' : 'true');
    }

    // Drag fields from the library onto the canvas (HTML5 drag and drop, independent of card sorting).
    let dragType = null;
    function dropIndex(list, clientY) {
        const cards = Array.from(list.children).filter(node => node.classList && node.classList.contains('webform-field-card'));
        for (let i = 0; i < cards.length; i++) {
            const rect = cards[i].getBoundingClientRect();
            if (clientY < rect.top + rect.height / 2) return { index: i, before: cards[i] };
        }
        return { index: cards.length, before: null };
    }
    $(document).on('dragstart', '.webform-palette-item', function (event) {
        dragType = String($(this).data('type'));
        const transfer = event.originalEvent.dataTransfer;
        transfer.effectAllowed = 'copy';
        try { transfer.setData('text/plain', dragType); } catch (error) { /* Older browsers. */ }
        document.body.classList.add('fo-dragging-field');
    });
    $(document).on('dragend', '.webform-palette-item', function () {
        dragType = null;
        document.body.classList.remove('fo-dragging-field');
        $('.fo-drop-indicator').remove();
        $('.formorbit-builder-stage').removeClass('is-drop-target');
    });
    $(document).on('dragover', '.formorbit-builder-stage', function (event) {
        if (!dragType) return;
        event.preventDefault();
        event.originalEvent.dataTransfer.dropEffect = 'copy';
        const list = $(this).find('.formorbit-stage-fields').get(0);
        $('.formorbit-builder-stage').not(this).removeClass('is-drop-target');
        $(this).addClass('is-drop-target');
        let indicator = document.querySelector('.fo-drop-indicator');
        if (!indicator) { indicator = document.createElement('div'); indicator.className = 'fo-drop-indicator'; }
        const target = dropIndex(list, event.originalEvent.clientY);
        if (target.before) list.insertBefore(indicator, target.before); else list.appendChild(indicator);
    });
    $(document).on('drop', '.formorbit-builder-stage', function (event) {
        if (!dragType) return;
        event.preventDefault();
        const list = $(this).find('.formorbit-stage-fields').get(0);
        const indicator = list.querySelector('.fo-drop-indicator');
        const index = indicator ? Array.from(list.children).filter(node => node.classList.contains('webform-field-card') || node === indicator).indexOf(indicator) : (schema[Number($(this).data('stage'))].fields || []).length;
        const type = dragType;
        dragType = null;
        $('.fo-drop-indicator').remove();
        document.body.classList.remove('fo-dragging-field');
        addField(type, Number($(this).data('stage')), index);
    });

    $(document).on('click', '.webform-palette-item', function () { addField(String($(this).data('type'))); });
    $(document).on('click', '.webform-open-field-picker', function (event) { if ($(window).width() > 1100) { event.preventDefault(); openFieldPicker(activeStage, this); return; } $('#webform-field-picker').addClass('is-open').attr('aria-hidden', 'false'); });
    $(document).on('click', '.webform-field-picker-close,.webform-field-picker-backdrop', function () { $('#webform-field-picker').removeClass('is-open').attr('aria-hidden', 'true'); });
    function activatePropertyPanel(panel) {
        $('.webform-property-tabs button').removeClass('is-active');
        $(`.webform-property-tabs button[data-panel="${panel}"]`).addClass('is-active');
        $('.webform-property-panel').removeClass('is-active');
        $(`.webform-property-panel[data-panel="${panel}"]`).addClass('is-active');
    }

    $(document).on('click', '.webform-field-card', function (event) {
        if ($(event.target).closest('.webform-remove-field,.webform-card-widths,.webform-duplicate-field,.fo-card-tools,.webform-pro-child-card,.formorbit-container-dropzone').length) return;
        const id = String($(this).data('id'));
        const stage = Number($(this).closest('.formorbit-stage-fields').data('stage'));
        if ((event.shiftKey || event.metaKey || event.ctrlKey) && stage === activeStage && selectedId) {
            if (!multi.size) multi.add(selectedId);
            if (multi.has(id) && multi.size > 1) multi.delete(id); else multi.add(id);
            if (!multi.has(selectedId)) selectedId = Array.from(multi)[0];
        } else {
            multi.clear();
            selectedId = id;
        }
        activeStage = stage;
        render();
        activatePropertyPanel('field');
    });
    $(document).on('keydown', '.webform-field-card', function (event) {
        if ((event.key === 'Enter' || event.key === ' ') && event.target === this) { event.preventDefault(); $(this).trigger('click'); }
    });
    function stageFields() { return schema[activeStage].fields; }
    function moveSelected(delta) {
        const field = selectedField();
        if (!field) return;
        const fields = stageFields();
        const index = fields.indexOf(field);
        const target = index + delta;
        if (target < 0 || target >= fields.length) {
            const stageTarget = activeStage + (delta < 0 ? -1 : 1);
            if (stageTarget < 0 || stageTarget >= schema.length) return;
            fields.splice(index, 1);
            if (delta < 0) schema[stageTarget].fields.push(field); else schema[stageTarget].fields.unshift(field);
            activeStage = stageTarget;
        } else {
            fields.splice(index, 1);
            fields.splice(target, 0, field);
        }
        dirty = true; pushHistory(); render(); focusSelected();
    }
    // Scroll an element inside its own pane only. scrollIntoView would also scroll the
    // WordPress window, which is overflow-hidden on this screen and cannot be scrolled back.
    function scrollPaneTo(element, mode, smooth) {
        if (!element) return;
        let pane = element.parentElement;
        while (pane && pane !== document.body) {
            const style = getComputedStyle(pane);
            if (/(auto|scroll)/.test(style.overflowY) && pane.scrollHeight > pane.clientHeight) break;
            pane = pane.parentElement;
        }
        if (!pane || pane === document.body) return;
        const paneRect = pane.getBoundingClientRect();
        const rect = element.getBoundingClientRect();
        let top = pane.scrollTop;
        if (mode === 'start') top += rect.top - paneRect.top - 16;
        else if (rect.top < paneRect.top) top += rect.top - paneRect.top - 12;
        else if (rect.bottom > paneRect.bottom) top += rect.bottom - paneRect.bottom + 12;
        else return;
        const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        pane.scrollTo({ top: Math.max(0, top), behavior: smooth && !reduce ? 'smooth' : 'auto' });
    }
    window.FormOrbitScrollPaneTo = scrollPaneTo;
    function focusSelected() {
        const card = document.querySelector('.webform-field-card.is-selected');
        if (card) { card.focus({ preventScroll: true }); scrollPaneTo(card, 'nearest', false); }
    }
    function cloneField(field) {
        const duplicate = JSON.parse(JSON.stringify(field));
        duplicate.id = uid('field');
        (function renew(node) { (node.children || []).forEach(child => { child.id = uid('field'); renew(child); }); }(duplicate));
        duplicate.label = `${field.label} copy`;
        duplicate.row_start = false;
        return duplicate;
    }
    function selectedIds() { return multi.size ? Array.from(multi) : (selectedId ? [selectedId] : []); }
    function deleteSelected() {
        const ids = selectedIds();
        if (!ids.length) return;
        if (ids.length > 1 && !window.confirm(`Delete ${ids.length} fields?`)) return;
        schema[activeStage].fields = stageFields().filter(field => !ids.includes(field.id));
        selectedId = null; multi.clear(); dirty = true; pushHistory(); render();
        notify(ids.length > 1 ? `${ids.length} fields deleted. Press Ctrl+Z to undo.` : 'Field deleted. Press Ctrl+Z to undo.');
    }
    function duplicateSelected() {
        const ids = selectedIds();
        if (!ids.length) return;
        const fields = stageFields();
        let last = null;
        ids.map(id => fields.find(field => field.id === id)).filter(Boolean).sort((a, b) => fields.indexOf(a) - fields.indexOf(b)).reverse().forEach(field => {
            const copy = cloneField(field);
            fields.splice(fields.indexOf(field) + 1, 0, copy);
            last = last || copy;
        });
        multi.clear(); selectedId = last ? last.id : selectedId; dirty = true; pushHistory(); render();
    }
    $(document).on('click', '[data-card-act]', function (event) {
        event.stopPropagation();
        selectedId = String($(this).closest('.webform-field-card').data('id'));
        activeStage = Number($(this).closest('.formorbit-stage-fields').data('stage'));
        multi.clear();
        moveSelected($(this).data('card-act') === 'up' ? -1 : 1);
    });
    $(document).on('click', '.webform-remove-field', function (event) { event.stopPropagation(); const card = $(this).closest('.webform-field-card'); activeStage = Number(card.closest('.formorbit-stage-fields').data('stage')); const id = String(card.data('id')); if (!multi.has(id)) { multi.clear(); selectedId = id; } deleteSelected(); });
    $(document).on('click', '.webform-card-widths button', function (event) {
        event.stopPropagation();
        const field = selectedField();
        if (!field || !layoutToolsEnabled) return;
        field.style = field.style || {};
        if ($(this).is('[data-card-row]')) {
            const index = schema[activeStage].fields.indexOf(field);
            field.row_start = index > 0 && !field.row_start;
        } else if ($(this).is('[data-card-width]')) {
            field.style.width = String($(this).data('card-width'));
        } else {
            const widths = ['33', '50', '75', '100', 'auto'];
            const current = Math.max(0, widths.indexOf(String(field.style.width || '100')));
            const next = Math.max(0, Math.min(widths.length - 1, current + Number($(this).data('card-resize') || 0)));
            field.style.width = widths[next];
        }
        dirty = true;
        pushHistory();
        render();
    });
    $(document).on('click', '.webform-duplicate-field', function (event) {
        event.stopPropagation();
        const card = $(this).closest('.webform-field-card');
        activeStage = Number(card.closest('.formorbit-stage-fields').data('stage'));
        const id = String(card.data('id'));
        if (!multi.has(id)) { multi.clear(); selectedId = id; }
        duplicateSelected();
    });
    function scrollToPage() {
        const section = document.querySelector('.formorbit-builder-stage[data-stage="' + activeStage + '"]');
        if (!section) return;
        section.setAttribute('tabindex', '-1');
        section.focus({ preventScroll: true });
        scrollPaneTo(section, 'start', true);
    }
    $(document).on('click', '.webform-stage-tab', function () { activeStage = Number($(this).data('stage')); selectedId = null; render(); scrollToPage(); });
    $(document).on('click', '.webform-edit-stage', function (event) { event.stopPropagation(); const index = Number($(this).closest('.webform-stage-tab').data('stage')); const title = window.prompt('Page name', schema[index].title); if (title) { schema[index].title = title.trim(); dirty = true; pushHistory(); render(); } });
    $(document).on('click', '.webform-remove-stage', function (event) { event.stopPropagation(); const index = Number($(this).closest('.webform-stage-tab').data('stage')); if (schema.length > 1 && window.confirm('Remove this page and its fields?')) { schema.splice(index, 1); activeStage = Math.max(0, activeStage - 1); selectedId = null; dirty = true; pushHistory(); render(); } });
    $('#webform-add-stage').on('click', function (event) { event.preventDefault(); schema.push({ id: uid('stage'), title: `Page ${schema.length + 1}`, fields: [] }); activeStage = schema.length - 1; selectedId = null; dirty = true; pushHistory(); render(); scrollToPage(); });
    $(document).on('change', '[data-field-type]', function () { const field = selectedField(); const type = String($(this).val()); if (!field || !compatibleFieldTypes(field.type).includes(type)) return; field.type = type; if (choiceTypes.includes(type) && !(field.options || []).length) field.options = ['Option 1', 'Option 2']; dirty = true; pushHistory(); render(); });
    $(document).on('input change', '#webform-field-settings [data-prop]', function (event) { const field = selectedField(); if (!field) return; const prop = String($(this).data('prop')); if (['required', 'hide_label', 'row_start', 'phone_country_selector', 'address_country_enabled', 'slider_show_bounds'].includes(prop)) field[prop] = $(this).is(':checked'); else if (prop === 'options') field[prop] = String($(this).val()).split('\n').map((value) => value.trim()).filter(Boolean); else field[prop] = $(this).val(); dirty = true; scheduleHistory(); if (event.type === 'change') render(); });
    $(document).on('input change', '#webform-field-settings [data-condition-prop]', function (event) {
        const field = selectedField();
        if (!field) return;
        field.condition = field.condition || { enabled: false, action: 'show', match: 'all', field_id: '', operator: 'equals', value: '', rules: [] };
        const prop = String($(this).data('condition-prop'));
        field.condition[prop] = prop === 'enabled' ? $(this).is(':checked') : $(this).val();
        if (prop === 'enabled' && field.condition.enabled) syncCondition(field, conditionRules(field));
        dirty = true;
        scheduleHistory();
        if (event.type === 'change') render();
    });
    $(document).on('input change', '#webform-field-settings [data-rule-prop]', function (event) {
        const field = selectedField();
        if (!field) return;
        const rules = conditionRules(field).map(rule => Object.assign({}, rule));
        const index = Number($(this).data('rule'));
        const prop = String($(this).data('rule-prop'));
        if (!rules[index]) return;
        rules[index][prop] = String($(this).val());
        if (prop === 'field_id') rules[index].value = '';
        syncCondition(field, rules);
        dirty = true;
        scheduleHistory();
        if (event.type === 'change') render();
    });
    $(document).on('click', '#webform-field-settings [data-rule-add]', function () {
        const field = selectedField();
        if (!field) return;
        const rules = conditionRules(field).concat([{ field_id: '', operator: 'equals', value: '' }]);
        syncCondition(field, rules.slice(0, 10));
        dirty = true; pushHistory(); render();
    });
    $(document).on('click', '#webform-field-settings [data-rule-remove]', function () {
        const field = selectedField();
        if (!field) return;
        const rules = conditionRules(field);
        rules.splice(Number($(this).data('rule-remove')), 1);
        syncCondition(field, rules);
        dirty = true; pushHistory(); render();
    });
    $(document).on('click', '#webform-field-settings [data-bulk]', function () {
        const action = String($(this).data('bulk'));
        const fields = stageFields().filter(field => multi.has(field.id));
        if (action === 'clear') { multi.clear(); render(); return; }
        if (action === 'delete') { deleteSelected(); return; }
        if (action === 'duplicate') { duplicateSelected(); return; }
        fields.forEach(field => { if (!['heading', 'hidden', 'html'].includes(field.type)) field.required = action === 'required'; });
        dirty = true; pushHistory(); render();
        notify(action === 'required' ? 'Selected fields are now required.' : 'Selected fields are now optional.');
    });
    $(document).on('change', '#webform-field-settings [data-bulk-move]', function () {
        const target = Number($(this).val());
        if (Number.isNaN(target) || !schema[target]) return;
        const moving = stageFields().filter(field => multi.has(field.id));
        schema[activeStage].fields = stageFields().filter(field => !multi.has(field.id));
        schema[target].fields = schema[target].fields.concat(moving);
        activeStage = target; multi.clear(); selectedId = moving.length ? moving[0].id : null;
        dirty = true; pushHistory(); render();
        notify(`${moving.length} fields moved to page ${target + 1}.`);
    });
    $('#webform-undo').on('click', function () { applyHistory(historyIndex - 1); });
    // Searchable field picker for "+ Add field" on a page and the toolbar button.
    function closeFieldPicker(returnFocus) {
        const picker = document.querySelector('.fo-picker');
        if (!picker) return;
        const opener = picker._opener;
        picker.remove();
        document.removeEventListener('mousedown', picker._outside, true);
        if (returnFocus && opener && document.contains(opener)) opener.focus();
    }
    function openFieldPicker(stageIndex, opener) {
        closeFieldPicker(false);
        const groups = [];
        document.querySelectorAll('.webform-palette-section .webform-palette-item[data-type]').forEach(function (item) {
            const section = item.closest('.webform-palette-section');
            const heading = item.closest('.webform-palette-grid') && item.closest('.webform-palette-grid').previousElementSibling;
            const title = heading && heading.tagName === 'H4' ? heading.textContent : (section && section.querySelector('h3') ? section.querySelector('h3').textContent : 'Fields');
            let group = groups.find(g => g.title === title);
            if (!group) { group = { title: title, items: [] }; groups.push(group); }
            if (!group.items.some(i => i.type === item.dataset.type)) group.items.push({ type: item.dataset.type, html: item.innerHTML, label: item.textContent.trim() });
        });
        const picker = document.createElement('div');
        picker.className = 'fo-picker';
        picker.setAttribute('role', 'dialog');
        picker.setAttribute('aria-label', 'Add a field');
        picker.innerHTML = '<div class="fo-picker-search"><input type="search" placeholder="Search fields" aria-label="Search fields" autocomplete="off"></div><div class="fo-picker-list" role="listbox">' + groups.map(g => '<div class="fo-picker-group"><h4>' + escapeHtml(g.title) + '</h4><div class="fo-picker-grid">' + g.items.map(i => '<button type="button" role="option" data-type="' + escapeHtml(i.type) + '" data-label="' + escapeHtml(i.label.toLowerCase()) + '">' + i.html + '</button>').join('') + '</div></div>').join('') + '<p class="fo-picker-empty" hidden>No matching fields.</p></div>';
        document.body.appendChild(picker);
        const rect = opener.getBoundingClientRect();
        const width = Math.min(420, window.innerWidth - 24);
        const left = Math.max(12, Math.min(window.innerWidth - width - 12, rect.left + rect.width / 2 - width / 2));
        const spaceBelow = window.innerHeight - rect.bottom - 12;
        picker.style.width = width + 'px';
        picker.style.left = left + 'px';
        if (spaceBelow >= 320 || spaceBelow >= rect.top) { picker.style.top = (rect.bottom + 6) + 'px'; picker.style.maxHeight = Math.max(220, spaceBelow - 6) + 'px'; }
        else { picker.style.bottom = (window.innerHeight - rect.top + 6) + 'px'; picker.style.maxHeight = Math.max(220, rect.top - 18) + 'px'; }
        picker._opener = opener;
        picker._outside = function (event) { if (!picker.contains(event.target) && event.target !== opener) closeFieldPicker(false); };
        document.addEventListener('mousedown', picker._outside, true);
        const input = picker.querySelector('input');
        input.addEventListener('input', function () {
            const query = input.value.trim().toLowerCase();
            let shown = 0;
            picker.querySelectorAll('.fo-picker-group').forEach(function (group) {
                let groupShown = 0;
                group.querySelectorAll('button[data-type]').forEach(function (button) { const match = !query || button.dataset.label.includes(query) || button.dataset.type.includes(query); button.hidden = !match; if (match) groupShown++; });
                group.hidden = !groupShown; shown += groupShown;
            });
            picker.querySelector('.fo-picker-empty').hidden = shown > 0;
        });
        picker.addEventListener('keydown', function (event) {
            const buttons = Array.from(picker.querySelectorAll('button[data-type]:not([hidden])'));
            const index = buttons.indexOf(document.activeElement);
            if (event.key === 'Escape') { event.preventDefault(); closeFieldPicker(true); }
            else if (event.key === 'ArrowDown' || event.key === 'ArrowRight') { event.preventDefault(); (buttons[index + 1] || buttons[0] || input).focus(); }
            else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') { event.preventDefault(); if (index <= 0) input.focus(); else buttons[index - 1].focus(); }
            else if (event.key === 'Enter' && document.activeElement === input && buttons[0]) { event.preventDefault(); buttons[0].click(); }
        });
        picker.addEventListener('click', function (event) {
            const button = event.target.closest('button[data-type]');
            if (!button) return;
            closeFieldPicker(false);
            addField(button.dataset.type, stageIndex);
        });
        input.focus();
    }
    $(document).on('click', '.formorbit-stage-add', function (event) {
        event.preventDefault();
        activeStage = Number($(this).data('stage'));
        openFieldPicker(activeStage, this);
    });
    $('#webform-redo').on('click', function () { applyHistory(historyIndex + 1); });

    $('.webform-device-switcher [data-device]').on('click', function () {
        const device = String($(this).data('device'));
        $('.webform-device-switcher [data-device]').removeClass('is-active');
        $(this).addClass('is-active');
        $('.webform-canvas-panel')
            .removeClass('webform-preview-tablet webform-preview-mobile')
            .addClass(device === 'desktop' ? '' : `webform-preview-${device}`);
    });

    function updateConfirmationOptions() {
        const type = String($('#webform-confirmation-type').val() || 'message');
        $('.webform-confirmation-option').attr('hidden', true);
        $(`.webform-confirmation-option[data-confirmation-option="${type}"]`).removeAttr('hidden');
    }

    $('#webform-confirmation-type').on('change', updateConfirmationOptions);
    updateConfirmationOptions();

    $('#webform-open-embed').on('click', function () {
        $('#webform-embed-panel').removeAttr('hidden').attr('aria-hidden', 'false');
    });
    $('.webform-editor-embed-close,.webform-editor-embed-backdrop').on('click', function () {
        $('#webform-embed-panel').attr({ hidden: true, 'aria-hidden': 'true' });
    });
    $('.webform-copy-embed').on('click', function () {
        const button = $(this);
        const text = $(`#${button.data('copy-target')}`).text();
        navigator.clipboard.writeText(text).then(function () {
            button.find('.webform-copy-label').text('Copied');
            window.setTimeout(function () { button.find('.webform-copy-label').text('Copy'); }, 1200);
        });
    });
    $('.webform-template-close,.webform-template-choice[href="#"]').on('click', function (event) {
        event.preventDefault();
        $('#webform-template-modal').remove();
    });

    $('.webform-property-tabs button').on('click', function () {
        activatePropertyPanel(String($(this).data('panel')));
    });

    let livePreviewStage = 0;
    function fieldPreviewStyle(field) {
        const style = field.style || {};
        if (!style.customized) return '';
        let css = '';
        if (Number(style.font_size)) css += 'font-size:' + Math.min(96, Math.max(10, Number(style.font_size))) + 'px;';
        if (['Arial,sans-serif','Georgia,serif','Verdana,sans-serif','monospace'].includes(style.font_family)) css += 'font-family:' + style.font_family + ';';
        if (['400','500','600','700','800'].includes(String(style.font_weight))) css += 'font-weight:' + style.font_weight + ';';
        if (style.font_style === 'italic') css += 'font-style:italic;';
        for (const [key, name] of Object.entries({label_color:'label',text_color:'text',background_color:'background'})) {
            if (/^#[0-9a-f]{3}([0-9a-f]{3})?$/i.test(style[key] || '')) css += '--local-'+name+':'+style[key]+';';
        }
        return css + '--local-radius:' + Math.min(40,Math.max(0,Number(style.radius)||0)) + 'px;';
    }
    function livePreviewField(field) {
        const width = {100:'100%',75:'74%',50:'49%',33:'32%',auto:'49%'}[(field.style || {}).width] || '100%';
        const label = field.hide_label ? '' : `<label>${escapeHtml(field.label)}${field.required ? ' <em>*</em>' : ''}</label>`;
        return `${field.row_start ? '<span class="webform-row-break"></span>' : ''}<div class="webform-live-preview-field webform-field-${escapeHtml(field.type)}" style="--live-field-width:${width};${fieldPreviewStyle(field)}">${label}${preview(field)}</div>`;
    }

    let livePreviewTimer = null;
    let livePreviewDevice = 'desktop';
    function renderLivePreview() {
        if (!schema.length) return;
        window.clearTimeout(livePreviewTimer);
        livePreviewTimer = window.setTimeout(function () {
            const request = document.getElementById('webform-live-preview-request');
            if (!request) return;
            $('#webform-live-preview-title').text($('#webform-name').val() || 'Untitled form');
            request.elements.form_id.value = $('#webform-id').val() || 0;
            request.elements.name.value = $('#webform-name').val() || 'Untitled form';
            request.elements.schema.value = JSON.stringify(schema);
            request.elements.settings.value = JSON.stringify(collectSettings());
            request.elements.device.value = livePreviewDevice;
            $('.webform-live-preview-viewport').addClass('is-loading');
            request.submit();
        }, 250);
    }
    $('#webform-live-preview-frame').on('load', function () {
        $('.webform-live-preview-viewport').removeClass('is-loading');
        try {
            const doc = this.contentDocument;
            if (!doc) return;
            const root = doc.querySelector('.webform-public');
            if (root && livePreviewStage > 0 && root.formorbitGoTo) root.formorbitGoTo(livePreviewStage);
        } catch (error) { /* Cross-origin home URL: preview still works without jumping. */ }
    });

    let previewTrigger = null;
    $(document).on('click', '.webform-live-preview-trigger', function (event) {
        event.preventDefault();
        previewTrigger = this;
        livePreviewStage = activeStage;
        renderLivePreview();
        $('#webform-live-preview-modal').appendTo('body').removeAttr('hidden').attr('aria-hidden', 'false');
        $('body').addClass('webform-live-preview-open');
        const close = document.querySelector('#webform-live-preview-modal .webform-live-preview-close');
        if (close) close.focus({preventScroll:true});
    });

    if (new URLSearchParams(window.location.search).get('preview') === '1') {
        window.setTimeout(function () {
            $('.webform-live-preview-trigger').first().trigger('click');
        }, 120);
    }
    $(document).on('click', '.webform-live-preview-close,.webform-live-preview-backdrop', function () {
        $('#webform-live-preview-modal').attr({ hidden: true, 'aria-hidden': 'true' });
        $('body').removeClass('webform-live-preview-open');
        if (previewTrigger) previewTrigger.focus({preventScroll:true});
    });
    $(document).on('keydown', '#webform-live-preview-modal', function (event) {
        if (event.key === 'Escape') $('.webform-live-preview-close').first().trigger('click');
    });
    $(document).on('click', '.webform-live-preview-reload', function () { renderLivePreview(); });
    $(document).on('click', '[data-live-preview-device]', function () {
        $('[data-live-preview-device]').removeClass('is-active').attr('aria-pressed', 'false');
        $(this).addClass('is-active').attr('aria-pressed', 'true');
        livePreviewDevice = String($(this).data('live-preview-device'));
        $('.webform-live-preview-viewport').removeClass('is-desktop is-tablet is-mobile').addClass('is-' + livePreviewDevice);
    });
    $(document).on('change', '#webform-style-preset', function () {
        const palette = (WebformAdmin.stylePalettes || {})[$(this).val()];
        if (!palette) return;
        const controls = { accent_color: '#webform-accent-color', button_text_color: '#webform-button-text-color', text_color: '#webform-text-color', form_background: '#webform-form-background', field_background: '#webform-field-background', border_color: '#webform-border-color' };
        Object.entries(controls).forEach(([key, selector]) => { if (palette[key] && $(selector).length) $(selector).val(palette[key]); });
        $('#webform-submit-background,#webform-submit-hover-background').val(palette.accent_color);
        $('#webform-submit-text-color').val(palette.button_text_color);
        const preset = $(this).val();
        const square = ['minimal','classic','orbit-paper','orbit-terminal','orbit-editorial','orbit-brutalist'].includes(preset);
        const serif = ['elegant','classic','earthy','luxury','orbit-paper','orbit-editorial'].includes(preset);
        const defaults = {'font-family': serif ? 'Georgia,serif' : (preset === 'orbit-terminal' ? '"Courier New",monospace' : 'inherit'), 'base-font-size':16, 'label-font-size':14, 'heading-font-size':26, 'line-height':1.5, 'label-weight':600, 'form-padding':24, 'form-radius':square ? 0 : 16, 'field-radius':square ? 0 : 7, 'button-radius':square ? 0 : 7, 'control-padding':12, 'field-spacing':20};
        Object.entries(defaults).forEach(([key,value]) => $('#webform-' + key).val(value));
        $('input[type=color]').trigger('input');
        renderLivePreview();
    });
    $(document).on('input change', '.webform-properties input, .webform-properties select, .webform-properties textarea, #webform-name', function (event) {
        if ($(event.target).closest('#webform-field-settings').length) return;
        if (Number($('#webform-id').val()) || $(event.target).is('#webform-name')) markChanged();
    });
    $(document).on('input change', '#webform-name,#webform-style-preset,#webform-accent-color,#webform-button-text-color,#webform-submit-label,[id^="webform-"]', function () {
        if (!$('#webform-live-preview-modal').prop('hidden')) renderLivePreview();
    });

    function collectSettings() {
        if (window.tinyMCE) window.tinyMCE.triggerSave();
        const settings = {
            success_message: $('#webform-success-message').val(), confirmation_type: $('#webform-confirmation-type').val(),
            notification_email: $('#webform-notification-email').val(), submit_label: $('#webform-submit-label').val(),
            redirect_url: $('#webform-redirect-url').val(), require_login: $('#webform-require-login').is(':checked'),
            submission_limit: $('#webform-submission-limit').val(), closed_message: $('#webform-closed-message').val(),
            style_preset: $('#webform-style-preset').val(), accent_color: $('#webform-accent-color').val(),
            button_text_color: $('#webform-button-text-color').val()
        };
        document.dispatchEvent(new CustomEvent('webform:collect-settings', { detail: settings }));
        return settings;
    }

    function setStatus(state, text) {
        const node = $('#webform-save-status');
        node.attr('data-state', state).text(text);
    }

    function timeLabel(date) {
        try { return date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); } catch (error) { return ''; }
    }

    const backupKey = () => 'formorbit-builder-backup-' + ($('#webform-id').val() || 'new');
    function writeBackup() {
        try { localStorage.setItem(backupKey(), JSON.stringify({ time: Date.now(), name: $('#webform-name').val(), schema })); } catch (error) { /* Storage full or disabled. */ }
    }
    function clearBackup() {
        try { localStorage.removeItem(backupKey()); localStorage.removeItem('formorbit-builder-backup-new'); } catch (error) { /* Ignore. */ }
    }

    function markChanged() {
        dirty = true;
        setStatus('dirty', 'Unsaved changes');
        writeBackup();
        window.clearTimeout(autosaveTimer);
        if (Number($('#webform-id').val()) > 0) autosaveTimer = window.setTimeout(autosave, 4000);
    }

    function autosave() {
        const formId = Number($('#webform-id').val());
        if (!dirty || saving || !formId) return;
        setStatus('saving', 'Autosaving…');
        $.post(WebformAdmin.ajaxUrl, {
            action: 'formorbit_autosave_form', nonce: WebformAdmin.nonce, form_id: formId,
            name: $('#webform-name').val(), schema: JSON.stringify(schema), settings: JSON.stringify(collectSettings())
        }).done(function (response) {
            if (response && response.success) setStatus('autosaved', 'Autosaved ' + timeLabel(new Date()) + ' · publish to go live');
            else setStatus('dirty', 'Unsaved changes');
        }).fail(function () { setStatus('dirty', 'Unsaved changes · backed up in this browser'); });
    }

    function save(status) {
        const unsupported = schema.flatMap((stage) => stage.fields || []).filter((field) => !fieldLabels[field.type] && !fieldExtensions[field.type]);
        if (unsupported.length) {
            notify('This form contains unsupported fields. Activate the plugin that created them, or convert or remove each highlighted field before saving.', 'error');
            return;
        }
        if (saving) return;
        saving = true;
        window.clearTimeout(autosaveTimer);
        const button = $('#webform-save').prop('disabled', true);
        const nextStatus = status || $('#webform-status').val() || 'publish';
        setStatus('saving', 'Saving…');
        $.post(WebformAdmin.ajaxUrl, {
            action: 'formorbit_save_form', nonce: WebformAdmin.nonce,
            form_id: $('#webform-id').val(), name: $('#webform-name').val(), schema: JSON.stringify(schema),
            settings: JSON.stringify(collectSettings()), status: nextStatus
        }).done(function (response) {
            if (!response.success) { setStatus('error', 'Not saved'); notify((response.data && response.data.message) || 'The form could not be saved. Please try again.', 'error'); return; }
            const isNew = !Number($('#webform-id').val());
            $('#webform-id').val(response.data.id);
            $('#webform-editor-shortcode').text(response.data.shortcode);
            $('#webform-editor-php').text('<?php echo do_shortcode( \'' + response.data.shortcode + '\' ); ?>');
            $('#webform-open-embed').removeAttr('hidden');
            $('#webform-status').val(response.data.status || nextStatus).trigger('fo:status');
            dirty = false;
            lastSavedAt = new Date();
            clearBackup();
            $('.fo-restore-banner').remove();
            setStatus('saved', (nextStatus === 'draft' ? 'Draft saved ' : 'Published · saved ') + timeLabel(lastSavedAt));
            notify(nextStatus === 'draft' ? 'Draft saved. Visitors still see the last published version only after you publish.' : (isNew ? 'Form created and published.' : 'Changes published.'));
            if (window.history.replaceState) window.history.replaceState({}, '', WebformAdmin.formsUrl.replace('page=formorbit', `page=formorbit-builder&form_id=${response.data.id}`));
        }).fail(function () { setStatus('error', 'Not saved'); notify('The form could not be saved. Check your connection and try again. Your edits are still here and backed up in this browser.', 'error'); }).always(function () { saving = false; button.prop('disabled', false); });
    }
    $('#webform-save').on('click', function () { save(); });

    // Keyboard shortcuts.
    $(document).on('keydown', function (event) {
        if (!$('#webform-canvas').length) return;
        const typing = $(event.target).is('input, textarea, select, [contenteditable="true"]');
        const mod = event.ctrlKey || event.metaKey;
        const key = event.key.toLowerCase();
        if (mod && key === 's') { event.preventDefault(); save(); return; }
        if (typing) { if (event.key === 'Escape') event.target.blur(); return; }
        if (mod && key === 'z') { event.preventDefault(); applyHistory(event.shiftKey ? historyIndex + 1 : historyIndex - 1); return; }
        if (mod && key === 'y') { event.preventDefault(); applyHistory(historyIndex + 1); return; }
        if (mod && key === 'd') { event.preventDefault(); duplicateSelected(); return; }
        if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) { event.preventDefault(); moveSelected(event.key === 'ArrowUp' ? -1 : 1); return; }
        if ((event.key === 'Delete' || event.key === 'Backspace') && selectedIds().length) { event.preventDefault(); deleteSelected(); return; }
        if (event.key === 'Escape') { if ($('#webform-live-preview-modal').prop('hidden') === false) return; selectedId = null; multi.clear(); render(); return; }
        if (event.key === '/') { event.preventDefault(); $('#fo-field-search').trigger('focus'); }
    });

    // Field library search.
    $(document).on('input', '#fo-field-search', function () {
        const term = String($(this).val()).trim().toLowerCase();
        let shown = 0;
        $('#webform-palette .webform-palette-item').each(function () {
            const match = !term || $(this).text().toLowerCase().includes(term) || String($(this).data('type')).includes(term);
            $(this).toggle(match);
            if (match) shown++;
        });
        $('#webform-palette .webform-palette-section').each(function () {
            $(this).toggle($(this).find('.webform-palette-item').filter(function () { return $(this).css('display') !== 'none'; }).length > 0);
            $(this).find('h4').each(function () { const grid = $(this).next('.webform-palette-grid'); $(this).toggle(grid.find('.webform-palette-item').filter(function () { return $(this).css('display') !== 'none'; }).length > 0); grid.toggle($(this).css('display') !== 'none'); });
        });
        $('#fo-field-search-empty').prop('hidden', shown > 0);
    });
    $(document).on('keydown', '#fo-field-search', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); const first = $('#webform-palette .webform-palette-item:visible').first(); if (first.length) addField(String(first.data('type'))); }
    });

    // Full-screen editing.
    function setFullscreen(on) {
        document.body.classList.toggle('fo-fullscreen', on);
        $('#fo-fullscreen').attr('aria-pressed', on ? 'true' : 'false').attr('data-fo-tip', on ? 'Exit full screen' : 'Full screen');
        try { localStorage.setItem('formorbit-builder-fullscreen', on ? '1' : '0'); } catch (error) { /* Ignore. */ }
    }
    $('#fo-fullscreen').on('click', function () { setFullscreen(!document.body.classList.contains('fo-fullscreen')); });
    try { if (localStorage.getItem('formorbit-builder-fullscreen') === '1' && $('#webform-canvas').length) setFullscreen(true); } catch (error) { /* Ignore. */ }

    // Restore unsaved work: server autosave first, then a browser backup.
    function offerRestore(source, time, apply) {
        const when = new Date(time);
        const banner = $(`<div class="fo-restore-banner" role="status"><span><strong>Unsaved changes found.</strong> ${source} from ${escapeHtml(when.toLocaleString())}.</span><button type="button" class="button button-primary" data-restore>Restore</button><button type="button" class="button" data-discard>Discard</button></div>`);
        banner.on('click', '[data-restore]', function () { apply(); banner.remove(); markChanged(); pushHistory(); render(); notify('Changes restored. Save to publish them.'); });
        banner.on('click', '[data-discard]', function () { banner.remove(); clearBackup(); if (source.indexOf('Autosave') === 0) $.post(WebformAdmin.ajaxUrl, { action: 'formorbit_discard_autosave', nonce: WebformAdmin.nonce, form_id: $('#webform-id').val() }); });
        $('.fo-canvas-scroll').prepend(banner);
    }
    function checkRestore() {
        const autosaved = $('#webform-autosave').val();
        if (autosaved) {
            try {
                const data = JSON.parse(autosaved);
                const same = data && JSON.stringify(data.schema) === JSON.stringify(schema) && (!data.name || data.name === $('#webform-name').val());
                if (same) { $.post(WebformAdmin.ajaxUrl, { action: 'formorbit_discard_autosave', nonce: WebformAdmin.nonce, form_id: $('#webform-id').val() }); }
                else if (data && Array.isArray(data.schema) && data.schema.length) {
                    offerRestore('Autosave', data.time * 1000, function () { schema = data.schema; if (data.name) $('#webform-name').val(data.name); activeStage = 0; selectedId = null; });
                    return;
                }
            } catch (error) { /* Ignore malformed autosave. */ }
        }
        try {
            const backup = JSON.parse(localStorage.getItem(backupKey()) || 'null');
            const savedAt = Number($('#webform-modified').val() || 0) * 1000;
            if (backup && Array.isArray(backup.schema) && backup.time > savedAt + 2000 && (JSON.stringify(backup.schema) !== JSON.stringify(schema) || (backup.name && backup.name !== $('#webform-name').val()))) {
                offerRestore('Browser backup', backup.time, function () { schema = backup.schema; if (backup.name) $('#webform-name').val(backup.name); activeStage = 0; selectedId = null; });
            }
        } catch (error) { /* Ignore. */ }
    }

    $('#webform-status').on('change fo:status', function () {
        const draft = $(this).val() === 'draft';
        $('#webform-save').text(draft ? 'Save draft' : 'Publish');
        if (Number($('#webform-id').val()) && $(this).val() !== $(this).data('saved')) markChanged();
    });

    $(document).on('click', '.webform-delete', function () {
        if (!window.confirm('Move this form to the trash?')) return;
        const row = $(this).closest('tr');
        $.post(WebformAdmin.ajaxUrl, { action: 'formorbit_delete_form', nonce: WebformAdmin.nonce, form_id: $(this).data('id') }).done(function (response) {
            if (response.success) { row.fadeOut(160, function () { row.remove(); }); return; }
            window.alert((response.data && response.data.message) || 'The form could not be moved to the trash.');
        }).fail(function (xhr) { window.alert((xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'The form could not be moved to the trash. Refresh the page and try again.'); });
    });

    $(document).on('click', '.webform-copy-shortcode', function () {
        const button = this;
        const text = String($(this).data('shortcode'));
        navigator.clipboard.writeText(text).then(function () { $(button).addClass('is-copied'); window.setTimeout(function () { $(button).removeClass('is-copied'); }, 1200); });
    });

    window.addEventListener('beforeunload', function (event) { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
    window.FormOrbitBuilder = {
        setActiveStage(index) { activeStage = index; },
        registerFieldTypes(types) {
            Object.entries(types || {}).forEach(([type, definition]) => {
                fieldLabels[type] = definition.label || type;
                fieldExtensions[type] = definition;
            });
            render();
        },
        enableLayoutTools() {
            layoutToolsEnabled = true;
            render();
        },
        registerFieldIcons(icons) {
            Object.assign(registeredFieldIcons, icons || {});
            render();
        },
        registerFieldDropHandler(handler) {
            fieldDropHandler = typeof handler === 'function' ? handler : null;
        },
        getSchema() {
            return schema;
        },
        getActiveStage() {
            return activeStage;
        },
        selectedField,
        render,
        markDirty() {
            dirty = true;
            scheduleHistory();
            render();
        }
    };
    load();
    checkRestore();
    if (/[?&]fo_installed=1/.test(window.location.search)) {
        notify('Template added. Make it yours, then publish or embed it.', 'success');
        if (window.history.replaceState) window.history.replaceState(null, '', window.location.href.replace(/&fo_installed=1/, ''));
    }
    $('#webform-status').data('saved', $('#webform-status').val());
}(jQuery));

// Import & Export: multi-form export selection.
(function () {
    const card = document.querySelector('.fo-export-card');
    if (!card) return;
    const boxes = () => Array.from(card.querySelectorAll('input[name="form_ids[]"]'));
    const all = card.querySelector('[data-fo-export-all]');
    const count = card.querySelector('.fo-export-count');
    const format = card.querySelector('select[name=format]');
    const button = card.querySelector('button.button-primary');
    function update() {
        const n = boxes().filter(b => b.checked).length;
        if (all) { all.checked = n === boxes().length; all.indeterminate = n > 0 && n < boxes().length; }
        if (format) { Array.from(format.options).forEach(o => { o.disabled = n > 1 && o.value !== 'json'; }); if (n > 1) format.value = 'json'; }
        if (count) count.textContent = n === 0 ? 'Select at least one form.' : (n === 1 ? '1 form selected.' : n + ' forms selected · downloads as one JSON collection.');
        if (button) button.disabled = n === 0;
    }
    if (all) all.addEventListener('change', function () { boxes().forEach(b => { if (b.closest('li').style.display !== 'none') b.checked = all.checked; }); update(); });
    card.addEventListener('change', function (event) { if (event.target.name === 'form_ids[]') update(); });
    const search = card.querySelector('.fo-export-search');
    if (search) search.addEventListener('input', function () { const term = search.value.trim().toLowerCase(); boxes().forEach(b => { const li = b.closest('li'); li.style.display = !term || li.textContent.toLowerCase().includes(term) ? '' : 'none'; }); });
    update();
})();
