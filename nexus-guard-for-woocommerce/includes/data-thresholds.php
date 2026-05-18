<?php
/**
 * Economic Nexus Thresholds — All 50 US States + DC
 * Version: 2026.1 — Updated per 2026 compliance requirements
 *
 * New fields vs v1.1:
 *   marketplace_excluded     — true = FL/GA/IN/LA: marketplace sales DON'T count toward threshold
 *                              false (default) = marketplace sales MUST be combined with direct sales
 *   threshold_sales_type     — 'gross' | 'taxable'
 *                              gross   = total gross sales incl. exempt/wholesale (AR, HI, MS)
 *                              taxable = only taxable sales count (FL, CT, PA, WI, VT)
 *   ignore_txn_threshold     — true = IL, IN, IA, ME, WI: transaction count officially removed 2026
 *   supplement_exempt        — true = nutritional supplements are state-tax-exempt
 *   saas_exempt              — true = SaaS/digital subscriptions are state-tax-exempt
 *   home_rule                — true = AK, CO, AL: may need city/county registration in addition to state
 *   no_sales_tax             — true = NOMAD states (AK, DE, MT, NH, OR)
 *
 * Sources: TaxJar, Avalara, TaxCloud, Sales Tax Institute, taxually.com, state revenue depts.
 * Data current as of March 2026.
 */

defined( 'ABSPATH' ) || exit;

