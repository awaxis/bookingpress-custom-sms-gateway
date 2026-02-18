<?php
/**
 * Gateway Interface
 * Defines the contract that all SMS gateway implementations must follow
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Interface BPCSG_Gateway_Interface
 */
interface BPCSG_Gateway_Interface {

    /**
     * Send SMS via this gateway
     *
     * @param false|array|WP_Error $preempt A preemptive return value of an HTTP request
     * @param array $args HTTP request arguments
     * @param string $url The request URL
     * @return false|array|WP_Error
     */
    public function send($preempt, $args, $url);

    /**
     * Get settings fields for this gateway
     *
     * @return array Array of settings fields
     */
    public function get_settings_fields();

    /**
     * Validate gateway credentials
     *
     * @return bool|WP_Error True if valid, WP_Error on failure
     */
    public function validate_credentials();

    /**
     * Get gateway name
     *
     * @return string
     */
    public function get_name();

    /**
     * Get gateway display label
     *
     * @return string
     */
    public function get_label();

    /**
     * Get option value for this gateway
     *
     * @param string $name Option name
     * @param mixed $default_value Default value if option not set
     * @return mixed
     */
    public function get_option($name, $default_value);
}
