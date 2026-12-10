<?php

defined('ABSPATH') || exit; // FormOrbit 7 overview, entries and analytics screens.

trait FormOrbit_Admin_Screens {

    /* ------------------------------------------------------------------ */
    /* Shared data                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * Aggregate analytics rows (stored per month in formorbit_analytics_YYYY_MM options).
     */
    protected function analytics_data($days, $form_filter = 0) {
        $start = strtotime('-' . ($days - 1) . ' days', current_time('timestamp'));
        $metrics = array('views' => 0, 'visitors' => 0, 'clicks' => 0, 'submissions' => 0);
        $daily = array();
        for ($offset = 0; $offset < $days; $offset++) {
            $daily[wp_date('Y-m-d', $start + $offset * DAY_IN_SECONDS)] = $metrics;
        }
        $by_form = array();
        $totals = $metrics;
        $months = array_unique(array_map(function ($date) { return substr($date, 0, 7); }, array_keys($daily)));
        foreach ($months as $month) {
            foreach ((array) get_option('formorbit_analytics_' . str_replace('-', '_', $month), array()) as $date => $form_rows) {
                if (!isset($daily[$date])) continue;
                foreach ((array) $form_rows as $form_id => $row) {
                    $form_id = absint($form_id);
                    if ($form_filter && $form_filter !== $form_id) continue;
                    if (!isset($by_form[$form_id])) $by_form[$form_id] = $metrics;
                    foreach (array_keys($metrics) as $metric) {
                        $value = absint($row[$metric] ?? 0);
                        $daily[$date][$metric] += $value;
                        $by_form[$form_id][$metric] += $value;
                        $totals[$metric] += $value;
                    }
                }
            }
        }
        return array('daily' => $daily, 'by_form' => $by_form, 'totals' => $totals);
    }

    protected function percent($part, $whole) {
        return $whole ? round($part / $whole * 100, 1) : 0;
    }

    protected function submitted_entry_meta_query() {
        return array('relation' => 'OR', array('key' => '_webform_entry_status', 'compare' => 'NOT EXISTS'), array('key' => '_webform_entry_status', 'value' => 'submitted'));
    }

    protected function count_entries($extra = array()) {
        $query = new WP_Query(array_merge(array('post_type' => 'webform_entry', 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array($this->submitted_entry_meta_query())), $extra));
        return (int) $query->found_posts;
    }

    protected function entry_items($entry_id) {
        $items = array();
        foreach ((array) get_post_meta($entry_id, '_webform_data', true) as $key => $item) {
            $items[] = is_array($item) && isset($item['label']) ? $item : array('label' => (string) $key, 'value' => $item);
        }
        return $items;
    }

    /* ------------------------------------------------------------------ */
    /* Forms overview                                                      */
    /* ------------------------------------------------------------------ */

