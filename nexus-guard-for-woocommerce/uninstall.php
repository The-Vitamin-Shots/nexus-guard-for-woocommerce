<?php
/**
 * NexusGuard — Uninstall
 *
 * Runs when the plugin is deleted via WordPress Admin → Plugins.
 * Removes all plugin data: options, custom tables, cron events, transients.
 * Does NOT run on deactivation — only on full deletion.
 *
 * @package NexusGuard
 */

// WordPress security: only allow execution from WordPress uninstall routine.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// ─── Remove all plugin options ────────────────────────────────────────────────
$options = array(
	'ntm_plugin_enabled',
	'ntm_auto_mode_default',
	'ntm_count_field',
	'ntm_track_marketplace',
	'ntm_alert_email',
	'ntm_alert_cc_email',
	'ntm_alert_60',
	'ntm_alert_75',
	'ntm_alert_90',
	'ntm_alert_100',
	'ntm_alert_nexus_dropped',
	'ntm_fail_safe',
	'ntm_non_us_behavior',
	'ntm_track_status_completed',
	'ntm_track_status_processing',
	'ntm_track_status_refunded',
	'ntm_trailing_nexus_months',
	'ntm_physical_nexus_states',
	'ntm_business_state',
	'ntm_data_retention_years',
	'ntm_weekly_summary',
	'ntm_weekly_summary_day',
	'ntm_show_no_tax_states',
	'ntm_currency_symbol',
	'ntm_debug_mode',
	'ntm_cache_ttl_minutes',
	'ntm_activated_at',
);
foreach ( $options as $option_name ) {
	delete_option( $option_name );
}

// Remove any dynamically-created dismissed-notice options.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$like = $wpdb->esc_like( 'ntm_dismissed_' );
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$like . '%'
	)
);
// phpcs:enable

// ─── Drop custom database tables ─────────────────────────────────────────────
// phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.DirectDatabaseQuery.DirectQuery
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ntm_sales_tracker" );   // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ntm_state_config" );    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ntm_audit_log" );       // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
// phpcs:enable

// ─── Unschedule all cron events ───────────────────────────────────────────────
$cron_hooks = array( 'ntm_daily_evaluation', 'ntm_weekly_summary' );
foreach ( $cron_hooks as $hook ) {
	$timestamp = wp_next_scheduled( $hook );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, $hook );
	}
	wp_clear_scheduled_hook( $hook );
}

// ─── Remove all plugin transients ────────────────────────────────────────────
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$like1 = $wpdb->esc_like( '_transient_ntm_' );
$like2 = $wpdb->esc_like( '_transient_timeout_ntm_' );
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$like1 . '%',
		$like2 . '%'
	)
);
// phpcs:enable
