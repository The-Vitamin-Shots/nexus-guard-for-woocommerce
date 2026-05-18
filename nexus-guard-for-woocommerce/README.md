# NexusGuard — US Sales Tax Nexus Compliance for WooCommerce

[![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)](https://thevitaminshots.com/plugins)
[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759b.svg)](https://wordpress.org)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-6.0%2B-96588a.svg)](https://woocommerce.com)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-8892be.svg)](https://php.net)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Free Forever](https://img.shields.io/badge/price-free%20forever-green.svg)](https://thevitaminshots.com/plugins)

> **Stop overtaxing WooCommerce customers. Never miss a US sales tax nexus threshold. Stay compliant across all 50 states — automatically.**

Built by [The Vitamin Shots](https://thevitaminshots.com) — a US-based DTC vitamin supplement brand.
More free plugins at **[thevitaminshots.com/plugins](https://thevitaminshots.com/plugins)**.

---

## The Problem This Solves

Since the 2018 US Supreme Court ruling (*South Dakota v. Wayfair*), every state with a sales tax can require your WooCommerce store to collect and remit tax — **but only once you cross their economic nexus threshold**.

Most stores make one of two mistakes:

| ❌ Mistake | Result |
|---|---|
| Charge tax to everyone everywhere | Illegal overtaxing — customers overpay, you face compliance risk |
| Ignore sales tax completely | Back-taxes, penalties, interest from state revenue departments |

**NexusGuard fixes both problems automatically and for free.**

---

## How It Works

```
Customer checks out
        ↓
NexusGuard checks: does this state have active nexus?
        ↓
NO nexus → returns zero tax rates → customer pays $0 tax  ✅
        ↓
YES nexus → passes your CSV rates through → correct tax applied  ✅
```

In the background, NexusGuard:
- Tracks your cumulative sales revenue and transaction count per state
- Compares against each state's current threshold (all 50 states, 2026 data)
- Automatically activates tax collection the moment you cross a threshold
- Emails you at 60%, 75%, 90%, and 100% so you have time to register

---

## Features

### 🛡️ Smart Tax Gating
- Hooks directly into WooCommerce's tax rate lookup — intercepts before any rate applies
- Dual-layer safety: primary rate filter + cart total secondary check
- Works alongside **any** existing tax rate source: manual CSV, TaxJar, Avalara, etc.
- Never creates duplicate tax lines — always one clean line at checkout
- WooCommerce HPOS (High-Performance Order Storage) compatible

### 📊 Full Compliance Dashboard
- All 50 states with real-time nexus status
- **Dual progress bars** per state: revenue % and transaction count %
- Color-coded: Active Nexus, 90%+ Urgent, 75%+ Warning, 60%+ Watch, Below Threshold
- Force ON / Force OFF override per state
- Direct registration links for all 50 state Departments of Revenue

### 📅 2026-Accurate Threshold Data
- All 50 states with verified 2026 economic nexus thresholds
- Marketplace exclusion: FL, GA, IN, LA exclude marketplace sales per state law
- Transaction count removals: IL (Jan 2026), IN, IA, ME, WI, UT, WY, SD — revenue only
- Gross vs. taxable sales type per state (CT, FL, PA, VT, WI use taxable-only)
- Nutritional supplement exemptions: CT, FL, KS, MD, MI, **MN (new June 2025)**, NJ, NY, TX, VT, WV, WY
- SaaS/digital subscription exemption data for all states
- Home-rule warnings: AK, AL, CO, IL

### 🔔 Early Warning Email System
- Configurable alerts at **60%, 75%, 90%, and 100%** of threshold
- Separate alerts for both revenue AND transaction count thresholds
- CC email field for your accountant or bookkeeper
- Optional weekly compliance summary email
- **Send Test Email** button to verify delivery before going live

### 🏢 Physical Nexus Automation
- Set your home state once → automatically Force ON forever
- Enter Amazon FBA warehouse states → auto Force ON, always enforced
- Runs daily to ensure no physical nexus state is ever missed

### 📂 CSV Import / Export
- Import WooCommerce tax rates (standard WooCommerce CSV format)
- Export current rates as backup before any update
- Bulk import nexus thresholds for annual updates
- Sourcing guide included: where to download free tax rate CSVs

### ⚙️ 25+ Configurable Settings
- Unknown-state behavior: charge tax or skip (fail-safe setting)
- Non-US order handling
- Which order statuses to track (Completed, Processing, etc.)
- Data retention period (default 7 years)
- Cache TTL
- Debug mode with `error_log` output
- Currency symbol customization
- Show/hide no-tax states in dashboard

### 🔧 Tools & Data
- One-click rebuild from full order history
- Re-evaluate all states without deleting data
- Purge old data with configurable retention
- Database statistics panel
- Full system information (WP version, WC version, PHP, cron status)

### 📋 Audit Log
- Every nexus status change logged with timestamp and reason
- Tracks admin overrides, threshold crossings, deactivations

---

## Installation

**Via WordPress Admin:**
1. Download the [latest release](https://github.com/thevitaminshots/nexus-guard-for-woocommerce/releases)
2. Go to **WordPress Admin → Plugins → Add New → Upload Plugin**
3. Upload the ZIP file and click **Activate**

**Via Composer / Git:**
```bash
cd wp-content/plugins
git clone https://github.com/thevitaminshots/nexus-guard-for-woocommerce.git
```

**First-time setup:**
```
1. Go to NexusGuard in your WordPress admin sidebar
2. Click "Rebuild Sales Data" to scan your order history
3. Settings → Physical Nexus → enter your home state (e.g. CA)
4. Enter any Amazon FBA warehouse states
5. Set your alert email address
6. Done — dashboard shows your live nexus status
```

---

## Requirements

| Requirement | Minimum |
|---|---|
| WordPress | 5.8+ |
| WooCommerce | 6.0+ |
| PHP | 7.4+ |
| MySQL | 5.6+ |

---

## Shortcode / Usage

NexusGuard works silently in the background — no shortcodes needed. Simply install, configure, and it gates all WooCommerce tax automatically.

**Add shortcode to display a nexus status widget (optional):**
```
[nexusguard_status]
```

---

## File Structure

```
nexus-guard-for-woocommerce/
├── nexus-guard-for-woocommerce.php   # Main plugin bootstrap
├── uninstall.php                      # Clean removal of all data
├── readme.txt                         # WordPress.org readme
├── includes/
│   ├── data-thresholds.php            # All 50 states, 2026 thresholds
│   ├── class-ntm-installer.php        # DB tables, activation defaults
│   ├── class-ntm-tracker.php          # Order tracking by state
│   ├── class-ntm-evaluator.php        # Threshold comparison engine
│   ├── class-ntm-gate.php             # WooCommerce tax rate interceptor
│   ├── class-ntm-alerts.php           # Email alert system
│   └── class-ntm-csv-importer.php     # CSV import/export
├── admin/
│   ├── class-ntm-admin.php            # Admin menus, AJAX, handlers
│   ├── views/
│   │   ├── dashboard.php              # Main compliance dashboard
│   │   ├── settings.php               # All 25+ settings
│   │   ├── thresholds.php             # Per-state threshold editor
│   │   ├── csv-import.php             # CSV import UI
│   │   ├── tools.php                  # Data tools
│   │   └── audit.php                  # Audit log
│   └── assets/
│       ├── ntm-admin.css              # Dashboard styles
│       └── ntm-admin.js               # Dashboard JS (modal, AJAX, search)
└── languages/                         # Translation files (.pot)
```

---

## Screenshots

### Main Dashboard
All 50 states with dual progress bars (revenue + transactions), nexus status, and override controls.

### Active Nexus Panel
States where tax is being collected, with direct registration links.

### Settings — Physical Nexus
Enter your home state and Amazon FBA states for automatic Force ON enforcement.

### Threshold Configuration
Per-state threshold editor showing supplement exemptions, SaaS exemptions, marketplace rules.

---

## Developer Hooks

```php
// Fire when nexus activates in a state
add_action( 'ntm_nexus_status_changed', function( $state_code, $active ) {
    if ( $active ) {
        // E.g. notify your accountant via Slack
    }
}, 10, 2 );

// Modify threshold data before it is used
add_filter( 'ntm_state_thresholds', function( $thresholds ) {
    // Override a specific state
    $thresholds['TX']['threshold_revenue'] = 500000;
    return $thresholds;
} );
```

---

## FAQ

**Does this replace my existing WooCommerce tax plugin?**
No. NexusGuard works alongside it. Your existing setup handles the rate. NexusGuard controls whether tax applies at all.

**My customers were being charged tax everywhere. Why?**
WooCommerce charges tax to everyone by default. NexusGuard intercepts the rate lookup and returns zero rates for non-nexus states.

**I use Amazon FBA. What do I do?**
Go to Settings → Physical Nexus States and list all states where Amazon stores your inventory. Find them in Amazon Seller Central → Reports → Fulfillment → Inventory Ledger.

**Is the threshold data accurate for 2026?**
Yes. Includes IL transaction count removal (Jan 2026), MN supplement exemption (June 2025), and all other 2025/2026 law changes.

**Is this GDPR compliant?**
Yes. NexusGuard stores only order IDs, state codes, and dollar amounts. No personal customer data. Nothing leaves your server.

---

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for full version history.

---

## Contributing

Contributions are welcome! Please read [CONTRIBUTING.md](CONTRIBUTING.md) first.

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/my-feature`
3. Commit your changes: `git commit -m 'Add: my feature description'`
4. Push: `git push origin feature/my-feature`
5. Open a Pull Request

---

## Related Projects

All open-source tools by [The Vitamin Shots](https://thevitaminshots.com/plugins):

| Project | Language | Description |
|---|---|---|
| [TVS Birthday Emailer](https://github.com/thevitaminshots/tvs-birthday-emailer) | Python | Automated birthday emails for WooCommerce customers |
| [TVS Wellness Quiz](https://github.com/thevitaminshots/tvs-wellness-quiz) | PHP | Lead-gen product recommendation quiz for WooCommerce |
| More plugins | — | [thevitaminshots.com/plugins](https://thevitaminshots.com/plugins) |

---

## License

GPL-2.0-or-later. See [LICENSE](LICENSE) for full text.

This plugin is **100% free** — no premium tier, no feature locks, no upsells.

---

## Support

- 🐛 **Bug reports:** [Open an issue](https://github.com/thevitaminshots/nexus-guard-for-woocommerce/issues)
- 💬 **Questions:** [Discussions](https://github.com/thevitaminshots/nexus-guard-for-woocommerce/discussions)
- 🌐 **Author website:** [thevitaminshots.com](https://thevitaminshots.com)
- 🔌 **All plugins:** [thevitaminshots.com/plugins](https://thevitaminshots.com/plugins)

---

*Built with ❤️ by [The Vitamin Shots](https://thevitaminshots.com) — free, open source, forever.*
