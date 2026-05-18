<?php
defined( 'ABSPATH' ) || exit;

class NTM_Tracker {

    public static function init() {
        add_action( 'woocommerce_order_status_completed',  array( __CLASS__, 'record_completed_order' ), 10, 1 );
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'record_completed_order' ), 10, 1 );
        add_action( 'woocommerce_order_refunded',          array( __CLASS__, 'record_refund' ), 10, 2 );
        add_action( 'woocommerce_order_status_cancelled',  array( __CLASS__, 'handle_cancellation' ), 10, 1 );
        add_action( 'ntm_daily_evaluation',                array( __CLASS__, 'evaluate_all_states' ) );
    }

    // ─── Record completed order ───────────────────────────────────────────────

    public static function record_completed_order( $order_id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $already = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}ntm_sales_tracker WHERE order_id = %d AND is_refund = 0",
            $order_id
        ));
        if ( $already ) return;

        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $state = strtoupper( trim( $order->get_shipping_state() ?: $order->get_billing_state() ) );
        if ( strlen( $state ) !== 2 ) return;

        $amount_field = get_option( 'ntm_count_field', 'subtotal' );
        $amount = ( $amount_field === 'total' ) ? (float) $order->get_total() : (float) $order->get_subtotal();

        // Detect sale source — WooCommerce direct orders are 'direct'
        // Orders originating from a marketplace integration would be tagged 'marketplace'
        $sale_source = self::detect_sale_source( $order );

        $wpdb->insert(
            $wpdb->prefix . 'ntm_sales_tracker',
            array(
                'order_id'    => $order_id,
                'state_code'  => $state,
                'order_amount'=> $amount,
                'order_date'  => $order->get_date_created()->format( 'Y-m-d H:i:s' ),
                'is_refund'   => 0,
                'sale_source' => $sale_source,
            ),
            array( '%d', '%s', '%f', '%s', '%d', '%s' )
        );

        NTM_Evaluator::evaluate_state( $state );
    }

    // ─── Detect sale source ───────────────────────────────────────────────────

    /**
     * Detects if an order came from a marketplace integration.
     * WooCommerce direct orders = 'direct'
     * Amazon/eBay/Etsy integrations typically set order meta — we check for common ones.
     * Admin can also tag orders manually via order meta '_ntm_sale_source'.
     */
    private static function detect_sale_source( $order ) {
        // Manual override via order meta
        $manual = $order->get_meta( '_ntm_sale_source' );
        if ( $manual ) return sanitize_text_field( $manual );

        // Amazon integration plugins (WC Amazon Fulfillment, SellerChamp, etc.)
        $amazon_meta = array( '_amazon_order_id', '_ebay_order_id', '_etsy_order_id', 'amazon_order_id', '_marketplace_source' );
        foreach ( $amazon_meta as $meta_key ) {
            if ( $order->get_meta( $meta_key ) ) return 'marketplace';
        }

        // Check order source / channel meta common in integrations
        $channel = $order->get_meta( '_order_source' ) ?: $order->get_meta( 'order_channel' );
        if ( $channel && strtolower($channel) !== 'web' && strtolower($channel) !== 'woocommerce' ) {
            return 'marketplace';
        }

        return 'direct';
    }

    // ─── Record refund ────────────────────────────────────────────────────────

    public static function record_refund( $order_id, $refund_id ) {
        global $wpdb;

        $order  = wc_get_order( $order_id );
        $refund = wc_get_order( $refund_id );
        if ( ! $order || ! $refund ) return;

        $state = strtoupper( $order->get_shipping_state() ?: $order->get_billing_state() );
        if ( strlen( $state ) !== 2 ) return;

        // Get original sale source for this order
        $original = $wpdb->get_row( $wpdb->prepare(
            "SELECT sale_source FROM {$wpdb->prefix}ntm_sales_tracker WHERE order_id = %d AND is_refund = 0",
            $order_id
        ));
        $sale_source = $original ? $original->sale_source : 'direct';

        $wpdb->insert(
            $wpdb->prefix . 'ntm_sales_tracker',
            array(
                'order_id'    => $order_id,
                'state_code'  => $state,
                'order_amount'=> -abs( (float) $refund->get_total() ),
                'order_date'  => current_time( 'mysql' ),
                'is_refund'   => 1,
                'sale_source' => $sale_source,
            ),
            array( '%d', '%s', '%f', '%s', '%d', '%s' )
        );

        NTM_Evaluator::evaluate_state( $state );
    }

    // ─── Handle cancellation ──────────────────────────────────────────────────

    public static function handle_cancellation( $order_id ) {
        global $wpdb;

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ntm_sales_tracker WHERE order_id = %d AND is_refund = 0",
            $order_id
        ));
        if ( ! $row ) return;

        $wpdb->insert(
            $wpdb->prefix . 'ntm_sales_tracker',
            array(
                'order_id'    => $order_id,
                'state_code'  => $row->state_code,
                'order_amount'=> -abs( $row->order_amount ),
                'order_date'  => current_time( 'mysql' ),
                'is_refund'   => 1,
                'sale_source' => $row->sale_source,
            ),
            array( '%d', '%s', '%f', '%s', '%d', '%s' )
        );

        NTM_Evaluator::evaluate_state( $row->state_code );
    }

    // ─── Get state sales — with optional source filter ────────────────────────

    /**
     * @param string $state_code
     * @param string $from        Date string
     * @param string $to          Date string
     * @param string $source      'all' | 'direct' | 'marketplace'
     */
    public static function get_state_sales( $state_code, $from, $to, $source = 'all' ) {
        global $wpdb;

        $where_source = '';
        if ( $source === 'direct' ) {
            $where_source = " AND sale_source = 'direct'";
        } elseif ( $source === 'marketplace' ) {
            $where_source = " AND sale_source = 'marketplace'";
        }

        return (float) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE( SUM(order_amount), 0 )
             FROM {$wpdb->prefix}ntm_sales_tracker
             WHERE state_code = %s
               AND order_date >= %s
               AND order_date <= %s
               {$where_source}",
            strtoupper( $state_code ), $from, $to
        ));
    }

    // ─── Get state transaction count ──────────────────────────────────────────

    public static function get_state_txn_count( $state_code, $from, $to, $source = 'all' ) {
        global $wpdb;

        $where_source = '';
        if ( $source === 'direct' ) {
            $where_source = " AND sale_source = 'direct'";
        } elseif ( $source === 'marketplace' ) {
            $where_source = " AND sale_source = 'marketplace'";
        }

        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT order_id)
             FROM {$wpdb->prefix}ntm_sales_tracker
             WHERE state_code = %s
               AND is_refund   = 0
               AND order_date >= %s
               AND order_date <= %s
               {$where_source}",
            strtoupper( $state_code ), $from, $to
        ));
    }

    // ─── Monthly sales breakdown for charts ──────────────────────────────────

    public static function get_monthly_sales( $state_code, $months = 12 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT
                DATE_FORMAT(order_date, '%%Y-%%m') AS month,
                SUM(order_amount)                   AS total
             FROM {$wpdb->prefix}ntm_sales_tracker
             WHERE state_code = %s
               AND order_date >= DATE_SUB(NOW(), INTERVAL %d MONTH)
             GROUP BY month
             ORDER BY month ASC",
            strtoupper( $state_code ), $months
        ), ARRAY_A ) ?: array();
    }

    // ─── Evaluate all states (daily cron) ────────────────────────────────────

    public static function evaluate_all_states() {
        global $wpdb;
        $states = $wpdb->get_col( "SELECT state_code FROM {$wpdb->prefix}ntm_state_config" );
        foreach ( $states as $state ) {
            NTM_Evaluator::evaluate_state( $state );
        }
    }
}
