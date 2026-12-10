<?php

defined('ABSPATH') || exit; // FormOrbit template library.

/**
 * Template catalog. Each template is written for its own use case: page structure, field layout,
 * realistic options, conditional rules, calculations, confirmation text and styling.
 * Third parties can add templates through the `webform_templates` filter.
 */
class FormOrbit_Templates {
    private static $cache = null;

    public static function categories() {
        return array(
            'contact' => __('Contact & support', 'formorbit'),
            'leads' => __('Leads & quotes', 'formorbit'),
            'booking' => __('Bookings & appointments', 'formorbit'),
            'hr' => __('Hiring & HR', 'formorbit'),
            'clients' => __('Client onboarding', 'formorbit'),
            'events' => __('Events & registration', 'formorbit'),
            'feedback' => __('Surveys & feedback', 'formorbit'),
            'commerce' => __('Orders & donations', 'formorbit'),
            'membership' => __('Membership & courses', 'formorbit'),
            'applications' => __('Applications', 'formorbit'),
            'calculators' => __('Calculators & assessments', 'formorbit'),
            'documents' => __('Files & documents', 'formorbit'),
            'finance' => __('Finance & insurance', 'formorbit'),
            'property' => __('Real estate', 'formorbit'),
            'health' => __('Healthcare & wellness', 'formorbit'),
            'travel' => __('Hotels & travel', 'formorbit'),
            'education' => __('Education & admissions', 'formorbit'),
            'quizzes' => __('Quizzes & questionnaires', 'formorbit'),
            'industry' => __('Industry-specific', 'formorbit'),
            'other' => __('More templates', 'formorbit'),
        );
    }

    public static function register($templates) {
        $catalog = array();
        foreach (self::catalog() as $key => $template) {
            $template['schema'] = $template['pages'];
            unset($template['pages']);
            $catalog[$key] = $template;
        }
        return array_merge($catalog, (array) $templates);
    }

    public static function all() {
        if (self::$cache === null) {
            $templates = array();
            foreach ((array) apply_filters('webform_templates', array()) as $key => $template) {
                if (!is_array($template) || empty($template['schema']) || !is_array($template['schema'])) continue;
                $templates[sanitize_key($key)] = self::finalize(sanitize_key($key), $template);
            }
            self::$cache = $templates;
        }
        return self::$cache;
    }

    public static function get($key) {
        $all = self::all();
        return $all[$key] ?? null;
    }

    /* ------------------------------------------------------------------ */
    /* Builders                                                            */
    /* ------------------------------------------------------------------ */

    public static function f($id, $type, $label, $args = array()) {
        $field = array(
            'id' => sanitize_key($id),
            'type' => $type,
            'label' => $label,
            'placeholder' => $args['placeholder'] ?? '',
            'help' => $args['help'] ?? '',
            'required' => !empty($args['required']),
            'options' => $args['options'] ?? array(),
            'hide_label' => !empty($args['hide_label']),
            'choice_columns' => $args['columns'] ?? 1,
            'allowed_extensions' => $args['extensions'] ?? 'jpg,jpeg,png,pdf,doc,docx',
            'max_size' => $args['max_size'] ?? 5,
            'correct_answer' => $args['correct'] ?? '',
            'points' => 1,
            'default_value' => $args['default'] ?? '',
            'html' => $args['html'] ?? '',
            'rows' => $args['rows'] ?? 4,
            'min' => $args['min'] ?? 0,
            'max' => $args['max'] ?? 100,
            'step' => $args['step'] ?? 1,
            'name_format' => $args['name_format'] ?? 'first_last',
            'consent_text' => $args['consent'] ?? '',
            'consent_url' => '',
            'consent_link_text' => __('Read the policy', 'formorbit'),
            'date_rule' => $args['date_rule'] ?? 'any',
            'style' => array('width' => (string) ($args['width'] ?? '100')),
            'row_start' => !empty($args['row']),
            'condition' => array('enabled' => false, 'action' => 'show', 'match' => 'all', 'field_id' => '', 'operator' => 'equals', 'value' => '', 'rules' => array()),
        );
        foreach (array('formula', 'decimal_places', 'currency_code', 'currency_symbol', 'price_amount', 'signature_mode', 'repeater_min', 'repeater_max', 'repeater_button', 'children', 'group_columns', 'icon', 'address_default_country', 'phone_country', 'suggested', 'rating_max', 'rating_icon', 'rating_size', 'rating_color', 'rating_low_label', 'rating_high_label', 'slider_default', 'slider_prefix', 'slider_suffix', 'slider_show_bounds', 'name_format', 'choice_columns') as $key) {
            if (array_key_exists($key, $args)) $field[$key] = $args[$key];
        }
        if (!empty($args['show_if'])) {
            $rules = is_array($args['show_if'][0] ?? null) ? $args['show_if'] : array($args['show_if']);
            $rules = array_map(function ($rule) { return array('field_id' => $rule[0], 'operator' => $rule[1], 'value' => $rule[2] ?? ''); }, $rules);
            $field['condition'] = array_merge($field['condition'], array('enabled' => true, 'match' => $args['match'] ?? 'all', 'rules' => $rules), $rules[0]);
        }
        return $field;
    }

    public static function page($id, $title, $fields) {
        return array('id' => 'step_' . sanitize_key($id), 'title' => $title, 'fields' => $fields);
    }

    private static function finalize($key, $template) {
        $schema = array_values(array_filter((array) $template['schema'], 'is_array'));
        $fields = array();
        foreach ($schema as $page) $fields = array_merge($fields, array_values(array_filter((array) ($page['fields'] ?? array()), 'is_array')));
        $types = array_map(function ($field) { return (string) ($field['type'] ?? ''); }, $fields);
        $template['schema'] = $schema;
        $template['key'] = $key;
        $template += array('name' => $key, 'description' => '', 'icon' => 'dashicons-feedback');
        $categories = self::categories();
        if (!isset($categories[$template['category'] ?? ''])) $template['category'] = 'other';
        $template['field_count'] = count(array_filter($types, function ($type) { return !in_array($type, array('heading', 'html', 'divider', 'hidden'), true); }));
        $template['page_count'] = count($schema);
        $features = array();
        if (count($schema) > 1) $features[] = 'multistep';
        if (array_intersect($types, array('calculation', 'total'))) $features[] = 'calculations';
        if (array_intersect($types, array('product', 'donation', 'total', 'price'))) $features[] = 'payments';
        if (in_array('file', $types, true)) $features[] = 'uploads';
        if (array_filter($fields, function ($field) { return !empty($field['condition']['enabled']); })) $features[] = 'logic';
        if (in_array('signature', $types, true)) $features[] = 'signature';
        $template['features'] = $features;
        // Core templates install in the free plugin; Pro adds its own, marked 'pro'.
        $template['pro'] = !empty($template['pro']);
        $template['needs_pro'] = !$template['pro'] && in_array('payments', $features, true);
        $design = self::design($key);
        if (!$design && !empty($template['design_row']) && is_array($template['design_row'])) $design = self::design_settings($template['design_row']);
        $template['settings'] = array_merge(array('button_text_color' => '#ffffff', 'confirmation_type' => 'message'), $template['settings'] ?? array(), $design);
        $template['design'] = $design;
        return $template;
    }

    /**
     * Each template's visual identity: surface, palette, typography, field
     * shape, layout and call to action. Values stay inside the ranges the
     * style sanitizer accepts and use system font stacks only.
     */
    public static function fonts() {
        return array(
            'sys' => 'system-ui,-apple-system,sans-serif',
            'geo' => '"Avenir Next",Avenir,"Segoe UI",system-ui,sans-serif',
            'hum' => '"Gill Sans","Gill Sans MT",Calibri,"Trebuchet MS",sans-serif',
            'rnd' => 'ui-rounded,"SF Pro Rounded","Arial Rounded MT Bold",system-ui,sans-serif',
            'mono' => 'ui-monospace,"SF Mono",Menlo,Consolas,monospace',
            'geor' => 'Georgia,serif',
            'pal' => '"Palatino Linotype",Palatino,"Book Antiqua",serif',
            'book' => '"Iowan Old Style",Charter,"Bitstream Charter",Georgia,serif',
            'arial' => 'Arial,sans-serif',
            'did' => 'Didot,"Bodoni MT","Noto Serif Display",Georgia,serif',
            'cond' => '"Avenir Next Condensed","Arial Narrow","Roboto Condensed",sans-serif',
            'ver' => 'Verdana,Geneva,sans-serif',
        );
    }

    public static function design($key) {
        // preset, layout, font, accent, form bg, field bg, text, border, field radius, button radius, form radius, width, submit alignment, label weight, button text
        $table = array(
            'contact' => array('modern', 'stacked', 'geo', '#4f46e5', '#ffffff', '#ffffff', '#1e1b4b', '#e0e0f0', 8, 8, 14, 640, 'left', 600),
            'support-ticket' => array('corporate', 'split', 'sys', '#1d4ed8', '#f8fafc', '#ffffff', '#0f172a', '#cbd5e1', 4, 4, 4, 820, 'right', 600),
            'callback-request' => array('rounded', 'filled', 'rnd', '#0f766e', '#f0fdfa', '#ffffff', '#134e4a', '#99f6e4', 12, 40, 24, 520, 'full', 600),
            'project-quote' => array('elegant', 'underline', 'pal', '#7c4a1e', '#fffcf7', '#fffcf7', '#2b2118', '#d9cbb6', 0, 0, 2, 760, 'left', 500),
            'sales-discovery' => array('corporate', 'card', 'hum', '#0f172a', '#ffffff', '#ffffff', '#0f172a', '#d4d8e0', 4, 4, 8, 760, 'right', 600),
            'consultation' => array('pastel', 'filled', 'book', '#be185d', '#fff7fb', '#ffffff', '#4a2040', '#f3d0e2', 14, 40, 22, 600, 'full', 500),
            'real-estate' => array('luxury', 'underline', 'pal', '#c3a35c', '#171512', '#171512', '#f7eed8', '#5d4f33', 0, 0, 0, 720, 'left', 500, '#171512'),
            'appointment' => array('modern', 'card', 'sys', '#0369a1', '#ffffff', '#ffffff', '#0c2a43', '#cfe0ec', 8, 8, 14, 680, 'full', 600),
            'home-service' => array('earthy', 'stacked', 'hum', '#3f6212', '#f6f3ea', '#fffdf6', '#2f3320', '#c9c2a5', 6, 6, 8, 700, 'left', 600),
            'restaurant-reservation' => array('editorial', 'underline', 'geor', '#9f1239', '#fffdf8', '#fffdf8', '#29231e', '#cbbfae', 0, 0, 0, 600, 'center', 500),
            'job-application' => array('modern', 'split', 'sys', '#4338ca', '#ffffff', '#ffffff', '#1f2340', '#dfe1ee', 6, 6, 10, 860, 'right', 600),
            'employee-onboarding' => array('corporate', 'card', 'geo', '#0f766e', '#ffffff', '#ffffff', '#123432', '#cfe3e0', 6, 6, 10, 780, 'right', 600),
            'time-off' => array('minimal', 'filled', 'sys', '#0e7490', '#ffffff', '#ffffff', '#0f2a33', '#d5e6ec', 6, 6, 6, 560, 'full', 600),
            'client-onboarding' => array('elegant', 'stacked', 'book', '#6d28d9', '#fdfcff', '#ffffff', '#26203a', '#e4dcf5', 6, 24, 10, 720, 'left', 600),
            'creative-brief' => array('editorial', 'underline', 'geo', '#c2410c', '#fffaf5', '#fffaf5', '#1c1410', '#e8d2c0', 0, 0, 0, 780, 'left', 700),
            'event-registration' => array('contrast', 'stacked', 'sys', '#e11d48', '#ffffff', '#ffffff', '#111111', '#111111', 0, 0, 0, 720, 'full', 700),
            'webinar' => array('glass', 'card', 'geo', '#2563eb', '#f5f8ff', '#ffffff', '#0f1d3d', '#d4def5', 10, 10, 18, 620, 'full', 600),
            'volunteer' => array('playful', 'stacked', 'rnd', '#15803d', '#fff9e8', '#ffffff', '#243028', '#2f3a33', 14, 40, 24, 640, 'center', 700),
            'customer-satisfaction' => array('rounded', 'filled', 'rnd', '#b45309', '#fffbeb', '#ffffff', '#3b2a06', '#f5d48a', 12, 40, 22, 600, 'center', 600),
            'product-feedback' => array('minimal', 'underline', 'sys', '#4f46e5', '#ffffff', '#ffffff', '#18181b', '#d4d4d8', 0, 4, 0, 640, 'left', 500),
            'event-feedback' => array('pastel', 'stacked', 'rnd', '#db2777', '#fff5fa', '#ffffff', '#4a1d35', '#f5cfe1', 14, 40, 22, 600, 'center', 600),
            'employee-pulse' => array('spacious', 'split', 'hum', '#0f766e', '#ffffff', '#ffffff', '#12302d', '#cfe5e2', 6, 6, 16, 820, 'right', 500),
            'knowledge-quiz' => array('playful', 'card', 'rnd', '#7c3aed', '#fffaf0', '#ffffff', '#2a1f52', '#342e63', 12, 12, 22, 660, 'center', 700),
            'product-order' => array('modern', 'stacked', 'geo', '#111827', '#ffffff', '#ffffff', '#111827', '#e5e7eb', 6, 6, 12, 700, 'full', 600),
            'donation' => array('earthy', 'filled', 'book', '#15803d', '#f4efe5', '#fffaf0', '#2f3a2a', '#cdbd9f', 6, 6, 6, 600, 'full', 600),
            'event-tickets' => array('neon', 'stacked', 'geo', '#5fffe0', '#12121a', '#1c1c27', '#f6f7ff', '#3a3a52', 6, 6, 12, 640, 'full', 600, '#101018'),
            'paid-session' => array('dark', 'card', 'book', '#8b72ef', '#20202a', '#2c2c38', '#f6f6f8', '#4a4a59', 8, 8, 14, 620, 'full', 600),
            'membership' => array('elegant', 'card', 'pal', '#7e22ce', '#fffdfa', '#ffffff', '#2b2135', '#e7dcf0', 4, 4, 6, 680, 'full', 500),
            'course-enrollment' => array('orbit-ocean', 'filled', 'sys', '#116986', '#dff8f8', '#ffffff', '#123d58', '#91bfce', 10, 10, 28, 720, 'right', 600),
            'newsletter' => array('compact', 'stacked', 'mono', '#111827', '#ffffff', '#ffffff', '#111827', '#d1d5db', 0, 0, 0, 460, 'full', 600),
            'rental-application' => array('corporate', 'split', 'arial', '#334155', '#f8fafc', '#ffffff', '#1e293b', '#cbd5e1', 3, 3, 4, 880, 'right', 600),
            'grant-application' => array('orbit-editorial', 'underline', 'book', '#047857', '#ffffff', '#ffffff', '#1c1c1c', '#999999', 0, 0, 0, 780, 'left', 600),
            'vendor-application' => array('orbit-paper', 'split', 'geor', '#7b5831', '#faf4e6', '#fffaf0', '#382e22', '#c9bea7', 0, 0, 0, 820, 'right', 600),
            'cleaning-estimate' => array('rounded', 'card', 'rnd', '#0e7490', '#f0fbff', '#ffffff', '#0c3341', '#bfe3ee', 12, 40, 20, 640, 'full', 600),
            'mortgage-calculator' => array('orbit-night', 'split', 'geo', '#9cbcff', '#101b35', '#1d2b48', '#edf3ff', '#53668c', 8, 8, 20, 760, 'full', 600, '#101b35'),
            'roi-calculator' => array('orbit-terminal', 'stacked', 'mono', '#4ccb78', '#071b12', '#102c1c', '#b9ffc8', '#4ccb78', 0, 0, 0, 680, 'left', 600, '#071b12'),
            'website-assessment' => array('orbit-brutalist', 'stacked', 'geo', '#151515', '#ffef75', '#ffffff', '#151515', '#151515', 0, 0, 0, 700, 'left', 700, '#ffef75'),
            'document-collection' => array('minimal', 'card', 'hum', '#475569', '#ffffff', '#ffffff', '#1e293b', '#d7dde5', 4, 4, 8, 720, 'right', 600),
            'photo-contest' => array('orbit-glass', 'stacked', 'geo', '#744391', '#eee8ff', '#ffffff', '#38234e', '#d8c7e8', 12, 40, 24, 640, 'center', 600),
            'warranty-claim' => array('contrast', 'split', 'sys', '#b91c1c', '#ffffff', '#ffffff', '#111111', '#111111', 2, 2, 0, 800, 'right', 700),
        );
        if (!isset($table[$key])) return array();
        return self::design_settings($table[$key]);
    }

