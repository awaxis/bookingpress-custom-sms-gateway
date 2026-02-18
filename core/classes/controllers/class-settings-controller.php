<?php
/**
 * Settings Controller
 * Handles gateway settings management
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Ensure encryption class is available
if (!class_exists('BPCSG_Encryption')) {
    require_once BPCSG_PLUGIN_DIR . 'core/classes/class-encryption.php';
}

/**
 * Class BPCSG_Settings_Controller
 */
class BPCSG_Settings_Controller {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
    }

    /**
     * Render settings page
     */
    public function render() {
        $gateway_manager = BPCSG_Gateway_Manager::get_instance();
        $gateways = $gateway_manager->get_gateways();
        $active_gateway = get_option('bpcsg_sms_gateway', 'hetzner');

        // Handle form submission
        if (isset($_POST['bpcsg_save_settings']) && check_admin_referer('bpcsg_settings', 'bpcsg_settings_nonce')) {
            $this->save_settings();
            $message = 'settings_saved';
        }

        // Get current gateway fields
        $gateway_instance = $gateway_manager->get_gateway($active_gateway);
        $gateway_fields = $gateway_instance ? $gateway_instance->get_settings_fields() : array();

        require BPCSG_PLUGIN_DIR . 'core/views/settings.php';
    }

    /**
     * Register settings
     */
    public function register_settings() {
        // Gateway selection
        register_setting('bpcsg_settings_group', 'bpcsg_sms_gateway', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'hetzner'
        ));

        // AWS settings
        register_setting('bpcsg_settings_group', 'bpcsg_aws_subdomain', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_subdomain'),
            'default' => ''
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_aws_api_key', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_aws_api_token', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_aws_sender_id', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_enable_sms_sanitization', array(
            'type' => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default' => true
        ));

        // Hetzner settings
        register_setting('bpcsg_settings_group', 'bpcsg_hgw_domain', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_hgw_password', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_hgw_sender_id', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));

        // General settings
        register_setting('bpcsg_settings_group', 'bpcsg_enable_logging', array(
            'type' => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default' => true
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_enable_debug_logging', array(
            'type' => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default' => false
        ));

        register_setting('bpcsg_settings_group', 'bpcsg_log_retention_days', array(
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 14
        ));
    }

    /**
     * Save settings
     */
    private function save_settings() {
        // Gateway selection
        if (isset($_POST['bpcsg_sms_gateway'])) {
            update_option('bpcsg_sms_gateway', sanitize_text_field($_POST['bpcsg_sms_gateway']));
        }

        // AWS settings
        if (isset($_POST['bpcsg_aws_subdomain'])) {
            update_option('bpcsg_aws_subdomain', $this->sanitize_subdomain($_POST['bpcsg_aws_subdomain']));
        }

        if (isset($_POST['bpcsg_aws_api_key'])) {
            // Encrypt API key before saving
            $api_key = sanitize_text_field($_POST['bpcsg_aws_api_key']);
            if (!empty($api_key)) {
                BPCSG_Encryption::update_encrypted_option('bpcsg_aws_api_key', $api_key);
            }
        }

        if (isset($_POST['bpcsg_aws_api_token'])) {
            // Encrypt API token before saving
            $token = sanitize_text_field($_POST['bpcsg_aws_api_token']);
            if (!empty($token)) {
                BPCSG_Encryption::update_encrypted_option('bpcsg_aws_api_token', $token);
            }
        }

        if (isset($_POST['bpcsg_aws_sender_id'])) {
            update_option('bpcsg_aws_sender_id', sanitize_text_field($_POST['bpcsg_aws_sender_id']));
        }

        update_option('bpcsg_enable_sms_sanitization', isset($_POST['bpcsg_enable_sms_sanitization']) ? 1 : 0);

        // Hetzner settings
        if (isset($_POST['bpcsg_hgw_domain'])) {
            update_option('bpcsg_hgw_domain', sanitize_text_field($_POST['bpcsg_hgw_domain']));
        }

        if (isset($_POST['bpcsg_hgw_password'])) {
            // Encrypt password before saving
            $password = sanitize_text_field($_POST['bpcsg_hgw_password']);
            if (!empty($password)) {
                BPCSG_Encryption::update_encrypted_option('bpcsg_hgw_password', $password);
            }
        }

        if (isset($_POST['bpcsg_hgw_sender_id'])) {
            update_option('bpcsg_hgw_sender_id', sanitize_text_field($_POST['bpcsg_hgw_sender_id']));
        }

        // General settings
        update_option('bpcsg_enable_logging', isset($_POST['bpcsg_enable_logging']) ? 1 : 0);
        update_option('bpcsg_enable_debug_logging', isset($_POST['bpcsg_enable_debug_logging']) ? 1 : 0);

        if (isset($_POST['bpcsg_log_retention_days'])) {
            update_option('bpcsg_log_retention_days', absint($_POST['bpcsg_log_retention_days']));
        }

        // Clear caches
        delete_transient('bpcsg_dashboard_stats_30');
        delete_transient('bpcsg_daily_stats_30');

        add_settings_error(
            'bpcsg_messages',
            'bpcsg_message',
            __('Settings saved successfully', 'bookingpress-custom-sms-gateway'),
            'updated'
        );
    }

    /**
     * Sanitize subdomain
     *
     * @param string $input Input value
     * @return string
     */
    public function sanitize_subdomain($input) {
        $input = preg_replace('/^https?:\/\//', '', trim($input));
        $input = rtrim($input, '/');

        if (!empty($input) && !filter_var('https://' . $input, FILTER_VALIDATE_URL)) {
            add_settings_error(
                'bpcsg_aws_subdomain',
                'invalid_subdomain',
                __('Please enter a valid subdomain', 'bookingpress-custom-sms-gateway')
            );
            return get_option('bpcsg_aws_subdomain', '');
        }

        return $input;
    }

    /**
     * Handle AJAX test connection
     */
    public function handle_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        $gateway = isset($_POST['gateway']) ? sanitize_text_field($_POST['gateway']) : '';

        if (empty($gateway)) {
            wp_send_json_error(array('message' => __('Gateway not specified', 'bookingpress-custom-sms-gateway')));
        }

        $gateway_manager = BPCSG_Gateway_Manager::get_instance();
        $gateway_instance = $gateway_manager->get_gateway($gateway);

        if (!$gateway_instance) {
            wp_send_json_error(array('message' => __('Invalid gateway', 'bookingpress-custom-sms-gateway')));
        }

        $validation = $gateway_instance->validate_credentials();

        if (is_wp_error($validation)) {
            wp_send_json_error(array('message' => $validation->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Connection test successful', 'bookingpress-custom-sms-gateway')));
    }

    /**
     * Handle AJAX settings save
     */
    public function handle_save_ajax() {
        // Populate $_POST with form data
        parse_str($_POST['form_data'], $form_data);
        $_POST = array_merge($_POST, $form_data);
        $_POST['bpcsg_save_settings'] = true;

        // Save settings using existing method
        $this->save_settings();

        // Return success with sanitized values
        wp_send_json_success(array(
            'message' => __('Settings saved successfully', 'bookingpress-custom-sms-gateway'),
            'values' => array(
                'bpcsg_sms_gateway' => get_option('bpcsg_sms_gateway', 'hetzner'),
                'bpcsg_aws_subdomain' => get_option('bpcsg_aws_subdomain', ''),
                'bpcsg_aws_api_key' => get_option('bpcsg_aws_api_key', ''),
                'bpcsg_aws_sender_id' => get_option('bpcsg_aws_sender_id', ''),
                'bpcsg_hgw_domain' => get_option('bpcsg_hgw_domain', ''),
                'bpcsg_hgw_sender_id' => get_option('bpcsg_hgw_sender_id', ''),
                'bpcsg_log_retention_days' => get_option('bpcsg_log_retention_days', 14),
                'bpcsg_enable_logging' => get_option('bpcsg_enable_logging', true),
                'bpcsg_enable_debug_logging' => get_option('bpcsg_enable_debug_logging', false),
                'bpcsg_enable_sms_sanitization' => get_option('bpcsg_enable_sms_sanitization', true)
            )
        ));
    }
}
