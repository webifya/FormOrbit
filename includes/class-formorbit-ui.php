<?php

defined('ABSPATH') || exit; // FormOrbit admin shell: shared design system, app bar and help links.

class FormOrbit_UI {
    public function __construct() {
        add_filter('admin_body_class', array($this, 'body_class'));
        add_action('admin_enqueue_scripts', array($this, 'assets'), 99);
        add_action('in_admin_header', array($this, 'app_bar'));
    }

    public static function current_page() {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return strpos($page, 'formorbit') === 0 ? $page : '';
    }

    public function body_class($classes) {
        $page = self::current_page();
        if (!$page) {
            return $classes;
        }
        $classes .= ' fo-ui fo-page-' . sanitize_html_class($page);
        if ($page === 'formorbit-builder') {
            $classes .= ' fo-builder-screen';
        }
        return $classes;
    }

    public function assets() {
        if (!self::current_page()) {
            return;
        }
        $file = WEBFORM_PATH . 'assets/css/ui.css';
        wp_enqueue_style('formorbit-ui', WEBFORM_URL . 'assets/css/ui.css', array(), (string) filemtime($file));
        if (self::current_page() === 'formorbit-builder') {
            wp_enqueue_style('formorbit-builder', WEBFORM_URL . 'assets/css/builder.css', array('formorbit-ui'), (string) filemtime(WEBFORM_PATH . 'assets/css/builder.css'));
        }
        wp_enqueue_script('formorbit-ui', WEBFORM_URL . 'assets/js/ui.js', array(), (string) filemtime(WEBFORM_PATH . 'assets/js/ui.js'), true);
    }

    /**
     * Navigation shown across every FormOrbit screen. Pro adds its own items through the filter.
     */
    public static function nav_items() {
        $items = array(
            'formorbit' => array('label' => __('Forms', 'formorbit'), 'match' => array('formorbit', 'formorbit-builder', 'formorbit-import-url')),
            'formorbit-entries' => array('label' => __('Entries', 'formorbit')),
            'formorbit-analytics' => array('label' => __('Analytics', 'formorbit')),
            'formorbit-templates' => array('label' => __('Templates', 'formorbit')),
            'formorbit-email-delivery' => array('label' => __('Email', 'formorbit')),
            'formorbit-settings' => array('label' => __('Settings', 'formorbit')),
            'formorbit-tools' => array('label' => __('Import & Export', 'formorbit')),
        );
        return apply_filters('formorbit_app_nav', $items);
    }