    /**
     * Expands a compact design row (see design()) into form settings. Public so
     * add-ons can describe template designs the same way.
     */
    public static function design_settings($d) {
        $fonts = self::fonts();
        $extra = array();
        if (isset($d['progress'])) { $extra['progress_style'] = $d['progress']; unset($d['progress']); }
        if (isset($d['hide_pages'])) { $extra['hide_stage_name'] = (bool) $d['hide_pages']; unset($d['hide_pages']); }
        if (isset($d['heading'])) { $extra['stage_font_size'] = (int) $d['heading']; unset($d['heading']); }
        if (isset($d['size'])) { $extra['base_font_size'] = (int) $d['size']; unset($d['size']); }
        $d = array_values((array) $d) + array('modern', 'stacked', 'sys', '#6c4bd4', '#ffffff', '#ffffff', '#1d2327', '#dfe1e6', 8, 8, 12, 720, 'center', 600);
        if (!isset($fonts[$d[2]])) $d[2] = 'sys';
        $button_text = $d[14] ?? '#ffffff';
        return array(
            'style_preset' => $d[0], 'form_layout' => $d[1], 'font_family' => $fonts[$d[2]], 'accent_color' => $d[3],
            'form_background' => $d[4], 'field_background' => $d[5], 'text_color' => $d[6], 'border_color' => $d[7],
            'field_radius' => $d[8], 'button_radius' => $d[9], 'form_radius' => $d[10], 'form_max_width' => $d[11],
            'submit_alignment' => $d[12], 'label_weight' => $d[13], 'button_text_color' => $button_text,
            'submit_background' => $d[3], 'submit_hover_background' => self::shade($d[3]), 'submit_text_color' => $button_text, 'submit_border_color' => $d[3],
            'form_padding' => $d[1] === 'card' ? 28 : ($d[11] >= 800 ? 36 : 28),
        ) + $extra;
    }

