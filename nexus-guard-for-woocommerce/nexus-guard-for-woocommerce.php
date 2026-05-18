<?php
/**
 * Plugin Name:       NexusGuard — US Sales Tax Nexus Compliance for WooCommerce
 * Plugin URI:        https://thevitaminshots.com/plugins
 * Description:       Automatically tracks US economic nexus thresholds across all 50 states, gates WooCommerce tax collection to only where legally required, and delivers a full 2026-compliant compliance dashboard. Stop overtaxing customers. Never miss a threshold. Free forever.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            thevitaminshots
 * Author URI:        https://thevitaminshots.com/plugins
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nexus-guard-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 6.0
 * WC tested up to:      9.9
 *
 * @package NexusGuard
 */

/*
 * NexusGuard — US Sales Tax Nexus Compliance for WooCommerce
 * Copyright (C) 2026 thevitaminshots (https://thevitaminshots.com/plugins)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see https://www.gnu.org/licenses/gpl-2.0.html
 */

// ─── Security: block direct file access ──────────────────────────────────────
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─── Prevent duplicate loading ────────────────────────────────────────────────
if ( defined( 'NGW_VERSION' ) ) {
	return;
}

// ─── Constants ────────────────────────────────────────────────────────────────
define( 'NGW_VERSION',     '1.0.0' );
define( 'NGW_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'NGW_PLUGIN_URL',  plugins_url( '/', __FILE__ ) );
define( 'NGW_PLUGIN_FILE', __FILE__ );
define( 'NGW_PLUGIN_BASE', plugin_basename( __FILE__ ) );
define( 'NGW_PLUGIN_NAME', 'NexusGuard' );

// Backward-compat aliases used throughout all class files.
define( 'UNTC_VERSION',    NGW_VERSION );
define( 'UNTC_PLUGIN_DIR', NGW_PLUGIN_DIR );
define( 'UNTC_PLUGIN_URL', NGW_PLUGIN_URL );
define( 'UNTC_PLUGIN_FILE', NGW_PLUGIN_FILE );
define( 'NTM_VERSION',     NGW_VERSION );
define( 'NTM_PLUGIN_DIR',  NGW_PLUGIN_DIR );
define( 'NTM_PLUGIN_URL',  NGW_PLUGIN_URL );
define( 'NTM_PLUGIN_FILE', NGW_PLUGIN_FILE );

// ─── Load all classes ─────────────────────────────────────────────────────────
require_once NGW_PLUGIN_DIR . 'includes/data-thresholds.php';
require_once NGW_PLUGIN_DIR . 'includes/class-ntm-installer.php';
require_once NGW_PLUGIN_DIR . 'includes/class-ntm-tracker.php';
require_once NGW_PLUGIN_DIR . 'includes/class-ntm-evaluator.php';
require_once NGW_PLUGIN_DIR . 'includes/class-ntm-gate.php';
require_once NGW_PLUGIN_DIR . 'includes/class-ntm-alerts.php';
require_once NGW_PLUGIN_DIR . 'includes/class-ntm-csv-importer.php';
require_once NGW_PLUGIN_DIR . 'admin/class-ntm-admin.php';

// ─── Lifecycle hooks ──────────────────────────────────────────────────────────
register_activation_hook( __FILE__, array( 'NTM_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NTM_Installer', 'deactivate' ) );

// ─── Text domain ──────────────────────────────────────────────────────────────
add_action( 'init', 'ngw_load_textdomain' );
/**
 * Load plugin translations.
 */
function ngw_load_textdomain() {
	load_plugin_textdomain(
		'nexus-guard-for-woocommerce',
		false,
		dirname( NGW_PLUGIN_BASE ) . '/languages/'
	);
}

// ─── WooCommerce HPOS compatibility ───────────────────────────────────────────
add_action( 'before_woocommerce_init', 'ngw_declare_hpos_compat' );
/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 */
function ngw_declare_hpos_compat() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			__FILE__,
			true
		);
	}
}

// ─── Plugin action links ──────────────────────────────────────────────────────
add_filter( 'plugin_action_links_' . NGW_PLUGIN_BASE, 'ngw_action_links' );
/**
 * Add Dashboard and Settings links to the Plugins page.
 *
 * @param array $links Existing plugin action links.
 * @return array
 */
function ngw_action_links( $links ) {
	$custom = array(
		'dashboard' => '<a href="' . esc_url( admin_url( 'admin.php?page=nexus-tax-manager' ) ) . '">'
			. esc_html__( 'Dashboard', 'nexus-guard-for-woocommerce' ) . '</a>',
		'settings'  => '<a href="' . esc_url( admin_url( 'admin.php?page=ntm-settings' ) ) . '">'
			. esc_html__( 'Settings', 'nexus-guard-for-woocommerce' ) . '</a>',
	);
	return array_merge( $custom, $links );
}

// ─── Plugin row meta (below plugin name on Plugins page) ─────────────────────
add_filter( 'plugin_row_meta', 'ngw_row_meta', 10, 2 );
/**
 * Add support and documentation links to the plugin row.
 *
 * @param array  $links Plugin meta links.
 * @param string $file  Plugin basename.
 * @return array
 */
function ngw_row_meta( $links, $file ) {
	if ( NGW_PLUGIN_BASE !== $file ) {
		return $links;
	}
	$links[] = '<a href="https://thevitaminshots.com/plugins" target="_blank">'
		. esc_html__( 'More Plugins', 'nexus-guard-for-woocommerce' ) . '</a>';
	$links[] = '<a href="https://wordpress.org/support/plugin/nexus-guard-for-woocommerce/" target="_blank">'
		. esc_html__( 'Support', 'nexus-guard-for-woocommerce' ) . '</a>';
	return $links;
}

// ─── Boot ─────────────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', 'ngw_boot', 5 );
/**
 * Main plugin boot — checks dependencies then initialises all components.
 */
function ngw_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'ngw_notice_missing_wc' );
		return;
	}

	if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '6.0', '<' ) ) {
		add_action( 'admin_notices', 'ngw_notice_old_wc' );
		return;
	}

	NTM_Gate::init();
	NTM_Tracker::init();
	NTM_Alerts::init();

	if ( is_admin() ) {
		NTM_Admin::init();
	}
}

/**
 * Admin notice: WooCommerce not installed.
 */
function ngw_notice_missing_wc() {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			printf(
				/* translators: 1: Plugin name, 2: WooCommerce link */
				esc_html__( '%1$s requires %2$s to be installed and active.', 'nexus-guard-for-woocommerce' ),
				'<strong>NexusGuard</strong>',
				'<a href="' . esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search' ) ) . '">WooCommerce</a>'
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Admin notice: WooCommerce too old.
 */
function ngw_notice_old_wc() {
	?>
	<div class="notice notice-error">
		<p>
			<strong>NexusGuard</strong>:
			<?php esc_html_e( 'WooCommerce 6.0 or higher is required. Please update WooCommerce.', 'nexus-guard-for-woocommerce' ); ?>
		</p>
	</div>
	<?php
}
