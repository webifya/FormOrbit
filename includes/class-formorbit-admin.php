<?php

defined('ABSPATH') || exit; // FormOrbit administration.

class Webform_Admin {
    use FormOrbit_Admin_Screens;

    public function __construct() {
        add_action('admin_menu', array($this, 'menu'));
        add_action('admin_init', array($this, 'redirect_legacy_pages'));
        add_action('admin_enqueue_scripts', array($this, 'assets'));
        add_action('wp_ajax_webform_save_form', array($this, 'save_form'));
        add_action('wp_ajax_webform_delete_form', array($this, 'delete_form'));
        add_action('wp_ajax_formorbit_save_form', array($this, 'save_form'));
        add_filter('formorbit_live_preview_data', array($this, 'live_preview_data'), 10, 4);
        add_filter('formorbit_sanitize_schema', array($this, 'sanitize_schema_filter'));
        add_action('wp_ajax_formorbit_delete_form', array($this, 'delete_form'));
        add_action('wp_ajax_formorbit_autosave_form', array($this, 'autosave_form'));
        add_action('wp_ajax_formorbit_discard_autosave', array($this, 'discard_autosave'));
        add_action('admin_post_webform_restore_form', array($this, 'restore_form'));
        add_action('admin_post_webform_permanently_delete_form', array($this, 'permanently_delete_form'));
        add_action('admin_post_webform_duplicate_form', array($this, 'duplicate_form'));
        add_action('admin_post_webform_export_entries', array($this, 'export_entries'));
        add_action('admin_post_webform_delete_entry', array($this, 'delete_entry'));
        add_action('admin_post_webform_save_global_settings', array($this, 'save_global_settings'));
        add_action('admin_post_webform_import', array($this, 'import_form'));
        add_action('admin_post_formorbit_restore_form', array($this, 'restore_form'));
        add_action('admin_post_formorbit_permanently_delete_form', array($this, 'permanently_delete_form'));
        add_action('admin_post_formorbit_duplicate_form', array($this, 'duplicate_form'));
        add_action('admin_post_formorbit_export_entries', array($this, 'export_entries'));
        add_action('admin_post_formorbit_delete_entry', array($this, 'delete_entry'));
        add_action('admin_post_formorbit_save_global_settings', array($this, 'save_global_settings'));
        add_action('admin_post_formorbit_import', array($this, 'import_form'));
        add_action('admin_post_formorbit_dismiss_review', array($this, 'dismiss_review'));
        add_action('admin_post_formorbit_install_template', array($this, 'install_template'));
        add_action('admin_post_formorbit_entries_bulk', array($this, 'entries_bulk'));
        add_action('admin_post_formorbit_entry_star', array($this, 'entry_star'));
        add_action('admin_post_formorbit_entry_note', array($this, 'entry_note'));
        add_action('admin_head', array($this, 'suppress_editor_notices'), 1);
        add_action('admin_notices', array($this, 'review_notice'));
        add_filter('admin_title', array($this, 'builder_admin_title'), 20, 2);
        add_filter('plugin_action_links_' . plugin_basename(WEBFORM_FILE), array($this, 'plugin_action_links'));
    }

    public function menu() {
        add_menu_page(
            __('FormOrbit', 'formorbit'),
            __('FormOrbit', 'formorbit'),
            'manage_options',
            'formorbit',
            array($this, 'forms_page'),
            'dashicons-feedback',
            26
        );
        add_submenu_page('formorbit', __('All Forms', 'formorbit'), __('All Forms', 'formorbit'), 'manage_options', 'formorbit', array($this, 'forms_page'), 0);
        add_submenu_page('formorbit', __('Add New', 'formorbit'), __('Add New', 'formorbit'), 'manage_options', 'formorbit-builder', array($this, 'builder_page'), 1);
        add_submenu_page('formorbit', __('Entries', 'formorbit'), __('Entries', 'formorbit'), 'manage_options', 'formorbit-entries', array($this, 'entries_page'), 2);
        add_submenu_page('formorbit', __('Analytics & Reporting', 'formorbit'), __('Analytics', 'formorbit'), 'manage_options', 'formorbit-analytics', array($this, 'analytics_page'), 3);
        add_submenu_page('formorbit', __('Form Templates', 'formorbit'), __('Templates', 'formorbit'), 'manage_options', 'formorbit-templates', array($this, 'templates_page'), 4);
        add_submenu_page('formorbit', __('FormOrbit Tools', 'formorbit'), __('Tools', 'formorbit'), 'manage_options', 'formorbit-tools', array($this, 'tools_page'), 6);
        add_submenu_page('formorbit', __('FormOrbit Settings', 'formorbit'), __('Settings', 'formorbit'), 'manage_options', 'formorbit-settings', array($this, 'settings_page'), 7);
        if (!$this->is_pro_active()) {
            add_submenu_page('formorbit', __('FormOrbit Pro', 'formorbit'), __('Upgrade to Pro', 'formorbit'), 'manage_options', 'formorbit-pro', array($this, 'pro_page'), 8);
        }
    }

    public function plugin_action_links($links) {
        $add_form = '<a href="' . esc_url(admin_url('admin.php?page=formorbit-builder')) . '">' . esc_html__('Add New Form', 'formorbit') . '</a>';
        array_unshift($links, $add_form);
        if (!$this->is_pro_active()) {
            $upgrade = '<a href="' . esc_url($this->upgrade_url('plugins-page')) . '" target="_blank" rel="noopener noreferrer" style="color:#5b3fc1;font-weight:700">' . esc_html__('Go Pro', 'formorbit') . '</a>';
            array_splice($links, 1, 0, array($upgrade));
        }
        return $links;
    }

    public function review_notice() {
        if (!current_user_can('manage_options') || $this->is_pro_active() || get_option('formorbit_review_dismissed')) return;
        $activated = absint(get_option('formorbit_activated_at', 0));
        if (!$activated) {
            update_option('formorbit_activated_at', time(), false);
            return;
        }
        if (time() - $activated < 30 * DAY_IN_SECONDS) return;
        $dismiss = wp_nonce_url(admin_url('admin-post.php?action=formorbit_dismiss_review'), 'formorbit_dismiss_review');
        echo '<div class="notice notice-info is-dismissible webform-review-notice"><p><strong>' . esc_html__('Enjoying FormOrbit?', 'formorbit') . '</strong> ' . esc_html__('A short WordPress.org review helps other site owners discover the free form builder.', 'formorbit') . '</p><p><a class="button button-primary" target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/plugin/formorbit/reviews/#new-post">' . esc_html__('Leave a review', 'formorbit') . '</a> <a class="button" href="' . esc_url($dismiss) . '">' . esc_html__('Maybe later', 'formorbit') . '</a></p></div>';
    }

