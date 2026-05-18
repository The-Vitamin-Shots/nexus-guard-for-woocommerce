<?php
defined( 'ABSPATH' ) || exit;

class NTM_Admin {

    public static function init() {
        add_action( 'admin_menu',            array( __CLASS__, 'add_menus' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

        // Form POST handlers
        add_action( 'admin_post_ntm_save_settings',    array( __CLASS__, 'handle_save_settings' ) );
        add_action( 'admin_post_ntm_import_tax_csv',   array( __CLASS__, 'handle_import_tax_csv' ) );
        add_action( 'admin_post_ntm_import_nexus_csv', array( __CLASS__, 'handle_import_nexus_csv' ) );
        add_action( 'admin_post_ntm_export_tax_csv',   array( __CLASS__, 'handle_export_tax_csv' ) );
        add_action( 'admin_post_ntm_state_override',   array( __CLASS__, 'handle_state_override' ) );
        add_action( 'admin_post_ntm_update_threshold', array( __CLASS__, 'handle_update_threshold' ) );
        add_action( 'admin_post_ntm_purge_data',       array( __CLASS__, 'handle_purge_data' ) );

        // AJAX
        add_action( 'wp_ajax_ntm_get_state_chart',  array( __CLASS__, 'ajax_state_chart' ) );
        add_action( 'wp_ajax_ntm_rebuild_sales',    array( __CLASS__, 'ajax_rebuild_sales' ) );
        add_action( 'wp_ajax_ntm_test_alert_email', array( __CLASS__, 'ajax_test_alert_email' ) );
        add_action( 'wp_ajax_ntm_dismiss_notice',   array( __CLASS__, 'ajax_dismiss_notice' ) );
        add_action( 'wp_ajax_ntm_reevaluate_all',    array( __CLASS__, 'ajax_reevaluate_all' ) );

        // Weekly summary cron
        add_action( 'ntm_weekly_summary', array( __CLASS__, 'send_weekly_summary' ) );

        // Auto-enforce business_state setting
        add_action( 'ntm_daily_evaluation', array( __CLASS__, 'enforce_physical_nexus_states' ) );
    }

    // ─── Menus ────────────────────────────────────────────────────────────────

    public static function add_menus() {
        add_menu_page(
            esc_html__( 'US Nexus Tax Compliance', 'nexus-guard-for-woocommerce' ),
            esc_html__( 'Nexus Tax', 'nexus-guard-for-woocommerce' ),
            'manage_woocommerce',
            'nexus-tax-manager',
            array( __CLASS__, 'page_dashboard' ),
            'dashicons-shield-alt',
            56
        );
        $pages = array(
            array( 'nexus-tax-manager', 'Dashboard',       'Dashboard',       'page_dashboard' ),
            array( 'ntm-csv',           'Tax Rate CSV',    'Tax Rate CSV',    'page_csv' ),
            array( 'ntm-thresholds',    'Thresholds',      'Thresholds',      'page_thresholds' ),
            array( 'ntm-settings',      'Settings',        'Settings',        'page_settings' ),
            array( 'ntm-tools',         'Tools & Data',    'Tools & Data',    'page_tools' ),
            array( 'ntm-audit',         'Audit Log',       'Audit Log',       'page_audit' ),
        );
        foreach ( $pages as $p ) {
            add_submenu_page(
                'nexus-tax-manager',
                esc_html__( $p[1], 'nexus-guard-for-woocommerce' ),
                esc_html__( $p[2], 'nexus-guard-for-woocommerce' ),
                'manage_woocommerce',
                $p[0],
                array( __CLASS__, $p[3] )
            );
        }
    }

    // ─── Assets ───────────────────────────────────────────────────────────────

    public static function enqueue_assets( $hook ) {
        $ntm_hooks = array( 'nexus-tax', 'ntm-csv', 'ntm-thresholds', 'ntm-settings', 'ntm-tools', 'ntm-audit' );
        $is_ntm = false;
        foreach ( $ntm_hooks as $h ) {
            if ( strpos( $hook, $h ) !== false ) { $is_ntm = true; break; }
        }
        if ( ! $is_ntm ) return;

        wp_enqueue_style(
            'ntm-admin',
            UNTC_PLUGIN_URL . 'admin/assets/ntm-admin.css',
            array(),
            UNTC_VERSION
        );
        wp_enqueue_script(
            'chart-js',
            'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js',
            array(),
            '4.4.1',
            true
        );
        wp_enqueue_script(
            'ntm-admin',
            UNTC_PLUGIN_URL . 'admin/assets/ntm-admin.js',
            array( 'jquery', 'chart-js' ),
            UNTC_VERSION,
            true
        );
        wp_localize_script( 'ntm-admin', 'NTM', array(
            'ajax_url'          => admin_url( 'admin-ajax.php' ),
            'nonce'             => wp_create_nonce( 'ntm_ajax' ),
            'confirm_rebuild'   => esc_html__( 'This will delete and rebuild all nexus sales data from your order history. This may take a moment. Continue?', 'nexus-guard-for-woocommerce' ),
            'confirm_purge'     => esc_html__( 'This will permanently delete old tracking data. This cannot be undone. Continue?', 'nexus-guard-for-woocommerce' ),
            'rebuilding'        => esc_html__( 'Rebuilding... please wait', 'nexus-guard-for-woocommerce' ),
            'rebuild_done'      => esc_html__( 'Done! Processed %d orders. Reload to see updated status.', 'nexus-guard-for-woocommerce' ),
            'test_sending'      => esc_html__( 'Sending test email...', 'nexus-guard-for-woocommerce' ),
            'test_sent'         => esc_html__( 'Test email sent! Check your inbox.', 'nexus-guard-for-woocommerce' ),
            'test_failed'       => esc_html__( 'Failed to send test email. Check your WordPress mail settings.', 'nexus-guard-for-woocommerce' ),
        ) );
    }

    // ─── Page renderers ───────────────────────────────────────────────────────

    public static function page_dashboard()  { require UNTC_PLUGIN_DIR . 'admin/views/dashboard.php'; }
    public static function page_csv()        { require UNTC_PLUGIN_DIR . 'admin/views/csv-import.php'; }
    public static function page_thresholds() { require UNTC_PLUGIN_DIR . 'admin/views/thresholds.php'; }
    public static function page_settings()   { require UNTC_PLUGIN_DIR . 'admin/views/settings.php'; }
    public static function page_tools()      { require UNTC_PLUGIN_DIR . 'admin/views/tools.php'; }
    public static function page_audit()      { require UNTC_PLUGIN_DIR . 'admin/views/audit.php'; }

    // ─── Save settings ────────────────────────────────────────────────────────

    public static function handle_save_settings() {
        check_admin_referer( 'ntm_settings' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'nexus-guard-for-woocommerce' ) );
        }

        $fields = array(
            // Core
            'ntm_plugin_enabled'            => 'bool',
            'ntm_auto_mode_default'         => 'bool',
            // Measurement
            'ntm_count_field'               => 'select:subtotal,total',
            'ntm_track_marketplace'         => 'bool',
            // Alerts
            'ntm_alert_email'               => 'email',
            'ntm_alert_cc_email'            => 'email',
            'ntm_alert_60'                  => 'bool',
            'ntm_alert_75'                  => 'bool',
            'ntm_alert_90'                  => 'bool',
            'ntm_alert_100'                 => 'bool',
            'ntm_alert_nexus_dropped'       => 'bool',
            // Behavior
            'ntm_fail_safe'                 => 'select:charge,nocharge',
            'ntm_non_us_behavior'           => 'select:pass,block',
            // Order statuses
            'ntm_track_status_completed'    => 'bool',
            'ntm_track_status_processing'   => 'bool',
            'ntm_track_status_refunded'     => 'bool',
            // Compliance
            'ntm_trailing_nexus_months'     => 'int',
            'ntm_physical_nexus_states'     => 'states_list',
            'ntm_business_state'            => 'state_code',
            // Data retention
            'ntm_data_retention_years'      => 'int',
            // Notifications
            'ntm_weekly_summary'            => 'bool',
            'ntm_weekly_summary_day'        => 'select:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            // Display
            'ntm_show_no_tax_states'        => 'bool',
            'ntm_currency_symbol'           => 'text',
            // Advanced
            'ntm_debug_mode'                => 'bool',
            'ntm_cache_ttl_minutes'         => 'int',
        );

        foreach ( $fields as $key => $type ) {
            $val = isset( $_POST[ $key ] ) ? $_POST[ $key ] : null;

            if ( strpos( $type, 'select:' ) === 0 ) {
                $allowed = explode( ',', substr( $type, 7 ) );
                $val     = sanitize_text_field( (string) $val );
                if ( in_array( $val, $allowed, true ) ) {
                    update_option( $key, $val );
                }
            } else {
                switch ( $type ) {
                    case 'bool':
                        update_option( $key, $val !== null ? 1 : 0 );
                        break;
                    case 'email':
                        update_option( $key, sanitize_email( (string) $val ) );
                        break;
                    case 'int':
                        update_option( $key, absint( $val ) );
                        break;
                    case 'text':
                        update_option( $key, sanitize_text_field( (string) $val ) );
                        break;
                    case 'state_code':
                        $sc = strtoupper( sanitize_text_field( (string) $val ) );
                        update_option( $key, ( strlen( $sc ) === 2 || $sc === '' ) ? $sc : '' );
                        break;
                    case 'states_list':
                        // Comma-separated 2-letter state codes
                        $raw    = sanitize_text_field( strtoupper( (string) $val ) );
                        $codes  = array_filter( array_map( 'trim', explode( ',', $raw ) ), function( $c ) { return strlen( $c ) === 2; } );
                        update_option( $key, implode( ',', $codes ) );
                        break;
                }
            }
        }

        // Handle business_state → auto Force ON
        $biz_state = get_option( 'ntm_business_state', '' );
        if ( $biz_state ) {
            self::enforce_physical_nexus_states();
        }

        // Handle weekly summary cron toggle
        if ( get_option( 'ntm_weekly_summary', 0 ) ) {
            if ( ! wp_next_scheduled( 'ntm_weekly_summary' ) ) {
                wp_schedule_event( strtotime( 'next monday 8:00am' ), 'weekly', 'ntm_weekly_summary' );
            }
        } else {
            wp_clear_scheduled_hook( 'ntm_weekly_summary' );
        }

        NTM_Gate::clear_cache();
        wp_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=ntm-settings' ) ) );
        exit;
    }

