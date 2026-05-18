<?php
defined( 'ABSPATH' ) || exit;

global $wpdb;

$show_no_tax   = get_option( 'ntm_show_no_tax_states', 1 );
$currency_sym  = esc_html( get_option( 'ntm_currency_symbol', '$' ) );

$states = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}ntm_state_config ORDER BY state_name ASC"
);

$active_count   = 0;
$warning_count  = 0;
$inactive_count = 0;
$no_tax_count   = 0;

$state_stats = array();
foreach ( $states as $s ) {
    if ( $s->no_sales_tax ) {
        $no_tax_count++;
        if ( ! $show_no_tax ) continue;
    }
    $stats = NTM_Evaluator::get_state_stats( $s->state_code );
    $state_stats[ $s->state_code ] = $stats;
    if ( $s->nexus_active ) {
        $active_count++;
    } elseif ( $stats && $stats['pct'] >= 60 ) {
        $warning_count++;
    } else {
        $inactive_count++;
    }
}

$plugin_enabled = get_option( 'ntm_plugin_enabled', 1 );
?>
<div class="wrap ntm-wrap">
    <div class="ntm-header">
        <div class="ntm-header-left">
            <h1>🛡️ Nexus Tax Manager</h1>
            <span class="ntm-version">v<?php echo esc_html( NTM_VERSION ); ?></span>
        </div>
        <div class="ntm-header-right">
            <span class="ntm-plugin-status <?php echo $plugin_enabled ? 'ntm-status-on' : 'ntm-status-off'; ?>">
                <?php echo $plugin_enabled ? '✅ Plugin Active — Nexus Gating ON' : '⛔ Plugin Disabled — All Tax Bypassed'; ?>
            </span>
            <?php if ( ! $plugin_enabled ) : ?>
            <div class="ntm-notice ntm-notice-error">⚠️ Plugin is disabled. All WooCommerce tax rates are passing through unchecked. <a href="<?php echo esc_url( admin_url('admin.php?page=ntm-settings') ); ?>">Enable in Settings</a>.</div>
            <?php endif; ?>
            <?php if ( isset( $_GET['state_saved'] ) ) : ?>
            <div class="ntm-notice ntm-notice-success">✓ State <?php echo esc_html( $_GET['state_saved'] ); ?> updated successfully.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ─── IMPORTANT SETUP NOTICE ──────────────────────────────── -->
    <?php
    $wc_tax_enabled = get_option('woocommerce_calc_taxes', 'no');
    if ( $wc_tax_enabled === 'yes' ) :
    ?>
    <div class="ntm-setup-alert">
        <strong>⚠️ Important Setup Step Required</strong><br>
        WooCommerce tax calculation is currently enabled. This plugin controls <em>when</em> tax is charged (based on nexus), but your WooCommerce tax CSV provides the rates. This is the correct setup. However, make sure you have <strong>NOT</strong> entered tax rates for states where you don't have nexus — otherwise those rates exist in the DB and only this plugin's gating stops them from appearing. The gating is active and working. If you see tax showing for non-nexus states, go to <strong>WooCommerce → Settings → Tax</strong> and clear any rates for states you don't have nexus in, OR simply rely on this plugin's gate (which zeros them out automatically).
    </div>
    <?php endif; ?>

    <!-- ─── Summary Cards ─────────────────────────────────────────── -->
    <div class="ntm-cards">
        <div class="ntm-card ntm-card-danger">
            <div class="ntm-card-number"><?php echo absint( $active_count ); ?></div>
            <div class="ntm-card-label">Active Nexus States</div>
            <div class="ntm-card-sub">Tax collection enabled + collecting</div>
        </div>
        <div class="ntm-card ntm-card-warning">
            <div class="ntm-card-number"><?php echo absint( $warning_count ); ?></div>
            <div class="ntm-card-label">Approaching Threshold</div>
            <div class="ntm-card-sub">60%+ of threshold reached</div>
        </div>
        <div class="ntm-card ntm-card-safe">
            <div class="ntm-card-number"><?php echo absint( $inactive_count ); ?></div>
            <div class="ntm-card-label">Below Threshold</div>
            <div class="ntm-card-sub">No tax obligation yet</div>
        </div>
        <div class="ntm-card ntm-card-neutral">
            <div class="ntm-card-number"><?php echo absint( $no_tax_count ); ?></div>
            <div class="ntm-card-label">No-Tax States</div>
            <div class="ntm-card-sub">OR, MT, DE, NH (no sales tax)</div>
        </div>
    </div>

    <!-- ─── Active Nexus States ──────────────────────────────────── -->
    <?php
    $active_states = array_filter( $state_stats, function($s){ return $s['config']->nexus_active; });
    if ( $active_states ) :
    ?>
    <div class="ntm-section">
        <h2 class="ntm-section-title ntm-red-title">🚨 Active Nexus — Tax Being Collected</h2>
        <p class="ntm-section-desc">Tax collection is active in these states. <strong>Ensure you are registered with each state's Department of Revenue before remitting collected tax.</strong></p>
        <table class="ntm-table widefat">
            <thead>
                <tr>
                    <th>State</th>
                    <th>Revenue Sales</th>
                    <th>Revenue Threshold</th>
                    <th>Revenue Progress</th>
                    <th>Transactions</th>
                    <th>Txn Threshold</th>
                    <th>Txn Progress</th>
                    <th>Override</th>
                    <th>Register</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $active_states as $code => $st ) :
                $cfg = $st['config'];
                $txn_pct = $cfg->threshold_txn > 0 ? min(100, round(($st['txns']/$cfg->threshold_txn)*100,1)) : null;
            ?>
            <tr class="ntm-row-active">
                <td><strong><?php echo esc_html($cfg->state_name); ?></strong> <code><?php echo esc_html($code); ?></code>
                    <?php if($cfg->manual_override): ?>
                    <br><span class="ntm-badge ntm-badge-manual">Manual Override</span>
                    <?php endif; ?>
                </td>
                <td class="ntm-money">$<?php echo number_format($st['sales'],2); ?></td>
                <td class="ntm-money">$<?php echo number_format($cfg->threshold_revenue,0); ?></td>
                <td>
                    <div class="ntm-progress-wrap">
                        <div class="ntm-progress-bar ntm-progress-over" style="width:100%"></div>
                        <span class="ntm-progress-label">NEXUS ACTIVE</span>
                    </div>
                </td>
                <td class="ntm-money"><?php echo number_format($st['txns']); ?></td>
                <td><?php echo $cfg->threshold_txn > 0 ? number_format($cfg->threshold_txn) : '<span class="ntm-na">N/A</span>'; ?></td>
                <td>
                    <?php if ( $txn_pct !== null ) : ?>
                    <div class="ntm-progress-wrap">
                        <div class="ntm-progress-bar ntm-progress-over" style="width:100%"></div>
                        <span class="ntm-progress-label"><?php echo esc_html( $txn_pct ); ?>%</span>
                    </div>
                    <?php else : ?>
                    <span class="ntm-na">N/A</span>
                    <?php endif; ?>
                </td>
                <td>
                    <button class="button ntm-btn-sm ntm-override-btn"
                        data-state="<?php echo esc_attr($code); ?>"
                        data-name="<?php echo esc_attr($cfg->state_name); ?>"
                        data-active="<?php echo (int)$cfg->nexus_active; ?>"
                        data-override="<?php echo (int)$cfg->manual_override; ?>">Change</button>
                </td>
                <td>
                    <?php if($cfg->reg_url): ?>
                    <a href="<?php echo esc_url($cfg->reg_url); ?>" target="_blank" class="button button-primary button-small">Register ↗</a>
                    <?php else: echo '—'; endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- ─── Warning States ───────────────────────────────────────── -->
    <?php
    $warn_states = array_filter( $state_stats, function($s){
        return ! $s['config']->nexus_active && $s['pct'] >= 60;
    });
    if ( $warn_states ) :
    ?>
    <div class="ntm-section">
        <h2 class="ntm-section-title ntm-orange-title">🔔 Approaching Threshold — Register Now</h2>
        <p class="ntm-section-desc">These states are at 60%+ of their nexus threshold. Registration takes 1-4 weeks per state — start now so you're ready when the threshold is crossed.</p>
        <table class="ntm-table widefat">
            <thead>
                <tr>
                    <th>State</th>
                    <th>Revenue Sales</th>
                    <th>Revenue Threshold</th>
                    <th>Revenue Progress</th>
                    <th>Transactions</th>
                    <th>Txn Threshold</th>
                    <th>Txn Progress</th>
                    <th>$ Remaining</th>
                    <th>Register</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $warn_states as $code => $st ) :
                $cfg       = $st['config'];
                $pct       = $st['pct'];
                $remaining = max(0, $cfg->threshold_revenue - $st['sales']);
                $bar_class = $pct >= 90 ? 'ntm-progress-danger' : ($pct >= 75 ? 'ntm-progress-warning' : 'ntm-progress-caution');
                $txn_pct   = $cfg->threshold_txn > 0 ? min(100, round(($st['txns']/$cfg->threshold_txn)*100,1)) : null;
                $txn_bar   = $txn_pct !== null ? ($txn_pct >= 90 ? 'ntm-progress-danger' : ($txn_pct >= 75 ? 'ntm-progress-warning' : 'ntm-progress-caution')) : '';
            ?>
            <tr class="ntm-row-warning">
                <td><strong><?php echo esc_html($cfg->state_name); ?></strong> <code><?php echo esc_html($code); ?></code></td>
                <td class="ntm-money">$<?php echo number_format($st['sales'],2); ?></td>
                <td class="ntm-money">$<?php echo number_format($cfg->threshold_revenue,0); ?></td>
                <td>
                    <div class="ntm-progress-wrap">
                        <div class="ntm-progress-bar <?php echo esc_attr( $bar_class ); ?>" style="width:<?php echo esc_attr( $pct ); ?>%"></div>
                        <span class="ntm-progress-label"><?php echo esc_html( $pct ); ?>%</span>
                    </div>
                </td>
                <td class="ntm-money"><?php echo number_format($st['txns']); ?></td>
                <td><?php echo $cfg->threshold_txn > 0 ? number_format($cfg->threshold_txn) . ($cfg->txn_and_logic ? ' <strong>(AND)</strong>' : ' (OR)') : '<span class="ntm-na">N/A</span>'; ?></td>
                <td>
                    <?php if ( $txn_pct !== null ) : ?>
                    <div class="ntm-progress-wrap">
                        <div class="ntm-progress-bar <?php echo esc_attr( $txn_bar ); ?>" style="width:<?php echo esc_attr( $txn_pct ); ?>%"></div>
                        <span class="ntm-progress-label"><?php echo esc_html( $txn_pct ); ?>%</span>
                    </div>
                    <?php else : ?>
                    <span class="ntm-na">N/A</span>
                    <?php endif; ?>
                </td>
                <td class="ntm-money ntm-remaining">$<?php echo number_format($remaining,2); ?></td>
                <td>
                    <?php if($cfg->reg_url): ?>
                    <a href="<?php echo esc_url($cfg->reg_url); ?>" target="_blank" class="button button-small">Register ↗</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- ─── All States Full Table ────────────────────────────────── -->
    <div class="ntm-section">
        <div class="ntm-section-header-row">
            <h2 class="ntm-section-title" style="margin-bottom:0;">📊 All 50 States — Complete Tracking</h2>
            <input type="text" id="ntm-state-search" placeholder="🔍 Filter states..." class="ntm-search-input">
        </div>
        <p class="ntm-section-desc" style="margin-top:8px;">Both revenue sales and transaction counts are tracked for every state. Nexus triggers on whichever threshold you hit first (except NY and CT which require both).</p>
        <table class="ntm-table ntm-table-all widefat" id="ntm-all-states-table">
            <thead>
                <tr>
                    <th>State</th>
                    <th>Status</th>
                    <th>Revenue Sales</th>
                    <th>Rev. Threshold</th>
                    <th>Revenue %</th>
                    <th>Transactions</th>
                    <th>Txn Limit</th>
                    <th>Txn %</th>
                    <th>Logic</th>
                    <th>Period</th>
                    <th>Control</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $states as $cfg ) :
                if ( $cfg->no_sales_tax ) {
                    echo '<tr class="ntm-row-notax ntm-state-row" data-state="' . esc_attr($cfg->state_name) . '">';
                    echo '<td><strong>' . esc_html($cfg->state_name) . '</strong> <code>' . esc_html($cfg->state_code) . '</code></td>';
                    echo '<td colspan="9"><span class="ntm-badge ntm-badge-notax">No Sales Tax — No obligation</span></td>';
                    echo '<td>—</td></tr>';
                    continue;
                }

                $st    = $state_stats[$cfg->state_code] ?? null;
                $pct   = $st ? $st['pct'] : 0;
                $sales = $st ? $st['sales'] : 0;
                $txns  = $st ? $st['txns']  : 0;

                $txn_pct = ($cfg->threshold_txn > 0 && $txns > 0)
                    ? min(100, round(($txns / $cfg->threshold_txn)*100, 1))
                    : 0;

                if ( $cfg->nexus_active ) {
                    $row_class = 'ntm-row-active';
                    $badge     = '<span class="ntm-badge ntm-badge-active">● NEXUS ACTIVE</span>';
                } elseif ( $pct >= 90 || $txn_pct >= 90 ) {
                    $row_class = 'ntm-row-danger';
                    $badge     = '<span class="ntm-badge ntm-badge-danger">● 90%+ WARNING</span>';
                } elseif ( $pct >= 75 || $txn_pct >= 75 ) {
                    $row_class = 'ntm-row-warning';
                    $badge     = '<span class="ntm-badge ntm-badge-warning">● 75%+ WARNING</span>';
                } elseif ( $pct >= 60 || $txn_pct >= 60 ) {
                    $row_class = 'ntm-row-caution';
                    $badge     = '<span class="ntm-badge ntm-badge-caution">● 60%+ WATCH</span>';
                } else {
                    $row_class = '';
                    $badge     = '<span class="ntm-badge ntm-badge-inactive">○ Below Threshold</span>';
                }

                if ( $cfg->manual_override ) {
                    $badge .= ' <span class="ntm-badge ntm-badge-manual">Manual</span>';
                }

                $period_labels = array(
                    'calendar_year' => 'Cal. Year',
                    'trailing_12'   => 'Trailing 12mo',
                    'prior_year'    => 'Prior Year',
                    '4_quarters'    => '4 Quarters',
                );
                $period_label = $period_labels[$cfg->measurement] ?? $cfg->measurement;

                $rev_bar = $cfg->nexus_active ? 'ntm-progress-over'
                    : ($pct>=90 ? 'ntm-progress-danger' : ($pct>=75 ? 'ntm-progress-warning'
                    : ($pct>=60 ? 'ntm-progress-caution' : 'ntm-progress-safe')));

                $txn_bar = $cfg->nexus_active ? 'ntm-progress-over'
                    : ($txn_pct>=90 ? 'ntm-progress-danger' : ($txn_pct>=75 ? 'ntm-progress-warning'
                    : ($txn_pct>=60 ? 'ntm-progress-caution' : 'ntm-progress-safe')));
            ?>
            <tr class="<?php echo esc_attr( $row_class ); ?> ntm-state-row" data-state="<?php echo esc_attr($cfg->state_name); ?>">
                <td>
                    <strong><?php echo esc_html($cfg->state_name); ?></strong>
                    <code><?php echo esc_html($cfg->state_code); ?></code>
                </td>
                <td><?php echo wp_kses_post( $badge ); ?></td>
                <td class="ntm-money">$<?php echo number_format($sales,2); ?></td>
                <td class="ntm-money">$<?php echo number_format($cfg->threshold_revenue,0); ?></td>
                <td>
                    <div class="ntm-progress-wrap ntm-progress-sm">
                        <div class="ntm-progress-bar <?php echo esc_attr( $rev_bar ); ?>" style="width:<?php echo esc_attr( min(100,$pct) ); ?>%"></div>
                        <span class="ntm-progress-label"><?php echo $cfg->nexus_active ? '✓' : $pct.'%'; ?></span>
                    </div>
                </td>
                <td class="ntm-money"><?php echo number_format($txns); ?></td>
                <td><?php echo $cfg->threshold_txn > 0 ? number_format($cfg->threshold_txn) : '<span class="ntm-na">—</span>'; ?></td>
                <td>
                    <?php if ( $cfg->threshold_txn > 0 ) : ?>
                    <div class="ntm-progress-wrap ntm-progress-sm">
                        <div class="ntm-progress-bar <?php echo esc_attr( $txn_bar ); ?>" style="width:<?php echo esc_attr( min(100,$txn_pct) ); ?>%"></div>
                        <span class="ntm-progress-label"><?php echo $cfg->nexus_active ? '✓' : $txn_pct.'%'; ?></span>
                    </div>
                    <?php else : ?>
                    <span class="ntm-na">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ( $cfg->threshold_txn > 0 ) : ?>
                    <span class="ntm-logic <?php echo $cfg->txn_and_logic ? 'ntm-logic-and' : 'ntm-logic-or'; ?>">
                        <?php echo $cfg->txn_and_logic ? 'AND' : 'OR'; ?>
                    </span>
                    <?php else : echo '<span class="ntm-na">—</span>'; endif; ?>
                </td>
                <td><span class="ntm-period"><?php echo esc_html( $period_label ); ?></span></td>
                <td>
                    <button class="button ntm-btn-sm ntm-override-btn"
                        data-state="<?php echo esc_attr($cfg->state_code); ?>"
                        data-name="<?php echo esc_attr($cfg->state_name); ?>"
                        data-active="<?php echo (int)$cfg->nexus_active; ?>"
                        data-override="<?php echo (int)$cfg->manual_override; ?>">Override</button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ─── Tools ────────────────────────────────────────────────── -->
    <div class="ntm-section ntm-section-tools">
        <h2 class="ntm-section-title">🔧 Tools</h2>
        <p>If you just installed this plugin, click <strong>Rebuild Sales Data</strong> to scan all historical orders and populate the nexus tracker accurately.</p>
        <button id="ntm-rebuild-btn" class="button button-secondary">⟳ Rebuild Sales Data from All Order History</button>
        <span id="ntm-rebuild-status" style="margin-left:12px; font-weight:600;"></span>
        <br><br>
        <p><strong>Quick links:</strong>
            <a href="<?php echo esc_url( admin_url('admin.php?page=ntm-csv') ); ?>" class="button button-small">📂 Import Tax Rate CSV</a>
            &nbsp;
            <a href="<?php echo esc_url( admin_url('admin.php?page=ntm-settings') ); ?>" class="button button-small">⚙️ Settings</a>
            &nbsp;
            <a href="<?php echo esc_url( admin_url('admin.php?page=ntm-audit') ); ?>" class="button button-small">📋 Audit Log</a>
        </p>
    </div>
