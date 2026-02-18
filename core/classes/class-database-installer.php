<?php
/**
 * Database Installer Class
 * Handles database schema creation and migrations
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_Database_Installer
 */
class BPCSG_Database_Installer {

    /**
     * Current database version
     */
    const DB_VERSION = '2.0.0';

    /**
     * Install database tables
     */
    public static function install() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'bpcsg_sms_log';

        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            gateway varchar(20) NOT NULL,
            from_number varchar(20) NOT NULL,
            to_number varchar(20) NOT NULL,
            message text NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            response_code int(11) DEFAULT NULL,
            response_message text DEFAULT NULL,
            retry_count int(11) DEFAULT 0,
            country_code varchar(5) DEFAULT NULL,
            sent_at datetime NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_gateway (gateway),
            KEY idx_status (status),
            KEY idx_sent_at (sent_at),
            KEY idx_to_number (to_number),
            KEY idx_created_at (created_at)
        ) {$charset_collate};";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Store database version
        update_option('bpcsg_db_version', self::DB_VERSION);

        // Run migration if needed
        self::maybe_migrate();
    }

    /**
     * Check if migration is needed and run it
     */
    public static function maybe_migrate() {
        $current_version = get_option('bpcsg_db_version', '1.0.0');

        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::migrate_from_v1_to_v2();
        }
    }

    /**
     * Migrate from v1.x to v2.x
     * Maps old AWS settings to new gateway structure
     */
    private static function migrate_from_v1_to_v2() {
        // Migrate existing AWS endpoint setting
        $old_endpoint = get_option('bpcsg_custom_sms_endpoint', '');
        if (!empty($old_endpoint) && false === get_option('bpcsg_aws_subdomain')) {
            update_option('bpcsg_aws_subdomain', $old_endpoint);
            update_option('bpcsg_sms_gateway', 'aws'); // Default to AWS
        }

        // Ensure new defaults are set
        if (false === get_option('bpcsg_sms_gateway')) {
            add_option('bpcsg_sms_gateway', 'hetzner');
        }

        if (false === get_option('bpcsg_enable_logging')) {
            add_option('bpcsg_enable_logging', true);
        }

        if (false === get_option('bpcsg_log_retention_days')) {
            add_option('bpcsg_log_retention_days', 14);
        }

        // Update version
        update_option('bpcsg_db_version', self::DB_VERSION);
    }

    /**
     * Uninstall - remove tables and options
     */
    public static function uninstall() {
        global $wpdb;

        // Drop SMS log table
        $table_name = $wpdb->prefix . 'bpcsg_sms_log';
        $wpdb->query("DROP TABLE IF EXISTS {$table_name}");

        // Remove all options
        $options = array(
            'bpcsg_db_version',
            'bpcsg_custom_sms_endpoint', // Old option
            'bpcsg_sms_gateway',
            'bpcsg_aws_subdomain',
            'bpcsg_hgw_domain',
            'bpcsg_hgw_password',
            'bpcsg_hgw_sender_id',
            'bpcsg_enable_debug_logging',
            'bpcsg_enable_sms_sanitization',
            'bpcsg_enable_logging',
            'bpcsg_log_retention_days'
        );

        foreach ($options as $option) {
            delete_option($option);
        }

        // Clear any transients
        delete_transient('bpcsg_dashboard_stats');
        delete_transient('bpcsg_heatmap_data');
    }
}
