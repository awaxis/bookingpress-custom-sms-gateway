<?php
/**
 * SMS Log Controller
 * Handles SMS log display and actions
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_SMS_Log_Controller
 */
class BPCSG_SMS_Log_Controller {

    /**
     * Render SMS log page
     */
    public function render() {
        $logger = BPCSG_SMS_Logger::get_instance();

        // Get filters from request
        $filters = array(
            'gateway' => isset($_GET['filter_gateway']) ? sanitize_text_field($_GET['filter_gateway']) : '',
            'status' => isset($_GET['filter_status']) ? sanitize_text_field($_GET['filter_status']) : '',
            'search' => isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '',
            'per_page' => isset($_GET['per_page']) ? intval($_GET['per_page']) : 25,
            'page' => isset($_GET['paged']) ? intval($_GET['paged']) : 1
        );

        // Get logs
        $logs = $logger->get_logs($filters);
        $total = $logger->get_logs_count($filters);

        // Pagination
        $total_pages = ceil($total / $filters['per_page']);

        require BPCSG_PLUGIN_DIR . 'core/views/sms-log.php';
    }

    /**
     * Handle actions
     *
     * @param string $action Action name
     */
    public function handle_action($action) {
        switch ($action) {
            case 'delete':
                $this->delete_log();
                break;
            case 'resend':
                $this->resend_sms();
                break;
            case 'bulk_delete':
                $this->bulk_delete();
                break;
            case 'export':
                $this->export_logs();
                break;
        }
    }

    /**
     * Delete single log entry
     */
    private function delete_log() {
        $log_id = isset($_GET['log_id']) ? intval($_GET['log_id']) : 0;

        if (!$log_id) {
            wp_die(__('Invalid log ID', 'bookingpress-custom-sms-gateway'));
        }

        $logger = BPCSG_SMS_Logger::get_instance();
        $logger->delete_log($log_id);

        wp_redirect(add_query_arg(array(
            'page' => 'bookingpress-custom-sms-gateway',
            'tab' => 'sms-log',
            'message' => 'deleted'
        ), admin_url('options-general.php')));
        exit;
    }

    /**
     * Resend SMS
     */
    private function resend_sms() {
        $log_id = isset($_GET['log_id']) ? intval($_GET['log_id']) : 0;

        if (!$log_id) {
            wp_die(__('Invalid log ID', 'bookingpress-custom-sms-gateway'));
        }

        $logger = BPCSG_SMS_Logger::get_instance();
        $log = $logger->get_log($log_id);

        if (!$log) {
            wp_die(__('Log entry not found', 'bookingpress-custom-sms-gateway'));
        }

        // Prepare args for resending
        $args = array(
            'body' => array(
                'To' => $log->to_number,
                'From' => $log->from_number,
                'Body' => $log->message
            )
        );

        // Send via gateway manager
        $gateway_manager = BPCSG_Gateway_Manager::get_instance();
        $response = $gateway_manager->send_sms(false, $args, '');

        // Increment retry count
        $logger->increment_retry_count($log_id);

        $message = is_wp_error($response) ? 'resend_failed' : 'resent';

        wp_redirect(add_query_arg(array(
            'page' => 'bookingpress-custom-sms-gateway',
            'tab' => 'sms-log',
            'message' => $message
        ), admin_url('options-general.php')));
        exit;
    }

    /**
     * Bulk delete logs
     */
    private function bulk_delete() {
        $log_ids = isset($_POST['log_ids']) ? array_map('intval', $_POST['log_ids']) : array();

        if (empty($log_ids)) {
            wp_redirect(add_query_arg(array(
                'page' => 'bookingpress-custom-sms-gateway',
                'tab' => 'sms-log',
                'message' => 'no_selection'
            ), admin_url('options-general.php')));
            exit;
        }

        $logger = BPCSG_SMS_Logger::get_instance();

        foreach ($log_ids as $log_id) {
            $logger->delete_log($log_id);
        }

        wp_redirect(add_query_arg(array(
            'page' => 'bookingpress-custom-sms-gateway',
            'tab' => 'sms-log',
            'message' => 'bulk_deleted'
        ), admin_url('options-general.php')));
        exit;
    }

    /**
     * Export logs to CSV
     */
    private function export_logs() {
        $logger = BPCSG_SMS_Logger::get_instance();

        // Get all logs matching current filters
        $filters = array(
            'gateway' => isset($_GET['filter_gateway']) ? sanitize_text_field($_GET['filter_gateway']) : '',
            'status' => isset($_GET['filter_status']) ? sanitize_text_field($_GET['filter_status']) : '',
            'search' => isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '',
            'per_page' => 999999, // Export all
            'page' => 1
        );

        $logs = $logger->get_logs($filters);

        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=sms-logs-' . date('Y-m-d-His') . '.csv');

        // Create output stream
        $output = fopen('php://output', 'w');

        // Add BOM for Excel UTF-8 support
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // Add headers
        fputcsv($output, array(
            'ID',
            'Gateway',
            'From',
            'To',
            'Message',
            'Status',
            'Response Code',
            'Country',
            'Retry Count',
            'Sent At'
        ));

        // Add data
        foreach ($logs as $log) {
            fputcsv($output, array(
                $log->id,
                $log->gateway,
                $log->from_number,
                $log->to_number,
                $log->message,
                $log->status,
                $log->response_code,
                $log->country_code,
                $log->retry_count,
                $log->sent_at
            ));
        }

        fclose($output);
        exit;
    }

