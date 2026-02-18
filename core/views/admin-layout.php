<?php
/**
 * Admin Layout - Tab Navigation Wrapper
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$tabs = array(
    'dashboard' => __('Dashboard', 'bookingpress-custom-sms-gateway'),
    'sms-log' => __('SMS Log', 'bookingpress-custom-sms-gateway'),
    'test' => __('Test SMS', 'bookingpress-custom-sms-gateway'),
    'settings' => __('Settings', 'bookingpress-custom-sms-gateway'),
    'about' => __('About', 'bookingpress-custom-sms-gateway')
);

$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'dashboard';
?>

<div class="wrap bpcsg-admin-wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <?php
    // Display messages
    if (isset($_GET['message'])) {
        $message = sanitize_text_field($_GET['message']);
        $messages = array(
            'settings_saved' => array('type' => 'success', 'text' => __('Settings saved successfully', 'bookingpress-custom-sms-gateway')),
            'deleted' => array('type' => 'success', 'text' => __('Log entry deleted', 'bookingpress-custom-sms-gateway')),
            'bulk_deleted' => array('type' => 'success', 'text' => __('Selected log entries deleted', 'bookingpress-custom-sms-gateway')),
            'resent' => array('type' => 'success', 'text' => __('SMS resent successfully', 'bookingpress-custom-sms-gateway')),
            'resend_failed' => array('type' => 'error', 'text' => __('Failed to resend SMS', 'bookingpress-custom-sms-gateway')),
            'no_selection' => array('type' => 'warning', 'text' => __('No items selected', 'bookingpress-custom-sms-gateway'))
        );

        if (isset($messages[$message])) {
            printf(
                '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
                esc_attr($messages[$message]['type']),
                esc_html($messages[$message]['text'])
            );
        }
    }

    settings_errors('bpcsg_messages');
    ?>

    <nav class="nav-tab-wrapper bpcsg-nav-tabs">
        <?php foreach ($tabs as $tab_key => $tab_label) : ?>
            <a href="#"
               class="nav-tab bpcsg-tab-link <?php echo $current_tab === $tab_key ? 'nav-tab-active' : ''; ?>"
               data-tab="<?php echo esc_attr($tab_key); ?>"
               data-url="<?php echo esc_url(add_query_arg(array('page' => 'bookingpress-custom-sms-gateway', 'tab' => $tab_key), admin_url('options-general.php'))); ?>">
                <?php echo esc_html($tab_label); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="bpcsg-tab-content">
        <div class="bpcsg-loading-overlay" style="display:none;">
            <div class="bpcsg-spinner"></div>
            <span><?php esc_html_e('Loading...', 'bookingpress-custom-sms-gateway'); ?></span>
        </div>

        <div id="bpcsg-tab-content-wrapper">
            <?php
            // Load controller and render tab
            $admin_controller = BPCSG_Admin_Controller::get_instance();
            $controller = $admin_controller->get_controller($current_tab);

            if ($controller && method_exists($controller, 'render')) {
                $controller->render();
            } else {
                echo '<p>' . esc_html__('Tab not found', 'bookingpress-custom-sms-gateway') . '</p>';
            }
            ?>
        </div>
    </div>
</div>