    private static function shade($hex) {
        $rgb = array_map('hexdec', str_split(ltrim($hex, '#'), 2));
        $dark = (0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2]) < 60;
        return '#' . implode('', array_map(function ($c) use ($dark) { return str_pad(dechex((int) max(0, min(255, $dark ? $c + (255 - $c) * .2 : $c * .82))), 2, '0', STR_PAD_LEFT); }, $rgb));
    }

    private static function opts(...$values) {
        return $values;
    }

    /* ------------------------------------------------------------------ */
    /* Catalog                                                             */
    /* ------------------------------------------------------------------ */

    private static function catalog() {
        $f = array(__CLASS__, 'f');
        $p = array(__CLASS__, 'page');
        $yes_no = array(__('Yes', 'formorbit'), __('No', 'formorbit'));
        $privacy = __('I agree that my details may be stored to respond to this request.', 'formorbit');

        return array(
            /* Contact & support ------------------------------------------------ */
            'contact' => array(
                'name' => __('Contact Us', 'formorbit'), 'category' => 'contact', 'icon' => 'dashicons-email-alt',
                'description' => __('A clean two-column contact form that routes enquiries by topic.', 'formorbit'),
                'pages' => array($p('contact', __('Get in touch', 'formorbit'), array(
                    $f('name', 'name', __('Your name', 'formorbit'), array('required' => true)),
                    $f('email', 'email', __('Email address', 'formorbit'), array('required' => true, 'width' => '50', 'placeholder' => 'you@company.com')),
                    $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50', 'help' => __('Optional, if you prefer a call back.', 'formorbit'))),
                    $f('topic', 'select', __('What can we help with?', 'formorbit'), array('required' => true, 'options' => array(__('General question', 'formorbit'), __('Sales and pricing', 'formorbit'), __('Partnerships', 'formorbit'), __('Press and media', 'formorbit'), __('Something else', 'formorbit')))),
                    $f('message', 'textarea', __('Message', 'formorbit'), array('required' => true, 'rows' => 5, 'placeholder' => __('Tell us a little about what you need…', 'formorbit'))),
                    $f('consent', 'consent', __('Privacy', 'formorbit'), array('required' => true, 'consent' => $privacy)),
                ))),
                'settings' => array('style_preset' => 'modern', 'accent_color' => '#5b3df5', 'submit_label' => __('Send message', 'formorbit'), 'success_message' => __('Thanks for reaching out. We reply to every message within one business day.', 'formorbit')),
            ),
            'support-ticket' => array(
                'name' => __('Support Ticket', 'formorbit'), 'category' => 'contact', 'icon' => 'dashicons-sos',
                'description' => __('Capture product area, urgency, steps to reproduce and a screenshot in one pass.', 'formorbit'),
                'pages' => array($p('ticket', __('Open a support ticket', 'formorbit'), array(
                    $f('email', 'email', __('Account email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('reference', 'text', __('Order or account number', 'formorbit'), array('width' => '50', 'placeholder' => 'e.g. INV-20431')),
                    $f('area', 'select', __('Product area', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('Billing and invoices', 'formorbit'), __('Login and account access', 'formorbit'), __('Integrations', 'formorbit'), __('Bug or error message', 'formorbit'), __('Feature question', 'formorbit')))),
                    $f('priority', 'radio', __('Priority', 'formorbit'), array('required' => true, 'width' => '50', 'columns' => 2, 'options' => array(__('Low', 'formorbit'), __('Normal', 'formorbit'), __('High', 'formorbit'), __('Urgent: service down', 'formorbit')))),
                    $f('subject', 'text', __('Subject', 'formorbit'), array('required' => true, 'placeholder' => __('One line summary of the problem', 'formorbit'))),
                    $f('details', 'textarea', __('What happened?', 'formorbit'), array('required' => true, 'rows' => 6, 'help' => __('Include the steps that lead to the issue, what you expected, and any error text.', 'formorbit'))),
                    $f('screenshot', 'file', __('Screenshot or log file', 'formorbit'), array('extensions' => 'png,jpg,jpeg,gif,pdf,txt,log', 'max_size' => 10)),
                ))),
                'settings' => array('style_preset' => 'corporate', 'accent_color' => '#1d4ed8', 'submit_label' => __('Submit ticket', 'formorbit'), 'success_message' => __('Your ticket is in our queue. You will receive a confirmation email with your ticket number shortly.', 'formorbit')),
            ),
            'callback-request' => array(
                'name' => __('Callback Request', 'formorbit'), 'category' => 'contact', 'icon' => 'dashicons-phone',
                'description' => __('A short form that books a phone call in the visitor’s preferred time window.', 'formorbit'),
                'pages' => array($p('callback', __('Request a call back', 'formorbit'), array(
                    $f('name', 'name', __('Name', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('phone', 'phone', __('Phone number', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('window', 'radio', __('Best time to call', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Morning, 9–12', 'formorbit'), __('Afternoon, 12–5', 'formorbit'), __('Evening, 5–7', 'formorbit')))),
                    $f('topic', 'textarea', __('What would you like to discuss?', 'formorbit'), array('rows' => 3)),
                ))),
                'settings' => array('style_preset' => 'rounded', 'accent_color' => '#0f766e', 'submit_label' => __('Call me back', 'formorbit'), 'success_message' => __('Got it. We will call you in the time window you chose.', 'formorbit')),
            ),

            /* Leads & quotes --------------------------------------------------- */
            'project-quote' => array(
                'name' => __('Project Quote Request', 'formorbit'), 'category' => 'leads', 'icon' => 'dashicons-money-alt',
                'description' => __('Two steps: scope the project first, then collect contact details once the visitor is invested.', 'formorbit'),
                'pages' => array(
                    $p('scope', __('Your project', 'formorbit'), array(
                        $f('services', 'checkbox', __('Which services do you need?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Website design', 'formorbit'), __('Web development', 'formorbit'), __('Branding', 'formorbit'), __('SEO and content', 'formorbit'), __('Ongoing maintenance', 'formorbit'), __('Not sure yet', 'formorbit')))),
                        $f('budget', 'radio', __('Estimated budget', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Under $5,000', 'formorbit'), __('$5,000 – $15,000', 'formorbit'), __('$15,000 – $40,000', 'formorbit'), __('$40,000+', 'formorbit')))),
                        $f('timeline', 'select', __('Ideal launch', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('As soon as possible', 'formorbit'), __('Within 1–2 months', 'formorbit'), __('Within 3–6 months', 'formorbit'), __('Flexible', 'formorbit')))),
                        $f('website', 'url', __('Current website', 'formorbit'), array('width' => '50', 'placeholder' => 'https://')),
                        $f('details', 'textarea', __('Project goals', 'formorbit'), array('required' => true, 'rows' => 5, 'placeholder' => __('What should this project achieve? Who is it for?', 'formorbit'))),
                    )),
                    $p('contact', __('About you', 'formorbit'), array(
                        $f('name', 'name', __('Your name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Work email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('company', 'text', __('Company', 'formorbit'), array('width' => '50')),
                        $f('source', 'select', __('How did you hear about us?', 'formorbit'), array('options' => array(__('Search engine', 'formorbit'), __('Referral', 'formorbit'), __('Social media', 'formorbit'), __('Event or talk', 'formorbit'), __('Other', 'formorbit')))),
                    )),
                ),
                'settings' => array('style_preset' => 'elegant', 'accent_color' => '#5b3df5', 'submit_label' => __('Request my quote', 'formorbit'), 'success_message' => __('Thank you. We will review your brief and send a tailored proposal within two business days.', 'formorbit')),
            ),
            'sales-discovery' => array(
                'name' => __('Sales Discovery', 'formorbit'), 'category' => 'leads', 'icon' => 'dashicons-chart-line',
                'description' => __('Qualify B2B leads by size, budget and buying authority, with a follow-up question when the visitor is not the decision maker.', 'formorbit'),
                'pages' => array($p('discovery', __('Tell us about your team', 'formorbit'), array(
                    $f('name', 'name', __('Full name', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('email', 'email', __('Business email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('company', 'text', __('Company', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('size', 'select', __('Company size', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array('1–10', '11–50', '51–200', '201–1,000', '1,000+'))),
                    $f('challenges', 'checkbox', __('Biggest challenges right now', 'formorbit'), array('columns' => 2, 'options' => array(__('Generating leads', 'formorbit'), __('Converting trials', 'formorbit'), __('Reporting', 'formorbit'), __('Team onboarding', 'formorbit')))),
                    $f('budget', 'select', __('Annual budget for a solution', 'formorbit'), array('width' => '50', 'options' => array(__('Not decided', 'formorbit'), __('Under $10k', 'formorbit'), '$10k – $50k', '$50k+'))),
                    $f('timeline', 'select', __('Buying timeline', 'formorbit'), array('width' => '50', 'options' => array(__('This quarter', 'formorbit'), __('Next quarter', 'formorbit'), __('Later this year', 'formorbit'), __('Just researching', 'formorbit')))),
                    $f('decision', 'radio', __('Are you the decision maker?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => $yes_no)),
                    $f('stakeholders', 'text', __('Who else is involved in the decision?', 'formorbit'), array('placeholder' => __('Name and role', 'formorbit'), 'show_if' => array('decision', 'equals', __('No', 'formorbit')))),
                ))),
                'settings' => array('style_preset' => 'corporate', 'accent_color' => '#0f172a', 'submit_label' => __('Book a discovery call', 'formorbit'), 'success_message' => __('Thanks. An account executive will be in touch within one business day.', 'formorbit')),
            ),
            'consultation' => array(
                'name' => __('Free Consultation', 'formorbit'), 'category' => 'leads', 'icon' => 'dashicons-format-chat',
                'description' => __('A friendly lead form for agencies, coaches and service businesses.', 'formorbit'),
                'pages' => array($p('consult', __('Book your free consultation', 'formorbit'), array(
                    $f('intro', 'html', __('Introduction', 'formorbit'), array('html' => '<p>' . esc_html__('A 30-minute call to understand your goals and outline next steps. No obligation.', 'formorbit') . '</p>')),
                    $f('name', 'name', __('Name', 'formorbit'), array('required' => true)),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50')),
                    $f('service', 'select', __('Area of interest', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('Strategy', 'formorbit'), __('Marketing', 'formorbit'), __('Operations', 'formorbit'), __('Finance', 'formorbit')))),
                    $f('date', 'date', __('Preferred date', 'formorbit'), array('width' => '50', 'date_rule' => 'future')),
                    $f('goals', 'textarea', __('What would make this call worthwhile?', 'formorbit'), array('rows' => 4)),
                ))),
                'settings' => array('style_preset' => 'pastel', 'accent_color' => '#be185d', 'submit_label' => __('Book my call', 'formorbit'), 'success_message' => __('Thanks! Check your inbox for a calendar invitation.', 'formorbit')),
            ),
            'real-estate' => array(
                'name' => __('Real Estate Inquiry', 'formorbit'), 'category' => 'leads', 'icon' => 'dashicons-building',
                'description' => __('Buyers and sellers each see only the questions that apply to them.', 'formorbit'),
                'pages' => array($p('property', __('How can we help?', 'formorbit'), array(
                    $f('intent', 'radio', __('I am looking to', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Buy', 'formorbit'), __('Sell', 'formorbit'), __('Rent', 'formorbit')))),
                    $f('budget', 'select', __('Budget', 'formorbit'), array('width' => '50', 'options' => array(__('Under $300k', 'formorbit'), '$300k – $600k', '$600k – $1M', '$1M+'), 'show_if' => array(array('intent', 'equals', __('Buy', 'formorbit')), array('intent', 'equals', __('Rent', 'formorbit'))), 'match' => 'any')),
                    $f('bedrooms', 'select', __('Bedrooms', 'formorbit'), array('width' => '50', 'options' => array('1', '2', '3', '4', '5+'), 'show_if' => array(array('intent', 'equals', __('Buy', 'formorbit')), array('intent', 'equals', __('Rent', 'formorbit'))), 'match' => 'any')),
                    $f('areas', 'text', __('Preferred neighbourhoods', 'formorbit'), array('show_if' => array(array('intent', 'equals', __('Buy', 'formorbit')), array('intent', 'equals', __('Rent', 'formorbit'))), 'match' => 'any')),
                    $f('address', 'address', __('Property address', 'formorbit'), array('show_if' => array('intent', 'equals', __('Sell', 'formorbit')))),
                    $f('valuation', 'radio', __('Would you like a free valuation?', 'formorbit'), array('columns' => 2, 'options' => $yes_no, 'show_if' => array('intent', 'equals', __('Sell', 'formorbit')))),
                    $f('name', 'name', __('Your name', 'formorbit'), array('required' => true)),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('phone', 'phone', __('Phone', 'formorbit'), array('required' => true, 'width' => '50')),
                ))),
                'settings' => array('style_preset' => 'luxury', 'accent_color' => '#b45309', 'submit_label' => __('Contact an agent', 'formorbit'), 'success_message' => __('Thank you. A local agent will contact you today.', 'formorbit')),
            ),

            /* Bookings ----------------------------------------------------------- */
            'appointment' => array(
                'name' => __('Appointment Booking', 'formorbit'), 'category' => 'booking', 'icon' => 'dashicons-calendar-alt',
                'description' => __('Service, date and time first, then contact details on a second step.', 'formorbit'),
                'pages' => array(
                    $p('when', __('Choose a time', 'formorbit'), array(
                        $f('service', 'radio', __('Appointment type', 'formorbit'), array('required' => true, 'options' => array(__('Initial consultation · 30 min', 'formorbit'), __('Follow-up visit · 20 min', 'formorbit'), __('Extended session · 60 min', 'formorbit')))),
                        $f('date', 'date', __('Date', 'formorbit'), array('required' => true, 'width' => '50', 'date_rule' => 'future')),
                        $f('time', 'time', __('Preferred time', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('location', 'radio', __('Where?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('In person', 'formorbit'), __('Video call', 'formorbit')))),
                    )),
                    $p('who', __('Your details', 'formorbit'), array(
                        $f('name', 'name', __('Full name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Mobile', 'formorbit'), array('required' => true, 'width' => '50', 'help' => __('Used for a reminder text the day before.', 'formorbit'))),
                        $f('notes', 'textarea', __('Anything we should know beforehand?', 'formorbit'), array('rows' => 3)),
                    )),
                ),
                'settings' => array('style_preset' => 'modern', 'accent_color' => '#0369a1', 'submit_label' => __('Confirm booking', 'formorbit'), 'success_message' => __('You are booked. A confirmation with the details is on its way to your inbox.', 'formorbit')),
            ),
            'home-service' => array(
                'name' => __('Home Service Booking', 'formorbit'), 'category' => 'booking', 'icon' => 'dashicons-admin-home',
                'description' => __('For cleaners, technicians and trades: services, address, access notes and an arrival window.', 'formorbit'),
                'pages' => array($p('service', __('Book a visit', 'formorbit'), array(
                    $f('services', 'checkbox', __('Services', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Standard cleaning', 'formorbit'), __('Deep cleaning', 'formorbit'), __('Window cleaning', 'formorbit'), __('Carpet cleaning', 'formorbit'), __('Move-out clean', 'formorbit'), __('Oven and fridge', 'formorbit')))),
                    $f('property', 'select', __('Property type', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('Apartment', 'formorbit'), __('House', 'formorbit'), __('Office', 'formorbit')))),
                    $f('size', 'select', __('Size', 'formorbit'), array('width' => '50', 'options' => array(__('Studio / 1 bedroom', 'formorbit'), __('2–3 bedrooms', 'formorbit'), __('4+ bedrooms', 'formorbit')))),
                    $f('address', 'address', __('Service address', 'formorbit'), array('required' => true)),
                    $f('date', 'date', __('Preferred date', 'formorbit'), array('required' => true, 'width' => '50', 'date_rule' => 'future')),
                    $f('window', 'select', __('Arrival window', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array('8:00 – 10:00', '10:00 – 12:00', '13:00 – 15:00', '15:00 – 17:00'))),
                    $f('access', 'textarea', __('Access instructions', 'formorbit'), array('rows' => 3, 'placeholder' => __('Gate code, parking, pets…', 'formorbit'))),
                    $f('name', 'name', __('Name', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('phone', 'phone', __('Phone', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true)),
                ))),
                'settings' => array('style_preset' => 'rounded', 'accent_color' => '#047857', 'submit_label' => __('Request booking', 'formorbit'), 'success_message' => __('Thanks! We will confirm your arrival window by text within the hour.', 'formorbit')),
            ),
            'restaurant-reservation' => array(
                'name' => __('Table Reservation', 'formorbit'), 'category' => 'booking', 'icon' => 'dashicons-food',
                'description' => __('Date, time and party size on one row, with seating, occasion and dietary notes.', 'formorbit'),
                'pages' => array($p('reserve', __('Reserve a table', 'formorbit'), array(
                    $f('date', 'date', __('Date', 'formorbit'), array('required' => true, 'width' => '33', 'date_rule' => 'future')),
                    $f('time', 'time', __('Time', 'formorbit'), array('required' => true, 'width' => '33')),
                    $f('guests', 'number', __('Guests', 'formorbit'), array('required' => true, 'width' => '33', 'min' => 1, 'max' => 20, 'placeholder' => '2')),
                    $f('seating', 'radio', __('Seating preference', 'formorbit'), array('columns' => 3, 'options' => array(__('Dining room', 'formorbit'), __('Terrace', 'formorbit'), __('Bar', 'formorbit')))),
                    $f('occasion', 'select', __('Occasion', 'formorbit'), array('width' => '50', 'options' => array(__('None', 'formorbit'), __('Birthday', 'formorbit'), __('Anniversary', 'formorbit'), __('Business meal', 'formorbit')))),
                    $f('phone', 'phone', __('Phone', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('name', 'name', __('Name', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('dietary', 'textarea', __('Allergies or dietary requirements', 'formorbit'), array('rows' => 2)),
                ))),
                'settings' => array('style_preset' => 'editorial', 'accent_color' => '#9f1239', 'submit_label' => __('Reserve', 'formorbit'), 'success_message' => __('Your table request is received. We will text you to confirm.', 'formorbit')),
            ),

            /* Hiring & HR --------------------------------------------------------- */
            'job-application' => array(
                'name' => __('Job Application', 'formorbit'), 'category' => 'hr', 'icon' => 'dashicons-businessperson',
                'description' => __('Three steps covering the candidate, their experience, and documents with consent.', 'formorbit'),
                'pages' => array(
                    $p('candidate', __('About you', 'formorbit'), array(
                        $f('position', 'select', __('Position', 'formorbit'), array('required' => true, 'options' => array(__('Senior Frontend Engineer', 'formorbit'), __('Product Designer', 'formorbit'), __('Customer Success Manager', 'formorbit'), __('Marketing Lead', 'formorbit')))),
                        $f('name', 'name', __('Full name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Phone', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('location', 'text', __('City and country', 'formorbit'), array('width' => '50')),
                        $f('linkedin', 'url', __('LinkedIn profile', 'formorbit'), array('width' => '50', 'placeholder' => 'https://linkedin.com/in/')),
                    )),
                    $p('experience', __('Experience', 'formorbit'), array(
                        $f('years', 'select', __('Years of relevant experience', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array('0–2', '3–5', '6–9', '10+'))),
                        $f('start', 'date', __('Earliest start date', 'formorbit'), array('width' => '50', 'date_rule' => 'future')),
                        $f('authorized', 'radio', __('Are you authorized to work in this country?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => $yes_no)),
                        $f('sponsorship', 'radio', __('Will you require visa sponsorship?', 'formorbit'), array('columns' => 2, 'options' => $yes_no, 'show_if' => array('authorized', 'equals', __('No', 'formorbit')))),
                        $f('highlight', 'textarea', __('Tell us about a project you are proud of', 'formorbit'), array('rows' => 5)),
                    )),
                    $p('documents', __('Documents', 'formorbit'), array(
                        $f('resume', 'file', __('Résumé / CV', 'formorbit'), array('required' => true, 'extensions' => 'pdf,doc,docx', 'help' => __('PDF or Word, up to 5 MB.', 'formorbit'))),
                        $f('portfolio', 'url', __('Portfolio or GitHub', 'formorbit'), array('placeholder' => 'https://')),
                        $f('cover', 'textarea', __('Cover letter', 'formorbit'), array('rows' => 5, 'help' => __('Optional.', 'formorbit'))),
                        $f('consent', 'consent', __('Data consent', 'formorbit'), array('required' => true, 'consent' => __('I consent to my application data being stored for 12 months for recruitment purposes.', 'formorbit'))),
                    )),
                ),
                'settings' => array('style_preset' => 'modern', 'accent_color' => '#4338ca', 'submit_label' => __('Submit application', 'formorbit'), 'success_message' => __('Thank you for applying. Our hiring team reviews every application and will reply within two weeks.', 'formorbit')),
            ),
            'employee-onboarding' => array(
                'name' => __('New Hire Onboarding', 'formorbit'), 'category' => 'hr', 'icon' => 'dashicons-id',
                'description' => __('Personal details, emergency contact, equipment preferences and a signed policy acknowledgement.', 'formorbit'),
                'pages' => array(
                    $p('personal', __('Personal details', 'formorbit'), array(
                        $f('name', 'name', __('Legal name', 'formorbit'), array('required' => true, 'name_format' => 'first_middle_last')),
                        $f('preferred', 'text', __('Preferred name', 'formorbit'), array('width' => '50')),
                        $f('pronouns', 'text', __('Pronouns', 'formorbit'), array('width' => '50')),
                        $f('birthday', 'date', __('Date of birth', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Personal phone', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('address', 'address', __('Home address', 'formorbit'), array('required' => true)),
                    )),
                    $p('emergency', __('Emergency contact', 'formorbit'), array(
                        $f('ec_name', 'text', __('Contact name', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('ec_relation', 'text', __('Relationship', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('ec_phone', 'phone', __('Contact phone', 'formorbit'), array('required' => true)),
                    )),
                    $p('setup', __('Equipment & policies', 'formorbit'), array(
                        $f('laptop', 'radio', __('Laptop preference', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array('macOS', 'Windows'))),
                        $f('shirt', 'select', __('T-shirt size', 'formorbit'), array('width' => '50', 'options' => array('XS', 'S', 'M', 'L', 'XL', 'XXL'))),
                        $f('dietary', 'text', __('Dietary needs for team events', 'formorbit'), array('width' => '50')),
                        $f('policies', 'consent', __('Handbook', 'formorbit'), array('required' => true, 'consent' => __('I have read the employee handbook and code of conduct.', 'formorbit'))),
                        $f('signature', 'signature', __('Signature', 'formorbit'), array('required' => true, 'signature_mode' => 'both')),
                    )),
                ),
                'settings' => array('style_preset' => 'corporate', 'accent_color' => '#0f766e', 'submit_label' => __('Complete onboarding', 'formorbit'), 'success_message' => __('Welcome aboard! People Operations will send your first-day schedule shortly.', 'formorbit')),
            ),
            'time-off' => array(
                'name' => __('Time-Off Request', 'formorbit'), 'category' => 'hr', 'icon' => 'dashicons-palmtree',
                'description' => __('Leave type, dates, coverage and an optional note for the manager.', 'formorbit'),
                'pages' => array($p('leave', __('Request time off', 'formorbit'), array(
                    $f('name', 'name', __('Employee', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('department', 'select', __('Department', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('Engineering', 'formorbit'), __('Sales', 'formorbit'), __('Marketing', 'formorbit'), __('Operations', 'formorbit'), __('Finance', 'formorbit')))),
                    $f('type', 'radio', __('Type of leave', 'formorbit'), array('required' => true, 'columns' => 4, 'options' => array(__('Vacation', 'formorbit'), __('Sick', 'formorbit'), __('Personal', 'formorbit'), __('Parental', 'formorbit')))),
                    $f('from', 'date', __('First day off', 'formorbit'), array('required' => true, 'width' => '50', 'date_rule' => 'future')),
                    $f('to', 'date', __('Last day off', 'formorbit'), array('required' => true, 'width' => '50', 'date_rule' => 'future')),
                    $f('coverage', 'text', __('Who will cover your work?', 'formorbit')),
                    $f('manager', 'email', __('Manager’s email', 'formorbit'), array('required' => true)),
                    $f('note', 'textarea', __('Note for your manager', 'formorbit'), array('rows' => 3)),
                ))),
                'settings' => array('style_preset' => 'minimal', 'accent_color' => '#0891b2', 'submit_label' => __('Send request', 'formorbit'), 'success_message' => __('Your request has been sent to your manager for approval.', 'formorbit')),
            ),

            /* Client onboarding --------------------------------------------------- */
            'client-onboarding' => array(
                'name' => __('Client Onboarding', 'formorbit'), 'category' => 'clients', 'icon' => 'dashicons-clipboard',
                'description' => __('Business profile, goals, brand assets and billing contact for new agency clients.', 'formorbit'),
                'pages' => array(
                    $p('business', __('Business profile', 'formorbit'), array(
                        $f('company', 'text', __('Company name', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('website', 'url', __('Website', 'formorbit'), array('width' => '50', 'placeholder' => 'https://')),
                        $f('industry', 'select', __('Industry', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('Software', 'formorbit'), __('Retail and ecommerce', 'formorbit'), __('Healthcare', 'formorbit'), __('Professional services', 'formorbit'), __('Hospitality', 'formorbit'), __('Non-profit', 'formorbit'), __('Other', 'formorbit')))),
                        $f('team', 'select', __('Team size', 'formorbit'), array('width' => '50', 'options' => array('1–5', '6–25', '26–100', '100+'))),
                        $f('contact', 'name', __('Main point of contact', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50')),
                    )),
                    $p('goals', __('Goals', 'formorbit'), array(
                        $f('goals', 'checkbox', __('Top priorities for the next 90 days', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('More qualified leads', 'formorbit'), __('Higher conversion rate', 'formorbit'), __('Brand awareness', 'formorbit'), __('Customer retention', 'formorbit'), __('Launch a new offer', 'formorbit'), __('Better reporting', 'formorbit')))),
                        $f('success', 'textarea', __('What does success look like in six months?', 'formorbit'), array('rows' => 4)),
                        $f('competitors', 'textarea', __('Main competitors', 'formorbit'), array('rows' => 2)),
                    )),
                    $p('assets', __('Assets & billing', 'formorbit'), array(
                        $f('logo', 'file', __('Logo files', 'formorbit'), array('extensions' => 'png,svg,pdf,ai,eps,zip', 'max_size' => 20)),
                        $f('brand', 'file', __('Brand guidelines', 'formorbit'), array('extensions' => 'pdf,zip', 'max_size' => 20)),
                        $f('tools', 'checkbox', __('Tools you already use', 'formorbit'), array('columns' => 3, 'options' => array('Google Analytics', 'HubSpot', 'Mailchimp', 'Shopify', 'Slack', 'Notion'))),
                        $f('billing', 'email', __('Billing email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('po', 'text', __('PO number', 'formorbit'), array('width' => '50', 'help' => __('If your finance team requires one.', 'formorbit'))),
                    )),
                ),
                'settings' => array('style_preset' => 'elegant', 'accent_color' => '#7c3aed', 'submit_label' => __('Finish onboarding', 'formorbit'), 'success_message' => __('Thank you! Your account manager will schedule the kickoff call this week.', 'formorbit')),
            ),
            'creative-brief' => array(
                'name' => __('Creative Brief', 'formorbit'), 'category' => 'clients', 'icon' => 'dashicons-art',
                'description' => __('Deliverables, audience, tone, references and deadline for design and content projects.', 'formorbit'),
                'pages' => array($p('brief', __('Creative brief', 'formorbit'), array(
                    $f('project', 'text', __('Project name', 'formorbit'), array('required' => true)),
                    $f('deliverables', 'checkbox', __('Deliverables', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Logo', 'formorbit'), __('Landing page', 'formorbit'), __('Social graphics', 'formorbit'), __('Video', 'formorbit'), __('Copywriting', 'formorbit'), __('Print', 'formorbit')))),
                    $f('audience', 'textarea', __('Who is the audience?', 'formorbit'), array('required' => true, 'rows' => 3)),
                    $f('tone', 'radio', __('Tone of voice', 'formorbit'), array('columns' => 4, 'options' => array(__('Playful', 'formorbit'), __('Confident', 'formorbit'), __('Calm', 'formorbit'), __('Technical', 'formorbit')))),
                    $f('references', 'textarea', __('References you like', 'formorbit'), array('rows' => 2, 'placeholder' => __('Links to websites, ads or brands', 'formorbit'))),
                    $f('deadline', 'date', __('Deadline', 'formorbit'), array('required' => true, 'width' => '50', 'date_rule' => 'future')),
                    $f('budget', 'select', __('Budget', 'formorbit'), array('width' => '50', 'options' => array(__('Under $2k', 'formorbit'), '$2k – $8k', '$8k – $20k', '$20k+'))),
                    $f('files', 'file', __('Existing materials', 'formorbit'), array('extensions' => 'pdf,zip,png,jpg,jpeg,docx', 'max_size' => 20)),
                    $f('email', 'email', __('Your email', 'formorbit'), array('required' => true)),
                ))),
                'settings' => array('style_preset' => 'editorial', 'accent_color' => '#ea580c', 'submit_label' => __('Send brief', 'formorbit'), 'success_message' => __('Brief received. We will confirm scope and timing within 48 hours.', 'formorbit')),
            ),

            /* Events --------------------------------------------------------------- */
            'event-registration' => array(
                'name' => __('Conference Registration', 'formorbit'), 'category' => 'events', 'icon' => 'dashicons-tickets-alt',
                'description' => __('Attendee details, pass type, workshop picks and accessibility needs across two steps.', 'formorbit'),
                'pages' => array(
                    $p('attendee', __('Attendee', 'formorbit'), array(
                        $f('name', 'name', __('Name on badge', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('company', 'text', __('Company', 'formorbit'), array('width' => '50')),
                        $f('title', 'text', __('Job title', 'formorbit'), array('width' => '50')),
                        $f('country', 'text', __('Country', 'formorbit'), array('width' => '50')),
                    )),
                    $p('program', __('Program', 'formorbit'), array(
                        $f('pass', 'radio', __('Pass', 'formorbit'), array('required' => true, 'options' => array(__('Day one only', 'formorbit'), __('Day two only', 'formorbit'), __('Full conference', 'formorbit')))),
                        $f('workshops', 'checkbox', __('Workshops (limited seats)', 'formorbit'), array('columns' => 2, 'options' => array(__('Design systems at scale', 'formorbit'), __('Practical AI for teams', 'formorbit'), __('Accessible interfaces', 'formorbit'), __('Growth experiments', 'formorbit')))),
                        $f('diet', 'select', __('Meal preference', 'formorbit'), array('width' => '50', 'options' => array(__('No preference', 'formorbit'), __('Vegetarian', 'formorbit'), __('Vegan', 'formorbit'), __('Gluten free', 'formorbit'), __('Halal', 'formorbit'), __('Kosher', 'formorbit')))),
                        $f('access', 'textarea', __('Accessibility requirements', 'formorbit'), array('rows' => 2)),
                        $f('photo', 'consent', __('Photography', 'formorbit'), array('consent' => __('I am happy to appear in event photos.', 'formorbit'))),
                    )),
                ),
                'settings' => array('style_preset' => 'contrast', 'accent_color' => '#e11d48', 'submit_label' => __('Register', 'formorbit'), 'success_message' => __('You are registered! Your ticket and agenda are on their way.', 'formorbit')),
            ),
            'webinar' => array(
                'name' => __('Webinar Registration', 'formorbit'), 'category' => 'events', 'icon' => 'dashicons-video-alt2',
                'description' => __('Session choice and a question for the speaker, with marketing consent kept separate.', 'formorbit'),
                'pages' => array($p('webinar', __('Save your seat', 'formorbit'), array(
                    $f('name', 'name', __('Name', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('email', 'email', __('Work email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('company', 'text', __('Company', 'formorbit'), array('width' => '50')),
                    $f('role', 'select', __('Role', 'formorbit'), array('width' => '50', 'options' => array(__('Founder / executive', 'formorbit'), __('Manager', 'formorbit'), __('Individual contributor', 'formorbit'), __('Student', 'formorbit')))),
                    $f('session', 'radio', __('Session', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Tue · 10:00 ET', 'formorbit'), __('Thu · 15:00 CET', 'formorbit')))),
                    $f('question', 'textarea', __('A question for the speaker', 'formorbit'), array('rows' => 2)),
                    $f('updates', 'consent', __('Updates', 'formorbit'), array('consent' => __('Send me the recording and future event invitations.', 'formorbit'))),
                ))),
                'settings' => array('style_preset' => 'glass', 'accent_color' => '#2563eb', 'submit_label' => __('Save my seat', 'formorbit'), 'success_message' => __('You are in. The joining link will arrive by email.', 'formorbit')),
            ),
            'volunteer' => array(
                'name' => __('Volunteer Sign-up', 'formorbit'), 'category' => 'events', 'icon' => 'dashicons-groups',
                'description' => __('Interests, weekly availability, experience and a t-shirt size.', 'formorbit'),
                'pages' => array($p('volunteer', __('Volunteer with us', 'formorbit'), array(
                    $f('name', 'name', __('Name', 'formorbit'), array('required' => true)),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50')),
                    $f('areas', 'checkbox', __('Where would you like to help?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Event setup', 'formorbit'), __('Fundraising', 'formorbit'), __('Mentoring', 'formorbit'), __('Community outreach', 'formorbit')))),
                    $f('days', 'checkbox', __('Availability', 'formorbit'), array('columns' => 4, 'options' => array(__('Weekday mornings', 'formorbit'), __('Weekday evenings', 'formorbit'), __('Saturdays', 'formorbit'), __('Sundays', 'formorbit')))),
                    $f('experience', 'textarea', __('Relevant experience', 'formorbit'), array('rows' => 3)),
                    $f('shirt', 'select', __('T-shirt size', 'formorbit'), array('width' => '50', 'options' => array('S', 'M', 'L', 'XL', 'XXL'))),
                ))),
                'settings' => array('style_preset' => 'playful', 'accent_color' => '#16a34a', 'submit_label' => __('Count me in', 'formorbit'), 'success_message' => __('Thank you for volunteering! Our coordinator will be in touch about the next shift.', 'formorbit')),
            ),

            /* Surveys & feedback --------------------------------------------------- */
            'customer-satisfaction' => array(
                'name' => __('Customer Satisfaction', 'formorbit'), 'category' => 'feedback', 'icon' => 'dashicons-smiley',
                'description' => __('Rating and NPS, with a follow-up question shown only to unhappy customers.', 'formorbit'),
                'pages' => array($p('csat', __('How did we do?', 'formorbit'), array(
                    $f('overall', 'rating', __('Overall, how satisfied are you?', 'formorbit'), array('required' => true)),
                    $f('liked', 'checkbox', __('What went well?', 'formorbit'), array('columns' => 2, 'options' => array(__('Speed', 'formorbit'), __('Friendly staff', 'formorbit'), __('Product quality', 'formorbit'), __('Value for money', 'formorbit')))),
                    $f('nps', 'nps', __('How likely are you to recommend us to a friend?', 'formorbit'), array('required' => true)),
                    $f('fix', 'textarea', __('What is the one thing we should fix?', 'formorbit'), array('rows' => 3, 'show_if' => array('nps', 'less_than', '7'))),
                    $f('praise', 'textarea', __('Anything you would like to tell the team?', 'formorbit'), array('rows' => 3, 'show_if' => array('nps', 'greater_than', '8'))),
                    $f('contact', 'radio', __('May we contact you about your answers?', 'formorbit'), array('columns' => 2, 'options' => $yes_no)),
                    $f('email', 'email', __('Email', 'formorbit'), array('show_if' => array('contact', 'equals', __('Yes', 'formorbit')))),
                ))),
                'settings' => array('style_preset' => 'rounded', 'accent_color' => '#f59e0b', 'button_text_color' => '#1f2937', 'submit_label' => __('Send feedback', 'formorbit'), 'success_message' => __('Thank you. Every response is read by our customer team.', 'formorbit')),
            ),
            'product-feedback' => array(
                'name' => __('Product Feedback', 'formorbit'), 'category' => 'feedback', 'icon' => 'dashicons-lightbulb',
                'description' => __('Feature usage, ease of use, the next feature to build and a beta invitation.', 'formorbit'),
                'pages' => array($p('product', __('Help shape the product', 'formorbit'), array(
                    $f('features', 'checkbox', __('Which features do you use weekly?', 'formorbit'), array('columns' => 2, 'options' => array(__('Dashboard', 'formorbit'), __('Reports', 'formorbit'), __('Automations', 'formorbit'), __('Integrations', 'formorbit'), __('Mobile app', 'formorbit'), __('API', 'formorbit')))),
                    $f('ease', 'slider', __('How easy is it to get your work done? (0–10)', 'formorbit'), array('min' => 0, 'max' => 10, 'step' => 1)),
                    $f('missing', 'textarea', __('What is missing or frustrating?', 'formorbit'), array('rows' => 4)),
                    $f('request', 'text', __('If we built one thing next, what should it be?', 'formorbit')),
                    $f('beta', 'radio', __('Join the beta program?', 'formorbit'), array('columns' => 2, 'options' => $yes_no)),
                    $f('email', 'email', __('Email for beta invitations', 'formorbit'), array('required' => true, 'show_if' => array('beta', 'equals', __('Yes', 'formorbit')))),
                ))),
                'settings' => array('style_preset' => 'minimal', 'accent_color' => '#4f46e5', 'submit_label' => __('Submit feedback', 'formorbit'), 'success_message' => __('Thanks! Your feedback goes straight to the product team.', 'formorbit')),
            ),
            'event-feedback' => array(
                'name' => __('Event Feedback', 'formorbit'), 'category' => 'feedback', 'icon' => 'dashicons-star-filled',
                'description' => __('Short post-event survey: ratings, best session and would-you-return.', 'formorbit'),
                'pages' => array($p('event', __('Thanks for joining us', 'formorbit'), array(
                    $f('overall', 'rating', __('Rate the event overall', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('venue', 'rating', __('Venue and organisation', 'formorbit'), array('width' => '50')),
                    $f('best', 'select', __('Best session', 'formorbit'), array('options' => array(__('Opening keynote', 'formorbit'), __('Panel discussion', 'formorbit'), __('Hands-on workshop', 'formorbit'), __('Closing talk', 'formorbit')))),
                    $f('return', 'poll', __('Would you attend next year?', 'formorbit'), array('required' => true, 'options' => array(__('Definitely', 'formorbit'), __('Maybe', 'formorbit'), __('Unlikely', 'formorbit')))),
                    $f('comments', 'textarea', __('Comments', 'formorbit'), array('rows' => 3)),
                ))),
                'settings' => array('style_preset' => 'pastel', 'accent_color' => '#db2777', 'submit_label' => __('Send', 'formorbit'), 'success_message' => __('Thank you for your feedback. See you next time!', 'formorbit')),
            ),
            'employee-pulse' => array(
                'name' => __('Employee Pulse Survey', 'formorbit'), 'category' => 'feedback', 'icon' => 'dashicons-heart',
                'description' => __('Anonymous five-question engagement check with an open comment.', 'formorbit'),
                'pages' => array($p('pulse', __('Monthly pulse', 'formorbit'), array(
                    $f('note', 'html', __('Note', 'formorbit'), array('html' => '<p>' . esc_html__('This survey is anonymous. Do not include your name.', 'formorbit') . '</p>')),
                    $f('workload', 'poll', __('My workload is manageable', 'formorbit'), array('required' => true, 'columns' => 5, 'options' => array(__('Strongly disagree', 'formorbit'), __('Disagree', 'formorbit'), __('Neutral', 'formorbit'), __('Agree', 'formorbit'), __('Strongly agree', 'formorbit')))),
                    $f('growth', 'poll', __('I have opportunities to grow', 'formorbit'), array('required' => true, 'columns' => 5, 'options' => array(__('Strongly disagree', 'formorbit'), __('Disagree', 'formorbit'), __('Neutral', 'formorbit'), __('Agree', 'formorbit'), __('Strongly agree', 'formorbit')))),
                    $f('recognition', 'poll', __('I feel recognised for good work', 'formorbit'), array('required' => true, 'columns' => 5, 'options' => array(__('Strongly disagree', 'formorbit'), __('Disagree', 'formorbit'), __('Neutral', 'formorbit'), __('Agree', 'formorbit'), __('Strongly agree', 'formorbit')))),
                    $f('enps', 'nps', __('How likely are you to recommend working here?', 'formorbit'), array('required' => true)),
                    $f('change', 'textarea', __('One thing that would make your work better', 'formorbit'), array('rows' => 3)),
                ))),
                'settings' => array('style_preset' => 'spacious', 'accent_color' => '#0d9488', 'submit_label' => __('Submit anonymously', 'formorbit'), 'success_message' => __('Thank you. Results are shared with the team in aggregate only.', 'formorbit')),
            ),
            'knowledge-quiz' => array(
                'name' => __('Knowledge Quiz', 'formorbit'), 'category' => 'feedback', 'icon' => 'dashicons-welcome-learn-more',
                'description' => __('A scored quiz with correct answers set, ready to edit for training or lead magnets.', 'formorbit'),
                'pages' => array($p('quiz', __('Test your knowledge', 'formorbit'), array(
                    $f('q1', 'quiz', __('Which planet is known as the Red Planet?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Venus', 'formorbit'), __('Mars', 'formorbit'), __('Jupiter', 'formorbit'), __('Mercury', 'formorbit')), 'correct' => __('Mars', 'formorbit'))),
                    $f('q2', 'quiz', __('How many days are in a leap year?', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array('365', '366', '364'), 'correct' => '366')),
                    $f('q3', 'quiz', __('What is the largest ocean on Earth?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Atlantic', 'formorbit'), __('Indian', 'formorbit'), __('Pacific', 'formorbit'), __('Arctic', 'formorbit')), 'correct' => __('Pacific', 'formorbit'))),
                    $f('q4', 'quiz', __('Which gas do plants absorb from the air?', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Oxygen', 'formorbit'), __('Carbon dioxide', 'formorbit'), __('Nitrogen', 'formorbit')), 'correct' => __('Carbon dioxide', 'formorbit'))),
                    $f('email', 'email', __('Email me my score', 'formorbit')),
                ))),
                'settings' => array('style_preset' => 'playful', 'accent_color' => '#7c3aed', 'submit_label' => __('See my score', 'formorbit'), 'success_message' => __('Thanks for taking the quiz!', 'formorbit')),
            ),

            /* Orders & donations (payments are collected with Pro) ---------------- */
            'product-order' => array(
                'name' => __('Product Order', 'formorbit'), 'category' => 'commerce', 'icon' => 'dashicons-cart',
                'description' => __('Product, size, quantity, shipping and a live total, followed by delivery details.', 'formorbit'),
                'pages' => array(
                    $p('order', __('Your order', 'formorbit'), array(
                        $f('product', 'product', __('Choose a product', 'formorbit'), array('required' => true, 'options' => array(__('Linen tote bag|24.00', 'formorbit'), __('Ceramic mug set|38.00', 'formorbit'), __('Recycled notebook|16.00', 'formorbit')), 'currency_code' => 'USD')),
                        $f('variant', 'product_option', __('Colour', 'formorbit'), array('width' => '50', 'options' => array(__('Natural|0', 'formorbit'), __('Charcoal|0', 'formorbit'), __('Forest green|2', 'formorbit')), 'currency_code' => 'USD')),
                        $f('quantity', 'quantity', __('Quantity', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 1, 'max' => 20)),
                        $f('shipping', 'shipping', __('Delivery', 'formorbit'), array('required' => true, 'options' => array(__('Standard, 3–5 days|5.00', 'formorbit'), __('Express, next day|14.00', 'formorbit'), __('Collect in store|0', 'formorbit')), 'currency_code' => 'USD')),
                        $f('total', 'total', __('Order total', 'formorbit'), array('currency_code' => 'USD')),
                    )),
                    $p('delivery', __('Delivery details', 'formorbit'), array(
                        $f('name', 'name', __('Full name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email for the receipt', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50')),
                        $f('address', 'address', __('Shipping address', 'formorbit'), array('required' => true, 'show_if' => array('shipping', 'not_contains', __('Collect in store', 'formorbit')))),
                        $f('gift', 'textarea', __('Gift message', 'formorbit'), array('rows' => 2)),
                    )),
                ),
                'settings' => array('style_preset' => 'modern', 'accent_color' => '#111827', 'submit_label' => __('Place order', 'formorbit'), 'success_message' => __('Thank you for your order! A receipt is on its way to your inbox.', 'formorbit')),
            ),
            'donation' => array(
                'name' => __('Donation', 'formorbit'), 'category' => 'commerce', 'icon' => 'dashicons-heart',
                'description' => __('One-time or monthly gifts, an optional dedication, and Gift Aid style consent.', 'formorbit'),
                'pages' => array($p('donate', __('Make a donation', 'formorbit'), array(
                    $f('frequency', 'radio', __('Frequency', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('One-time', 'formorbit'), __('Monthly', 'formorbit')))),
                    $f('amount', 'donation', __('Amount', 'formorbit'), array('required' => true, 'suggested' => array(25, 50, 100, 250), 'currency_symbol' => '$', 'min' => 5, 'max' => 10000, 'step' => 1, 'currency_code' => 'USD', 'help' => __('$50 provides a week of meals for a family.', 'formorbit'))),
                    $f('dedicate', 'checkbox', __('Dedication', 'formorbit'), array('options' => array(__('Make this gift in honour or memory of someone', 'formorbit')))),
                    $f('honoree', 'text', __('Name of the person', 'formorbit'), array('show_if' => array('dedicate', 'not_empty', ''))),
                    $f('name', 'name', __('Your name', 'formorbit'), array('required' => true)),
                    $f('email', 'email', __('Email for your receipt', 'formorbit'), array('required' => true)),
                    $f('anonymous', 'consent', __('Recognition', 'formorbit'), array('consent' => __('Keep my donation anonymous on public supporter lists.', 'formorbit'))),
                    $f('total', 'total', __('Your gift', 'formorbit'), array('currency_code' => 'USD')),
                ))),
                'settings' => array('style_preset' => 'earthy', 'accent_color' => '#15803d', 'submit_label' => __('Donate now', 'formorbit'), 'success_message' => __('Thank you for your generosity. Your receipt has been emailed.', 'formorbit')),
            ),
            'event-tickets' => array(
                'name' => __('Event Tickets', 'formorbit'), 'category' => 'commerce', 'icon' => 'dashicons-tickets',
                'description' => __('Ticket tiers with quantities and a running total, plus attendee details.', 'formorbit'),
                'pages' => array($p('tickets', __('Get your tickets', 'formorbit'), array(
                    $f('ticket', 'product', __('Ticket type', 'formorbit'), array('required' => true, 'options' => array(__('General admission|35.00', 'formorbit'), __('VIP with backstage tour|95.00', 'formorbit'), __('Student (ID required)|18.00', 'formorbit')), 'currency_code' => 'USD')),
                    $f('quantity', 'quantity', __('Number of tickets', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 1, 'max' => 10)),
                    $f('total', 'total', __('Total', 'formorbit'), array('width' => '50', 'currency_code' => 'USD')),
                    $f('name', 'name', __('Lead attendee', 'formorbit'), array('required' => true)),
                    $f('email', 'email', __('Email for e-tickets', 'formorbit'), array('required' => true)),
                    $f('terms', 'consent', __('Terms', 'formorbit'), array('required' => true, 'consent' => __('I accept the ticket terms. Tickets are non-refundable but transferable.', 'formorbit'))),
                ))),
                'settings' => array('style_preset' => 'contrast', 'accent_color' => '#dc2626', 'submit_label' => __('Buy tickets', 'formorbit'), 'success_message' => __('Your tickets are confirmed and on their way by email.', 'formorbit')),
            ),
            'paid-session' => array(
                'name' => __('Paid Consultation', 'formorbit'), 'category' => 'commerce', 'icon' => 'dashicons-clock',
                'description' => __('Pick a paid session length and time slot; payment is taken at booking.', 'formorbit'),
                'pages' => array(
                    $p('session', __('Choose your session', 'formorbit'), array(
                        $f('session', 'product', __('Session', 'formorbit'), array('required' => true, 'options' => array(__('Strategy call · 45 min|120.00', 'formorbit'), __('Deep-dive workshop · 2 h|380.00', 'formorbit')), 'currency_code' => 'USD')),
                        $f('date', 'date', __('Date', 'formorbit'), array('required' => true, 'width' => '50', 'date_rule' => 'future')),
                        $f('time', 'time', __('Start time', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('total', 'total', __('Due today', 'formorbit'), array('currency_code' => 'USD')),
                    )),
                    $p('details', __('Your details', 'formorbit'), array(
                        $f('name', 'name', __('Name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('company', 'text', __('Company', 'formorbit'), array('width' => '50')),
                        $f('agenda', 'textarea', __('What should we cover?', 'formorbit'), array('rows' => 4)),
                    )),
                ),
                'settings' => array('style_preset' => 'luxury', 'accent_color' => '#1e3a8a', 'submit_label' => __('Book and pay', 'formorbit'), 'success_message' => __('Payment received. Your calendar invitation is on its way.', 'formorbit')),
            ),

            /* Membership & courses -------------------------------------------------- */
            'membership' => array(
                'name' => __('Membership Application', 'formorbit'), 'category' => 'membership', 'icon' => 'dashicons-awards',
                'description' => __('Membership tier, profile, interests and a signed code of conduct.', 'formorbit'),
                'pages' => array(
                    $p('tier', __('Membership', 'formorbit'), array(
                        $f('tier', 'radio', __('Membership tier', 'formorbit'), array('required' => true, 'options' => array(__('Community · free', 'formorbit'), __('Professional · $15 / month', 'formorbit'), __('Patron · $40 / month', 'formorbit')))),
                        $f('student', 'radio', __('Are you a full-time student?', 'formorbit'), array('columns' => 2, 'options' => $yes_no)),
                        $f('student_id', 'file', __('Proof of enrolment', 'formorbit'), array('extensions' => 'pdf,jpg,jpeg,png', 'show_if' => array('student', 'equals', __('Yes', 'formorbit')))),
                    )),
                    $p('profile', __('Profile', 'formorbit'), array(
                        $f('name', 'name', __('Name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('city', 'text', __('City', 'formorbit'), array('width' => '50')),
                        $f('interests', 'checkbox', __('Interests', 'formorbit'), array('columns' => 3, 'options' => array(__('Meetups', 'formorbit'), __('Mentoring', 'formorbit'), __('Job board', 'formorbit'), __('Workshops', 'formorbit'), __('Volunteering', 'formorbit'), __('Newsletter', 'formorbit')))),
                        $f('conduct', 'consent', __('Code of conduct', 'formorbit'), array('required' => true, 'consent' => __('I agree to follow the community code of conduct.', 'formorbit'))),
                        $f('signature', 'signature', __('Signature', 'formorbit'), array('signature_mode' => 'type')),
                    )),
                ),
                'settings' => array('style_preset' => 'elegant', 'accent_color' => '#9333ea', 'submit_label' => __('Apply for membership', 'formorbit'), 'success_message' => __('Application received. Our membership team will confirm within three days.', 'formorbit')),
            ),
            'course-enrollment' => array(
                'name' => __('Course Enrollment', 'formorbit'), 'category' => 'membership', 'icon' => 'dashicons-book',
                'description' => __('Course and schedule selection, student details and a guardian section for under-18s.', 'formorbit'),
                'pages' => array(
                    $p('course', __('Course', 'formorbit'), array(
                        $f('course', 'select', __('Course', 'formorbit'), array('required' => true, 'options' => array(__('Intro to Product Design · 8 weeks', 'formorbit'), __('Data Analysis with Python · 10 weeks', 'formorbit'), __('Digital Marketing Fundamentals · 6 weeks', 'formorbit')))),
                        $f('schedule', 'radio', __('Schedule', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Weekday evenings', 'formorbit'), __('Saturdays', 'formorbit'), __('Self-paced online', 'formorbit')))),
                        $f('level', 'radio', __('Experience level', 'formorbit'), array('columns' => 3, 'options' => array(__('Beginner', 'formorbit'), __('Some experience', 'formorbit'), __('Advanced', 'formorbit')))),
                    )),
                    $p('student', __('Student', 'formorbit'), array(
                        $f('name', 'name', __('Student name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50')),
                        $f('minor', 'radio', __('Is the student under 18?', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => $yes_no)),
                        $f('guardian', 'text', __('Parent or guardian name', 'formorbit'), array('required' => true, 'width' => '50', 'show_if' => array('minor', 'equals', __('Yes', 'formorbit')))),
                        $f('guardian_phone', 'phone', __('Guardian phone', 'formorbit'), array('required' => true, 'width' => '50', 'show_if' => array('minor', 'equals', __('Yes', 'formorbit')))),
                        $f('goals', 'textarea', __('What do you hope to learn?', 'formorbit'), array('rows' => 3)),
                    )),
                ),
                'settings' => array('style_preset' => 'modern', 'accent_color' => '#0284c7', 'submit_label' => __('Enroll', 'formorbit'), 'success_message' => __('You are enrolled! Course materials will be emailed a week before the start date.', 'formorbit')),
            ),
            'newsletter' => array(
                'name' => __('Newsletter Sign-up', 'formorbit'), 'category' => 'membership', 'icon' => 'dashicons-megaphone',
                'description' => __('Compact subscribe form with topic preferences and explicit consent.', 'formorbit'),
                'pages' => array($p('subscribe', __('Get the newsletter', 'formorbit'), array(
                    $f('first', 'text', __('First name', 'formorbit'), array('width' => '50')),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('topics', 'checkbox', __('Topics', 'formorbit'), array('columns' => 3, 'options' => array(__('Product news', 'formorbit'), __('Guides', 'formorbit'), __('Events', 'formorbit')))),
                    $f('consent', 'consent', __('Consent', 'formorbit'), array('required' => true, 'consent' => __('Send me emails. I can unsubscribe at any time.', 'formorbit'))),
                ))),
                'settings' => array('style_preset' => 'compact', 'accent_color' => '#111827', 'submit_label' => __('Subscribe', 'formorbit'), 'success_message' => __('Almost done: please confirm your subscription from the email we just sent.', 'formorbit')),
            ),

            /* Applications --------------------------------------------------------- */
            'rental-application' => array(
                'name' => __('Rental Application', 'formorbit'), 'category' => 'applications', 'icon' => 'dashicons-admin-multisite',
                'description' => __('Four steps: applicant, residence history, income, references and signature.', 'formorbit'),
                'pages' => array(
                    $p('applicant', __('Applicant', 'formorbit'), array(
                        $f('property', 'text', __('Property you are applying for', 'formorbit'), array('required' => true)),
                        $f('move_in', 'date', __('Desired move-in date', 'formorbit'), array('required' => true, 'width' => '50', 'date_rule' => 'future')),
                        $f('occupants', 'number', __('Number of occupants', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 1, 'max' => 12)),
                        $f('name', 'name', __('Full legal name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Phone', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('pets', 'radio', __('Pets?', 'formorbit'), array('columns' => 2, 'options' => $yes_no)),
                        $f('pet_details', 'text', __('Type and number of pets', 'formorbit'), array('show_if' => array('pets', 'equals', __('Yes', 'formorbit')))),
                    )),
                    $p('residence', __('Residence history', 'formorbit'), array(
                        $f('current', 'address', __('Current address', 'formorbit'), array('required' => true)),
                        $f('since', 'date', __('Living there since', 'formorbit'), array('width' => '50')),
                        $f('rent', 'number', __('Current monthly rent', 'formorbit'), array('width' => '50', 'min' => 0, 'max' => 100000)),
                        $f('landlord', 'text', __('Current landlord name and phone', 'formorbit')),
                        $f('reason', 'textarea', __('Reason for moving', 'formorbit'), array('rows' => 2)),
                    )),
                    $p('income', __('Employment & income', 'formorbit'), array(
                        $f('employer', 'text', __('Employer', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('job', 'text', __('Position', 'formorbit'), array('width' => '50')),
                        $f('income', 'number', __('Gross monthly income', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 0, 'max' => 1000000)),
                        $f('employed_since', 'date', __('Employed since', 'formorbit'), array('width' => '50')),
                        $f('payslips', 'file', __('Recent payslips', 'formorbit'), array('extensions' => 'pdf,jpg,jpeg,png', 'max_size' => 10)),
                    )),
                    $p('confirm', __('References & signature', 'formorbit'), array(
                        $f('reference', 'textarea', __('Personal reference (name, relation, phone)', 'formorbit'), array('rows' => 2)),
                        $f('check', 'consent', __('Background check', 'formorbit'), array('required' => true, 'consent' => __('I authorise a credit and background check and confirm the information above is accurate.', 'formorbit'))),
                        $f('signature', 'signature', __('Applicant signature', 'formorbit'), array('required' => true)),
                    )),
                ),
                'settings' => array('style_preset' => 'corporate', 'accent_color' => '#334155', 'submit_label' => __('Submit application', 'formorbit'), 'success_message' => __('Application submitted. We will contact you within two business days.', 'formorbit')),
            ),
            'grant-application' => array(
                'name' => __('Grant Application', 'formorbit'), 'category' => 'applications', 'icon' => 'dashicons-portfolio',
                'description' => __('Organisation, project plan, budget breakdown and supporting documents.', 'formorbit'),
                'pages' => array(
                    $p('org', __('Organisation', 'formorbit'), array(
                        $f('org', 'text', __('Organisation name', 'formorbit'), array('required' => true)),
                        $f('reg', 'text', __('Registration or charity number', 'formorbit'), array('width' => '50')),
                        $f('type', 'select', __('Organisation type', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('Registered charity', 'formorbit'), __('Community group', 'formorbit'), __('Social enterprise', 'formorbit'), __('School or university', 'formorbit')))),
                        $f('contact', 'name', __('Lead contact', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true)),
                    )),
                    $p('project', __('Project', 'formorbit'), array(
                        $f('title', 'text', __('Project title', 'formorbit'), array('required' => true)),
                        $f('summary', 'textarea', __('Summary (max. 200 words)', 'formorbit'), array('required' => true, 'rows' => 5)),
                        $f('beneficiaries', 'number', __('People who will benefit', 'formorbit'), array('width' => '50', 'min' => 0, 'max' => 1000000)),
                        $f('start', 'date', __('Start date', 'formorbit'), array('width' => '50', 'date_rule' => 'future')),
                        $f('outcomes', 'textarea', __('Expected outcomes and how you will measure them', 'formorbit'), array('rows' => 4)),
                    )),
                    $p('budget', __('Budget & documents', 'formorbit'), array(
                        $f('staff', 'number', __('Staff costs', 'formorbit'), array('width' => '33', 'min' => 0, 'max' => 10000000)),
                        $f('materials', 'number', __('Materials', 'formorbit'), array('width' => '33', 'min' => 0, 'max' => 10000000)),
                        $f('other', 'number', __('Other costs', 'formorbit'), array('width' => '33', 'min' => 0, 'max' => 10000000)),
                        $f('requested', 'calculation', __('Total requested', 'formorbit'), array('formula' => '{staff}+{materials}+{other}', 'decimal_places' => 2)),
                        $f('plan', 'file', __('Project plan', 'formorbit'), array('required' => true, 'extensions' => 'pdf,docx', 'max_size' => 10)),
                        $f('accounts', 'file', __('Latest annual accounts', 'formorbit'), array('extensions' => 'pdf', 'max_size' => 10)),
                    )),
                ),
                'settings' => array('style_preset' => 'editorial', 'accent_color' => '#047857', 'submit_label' => __('Submit application', 'formorbit'), 'success_message' => __('Your application has been received. Decisions are announced at the end of the funding round.', 'formorbit')),
            ),
            'vendor-application' => array(
                'name' => __('Vendor Application', 'formorbit'), 'category' => 'applications', 'icon' => 'dashicons-store',
                'description' => __('Supplier profile, services, insurance and tax documents with a signature.', 'formorbit'),
                'pages' => array(
                    $p('company', __('Company', 'formorbit'), array(
                        $f('company', 'text', __('Legal company name', 'formorbit'), array('required' => true)),
                        $f('tax', 'text', __('Tax ID', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('website', 'url', __('Website', 'formorbit'), array('width' => '50')),
                        $f('address', 'address', __('Business address', 'formorbit'), array('required' => true)),
                        $f('contact', 'name', __('Contact person', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50')),
                    )),
                    $p('compliance', __('Services & compliance', 'formorbit'), array(
                        $f('category', 'checkbox', __('Categories supplied', 'formorbit'), array('required' => true, 'columns' => 2, 'options' => array(__('Catering', 'formorbit'), __('Facilities', 'formorbit'), __('IT services', 'formorbit'), __('Marketing', 'formorbit'), __('Logistics', 'formorbit'), __('Professional services', 'formorbit')))),
                        $f('insurance', 'file', __('Certificate of insurance', 'formorbit'), array('required' => true, 'extensions' => 'pdf', 'max_size' => 10)),
                        $f('w9', 'file', __('Tax form (e.g. W-9)', 'formorbit'), array('required' => true, 'extensions' => 'pdf', 'max_size' => 10)),
                        $f('signature', 'signature', __('Authorised signature', 'formorbit'), array('required' => true)),
                    )),
                ),
                'settings' => array('style_preset' => 'corporate', 'accent_color' => '#1d4ed8', 'submit_label' => __('Submit for review', 'formorbit'), 'success_message' => __('Thank you. Procurement will review your documents within ten business days.', 'formorbit')),
            ),

            /* Calculators & assessments -------------------------------------------- */
            'cleaning-estimate' => array(
                'name' => __('Cleaning Cost Estimator', 'formorbit'), 'category' => 'calculators', 'icon' => 'dashicons-calculator',
                'description' => __('Rooms and extras feed a live price estimate before the visitor requests the booking.', 'formorbit'),
                'pages' => array($p('estimate', __('Get an instant estimate', 'formorbit'), array(
                    $f('bedrooms', 'number', __('Bedrooms', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 0, 'max' => 10, 'default' => '2')),
                    $f('bathrooms', 'number', __('Bathrooms', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 1, 'max' => 8)),
                    $f('windows', 'number', __('Interior windows to clean', 'formorbit'), array('width' => '50', 'min' => 0, 'max' => 60)),
                    $f('visits', 'number', __('Visits per month', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 1, 'max' => 8)),
                    $f('estimate', 'calculation', __('Estimated price per visit ($)', 'formorbit'), array('formula' => '40+{bedrooms}*22+{bathrooms}*18+{windows}*3', 'decimal_places' => 2)),
                    $f('monthly', 'calculation', __('Estimated monthly total ($)', 'formorbit'), array('formula' => '(40+{bedrooms}*22+{bathrooms}*18+{windows}*3)*{visits}*0.95', 'decimal_places' => 2, 'help' => __('Includes a 5% discount for regular visits.', 'formorbit'))),
                    $f('email', 'email', __('Email me this estimate', 'formorbit'), array('required' => true)),
                ))),
                'settings' => array('style_preset' => 'rounded', 'accent_color' => '#0891b2', 'submit_label' => __('Send my estimate', 'formorbit'), 'success_message' => __('Your estimate has been emailed. Reply to it to book your first clean.', 'formorbit')),
            ),
            'mortgage-calculator' => array(
                'name' => __('Mortgage Payment Calculator', 'formorbit'), 'category' => 'calculators', 'icon' => 'dashicons-admin-home',
                'description' => __('Monthly repayment from price, deposit, rate and term, with a broker follow-up.', 'formorbit'),
                'pages' => array($p('mortgage', __('Estimate your repayments', 'formorbit'), array(
                    $f('price', 'number', __('Property price', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 10000, 'max' => 20000000, 'step' => 1000)),
                    $f('deposit', 'number', __('Deposit', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 0, 'max' => 20000000, 'step' => 1000)),
                    $f('rate', 'number', __('Interest rate (%)', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 0.1, 'max' => 20, 'step' => 0.01)),
                    $f('years', 'number', __('Term (years)', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 1, 'max' => 40)),
                    $f('payment', 'calculation', __('Estimated monthly payment', 'formorbit'), array('formula' => '({price}-{deposit})*({rate}/1200)/(1-(1+{rate}/1200)^(-{years}*12))', 'decimal_places' => 2)),
                    $f('ltv', 'calculation', __('Loan to value (%)', 'formorbit'), array('formula' => '({price}-{deposit})/{price}*100', 'decimal_places' => 1)),
                    $f('advice', 'radio', __('Would you like a broker to review your options?', 'formorbit'), array('columns' => 2, 'options' => $yes_no)),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'show_if' => array('advice', 'equals', __('Yes', 'formorbit')))),
                    $f('phone', 'phone', __('Phone', 'formorbit'), array('show_if' => array('advice', 'equals', __('Yes', 'formorbit')))),
                ))),
                'settings' => array('style_preset' => 'glass', 'accent_color' => '#2563eb', 'submit_label' => __('Save my calculation', 'formorbit'), 'success_message' => __('Thanks. Your figures have been saved and a broker will be in touch if you asked for one.', 'formorbit')),
            ),
            'roi-calculator' => array(
                'name' => __('Marketing ROI Calculator', 'formorbit'), 'category' => 'calculators', 'icon' => 'dashicons-chart-area',
                'description' => __('Projects extra monthly revenue from traffic, conversion uplift and deal value.', 'formorbit'),
                'pages' => array($p('roi', __('What could better conversion be worth?', 'formorbit'), array(
                    $f('visitors', 'number', __('Monthly website visitors', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 0, 'max' => 100000000, 'step' => 100)),
                    $f('conversion', 'number', __('Current conversion rate (%)', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 0, 'max' => 100, 'step' => 0.1)),
                    $f('value', 'number', __('Average deal value', 'formorbit'), array('required' => true, 'width' => '50', 'min' => 0, 'max' => 10000000)),
                    $f('uplift', 'slider', __('Expected improvement (%)', 'formorbit'), array('width' => '50', 'min' => 5, 'max' => 100, 'step' => 5)),
                    $f('extra', 'calculation', __('Additional monthly revenue', 'formorbit'), array('formula' => '{visitors}*({conversion}/100)*({uplift}/100)*{value}', 'decimal_places' => 0)),
                    $f('yearly', 'calculation', __('Additional yearly revenue', 'formorbit'), array('formula' => '{visitors}*({conversion}/100)*({uplift}/100)*{value}*12', 'decimal_places' => 0)),
                    $f('email', 'email', __('Send me the full report', 'formorbit'), array('required' => true)),
                ))),
                'settings' => array('style_preset' => 'contrast', 'accent_color' => '#16a34a', 'submit_label' => __('Email my report', 'formorbit'), 'success_message' => __('Your ROI report is on its way.', 'formorbit')),
            ),
            'website-assessment' => array(
                'name' => __('Website Health Check', 'formorbit'), 'category' => 'calculators', 'icon' => 'dashicons-performance',
                'description' => __('A scored self-assessment that doubles as a lead magnet for agencies.', 'formorbit'),
                'pages' => array(
                    $p('check', __('Self-assessment', 'formorbit'), array(
                        $f('q1', 'quiz', __('Does your site load in under three seconds on mobile?', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Yes', 'formorbit'), __('No', 'formorbit'), __('Not sure', 'formorbit')), 'correct' => __('Yes', 'formorbit'))),
                        $f('q2', 'quiz', __('Is every page served over HTTPS?', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Yes', 'formorbit'), __('No', 'formorbit'), __('Not sure', 'formorbit')), 'correct' => __('Yes', 'formorbit'))),
                        $f('q3', 'quiz', __('Do you track conversions in analytics?', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Yes', 'formorbit'), __('No', 'formorbit'), __('Not sure', 'formorbit')), 'correct' => __('Yes', 'formorbit'))),
                        $f('q4', 'quiz', __('Was the site content updated in the last three months?', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Yes', 'formorbit'), __('No', 'formorbit'), __('Not sure', 'formorbit')), 'correct' => __('Yes', 'formorbit'))),
                        $f('q5', 'quiz', __('Can visitors contact you from every page?', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Yes', 'formorbit'), __('No', 'formorbit'), __('Not sure', 'formorbit')), 'correct' => __('Yes', 'formorbit'))),
                    )),
                    $p('results', __('Get your results', 'formorbit'), array(
                        $f('website', 'url', __('Website address', 'formorbit'), array('required' => true, 'placeholder' => 'https://')),
                        $f('name', 'name', __('Name', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                    )),
                ),
                'settings' => array('style_preset' => 'modern', 'accent_color' => '#ea580c', 'submit_label' => __('Show my score', 'formorbit'), 'success_message' => __('Your score and a personalised checklist are on their way to your inbox.', 'formorbit')),
            ),

            /* Files & documents ----------------------------------------------------- */
            'document-collection' => array(
                'name' => __('Client Document Upload', 'formorbit'), 'category' => 'documents', 'icon' => 'dashicons-media-document',
                'description' => __('Collect ID, proof of address and supporting files securely, with a reference number.', 'formorbit'),
                'pages' => array($p('documents', __('Upload your documents', 'formorbit'), array(
                    $f('intro', 'html', __('Instructions', 'formorbit'), array('html' => '<p>' . esc_html__('Accepted formats: PDF, JPG or PNG, up to 10 MB each. Files are stored privately and only our team can access them.', 'formorbit') . '</p>')),
                    $f('name', 'name', __('Full name', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('reference', 'text', __('Case or client reference', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true)),
                    $f('id_doc', 'file', __('Photo ID (passport or driving licence)', 'formorbit'), array('required' => true, 'extensions' => 'pdf,jpg,jpeg,png', 'max_size' => 10)),
                    $f('address_doc', 'file', __('Proof of address, dated in the last 3 months', 'formorbit'), array('required' => true, 'extensions' => 'pdf,jpg,jpeg,png', 'max_size' => 10)),
                    $f('other_doc', 'file', __('Other supporting document', 'formorbit'), array('extensions' => 'pdf,jpg,jpeg,png,docx', 'max_size' => 10)),
                    $f('notes', 'textarea', __('Notes', 'formorbit'), array('rows' => 3)),
                ))),
                'settings' => array('style_preset' => 'minimal', 'accent_color' => '#0f766e', 'submit_label' => __('Upload securely', 'formorbit'), 'success_message' => __('Documents received. We will email you if anything else is needed.', 'formorbit')),
            ),
            'photo-contest' => array(
                'name' => __('Photo Contest Entry', 'formorbit'), 'category' => 'documents', 'icon' => 'dashicons-camera',
                'description' => __('Image upload with title, story, category and usage rights.', 'formorbit'),
                'pages' => array($p('entry', __('Enter the contest', 'formorbit'), array(
                    $f('photo', 'file', __('Your photo', 'formorbit'), array('required' => true, 'extensions' => 'jpg,jpeg,png', 'max_size' => 15, 'help' => __('JPG or PNG, at least 2000 px on the long edge.', 'formorbit'))),
                    $f('title', 'text', __('Title', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('category', 'select', __('Category', 'formorbit'), array('required' => true, 'width' => '50', 'options' => array(__('Landscape', 'formorbit'), __('Street', 'formorbit'), __('Portrait', 'formorbit'), __('Wildlife', 'formorbit')))),
                    $f('story', 'textarea', __('The story behind the shot', 'formorbit'), array('rows' => 3)),
                    $f('name', 'name', __('Photographer', 'formorbit'), array('required' => true, 'name_format' => 'full', 'width' => '50')),
                    $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                    $f('rights', 'consent', __('Rights', 'formorbit'), array('required' => true, 'consent' => __('I took this photo and allow it to be shown in the contest gallery with credit.', 'formorbit'))),
                ))),
                'settings' => array('style_preset' => 'editorial', 'accent_color' => '#111827', 'submit_label' => __('Submit entry', 'formorbit'), 'success_message' => __('Your entry is in. Winners are announced on the last day of the month.', 'formorbit')),
            ),
            'warranty-claim' => array(
                'name' => __('Warranty Claim', 'formorbit'), 'category' => 'documents', 'icon' => 'dashicons-shield',
                'description' => __('Product, purchase proof, fault description and photos, with a return preference.', 'formorbit'),
                'pages' => array(
                    $p('product', __('Product', 'formorbit'), array(
                        $f('product', 'select', __('Product', 'formorbit'), array('required' => true, 'options' => array(__('Air purifier AP-200', 'formorbit'), __('Coffee grinder CG-5', 'formorbit'), __('Smart kettle SK-1', 'formorbit'), __('Other', 'formorbit')))),
                        $f('serial', 'text', __('Serial number', 'formorbit'), array('required' => true, 'width' => '50', 'help' => __('Printed on the label underneath the product.', 'formorbit'))),
                        $f('purchased', 'date', __('Purchase date', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('receipt', 'file', __('Proof of purchase', 'formorbit'), array('required' => true, 'extensions' => 'pdf,jpg,jpeg,png')),
                    )),
                    $p('issue', __('The issue', 'formorbit'), array(
                        $f('fault', 'textarea', __('Describe the fault', 'formorbit'), array('required' => true, 'rows' => 4)),
                        $f('photos', 'file', __('Photo of the problem', 'formorbit'), array('extensions' => 'jpg,jpeg,png', 'max_size' => 10)),
                        $f('remedy', 'radio', __('Preferred outcome', 'formorbit'), array('required' => true, 'columns' => 3, 'options' => array(__('Repair', 'formorbit'), __('Replacement', 'formorbit'), __('Refund', 'formorbit')))),
                        $f('name', 'name', __('Name', 'formorbit'), array('required' => true)),
                        $f('email', 'email', __('Email', 'formorbit'), array('required' => true, 'width' => '50')),
                        $f('phone', 'phone', __('Phone', 'formorbit'), array('width' => '50')),
                    )),
                ),
                'settings' => array('style_preset' => 'corporate', 'accent_color' => '#b91c1c', 'submit_label' => __('Submit claim', 'formorbit'), 'success_message' => __('Claim received. You will get a returns label by email if the claim is approved.', 'formorbit')),
            ),
        );
    }

    /* ------------------------------------------------------------------ */
    /* Preview                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Renders a faithful, static miniature of a template's first page (or all pages) from its schema.
     */
    public static function preview($template, $all_pages = false) {
        $accent = sanitize_hex_color($template['settings']['accent_color'] ?? '') ?: '#5b3df5';
        $button_text = sanitize_hex_color($template['settings']['button_text_color'] ?? '') ?: '#ffffff';
        $pages = $all_pages ? $template['schema'] : array_slice($template['schema'], 0, 1);
        $d = (array) ($template['design'] ?? array());
        $vars = '--tp-accent:' . $accent . ';--tp-button:' . $button_text;
        foreach (array('form_background' => 'bg', 'field_background' => 'field', 'text_color' => 'text', 'border_color' => 'line') as $setting => $var) {
            if (!empty($d[$setting]) && sanitize_hex_color($d[$setting])) $vars .= ';--tp-' . $var . ':' . $d[$setting];
        }
        foreach (array('field_radius' => 'fr', 'button_radius' => 'br', 'form_radius' => 'r') as $setting => $var) {
            if (isset($d[$setting])) $vars .= ';--tp-' . $var . ':' . min(40, absint($d[$setting])) . 'px';
        }
        if (!empty($d['font_family'])) $vars .= ';--tp-font:' . $d['font_family'];
        $classes = 'fo-tp fo-tp-l-' . sanitize_html_class($d['form_layout'] ?? 'stacked') . ' fo-tp-s-' . sanitize_html_class($d['style_preset'] ?? 'modern') . ' fo-tp-a-' . sanitize_html_class($d['submit_alignment'] ?? 'left');
        $out = '<div class="' . esc_attr($classes) . '" style="' . esc_attr($vars) . '">';
        if (count($template['schema']) > 1 && !$all_pages) {
            $out .= '<ol class="fo-tp-steps">';
            foreach ($template['schema'] as $index => $page) {
                $out .= '<li class="' . ($index === 0 ? 'is-on' : '') . '"><i>' . ($index + 1) . '</i><span>' . esc_html($page['title']) . '</span></li>';
            }
            $out .= '</ol>';
        }
        foreach ($pages as $index => $page) {
            $out .= '<div class="fo-tp-page">' . ($all_pages && count($template['schema']) > 1 ? '<span class="fo-tp-pagenum">' . esc_html(sprintf(__('Step %1$d of %2$d', 'formorbit'), $index + 1, count($template['schema']))) . '</span>' : '') . '<h4>' . esc_html($page['title']) . '</h4><div class="fo-tp-fields">';
            foreach ($page['fields'] as $field) {
                $out .= self::preview_field($field);
            }
            $out .= '</div></div>';
        }
        $out .= '<div class="fo-tp-actions"><span>' . esc_html(count($template['schema']) > 1 && !$all_pages ? __('Continue', 'formorbit') : ($template['settings']['submit_label'] ?? __('Submit', 'formorbit'))) . '</span></div></div>';
        return $out;
    }

    private static function preview_field($field) {
        $type = $field['type'];
        if ($type === 'hidden') return '';
        $width = (string) ($field['style']['width'] ?? '100');
        $logic = !empty($field['condition']['enabled']);
        $class = 'fo-tp-field fo-tp-w' . sanitize_html_class($width) . ($logic ? ' is-conditional' : '');
        $label = '<label>' . esc_html($field['label']) . (!empty($field['required']) ? '<em>*</em>' : '') . ($logic ? '<b title="' . esc_attr__('Shown by conditional logic', 'formorbit') . '">' . esc_html__('logic', 'formorbit') . '</b>' : '') . '</label>';
        $options = array_map(function ($option) { return trim(explode('|', (string) $option)[0]); }, (array) ($field['options'] ?? array()));
        switch ($type) {
            case 'html':
                return '<div class="fo-tp-field fo-tp-w100 fo-tp-note">' . esc_html(wp_strip_all_tags($field['html'] ?? '')) . '</div>';
            case 'heading':
                return '<div class="fo-tp-field fo-tp-w100"><strong class="fo-tp-heading">' . esc_html($field['label']) . '</strong></div>';
            case 'name':
                $parts = in_array($field['name_format'] ?? 'first_last', array('full', 'first', 'last', 'middle'), true) ? 1 : (($field['name_format'] ?? '') === 'first_middle_last' ? 3 : 2);
                return '<div class="' . $class . '">' . $label . '<div class="fo-tp-row">' . str_repeat('<span class="fo-tp-input"></span>', $parts) . '</div></div>';
            case 'textarea':
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-input fo-tp-area">' . esc_html($field['placeholder'] ?? '') . '</span></div>';
            case 'radio':
            case 'checkbox':
            case 'poll':
            case 'quiz':
                $cols = max(1, min(4, (int) ($field['choice_columns'] ?? 1)));
                $marker = $type === 'checkbox' ? 'fo-tp-check' : 'fo-tp-radio';
                $items = '';
                foreach (array_slice($options, 0, 6) as $option) $items .= '<span class="fo-tp-choice"><i class="' . $marker . '"></i>' . esc_html($option) . '</span>';
                return '<div class="' . $class . '">' . $label . '<div class="fo-tp-choices fo-tp-cols' . $cols . '">' . $items . '</div></div>';
            case 'product':
                $items = '';
                foreach (array_slice((array) $field['options'], 0, 3) as $option) {
                    $parts = explode('|', (string) $option);
                    $items .= '<span class="fo-tp-product"><i class="fo-tp-radio"></i>' . esc_html(trim($parts[0])) . '<b>' . esc_html(isset($parts[1]) ? '$' . number_format((float) $parts[1], 2) : '') . '</b></span>';
                }
                return '<div class="' . $class . '">' . $label . '<div class="fo-tp-products">' . $items . '</div></div>';
            case 'select':
            case 'product_option':
            case 'shipping':
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-input fo-tp-select">' . esc_html($options[0] ?? '') . '</span></div>';
            case 'consent':
                return '<div class="' . $class . '"><span class="fo-tp-choice fo-tp-consent"><i class="fo-tp-check"></i>' . esc_html($field['consent_text'] ?: $field['label']) . '</span></div>';
            case 'rating':
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-stars">★★★★★</span></div>';
            case 'nps':
                return '<div class="' . $class . '">' . $label . '<div class="fo-tp-nps">' . implode('', array_map(function ($n) { return '<span>' . $n . '</span>'; }, range(0, 10))) . '</div></div>';
            case 'slider':
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-slider"><i></i></span></div>';
            case 'file':
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-drop">' . esc_html__('Drop a file or browse', 'formorbit') . '</span></div>';
            case 'signature':
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-sign">' . esc_html__('Sign here', 'formorbit') . '</span></div>';
            case 'calculation':
            case 'total':
                return '<div class="' . $class . ' fo-tp-calc"><label>' . esc_html($field['label']) . '</label><strong>' . ($type === 'total' ? '$0.00' : '0') . '</strong></div>';
            case 'address':
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-input"></span><div class="fo-tp-row"><span class="fo-tp-input"></span><span class="fo-tp-input"></span></div></div>';
            default:
                return '<div class="' . $class . '">' . $label . '<span class="fo-tp-input">' . esc_html($field['placeholder'] ?? '') . '</span></div>';
        }
    }
}
