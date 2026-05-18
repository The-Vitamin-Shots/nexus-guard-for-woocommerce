<?php
defined( 'ABSPATH' ) || exit;

class NTM_Installer {

    public static function activate() {
        self::create_tables();
        self::seed_state_config();
        self::schedule_cron();

        if ( ! get_option( 'ntm_activated_at' ) ) {
            update_option( 'ntm_activated_at', current_time( 'mysql' ) );
        }

        // All plugin defaults — only set if not already saved (safe on upgrade)
        $defaults = array(
            // Core
            'ntm_plugin_enabled'            => 1,
            'ntm_auto_mode_default'         => 1,
            // Sales measurement
            'ntm_count_field'               => 'subtotal',
            'ntm_track_marketplace'         => 0,
            // Alerts
            'ntm_alert_email'               => get_option( 'admin_email' ),
            'ntm_alert_cc_email'            => '',
            'ntm_alert_60'                  => 1,
            'ntm_alert_75'                  => 1,
            'ntm_alert_90'                  => 1,
            'ntm_alert_100'                 => 1,
            'ntm_alert_nexus_dropped'       => 1,
            // Threshold behavior
            'ntm_fail_safe'                 => 'charge',   // charge|nocharge — what to do if state unknown
            'ntm_non_us_behavior'           => 'pass',     // pass|block — non-US orders
            // Order statuses to track
            'ntm_track_status_completed'    => 1,
            'ntm_track_status_processing'   => 1,
            'ntm_track_status_refunded'     => 1,
            // Display
            'ntm_dashboard_rows_per_page'   => 'all',      // all|50|25
            'ntm_show_no_tax_states'        => 1,
            'ntm_currency_symbol'           => '$',
            // Compliance
            'ntm_trailing_nexus_months'     => 12,         // months to warn about trailing nexus
            'ntm_physical_nexus_states'     => '',          // comma-separated state codes
            'ntm_business_state'            => '',          // home state — always Force ON
            // Data retention
            'ntm_data_retention_years'      => 7,          // years to keep sales tracking data
            // Notifications
            'ntm_weekly_summary'            => 0,
            'ntm_weekly_summary_day'        => 'monday',
            // Advanced
            'ntm_debug_mode'                => 0,
            'ntm_cache_ttl_minutes'         => 60,
        );

        foreach ( $defaults as $key => $value ) {
            if ( get_option( $key ) === false ) {
                add_option( $key, $value );
            }
        }

        flush_rewrite_rules();
    }

    public static function deactivate() {
        wp_clear_scheduled_hook( 'ntm_daily_evaluation' );
        wp_clear_scheduled_hook( 'ntm_weekly_summary' );
    }

    // ─── Table creation ──────────────────────────────────────────────────────

    public static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        $sql = array();

        // Sales tracker
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ntm_sales_tracker (
            id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id      BIGINT(20) UNSIGNED NOT NULL,
            state_code    VARCHAR(2)          NOT NULL,
            order_amount  DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
            order_date    DATETIME            NOT NULL,
            is_refund     TINYINT(1)          NOT NULL DEFAULT 0,
            sale_source   VARCHAR(20)         NOT NULL DEFAULT 'direct',
            created_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_state_date   (state_code, order_date),
            KEY idx_state_source (state_code, sale_source),
            KEY idx_order_id     (order_id)
        ) $charset;";

        // State configuration
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ntm_state_config (
            id                   INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            state_code           VARCHAR(2)       NOT NULL,
            state_name           VARCHAR(60)      NOT NULL,
            threshold_revenue    DECIMAL(12,2)    NOT NULL DEFAULT 100000.00,
            threshold_txn        INT(11)          NOT NULL DEFAULT 0,
            txn_and_logic        TINYINT(1)       NOT NULL DEFAULT 0,
            ignore_txn_threshold TINYINT(1)       NOT NULL DEFAULT 0,
            measurement          VARCHAR(20)      NOT NULL DEFAULT 'calendar_year',
            threshold_sales_type VARCHAR(10)      NOT NULL DEFAULT 'gross',
            marketplace_excluded TINYINT(1)       NOT NULL DEFAULT 0,
            no_sales_tax         TINYINT(1)       NOT NULL DEFAULT 0,
            supplement_exempt    TINYINT(1)       NOT NULL DEFAULT 0,
            saas_exempt          TINYINT(1)       NOT NULL DEFAULT 0,
            home_rule            TINYINT(1)       NOT NULL DEFAULT 0,
            nexus_active         TINYINT(1)       NOT NULL DEFAULT 0,
            auto_mode            TINYINT(1)       NOT NULL DEFAULT 1,
            manual_override      TINYINT(1)       NOT NULL DEFAULT 0,
            manual_override_val  TINYINT(1)       NOT NULL DEFAULT 0,
            notes                TEXT,
            reg_url              VARCHAR(255),
            updated_at           DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_state (state_code)
        ) $charset;";

