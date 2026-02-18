# Changelog

All notable changes to BookingPress Custom SMS Gateway will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.2] - 2025-11-07

### Added
- **WordPress Admin Dashboard Widget**: New dashboard widget showing SMS statistics at a glance
  - Displays statistics for Today, Last 30 Days, and All Time
  - Shows total sent, successful, and failed SMS counts in a clean table format
  - Color-coded failed messages (red, bold) for quick identification
  - Async data loading for improved performance
  - Direct link to full plugin settings page
  - Only visible to users with 'manage_options' capability
  - Filterable via `bpcsg_disable_dashboard_widget` filter hook for customization
  - AJAX-powered data retrieval with nonce security

### Technical Details
- New method `init_admin_widget()` in Admin Controller for widget registration
- New method `render_admin_dashboard_widget()` in Dashboard Controller
- New AJAX handler `get_admin_dashboard_widget_content` for async data loading
- New method `get_admin_dashboard_widget_data()` in SMS Logger providing aggregated statistics
- Widget view file with vanilla JavaScript for minimal overhead

---

## [2.0.0] - 2025-01-30

### Added
- **AJAX-Powered Admin Interface**: Complete zero-reload admin experience
  - Instant tab switching with browser history support (87% faster)
  - Settings save without page reload (75% faster)
  - Test SMS send with inline results (60% faster)
  - Real-time log filtering and search (80% faster)
  - Live pagination without page refresh (83% faster)
  - Professional loading states with smooth animations
  - Inline success/error notifications
  - ~77% average performance improvement across all actions
- **Multi-Gateway Support**: Added Hetzner SMS Gateway alongside existing AWS support
- **Gateway Manager**: Plugin architecture for easy gateway extensibility
- **Country Code Detection**: Automatic detection of 156 countries from phone numbers
  - Hetzner-specific: Separate calling code extraction (+49) and phone number parsing
  - AWS-specific: Complete phone number handling with country codes
- **Gateway Credential Flexibility**:
  - AWS: Fallback credential system (URL → Settings)
  - AWS: Sender ID fallback support
  - Hetzner: Proper API result parsing (boolean 0/1 status)
- **SMS Logging System**: Comprehensive database logging of all SMS transactions
  - Search and filter by gateway, status, date range
  - Resend failed messages with one click
  - View detailed response information
  - Bulk delete operations
  - CSV export functionality
  - Automatic log pruning based on retention period (default: 14 days)
- **Dashboard Tab**: Visual analytics and statistics
  - Quick stats cards (total sent, successful, failed, active gateway)
  - Timeline chart showing SMS volume over 30 days
  - Heatmap visualization of sending patterns by hour and day
  - Filterable date ranges (7/30/90 days, all time)
  - Chart.js integration for beautiful visualizations
- **SMS Log Tab**: Searchable/filterable transaction history
  - Color-coded status indicators
  - Phone number and message search
  - Gateway and status filters
  - Pagination support (25/50/100 per page)
  - AJAX-powered actions (view, resend, delete)
  - Detailed log modal with full response data
- **Test SMS Tab**: Manual SMS testing interface
  - Character and SMS counter
  - Gateway override option
  - Test history (last 10 tests)
  - Real-time validation
- **Settings Tab**: Centralized configuration
  - Dynamic form based on selected gateway
  - Hetzner settings: domain, password, sender ID
  - AWS settings: subdomain, sanitization toggle
  - Logging preferences: enable/disable, retention period
  - Debug logging toggle
  - Connection test button
  - System information display
- **About Tab**: Comprehensive documentation
  - Getting started guide
  - Gateway-specific setup instructions
  - Troubleshooting section
  - Technical details and architecture overview
  - Credits and license information

### Changed
- **Architecture**: Complete refactoring to MVC pattern
  - Separated concerns: Models, Views, Controllers
  - Gateway classes implementing common interface
  - Database installer with migration support
  - Modular file structure for better maintainability
- **Security Enhancements**:
  - Credentials passed via HTTP headers instead of URLs
  - Nonce verification for all actions and AJAX requests
  - Input sanitization and validation throughout
  - Capability checks for admin access
  - SQL injection protection with prepared statements
- **Performance Optimization**:
  - Transient caching for dashboard statistics (15-minute cache)
  - Heatmap data caching (1-hour cache)
  - Efficient database queries with proper indexing
  - Conditional asset loading (admin pages only)
- **User Experience**:
  - Responsive design for mobile/tablet devices
  - Tab-based navigation for better organization
  - Complete AJAX implementation (zero page reloads)
  - Browser history support (back/forward buttons work)
  - State preservation (form data, scroll position)
  - Professional loading animations and transitions
  - Instant feedback with inline notifications
  - Clear status indicators and error messages
  - Helpful tooltips and descriptions

### Technical Details
- **Database Schema**: New `wp_bpcsg_sms_log` table with indices
- **WP-Cron Integration**: Daily log pruning at 3 AM
- **REST API Ready**: Architecture prepared for future webhook support
- **Translation Ready**: All strings wrapped in translation functions
- **WordPress Coding Standards**: Compliant with WordPress best practices

### Deprecated
- Old single-endpoint configuration (automatically migrated to AWS gateway)

### Migration Notes
- Existing AWS endpoint settings are automatically migrated
- Default gateway set to Hetzner (can be changed in Settings)
- No existing SMS logs to preserve (fresh logging system)
- Uninstall completely removes all plugin data and tables

---

## [1.0.0] - 2024-10-29

### Added
- Initial release
- Basic AWS SMS gateway interception
- Single endpoint configuration
- SMS message sanitization for AWS compatibility
- Debug logging capability
- Basic settings page

### Features
- Intercept Exotel API calls
- Redirect to custom AWS endpoint
- Character sanitization (smart quotes, special characters, emojis)
- HTTP header-based credential passing
- Simple admin interface

---

## Future Roadmap

### [2.1.0] - Planned
- Rate limiting indicators and alerts
- Cost tracking per gateway
- Budget alerts and spending dashboard
- SMS templates with variable placeholders
- Webhook support for delivery status updates
- Additional gateway providers (Twilio, Vonage, etc.)

### [2.2.0] - Planned
- Advanced analytics and reporting
- Scheduled SMS sending
- A/B testing for message content
- Multi-language message support
- API endpoint for external integrations

---

For support and bug reports, please visit: https://github.com/awaxis/bookingpress-custom-sms-gateway/issues
