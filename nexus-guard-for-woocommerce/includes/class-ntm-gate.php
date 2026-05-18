<?php
defined( 'ABSPATH' ) || exit;

/**
 * NTM_Gate
 *
 * CRITICAL CLASS — Controls whether WooCommerce charges tax at all.
 *
 * Problem: WooCommerce has its own tax system that fires independently.
 * Even if you set up nexus rules, WooCommerce will still charge tax
 * based on its CSV rates unless we intercept it at the rate-lookup level.
 *
 * Solution: We hook into woocommerce_find_rates and return an empty array
 * for states where we don't have nexus. Empty array = zero tax. Clean.
 *
 * We NEVER add new tax rates. We only allow or block existing ones.
 * This guarantees ONE tax line at checkout — always.
 */
class NTM_Gate {

    public static function init() {
        // Primary gate — blocks/allows tax rates at lookup time
        add_filter( 'woocommerce_find_rates',          array( __CLASS__, 'gate_tax_rates' ), 99, 2 );
        add_filter( 'woocommerce_find_shipping_rates', array( __CLASS__, 'gate_tax_rates' ), 99, 2 );

        // Secondary safety net — zero out tax if rates somehow slipped through
        add_filter( 'woocommerce_cart_tax_totals',     array( __CLASS__, 'gate_cart_tax_totals' ), 99, 2 );

        // Force WooCommerce to re-calculate tax when nexus status changes
        add_action( 'ntm_nexus_status_changed', array( __CLASS__, 'clear_wc_tax_cache' ) );
    }

    /**
     * Primary gate — intercepts WooCommerce's tax rate lookup.
     *
     * If plugin is enabled AND customer's state has no nexus:
     *   → return empty array = zero tax rates = $0 tax
     *
     * If nexus IS active:
     *   → return the rates untouched (your CSV rates apply normally)
     *
     * @param array $matched_tax_rates  Rates found by WooCommerce from its DB
     * @param array $args               { country, state, postcode, city, tax_class }
     * @return array
     */
    public static function gate_tax_rates( $matched_tax_rates, $args ) {

        // Kill switch — bypass everything if plugin disabled
        if ( ! get_option( 'ntm_plugin_enabled', 1 ) ) {
            return $matched_tax_rates;
        }

        // Only gate US orders
        $country = isset( $args['country'] ) ? strtoupper( $args['country'] ) : 'US';
        if ( ! empty( $country ) && $country !== 'US' ) {
            return $matched_tax_rates;
        }

        // Get customer state from args
        $state = isset( $args['state'] ) ? strtoupper( trim( $args['state'] ) ) : '';

        // Try to get state from WC session if not in args
        if ( empty( $state ) && function_exists( 'WC' ) && WC()->customer ) {
            $state = strtoupper( WC()->customer->get_shipping_state() );
            if ( empty( $state ) ) {
                $state = strtoupper( WC()->customer->get_billing_state() );
            }
        }

        // If we still can't determine state, pass through (fail safe = charge tax)
        if ( empty( $state ) || strlen( $state ) !== 2 ) {
            return $matched_tax_rates;
        }

        // Check nexus for this state
        if ( self::is_nexus_active( $state ) ) {
            // Nexus active — pass all existing CSV rates through untouched
            return $matched_tax_rates;
        }

        // No nexus — return empty array = zero tax.
        if ( get_option( 'ntm_debug_mode', 0 ) ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( "NTM Gate: NO nexus for state [{$state}] — returning zero rates." );
        }
        return array();
    }

    /**
     * Secondary safety net — zeroes cart tax totals for non-nexus states.
     * This catches any tax that slipped through the primary gate.
     */
    public static function gate_cart_tax_totals( $tax_totals, $cart ) {
        if ( ! get_option( 'ntm_plugin_enabled', 1 ) ) {
            return $tax_totals;
        }

        if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
            return $tax_totals;
        }

        $state = strtoupper( WC()->customer->get_shipping_state() );
        if ( empty( $state ) ) {
            $state = strtoupper( WC()->customer->get_billing_state() );
        }

        if ( empty( $state ) || strlen( $state ) !== 2 ) {
            return $tax_totals;
        }

        if ( ! self::is_nexus_active( $state ) ) {
            return array(); // Zero all tax totals
        }

        return $tax_totals;
    }

    /**
     * Check if nexus is active for a state.
     * Uses request-level static cache for performance.
     */
    private static $nexus_cache = array();

    public static function is_nexus_active( $state_code ) {
        $state_code = strtoupper( $state_code );

        if ( isset( self::$nexus_cache[ $state_code ] ) ) {
            return self::$nexus_cache[ $state_code ];
        }

        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT nexus_active, no_sales_tax, manual_override, manual_override_val
             FROM {$wpdb->prefix}ntm_state_config
             WHERE state_code = %s",
            $state_code
        ) );

        if ( ! $row ) {
            // Unknown state — default to charging tax (safe/conservative)
            self::$nexus_cache[ $state_code ] = true;
            return true;
        }

        // No-tax states (OR, MT, DE, NH): never active
        if ( $row->no_sales_tax ) {
            self::$nexus_cache[ $state_code ] = false;
            return false;
        }

        // Manual override takes precedence over auto logic
        if ( $row->manual_override ) {
            $active = (bool) $row->manual_override_val;
            self::$nexus_cache[ $state_code ] = $active;
            return $active;
        }

        $active = (bool) $row->nexus_active;
        self::$nexus_cache[ $state_code ] = $active;
        return $active;
    }

    /**
     * Clear static and WC tax cache.
     * Called after any nexus status change.
     */
    public static function clear_cache() {
        self::$nexus_cache = array();
        self::clear_wc_tax_cache();
    }

    public static function clear_wc_tax_cache() {
        // Clear WooCommerce tax rate transients
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $like1 = $wpdb->esc_like( '_transient_wc_tax_' );
        $like2 = $wpdb->esc_like( '_transient_timeout_wc_tax_' );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", '%' . $like1 . '%' ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", '%' . $like2 . '%' ) );
        // phpcs:enable

        if ( function_exists( 'WC_Cache_Helper' ) ) {
            WC_Cache_Helper::invalidate_cache_group( 'taxes' );
        }

        // Clear WC session tax data
        if ( function_exists( 'WC' ) && WC()->session ) {
            WC()->session->set( 'cart_totals', null );
        }
    }
}
