(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        if (window.Intl && Intl.DisplayNames) {
            let regionNames;
            try { regionNames = new Intl.DisplayNames([document.documentElement.lang || 'en'], { type: 'region' }); } catch (error) { regionNames = null; }
            if (regionNames) document.querySelectorAll('.webform-phone-country option,.webform-country-select option').forEach(function (option) {
                const prefix = option.dataset.prefix || '';
                let name = option.value;
                try { name = regionNames.of(option.value) || option.value; } catch (error) { name = option.value; }
                option.textContent = prefix ? `${name} (${prefix})` : name;
            });
        }
        document.querySelectorAll('.webform-public').forEach(function (root) {
            const form = root.querySelector('form');
            const stages = Array.from(root.querySelectorAll('.webform-stage'));
            const steps = Array.from(root.querySelectorAll('.webform-steps li'));
            let current = 0;
            const formId = Number(root.dataset.formId || 0);
            const isPreview = root.dataset.preview === '1';
            function track(eventName, unique) {
                if (isPreview || !formId || !window.WebformPublic?.analyticsNonce) return;
                const body = new URLSearchParams({ action: 'formorbit_track_event', nonce: WebformPublic.analyticsNonce, form_id: String(formId), event: eventName, unique: unique ? '1' : '' });
                if (navigator.sendBeacon) navigator.sendBeacon(WebformPublic.ajaxUrl, body);
                else fetch(WebformPublic.ajaxUrl, { method: 'POST', body, credentials: 'same-origin', keepalive: true }).catch(function () {});
            }
            let uniqueView = false;
            try {
                const key = `formorbit-viewed-${formId}`;
                uniqueView = !sessionStorage.getItem(key);
                sessionStorage.setItem(key, '1');
            } catch (error) { uniqueView = false; }
            track('view', uniqueView);
            let engagementTracked = false;
            form.addEventListener('input', function () { if (!engagementTracked) { engagementTracked = true; track('click', false); } }, { passive: true });
            form.addEventListener('click', function (event) { if (!engagementTracked && event.target.closest('input,select,textarea,button')) { engagementTracked = true; track('click', false); } }, { passive: true });

            function fieldValue(id) {
                const elements = Array.from(form.elements).filter(element => element.name === `fields[${id}]` || element.name === `fields[${id}][]`);
                if (!elements.length) return '';
                if (['radio', 'checkbox'].includes(elements[0].type)) return elements.filter(element => element.checked).map(element => element.value).join(', ');
                return elements[0].value || '';
            }

            function rulePasses(rule) {
                const actual = fieldValue(rule.field_id);
                const expected = rule.value || '';
                const a = actual.toLowerCase();
                const e = expected.toLowerCase();
                switch (rule.operator) {
                    case 'not_equals': return actual !== expected;
                    case 'contains': return a.includes(e);
                    case 'not_contains': return !e || !a.includes(e);
                    case 'starts_with': return a.startsWith(e);
                    case 'ends_with': return a.endsWith(e);
                    case 'greater_than': return actual !== '' && Number(actual) > Number(expected);
                    case 'less_than': return actual !== '' && Number(actual) < Number(expected);
                    case 'not_empty': return actual !== '';
                    case 'empty': return actual === '';
                    default: return actual === expected;
                }
            }

            function applyConditions() {
                root.querySelectorAll('[data-condition]').forEach(function (field) {
                    let condition;
                    try { condition = JSON.parse(field.dataset.condition); } catch (error) { return; }
                    const rules = (Array.isArray(condition.rules) && condition.rules.length ? condition.rules : [condition]).filter(rule => rule && rule.field_id);
                    if (!rules.length) return;
                    const results = rules.map(rulePasses);
                    let visible = condition.match === 'any' ? results.includes(true) : !results.includes(false);
                    if (condition.action === 'hide') visible = !visible;
                    if (field.hidden === !visible) return;
                    field.hidden = !visible;
                    field.classList.toggle('is-revealed', visible);
                    field.querySelectorAll('input,select,textarea').forEach(element => element.disabled = !visible);
                });
            }

            let initialized = false;
            if (isPreview) root.formorbitGoTo = function (index) { show(Math.max(0, Math.min(stages.length - 1, Number(index) || 0))); };
            function show(index) {
                current = index;
                stages.forEach((stage, i) => {
                    stage.classList.toggle('is-active', i === index);
                    stage.hidden = i !== index;
                });
                steps.forEach((step, i) => {
                    step.classList.toggle('is-active', i === index);
                    step.classList.toggle('is-complete', i < index);
                    if (i === index) step.setAttribute('aria-current', 'step');
                    else step.removeAttribute('aria-current');
                });
                const bar = root.querySelector('.webform-progress-bar');
                if (bar) bar.style.width = ((index + 1) / stages.length * 100) + '%';
                const progress = root.querySelector('.webform-progress');
                if (progress) progress.setAttribute('aria-valuenow', index + 1);
                const counter = root.querySelector('.webform-step-counter .webform-step-current');
                if (counter) counter.textContent = String(index + 1);
                if (initialized) {
                    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    root.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'nearest' });
                    const heading = stages[index].querySelector('h2');
                    if (heading) { heading.setAttribute('tabindex', '-1'); heading.focus({ preventScroll: true }); }
                }
                initialized = true;
            }

            function setError(field, text) {
                if (!field) return;
                const error = field.querySelector('.webform-error');
                if (error) error.textContent = text;
                field.classList.toggle('is-invalid', !!text);
                field.querySelectorAll('input:not([type=hidden]), select, textarea').forEach(function (control) {
                    if (text) control.setAttribute('aria-invalid', 'true'); else control.removeAttribute('aria-invalid');
                });
            }

            function validate(stage) {
                let valid = true;
                stage.querySelectorAll('.webform-field.is-invalid').forEach(field => setError(field, ''));
                stage.querySelectorAll('.webform-error').forEach(el => el.textContent = '');
                stage.querySelectorAll('.webform-field-checkbox').forEach(function (field) {
                    const boxes = Array.from(field.querySelectorAll('input[type="checkbox"]'));
                    if (field.querySelector('[data-required="true"]') && !boxes.some(box => box.checked)) {
                        valid = false;
                        setError(field, 'Select at least one option.');
                    }
                });
                stage.querySelectorAll('.webform-phone-number').forEach(function (input) {
                    const digits = input.value.replace(/\D/g, '');
                    input.setCustomValidity(input.value.trim() && (digits.length < 6 || digits.length > 15) ? 'Enter a complete phone number.' : '');
                });
                stage.querySelectorAll(':invalid').forEach(function (input) {
                    valid = false;
                    const field = input.closest('.webform-field');
                    if (field) setError(field, input.validationMessage);
                });
                if (!valid) stage.querySelector(':invalid').focus();
                return valid;
            }

            root.addEventListener('click', function (event) {
                if (event.target.closest('.webform-next') && validate(stages[current])) show(current + 1);
                if (event.target.closest('.webform-prev')) show(current - 1);
            });
            form.addEventListener('input', applyConditions);
            form.addEventListener('change', function (event) {
                const field = event.target.closest && event.target.closest('.webform-field.is-invalid');
                if (field && (!event.target.checkValidity || event.target.checkValidity())) setError(field, '');
            });
            function updateSlider(range) {
                const wrap = range.closest('.webform-slider');
                const min = Number(range.min || 0), max = Number(range.max || 100), value = Number(range.value);
                const text = (wrap?.dataset.prefix || '') + String(Math.round(value * 100) / 100) + (wrap?.dataset.suffix || '');
                const output = (wrap || range.parentElement).querySelector('.webform-slider-value');
                if (output) output.textContent = text;
                range.setAttribute('aria-valuetext', text);
                if (wrap) wrap.style.setProperty('--wf-fill', (max > min ? (value - min) / (max - min) * 100 : 0) + '%');
            }
            root.querySelectorAll('.webform-phone-country').forEach(function (select) {
                const sync = function () {
                    const label = select.parentElement.querySelector('.webform-phone-cc-label');
                    const option = select.options[select.selectedIndex];
                    if (label && option) label.textContent = option.value + ' ' + (option.dataset.prefix || '');
                };
                select.addEventListener('change', function () { sync(); const number = select.closest('.webform-phone-control')?.querySelector('.webform-phone-number'); if (number && number.value) number.dispatchEvent(new Event('input', { bubbles: true })); });
                sync();
            });
            form.addEventListener('change', applyConditions);
            form.addEventListener('input', function (event) {
                if (event.target.type === 'range') updateSlider(event.target);
                if (event.target.classList.contains('webform-phone-number')) {
                    const country = event.target.closest('.webform-phone-control')?.querySelector('.webform-phone-country')?.value || event.target.closest('.webform-phone-control')?.dataset.defaultCountry || 'US';
                    if (/^\s*(\+|00)/.test(event.target.value)) return;
                    const digits = event.target.value.replace(/\D/g, '').slice(0, 15);
                    if (country === 'US' || country === 'CA') {
                        event.target.value = digits.length > 6 ? `(${digits.slice(0, 3)}) ${digits.slice(3, 6)}-${digits.slice(6, 10)}` : (digits.length > 3 ? `(${digits.slice(0, 3)}) ${digits.slice(3)}` : digits);
                    } else {
                        const groups = {GB:[5,6], AU:[4,3,3], BD:[5,6], IN:[5,5], PK:[4,7], AE:[3,3,4], SA:[3,3,4]}[country] || [3,3,3,3,3];
                        let offset = 0;
                        event.target.value = groups.map(size => { const part = digits.slice(offset, offset + size); offset += size; return part; }).filter(Boolean).join(' ');
                    }
                }
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (!validate(stages[current])) return;
                if (isPreview) {
                    const note = form.querySelector('.webform-message');
                    note.className = 'webform-message is-success';
                    note.textContent = 'Preview complete. Validation passed; nothing was saved or sent.';
                    return;
                }
                const button = form.querySelector('.webform-submit');
                const message = form.querySelector('.webform-message');
                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                message.className = 'webform-message';
                message.textContent = 'Submitting…';
                const submission = new FormData(form);
                const send = () => fetch(WebformPublic.ajaxUrl, { method: 'POST', body: submission, credentials: 'same-origin', cache: 'no-store' }).then(response => response.json());
                send().then(function (response) {
                    // Only retry an explicit nonce rejection, before any entry is created.
                    if (response.success || response.data?.code !== 'formorbit_session_expired') return response;
                    const tokenRequest = new URLSearchParams({ action: 'formorbit_submission_token', form_id: submission.get('form_id') });
                    return fetch(WebformPublic.ajaxUrl, { method: 'POST', body: tokenRequest, credentials: 'same-origin', cache: 'no-store' })
                        .then(result => result.json())
                        .then(function (fresh) {
                            if (!fresh.success || !fresh.data?.nonce) throw new Error(fresh.data?.message || 'Unable to refresh your session. Please try again.');
                            submission.set('nonce', fresh.data.nonce);
                            const nonceInput = form.querySelector('input[name="nonce"]');
                            if (nonceInput) nonceInput.value = fresh.data.nonce;
                            return send();
                        });
                })
                    .then(function (response) {
                        if (!response.success) {
                            if (response.data && response.data.errors) {
                                Object.keys(response.data.errors).forEach(function (id) {
                                    const input = Array.from(form.elements).find(element => element.name === `fields[${id}]` || element.name === `fields[${id}][]`);
                                    if (input) setError(input.closest('.webform-field'), response.data.errors[id]);
                                });
                            }
                            throw new Error(response.data && response.data.message ? response.data.message : 'Submission failed.');
                        }
                        form.reset();
                        if (response.data.redirect_url) {
                            window.location.assign(response.data.redirect_url);
                            return;
                        }
                        stages.forEach(stage => stage.hidden = true);
                        root.classList.add('is-complete');
                        message.classList.add('is-success');
                        message.setAttribute('tabindex', '-1');
                        setTimeout(function () { message.focus({ preventScroll: true }); message.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }, 30);
                        if (response.data.message_html) message.innerHTML = response.data.message_html;
                        else message.textContent = response.data.message;
                        if (response.data.quiz) {
                            const quiz = document.createElement('strong');
                            quiz.className = 'webform-quiz-result';
                            quiz.textContent = `Score: ${response.data.quiz.score} / ${response.data.quiz.total}`;
                            message.appendChild(quiz);
                        }
                        (response.data.polls || []).forEach(function (poll) {
                            const result = document.createElement('div');
                            result.className = 'webform-poll-result';
                            const total = Object.values(poll.counts).reduce((sum, count) => sum + Number(count), 0);
                            const title = document.createElement('strong');
                            title.textContent = poll.label;
                            result.appendChild(title);
                            Object.keys(poll.counts).forEach(function (option) {
                                const line = document.createElement('span');
                                const percent = total ? Math.round(Number(poll.counts[option]) / total * 100) : 0;
                                line.textContent = `${option}: ${percent}% (${poll.counts[option]})`;
                                result.appendChild(line);
                            });
                            message.appendChild(result);
                        });
                    })
                    .catch(function (error) {
                        message.classList.add('is-error');
                        message.textContent = error.message;
                    })
                    .finally(function () { button.disabled = false; button.classList.remove('is-loading'); button.removeAttribute('aria-busy'); });
            });
            applyConditions();
            show(0);
        });
    });
})();

// Suggested donation amounts fill the amount input and stay in sync with it.
document.addEventListener('click', function (event) {
    var chip = event.target.closest ? event.target.closest('.webform-amount') : null;
    if (!chip) return;
    var field = chip.closest('.webform-field');
    var input = field && field.querySelector('input[type="number"]');
    if (!input) return;
    input.value = chip.getAttribute('data-amount');
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    field.querySelectorAll('.webform-amount').forEach(function (other) { other.setAttribute('aria-pressed', other === chip ? 'true' : 'false'); });
});
document.addEventListener('input', function (event) {
    var input = event.target;
    if (!input || !input.closest) return;
    var field = input.closest('.webform-field-donation');
    if (!field || input.type !== 'number') return;
    field.querySelectorAll('.webform-amount').forEach(function (chip) { chip.setAttribute('aria-pressed', parseFloat(chip.getAttribute('data-amount')) === parseFloat(input.value) ? 'true' : 'false'); });
});

