# Changelog

All notable changes to NexusGuard are documented here.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
Versioning follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.0.0] — 2026-01-01

### Added
- Initial public release
- All 50 US states with verified 2026 economic nexus thresholds
- Automatic threshold tracking: revenue and transaction count per state
- Dual-layer WooCommerce tax gating (primary rate filter + cart safety net)
- Email alerts at 60%, 75%, 90%, and 100% of threshold
- Separate alerts for revenue AND transaction count thresholds
- CC email field for accountant or bookkeeper
- Optional weekly compliance summary email
- Send Test Email button to verify delivery
- Marketplace sales distinction: FL, GA, IN, LA correctly exclude marketplace sales
- Transaction count removals: IL (Jan 2026), IN, IA, ME, WI, UT, WY, SD set to revenue-only
- Gross vs. taxable sales type per state
- Nutritional supplement exemption data — 12 states including MN (June 2025)
- SaaS/digital subscription exemption data for all states
- Home-rule state warnings: AK, AL, CO, IL
- Physical Nexus settings: home state + additional FBA warehouse states
- Auto-enforcement of physical nexus states on every daily evaluation
- Trailing nexus period setting (default 12 months)
- State override controls: Force ON, Force OFF, Auto
- WooCommerce tax rate CSV import and export
- Nexus threshold bulk CSV import for annual updates
- Per-state threshold editor with all 2026 compliance fields
- Full audit log with timestamps and event types
- Tools page: database stats, rebuild, re-evaluate, data purge
- System information panel (WP, WC, PHP versions, cron status)
- Data retention setting (default 7 years) with purge tool
- Unknown-state fail-safe behavior setting
- Non-US order behavior setting
- Which order statuses to track (Completed, Processing)
- Show/hide no-tax states in dashboard
- Currency symbol customization
- Cache TTL setting
- Debug mode with error_log output
- Dashboard and Settings quick links on Plugins page
- Plugin author and support links in plugin row meta
- `uninstall.php` cleanly removes all tables, options, cron, transients
- WooCommerce HPOS (High-Performance Order Storage) compatible
- Tested with WordPress 6.7 and WooCommerce 9.x
- GPL v2 licensed, 100% free

---

[1.0.0]: https://github.com/thevitaminshots/nexus-guard-for-woocommerce/releases/tag/v1.0.0
