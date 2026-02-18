<?php
/**
 * Dashboard View
 * Displays statistics, charts, and heatmap
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Variables passed from controller: $stats, $daily_stats, $heatmap_matrix, $gateway_name
?>

<div class="bpcsg-dashboard">
    <!-- Quick Stats Cards -->
    <div class="bpcsg-stats-grid">
        <div class="bpcsg-stat-card">
            <div class="bpcsg-stat-icon">📊</div>
            <div class="bpcsg-stat-content">
                <div class="bpcsg-stat-label"><?php esc_html_e('Total SMS Sent', 'bookingpress-custom-sms-gateway'); ?></div>
                <div class="bpcsg-stat-value"><?php echo number_format_i18n($stats['total_sent']); ?></div>
                <div class="bpcsg-stat-meta"><?php esc_html_e('Last 30 days', 'bookingpress-custom-sms-gateway'); ?></div>
            </div>
        </div>

        <div class="bpcsg-stat-card">
            <div class="bpcsg-stat-icon">✓</div>
            <div class="bpcsg-stat-content">
                <div class="bpcsg-stat-label"><?php esc_html_e('Successful', 'bookingpress-custom-sms-gateway'); ?></div>
                <div class="bpcsg-stat-value bpcsg-stat-success"><?php echo number_format_i18n($stats['successful']); ?></div>
                <div class="bpcsg-stat-meta">
                    <?php
                    $success_rate = $stats['total_sent'] > 0 ? round(($stats['successful'] / $stats['total_sent']) * 100, 1) : 0;
                    printf(esc_html__('%s%% success rate', 'bookingpress-custom-sms-gateway'), number_format_i18n($success_rate, 1));
                    ?>
                </div>
            </div>
        </div>

        <div class="bpcsg-stat-card">
            <div class="bpcsg-stat-icon">✗</div>
            <div class="bpcsg-stat-content">
                <div class="bpcsg-stat-label"><?php esc_html_e('Failed', 'bookingpress-custom-sms-gateway'); ?></div>
                <div class="bpcsg-stat-value bpcsg-stat-failed"><?php echo number_format_i18n($stats['failed']); ?></div>
                <div class="bpcsg-stat-meta">
                    <?php
                    $failure_rate = $stats['total_sent'] > 0 ? round(($stats['failed'] / $stats['total_sent']) * 100, 1) : 0;
                    printf(esc_html__('%s%% failure rate', 'bookingpress-custom-sms-gateway'), number_format_i18n($failure_rate, 1));
                    ?>
                </div>
            </div>
        </div>

        <div class="bpcsg-stat-card">
            <div class="bpcsg-stat-icon">🔌</div>
            <div class="bpcsg-stat-content">
                <div class="bpcsg-stat-label"><?php esc_html_e('Active Gateway', 'bookingpress-custom-sms-gateway'); ?></div>
                <div class="bpcsg-stat-value bpcsg-stat-gateway"><?php echo esc_html($gateway_name); ?></div>
                <div class="bpcsg-stat-meta">
                    <?php
                    $logging_status = get_option('bpcsg_enable_logging', true);
                    echo $logging_status ? '<span class="bpcsg-status-enabled">' . esc_html__('Logging enabled', 'bookingpress-custom-sms-gateway') . '</span>' : '<span class="bpcsg-status-disabled">' . esc_html__('Logging disabled', 'bookingpress-custom-sms-gateway') . '</span>';
                    ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Grid: Timeline and Heatmap -->
    <div class="bpcsg-charts-grid">
        <!-- Sending Timeline Chart -->
        <div class="bpcsg-chart-section">
            <div class="bpcsg-chart-header">
                <h2><?php esc_html_e('SMS Sending Timeline', 'bookingpress-custom-sms-gateway'); ?></h2>
                <p class="description"><?php esc_html_e('Daily SMS volume over the last 30 days', 'bookingpress-custom-sms-gateway'); ?></p>
            </div>
            <div class="bpcsg-chart-container">
                <canvas id="bpcsg-timeline-chart"></canvas>
            </div>
        </div>

        <!-- Heatmap Section -->
        <?php $day_names = array('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'); ?>
        <div class="bpcsg-heatmap-section">
        <div class="bpcsg-heatmap-header">
            <div>
                <h2><?php esc_html_e('Sending by Time of Day', 'bookingpress-custom-sms-gateway'); ?></h2>
                <p class="description"><?php esc_html_e('SMS volume by hour and day of week', 'bookingpress-custom-sms-gateway'); ?></p>
            </div>
            <div class="bpcsg-heatmap-filter">
                <label for="heatmap-filter"><?php esc_html_e('Time Period:', 'bookingpress-custom-sms-gateway'); ?></label>
                <select id="heatmap-filter" name="heatmap_filter">
                    <option value="7" <?php selected($heatmap_filter, '7'); ?>><?php esc_html_e('Last 7 Days', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="30" <?php selected($heatmap_filter, '30'); ?>><?php esc_html_e('Last 30 Days', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="90" <?php selected($heatmap_filter, '90'); ?>><?php esc_html_e('Last 90 Days', 'bookingpress-custom-sms-gateway'); ?></option>
                    <option value="all" <?php selected($heatmap_filter, 'all'); ?>><?php esc_html_e('All Time', 'bookingpress-custom-sms-gateway'); ?></option>
                </select>
            </div>
        </div>

        <div class="bpcsg-heatmap-container">
            <div class="bpcsg-heatmap">
                <div class="bpcsg-heatmap-labels-y">
                    <?php foreach ($day_names as $day_name) : ?>
                        <div class="bpcsg-heatmap-label"><?php esc_html_e($day_name, 'bookingpress-custom-sms-gateway'); ?></div>
                    <?php endforeach; ?>
                </div>

                <div class="bpcsg-heatmap-grid-wrapper">
                    <div class="bpcsg-heatmap-labels-x">
                        <?php for ($hour = 0; $hour < 24; $hour++) : ?>
                            <div class="bpcsg-heatmap-label"><?php echo str_pad($hour, 2, '0', STR_PAD_LEFT); ?></div>
                        <?php endfor; ?>
                    </div>

                    <div class="bpcsg-heatmap-grid">
                        <?php
                        // Calculate max value for color intensity
                        $max_value = 1;
                        foreach ($heatmap_matrix as $row) {
                            $row_max = max($row);
                            if ($row_max > $max_value) {
                                $max_value = $row_max;
                            }
                        }

                        // Render heatmap cells
                        foreach ($heatmap_matrix as $day => $hours) :
                            foreach ($hours as $hour => $count) :
                                // Calculate color intensity (0-1)
                                $intensity = $max_value > 0 ? $count / $max_value : 0;

                                // Determine color class based on intensity
                                $color_class = 'bpcsg-heatmap-cell-empty';
                                if ($intensity > 0) {
                                    if ($intensity <= 0.25) {
                                        $color_class = 'bpcsg-heatmap-cell-low';
                                    } elseif ($intensity <= 0.5) {
                                        $color_class = 'bpcsg-heatmap-cell-medium';
                                    } elseif ($intensity <= 0.75) {
                                        $color_class = 'bpcsg-heatmap-cell-high';
                                    } else {
                                        $color_class = 'bpcsg-heatmap-cell-very-high';
                                    }
                                }
                                ?>
                                <div class="bpcsg-heatmap-cell <?php echo esc_attr($color_class); ?>"
                                     data-day="<?php echo esc_attr($day_names[$day]); ?>"
                                     data-hour="<?php echo esc_attr(str_pad($hour, 2, '0', STR_PAD_LEFT)); ?>"
                                     data-count="<?php echo esc_attr($count); ?>"
                                     title="<?php printf(esc_attr__('%s at %s:00 - %d SMS', 'bookingpress-custom-sms-gateway'), $day_names[$day], str_pad($hour, 2, '0', STR_PAD_LEFT), $count); ?>">
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="bpcsg-heatmap-legend">
                <span><?php esc_html_e('Less', 'bookingpress-custom-sms-gateway'); ?></span>
                <div class="bpcsg-heatmap-cell bpcsg-heatmap-cell-empty"></div>
                <div class="bpcsg-heatmap-cell bpcsg-heatmap-cell-low"></div>
                <div class="bpcsg-heatmap-cell bpcsg-heatmap-cell-medium"></div>
                <div class="bpcsg-heatmap-cell bpcsg-heatmap-cell-high"></div>
                <div class="bpcsg-heatmap-cell bpcsg-heatmap-cell-very-high"></div>
                <span><?php esc_html_e('More', 'bookingpress-custom-sms-gateway'); ?></span>
            </div>
        </div>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Prepare data for Chart.js
    var dailyStatsData = <?php echo wp_json_encode($daily_stats); ?>;

    // Build arrays for chart
    var labels = [];
    var data = [];

    dailyStatsData.forEach(function(item) {
        labels.push(item.date);
        data.push(parseInt(item.count));
    });

    // Create timeline chart
    var ctx = document.getElementById('bpcsg-timeline-chart');
    if (ctx) {
        new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '<?php echo esc_js(__('SMS Sent', 'bookingpress-custom-sms-gateway')); ?>',
                    data: data,
                    borderColor: '#2271b1',
                    backgroundColor: 'rgba(34, 113, 177, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    // Heatmap filter change handler
    $('#heatmap-filter').on('change', function() {
        var filter = $(this).val();
        window.location.href = '<?php echo esc_js(add_query_arg(array('page' => 'bookingpress-custom-sms-gateway', 'tab' => 'dashboard'), admin_url('options-general.php'))); ?>&heatmap_filter=' + filter;
    });
});
</script>
