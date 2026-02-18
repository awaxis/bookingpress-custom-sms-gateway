/**
 * BookingPress Custom SMS Gateway - Admin Scripts
 * Complete AJAX implementation for zero-reload admin experience
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

(function($) {
    'use strict';

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        BPCSG_Admin.init();
    });

    /**
     * Main admin object
     */
    window.BPCSG_Admin = {

        /**
         * Current active tab
         */
        currentTab: null,

        /**
         * Initialize all components
         */
        init: function() {
            this.currentTab = this.getCurrentTab();
            this.initTabSwitching();
            this.initSMSLog();
            this.initSettings();
            this.initTest();
        },

        /**
         * Get current tab from URL or default
         */
        getCurrentTab: function() {
            var urlParams = new URLSearchParams(window.location.search);
            return urlParams.get('tab') || 'dashboard';
        },

        /**
         * Initialize tab switching with AJAX
         */
        initTabSwitching: function() {
            var self = this;

            // Handle tab clicks
            $(document).on('click', '.bpcsg-tab-link', function(e) {
                e.preventDefault();

                var tab = $(this).data('tab');
                var link = $(this);

                // Don't reload if already active
                if (link.hasClass('nav-tab-active')) {
                    return;
                }

                self.loadTab(tab);
            });

            // Handle browser back/forward buttons
            window.addEventListener('popstate', function(e) {
                if (e.state && e.state.tab) {
                    self.loadTab(e.state.tab, false);
                }
            });

            // Set initial history state
            if (window.history.state === null) {
                history.replaceState({tab: self.currentTab}, '', window.location.href);
            }
        },

        /**
         * Load tab via AJAX
         */
        loadTab: function(tab, updateHistory) {
            var self = this;
            updateHistory = typeof updateHistory !== 'undefined' ? updateHistory : true;

            // Show loading
            $('.bpcsg-loading-overlay').fadeIn(200);
            $('#bpcsg-tab-content-wrapper').addClass('loading');

            // Update active tab
            $('.bpcsg-tab-link').removeClass('nav-tab-active');
            $('.bpcsg-tab-link[data-tab="' + tab + '"]').addClass('nav-tab-active');

            // Load content via AJAX
            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bpcsg_load_tab',
                    tab: tab,
                    nonce: bpcsgAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#bpcsg-tab-content-wrapper').html(response.data.content);

                        // Update browser history
                        if (updateHistory) {
                            var url = $('.bpcsg-tab-link[data-tab="' + tab + '"]').data('url');
                            history.pushState({tab: tab}, '', url);
                        }

                        // Update current tab
                        self.currentTab = tab;

                        // Re-initialize tab-specific JS
                        self.reinitTab(tab);
                    } else {
                        self.showNotice('error', 'Failed to load tab content');
                    }
                },
                error: function() {
                    self.showNotice('error', 'An error occurred while loading the tab');
                },
                complete: function() {
                    $('.bpcsg-loading-overlay').fadeOut(200);
                    $('#bpcsg-tab-content-wrapper').removeClass('loading');
                }
            });
        },

        /**
         * Re-initialize tab-specific functionality
         */
        reinitTab: function(tab) {
            switch(tab) {
                case 'sms-log':
                    this.initSMSLog();
                    break;
                case 'settings':
                    this.initSettings();
                    break;
                case 'test':
                    this.initTest();
                    break;
                case 'dashboard':
                    // Re-initialize charts if needed
                    if (typeof Chart !== 'undefined' && window.bpcsgCharts) {
                        setTimeout(function() {
                            window.bpcsgCharts.init();
                        }, 100);
                    }
                    break;
            }
        },

        /**
         * Initialize SMS Log functionality
         */
        initSMSLog: function() {
            var self = this;

            // Select all checkbox
            $(document).off('change', '#bpcsg-select-all').on('change', '#bpcsg-select-all', function() {
                $('input[name="log_ids[]"]').prop('checked', $(this).prop('checked'));
            });

            // Filter change handler
            $(document).off('change', '.bpcsg-log-filters select').on('change', '.bpcsg-log-filters select', function() {
                self.filterLogs();
            });

            // Search handler
            $(document).off('submit', '.bpcsg-log-search').on('submit', '.bpcsg-log-search', function(e) {
                e.preventDefault();
                self.filterLogs();
            });

            // Pagination click
            $(document).off('click', '.bpcsg-pagination a').on('click', '.bpcsg-pagination a', function(e) {
                e.preventDefault();
                var page = $(this).data('page');
                if (page) {
                    self.filterLogs(page);
                }
            });

            // View log details (AJAX)
            $(document).off('click', '.bpcsg-view-details').on('click', '.bpcsg-view-details', function(e) {
                e.preventDefault();
                var logId = $(this).data('log-id');
                self.viewLogDetails(logId);
            });

            // Resend SMS (AJAX)
            $(document).off('click', '.bpcsg-resend-sms').on('click', '.bpcsg-resend-sms', function(e) {
                e.preventDefault();

                if (!confirm(bpcsgAdmin.strings.confirmResend)) {
                    return;
                }

                var button = $(this);
                var logId = button.data('log-id');
                self.resendSMS(logId, button);
            });

            // Delete log (AJAX)
            $(document).off('click', '.bpcsg-delete-log').on('click', '.bpcsg-delete-log', function(e) {
                e.preventDefault();

                if (!confirm(bpcsgAdmin.strings.confirmDelete)) {
                    return;
                }

                var button = $(this);
                var logId = button.data('log-id');
                self.deleteLog(logId, button);
            });

            // Close modal
            $(document).off('click', '.bpcsg-modal-close').on('click', '.bpcsg-modal-close', function() {
                $('#bpcsg-log-modal').fadeOut();
            });

            // Close modal on outside click
            $(window).off('click.bpcsg-modal').on('click.bpcsg-modal', function(e) {
                if ($(e.target).hasClass('bpcsg-modal')) {
                    $('.bpcsg-modal').fadeOut();
                }
            });
        },

        /**
         * Filter logs via AJAX
         */
        filterLogs: function(page) {
            var self = this;
            page = page || 1;

            var filters = {
                action: 'bpcsg_filter_logs',
                gateway: $('#filter-gateway').val() || '',
                status: $('#filter-status').val() || '',
                per_page: $('#filter-per-page').val() || 25,
                search: $('input[name="s"]').val() || '',
                page: page,
                nonce: bpcsgAdmin.nonce
            };

            // Show loading
            $('.bpcsg-log-table-wrapper').addClass('loading');

            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: filters,
                success: function(response) {
                    if (response.success) {
                        // Replace table and pagination
                        $('.bpcsg-log-table-wrapper').html(response.data.table);
                        $('.bpcsg-pagination-wrapper').html(response.data.pagination);

                        // Update results count
                        $('.bpcsg-log-info').html('Showing ' + response.data.total + ' results');

                        // Re-initialize log handlers
                        self.initSMSLog();
                    } else {
                        self.showNotice('error', 'Failed to filter logs');
                    }
                },
                error: function() {
                    self.showNotice('error', 'An error occurred while filtering logs');
                },
                complete: function() {
                    $('.bpcsg-log-table-wrapper').removeClass('loading');
                }
            });
        },

        /**
         * View log details via AJAX
         */
        viewLogDetails: function(logId) {
            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bpcsg_log_action',
                    log_action: 'view_details',
                    log_id: logId,
                    nonce: bpcsgAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data.log) {
                        var log = response.data.log;
                        var html = '<table class="bpcsg-details-table">';
                        html += '<tr><th>ID:</th><td>' + log.id + '</td></tr>';
                        html += '<tr><th>Gateway:</th><td>' + log.gateway + '</td></tr>';
                        html += '<tr><th>From:</th><td>' + log.from_number + '</td></tr>';
                        html += '<tr><th>To:</th><td>' + log.to_number + '</td></tr>';
                        html += '<tr><th>Country:</th><td>' + (log.country_code || 'N/A') + '</td></tr>';
                        html += '<tr><th>Message:</th><td>' + $('<div/>').text(log.message).html() + '</td></tr>';
                        html += '<tr><th>Status:</th><td>' + log.status + '</td></tr>';
                        html += '<tr><th>Response Code:</th><td>' + (log.response_code || 'N/A') + '</td></tr>';
                        html += '<tr><th>Response:</th><td><pre>' + $('<div/>').text(log.response_message || 'N/A').html() + '</pre></td></tr>';
                        html += '<tr><th>Retry Count:</th><td>' + log.retry_count + '</td></tr>';
                        html += '<tr><th>Sent At:</th><td>' + log.sent_at + '</td></tr>';
                        html += '</table>';

                        $('#bpcsg-log-details').html(html);
                        $('#bpcsg-log-modal').fadeIn();
                    } else {
                        alert('Error loading log details');
                    }
                },
                error: function() {
                    alert('AJAX error occurred');
                }
            });
        },

        /**
         * Resend SMS via AJAX
         */
        resendSMS: function(logId, button) {
            var originalText = button.text();
            button.addClass('loading').prop('disabled', true);

            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bpcsg_log_action',
                    log_action: 'resend',
                    log_id: logId,
                    nonce: bpcsgAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert('AJAX error occurred');
                },
                complete: function() {
                    button.removeClass('loading').prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Delete log via AJAX
         */
        deleteLog: function(logId, button) {
            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bpcsg_log_action',
                    log_action: 'delete',
                    log_id: logId,
                    nonce: bpcsgAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        button.closest('tr').fadeOut(function() {
                            $(this).remove();

                            // Update results count
                            var count = $('.bpcsg-log-table tbody tr:visible').length;
                            if (count === 0) {
                                location.reload();
                            }
                        });
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert('AJAX error occurred');
                }
            });
        },

        /**
         * Initialize Settings functionality
         */
        initSettings: function() {
            var self = this;

            // Intercept form submit for AJAX save
            $(document).off('submit', '.bpcsg-settings-form').on('submit', '.bpcsg-settings-form', function(e) {
                e.preventDefault();
                self.saveSettings($(this));
            });

            // Gateway selection - toggle settings sections
            $(document).off('change', '#sms-gateway').on('change', '#sms-gateway', function() {
                var gateway = $(this).val();
                $('.bpcsg-gateway-settings').hide();
                $('#bpcsg-' + gateway + '-settings').show();
            });

            // Test connection button
            $(document).off('click', '#test-connection').on('click', '#test-connection', function(e) {
                e.preventDefault();

                var button = $(this);
                var gateway = $('#sms-gateway').val();
                var originalText = button.text();

                button.addClass('loading').prop('disabled', true);

                $.ajax({
                    url: bpcsgAdmin.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'bpcsg_settings_action',
                        gateway: gateway,
                        nonce: bpcsgAdmin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('✓ ' + response.data.message);
                        } else {
                            alert('✗ ' + response.data.message);
                        }
                    },
                    error: function() {
                        alert('✗ AJAX error occurred');
                    },
                    complete: function() {
                        button.removeClass('loading').prop('disabled', false).text(originalText);
                    }
                });
            });
        },

        /**
         * Save settings via AJAX
         */
        saveSettings: function(form) {
            var self = this;
            var button = form.find('button[name="bpcsg_save_settings"]');
            var originalText = button.text();

            button.addClass('loading').prop('disabled', true);

            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bpcsg_save_settings',
                    form_data: form.serialize(),
                    nonce: bpcsgAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        self.showNotice('success', response.data.message, form.find('h2').first());

                        // Update any changed values (e.g., if sanitized)
                        if (response.data.values) {
                            $.each(response.data.values, function(key, value) {
                                var field = $('[name="' + key + '"]');
                                if (field.attr('type') === 'checkbox') {
                                    field.prop('checked', value == 1);
                                } else if (!field.is('select')) {
                                    // Don't update password fields
                                    if (field.attr('type') !== 'password') {
                                        field.val(value);
                                    }
                                }
                            });
                        }
                    } else {
                        self.showNotice('error', response.data.message || 'Failed to save settings', form.find('h2').first());
                    }
                },
                error: function() {
                    self.showNotice('error', 'An error occurred while saving settings', form.find('h2').first());
                },
                complete: function() {
                    button.removeClass('loading').prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Initialize Test SMS functionality
         */
        initTest: function() {
            var self = this;

            // Intercept form submit for AJAX send
            $(document).off('submit', '.bpcsg-test-form').on('submit', '.bpcsg-test-form', function(e) {
                e.preventDefault();
                self.sendTestSMS($(this));
            });

            // Character counter for test message
            $(document).off('input', '#test-message').on('input', '#test-message', function() {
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

                if (smsCount > 1) {
                    $('#sms-count').css('color', 'orange');
                } else {
                    $('#sms-count').css('color', 'inherit');
                }
            });

            // Trigger initial count
            $('#test-message').trigger('input');
        },

        /**
         * Send test SMS via AJAX
         */
        sendTestSMS: function(form) {
            var self = this;
            var button = form.find('button[type="submit"]');
            var originalText = button.text();

            button.addClass('loading').prop('disabled', true);

            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bpcsg_test_action',
                    phone: $('#test-phone').val(),
                    message: $('#test-message').val(),
                    gateway: $('#test-gateway').val(),
                    nonce: bpcsgAdmin.nonce
                },
                success: function(response) {
                    var result = response.success ? response.data : response.data;

                    // Build result HTML
                    var html = '<div class="notice notice-' + (result.success ? 'success' : 'error') + ' is-dismissible">';
                    html += '<p><strong>' + result.message + '</strong></p>';

                    if (result.details) {
                        html += '<div class="bpcsg-test-details">';
                        html += '<p><strong>Details:</strong></p><ul>';
                        if (result.details.gateway) {
                            html += '<li>Gateway: ' + result.details.gateway + '</li>';
                        }
                        if (result.details.response_code) {
                            html += '<li>Response Code: ' + result.details.response_code + '</li>';
                        }
                        if (result.details.response_body) {
                            html += '<li>Response: <pre>' + $('<div/>').text(result.details.response_body).html() + '</pre></li>';
                        }
                        html += '</ul></div>';
                    }
                    html += '</div>';

                    // Remove existing notices
                    $('.bpcsg-test-form-section .notice').remove();

                    // Show result
                    $('.bpcsg-test-form-section h2').after(html);

                    // Scroll to result
                    $('html, body').animate({
                        scrollTop: $('.bpcsg-test-form-section').offset().top - 50
                    }, 500);

                    // Reload test history
                    self.reloadTestHistory();
                },
                error: function() {
                    var html = '<div class="notice notice-error is-dismissible"><p>AJAX error occurred</p></div>';
                    $('.bpcsg-test-form-section .notice').remove();
                    $('.bpcsg-test-form-section h2').after(html);
                },
                complete: function() {
                    button.removeClass('loading').prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Reload test history via AJAX
         */
        reloadTestHistory: function() {
            $.ajax({
                url: bpcsgAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bpcsg_test_history',
                    nonce: bpcsgAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        if ($('.bpcsg-test-history').length > 0) {
                            $('.bpcsg-test-history').replaceWith(response.data.html);
                        } else {
                            $('.bpcsg-test').append(response.data.html);
                        }
                    }
                }
            });
        },

        /**
         * Show notice message
         */
        showNotice: function(type, message, insertAfter) {
            var notice = $('<div class="bpcsg-notice ' + type + '"><p>' + message + '</p></div>');

            // Remove existing notices
            $('.bpcsg-notice').remove();

            if (insertAfter && insertAfter.length > 0) {
                insertAfter.after(notice);
            } else {
                $('.bpcsg-tab-content').prepend(notice);
            }

            // Scroll to notice
            $('html, body').animate({
                scrollTop: notice.offset().top - 100
            }, 300);

            // Auto-dismiss after 4 seconds
            setTimeout(function() {
                notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 4000);
        }
    };

})(jQuery);