        // Audit log
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ntm_audit_log (
            id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            state_code   VARCHAR(2)          NOT NULL,
            event_type   VARCHAR(30)         NOT NULL,
            message      TEXT,
            created_at   DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_state (state_code),
            KEY idx_event (event_type)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        foreach ( $sql as $query ) {
            dbDelta( $query );
        }

        // Safe upgrade: add any missing columns from older installs
        self::maybe_add_column(
            $wpdb->prefix . 'ntm_sales_tracker',
            'sale_source',
            "ALTER TABLE {$wpdb->prefix}ntm_sales_tracker ADD COLUMN sale_source VARCHAR(20) NOT NULL DEFAULT 'direct'"
        );

        $config_table = $wpdb->prefix . 'ntm_state_config';
        $col_upgrades = array(
            'ignore_txn_threshold' => "ALTER TABLE {$config_table} ADD COLUMN ignore_txn_threshold TINYINT(1) NOT NULL DEFAULT 0",
            'threshold_sales_type' => "ALTER TABLE {$config_table} ADD COLUMN threshold_sales_type VARCHAR(10) NOT NULL DEFAULT 'gross'",
            'marketplace_excluded' => "ALTER TABLE {$config_table} ADD COLUMN marketplace_excluded TINYINT(1) NOT NULL DEFAULT 0",
            'supplement_exempt'    => "ALTER TABLE {$config_table} ADD COLUMN supplement_exempt TINYINT(1) NOT NULL DEFAULT 0",
            'saas_exempt'          => "ALTER TABLE {$config_table} ADD COLUMN saas_exempt TINYINT(1) NOT NULL DEFAULT 0",
            'home_rule'            => "ALTER TABLE {$config_table} ADD COLUMN home_rule TINYINT(1) NOT NULL DEFAULT 0",
        );
        foreach ( $col_upgrades as $col_name => $alter_sql ) {
            self::maybe_add_column( $config_table, $col_name, $alter_sql );
        }
    }

    // ─── Seed / update state config ──────────────────────────────────────────

    public static function seed_state_config() {
        global $wpdb;
        $table      = $wpdb->prefix . 'ntm_state_config';
        $thresholds = ntm_get_default_thresholds();

        foreach ( $thresholds as $code => $data ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$table} WHERE state_code = %s", $code
            ) );

            $row = array(
                'state_code'           => $code,
                'state_name'           => $data['name'],
                'threshold_revenue'    => $data['threshold_revenue'],
                'threshold_txn'        => $data['threshold_txn'],
                'txn_and_logic'        => (int) $data['txn_and_logic'],
                'ignore_txn_threshold' => (int) $data['ignore_txn_threshold'],
                'measurement'          => $data['measurement'],
                'threshold_sales_type' => $data['threshold_sales_type'],
                'marketplace_excluded' => (int) $data['marketplace_excluded'],
                'no_sales_tax'         => (int) $data['no_sales_tax'],
                'supplement_exempt'    => (int) $data['supplement_exempt'],
                'saas_exempt'          => (int) $data['saas_exempt'],
                'home_rule'            => (int) $data['home_rule'],
                'notes'                => $data['notes'],
                'reg_url'              => $data['reg_url'],
            );

            if ( ! $exists ) {
                $row['nexus_active'] = 0;
                $row['auto_mode']    = 1;
                $wpdb->insert( $table, $row );
            } else {
                // Update compliance data but preserve admin nexus/override settings
                unset( $row['state_code'] );
                $wpdb->update( $table, $row, array( 'state_code' => $code ) );
            }
        }

        // Apply business_state Force ON if set
        $biz_state = get_option( 'ntm_business_state', '' );
        if ( $biz_state && strlen( $biz_state ) === 2 ) {
            $wpdb->update( $table,
                array( 'manual_override' => 1, 'manual_override_val' => 1, 'nexus_active' => 1 ),
                array( 'state_code' => strtoupper( $biz_state ) )
            );
        }
    }

    public static function schedule_cron() {
        if ( ! wp_next_scheduled( 'ntm_daily_evaluation' ) ) {
            wp_schedule_event( time(), 'daily', 'ntm_daily_evaluation' );
        }
        // Weekly summary cron
        if ( get_option( 'ntm_weekly_summary', 0 ) && ! wp_next_scheduled( 'ntm_weekly_summary' ) ) {
            wp_schedule_event( strtotime( 'next monday 8:00am' ), 'weekly', 'ntm_weekly_summary' );
        }
    }

    /**
     * Safely add a DB column only if it doesn't exist. MySQL 5.6+ compatible.
     */
    private static function maybe_add_column( $table, $column, $alter_sql ) {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
        $exists = $wpdb->get_results( "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'" );
        if ( empty( $exists ) ) {
            $wpdb->query( $alter_sql );
        }
        // phpcs:enable
    }
}