    public function forms_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $current_view = isset($_GET['form_status']) && sanitize_key(wp_unslash($_GET['form_status'])) === 'trash' ? 'trash' : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $post_counts = wp_count_posts('webform_form');
        $active_count = absint($post_counts->publish ?? 0) + absint($post_counts->draft ?? 0);
        $trash_count = absint($post_counts->trash ?? 0);
        $forms = get_posts(array('post_type' => 'webform_form', 'posts_per_page' => -1, 'post_status' => $current_view === 'trash' ? 'trash' : array('publish', 'draft'), 'orderby' => 'modified', 'order' => 'DESC'));
        $embed_counts = $this->embed_counts();
        $analytics = $this->analytics_data(30);
        $entries_total = $this->count_entries();
        $entries_week = $this->count_entries(array('date_query' => array(array('after' => '7 days ago', 'inclusive' => true))));
        $unread = $this->count_entries(array('meta_query' => array('relation' => 'AND', $this->submitted_entry_meta_query(), array('key' => '_formorbit_read', 'compare' => 'NOT EXISTS'))));
        $icon = array('FormOrbit_UI', 'icon');
        ?>
        <div class="wrap webform-wrap fo-forms-screen">
            <?php $imported = isset($_GET['imported']) ? absint($_GET['imported']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ($imported) : ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html(sprintf(_n('%d form imported.', '%d forms imported.', $imported, 'formorbit'), $imported)); ?></p></div><?php endif; ?>
            <div class="webform-page-head">
                <div><h1><?php esc_html_e('Forms', 'formorbit'); ?></h1><p><?php esc_html_e('Create, publish and monitor every form on this site.', 'formorbit'); ?></p></div>
                <div class="fo-page-actions">
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-tools')); ?>"><?php echo $icon('upload'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Import', 'formorbit'); ?></a>
                    <a class="button button-primary webform-create-button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-templates')); ?>"><?php echo $icon('plus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Create form', 'formorbit'); ?></a>
                </div>
            </div>
            <?php if ($current_view !== 'trash') : ?>
            <div class="fo-stats">
                <div class="fo-stat"><span><?php esc_html_e('Active forms', 'formorbit'); ?></span><strong><?php echo esc_html(number_format_i18n($active_count)); ?></strong><small><?php echo esc_html(sprintf(_n('%s published', '%s published', absint($post_counts->publish ?? 0), 'formorbit'), number_format_i18n(absint($post_counts->publish ?? 0)))); ?></small></div>
                <a class="fo-stat fo-stat-link" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-entries&view=unread')); ?>"><span><?php esc_html_e('Entries', 'formorbit'); ?></span><strong><?php echo esc_html(number_format_i18n($entries_total)); ?></strong><small><?php echo esc_html(sprintf(__('%s unread', 'formorbit'), number_format_i18n($unread))); ?></small></a>
                <div class="fo-stat"><span><?php esc_html_e('Last 7 days', 'formorbit'); ?></span><strong><?php echo esc_html(number_format_i18n($entries_week)); ?></strong><small><?php esc_html_e('new submissions', 'formorbit'); ?></small></div>
                <a class="fo-stat fo-stat-link" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-analytics')); ?>"><span><?php esc_html_e('Conversion, 30 days', 'formorbit'); ?></span><strong><?php echo esc_html($this->percent($analytics['totals']['submissions'], $analytics['totals']['views'])); ?>%</strong><small><?php echo esc_html(sprintf(__('%s form views', 'formorbit'), number_format_i18n($analytics['totals']['views']))); ?></small></a>
            </div>
            <?php endif; ?>
            <div class="webform-card webform-list-card">
                <div class="webform-list-toolbar">
                    <nav class="webform-list-tabs" aria-label="<?php esc_attr_e('Form views', 'formorbit'); ?>">
                        <a href="<?php echo esc_url(admin_url('admin.php?page=formorbit')); ?>" class="<?php echo $current_view === 'all' ? 'is-active' : ''; ?>"><?php esc_html_e('All forms', 'formorbit'); ?><strong><?php echo esc_html($active_count); ?></strong></a>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=formorbit&form_status=trash')); ?>" class="<?php echo $current_view === 'trash' ? 'is-active' : ''; ?>"><?php esc_html_e('Trash', 'formorbit'); ?><strong><?php echo esc_html($trash_count); ?></strong></a>
                    </nav>
                    <?php if ($forms) : ?><label class="fo-search"><?php echo $icon('search'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e('Search forms', 'formorbit'); ?></span><input type="search" id="webform-form-search" placeholder="<?php esc_attr_e('Search by name or ID', 'formorbit'); ?>" autocomplete="off"></label><?php endif; ?>
                </div>
                <?php if (!$forms) : ?>
                    <div class="fo-empty"><span class="fo-empty-icon"><?php echo $icon($current_view === 'trash' ? 'trash' : 'form'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><h2><?php echo $current_view === 'trash' ? esc_html__('Trash is empty', 'formorbit') : esc_html__('Create your first form', 'formorbit'); ?></h2><p><?php echo $current_view === 'trash' ? esc_html__('Deleted forms stay here until you restore or permanently remove them.', 'formorbit') : esc_html__('Start from a ready-made template or a blank canvas, then publish it with a block or shortcode.', 'formorbit'); ?></p><?php if ($current_view !== 'trash') : ?><a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-templates')); ?>"><?php esc_html_e('Browse templates', 'formorbit'); ?></a><?php endif; ?></div>
                <?php else : ?>
                    <div class="webform-list-table-wrap"><table class="wp-list-table widefat fixed webform-forms-table fo-forms-table"><thead><tr>
                        <th class="column-primary"><?php esc_html_e('Form', 'formorbit'); ?></th><th class="column-shortcode"><?php esc_html_e('Shortcode', 'formorbit'); ?></th><th class="column-number"><?php esc_html_e('Entries', 'formorbit'); ?></th><th class="column-number"><?php esc_html_e('Conversion', 'formorbit'); ?></th><th class="column-status"><?php esc_html_e('Status', 'formorbit'); ?></th><th class="column-date"><?php esc_html_e('Updated', 'formorbit'); ?></th><th class="column-actions"><span class="screen-reader-text"><?php esc_html_e('Actions', 'formorbit'); ?></span></th>
                    </tr></thead><tbody>
                    <?php foreach ($forms as $form) :
                        $edit_url = admin_url('admin.php?page=formorbit-builder&form_id=' . $form->ID);
                        $preview_url = wp_nonce_url(add_query_arg('formorbit_preview', $form->ID, home_url('/')), 'webform_preview_' . $form->ID);
                        $schema = (array) get_post_meta($form->ID, '_webform_schema', true);
                        $stage_count = max(1, count($schema));
                        $field_count = array_sum(array_map(function ($stage) { return is_array($stage) ? count((array) ($stage['fields'] ?? array())) : 0; }, $schema));
                        $shortcode = '[formorbit id="' . $form->ID . '"]';
                        $stats = $analytics['by_form'][$form->ID] ?? array('views' => 0, 'submissions' => 0);
                        $embeds = (int) ($embed_counts[$form->ID] ?? 0);
                        ?>
                        <tr data-form-title="<?php echo esc_attr(strtolower($form->post_title . ' ' . $form->ID)); ?>">
                            <td class="column-primary" data-colname="<?php esc_attr_e('Form', 'formorbit'); ?>"><div class="webform-form-cell"><span class="webform-form-icon"><?php echo $icon('form'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><div class="webform-form-summary"><strong class="webform-form-title"><?php if ($current_view === 'trash') : ?><?php echo esc_html($form->post_title); ?><?php else : ?><a class="row-title" href="<?php echo esc_url($edit_url); ?>"><?php echo esc_html($form->post_title); ?></a><?php endif; ?></strong><small><?php
                                /* translators: 1: form ID, 2: field count, 3: page count */
                                echo esc_html(sprintf(__('ID %1$d · %2$s · %3$s', 'formorbit'), $form->ID, sprintf(_n('%d field', '%d fields', $field_count, 'formorbit'), $field_count), sprintf(_n('%d page', '%d pages', $stage_count, 'formorbit'), $stage_count)));
                                if ($embeds) { echo ' · ' . esc_html(sprintf(_n('embedded on %d page', 'embedded on %d pages', $embeds, 'formorbit'), $embeds)); }
                                ?></small></div></div>
                                <button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e('Show more details', 'formorbit'); ?></span></button>
                            </td>
                            <td data-colname="<?php esc_attr_e('Shortcode', 'formorbit'); ?>"><span class="webform-shortcode"><code><?php echo esc_html($shortcode); ?></code><button type="button" class="webform-copy-shortcode" data-shortcode="<?php echo esc_attr($shortcode); ?>" title="<?php esc_attr_e('Copy shortcode', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Copy shortcode', 'formorbit'); ?>"><?php echo $icon('copy'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></span></td>
                            <td data-colname="<?php esc_attr_e('Entries', 'formorbit'); ?>"><a class="webform-count-link" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-entries&form_id=' . $form->ID)); ?>"><?php echo esc_html(number_format_i18n($this->entry_count($form->ID))); ?></a></td>
                            <td data-colname="<?php esc_attr_e('Conversion', 'formorbit'); ?>"><span class="fo-conv" title="<?php echo esc_attr(sprintf(__('%1$s views, %2$s submissions in the last 30 days', 'formorbit'), number_format_i18n($stats['views']), number_format_i18n($stats['submissions']))); ?>"><?php echo $stats['views'] ? esc_html($this->percent($stats['submissions'], $stats['views']) . '%') : '<span class="fo-muted">—</span>'; ?></span></td>
                            <td data-colname="<?php esc_attr_e('Status', 'formorbit'); ?>"><span class="webform-status webform-status-<?php echo esc_attr($form->post_status); ?>"><?php echo esc_html($form->post_status === 'trash' ? __('Trashed', 'formorbit') : ($form->post_status === 'publish' ? __('Published', 'formorbit') : __('Draft', 'formorbit'))); ?></span></td>
                            <td data-colname="<?php esc_attr_e('Updated', 'formorbit'); ?>" title="<?php echo esc_attr(get_the_modified_date('c', $form)); ?>"><span class="webform-date"><?php echo esc_html(human_time_diff(get_post_modified_time('U', true, $form), time()) . ' ' . __('ago', 'formorbit')); ?></span></td>
                            <td class="column-actions" data-colname="<?php esc_attr_e('Actions', 'formorbit'); ?>"><div class="fo-row-actions">
                            <?php if ($current_view === 'trash') : ?>
                                <a class="fo-icon-btn" data-fo-tip="<?php esc_attr_e('Restore', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Restore', 'formorbit'); ?>" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=formorbit_restore_form&form_id=' . $form->ID), 'webform_restore_' . $form->ID)); ?>"><?php echo $icon('restore'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                                <a class="fo-icon-btn fo-danger" data-fo-tip="<?php esc_attr_e('Delete permanently', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Delete permanently', 'formorbit'); ?>" onclick="return confirm('<?php echo esc_js(__('Permanently delete this form and all of its entries?', 'formorbit')); ?>')" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=formorbit_permanently_delete_form&form_id=' . $form->ID), 'webform_permanently_delete_' . $form->ID)); ?>"><?php echo $icon('trash'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                            <?php else : ?>
                                <a class="fo-icon-btn" data-fo-tip="<?php esc_attr_e('Edit', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Edit', 'formorbit'); ?>" href="<?php echo esc_url($edit_url); ?>"><?php echo $icon('edit'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                                <a class="fo-icon-btn" data-fo-tip="<?php esc_attr_e('Preview', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Preview (opens in a new tab)', 'formorbit'); ?>" href="<?php echo esc_url($preview_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo $icon('eye'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                                <a class="fo-icon-btn" data-fo-tip="<?php esc_attr_e('Duplicate', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Duplicate', 'formorbit'); ?>" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=formorbit_duplicate_form&form_id=' . $form->ID), 'webform_duplicate_' . $form->ID)); ?>"><?php echo $icon('copy'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                                <button type="button" class="fo-icon-btn fo-danger webform-delete" data-id="<?php echo esc_attr($form->ID); ?>" data-fo-tip="<?php esc_attr_e('Move to trash', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Move to trash', 'formorbit'); ?>"><?php echo $icon('trash'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                            <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="webform-no-search-results" hidden><td colspan="7"><strong><?php esc_html_e('No matching forms', 'formorbit'); ?></strong><small><?php esc_html_e('Try another form name or ID.', 'formorbit'); ?></small></td></tr>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /* Entries                                                             */
    /* ------------------------------------------------------------------ */

    protected function entry_filters() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
        $view = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'all';
        return array(
            'form_id' => isset($_GET['form_id']) ? absint($_GET['form_id']) : 0,
            'view' => in_array($view, array('all', 'unread', 'starred', 'draft'), true) ? $view : 'all',
            's' => isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
            'from' => isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) wp_unslash($_GET['from'])) ? (string) wp_unslash($_GET['from']) : '',
            'to' => isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) wp_unslash($_GET['to'])) ? (string) wp_unslash($_GET['to']) : '',
        );
        // phpcs:enable
    }

    protected function entry_query_args($filters) {
        $meta = array('relation' => 'AND');
        if ($filters['form_id']) {
            $meta[] = array('key' => '_webform_form_id', 'value' => $filters['form_id']);
        }
        if ($filters['view'] === 'draft') {
            $meta[] = array('key' => '_webform_entry_status', 'value' => 'draft');
        } else {
            $meta[] = $this->submitted_entry_meta_query();
        }
        if ($filters['view'] === 'unread') {
            $meta[] = array('key' => '_formorbit_read', 'compare' => 'NOT EXISTS');
        } elseif ($filters['view'] === 'starred') {
            $meta[] = array('key' => '_formorbit_starred', 'value' => '1');
        }
        if ($filters['s'] !== '') {
            $meta[] = array('key' => '_webform_data', 'value' => $filters['s'], 'compare' => 'LIKE');
        }
        $args = array('post_type' => 'webform_entry', 'post_status' => 'private', 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => $meta);
        $date = array();
        if ($filters['from']) $date['after'] = $filters['from'];
        if ($filters['to']) $date['before'] = $filters['to'] . ' 23:59:59';
        if ($date) {
            $date['inclusive'] = true;
            $args['date_query'] = array($date);
        }
        return $args;
    }

    public function entries_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $entry_id = isset($_GET['entry']) ? absint($_GET['entry']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($entry_id && get_post_type($entry_id) === 'webform_entry') {
            $this->entry_detail($entry_id);
            return;
        }
        $filters = $this->entry_filters();
        $paged = max(1, isset($_GET['paged']) ? absint($_GET['paged']) : 1); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $query = new WP_Query(array_merge($this->entry_query_args($filters), array('posts_per_page' => 25, 'paged' => $paged)));
        $forms = get_posts(array('post_type' => 'webform_form', 'post_status' => array('publish', 'draft'), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
        $base = array('page' => 'formorbit-entries') + array_filter(array('form_id' => $filters['form_id'], 's' => $filters['s'], 'from' => $filters['from'], 'to' => $filters['to']));
        $export_url = wp_nonce_url(add_query_arg(array_merge($base, array('action' => 'formorbit_export_entries', 'view' => $filters['view'])), admin_url('admin-post.php')), 'webform_export_entries');
        $icon = array('FormOrbit_UI', 'icon');
        $views = array('all' => __('All', 'formorbit'), 'unread' => __('Unread', 'formorbit'), 'starred' => __('Starred', 'formorbit'), 'draft' => __('Saved drafts', 'formorbit'));
        $notice = isset($_GET['fo_notice']) ? sanitize_key(wp_unslash($_GET['fo_notice'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ?>
        <div class="wrap webform-wrap fo-entries-screen">
            <div class="webform-page-head">
                <div><h1><?php esc_html_e('Entries', 'formorbit'); ?></h1><p><?php esc_html_e('Review submissions, follow up and export what you need.', 'formorbit'); ?></p></div>
                <div class="fo-page-actions"><a class="fo-link-quiet" href="<?php echo esc_url(add_query_arg('layout', 'rows', $export_url)); ?>" title="<?php esc_attr_e('One row per field value, as exported by FormOrbit 6.x', 'formorbit'); ?>"><?php esc_html_e('Legacy CSV (field rows)', 'formorbit'); ?></a><a class="button" href="<?php echo esc_url($export_url); ?>"><?php echo $icon('download'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Export CSV', 'formorbit'); ?></a></div>
            </div>
            <?php if ($notice) : ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html($notice === 'deleted' ? __('Selected entries were deleted.', 'formorbit') : __('Entries updated.', 'formorbit')); ?></p></div><?php endif; ?>
            <div class="webform-card fo-entries-card">
                <form method="get" class="fo-filterbar">
                    <input type="hidden" name="page" value="formorbit-entries">
                    <nav class="fo-tabs" aria-label="<?php esc_attr_e('Entry views', 'formorbit'); ?>">
                        <?php foreach ($views as $key => $label) : ?><a class="<?php echo $filters['view'] === $key ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg(array_merge($base, array('view' => $key)), admin_url('admin.php'))); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?>
                    </nav>
                    <input type="hidden" name="view" value="<?php echo esc_attr($filters['view']); ?>">
                    <span class="fo-grow"></span>
                    <select name="form_id" aria-label="<?php esc_attr_e('Form', 'formorbit'); ?>"><option value="0"><?php esc_html_e('All forms', 'formorbit'); ?></option><?php foreach ($forms as $form) : ?><option value="<?php echo esc_attr($form->ID); ?>" <?php selected($filters['form_id'], $form->ID); ?>><?php echo esc_html($form->post_title); ?></option><?php endforeach; ?></select>
                    <label class="fo-inline"><span class="screen-reader-text"><?php esc_html_e('From', 'formorbit'); ?></span><input type="date" name="from" value="<?php echo esc_attr($filters['from']); ?>" aria-label="<?php esc_attr_e('From date', 'formorbit'); ?>"></label>
                    <label class="fo-inline">–<input type="date" name="to" value="<?php echo esc_attr($filters['to']); ?>" aria-label="<?php esc_attr_e('To date', 'formorbit'); ?>"></label>
                    <label class="fo-search"><?php echo $icon('search'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="search" name="s" value="<?php echo esc_attr($filters['s']); ?>" placeholder="<?php esc_attr_e('Search entry content', 'formorbit'); ?>" aria-label="<?php esc_attr_e('Search entry content', 'formorbit'); ?>"></label>
                    <button class="button"><?php echo $icon('filter'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Apply', 'formorbit'); ?></button>
                    <?php if ($filters['form_id'] || $filters['s'] || $filters['from'] || $filters['to']) : ?><a class="fo-clear" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-entries&view=' . $filters['view'])); ?>"><?php esc_html_e('Clear', 'formorbit'); ?></a><?php endif; ?>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="fo-entries-bulk">
                    <input type="hidden" name="action" value="formorbit_entries_bulk">
                    <?php wp_nonce_field('formorbit_entries_bulk'); ?>
                    <input type="hidden" name="redirect" value="<?php echo esc_attr(add_query_arg(array_merge($base, array('view' => $filters['view'])), admin_url('admin.php'))); ?>">
                    <div class="fo-bulkbar" id="fo-bulkbar"><span id="fo-bulk-count"></span>
                        <button class="button" name="bulk" value="read"><?php esc_html_e('Mark read', 'formorbit'); ?></button>
                        <button class="button" name="bulk" value="unread"><?php esc_html_e('Mark unread', 'formorbit'); ?></button>
                        <button class="button" name="bulk" value="star"><?php esc_html_e('Star', 'formorbit'); ?></button>
                        <button class="button fo-btn-danger" name="bulk" value="delete" onclick="return confirm('<?php echo esc_js(__('Permanently delete the selected entries?', 'formorbit')); ?>')"><?php esc_html_e('Delete', 'formorbit'); ?></button>
                    </div>
                    <?php if (!$query->posts) : ?>
                        <div class="fo-empty"><span class="fo-empty-icon"><?php echo $icon('inbox'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><h2><?php echo ($filters['s'] || $filters['form_id'] || $filters['from'] || $filters['to'] || $filters['view'] !== 'all') ? esc_html__('No entries match these filters', 'formorbit') : esc_html__('No entries yet', 'formorbit'); ?></h2><p><?php esc_html_e('Submissions appear here as soon as visitors complete a published form.', 'formorbit'); ?></p></div>
                    <?php else : ?>
                    <table class="widefat fo-entries-table"><thead><tr>
                        <td class="check-column"><input type="checkbox" id="fo-check-all" aria-label="<?php esc_attr_e('Select all entries', 'formorbit'); ?>"></td>
                        <th class="fo-col-entry"><?php esc_html_e('Entry', 'formorbit'); ?></th><th><?php esc_html_e('Details', 'formorbit'); ?></th><th style="width:150px"><?php esc_html_e('Status', 'formorbit'); ?></th><th style="width:150px"><?php esc_html_e('Submitted', 'formorbit'); ?></th><th style="width:48px"><span class="screen-reader-text"><?php esc_html_e('Star', 'formorbit'); ?></span></th>
                    </tr></thead><tbody>
                    <?php foreach ($query->posts as $entry) :
                        $items = $this->entry_items($entry->ID);
                        $form_id = (int) get_post_meta($entry->ID, '_webform_form_id', true);
                        $status = get_post_meta($entry->ID, '_webform_entry_status', true) ?: 'submitted';
                        $read = (bool) get_post_meta($entry->ID, '_formorbit_read', true);
                        $starred = (bool) get_post_meta($entry->ID, '_formorbit_starred', true);
                        $primary = '';
                        foreach ($items as $item) { $value = trim(formorbit_display_value($item['value'])); if ($value !== '') { $primary = $value; break; } }
                        $view_url = admin_url('admin.php?page=formorbit-entries&entry=' . $entry->ID);
                        ?>
                        <tr class="<?php echo $read ? '' : 'fo-entry-unread'; ?>">
                            <th class="check-column" scope="row"><input type="checkbox" name="entries[]" value="<?php echo esc_attr($entry->ID); ?>" aria-label="<?php echo esc_attr(sprintf(__('Select entry %d', 'formorbit'), $entry->ID)); ?>"></th>
                            <td><div class="fo-entry-primary"><a href="<?php echo esc_url($view_url); ?>"><?php echo esc_html(wp_html_excerpt($primary !== '' ? $primary : sprintf(__('Entry #%d', 'formorbit'), $entry->ID), 60, '…')); ?></a><small><?php echo esc_html(get_the_title($form_id) ?: __('Deleted form', 'formorbit')); ?> · #<?php echo esc_html($entry->ID); ?></small></div></td>
                            <td class="fo-entry-preview"><?php
                                $shown = 0;
                                foreach (array_slice($items, 1) as $item) {
                                    $value = trim(formorbit_display_value($item['value']));
                                    if ($value === '' || $shown >= 3) continue;
                                    echo '<div><b>' . esc_html($item['label']) . ':</b> ' . esc_html(wp_html_excerpt($value, 70, '…')) . '</div>';
                                    $shown++;
                                }
                            ?></td>
                            <td><span class="webform-entry-status webform-entry-status-<?php echo esc_attr($status); ?>"><?php echo esc_html($status === 'draft' ? __('Draft', 'formorbit') : __('Submitted', 'formorbit')); ?></span><?php do_action('formorbit_entry_status_badges', $entry->ID); ?></td>
                            <td><span class="webform-date" title="<?php echo esc_attr(get_the_date('c', $entry)); ?>"><?php echo esc_html(get_the_date(get_option('date_format'), $entry)); ?><br><small><?php echo esc_html(get_the_time(get_option('time_format'), $entry)); ?></small></span></td>
                            <td><a class="fo-star <?php echo $starred ? 'is-on' : ''; ?>" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=formorbit_entry_star&entry_id=' . $entry->ID), 'formorbit_entry_star_' . $entry->ID)); ?>" aria-label="<?php echo $starred ? esc_attr__('Remove star', 'formorbit') : esc_attr__('Star entry', 'formorbit'); ?>" aria-pressed="<?php echo $starred ? 'true' : 'false'; ?>"><?php echo $icon('star'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody></table>
                    <?php endif; ?>
                </form>
                <?php if ($query->max_num_pages > 1) : ?><div class="fo-table-foot"><span><?php echo esc_html(sprintf(_n('%s entry', '%s entries', $query->found_posts, 'formorbit'), number_format_i18n($query->found_posts))); ?></span><?php echo wp_kses_post((string) paginate_links(array('base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $paged, 'total' => $query->max_num_pages, 'type' => 'list', 'prev_text' => '‹', 'next_text' => '›'))); ?></div><?php endif; ?>
            </div>
        </div>
        <?php
    }

    protected function entry_detail($entry_id) {
        $entry = get_post($entry_id);
        $form_id = (int) get_post_meta($entry_id, '_webform_form_id', true);
        $items = $this->entry_items($entry_id);
        $status = get_post_meta($entry_id, '_webform_entry_status', true) ?: 'submitted';
        $starred = (bool) get_post_meta($entry_id, '_formorbit_starred', true);
        if (!get_post_meta($entry_id, '_formorbit_read', true)) {
            update_post_meta($entry_id, '_formorbit_read', 1);
        }
        $notes = array_filter((array) get_post_meta($entry_id, '_formorbit_notes', true), 'is_array');
        $user_id = (int) get_post_meta($entry_id, '_webform_user_id', true);
        $payment = get_post_meta($entry_id, '_webform_payment', true);
        $adjacent = function ($direction) use ($entry, $form_id) {
            $found = get_posts(array('post_type' => 'webform_entry', 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'orderby' => 'date', 'order' => $direction === 'prev' ? 'DESC' : 'ASC', 'meta_query' => array(array('key' => '_webform_form_id', 'value' => $form_id)), 'date_query' => array(array($direction === 'prev' ? 'before' : 'after' => $entry->post_date, 'inclusive' => false))));
            return $found ? (int) $found[0] : 0;
        };
        $older = $adjacent('prev');
        $newer = $adjacent('next');
        $icon = array('FormOrbit_UI', 'icon');
        $back = admin_url('admin.php?page=formorbit-entries' . ($form_id ? '&form_id=' . $form_id : ''));
        ?>
        <div class="wrap webform-wrap fo-entry-screen">
            <a class="fo-backlink" href="<?php echo esc_url($back); ?>"><?php echo $icon('arrow-left'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('All entries', 'formorbit'); ?></a>
            <div class="webform-page-head">
                <div><h1><?php echo esc_html(sprintf(__('Entry #%d', 'formorbit'), $entry_id)); ?></h1><p><?php echo esc_html(sprintf(__('%1$s · submitted %2$s', 'formorbit'), get_the_title($form_id) ?: __('Deleted form', 'formorbit'), get_the_date(get_option('date_format') . ' ' . get_option('time_format'), $entry))); ?></p></div>
                <div class="fo-page-actions">
                    <div class="fo-entry-nav">
                        <?php if ($newer) : ?><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-entries&entry=' . $newer)); ?>" aria-label="<?php esc_attr_e('Newer entry', 'formorbit'); ?>"><?php echo $icon('chevron-left'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a><?php else : ?><span class="button" aria-disabled="true" disabled><?php echo $icon('chevron-left'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?>
                        <?php if ($older) : ?><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=formorbit-entries&entry=' . $older)); ?>" aria-label="<?php esc_attr_e('Older entry', 'formorbit'); ?>"><?php echo $icon('chevron-right'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a><?php else : ?><span class="button" aria-disabled="true" disabled><?php echo $icon('chevron-right'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?>
                    </div>
                    <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=formorbit_entry_star&entry_id=' . $entry_id . '&back=detail'), 'formorbit_entry_star_' . $entry_id)); ?>"><?php echo $icon('star'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $starred ? esc_html__('Starred', 'formorbit') : esc_html__('Star', 'formorbit'); ?></a>
                    <button type="button" class="button" onclick="window.print()"><?php echo $icon('print'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Print', 'formorbit'); ?></button>
                    <a class="button fo-btn-danger" onclick="return confirm('<?php echo esc_js(__('Permanently delete this entry?', 'formorbit')); ?>')" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=formorbit_delete_entry&entry_id=' . $entry_id), 'webform_delete_entry_' . $entry_id)); ?>"><?php echo $icon('trash'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e('Delete', 'formorbit'); ?></a>
                </div>
            </div>
            <div class="fo-entry-layout">
                <section class="webform-card fo-entry-fields" aria-label="<?php esc_attr_e('Submitted fields', 'formorbit'); ?>">
                    <dl>
                    <?php foreach ($items as $item) : ?>
                        <div class="fo-entry-field"><dt><?php echo esc_html($item['label']); ?></dt><dd><?php echo esc_html(formorbit_display_value($item['value'])); ?></dd></div>
                    <?php endforeach; ?>
                    <?php if (!$items) : ?><div class="fo-entry-field"><dt><?php esc_html_e('No data', 'formorbit'); ?></dt><dd></dd></div><?php endif; ?>
                    </dl>
                </section>
                <aside class="fo-entry-side">
                    <section class="fo-card">
                        <div class="fo-card-head"><h2><?php esc_html_e('Details', 'formorbit'); ?></h2><span class="webform-entry-status webform-entry-status-<?php echo esc_attr($status); ?>"><?php echo esc_html($status === 'draft' ? __('Draft', 'formorbit') : __('Submitted', 'formorbit')); ?></span></div>
                        <dl class="fo-meta-list">
                            <div><dt><?php esc_html_e('Form', 'formorbit'); ?></dt><dd><?php if ($form_id && get_post($form_id)) : ?><a href="<?php echo esc_url(admin_url('admin.php?page=formorbit-builder&form_id=' . $form_id)); ?>"><?php echo esc_html(get_the_title($form_id)); ?></a><?php else : esc_html_e('Deleted form', 'formorbit'); endif; ?></dd></div>
                            <div><dt><?php esc_html_e('Entry ID', 'formorbit'); ?></dt><dd>#<?php echo esc_html($entry_id); ?></dd></div>
                            <div><dt><?php esc_html_e('Submitted', 'formorbit'); ?></dt><dd><?php echo esc_html(get_the_date(get_option('date_format') . ' ' . get_option('time_format'), $entry)); ?></dd></div>
                            <div><dt><?php esc_html_e('User', 'formorbit'); ?></dt><dd><?php $user = $user_id ? get_userdata($user_id) : null; echo $user ? esc_html($user->display_name) : esc_html__('Guest', 'formorbit'); ?></dd></div>
                            <?php if (is_array($payment) && !empty($payment['status'])) : ?>
                                <div><dt><?php esc_html_e('Payment', 'formorbit'); ?></dt><dd><?php echo esc_html(ucfirst((string) $payment['status'])); ?></dd></div>
                                <?php if (isset($payment['amount'])) : ?><div><dt><?php esc_html_e('Amount', 'formorbit'); ?></dt><dd><?php echo esc_html(trim(($payment['amount'] ?? '') . ' ' . strtoupper((string) ($payment['currency'] ?? '')))); ?></dd></div><?php endif; ?>
                                <?php if (!empty($payment['provider'])) : ?><div><dt><?php esc_html_e('Provider', 'formorbit'); ?></dt><dd><?php echo esc_html(ucfirst((string) $payment['provider'])); ?></dd></div><?php endif; ?>
                            <?php endif; ?>
                        </dl>
                        <?php do_action('formorbit_entry_detail_sidebar', $entry_id, $form_id); ?>
                    </section>
                    <section class="fo-card">
                        <div class="fo-card-head"><h2><?php esc_html_e('Internal notes', 'formorbit'); ?></h2></div>
                        <?php if ($notes) : ?><div class="fo-notes"><?php foreach ($notes as $note) : ?><div class="fo-note"><?php echo esc_html((string) ($note['text'] ?? '')); ?><small><?php echo esc_html(trim(($note['author'] ?? '') . ' · ' . (isset($note['time']) ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $note['time']) : ''), ' ·')); ?></small></div><?php endforeach; ?></div><?php endif; ?>
                        <form class="fo-note-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <input type="hidden" name="action" value="formorbit_entry_note"><input type="hidden" name="entry_id" value="<?php echo esc_attr($entry_id); ?>"><?php wp_nonce_field('formorbit_entry_note_' . $entry_id); ?>
                            <label class="screen-reader-text" for="fo-note-text"><?php esc_html_e('Add a note', 'formorbit'); ?></label>
                            <textarea id="fo-note-text" name="note" rows="3" maxlength="2000" placeholder="<?php esc_attr_e('Add a note for your team. Visitors never see it.', 'formorbit'); ?>" required></textarea>
                            <p><button class="button"><?php esc_html_e('Add note', 'formorbit'); ?></button></p>
                        </form>
                    </section>
                </aside>
            </div>
        </div>
        <?php
    }

    public function entries_bulk() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('formorbit_entries_bulk');
        $ids = array_filter(array_map('absint', (array) ($_POST['entries'] ?? array())));
        $action = isset($_POST['bulk']) ? sanitize_key(wp_unslash($_POST['bulk'])) : '';
        foreach ($ids as $id) {
            if (get_post_type($id) !== 'webform_entry') continue;
            if ($action === 'delete') wp_delete_post($id, true);
            elseif ($action === 'read') update_post_meta($id, '_formorbit_read', 1);
            elseif ($action === 'unread') delete_post_meta($id, '_formorbit_read');
            elseif ($action === 'star') update_post_meta($id, '_formorbit_starred', 1);
        }
        $redirect = isset($_POST['redirect']) ? esc_url_raw(wp_unslash($_POST['redirect'])) : admin_url('admin.php?page=formorbit-entries');
        wp_safe_redirect(add_query_arg('fo_notice', $action === 'delete' ? 'deleted' : 'updated', wp_validate_redirect($redirect, admin_url('admin.php?page=formorbit-entries'))));
        exit;
    }

    public function entry_star() {
        $entry_id = isset($_GET['entry_id']) ? absint($_GET['entry_id']) : 0;
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('formorbit_entry_star_' . $entry_id);
        if (get_post_type($entry_id) === 'webform_entry') {
            if (get_post_meta($entry_id, '_formorbit_starred', true)) delete_post_meta($entry_id, '_formorbit_starred');
            else update_post_meta($entry_id, '_formorbit_starred', 1);
        }
        $back = isset($_GET['back']) && $_GET['back'] === 'detail' ? admin_url('admin.php?page=formorbit-entries&entry=' . $entry_id) : wp_get_referer();
        wp_safe_redirect($back ? $back : admin_url('admin.php?page=formorbit-entries'));
        exit;
    }

    public function entry_note() {
        $entry_id = isset($_POST['entry_id']) ? absint($_POST['entry_id']) : 0;
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('formorbit_entry_note_' . $entry_id);
        $text = isset($_POST['note']) ? sanitize_textarea_field(wp_unslash($_POST['note'])) : '';
        if ($text !== '' && get_post_type($entry_id) === 'webform_entry') {
            $notes = array_filter((array) get_post_meta($entry_id, '_formorbit_notes', true), 'is_array');
            $notes[] = array('text' => mb_substr($text, 0, 2000), 'author' => wp_get_current_user()->display_name, 'time' => time());
            update_post_meta($entry_id, '_formorbit_notes', array_slice($notes, -50));
        }
        wp_safe_redirect(admin_url('admin.php?page=formorbit-entries&entry=' . $entry_id));
        exit;
    }

    public function export_entries() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'formorbit'));
        check_admin_referer('webform_export_entries');
        $filters = $this->entry_filters();
        $entries = get_posts(array_merge($this->entry_query_args($filters), array('posts_per_page' => -1)));
        $layout = isset($_GET['layout']) && sanitize_key(wp_unslash($_GET['layout'])) === 'rows' ? 'rows' : 'columns';
        $form_titles = array();
        $base = function ($entry) use (&$form_titles) {
            $form_id = (int) get_post_meta($entry->ID, '_webform_form_id', true);
            if (!isset($form_titles[$form_id])) $form_titles[$form_id] = $this->csv_cell(get_the_title($form_id));
            return array($entry->ID, $form_titles[$form_id], $entry->post_date, get_post_meta($entry->ID, '_webform_entry_status', true) ?: 'submitted');
        };
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=formorbit-entries-' . gmdate('Y-m-d') . ($layout === 'rows' ? '-rows' : '') . '.csv');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        if ($layout === 'rows') {
            // 6.x layout: one row per submitted value.
            fputcsv($output, array('Entry ID', 'Form', 'Date', 'Status', 'Field ID', 'Field', 'Value'));
            foreach ($entries as $entry) {
                $head = $base($entry);
                foreach ((array) get_post_meta($entry->ID, '_webform_data', true) as $key => $item) {
                    $item = is_array($item) && isset($item['label']) ? $item : array('label' => (string) $key, 'value' => $item);
                    fputcsv($output, array_merge($head, array($this->csv_cell((string) $key), $this->csv_cell((string) $item['label']), $this->csv_cell(formorbit_display_value($item['value'])))));
                }
            }
            fclose($output);
            exit;
        }
        // One row per entry. Columns are keyed by the stored field ID (plus its
        // label, so unrelated fields that reuse an ID across forms stay apart);
        // two fields that share a label never overwrite each other.
        $columns = array();
        $rows = array();
        foreach ($entries as $entry) {
            $row = array();
            foreach ((array) get_post_meta($entry->ID, '_webform_data', true) as $key => $item) {
                $key = (string) $key;
                $item = is_array($item) && isset($item['label']) ? $item : array('label' => $key, 'value' => $item);
                $label = trim((string) $item['label']) !== '' ? trim((string) $item['label']) : $key;
                $column = $key . "\0" . strtolower($label);
                if (!isset($columns[$column])) $columns[$column] = array($key, $label);
                $row[$column] = formorbit_display_value($item['value']);
            }
            $rows[] = array($entry, $row);
        }
        $label_uses = array_count_values(array_map(function ($c) { return strtolower($c[1]); }, $columns));
        $headings = array();
        foreach ($columns as $column) {
            list($key, $label) = $column;
            $headings[] = $this->csv_cell($label_uses[strtolower($label)] > 1 && $label !== $key ? $label . ' (' . $key . ')' : $label);
        }
        fputcsv($output, array_merge(array('Entry ID', 'Form', 'Date', 'Status'), $headings));
        foreach ($rows as $pair) {
            list($entry, $row) = $pair;
            $line = $base($entry);
            foreach (array_keys($columns) as $key) {
                $line[] = $this->csv_cell($row[$key] ?? '');
            }
            fputcsv($output, $line);
        }
        fclose($output);
        exit;
    }

    /* ------------------------------------------------------------------ */
    /* Analytics                                                           */
    /* ------------------------------------------------------------------ */

    public function analytics_page() {
        if (!current_user_can('manage_options')) return;
        $days = isset($_GET['range']) ? absint($_GET['range']) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!in_array($days, array(7, 30, 90, 365), true)) $days = 30;
        $form_filter = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $forms = get_posts(array('post_type' => 'webform_form', 'post_status' => array('publish', 'draft'), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
        $data = $this->analytics_data($days, $form_filter);
        $previous = $this->analytics_previous($days, $form_filter);
        $totals = $data['totals'];
        $cards = array(
            'views' => __('Form views', 'formorbit'),
            'visitors' => __('Unique visitors', 'formorbit'),
            'clicks' => __('Started', 'formorbit'),
            'submissions' => __('Submissions', 'formorbit'),
        );
        $by_form = $data['by_form'];
        uasort($by_form, function ($a, $b) { return $b['submissions'] <=> $a['submissions'] ?: $b['views'] <=> $a['views']; });
        $icon = array('FormOrbit_UI', 'icon');
        ?>
        <div class="wrap webform-wrap webform-analytics-wrap fo-analytics-screen">
            <div class="webform-page-head">
                <div><h1><?php esc_html_e('Analytics', 'formorbit'); ?></h1><p><?php esc_html_e('Views, starts and submissions for every form, with conversion at each step.', 'formorbit'); ?></p></div>
                <form class="fo-page-actions" method="get"><input type="hidden" name="page" value="formorbit-analytics">
                    <select name="form_id" aria-label="<?php esc_attr_e('Form', 'formorbit'); ?>" onchange="this.form.submit()"><option value="0"><?php esc_html_e('All forms', 'formorbit'); ?></option><?php foreach ($forms as $form) : ?><option value="<?php echo esc_attr($form->ID); ?>" <?php selected($form_filter, $form->ID); ?>><?php echo esc_html($form->post_title); ?></option><?php endforeach; ?></select>
                    <nav class="fo-tabs" aria-label="<?php esc_attr_e('Date range', 'formorbit'); ?>"><?php foreach (array(7 => __('7 days', 'formorbit'), 30 => __('30 days', 'formorbit'), 90 => __('90 days', 'formorbit'), 365 => __('12 months', 'formorbit')) as $value => $label) : ?><a class="<?php echo $days === $value ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg(array('page' => 'formorbit-analytics', 'range' => $value, 'form_id' => $form_filter ?: null), admin_url('admin.php'))); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?></nav>
                    <noscript><button class="button"><?php esc_html_e('Apply', 'formorbit'); ?></button></noscript>
                </form>
            </div>
            <div class="fo-stats fo-stats-5">
                <?php foreach ($cards as $key => $label) : $delta = $previous[$key] ? round(($totals[$key] - $previous[$key]) / $previous[$key] * 100) : null; ?>
                    <div class="fo-stat"><span><?php echo esc_html($label); ?></span><strong><?php echo esc_html(number_format_i18n($totals[$key])); ?></strong><small><?php echo $delta === null ? esc_html__('No earlier data', 'formorbit') : '<b class="' . ($delta >= 0 ? 'fo-up' : 'fo-down') . '">' . esc_html(($delta >= 0 ? '+' : '') . $delta . '%') . '</b> ' . esc_html__('vs previous period', 'formorbit'); ?></small></div>
                <?php endforeach; ?>
                <div class="fo-stat fo-stat-accent"><span><?php esc_html_e('Conversion', 'formorbit'); ?></span><strong><?php echo esc_html($this->percent($totals['submissions'], $totals['views'])); ?>%</strong><small><?php esc_html_e('views to submissions', 'formorbit'); ?></small></div>
            </div>
            <section class="fo-card fo-chart">
                <div class="fo-card-head"><div><h2><?php esc_html_e('Activity', 'formorbit'); ?></h2></div><div class="fo-chart-legend"><span><i style="background:#c9bfff"></i><?php esc_html_e('Views', 'formorbit'); ?></span><span><i style="background:#5b3df5"></i><?php esc_html_e('Submissions', 'formorbit'); ?></span></div></div>
                <?php echo $this->activity_chart($data['daily'], $days); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from integers and escaped labels. ?>
            </section>
            <div class="fo-analytics-grid">
                <section class="webform-card">
                    <div class="fo-card-head fo-pad"><h2><?php esc_html_e('Performance by form', 'formorbit'); ?></h2></div>
                    <table class="widefat"><thead><tr><th><?php esc_html_e('Form', 'formorbit'); ?></th><th class="fo-num"><?php esc_html_e('Views', 'formorbit'); ?></th><th class="fo-num"><?php esc_html_e('Started', 'formorbit'); ?></th><th class="fo-num"><?php esc_html_e('Submissions', 'formorbit'); ?></th><th style="width:28%"><?php esc_html_e('Conversion', 'formorbit'); ?></th></tr></thead><tbody>
                    <?php if (!$by_form) : ?><tr><td colspan="5"><div class="fo-empty"><span class="fo-empty-icon"><?php echo $icon('chart'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><h2><?php esc_html_e('No activity in this period', 'formorbit'); ?></h2><p><?php esc_html_e('Publish a form and share it. Views and submissions are counted automatically.', 'formorbit'); ?></p></div></td></tr><?php endif; ?>
                    <?php foreach ($by_form as $form_id => $metrics) : $rate = $this->percent($metrics['submissions'], $metrics['views']); ?>
                        <tr><td><a href="<?php echo esc_url(add_query_arg(array('page' => 'formorbit-analytics', 'range' => $days, 'form_id' => $form_id), admin_url('admin.php'))); ?>"><?php echo esc_html(get_the_title($form_id) ?: sprintf(__('Form #%d', 'formorbit'), $form_id)); ?></a></td><td class="fo-num"><?php echo esc_html(number_format_i18n($metrics['views'])); ?></td><td class="fo-num"><?php echo esc_html(number_format_i18n($metrics['clicks'])); ?></td><td class="fo-num"><?php echo esc_html(number_format_i18n($metrics['submissions'])); ?></td><td><div class="fo-bar-cell"><span class="fo-bar"><i style="width:<?php echo esc_attr(min(100, $rate)); ?>%"></i></span><b><?php echo esc_html($rate); ?>%</b></div></td></tr>
                    <?php endforeach; ?>
                    </tbody></table>
                </section>
                <section class="fo-card">
                    <div class="fo-card-head"><h2><?php esc_html_e('Conversion funnel', 'formorbit'); ?></h2></div>
                    <ol class="fo-funnel">
                        <?php foreach (array('views' => __('Viewed the form', 'formorbit'), 'clicks' => __('Started filling it in', 'formorbit'), 'submissions' => __('Submitted', 'formorbit')) as $key => $label) : $share = $this->percent($totals[$key], $totals['views']); ?>
                            <li><div><span><?php echo esc_html($label); ?></span><b><?php echo esc_html(number_format_i18n($totals[$key])); ?></b></div><span class="fo-bar"><i style="width:<?php echo esc_attr($totals['views'] ? min(100, $share) : 0); ?>%"></i></span><small><?php echo esc_html($share . '%'); ?></small></li>
                        <?php endforeach; ?>
                    </ol>
                    <p class="description"><?php
                        $abandon = $totals['clicks'] ? max(0, 100 - $this->percent($totals['submissions'], $totals['clicks'])) : 0;
                        echo esc_html(sprintf(__('%s%% of visitors who started a form did not submit it.', 'formorbit'), $abandon));
                    ?></p>
                    <p class="description"><?php esc_html_e('Counts are aggregate and anonymous: no cookies, IP addresses or form contents are stored for analytics.', 'formorbit'); ?></p>
                </section>
            </div>
        </div>
        <?php
    }

    protected function analytics_previous($days, $form_filter) {
        // The period immediately before the selected one.
        $data = $this->analytics_data($days * 2, $form_filter);
        $slice = array_slice($data['daily'], 0, $days, true);
        $totals = array('views' => 0, 'visitors' => 0, 'clicks' => 0, 'submissions' => 0);
        foreach ($slice as $row) {
            foreach ($totals as $key => $value) $totals[$key] += $row[$key];
        }
        return $totals;
    }

    protected function activity_chart($daily, $days) {
        $points = array_values($daily);
        $labels = array_keys($daily);
        // Group long ranges by week (90 days) or month (365 days) so bars stay readable.
        $group = $days > 120 ? 30 : ($days > 45 ? 7 : 1);
        if ($group > 1) {
            $grouped = array();
            $grouped_labels = array();
            foreach (array_chunk($points, $group, true) as $index => $chunk) {
                $sum = array('views' => 0, 'submissions' => 0);
                foreach ($chunk as $row) { $sum['views'] += $row['views']; $sum['submissions'] += $row['submissions']; }
                $grouped[] = $sum;
                $grouped_labels[] = $labels[$index * $group];
            }
            $points = $grouped;
            $labels = $grouped_labels;
        }
        $count = count($points);
        $max = max(1, max(array_map(function ($row) { return $row['views']; }, $points)), max(array_map(function ($row) { return $row['submissions']; }, $points)));
        $width = 1000;
        $height = 200;
        $slot = $width / max(1, $count);
        $bar = max(2, min(28, $slot * .62));
        $svg = '<svg viewBox="0 0 ' . $width . ' ' . ($height + 24) . '" preserveAspectRatio="none" role="img" aria-label="' . esc_attr__('Views and submissions over time', 'formorbit') . '">';
        for ($line = 0; $line <= 4; $line++) {
            $y = round($height - $height * $line / 4, 1);
            $svg .= '<line x1="0" x2="' . $width . '" y1="' . $y . '" y2="' . $y . '" stroke="#eceef4" stroke-width="1" vector-effect="non-scaling-stroke"/>';
        }
        $label_every = max(1, (int) ceil($count / 8));
        foreach ($points as $index => $row) {
            $x = $index * $slot + ($slot - $bar) / 2;
            $view_h = round($row['views'] / $max * ($height - 6), 1);
            $sub_h = round($row['submissions'] / $max * ($height - 6), 1);
            $title = esc_html(wp_date(get_option('date_format'), strtotime($labels[$index]))) . ': ' . (int) $row['views'] . ' ' . esc_html__('views', 'formorbit') . ', ' . (int) $row['submissions'] . ' ' . esc_html__('submissions', 'formorbit');
            $svg .= '<g><title>' . $title . '</title><rect x="' . round($x, 1) . '" y="' . ($height - $view_h) . '" width="' . round($bar, 1) . '" height="' . $view_h . '" rx="3" fill="#d9d1ff"/>';
            $svg .= '<rect x="' . round($x + $bar * .2, 1) . '" y="' . ($height - $sub_h) . '" width="' . round($bar * .6, 1) . '" height="' . $sub_h . '" rx="2" fill="#5b3df5"/></g>';
            if ($index % $label_every === 0) {
                $svg .= '<text x="' . round($x + $bar / 2, 1) . '" y="' . ($height + 18) . '" text-anchor="middle" font-size="11" fill="#9499ad">' . esc_html(wp_date($group > 7 ? 'M Y' : 'M j', strtotime($labels[$index]))) . '</text>';
            }
        }
        return $svg . '</svg>';
    }
}