    // ─── Enforce physical nexus states ───────────────────────────────────────

    public static function enforce_physical_nexus_states() {
        global $wpdb;

        // Business home state → always Force ON
        $biz_state = strtoupper( trim( get_option( 'ntm_business_state', '' ) ) );
        if ( strlen( $biz_state ) === 2 ) {
            $wpdb->update(
                $wpdb->prefix . 'ntm_state_config',
                array( 'manual_override' => 1, 'manual_override_val' => 1, 'nexus_active' => 1 ),
                array( 'state_code' => $biz_state )
            );
        }

        // Additional physical nexus states (FBA, office, etc.)
        $phys_raw = get_option( 'ntm_physical_nexus_states', '' );
        if ( $phys_raw ) {
            $phys_states = array_filter( array_map( 'trim', explode( ',', strtoupper( $phys_raw ) ) ), function( $c ) { return strlen( $c ) === 2; } );
            foreach ( $phys_states as $state ) {
                $wpdb->update(
                    $wpdb->prefix . 'ntm_state_config',
                    array( 'manual_override' => 1, 'manual_override_val' => 1, 'nexus_active' => 1 ),
                    array( 'state_code' => $state )
                );
            }
        }

        NTM_Gate::clear_cache();
    }

    // ─── CSV Import: Tax Rates ────────────────────────────────────────────────