function ntm_get_default_thresholds() {
    return array(

        // ─── A ───────────────────────────────────────────────────────────────

        'AL' => array(
            'name'                 => 'Alabama',
            'threshold_revenue'    => 250000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'taxable',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => true,   // Local jurisdictions may require separate registration
            'notes'                => '$250,000 taxable remote sales. Simplified Seller Use Tax (SSUT) available. Local home-rule jurisdictions may require separate registration.',
            'reg_url'              => 'https://myalabamataxes.alabama.gov/',
        ),

        'AK' => array(
            'name'                 => 'Alaska',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => true,   // No STATE tax — but local taxes apply
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => true,   // Local jurisdictions administered by ARSSTC
            'notes'                => 'No STATE sales tax. Local jurisdictions use ARSSTC. $100,000 threshold applies to local taxes. Must register with individual local jurisdictions. Transaction threshold removed Jan 2025.',
            'reg_url'              => 'https://arsstc.org/',
        ),

        'AZ' => array(
            'name'                 => 'Arizona',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Revenue only; no transaction threshold.',
            'reg_url'              => 'https://www.aztaxes.gov/',
        ),

        'AR' => array(
            'name'                 => 'Arkansas',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',  // AR counts gross sales including exempt
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Gross sales (includes exempt). Marketplace sales count toward threshold.',
            'reg_url'              => 'https://www.dfa.arkansas.gov/',
        ),

        // ─── C ───────────────────────────────────────────────────────────────

        'CA' => array(
            'name'                 => 'California',
            'threshold_revenue'    => 500000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,   // CA does not tax SaaS/digital subscriptions
            'home_rule'            => false,
            'notes'                => '$500,000 gross sales. Highest revenue threshold in the nation. No transaction count. SaaS exempt statewide. Physical nexus applies if business address in CA.',
            'reg_url'              => 'https://www.cdtfa.ca.gov/',
        ),

        'CO' => array(
            'name'                 => 'Colorado',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,   // CO does not tax SaaS
            'home_rule'            => true,   // CO home-rule cities may require separate registration
            'notes'                => '$100,000 gross sales. Revenue only. Home-rule jurisdictions (Denver, Aurora, etc.) may require separate local registration. SaaS exempt.',
            'reg_url'              => 'https://mybiz.colorado.gov/',
        ),

        'CT' => array(
            'name'                 => 'Connecticut',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => true,   // AND logic — must meet BOTH
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'taxable', // CT uses taxable sales only
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,   // CT exempts nutritional supplements
            'saas_exempt'          => false,  // CT taxes SaaS
            'home_rule'            => false,
            'notes'                => 'BOTH $100,000 AND 200 transactions required (AND logic). Taxable sales only. Nutritional supplements exempt. SaaS is taxable.',
            'reg_url'              => 'https://portal.ct.gov/DRS',
        ),

        // ─── D ───────────────────────────────────────────────────────────────

        'DE' => array(
            'name'                 => 'Delaware',
            'threshold_revenue'    => 0,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => true,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => 'NO SALES TAX. No obligation whatsoever.',
            'reg_url'              => '',
        ),

        'DC' => array(
            'name'                 => 'District of Columbia',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Gross sales. SaaS is taxable in DC.',
            'reg_url'              => 'https://mytax.dc.gov/',
        ),

        // ─── F ───────────────────────────────────────────────────────────────

        'FL' => array(
            'name'                 => 'Florida',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'prior_year',
            'threshold_sales_type' => 'taxable', // FL counts taxable remote sales only
            'marketplace_excluded' => true,   // FL EXCLUDES marketplace sales from individual seller threshold
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,   // FL exempts nutritional supplements
            'saas_exempt'          => true,   // FL does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 TAXABLE remote sales in prior calendar year. MARKETPLACE SALES EXCLUDED from threshold for individual sellers — count direct website sales only. Supplements exempt. SaaS exempt. Effective July 2021.',
            'reg_url'              => 'https://floridarevenue.com/',
        ),

        // ─── G ───────────────────────────────────────────────────────────────

        'GA' => array(
            'name'                 => 'Georgia',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => true,   // GA EXCLUDES marketplace sales from individual seller count
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,   // GA does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. MARKETPLACE SALES EXCLUDED from threshold — count direct website sales only. SaaS exempt. Marketplace sales excluded for individual seller calculation.',
            'reg_url'              => 'https://gtc.dor.ga.gov/',
        ),

        // ─── H ───────────────────────────────────────────────────────────────

        'HI' => array(
            'name'                 => 'Hawaii',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',  // HI counts gross sales
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,  // HI taxes virtually everything including SaaS
            'home_rule'            => false,
            'notes'                => 'General Excise Tax (GET), not traditional sales tax. Gross sales including all services. HI taxes virtually everything. $100,000 OR 200 transactions. SaaS taxable.',
            'reg_url'              => 'https://tax.hawaii.gov/',
        ),

        // ─── I ───────────────────────────────────────────────────────────────

        'ID' => array(
            'name'                 => 'Idaho',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,   // ID does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Revenue only. SaaS exempt.',
            'reg_url'              => 'https://tax.idaho.gov/',
        ),

        'IL' => array(
            'name'                 => 'Illinois',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,       // Transaction threshold officially removed Jan 1, 2026
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,    // IMPORTANT: Do NOT track transaction count for IL
            'measurement'          => 'trailing_12',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,   // IL taxes SaaS (except Chicago has additional rules)
            'home_rule'            => true,    // Chicago has separate home-rule tax rates
            'notes'                => '$100,000 gross sales in preceding 12 months. Transaction count REMOVED effective Jan 1, 2026 — software must ignore txn count. SaaS taxable statewide (Chicago has additional local rules). Chicago home-rule may require separate registration.',
            'reg_url'              => 'https://mytax.illinois.gov/',
        ),

        'IN' => array(
            'name'                 => 'Indiana',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,    // Transaction count removed March 2024
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => true,    // IN EXCLUDES marketplace sales from direct seller threshold
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,    // IN does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross direct sales. Transaction count removed March 2024 — ignore txn count. MARKETPLACE SALES EXCLUDED — track only WooCommerce/direct sales. SaaS exempt.',
            'reg_url'              => 'https://inbiz.in.gov/',
        ),

        'IA' => array(
            'name'                 => 'Iowa',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,    // Transaction count removed — revenue only
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Transaction count removed — do not track for IA. Revenue only.',
            'reg_url'              => 'https://tax.iowa.gov/',
        ),

        // ─── K ───────────────────────────────────────────────────────────────

        'KS' => array(
            'name'                 => 'Kansas',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // KS exempts nutritional supplements
            'saas_exempt'          => true,    // KS does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Revenue only. Nutritional supplements exempt. SaaS exempt.',
            'reg_url'              => 'https://www.ksrevenue.gov/',
        ),

        'KY' => array(
            'name'                 => 'Kentucky',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,  // KY taxes SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Gross sales. SaaS taxable.',
            'reg_url'              => 'https://revenue.ky.gov/',
        ),

        // ─── L ───────────────────────────────────────────────────────────────

        'LA' => array(
            'name'                 => 'Louisiana',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => true,    // LA EXCLUDES marketplace sales from threshold
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. MARKETPLACE SALES EXCLUDED from threshold — count direct website sales only. SaaS taxable.',
            'reg_url'              => 'https://latap.revenue.louisiana.gov/',
        ),

        // ─── M ───────────────────────────────────────────────────────────────

        'ME' => array(
            'name'                 => 'Maine',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,    // ME transaction threshold removed
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,    // ME does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Transaction count removed — do not track for ME. SaaS exempt.',
            'reg_url'              => 'https://www.maine.gov/revenue/',
        ),

        'MD' => array(
            'name'                 => 'Maryland',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // MD exempts nutritional supplements
            'saas_exempt'          => false,   // MD taxes SaaS for B2C; conditional for B2B
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Supplements exempt. SaaS: taxable for B2C; B2B has conditional taxability — verify specific use case.',
            'reg_url'              => 'https://interactive.marylandtaxes.gov/',
        ),

        'MA' => array(
            'name'                 => 'Massachusetts',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'prior_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales in prior calendar year. Revenue only. SaaS taxable.',
            'reg_url'              => 'https://mtc.dor.state.ma.us/',
        ),

        'MI' => array(
            'name'                 => 'Michigan',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // MI exempts nutritional supplements
            'saas_exempt'          => true,    // MI does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Marketplace sales count. Supplements exempt. SaaS exempt.',
            'reg_url'              => 'https://www.michigan.gov/taxes/',
        ),

        'MN' => array(
            'name'                 => 'Minnesota',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'trailing_12',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // MN joined exempt list as of June 30, 2025 — NEW 2026
            'saas_exempt'          => true,    // MN does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions in preceding 12 months. NEW 2026: Nutritional supplements became exempt as of June 30, 2025. SaaS exempt.',
            'reg_url'              => 'https://www.mndor.state.mn.us/',
        ),

        'MS' => array(
            'name'                 => 'Mississippi',
            'threshold_revenue'    => 250000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'trailing_12',
            'threshold_sales_type' => 'gross',  // MS counts gross sales including exempt
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$250,000 GROSS sales (including exempt items) in trailing 12 months. Higher threshold than most states. Revenue only.',
            'reg_url'              => 'https://tap.dor.ms.gov/',
        ),

        'MO' => array(
            'name'                 => 'Missouri',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,    // MO does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Revenue only. Effective Jan 1, 2023 (last state to adopt). SaaS exempt.',
            'reg_url'              => 'https://mytax.mo.gov/',
        ),

        'MT' => array(
            'name'                 => 'Montana',
            'threshold_revenue'    => 0,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => true,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => 'NO SALES TAX. No collection obligation.',
            'reg_url'              => '',
        ),

        // ─── N ───────────────────────────────────────────────────────────────

        'NE' => array(
            'name'                 => 'Nebraska',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Gross sales. SaaS taxable.',
            'reg_url'              => 'https://www.revenue.nebraska.gov/',
        ),

        'NV' => array(
            'name'                 => 'Nevada',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,    // NV does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. SaaS exempt.',
            'reg_url'              => 'https://tax.nv.gov/',
        ),

        'NH' => array(
            'name'                 => 'New Hampshire',
            'threshold_revenue'    => 0,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => true,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => 'NO SALES TAX. No collection obligation.',
            'reg_url'              => '',
        ),

        'NJ' => array(
            'name'                 => 'New Jersey',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // NJ exempts nutritional supplements
            'saas_exempt'          => true,    // NJ does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Marketplace sales count. Supplements exempt. SaaS exempt.',
            'reg_url'              => 'https://www.njportal.com/DOR/',
        ),

        'NM' => array(
            'name'                 => 'New Mexico',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,  // NM Gross Receipts Tax applies to SaaS
            'home_rule'            => false,
            'notes'                => '$100,000. Gross Receipts Tax (not traditional sales tax) — taxes most services including SaaS.',
            'reg_url'              => 'https://tap.state.nm.us/',
        ),

        'NY' => array(
            'name'                 => 'New York',
            'threshold_revenue'    => 500000,
            'threshold_txn'        => 100,
            'txn_and_logic'        => true,    // AND logic — must meet BOTH
            'ignore_txn_threshold' => false,
            'measurement'          => '4_quarters',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // NY exempts nutritional supplements
            'saas_exempt'          => false,   // NY taxes SaaS
            'home_rule'            => false,
            'notes'                => 'BOTH $500,000 AND 100 transactions required (AND logic). Measured over preceding 4 sales tax quarters. Marketplace sales count. Supplements exempt. SaaS taxable.',
            'reg_url'              => 'https://www.tax.ny.gov/',
        ),

        'NC' => array(
            'name'                 => 'North Carolina',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,    // NC does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Transaction count removed July 2024. SaaS exempt.',
            'reg_url'              => 'https://www.ncdor.gov/',
        ),

        'ND' => array(
            'name'                 => 'North Dakota',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Revenue only.',
            'reg_url'              => 'https://apps.nd.gov/tax/',
        ),

        // ─── O ───────────────────────────────────────────────────────────────

        'OH' => array(
            'name'                 => 'Ohio',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,  // OH taxes SaaS for B2C; B2B conditional
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. SaaS: taxable B2C, conditional B2B — verify use case.',
            'reg_url'              => 'https://tax.ohio.gov/',
        ),

        'OK' => array(
            'name'                 => 'Oklahoma',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,   // OK does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Revenue only. SaaS exempt.',
            'reg_url'              => 'https://oktap.tax.ok.gov/',
        ),

        'OR' => array(
            'name'                 => 'Oregon',
            'threshold_revenue'    => 0,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => true,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => 'NO SALES TAX. No collection obligation.',
            'reg_url'              => '',
        ),

        // ─── P ───────────────────────────────────────────────────────────────

        'PA' => array(
            'name'                 => 'Pennsylvania',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'trailing_12',
            'threshold_sales_type' => 'taxable', // PA uses taxable sales only
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,  // PA taxes SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 TAXABLE sales in preceding 12 months. Revenue only. PA uses taxable sales (not gross) for threshold. SaaS taxable.',
            'reg_url'              => 'https://mypath.revenue.pa.gov/',
        ),

        // ─── R ───────────────────────────────────────────────────────────────

        'RI' => array(
            'name'                 => 'Rhode Island',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. SaaS taxable.',
            'reg_url'              => 'https://www.ri.gov/taxation/',
        ),

        // ─── S ───────────────────────────────────────────────────────────────

        'SC' => array(
            'name'                 => 'South Carolina',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'prior_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales in prior calendar year. Revenue only.',
            'reg_url'              => 'https://dor.sc.gov/',
        ),

        'SD' => array(
            'name'                 => 'South Dakota',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. The original Wayfair state. Transaction count removed. SaaS taxable.',
            'reg_url'              => 'https://www.state.sd.us/drr2/',
        ),

        // ─── T ───────────────────────────────────────────────────────────────

        'TN' => array(
            'name'                 => 'Tennessee',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'trailing_12',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales in trailing 12 months. Revenue only. SaaS taxable.',
            'reg_url'              => 'https://www.tn.gov/revenue/',
        ),

        'TX' => array(
            'name'                 => 'Texas',
            'threshold_revenue'    => 500000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'trailing_12',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // TX exempts nutritional supplements
            'saas_exempt'          => false,   // TX taxes SaaS
            'home_rule'            => false,
            'notes'                => '$500,000 gross sales in trailing 12 months. Revenue only. Marketplace sales count. Supplements exempt. SaaS taxable.',
            'reg_url'              => 'https://mycpa.cpa.state.tx.us/',
        ),

        // ─── U ───────────────────────────────────────────────────────────────

        'UT' => array(
            'name'                 => 'Utah',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,   // Transaction count removed July 2025
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Transaction count removed July 2025. Revenue only.',
            'reg_url'              => 'https://tap.utah.gov/',
        ),

        // ─── V ───────────────────────────────────────────────────────────────

        'VT' => array(
            'name'                 => 'Vermont',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'taxable', // VT uses taxable sales
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // VT exempts nutritional supplements
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 taxable sales OR 200 transactions. Supplements exempt. Businesses selling only nontaxable items are not required to register.',
            'reg_url'              => 'https://tax.vermont.gov/',
        ),

        'VA' => array(
            'name'                 => 'Virginia',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,    // VA does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. SaaS exempt.',
            'reg_url'              => 'https://www.tax.virginia.gov/',
        ),

        // ─── W ───────────────────────────────────────────────────────────────

        'WA' => array(
            'name'                 => 'Washington',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => false,  // WA taxes SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Revenue only. Marketplace sales count. SaaS taxable.',
            'reg_url'              => 'https://dor.wa.gov/',
        ),

        'WV' => array(
            'name'                 => 'West Virginia',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 200,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => false,
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,    // WV exempts nutritional supplements
            'saas_exempt'          => false,
            'home_rule'            => false,
            'notes'                => '$100,000 OR 200 transactions. Supplements exempt.',
            'reg_url'              => 'https://mytaxes.wvtax.gov/',
        ),

        'WI' => array(
            'name'                 => 'Wisconsin',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,   // Transaction count removed
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'taxable', // WI uses taxable sales only
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => false,
            'saas_exempt'          => true,   // WI does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 TAXABLE sales. Transaction count removed — do not track for WI. Only taxable sales count toward threshold. SaaS exempt.',
            'reg_url'              => 'https://tap.revenue.wi.gov/',
        ),

        'WY' => array(
            'name'                 => 'Wyoming',
            'threshold_revenue'    => 100000,
            'threshold_txn'        => 0,
            'txn_and_logic'        => false,
            'ignore_txn_threshold' => true,   // Transaction count removed July 2024
            'measurement'          => 'calendar_year',
            'threshold_sales_type' => 'gross',
            'marketplace_excluded' => false,
            'no_sales_tax'         => false,
            'supplement_exempt'    => true,   // WY exempts nutritional supplements
            'saas_exempt'          => true,   // WY does not tax SaaS
            'home_rule'            => false,
            'notes'                => '$100,000 gross sales. Transaction count removed July 2024. Supplements exempt. SaaS exempt.',
            'reg_url'              => 'https://www.revenue.wyo.gov/',
        ),

    );
}