</div>

<!-- ─── Override Modal ───────────────────────────────────────── -->
<div id="ntm-override-modal" class="ntm-modal" style="display:none;">
    <div class="ntm-modal-box">
        <h3>Override Nexus: <span id="ntm-modal-state-name"></span></h3>
        <p>Choose how this plugin should handle nexus for this state:</p>
        <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
            <?php wp_nonce_field('ntm_state_override'); ?>
            <input type="hidden" name="action" value="ntm_state_override">
            <input type="hidden" name="state_code" id="ntm-modal-state-code" value="">
            <label class="ntm-radio-label">
                <input type="radio" name="override_action" value="auto" checked>
                <div class="ntm-radio-content">
                    <strong>🤖 Auto (Recommended)</strong>
                    <p>Plugin automatically activates tax when sales cross the threshold. Best for most states.</p>
                </div>
            </label>
            <label class="ntm-radio-label">
                <input type="radio" name="override_action" value="force_on">
                <div class="ntm-radio-content">
                    <strong>✅ Force ON — Always Collect Tax</strong>
                    <p>Always charge tax in this state regardless of sales amount. Use for states where you have PHYSICAL NEXUS (your business address, Amazon FBA warehouse, employee, etc.).</p>
                </div>
            </label>
            <label class="ntm-radio-label">
                <input type="radio" name="override_action" value="force_off">
                <div class="ntm-radio-content">
                    <strong>⛔ Force OFF — Never Collect Tax</strong>
                    <p>Never charge tax in this state. Use with extreme caution — consult a tax professional before disabling an active state. Incorrect use can result in penalties.</p>
                </div>
            </label>
            <div class="ntm-modal-actions">
                <button type="submit" class="button button-primary">Save Override</button>
                <button type="button" class="button ntm-modal-close">Cancel</button>
            </div>
        </form>
    </div>
</div>
