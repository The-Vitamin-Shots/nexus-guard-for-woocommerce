<?php
defined( 'ABSPATH' ) || exit;

global $wpdb;

// Stats
$total_orders  = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT order_id) FROM {$wpdb->prefix}ntm_sales_tracker WHERE is_refund = 0" ); // phpcs:ignore
$total_records = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ntm_sales_tracker" ); // phpcs:ignore
$total_audit   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ntm_audit_log" ); // phpcs:ignore
$oldest_order  = $wpdb->get_var( "SELECT MIN(order_date) FROM {$wpdb->prefix}ntm_sales_tracker" ); // phpcs:ignore
$newest_order  = $wpdb->get_var( "SELECT MAX(order_date) FROM {$wpdb->prefix}ntm_sales_tracker" ); // phpcs:ignore
$active_nexus  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ntm_state_config WHERE nexus_active = 1" ); // phpcs:ignore
$retention_yrs = absint( get_option( 'ntm_data_retention_years', 7 ) );
$cutoff_date   = gmdate( 'Y-m-d', strtotime( "-{$retention_yrs} years" ) );
$purgeable     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}ntm_sales_tracker WHERE order_date < %s", $cutoff_date ) ); // phpcs:ignore
?>
<div class="wrap ntm-wrap">
    <div class="ntm-header">
        <div class="ntm-header-left">
            <h1>🔧 <?php esc_html_e( 'Tools & Data', 'nexus-guard-for-woocommerce' ); ?></h1>
        </div>
    </div>

    <?php if ( isset( $_GET['purged'] ) ) : ?>
    <div class="notice notice-success is-dismissible">
        <p>✅ <?php printf( esc_html__( 'Purged %d old sales records.', 'nexus-guard-for-woocommerce' ), absint( $_GET['purged'] ) ); ?></p>
    </div>
    <?php endif; ?>

    <!-- ─── Database Stats ──────────────────────────────────────── -->
    <div class="ntm-card-block">
        <h2>📊 <?php esc_html_e( 'Database Overview', 'nexus-guard-for-woocommerce' ); ?></h2>
        <div class="ntm-stats-grid">
            <div class="ntm-stat-box">
                <div class="ntm-stat-number"><?php echo absint( $total_orders ); ?></div>
                <div class="ntm-stat-label"><?php esc_html_e( 'Orders Tracked', 'nexus-guard-for-woocommerce' ); ?></div>
            </div>
            <div class="ntm-stat-box">
                <div class="ntm-stat-number"><?php echo absint( $total_records ); ?></div>
                <div class="ntm-stat-label"><?php esc_html_e( 'Total Records', 'nexus-guard-for-woocommerce' ); ?></div>
            </div>
            <div class="ntm-stat-box">
                <div class="ntm-stat-number"><?php echo absint( $total_audit ); ?></div>
                <div class="ntm-stat-label"><?php esc_html_e( 'Audit Events', 'nexus-guard-for-woocommerce' ); ?></div>
            </div>
            <div class="ntm-stat-box">
                <div class="ntm-stat-number"><?php echo absint( $active_nexus ); ?></div>
                <div class="ntm-stat-label"><?php esc_html_e( 'Active Nexus States', 'nexus-guard-for-woocommerce' ); ?></div>
            </div>
        </div>
        <?php if ( $oldest_order ) : ?>
        <p style="color:#6b7280; font-size:13px; margin-top:12px;">
            <?php esc_html_e( 'Order history tracked from:', 'nexus-guard-for-woocommerce' ); ?>
            <strong><?php echo esc_html( $oldest_order ); ?></strong>
            <?php esc_html_e( 'to', 'nexus-guard-for-woocommerce' ); ?>
            <strong><?php echo esc_html( $newest_order ); ?></strong>
        </p>
        <?php endif; ?>
    </div>

    <!-- ─── Rebuild Sales Data ──────────────────────────────────── -->
    <div class="ntm-card-block">
        <h2>⟳ <?php esc_html_e( 'Rebuild Sales Data', 'nexus-guard-for-woocommerce' ); ?></h2>
        <p><?php esc_html_e( 'Scans all WooCommerce orders and rebuilds the nexus tracking table from scratch. Run this after first installing the plugin, or if you suspect the data is out of sync.', 'nexus-guard-for-woocommerce' ); ?></p>
        <div class="ntm-warning-box">
            ⚠️ <?php esc_html_e( 'This clears ALL current tracking data and re-imports from order history. All nexus statuses will be recalculated. This may take a few minutes on large stores.', 'nexus-guard-for-woocommerce' ); ?>
        </div>
        <button id="ntm-rebuild-btn" class="button button-primary">⟳ <?php esc_html_e( 'Rebuild Sales Data from All Orders', 'nexus-guard-for-woocommerce' ); ?></button>
        <span id="ntm-rebuild-status" style="margin-left:12px; font-weight:600;"></span>
    </div>

    <!-- ─── Re-evaluate All States ──────────────────────────────── -->
    <div class="ntm-card-block">
        <h2>🔄 <?php esc_html_e( 'Re-evaluate Nexus Status', 'nexus-guard-for-woocommerce' ); ?></h2>
        <p><?php esc_html_e( 'Forces an immediate re-evaluation of all states against current thresholds without deleting any data. Use this after changing thresholds or importing new data.', 'nexus-guard-for-woocommerce' ); ?></p>
        <button id="ntm-reevaluate-btn" class="button button-secondary">🔄 <?php esc_html_e( 'Re-evaluate All States Now', 'nexus-guard-for-woocommerce' ); ?></button>
        <span id="ntm-reevaluate-status" style="margin-left:12px; font-weight:600;"></span>
    </div>

    <!-- ─── Purge Old Data ──────────────────────────────────────── -->
    <div class="ntm-card-block">
        <h2>🗑️ <?php esc_html_e( 'Purge Old Data', 'nexus-guard-for-woocommerce' ); ?></h2>
        <p>
            <?php
            printf(
                esc_html__( 'Your data retention setting is %d years. Records older than %s are eligible for purging.', 'nexus-guard-for-woocommerce' ),
                esc_html( $retention_yrs ),
                esc_html( $cutoff_date )
            );
            ?>
        </p>
        <?php if ( $purgeable > 0 ) : ?>
        <div class="ntm-warning-box">
            <?php printf( esc_html__( '%d records are eligible for purging.', 'nexus-guard-for-woocommerce' ), absint( $purgeable ) ); ?>
        </div>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ntm-purge-form">
            <?php wp_nonce_field( 'ntm_purge_data' ); ?>
            <input type="hidden" name="action" value="ntm_purge_data">
            <button type="submit" class="button button-secondary ntm-btn-danger" onclick="return confirm('<?php esc_attr_e( 'Permanently delete old sales records? This cannot be undone.', 'nexus-guard-for-woocommerce' ); ?>')">
                🗑️ <?php printf( esc_html__( 'Purge %d Old Records', 'nexus-guard-for-woocommerce' ), absint( $purgeable ) ); ?>
            </button>
        </form>
        <?php else : ?>
        <p class="description" style="color:#16a34a;">✅ <?php esc_html_e( 'No records eligible for purging. Your data is within the retention window.', 'nexus-guard-for-woocommerce' ); ?></p>
        <?php endif; ?>
        <p class="description" style="margin-top:10px;">
            <?php printf( esc_html__( 'To change the retention period, go to %sSettings → Data & Privacy%s.', 'nexus-guard-for-woocommerce' ), '<a href="' . esc_url( admin_url( 'admin.php?page=ntm-settings' ) ) . '">', '</a>' ); ?>
        </p>
    </div>

    <!-- ─── System Info ─────────────────────────────────────────── -->
    <div class="ntm-card-block">
        <h2>ℹ️ <?php esc_html_e( 'System Information', 'nexus-guard-for-woocommerce' ); ?></h2>
        <table class="ntm-table widefat" style="font-size:13px; max-width:600px;">
            <tbody>
                <tr><td><strong><?php esc_html_e( 'Plugin Version', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo esc_html( UNTC_VERSION ); ?></td></tr>
                <tr><td><strong><?php esc_html_e( 'WordPress Version', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td></tr>
                <tr><td><strong><?php esc_html_e( 'WooCommerce Version', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo defined( 'WC_VERSION' ) ? esc_html( WC_VERSION ) : esc_html__( 'Not found', 'nexus-guard-for-woocommerce' ); ?></td></tr>
                <tr><td><strong><?php esc_html_e( 'PHP Version', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo esc_html( phpversion() ); ?></td></tr>
                <tr><td><strong><?php esc_html_e( 'Plugin Enabled', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo get_option( 'ntm_plugin_enabled', 1 ) ? '✅ ' . esc_html__( 'Yes', 'nexus-guard-for-woocommerce' ) : '⛔ ' . esc_html__( 'No', 'nexus-guard-for-woocommerce' ); ?></td></tr>
                <tr><td><strong><?php esc_html_e( 'Daily Cron', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo wp_next_scheduled( 'ntm_daily_evaluation' ) ? '✅ ' . esc_html__( 'Scheduled', 'nexus-guard-for-woocommerce' ) . ' (' . esc_html( gmdate( 'Y-m-d H:i:s', wp_next_scheduled( 'ntm_daily_evaluation' ) ) ) . ')' : '⚠️ ' . esc_html__( 'Not scheduled', 'nexus-guard-for-woocommerce' ); ?></td></tr>
                <tr><td><strong><?php esc_html_e( 'Activated At', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo esc_html( get_option( 'ntm_activated_at', 'N/A' ) ); ?></td></tr>
                <tr><td><strong><?php esc_html_e( 'Debug Mode', 'nexus-guard-for-woocommerce' ); ?></strong></td><td><?php echo get_option( 'ntm_debug_mode', 0 ) ? '⚠️ ' . esc_html__( 'ON', 'nexus-guard-for-woocommerce' ) : esc_html__( 'Off', 'nexus-guard-for-woocommerce' ); ?></td></tr>
            </tbody>
        </table>
    </div>
</div>
