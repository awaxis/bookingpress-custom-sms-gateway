<?php
/**
 * AWS Gateway Class
 * Implements SMS sending via AWS End User Messaging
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
 * Class BPCSG_AWS_Gateway
 */
class BPCSG_AWS_Gateway implements BPCSG_Gateway_Interface {

    /**
     * Gateway name
     *
     * @var string
     */
    private $name = 'aws';

    /**
     * Gateway label
     *
     * @var string
     */
    private $label = 'AWS End User Messaging';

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
        return get_option("bpcsg_aws_{$name}", $default_value);
    }

    /**
     * Send SMS via AWS gateway
     *
     * @param false|array|WP_Error $preempt A preemptive return value of an HTTP request
     * @param array $args HTTP request arguments
     * @param string $url The request URL
     * @return array|WP_Error
     */
    public function send($preempt, $args, $url) {
        // Get custom SMS provider endpoint from settings
        $custom_endpoint = get_option('bpcsg_aws_subdomain', '');

        // If no custom endpoint is configured, return error
        if (empty($custom_endpoint)) {
            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log('[BookingPress Custom SMS Gateway] AWS endpoint not configured');
            }
            return new WP_Error('aws_not_configured', __('AWS gateway endpoint not configured', 'bookingpress-custom-sms-gateway'));
        }

        // Parse the original Exotel URL to extract credentials
        $parsed_url = parse_url($url);

        // Extract API key and token from user:pass format in URL
        $api_key = isset($parsed_url['user']) ? $parsed_url['user'] : '';
        $api_token = isset($parsed_url['pass']) ? $parsed_url['pass'] : '';

        // If credentials not in URL, use gateway settings
        if (empty($api_key) || empty($api_token)) {
            $api_key = BPCSG_Encryption::get_encrypted_option('bpcsg_aws_api_key', '');
            $api_token = BPCSG_Encryption::get_encrypted_option('bpcsg_aws_api_token', '');

            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log('[BookingPress Custom SMS Gateway] Using AWS credentials from gateway settings');
            }
        }

        // Extract Account SID from path (e.g., /v1/Accounts/ACCOUNT_SID/Sms/send)
        $path = isset($parsed_url['path']) ? $parsed_url['path'] : '';
        preg_match('/\/v1\/Accounts\/([^\/]+)\/Sms\/send/', $path, $matches);
        $account_sid = isset($matches[1]) ? $matches[1] : '';

        // Build the custom SMS provider URL WITHOUT credentials in URL (more secure)
        $custom_url = $this->build_custom_url($custom_endpoint, $account_sid);

        // Validate phone number
        if (isset($args['body']['To']) && (strlen($args['body']['To']) < 10 || substr($args['body']['To'], 0, 1) === "%")) {
            return array(
                "body" => json_encode(array("message" => "Invalid recipient")),
                "response" => array("code" => 502, "message" => "Bad Phone Number"),
            );
        }

        // Sanitize SMS message body (if enabled)
        if (isset($args['body']['Body']) && get_option('bpcsg_enable_sms_sanitization', true)) {
            $args['body']['Body'] = BPCSG_SMS_Utils::sanitize_sms_message($args['body']['Body']);
        }

        // Add API credentials to HTTP headers instead of URL for better security
        if (!isset($args['headers'])) {
            $args['headers'] = array();
        }

        $args['headers']['x-api-key'] = $api_key;
        $args['headers']['x-api-token'] = $api_token;
        $args['headers']['Authorization'] = 'Basic ' . base64_encode($api_key . ':' . $api_token);

        // Log the redirect for debugging (if debug mode is enabled)
        if (get_option('bpcsg_enable_debug_logging', false)) {
            error_log(sprintf(
                '[BookingPress Custom SMS Gateway] Redirecting SMS request to %s',
                $custom_url
            ));
        }

        // Prepare the body data with required fields
        if (isset($args['body'])) {
            // Add account_sid if not already present
            if (!isset($args['body']['account_sid'])) {
                $args['body']['account_sid'] = $account_sid;
            }

            // Add sender_id from gateway settings if not present in body
            if (!isset($args['body']['sender_id'])) {
                $sender_id = get_option('bpcsg_aws_sender_id', '');
                if (!empty($sender_id)) {
                    $args['body']['sender_id'] = $sender_id;

                    if (get_option('bpcsg_enable_debug_logging', false)) {
                        error_log('[BookingPress Custom SMS Gateway] Using AWS sender_id from gateway settings: ' . $sender_id);
                    }
                }
            }
        }

        // Prepare the JSON payload matching the API schema
        $api_payload = array(
            'timeout' => isset($args['timeout']) ? intval($args['timeout'] / 1000) : 5,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => $args['body']
        );

        // Encode to JSON and update the request
        $json_payload = wp_json_encode($api_payload);
        $args['body'] = $json_payload;
        $args['headers']['Content-Type'] = 'application/json';

        // Make the request to custom SMS provider with credentials in headers
        $response = wp_remote_post($custom_url, $args);

        // Log the response for debugging
        if (get_option('bpcsg_enable_debug_logging', false)) {
            error_log(sprintf(
                '[BookingPress Custom SMS Gateway] AWS response: Code %s',
                wp_remote_retrieve_response_code($response)
            ));
        }

        return $response;
    }

    /**
     * Build custom SMS provider URL without credentials
     *
     * @param string $endpoint Base endpoint
     * @param string $account_sid Account SID
     * @return string
     */
    private function build_custom_url($endpoint, $account_sid) {
        // Parse the custom endpoint
        $parsed = parse_url($endpoint);
        $scheme = isset($parsed['scheme']) ? $parsed['scheme'] : 'https';
        $host = isset($parsed['host']) ? $parsed['host'] : $endpoint;

        // Build URL WITHOUT credentials (credentials are in headers)
        return sprintf('%s://%s/v1/sms/send', $scheme, $host);
    }

    /**
     * Get settings fields for AWS gateway
     *
     * @return array
     */
    public function get_settings_fields() {
        return array(
            'bpcsg_aws_subdomain' => array(
                'label' => __('Subdomain', 'bookingpress-custom-sms-gateway'),
                'type' => 'text',
                'description' => __('AWS SMS provider subdomain (without https://)', 'bookingpress-custom-sms-gateway'),
                'placeholder' => 'api.yourprovider.com',
                'default' => ''
            ),
            'bpcsg_aws_api_key' => array(
                'label' => __('API Key', 'bookingpress-custom-sms-gateway'),
                'type' => 'text',
                'description' => __('API Key (used if not provided in BookingPress SMS settings)', 'bookingpress-custom-sms-gateway'),
                'placeholder' => 'your-api-key',
                'default' => ''
            ),
            'bpcsg_aws_api_token' => array(
                'label' => __('API Token', 'bookingpress-custom-sms-gateway'),
                'type' => 'password',
                'description' => __('API Token (used if not provided in BookingPress SMS settings)', 'bookingpress-custom-sms-gateway'),
                'default' => ''
            ),
            'bpcsg_aws_sender_id' => array(
                'label' => __('Sender ID', 'bookingpress-custom-sms-gateway'),
                'type' => 'text',
                'description' => __('Sender ID or phone number to appear as sender', 'bookingpress-custom-sms-gateway'),
                'placeholder' => 'YourCompany',
                'default' => ''
            ),
            'bpcsg_enable_sms_sanitization' => array(
                'label' => __('Enable SMS Sanitization', 'bookingpress-custom-sms-gateway'),
                'type' => 'checkbox',
                'description' => __('Remove unsupported characters for AWS End User Messaging SMS', 'bookingpress-custom-sms-gateway'),
                'default' => true
            )
        );
    }

    /**
     * Validate gateway credentials
     *
     * @return bool|WP_Error
     */
    public function validate_credentials() {
        $subdomain = get_option('bpcsg_aws_subdomain', '');

        if (empty($subdomain)) {
            return new WP_Error('missing_subdomain', __('Subdomain is required', 'bookingpress-custom-sms-gateway'));
        }

        // Validate subdomain format
        if (!filter_var('https://' . $subdomain, FILTER_VALIDATE_URL)) {
            return new WP_Error('invalid_subdomain', __('Invalid subdomain format', 'bookingpress-custom-sms-gateway'));
        }

        return true;
    }
}