    public function dismiss_review() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('formorbit_dismiss_review');
        update_option('formorbit_review_dismissed', 1, false);
        wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=formorbit'));
        exit;
    }

    public function redirect_legacy_pages() {
        if (!is_admin() || !current_user_can('manage_options') || empty($_GET['page'])) {
            return;
        }
        $legacy = array(
            'webform' => 'formorbit',
            'webform-builder' => 'formorbit-builder',
            'webform-templates' => 'formorbit-templates',
            'webform-entries' => 'formorbit-entries',
            'webform-import' => 'formorbit-tools',
            'formorbit-import' => 'formorbit-tools',
            'formorbit-pro-import-url' => 'formorbit-import-url',
            'webform-settings' => 'formorbit-settings',
            'webform-pro' => 'formorbit-pro',
            'webform-email-delivery' => 'formorbit-email-delivery',
        );
        $page = sanitize_key(wp_unslash($_GET['page']));
        if (!isset($legacy[$page])) {
            return;
        }
        $query = wp_unslash($_GET);
        $query['page'] = $legacy[$page];
        wp_safe_redirect(add_query_arg(map_deep($query, 'sanitize_text_field'), admin_url('admin.php')));
        exit;
    }

    public function assets($hook) {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if (strpos($page, 'formorbit') !== 0 && strpos($hook, 'formorbit') === false) {
            return;
        }
        wp_enqueue_style('webform-admin', WEBFORM_URL . 'assets/css/admin.css', array(), (string) filemtime(WEBFORM_PATH . 'assets/css/admin.css'));
        wp_enqueue_style('webform-builder-layout', WEBFORM_URL . 'assets/css/builder-refresh.css', array('webform-admin'), (string) filemtime(WEBFORM_PATH . 'assets/css/builder-refresh.css'));
        wp_enqueue_style('webform-responsive-controls', WEBFORM_URL . 'assets/css/responsive-upgrades.css', array('webform-builder-layout'), (string) filemtime(WEBFORM_PATH . 'assets/css/responsive-upgrades.css'));
        wp_enqueue_style('webform-field-previews', WEBFORM_URL . 'assets/css/field-previews.css', array('webform-responsive-controls'), (string) filemtime(WEBFORM_PATH . 'assets/css/field-previews.css'));
        wp_enqueue_style('webform-public-preview', WEBFORM_URL . 'assets/css/public.css', array('webform-field-previews'), (string) filemtime(WEBFORM_PATH . 'assets/css/public.css'));
        wp_enqueue_style('formorbit-icon-alignment', WEBFORM_URL . 'assets/css/icon-alignment.css', array('webform-public-preview'), (string) filemtime(WEBFORM_PATH . 'assets/css/icon-alignment.css'));
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_script('jquery-ui-droppable');
        wp_enqueue_script('webform-admin', WEBFORM_URL . 'assets/js/admin.js', array('jquery', 'jquery-ui-sortable', 'jquery-ui-droppable'), (string) filemtime(WEBFORM_PATH . 'assets/js/admin.js'), true);
        wp_enqueue_script('formorbit-appearance', WEBFORM_URL . 'assets/js/appearance.js', array('webform-admin'), WEBFORM_VERSION, true);
        wp_localize_script('webform-admin', 'WebformAdmin', apply_filters('webform_admin_script_data', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('webform_admin'),
            'formsUrl' => admin_url('admin.php?page=formorbit'),
            'postTypes' => array_map(function ($type) { return $type->labels->singular_name; }, get_post_types(array('show_ui' => true), 'objects')),
            'phoneCountries' => formorbit_phone_countries(),
        )));
    }

    private function entry_count($form_id) {
        $query = new WP_Query(array('post_type' => 'webform_entry', 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array('relation' => 'AND', array('key' => '_webform_form_id', 'value' => $form_id), array('relation' => 'OR', array('key' => '_webform_entry_status', 'compare' => 'NOT EXISTS'), array('key' => '_webform_entry_status', 'value' => 'submitted')))));
        return $query->found_posts;
    }

    private function embed_counts() {
        $counts = array();
        $content_ids = array();
        foreach (array('formorbit', 'webform') as $shortcode_name) {
            $content_ids = array_merge($content_ids, get_posts(array('post_type' => 'any', 'post_status' => array('publish', 'private', 'draft', 'future'), 'posts_per_page' => 2000, 'fields' => 'ids', 's' => $shortcode_name, 'no_found_rows' => true, 'orderby' => 'none')));
        }
        $content_ids = array_unique(array_map('absint', $content_ids));
        foreach ($content_ids as $content_id) {
            $content = (string) get_post_field('post_content', $content_id);
            if (!preg_match_all('/\[(?:formorbit|webform)\b[^\]]*\bid\s*=\s*(["\']?)(\d+)\1[^\]]*\]/i', $content, $matches)) {
                continue;
            }
            foreach ($matches[2] as $embedded_form_id) {
                $embedded_form_id = absint($embedded_form_id);
                $counts[$embedded_form_id] = ($counts[$embedded_form_id] ?? 0) + 1;
            }
        }
        return $counts;
    }

    public function builder_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $form_id = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;
        $form = $form_id ? get_post($form_id) : null;
        if ($form && $form->post_type !== 'webform_form') {
            $form = null;
            $form_id = 0;
        }
        $schema = $form ? get_post_meta($form_id, '_webform_schema', true) : '';
        $template_key = isset($_GET['template']) ? sanitize_key(wp_unslash($_GET['template'])) : '';
        if (!$form && $template_key) {
            $library_template = FormOrbit_Templates::get($template_key);
            $schema = $library_template ? $library_template['schema'] : '';
            $template_settings = $library_template ? (array) $library_template['settings'] : array();
        }
        $settings = $form ? get_post_meta($form_id, '_webform_settings', true) : ($template_settings ?? array());
        $shortcode = $form_id ? '[formorbit id="' . $form_id . '"]' : '';
        $php_embed = $form_id ? "<?php echo do_shortcode( '[formorbit id=\"" . $form_id . "\"]' ); ?>" : '';
        ?>
        <?php $icon = array('FormOrbit_UI', 'icon'); $form_status = $form ? $form->post_status : 'publish'; $autosave = $form ? get_post_meta($form_id, '_formorbit_autosave', true) : array(); $autosave = is_array($autosave) && !empty($autosave['time']) && $form && (int) $autosave['time'] > (int) get_post_modified_time('U', true, $form) ? $autosave : array(); ?>
        <div class="wrap webform-wrap webform-builder-wrap fo-builder-app">
            <header class="fo-builder-top">
                <div class="fo-bt-left">
                    <a class="fo-icon-btn" href="<?php echo esc_url(admin_url('admin.php?page=formorbit')); ?>" data-fo-tip="<?php esc_attr_e('All forms', 'formorbit'); ?>" data-fo-tip-pos="bottom" aria-label="<?php esc_attr_e('Back to all forms', 'formorbit'); ?>"><?php echo $icon('arrow-left'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                    <span class="fo-bt-sep" aria-hidden="true"></span>
                    <div class="fo-bt-title">
                        <label class="screen-reader-text" for="webform-name"><?php esc_html_e('Form name', 'formorbit'); ?></label>
                        <input id="webform-name" class="fo-title-input" value="<?php echo esc_attr($form ? $form->post_title : __('Untitled form', 'formorbit')); ?>" autocomplete="off" spellcheck="false">
                        <span id="webform-save-status" data-state="<?php echo $form ? 'saved' : 'new'; ?>" aria-live="polite"><?php echo $form ? ($form_status === 'draft' ? esc_html__('Draft', 'formorbit') : esc_html__('Published', 'formorbit')) : esc_html__('Not saved yet', 'formorbit'); ?></span>
                    </div>
                </div>
                <div class="fo-bt-center">
                    <div class="webform-device-switcher fo-segment" role="group" aria-label="<?php esc_attr_e('Canvas width', 'formorbit'); ?>"><button type="button" class="is-active" data-device="desktop" data-fo-tip="<?php esc_attr_e('Desktop', 'formorbit'); ?>" data-fo-tip-pos="bottom" aria-label="<?php esc_attr_e('Desktop width', 'formorbit'); ?>"><?php echo $icon('desktop'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><button type="button" data-device="tablet" data-fo-tip="<?php esc_attr_e('Tablet', 'formorbit'); ?>" data-fo-tip-pos="bottom" aria-label="<?php esc_attr_e('Tablet width', 'formorbit'); ?>"><?php echo $icon('tablet'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><button type="button" data-device="mobile" data-fo-tip="<?php esc_attr_e('Mobile', 'formorbit'); ?>" data-fo-tip-pos="bottom" aria-label="<?php esc_attr_e('Mobile width', 'formorbit'); ?>"><?php echo $icon('mobile'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></div>
                </div>
                <div class="fo-bt-right webform-editor-actions">
                    <div class="webform-history-actions" role="group" aria-label="<?php esc_attr_e('Edit history', 'formorbit'); ?>"><button type="button" class="fo-icon-btn" id="webform-undo" disabled data-fo-tip="<?php esc_attr_e('Undo (Ctrl+Z)', 'formorbit'); ?>" data-fo-tip-pos="bottom" aria-label="<?php esc_attr_e('Undo', 'formorbit'); ?>"><?php echo $icon('undo'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><button type="button" class="fo-icon-btn" id="webform-redo" disabled data-fo-tip="<?php esc_attr_e('Redo (Ctrl+Shift+Z)', 'formorbit'); ?>" data-fo-tip-pos="bottom" aria-label="<?php esc_attr_e('Redo', 'formorbit'); ?>"><?php echo $icon('redo'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></div>
                    <button type="button" class="fo-icon-btn" id="fo-fullscreen" aria-pressed="false" data-fo-tip="<?php esc_attr_e('Full screen', 'formorbit'); ?>" data-fo-tip-pos="bottom" aria-label="<?php esc_attr_e('Toggle full screen', 'formorbit'); ?>"><?php echo $icon('expand'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                    <span class="fo-bt-sep" aria-hidden="true"></span>
                    <button type="button" class="button webform-embed-trigger" id="webform-open-embed" aria-haspopup="dialog" aria-controls="webform-embed-panel"<?php echo $form_id ? '' : ' hidden'; ?>><?php echo $icon('code'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Embed', 'formorbit'); ?></button>
                    <button type="button" class="button webform-live-preview-trigger" id="webform-open-preview"><?php echo $icon('eye'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Preview', 'formorbit'); ?></button>
                    <div class="fo-save-group">
                        <label class="screen-reader-text" for="webform-status"><?php esc_html_e('Visibility', 'formorbit'); ?></label>
                        <select id="webform-status" class="fo-status-select"><option value="publish" <?php selected($form_status, 'publish'); ?>><?php esc_html_e('Live', 'formorbit'); ?></option><option value="draft" <?php selected($form_status, 'draft'); ?>><?php esc_html_e('Draft', 'formorbit'); ?></option></select>
                        <button type="button" class="button button-primary" id="webform-save"><?php echo $form_status === 'draft' ? esc_html__('Save draft', 'formorbit') : esc_html__('Publish', 'formorbit'); ?></button>
                    </div>
                </div>
            </header>
            <input type="hidden" id="webform-id" value="<?php echo esc_attr($form_id); ?>">
            <input type="hidden" id="webform-modified" value="<?php echo esc_attr($form ? (int) get_post_modified_time('U', true, $form) : 0); ?>">
            <input type="hidden" id="webform-autosave" value="<?php echo esc_attr($autosave ? wp_json_encode(array('time' => (int) $autosave['time'], 'name' => $autosave['name'] ?? '', 'schema' => $autosave['schema'] ?? array())) : ''); ?>">
            <input type="hidden" id="webform-schema" value="<?php echo esc_attr(wp_json_encode($schema ? $schema : array())); ?>">
            <input type="hidden" id="webform-settings" value="<?php echo esc_attr(wp_json_encode($settings ? $settings : array())); ?>">
            <section id="webform-embed-panel" class="webform-editor-embed-modal" hidden aria-hidden="true">
                <button type="button" class="webform-editor-embed-backdrop" aria-label="<?php esc_attr_e('Close embed options', 'formorbit'); ?>"></button>
                <div class="webform-editor-embed-dialog" role="dialog" aria-modal="true" aria-labelledby="webform-embed-title" aria-describedby="webform-embed-description">
                    <header class="webform-editor-embed-head">
                        <div class="webform-editor-embed-icon"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span></div>
                        <div><h2 id="webform-embed-title"><?php esc_html_e('Embed this form', 'formorbit'); ?></h2><p id="webform-embed-description"><?php esc_html_e('Copy the format that matches where you are adding the form.', 'formorbit'); ?></p></div>
                        <button type="button" class="webform-editor-embed-close" aria-label="<?php esc_attr_e('Close embed options', 'formorbit'); ?>">×</button>
                    </header>
                    <div class="webform-editor-embed-options">
                        <div class="webform-editor-embed-option">
                            <div><strong><?php esc_html_e('WordPress shortcode', 'formorbit'); ?></strong><small><?php esc_html_e('For posts, pages, widgets, and Shortcode blocks.', 'formorbit'); ?></small></div>
                            <code id="webform-editor-shortcode"><?php echo esc_html($shortcode); ?></code>
                            <button type="button" class="button button-primary webform-copy-embed" data-copy-target="webform-editor-shortcode"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="webform-copy-label"><?php esc_html_e('Copy', 'formorbit'); ?></span></button>
                        </div>
                        <div class="webform-editor-embed-option">
                            <div><strong><?php esc_html_e('PHP template code', 'formorbit'); ?></strong><small><?php esc_html_e('For a trusted theme or plugin PHP template.', 'formorbit'); ?></small></div>
                            <code id="webform-editor-php"><?php echo esc_html($php_embed); ?></code>
                            <button type="button" class="button webform-copy-embed" data-copy-target="webform-editor-php"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="webform-copy-label"><?php esc_html_e('Copy', 'formorbit'); ?></span></button>
                        </div>
                    </div>
                    <footer class="webform-editor-embed-footer"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><?php esc_html_e('Save the form before copying to ensure the embed code uses the latest form ID.', 'formorbit'); ?></footer>
                </div>
            </section>
            <div class="webform-builder">
                <aside class="webform-field-picker fo-library" id="webform-field-picker" aria-label="<?php esc_attr_e('Field library', 'formorbit'); ?>">
                    <div class="webform-field-picker-backdrop"></div><div class="webform-field-picker-dialog"><div class="webform-field-picker-head"><div><h2><?php esc_html_e('Fields', 'formorbit'); ?></h2><p><?php esc_html_e('Click or drag a field onto the form.', 'formorbit'); ?></p></div><button type="button" class="webform-field-picker-close" aria-label="<?php esc_attr_e('Close field library', 'formorbit'); ?>">×</button></div>
                    <label class="fo-search fo-library-search"><?php echo $icon('search'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e('Search fields', 'formorbit'); ?></span><input type="search" id="fo-field-search" placeholder="<?php esc_attr_e('Search fields', 'formorbit'); ?>" autocomplete="off"><kbd>/</kbd></label>
                    <p class="fo-library-empty" id="fo-field-search-empty" hidden><?php esc_html_e('No fields match your search.', 'formorbit'); ?></p>
                    <div id="webform-palette" class="webform-palette">
                        <?php
                        $standard_fields = array(
                            'name' => __('Name', 'formorbit'),
                            'text' => __('Text', 'formorbit'),
                            'email' => __('Email', 'formorbit'),
                            'textarea' => __('Long text', 'formorbit'),
                            'select' => __('Dropdown', 'formorbit'),
                            'radio' => __('Radio', 'formorbit'),
                            'checkbox' => __('Checkbox', 'formorbit'),
                            'number' => __('Number', 'formorbit'),
                            'date' => __('Date', 'formorbit'),
                            'time' => __('Time', 'formorbit'),
                            'phone' => __('Phone', 'formorbit'),
                            'url' => __('Website', 'formorbit'),
                            'file' => __('File upload', 'formorbit'),
                            'consent' => __('Consent', 'formorbit'),
                            'poll' => __('Poll', 'formorbit'),
                            'quiz' => __('Quiz question', 'formorbit'),
                            'rating' => __('Rating', 'formorbit'),
                            'slider' => __('Slider', 'formorbit'),
                            'hidden' => __('Hidden field', 'formorbit'),
                            'html' => __('HTML content', 'formorbit'),
                            'captcha' => __('Google CAPTCHA', 'formorbit'),
                            'page_break' => __('Page break', 'formorbit'),
                            'heading' => __('Heading', 'formorbit'),
                        );
                        $fields = apply_filters('webform_field_palette', $standard_fields);
                        $field_icons = array('name' => 'dashicons-admin-users', 'text' => 'dashicons-editor-textcolor', 'email' => 'dashicons-email', 'textarea' => 'dashicons-editor-alignleft', 'select' => 'dashicons-arrow-down-alt2', 'radio' => 'dashicons-marker', 'checkbox' => 'dashicons-yes', 'number' => 'dashicons-editor-ol', 'date' => 'dashicons-calendar', 'time' => 'dashicons-clock', 'phone' => 'dashicons-phone', 'url' => 'dashicons-admin-links', 'file' => 'dashicons-upload', 'consent' => 'dashicons-privacy', 'poll' => 'dashicons-chart-bar', 'quiz' => 'dashicons-welcome-learn-more', 'rating' => 'dashicons-star-filled', 'slider' => 'dashicons-image-flip-horizontal', 'hidden' => 'dashicons-hidden', 'html' => 'dashicons-editor-code', 'captcha' => 'dashicons-shield', 'page_break' => 'dashicons-controls-forward', 'heading' => 'dashicons-heading');
                        $field_groups = array(
                            __('Contact fields', 'formorbit') => array('name', 'text', 'email', 'textarea', 'phone', 'url'),
                            __('Choice fields', 'formorbit') => array('select', 'radio', 'checkbox', 'consent', 'poll', 'quiz'),
                            __('Numbers and dates', 'formorbit') => array('number', 'date', 'time', 'rating', 'slider'),
                            __('Uploads and layout', 'formorbit') => array('file', 'heading', 'html', 'page_break', 'hidden', 'captcha'),
                        );
                        $rendered_types = array();
                        foreach ($field_groups as $group_label => $group_types) {
                            $available = array_intersect($group_types, array_keys($fields));
                            if (!$available) continue;
                            echo '<section class="webform-palette-section"><h3>' . esc_html($group_label) . '</h3><div class="webform-palette-grid">';
                            foreach ($available as $type) {
                                $rendered_types[] = $type;
                                printf('<button type="button" class="webform-palette-item" draggable="true" data-type="%s"><span class="dashicons %s"></span><span>%s</span></button>', esc_attr($type), esc_attr($field_icons[$type] ?? 'dashicons-plus-alt2'), esc_html($fields[$type]));
                            }
                            echo '</div></section>';
                        }
                        $pro_types = array_diff(array_keys($fields), $rendered_types);
                        if ($pro_types && defined('WEBFORM_PRO_FILE')) {
                            $pro_groups = array(
                                __('Advanced forms', 'formorbit') => array('calculation', 'field_group', 'repeater', 'signature', 'rich_text', 'divider', 'address', 'appointment', 'nps'),
                                __('Commerce and payments', 'formorbit') => array('currency', 'product', 'price', 'quantity', 'product_option', 'shipping', 'donation', 'total'),
                                __('WordPress content', 'formorbit') => array('post_title', 'post_body', 'post_excerpt', 'post_tags', 'post_custom'),
                            );
                            echo '<section class="webform-palette-section webform-palette-pro"><div class="webform-palette-section-title"><h3>' . esc_html__('Pro fields', 'formorbit') . '</h3><span>' . esc_html__('ADVANCED', 'formorbit') . '</span></div>';
                            foreach ($pro_groups as $pro_group_label => $pro_group_types) {
                                $available_pro = array_intersect($pro_group_types, $pro_types);
                                if (!$available_pro) continue;
                                echo '<h4>' . esc_html($pro_group_label) . '</h4><div class="webform-palette-grid">';
                                foreach ($available_pro as $type) {
                                    printf('<button type="button" class="webform-palette-item" draggable="true" data-type="%s"><span class="dashicons %s"></span><span>%s</span></button>', esc_attr($type), esc_attr($field_icons[$type] ?? 'dashicons-plus-alt2'), esc_html($fields[$type]));
                                }
                                echo '</div>';
                            }
                            echo '</section>';
                        }
                        ?>
                    </div>
                    </div>
                </aside>
                <main class="webform-canvas-panel">
                    <div class="webform-stage-tabs"><div id="webform-stage-tabs" role="tablist" aria-label="<?php esc_attr_e('Form pages', 'formorbit'); ?>"></div><div class="webform-canvas-tools"><button type="button" class="button webform-open-field-picker"><?php echo $icon('plus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Add field', 'formorbit'); ?></button><button type="button" class="button" id="webform-add-stage"><?php echo $icon('layers'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Add page', 'formorbit'); ?></button></div></div>
                    <div class="fo-canvas-scroll"><div id="webform-canvas" class="webform-canvas"></div></div>
                </main>
                <aside class="webform-properties">
                    <div class="webform-property-tabs"><button type="button" class="is-active" data-panel="field"><?php esc_html_e('Field', 'formorbit'); ?></button><button type="button" data-panel="confirmation"><?php esc_html_e('Confirmation', 'formorbit'); ?></button><?php do_action('webform_builder_property_tabs', $form_id, $settings); ?><button type="button" data-panel="access"><?php esc_html_e('Access', 'formorbit'); ?></button><button type="button" data-panel="style"><?php esc_html_e('Style', 'formorbit'); ?></button></div>
                    <div class="webform-property-panel is-active" data-panel="field"><h2><?php esc_html_e('Field settings', 'formorbit'); ?></h2><div id="webform-field-settings"><p class="description"><?php esc_html_e('Select a field to edit its options.', 'formorbit'); ?></p></div></div>
                    <div class="webform-property-panel" data-panel="confirmation"><h2><?php esc_html_e('Confirmation', 'formorbit'); ?></h2>
                    <?php $confirmation_types = apply_filters('webform_confirmation_types', array('message' => __('Show confirmation message', 'formorbit'), 'redirect' => __('Redirect to URL', 'formorbit'))); ?>
                    <label><?php esc_html_e('After submission', 'formorbit'); ?><select id="webform-confirmation-type"><?php foreach ($confirmation_types as $confirmation_key => $confirmation_label) : ?><option value="<?php echo esc_attr($confirmation_key); ?>" <?php selected($settings['confirmation_type'] ?? 'message', $confirmation_key); ?>><?php echo esc_html($confirmation_label); ?></option><?php endforeach; ?></select></label>
                    <div class="webform-confirmation-option" data-confirmation-option="message"><label><?php esc_html_e('Success message', 'formorbit'); ?></label><?php if (has_action('webform_confirmation_message_editor')) : do_action('webform_confirmation_message_editor', $settings); else : ?><textarea id="webform-success-message" rows="3"><?php echo esc_textarea(isset($settings['success_message']) ? $settings['success_message'] : __('Thanks! Your response has been submitted.', 'formorbit')); ?></textarea><?php endif; ?></div>
                    <label><?php esc_html_e('Admin notification email', 'formorbit'); ?><input type="email" id="webform-notification-email" value="<?php echo esc_attr(isset($settings['notification_email']) ? $settings['notification_email'] : get_option('admin_email')); ?>"><small><?php esc_html_e('Receives the standard submission notice and optional admin PDF.', 'formorbit'); ?></small></label>
                    <label><?php esc_html_e('Submit button text', 'formorbit'); ?><input type="text" id="webform-submit-label" value="<?php echo esc_attr(isset($settings['submit_label']) ? $settings['submit_label'] : __('Submit', 'formorbit')); ?>"></label>
                    <div class="webform-confirmation-option" data-confirmation-option="redirect"><label><?php esc_html_e('Redirect URL', 'formorbit'); ?><input type="url" id="webform-redirect-url" value="<?php echo esc_attr($settings['redirect_url'] ?? ''); ?>"></label></div>
                    <?php do_action('webform_builder_confirmation_controls', $form_id, $settings); ?>
                    </div><div class="webform-property-panel" data-panel="access"><h2><?php esc_html_e('Access and limits', 'formorbit'); ?></h2>
                    <label class="webform-check"><input type="checkbox" id="webform-require-login" <?php checked(!empty($settings['require_login'])); ?>> <?php esc_html_e('Require visitors to log in', 'formorbit'); ?></label>
                    <label><?php esc_html_e('Maximum total entries', 'formorbit'); ?><input type="number" min="0" id="webform-submission-limit" value="<?php echo esc_attr(absint($settings['submission_limit'] ?? 0)); ?>"><small><?php esc_html_e('Use 0 for unlimited.', 'formorbit'); ?></small></label>
                    <label><?php esc_html_e('Closed form message', 'formorbit'); ?><textarea id="webform-closed-message" rows="3"><?php echo esc_textarea($settings['closed_message'] ?? __('This form is currently unavailable.', 'formorbit')); ?></textarea></label>
                    <?php do_action('webform_builder_access_controls', $settings, $form_id); ?>
                    </div><div class="webform-property-panel" data-panel="style"><h2><?php esc_html_e('Appearance', 'formorbit'); ?></h2>
                    <?php $free_presets = array('modern' => __('Modern', 'formorbit'), 'minimal' => __('Minimal', 'formorbit'), 'rounded' => __('Rounded', 'formorbit')); $all_presets = apply_filters('webform_style_presets', $free_presets); ?>
                    <label><?php esc_html_e('Style preset', 'formorbit'); ?><span class="webform-preset-picker"><select id="webform-style-preset"><?php foreach ($all_presets as $preset_key => $preset_label) : ?><option value="<?php echo esc_attr($preset_key); ?>" <?php selected($settings['style_preset'] ?? 'modern', $preset_key); ?>><?php echo esc_html($preset_label); ?></option><?php endforeach; ?></select><button type="button" class="button webform-live-preview-trigger" title="<?php esc_attr_e('Preview current form and style', 'formorbit'); ?>"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button></span></label>
                    <label><?php esc_html_e('Accent color', 'formorbit'); ?><input type="color" id="webform-accent-color" value="<?php echo esc_attr($settings['accent_color'] ?? '#6c4bd4'); ?>"></label>
                    <label><?php esc_html_e('Button text color', 'formorbit'); ?><input type="color" id="webform-button-text-color" value="<?php echo esc_attr($settings['button_text_color'] ?? '#ffffff'); ?>"></label>
                    <?php do_action('webform_builder_style_controls', $settings); ?>
                    </div>
                    <?php do_action('webform_builder_property_panels', $form_id, $settings); ?>
                </aside>
            </div>
            <div class="webform-live-preview-modal" id="webform-live-preview-modal" hidden aria-hidden="true"><button type="button" class="webform-live-preview-backdrop" aria-label="<?php esc_attr_e('Close preview', 'formorbit'); ?>"></button><div class="webform-live-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="webform-live-preview-title"><header><div><small><?php esc_html_e('LIVE PREVIEW · UNSAVED CHANGES', 'formorbit'); ?></small><h2 id="webform-live-preview-title"></h2></div><div class="webform-live-preview-devices" role="group" aria-label="<?php esc_attr_e('Preview device', 'formorbit'); ?>"><button type="button" class="is-active" aria-pressed="true" data-live-preview-device="desktop" aria-label="<?php esc_attr_e('Desktop', 'formorbit'); ?>"><span class="dashicons dashicons-desktop"></span></button><button type="button" aria-pressed="false" data-live-preview-device="tablet" aria-label="<?php esc_attr_e('Tablet', 'formorbit'); ?>"><span class="dashicons dashicons-tablet"></span></button><button type="button" aria-pressed="false" data-live-preview-device="mobile" aria-label="<?php esc_attr_e('Mobile', 'formorbit'); ?>"><span class="dashicons dashicons-smartphone"></span></button><button type="button" class="webform-live-preview-reload" aria-label="<?php esc_attr_e('Restart preview', 'formorbit'); ?>"><span class="dashicons dashicons-update"></span></button><button type="button" class="webform-live-preview-close" aria-label="<?php esc_attr_e('Close preview', 'formorbit'); ?>">×</button></div></header><div class="webform-live-preview-viewport is-desktop"><iframe name="formorbit-live-preview-frame" id="webform-live-preview-frame" title="<?php esc_attr_e('Form preview', 'formorbit'); ?>"></iframe><span class="webform-live-preview-loading" aria-hidden="true"></span></div><form id="webform-live-preview-request" method="post" action="<?php echo esc_url(home_url('/')); ?>" target="formorbit-live-preview-frame" hidden><input type="hidden" name="formorbit_live_preview" value="1"><input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('webform_admin')); ?>"><input type="hidden" name="form_id"><input type="hidden" name="name"><input type="hidden" name="schema"><input type="hidden" name="settings"><input type="hidden" name="device"></form><p><?php esc_html_e('Rendered exactly like the published form, using your unsaved changes. Validation, logic and calculations work; nothing is saved, emailed, charged or sent to integrations.', 'formorbit'); ?></p></div></div>
            <?php if (!$form_id && !$template_key && empty($_GET['blank'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?><div class="webform-template-modal fo-start" id="webform-template-modal" role="dialog" aria-modal="true" aria-labelledby="webform-template-title"><div class="webform-template-dialog"><button type="button" class="webform-template-close fo-icon-btn" aria-label="<?php esc_attr_e('Close', 'formorbit'); ?>"><?php echo $icon('x'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><h2 id="webform-template-title"><?php esc_html_e('How would you like to start?', 'formorbit'); ?></h2><p><?php esc_html_e('Templates come with layout, logic and confirmation text already set up.', 'formorbit'); ?></p><div class="fo-start-grid"><a class="webform-template-choice fo-start-card" href="#"><span class="fo-start-icon"><?php echo $icon('plus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><strong><?php esc_html_e('Blank form', 'formorbit'); ?></strong><span><?php esc_html_e('Start with an empty page and add fields from the library.', 'formorbit'); ?></span></a><a class="fo-start-card is-primary" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-templates')); ?>"><span class="fo-start-icon"><?php echo $icon('grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><strong><?php esc_html_e('Browse templates', 'formorbit'); ?></strong><span><?php echo esc_html(sprintf(/* translators: %d: number of templates */ __('%d designed forms for bookings, applications, orders, surveys and more.', 'formorbit'), count(FormOrbit_Templates::all()))); ?></span></a></div></div></div><?php endif; ?>
        </div>
        <?php
    }

    /**
     * Sanitizes unsaved builder data for the live preview exactly as a save would.
     */
    public function sanitize_schema_filter($schema) {
        return $this->sanitize_schema(is_array($schema) ? $schema : array());
    }

    public function live_preview_data($data, $schema_json, $settings_json, $form_id) {
        $schema = json_decode($schema_json, true);
        $settings = json_decode($settings_json, true);
        if (!is_array($schema) || !is_array($settings)) return null;
        return array(
            'schema' => array_slice($this->sanitize_schema($schema), 0, 20),
            'settings' => $this->sanitize_form_settings(map_deep($settings, array($this, 'sanitize_decoded_setting')), $form_id),
        );
    }

    public function save_form() {
        check_ajax_referer('webform_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'formorbit')), 403);
        }
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if ($form_id && (get_post_type($form_id) !== 'webform_form' || !current_user_can('edit_post', $form_id))) {
            wp_send_json_error(array('message' => __('Form not found or permission denied.', 'formorbit')), 403);
        }
        $schema_json = isset($_POST['schema']) ? wp_unslash($_POST['schema']) : '[]';
        $settings_json = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '{}';
        $decoded_schema = json_decode($schema_json, true);
        $decoded_settings = json_decode($settings_json, true);
        if (!is_array($decoded_schema) || !is_array($decoded_settings)) {
            wp_send_json_error(array('message' => __('Invalid form data.', 'formorbit')), 400);
        }
        $schema = $this->sanitize_schema($decoded_schema);
        $settings = map_deep($decoded_settings, array($this, 'sanitize_decoded_setting'));
        if (count($schema) > 20) {
            wp_send_json_error(array('message' => __('A form may contain up to 20 stages.', 'formorbit')), 400);
        }
        $postarr = array(
            'post_title' => sanitize_text_field(isset($_POST['name']) ? wp_unslash($_POST['name']) : ''),
            'post_type' => 'webform_form',
            'post_status' => isset($_POST['status']) && sanitize_key(wp_unslash($_POST['status'])) === 'draft' ? 'draft' : 'publish',
        );
        if ($form_id) {
            $postarr['ID'] = $form_id;
        }
        $form_id = wp_insert_post($postarr, true);
        if (is_wp_error($form_id)) {
            wp_send_json_error(array('message' => $form_id->get_error_message()), 500);
        }
        update_post_meta($form_id, '_webform_schema', $schema);
        $clean_settings = $this->sanitize_form_settings($settings, $form_id);
        update_post_meta($form_id, '_webform_settings', $clean_settings);
        delete_post_meta($form_id, '_formorbit_autosave');
        wp_send_json_success(array('id' => $form_id, 'message' => __('Saved', 'formorbit'), 'status' => get_post_status($form_id), 'shortcode' => '[formorbit id="' . $form_id . '"]'));
    }

    /**
     * Sanitizes decoded form settings for storage. Shared by the builder save and template installs.
     */
    private function sanitize_form_settings($settings, $form_id) {
        $confirmation_types = array_keys(apply_filters('webform_confirmation_types', array('message' => 'Message', 'redirect' => 'Redirect')));
        $clean_settings = array(
            'success_message' => wp_kses_post($settings['success_message'] ?? ''),
            'confirmation_type' => in_array($settings['confirmation_type'] ?? 'message', $confirmation_types, true) ? ($settings['confirmation_type'] ?? 'message') : 'message',
            'notification_email' => sanitize_email($settings['notification_email'] ?? ''),
            'submit_label' => sanitize_text_field($settings['submit_label'] ?? __('Submit', 'formorbit')),
            'redirect_url' => esc_url_raw($settings['redirect_url'] ?? ''),
            'require_login' => !empty($settings['require_login']),
            'submission_limit' => absint($settings['submission_limit'] ?? 0),
            'closed_message' => sanitize_textarea_field($settings['closed_message'] ?? __('This form is currently unavailable.', 'formorbit')),
            'style_preset' => array_key_exists($settings['style_preset'] ?? '', apply_filters('webform_style_presets', array('modern' => 'Modern', 'minimal' => 'Minimal', 'rounded' => 'Rounded'))) ? $settings['style_preset'] : 'modern',
            'accent_color' => sanitize_hex_color($settings['accent_color'] ?? '') ?: '#6c4bd4',
            'button_text_color' => sanitize_hex_color($settings['button_text_color'] ?? '') ?: '#ffffff',
        );
        $clean_settings = apply_filters('webform_sanitize_form_settings', $clean_settings, $settings, $form_id);
        // Keep dormant service configuration when editing without an activated connector.
        if (!apply_filters('formorbit_integrations_enabled', false)) {
            $stored = (array) get_post_meta($form_id, '_webform_settings', true);
            foreach (array('webhook_url', 'mailchimp_list', 'brevo_list', 'activecampaign_list', 'leadconnector_enabled', 'contact_integrations', 'calendar_provider', 'payment_provider', 'admin_sms_enabled', 'user_sms_enabled', 'user_sms_phone_field', 'sms_message') as $key) {
                if (array_key_exists($key, $stored)) $clean_settings[$key] = $stored[$key];
                else unset($clean_settings[$key]);
            }
        }
        return $clean_settings;
    }

    /**
     * Creates a form from a library template and opens it in the builder.
     */
    public function install_template() {
        $key = isset($_GET['template']) ? sanitize_key(wp_unslash($_GET['template'])) : '';
        check_admin_referer('formorbit_install_template_' . $key);
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'), 403);
        $template = FormOrbit_Templates::get($key);
        if (!$template) {
            wp_safe_redirect(admin_url('admin.php?page=formorbit-templates&fo_notice=missing'));
            exit;
        }
        if (!empty($template['pro']) && !apply_filters('formorbit_pro_templates_enabled', false)) {
            wp_safe_redirect(admin_url('admin.php?page=formorbit-templates&fo_notice=pro'));
            exit;
        }
        $form_id = wp_insert_post(array('post_title' => sanitize_text_field($template['name']), 'post_type' => 'webform_form', 'post_status' => 'publish'), true);
        if (is_wp_error($form_id)) wp_die(esc_html($form_id->get_error_message()), 500);
        update_post_meta($form_id, '_webform_schema', $this->sanitize_schema($template['schema']));
        update_post_meta($form_id, '_webform_settings', $this->sanitize_form_settings(map_deep((array) ($template['settings'] ?? array()), array($this, 'sanitize_decoded_setting')), $form_id));
        update_post_meta($form_id, '_formorbit_template', $key);
        do_action('formorbit_template_installed', $form_id, $key, $template);
        wp_safe_redirect(admin_url('admin.php?page=formorbit-builder&form_id=' . $form_id . '&fo_installed=1'));
        exit;
    }

    /**
     * Server-side autosave. Stored beside the form so the live version is untouched until the user saves.
     */
    public function autosave_form() {
        check_ajax_referer('webform_admin', 'nonce');
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if (!$form_id || get_post_type($form_id) !== 'webform_form' || !current_user_can('manage_options') || !current_user_can('edit_post', $form_id)) {
            wp_send_json_error(array('message' => __('Form not found or permission denied.', 'formorbit')), 403);
        }
        $schema = json_decode(isset($_POST['schema']) ? wp_unslash($_POST['schema']) : '[]', true);
        $settings = json_decode(isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '{}', true);
        if (!is_array($schema) || !is_array($settings) || count($schema) > 20) {
            wp_send_json_error(array('message' => __('Invalid form data.', 'formorbit')), 400);
        }
        update_post_meta($form_id, '_formorbit_autosave', array(
            'time' => time(),
            'user' => get_current_user_id(),
            'name' => sanitize_text_field(isset($_POST['name']) ? wp_unslash($_POST['name']) : ''),
            'schema' => $this->sanitize_schema($schema),
        ));
        wp_send_json_success(array('time' => time()));
    }

    public function discard_autosave() {
        check_ajax_referer('webform_admin', 'nonce');
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if ($form_id && get_post_type($form_id) === 'webform_form' && current_user_can('manage_options')) {
            delete_post_meta($form_id, '_formorbit_autosave');
        }
        wp_send_json_success();
    }

    public function sanitize_decoded_setting($value) {
        return is_string($value) ? wp_kses_post($value) : $value;
    }

    private function sanitize_schema($schema) {
        $clean = array();
        $base_types = array('name', 'text', 'email', 'textarea', 'select', 'radio', 'checkbox', 'number', 'date', 'time', 'phone', 'url', 'file', 'consent', 'poll', 'quiz', 'rating', 'slider', 'hidden', 'html', 'captcha', 'heading');
        $allowed_types = array_unique(array_merge($base_types, apply_filters('webform_allowed_field_types', $base_types)));
        $allowed_operators = array('equals', 'not_equals', 'contains', 'not_contains', 'starts_with', 'ends_with', 'greater_than', 'less_than', 'not_empty', 'empty');
        $seen_ids = array();
        foreach ($schema as $stage_index => $stage) {
            $stage_id = sanitize_key($stage['id'] ?? '');
            if (!$stage_id || isset($seen_ids[$stage_id])) {
                $stage_id = 'stage_' . ($stage_index + 1) . '_' . wp_generate_password(6, false, false);
            }
            $seen_ids[$stage_id] = true;
            $clean_stage = array('id' => $stage_id, 'title' => sanitize_text_field($stage['title'] ?? ''), 'fields' => array());
            foreach (array_slice((array) ($stage['fields'] ?? array()), 0, 100) as $field_index => $field) {
                $type = in_array($field['type'] ?? '', $allowed_types, true) ? $field['type'] : 'text';
                $field_id = sanitize_key($field['id'] ?? '');
                if (!$field_id || isset($seen_ids[$field_id])) {
                    $field_id = 'field_' . ($stage_index + 1) . '_' . ($field_index + 1) . '_' . wp_generate_password(6, false, false);
                }
                $seen_ids[$field_id] = true;
                $date_rule = in_array($field['date_rule'] ?? 'any', array('any', 'future', 'past', 'custom'), true) ? ($field['date_rule'] ?? 'any') : 'any';
                $date_min = sanitize_text_field($field['date_min'] ?? '');
                $date_max = sanitize_text_field($field['date_max'] ?? '');
                $date_min_object = DateTime::createFromFormat('!Y-m-d', $date_min);
                $date_max_object = DateTime::createFromFormat('!Y-m-d', $date_max);
                $date_min = $date_min_object && $date_min_object->format('Y-m-d') === $date_min ? $date_min : '';
                $date_max = $date_max_object && $date_max_object->format('Y-m-d') === $date_max ? $date_max : '';
                if ($date_min && $date_max && $date_min > $date_max) {
                    $date_swap = $date_min;
                    $date_min = $date_max;
                    $date_max = $date_swap;
                }
                $clean_field = array(
                    'id' => $field_id,
                    'type' => $type,
                    'label' => substr(sanitize_text_field($field['label'] ?? ''), 0, 200),
                    'placeholder' => substr(sanitize_text_field($field['placeholder'] ?? ''), 0, 300),
                    'help' => substr(sanitize_text_field($field['help'] ?? ''), 0, 300),
                    'hide_label' => !empty($field['hide_label']),
                    'required' => !empty($field['required']),
                    'row_start' => !empty($field['row_start']),
                    'options' => array_slice(array_values(array_filter(array_map('sanitize_text_field', (array) ($field['options'] ?? array())))), 0, 100),
                    'choice_columns' => min(4, max(1, absint($field['choice_columns'] ?? 1))),
                    'allowed_extensions' => preg_replace('/[^a-z0-9,\s]/', '', strtolower($field['allowed_extensions'] ?? 'jpg,jpeg,png,pdf,doc,docx')),
                    'max_size' => min(20, max(1, absint($field['max_size'] ?? 5))),
                    'correct_answer' => sanitize_text_field($field['correct_answer'] ?? ''),
                    'points' => min(100, max(1, absint($field['points'] ?? 1))),
                    'default_value' => sanitize_text_field($field['default_value'] ?? ''),
                    'html' => wp_kses_post($field['html'] ?? ''),
                    'rows' => min(30, max(2, absint($field['rows'] ?? 5))),
                    'date_rule' => $date_rule,
                    'date_min' => $date_min,
                    'date_max' => $date_max,
                    'phone_country' => isset(formorbit_phone_countries()[strtoupper($field['phone_country'] ?? 'US')]) ? strtoupper($field['phone_country'] ?? 'US') : 'US',
                    'phone_country_selector' => !isset($field['phone_country_selector']) || !empty($field['phone_country_selector']),
                    'name_format' => in_array($field['name_format'] ?? 'first_last', array('full', 'first', 'middle', 'last', 'first_middle', 'first_last', 'middle_last', 'first_middle_last'), true) ? ($field['name_format'] ?? 'first_last') : 'first_last',
                    'consent_text' => substr(sanitize_textarea_field($field['consent_text'] ?? ($field['label'] ?? '')), 0, 1000),
                    'consent_url' => esc_url_raw($field['consent_url'] ?? ''),
                    'consent_link_text' => substr(sanitize_text_field($field['consent_link_text'] ?? __('Read the policy', 'formorbit')), 0, 120),
                    'min' => floatval($field['min'] ?? 0),
                    'max' => floatval($field['max'] ?? 100),
                    'step' => max(0.01, floatval($field['step'] ?? 1)),
                    'slider_default' => isset($field['slider_default']) && $field['slider_default'] !== '' && is_numeric($field['slider_default']) ? floatval($field['slider_default']) : '',
                    'slider_prefix' => substr(sanitize_text_field($field['slider_prefix'] ?? ''), 0, 12),
                    'slider_suffix' => substr(sanitize_text_field($field['slider_suffix'] ?? ''), 0, 12),
                    'slider_show_bounds' => !isset($field['slider_show_bounds']) || !empty($field['slider_show_bounds']),
                    'rating_max' => min(10, max(3, absint($field['rating_max'] ?? 5))),
                    'rating_icon' => in_array(($field['rating_icon'] = $field['rating_icon'] ?? 'star'), array('star', 'heart', 'circle', 'number'), true) ? $field['rating_icon'] : 'star',
                    'rating_size' => in_array(($field['rating_size'] = $field['rating_size'] ?? 'md'), array('sm', 'md', 'lg', 'xl'), true) ? $field['rating_size'] : 'md',
                    'rating_color' => sanitize_hex_color($field['rating_color'] ?? '') ?: '',
                    'rating_low_label' => substr(sanitize_text_field($field['rating_low_label'] ?? ''), 0, 60),
                    'rating_high_label' => substr(sanitize_text_field($field['rating_high_label'] ?? ''), 0, 60),
                    'condition' => formorbit_sanitize_condition($field['condition'] ?? array(), $allowed_operators),
                );
                $clean_stage['fields'][] = apply_filters('webform_sanitize_field', $clean_field, $field);
            }
            $clean[] = $clean_stage;
        }
        return $clean;
    }

    public function delete_form() {
        check_ajax_referer('webform_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'formorbit')), 403);
        }
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if (!$form_id || get_post_type($form_id) !== 'webform_form') {
            wp_send_json_error(array('message' => __('Form not found.', 'formorbit')), 404);
        }
        wp_trash_post($form_id);
        wp_send_json_success();
    }

    public function restore_form() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        $form_id = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;
        check_admin_referer('webform_restore_' . $form_id);
        if (!$form_id || get_post_type($form_id) !== 'webform_form' || get_post_status($form_id) !== 'trash') wp_die(esc_html__('Trashed form not found.', 'formorbit'));
        wp_untrash_post($form_id);
        wp_safe_redirect(admin_url('admin.php?page=formorbit&form_status=trash'));
        exit;
    }

    public function permanently_delete_form() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        $form_id = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;
        check_admin_referer('webform_permanently_delete_' . $form_id);
        if (!$form_id || get_post_type($form_id) !== 'webform_form' || get_post_status($form_id) !== 'trash') wp_die(esc_html__('Trashed form not found.', 'formorbit'));
        $entry_ids = get_posts(array('post_type' => 'webform_entry', 'post_status' => 'private', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_webform_form_id', 'meta_value' => $form_id));
        foreach ($entry_ids as $entry_id) wp_delete_post($entry_id, true);
        wp_delete_post($form_id, true);
        wp_safe_redirect(admin_url('admin.php?page=formorbit&form_status=trash'));
        exit;
    }

    public function duplicate_form() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        $form_id = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;
        check_admin_referer('webform_duplicate_' . $form_id);
        if (get_post_type($form_id) !== 'webform_form') wp_die(esc_html__('Form not found.', 'formorbit'));
        $copy_id = wp_insert_post(array('post_type' => 'webform_form', 'post_status' => 'publish', 'post_title' => sprintf(__('%s (Copy)', 'formorbit'), get_the_title($form_id))));
        update_post_meta($copy_id, '_webform_schema', get_post_meta($form_id, '_webform_schema', true));
        update_post_meta($copy_id, '_webform_settings', get_post_meta($form_id, '_webform_settings', true));
        wp_safe_redirect(admin_url('admin.php?page=formorbit-builder&form_id=' . $copy_id));
        exit;
    }

    public function delete_entry() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        $entry_id = isset($_GET['entry_id']) ? absint($_GET['entry_id']) : 0;
        check_admin_referer('webform_delete_entry_' . $entry_id);
        if (get_post_type($entry_id) === 'webform_entry') wp_delete_post($entry_id, true);
        wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=formorbit-entries'));
        exit;
    }

    protected function csv_cell($value) {
        $value = (string) $value;
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }

    public function suppress_editor_notices() {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ($page !== 'formorbit' && strpos($page, 'formorbit-') !== 0) return;
        // Keep actionable FormOrbit notices; unrelated plugin notices remain on other screens.
        global $wp_filter;
        foreach (array('admin_notices', 'all_admin_notices') as $hook) {
            if (empty($wp_filter[$hook]->callbacks)) continue;
            foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
                foreach ($callbacks as $callback) {
                    $function = $callback['function'];
                    $owner = is_array($function) ? (is_object($function[0]) ? get_class($function[0]) : $function[0]) : '';
                    $ours = preg_match('/^(?:Webform|FormOrbit)_/i', $owner);
                    if (!$ours || (is_array($function) && $function[1] === 'review_notice')) remove_action($hook, $function, $priority);
                }
            }
        }
        // WordPress moves notices after this marker instead of into the first panel heading.
        add_action('admin_notices', array($this, 'notice_boundary'), PHP_INT_MAX);
    }

    public function notice_boundary() {
        echo '<div class="wp-header-end formorbit-notice-boundary"></div>';
    }

    public function builder_admin_title($admin_title, $title) {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ($page !== 'formorbit-builder') return $admin_title;
        $form_id = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;
        if (!$form_id || get_post_type($form_id) !== 'webform_form') return $admin_title;
        return sprintf(__('Edit “%1$s” ‹ FormOrbit — %2$s', 'formorbit'), get_the_title($form_id), get_bloginfo('name'));
    }

    public function settings_page() {
        if (!current_user_can('manage_options')) return;
        $stored_settings = (array) get_option('webform_global_settings', array());
        $profile_status = (array) get_option('formorbit_site_profile_status', array());
        $default_recaptcha_mode = !empty($stored_settings['recaptcha_secret_key']) ? 'classic' : 'enterprise';
        $settings = wp_parse_args($stored_settings, array('recaptcha_enabled' => false, 'recaptcha_mode' => $default_recaptcha_mode, 'recaptcha_site_key' => '', 'recaptcha_secret_key' => '', 'recaptcha_project_id' => '', 'recaptcha_api_key' => '', 'recaptcha_action' => 'WEBFORM_SUBMIT', 'usage_sharing_enabled' => false));
        ?>
        <div class="wrap webform-wrap"><div class="webform-page-head"><div><h1><?php esc_html_e('Settings', 'formorbit'); ?></h1><p><?php esc_html_e('Global security and service configuration.', 'formorbit'); ?></p></div></div>
        <form class="webform-settings-card webform-recaptcha-settings" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post"><input type="hidden" name="action" value="formorbit_save_global_settings"><?php wp_nonce_field('webform_save_global_settings'); ?>
            <div class="webform-settings-card-head"><span class="dashicons dashicons-shield"></span><div><h2><?php esc_html_e('Google reCAPTCHA', 'formorbit'); ?></h2><p><?php esc_html_e('Protect forms with a Google Cloud checkbox key or a compatible classic v2 key.', 'formorbit'); ?></p></div></div>
            <label class="webform-settings-toggle"><input type="checkbox" name="recaptcha_enabled" value="1" <?php checked(!empty($settings['recaptcha_enabled'])); ?>><span><?php esc_html_e('Enable Google reCAPTCHA on CAPTCHA fields', 'formorbit'); ?></span></label>
            <label><?php esc_html_e('Integration type', 'formorbit'); ?><select name="recaptcha_mode" id="webform-recaptcha-mode"><option value="enterprise" <?php selected($settings['recaptcha_mode'], 'enterprise'); ?>><?php esc_html_e('Google Cloud reCAPTCHA (recommended)', 'formorbit'); ?></option><option value="classic" <?php selected($settings['recaptcha_mode'], 'classic'); ?>><?php esc_html_e('Classic or migrated v2 compatibility', 'formorbit'); ?></option></select></label>
            <label><?php esc_html_e('Site key', 'formorbit'); ?><input name="recaptcha_site_key" value="<?php echo esc_attr($settings['recaptcha_site_key']); ?>" autocomplete="off"><small><?php esc_html_e('This is the value used in the data-sitekey attribute Google provides.', 'formorbit'); ?></small></label>
            <div class="webform-recaptcha-panel" data-mode="enterprise"><label><?php esc_html_e('Google Cloud project ID', 'formorbit'); ?><input name="recaptcha_project_id" value="<?php echo esc_attr($settings['recaptcha_project_id']); ?>" autocomplete="off"></label><label><?php esc_html_e('Google Cloud API key', 'formorbit'); ?><input type="password" name="recaptcha_api_key" value="<?php echo esc_attr($settings['recaptcha_api_key']); ?>" autocomplete="new-password"><small><?php esc_html_e('Use a restricted server API key with the reCAPTCHA Enterprise API enabled.', 'formorbit'); ?></small></label><label><?php esc_html_e('Expected action', 'formorbit'); ?><input name="recaptcha_action" value="<?php echo esc_attr($settings['recaptcha_action']); ?>" pattern="[A-Za-z0-9_\/\-]+"><small><?php esc_html_e('The frontend and backend must use the same action.', 'formorbit'); ?></small></label></div>
            <div class="webform-recaptcha-panel" data-mode="classic"><label><?php esc_html_e('Secret key', 'formorbit'); ?><input type="password" name="recaptcha_secret_key" value="<?php echo esc_attr($settings['recaptcha_secret_key']); ?>" autocomplete="new-password"></label><p class="description"><?php esc_html_e('Migrated classic keys can continue using SiteVerify. New Google Cloud keys should use the recommended mode above.', 'formorbit'); ?></p></div>
            <div class="webform-settings-card-head"><span class="dashicons dashicons-update"></span><div><h2><?php esc_html_e('Compatibility profile', 'formorbit'); ?></h2><p><?php esc_html_e('Help Web Ninja LLC improve FormOrbit updates, compatibility, and support for your WordPress setup.', 'formorbit'); ?></p></div></div>
            <label class="webform-settings-toggle"><input type="checkbox" name="usage_sharing_enabled" value="1" <?php checked(!empty($settings['usage_sharing_enabled'])); ?>><span><?php esc_html_e('Share a basic compatibility profile with Web Ninja LLC', 'formorbit'); ?></span></label>
            <p class="description"><?php esc_html_e('Includes basic website and software details only. Forms, entries, passwords, payment information, and visitor data are never included.', 'formorbit'); ?></p>
            <?php if (!empty($profile_status['last_sent'])) : ?><p class="description"><strong><?php esc_html_e('Compatibility check:', 'formorbit'); ?></strong> <?php echo esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), absint($profile_status['last_sent']))); ?><?php foreach ((array) ($profile_status['results'] ?? array()) as $product => $result) : ?> · <?php echo esc_html($product); ?>: <?php echo !empty($result['success']) ? esc_html__('Connected', 'formorbit') : esc_html(sprintf(__('Not connected (HTTP %d)', 'formorbit'), absint($result['code'] ?? 0))); ?><?php if (empty($result['success']) && !empty($result['message'])) : ?> — <?php echo esc_html($result['message']); ?><?php endif; ?><?php endforeach; ?></p><?php endif; ?>
            <button class="button button-primary"><?php esc_html_e('Save settings', 'formorbit'); ?></button>
        </form></div>
        <?php
    }

    public function save_global_settings() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('webform_save_global_settings');
        $usage_sharing_enabled = !empty($_POST['usage_sharing_enabled']);
        update_option('webform_global_settings', array(
            'recaptcha_enabled' => !empty($_POST['recaptcha_enabled']),
            'recaptcha_mode' => in_array($_POST['recaptcha_mode'] ?? '', array('enterprise', 'classic'), true) ? sanitize_key(wp_unslash($_POST['recaptcha_mode'])) : 'enterprise',
            'recaptcha_site_key' => sanitize_text_field(wp_unslash($_POST['recaptcha_site_key'] ?? '')),
            'recaptcha_secret_key' => sanitize_text_field(wp_unslash($_POST['recaptcha_secret_key'] ?? '')),
            'recaptcha_project_id' => sanitize_text_field(wp_unslash($_POST['recaptcha_project_id'] ?? '')),
            'recaptcha_api_key' => sanitize_text_field(wp_unslash($_POST['recaptcha_api_key'] ?? '')),
            'recaptcha_action' => preg_replace('/[^A-Za-z0-9_\\/-]/', '', wp_unslash($_POST['recaptcha_action'] ?? 'WEBFORM_SUBMIT')),
            'usage_sharing_enabled' => $usage_sharing_enabled,
        ), false);
        if ($usage_sharing_enabled) do_action('formorbit_site_profile_sync');
        wp_safe_redirect(admin_url('admin.php?page=formorbit-settings'));
        exit;
    }

    public function tools_page() {
        if (!current_user_can('manage_options')) return;
        $active_tab = isset($_GET['tab']) && sanitize_key(wp_unslash($_GET['tab'])) === 'resources' ? 'resources' : 'transfer';
        $forms = get_posts(array('post_type' => 'webform_form', 'post_status' => array('publish', 'draft'), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
        ?>
        <div class="wrap webform-wrap webform-tools-wrap"><div class="webform-page-head"><div><h1><?php esc_html_e('Import & Export', 'formorbit'); ?></h1><p><?php esc_html_e('Move forms, access product resources, and get help in one place.', 'formorbit'); ?></p></div></div>
        <nav class="nav-tab-wrapper webform-tools-tabs" aria-label="<?php esc_attr_e('FormOrbit tools', 'formorbit'); ?>">
            <a class="nav-tab <?php echo esc_attr($active_tab === 'transfer' ? 'nav-tab-active' : ''); ?>" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-tools')); ?>"><span class="dashicons dashicons-migrate" aria-hidden="true"></span><?php esc_html_e('Import / Export', 'formorbit'); ?></a>
            <a class="nav-tab <?php echo esc_attr($active_tab === 'resources' ? 'nav-tab-active' : ''); ?>" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-tools&tab=resources')); ?>"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><?php esc_html_e('Resources', 'formorbit'); ?></a>
        </nav>
        <?php if ($active_tab === 'transfer') : ?><div class="webform-transfer-grid">
            <form class="webform-settings-card" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="formorbit_import"><?php wp_nonce_field('webform_import'); ?>
                <h2><?php esc_html_e('Import a form', 'formorbit'); ?></h2>
                <label><?php esc_html_e('Source', 'formorbit'); ?><select name="source"><option value="auto"><?php esc_html_e('Detect automatically', 'formorbit'); ?></option><option value="webform">FormOrbit</option><option value="wpforms">WPForms</option><option value="gravity">Gravity Forms</option><option value="fluent">Fluent Forms</option><option value="formidable">Formidable Forms</option><option value="forminator">Forminator</option><option value="cf7">Contact Form 7</option></select></label>
                <label><?php esc_html_e('Import file', 'formorbit'); ?><input type="file" name="import_file" accept=".json,.csv,.xml,.txt,application/json,text/csv,application/xml,text/xml,text/plain"></label>
                <p class="description"><?php esc_html_e('Supported formats: JSON, CSV, XML, and Contact Form 7 text markup. Maximum file size: 5 MB.', 'formorbit'); ?></p>
                <label><?php esc_html_e('Or paste exported content', 'formorbit'); ?><textarea name="import_content" rows="10"></textarea></label>
                <button class="button button-primary"><?php esc_html_e('Import and edit', 'formorbit'); ?></button>
            </form>
            <div><?php do_action('webform_import_export_tools', $forms); ?></div>
        </div><?php else : ?>
            <div class="webform-tools-resource-grid">
                <article class="webform-tool-resource-card"><span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span><div><h2><?php esc_html_e('FormOrbit product page', 'formorbit'); ?></h2><p><?php esc_html_e('Explore FormOrbit Pro features, integrations, licensing plans, and product information.', 'formorbit'); ?></p><a class="button" href="<?php echo esc_url('https://www.webninjallc.com/plugins/formorbit/'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Visit FormOrbit', 'formorbit'); ?><span class="dashicons dashicons-external" aria-hidden="true"></span></a></div></article>
                <?php do_action('formorbit_tools_resources'); ?>
            </div>
        <?php endif; ?></div>
        <?php
    }

    public function import_page() {
        $this->tools_page();
    }

    public function import_form() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('webform_import');
        $source = sanitize_key(wp_unslash($_POST['source'] ?? ''));
        $content = trim((string) wp_unslash($_POST['import_content'] ?? ''));
        $filename = '';
        if (!$content && !empty($_FILES['import_file']['tmp_name']) && absint($_FILES['import_file']['size']) <= 5 * MB_IN_BYTES) {
            $filename = sanitize_file_name(wp_unslash($_FILES['import_file']['name'] ?? ''));
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
            global $wp_filesystem;
            $content = $wp_filesystem->get_contents($_FILES['import_file']['tmp_name']);
        }
        if (!$content) wp_die(esc_html__('No import content was provided.', 'formorbit'));
        if ($source === 'cf7') {
            $converted = $this->convert_cf7($content);
        } else {
            $format = $this->detect_import_format($content, $filename);
            if ($format === 'csv') {
                $converted = $this->convert_csv_form($content);
            } elseif ($format === 'xml') {
                $converted = $this->convert_xml_form($content, $source);
            } else {
                $decoded = json_decode($content, true);
                if (!is_array($decoded)) wp_die(esc_html__('The import file is not valid JSON.', 'formorbit'));
                if (isset($decoded['forms']) && is_array($decoded['forms']) && in_array($source, array('auto', 'webform'), true)) {
                    $created = 0;
                    foreach (array_slice($decoded['forms'], 0, 200) as $item) {
                        if (!is_array($item) || empty($item['schema']) || !$this->import_has_fields((array) $item['schema'])) continue;
                        if ($this->create_imported_form(array('name' => sanitize_text_field($item['name'] ?? ''), 'schema' => (array) $item['schema'], 'settings' => (array) ($item['settings'] ?? array()), 'template' => $item['template'] ?? '', 'native' => true))) $created++;
                    }
                    if (!$created) wp_die(esc_html__('The collection did not contain any forms with supported fields.', 'formorbit'));
                    wp_safe_redirect(admin_url('admin.php?page=formorbit&imported=' . $created));
                    exit;
                }
                if ($source === 'forminator' || ($source === 'auto' && $this->looks_like_forminator($decoded))) {
                    $converted = $this->convert_forminator($decoded);
                } elseif ($source === 'formidable' || ($source === 'auto' && $this->looks_like_formidable($decoded))) {
                    $converted = $this->convert_formidable($decoded);
                } else {
                    $converted = $this->convert_json_form($decoded);
                }
            }
        }
        if (empty($converted['schema']) || !$this->import_has_fields($converted['schema'])) wp_die(esc_html__('No supported fields were found in the export. Confirm the correct source plugin is selected and export the form structure rather than its entries.', 'formorbit'));
        $form_id = $this->create_imported_form($converted);
        if (!$form_id) wp_die(esc_html__('The imported form could not be created.', 'formorbit'));
        wp_safe_redirect(admin_url('admin.php?page=formorbit-builder&form_id=' . $form_id));
        exit;
    }

    /**
     * Creates one form from converted import data. Native FormOrbit exports keep every
     * setting they carry; other sources get safe defaults.
     */
    private function create_imported_form($converted) {
        $form_id = wp_insert_post(array('post_type' => 'webform_form', 'post_status' => 'publish', 'post_title' => sanitize_text_field(($converted['name'] ?? '') ?: __('Imported Form', 'formorbit'))));
        if (!$form_id || is_wp_error($form_id)) return 0;
        update_post_meta($form_id, '_webform_schema', $this->sanitize_schema($converted['schema']));
        if (!empty($converted['native'])) {
            $raw = map_deep((array) ($converted['settings'] ?? array()), array($this, 'sanitize_decoded_setting'));
            $settings = $this->sanitize_form_settings($raw, $form_id);
            // Keep connector choices for when the matching service is connected; credentials are never in exports.
            foreach (array('mailchimp_list', 'brevo_list', 'activecampaign_list', 'leadconnector_enabled', 'contact_integrations', 'calendar_provider', 'payment_provider', 'admin_sms_enabled', 'user_sms_enabled', 'user_sms_phone_field', 'sms_message', 'followup_channel') as $key) {
                if (!array_key_exists($key, $settings) && array_key_exists($key, $raw)) $settings[$key] = $raw[$key];
            }
            update_post_meta($form_id, '_webform_settings', $settings);
            $template = sanitize_key($converted['template'] ?? '');
            if ($template) update_post_meta($form_id, '_formorbit_template', $template);
        } else {
            update_post_meta($form_id, '_webform_settings', $this->sanitize_import_settings($converted['settings'] ?? array()));
        }
        return (int) $form_id;
    }

    private function detect_import_format($content, $filename) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($extension, array('csv', 'xml', 'json'), true)) {
            return $extension;
        }
        $trimmed = ltrim($content);
        if (strpos($trimmed, '<') === 0) return 'xml';
        if (strpos($trimmed, '{') === 0 || strpos($trimmed, '[') === 0) return 'json';
        return 'csv';
    }

    private function convert_csv_form($content) {
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $header = array_map('sanitize_key', str_getcsv((string) array_shift($lines)));
        $required_columns = array('stage_title', 'field_type', 'label');
        if (array_diff($required_columns, $header)) {
            wp_die(esc_html__('The CSV must include stage_title, field_type, and label columns.', 'formorbit'));
        }
        $stages = array();
        $name = __('Imported Form', 'formorbit');
        $settings = array();
        foreach ($lines as $line) {
            if (trim($line) === '') continue;
            $values = str_getcsv($line);
            $row = array_combine($header, array_pad($values, count($header), ''));
            if (!$row) continue;
            if (!empty($row['form_name'])) $name = sanitize_text_field($row['form_name']);
            if (!empty($row['settings_json']) && !$settings) {
                $decoded_settings = json_decode($row['settings_json'], true);
                if (is_array($decoded_settings)) $settings = $decoded_settings;
            }
            $stage_title = sanitize_text_field($row['stage_title']);
            $stage_key = sanitize_key($row['stage_id'] ?? $stage_title) ?: 'stage_' . (count($stages) + 1);
            if (!isset($stages[$stage_key])) $stages[$stage_key] = array('id' => $stage_key, 'title' => $stage_title ?: __('Imported Form', 'formorbit'), 'fields' => array());
            $options = !empty($row['options']) ? preg_split('/\s*\|\s*/', $row['options']) : array();
            $field = array('id' => sanitize_key($row['field_id'] ?? '') ?: 'field_' . wp_generate_password(6, false, false), 'type' => $this->map_import_type($row['field_type']), 'label' => sanitize_text_field($row['label']), 'placeholder' => sanitize_text_field($row['placeholder'] ?? ''), 'required' => in_array(strtolower((string) ($row['required'] ?? '')), array('1', 'yes', 'true', 'required'), true), 'options' => array_map('sanitize_text_field', $options));
            if (!empty($row['field_json'])) {
                $decoded_field = json_decode($row['field_json'], true);
                if (is_array($decoded_field)) $field = array_merge($field, $decoded_field);
            }
            $stages[$stage_key]['fields'][] = $field;
        }
        return array('name' => $name, 'schema' => array_values($stages), 'settings' => $settings);
    }

    private function convert_xml_form($content, $source) {
        if (!function_exists('simplexml_load_string')) {
            wp_die(esc_html__('XML support is not available on this server.', 'formorbit'));
        }
        $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        if ($xml === false) wp_die(esc_html__('The import file is not valid XML.', 'formorbit'));
        $root_name = $xml->getName();
        if ($root_name === 'webform-export') {
            $name = sanitize_text_field((string) $xml->form->name);
            $settings = json_decode((string) $xml->form->settings, true);
            $stages = array();
            foreach ($xml->form->stages->stage as $stage_node) {
                $stage = array('id' => sanitize_key((string) $stage_node['id']), 'title' => sanitize_text_field((string) $stage_node['title']), 'fields' => array());
                foreach ($stage_node->field as $field_node) {
                    $field = json_decode((string) $field_node, true);
                    if (is_array($field)) $stage['fields'][] = $field;
                }
                $stages[] = $stage;
            }
            return array('name' => $name, 'schema' => $stages, 'settings' => is_array($settings) ? $settings : array());
        }
        if ($source === 'formidable' || stripos($root_name, 'formidable') !== false) {
            $formidable = $this->convert_formidable_xml($xml);
            if (!empty($formidable['schema'][0]['fields'])) return $formidable;
        }
        $decoded = json_decode(wp_json_encode($xml), true);
        return $source === 'forminator' ? $this->convert_forminator($decoded) : ($source === 'formidable' || stripos($root_name, 'formidable') !== false ? $this->convert_formidable($decoded) : $this->convert_json_form($decoded));
    }

    private function convert_formidable_xml($xml) {
        $form_nodes = $xml->xpath('//*[local-name()="form"]');
        $form_node = !empty($form_nodes) ? $form_nodes[0] : $xml;
        $name_nodes = $form_node->xpath('.//*[local-name()="name" or local-name()="title"]');
        $name = !empty($name_nodes) ? sanitize_text_field((string) $name_nodes[0]) : __('Imported Formidable Form', 'formorbit');
        $field_nodes = $form_node->xpath('.//*[local-name()="field"]');
        if (empty($field_nodes)) $field_nodes = $xml->xpath('//*[local-name()="field"]');
        $fields = array();
        foreach ((array) $field_nodes as $field_node) {
            $field = json_decode(wp_json_encode($field_node), true);
            if (!is_array($field)) continue;
            foreach ($field_node->attributes() as $attribute => $value) $field[(string) $attribute] = (string) $value;
            $fields[] = $field;
        }
        return $this->build_imported_form($name, $fields, 'formidable');
    }

    private function convert_forminator($data) {
        $node = isset($data['data']) && is_array($data['data']) ? $data['data'] : $data;
        $name = sanitize_text_field($node['name'] ?? ($node['settings']['formName'] ?? ($node['settings']['form_name'] ?? __('Imported Forminator Form', 'formorbit'))));
        $fields = $node['fields'] ?? array();
        if (!$fields && !empty($node['wrappers'])) $fields = $this->flatten_import_fields($node['wrappers']);
        return $this->build_imported_form($name, $fields, 'forminator');
    }

    private function convert_formidable($data) {
        $node = $this->find_form_node($data);
        if (!empty($data['forms'][0]) && is_array($data['forms'][0])) $node = $data['forms'][0];
        $name = sanitize_text_field($node['name'] ?? ($node['form_key'] ?? ($node['title'] ?? __('Imported Formidable Form', 'formorbit'))));
        $fields = $node['fields'] ?? ($data['fields'] ?? array());
        return $this->build_imported_form($name, $this->flatten_import_fields($fields), 'formidable');
    }

    private function build_imported_form($name, $fields, $source) {
        $stages = array(array('id' => 'stage_imported', 'title' => $name, 'fields' => array()));
        foreach ((array) $fields as $key => $field) {
            if (!is_array($field)) continue;
            $field_options = $field['field_options'] ?? array();
            if (is_string($field_options)) {
                $decoded_options = json_decode(html_entity_decode(wp_unslash($field_options), ENT_QUOTES, get_bloginfo('charset')), true);
                $field_options = is_array($decoded_options) ? $decoded_options : maybe_unserialize($field_options);
            }
            if (!is_array($field_options)) $field_options = array();
            $raw_type = $this->import_scalar($field['type'] ?? ($field['field_type'] ?? ($field['element_type'] ?? 'text')));
            if (in_array(sanitize_key($raw_type), array('page-break', 'page_break', 'pagebreak', 'section'), true)) {
                $stages[] = array('id' => 'stage_' . (count($stages) + 1), 'title' => sanitize_text_field($this->import_scalar($field['field_label'] ?? ($field['name'] ?? sprintf(__('Page %d', 'formorbit'), count($stages) + 1)))), 'fields' => array());
                continue;
            }
            $choices = $field['options'] ?? ($field['choices'] ?? array());
            if (isset($field_options['options'])) $choices = $field_options['options'];
            $normalized_choices = $this->normalize_import_choices($choices);
            $stages[count($stages) - 1]['fields'][] = array(
                'id' => sanitize_key($this->import_scalar($field['element_id'] ?? ($field['field_key'] ?? ($field['id'] ?? $key)))) ?: 'field_' . wp_generate_password(6, false, false),
                'type' => $this->map_import_type($raw_type),
                'label' => sanitize_text_field($this->import_scalar($field['field_label'] ?? ($field['name'] ?? ($field['label'] ?? __('Imported Field', 'formorbit'))))),
                'placeholder' => sanitize_text_field($this->import_scalar($field['placeholder'] ?? ($field_options['placeholder'] ?? ''))),
                'required' => !empty($field['required']) || !empty($field['mandatory']) || (($field_options['required_indicator'] ?? '') !== ''),
                'options' => array_filter($normalized_choices),
            );
        }
        return array('name' => $name, 'schema' => $stages, 'source' => $source);
    }

    private function normalize_import_choices($choices) {
        if (is_string($choices)) {
            $decoded = json_decode(html_entity_decode(wp_unslash($choices), ENT_QUOTES, get_bloginfo('charset')), true);
            if (is_array($decoded)) {
                $choices = $decoded;
            } else {
                $unserialized = maybe_unserialize($choices);
                if (is_array($unserialized)) $choices = $unserialized;
            }
        }
        $normalized = array();
        foreach ((array) $choices as $choice) {
            if (is_string($choice)) {
                $nested = json_decode(html_entity_decode(wp_unslash($choice), ENT_QUOTES, get_bloginfo('charset')), true);
                if (is_array($nested)) {
                    $normalized = array_merge($normalized, $this->normalize_import_choices($nested));
                    continue;
                }
                $value = $choice;
            } elseif (is_array($choice)) {
                $value = $choice['label'] ?? ($choice['name'] ?? ($choice['value'] ?? ($choice['option_value'] ?? '')));
                if (is_array($value)) {
                    $normalized = array_merge($normalized, $this->normalize_import_choices($value));
                    continue;
                }
            } else {
                $value = '';
            }
            $value = trim(sanitize_text_field($this->import_scalar($value)));
            if ($value !== '') $normalized[] = $value;
        }
        return array_values(array_unique($normalized));
    }

    private function import_has_fields($schema) {
        foreach ((array) $schema as $stage) {
            if (!empty($stage['fields']) && is_array($stage['fields'])) return true;
        }
        return false;
    }

    private function flatten_import_fields($nodes) {
        $fields = array();
        foreach ((array) $nodes as $node) {
            if (!is_array($node)) continue;
            if (isset($node['type']) || isset($node['field_type']) || isset($node['element_type'])) $fields[] = $node;
            foreach (array('fields', 'wrappers', 'columns', 'elements') as $child_key) {
                if (!empty($node[$child_key]) && is_array($node[$child_key])) $fields = array_merge($fields, $this->flatten_import_fields($node[$child_key]));
            }
        }
        return $fields;
    }

    private function import_scalar($value) {
        if (is_scalar($value)) return (string) $value;
        if (is_array($value)) {
            $first = reset($value);
            return is_scalar($first) ? (string) $first : '';
        }
        return '';
    }

    private function looks_like_forminator($data) {
        return isset($data['data']['wrappers']) || isset($data['data']['settings']['formName']) || (($data['type'] ?? '') === 'form');
    }

    private function looks_like_formidable($data) {
        return isset($data['forms']) || isset($data['form_key']) || isset($data['frm_form']);
    }

    private function map_import_type($type) {
        $type = sanitize_key($type);
        $map = array('name' => 'name', 'first_name' => 'text', 'last_name' => 'text', 'input' => 'text', 'phone' => 'phone', 'tel' => 'phone', 'email' => 'email', 'textarea' => 'textarea', 'paragraph' => 'textarea', 'select' => 'select', 'dropdown' => 'select', 'radio' => 'radio', 'checkbox' => 'checkbox', 'number' => 'number', 'date' => 'date', 'time' => 'time', 'url' => 'url', 'website' => 'url', 'file' => 'file', 'upload' => 'file', 'html' => 'html', 'section' => 'heading', 'divider' => 'heading', 'heading' => 'heading', 'rating' => 'rating', 'star' => 'rating', 'scale' => 'slider', 'slider' => 'slider', 'hidden' => 'hidden', 'consent' => 'consent', 'captcha' => 'captcha');
        return $map[$type] ?? 'text';
    }

    private function sanitize_import_settings($settings) {
        $defaults = array('success_message' => __('Thanks! Your response has been submitted.', 'formorbit'), 'notification_email' => get_option('admin_email'), 'submit_label' => __('Submit', 'formorbit'), 'confirmation_type' => 'message', 'style_preset' => 'modern', 'accent_color' => '#6c4bd4', 'button_text_color' => '#ffffff');
        $settings = wp_parse_args((array) $settings, $defaults);
        $confirmation_types = array_keys(apply_filters('webform_confirmation_types', array('message' => 'Message', 'redirect' => 'Redirect')));
        $confirmation_type = in_array($settings['confirmation_type'], $confirmation_types, true) ? $settings['confirmation_type'] : 'message';
        $clean = array('success_message' => wp_kses_post($settings['success_message']), 'notification_email' => sanitize_email($settings['notification_email']), 'submit_label' => sanitize_text_field($settings['submit_label']), 'confirmation_type' => $confirmation_type, 'redirect_url' => esc_url_raw($settings['redirect_url'] ?? ''), 'require_login' => !empty($settings['require_login']), 'submission_limit' => absint($settings['submission_limit'] ?? 0), 'style_preset' => sanitize_key($settings['style_preset']), 'accent_color' => sanitize_hex_color($settings['accent_color']) ?: '#6c4bd4', 'button_text_color' => sanitize_hex_color($settings['button_text_color']) ?: '#ffffff');
        return apply_filters('webform_sanitize_form_settings', $clean, $settings, 0);
    }

    private function convert_json_form($data) {
        if (isset($data['webform_export_version'], $data['form'])) {
            $form = (array) $data['form'];
            return array('name' => sanitize_text_field($form['name'] ?? __('Imported Form', 'formorbit')), 'schema' => (array) ($form['schema'] ?? array()), 'settings' => (array) ($form['settings'] ?? array()), 'template' => $form['template'] ?? '', 'native' => true);
        }
        $node = $this->find_form_node($data);
        $name = sanitize_text_field($node['title'] ?? ($node['name'] ?? ($node['settings']['form_title'] ?? __('Imported Form', 'formorbit'))));
        $source_fields = $node['fields'] ?? ($node['form_fields'] ?? array());
        if (is_string($source_fields)) $source_fields = json_decode($source_fields, true);
        $stages = array(array('id' => 'stage_imported', 'title' => __('Imported Form', 'formorbit'), 'fields' => array()));
        foreach ((array) $source_fields as $key => $source) {
            if (!is_array($source)) continue;
            $type = sanitize_key($source['type'] ?? ($source['element'] ?? 'text'));
            if (in_array($type, array('page', 'pagebreak', 'step'), true)) {
                $stages[] = array('id' => 'stage_' . count($stages), 'title' => sanitize_text_field($source['label'] ?? sprintf(__('Page %d', 'formorbit'), count($stages) + 1)), 'fields' => array());
                continue;
            }
            $type = $this->map_import_type($type);
            $choices = $this->normalize_import_choices($source['choices'] ?? ($source['options'] ?? array()));
            $stages[count($stages) - 1]['fields'][] = array('id' => sanitize_key($source['id'] ?? $key) ?: 'field_' . wp_generate_password(6, false, false), 'type' => $type, 'label' => sanitize_text_field($source['label'] ?? ($source['adminLabel'] ?? __('Imported Field', 'formorbit'))), 'placeholder' => sanitize_text_field($source['placeholder'] ?? ''), 'required' => !empty($source['required']) || !empty($source['isRequired']), 'options' => array_filter($choices));
        }
        return array('name' => $name, 'schema' => $stages);
    }

    private function find_form_node($data) {
        if (isset($data['fields']) || isset($data['form_fields'])) return $data;
        foreach ($data as $value) if (is_array($value)) {
            $found = $this->find_form_node($value);
            if (isset($found['fields']) || isset($found['form_fields'])) return $found;
        }
        return $data;
    }

    private function convert_cf7($content) {
        $fields = array();
        preg_match_all('/\[(text|email|tel|url|number|date|textarea|select|checkbox|radio|file)(\*)?\s+([a-zA-Z0-9_-]+)[^\]]*\]/', $content, $matches, PREG_SET_ORDER);
        $map = array('tel' => 'phone');
        foreach ($matches as $match) $fields[] = array('id' => sanitize_key($match[3]), 'type' => $map[$match[1]] ?? $match[1], 'label' => ucwords(str_replace(array('-', '_'), ' ', $match[3])), 'placeholder' => '', 'required' => $match[2] === '*', 'options' => array());
        return array('name' => __('Imported Contact Form', 'formorbit'), 'schema' => array(array('id' => 'stage_imported', 'title' => __('Contact Form', 'formorbit'), 'fields' => $fields)));
    }

    public function templates_page() {
        if (!current_user_can('manage_options')) return;
        $templates = FormOrbit_Templates::all();
        $categories = FormOrbit_Templates::categories();
        $counts = array_count_values(array_column($templates, 'category'));
        $icon = array('FormOrbit_UI', 'icon');
        $pro = $this->is_pro_active();
        $pro_templates_enabled = (bool) apply_filters('formorbit_pro_templates_enabled', false);
        $pro_count = count(array_filter($templates, function ($template) { return !empty($template['pro']); }));
        $unlock_url = (string) apply_filters('formorbit_pro_templates_unlock_url', 'https://www.webninjallc.com/plugins/formorbit/');
        $filters = array(
            'multistep' => __('Multi-step', 'formorbit'),
            'logic' => __('Conditional logic', 'formorbit'),
            'calculations' => __('Calculations', 'formorbit'),
            'payments' => __('Payments', 'formorbit'),
            'uploads' => __('File uploads', 'formorbit'),
            'signature' => __('Signature', 'formorbit'),
        );
        ?>
        <div class="wrap webform-wrap fo-gallery-page">
            <div class="webform-page-head">
                <div><h1><?php esc_html_e('Templates', 'formorbit'); ?></h1><p><?php echo esc_html(sprintf(/* translators: %d: number of templates */ __('%d ready-made forms, each with its own layout, logic and confirmation. Install one, then make it yours.', 'formorbit'), count($templates))); ?></p></div>
                <div class="fo-page-actions"><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-builder&blank=1')); ?>"><?php echo $icon('plus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Blank form', 'formorbit'); ?></a></div>
            </div>
            <?php if (isset($_GET['fo_notice']) && sanitize_key(wp_unslash($_GET['fo_notice'])) === 'pro') : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?><div class="notice notice-warning"><p><?php esc_html_e('Pro templates install with an active FormOrbit Pro license. Forms you already created from them keep working.', 'formorbit'); ?></p></div><?php endif; ?>
            <?php if (isset($_GET['fo_notice']) && sanitize_key(wp_unslash($_GET['fo_notice'])) === 'missing') : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?><div class="notice notice-error"><p><?php esc_html_e('That template is no longer available.', 'formorbit'); ?></p></div><?php endif; ?>
            <div class="fo-gallery">
                <nav class="fo-gallery-nav" aria-label="<?php esc_attr_e('Template categories', 'formorbit'); ?>">
                    <button type="button" class="is-active" data-fo-cat=""><span><?php esc_html_e('All templates', 'formorbit'); ?></span><em><?php echo esc_html(count($templates)); ?></em></button>
                    <?php foreach ($categories as $slug => $label) : if (empty($counts[$slug])) continue; ?>
                        <button type="button" data-fo-cat="<?php echo esc_attr($slug); ?>"><span><?php echo esc_html($label); ?></span><em><?php echo esc_html($counts[$slug]); ?></em></button>
                    <?php endforeach; ?>
                </nav>
                <div class="fo-gallery-main">
                    <div class="fo-gallery-tools">
                        <label class="fo-search"><?php echo $icon('search'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="search" id="fo-template-search" placeholder="<?php esc_attr_e('Search templates…', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Search templates', 'formorbit'); ?>"></label>
                        <?php if ($pro_count) : ?><div class="fo-segmented" role="group" aria-label="<?php esc_attr_e('Filter by edition', 'formorbit'); ?>"><button type="button" data-fo-edition="" aria-pressed="true"><?php esc_html_e('All', 'formorbit'); ?></button><button type="button" data-fo-edition="free" aria-pressed="false"><?php echo esc_html(sprintf(__('Free · %d', 'formorbit'), count($templates) - $pro_count)); ?></button><button type="button" data-fo-edition="pro" aria-pressed="false"><?php echo esc_html(sprintf(__('Pro · %d', 'formorbit'), $pro_count)); ?></button></div><?php endif; ?>
                        <div class="fo-chips" role="group" aria-label="<?php esc_attr_e('Filter by feature', 'formorbit'); ?>">
                            <?php foreach ($filters as $slug => $label) : ?><button type="button" class="fo-chip" data-fo-feature="<?php echo esc_attr($slug); ?>" aria-pressed="false"><?php echo esc_html($label); ?></button><?php endforeach; ?>
                        </div>
                    </div>
                    <p class="fo-gallery-count" aria-live="polite"></p>
                    <div class="fo-template-grid">
                        <?php foreach ($templates as $key => $template) :
                            $is_pro_template = !empty($template['pro']);
                            $locked = $is_pro_template && !$pro_templates_enabled;
                            $install = $locked ? $unlock_url : wp_nonce_url(admin_url('admin-post.php?action=formorbit_install_template&template=' . rawurlencode($key)), 'formorbit_install_template_' . $key);
                            $search = strtolower($template['name'] . ' ' . $template['description'] . ' ' . ($categories[$template['category']] ?? '') . ($is_pro_template ? ' pro' : ' free'));
                            ?>
                            <article class="fo-template<?php echo $is_pro_template ? ' is-pro' : ''; ?>" data-edition="<?php echo $is_pro_template ? 'pro' : 'free'; ?>" data-category="<?php echo esc_attr($template['category']); ?>" data-features="<?php echo esc_attr(implode(' ', $template['features'])); ?>" data-search="<?php echo esc_attr($search); ?>">
                                <button type="button" class="fo-template-shot" data-fo-preview="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: template name */ __('Preview %s', 'formorbit'), $template['name'])); ?>">
                                    <?php echo FormOrbit_Templates::preview($template); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building. ?>
                                    <span class="fo-template-hover"><span class="button"><?php echo $icon('eye'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Preview', 'formorbit'); ?></span></span>
                                </button>
                                <div class="fo-template-body">
                                    <div class="fo-template-title"><h2><?php echo esc_html($template['name']); ?></h2><?php if ($is_pro_template) : ?><span class="fo-edition-tag is-pro"><?php esc_html_e('Pro', 'formorbit'); ?></span><?php endif; ?><?php if (!empty($template['needs_pro']) && !$pro) : ?><span class="fo-pro-tag" data-fo-tip="<?php esc_attr_e('The form works in the free plugin. Collecting payments needs a FormOrbit Pro gateway.', 'formorbit'); ?>"><?php esc_html_e('Payments with Pro', 'formorbit'); ?></span><?php endif; ?></div>
                                    <p><?php echo esc_html($template['description']); ?></p>
                                    <div class="fo-template-meta">
                                        <span><?php echo esc_html(sprintf(_n('%d field', '%d fields', $template['field_count'], 'formorbit'), $template['field_count'])); ?></span>
                                        <?php if ($template['page_count'] > 1) : ?><span><?php echo esc_html(sprintf(_n('%d step', '%d steps', $template['page_count'], 'formorbit'), $template['page_count'])); ?></span><?php endif; ?>
                                        <?php foreach (array_intersect(array('logic', 'calculations', 'uploads', 'signature'), $template['features']) as $feature) : ?><span><?php echo esc_html($filters[$feature]); ?></span><?php endforeach; ?>
                                    </div>
                                    <div class="fo-template-actions"><?php if ($locked) : ?><a class="button button-primary" href="<?php echo esc_url($install); ?>"<?php echo strpos($install, admin_url()) === 0 ? '' : ' target="_blank" rel="noopener noreferrer"'; ?>><?php echo $pro ? esc_html__('Activate license to use', 'formorbit') : esc_html__('Get Pro to use', 'formorbit'); ?></a><?php else : ?><a class="button button-primary" href="<?php echo esc_url($install); ?>"><?php esc_html_e('Use template', 'formorbit'); ?></a><?php endif; ?><button type="button" class="button" data-fo-preview="<?php echo esc_attr($key); ?>"><?php esc_html_e('Preview', 'formorbit'); ?></button></div>
                                </div>
                                <template class="fo-template-full"><?php echo FormOrbit_Templates::preview($template, true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building. ?></template>
                                <script type="application/json" class="fo-template-data"><?php echo wp_json_encode(array('name' => $template['name'], 'description' => $template['description'], 'install' => $install, 'locked' => $locked, 'installLabel' => $locked ? ($pro ? __('Activate license to use', 'formorbit') : __('Get Pro to use', 'formorbit')) : __('Use this template', 'formorbit'), 'category' => ($categories[$template['category']] ?? '') . ($is_pro_template ? ' · Pro' : ''))); ?></script>
                            </article>
                        <?php endforeach; ?>
                        <?php if (!$pro_count && !$pro) : ?><aside class="fo-template fo-template-upsell" data-edition="free" data-category="" data-features="" data-search="pro premium advanced"><div><span class="fo-edition-tag is-pro"><?php esc_html_e('Pro', 'formorbit'); ?></span><h2><?php esc_html_e('60+ advanced templates', 'formorbit'); ?></h2><p><?php esc_html_e('FormOrbit Pro adds conversational questionnaires, quote calculators, loan and insurance applications, patient intake, hotel bookings, admissions, assessments and more.', 'formorbit'); ?></p><a class="button" href="<?php echo esc_url($unlock_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See Pro templates', 'formorbit'); ?></a></div></aside><?php endif; ?>
                    </div>
                    <div class="fo-empty fo-gallery-empty" hidden><span class="fo-empty-icon"><?php echo $icon('search'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><h2><?php esc_html_e('No templates match', 'formorbit'); ?></h2><p><?php esc_html_e('Try another search or clear the filters. You can always start from a blank form.', 'formorbit'); ?></p><button type="button" class="button" id="fo-gallery-reset"><?php esc_html_e('Clear filters', 'formorbit'); ?></button></div>
                </div>
            </div>
            <div class="fo-dialog fo-template-dialog" id="fo-template-dialog" role="dialog" aria-modal="true" aria-labelledby="fo-template-dialog-title" hidden>
                <div class="fo-dialog-panel">
                    <header><div><span class="fo-template-dialog-cat"></span><h2 id="fo-template-dialog-title"></h2><p></p></div><button type="button" class="fo-icon-btn" data-fo-close aria-label="<?php esc_attr_e('Close preview', 'formorbit'); ?>"><?php echo $icon('x'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></header>
                    <div class="fo-template-dialog-body"></div>
                    <footer><button type="button" class="button" data-fo-close><?php esc_html_e('Close', 'formorbit'); ?></button><a class="button button-primary fo-template-dialog-install" href="#"><?php esc_html_e('Use this template', 'formorbit'); ?></a></footer>
                </div>
            </div>
        </div>
        <?php
    }

    public function pro_page() {
        if (!current_user_can('manage_options')) return;
        $plans = array(
            array('name' => __('Pro Annual', 'formorbit'), 'price' => '$19.99', 'term' => __('per year', 'formorbit'), 'sites' => __('1 website', 'formorbit'), 'url' => $this->purchase_url('formorbit-pro', 'plans-single'), 'featured' => false),
            array('name' => __('Pro Bundle', 'formorbit'), 'price' => '$99.99', 'term' => __('per year', 'formorbit'), 'sites' => __('Up to 10 websites', 'formorbit'), 'url' => $this->purchase_url('formorbit-pro-bundle', 'plans-bundle'), 'featured' => true),
            array('name' => __('Pro Lifetime', 'formorbit'), 'price' => '$249.99', 'term' => __('one-time payment', 'formorbit'), 'sites' => __('Up to 3 websites · lifetime license', 'formorbit'), 'url' => $this->purchase_url('formorbit-lifetime', 'plans-lifetime'), 'featured' => false),
        );
        $check = FormOrbit_UI::icon('check');
        $rows = array(
            array(__('Unlimited forms, entries and multi-step pages', 'formorbit'), true, true),
            array(__('All field types: calculations, repeaters, signatures, uploads', 'formorbit'), true, true),
            array(__('Conditional logic, validation and spam protection', 'formorbit'), true, true),
            array(__('40 designed templates and every style preset', 'formorbit'), true, true),
            array(__('Entries, analytics, CSV export and email notifications', 'formorbit'), true, true),
            array(__('Stripe, PayPal and Square payments', 'formorbit'), false, true),
            array(__('Mailchimp, Brevo, ActiveCampaign, Kit, AWeber, GetResponse', 'formorbit'), false, true),
            array(__('LeadConnector / GoHighLevel, Zapier and webhooks', 'formorbit'), false, true),
            array(__('SMS notifications (Twilio, Vonage, MessageBird, Telnyx)', 'formorbit'), false, true),
            array(__('Calendar connections and priority support', 'formorbit'), false, true),
        );
        ?>
        <div class="wrap webform-wrap fo-upgrade">
            <div class="webform-page-head"><div><h1><?php esc_html_e('FormOrbit Pro', 'formorbit'); ?></h1><p><?php esc_html_e('Everything you build in the free plugin keeps working. Pro adds payments, marketing and automation connections on top.', 'formorbit'); ?></p></div></div>
            <div class="fo-plans">
                <?php foreach ($plans as $plan) : ?>
                    <article class="fo-plan <?php echo $plan['featured'] ? 'is-featured' : ''; ?>">
                        <header><h2><?php echo esc_html($plan['name']); ?></h2><?php if ($plan['featured']) : ?><span class="fo-badge fo-badge-brand"><?php esc_html_e('Best for agencies', 'formorbit'); ?></span><?php endif; ?></header>
                        <p class="fo-plan-price"><strong><?php echo esc_html($plan['price']); ?></strong> <span><?php echo esc_html($plan['term']); ?></span></p>
                        <p class="fo-plan-sites"><?php echo esc_html($plan['sites']); ?></p>
                        <a class="button <?php echo $plan['featured'] ? 'button-primary' : ''; ?>" href="<?php echo esc_url($plan['url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('Choose plan', 'formorbit'); ?></a>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="fo-card fo-compare">
                <table>
                    <thead><tr><th scope="col"><?php esc_html_e('Feature', 'formorbit'); ?></th><th scope="col"><?php esc_html_e('Free', 'formorbit'); ?></th><th scope="col"><?php esc_html_e('Pro', 'formorbit'); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $row) : ?><tr><td><?php echo esc_html($row[0]); ?></td><?php foreach (array(1, 2) as $col) : ?><td><?php echo $row[$col] ? '<span class="fo-yes" aria-label="' . esc_attr__('Included', 'formorbit') . '">' . $check . '</span>' : '<span class="fo-no" aria-label="' . esc_attr__('Not included', 'formorbit') . '">—</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td><?php endforeach; ?></tr><?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="description"><?php esc_html_e('FormOrbit Pro installs as a separate licensed plugin. Your forms, entries and settings carry over unchanged.', 'formorbit'); ?></p>
        </div>
        <?php
    }

    private function purchase_url($product, $source) {
        $url = add_query_arg(
            array(
                'utm_source' => 'formorbit-plugin',
                'utm_medium' => 'upgrade',
                'utm_campaign' => sanitize_key($source),
            ),
            'https://licenses.webninjallc.com/products/' . sanitize_key($product) . '/buy'
        );
        return apply_filters('webform_upgrade_url', $url, $source);
    }

    private function upgrade_url($source) {
        $url = add_query_arg(
            array(
                'utm_source' => 'formorbit-plugin',
                'utm_medium' => 'upgrade',
                'utm_campaign' => sanitize_key($source),
            ),
            'https://www.webninjallc.com/plugins/formorbit/'
        );
        return apply_filters('webform_upgrade_url', $url, $source);
    }

    private function is_pro_active() {
        return defined('WEBFORM_PRO_PLUGIN_VERSION') || defined('WEBFORM_PRO_VERSION') || (bool) apply_filters('webform_is_pro_active', false);
    }
}
