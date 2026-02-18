<?php
/**
 * Hetzner Gateway Class
 * Implements SMS sending via Hetzner SMS Gateway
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

// Ensure SMS utils class is available
if (!class_exists('BPCSG_SMS_Utils')) {
    require_once BPCSG_PLUGIN_DIR . 'core/classes/class-sms-utils.php';
}

/**
 * Class BPCSG_Hetzner_Gateway
 */
class BPCSG_Hetzner_Gateway implements BPCSG_Gateway_Interface {

    /**
     * Gateway name
     *
     * @var string
     */
    private $name = 'hetzner';

    /**
     * Gateway label
     *
     * @var string
     */
    private $label = 'Hetzner SMS Gateway';

    /**
     * Get gateway name
     *
     * @return string
     */
    public function get_name() {
        return $this->name;
    }

    /**
     * Get gateway label
     *
     * @return string
     */
    public function get_label() {
        return $this->label;
    }

    /**
     * Get option value for this gateway
     *
     * @param string $name Option name
     * @param mixed $default_value Default value if option not set
     * @return mixed
     */
    public function get_option($name, $default_value) {
        return get_option("bpcsg_hgw_{$name}", $default_value);
    }

    /**
     * Send SMS via Hetzner gateway
     *
     * @param false|array|WP_Error $preempt A preemptive return value of an HTTP request
     * @param array $args HTTP request arguments
     * @param string $url The request URL
     * @return array|WP_Error
     */
    public function send($preempt, $args, $url) {
        // Get Hetzner configuration
        $domain = get_option('bpcsg_hgw_domain', '');
        $password = BPCSG_Encryption::get_encrypted_option('bpcsg_hgw_password', '');
        $sender_id = get_option('bpcsg_hgw_sender_id', '');

        if (empty($domain) || empty($password)) {
            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log('[BookingPress Custom SMS Gateway] Hetzner credentials not configured');
            }
            return new WP_Error('hetzner_not_configured', __('Hetzner gateway credentials not configured', 'bookingpress-custom-sms-gateway'));
        }

        // Extract SMS parameters
        $to_full = isset($args['body']['To']) ? $args['body']['To'] : '';
        $message = BPCSG_SMS_Utils::sanitize_sms_message(isset($args['body']['Body']) ? $args['body']['Body'] : '');

        // Use configured sender_id or fallback to the one from args
        if (empty($sender_id) && isset($args['body']['From'])) {
            $sender_id = $args['body']['From'];
        }

        // Extract calling code (e.g., +49) and phone number without country code
        $calling_code = BPCSG_Country_Detector::extract_calling_code($to_full);
        $to = BPCSG_Country_Detector::extract_phone_without_country_code($to_full);

        // Also get ISO country code for logging
        $country_code = BPCSG_Country_Detector::get_country_from_phone_number($to_full);

        // Debug logging
        if (get_option('bpcsg_enable_debug_logging', false)) {
            error_log(sprintf(
                '[BookingPress Custom SMS Gateway] Sending via Hetzner to %s (Calling Code: %s, Country: %s)',
                $to,
                $calling_code,
                $country_code
            ));
        }

        // Check if sms.php is available
        if (!class_exists('SMS')) {
            // Try to require it from common locations
            $possible_paths = array(
                'sms.php',
                '/usr/local/lib/php' . '/sms.php',
                __DIR__ . '/sms.php',
                ABSPATH . 'sms.php',
            );

            $found = false;
            foreach ($possible_paths as $path) {
                if (file_exists($path)) {
                    require_once $path;
                    $found = true;
                    break;
                }
            }

            if (!$found || !class_exists('SMS')) {
                if (get_option('bpcsg_enable_debug_logging', false)) {
                    error_log('[BookingPress Custom SMS Gateway] SMS class not found. sms.php must be available in the environment.');
                }
                return new WP_Error('sms_class_missing', __('SMS class not available', 'bookingpress-custom-sms-gateway'));
            }
        }

        try {
            // Initialize SMS class with Hetzner endpoint
            $sms = new SMS('https://konsoleh.your-server.de/');

            // Send SMS with calling code (e.g., +49) and phone number without country code
            $result = $sms->send($domain, $password, $calling_code, $to, $message, $sender_id);

            // Parse result - result[0] = 0 (error) or 1 (success), result[1] = message
            $is_success = isset($result[0]) ? intval($result[0]) : 0;
            $response_message = isset($result[1]) ? $result[1] : 'Unknown response';

            // Convert Hetzner status to HTTP status code
            $status_code = ($is_success === 1) ? 200 : 500;
            $status = ($is_success === 1) ? 'sent' : 'failed';

            // Log response
            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log(sprintf(
                    '[BookingPress Custom SMS Gateway] Hetzner response: Status %s (%s), Message: %s',
                    $is_success,
                    $status,
                    substr($response_message, 0, 100)
                ));
            }

            // Build WordPress HTTP response format
            return array(
                'response' => array(
                    'code' => $status_code,
                    'message' => $is_success === 1 ? 'OK' : 'Error'
                ),
                'body' => json_encode(array(
                    'status' => $status,
                    'message' => nl2br($response_message)
                ))
            );

        } catch (Exception $e) {
            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log('[BookingPress Custom SMS Gateway] Hetzner exception: ' . $e->getMessage());
            }

            return array(
                'response' => array(
                    'code' => 500,
                    'message' => 'Internal Server Error'
                ),
                'body' => json_encode(array(
                    'status' => 'failed',
                    'error' => $e->getMessage()
                ))
            );
        }
    }

    /**
     * Get settings fields for Hetzner gateway
     *
     * @return array
     */
    public function get_settings_fields() {
        return array(
            'bpcsg_hgw_domain' => array(
                'label' => __('Domain', 'bookingpress-custom-sms-gateway'),
                'type' => 'text',
                'description' => __('Hetzner SMS Gateway domain (e.g., konsoleh.example.de)', 'bookingpress-custom-sms-gateway'),
                'placeholder' => 'konsoleh.example.de',
                'default' => ''
            ),
            'bpcsg_hgw_password' => array(
                'label' => __('Password', 'bookingpress-custom-sms-gateway'),
                'type' => 'password',
                'description' => __('Hetzner SMS Gateway password', 'bookingpress-custom-sms-gateway'),
                'default' => ''
            ),
            'bpcsg_hgw_sender_id' => array(
                'label' => __('Sender ID', 'bookingpress-custom-sms-gateway'),
                'type' => 'text',
                'description' => __('Sender ID or phone number to appear as sender', 'bookingpress-custom-sms-gateway'),
                'placeholder' => 'YourCompany',
                'default' => ''
            )
        );
    }

    /**
     * Validate gateway credentials
     *
     * @return bool|WP_Error
     */
    public function validate_credentials() {
        $domain = get_option('bpcsg_hgw_domain', '');
        $password = BPCSG_Encryption::get_encrypted_option('bpcsg_hgw_password', '');

        if (empty($domain)) {
            return new WP_Error('missing_domain', __('Domain is required', 'bookingpress-custom-sms-gateway'));
        }

        if (empty($password)) {
            return new WP_Error('missing_password', __('Password is required', 'bookingpress-custom-sms-gateway'));
        }

        // Validate domain format
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9-\.]+[a-zA-Z0-9]$/', $domain)) {
            return new WP_Error('invalid_domain', __('Invalid domain format', 'bookingpress-custom-sms-gateway'));
        }

        return true;
    }
}
