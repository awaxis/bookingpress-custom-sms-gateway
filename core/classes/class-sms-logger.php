<?php
/**
 * SMS Logger Class
 * Handles logging of SMS transactions to database
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_SMS_Logger
 */
class BPCSG_SMS_Logger {

    /**
     * Instance of this class
     *
     * @var BPCSG_SMS_Logger
     */
    private static $instance = null;

    /**
     * Table name
     *
     * @var string
     */
    private $table_name;

    /**
     * Get singleton instance
     *
     * @return BPCSG_SMS_Logger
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
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'bpcsg_sms_log';
    }

    /**
     * Create log entry before sending SMS
     *
     * @param array $args SMS arguments
     * @param string $gateway Gateway name
     * @return int|false Log ID or false on failure
     */
    public function create_log_entry($args, $gateway) {
        global $wpdb;

        // Extract data from args
        $from_number = isset($args['body']['from']) ? $args['body']['from'] : '';
        $to_number = isset($args['body']['To']) ? $args['body']['To'] : '';
        $message = isset($args['body']['Body']) ? $args['body']['Body'] : '';

        // Detect country code
        $country_code = BPCSG_Country_Detector::get_country_from_phone_number($to_number);

        $data = array(
            'gateway' => sanitize_text_field($gateway),
            'from_number' => sanitize_text_field($from_number),
            'to_number' => sanitize_text_field($to_number),
            'message' => sanitize_textarea_field($message),
            'status' => 'pending',
            'country_code' => sanitize_text_field($country_code),
            'sent_at' => current_time('mysql'),
            'created_at' => current_time('mysql')
        );

        $result = $wpdb->insert($this->table_name, $data);

        if ($result === false) {
            if (get_option('bpcsg_enable_debug_logging', false)) {
                error_log('[BookingPress Custom SMS Gateway] Failed to create log entry: ' . $wpdb->last_error);
            }
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Update log entry after receiving response
     *
     * @param int $log_id Log entry ID
     * @param array|WP_Error $response HTTP response
     * @return bool
     */
    public function update_log_entry($log_id, $response) {
        global $wpdb;

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        // Determine status based on response code
        $status = ($response_code >= 200 && $response_code < 300) ? 'sent' : 'failed';

        $data = array(
            'status' => $status,
            'response_code' => intval($response_code),
            'response_message' => sanitize_textarea_field($response_body)
        );

        $result = $wpdb->update(
            $this->table_name,
            $data,
            array('id' => intval($log_id))
        );

        return $result !== false;
    }

    /**
     * Get log entries with filters
     *
     * @param array $filters Filter parameters
     * @return array
     */
    public function get_logs($filters = array()) {
        global $wpdb;

        $where = array('1=1');
        $params = array();

        // Filter by gateway
        if (!empty($filters['gateway'])) {
            $where[] = 'gateway = %s';
            $params[] = sanitize_text_field($filters['gateway']);
        }

        // Filter by status
        if (!empty($filters['status'])) {
            $where[] = 'status = %s';
            $params[] = sanitize_text_field($filters['status']);
        }

        // Filter by date range
        if (!empty($filters['date_from'])) {
            $where[] = 'sent_at >= %s';
            $params[] = sanitize_text_field($filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'sent_at <= %s';
            $params[] = sanitize_text_field($filters['date_to']);
        }

        // Search
        if (!empty($filters['search'])) {
            $where[] = '(to_number LIKE %s OR message LIKE %s)';
            $search_term = '%' . $wpdb->esc_like($filters['search']) . '%';
            $params[] = $search_term;
            $params[] = $search_term;
        }

        // Pagination
        $per_page = isset($filters['per_page']) ? intval($filters['per_page']) : 25;
        $page = isset($filters['page']) ? intval($filters['page']) : 1;
        $offset = ($page - 1) * $per_page;

        // Build query
        $where_clause = implode(' AND ', $where);
        $query = "SELECT * FROM {$this->table_name} WHERE {$where_clause} ORDER BY sent_at DESC LIMIT %d OFFSET %d";
        $params[] = $per_page;
        $params[] = $offset;

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        return $wpdb->get_results($query);
    }

    /**
     * Get total count of logs matching filters
     *
     * @param array $filters Filter parameters
     * @return int
     */
    public function get_logs_count($filters = array()) {
        global $wpdb;

        $where = array('1=1');
        $params = array();

        if (!empty($filters['gateway'])) {
            $where[] = 'gateway = %s';
            $params[] = sanitize_text_field($filters['gateway']);
        }

        if (!empty($filters['status'])) {
            $where[] = 'status = %s';
            $params[] = sanitize_text_field($filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'sent_at >= %s';
            $params[] = sanitize_text_field($filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'sent_at <= %s';
            $params[] = sanitize_text_field($filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $where[] = '(to_number LIKE %s OR message LIKE %s)';
            $search_term = '%' . $wpdb->esc_like($filters['search']) . '%';
            $params[] = $search_term;
            $params[] = $search_term;
        }

        $where_clause = implode(' AND ', $where);
        $query = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_clause}";

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        return intval($wpdb->get_var($query));
    }

    /**
     * Delete log entry
     *
     * @param int $log_id Log entry ID
     * @return bool
     */
    public function delete_log($log_id) {
        global $wpdb;
        return $wpdb->delete($this->table_name, array('id' => intval($log_id))) !== false;
    }

    /**
     * Get log entry by ID
     *
     * @param int $log_id Log entry ID
     * @return object|null
     */
    public function get_log($log_id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE id = %d",
            intval($log_id)
        ));
    }

    /**
     * Increment retry count
     *
     * @param int $log_id Log entry ID
     * @return bool
     */
    public function increment_retry_count($log_id) {
        global $wpdb;
        return $wpdb->query($wpdb->prepare(
            "UPDATE {$this->table_name} SET retry_count = retry_count + 1 WHERE id = %d",
            intval($log_id)
        )) !== false;
    }

    /**
     * Get dashboard statistics
     *
     * @param int $days Number of days to look back
     * @return array
     */
    public function get_dashboard_stats($days = 30) {
        global $wpdb;

        $date_from = $days == -1 ? '1970-01-01 00:00:00' :
                    ($days == 0 ? date('Y-m-d 00:00:00') :
                    date('Y-m-d H:i:s', strtotime("-{$days} days")));

        return array(
            'total_sent' => intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE sent_at >= %s",
                $date_from
            ))),
            'successful' => intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'sent' AND sent_at >= %s",
                $date_from
            ))),
            'failed' => intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'failed' AND sent_at >= %s",
                $date_from
            ))),
            'pending' => intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'pending' AND sent_at >= %s",
                $date_from
            )))
        );
    }

    /**
     * Get daily sending data for charts
     *
     * @param int $days Number of days to look back
     * @return array
     */
    public function get_daily_stats($days = 30) {
        global $wpdb;

        $date_from = date('Y-m-d', strtotime("-{$days} days"));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(sent_at) as date, COUNT(*) as count
            FROM {$this->table_name}
            WHERE sent_at >= %s
            GROUP BY DATE(sent_at)
            ORDER BY date ASC",
            $date_from
        ));
    }

    /**
     * Get heatmap data (hour by day)
     *
     * @param int $days Number of days to look back
     * @return array
     */
    public function get_heatmap_data($days = 30) {
        global $wpdb;

        $date_from = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT WEEKDAY(sent_at) as day_of_week, HOUR(sent_at) as hour, COUNT(*) as count
            FROM {$this->table_name}
            WHERE sent_at >= %s
            GROUP BY WEEKDAY(sent_at), HOUR(sent_at)",
            $date_from
        ));
    }

    /**
     * Get data for admin dashboard widget
     *
     * @param int $days Number of days to look back
     * @return array
     */
    public function get_admin_dashboard_widget_data($days = 30) {
        $stats = [];
        $currentTimeStamp = current_time('timestamp');
        $startToday = gmdate('Y-m-d 00:00:01', $currentTimeStamp);

        $dashboardStats = $this->get_dashboard_stats(0);
        $stats['today'] = array_merge(['title'  => __('Today', 'bookingpress-custom-sms-gateway')], $dashboardStats);
        
        $dashboardStats = $this->get_dashboard_stats($days);
        $stats['week'] = array_merge(['title'  => sprintf(__('Last %d days', 'bookingpress-custom-sms-gateway'), $days)], $dashboardStats);

        $dashboardStats = $this->get_dashboard_stats(-1);
        $stats['all_time'] = array_merge(['title'  => __('All', 'bookingpress-custom-sms-gateway')], $dashboardStats);

        return $stats;
    }

    /**
     * Prune old log entries based on retention policy
     *
     * @return int Number of entries deleted
     */
    public function prune_old_logs() {
        global $wpdb;

        $retention_days = get_option('bpcsg_log_retention_days', 30);
        $date_threshold = date('Y-m-d H:i:s', strtotime("-{$retention_days} days"));

        $result = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$this->table_name} WHERE sent_at < %s",
            $date_threshold
        ));

        if (get_option('bpcsg_enable_debug_logging', false) && $result > 0) {
            error_log(sprintf('[BookingPress Custom SMS Gateway] Pruned %d old log entries', $result));
        }

        return intval($result);
    }
}
