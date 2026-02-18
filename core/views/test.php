<?php
/**
 * Test View
 * SMS testing interface
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Variables passed from controller: $test_result, $history
?>

<div class="bpcsg-test">
    <div class="bpcsg-test-form-section">
        <h2><?php esc_html_e('Send Test SMS', 'bookingpress-custom-sms-gateway'); ?></h2>
        <p class="description"><?php esc_html_e('Send a test SMS to verify your gateway configuration without triggering actual booking workflows.', 'bookingpress-custom-sms-gateway'); ?></p>

        <?php if ($test_result) : ?>
            <div class="notice notice-<?php echo $test_result['success'] ? 'success' : 'error'; ?> is-dismissible">
                <p><strong><?php echo esc_html($test_result['message']); ?></strong></p>
                <?php if (!empty($test_result['details'])) : ?>
                    <div class="bpcsg-test-details">
                        <p><strong><?php esc_html_e('Details:', 'bookingpress-custom-sms-gateway'); ?></strong></p>
                        <ul>
                            <?php if (isset($test_result['details']['gateway'])) : ?>
                                <li><?php printf(esc_html__('Gateway: %s', 'bookingpress-custom-sms-gateway'), esc_html($test_result['details']['gateway'])); ?></li>
                            <?php endif; ?>
                            <?php if (isset($test_result['details']['response_code'])) : ?>
                                <li><?php printf(esc_html__('Response Code: %s', 'bookingpress-custom-sms-gateway'), esc_html($test_result['details']['response_code'])); ?></li>
                            <?php endif; ?>
                            <?php if (isset($test_result['details']['response_body'])) : ?>
                                <li><?php esc_html_e('Response:', 'bookingpress-custom-sms-gateway'); ?>
                                    <pre><?php echo esc_html($test_result['details']['response_body']); ?></pre>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="bpcsg-test-form">
            <?php wp_nonce_field('bpcsg_test_sms', 'bpcsg_test_nonce'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="test-phone"><?php esc_html_e('Phone Number', 'bookingpress-custom-sms-gateway'); ?> <span class="required">*</span></label>
                    </th>
                    <td>
                        <input type="tel" id="test-phone" name="test_phone" class="regular-text" placeholder="+49 xxx xxx xxxx" required />
                        <p class="description"><?php esc_html_e('Include country code (e.g., +49 for Germany)', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="test-message"><?php esc_html_e('Message', 'bookingpress-custom-sms-gateway'); ?> <span class="required">*</span></label>
                    </th>
                    <td>
                        <textarea id="test-message" name="test_message" rows="5" class="large-text" required placeholder="<?php esc_attr_e('Enter your test message...', 'bookingpress-custom-sms-gateway'); ?>"></textarea>
                        <p class="description">
                            <span id="char-count">0</span> <?php esc_html_e('characters', 'bookingpress-custom-sms-gateway'); ?>
                            | <span id="sms-count">0</span> <?php esc_html_e('SMS', 'bookingpress-custom-sms-gateway'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="test-gateway"><?php esc_html_e('Test Gateway', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <select id="test-gateway" name="test_gateway">
                            <option value=""><?php esc_html_e('Use Active Gateway', 'bookingpress-custom-sms-gateway'); ?></option>
                            <option value="hetzner"><?php esc_html_e('Hetzner (override)', 'bookingpress-custom-sms-gateway'); ?></option>
                            <option value="aws"><?php esc_html_e('AWS (override)', 'bookingpress-custom-sms-gateway'); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e('Optionally test a specific gateway instead of the currently active one', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" name="bpcsg_test_sms" class="button button-primary button-large">
                    <?php esc_html_e('Send Test SMS', 'bookingpress-custom-sms-gateway'); ?>
                </button>
            </p>
        </form>
    </div>

    <?php if (!empty($history)) : ?>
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
    <?php endif; ?>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Character counter
    $('#test-message').on('input', function() {
        var text = $(this).val();
        var charCount = text.length;
        var smsCount = Math.ceil(charCount / 160) || 1;

        $('#char-count').text(charCount);
        $('#sms-count').text(smsCount);

        // Warning if message is too long
        if (charCount > 160) {
            $('#char-count').css('color', 'orange');
        } else {
            $('#char-count').css('color', 'inherit');
        }
    });
});
</script>
