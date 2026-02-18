<?php
/**
 * Pagination Partial
 * Used for AJAX updates of pagination
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Variables $total_pages and $current_page are passed from controller
?>

<?php if ($total_pages > 1) : ?>
    <div class="tablenav">
        <div class="tablenav-pages">
            <span class="displaying-num"><?php printf(esc_html__('%d items', 'bookingpress-custom-sms-gateway'), $total); ?></span>
            <span class="pagination-links bpcsg-pagination">
                <?php
                $page_links = paginate_links(array(
                    'base' => 'javascript:void(0);',
                    'format' => '',
                    'prev_text' => __('&laquo;'),
                    'next_text' => __('&raquo;'),
                    'total' => $total_pages,
                    'current' => $current_page,
                    'type' => 'array'
                ));

                if ($page_links) {
                    foreach ($page_links as $link) {
                        // Extract page number from link
                        if (preg_match('/>\s*(\d+)\s*</', $link, $matches)) {
                            $page_num = $matches[1];
                            $link = str_replace('javascript:void(0);', '#', $link);
                            $link = str_replace('<a ', '<a data-page="' . esc_attr($page_num) . '" ', $link);
                        } elseif (strpos($link, 'prev') !== false && $current_page > 1) {
                            $link = str_replace('javascript:void(0);', '#', $link);
                            $link = str_replace('<a ', '<a data-page="' . esc_attr($current_page - 1) . '" ', $link);
                        } elseif (strpos($link, 'next') !== false && $current_page < $total_pages) {
                            $link = str_replace('javascript:void(0);', '#', $link);
                            $link = str_replace('<a ', '<a data-page="' . esc_attr($current_page + 1) . '" ', $link);
                        }
                        echo $link;
                    }
                }
                ?>
            </span>
        </div>
    </div>
<?php endif; ?>
