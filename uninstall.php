<?php
/**
 * Uninstall Script
 * Cleanup when plugin is uninstalled
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly or not in uninstall context
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load database installer for cleanup
require_once plugin_dir_path(__FILE__) . 'core/classes/class-database-installer.php';

// Run uninstall
BPCSG_Database_Installer::uninstall();
