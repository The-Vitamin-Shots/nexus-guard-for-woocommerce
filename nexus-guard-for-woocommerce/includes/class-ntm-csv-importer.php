<?php
defined( 'ABSPATH' ) || exit;

/**
 * NTM_CSV_Importer
 *
 * Handles two types of CSV imports:
 * 1. Tax Rate CSV  — Updates WooCommerce's built-in tax rate table
 *                    (same format as WooCommerce's own CSV import)
 * 2. Nexus Threshold CSV — Updates this plugin's state threshold config
 */
class NTM_CSV_Importer {

    // ─── Import a WooCommerce Tax Rate CSV ───────────────────────────────────

    /**
     * Imports a tax rates CSV in WooCommerce standard format.
     *
     * WooCommerce standard CSV columns:
     * country_code, state_code, zip_code, city, rate, tax_name, priority, compound, shipping, order
     *
     * Returns array: [ 'imported' => N, 'errors' => [...] ]
     */
    public static function import_wc_tax_rates( $file_path ) {
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        if ( ! file_exists( $file_path ) ) {
            return array( 'imported' => 0, 'errors' => array( 'File not found.' ) );
        }

        global $wpdb;
        $results = array( 'imported' => 0, 'updated' => 0, 'errors' => array() );

        $handle = fopen( $file_path, 'r' );
        if ( ! $handle ) {
            return array( 'imported' => 0, 'errors' => array( 'Cannot open file.' ) );
        }

        // Read header row
        $headers = fgetcsv( $handle );
        if ( ! $headers ) {
            fclose( $handle );
            return array( 'imported' => 0, 'errors' => array( 'Empty CSV file.' ) );
        }

        // Normalize headers
        $headers = array_map( 'strtolower', array_map( 'trim', $headers ) );

        // Validate required columns
        $required = array( 'country_code', 'state_code', 'rate', 'tax_name' );
        foreach ( $required as $req ) {
            if ( ! in_array( $req, $headers, true ) ) {
                fclose( $handle );
                return array( 'imported' => 0, 'errors' => array( "Missing required column: {$req}" ) );
            }
        }

        $col = array_flip( $headers );
        $row_num = 1;

        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            $row_num++;

            if ( count( $row ) < count( $required ) ) {
                $results['errors'][] = "Row {$row_num}: Too few columns, skipped.";
                continue;
            }

            $country  = isset( $col['country_code'] ) ? sanitize_text_field( $row[ $col['country_code'] ] ) : 'US';
            $state    = isset( $col['state_code'] )   ? sanitize_text_field( $row[ $col['state_code'] ] )   : '';
            $zip      = isset( $col['zip_code'] )      ? sanitize_text_field( $row[ $col['zip_code'] ] )     : '*';
            $city     = isset( $col['city'] )          ? sanitize_text_field( $row[ $col['city'] ] )         : '*';
            $rate     = isset( $col['rate'] )          ? (float) $row[ $col['rate'] ]                        : 0;
            $name     = isset( $col['tax_name'] )      ? sanitize_text_field( $row[ $col['tax_name'] ] )     : 'Tax';
            $priority = isset( $col['priority'] )      ? (int) $row[ $col['priority'] ]                      : 1;
            $compound = isset( $col['compound'] )      ? (int) $row[ $col['compound'] ]                      : 0;
            $shipping = isset( $col['shipping'] )      ? (int) $row[ $col['shipping'] ]                      : 1;

            if ( empty( $country ) ) $country = 'US';
            if ( empty( $zip ) )     $zip      = '*';

            // Get or create tax class slug ('standard' for standard rate)
            $tax_rate_class = '';

            // Check if a rate already exists for this country+state+zip+class
            $existing = $wpdb->get_var( $wpdb->prepare(
                "SELECT tax_rate_id
                 FROM {$wpdb->prefix}woocommerce_tax_rates
                 WHERE tax_rate_country  = %s
                   AND tax_rate_state    = %s
                   AND tax_rate_class    = %s
                   AND tax_rate_priority = %d
                 LIMIT 1",
                $country, $state, $tax_rate_class, $priority
            ));

            if ( $existing ) {
                // Update existing
                $wpdb->update(
                    $wpdb->prefix . 'woocommerce_tax_rates',
                    array(
                        'tax_rate'          => $rate,
                        'tax_rate_name'     => $name,
                        'tax_rate_compound' => $compound,
                        'tax_rate_shipping' => $shipping,
                    ),
                    array( 'tax_rate_id' => $existing ),
                    array( '%f', '%s', '%d', '%d' ),
                    array( '%d' )
                );

                // Update zip/city locations
                self::update_tax_rate_locations( $existing, $zip, $city );
                $results['updated']++;

            } else {
                // Insert new rate
                $wpdb->insert(
                    $wpdb->prefix . 'woocommerce_tax_rates',
                    array(
                        'tax_rate_country'  => $country,
                        'tax_rate_state'    => $state,
                        'tax_rate'          => $rate,
                        'tax_rate_name'     => $name,
                        'tax_rate_priority' => $priority,
                        'tax_rate_compound' => $compound,
                        'tax_rate_shipping' => $shipping,
                        'tax_rate_order'    => isset( $col['order'] ) ? (int) $row[ $col['order'] ] : 0,
                        'tax_rate_class'    => $tax_rate_class,
                    ),
                    array( '%s','%s','%f','%s','%d','%d','%d','%d','%s' )
                );

                $new_id = $wpdb->insert_id;
                self::update_tax_rate_locations( $new_id, $zip, $city );
                $results['imported']++;
            }
        }

