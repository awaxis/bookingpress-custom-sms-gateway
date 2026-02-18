<?php
/**
 * Plugin Name: BookingPress Custom SMS Gateway
 * Plugin URI: https://awaxis.me/bookingpress-custom-sms-gateway
 * Description: Multi-provider SMS gateway for BookingPress with comprehensive logging, analytics, and management features. Supports Hetzner and AWS gateways.
 * Version: 2.0.2
 * Author: Awaxis
 * Author URI: https://awaxis.me/
 * Text Domain: bookingpress-custom-sms-gateway
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BPCSG_VERSION', '2.0.2');
define('BPCSG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BPCSG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BPCSG_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class BookingPress_Custom_SMS_Gateway {

    /**
     * Instance of this class
     *
     * @var BookingPress_Custom_SMS_Gateway
     */
    private static $instance = null;

    /**
     * Gateway manager instance
     *
     * @var BPCSG_Gateway_Manager
     */
    private $gateway_manager;

    /**
     * Admin controller instance
     *
     * @var BPCSG_Admin_Controller
     */
    private $admin_controller;

    /**
     * Get singleton instance
     *
     * @return BookingPress_Custom_SMS_Gateway
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        // Core classes
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-encryption.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-database-installer.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-country-detector.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-sms-logger.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-gateway-manager.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-admin-controller.php';
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        // Intercept HTTP requests to Exotel
        add_filter('pre_http_request', array($this, 'intercept_exotel_request'), 10, 3);

        // Initialize gateway manager
        $this->gateway_manager = BPCSG_Gateway_Manager::get_instance();

        // Initialize admin controller
        if (is_admin()) {
            $this->admin_controller = BPCSG_Admin_Controller::get_instance();
        }
        
        // Add settings link on plugins page
        add_filter('plugin_action_links_' . BPCSG_PLUGIN_BASENAME, array($this, 'add_plugin_action_links'));
        
        // Load text domain
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Schedule log pruning
        if (!wp_next_scheduled('bpcsg_prune_logs')) {
            wp_schedule_event(strtotime('03:00:00'), 'daily', 'bpcsg_prune_logs');
        }
        add_action('bpcsg_prune_logs', array($this, 'prune_old_logs'));
        
        if (is_admin()) {
            $this->admin_controller->init_admin_widget();
        }
    }

    /**
     * Intercept HTTP requests and redirect Exotel calls to custom SMS provider
     *
     * @param false|array|WP_Error $preempt A preemptive return value of an HTTP request
     * @param array $args HTTP request arguments
     * @param string $url The request URL
     * @return false|array|WP_Error
     */
    public function intercept_exotel_request($preempt, $args, $url) {
        // Check if this is an Exotel API request
        if (strpos($url, '/v1/Accounts/') !== false && strpos($url, '/Sms/send') !== false) {
            // Delegate to gateway manager
            return $this->gateway_manager->send_sms($preempt, $args, $url);
        }

        // Not an Exotel request, proceed normally
        return $preempt;
    }

    /**
     * Add settings link to plugins page
     *
     * @param array $links Existing plugin action links
     * @return array Modified plugin action links
     */
    public function add_plugin_action_links($links) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=bookingpress-custom-sms-gateway'),
            __('Settings', 'bookingpress-custom-sms-gateway')
        );

        array_unshift($links, $settings_link);
        return $links;
    }

    /**
     * Prune old log entries
     */
    public function prune_old_logs() {
        if (get_option('bpcsg_enable_logging', true)) {
            $logger = BPCSG_SMS_Logger::get_instance();
            $logger->prune_old_logs();
        }
    }

    /**
     * Load plugin text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'bookingpress-custom-sms-gateway',
            false,
            dirname(BPCSG_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Get gateway manager
     *
     * @return BPCSG_Gateway_Manager
     */
    public function get_gateway_manager() {
        return $this->gateway_manager;
    }
}

/**
 * Initialize the plugin
 *
 * @return BookingPress_Custom_SMS_Gateway
 */
function bookingpress_custom_sms_gateway_init() {
    return BookingPress_Custom_SMS_Gateway::get_instance();
}

/**
 * Plugin activation callback
 * Must be at top level for WordPress to recognize it
 */
function bookingpress_custom_sms_gateway_activate() {
    // Load database installer
    require_once BPCSG_PLUGIN_DIR . 'core/classes/class-database-installer.php';

    // Install database tables
    BPCSG_Database_Installer::install();

    // Set default options if not exist
    if (false === get_option('bpcsg_sms_gateway')) {
        add_option('bpcsg_sms_gateway', 'hetzner');
    }

    if (false === get_option('bpcsg_enable_debug_logging')) {
        add_option('bpcsg_enable_debug_logging', false);
    }

    if (false === get_option('bpcsg_enable_sms_sanitization')) {
        add_option('bpcsg_enable_sms_sanitization', true);
    }

    if (false === get_option('bpcsg_enable_logging')) {
        add_option('bpcsg_enable_logging', true);
    }

    if (false === get_option('bpcsg_log_retention_days')) {
        add_option('bpcsg_log_retention_days', 14);
    }
}

/**
 * Plugin deactivation callback
 * Must be at top level for WordPress to recognize it
 */
function bookingpress_custom_sms_gateway_deactivate() {
    // Clear scheduled events
    $timestamp = wp_next_scheduled('bpcsg_prune_logs');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'bpcsg_prune_logs');
    }

    // Clear caches
    delete_transient('bpcsg_dashboard_stats_30');
    delete_transient('bpcsg_daily_stats_30');
    delete_transient('bpcsg_test_history');
}

// Register activation/deactivation hooks at top level
register_activation_hook(__FILE__, 'bookingpress_custom_sms_gateway_activate');
register_deactivation_hook(__FILE__, 'bookingpress_custom_sms_gateway_deactivate');

// Run the plugin
add_action('plugins_loaded', 'bookingpress_custom_sms_gateway_init');
