<?php
defined( 'ABSPATH' ) || exit;

class NTM_Alerts {

    public static function init() {
        // Nothing to hook at boot — alerts are called from Evaluator
    }

    // ─── Nexus just activated ─────────────────────────────────────────────────

    public static function send_nexus_activated_alert( $state_code, $sales, $txns, $config ) {
        if ( ! get_option( 'ntm_alert_100', 1 ) ) return;

        $email   = get_option( 'ntm_alert_email', get_option( 'admin_email' ) );
        $subject = "🚨 ACTION REQUIRED: Economic Nexus Triggered in {$config->state_name} ({$state_code})";

        $message  = "NEXUS TAX MANAGER — URGENT ALERT\n\n";
        $message .= "Your store has crossed the economic nexus threshold for {$config->state_name}.\n";
        $message .= "Tax collection has been AUTOMATICALLY ENABLED for {$state_code} customers.\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "State:              {$config->state_name} ({$state_code})\n";
        $message .= "Sales (period):     $" . number_format( $sales, 2 ) . "\n";
        $message .= "Threshold:          $" . number_format( $config->threshold_revenue, 2 ) . "\n";
        if ( $config->threshold_txn > 0 ) {
            $message .= "Transactions:       {$txns} / {$config->threshold_txn}\n";
        }
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "WHAT YOU MUST DO NOW:\n\n";
        $message .= "1. Register with the {$config->state_name} Department of Revenue IMMEDIATELY.\n";
        $message .= "   Registration URL: {$config->reg_url}\n\n";
        $message .= "2. Tax collection for {$state_code} customers is already active — no action needed in the plugin.\n\n";
        $message .= "3. Once registered, FILE and REMIT collected taxes to {$config->state_name} on schedule.\n\n";
        $message .= "WARNING: Collecting tax without being registered can cause penalties.\n";
        $message .= "Consult a US sales tax professional (TaxJar, Avalara, or a CPA) if unsure.\n\n";
        $message .= "View dashboard: " . admin_url( 'admin.php?page=nexus-tax-manager' ) . "\n";

        wp_mail( $email, $subject, $message );
    }

    // ─── Nexus deactivated ───────────────────────────────────────────────────

    public static function send_nexus_deactivated_alert( $state_code, $config ) {
        $email   = get_option( 'ntm_alert_email', get_option( 'admin_email' ) );
        $subject = "Nexus Tax Manager: Nexus May Have Lapsed in {$config->state_name}";

        $message  = "NEXUS TAX MANAGER — NOTICE\n\n";
        $message .= "Your calculated sales into {$config->state_name} have dropped below the nexus threshold.\n\n";
        $message .= "IMPORTANT: Many states have trailing nexus rules that may require you to\n";
        $message .= "continue collecting tax for a period (often 12 months) after dropping below\n";
        $message .= "the threshold. Check {$config->state_name} rules before stopping collection.\n\n";
        $message .= "The plugin has set {$state_code} to INACTIVE, but verify manually.\n";
        $message .= "You can manually override this in the plugin dashboard.\n\n";
        $message .= "Dashboard: " . admin_url( 'admin.php?page=nexus-tax-manager' ) . "\n";

        wp_mail( $email, $subject, $message );
    }

    // ─── Approaching threshold (revenue) ────────────────────────────────────

