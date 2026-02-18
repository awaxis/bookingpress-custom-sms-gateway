<?php
/**
 * Admin Controller Class
 * Manages admin pages and routing
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_Admin_Controller
 */
class BPCSG_Admin_Controller {

    /**
     * Instance of this class
     *
     * @var BPCSG_Admin_Controller
     */
    private static $instance = null;

    /**
     * Controllers
     *
     * @var array
     */
    private $controllers = array();

    /**
     * Get singleton instance
     *
     * @return BPCSG_Admin_Controller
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
        $this->load_controllers();
        $this->init_hooks();
    }

    /**
     * Load controller classes
     */
    private function load_controllers() {
        // Ensure encryption class is available for settings controller
        if (!class_exists('BPCSG_Encryption')) {
            require_once BPCSG_PLUGIN_DIR . 'core/classes/class-encryption.php';
        }

        require_once BPCSG_PLUGIN_DIR . 'core/classes/controllers/class-dashboard-controller.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/controllers/class-sms-log-controller.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/controllers/class-test-controller.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/controllers/class-settings-controller.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/controllers/class-about-controller.php';

        $this->controllers = array(
            'dashboard' => new BPCSG_Dashboard_Controller(),
            'sms-log' => new BPCSG_SMS_Log_Controller(),
            'test' => new BPCSG_Test_Controller(),
            'settings' => new BPCSG_Settings_Controller(),
            'about' => new BPCSG_About_Controller()
        );
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('admin_init', array($this, 'handle_actions'));

        // AJAX handlers
        add_action('wp_ajax_bpcsg_load_tab', array($this, 'handle_tab_ajax'));
        add_action('wp_ajax_bpcsg_log_action', array($this, 'handle_log_ajax'));
        add_action('wp_ajax_bpcsg_settings_action', array($this, 'handle_settings_ajax'));
        add_action('wp_ajax_bpcsg_save_settings', array($this, 'handle_save_settings_ajax'));
        add_action('wp_ajax_bpcsg_test_action', array($this, 'handle_test_ajax'));
        add_action('wp_ajax_bpcsg_test_history', array($this, 'handle_test_history_ajax'));
        add_action('wp_ajax_bpcsg_filter_logs', array($this, 'handle_filter_logs_ajax'));
        add_action('wp_ajax_bpcsg_dashboard_action', array($this, 'handle_dashboard_ajax'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('Custom SMS Gateway', 'bookingpress-custom-sms-gateway'),
            __('Custom SMS Gateway', 'bookingpress-custom-sms-gateway'),
            'manage_options',
            'bookingpress-custom-sms-gateway',
            array($this, 'render_admin_page')
        );
    }

    /**
     * Initialize admin dashboard widget
     */
    public function init_admin_widget()
    {
        // This widget should be displayed for certain high-level users only.
        if (!current_user_can('manage_options') || apply_filters('bpcsg_disable_dashboard_widget', false)) {
            return;
        }

        add_action('wp_dashboard_setup', function () {
            wp_add_dashboard_widget(
                'bpcsg_reports_widget',
                esc_html__('BookingPress Custom SMS Gateway', 'bookingpress-custom-sms-gateway'),
                [$this->controllers['dashboard'], 'render_admin_dashboard_widget']
            );
        });
    }

    /**
     * Enqueue admin assets
     *
     * @param string $hook Page hook
     */
    public function enqueue_assets($hook) {
        if ('settings_page_bookingpress-custom-sms-gateway' !== $hook) {
            return;
        }

        // Enqueue styles
        wp_enqueue_style(
            'bpcsg-admin-styles',
            BPCSG_PLUGIN_URL . 'assets/css/admin-styles.css',
            array(),
            BPCSG_VERSION
        );

        // Enqueue Chart.js from CDN
        wp_enqueue_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js',
            array(),
            '3.9.1',
            true
        );

        // Enqueue admin scripts
        wp_enqueue_script(
            'bpcsg-admin-scripts',
            BPCSG_PLUGIN_URL . 'assets/js/admin-scripts.js',
            array('jquery'),
            BPCSG_VERSION,
            true
        );

        // Localize script
        wp_localize_script('bpcsg-admin-scripts', 'bpcsgAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bpcsg_ajax_nonce'),
            'strings' => array(
                'confirmDelete' => __('Are you sure you want to delete this log entry?', 'bookingpress-custom-sms-gateway'),
                'confirmResend' => __('Are you sure you want to resend this SMS?', 'bookingpress-custom-sms-gateway')
            )
        ));
    }

    /**
     * Handle admin actions
     */
    public function handle_actions() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $action = isset($_REQUEST['action']) ? sanitize_text_field($_REQUEST['action']) : '';
        $tab = isset($_REQUEST['tab']) ? sanitize_text_field($_REQUEST['tab']) : 'dashboard';

        if (empty($action) || !isset($this->controllers[$tab])) {
            return;
        }

        // Verify nonce
        if (!isset($_REQUEST['_wpnonce']) || !wp_verify_nonce($_REQUEST['_wpnonce'], 'bpcsg_action')) {
            return;
        }

        // Delegate to controller
        if (method_exists($this->controllers[$tab], 'handle_action')) {
            $this->controllers[$tab]->handle_action($action);
        }
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'dashboard';

        require_once BPCSG_PLUGIN_DIR . 'core/views/admin-layout.php';
    }

    /**
     * Get controller
     *
     * @param string $name Controller name
     * @return object|null
     */
    public function get_controller($name) {
        return isset($this->controllers[$name]) ? $this->controllers[$name] : null;
    }

    /**
     * Handle tab loading via AJAX
     */
    public function handle_tab_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'bookingpress-custom-sms-gateway')));
        }

        $tab = isset($_POST['tab']) ? sanitize_text_field($_POST['tab']) : 'dashboard';

        if (!isset($this->controllers[$tab])) {
            wp_send_json_error(array('message' => __('Invalid tab', 'bookingpress-custom-sms-gateway')));
        }

        // Start output buffering
        ob_start();

        // Render the tab content
        $controller = $this->controllers[$tab];
        if (method_exists($controller, 'render')) {
            $controller->render();
        }

        // Get the rendered content
        $content = ob_get_clean();

        wp_send_json_success(array(
            'content' => $content,
            'tab' => $tab
        ));
    }

    /**
     * Handle SMS Log AJAX requests
     */
    public function handle_log_ajax() {
        if (isset($this->controllers['sms-log'])) {
            $this->controllers['sms-log']->handle_ajax();
        }
    }

    /**
     * Handle Settings AJAX requests
     */
    public function handle_settings_ajax() {
        if (isset($this->controllers['settings'])) {
            $this->controllers['settings']->handle_ajax();
        }
    }

    /**
     * Handle Settings Save AJAX
     */
    public function handle_save_settings_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'bookingpress-custom-sms-gateway')));
        }

        if (isset($this->controllers['settings'])) {
            $this->controllers['settings']->handle_save_ajax();
        } else {
            wp_send_json_error(array('message' => __('Settings controller not found', 'bookingpress-custom-sms-gateway')));
        }
    }

    /**
     * Handle Test SMS AJAX
     */
    public function handle_test_ajax() {
        if (isset($this->controllers['test'])) {
            $this->controllers['test']->handle_ajax();
        }
    }

    /**
     * Handle Test History AJAX
     */
    public function handle_test_history_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'bookingpress-custom-sms-gateway')));
        }

        if (isset($this->controllers['test'])) {
            // Get history
            $history = $this->controllers['test']->get_test_history();

            ob_start();
            if (!empty($history)) {
                include BPCSG_PLUGIN_DIR . 'core/views/partials/test-history.php';
            }
            $html = ob_get_clean();

            wp_send_json_success(array('html' => $html));
        }
    }

    /**
     * Handle SMS Log Filter AJAX
     */
    public function handle_filter_logs_ajax() {
        if (isset($this->controllers['sms-log'])) {
            $this->controllers['sms-log']->handle_filter_ajax();
        }
    }

    /**
     * Handle Dashboard AJAX requests
     */
    public function handle_dashboard_ajax() {
        if (isset($this->controllers['dashboard'])) {
            $this->controllers['dashboard']->handle_ajax();
        }
    }
}
