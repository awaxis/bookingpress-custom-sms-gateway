<?php
/**
 * SMS Log Table Partial
 * Used for AJAX updates of log table
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Variables $logs is passed from controller
?>

<?php if (!empty($logs)) : ?>
    <form method="post" id="bpcsg-bulk-form">
        <?php wp_nonce_field('bpcsg_action'); ?>
        <input type="hidden" name="action" value="bulk_delete" />

        <table class="wp-list-table widefat fixed striped bpcsg-log-table">
            <thead>
                <tr>
                    <th class="check-column"><input type="checkbox" id="bpcsg-select-all" /></th>
                    <th><?php esc_html_e('Date/Time', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Gateway', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('To', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Message', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Status', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Actions', 'bookingpress-custom-sms-gateway'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log) : ?>
                    <tr>
                        <th class="check-column">
                            <input type="checkbox" name="log_ids[]" value="<?php echo esc_attr($log->id); ?>" />
                        </th>
                        <td>
                            <strong><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($log->sent_at))); ?></strong><br>
                            <span class="bpcsg-log-time"><?php echo esc_html(date_i18n(get_option('time_format'), strtotime($log->sent_at))); ?></span>
                        </td>
                        <td>
                            <span class="bpcsg-gateway-badge bpcsg-gateway-<?php echo esc_attr($log->gateway); ?>">
                                <?php echo esc_html(ucfirst($log->gateway)); ?>
                            </span>
                        </td>
                        <td>
                            <code><?php echo esc_html($log->to_number); ?></code>
                            <?php if ($log->country_code) : ?>
                                <br><span class="bpcsg-country-code"><?php echo esc_html($log->country_code); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="bpcsg-log-message">
                            <?php
                            $message_preview = mb_strlen($log->message) > 60 ? mb_substr($log->message, 0, 60) . '...' : $log->message;
                            echo esc_html($message_preview);
                            ?>
                        </td>
                        <td>
                            <?php
                            $status_icons = array(
                                'sent' => '✓',
                                'failed' => '✗',
                                'pending' => '⏳'
                            );
                            $status_classes = array(
                                'sent' => 'success',
                                'failed' => 'error',
                                'pending' => 'warning'
                            );
                            $icon = isset($status_icons[$log->status]) ? $status_icons[$log->status] : '?';
                            $class = isset($status_classes[$log->status]) ? $status_classes[$log->status] : 'default';
                            ?>
                            <span class="bpcsg-status bpcsg-status-<?php echo esc_attr($class); ?>">
                                <?php echo esc_html($icon . ' ' . ucfirst($log->status)); ?>
                            </span>
                            <?php if ($log->retry_count > 0) : ?>
                                <br><span class="bpcsg-retry-count"><?php printf(esc_html__('Retries: %d', 'bookingpress-custom-sms-gateway'), $log->retry_count); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="bpcsg-log-actions">
                            <button type="button" class="button button-small bpcsg-view-details" data-log-id="<?php echo esc_attr($log->id); ?>">
                                <?php esc_html_e('View', 'bookingpress-custom-sms-gateway'); ?>
                            </button>
                            <button type="button" class="button button-small bpcsg-resend-sms" data-log-id="<?php echo esc_attr($log->id); ?>">
                                <?php esc_html_e('Resend', 'bookingpress-custom-sms-gateway'); ?>
                            </button>
                            <button type="button" class="button button-small button-link-delete bpcsg-delete-log" data-log-id="<?php echo esc_attr($log->id); ?>">
                                <?php esc_html_e('Delete', 'bookingpress-custom-sms-gateway'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th class="check-column"><input type="checkbox" /></th>
                    <th><?php esc_html_e('Date/Time', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Gateway', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('To', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Message', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Status', 'bookingpress-custom-sms-gateway'); ?></th>
                    <th><?php esc_html_e('Actions', 'bookingpress-custom-sms-gateway'); ?></th>
                </tr>
            </tfoot>
        </table>

        <!-- Bulk Actions -->
        <div class="tablenav bottom">
            <div class="alignleft actions bulkactions">
                <button type="submit" class="button" onclick="return confirm('<?php echo esc_js(__('Are you sure you want to delete selected log entries?', 'bookingpress-custom-sms-gateway')); ?>');">
                    <?php esc_html_e('Delete Selected', 'bookingpress-custom-sms-gateway'); ?>
                </button>
            </div>
        </div>
    </form>
<?php else : ?>
    <p class="bpcsg-no-results"><?php esc_html_e('No log entries found.', 'bookingpress-custom-sms-gateway'); ?></p>
<?php endif; ?>
