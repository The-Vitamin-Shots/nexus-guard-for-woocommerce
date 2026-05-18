=== NexusGuard — US Sales Tax Nexus Compliance for WooCommerce ===
Contributors: thevitaminshots
Tags: woocommerce, sales tax, economic nexus, nexus compliance, usa tax
Requires at least: 5.8
Tested up to: 6.7
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically tracks US economic nexus thresholds across all 50 states and gates WooCommerce tax collection to only where you are legally required. Free forever.

== Description ==

**Stop overtaxing your customers. Never miss a nexus threshold. Stay compliant across all 50 US states — automatically.**

Since the 2018 US Supreme Court ruling in *South Dakota v. Wayfair*, every state with a sales tax can require your online store to collect and remit tax — but **only once you cross their economic nexus threshold**. Most WooCommerce stores either charge tax to everyone (overtaxing customers illegally) or ignore it entirely (risking back-taxes and penalties).

NexusGuard fixes this automatically and for free.

= How It Works =

1. NexusGuard silently tracks your revenue and transaction count by state from every WooCommerce order
2. It compares those totals against each state's current nexus threshold (all 50 states, 2026 data)
3. At checkout — if the customer's state has no active nexus: **zero tax charged**
4. If nexus is active: your existing WooCommerce tax rates apply normally
5. When you approach a threshold: **early warning emails** give you time to register
6. When you cross the threshold: **nexus activates automatically**, tax collection begins instantly

No manual work. No missed thresholds. No overtaxing.

= ✨ Core Features =

**Smart Tax Gating**
* Hooks directly into WooCommerce's tax rate lookup — intercepts before any rate is applied
* Zero tax for non-nexus states — customers are never overcharged
* Dual-layer safety net: primary gate + secondary cart-total check
* Works with any existing WooCommerce tax rate source (CSV, TaxJar, Avalara, manual)
* Never adds duplicate tax lines — one clean line at checkout, always
* Supports WooCommerce High-Performance Order Storage (HPOS)

**Full Compliance Dashboard**
* All 50 states shown with real-time nexus status
* Dual progress bars per state: revenue % AND transaction count %
* Color-coded alerts: Active Nexus (red), 90%+, 75%+, 60%+ Watch, Below Threshold
* Force ON/OFF override per state for physical nexus situations
* Direct registration links for all 50 state Departments of Revenue

**2026-Accurate Threshold Data**
* All 50 states with verified 2026 economic nexus thresholds
* Marketplace sales distinction — FL, GA, IN, LA correctly exclude marketplace sales
* Transaction count removals — IL (Jan 2026), IN, IA, ME, WI, UT, WY, SD set to revenue-only
* Gross vs. taxable sales type per state (CT, FL, PA, VT, WI use taxable-only)
* Nutritional supplement exemption data (CT, FL, KS, MD, MI, MN, NJ, NY, TX, VT, WV, WY)
* SaaS/digital subscription exemption data per state
* Home-rule state warnings (AK, AL, CO, IL)

**Early Warning Email System**
* Configurable alerts at 60%, 75%, 90%, and 100% of threshold
* Separate alerts for revenue AND transaction count thresholds
* CC email for your accountant or bookkeeper
* Weekly compliance summary email (optional)
* Send Test Email button to verify delivery
* Detailed alerts include: registration links, remaining headroom, action steps

**Physical Nexus Automation**
* Set your home state once — automatically Force ON forever
* List Amazon FBA warehouse states — auto Force ON, always
* Never forget to enable tax where you legally must

**CSV Import / Export**
* Import WooCommerce tax rates CSV (standard WooCommerce format)
* Export current rates for backup before updates
* Import nexus threshold updates in bulk
* Full sourcing guide: where to download free tax rate CSVs

**Threshold Configuration**
* Edit any state's threshold directly in the admin
* Measurement period: calendar year, trailing 12 months, 4 quarters, prior year
* Marketplace exclusion toggle per state
* Supplement and SaaS exemption flags
* Bulk CSV import for annual threshold updates

**Tools & Data Management**
* One-click sales data rebuild from full order history
* Re-evaluate all states without deleting data
* Purge old data with configurable retention period (default: 7 years)
* Full system information panel
* Database statistics: orders tracked, records, audit events

**Audit Log**
* Every nexus status change logged with timestamp and reason
* Track admin overrides, threshold crossings, drops
* Paginated log for large histories

= 🆓 100% Free =

NexusGuard is completely free. All features are available to everyone, forever. No premium tier, no feature locks, no upsells.

= 🔒 Privacy-First =

NexusGuard stores only order IDs, state codes, and order amounts — never personal customer data. Zero data is sent to external servers. Everything lives in your WordPress database.

= ⚠️ Important Notes =

* **Requires WooCommerce** — NexusGuard gates WooCommerce's tax system; it does not replace it
* **Physical nexus is immediate** — if you have an office, warehouse, or Amazon FBA inventory in a state, use the Physical Nexus settings to Force ON those states from day one
* **This plugin collects tax; you must remit it** — when nexus activates, register with that state's Department of Revenue before remitting collected amounts
* **Thresholds change** — verify annually with TaxJar, Avalara, or your CPA. Update via the Threshold Config page
* **Not legal advice** — always consult a US sales tax professional for your specific situation

== Installation ==

**Automatic:**
1. Go to WordPress Admin → Plugins → Add New
2. Search for "NexusGuard"
3. Click Install Now, then Activate

**Manual:**
1. Download the ZIP file
2. Go to WordPress Admin → Plugins → Add New → Upload Plugin
3. Upload the ZIP, click Install Now, then Activate

