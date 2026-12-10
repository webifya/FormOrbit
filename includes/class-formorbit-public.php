<?php

defined('ABSPATH') || exit; // FormOrbit public rendering.

class Webform_Public {
    private $rendered_forms = array();
    public function __construct() {
        add_action('admin_bar_menu', array($this, 'edit_form_menu'), 90);
        add_shortcode('formorbit', array($this, 'shortcode'));
        // Keep the legacy shortcode as a compatibility alias for existing sites.
        add_shortcode('webform', array($this, 'shortcode'));
        add_action('template_redirect', array($this, 'preview'));
        add_action('template_redirect', array($this, 'live_preview'), 1);
        add_filter('show_admin_bar', function ($show) { return empty($_POST['formorbit_live_preview']) ? $show : false; }); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Display only.
        add_action('wp_ajax_webform_submit', array($this, 'submit'));
        add_action('wp_ajax_nopriv_webform_submit', array($this, 'submit'));
        add_action('wp_ajax_formorbit_submit', array($this, 'submit'));
        add_action('wp_ajax_nopriv_formorbit_submit', array($this, 'submit'));
        add_action('wp_ajax_formorbit_submission_token', array($this, 'submission_token'));
        add_action('wp_ajax_nopriv_formorbit_submission_token', array($this, 'submission_token'));
        add_action('wp_ajax_formorbit_track_event', array($this, 'track_event'));
        add_action('wp_ajax_nopriv_formorbit_track_event', array($this, 'track_event'));
        add_action('webform_after_submission', array($this, 'track_submission'), 5, 2);
    }

    public function edit_form_menu($bar) {
        if (is_admin() || !current_user_can('manage_options') || !$this->rendered_forms) return;
        $bar->add_node(array('id' => 'formorbit-edit', 'title' => __('Edit forms on this page', 'formorbit'), 'href' => admin_url('admin.php?page=formorbit')));
        foreach ($this->rendered_forms as $id => $title) {
            $bar->add_node(array('id' => 'formorbit-edit-' . $id, 'parent' => 'formorbit-edit', 'title' => $title, 'href' => admin_url('admin.php?page=formorbit-builder&form_id=' . $id)));
        }
    }

    /**
     * Builder live preview: renders unsaved schema and settings with the published
     * renderer in a front-end context. Nothing is stored and nothing is submitted.
     */
    public function live_preview() {
        if (empty($_POST['formorbit_live_preview'])) return;
        $form_id = absint($_POST['form_id'] ?? 0);
        $nonce = sanitize_text_field(wp_unslash($_POST['nonce'] ?? ''));
        if (!current_user_can('manage_options') || !wp_verify_nonce($nonce, 'webform_admin')) {
            wp_die(esc_html__('You are not allowed to preview this form.', 'formorbit'), '', array('response' => 403));
        }
        if ($form_id && get_post_type($form_id) !== 'webform_form') $form_id = 0;
        $data = apply_filters('formorbit_live_preview_data', null, wp_unslash($_POST['schema'] ?? '[]'), wp_unslash($_POST['settings'] ?? '{}'), $form_id);
        if (!is_array($data)) wp_die(esc_html__('Invalid form data.', 'formorbit'), '', array('response' => 400));
        $title = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $device = sanitize_key(wp_unslash($_POST['device'] ?? 'desktop'));
        status_header(200);
        nocache_headers();
        header('X-Frame-Options: SAMEORIGIN');
        $markup = $this->render_form($form_id, $data['schema'], $data['settings'], $title, true);
        ?>
        <!doctype html><html <?php language_attributes(); ?>><head>
            <meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
            <title><?php echo esc_html(sprintf(__('Preview: %s', 'formorbit'), $title)); ?></title>
            <?php wp_head(); ?>
            <style>html{margin-top:0!important}#wpadminbar{display:none!important}body.formorbit-live-preview{background:#f4f5f7;margin:0;padding:28px 20px 40px}body.formorbit-live-preview.is-mobile{padding:14px 10px 28px}.formorbit-live-preview-frame{margin:0 auto;max-width:960px}</style>
        </head><body class="formorbit-live-preview is-<?php echo esc_attr($device); ?>">
            <main class="formorbit-live-preview-frame"><?php echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by render_form(). ?></main>
            <?php wp_footer(); ?>
        </body></html>
        <?php
        exit;
    }