    public static function maybe_send_approach_alert( $state_code, $sales, $txns, $config ) {
        $threshold = (float) $config->threshold_revenue;
        if ( $threshold <= 0 ) return;

        $pct = ( $sales / $threshold ) * 100;

        // Check brackets from highest to lowest — alerts at 60, 75, 90
        $bracket = null;
        if ( $pct >= 90 && $pct < 100 && get_option( 'ntm_alert_90', 1 ) ) {
            $bracket = 90;
        } elseif ( $pct >= 75 && $pct < 90 && get_option( 'ntm_alert_75', 1 ) ) {
            $bracket = 75;
        } elseif ( $pct >= 60 && $pct < 75 && get_option( 'ntm_alert_60', 1 ) ) {
            $bracket = 60;
        }

        if ( ! $bracket ) return;

        // Only send once per bracket per state per week
        $transient_key = "ntm_alert_{$state_code}_{$bracket}";
        if ( get_transient( $transient_key ) ) return;
        set_transient( $transient_key, 1, WEEK_IN_SECONDS );

        $email     = get_option( 'ntm_alert_email', get_option( 'admin_email' ) );
        $remaining = max( 0, $threshold - $sales );

        if ( $bracket >= 90 ) {
            $icon    = '🚨';
            $urgency = "URGENT: Register NOW — registration takes 2-4 weeks and you are almost at the limit.";
        } elseif ( $bracket >= 75 ) {
            $icon    = '⚠️';
            $urgency = "Begin registration soon — the process takes 1-4 weeks per state.";
        } else {
            $icon    = '🔔';
            $urgency = "Early warning — start researching the registration process for this state.";
        }

        $subject = "{$icon} Nexus Tax Manager: {$bracket}% of nexus threshold reached in {$config->state_name} ({$state_code})";

        $message  = "NEXUS TAX MANAGER — THRESHOLD WARNING ({$bracket}%)\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "State:              {$config->state_name} ({$state_code})\n";
        $message .= "Sales This Period:  $" . number_format( $sales, 2 ) . "\n";
        $message .= "Nexus Threshold:    $" . number_format( $threshold, 2 ) . "\n";
        $message .= "Progress:           {$bracket}%+\n";
        $message .= "Remaining:          $" . number_format( $remaining, 2 ) . " until nexus triggers\n";
        if ( $config->threshold_txn > 0 ) {
            $txn_remaining = max( 0, $config->threshold_txn - $txns );
            $message .= "Transactions:       {$txns} / {$config->threshold_txn} ({$txn_remaining} remaining)\n";
        }
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "{$urgency}\n\n";
        $message .= "STEPS TO TAKE:\n";
        $message .= "1. Register with {$config->state_name} Dept. of Revenue:\n";
        $message .= "   {$config->reg_url}\n\n";
        $message .= "2. Once registered, the plugin automatically activates tax collection\n";
        $message .= "   the moment the threshold is crossed. No manual action needed.\n\n";
        $message .= "View dashboard: " . admin_url( 'admin.php?page=nexus-tax-manager' ) . "\n";

        wp_mail( $email, $subject, $message );

        // Also check transaction count separately for OR-logic states
        if ( $config->threshold_txn > 0 && ! $config->txn_and_logic ) {
            self::maybe_send_txn_approach_alert( $state_code, $sales, $txns, $config );
        }
    }

    // ─── Transaction count approach alert ────────────────────────────────────

    private static function maybe_send_txn_approach_alert( $state_code, $sales, $txns, $config ) {
        if ( $config->threshold_txn <= 0 ) return;

        $txn_pct = ( $txns / $config->threshold_txn ) * 100;

        $bracket = null;
        if ( $txn_pct >= 90 && $txn_pct < 100 && get_option( 'ntm_alert_90', 1 ) ) {
            $bracket = 90;
        } elseif ( $txn_pct >= 75 && $txn_pct < 90 && get_option( 'ntm_alert_75', 1 ) ) {
            $bracket = 75;
        } elseif ( $txn_pct >= 60 && $txn_pct < 75 && get_option( 'ntm_alert_60', 1 ) ) {
            $bracket = 60;
        }

        if ( ! $bracket ) return;

        $transient_key = "ntm_txn_alert_{$state_code}_{$bracket}";
        if ( get_transient( $transient_key ) ) return;
        set_transient( $transient_key, 1, WEEK_IN_SECONDS );

        $email         = get_option( 'ntm_alert_email', get_option( 'admin_email' ) );
        $txn_remaining = max( 0, $config->threshold_txn - $txns );

        $subject = "🔔 Nexus Tax Manager: Transaction count at {$bracket}%+ in {$config->state_name} ({$state_code})";

        $message  = "NEXUS TAX MANAGER — TRANSACTION COUNT WARNING\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "State:              {$config->state_name} ({$state_code})\n";
        $message .= "Transactions:       {$txns} / {$config->threshold_txn} ({$bracket}%+ reached)\n";
        $message .= "Remaining:          {$txn_remaining} transactions until nexus triggers\n";
        $message .= "Sales:              $" . number_format( $sales, 2 ) . " / $" . number_format( $config->threshold_revenue, 2 ) . "\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "In {$config->state_name}, EITHER the dollar threshold OR the transaction\n";
        $message .= "count threshold triggers nexus — whichever you hit first.\n\n";
        $message .= "Register: {$config->reg_url}\n";
        $message .= "Dashboard: " . admin_url( 'admin.php?page=nexus-tax-manager' ) . "\n";

        wp_mail( $email, $subject, $message );
    }
}