    /**
     * Small stroke icon set used across admin screens (24px grid, drawn for FormOrbit).
     */
    public static function icon($name, $class = '') {
        $paths = array(
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
            'edit' => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
            'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
            'copy' => '<rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6.5A2.5 2.5 0 0 0 13.5 4h-7A2.5 2.5 0 0 0 4 6.5v7A2.5 2.5 0 0 0 6.5 16H8"/>',
            'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4.5h6V7"/>',
            'inbox' => '<path d="M3.5 13.5 6 5h12l2.5 8.5V19a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1z"/><path d="M3.5 13.5H8l1.5 2.5h5l1.5-2.5h4.5"/>',
            'chart' => '<path d="M4 20V4M4 20h16"/><path d="m7.5 15 4-4.5 3 3L20 7"/>',
            'star' => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/>',
            'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'chevron-left' => '<path d="m15 6-6 6 6 6"/>',
            'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'download' => '<path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/>',
            'upload' => '<path d="M12 16V5M7 9.5l5-5 5 5M5 20h14"/>',
            'restore' => '<path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.5"/><path d="M4 4v4.5h4.5"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 14.5a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0-1.2-2.9H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1.5z"/>',
            'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v4.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6H10"/>',
            'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
            'form' => '<rect x="4" y="3" width="16" height="18" rx="2.5"/><path d="M8 8h8M8 12h8M8 16h5"/>',
            'print' => '<path d="M7 9V4h10v5M7 17H5a1.5 1.5 0 0 1-1.5-1.5v-5A1.5 1.5 0 0 1 5 9h14a1.5 1.5 0 0 1 1.5 1.5v5A1.5 1.5 0 0 1 19 17h-2"/><path d="M7 14h10v6H7z"/>',
            'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
            'redo' => '<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>',
            'code' => '<path d="m8 7-5 5 5 5M16 7l5 5-5 5"/>',
            'desktop' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
            'tablet' => '<rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M11 18h2"/>',
            'mobile' => '<rect x="7" y="3" width="10" height="18" rx="2.5"/><path d="M11 18h2"/>',
            'expand' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
            'collapse' => '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
            'grid' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
            'layers' => '<path d="m12 4 8.5 4.5L12 13 3.5 8.5z"/><path d="m3.5 12.5 8.5 4.5 8.5-4.5M3.5 16.5 12 21l8.5-4.5"/>',
            'drag' => '<circle cx="9" cy="6" r="1.2"/><circle cx="15" cy="6" r="1.2"/><circle cx="9" cy="12" r="1.2"/><circle cx="15" cy="12" r="1.2"/><circle cx="9" cy="18" r="1.2"/><circle cx="15" cy="18" r="1.2"/>',
            'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'arrow-up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
            'arrow-down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
            'sparkle' => '<path d="M12 3.5 13.8 10.2 20.5 12l-6.7 1.8L12 20.5l-1.8-6.7L3.5 12l6.7-1.8z"/>',
            'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
            'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8.9c0 1.7-2.4 2.2-2.4 3.8M12 17.2v.1"/>',
            'filter' => '<path d="M4 5h16l-6 7.5V19l-4 1.5v-8z"/>',
            'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        );
        $body = $paths[$name] ?? $paths['form'];
        return '<svg class="fo-i' . ($class ? ' ' . esc_attr($class) : '') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
    }

    public static function logo() {
        return '<svg class="fo-logo" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="8" fill="#12142b"/><rect x="13" y="9" width="12" height="4" rx="2" fill="#7c5cff"/><path d="M10 8.5c0-.83.67-1.5 1.5-1.5H21a2 2 0 0 1 0 4h-7v4h5a2 2 0 0 1 0 4h-5v4.5a2 2 0 0 1-4 0z" fill="#fff"/></svg>';
    }

    public function app_bar() {
        $page = self::current_page();
        if (!$page || $page === 'formorbit-builder') {
            return;
        }
        $pro = defined('WEBFORM_PRO_FILE');
        echo '<div class="fo-appbar" role="navigation" aria-label="' . esc_attr__('FormOrbit', 'formorbit') . '"><div class="fo-appbar-inner">';
        echo '<a class="fo-brand" href="' . esc_url(admin_url('admin.php?page=formorbit')) . '">' . self::logo() . '<span>FormOrbit</span>' . ($pro ? '<em class="fo-edition">Pro</em>' : '') . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
        echo '<nav class="fo-nav">';
        foreach (self::nav_items() as $slug => $item) {
            $match = isset($item['match']) ? (array) $item['match'] : array($slug);
            $active = in_array($page, $match, true) || $page === $slug;
            printf('<a href="%s" class="%s"%s>%s</a>', esc_url(admin_url('admin.php?page=' . $slug)), $active ? 'is-active' : '', $active ? ' aria-current="page"' : '', esc_html($item['label']));
        }
        echo '</nav><div class="fo-appbar-actions">';
        do_action('formorbit_app_bar_actions', $page);
        if (!$pro) {
            echo '<a class="fo-upgrade-link" href="' . esc_url(admin_url('admin.php?page=formorbit-pro')) . '">' . esc_html__('Compare Pro', 'formorbit') . '</a>';
        }
        echo '<a class="fo-icon-btn" href="https://www.webninjallc.com/plugins/formorbit/" target="_blank" rel="noopener noreferrer" data-fo-tip="' . esc_attr__('Documentation', 'formorbit') . '" data-fo-tip-pos="bottom" aria-label="' . esc_attr__('Documentation (opens in a new tab)', 'formorbit') . '">' . self::icon('help') . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
        echo '</div></div></div>';
    }
}