    public function preview() {
        $form_id = isset($_GET['formorbit_preview']) ? absint($_GET['formorbit_preview']) : (isset($_GET['webform_preview']) ? absint($_GET['webform_preview']) : 0);
        if (!$form_id) {
            return;
        }
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!current_user_can('manage_options') || !wp_verify_nonce($nonce, 'webform_preview_' . $form_id)) {
            wp_die(esc_html__('You are not allowed to preview this form.', 'formorbit'), '', array('response' => 403));
        }
        $form = get_post($form_id);
        if (!$form || $form->post_type !== 'webform_form') {
            wp_die(esc_html__('Form not found.', 'formorbit'), '', array('response' => 404));
        }
        wp_enqueue_style('webform-public', WEBFORM_URL . 'assets/css/public.css', array(), WEBFORM_VERSION);
        wp_enqueue_script('webform-public', WEBFORM_URL . 'assets/js/public.js', array(), WEBFORM_VERSION, true);
        status_header(200);
        nocache_headers();
        ?>
        <!doctype html><html <?php language_attributes(); ?>><head>
            <meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo esc_html(sprintf(__('Preview: %s', 'formorbit'), $form->post_title)); ?></title>
            <?php wp_head(); ?>
            <style>.webform-preview-page{background:#f0f2f5;margin:0;padding:32px 18px}.webform-preview-toolbar{align-items:center;display:flex;justify-content:space-between;margin:0 auto 18px;max-width:900px}.webform-preview-toolbar strong{font:600 16px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}.webform-preview-toolbar a{background:#2271b1;border-radius:4px;color:#fff;font:600 13px/1 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:10px 14px;text-decoration:none}.webform-preview-frame{margin:auto;max-width:900px}</style>
        </head><body class="webform-preview-page">
            <div class="webform-preview-toolbar"><strong><?php echo esc_html(sprintf(__('Previewing “%s”', 'formorbit'), $form->post_title)); ?></strong><a href="<?php echo esc_url(admin_url('admin.php?page=formorbit-builder&form_id=' . $form_id)); ?>"><?php esc_html_e('Back to editor', 'formorbit'); ?></a></div>
            <main class="webform-preview-frame"><?php echo do_shortcode('[formorbit id="' . absint($form_id) . '"]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></main>
            <?php wp_footer(); ?>
        </body></html>
        <?php
        exit;
    }

    public function shortcode($atts) {
        $atts = shortcode_atts(array('id' => 0), $atts, 'formorbit');
        $form_id = absint($atts['id']);
        if (!$form_id || get_post_type($form_id) !== 'webform_form') {
            return current_user_can('manage_options') ? '<p>' . esc_html__('Form not found.', 'formorbit') . '</p>' : '';
        }
        $schema = get_post_meta($form_id, '_webform_schema', true);
        if (current_user_can('manage_options')) $this->rendered_forms[$form_id] = get_the_title($form_id);
        $settings = get_post_meta($form_id, '_webform_settings', true);
        if (!$schema) {
            return '';
        }
        $availability_error = $this->availability_error($form_id, $settings);
        if ($availability_error) {
            return '<div class="webform-public webform-closed" role="status">' . esc_html($availability_error) . '</div>';
        }
        return $this->render_form($form_id, $schema, (array) $settings, get_the_title($form_id));
    }

    /**
     * Renders form markup. Shared by the shortcode and the builder's live preview,
     * so the preview always matches the published form.
     */
    public function render_form($form_id, $schema, $settings, $title = '', $preview = false) {
        if (!is_array($schema) || !$schema) return '';
        wp_enqueue_style('webform-public', WEBFORM_URL . 'assets/css/public.css', array(), WEBFORM_VERSION);
        wp_enqueue_script('webform-public', WEBFORM_URL . 'assets/js/public.js', array(), WEBFORM_VERSION, true);
        if ($this->google_recaptcha_enabled() && $this->schema_has_type($schema, 'captcha')) {
            $recaptcha = $this->recaptcha_settings();
            $script_url = $recaptcha['recaptcha_mode'] === 'enterprise' ? 'https://www.google.com/recaptcha/enterprise.js' : 'https://www.google.com/recaptcha/api.js';
            wp_enqueue_script('google-recaptcha', $script_url, array(), null, true);
        }
        wp_localize_script('webform-public', 'WebformPublic', array('ajaxUrl' => admin_url('admin-ajax.php'), 'analyticsNonce' => wp_create_nonce('formorbit_analytics')));
        ob_start();
        ?>
        <?php if (!$preview && current_user_can('manage_options')) : ?><div class="formorbit-admin-edit"><a href="<?php echo esc_url(admin_url('admin.php?page=formorbit-builder&form_id=' . $form_id)); ?>"><?php esc_html_e('Edit this form', 'formorbit'); ?></a></div><?php endif; ?>
        <?php $available_presets = apply_filters('webform_style_presets', array('modern' => 'Modern', 'minimal' => 'Minimal', 'rounded' => 'Rounded')); $preset = array_key_exists($settings['style_preset'] ?? '', $available_presets) ? $settings['style_preset'] : 'modern'; $style_variables = apply_filters('webform_inline_style_variables', array('--wf-accent' => $settings['accent_color'] ?? '#6c4bd4', '--wf-button-text' => $settings['button_text_color'] ?? '#ffffff'), $settings, $form_id); $inline_style = ''; foreach ($style_variables as $property => $property_value) $inline_style .= sanitize_key($property) . ':' . sanitize_text_field($property_value) . ';'; do_action('webform_before_form_markup', $form_id, $settings); ?>
        <div id="webform-<?php echo esc_attr($form_id); ?>" class="webform-public webform-style-<?php echo esc_attr($preset); ?> webform-layout-<?php echo esc_attr(in_array($settings['form_layout'] ?? '', array('split', 'underline', 'filled', 'card'), true) ? $settings['form_layout'] : 'stacked'); ?><?php echo ' webform-progress-style-' . esc_attr(in_array($settings['progress_style'] ?? 'steps', array('steps', 'bar', 'dots', 'counter', 'none'), true) ? ($settings['progress_style'] ?? 'steps') : 'steps'); ?><?php echo $preview ? ' is-preview' : ''; ?>" style="<?php echo esc_attr($inline_style); ?>" data-form-id="<?php echo esc_attr($form_id); ?>"<?php echo $preview ? ' data-preview="1"' : ''; ?>>
            <?php if (count($schema) > 1) : ?><div class="webform-progress" role="progressbar" aria-valuemin="1" aria-valuemax="<?php echo esc_attr(count($schema)); ?>" aria-valuenow="1"><div class="webform-progress-bar"></div></div><p class="webform-step-counter" aria-hidden="true"><?php echo wp_kses(sprintf(/* translators: 1: current step, 2: number of steps */ __('Step %1$s of %2$s', 'formorbit'), '<span class="webform-step-current">1</span>', esc_html(count($schema))), array('span' => array('class' => true))); ?></p><ol class="webform-steps"><?php foreach ($schema as $index => $stage) : ?><li class="<?php echo $index === 0 ? 'is-active' : ''; ?>" <?php echo $index === 0 ? 'aria-current="step"' : ''; ?>><?php echo esc_html($stage['title']); ?></li><?php endforeach; ?></ol><?php endif; ?>
            <form novalidate enctype="multipart/form-data">
                <input type="hidden" name="action" value="formorbit_submit">
                <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('webform_submit_' . $form_id)); ?>">
                <input type="hidden" name="started_at" value="<?php echo esc_attr(time()); ?>">
                <?php do_action('webform_form_hidden_fields', $form_id, $settings); ?>
                <input type="text" name="website" class="webform-honeypot" tabindex="-1" autocomplete="off">
                <?php foreach ($schema as $stage_index => $stage) : ?>
                    <section class="webform-stage <?php echo $stage_index === 0 ? 'is-active' : ''; ?>" data-stage="<?php echo esc_attr($stage_index); ?>" <?php echo $stage_index === 0 ? '' : 'hidden'; ?>>
                        <?php if (count($schema) > 1) : ?><h2><?php echo esc_html($stage['title']); ?></h2><?php elseif (($settings['form_layout'] ?? '') === 'card') : ?><h2><?php echo esc_html($title); ?></h2><?php endif; ?>
                        <?php foreach ($stage['fields'] as $field) : ?>
                            <?php if (!$this->is_supported_field_type($field['type'] ?? '')) continue; ?>
                            <?php if (!empty($field['row_start'])) : ?><span class="webform-row-break" aria-hidden="true"></span><?php endif; ?>
                            <?php $this->render_field_with_help($field); ?>
                        <?php endforeach; ?>
                        <div class="webform-actions">
                            <?php do_action('webform_stage_actions', $form_id, $settings, $stage_index, count($schema)); ?>
                            <?php if ($stage_index > 0) : ?><button type="button" class="webform-prev"><?php esc_html_e('Back', 'formorbit'); ?></button><?php endif; ?>
                            <?php if ($stage_index < count($schema) - 1) : ?><button type="button" class="webform-next"><?php esc_html_e('Continue', 'formorbit'); ?></button><?php else : ?><button type="submit" class="webform-submit"><?php echo esc_html($settings['submit_label'] ?? __('Submit', 'formorbit')); ?></button><?php endif; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
                <div class="webform-message" role="status" aria-live="polite"></div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    public function track_event() {
        check_ajax_referer('formorbit_analytics', 'nonce');
        $form_id = absint($_POST['form_id'] ?? 0);
        $event = sanitize_key(wp_unslash($_POST['event'] ?? ''));
        if (!$form_id || get_post_type($form_id) !== 'webform_form' || !in_array($event, array('view', 'click'), true)) wp_send_json_error(array(), 400);
        $metrics = $event === 'view' ? array('views' => 1, 'visitors' => !empty($_POST['unique']) ? 1 : 0) : array('clicks' => 1);
        $this->record_analytics($form_id, $metrics);
        wp_send_json_success(array());
    }

    public function track_submission($entry_id, $form_id) {
        $this->record_analytics(absint($form_id), array('submissions' => 1));
    }

    private function record_analytics($form_id, $increments) {
        if (!$form_id) return;
        $date = current_time('Y-m-d');
        $option = 'formorbit_analytics_' . current_time('Y_m');
        $stored = (array) get_option($option, array());
        if (!isset($stored[$date])) $stored[$date] = array();
        if (!isset($stored[$date][$form_id])) $stored[$date][$form_id] = array('views' => 0, 'visitors' => 0, 'clicks' => 0, 'submissions' => 0);
        foreach ($increments as $metric => $amount) {
            if (!in_array($metric, array('views', 'visitors', 'clicks', 'submissions'), true)) continue;
            $stored[$date][$form_id][$metric] = absint($stored[$date][$form_id][$metric] ?? 0) + absint($amount);
        }
        update_option($option, $stored, false);
    }

    /**
     * Renders a field and appends its help text inside the field wrapper, linked for screen readers.
     */
    private function render_field_with_help($field) {
        $help = trim((string) ($field['help'] ?? ''));
        if ($help === '' || in_array($field['type'] ?? '', array('hidden', 'html', 'heading', 'divider'), true)) {
            $this->render_field($field);
            return;
        }
        ob_start();
        $this->render_field($field);
        $html = (string) ob_get_clean();
        $id = 'webform-' . $field['id'];
        $help_html = '<p class="webform-help" id="' . esc_attr($id . '-help') . '">' . esc_html($help) . '</p>';
        $html = str_replace('aria-describedby="' . esc_attr($id . '-error') . '"', 'aria-describedby="' . esc_attr($id . '-error ' . $id . '-help') . '"', $html);
        $end = max((int) strrpos($html, '</div>'), (int) strrpos($html, '</fieldset>'));
        echo $end > 0 ? substr($html, 0, $end) . $help_html . substr($html, $end) : $html . $help_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- field markup is escaped by render_field; help is escaped above.
    }

    private function render_field($field) {
        $id = 'webform-' . $field['id'];
        $name = 'fields[' . $field['id'] . ']';
        $field_class = apply_filters('webform_field_custom_class', '', $field);
        $label_html = wp_kses(
            apply_filters('webform_field_label_html', esc_html($field['label']), $field),
            array('span' => array('class' => true, 'aria-hidden' => true))
        );
        $label_class = !empty($field['hide_label']) ? ' class="screen-reader-text"' : '';
        $custom_html = apply_filters('webform_custom_field_html', '', $field, $id, $name);
        if ($custom_html !== '') {
            $allowed_custom_html = apply_filters('webform_custom_field_allowed_html', array(
                'div' => array('class' => true, 'data-*' => true, 'role' => true, 'aria-label' => true),
                'fieldset' => array('class' => true, 'data-*' => true),
                'legend' => array(),
                'label' => array('for' => true),
                'input' => array('id' => true, 'class' => true, 'type' => true, 'name' => true, 'value' => true, 'readonly' => true, 'required' => true, 'data-*' => true),
                'canvas' => array('id' => true, 'class' => true, 'width' => true, 'height' => true, 'data-*' => true),
                'button' => array('type' => true, 'class' => true, 'data-amount' => true, 'aria-pressed' => true, 'aria-label' => true),
                'span' => array('class' => true, 'id' => true),
                'strong' => array('class' => true, 'data-*' => true),
                'em' => array('class' => true),
                'small' => array(),
            ), $field);
            echo wp_kses($custom_html, $allowed_custom_html);
            return;
        }
        if ($field['type'] === 'hidden') {
            echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($field['default_value']) . '">';
            return;
        }
        if ($field['type'] === 'html') {
            echo '<div class="webform-html ' . esc_attr($field_class) . '" data-field-id="' . esc_attr($field['id']) . '">' . wp_kses_post($field['html']) . '</div>';
            return;
        }
        if ($field['type'] === 'heading') {
            echo '<h3 class="webform-heading ' . esc_attr($field_class) . '" data-field-id="' . esc_attr($field['id']) . '">' . $label_html . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            return;
        }
        $required = !empty($field['required']) ? ' required' : '';
        $describedby = $id . '-error';
        $condition = !empty($field['condition']['enabled']) ? $field['condition'] : array();
        $condition_attr = ' data-field-id="' . esc_attr($field['id']) . '"' . ($condition ? ' data-condition="' . esc_attr(wp_json_encode($condition)) . '"' : '');
        if ($field['type'] === 'name') {
            $name_format = $field['name_format'] ?? 'first_last';
            $name_parts = array(
                'full' => array('full' => __('Full name', 'formorbit')),
                'first' => array('first' => __('First name', 'formorbit')),
                'middle' => array('middle' => __('Middle name', 'formorbit')),
                'last' => array('last' => __('Last name', 'formorbit')),
                'first_middle' => array('first' => __('First name', 'formorbit'), 'middle' => __('Middle name', 'formorbit')),
                'first_last' => array('first' => __('First name', 'formorbit'), 'last' => __('Last name', 'formorbit')),
                'middle_last' => array('middle' => __('Middle name', 'formorbit'), 'last' => __('Last name', 'formorbit')),
                'first_middle_last' => array('first' => __('First name', 'formorbit'), 'middle' => __('Middle name', 'formorbit'), 'last' => __('Last name', 'formorbit')),
            );
            $visible_parts = $name_parts[$name_format] ?? $name_parts['first_last'];
            ?>
            <fieldset class="webform-field webform-field-name <?php echo esc_attr($field_class); ?>"<?php echo $condition_attr; ?>>
                <legend<?php echo $label_class; ?>><?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php if ($required) : ?> <span aria-hidden="true">*</span><?php endif; ?></legend>
                <div class="webform-name-fields webform-name-fields-<?php echo esc_attr(count($visible_parts)); ?>">
                    <?php foreach ($visible_parts as $part => $part_label) : $autocomplete = $part === 'first' ? 'given-name' : ($part === 'middle' ? 'additional-name' : ($part === 'last' ? 'family-name' : 'name')); ?>
                        <label for="<?php echo esc_attr($id . '-' . $part); ?>"><span><?php echo esc_html($part_label); ?></span><input id="<?php echo esc_attr($id . '-' . $part); ?>" type="text" name="<?php echo esc_attr($name . '[' . $part . ']'); ?>" maxlength="100" autocomplete="<?php echo esc_attr($autocomplete); ?>" aria-describedby="<?php echo esc_attr($describedby); ?>"<?php echo $required; ?>></label>
                    <?php endforeach; ?>
                </div>
                <span class="webform-error" id="<?php echo esc_attr($describedby); ?>"></span>
            </fieldset>
            <?php
            return;
        }
        if (in_array($field['type'], array('radio', 'checkbox', 'poll', 'quiz'), true)) {
            $input_type = $field['type'] === 'checkbox' ? 'checkbox' : 'radio';
            ?>
            <fieldset class="webform-field webform-field-<?php echo esc_attr($field['type'] . ' ' . $field_class); ?>"<?php echo $condition_attr; ?>>
                <legend<?php echo $label_class; ?>><?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php if ($required) : ?> <span aria-hidden="true">*</span><?php endif; ?></legend>
                <div class="webform-choices webform-choice-columns-<?php echo esc_attr(min(4, max(1, absint($field['choice_columns'] ?? 1)))); ?>" <?php echo $field['type'] === 'checkbox' && $required ? 'data-required="true"' : ''; ?>>
                    <?php foreach ($field['options'] as $index => $option) : $option_id = $id . '-' . $index; ?>
                        <label for="<?php echo esc_attr($option_id); ?>"><input id="<?php echo esc_attr($option_id); ?>" type="<?php echo esc_attr($input_type); ?>" name="<?php echo esc_attr($name . ($input_type === 'checkbox' ? '[]' : '')); ?>" value="<?php echo esc_attr($option); ?>" aria-describedby="<?php echo esc_attr($describedby); ?>"<?php echo $input_type === 'radio' && $required && $index === 0 ? ' required' : ''; ?>> <?php echo esc_html($option); ?></label>
                    <?php endforeach; ?>
                </div>
                <span class="webform-error" id="<?php echo esc_attr($describedby); ?>"></span>
            </fieldset>
            <?php
            return;
        }
        if ($field['type'] === 'consent') {
            $consent_text = nl2br(esc_html($field['consent_text'] ?? $field['label']));
            $consent_link = !empty($field['consent_url']) ? ' <a href="' . esc_url($field['consent_url']) . '" target="_blank" rel="noopener noreferrer">' . esc_html($field['consent_link_text'] ?? __('Read the policy', 'formorbit')) . '</a>' : '';
            ?>
            <div class="webform-field webform-field-consent <?php echo esc_attr($field_class); ?>"<?php echo $condition_attr; ?>>
                <label for="<?php echo esc_attr($id); ?>"><input id="<?php echo esc_attr($id); ?>" type="checkbox" name="<?php echo esc_attr($name); ?>" value="Yes" aria-describedby="<?php echo esc_attr($describedby); ?>"<?php echo $required; ?>> <span><?php echo $consent_text . $consent_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php if ($required) : ?> <span aria-hidden="true">*</span><?php endif; ?></span></label>
                <span class="webform-error" id="<?php echo esc_attr($describedby); ?>"></span>
            </div>
            <?php
            return;
        }
        if ($field['type'] === 'phone') {
            $countries = formorbit_phone_countries();
            $default_country = isset($countries[$field['phone_country'] ?? '']) ? $field['phone_country'] : 'US';
            ?>
            <div class="webform-field webform-field-phone <?php echo esc_attr($field_class); ?>"<?php echo $condition_attr; ?>>
                <label for="<?php echo esc_attr($id); ?>"<?php echo $label_class; ?>><?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php if ($required) : ?> <span aria-hidden="true">*</span><?php endif; ?></label>
                <div class="webform-phone-control" data-default-country="<?php echo esc_attr($default_country); ?>">
                    <?php if (($field['phone_country_selector'] ?? true) !== false) : ?>
                        <span class="webform-phone-cc"><span class="webform-phone-cc-label" aria-hidden="true"><?php echo esc_html($default_country . ' ' . $countries[$default_country]); ?></span><select name="<?php echo esc_attr($name . '[country]'); ?>" class="webform-phone-country" aria-label="<?php esc_attr_e('Country calling code', 'formorbit'); ?>">
                            <?php foreach ($countries as $code => $country) : ?>
                                <option value="<?php echo esc_attr($code); ?>" data-prefix="<?php echo esc_attr($country); ?>" <?php selected($default_country, $code); ?>><?php echo esc_html($code . ' ' . $country); ?></option>
                            <?php endforeach; ?>
                        </select></span>
                    <?php else : ?>
                        <input type="hidden" name="<?php echo esc_attr($name . '[country]'); ?>" value="<?php echo esc_attr($default_country); ?>">
                    <?php endif; ?>
                    <input type="tel" id="<?php echo esc_attr($id); ?>" class="webform-phone-number" name="<?php echo esc_attr($name . '[number]'); ?>" maxlength="24" autocomplete="tel-national" inputmode="tel" aria-describedby="<?php echo esc_attr($describedby); ?>" placeholder="<?php echo esc_attr($field['placeholder']); ?>"<?php echo $required; ?>>
                </div>
                <span class="webform-error" id="<?php echo esc_attr($describedby); ?>"></span>
            </div>
            <?php
            return;
        }
        if ($field['type'] === 'captcha') {
            $global_settings = (array) get_option('webform_global_settings', array());
            if ($this->google_recaptcha_enabled()) {
                $action_attr = ($global_settings['recaptcha_mode'] ?? 'enterprise') === 'enterprise' ? ' data-action="' . esc_attr($global_settings['recaptcha_action'] ?? 'WEBFORM_SUBMIT') . '"' : '';
                echo '<div class="webform-field webform-field-captcha ' . esc_attr($field_class) . '"' . $condition_attr . '><div class="g-recaptcha" data-sitekey="' . esc_attr($global_settings['recaptcha_site_key']) . '"' . $action_attr . '></div><span class="webform-error" id="' . esc_attr($describedby) . '"></span></div>';
                return;
            }
            $first = wp_rand(2, 9);
            $second = wp_rand(1, 9);
            $answer = $first + $second;
            $token = base64_encode($first . ':' . $second . ':' . wp_create_nonce('webform_captcha_' . $field['id'] . '_' . $answer));
            ?>
            <div class="webform-field webform-field-captcha <?php echo esc_attr($field_class); ?>"<?php echo $condition_attr; ?>>
                <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html(sprintf(__('%1$d + %2$d = ?', 'formorbit'), $first, $second)); ?> <span aria-hidden="true">*</span></label>
                <input type="number" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" required>
                <input type="hidden" name="captcha_tokens[<?php echo esc_attr($field['id']); ?>]" value="<?php echo esc_attr($token); ?>">
                <span class="webform-error" id="<?php echo esc_attr($describedby); ?>"></span>
            </div>
            <?php
            return;
        }
        if ($field['type'] === 'rating') {
            $rating_max = min(10, max(3, absint($field['rating_max'] ?? 5)));
            $rating_icon = in_array(($field['rating_icon'] = $field['rating_icon'] ?? 'star'), array('star', 'heart', 'circle', 'number'), true) ? $field['rating_icon'] : 'star';
            $rating_size = in_array(($field['rating_size'] = $field['rating_size'] ?? 'md'), array('sm', 'md', 'lg', 'xl'), true) ? $field['rating_size'] : 'md';
            $rating_color = sanitize_hex_color($field['rating_color'] ?? '') ?: '';
            $paths = array(
                'star' => 'M12 2.6l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.4l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9z',
                'heart' => 'M12 21s-7.5-4.6-9.6-9.4C.9 8.1 3 4.5 6.6 4.5c2.1 0 3.6 1.2 4.4 2.6.8-1.4 2.3-2.6 4.4-2.6 3.6 0 5.7 3.6 4.2 7.1C19.5 16.4 12 21 12 21z',
                'circle' => 'M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17z',
            );
            ?>
            <fieldset class="webform-field webform-field-rating <?php echo esc_attr($field_class); ?>"<?php echo $condition_attr; ?>><legend<?php echo $label_class; ?>><?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php if ($required) : ?> <span aria-hidden="true">*</span><?php endif; ?></legend>
                <div class="webform-rating-wrap"><div class="webform-rating webform-rating-<?php echo esc_attr($rating_icon . ' webform-rating-' . $rating_size); ?>"<?php echo $rating_color ? ' style="--wf-rating-color:' . esc_attr($rating_color) . '"' : ''; ?>>
                    <?php for ($rating = 1; $rating <= $rating_max; $rating++) : ?><input id="<?php echo esc_attr($id . '-' . $rating); ?>" type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($rating); ?>" aria-describedby="<?php echo esc_attr($describedby); ?>"<?php echo $required && $rating === 1 ? ' required' : ''; ?>><label for="<?php echo esc_attr($id . '-' . $rating); ?>" title="<?php echo esc_attr(sprintf(__('%1$d of %2$d', 'formorbit'), $rating, $rating_max)); ?>"><span class="screen-reader-text"><?php echo esc_html(sprintf(__('%1$d of %2$d', 'formorbit'), $rating, $rating_max)); ?></span><?php if ($rating_icon === 'number') : ?><span class="webform-rating-number" aria-hidden="true"><?php echo esc_html($rating); ?></span><?php else : ?><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="<?php echo esc_attr($paths[$rating_icon]); ?>"/></svg><?php endif; ?></label><?php endfor; ?>
                </div>
                <?php if (!empty($field['rating_low_label']) || !empty($field['rating_high_label'])) : ?><div class="webform-rating-scale" aria-hidden="true"><span><?php echo esc_html($field['rating_low_label'] ?? ''); ?></span><span><?php echo esc_html($field['rating_high_label'] ?? ''); ?></span></div><?php endif; ?></div>
                <span class="webform-error" id="<?php echo esc_attr($describedby); ?>"></span>
            </fieldset>
            <?php
            return;
        }
        ?>
        <div class="webform-field webform-field-<?php echo esc_attr($field['type'] . ' ' . $field_class); ?>"<?php echo $condition_attr; ?>>
            <label for="<?php echo esc_attr($id); ?>"<?php echo $label_class; ?>><?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php if ($required) : ?> <span aria-hidden="true">*</span><?php endif; ?></label>
            <?php if ($field['type'] === 'textarea') : ?>
                <textarea id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" rows="<?php echo esc_attr(min(30, max(2, absint($field['rows'] ?? 5)))); ?>" maxlength="10000" aria-describedby="<?php echo esc_attr($describedby); ?>" placeholder="<?php echo esc_attr($field['placeholder']); ?>"<?php echo $required; ?>></textarea>
            <?php elseif ($field['type'] === 'select') : ?>
                <select id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" aria-describedby="<?php echo esc_attr($describedby); ?>"<?php echo $required; ?>><option value=""><?php esc_html_e('Select an option', 'formorbit'); ?></option><?php foreach ($field['options'] as $option) : ?><option value="<?php echo esc_attr($option); ?>"><?php echo esc_html($option); ?></option><?php endforeach; ?></select>
            <?php elseif ($field['type'] === 'file') : ?>
                <input type="file" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" accept="<?php echo esc_attr(implode(',', array_map(function ($ext) { return '.' . trim($ext); }, explode(',', $field['allowed_extensions'])))); ?>" aria-describedby="<?php echo esc_attr($describedby); ?>"<?php echo $required; ?>>
                <small><?php echo esc_html(sprintf(__('Allowed: %1$s. Maximum: %2$d MB.', 'formorbit'), $field['allowed_extensions'], $field['max_size'])); ?></small>
            <?php elseif ($field['type'] === 'slider') : ?>
                <?php
                $slider_min = (float) $field['min'];
                $slider_max = max($slider_min + 0.01, (float) $field['max']);
                $slider_value = isset($field['slider_default']) && $field['slider_default'] !== '' ? min($slider_max, max($slider_min, (float) $field['slider_default'])) : $slider_min;
                $slider_prefix = (string) ($field['slider_prefix'] ?? '');
                $slider_suffix = (string) ($field['slider_suffix'] ?? '');
                $slider_fill = round(($slider_value - $slider_min) / ($slider_max - $slider_min) * 100, 2);
                $slider_format = function ($number) { return rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.'); };
                ?>
                <div class="webform-slider" data-prefix="<?php echo esc_attr($slider_prefix); ?>" data-suffix="<?php echo esc_attr($slider_suffix); ?>" style="--wf-fill:<?php echo esc_attr($slider_fill); ?>%">
                    <output class="webform-slider-value" for="<?php echo esc_attr($id); ?>" aria-hidden="true"><?php echo esc_html($slider_prefix . $slider_format($slider_value) . $slider_suffix); ?></output>
                    <input type="range" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" min="<?php echo esc_attr($slider_min); ?>" max="<?php echo esc_attr($slider_max); ?>" step="<?php echo esc_attr($field['step']); ?>" value="<?php echo esc_attr($slider_value); ?>" aria-valuetext="<?php echo esc_attr($slider_prefix . $slider_format($slider_value) . $slider_suffix); ?>" aria-describedby="<?php echo esc_attr($describedby); ?>"<?php echo $required; ?>>
                    <?php if (($field['slider_show_bounds'] ?? true) !== false) : ?><div class="webform-slider-bounds" aria-hidden="true"><span><?php echo esc_html($slider_prefix . $slider_format($slider_min) . $slider_suffix); ?></span><span><?php echo esc_html($slider_prefix . $slider_format($slider_max) . $slider_suffix); ?></span></div><?php endif; ?>
                </div>
            <?php else : ?>
                <?php $type = in_array($field['type'], array('email', 'number', 'date', 'time', 'url'), true) ? $field['type'] : ($field['type'] === 'phone' ? 'tel' : 'text'); ?>
                <?php $date_bounds = $type === 'date' ? $this->date_bounds($field) : array('', ''); ?>
                <input type="<?php echo esc_attr($type); ?>" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" <?php echo in_array($type, array('text', 'email', 'tel'), true) ? 'maxlength="1000"' : ($type === 'number' ? 'step="any" inputmode="decimal"' : ''); ?><?php if ($date_bounds[0]) : ?> min="<?php echo esc_attr($date_bounds[0]); ?>"<?php endif; ?><?php if ($date_bounds[1]) : ?> max="<?php echo esc_attr($date_bounds[1]); ?>"<?php endif; ?> aria-describedby="<?php echo esc_attr($describedby); ?>" placeholder="<?php echo esc_attr($field['placeholder']); ?>"<?php if (($field['default_value'] ?? '') !== '' && in_array($type, array('text', 'number', 'email', 'url', 'tel'), true)) : ?> value="<?php echo esc_attr($field['default_value']); ?>"<?php endif; ?><?php echo $required; ?>>
            <?php endif; ?>
            <span class="webform-error" id="<?php echo esc_attr($describedby); ?>"></span>
        </div>
        <?php
    }

    private function is_supported_field_type($type) {
        $base_types = array('name', 'text', 'email', 'textarea', 'select', 'radio', 'checkbox', 'number', 'date', 'time', 'phone', 'url', 'file', 'consent', 'poll', 'quiz', 'rating', 'slider', 'hidden', 'html', 'captcha', 'heading');
        $allowed_types = array_unique(array_merge($base_types, (array) apply_filters('webform_allowed_field_types', $base_types)));
        return in_array($type, $allowed_types, true);
    }

    /**
     * Issue a current token for a publicly available form, outside page caches.
     * This read-only endpoint must work when the page's nonce has expired.
     */
    public function submission_token() {
        nocache_headers();
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if (!$form_id || get_post_type($form_id) !== 'webform_form' || get_post_status($form_id) !== 'publish') {
            wp_send_json_error(array('message' => __('This form is unavailable.', 'formorbit')), 404);
        }
        $settings = (array) get_post_meta($form_id, '_webform_settings', true);
        $error = $this->availability_error($form_id, $settings);
        if ($error) {
            wp_send_json_error(array('message' => $error), 403);
        }
        wp_send_json_success(array('nonce' => wp_create_nonce('webform_submit_' . $form_id)));
    }

    public function submit() {
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if (!$form_id || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'] ?? '')), 'webform_submit_' . $form_id)) {
            wp_send_json_error(array('code' => 'formorbit_session_expired', 'message' => __('Your session expired. Please try submitting again.', 'formorbit')), 403);
        }
        if (!empty($_POST['website'])) {
            wp_send_json_success(array('message' => __('Thanks! Your response has been submitted.', 'formorbit')));
        }
        $started_at = isset($_POST['started_at']) ? absint($_POST['started_at']) : 0;
        if (!$started_at || time() - $started_at < 2) {
            wp_send_json_success(array('message' => __('Thanks! Your response has been submitted.', 'formorbit')));
        }
        $rate_key = 'webform_rate_' . md5($form_id . '|' . $this->client_ip());
        $rate_count = (int) get_transient($rate_key);
        $rate_limit = max(1, (int) apply_filters('webform_rate_limit', 20, $form_id));
        if ($rate_count >= $rate_limit) {
            wp_send_json_error(array('message' => __('Too many submissions. Please wait and try again.', 'formorbit')), 429);
        }
        set_transient($rate_key, $rate_count + 1, MINUTE_IN_SECONDS * 10);
        $schema = get_post_meta($form_id, '_webform_schema', true);
        if (!$schema || get_post_status($form_id) !== 'publish') {
            wp_send_json_error(array('message' => __('This form is unavailable.', 'formorbit')), 404);
        }
        $settings = get_post_meta($form_id, '_webform_settings', true);
        $availability_error = $this->availability_error($form_id, $settings);
        if ($availability_error) {
            wp_send_json_error(array('message' => $availability_error), 403);
        }
        $posted = isset($_POST['fields']) && is_array($_POST['fields'])
            ? map_deep(wp_unslash($_POST['fields']), 'sanitize_textarea_field')
            : array();
        $data = array();
        $errors = array();
        $uploaded_urls = array();
        $quiz_score = 0;
        $quiz_total = 0;
        $poll_answers = array();
        foreach ($schema as $stage) {
            foreach ($stage['fields'] as $field) {
                if (!$this->is_supported_field_type($field['type'] ?? '')) continue;
                if (in_array($field['type'], array('heading', 'html'), true) || !apply_filters('webform_process_field', true, $field, $form_id)) continue;
                if (!$this->condition_passes($field['condition'] ?? array(), $posted)) continue;
                $value = $posted[$field['id']] ?? '';
                if ($field['type'] === 'captcha' && $this->google_recaptcha_enabled()) $value = '__recaptcha__';
                if ($field['type'] === 'file') $value = !empty($_FILES['fields']['name'][$field['id']]) ? '__pending_upload__' : '';
                $value = apply_filters('webform_raw_submission_value', $value, $field, $form_id, $posted);
                $name_incomplete = false;
                if ($field['type'] === 'name') {
                    $format_parts = array(
                        'full' => array('full'), 'first' => array('first'), 'middle' => array('middle'), 'last' => array('last'),
                        'first_middle' => array('first', 'middle'), 'first_last' => array('first', 'last'),
                        'middle_last' => array('middle', 'last'), 'first_middle_last' => array('first', 'middle', 'last'),
                    );
                    $required_parts = $format_parts[$field['name_format'] ?? 'first_last'] ?? $format_parts['first_last'];
                    $submitted_parts = array();
                    foreach ($required_parts as $part) $submitted_parts[$part] = is_array($value) ? sanitize_text_field($value[$part] ?? '') : '';
                    $name_incomplete = !empty($field['required']) && in_array('', $submitted_parts, true);
                    $value = trim(implode(' ', $submitted_parts));
                }
                if ($field['type'] === 'phone' && is_array($value)) {
                    $country_codes = array_map(function ($prefix) { return ltrim($prefix, '+'); }, formorbit_phone_countries());
                    $country = strtoupper(sanitize_key($value['country'] ?? ($field['phone_country'] ?? 'US')));
                    $raw_number = trim((string) ($value['number'] ?? ''));
                    $digits = preg_replace('/\D+/', '', $raw_number);
                    $code = $country_codes[$country] ?? '1';
                    if (strpos($raw_number, '+') === 0 || strpos($digits, '00') === 0) {
                        // Visitor typed a full international number: keep their own calling code.
                        $digits = ltrim(strpos($raw_number, '+') === 0 ? $digits : substr($digits, 2), '0');
                        $value = $digits ? '+' . $digits : '';
                    } else {
                        $digits = ltrim($digits, '0');
                        if ($digits && strpos($digits, $code) === 0 && strlen($digits) > 10) $digits = substr($digits, strlen($code));
                        $value = $digits ? '+' . $code . $digits : '';
                    }
                }
                $value = is_array($value) ? array_slice(array_map('sanitize_text_field', $value), 0, 100) : substr(sanitize_textarea_field($value), 0, 10000);
                $date_error = $field['type'] === 'date' ? $this->date_validation_error($field, $value) : '';
                if ($name_incomplete) {
                    $errors[$field['id']] = sprintf(__('Enter a complete %s.', 'formorbit'), $field['label']);
                } elseif (!empty($field['required']) && (empty($value) && $value !== '0')) {
                    $errors[$field['id']] = sprintf(__('%s is required.', 'formorbit'), $field['label']);
                } elseif ($field['type'] === 'email' && $value && !is_email($value)) {
                    $errors[$field['id']] = __('Enter a valid email address.', 'formorbit');
                } elseif ($field['type'] === 'url' && $value && !wp_http_validate_url($value)) {
                    $errors[$field['id']] = __('Enter a valid URL.', 'formorbit');
                } elseif ($field['type'] === 'phone' && $value && !preg_match('/^\+[1-9][0-9]{7,14}$/', $value)) {
                    $errors[$field['id']] = __('Enter a valid international phone number.', 'formorbit');
                } elseif ($date_error) {
                    $errors[$field['id']] = $date_error;
                } elseif (in_array($field['type'], array('select', 'radio', 'poll', 'quiz'), true) && $value && !in_array($value, $field['options'], true)) {
                    $errors[$field['id']] = __('Select a valid option.', 'formorbit');
                } elseif ($field['type'] === 'checkbox' && array_diff((array) $value, $field['options'])) {
                    $errors[$field['id']] = __('Select valid options.', 'formorbit');
                } elseif ($field['type'] === 'captcha' && !$this->valid_captcha($field['id'], $value)) {
                    $errors[$field['id']] = __('The security answer is incorrect.', 'formorbit');
                } elseif ($field['type'] === 'rating' && $value && (!is_numeric($value) || $value < 1 || $value > min(10, max(3, absint($field['rating_max'] ?? 5))))) {
                    $errors[$field['id']] = __('Select a valid rating.', 'formorbit');
                }
                $custom_error = apply_filters('webform_validate_field', '', $value, $field, $form_id, $posted);
                if ($custom_error) $errors[$field['id']] = sanitize_text_field($custom_error);
                $data[$field['id']] = array('label' => $field['label'], 'value' => $value);
                if ($field['type'] === 'quiz') {
                    $points = max(1, absint($field['points'] ?? 1));
                    $quiz_total += $points;
                    if ($value !== '' && hash_equals((string) ($field['correct_answer'] ?? ''), (string) $value)) $quiz_score += $points;
                } elseif ($field['type'] === 'poll' && $value !== '') {
                    $poll_answers[$field['id']] = array('label' => $field['label'], 'value' => $value, 'options' => $field['options']);
                }
            }
        }
        if ($errors) {
            wp_send_json_error(array('message' => __('Please correct the highlighted fields.', 'formorbit'), 'errors' => $errors), 422);
        }
        // Upload only after every non-file field passes, preventing orphaned
        // files when another field causes validation to fail.
        foreach ($schema as $stage) {
            foreach ($stage['fields'] as $field) {
                if ($field['type'] !== 'file' || !$this->condition_passes($field['condition'] ?? array(), $posted)) continue;
                $upload = $this->handle_upload($field);
                if (is_wp_error($upload)) {
                    $errors[$field['id']] = $upload->get_error_message();
                    continue;
                }
                if ($upload) $uploaded_urls[] = $upload;
                $data[$field['id']] = array('label' => $field['label'], 'value' => $upload);
            }
        }
        if ($errors) {
            foreach ($uploaded_urls as $uploaded_url) {
                $uploads = wp_get_upload_dir();
                if (strpos($uploaded_url, $uploads['baseurl']) === 0) {
                    wp_delete_file($uploads['basedir'] . substr($uploaded_url, strlen($uploads['baseurl'])));
                }
            }
            wp_send_json_error(array('message' => __('Please correct the highlighted fields.', 'formorbit'), 'errors' => $errors), 422);
        }
        $entry_id = absint(apply_filters('webform_existing_entry_id', 0, $form_id, $posted));
        if (!$entry_id || get_post_type($entry_id) !== 'webform_entry') {
            $entry_id = wp_insert_post(array('post_type' => 'webform_entry', 'post_status' => 'private', 'post_title' => sprintf(__('Submission for %s', 'formorbit'), get_the_title($form_id))));
        } else {
            wp_update_post(array('ID' => $entry_id, 'post_title' => sprintf(__('Submission for %s', 'formorbit'), get_the_title($form_id))));
        }
        if (!$entry_id || is_wp_error($entry_id)) {
            wp_send_json_error(array('message' => __('We could not save your submission. Please try again.', 'formorbit')), 500);
        }
        update_post_meta($entry_id, '_webform_form_id', $form_id);
        update_post_meta($entry_id, '_webform_user_id', get_current_user_id());
        update_post_meta($entry_id, '_webform_data', $data);
        update_post_meta($entry_id, '_webform_entry_status', 'submitted');
        delete_post_meta($entry_id, '_webform_draft_token_hash');
        delete_post_meta($entry_id, '_webform_draft_expires');
        delete_post_meta($entry_id, '_webform_draft_values');
        delete_post_meta($entry_id, '_webform_draft_stage');
        if ($quiz_total) update_post_meta($entry_id, '_webform_quiz_score', array('score' => $quiz_score, 'total' => $quiz_total));
        $poll_results = array();
        foreach ($poll_answers as $field_id => $answer) {
            $meta_key = '_webform_poll_' . sanitize_key($field_id);
            $counts = (array) get_post_meta($form_id, $meta_key, true);
            foreach ($answer['options'] as $option) {
                if (!isset($counts[$option])) $counts[$option] = 0;
            }
            $counts[$answer['value']] = isset($counts[$answer['value']]) ? absint($counts[$answer['value']]) + 1 : 1;
            update_post_meta($form_id, $meta_key, $counts);
            $poll_results[] = array('label' => $answer['label'], 'counts' => $counts);
        }
        if (!empty($settings['notification_email']) && is_email($settings['notification_email'])) {
            $lines = array();
            foreach ($data as $item) $lines[] = $item['label'] . ': ' . formorbit_display_value($item['value']);
            wp_mail($settings['notification_email'], sprintf(__('New submission: %s', 'formorbit'), get_the_title($form_id)), implode("\n", $lines));
        }
        /**
         * Fires after an entry is stored and core notifications are dispatched.
         *
         * Premium and third-party add-ons can use this hook for email marketing,
         * payment fulfillment, automation, and CRM integrations.
         */
        do_action('webform_after_submission', $entry_id, $form_id, $data, $settings);
        $response = array(
            'message' => $settings['success_message'] ?? __('Thanks! Your response has been submitted.', 'formorbit'),
            'message_html' => wp_kses_post($settings['success_message'] ?? ''),
            'redirect_url' => ($settings['confirmation_type'] ?? 'message') === 'redirect' && !empty($settings['redirect_url']) ? $settings['redirect_url'] : '',
            'quiz' => $quiz_total ? array('score' => $quiz_score, 'total' => $quiz_total) : null,
            'polls' => $poll_results,
        );
        $response = apply_filters('webform_submission_response', $response, $entry_id, $form_id, $data, $settings);
        wp_send_json_success($response);
    }

    private function date_bounds($field) {
        $rule = in_array($field['date_rule'] ?? 'any', array('any', 'future', 'past', 'custom'), true) ? ($field['date_rule'] ?? 'any') : 'any';
        $today = current_time('Y-m-d');
        if ($rule === 'future') return array($today, '');
        if ($rule === 'past') return array('', $today);
        if ($rule !== 'custom') return array('', '');
        $minimum = preg_match('/^\d{4}-\d{2}-\d{2}$/', $field['date_min'] ?? '') ? $field['date_min'] : '';
        $maximum = preg_match('/^\d{4}-\d{2}-\d{2}$/', $field['date_max'] ?? '') ? $field['date_max'] : '';
        return array($minimum, $maximum);
    }

    private function date_validation_error($field, $value) {
        if ($value === '') return '';
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) return __('Enter a valid date.', 'formorbit');
        list($minimum, $maximum) = $this->date_bounds($field);
        if ($minimum && $value < $minimum) return sprintf(__('Choose a date on or after %s.', 'formorbit'), $minimum);
        if ($maximum && $value > $maximum) return sprintf(__('Choose a date on or before %s.', 'formorbit'), $maximum);
        return '';
    }

    private function condition_passes($condition, $posted) {
        if (empty($condition['enabled'])) return true;
        $rules = formorbit_condition_rules($condition);
        if (!$rules) return true;
        $results = array_map(function ($rule) use ($posted) { return $this->rule_passes($rule, $posted); }, $rules);
        $matched = ($condition['match'] ?? 'all') === 'any' ? in_array(true, $results, true) : !in_array(false, $results, true);
        return ($condition['action'] ?? 'show') === 'hide' ? !$matched : $matched;
    }

    private function rule_passes($rule, $posted) {
        $actual = $posted[$rule['field_id']] ?? '';
        $actual = is_array($actual) ? implode(', ', array_map('sanitize_text_field', array_filter($actual, 'is_scalar'))) : sanitize_text_field((string) $actual);
        $expected = (string) ($rule['value'] ?? '');
        switch ($rule['operator'] ?? 'equals') {
            case 'not_equals': return $actual !== $expected;
            case 'contains': return stripos($actual, $expected) !== false;
            case 'not_contains': return $expected === '' || stripos($actual, $expected) === false;
            case 'starts_with': return strpos(strtolower($actual), strtolower($expected)) === 0;
            case 'ends_with':
                $actual_text = strtolower($actual);
                $expected_text = strtolower($expected);
                return $expected_text === '' || substr($actual_text, -strlen($expected_text)) === $expected_text;
            case 'greater_than': return is_numeric($actual) && is_numeric($expected) && floatval($actual) > floatval($expected);
            case 'less_than': return is_numeric($actual) && is_numeric($expected) && floatval($actual) < floatval($expected);
            case 'not_empty': return $actual !== '';
            case 'empty': return $actual === '';
            default: return $actual === $expected;
        }
    }

    private function handle_upload($field) {
        if (empty($_FILES['fields']['name'][$field['id']])) return '';
        $file = array(
            'name' => sanitize_file_name($_FILES['fields']['name'][$field['id']]),
            'type' => sanitize_mime_type($_FILES['fields']['type'][$field['id']]),
            'tmp_name' => $_FILES['fields']['tmp_name'][$field['id']],
            'error' => absint($_FILES['fields']['error'][$field['id']]),
            'size' => absint($_FILES['fields']['size'][$field['id']]),
        );
        if ($file['error'] !== UPLOAD_ERR_OK) return new WP_Error('upload_error', __('The file could not be uploaded.', 'formorbit'));
        if ($file['size'] > absint($field['max_size']) * MB_IN_BYTES) return new WP_Error('file_size', __('The uploaded file is too large.', 'formorbit'));
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = array_filter(array_map('trim', explode(',', $field['allowed_extensions'])));
        if (!$extension || !in_array($extension, $allowed, true)) return new WP_Error('file_type', __('This file type is not allowed.', 'formorbit'));
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $uploaded = wp_handle_upload($file, array('test_form' => false));
        return !empty($uploaded['error']) ? new WP_Error('upload_error', $uploaded['error']) : esc_url_raw($uploaded['url']);
    }

    private function availability_error($form_id, $settings) {
        if (!empty($settings['require_login']) && !is_user_logged_in()) {
            return __('You must be logged in to submit this form.', 'formorbit');
        }
        $limit = absint($settings['submission_limit'] ?? 0);
        if ($limit) {
            $query = new WP_Query(array(
                'post_type' => 'webform_entry',
                'post_status' => 'private',
                'posts_per_page' => 1,
                'fields' => 'ids',
                'no_found_rows' => false,
                'meta_query' => array('relation' => 'AND', array('key' => '_webform_form_id', 'value' => $form_id), array('relation' => 'OR', array('key' => '_webform_entry_status', 'compare' => 'NOT EXISTS'), array('key' => '_webform_entry_status', 'value' => 'submitted'))),
            ));
            if ($query->found_posts >= $limit) {
                return !empty($settings['closed_message']) ? $settings['closed_message'] : __('This form is currently unavailable.', 'formorbit');
            }
        }
        return (string) apply_filters('webform_availability_error', '', $form_id, $settings);
    }

    private function valid_captcha($field_id, $value) {
        $settings = $this->recaptcha_settings();
        if ($this->google_recaptcha_enabled()) {
            $response_token = sanitize_text_field(wp_unslash($_POST['g-recaptcha-response'] ?? ''));
            if (!$response_token) return false;
            if ($settings['recaptcha_mode'] === 'enterprise') {
                $endpoint = add_query_arg('key', $settings['recaptcha_api_key'], 'https://recaptchaenterprise.googleapis.com/v1/projects/' . rawurlencode($settings['recaptcha_project_id']) . '/assessments');
                $response = wp_safe_remote_post($endpoint, array('timeout' => 10, 'headers' => array('Content-Type' => 'application/json; charset=utf-8'), 'body' => wp_json_encode(array('event' => array('token' => $response_token, 'siteKey' => $settings['recaptcha_site_key'], 'userAgent' => sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')), 'userIpAddress' => $this->client_ip(), 'expectedAction' => $settings['recaptcha_action'])))));
            } else {
                $response = wp_safe_remote_post('https://www.google.com/recaptcha/api/siteverify', array('timeout' => 10, 'body' => array('secret' => $settings['recaptcha_secret_key'], 'response' => $response_token, 'remoteip' => $this->client_ip())));
            }
            if (is_wp_error($response)) return false;
            $body = json_decode(wp_remote_retrieve_body($response), true);
            if ($settings['recaptcha_mode'] === 'enterprise') {
                $properties = (array) ($body['tokenProperties'] ?? array());
                $valid_action = !empty($properties['action']) && hash_equals($settings['recaptcha_action'], (string) $properties['action']);
                return !empty($properties['valid']) && $valid_action && $this->valid_recaptcha_hostname($properties['hostname'] ?? '');
            }
            return !empty($body['success']) && $this->valid_recaptcha_hostname($body['hostname'] ?? '');
        }
        $tokens = isset($_POST['captcha_tokens']) && is_array($_POST['captcha_tokens']) ? wp_unslash($_POST['captcha_tokens']) : array();
        $token = isset($tokens[$field_id]) ? sanitize_text_field($tokens[$field_id]) : '';
        $decoded = base64_decode($token, true);
        if (!$decoded) return false;
        $parts = explode(':', $decoded);
        if (count($parts) !== 3) return false;
        $answer = absint($parts[0]) + absint($parts[1]);
        return absint($value) === $answer && wp_verify_nonce($parts[2], 'webform_captcha_' . $field_id . '_' . $answer);
    }

    private function client_ip() {
        // REMOTE_ADDR is deliberately hashed before transient storage.
        return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
    }

    private function schema_has_type($schema, $type) {
        foreach ((array) $schema as $stage) foreach ((array) ($stage['fields'] ?? array()) as $field) if (($field['type'] ?? '') === $type) return true;
        return false;
    }

    private function google_recaptcha_enabled() {
        $settings = $this->recaptcha_settings();
        if (empty($settings['recaptcha_enabled']) || empty($settings['recaptcha_site_key'])) return false;
        if ($settings['recaptcha_mode'] === 'enterprise') return !empty($settings['recaptcha_project_id']) && !empty($settings['recaptcha_api_key']) && !empty($settings['recaptcha_action']);
        return !empty($settings['recaptcha_secret_key']);
    }

    private function recaptcha_settings() {
        return wp_parse_args((array) get_option('webform_global_settings', array()), array('recaptcha_enabled' => false, 'recaptcha_mode' => 'classic', 'recaptcha_site_key' => '', 'recaptcha_secret_key' => '', 'recaptcha_project_id' => '', 'recaptcha_api_key' => '', 'recaptcha_action' => 'WEBFORM_SUBMIT'));
    }

    private function valid_recaptcha_hostname($hostname) {
        $expected = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
        $actual = strtolower((string) $hostname);
        return $actual !== '' && ($actual === $expected || preg_replace('/^www\\./', '', $actual) === preg_replace('/^www\\./', '', $expected));
    }
}
