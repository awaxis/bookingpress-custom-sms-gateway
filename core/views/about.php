<?php
/**
 * About View
 * Documentation and information
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="bpcsg-about">
    <div class="bpcsg-about-hero">
        <h1><?php esc_html_e('BookingPress Custom SMS Gateway', 'bookingpress-custom-sms-gateway'); ?></h1>
        <p class="bpcsg-version"><?php printf(esc_html__('Version %s', 'bookingpress-custom-sms-gateway'), BPCSG_VERSION); ?></p>
    </div>

    <div class="bpcsg-about-sections">
        <!-- Getting Started -->
        <div class="bpcsg-about-section">
            <h2><?php esc_html_e('Getting Started', 'bookingpress-custom-sms-gateway'); ?></h2>
            <p><?php esc_html_e('This plugin allows you to use custom SMS gateways (Hetzner or AWS) with BookingPress instead of the default Exotel gateway.', 'bookingpress-custom-sms-gateway'); ?></p>

            <h3><?php esc_html_e('Quick Setup', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ol>
                <li><?php esc_html_e('Go to Settings tab and select your desired gateway (Hetzner or AWS)', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Enter your gateway credentials', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Enable SMS Logging if you want to track sent messages', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Go to BookingPress → Settings → Notifications → SMS Settings', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Select "Exotel" as your SMS Gateway', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Enter any credentials in the Exotel fields (they will be overridden)', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Test your configuration using the Test SMS tab', 'bookingpress-custom-sms-gateway'); ?></li>
            </ol>
        </div>

        <!-- Hetzner Gateway -->
        <div class="bpcsg-about-section">
            <h2><?php esc_html_e('Hetzner SMS Gateway', 'bookingpress-custom-sms-gateway'); ?></h2>
            <p><?php esc_html_e('The Hetzner gateway uses your Hetzner hosting environment\'s SMS service.', 'bookingpress-custom-sms-gateway'); ?></p>

            <h3><?php esc_html_e('Required Configuration', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><strong><?php esc_html_e('Domain:', 'bookingpress-custom-sms-gateway'); ?></strong> <?php esc_html_e('Your Hetzner SMS console domain (e.g., konsoleh.your-server.de)', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><strong><?php esc_html_e('Password:', 'bookingpress-custom-sms-gateway'); ?></strong> <?php esc_html_e('Your SMS gateway password', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><strong><?php esc_html_e('Sender ID:', 'bookingpress-custom-sms-gateway'); ?></strong> <?php esc_html_e('Optional sender identification', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>

            <h3><?php esc_html_e('Features', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><?php esc_html_e('Automatic country code detection from phone numbers', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Supports 156 countries worldwide', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Uses the SMS class provided by your hosting environment', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>
        </div>

        <!-- AWS Gateway -->
        <div class="bpcsg-about-section">
            <h2><?php esc_html_e('AWS End User Messaging', 'bookingpress-custom-sms-gateway'); ?></h2>
            <p><?php esc_html_e('The AWS gateway connects to your AWS End User Messaging SMS service.', 'bookingpress-custom-sms-gateway'); ?></p>

            <h3><?php esc_html_e('Required Configuration', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><strong><?php esc_html_e('Subdomain:', 'bookingpress-custom-sms-gateway'); ?></strong> <?php esc_html_e('Your AWS SMS provider subdomain', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><strong><?php esc_html_e('Sanitization:', 'bookingpress-custom-sms-gateway'); ?></strong> <?php esc_html_e('Keep enabled to remove unsupported characters', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>

            <h3><?php esc_html_e('Features', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><?php esc_html_e('Automatic character sanitization for SMS compatibility', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Converts smart quotes, emojis, and special characters', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Secure credential handling via HTTP headers', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>
        </div>

        <!-- Dashboard & Logging -->
        <div class="bpcsg-about-section">
            <h2><?php esc_html_e('Dashboard & Logging', 'bookingpress-custom-sms-gateway'); ?></h2>

            <h3><?php esc_html_e('Dashboard Features', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><?php esc_html_e('Quick stats: Total sent, successful, failed, and pending SMS', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Timeline chart: Visual representation of SMS volume over 30 days', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Heatmap: Sending patterns by hour and day of week', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Active gateway status and logging indicators', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>

            <h3><?php esc_html_e('SMS Log Features', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><?php esc_html_e('Complete transaction history with timestamps', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Filter by gateway, status, and date range', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Search by phone number or message content', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Resend failed messages with one click', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('View detailed response information', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Bulk delete and CSV export', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Automatic log pruning based on retention period', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>
        </div>

        <!-- Troubleshooting -->
        <div class="bpcsg-about-section">
            <h2><?php esc_html_e('Troubleshooting', 'bookingpress-custom-sms-gateway'); ?></h2>

            <h3><?php esc_html_e('SMS not sending', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ol>
                <li><?php esc_html_e('Verify your gateway credentials in Settings tab', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Use Test SMS tab to send a test message', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Enable Debug Logging in Settings and check WordPress error log', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Check SMS Log tab for error details', 'bookingpress-custom-sms-gateway'); ?></li>
            </ol>

            <h3><?php esc_html_e('Hetzner: SMS class not found', 'bookingpress-custom-sms-gateway'); ?></h3>
            <p><?php esc_html_e('The SMS class must be provided by your Hetzner hosting environment. Contact Hetzner support if the class is not available.', 'bookingpress-custom-sms-gateway'); ?></p>

            <h3><?php esc_html_e('Character encoding issues', 'bookingpress-custom-sms-gateway'); ?></h3>
            <p><?php esc_html_e('Enable SMS Sanitization in AWS settings to automatically handle special characters and emojis.', 'bookingpress-custom-sms-gateway'); ?></p>

            <h3><?php esc_html_e('Dashboard not showing data', 'bookingpress-custom-sms-gateway'); ?></h3>
            <p><?php esc_html_e('Ensure SMS Logging is enabled in Settings. Statistics are only available after logging is enabled and messages are sent.', 'bookingpress-custom-sms-gateway'); ?></p>
        </div>

        <!-- Technical Details -->
        <div class="bpcsg-about-section">
            <h2><?php esc_html_e('Technical Details', 'bookingpress-custom-sms-gateway'); ?></h2>

            <h3><?php esc_html_e('System Requirements', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><?php esc_html_e('WordPress 5.0 or higher', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('PHP 7.2 or higher', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('BookingPress plugin with SMS addon', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('For Hetzner: SMS class provided by hosting environment', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>

            <h3><?php esc_html_e('Architecture', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><?php esc_html_e('MVC pattern with separated concerns', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Gateway plugin system for easy extensibility', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Database logging with automatic cleanup', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Chart.js integration for visualizations', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('REST API ready for future webhook support', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>

            <h3><?php esc_html_e('Security Features', 'bookingpress-custom-sms-gateway'); ?></h3>
            <ul>
                <li><?php esc_html_e('Credentials passed via HTTP headers instead of URLs', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Nonce verification for all actions', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Input sanitization and validation', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('Capability checks for admin access', 'bookingpress-custom-sms-gateway'); ?></li>
                <li><?php esc_html_e('SQL injection protection with prepared statements', 'bookingpress-custom-sms-gateway'); ?></li>
            </ul>
        </div>

        <!-- Credits -->
        <div class="bpcsg-about-section">
            <h2><?php esc_html_e('Credits & License', 'bookingpress-custom-sms-gateway'); ?></h2>
            <p>
                <strong><?php esc_html_e('Author:', 'bookingpress-custom-sms-gateway'); ?></strong> Awaxis<br>
                <strong><?php esc_html_e('Version:', 'bookingpress-custom-sms-gateway'); ?></strong> <?php echo esc_html(BPCSG_VERSION); ?><br>
                <strong><?php esc_html_e('License:', 'bookingpress-custom-sms-gateway'); ?></strong> GPL v2 or later
            </p>

            <p><?php esc_html_e('This plugin uses Chart.js for data visualization, licensed under the MIT License.', 'bookingpress-custom-sms-gateway'); ?></p>
        </div>
    </div>
</div>
