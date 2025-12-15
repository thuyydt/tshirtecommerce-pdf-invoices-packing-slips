<?php
/**
 * Plugin Name: TShirt eCommerce PDF Invoices & Packing Slips
 * Plugin URI: https://github.com/thuyydt/tshirtecommerce-pdf-invoices-packing-slips
 * Description: Extends WooCommerce PDF Invoices & Packing Slips plugin to include TShirt eCommerce custom product design data in PDF documents.
 * Version: 1.0.0
 * Author: phinq1910
 * Author URI: https://github.com/thuyydt/
 * License: GPL2
 * Text Domain: tshirtecommerce-pdf-invoices-packing-slips
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.3
 * WC requires at least: 3.3
 * WC tested up to: 8.0
 * 
 * Requires Plugins: woocommerce, woocommerce-pdf-invoices-packing-slips, tshirtecommerce
 */

// Prevent direct access
defined('ABSPATH') || exit;

// Check if class exists
if (!class_exists('TShirtEcommerce_PDF_IPS')) :

class TShirtEcommerce_PDF_IPS {
    
    /**
     * Plugin version
     */
    const VERSION = '1.0.0';
    
    /**
     * Single instance of the plugin
     */
    protected static $_instance = null;
    
    /**
     * Main plugin instance
     */
    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->init();
    }
    
    /**
     * Initialize the plugin
     */
    private function init() {
        // Initialize plugin
        add_action('init', array($this, 'load_plugin_textdomain'));
        
        // Check dependencies
        add_action('admin_init', array($this, 'check_dependencies'));
        
        // Initialize hooks if dependencies are met
        if ($this->dependencies_met()) {
            $this->init_hooks();
        }
    }
    
    /**
     * Load plugin textdomain
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'tshirtecommerce-pdf-invoices-packing-slips',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages/'
        );
    }
    
    /**
     * Check if required dependencies are active
     */
    public function dependencies_met() {
        $required_plugins = array(
            'woocommerce/woocommerce.php',
            'woocommerce-pdf-invoices-packing-slips/woocommerce-pdf-invoices-packingslips.php',
            'tshirtecommerce/tshirtecommerce.php'
        );
        
        foreach ($required_plugins as $plugin) {
            if (!is_plugin_active($plugin)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Check dependencies and show admin notice if not met
     */
    public function check_dependencies() {
        if (!$this->dependencies_met()) {
            add_action('admin_notices', array($this, 'dependency_notice'));
            return;
        }
    }
    
    /**
     * Display dependency notice
     */
    public function dependency_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <?php 
                echo sprintf(
                    esc_html__('TShirt eCommerce PDF Invoices & Packing Slips requires the following plugins to be active: %s', 'tshirtecommerce-pdf-invoices-packing-slips'),
                    '<strong>WooCommerce</strong>, <strong>WooCommerce PDF Invoices & Packing Slips</strong>, <strong>TShirt eCommerce</strong>'
                );
                ?>
            </p>
        </div>
        <?php
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Include required files
        $this->includes();
        
        // Initialize PDF customizations
        add_action('plugins_loaded', array($this, 'init_pdf_customizations'), 20);
    }
    
    /**
     * Include required files
     */
    private function includes() {
        require_once plugin_dir_path(__FILE__) . 'includes/class-pdf-customizer.php';
        require_once plugin_dir_path(__FILE__) . 'includes/class-design-data-handler.php';
        require_once plugin_dir_path(__FILE__) . 'includes/functions.php';
    }
    
    /**
     * Initialize PDF customizations
     */
    public function init_pdf_customizations() {
        if (class_exists('TShirtEcommerce_PDF_Customizer')) {
            new TShirtEcommerce_PDF_Customizer();
        }
    }
    
    /**
     * Get plugin directory path
     */
    public function plugin_path() {
        return untrailingslashit(plugin_dir_path(__FILE__));
    }
    
    /**
     * Get plugin directory URL
     */
    public function plugin_url() {
        return untrailingslashit(plugin_dir_url(__FILE__));
    }
}

endif;

/**
 * Main instance of TShirtEcommerce_PDF_IPS
 */
function TShirtEcommerce_PDF_IPS() {
    return TShirtEcommerce_PDF_IPS::instance();
}

// Initialize the plugin
TShirtEcommerce_PDF_IPS();
