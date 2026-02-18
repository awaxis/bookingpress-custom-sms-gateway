<style type="text/css">
    td.bpcsg_failed {
        color: red;
        font-weight: bold;
    }
</style>
<div id="bpcsg_dashboard_widget_html" class="bpcsg_dash_wrapper">
    <h3 style="min-height: 170px;"><?php esc_html_e('Loading data...', 'bookingpress-custom-sms-gateway'); ?></h3>
</div>
<?php
add_action('admin_footer', function () {
?>
    <script type="application/javascript">
        document.addEventListener('DOMContentLoaded', function () {
            // send an ajax request to ajax url with raw javascript
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '<?php echo esc_url(admin_url('admin-ajax.php')); ?>', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);
                    if (response && response.data) {
                        var html = '<table class="fsmtp_dash_table wp-list-table widefat fixed striped">';
                        html += '    <thead>';
                        html += '    <tr>';
                        html += '        <th><?php esc_html_e('Date', 'bookingpress-custom-sms-gateway'); ?></th>';
                        html += '        <th><?php esc_html_e('Total Sent', 'bookingpress-custom-sms-gateway'); ?></th>';
                        html += '        <th><?php esc_html_e('Success', 'bookingpress-custom-sms-gateway'); ?></th>';
                        html += '        <th><?php esc_html_e('Failed', 'bookingpress-custom-sms-gateway'); ?></th>';
                        html += '    </tr>';
                        html += '    </thead>';
                        html += '    <tbody>';
                        for (var stat in response.data) {
                            html += '        <tr>';
                            html += '            <td>' + response.data[stat].title + '</td>';
                            html += '            <td>' + response.data[stat].total_sent + '</td>';
                            html += '            <td class="' + (response.data[stat].successful ? 'bpcsg-success' : '') + '">' + response.data[stat].successful + '</td>';
                            html += '            <td class="' + (response.data[stat].failed ? 'bpcsg-failed' : '') + '">' + response.data[stat].failed + '</td>';
                            html += '        </tr>';
                        }
                        html += '    </tbody>';
                        html += '</table>';
                        html += '<a style="text-decoration: none; padding-top: 10px; display: block"';
                        html += 'href="<?php echo esc_url(admin_url('options-general.php?page=bookingpress-custom-sms-gateway#/')); ?>"';
                        html += 'class=""><?php esc_html_e('View All', 'bookingpress-custom-sms-gateway'); ?></a>';

                        document.getElementById('bpcsg_dashboard_widget_html').innerHTML = html;
                    } else {
                        document.getElementById('bpcsg_dashboard_widget_html').innerHTML = '<h3>Failed to load BookingPress Reports</h3>';
                    }
                }
            };

            xhr.send('action=bpcsg_dashboard_action&dashboard_action=get_admin_dashboard_widget_content&days=30&nonce=<?php echo esc_js(wp_create_nonce('bpcsg_ajax_nonce')); ?>');
        });
    </script>
<?php
});
?>