    /**
     * Handle AJAX requests
     */
    public function handle_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        $action = isset($_POST['log_action']) ? sanitize_text_field($_POST['log_action']) : '';

        switch ($action) {
            case 'view_details':
                $this->ajax_view_details();
                break;
            case 'delete':
                $this->ajax_delete();
                break;
            case 'resend':
                $this->ajax_resend();
                break;
            default:
                wp_send_json_error(array('message' => __('Invalid action', 'bookingpress-custom-sms-gateway')));
        }
    }

    /**
     * AJAX: Get log details
     */
    private function ajax_view_details() {
        $log_id = isset($_POST['log_id']) ? intval($_POST['log_id']) : 0;

        if (!$log_id) {
            wp_send_json_error(array('message' => __('Invalid log ID', 'bookingpress-custom-sms-gateway')));
        }

        $logger = BPCSG_SMS_Logger::get_instance();
        $log = $logger->get_log($log_id);

        if (!$log) {
            wp_send_json_error(array('message' => __('Log not found', 'bookingpress-custom-sms-gateway')));
        }

        wp_send_json_success(array('log' => $log));
    }

    /**
     * AJAX: Delete log
     */
    private function ajax_delete() {
        $log_id = isset($_POST['log_id']) ? intval($_POST['log_id']) : 0;

        if (!$log_id) {
            wp_send_json_error(array('message' => __('Invalid log ID', 'bookingpress-custom-sms-gateway')));
        }

        $logger = BPCSG_SMS_Logger::get_instance();
        $result = $logger->delete_log($log_id);

        if ($result) {
            wp_send_json_success(array('message' => __('Log deleted successfully', 'bookingpress-custom-sms-gateway')));
        } else {
            wp_send_json_error(array('message' => __('Failed to delete log', 'bookingpress-custom-sms-gateway')));
        }
    }

    /**
     * AJAX: Resend SMS
     */
    private function ajax_resend() {
        $log_id = isset($_POST['log_id']) ? intval($_POST['log_id']) : 0;

        if (!$log_id) {
            wp_send_json_error(array('message' => __('Invalid log ID', 'bookingpress-custom-sms-gateway')));
        }

        $logger = BPCSG_SMS_Logger::get_instance();
        $log = $logger->get_log($log_id);

        if (!$log) {
            wp_send_json_error(array('message' => __('Log not found', 'bookingpress-custom-sms-gateway')));
        }

        // Prepare args
        $args = array(
            'body' => array(
                'To' => $log->to_number,
                'From' => $log->from_number,
                'Body' => $log->message
            )
        );

        // Send
        $gateway_manager = BPCSG_Gateway_Manager::get_instance();
        $response = $gateway_manager->send_sms(false, $args, '');

        // Increment retry count
        $logger->increment_retry_count($log_id);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        } else {
            wp_send_json_success(array('message' => __('SMS resent successfully', 'bookingpress-custom-sms-gateway')));
        }
    }

    /**
     * Handle filter/search AJAX
     */
    public function handle_filter_ajax() {
        check_ajax_referer('bpcsg_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'bookingpress-custom-sms-gateway')));
        }

        // Get filters from POST
        $filters = array(
            'gateway' => isset($_POST['gateway']) ? sanitize_text_field($_POST['gateway']) : '',
            'status' => isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '',
            'search' => isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '',
            'per_page' => isset($_POST['per_page']) ? absint($_POST['per_page']) : 25,
            'page' => isset($_POST['page']) ? absint($_POST['page']) : 1
        );

        // Get logs
        $logger = BPCSG_SMS_Logger::get_instance();
        $logs = $logger->get_logs($filters);
        $total = $logger->get_logs_count($filters);
        $total_pages = ceil($total / $filters['per_page']);

        // Render table
        ob_start();
        include BPCSG_PLUGIN_DIR . 'core/views/partials/log-table.php';
        $table = ob_get_clean();

        // Render pagination
        ob_start();
        $current_page = $filters['page'];
        include BPCSG_PLUGIN_DIR . 'core/views/partials/pagination.php';
        $pagination = ob_get_clean();

        wp_send_json_success(array(
            'table' => $table,
            'pagination' => $pagination,
            'total' => $total,
            'total_pages' => $total_pages
        ));
    }
}
