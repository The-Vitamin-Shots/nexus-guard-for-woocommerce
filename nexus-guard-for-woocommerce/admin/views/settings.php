<?php
defined( 'ABSPATH' ) || exit;

// Quick helper to get option with fallback
function ntm_opt( $key, $default = '' ) {
    $val = get_option( $key );
    return ( $val === false ) ? $default : $val;
}
?>
<div class="wrap ntm-wrap">
    <div class="ntm-header">
        <div class="ntm-header-left">
            <h1>⚙️ <?php esc_html_e( 'Settings', 'nexus-guard-for-woocommerce' ); ?></h1>
            <span class="ntm-version">v<?php echo esc_html( UNTC_VERSION ); ?></span>
        </div>
    </div>

    <?php if ( isset( $_GET['saved'] ) ) : ?>
    <div class="notice notice-success is-dismissible"><p>✅ <?php esc_html_e( 'Settings saved successfully.', 'nexus-guard-for-woocommerce' ); ?></p></div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'ntm_settings' ); ?>
        <input type="hidden" name="action" value="ntm_save_settings">

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 1 — CORE PLUGIN CONTROL
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>🔌 <?php esc_html_e( 'Plugin Control', 'nexus-guard-for-woocommerce' ); ?></h2>

            <table class="form-table ntm-form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Enable Plugin', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ntm_plugin_enabled" value="1" <?php checked( ntm_opt( 'ntm_plugin_enabled', 1 ), 1 ); ?>>
                            <?php esc_html_e( 'Enable nexus tax gating (recommended)', 'nexus-guard-for-woocommerce' ); ?>
                        </label>
                        <p class="description">
                            <strong style="color:#16a34a;">✅ <?php esc_html_e( 'ON:', 'nexus-guard-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Tax is only charged in states with active nexus. All other states: zero tax.', 'nexus-guard-for-woocommerce' ); ?><br>
                            <strong style="color:#dc2626;">⛔ <?php esc_html_e( 'OFF:', 'nexus-guard-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Plugin bypassed entirely — WooCommerce charges tax everywhere (emergency off switch only).', 'nexus-guard-for-woocommerce' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Auto Mode', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ntm_auto_mode_default" value="1" <?php checked( ntm_opt( 'ntm_auto_mode_default', 1 ), 1 ); ?>>
                            <?php esc_html_e( 'Automatically activate/deactivate nexus when thresholds are crossed', 'nexus-guard-for-woocommerce' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'Keep this ON. The plugin watches your sales daily and switches tax collection the moment you cross any state threshold.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Unknown State', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <select name="ntm_fail_safe" class="regular-text">
                            <option value="charge"   <?php selected( ntm_opt( 'ntm_fail_safe', 'charge' ), 'charge' ); ?>><?php esc_html_e( 'Charge tax (conservative — recommended)', 'nexus-guard-for-woocommerce' ); ?></option>
                            <option value="nocharge" <?php selected( ntm_opt( 'ntm_fail_safe', 'charge' ), 'nocharge' ); ?>><?php esc_html_e( 'Do not charge tax', 'nexus-guard-for-woocommerce' ); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e( 'What to do if a customer state cannot be determined. "Charge tax" is safer for compliance.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Non-US Orders', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <select name="ntm_non_us_behavior" class="regular-text">
                            <option value="pass"  <?php selected( ntm_opt( 'ntm_non_us_behavior', 'pass' ), 'pass' ); ?>><?php esc_html_e( 'Pass through (let WooCommerce handle normally)', 'nexus-guard-for-woocommerce' ); ?></option>
                            <option value="block" <?php selected( ntm_opt( 'ntm_non_us_behavior', 'pass' ), 'block' ); ?>><?php esc_html_e( 'Block all tax (this plugin manages non-US too)', 'nexus-guard-for-woocommerce' ); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e( '"Pass through" recommended — this plugin is designed for US nexus only.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 2 — PHYSICAL NEXUS (most important for new stores)
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>🏢 <?php esc_html_e( 'Physical Nexus States', 'nexus-guard-for-woocommerce' ); ?></h2>
            <div class="ntm-info-box ntm-info-box-yellow">
                <strong>⚠️ <?php esc_html_e( 'This is the most important section for new stores.', 'nexus-guard-for-woocommerce' ); ?></strong><br>
                <?php esc_html_e( 'Physical nexus (office, warehouse, employees, Amazon FBA inventory) creates an immediate tax obligation regardless of sales amount. You must collect tax in these states from day one.', 'nexus-guard-for-woocommerce' ); ?>
            </div>
            <table class="form-table ntm-form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Home / Business State', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="text" name="ntm_business_state" value="<?php echo esc_attr( ntm_opt( 'ntm_business_state', '' ) ); ?>" class="small-text" maxlength="2" placeholder="CA" style="text-transform:uppercase">
                        <p class="description">
                            <?php esc_html_e( 'Enter your 2-letter state code (e.g. CA, TX, NY). This state will be automatically Force ON and always collect tax, regardless of sales amount.', 'nexus-guard-for-woocommerce' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Additional Physical Nexus States', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="text" name="ntm_physical_nexus_states" value="<?php echo esc_attr( ntm_opt( 'ntm_physical_nexus_states', '' ) ); ?>" class="regular-text" placeholder="TX, WA, PA">
                        <p class="description">
                            <?php esc_html_e( 'Comma-separated 2-letter state codes for states where you have physical nexus (Amazon FBA warehouses, other offices, employees). These will also be Force ON automatically.', 'nexus-guard-for-woocommerce' ); ?><br>
                            <strong><?php esc_html_e( 'How to find your Amazon FBA states:', 'nexus-guard-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Amazon Seller Central → Reports → Fulfillment → Inventory Ledger → check warehouse locations.', 'nexus-guard-for-woocommerce' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Trailing Nexus Period', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="number" name="ntm_trailing_nexus_months" value="<?php echo absint( ntm_opt( 'ntm_trailing_nexus_months', 12 ) ); ?>" class="small-text" min="0" max="24"> <?php esc_html_e( 'months', 'nexus-guard-for-woocommerce' ); ?>
                        <p class="description">
                            <?php esc_html_e( 'When your sales drop below a threshold, some states require you to keep collecting tax for this many months (trailing nexus). Set to 12 months unless your tax advisor says otherwise.', 'nexus-guard-for-woocommerce' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 3 — SALES MEASUREMENT
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>💰 <?php esc_html_e( 'Sales Measurement', 'nexus-guard-for-woocommerce' ); ?></h2>
            <table class="form-table ntm-form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Count Toward Threshold', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <select name="ntm_count_field" class="regular-text">
                            <option value="subtotal" <?php selected( ntm_opt( 'ntm_count_field', 'subtotal' ), 'subtotal' ); ?>><?php esc_html_e( 'Order Subtotal — product revenue only, before tax & shipping (recommended)', 'nexus-guard-for-woocommerce' ); ?></option>
                            <option value="total"    <?php selected( ntm_opt( 'ntm_count_field', 'subtotal' ), 'total' ); ?>><?php esc_html_e( 'Order Total — includes shipping (more conservative)', 'nexus-guard-for-woocommerce' ); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e( 'Most states define their threshold as gross sales revenue. "Subtotal" is the standard choice. Ask your accountant if unsure.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Marketplace Sales', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ntm_track_marketplace" value="1" <?php checked( ntm_opt( 'ntm_track_marketplace', 0 ), 1 ); ?>>
                            <?php esc_html_e( 'Count marketplace orders (Amazon, eBay) toward threshold globally', 'nexus-guard-for-woocommerce' ); ?>
                        </label>
                        <p class="description">
                            <?php esc_html_e( 'Most states require combining direct + marketplace sales. This is the global toggle. Note: FL, GA, IN, LA individually exclude marketplace sales regardless of this setting — those are configured per-state in Threshold Config.', 'nexus-guard-for-woocommerce' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Track Order Statuses', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="ntm_track_status_completed" value="1" <?php checked( ntm_opt( 'ntm_track_status_completed', 1 ), 1 ); ?>> <?php esc_html_e( 'Completed orders', 'nexus-guard-for-woocommerce' ); ?></label><br>
                        <label><input type="checkbox" name="ntm_track_status_processing" value="1" <?php checked( ntm_opt( 'ntm_track_status_processing', 1 ), 1 ); ?>> <?php esc_html_e( 'Processing orders', 'nexus-guard-for-woocommerce' ); ?></label><br>
                        <label><input type="checkbox" name="ntm_track_status_refunded" value="1" <?php checked( ntm_opt( 'ntm_track_status_refunded', 1 ), 1 ); ?>> <?php esc_html_e( 'Deduct refunds from totals', 'nexus-guard-for-woocommerce' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Recommended: track both Completed and Processing, and always deduct refunds.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 4 — ALERT EMAILS
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>📧 <?php esc_html_e( 'Alert Emails', 'nexus-guard-for-woocommerce' ); ?></h2>
            <p><?php esc_html_e( 'Nexus registration takes 1–4 weeks per state. Early alerts give you time to prepare.', 'nexus-guard-for-woocommerce' ); ?></p>
            <table class="form-table ntm-form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Primary Alert Email', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="email" name="ntm_alert_email" value="<?php echo esc_attr( ntm_opt( 'ntm_alert_email', get_option( 'admin_email' ) ) ); ?>" class="regular-text" required>
                        <p class="description"><?php esc_html_e( 'All nexus alerts go here. Tip: use a distribution list to reach multiple people.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'CC Email (optional)', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="email" name="ntm_alert_cc_email" value="<?php echo esc_attr( ntm_opt( 'ntm_alert_cc_email', '' ) ); ?>" class="regular-text" placeholder="accountant@example.com">
                        <p class="description"><?php esc_html_e( 'Optional. Carbon copy to your accountant or bookkeeper.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Alert Thresholds', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="ntm_alert_60" value="1" <?php checked( ntm_opt( 'ntm_alert_60', 1 ), 1 ); ?>> 🔔 <?php esc_html_e( '60% of threshold — early warning (recommended)', 'nexus-guard-for-woocommerce' ); ?></label><br><br>
                        <label><input type="checkbox" name="ntm_alert_75" value="1" <?php checked( ntm_opt( 'ntm_alert_75', 1 ), 1 ); ?>> ⚠️ <?php esc_html_e( '75% of threshold — begin registration', 'nexus-guard-for-woocommerce' ); ?></label><br><br>
                        <label><input type="checkbox" name="ntm_alert_90" value="1" <?php checked( ntm_opt( 'ntm_alert_90', 1 ), 1 ); ?>> 🚨 <?php esc_html_e( '90% of threshold — register immediately', 'nexus-guard-for-woocommerce' ); ?></label><br><br>
                        <label><input type="checkbox" name="ntm_alert_100" value="1" <?php checked( ntm_opt( 'ntm_alert_100', 1 ), 1 ); ?>> 🔴 <?php esc_html_e( 'Nexus activated (100%) — tax collection started', 'nexus-guard-for-woocommerce' ); ?> <strong><?php esc_html_e( '(always keep ON)', 'nexus-guard-for-woocommerce' ); ?></strong></label><br><br>
                        <label><input type="checkbox" name="ntm_alert_nexus_dropped" value="1" <?php checked( ntm_opt( 'ntm_alert_nexus_dropped', 1 ), 1 ); ?>> 📉 <?php esc_html_e( 'Nexus deactivated — sales dropped below threshold', 'nexus-guard-for-woocommerce' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Weekly Summary Email', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ntm_weekly_summary" value="1" <?php checked( ntm_opt( 'ntm_weekly_summary', 0 ), 1 ); ?>>
                            <?php esc_html_e( 'Send a weekly compliance summary email', 'nexus-guard-for-woocommerce' ); ?>
                        </label>
                        <br><br>
                        <label>
                            <?php esc_html_e( 'Send on:', 'nexus-guard-for-woocommerce' ); ?>
                            <select name="ntm_weekly_summary_day">
                                <?php
                                $days = array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' );
                                $cur  = ntm_opt( 'ntm_weekly_summary_day', 'monday' );
                                foreach ( $days as $day ) {
                                    printf(
                                        '<option value="%s" %s>%s</option>',
                                        esc_attr( $day ),
                                        selected( $cur, $day, false ),
                                        esc_html( ucfirst( $day ) )
                                    );
                                }
                                ?>
                            </select>
                        </label>
                        <p class="description"><?php esc_html_e( 'Weekly summary includes: active nexus states, states with recent sales, and approaching thresholds.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Test Alert Email', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <button type="button" id="ntm-test-email-btn" class="button button-secondary">📤 <?php esc_html_e( 'Send Test Email Now', 'nexus-guard-for-woocommerce' ); ?></button>
                        <span id="ntm-test-email-status" style="margin-left:10px; font-weight:600;"></span>
                        <p class="description"><?php esc_html_e( 'Sends a test alert to your primary email address to verify delivery.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 5 — DISPLAY PREFERENCES
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>🖥️ <?php esc_html_e( 'Display Preferences', 'nexus-guard-for-woocommerce' ); ?></h2>
            <table class="form-table ntm-form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Show No-Tax States', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ntm_show_no_tax_states" value="1" <?php checked( ntm_opt( 'ntm_show_no_tax_states', 1 ), 1 ); ?>>
                            <?php esc_html_e( 'Show OR, MT, DE, NH, AK in the dashboard table', 'nexus-guard-for-woocommerce' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'These states have no sales tax. Uncheck to hide them and focus only on taxable states.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Currency Symbol', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="text" name="ntm_currency_symbol" value="<?php echo esc_attr( ntm_opt( 'ntm_currency_symbol', '$' ) ); ?>" class="small-text" maxlength="5">
                        <p class="description"><?php esc_html_e( 'Symbol shown next to amounts in the dashboard. Default: $', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 6 — DATA & PRIVACY
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>🗄️ <?php esc_html_e( 'Data & Privacy', 'nexus-guard-for-woocommerce' ); ?></h2>
            <table class="form-table ntm-form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Data Retention', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="number" name="ntm_data_retention_years" value="<?php echo absint( ntm_opt( 'ntm_data_retention_years', 7 ) ); ?>" class="small-text" min="1" max="20"> <?php esc_html_e( 'years', 'nexus-guard-for-woocommerce' ); ?>
                        <p class="description">
                            <?php esc_html_e( 'Sales tracking records older than this are eligible for purging. Most US states require 3–7 years of tax records. Recommended: 7 years.', 'nexus-guard-for-woocommerce' ); ?><br>
                            <?php esc_html_e( 'Use the Tools page to manually trigger a data purge.', 'nexus-guard-for-woocommerce' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
            <div class="ntm-info-box">
                <strong>🔒 <?php esc_html_e( 'Privacy:', 'nexus-guard-for-woocommerce' ); ?></strong>
                <?php esc_html_e( 'This plugin stores only order IDs, state codes, and order amounts — no personal customer data. No data is ever sent to external servers. Everything stays in your WordPress database.', 'nexus-guard-for-woocommerce' ); ?>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 7 — ADVANCED
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>🔧 <?php esc_html_e( 'Advanced', 'nexus-guard-for-woocommerce' ); ?></h2>
            <table class="form-table ntm-form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Cache TTL', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <input type="number" name="ntm_cache_ttl_minutes" value="<?php echo absint( ntm_opt( 'ntm_cache_ttl_minutes', 60 ) ); ?>" class="small-text" min="1" max="1440"> <?php esc_html_e( 'minutes', 'nexus-guard-for-woocommerce' ); ?>
                        <p class="description"><?php esc_html_e( 'How long nexus status is cached per request. Default 60 minutes. Lower = more DB queries but fresher data. Keep at 60 unless you have a high-volume store.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Debug Mode', 'nexus-guard-for-woocommerce' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ntm_debug_mode" value="1" <?php checked( ntm_opt( 'ntm_debug_mode', 0 ), 1 ); ?>>
                            <?php esc_html_e( 'Enable debug logging to WordPress debug.log', 'nexus-guard-for-woocommerce' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'Only enable when troubleshooting. Logs nexus gate decisions and threshold evaluations. Keep OFF in production.', 'nexus-guard-for-woocommerce' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 8 — HOW IT WORKS (education)
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>💡 <?php esc_html_e( 'How This Plugin Works With WooCommerce', 'nexus-guard-for-woocommerce' ); ?></h2>
            <div class="ntm-info-box ntm-info-box-blue">
                <strong><?php esc_html_e( 'The tax gating flow:', 'nexus-guard-for-woocommerce' ); ?></strong><br><br>
                1. <?php esc_html_e( 'Customer enters their address at checkout', 'nexus-guard-for-woocommerce' ); ?><br>
                2. <?php esc_html_e( 'WooCommerce looks up tax rates for that state', 'nexus-guard-for-woocommerce' ); ?><br>
                3. <strong><?php esc_html_e( 'This plugin intercepts the lookup', 'nexus-guard-for-woocommerce' ); ?></strong><br>
                4. <?php esc_html_e( 'No nexus → returns zero rates → customer sees $0 tax', 'nexus-guard-for-woocommerce' ); ?><br>
                5. <?php esc_html_e( 'Nexus active → passes your CSV rates through → correct tax shown', 'nexus-guard-for-woocommerce' ); ?><br><br>
                <strong><?php esc_html_e( 'Result: One clean tax line. Correct amount. Automatic.', 'nexus-guard-for-woocommerce' ); ?></strong>
            </div>
            <div class="ntm-warning-box">
                ⚠️ <strong><?php esc_html_e( 'Do NOT disable WooCommerce tax entirely', 'nexus-guard-for-woocommerce' ); ?></strong> (WooCommerce → Settings → Tax → uncheck "Enable taxes").
                <?php esc_html_e( 'If you disable WC tax, no tax will show even for nexus-active states. Keep WC tax ON and let this plugin control when it applies.', 'nexus-guard-for-woocommerce' ); ?>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 9 — LEGAL DISCLAIMER
        ════════════════════════════════════════════════════════════ -->
        <div class="ntm-card-block">
            <h2>⚖️ <?php esc_html_e( 'Legal Notes', 'nexus-guard-for-woocommerce' ); ?></h2>
            <div class="ntm-info-box ntm-info-box-yellow">
                <strong><?php esc_html_e( 'This plugin is a compliance tool, not a legal guarantee.', 'nexus-guard-for-woocommerce' ); ?></strong>
                <ul>
                    <li><?php esc_html_e( 'When nexus triggers in a state, register with that state\'s Department of Revenue before remitting collected tax.', 'nexus-guard-for-woocommerce' ); ?></li>
                    <li><?php esc_html_e( 'Amazon FBA: inventory in Amazon warehouses = physical nexus. Use the Physical Nexus States setting above.', 'nexus-guard-for-woocommerce' ); ?></li>
                    <li><?php esc_html_e( 'Trailing nexus: some states require 12 months of continued collection after dropping below threshold.', 'nexus-guard-for-woocommerce' ); ?></li>
                    <li><?php esc_html_e( 'Thresholds change. Review TaxJar or Avalara annually and update via Threshold Config.', 'nexus-guard-for-woocommerce' ); ?></li>
                    <li><?php esc_html_e( 'This plugin does not file tax returns. Collecting tax and remitting it is your responsibility.', 'nexus-guard-for-woocommerce' ); ?></li>
                </ul>
            </div>
        </div>

        <p class="submit">
            <button type="submit" class="button button-primary button-large">💾 <?php esc_html_e( 'Save All Settings', 'nexus-guard-for-woocommerce' ); ?></button>
        </p>
    </form>
</div>
