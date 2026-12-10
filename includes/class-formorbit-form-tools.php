<?php
defined('ABSPATH') || exit;

class FormOrbit_Form_Tools {
    public function __construct() {
        add_action('admin_menu', array($this, 'menu'), 20);
        add_action('admin_post_formorbit_export_form', array($this, 'export_form'), 10, 1);
        add_action('admin_post_formorbit_pro_export_form', array($this, 'export_form'), 10, 1);
        add_action('admin_post_webform_pro_export_form', array($this, 'export_form'), 10, 1);
        add_action('admin_post_formorbit_pro_import_url', array($this, 'import_public_url'), 10, 1);
        add_action('wp_ajax_formorbit_analyze_public_form', array($this, 'ajax_analyze_public_form'));
        add_action('webform_import_export_tools', array($this, 'export_tools'), 10, 1);
        add_action('webform_builder_property_tabs', array($this, 'builder_settings_tab'), 10, 1);
        add_action('webform_builder_property_panels', array($this, 'builder_settings_panel'), 10, 1);
        add_action('wp_ajax_formorbit_pro_save_theme', array($this, 'save_theme'), 10, 1);
        add_action('wp_ajax_formorbit_pro_delete_theme', array($this, 'delete_theme'), 10, 1);
        add_action('wp_ajax_webform_pro_save_theme', array($this, 'save_theme'), 10, 1);
        add_action('wp_ajax_webform_pro_delete_theme', array($this, 'delete_theme'), 10, 1);
        add_action('webform_confirmation_message_editor', array($this, 'rich_confirmation_editor'), 10, 1);
        add_action('webform_builder_confirmation_controls', array($this, 'confirmation_controls'), 10, 2);
        add_filter('webform_sanitize_form_settings', array($this, 'sanitize_form_settings'), 15, 3);
        add_action('webform_after_submission', array($this, 'user_notification'), 15, 4);
        add_action('webform_after_submission', array($this, 'submission_messages'), 20, 4);
        add_action('formorbit_pro_followup', array($this, 'send_followup'), 10, 2);
        add_action('webform_builder_access_controls', array($this, 'access_controls'), 10, 2);
        add_filter('webform_availability_error', array($this, 'availability_error'), 10, 3);
        add_filter('webform_can_export_forms', '__return_true');
        add_action('admin_enqueue_scripts', array($this, 'assets'), 15);
        add_filter('webform_admin_script_data', array($this, 'script_data'));
    }
    public function menu() {
        add_submenu_page('formorbit', __('Import Public Form', 'formorbit'), __('Import Public Form', 'formorbit'), 'manage_options', 'formorbit-import-url', array($this, 'public_import_page'), 2);
    }
    public function assets($hook = '') {
        if (strpos((string) $hook, 'formorbit-import-url') !== false) {
            wp_enqueue_script('formorbit-import-url', WEBFORM_URL . 'assets/js/import-url.js', array(), WEBFORM_VERSION, true);
            wp_localize_script('formorbit-import-url', 'FormOrbitImportUrl', array('ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('formorbit_pro_import_url'), 'types' => $this->import_type_labels()));
        }
        if (!wp_script_is('webform-admin', 'enqueued')) return;
        wp_enqueue_style('formorbit-advanced-admin', WEBFORM_URL . 'assets/advanced/admin.css', array('webform-builder-layout'), WEBFORM_VERSION);
        wp_enqueue_style('formorbit-advanced-preview', WEBFORM_URL . 'assets/advanced/public.css', array('webform-public-preview'), WEBFORM_VERSION);
        wp_enqueue_script('webform-pro-admin', WEBFORM_URL . 'assets/advanced/admin.js', array('webform-admin'), WEBFORM_VERSION, true);
        wp_enqueue_editor();
    }
    public function script_data($data) {
        $data['proStyling'] = true;
        $data['savedThemes'] = (array) get_option('webform_pro_saved_themes', array());
        return $data;
    }
    public function public_import_page() {
        if (!current_user_can('manage_options')) return;
        $error = isset($_GET['fo_import_error']) ? sanitize_text_field(wp_unslash($_GET['fo_import_error'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ?>
        <div class="wrap webform-wrap fo-import-url-page">
            <div class="webform-page-head"><div><h1><?php esc_html_e('Import Public Form', 'formorbit'); ?></h1><p><?php esc_html_e('Turn a form on any public web page into an editable FormOrbit form.', 'formorbit'); ?></p></div><div class="fo-page-actions"><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-tools')); ?>"><?php esc_html_e('Import & Export', 'formorbit'); ?></a></div></div>
            <?php if ($error) : ?><div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div><?php endif; ?>
            <div class="fo-import-grid">
                <section class="webform-settings-card fo-import-step" aria-labelledby="fo-import-step1">
                    <span class="fo-step-num">1</span>
                    <h2 id="fo-import-step1"><?php esc_html_e('Find the form', 'formorbit'); ?></h2>
                    <form id="fo-import-analyze" novalidate>
                        <label for="fo-import-source"><?php esc_html_e('Page address', 'formorbit'); ?></label>
                        <div class="fo-import-row"><input type="url" id="fo-import-source" name="source_url" required placeholder="https://example.com/contact/" autocomplete="url" inputmode="url" aria-describedby="fo-import-source-help fo-import-status"><button class="button button-primary" type="submit"><?php esc_html_e('Detect fields', 'formorbit'); ?></button></div>
                        <p class="description" id="fo-import-source-help"><?php esc_html_e('Use the full address of the page that shows the form, starting with https://.', 'formorbit'); ?></p>
                    </form>
                    <div id="fo-import-status" class="fo-import-status" role="status" aria-live="polite"></div>
                </section>
                <aside class="webform-settings-card fo-import-help">
                    <h2><?php esc_html_e('How it works', 'formorbit'); ?></h2>
                    <ol>
                        <li><?php esc_html_e('FormOrbit downloads the page once, the way a visitor would, and reads its HTML forms.', 'formorbit'); ?></li>
                        <li><?php esc_html_e('You review every detected field: rename it, change its type, mark it required or leave it out.', 'formorbit'); ?></li>
                        <li><?php esc_html_e('A new form opens in the builder. Nothing is sent to the original site.', 'formorbit'); ?></li>
                    </ol>
                    <h3><?php esc_html_e('Good to know', 'formorbit'); ?></h3>
                    <ul>
                        <li><?php esc_html_e('Only public pages work. Pages behind a login, paywall or bot protection cannot be read.', 'formorbit'); ?></li>
                        <li><?php esc_html_e('Forms drawn entirely by JavaScript (HubSpot, Typeform and similar embeds) are not in the page HTML and cannot be detected.', 'formorbit'); ?></li>
                        <li><?php esc_html_e('Passwords, card details, file uploads, hidden security tokens and scripts are never imported.', 'formorbit'); ?></li>
                        <li><?php esc_html_e('Import only forms you own or have permission to reuse.', 'formorbit'); ?></li>
                    </ul>
                </aside>
            </div>
            <section class="webform-settings-card fo-import-step fo-import-review" id="fo-import-review" hidden aria-labelledby="fo-import-step2">
                <span class="fo-step-num">2</span>
                <h2 id="fo-import-step2"><?php esc_html_e('Review fields', 'formorbit'); ?></h2>
                <div class="fo-import-choose" hidden><label for="fo-import-which"><?php esc_html_e('This page has several forms. Import:', 'formorbit'); ?></label><select id="fo-import-which"></select></div>
                <form id="fo-import-create" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                    <input type="hidden" name="action" value="formorbit_pro_import_url"><?php wp_nonce_field('formorbit_pro_import_url'); ?>
                    <input type="hidden" name="source_url"><input type="hidden" name="mapping">
                    <label for="fo-import-name"><?php esc_html_e('Form name', 'formorbit'); ?></label><input type="text" id="fo-import-name" name="form_name" maxlength="200" class="regular-text">
                    <div class="fo-import-table-wrap"><table class="widefat fo-import-table"><thead><tr><th scope="col"><?php esc_html_e('Include', 'formorbit'); ?></th><th scope="col"><?php esc_html_e('Label', 'formorbit'); ?></th><th scope="col"><?php esc_html_e('Field type', 'formorbit'); ?></th><th scope="col"><?php esc_html_e('Required', 'formorbit'); ?></th><th scope="col"><?php esc_html_e('Detected', 'formorbit'); ?></th></tr></thead><tbody></tbody></table></div>
                    <p class="fo-import-actions"><button class="button button-primary" type="submit"><?php esc_html_e('Create form and open builder', 'formorbit'); ?></button><span class="fo-import-summary" aria-live="polite"></span></p>
                </form>
            </section>
        </div>
        <?php
    }

    private function import_type_labels() {
        return array('text' => __('Text', 'formorbit'), 'name' => __('Name', 'formorbit'), 'email' => __('Email', 'formorbit'), 'phone' => __('Phone', 'formorbit'), 'url' => __('Website', 'formorbit'), 'textarea' => __('Long text', 'formorbit'), 'number' => __('Number', 'formorbit'), 'date' => __('Date', 'formorbit'), 'time' => __('Time', 'formorbit'), 'select' => __('Dropdown', 'formorbit'), 'radio' => __('Radio', 'formorbit'), 'checkbox' => __('Checkboxes', 'formorbit'), 'consent' => __('Consent', 'formorbit'));
    }

    public function ajax_analyze_public_form() {
        if (!current_user_can('manage_options')) wp_send_json_error(array('message' => __('Permission denied.', 'formorbit')), 403);
        check_ajax_referer('formorbit_pro_import_url', 'nonce');
        $result = $this->analyze_public_url(wp_unslash($_POST['source_url'] ?? ''));
        if (is_wp_error($result)) wp_send_json_error(array('message' => $result->get_error_message(), 'code' => $result->get_error_code()), 400);
        wp_send_json_success($result);
    }

    /**
     * Downloads a public page and lists its forms and their importable fields.
     *
     * @return array|WP_Error
     */
    public function analyze_public_url($raw_url) {
        $url = esc_url_raw(trim((string) $raw_url), array('http', 'https'));
        if (!$url || !wp_http_validate_url($url)) return new WP_Error('invalid_url', __('Enter a complete public address starting with http:// or https://, for example https://example.com/contact/.', 'formorbit'));
        $response = wp_safe_remote_get($url, array('timeout' => 15, 'redirection' => 3, 'limit_response_size' => 2 * MB_IN_BYTES, 'user-agent' => 'Mozilla/5.0 (compatible; FormOrbit/' . WEBFORM_VERSION . '; +' . home_url('/') . ')'));
        if (is_wp_error($response)) return new WP_Error('unreachable', __('The page could not be reached. Check the address, and that the site is online and publicly accessible from this server.', 'formorbit'));
        $status = (int) wp_remote_retrieve_response_code($response);
        if (in_array($status, array(401, 403), true)) return new WP_Error('blocked', sprintf(__('The site refused the request (HTTP %d). The page may require a login or block automated access.', 'formorbit'), $status));
        if ($status === 404) return new WP_Error('not_found', __('That page does not exist (HTTP 404). Copy the address directly from the browser bar.', 'formorbit'));
        if ($status === 429) return new WP_Error('rate_limited', __('The site is limiting requests right now (HTTP 429). Try again in a few minutes.', 'formorbit'));
        if ($status !== 200) return new WP_Error('http_error', sprintf(__('The site answered with HTTP %d instead of the page.', 'formorbit'), $status));
        $type = (string) wp_remote_retrieve_header($response, 'content-type');
        if ($type && stripos($type, 'html') === false) return new WP_Error('not_html', __('That address is not a web page (it returned a file or data). Use the address of the page that shows the form.', 'formorbit'));
        $html = (string) wp_remote_retrieve_body($response);
        if ($html === '' || !class_exists('DOMDocument')) return new WP_Error('empty', __('The page was empty, so there was nothing to import.', 'formorbit'));
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        if (!$loaded) return new WP_Error('unreadable', __('The page HTML could not be read.', 'formorbit'));
        $title_node = $dom->getElementsByTagName('title')->item(0);
        $title = trim(sanitize_text_field($title_node ? $title_node->textContent : ''));
        $forms = array();
        $login_only = 0;
        foreach ($dom->getElementsByTagName('form') as $index => $form_node) {
            $parsed = $this->parse_html_form($dom, $form_node);
            if ($parsed['password'] && count($parsed['fields']) <= 2) { $login_only++; continue; }
            if (!$parsed['fields']) continue;
            $name = sanitize_text_field($form_node->getAttribute('aria-label') ?: $form_node->getAttribute('name') ?: $form_node->getAttribute('id'));
            $forms[] = array('index' => $index, 'name' => $name ? ucwords(str_replace(array('-', '_'), ' ', $name)) : sprintf(__('Form %d', 'formorbit'), count($forms) + 1), 'fields' => $parsed['fields']);
        }
        if (!$forms) {
            if ($login_only) return new WP_Error('login_form', __('The only form on this page is a sign-in form. FormOrbit does not import login or password forms.', 'formorbit'));
            if (preg_match('/hsforms|hbspt|typeform|jotform|tally\.so|forms\.office|docs\.google\.com\/forms|wufoo|cognitoforms|paperform/i', $html)) return new WP_Error('script_form', __('This page loads its form with JavaScript from another service (for example HubSpot, Typeform or Google Forms), so the fields are not in the page HTML. Open the form provider directly, or rebuild it from a template.', 'formorbit'));
            return new WP_Error('no_form', __('No importable form was found on this page. If the form appears only after clicking a button, use the address of the page where it is shown.', 'formorbit'));
        }
        // Largest form first: usually the one the user means.
        usort($forms, function ($a, $b) { return count($b['fields']) <=> count($a['fields']); });
        return array('url' => $url, 'title' => $title ?: wp_parse_url($url, PHP_URL_HOST), 'forms' => $forms);
    }

    private function parse_html_form($dom, $form) {
        $labels = array();
        foreach ($form->getElementsByTagName('label') as $label) {
            if ($label->getAttribute('for')) $labels[$label->getAttribute('for')] = trim(preg_replace('/\s+/', ' ', $label->textContent));
        }
        $fields = array();
        $password = false;
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('.//input|.//textarea|.//select', $form) as $node) {
            $tag = strtolower($node->nodeName);
            $input_type = strtolower($node->getAttribute('type') ?: ($tag === 'input' ? 'text' : $tag));
            if ($input_type === 'password') { $password = true; continue; }
            if (in_array($input_type, array('submit', 'button', 'reset', 'image', 'hidden', 'file', 'search'), true)) continue;
            if (preg_match('/(card|cc-|cvc|cvv|iban|captcha|honeypot|nonce|token)/i', $node->getAttribute('name') . ' ' . $node->getAttribute('autocomplete'))) continue;
            $name = $node->getAttribute('name');
            $id = $node->getAttribute('id');
            if (!$name && !$id) continue;
            $key = sanitize_key(preg_replace('/\[\]$/', '', $name ?: $id));
            $map = array('email' => 'email', 'number' => 'number', 'range' => 'number', 'date' => 'date', 'datetime-local' => 'date', 'time' => 'time', 'url' => 'url', 'tel' => 'phone', 'radio' => 'radio', 'checkbox' => 'checkbox');
            $type = $tag === 'textarea' ? 'textarea' : ($tag === 'select' ? 'select' : ($map[$input_type] ?? 'text'));
            $label = $labels[$id] ?? '';
            if ($label === '' && $node->parentNode && strtolower($node->parentNode->nodeName) === 'label') $label = trim(preg_replace('/\s+/', ' ', $node->parentNode->textContent));
            if ($label === '' && $node->getAttribute('aria-labelledby')) {
                $ref = $dom->getElementById($node->getAttribute('aria-labelledby'));
                if ($ref) $label = trim($ref->textContent);
            }
            if (in_array($type, array('radio', 'checkbox'), true)) {
                $group = $xpath->query('ancestor::fieldset[1]/legend', $node)->item(0);
                $option = $label !== '' ? $label : sanitize_text_field($node->getAttribute('value'));
                $label = $group ? trim(preg_replace('/\s+/', ' ', $group->textContent)) : '';
                $existing = null;
                foreach ($fields as $i => $candidate) if ($candidate['id'] === $key) { $existing = $i; break; }
                if ($existing !== null) { if ($option !== '') $fields[$existing]['options'][] = sanitize_text_field($option); continue; }
                if ($type === 'checkbox' && !$group && preg_match('/(agree|consent|terms|privacy|accept)/i', $option . ' ' . $key)) {
                    $fields[] = array('id' => $key, 'type' => 'consent', 'label' => sanitize_text_field($option), 'required' => $node->hasAttribute('required'), 'options' => array(), 'placeholder' => '', 'detected' => $input_type);
                    continue;
                }
                $fields[] = array('id' => $key, 'type' => $type, 'label' => sanitize_text_field($label ?: ucwords(str_replace(array('_', '-'), ' ', $key))), 'required' => $node->hasAttribute('required'), 'options' => $option !== '' ? array(sanitize_text_field($option)) : array(), 'placeholder' => '', 'detected' => $input_type);
                continue;
            }
            if ($label === '') $label = $node->getAttribute('aria-label') ?: $node->getAttribute('placeholder') ?: ucwords(str_replace(array('_', '-'), ' ', $key));
            $label = sanitize_text_field(rtrim(trim($label), '* :'));
            if ($type === 'text' && preg_match('/^(full_?name|your_?name|name|fullname)$/i', $key)) $type = 'name';
            if ($type === 'text' && preg_match('/e-?mail/i', $key . ' ' . $label)) $type = 'email';
            if ($type === 'text' && preg_match('/(phone|mobile|tel)\b/i', $key . ' ' . $label)) $type = 'phone';
            $options = array();
            if ($tag === 'select') foreach ($node->getElementsByTagName('option') as $option) { $text = sanitize_text_field(trim($option->textContent)); if ($text !== '' && $option->getAttribute('value') !== '') $options[] = $text; }
            $fields[] = array('id' => $key, 'type' => $type, 'label' => $label, 'required' => $node->hasAttribute('required') || $node->getAttribute('aria-required') === 'true', 'options' => $options, 'placeholder' => sanitize_text_field($node->getAttribute('placeholder')), 'detected' => $tag === 'input' ? $input_type : $tag);
        }
        return array('fields' => array_slice($fields, 0, 150), 'password' => $password);
    }

    public function builder_settings_tab() {
        echo '<button type="button" data-panel="integrations">' . esc_html__('Integrations', 'formorbit') . '</button>';
        echo '<button type="button" data-panel="settings">' . esc_html__('Settings', 'formorbit') . '</button>';
    }

    public function builder_settings_panel($form_id) {
        echo '<div class="webform-property-panel" data-panel="integrations"><h2>' . esc_html__('Integrations', 'formorbit') . '</h2>';
        if (has_action('webform_builder_integrations_panel')) {
            do_action('webform_builder_integrations_panel', $form_id);
        } else {
            echo '<p>' . esc_html__('All field, design, export, and form controls are included. Connect your forms to external services with FormOrbit Pro.', 'formorbit') . '</p>';
            foreach (array(__('CRM', 'formorbit') => 'GoHighLevel, HubSpot, Salesforce (Web-to-Lead), Zoho CRM, Pipedrive', __('Email marketing', 'formorbit') => 'Mailchimp, AWeber, Brevo, ActiveCampaign, Kit, GetResponse', __('Spreadsheets & files', 'formorbit') => 'Google Sheets, Airtable, Notion, Google Drive, Dropbox', __('Team chat & tasks', 'formorbit') => 'Slack, Microsoft Teams, Discord, Telegram, Trello, Asana, ClickUp, monday.com', __('Automation', 'formorbit') => 'Signed webhooks, n8n, Make, Zapier, Pabbly Connect', __('Payments', 'formorbit') => 'Stripe, PayPal, Square, Bank transfer', __('Calendars', 'formorbit') => 'Google Calendar, Outlook, Calendly, Cal.com, Acuity, Apple', __('SMS', 'formorbit') => 'Twilio, Vonage, MessageBird, Telnyx') as $category => $providers) echo '<details class="formorbit-integration-category"><summary>' . esc_html($category) . ' <span>Pro</span></summary><p>' . esc_html($providers) . '</p></details>';
            echo '<p><a class="button button-primary" href="https://www.webninjallc.com/plugins/formorbit/" target="_blank" rel="noopener noreferrer">' . esc_html__('Explore Pro integrations', 'formorbit') . '</a></p>';
        }
        echo '</div>';
        echo '<div class="webform-property-panel webform-pro-settings-panel" data-panel="settings"><h2>' . esc_html__('Form settings', 'formorbit') . '</h2><p class="description">' . esc_html__('Manage appearance, saved progress, and document delivery in one place.', 'formorbit') . '</p><div class="webform-pro-settings-sections"></div></div>';
    }

    public function export_tools($forms) {
        // do_action() unwraps a one-item array of objects, so a site with a single form receives the WP_Post itself.
        if ($forms instanceof WP_Post) $forms = array($forms);
        $forms = array_values(array_filter(is_array($forms) ? $forms : array(), function ($form) { return $form instanceof WP_Post && $form->post_type === 'webform_form'; }));
        ?>
        <form class="webform-settings-card webform-pro-export-card fo-export-card" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <input type="hidden" name="action" value="formorbit_pro_export_form">
            <?php wp_nonce_field('webform_pro_export_form'); ?>
            <h2><?php esc_html_e('Export forms', 'formorbit'); ?></h2>
            <p><?php esc_html_e('Download portable copies with pages, fields, logic, calculations, styling, confirmations and settings. API keys, tokens, webhook URLs and license details are never included.', 'formorbit'); ?></p>
            <?php if ($forms) : ?>
                <div class="fo-export-list-head"><label class="fo-export-all"><input type="checkbox" data-fo-export-all> <?php esc_html_e('Select all', 'formorbit'); ?></label><input type="search" class="fo-export-search" placeholder="<?php esc_attr_e('Filter forms…', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Filter forms', 'formorbit'); ?>"></div>
                <ul class="fo-export-list" role="list">
                    <?php foreach ($forms as $index => $form) : $schema = (array) get_post_meta($form->ID, '_webform_schema', true); $count = 0; foreach ($schema as $stage) $count += count((array) ($stage['fields'] ?? array())); ?>
                        <li><label><input type="checkbox" name="form_ids[]" value="<?php echo esc_attr($form->ID); ?>" <?php checked($index, 0); ?>><span class="fo-export-title"><?php echo esc_html($form->post_title ?: __('(Untitled form)', 'formorbit')); ?></span><small><?php echo esc_html(sprintf(_n('%d field', '%d fields', $count, 'formorbit'), $count) . ($form->post_status === 'draft' ? ' · ' . __('Draft', 'formorbit') : '')); ?></small></label></li>
                    <?php endforeach; ?>
                </ul>
                <p class="fo-export-count" aria-live="polite"></p>
                <label><?php esc_html_e('File format', 'formorbit'); ?><select name="format"><option value="json">JSON — <?php esc_html_e('recommended, supports several forms', 'formorbit'); ?></option><option value="xml">XML — <?php esc_html_e('one form', 'formorbit'); ?></option><option value="csv">CSV — <?php esc_html_e('one form', 'formorbit'); ?></option></select></label>
                <button class="button button-primary"><?php esc_html_e('Download export', 'formorbit'); ?></button>
            <?php else : ?>
                <p class="description"><?php esc_html_e('Create a form before exporting.', 'formorbit'); ?></p>
            <?php endif; ?>
        </form>
        <div class="webform-settings-card fo-import-url-link">
            <h2><?php esc_html_e('Import a form from a website', 'formorbit'); ?></h2>
            <p><?php esc_html_e('Turn a form on any public web page into an editable FormOrbit form, with a preview of every detected field before anything is created.', 'formorbit'); ?></p>
            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-import-url')); ?>"><?php esc_html_e('Open Import Public Form', 'formorbit'); ?></a>
        </div>
        <?php
    }

    /**
     * Removes credentials from exported settings. Anything that grants access to a
     * third-party account stays on this site.
     */
    public static function strip_secrets($settings) {
        $clean = array();
        foreach ((array) $settings as $key => $value) {
            if (is_string($key) && preg_match('/(secret|token|password|passwd|api_?key|apikey|private|signing|license|webhook_url|_sid$|auth)/i', $key)) continue;
            $clean[$key] = is_array($value) ? self::strip_secrets($value) : $value;
        }
        return $clean;
    }

    private function export_payload($form) {
        return array(
            'name' => $form->post_title,
            'status' => $form->post_status,
            'template' => (string) get_post_meta($form->ID, '_formorbit_template', true),
            'schema' => (array) get_post_meta($form->ID, '_webform_schema', true),
            'settings' => self::strip_secrets((array) get_post_meta($form->ID, '_webform_settings', true)),
        );
    }

    public function import_public_url() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('formorbit_pro_import_url');
        $back = admin_url('admin.php?page=formorbit-import-url');
        $mapping = json_decode((string) wp_unslash($_POST['mapping'] ?? ''), true);
        if (is_array($mapping)) {
            $fields = array();
            $allowed = array_keys($this->import_type_labels());
            foreach (array_slice($mapping, 0, 150) as $item) {
                if (!is_array($item) || empty($item['include'])) continue;
                $type = in_array($item['type'] ?? '', $allowed, true) ? $item['type'] : 'text';
                $field = array('id' => sanitize_key($item['id'] ?? '') ?: 'field_' . wp_generate_password(6, false, false), 'type' => $type, 'label' => sanitize_text_field($item['label'] ?? '') ?: __('Imported field', 'formorbit'), 'placeholder' => sanitize_text_field($item['placeholder'] ?? ''), 'required' => !empty($item['required']), 'options' => array_values(array_filter(array_map('sanitize_text_field', (array) ($item['options'] ?? array())))), 'style' => array('width' => '100'));
                if ($type === 'consent') $field['consent_text'] = $field['label'];
                if ($type === 'name') $field['name_format'] = 'full';
                if (in_array($type, array('select', 'radio', 'checkbox'), true) && !$field['options']) $field['options'] = array(__('Option 1', 'formorbit'), __('Option 2', 'formorbit'));
                $fields[] = $field;
            }
            $title = sanitize_text_field(wp_unslash($_POST['form_name'] ?? ''));
        } else {
            $result = $this->analyze_public_url(wp_unslash($_POST['source_url'] ?? ''));
            if (is_wp_error($result)) { wp_safe_redirect(add_query_arg('fo_import_error', rawurlencode($result->get_error_message()), $back)); exit; }
            $fields = array_map(function ($field) { unset($field['detected']); $field['style'] = array('width' => '100'); return $field; }, $result['forms'][0]['fields']);
            $title = $result['title'];
        }
        if (!$fields) { wp_safe_redirect(add_query_arg('fo_import_error', rawurlencode(__('Choose at least one field to import.', 'formorbit')), $back)); exit; }
        $seen = array();
        foreach ($fields as &$field) { $base = $field['id']; $n = 2; while (isset($seen[$field['id']])) $field['id'] = $base . '_' . $n++; $seen[$field['id']] = true; }
        unset($field);
        $form_id = wp_insert_post(array('post_type' => 'webform_form', 'post_status' => 'draft', 'post_title' => $title ?: __('Imported website form', 'formorbit')));
        if (!$form_id || is_wp_error($form_id)) wp_die(esc_html__('The imported form could not be created.', 'formorbit'));
        $schema = apply_filters('formorbit_sanitize_schema', array(array('id' => 'stage_imported', 'title' => __('Imported form', 'formorbit'), 'fields' => $fields)));
        update_post_meta($form_id, '_webform_schema', $schema);
        update_post_meta($form_id, '_webform_settings', array('success_message' => __('Thanks! Your response has been submitted.', 'formorbit'), 'notification_email' => get_option('admin_email'), 'confirmation_type' => 'message', 'style_preset' => 'modern', 'submit_label' => __('Submit', 'formorbit')));
        wp_safe_redirect(admin_url('admin.php?page=formorbit-builder&form_id=' . absint($form_id) . '&imported=public-url'));
        exit;
    }

    public function export_form() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied.', 'formorbit'), '', array('response' => 403));
        }
        check_admin_referer('webform_pro_export_form');
        $ids = array_filter(array_map('absint', (array) wp_unslash($_POST['form_ids'] ?? array())));
        if (!$ids && !empty($_POST['form_id'])) $ids = array(absint($_POST['form_id']));
        $forms = array();
        foreach (array_unique($ids) as $id) {
            $post = get_post($id);
            if ($post && $post->post_type === 'webform_form') $forms[] = $post;
        }
        if (!$forms) wp_die(esc_html__('Select at least one form to export.', 'formorbit'), '', array('response' => 400));
        $format = sanitize_key(wp_unslash($_POST['format'] ?? 'json'));
        if (!in_array($format, array('json', 'csv', 'xml'), true) || count($forms) > 1) $format = 'json';
        $date = wp_date('Y-m-d');
        $total = (int) wp_count_posts('webform_form')->publish + (int) wp_count_posts('webform_form')->draft;
        if (count($forms) === 1) {
            $filename = (sanitize_title($forms[0]->post_title) ?: 'form-' . $forms[0]->ID) . '-formorbit-' . $date . '.' . $format;
        } else {
            $filename = (count($forms) >= $total ? 'formorbit-all-forms-' : 'formorbit-' . count($forms) . '-forms-') . $date . '.json';
        }
        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        if (count($forms) > 1) {
            header('Content-Type: application/json; charset=utf-8');
            echo wp_json_encode(array('formorbit_export_version' => 2, 'webform_export_version' => 1, 'exported_at' => gmdate('c'), 'plugin_version' => WEBFORM_VERSION, 'forms' => array_map(array($this, 'export_payload'), $forms)), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            exit;
        }
        $form = $forms[0];
        $form_id = $form->ID;
        $payload = $this->export_payload($form);
        $schema = $payload['schema'];
        $settings = $payload['settings'];
        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            $output = fopen('php://output', 'w');
            fputcsv($output, array('form_name', 'stage_id', 'stage_title', 'field_id', 'field_type', 'label', 'placeholder', 'required', 'options', 'field_json', 'settings_json'));
            $first = true;
            foreach ($schema as $stage) {
                foreach ((array) ($stage['fields'] ?? array()) as $field) {
                    fputcsv($output, array($this->safe_csv($form->post_title), $stage['id'] ?? '', $this->safe_csv($stage['title'] ?? ''), $field['id'] ?? '', $field['type'] ?? 'text', $this->safe_csv($field['label'] ?? ''), $this->safe_csv($field['placeholder'] ?? ''), !empty($field['required']) ? '1' : '0', $this->safe_csv(implode('|', (array) ($field['options'] ?? array()))), wp_json_encode($field), $first ? wp_json_encode($settings) : ''));
                    $first = false;
                }
            }
            fclose($output);
            exit;
        }
        if ($format === 'xml') {
            header('Content-Type: application/xml; charset=utf-8');
            echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            echo '<webform-export version="1"><form><name>' . esc_xml($form->post_title) . '</name><settings>' . esc_xml(wp_json_encode($settings)) . '</settings><stages>';
            foreach ($schema as $stage) {
                echo '<stage id="' . esc_attr($stage['id'] ?? '') . '" title="' . esc_attr($stage['title'] ?? '') . '">';
                foreach ((array) ($stage['fields'] ?? array()) as $field) echo '<field>' . esc_xml(wp_json_encode($field)) . '</field>';
                echo '</stage>';
            }
            echo '</stages></form></webform-export>';
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo wp_json_encode(array('webform_export_version' => 1, 'formorbit_export_version' => 2, 'exported_at' => gmdate('c'), 'plugin_version' => WEBFORM_VERSION, 'form' => $payload), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function safe_csv($value) {
        $value = (string) $value;
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }

    public function rich_confirmation_editor($settings) {
        wp_editor(
            $settings['success_message'] ?? __('Thanks! Your response has been submitted.', 'formorbit'),
            'webform-success-message',
            array('textarea_rows' => 8, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true)
        );
    }

    public function confirmation_controls($form_id, $settings) {
        $schema = (array) get_post_meta($form_id, '_webform_schema', true);
        $email_fields = array();
        $phone_fields = array();
        foreach ($schema as $stage) {
            foreach ((array) ($stage['fields'] ?? array()) as $field) {
                if (($field['type'] ?? '') === 'email' && !empty($field['id'])) $email_fields[sanitize_key($field['id'])] = sanitize_text_field($field['label'] ?? $field['id']);
                if (($field['type'] ?? '') === 'phone' && !empty($field['id'])) $phone_fields[sanitize_key($field['id'])] = sanitize_text_field($field['label'] ?? $field['id']);
            }
        }
        $email_enabled = !empty($settings['user_notification_enabled']);
        $progress_enabled = !empty($settings['save_progress_enabled']);
        ?>
        <?php
        $pro_installed = defined('WEBFORM_PRO_FILE');
        $pro_active = (bool) apply_filters('formorbit_integrations_enabled', false);
        $sms_ready = $pro_active && (bool) apply_filters('formorbit_sms_ready', false);
        $followup_enabled = !empty($settings['followup_enabled']);
        $channel = $settings['followup_channel'] ?? 'email';
        ?>
        <div class="webform-confirmation-section webform-followup-section">
            <hr><h3><?php esc_html_e('Email follow-up', 'formorbit'); ?></h3>
            <label class="webform-check"><input type="checkbox" id="webform-followup-enabled" <?php checked($followup_enabled); ?>> <?php esc_html_e('Email the visitor again after a delay', 'formorbit'); ?></label>
            <div id="webform-followup-options" class="webform-dependent-options <?php echo $followup_enabled ? '' : 'is-disabled'; ?>">
                <label class="fo-inline-unit"><?php esc_html_e('Send after', 'formorbit'); ?><span class="fo-unit-input"><input type="number" id="webform-followup-delay" min="1" max="720" value="<?php echo esc_attr(absint($settings['followup_delay'] ?? 24)); ?>"><em><?php esc_html_e('hours', 'formorbit'); ?></em></span></label>
                <?php if ($sms_ready) : ?>
                <label><?php esc_html_e('Send by', 'formorbit'); ?><select id="webform-followup-channel"><option value="email" <?php selected($channel, 'email'); ?>><?php esc_html_e('Email', 'formorbit'); ?></option><option value="sms" <?php selected($channel, 'sms'); ?>><?php esc_html_e('SMS', 'formorbit'); ?></option><option value="both" <?php selected($channel, 'both'); ?>><?php esc_html_e('Email and SMS', 'formorbit'); ?></option></select></label>
                <?php endif; ?>
                <label><?php esc_html_e('Subject', 'formorbit'); ?><input type="text" id="webform-followup-subject" value="<?php echo esc_attr($settings['followup_subject'] ?? __('Following up on your {form_name} submission', 'formorbit')); ?>"></label>
                <label><?php esc_html_e('Message', 'formorbit'); ?><textarea id="webform-followup-message" rows="5"><?php echo esc_textarea($settings['followup_message'] ?? __('Thank you for contacting us. We are following up regarding submission #{entry_id}.', 'formorbit')); ?></textarea></label>
                <p class="description"><?php esc_html_e('Sent to the email field chosen under Visitor email. Uses WordPress cron, so it runs on the next site visit after the delay.', 'formorbit'); ?></p>
            </div>
        </div>
        <div class="webform-confirmation-section webform-notification-workflows">
            <hr><h3><?php esc_html_e('SMS notifications', 'formorbit'); ?></h3>
            <?php if (!$pro_active) : ?>
                <div class="fo-feature-gate">
                    <strong><?php esc_html_e('Text messages need FormOrbit Pro', 'formorbit'); ?></strong>
                    <p><?php echo $pro_installed ? esc_html__('Activate your Pro license to send SMS alerts to your team and confirmations to visitors through Twilio, Vonage, MessageBird or Telnyx.', 'formorbit') : esc_html__('Pro sends SMS alerts to your team and confirmations or follow-ups to visitors through Twilio, Vonage, MessageBird or Telnyx. Email confirmations and follow-ups stay free.', 'formorbit'); ?></p>
                    <a class="button" href="<?php echo esc_url(admin_url($pro_installed ? 'admin.php?page=formorbit-pro-license' : 'admin.php?page=formorbit-pro')); ?>"><?php echo $pro_installed ? esc_html__('Activate license', 'formorbit') : esc_html__('See what Pro adds', 'formorbit'); ?></a>
                    <?php if (!empty($settings['admin_sms_enabled']) || !empty($settings['user_sms_enabled'])) : ?><small><?php esc_html_e('Your saved SMS settings are kept and resume when Pro is active.', 'formorbit'); ?></small><?php endif; ?>
                </div>
            <?php elseif (!$sms_ready) : ?>
                <div class="fo-feature-gate is-setup">
                    <strong><span class="fo-status-dot"></span><?php esc_html_e('No SMS provider connected', 'formorbit'); ?></strong>
                    <p><?php esc_html_e('Add your Twilio, Vonage, MessageBird or Telnyx credentials and a sender number under Integrations, then return here to choose who receives texts.', 'formorbit'); ?></p>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-pro-integrations#sms')); ?>"><?php esc_html_e('Set up SMS', 'formorbit'); ?></a>
                </div>
            <?php else : ?>
                <p class="fo-connected"><span class="fo-status-dot is-on"></span><?php esc_html_e('SMS provider connected', 'formorbit'); ?></p>
                <label class="webform-check"><input type="checkbox" id="webform-admin-sms-enabled" <?php checked(!empty($settings['admin_sms_enabled'])); ?>> <?php esc_html_e('Text the admin number when a form is submitted', 'formorbit'); ?></label>
                <label class="webform-check"><input type="checkbox" id="webform-user-sms-enabled" <?php checked(!empty($settings['user_sms_enabled'])); ?>> <?php esc_html_e('Text a confirmation to the visitor', 'formorbit'); ?></label>
                <label id="webform-user-sms-options"><?php esc_html_e('Visitor phone field', 'formorbit'); ?><select id="webform-user-sms-phone-field"><option value=""><?php esc_html_e('First phone field automatically', 'formorbit'); ?></option><?php foreach ($phone_fields as $field_id => $label) : ?><option value="<?php echo esc_attr($field_id); ?>" <?php selected($settings['user_sms_phone_field'] ?? '', $field_id); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
                <label id="webform-immediate-sms-options"><?php esc_html_e('SMS message', 'formorbit'); ?><textarea id="webform-sms-message" rows="3"><?php echo esc_textarea($settings['sms_message'] ?? __('New {form_name} submission #{entry_id}.', 'formorbit')); ?></textarea></label>
            <?php endif; ?>
        </div>
        <div class="webform-confirmation-section webform-visitor-confirmation-section">
            <hr><h3><?php esc_html_e('Visitor confirmation email', 'formorbit'); ?> </h3>
            <label class="webform-check"><input type="checkbox" id="webform-user-notification-enabled" <?php checked($email_enabled); ?>> <?php esc_html_e('Email a personalized confirmation to the visitor', 'formorbit'); ?></label>
            <div id="webform-user-notification-options" class="webform-confirmation-options <?php echo $email_enabled ? '' : 'is-disabled'; ?>">
                <label><?php esc_html_e('Send to email field', 'formorbit'); ?><select id="webform-user-notification-email-field" data-saved="<?php echo esc_attr($settings['user_notification_email_field'] ?? ''); ?>"><option value=""><?php esc_html_e('First email field automatically', 'formorbit'); ?></option><?php foreach ($email_fields as $field_id => $label) : ?><option value="<?php echo esc_attr($field_id); ?>" <?php selected($settings['user_notification_email_field'] ?? '', $field_id); ?>><?php echo esc_html($label . ' (' . $field_id . ')'); ?></option><?php endforeach; ?></select><small><?php esc_html_e('Email fields added in the builder appear here automatically.', 'formorbit'); ?></small></label>
                <label><?php esc_html_e('Email subject', 'formorbit'); ?><input type="text" id="webform-user-notification-subject" value="<?php echo esc_attr($settings['user_notification_subject'] ?? __('We received your {form_name} submission', 'formorbit')); ?>"></label>
                <label><?php esc_html_e('Email template', 'formorbit'); ?></label>
                <?php wp_editor($settings['user_notification_body'] ?? __('<p>Thank you. We received your submission for <strong>{form_name}</strong>.</p>{all_fields}', 'formorbit'), 'webform-user-notification-body', array('textarea_rows' => 10, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true)); ?>
                <p class="description"><?php esc_html_e('Available smart tags: {form_name}, {entry_id}, {all_fields}, or any field ID such as {email}.', 'formorbit'); ?></p>
                <label class="webform-check"><input type="checkbox" id="webform-user-notification-pdf" <?php checked(!empty($settings['user_notification_pdf'])); ?>> <?php esc_html_e('Attach a PDF copy of the submission', 'formorbit'); ?></label>
            </div>
        </div>
        <div class="webform-confirmation-section webform-save-continue-section">
            <hr><h3><?php esc_html_e('Save & Continue', 'formorbit'); ?> </h3>
            <label class="webform-check"><input type="checkbox" id="webform-save-progress-enabled" <?php checked($progress_enabled); ?>> <?php esc_html_e('Allow visitors to save an unfinished form and resume later', 'formorbit'); ?></label>
            <div id="webform-save-progress-options" class="webform-pro-access-grid <?php echo $progress_enabled ? '' : 'is-disabled'; ?>">
                <label><?php esc_html_e('Resume link expires after', 'formorbit'); ?><input type="number" min="1" max="90" id="webform-save-progress-days" value="<?php echo esc_attr(absint($settings['save_progress_days'] ?? 30)); ?>"><small><?php esc_html_e('Days', 'formorbit'); ?></small></label>
                <label><?php esc_html_e('Save button label', 'formorbit'); ?><input type="text" id="webform-save-progress-label" value="<?php echo esc_attr($settings['save_progress_label'] ?? __('Save and continue later', 'formorbit')); ?>"></label>
            </div>
            <p class="description"><?php esc_html_e('The button appears beside the form navigation after this form is saved. Visitors with an email field receive a secure resume link.', 'formorbit'); ?></p>
        </div>
        <div class="webform-confirmation-section webform-admin-pdf-section">
            <hr><h3><?php esc_html_e('Admin PDF notification', 'formorbit'); ?> </h3>
            <label class="webform-check"><input type="checkbox" id="webform-pdf-notifications" <?php checked(!empty($settings['pdf_notifications'])); ?>> <?php esc_html_e('Email a PDF submission copy to the admin notification address', 'formorbit'); ?></label>
            <p class="description"><?php esc_html_e('The PDF is generated privately after submission and is never exposed through a public URL.', 'formorbit'); ?></p>
        </div>
        <?php
    }

    public function sanitize_form_settings($clean, $raw, $form_id = 0) {
        $clean['pdf_notifications'] = !empty($raw['pdf_notifications']);
        $clean['open_at'] = sanitize_text_field($raw['open_at'] ?? '');
        $clean['close_at'] = sanitize_text_field($raw['close_at'] ?? '');
        $clean['per_user_limit'] = min(1000, absint($raw['per_user_limit'] ?? 0));
        $roles = array_keys(wp_roles()->roles);
        $clean['allowed_roles'] = array_values(array_intersect((array) ($raw['allowed_roles'] ?? array()), $roles));
        $clean['hide_after_submit'] = !empty($raw['hide_after_submit']);
        $clean['save_progress_enabled'] = !empty($raw['save_progress_enabled']);
        $clean['save_progress_days'] = min(90, max(1, absint($raw['save_progress_days'] ?? 30)));
        $clean['save_progress_label'] = substr(sanitize_text_field($raw['save_progress_label'] ?? __('Save and continue later', 'formorbit')), 0, 80);
        $clean['user_notification_enabled'] = !empty($raw['user_notification_enabled']);
        $clean['user_notification_email_field'] = sanitize_key($raw['user_notification_email_field'] ?? '');
        $clean['user_notification_subject'] = substr(sanitize_text_field($raw['user_notification_subject'] ?? __('We received your {form_name} submission', 'formorbit')), 0, 200);
        $clean['user_notification_body'] = substr(wp_kses_post($raw['user_notification_body'] ?? ''), 0, 50000);
        $clean['user_notification_pdf'] = !empty($raw['user_notification_pdf']);
        $clean['admin_sms_enabled'] = !empty($raw['admin_sms_enabled']);
        $clean['user_sms_enabled'] = !empty($raw['user_sms_enabled']);
        $clean['user_sms_phone_field'] = sanitize_key($raw['user_sms_phone_field'] ?? '');
        $clean['sms_message'] = substr(sanitize_textarea_field($raw['sms_message'] ?? ''), 0, 1000);
        $clean['followup_enabled'] = !empty($raw['followup_enabled']);
        $clean['followup_delay'] = min(720, max(1, absint($raw['followup_delay'] ?? 24)));
        $clean['followup_channel'] = in_array($raw['followup_channel'] ?? '', array('email', 'sms', 'both'), true) ? $raw['followup_channel'] : 'email';
        // SMS controls only exist once Pro and a provider are ready. Until then the
        // editor does not send them, so keep whatever was saved before.
        if (!apply_filters('formorbit_integrations_enabled', false) || !apply_filters('formorbit_sms_ready', false)) {
            $stored = $form_id ? (array) get_post_meta($form_id, '_webform_settings', true) : array();
            foreach (array('admin_sms_enabled', 'user_sms_enabled', 'user_sms_phone_field', 'sms_message', 'followup_channel') as $key) {
                if (array_key_exists($key, $stored)) $clean[$key] = $stored[$key];
            }
        }
        $clean['followup_subject'] = substr(sanitize_text_field($raw['followup_subject'] ?? ''), 0, 200);
        $clean['followup_message'] = substr(sanitize_textarea_field($raw['followup_message'] ?? ''), 0, 5000);
        return $clean;
    }

    public function user_notification($entry_id, $form_id, $data, $settings) {
        if (empty($settings['user_notification_enabled'])) return;
        $recipient = '';
        $selected_field = sanitize_key($settings['user_notification_email_field'] ?? '');
        if ($selected_field && isset($data[$selected_field]['value']) && is_email($data[$selected_field]['value'])) {
            $recipient = sanitize_email($data[$selected_field]['value']);
        }
        if (!$recipient) {
            $schema = (array) get_post_meta($form_id, '_webform_schema', true);
            foreach ($schema as $stage) {
                foreach ((array) ($stage['fields'] ?? array()) as $field) {
                    $field_id = sanitize_key($field['id'] ?? '');
                    $value = $data[$field_id]['value'] ?? '';
                    if (($field['type'] ?? '') === 'email' && is_string($value) && is_email($value)) {
                        $recipient = sanitize_email($value);
                        break 2;
                    }
                }
            }
        }
        if (!$recipient) return;
        $form_name = get_the_title($form_id);
        $subject_tokens = array('{form_name}' => $form_name, '{entry_id}' => (string) absint($entry_id));
        $body_tokens = array('{form_name}' => esc_html($form_name), '{entry_id}' => (string) absint($entry_id));
        $rows = '';
        foreach ((array) $data as $field_id => $item) {
            $value = formorbit_display_value($item['value'] ?? '');
            $label = sanitize_text_field($item['label'] ?? $field_id);
            $subject_tokens['{' . sanitize_key($field_id) . '}'] = wp_strip_all_tags($value);
            $body_tokens['{' . sanitize_key($field_id) . '}'] = esc_html($value);
            $rows .= '<tr><th scope="row" style="padding:8px;text-align:left;vertical-align:top">' . esc_html($label) . '</th><td style="padding:8px">' . nl2br(esc_html($value)) . '</td></tr>';
        }
        $body_tokens['{all_fields}'] = '<table role="presentation" style="border-collapse:collapse;width:100%">' . $rows . '</table>';
        $subject = strtr($settings['user_notification_subject'] ?? __('We received your {form_name} submission', 'formorbit'), $subject_tokens);
        $body = strtr($settings['user_notification_body'] ?? __('<p>Thank you. We received your submission for <strong>{form_name}</strong>.</p>{all_fields}', 'formorbit'), $body_tokens);
        $attachments = array();
        if (!empty($settings['user_notification_pdf'])) {
            $pdf_file = apply_filters('webform_pro_pdf_attachment', '', $form_id, $entry_id, $data);
            if (is_string($pdf_file) && $pdf_file && file_exists($pdf_file)) $attachments[] = $pdf_file;
        }
        wp_mail($recipient, wp_strip_all_tags($subject), wp_kses_post($body), array('Content-Type: text/html; charset=' . get_bloginfo('charset')), $attachments);
        foreach ($attachments as $attachment) wp_delete_file($attachment);
    }

    public function submission_messages($entry_id, $form_id, $data, $settings) {
        $tokens = array('{form_name}' => get_the_title($form_id), '{entry_id}' => (string) absint($entry_id));
        foreach ((array) $data as $field_id => $item) $tokens['{' . sanitize_key($field_id) . '}'] = formorbit_display_value($item['value'] ?? '');
        $message = strtr($settings['sms_message'] ?? __('New {form_name} submission #{entry_id}.', 'formorbit'), $tokens);
        $integration = (array) get_option('webform_pro_integrations', array());
        if (!empty($settings['admin_sms_enabled']) && !empty($integration['sms_admin_number'])) do_action('formorbit_send_sms', $integration['sms_admin_number'], $message, $integration);
        if (!empty($settings['user_sms_enabled'])) {
            $phone = $this->submission_recipient($data, $settings['user_sms_phone_field'] ?? '', 'phone');
            if ($phone) do_action('formorbit_send_sms', $phone, $message, $integration);
        }
        if (!empty($settings['followup_enabled']) && !wp_next_scheduled('formorbit_pro_followup', array(absint($entry_id), absint($form_id)))) {
            wp_schedule_single_event(time() + HOUR_IN_SECONDS * min(720, max(1, absint($settings['followup_delay'] ?? 24))), 'formorbit_pro_followup', array(absint($entry_id), absint($form_id)));
        }
    }

    public function send_followup($entry_id, $form_id) {
        if (get_post_status($entry_id) !== 'private') return;
        $settings = (array) get_post_meta($form_id, '_webform_settings', true);
        if (empty($settings['followup_enabled'])) return;
        $data = (array) get_post_meta($entry_id, '_webform_data', true);
        $tokens = array('{form_name}' => get_the_title($form_id), '{entry_id}' => (string) absint($entry_id));
        foreach ($data as $field_id => $item) $tokens['{' . sanitize_key($field_id) . '}'] = formorbit_display_value($item['value'] ?? '');
        $channel = $settings['followup_channel'] ?? 'email';
        $message = strtr($settings['followup_message'] ?? '', $tokens);
        if (in_array($channel, array('email', 'both'), true)) {
            $email = $this->submission_recipient($data, $settings['user_notification_email_field'] ?? '', 'email');
            if ($email) wp_mail($email, strtr($settings['followup_subject'] ?? __('Following up on your submission', 'formorbit'), $tokens), $message);
        }
        if (in_array($channel, array('sms', 'both'), true)) {
            $phone = $this->submission_recipient($data, $settings['user_sms_phone_field'] ?? '', 'phone');
            if ($phone) do_action('formorbit_send_sms', $phone, $message, (array) get_option('webform_pro_integrations', array()));
        }
    }

    private function submission_recipient($data, $selected, $kind) {
        if ($selected && !empty($data[$selected]['value'])) return sanitize_text_field($data[$selected]['value']);
        foreach ((array) $data as $item) {
            $value = is_array($item['value'] ?? '') ? '' : trim((string) ($item['value'] ?? ''));
            if ($kind === 'email' && is_email($value)) return sanitize_email($value);
            if ($kind === 'phone' && preg_match('/^\+?[0-9][0-9\s().-]{6,24}$/', $value)) return preg_replace('/[^0-9+]/', '', $value);
        }
        return '';
    }

    public function save_theme() {
        $this->authorize_ajax();
        $name = substr(sanitize_text_field(wp_unslash($_POST['name'] ?? '')), 0, 60);
        $raw = json_decode(wp_unslash($_POST['settings'] ?? '{}'), true);
        if (!$name || !is_array($raw)) wp_send_json_error(array('message' => __('Enter a valid theme name.', 'formorbit')), 400);
        $themes = (array) get_option('webform_pro_saved_themes', array());
        if (count($themes) >= 20) wp_send_json_error(array('message' => __('You can save up to 20 themes.', 'formorbit')), 400);
        $id = sanitize_key($name) . '-' . substr(wp_generate_password(6, false, false), 0, 6);
        $themes[$id] = array('name' => $name, 'settings' => $this->sanitize_theme($raw), 'created_at' => current_time('mysql', true));
        update_option('webform_pro_saved_themes', $themes, false);
        wp_send_json_success(array('themes' => $themes, 'id' => $id));
    }

    public function delete_theme() {
        $this->authorize_ajax();
        $id = sanitize_key(wp_unslash($_POST['theme_id'] ?? ''));
        $themes = (array) get_option('webform_pro_saved_themes', array());
        if (isset($themes[$id])) unset($themes[$id]);
        update_option('webform_pro_saved_themes', $themes, false);
        wp_send_json_success(array('themes' => $themes));
    }

    private function authorize_ajax() {
        check_ajax_referer('webform_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(array('message' => __('Permission denied.', 'formorbit')), 403);
    }

    private function sanitize_theme($raw) {
        $keys = array('style_preset', 'font_family', 'base_font_size', 'label_font_size', 'text_color', 'form_background', 'field_background', 'border_color', 'form_max_width', 'field_spacing', 'field_radius', 'button_radius', 'button_padding', 'accent_color', 'button_text_color', 'custom_css');
        $clean = array();
        foreach ($keys as $key) $clean[$key] = sanitize_textarea_field($raw[$key] ?? '');
        return $clean;
    }

    public function access_controls($settings) {
        $roles = wp_roles()->roles;
        ?>
        <hr><h3><?php esc_html_e('Access controls', 'formorbit'); ?></h3>
        <div class="webform-pro-access-grid">
            <label><?php esc_html_e('Open form at', 'formorbit'); ?><input type="datetime-local" id="webform-open-at" value="<?php echo esc_attr($settings['open_at'] ?? ''); ?>"></label>
            <label><?php esc_html_e('Close form at', 'formorbit'); ?><input type="datetime-local" id="webform-close-at" value="<?php echo esc_attr($settings['close_at'] ?? ''); ?>"></label>
        </div>
        <label><?php esc_html_e('Entries per logged-in user', 'formorbit'); ?><input type="number" min="0" max="1000" id="webform-per-user-limit" value="<?php echo esc_attr(absint($settings['per_user_limit'] ?? 0)); ?>"><small><?php esc_html_e('Use 0 for unlimited. Guest limits continue to use rate protection.', 'formorbit'); ?></small></label>
        <div id="webform-role-controls" class="webform-role-controls <?php echo empty($settings['require_login']) ? 'is-disabled' : ''; ?>" aria-disabled="<?php echo empty($settings['require_login']) ? 'true' : 'false'; ?>"><strong><?php esc_html_e('Allowed user roles', 'formorbit'); ?></strong><div class="webform-role-list"><?php foreach ($roles as $role => $details) : ?><label><input type="checkbox" name="webform_allowed_roles" value="<?php echo esc_attr($role); ?>" <?php checked(in_array($role, (array) ($settings['allowed_roles'] ?? array()), true)); ?>> <?php echo esc_html(translate_user_role($details['name'])); ?></label><?php endforeach; ?></div><small><?php esc_html_e('Enable “Require visitors to log in” to restrict access by role. Leave every role unchecked to allow all logged-in users.', 'formorbit'); ?></small></div>
        <label class="webform-check"><input type="checkbox" id="webform-hide-after-submit" <?php checked(!empty($settings['hide_after_submit'])); ?>> <?php esc_html_e('Prevent another submission after a logged-in user submits', 'formorbit'); ?></label>
        <?php
    }

    public function availability_error($error, $form_id, $settings) {
        if ($error) return $error;
        $now = current_time('timestamp', true);
        $open = !empty($settings['open_at']) ? date_create_immutable($settings['open_at'], wp_timezone()) : false;
        $close = !empty($settings['close_at']) ? date_create_immutable($settings['close_at'], wp_timezone()) : false;
        if ($open && $open->getTimestamp() > $now) return __('This form is not open yet.', 'formorbit');
        if ($close && $close->getTimestamp() < $now) return $settings['closed_message'] ?? __('This form is closed.', 'formorbit');
        if (!empty($settings['require_login']) && !empty($settings['allowed_roles']) && is_user_logged_in()) {
            $user = wp_get_current_user();
            if (!array_intersect((array) $settings['allowed_roles'], (array) $user->roles)) return __('Your account role cannot access this form.', 'formorbit');
        }
        $limit = !empty($settings['hide_after_submit']) ? 1 : absint($settings['per_user_limit'] ?? 0);
        if ($limit && is_user_logged_in()) {
            $query = new WP_Query(array('post_type' => 'webform_entry', 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array('relation' => 'AND', array('key' => '_webform_form_id', 'value' => $form_id), array('key' => '_webform_user_id', 'value' => get_current_user_id()), array('relation' => 'OR', array('key' => '_webform_entry_status', 'compare' => 'NOT EXISTS'), array('key' => '_webform_entry_status', 'value' => 'submitted')))));
            if ($query->found_posts >= $limit) return __('You have reached the submission limit for this form.', 'formorbit');
        }
        return '';
    }
}
