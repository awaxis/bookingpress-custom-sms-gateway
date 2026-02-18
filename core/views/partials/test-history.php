<?php
/**
 * Test History Partial
 * Used for AJAX updates of test history
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Variable $history is passed from controller
?>

<div class="bpcsg-test-history">
    <h2><?php esc_html_e('Test History', 'bookingpress-custom-sms-gateway'); ?></h2>
    <p class="description"><?php esc_html_e('Last 10 test SMS sent', 'bookingpress-custom-sms-gateway'); ?></p>

    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php esc_html_e('Date/Time', 'bookingpress-custom-sms-gateway'); ?></th>
                <th><?php esc_html_e('Phone', 'bookingpress-custom-sms-gateway'); ?></th>
                <th><?php esc_html_e('Message', 'bookingpress-custom-sms-gateway'); ?></th>
                <th><?php esc_html_e('Gateway', 'bookingpress-custom-sms-gateway'); ?></th>
                <th><?php esc_html_e('Status', 'bookingpress-custom-sms-gateway'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $item) : ?>
                <tr>
                    <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item['timestamp']))); ?></td>
                    <td><code><?php echo esc_html($item['phone']); ?></code></td>
                    <td><?php echo esc_html($item['message']); ?></td>
                    <td>
                        <span class="bpcsg-gateway-badge bpcsg-gateway-<?php echo esc_attr($item['gateway']); ?>">
                            <?php echo esc_html(ucfirst($item['gateway'])); ?>
                        </span>
                    </td>
                    <td>
                        <span class="bpcsg-status bpcsg-status-<?php echo $item['success'] ? 'success' : 'error'; ?>">
                            <?php echo $item['success'] ? '✓ ' . esc_html__('Sent', 'bookingpress-custom-sms-gateway') : '✗ ' . esc_html__('Failed', 'bookingpress-custom-sms-gateway'); ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