        fclose( $handle );

        // Clear WC tax cache
        WC_Cache_Helper::invalidate_cache_group( 'taxes' );
        delete_transient( 'wc_tax_rates' );
        // phpcs:enable

        return $results;
    }

    // ─── Helper: update zip/city locations ───────────────────────────────────

    private static function update_tax_rate_locations( $rate_id, $zip, $city ) {
        global $wpdb;

        $wpdb->delete(
            $wpdb->prefix . 'woocommerce_tax_rate_locations',
            array( 'tax_rate_id' => $rate_id )
        );

        if ( $zip && $zip !== '*' ) {
            $zips = array_map( 'trim', explode( ';', $zip ) );
            foreach ( $zips as $z ) {
                if ( $z ) {
                    $wpdb->insert(
                        $wpdb->prefix . 'woocommerce_tax_rate_locations',
                        array( 'location_code' => $z, 'tax_rate_id' => $rate_id, 'location_type' => 'postcode' ),
                        array( '%s', '%d', '%s' )
                    );
                }
            }
        }

        if ( $city && $city !== '*' ) {
            $cities = array_map( 'trim', explode( ';', $city ) );
            foreach ( $cities as $c ) {
                if ( $c ) {
                    $wpdb->insert(
                        $wpdb->prefix . 'woocommerce_tax_rate_locations',
                        array( 'location_code' => strtoupper( $c ), 'tax_rate_id' => $rate_id, 'location_type' => 'city' ),
                        array( '%s', '%d', '%s' )
                    );
                }
            }
        }
    }

    // ─── Import Nexus Threshold CSV ───────────────────────────────────────────

    /**
     * Update nexus thresholds from a CSV.
     *
     * Expected columns: state_code, threshold_revenue, threshold_txn, txn_and_logic, measurement, notes
     * Only state_code and threshold_revenue are required.
     *
     * Returns array: [ 'updated' => N, 'errors' => [...] ]
     */
    public static function import_nexus_thresholds( $file_path ) {
        if ( ! file_exists( $file_path ) ) {
            return array( 'updated' => 0, 'errors' => array( 'File not found.' ) );
        }

        global $wpdb;
        $results = array( 'updated' => 0, 'errors' => array() );

        $handle = fopen( $file_path, 'r' );
        if ( ! $handle ) {
            return array( 'updated' => 0, 'errors' => array( 'Cannot open file.' ) );
        }

        $headers = fgetcsv( $handle );
        if ( ! $headers ) {
            fclose( $handle );
            return array( 'updated' => 0, 'errors' => array( 'Empty file.' ) );
        }

        $headers = array_map( 'strtolower', array_map( 'trim', $headers ) );
        $col     = array_flip( $headers );

        if ( ! isset( $col['state_code'] ) || ! isset( $col['threshold_revenue'] ) ) {
            fclose( $handle );
            return array( 'updated' => 0, 'errors' => array( 'CSV must have state_code and threshold_revenue columns.' ) );
        }

        $row_num = 1;
        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            $row_num++;
            $state = strtoupper( sanitize_text_field( $row[ $col['state_code'] ] ?? '' ) );
            if ( strlen( $state ) !== 2 ) {
                $results['errors'][] = "Row {$row_num}: Invalid state code '{$state}', skipped.";
                continue;
            }

            $update = array(
                'threshold_revenue' => (float) ( $row[ $col['threshold_revenue'] ] ?? 100000 ),
            );
            if ( isset( $col['threshold_txn'] ) ) {
                $update['threshold_txn'] = (int) $row[ $col['threshold_txn'] ];
            }
            if ( isset( $col['txn_and_logic'] ) ) {
                $update['txn_and_logic'] = ( strtolower( $row[ $col['txn_and_logic'] ] ) === 'yes' || $row[ $col['txn_and_logic'] ] == '1' ) ? 1 : 0;
            }
            if ( isset( $col['measurement'] ) && ! empty( $row[ $col['measurement'] ] ) ) {
                $update['measurement'] = sanitize_text_field( $row[ $col['measurement'] ] );
            }
            if ( isset( $col['notes'] ) ) {
                $update['notes'] = sanitize_textarea_field( $row[ $col['notes'] ] );
            }

            $affected = $wpdb->update(
                $wpdb->prefix . 'ntm_state_config',
                $update,
                array( 'state_code' => $state )
            );

            if ( $affected !== false ) {
                $results['updated']++;
            } else {
                $results['errors'][] = "Row {$row_num}: DB error updating {$state}.";
            }
        }

        fclose( $handle );
        return $results;
    }

    // ─── Export current WC tax rates as CSV ──────────────────────────────────

    public static function export_wc_tax_rates_csv() {
        global $wpdb;

        $rates = $wpdb->get_results(
            "SELECT r.tax_rate_id, r.tax_rate_country, r.tax_rate_state, r.tax_rate,
                    r.tax_rate_name, r.tax_rate_priority, r.tax_rate_compound, r.tax_rate_shipping
             FROM {$wpdb->prefix}woocommerce_tax_rates r
             ORDER BY r.tax_rate_country, r.tax_rate_state, r.tax_rate_order",
            ARRAY_A
        );

        ob_start();
        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array( 'country_code','state_code','zip_code','city','rate','tax_name','priority','compound','shipping' ) );

        foreach ( $rates as $r ) {
            // Get locations
            $zips = $wpdb->get_col( $wpdb->prepare(
                "SELECT location_code FROM {$wpdb->prefix}woocommerce_tax_rate_locations
                 WHERE tax_rate_id = %d AND location_type = 'postcode'",
                $r['tax_rate_id']
            ));
            $cities = $wpdb->get_col( $wpdb->prepare(
                "SELECT location_code FROM {$wpdb->prefix}woocommerce_tax_rate_locations
                 WHERE tax_rate_id = %d AND location_type = 'city'",
                $r['tax_rate_id']
            ));

            fputcsv( $out, array(
                $r['tax_rate_country'],
                $r['tax_rate_state'],
                implode( ';', $zips ),
                implode( ';', $cities ),
                $r['tax_rate'],
                $r['tax_rate_name'],
                $r['tax_rate_priority'],
                $r['tax_rate_compound'],
                $r['tax_rate_shipping'],
            ));
        }

        fclose( $out );
        return ob_get_clean();
    }
}
