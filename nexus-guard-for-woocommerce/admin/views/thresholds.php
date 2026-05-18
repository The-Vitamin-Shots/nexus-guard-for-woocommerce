<?php
defined( 'ABSPATH' ) || exit;
global $wpdb;
$states = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}ntm_state_config ORDER BY state_name ASC" );
$edit_state = isset($_GET['edit']) ? strtoupper(sanitize_text_field($_GET['edit'])) : null;
$edit_cfg   = $edit_state ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ntm_state_config WHERE state_code = %s", $edit_state)) : null;

// Summary counts for compliance callouts
$supplement_exempt_states = array_filter($states, function($s){ return $s->supplement_exempt; });
$saas_exempt_states       = array_filter($states, function($s){ return $s->saas_exempt; });
$marketplace_excl_states  = array_filter($states, function($s){ return $s->marketplace_excluded; });
$ignore_txn_states        = array_filter($states, function($s){ return $s->ignore_txn_threshold; });
$home_rule_states         = array_filter($states, function($s){ return $s->home_rule; });
?>
<div class="wrap ntm-wrap">
    <div class="ntm-header">
        <h1>⚖️ Threshold Config &amp; 2026 Compliance Data</h1>
    </div>

    <?php if ( isset($_GET['saved']) ) : ?>
    <div class="notice notice-success is-dismissible"><p>✅ Threshold for <strong><?php echo esc_html($_GET['saved']); ?></strong> updated.</p></div>
    <?php endif; ?>

    <?php if ( $edit_cfg ) : ?>
    <div class="ntm-card-block">
        <h2>Edit: <?php echo esc_html($edit_cfg->state_name); ?> (<?php echo esc_html($edit_cfg->state_code); ?>)</h2>
        <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
            <?php wp_nonce_field('ntm_update_threshold'); ?>
            <input type="hidden" name="action" value="ntm_update_threshold">
            <input type="hidden" name="state_code" value="<?php echo esc_attr($edit_cfg->state_code); ?>">
            <table class="form-table ntm-form-table">
                <tr>
                    <th>Revenue Threshold ($)</th>
                    <td><input type="number" name="threshold_revenue" value="<?php echo esc_attr($edit_cfg->threshold_revenue); ?>" min="0" step="1000" class="regular-text" required>
                    <p class="description">Most states: $100,000. CA/TX: $500,000. NY: $500,000. AL/MS: $250,000.</p></td>
                </tr>
                <tr>
                    <th>Transaction Threshold</th>
                    <td><input type="number" name="threshold_txn" value="<?php echo esc_attr($edit_cfg->threshold_txn); ?>" min="0" class="small-text">
                    <p class="description">0 = no transaction threshold. Most states have removed this.</p></td>
                </tr>
                <tr>
                    <th>Ignore Transaction Count</th>
                    <td><label><input type="checkbox" name="ignore_txn_threshold" <?php checked($edit_cfg->ignore_txn_threshold,1); ?>> This state has officially removed the transaction count threshold (IL, IN, IA, ME, UT, WI, WY, SD)</label></td>
                </tr>
                <tr>
                    <th>Threshold Logic</th>
                    <td><label><input type="checkbox" name="txn_and_logic" <?php checked($edit_cfg->txn_and_logic,1); ?>> Require BOTH revenue AND transactions (AND logic — only NY and CT)</label></td>
                </tr>
                <tr>
                    <th>Measurement Period</th>
                    <td><select name="measurement" class="regular-text">
                        <option value="calendar_year" <?php selected($edit_cfg->measurement,'calendar_year'); ?>>Calendar Year (current + prior)</option>
                        <option value="trailing_12"   <?php selected($edit_cfg->measurement,'trailing_12'); ?>>Trailing 12 Months</option>
                        <option value="prior_year"    <?php selected($edit_cfg->measurement,'prior_year'); ?>>Prior Year Only</option>
                        <option value="4_quarters"    <?php selected($edit_cfg->measurement,'4_quarters'); ?>>4 Sales Tax Quarters (NY)</option>
                    </select></td>
                </tr>
                <tr>
                    <th>Sales Count Type</th>
                    <td><select name="threshold_sales_type" class="regular-text">
                        <option value="gross"   <?php selected($edit_cfg->threshold_sales_type,'gross'); ?>>Gross Sales (includes exempt/wholesale) — most states</option>
                        <option value="taxable" <?php selected($edit_cfg->threshold_sales_type,'taxable'); ?>>Taxable Sales Only — CT, FL, PA, VT, WI</option>
                    </select>
                    <p class="description">Whether gross or taxable-only sales count toward the nexus threshold.</p></td>
                </tr>
                <tr>
                    <th>Marketplace Sales</th>
                    <td><label><input type="checkbox" name="marketplace_excluded" <?php checked($edit_cfg->marketplace_excluded,1); ?>> EXCLUDE marketplace sales from threshold (FL, GA, IN, LA only)</label>
                    <p class="description">When checked, only WooCommerce direct sales count. Amazon/marketplace sales are ignored for this state's threshold calculation.</p></td>
                </tr>
                <tr>
                    <th>Supplement Exempt</th>
                    <td><label><input type="checkbox" name="supplement_exempt" <?php checked($edit_cfg->supplement_exempt,1); ?>> Nutritional supplements are tax-exempt in this state</label>
                    <p class="description">Exempt states (2026): CT, FL, KS, MD, MI, MN (new Jun 2025), NJ, NY, TX, VT, WV, WY</p></td>
                </tr>
                <tr>
                    <th>SaaS Exempt</th>
                    <td><label><input type="checkbox" name="saas_exempt" <?php checked($edit_cfg->saas_exempt,1); ?>> SaaS / digital subscriptions are tax-exempt in this state</label></td>
                </tr>
                <tr>
                    <th>Home Rule</th>
                    <td><label><input type="checkbox" name="home_rule" <?php checked($edit_cfg->home_rule,1); ?>> This state has home-rule cities/counties requiring separate local registration</label>
                    <p class="description">AK, AL, CO, IL — may need to register with individual municipalities.</p></td>
                </tr>
                <tr>
                    <th>Notes</th>
                    <td><textarea name="notes" rows="3" class="large-text"><?php echo esc_textarea($edit_cfg->notes); ?></textarea></td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary">💾 Save</button>
                <a href="<?php echo esc_url( admin_url('admin.php?page=ntm-thresholds') ); ?>" class="button">Cancel</a>
            </p>
        </form>
    </div>
    <?php endif; ?>

    <!-- ─── 2026 Compliance Callout Boxes ──────────────────────── -->
    <div class="ntm-card-block">
        <h2>📋 2026 Compliance Summary — Key Rules for Your Business</h2>

        <div class="ntm-supplement-states">
            <strong>💊 Nutritional Supplements — Tax EXEMPT in These States (2026):</strong>
            <?php foreach($supplement_exempt_states as $s): ?>
            <span class="ntm-badge ntm-badge-exempt"><?php echo esc_html($s->state_code); ?> – <?php echo esc_html($s->state_name); ?></span>
            <?php endforeach; ?>
            <br><small style="color:#6b7280; margin-top:4px; display:block;">MN joined this list as of June 30, 2025. When nexus is active in these states, your supplements may be exempt from tax — verify with your tax advisor and configure WooCommerce product tax classes accordingly.</small>
        </div>

        <div class="ntm-saas-states">
            <strong>💻 SaaS / Digital Subscriptions — Tax EXEMPT in These States (2026):</strong>
            <?php foreach($saas_exempt_states as $s): ?>
            <span class="ntm-badge ntm-badge-exempt"><?php echo esc_html($s->state_code); ?></span>
            <?php endforeach; ?>
            <br><small style="color:#6b7280; margin-top:4px; display:block;">Relevant for BotDolphin subscriptions. IL and MD/OH have conditional taxability (B2B vs B2C differences).</small>
        </div>

        <div class="ntm-supplement-states">
            <strong>🏪 Marketplace Sales EXCLUDED from Threshold (Count Direct Sales Only):</strong>
            <?php foreach($marketplace_excl_states as $s): ?>
            <span class="ntm-badge ntm-badge-mktplace-excl"><?php echo esc_html($s->state_code); ?> – <?php echo esc_html($s->state_name); ?></span>
            <?php endforeach; ?>
            <br><small style="color:#6b7280; margin-top:4px; display:block;">For FL, GA, IN, LA: only your WooCommerce direct sales count toward the threshold. Amazon/marketplace sales are excluded from the calculation for individual sellers.</small>
        </div>

        <div class="ntm-supplement-states">
            <strong>⚡ Transaction Count REMOVED — Revenue Only (2026):</strong>
            <?php foreach($ignore_txn_states as $s): ?>
            <span class="ntm-badge ntm-badge-ignore-txn"><?php echo esc_html($s->state_code); ?></span>
            <?php endforeach; ?>
            <br><small style="color:#6b7280; margin-top:4px; display:block;">These states now trigger nexus on dollar threshold only. Transaction counts are ignored in the plugin logic for these states. IL removed its 200-transaction rule January 1, 2026.</small>
        </div>

        <div class="ntm-supplement-states">
            <strong>🏛️ Home Rule States — May Need City/County Registration Too:</strong>
            <?php foreach($home_rule_states as $s): ?>
            <span class="ntm-badge ntm-badge-home-rule"><?php echo esc_html($s->state_code); ?> – <?php echo esc_html($s->state_name); ?></span>
            <?php endforeach; ?>
            <br><small style="color:#6b7280; margin-top:4px; display:block;">Registering at the state level may not be enough. In AK (local only), CO (Denver, Aurora, etc.), AL, and IL (Chicago), individual cities or counties may require separate registrations.</small>
        </div>
    </div>

    <!-- ─── Full State Table ──────────────────────────────────── -->
    <div class="ntm-card-block">
        <h2>All State Thresholds — Full 2026 Data</h2>
        <table class="ntm-table widefat" style="font-size:12px;">
            <thead>
                <tr>
                    <th>State</th>
                    <th>Revenue</th>
                    <th>Txn</th>
                    <th>Sales Type</th>
                    <th>Marketplace</th>
                    <th>Supplement</th>
                    <th>SaaS</th>
                    <th>Home Rule</th>
                    <th>Notes</th>
                    <th>Edit</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $states as $cfg ) : ?>
            <tr>
                <td><strong><?php echo esc_html($cfg->state_name); ?></strong> <code><?php echo esc_html($cfg->state_code); ?></code></td>
                <td>
                    <?php if($cfg->no_sales_tax): ?>
                    <span class="ntm-badge ntm-badge-notax">No Tax</span>
                    <?php else: ?>
                    <strong>$<?php echo number_format($cfg->threshold_revenue,0); ?></strong>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($cfg->ignore_txn_threshold): ?>
                    <span class="ntm-badge ntm-badge-ignore-txn">Removed</span>
                    <?php elseif($cfg->threshold_txn > 0): ?>
                    <?php echo number_format($cfg->threshold_txn); ?> <small><?php echo $cfg->txn_and_logic ? '(AND)' : '(OR)'; ?></small>
                    <?php else: echo '—'; endif; ?>
                </td>
                <td>
                    <?php if($cfg->threshold_sales_type === 'taxable'): ?>
                    <span class="ntm-badge ntm-badge-taxable-only">Taxable Only</span>
                    <?php else: ?>
                    <span class="ntm-badge ntm-badge-gross">Gross</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($cfg->marketplace_excluded): ?>
                    <span class="ntm-badge ntm-badge-mktplace-excl">Excluded</span>
                    <?php else: echo '<span class="ntm-na">Combined</span>'; endif; ?>
                </td>
                <td>
                    <?php if($cfg->supplement_exempt): ?>
                    <span class="ntm-badge ntm-badge-exempt">Exempt</span>
                    <?php else: echo '<span class="ntm-na">Taxable</span>'; endif; ?>
                </td>
                <td>
                    <?php if($cfg->saas_exempt): ?>
                    <span class="ntm-badge ntm-badge-exempt">Exempt</span>
                    <?php else: echo '<span class="ntm-na">Taxable</span>'; endif; ?>
                </td>
                <td>
                    <?php if($cfg->home_rule): ?>
                    <span class="ntm-badge ntm-badge-home-rule">Yes</span>
                    <?php else: echo '—'; endif; ?>
                </td>
                <td class="ntm-notes-cell"><?php echo esc_html(mb_substr($cfg->notes,0,70).(strlen($cfg->notes)>70?'…':'')); ?></td>
                <td>
                    <?php if(!$cfg->no_sales_tax): ?>
                    <a href="<?php echo esc_url( admin_url('admin.php?page=ntm-thresholds&edit='.$cfg->state_code) ); ?>" class="button button-small">✏️</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
