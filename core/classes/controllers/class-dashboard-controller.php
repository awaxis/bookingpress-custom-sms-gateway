<?php
/**
 * Dashboard Controller
 * Handles dashboard display and statistics
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_Dashboard_Controller
 */
class BPCSG_Dashboard_Controller {

    /**
     * Render dashboard
     */
    public function render() {
        $logger = BPCSG_SMS_Logger::get_instance();

        // Get stats with cache
        $cache_key = 'bpcsg_dashboard_stats_30';
        $stats = get_transient($cache_key);

        if (false === $stats) {
            $stats = $logger->get_dashboard_stats(30);
            set_transient($cache_key, $stats, 15 * MINUTE_IN_SECONDS);
        }

        // Get daily stats for chart
        $cache_key_daily = 'bpcsg_daily_stats_30';
        $daily_stats = get_transient($cache_key_daily);

        if (false === $daily_stats) {
            $daily_stats = $logger->get_daily_stats(30);
            set_transient($cache_key_daily, $daily_stats, 15 * MINUTE_IN_SECONDS);
        }

        // Get heatmap data
        $heatmap_filter = isset($_GET['heatmap_filter']) ? sanitize_text_field($_GET['heatmap_filter']) : '30';
        $heatmap_days = $heatmap_filter === 'all' ? 365 : intval($heatmap_filter);

        $cache_key_heatmap = 'bpcsg_heatmap_data_' . $heatmap_days;
        $heatmap_data = get_transient($cache_key_heatmap);

        if (false === $heatmap_data) {
            $heatmap_data = $logger->get_heatmap_data($heatmap_days);
            set_transient($cache_key_heatmap, $heatmap_data, HOUR_IN_SECONDS);
        }

        // Get active gateway
        $gateway_manager = BPCSG_Gateway_Manager::get_instance();
        $active_gateway = $gateway_manager->get_active_gateway();
        $gateway_name = $active_gateway ? $active_gateway->get_label() : __('None', 'bookingpress-custom-sms-gateway');

        // Process heatmap data into 2D array
        $heatmap_matrix = $this->build_heatmap_matrix($heatmap_data);

        require BPCSG_PLUGIN_DIR . 'core/views/dashboard.php';
    }

    public function render_admin_dashboard_widget() {
        require BPCSG_PLUGIN_DIR . 'core/views/dashboard-widget.php';
    }

    /**
     * Build heatmap matrix from database results
     *
     * @param array $data Raw database results
     * @return array 2D array [day][hour] = count
     */
    private function build_heatmap_matrix($data) {
        // Initialize 7 days x 24 hours matrix
        $matrix = array_fill(0, 7, array_fill(0, 24, 0));

        foreach ($data as $row) {
            //$day = intval($row->day_of_week) - 1; // MySQL DAYOFWEEK returns 1-7 (Sunday=1)
            $day = intval($row->day_of_week); // MySQL WEEKDAY returns 0-6 (Monday=0)
            $hour = intval($row->hour);
            $count = intval($row->count);

            if ($day >= 0 && $day < 7 && $hour >= 0 && $hour < 24) {
                $matrix[$day][$hour] = $count;
            }
        }

        return $matrix;
    }

    /**
     * Get max value for heatmap scale
     *
     * @param array $matrix Heatmap matrix
     * @return int
     */
    private function get_heatmap_max($matrix) {
        $max = 0;
        foreach ($matrix as $row) {
            $row_max = max($row);
            if ($row_max > $max) {
                $max = $row_max;
            }
        }
        return $max;
    }

    /**
     * Handle AJAX requests for dashboard data refresh
     */
    public function handle_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        $action = isset($_POST['dashboard_action']) ? sanitize_text_field($_POST['dashboard_action']) : '';

        switch ($action) {
            case 'refresh_stats':
                $this->ajax_refresh_stats();
                break;
            case 'refresh_heatmap':
                $this->ajax_refresh_heatmap();
                break;
            case 'get_admin_dashboard_widget_content':
                $this->ajax_get_admin_dashboard_widget_content();
                break;
            default:
                wp_send_json_error(array('message' => __('Invalid action', 'bookingpress-custom-sms-gateway')));
        }
    }

    /**
     * AJAX: Refresh dashboard statistics
     */
    private function ajax_refresh_stats() {
        $logger = BPCSG_SMS_Logger::get_instance();

        // Clear cache
        delete_transient('bpcsg_dashboard_stats_30');
        delete_transient('bpcsg_daily_stats_30');

        $stats = $logger->get_dashboard_stats(30);
        $daily_stats = $logger->get_daily_stats(30);

        wp_send_json_success(array(
            'stats' => $stats,
            'daily_stats' => $daily_stats
        ));
    }

    /**
     * AJAX: Refresh heatmap data
     */
    private function ajax_refresh_heatmap() {
        $days = isset($_POST['days']) ? intval($_POST['days']) : 30;

        $logger = BPCSG_SMS_Logger::get_instance();

        // Clear cache
        delete_transient('bpcsg_heatmap_data_' . $days);

        $heatmap_data = $logger->get_heatmap_data($days);
        $heatmap_matrix = $this->build_heatmap_matrix($heatmap_data);

        wp_send_json_success(array(
            'heatmap' => $heatmap_matrix
        ));
    }

    private function ajax_get_admin_dashboard_widget_content() {
        $days = isset($_POST['days']) ? intval($_POST['days']) : 30;
        $logger = BPCSG_SMS_Logger::get_instance();

        // Clear cache
        delete_transient('bpcsg_admin_dashboard_widget_data_' . $days);

        wp_send_json([
            'data' => $logger->get_admin_dashboard_widget_data($days)
        ]);
    }

}
