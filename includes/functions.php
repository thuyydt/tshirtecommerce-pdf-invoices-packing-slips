<?php
/**
 * Plugin Functions
 * 
 * Global functions for TShirt eCommerce PDF Invoices & Packing Slips
 */

// Prevent direct access
defined('ABSPATH') || exit;

/**
 * Get TShirt eCommerce design data from order item
 * 
 * @param object $item WooCommerce order item
 * @return array Design data
 */
function tshirtecommerce_get_item_design_data($item) {
    $handler = new TShirtEcommerce_Design_Data_Handler();
    return $handler->get_item_design_data($item);
}


