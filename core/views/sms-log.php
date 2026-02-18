<?php
/**
 * SMS Log View
 * Displays searchable/filterable SMS log table
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Variables passed from controller: $logs, $total, $total_pages, $filters
?>

<div class="bpcsg-sms-log">
    <!-- Filters and Search -->
    <div class="bpcsg-log-toolbar">
        <form method="get" class="bpcsg-log-filters">
            <input type="hidden" name="page" value="bookingpress-custom-sms-gateway" />
            <input type="hidden" name="tab" value="sms-log" />

            <div class="bpcsg-filter-group">
                <label for="filter-gateway"><?php esc_html_e('Gateway:', 'bookingpress-custom-sms-gateway'); ?></label>
                <select name="filter_gateway" id="filter-gateway">
                    <option value=""><?php esc_html_e('All Gateways', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="hetzner" <?php selected($filters['gateway'], 'hetzner'); ?>><?php esc_html_e('Hetzner', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="aws" <?php selected($filters['gateway'], 'aws'); ?>><?php esc_html_e('AWS', 'bookingpress-custom-sms-gateway'); ?></option>
                </select>
            </div>

            <div class="bpcsg-filter-group">
                <label for="filter-status"><?php esc_html_e('Status:', 'bookingpress-custom-sms-gateway'); ?></label>
                <select name="filter_status" id="filter-status">
                    <option value=""><?php esc_html_e('All Statuses', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="sent" <?php selected($filters['status'], 'sent'); ?>><?php esc_html_e('Sent', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="failed" <?php selected($filters['status'], 'failed'); ?>><?php esc_html_e('Failed', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="pending" <?php selected($filters['status'], 'pending'); ?>><?php esc_html_e('Pending', 'bookingpress-custom-sms-gateway'); ?></option>
                </select>
            </div>

            <div class="bpcsg-filter-group">
                <label for="per-page"><?php esc_html_e('Per Page:', 'bookingpress-custom-sms-gateway'); ?></label>
                <select name="per_page" id="per-page">
                    <option value="25" <?php selected($filters['per_page'], 25); ?>>25</option>
                    <option value="50" <?php selected($filters['per_page'], 50); ?>>50</option>
                    <option value="100" <?php selected($filters['per_page'], 100); ?>>100</option>
                </select>
            </div>

            <button type="submit" class="button"><?php esc_html_e('Filter', 'bookingpress-custom-sms-gateway'); ?></button>
            <a href="<?php echo esc_url(add_query_arg(array('page' => 'bookingpress-custom-sms-gateway', 'tab' => 'sms-log'), admin_url('options-general.php'))); ?>" class="button"><?php esc_html_e('Reset', 'bookingpress-custom-sms-gateway'); ?></a>
        </form>

        <form method="get" class="bpcsg-log-search">
            <input type="hidden" name="page" value="bookingpress-custom-sms-gateway" />
            <input type="hidden" name="tab" value="sms-log" />
            <input type="search" name="s" value="<?php echo esc_attr($filters['search']); ?>" placeholder="<?php esc_attr_e('Search phone or message...', 'bookingpress-custom-sms-gateway'); ?>" />
            <button type="submit" class="button"><?php esc_html_e('Search', 'bookingpress-custom-sms-gateway'); ?></button>
        </form>

        <div class="bpcsg-log-actions">
            <a href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('page' => 'bookingpress-custom-sms-gateway', 'tab' => 'sms-log', 'action' => 'export'), admin_url('options-general.php')), 'bpcsg_action')); ?>" class="button button-secondary">
                <?php esc_html_e('Export CSV', 'bookingpress-custom-sms-gateway'); ?>
            </a>
        </div>
    </div>

    <!-- Results count -->
    <div class="bpcsg-log-info">
        <?php printf(esc_html__('Showing %d results', 'bookingpress-custom-sms-gateway'), $total); ?>
    </div>

    <!-- SMS Log Table Wrapper for AJAX -->
    <div class="bpcsg-log-table-wrapper">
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
        <div class="bpcsg-no-results">
            <p><?php esc_html_e('No SMS logs found.', 'bookingpress-custom-sms-gateway'); ?></p>
        </div>
    <?php endif; ?>
    </div> <!-- .bpcsg-log-table-wrapper -->

    <!-- Pagination Wrapper for AJAX -->
    <div class="bpcsg-pagination-wrapper">
        <?php if (!empty($logs) && $total_pages > 1) : ?>
            <div class="tablenav">
                <div class="tablenav-pages">
                    <?php
                    $page_links = paginate_links(array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => __('&laquo;'),
                        'next_text' => __('&raquo;'),
                        'total' => $total_pages,
                        'current' => $filters['page']
                    ));

                    if ($page_links) {
                        echo '<span class="pagination-links">' . $page_links . '</span>';
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Log Details Modal -->
<div id="bpcsg-log-modal" class="bpcsg-modal" style="display:none;">
    <div class="bpcsg-modal-content">
        <span class="bpcsg-modal-close">&times;</span>
        <h2><?php esc_html_e('SMS Log Details', 'bookingpress-custom-sms-gateway'); ?></h2>
        <div id="bpcsg-log-details"></div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Select all checkbox
    $('#bpcsg-select-all').on('change', function() {
        $('input[name="log_ids[]"]').prop('checked', $(this).prop('checked'));
    });

    // View details
    $('.bpcsg-view-details').on('click', function() {
        var logId = $(this).data('log-id');
        $.post(ajaxurl, {
            action: 'bpcsg_log_action',
            log_action: 'view_details',
            log_id: logId,
            nonce: bpcsgAdmin.nonce
        }, function(response) {
            if (response.success) {
                var log = response.data.log;
                var html = '<table class="bpcsg-details-table">';
                html += '<tr><th>ID:</th><td>' + log.id + '</td></tr>';
                html += '<tr><th>Gateway:</th><td>' + log.gateway + '</td></tr>';
                html += '<tr><th>From:</th><td>' + log.from_number + '</td></tr>';
                html += '<tr><th>To:</th><td>' + log.to_number + '</td></tr>';
                html += '<tr><th>Country:</th><td>' + (log.country_code || 'N/A') + '</td></tr>';
                html += '<tr><th>Message:</th><td>' + log.message + '</td></tr>';
                html += '<tr><th>Status:</th><td>' + log.status + '</td></tr>';
                html += '<tr><th>Response Code:</th><td>' + (log.response_code || 'N/A') + '</td></tr>';
                html += '<tr><th>Response:</th><td><pre>' + (log.response_message || 'N/A') + '</pre></td></tr>';
                html += '<tr><th>Retry Count:</th><td>' + log.retry_count + '</td></tr>';
                html += '<tr><th>Sent At:</th><td>' + log.sent_at + '</td></tr>';
                html += '</table>';
                $('#bpcsg-log-details').html(html);
                $('#bpcsg-log-modal').fadeIn();
            }
        });
    });

    // Close modal
    $('.bpcsg-modal-close').on('click', function() {
        $('#bpcsg-log-modal').fadeOut();
    });

    // Resend SMS
    $('.bpcsg-resend-sms').on('click', function() {
        if (!confirm(bpcsgAdmin.strings.confirmResend)) return;
        var button = $(this);
        button.prop('disabled', true);
        $.post(ajaxurl, {
            action: 'bpcsg_log_action',
            log_action: 'resend',
            log_id: button.data('log-id'),
            nonce: bpcsgAdmin.nonce
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message);
                button.prop('disabled', false);
            }
        });
    });

    // Delete log
    $('.bpcsg-delete-log').on('click', function() {
        if (!confirm(bpcsgAdmin.strings.confirmDelete)) return;
        var button = $(this);
        $.post(ajaxurl, {
            action: 'bpcsg_log_action',
            log_action: 'delete',
            log_id: button.data('log-id'),
            nonce: bpcsgAdmin.nonce
        }, function(response) {
            if (response.success) {
                button.closest('tr').fadeOut(function() {
                    $(this).remove();
                });
            } else {
                alert(response.data.message);
            }
        });
    });
});
</script>
