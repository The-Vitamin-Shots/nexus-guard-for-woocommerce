<?php
defined( 'ABSPATH' ) || exit;

class NTM_Evaluator {

    /**
     * Evaluate nexus status for a single state.
     * Applies 2026 rules:
     *  - marketplace_excluded: FL/GA/IN/LA only count direct sales
     *  - ignore_txn_threshold: IL/IN/IA/ME/WI/etc — transaction count officially removed
     *  - threshold_sales_type: 'gross' vs 'taxable' for which sales count
     */
    public static function evaluate_state( $state_code ) {
        global $wpdb;

        $state_code = strtoupper( $state_code );
        $config = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ntm_state_config WHERE state_code = %s",
            $state_code
        ) );
        if ( ! $config ) return;

        // Skip no-sales-tax states
        if ( $config->no_sales_tax ) return;

        // Manual override — admin decision takes precedence over all logic
        if ( $config->manual_override ) {
            $active = (int) $config->manual_override_val;
            self::set_nexus_active( $state_code, $active, 'manual_override' );
            return;
        }

        if ( ! $config->auto_mode ) return;

        // Get date range for this state's measurement period
        list( $from, $to ) = self::get_date_range( $config->measurement );

        // Get sales — marketplace excluded states only count direct sales
        $sales = NTM_Tracker::get_state_sales(
            $state_code,
            $from,
            $to,
            $config->marketplace_excluded ? 'direct' : 'all'
        );

        // Get transaction count — only if state still has a txn threshold
        $txns = 0;
        if ( ! $config->ignore_txn_threshold && $config->threshold_txn > 0 ) {
            $txns = NTM_Tracker::get_state_txn_count(
                $state_code,
                $from,
                $to,
                $config->marketplace_excluded ? 'direct' : 'all'
            );
        }

        // Determine nexus
        $nexus     = self::is_nexus_triggered( $config, $sales, $txns );
        $prev      = (int) $config->nexus_active;

        if ( $nexus && ! $prev ) {
            self::set_nexus_active( $state_code, 1, 'auto_threshold_crossed' );
            NTM_Alerts::send_nexus_activated_alert( $state_code, $sales, $txns, $config );
        } elseif ( ! $nexus && $prev ) {
            self::set_nexus_active( $state_code, 0, 'auto_threshold_dropped' );
            NTM_Alerts::send_nexus_deactivated_alert( $state_code, $config );
        } else {
            NTM_Alerts::maybe_send_approach_alert( $state_code, $sales, $txns, $config );
        }
    }

    // ─── Nexus trigger logic ─────────────────────────────────────────────────

    private static function is_nexus_triggered( $config, $sales, $txns ) {
        $rev_threshold = (float) $config->threshold_revenue;
        $txn_threshold = (int)   $config->threshold_txn;
        $and_logic     = (bool)  $config->txn_and_logic;
        $ignore_txn    = (bool)  $config->ignore_txn_threshold;

        // Revenue-only states OR states where txn count is officially removed
        if ( $ignore_txn || $txn_threshold === 0 ) {
            return $sales >= $rev_threshold;
        }

        // AND logic (NY, CT): must meet BOTH thresholds
        if ( $and_logic ) {
            return ( $sales >= $rev_threshold && $txns >= $txn_threshold );
        }

        // OR logic (most states): either threshold triggers nexus
        return ( $sales >= $rev_threshold || $txns >= $txn_threshold );
    }

    // ─── Date range for each measurement period ──────────────────────────────

    public static function get_date_range( $measurement ) {
        switch ( $measurement ) {
            case 'calendar_year':
                // Check both current year AND prior year — if EITHER exceeded threshold, nexus applies.
                // Use Jan 1 of prior year through today as the broadest window.
                $from = date( 'Y-01-01 00:00:00', strtotime( '-1 year' ) );
                $to   = date( 'Y-m-d H:i:s' );
                break;

            case 'prior_year':
                $from = date( 'Y-01-01 00:00:00', strtotime( 'last year January 1' ) );
                $to   = date( 'Y-12-31 23:59:59', strtotime( 'last year December 31' ) );
                break;

            case 'trailing_12':
                $from = date( 'Y-m-d H:i:s', strtotime( '-12 months' ) );
                $to   = date( 'Y-m-d H:i:s' );
                break;

            case '4_quarters':
                // NY: preceding 4 sales tax quarters (Jan-Mar, Apr-Jun, Jul-Sep, Oct-Dec)
                $from = date( 'Y-m-d H:i:s', strtotime( '-12 months' ) );
                $to   = date( 'Y-m-d H:i:s' );
                break;

            default:
                $from = date( 'Y-01-01 00:00:00', strtotime( '-1 year' ) );
                $to   = date( 'Y-m-d H:i:s' );
        }
        return array( $from, $to );
    }

    // ─── Write nexus status to DB with audit trail ───────────────────────────

    public static function set_nexus_active( $state_code, $active, $reason ) {
        global $wpdb;

        $current = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT nexus_active FROM {$wpdb->prefix}ntm_state_config WHERE state_code = %s",
            $state_code
        ));

        if ( $current === $active ) return;

        $wpdb->update(
            $wpdb->prefix . 'ntm_state_config',
            array( 'nexus_active' => $active ),
            array( 'state_code'   => $state_code )
        );

        $wpdb->insert(
            $wpdb->prefix . 'ntm_audit_log',
            array(
                'state_code'  => $state_code,
                'event_type'  => $reason,
                'message'     => sprintf(
                    'Nexus %s for %s. Reason: %s',
                    $active ? 'ACTIVATED' : 'DEACTIVATED',
                    $state_code,
                    str_replace( '_', ' ', $reason )
                ),
                'created_at' => current_time( 'mysql' ),
            )
        );

        // Clear gate cache so checkout updates immediately
        do_action( 'ntm_nexus_status_changed', $state_code, $active );
        NTM_Gate::clear_cache();
    }

    // ─── Get full state stats for dashboard ─────────────────────────────────

    public static function get_state_stats( $state_code ) {
        global $wpdb;

        $config = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ntm_state_config WHERE state_code = %s",
            $state_code
        ) );
        if ( ! $config ) return null;

        list( $from, $to ) = self::get_date_range( $config->measurement );

        $source = $config->marketplace_excluded ? 'direct' : 'all';

        $sales = NTM_Tracker::get_state_sales( $state_code, $from, $to, $source );
        $txns  = ( ! $config->ignore_txn_threshold && $config->threshold_txn > 0 )
                 ? NTM_Tracker::get_state_txn_count( $state_code, $from, $to, $source )
                 : 0;

        // Also get marketplace sales separately (for dashboard info display)
        $marketplace_sales = NTM_Tracker::get_state_sales( $state_code, $from, $to, 'marketplace' );

        $threshold = (float) $config->threshold_revenue;
        $pct       = $threshold > 0 ? min( 100, round( ( $sales / $threshold ) * 100, 1 ) ) : 0;

        return array(
            'config'            => $config,
            'sales'             => $sales,
            'marketplace_sales' => $marketplace_sales,
            'txns'              => $txns,
            'pct'               => $pct,
            'from'              => $from,
            'to'                => $to,
            'source'            => $source,
        );
    }
}
