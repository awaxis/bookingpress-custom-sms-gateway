<?php
/**
 * About Controller
 * Handles about/documentation page
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_About_Controller
 */
class BPCSG_About_Controller {

    /**
     * Render about page
     */
    public function render() {
        require BPCSG_PLUGIN_DIR . 'core/views/about.php';
    }
}
