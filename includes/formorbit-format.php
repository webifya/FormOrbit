<?php

defined('ABSPATH') || exit;

if (!function_exists('formorbit_display_value')) {
    /**
     * Human-readable entry value. Product and option choices are stored as
     * "Name|price" so totals can be computed; show them as "Name (price)".
     * Stored data is unchanged.
     */
    function formorbit_display_value($value) {
        if (is_array($value)) return implode(', ', array_map('formorbit_display_value', $value));
        return (string) preg_replace('/([^|;\n]+?)\|([0-9]+(?:\.[0-9]+)?)(?=$|[;\n])/u', '$1 ($2)', (string) $value);
    }
}

if (!function_exists('formorbit_currency_decimals')) {
    /** Minor-unit precision for a currency (ISO 4217). Zero-decimal currencies return 0. */
    function formorbit_currency_decimals($currency) {
        $zero = array('BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF');
        return in_array(strtoupper((string) $currency), $zero, true) ? 0 : 2;
    }
}

if (!function_exists('formorbit_form_currencies')) {
    /** Currencies a form can charge in. Three-decimal currencies are intentionally excluded. */
    function formorbit_form_currencies() {
        return (array) apply_filters('formorbit_form_currencies', array('USD', 'EUR', 'GBP', 'CAD', 'AUD', 'JPY', 'BDT'));
    }
}

if (!function_exists('formorbit_match_priced_option')) {
    /**
     * Match a submitted "Title|price" choice to the form's configured options by
     * title. Returns the configured title and price, or null when the title is
     * not one of the options. The submitted price is never trusted.
     */
    function formorbit_match_priced_option($value, $options) {
        if (!is_scalar($value) || (string) $value === '') return null;
        $value = (string) $value;
        $position = strrpos($value, '|');
        $title = trim($position === false ? $value : substr($value, 0, $position));
        foreach ((array) $options as $option) {
            $parts = array_map('trim', explode('|', (string) $option, 2));
            if ($parts[0] !== '' && $parts[0] === $title) {
                $amount = isset($parts[1]) && is_numeric($parts[1]) ? max(0, (float) $parts[1]) : 0.0;
                return array('title' => $parts[0], 'amount' => $amount);
            }
        }
        return null;
    }
}