**First-time setup:**
1. Go to **NexusGuard** in your WordPress admin sidebar
2. Click **Rebuild Sales Data** to scan your order history
3. Go to **Settings → Physical Nexus** and enter your home state
4. Set any Amazon FBA warehouse states in Physical Nexus States
5. Configure your alert email address
6. Review the dashboard — active nexus states are ready immediately

== Frequently Asked Questions ==

= Does this replace my existing WooCommerce tax plugin? =
No. NexusGuard works alongside it. Your existing setup (CSV, TaxJar, Avalara, etc.) handles the tax *rate*. NexusGuard controls *whether* tax applies at all based on nexus status.

= My customers were being taxed in states where I had no legal obligation. Why? =
WooCommerce charges tax to everyone by default based on whatever rates are in its database. NexusGuard intercepts the tax rate lookup and returns zero rates for states where you don't have nexus. This is the fix.

= What is economic nexus? =
The legal connection that gives a state the right to require you to collect sales tax. Economic nexus is triggered by hitting a state's revenue or transaction threshold. Before you hit it, you have zero obligation to collect tax in that state.

= I have Amazon FBA. What do I do? =
Amazon FBA stores your inventory in warehouses across multiple states. Each of those states has immediate physical nexus for you regardless of sales amount. Go to Settings → Physical Nexus States and list them all. Find your FBA states in Amazon Seller Central → Reports → Fulfillment → Inventory Ledger.

= Does this work for supplement products? =
Yes. NexusGuard tracks which states exempt nutritional supplements (CT, FL, KS, MD, MI, MN, NJ, NY, TX, VT, WV, WY). However, configuring WooCommerce product tax classes to match those exemptions is your responsibility.

= What happens when nexus triggers? =
NexusGuard automatically enables tax collection for that state and sends you an urgent email with registration instructions and a direct link to that state's Department of Revenue. You need to register before remitting collected tax.

= Is the threshold data up to date? =
Yes — the plugin ships with verified 2026 threshold data for all 50 states including 2025/2026 law changes (IL removing transaction count Jan 2026, MN supplement exemption June 2025, etc.). Thresholds change annually — verify with TaxJar or Avalara each year and update via the Threshold Config page.

= Does this handle non-US orders? =
NexusGuard is designed for US nexus only. Non-US orders pass through to WooCommerce's normal tax handling (configurable in Settings).

= Is NexusGuard GDPR compliant? =
Yes. NexusGuard only stores order IDs, state codes, and dollar amounts. No personal data (name, email, address) is stored in its tables. No data leaves your server.

= Does this work with WooCommerce subscriptions? =
Yes. Any order processed through WooCommerce — including subscription renewals — is tracked and counted toward state thresholds.

= Can I use this on a multisite? =
Yes. NexusGuard runs per-site. Each site manages its own nexus thresholds and sales data independently.

== Screenshots ==

1. **Main Dashboard** — All 50 states with dual progress bars (revenue + transactions), nexus status, and override controls.
2. **Active Nexus Panel** — States where tax is being collected, with direct registration links.
3. **Warning Panel** — States at 60%+ of threshold with time to prepare before crossing.
4. **Settings — Physical Nexus** — Enter your home state and FBA warehouse states for automatic Force ON.
5. **Settings — Email Alerts** — Configure thresholds, CC email, weekly summary, and test email.
6. **Threshold Configuration** — Edit per-state thresholds with supplement/SaaS exemptions and marketplace rules.
7. **CSV Import** — Import WooCommerce tax rates with sourcing guide.
8. **Tools & Data** — Database stats, rebuild, re-evaluate, and data purge.
9. **Audit Log** — Complete timestamped history of all nexus status changes.

== Changelog ==

= 1.0.0 =
* Initial public release.
* All 50 states with verified 2026 economic nexus thresholds.
* Automatic threshold tracking: revenue and transaction counts per state.
* Dual-layer WooCommerce tax gating (primary filter + cart safety net).
* Email alerts at 60%, 75%, 90%, 100% — revenue and transaction count.
* CC email support for accountant/bookkeeper.
* Weekly compliance summary email.
* Send Test Email button.
* Marketplace sales distinction for FL, GA, IN, LA.
* Transaction count removals: IL (Jan 2026), IN, IA, ME, WI, UT, WY, SD.
* Supplement exemption data for 12 states (including MN June 2025).
* SaaS exemption data for all states.
* Home-rule state warnings (AK, AL, CO, IL).
* Physical Nexus auto-enforcement: home state + FBA states.
* Trailing nexus period setting.
* State override controls: Force ON, Force OFF, Auto.
* WooCommerce tax rate CSV import and export.
* Nexus threshold bulk CSV import.
* Per-state threshold editor with all 2026 compliance fields.
* Full audit log with timestamps and event types.
* Tools page: database stats, rebuild, re-evaluate, data purge.
* System information panel.
* Data retention setting (default 7 years) with purge tool.
* Debug mode with error_log output.
* Unknown-state fail-safe behavior setting.
* Non-US order behavior setting.
* Show/hide no-tax states in dashboard.
* Currency symbol customization.
* Cache TTL setting.
* WooCommerce HPOS compatible.
* Dashboard and Settings links on Plugins page.
* Plugin support and author links in plugin row meta.
* Tested with WordPress 6.7 and WooCommerce 9.x.
* GPL v2 licensed, 100% free.

== Upgrade Notice ==

= 1.0.0 =
Initial release.

== Privacy Policy ==

NexusGuard for WooCommerce does not collect, store, or transmit any personal data. It stores only non-personal transactional data: WooCommerce order IDs, 2-letter US state codes, and order dollar amounts. No personal customer information (name, email, address, IP) is stored in NexusGuard's database tables. No data is sent to external servers, third-party services, or the plugin author. All data is stored exclusively in your own WordPress database and can be removed via the Tools page or by deleting the plugin.