/**
 * States where marketplace sales are EXCLUDED from economic nexus threshold.
 * Only direct/website sales count for these states.
 */
function ntm_get_marketplace_excluded_states() {
    return array( 'FL', 'GA', 'IN', 'LA' );
}

/**
 * States where transaction count is officially removed / should be ignored.
 */
function ntm_get_ignore_txn_states() {
    return array( 'IL', 'IN', 'IA', 'ME', 'UT', 'WI', 'WY', 'SD', 'AK' );
}

/**
 * States that use TAXABLE sales only (not gross) for threshold calculation.
 */
function ntm_get_taxable_sales_states() {
    return array( 'CT', 'FL', 'PA', 'VT', 'WI' );
}

/**
 * States that use GROSS sales (including exempt/wholesale) for threshold.
 * This is the majority of states.
 */
function ntm_get_gross_sales_states() {
    return array( 'AR', 'HI', 'MS' ); // These are notable for explicitly requiring gross
}

/**
 * States where nutritional supplements are exempt from sales tax.
 * Source: 2026 data — MN joined June 30, 2025.
 */
function ntm_get_supplement_exempt_states() {
    return array( 'CT', 'FL', 'KS', 'MD', 'MI', 'MN', 'NJ', 'NY', 'TX', 'VT', 'WV', 'WY' );
}

/**
 * States where SaaS / digital subscriptions are exempt.
 */
function ntm_get_saas_exempt_states() {
    return array( 'CA', 'CO', 'FL', 'GA', 'ID', 'IN', 'KS', 'ME', 'MI', 'MN', 'MO', 'NV', 'NJ', 'NC', 'OK', 'VA', 'WI', 'WY' );
}

/**
 * No-sales-tax states (NOMAD + AK state-level).
 */
function ntm_get_no_sales_tax_states() {
    return array( 'AK', 'DE', 'MT', 'NH', 'OR' );
}

/**
 * Home-rule states requiring possible city/county registration in addition to state.
 */
function ntm_get_home_rule_states() {
    return array( 'AK', 'AL', 'CO', 'IL' );
}
