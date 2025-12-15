<?php
/**
 * Uninstall script for TShirt eCommerce PDF Invoices & Packing Slips
 * 
 * This script runs when the plugin is uninstalled (deleted) from WordPress
 */

// Prevent direct access
defined('WP_UNINSTALL_PLUGIN') || exit;

// Log uninstall for debugging (if debug mode is enabled)
if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('[TShirtEcommerce PDF IPS] Plugin uninstalled');
}
