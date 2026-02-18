<?php
/**
 * Gateway Manager Class
 * Manages SMS gateway registration and routing
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_Gateway_Manager
 */
class BPCSG_Gateway_Manager {

    /**
     * Registered gateways
     *
     * @var array
     */
    private $gateways = array();

    /**
     * Instance of this class
     *
     * @var BPCSG_Gateway_Manager
     */
    private static $instance = null;

    /**
     * Get singleton instance
     *
     * @return BPCSG_Gateway_Manager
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
        $this->load_gateways();
    }

    /**
     * Load gateway classes
     */
    private function load_gateways() {
        require_once BPCSG_PLUGIN_DIR . 'core/classes/interface-gateway.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-aws-gateway.php';
        require_once BPCSG_PLUGIN_DIR . 'core/classes/class-hetzner-gateway.php';

        // Register gateways
        $this->register_gateway('aws', new BPCSG_AWS_Gateway());
        $this->register_gateway('hetzner', new BPCSG_Hetzner_Gateway());
    }

    /**
     * Register a gateway
     *
     * @param string $name Gateway identifier
     * @param BPCSG_Gateway_Interface $gateway Gateway instance
     */
    public function register_gateway($name, BPCSG_Gateway_Interface $gateway) {
        $this->gateways[$name] = $gateway;
    }

    /**
     * Get all registered gateways
     *
     * @return array
     */
    public function get_gateways() {
        return $this->gateways;
    }

    /**
     * Get a specific gateway
     *
     * @param string $name Gateway identifier
     * @return BPCSG_Gateway_Interface|null
     */
    public function get_gateway($name) {
        return isset($this->gateways[$name]) ? $this->gateways[$name] : null;
    }

    /**
     * Get active gateway
     *
     * @return BPCSG_Gateway_Interface|null
     */
    public function get_active_gateway() {
        $active_gateway_name = get_option('bpcsg_sms_gateway', 'hetzner');
        return $this->get_gateway($active_gateway_name);
    }

    /**
     * Get option from active gateway
     * @param string $name Option name
     * @param mixed $default_value Default value if option not set
     * 
     * @return mixed
    */
    public function get_option($name, $default_value) {
        $gateway = $this->get_active_gateway();
        return $gateway ? $gateway->get_option($name, $default_value) : $default_value;
    }

    /**
     * Send SMS via active gateway
     *
     * @param false|array|WP_Error $preempt A preemptive return value of an HTTP request
     * @param array $args HTTP request arguments
     * @param string $url The request URL
     * @return false|array|WP_Error
     */
    public function send_sms($preempt, $args, $url) {
        $gateway = $this->get_active_gateway();

        if (null === $gateway) {
            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log('[BookingPress Custom SMS Gateway] No active gateway configured');
            }
            return $preempt;
        }

        // Log the attempt if logging is enabled
        if (get_option('bpcsg_enable_logging', true)) {
            $logger = BPCSG_SMS_Logger::get_instance();
            $log_id = $logger->create_log_entry($args, $gateway->get_name());
        }

        try {
            // Send via gateway
            $response = $gateway->send($preempt, $args, $url);

            // Update log with response
            if (isset($log_id) && $log_id) {
                $logger->update_log_entry($log_id, $response);
            }

            return $response;

        } catch (Exception $e) {
            // Log error
            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log('[BookingPress Custom SMS Gateway] Exception: ' . $e->getMessage());
            }

            // Update log with error
            if (isset($log_id) && $log_id) {
                $logger->update_log_entry($log_id, array(
                    'response' => array('code' => 500, 'message' => 'Exception'),
                    'body' => json_encode(array('error' => $e->getMessage()))
                ));
            }

            return new WP_Error('sms_send_error', $e->getMessage());
        }
    }
}
