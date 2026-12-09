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
