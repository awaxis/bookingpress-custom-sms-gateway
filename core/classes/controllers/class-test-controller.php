<?php
/**
 * Test Controller
 * Handles SMS testing functionality
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_Test_Controller
 */
class BPCSG_Test_Controller {

    /**
     * Render test page
     */
    public function render() {
        $test_result = null;

        // Check if form was submitted
        if (isset($_POST['bpcsg_test_sms']) && check_admin_referer('bpcsg_test_sms', 'bpcsg_test_nonce')) {
            $test_result = $this->send_test_sms();
        }

        // Get test history
        $history = $this->get_test_history();

        require BPCSG_PLUGIN_DIR . 'core/views/test.php';
    }

    /**
     * Send test SMS
     *
     * @return array Test result
     */
    private function send_test_sms() {
        $phone = isset($_POST['test_phone']) ? sanitize_text_field($_POST['test_phone']) : '';
        $message = isset($_POST['test_message']) ? sanitize_textarea_field($_POST['test_message']) : '';
        $gateway_override = isset($_POST['test_gateway']) ? sanitize_text_field($_POST['test_gateway']) : '';

        // Validate inputs
        if (empty($phone)) {
            return array(
                'success' => false,
                'message' => __('Phone number is required', 'bookingpress-custom-sms-gateway')
            );
        }

        if (empty($message)) {
            return array(
                'success' => false,
                'message' => __('Message is required', 'bookingpress-custom-sms-gateway')
            );
        }

        // Validate phone format
        if (!preg_match('/^\+?[0-9\s\-\(\)]+$/', $phone)) {
            return array(
                'success' => false,
                'message' => __('Invalid phone number format', 'bookingpress-custom-sms-gateway')
            );
        }

        // Send via gateway
        $gateway_manager = BPCSG_Gateway_Manager::get_instance();

        // Override gateway if specified
        if (!empty($gateway_override)) {
            $original_gateway = get_option('bpcsg_sms_gateway');
            update_option('bpcsg_sms_gateway', $gateway_override);
        }

        // Prepare args
        $args = array(
            'body' => array(
                'To' => $phone,
                'from' => $gateway_manager->get_option('sender_id', 'Test'),
                'Body' => $message,
                'EncodingType' => 'unicode',
            )
        );

        $response = $gateway_manager->send_sms(false, $args, 'https://api.exotel.com/v1/Accounts/test/Sms/send');

        // Restore original gateway
        if (!empty($gateway_override) && isset($original_gateway)) {
            update_option('bpcsg_sms_gateway', $original_gateway);
        }

        // Parse response
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
                'details' => array()
            );
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        $success = ($response_code >= 200 && $response_code < 300);

        // Save to test history
        $this->save_test_history($phone, $message, $gateway_override, $success, $response_code);

        return array(
            'success' => $success,
            'message' => $success ? __('Test SMS sent successfully', 'bookingpress-custom-sms-gateway') : __('Failed to send test SMS', 'bookingpress-custom-sms-gateway'),
            'details' => array(
                'response_code' => $response_code,
                'response_body' => $response_body,
                'gateway' => !empty($gateway_override) ? $gateway_override : get_option('bpcsg_sms_gateway', 'hetzner')
            )
        );
    }

    /**
     * Get test history from transient
     *
     * @return array
     */
    public function get_test_history() {
        $history = get_transient('bpcsg_test_history');
        return $history ? $history : array();
    }

    /**
     * Save test to history
     *
     * @param string $phone Phone number
     * @param string $message Message
     * @param string $gateway Gateway used
     * @param bool $success Success status
     * @param int $response_code Response code
     */
    private function save_test_history($phone, $message, $gateway, $success, $response_code) {
        $history = $this->get_test_history();

        // Add new entry
        array_unshift($history, array(
            'phone' => $phone,
            'message' => substr($message, 0, 50) . (strlen($message) > 50 ? '...' : ''),
            'gateway' => !empty($gateway) ? $gateway : get_option('bpcsg_sms_gateway', 'hetzner'),
            'success' => $success,
            'response_code' => $response_code,
            'timestamp' => current_time('mysql')
        ));

        // Keep only last 10
        $history = array_slice($history, 0, 10);

        // Save
        set_transient('bpcsg_test_history', $history, WEEK_IN_SECONDS);
    }

    /**
     * Handle AJAX test
     */
    public function handle_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';
        $gateway = isset($_POST['gateway']) ? sanitize_text_field($_POST['gateway']) : '';

        $_POST['test_phone'] = $phone;
        $_POST['test_message'] = $message;
        $_POST['test_gateway'] = $gateway;

        $result = $this->send_test_sms();

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
}
