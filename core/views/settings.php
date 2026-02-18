<?php
/**
 * Settings View
 * Gateway configuration settings
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Variables passed from controller: $gateways, $active_gateway, $gateway_fields, $message
?>

<div class="bpcsg-settings">
    <?php if (isset($message)) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e('Settings saved successfully', 'bookingpress-custom-sms-gateway'); ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="" class="bpcsg-settings-form">
        <?php wp_nonce_field('bpcsg_settings', 'bpcsg_settings_nonce'); ?>

        <!-- Gateway Selection -->
        <div class="bpcsg-settings-section">
            <h2><?php esc_html_e('Gateway Configuration', 'bookingpress-custom-sms-gateway'); ?></h2>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="sms-gateway"><?php esc_html_e('SMS Gateway', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <select id="sms-gateway" name="bpcsg_sms_gateway" class="regular-text">
                            <?php foreach ($gateways as $key => $gateway) : ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($active_gateway, $key); ?>>
                                    <?php echo esc_html($gateway->get_label()); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('Select which SMS gateway to use for sending messages', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Hetzner Settings -->
        <div id="bpcsg-hetzner-settings" class="bpcsg-gateway-settings" style="<?php echo $active_gateway === 'hetzner' ? '' : 'display:none;'; ?>">
            <h3><?php esc_html_e('Hetzner SMS Gateway Settings', 'bookingpress-custom-sms-gateway'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="hgw-domain"><?php esc_html_e('Domain', 'bookingpress-custom-sms-gateway'); ?> <span class="required">*</span></label>
                    </th>
                    <td>
                        <input type="text" id="hgw-domain" name="bpcsg_hgw_domain" value="<?php echo esc_attr(get_option('bpcsg_hgw_domain', '')); ?>" class="regular-text" placeholder="konsoleh.example.de" />
                        <p class="description"><?php esc_html_e('Your Hetzner SMS Gateway domain', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="hgw-password"><?php esc_html_e('Password', 'bookingpress-custom-sms-gateway'); ?> <span class="required">*</span></label>
                    </th>
                    <td>
                        <div class="bpcsg-password-wrapper">
                            <input type="password" id="hgw-password" name="bpcsg_hgw_password" value="<?php echo esc_attr(BPCSG_Encryption::get_encrypted_option('bpcsg_hgw_password', '')); ?>" class="regular-text bpcsg-password-field" />
                            <button type="button" class="button button-secondary bpcsg-toggle-password" data-target="hgw-password">
                                <span class="dashicons dashicons-visibility"></span>
                            </button>
                        </div>
                        <p class="description"><?php esc_html_e('Your Hetzner SMS Gateway password', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="hgw-sender-id"><?php esc_html_e('Sender ID', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="hgw-sender-id" name="bpcsg_hgw_sender_id" value="<?php echo esc_attr(get_option('bpcsg_hgw_sender_id', '')); ?>" class="regular-text" placeholder="YourCompany" />
                        <p class="description"><?php esc_html_e('Sender ID or phone number to appear as sender', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- AWS Settings -->
        <div id="bpcsg-aws-settings" class="bpcsg-gateway-settings" style="<?php echo $active_gateway === 'aws' ? '' : 'display:none;'; ?>">
            <h3><?php esc_html_e('AWS End User Messaging Settings', 'bookingpress-custom-sms-gateway'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="aws-subdomain"><?php esc_html_e('Subdomain', 'bookingpress-custom-sms-gateway'); ?> <span class="required">*</span></label>
                    </th>
                    <td>
                        <input type="text" id="aws-subdomain" name="bpcsg_aws_subdomain" value="<?php echo esc_attr(get_option('bpcsg_aws_subdomain', '')); ?>" class="regular-text" placeholder="api.yourprovider.com" />
                        <p class="description"><?php esc_html_e('AWS SMS provider subdomain (without https://)', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="aws-api-key"><?php esc_html_e('API Key', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <div class="bpcsg-password-wrapper">
                            <input type="password" id="aws-api-key" name="bpcsg_aws_api_key" value="<?php echo esc_attr(BPCSG_Encryption::get_encrypted_option('bpcsg_aws_api_key', '')); ?>" class="regular-text bpcsg-password-field" placeholder="your-api-key" />
                            <button type="button" class="button button-secondary bpcsg-toggle-password" data-target="aws-api-key">
                                <span class="dashicons dashicons-visibility"></span>
                            </button>
                        </div>
                        <p class="description"><?php esc_html_e('API Key (used if not provided in BookingPress SMS settings)', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="aws-api-token"><?php esc_html_e('API Token', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <div class="bpcsg-password-wrapper">
                            <input type="password" id="aws-api-token" name="bpcsg_aws_api_token" value="<?php echo esc_attr(BPCSG_Encryption::get_encrypted_option('bpcsg_aws_api_token', '')); ?>" class="regular-text bpcsg-password-field" />
                            <button type="button" class="button button-secondary bpcsg-toggle-password" data-target="aws-api-token">
                                <span class="dashicons dashicons-visibility"></span>
                            </button>
                        </div>
                        <p class="description"><?php esc_html_e('API Token (used if not provided in BookingPress SMS settings)', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="aws-sender-id"><?php esc_html_e('Sender ID', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="aws-sender-id" name="bpcsg_aws_sender_id" value="<?php echo esc_attr(get_option('bpcsg_aws_sender_id', '')); ?>" class="regular-text" placeholder="YourCompany" />
                        <p class="description"><?php esc_html_e('Sender ID or phone number to appear as sender', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="enable-sanitization"><?php esc_html_e('SMS Sanitization', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="enable-sanitization" name="bpcsg_enable_sms_sanitization" value="1" <?php checked(get_option('bpcsg_enable_sms_sanitization', true), 1); ?> />
                            <?php esc_html_e('Enable character sanitization for SMS messages', 'bookingpress-custom-sms-gateway'); ?>
                        </label>
                        <p class="description"><?php esc_html_e('Removes unsupported Unicode characters (emojis, special symbols). Required for AWS End User Messaging SMS.', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- General Settings -->
        <div class="bpcsg-settings-section">
            <h3><?php esc_html_e('General Settings', 'bookingpress-custom-sms-gateway'); ?></h3>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="enable-logging"><?php esc_html_e('SMS Logging', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="enable-logging" name="bpcsg_enable_logging" value="1" <?php checked(get_option('bpcsg_enable_logging', true), 1); ?> />
                            <?php esc_html_e('Enable SMS logging to database', 'bookingpress-custom-sms-gateway'); ?>
                        </label>
                        <p class="description"><?php esc_html_e('Store all SMS transactions in database for auditing and resending', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="log-retention"><?php esc_html_e('Log Retention', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <select id="log-retention" name="bpcsg_log_retention_days">
                            <option value="7" <?php selected(get_option('bpcsg_log_retention_days', 14), 7); ?>>7 <?php esc_html_e('days', 'bookingpress-custom-sms-gateway'); ?></option>
                            <option value="14" <?php selected(get_option('bpcsg_log_retention_days', 14), 14); ?>>14 <?php esc_html_e('days', 'bookingpress-custom-sms-gateway'); ?></option>
                            <option value="30" <?php selected(get_option('bpcsg_log_retention_days', 14), 30); ?>>30 <?php esc_html_e('days', 'bookingpress-custom-sms-gateway'); ?></option>
                            <option value="60" <?php selected(get_option('bpcsg_log_retention_days', 14), 60); ?>>60 <?php esc_html_e('days', 'bookingpress-custom-sms-gateway'); ?></option>
                            <option value="90" <?php selected(get_option('bpcsg_log_retention_days', 14), 90); ?>>90 <?php esc_html_e('days', 'bookingpress-custom-sms-gateway'); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e('Automatically delete log entries older than this period', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="enable-debug"><?php esc_html_e('Debug Logging', 'bookingpress-custom-sms-gateway'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="enable-debug" name="bpcsg_enable_debug_logging" value="1" <?php checked(get_option('bpcsg_enable_debug_logging', false), 1); ?> />
                            <?php esc_html_e('Enable debug logging to WordPress error log', 'bookingpress-custom-sms-gateway'); ?>
                        </label>
                        <p class="description"><?php esc_html_e('Log detailed information about SMS requests and responses. Use for troubleshooting only.', 'bookingpress-custom-sms-gateway'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <p class="submit">
            <button type="submit" name="bpcsg_save_settings" class="button button-primary button-large">
                <?php esc_html_e('Save Settings', 'bookingpress-custom-sms-gateway'); ?>
            </button>
            <button type="button" id="test-connection" class="button button-secondary button-large">
                <?php esc_html_e('Test Connection', 'bookingpress-custom-sms-gateway'); ?>
            </button>
        </p>
    </form>

    <!-- System Information -->
    <div class="bpcsg-settings-section">
        <h3><?php esc_html_e('System Information', 'bookingpress-custom-sms-gateway'); ?></h3>
        <table class="widefat">
            <tr>
                <th><?php esc_html_e('Plugin Version', 'bookingpress-custom-sms-gateway'); ?></th>
                <td><?php echo esc_html(BPCSG_VERSION); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e('WordPress Version', 'bookingpress-custom-sms-gateway'); ?></th>
                <td><?php echo esc_html(get_bloginfo('version')); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e('PHP Version', 'bookingpress-custom-sms-gateway'); ?></th>
                <td><?php echo esc_html(PHP_VERSION); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e('BookingPress SMS Plugin', 'bookingpress-custom-sms-gateway'); ?></th>
                <td>
                    <?php
                    if (class_exists('bookingpress_sms')) {
                        echo '<span style="color: green;">✓ ' . esc_html__('Active', 'bookingpress-custom-sms-gateway') . '</span>';
                    } else {
                        echo '<span style="color: orange;">⚠ ' . esc_html__('Not detected', 'bookingpress-custom-sms-gateway') . '</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e('SMS Class Available', 'bookingpress-custom-sms-gateway'); ?></th>
                <td>
                    <?php
                    // Try to require it from common locations
                    $possible_paths = array(
                        'sms.php',
                        '/usr/local/lib/php' . '/sms.php',
                        __DIR__ . '/sms.php',
                        ABSPATH . 'sms.php',
                    );

                    $found = false;
                    foreach ($possible_paths as $path) {
                        if (file_exists($path)) {
                            require_once $path;
                            $found = true;
                            break;
                        }
                    }

                    if (class_exists('SMS')) {
                        echo '<span style="color: green;">✓ ' . esc_html__('Yes', 'bookingpress-custom-sms-gateway') . '</span>';
                    } else {
                        echo '<span style="color: orange;">⚠ ' . esc_html__('Not found (required for Hetzner gateway)', 'bookingpress-custom-sms-gateway') . '</span>';
                    }
                    ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<style>
.bpcsg-password-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.bpcsg-password-wrapper .bpcsg-password-field {
    margin: 0;
}

.bpcsg-toggle-password {
    min-width: 36px;
    height: 30px;
    padding: 0 8px;
    cursor: pointer;
    vertical-align: middle;
}

.bpcsg-toggle-password .dashicons {
    width: 18px;
    height: 18px;
    font-size: 18px;
    line-height: 1;
}

.bpcsg-toggle-password:hover {
    background-color: #f0f0f1;
}

.bpcsg-toggle-password:focus {
    box-shadow: 0 0 0 1px #2271b1;
    outline: 2px solid transparent;
}
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Gateway selection - toggle settings
    $('#sms-gateway').on('change', function() {
        var gateway = $(this).val();
        $('.bpcsg-gateway-settings').hide();
        $('#bpcsg-' + gateway + '-settings').show();
    });

    // Password field toggle
    $('.bpcsg-toggle-password').on('click', function() {
        var button = $(this);
        var targetId = button.data('target');
        var input = $('#' + targetId);
        var icon = button.find('.dashicons');

        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
            button.attr('aria-label', '<?php echo esc_js(__('Hide password', 'bookingpress-custom-sms-gateway')); ?>');
        } else {
            input.attr('type', 'password');
            icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
            button.attr('aria-label', '<?php echo esc_js(__('Show password', 'bookingpress-custom-sms-gateway')); ?>');
        }
    });

    // Test connection
    $('#test-connection').on('click', function() {
        var button = $(this);
        var gateway = $('#sms-gateway').val();

        button.prop('disabled', true).text('<?php echo esc_js(__('Testing...', 'bookingpress-custom-sms-gateway')); ?>');

        $.post(ajaxurl, {
            action: 'bpcsg_settings_action',
            gateway: gateway,
            nonce: bpcsgAdmin.nonce
        }, function(response) {
            if (response.success) {
                alert('✓ ' + response.data.message);
            } else {
                alert('✗ ' + response.data.message);
            }
            button.prop('disabled', false).text('<?php echo esc_js(__('Test Connection', 'bookingpress-custom-sms-gateway')); ?>');
        });
    });
});
</script>