    public static function handle_import_tax_csv() {
        check_admin_referer( 'ntm_import_tax_csv' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'nexus-guard-for-woocommerce' ) );
        }

        if ( empty( $_FILES['ntm_tax_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['ntm_tax_csv']['tmp_name'] ) ) {
            wp_redirect( add_query_arg( 'error', 'no_file', admin_url( 'admin.php?page=ntm-csv' ) ) );
            exit;
        }

        if ( isset( $_FILES['ntm_tax_csv']['size'] ) && $_FILES['ntm_tax_csv']['size'] > 5 * 1024 * 1024 ) {
            wp_redirect( add_query_arg( 'error', 'file_too_large', admin_url( 'admin.php?page=ntm-csv' ) ) );
            exit;
        }

        $file_name = sanitize_file_name( $_FILES['ntm_tax_csv']['name'] );
        if ( 'csv' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
            wp_redirect( add_query_arg( 'error', 'invalid_type', admin_url( 'admin.php?page=ntm-csv' ) ) );
            exit;
        }

        $result = NTM_CSV_Importer::import_wc_tax_rates( $_FILES['ntm_tax_csv']['tmp_name'] );

        wp_redirect( add_query_arg( array(
            'imported' => absint( $result['imported'] ),
            'updated'  => absint( $result['updated'] ?? 0 ),
            'err'      => absint( count( $result['errors'] ) ),
        ), admin_url( 'admin.php?page=ntm-csv' ) ) );
        exit;
    }

    // ─── CSV Import: Nexus Thresholds ─────────────────────────────────────────

    public static function handle_import_nexus_csv() {
        check_admin_referer( 'ntm_import_nexus_csv' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'nexus-guard-for-woocommerce' ) );
        }

        if ( empty( $_FILES['ntm_nexus_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['ntm_nexus_csv']['tmp_name'] ) ) {
            wp_redirect( add_query_arg( 'error', 'no_file', admin_url( 'admin.php?page=ntm-csv' ) ) );
            exit;
        }

        if ( isset( $_FILES['ntm_nexus_csv']['size'] ) && $_FILES['ntm_nexus_csv']['size'] > 2 * 1024 * 1024 ) {
            wp_redirect( add_query_arg( 'error', 'file_too_large', admin_url( 'admin.php?page=ntm-csv' ) ) );
            exit;
        }

        $file_name = sanitize_file_name( $_FILES['ntm_nexus_csv']['name'] );
        if ( 'csv' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
            wp_redirect( add_query_arg( 'error', 'invalid_type', admin_url( 'admin.php?page=ntm-csv' ) ) );
            exit;
        }

        $result = NTM_CSV_Importer::import_nexus_thresholds( $_FILES['ntm_nexus_csv']['tmp_name'] );

        wp_redirect( add_query_arg( 'nexus_updated', absint( $result['updated'] ), admin_url( 'admin.php?page=ntm-csv' ) ) );
        exit;
    }

    // ─── Export Tax Rates CSV ─────────────────────────────────────────────────

    public static function handle_export_tax_csv() {
        check_admin_referer( 'ntm_export_tax_csv' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'nexus-guard-for-woocommerce' ) );
        }

        $csv = NTM_CSV_Importer::export_wc_tax_rates_csv();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="wc-tax-rates-' . gmdate( 'Y-m-d' ) . '.csv"' );
        header( 'Pragma: no-cache' );
        echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    // ─── State Override ───────────────────────────────────────────────────────

    public static function handle_state_override() {
        check_admin_referer( 'ntm_state_override' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'nexus-guard-for-woocommerce' ) );
        }

        global $wpdb;
        $state  = strtoupper( sanitize_text_field( $_POST['state_code'] ?? '' ) );
        $action = sanitize_text_field( $_POST['override_action'] ?? 'auto' );

        if ( strlen( $state ) !== 2 ) {
            wp_redirect( add_query_arg( 'error', 'invalid_state', admin_url( 'admin.php?page=nexus-tax-manager' ) ) );
            exit;
        }

        switch ( $action ) {
            case 'force_on':
                $wpdb->update(
                    $wpdb->prefix . 'ntm_state_config',
                    array( 'manual_override' => 1, 'manual_override_val' => 1, 'nexus_active' => 1 ),
                    array( 'state_code' => $state )
                );
                NTM_Evaluator::set_nexus_active( $state, 1, 'admin_force_on' );
                break;
            case 'force_off':
                $wpdb->update(
                    $wpdb->prefix . 'ntm_state_config',
                    array( 'manual_override' => 1, 'manual_override_val' => 0, 'nexus_active' => 0 ),
                    array( 'state_code' => $state )
                );
                NTM_Evaluator::set_nexus_active( $state, 0, 'admin_force_off' );
                break;
            default:
                $wpdb->update(
                    $wpdb->prefix . 'ntm_state_config',
                    array( 'manual_override' => 0 ),
                    array( 'state_code' => $state )
                );
                NTM_Evaluator::evaluate_state( $state );
                break;
        }

        NTM_Gate::clear_cache();
        wp_redirect( add_query_arg( 'state_saved', $state, admin_url( 'admin.php?page=nexus-tax-manager' ) ) );
        exit;
    }

    // ─── Update Threshold ─────────────────────────────────────────────────────

    public static function handle_update_threshold() {
        check_admin_referer( 'ntm_update_threshold' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'nexus-guard-for-woocommerce' ) );
        }

        global $wpdb;
        $state = strtoupper( sanitize_text_field( $_POST['state_code'] ?? '' ) );
        if ( strlen( $state ) !== 2 ) {
            wp_redirect( admin_url( 'admin.php?page=ntm-thresholds' ) );
            exit;
        }

        $allowed_measurements  = array( 'calendar_year', 'trailing_12', 'prior_year', '4_quarters' );
        $allowed_sales_types   = array( 'gross', 'taxable' );
        $measurement           = sanitize_text_field( $_POST['measurement'] ?? 'calendar_year' );
        $threshold_sales_type  = sanitize_text_field( $_POST['threshold_sales_type'] ?? 'gross' );

        if ( ! in_array( $measurement, $allowed_measurements, true ) )         $measurement = 'calendar_year';
        if ( ! in_array( $threshold_sales_type, $allowed_sales_types, true ) ) $threshold_sales_type = 'gross';

        $update = array(
            'threshold_revenue'    => (float) ( $_POST['threshold_revenue'] ?? 100000 ),
            'threshold_txn'        => absint( $_POST['threshold_txn'] ?? 0 ),
            'txn_and_logic'        => isset( $_POST['txn_and_logic'] ) ? 1 : 0,
            'ignore_txn_threshold' => isset( $_POST['ignore_txn_threshold'] ) ? 1 : 0,
            'measurement'          => $measurement,
            'threshold_sales_type' => $threshold_sales_type,
            'marketplace_excluded' => isset( $_POST['marketplace_excluded'] ) ? 1 : 0,
            'supplement_exempt'    => isset( $_POST['supplement_exempt'] ) ? 1 : 0,
            'saas_exempt'          => isset( $_POST['saas_exempt'] ) ? 1 : 0,
            'home_rule'            => isset( $_POST['home_rule'] ) ? 1 : 0,
            'notes'                => sanitize_textarea_field( $_POST['notes'] ?? '' ),
        );

        $wpdb->update( $wpdb->prefix . 'ntm_state_config', $update, array( 'state_code' => $state ) );

        NTM_Evaluator::evaluate_state( $state );
        NTM_Gate::clear_cache();

        wp_redirect( add_query_arg( 'saved', $state, admin_url( 'admin.php?page=ntm-thresholds' ) ) );
        exit;
    }

    // ─── Purge old data ───────────────────────────────────────────────────────

    public static function handle_purge_data() {
        check_admin_referer( 'ntm_purge_data' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'nexus-guard-for-woocommerce' ) );
        }

        global $wpdb;
        $years   = absint( get_option( 'ntm_data_retention_years', 7 ) );
        $cutoff  = gmdate( 'Y-m-d H:i:s', strtotime( "-{$years} years" ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}ntm_sales_tracker WHERE order_date < %s",
            $cutoff
        ) );

        // Also purge old audit log entries
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}ntm_audit_log WHERE created_at < %s",
            $cutoff
        ) );

        wp_redirect( add_query_arg( 'purged', absint( $deleted ), admin_url( 'admin.php?page=ntm-tools' ) ) );
        exit;
    }

    // ─── Weekly summary email ─────────────────────────────────────────────────

    public static function send_weekly_summary() {
        if ( ! get_option( 'ntm_weekly_summary', 0 ) ) return;

        global $wpdb;
        $states = $wpdb->get_results(
            "SELECT sc.*, COUNT(st.id) as recent_orders,
                    COALESCE(SUM(st.order_amount),0) as recent_sales
             FROM {$wpdb->prefix}ntm_state_config sc
             LEFT JOIN {$wpdb->prefix}ntm_sales_tracker st
                 ON sc.state_code = st.state_code
                 AND st.order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                 AND st.is_refund = 0
             WHERE sc.no_sales_tax = 0
             GROUP BY sc.state_code
             ORDER BY recent_sales DESC"
        ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

        $email   = get_option( 'ntm_alert_email', get_option( 'admin_email' ) );
        $subject = sprintf( '[%s] Weekly Nexus Tax Summary — %s', get_bloginfo( 'name' ), gmdate( 'M j, Y' ) );

        $active_states   = array_filter( $states, function( $s ) { return $s->nexus_active; } );
        $warning_states  = array_filter( $states, function( $s ) { return ! $s->nexus_active && $s->recent_sales > 0; } );

        $message  = "WEEKLY NEXUS TAX COMPLIANCE SUMMARY\n";
        $message .= "Week ending: " . gmdate( 'F j, Y' ) . "\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

        $message .= "ACTIVE NEXUS STATES (" . count( $active_states ) . "):\n";
        foreach ( $active_states as $s ) {
            $message .= "  • {$s->state_name} ({$s->state_code}) — $" . number_format( $s->recent_sales, 2 ) . " this week\n";
        }

        $message .= "\nSTATES WITH RECENT SALES (NOT YET AT NEXUS):\n";
        foreach ( $warning_states as $s ) {
            $stats = NTM_Evaluator::get_state_stats( $s->state_code );
            if ( $stats && $stats['pct'] > 0 ) {
                $message .= "  • {$s->state_name}: $" . number_format( $stats['sales'], 2 ) . " / $" . number_format( $s->threshold_revenue, 0 ) . " (" . $stats['pct'] . "%)\n";
            }
        }

        $message .= "\nView full dashboard: " . admin_url( 'admin.php?page=nexus-tax-manager' ) . "\n";

        wp_mail( $email, $subject, $message );
    }

    // ─── AJAX: State chart data ───────────────────────────────────────────────

    public static function ajax_state_chart() {
        check_ajax_referer( 'ntm_ajax', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error( 'Unauthorized' );
        $state = strtoupper( sanitize_text_field( $_POST['state'] ?? '' ) );
        if ( strlen( $state ) !== 2 ) wp_send_json_error( 'Invalid state' );
        $data  = NTM_Tracker::get_monthly_sales( $state, 12 );
        wp_send_json_success( $data );
    }

    // ─── AJAX: Rebuild sales data ─────────────────────────────────────────────

    public static function ajax_rebuild_sales() {
        check_ajax_referer( 'ntm_ajax', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error( 'Unauthorized' );

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}ntm_sales_tracker" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

        $statuses = array();
        if ( get_option( 'ntm_track_status_completed', 1 ) )  $statuses[] = 'completed';
        if ( get_option( 'ntm_track_status_processing', 1 ) ) $statuses[] = 'processing';
        if ( empty( $statuses ) ) $statuses = array( 'completed', 'processing' );

        $order_ids = wc_get_orders( array(
            'status' => $statuses,
            'limit'  => -1,
            'return' => 'ids',
        ) );

        $count = 0;
        foreach ( $order_ids as $order_id ) {
            NTM_Tracker::record_completed_order( $order_id );
            $count++;
        }

        NTM_Tracker::evaluate_all_states();
        self::enforce_physical_nexus_states();

        wp_send_json_success( array( 'orders_processed' => $count ) );
    }

    // ─── AJAX: Test alert email ───────────────────────────────────────────────

    public static function ajax_test_alert_email() {
        check_ajax_referer( 'ntm_ajax', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error( 'Unauthorized' );

        $email   = get_option( 'ntm_alert_email', get_option( 'admin_email' ) );
        $subject = sprintf( '[%s] Test Alert — US Nexus Tax Compliance', get_bloginfo( 'name' ) );
        $message  = "This is a test alert from US Nexus Tax Compliance for WooCommerce.\n\n";
        $message .= "If you received this, your alert emails are working correctly.\n\n";
        $message .= "Your alert address: {$email}\n";
        $message .= "Plugin version: " . UNTC_VERSION . "\n";
        $message .= "Site: " . get_bloginfo( 'url' ) . "\n";
        $message .= "Sent at: " . current_time( 'mysql' ) . "\n";

        $sent = wp_mail( $email, $subject, $message );
        if ( $sent ) {
            wp_send_json_success( array( 'email' => $email ) );
        } else {
            wp_send_json_error( 'wp_mail returned false' );
        }
    }

    // ─── AJAX: Dismiss notice ─────────────────────────────────────────────────

    public static function ajax_dismiss_notice() {
        check_ajax_referer( 'ntm_ajax', 'nonce' );
        $notice = sanitize_key( $_POST['notice'] ?? '' );
        if ( $notice ) {
            update_option( 'ntm_dismissed_' . $notice, 1 );
        }
        wp_send_json_success();
    }

    // ─── AJAX: Re-evaluate all states ────────────────────────────────────────

    public static function ajax_reevaluate_all() {
        check_ajax_referer( 'ntm_ajax', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error( 'Unauthorized' );

        NTM_Tracker::evaluate_all_states();
        self::enforce_physical_nexus_states();
        NTM_Gate::clear_cache();

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $active = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ntm_state_config WHERE nexus_active = 1" );
        wp_send_json_success( array( 'active_states' => $active ) );
    }
}
