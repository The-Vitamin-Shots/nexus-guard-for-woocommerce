<?php
defined( 'ABSPATH' ) || exit;
global $wpdb;
$rate_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_tax_rates" );
?>
<div class="wrap ntm-wrap">
    <div class="ntm-header">
        <h1>📂 Tax Rate CSV Import / Export</h1>
    </div>

    <?php if ( isset( $_GET['imported'] ) ) : ?>
    <div class="notice notice-success is-dismissible">
        <p>✅ Tax rate CSV imported: <strong><?php echo (int)$_GET['imported']; ?> new rates</strong>, <strong><?php echo (int)$_GET['updated']; ?> updated</strong><?php if($_GET['err']>0) echo ', <span style="color:red">' . (int)$_GET['err'] . ' errors</span>'; ?>.</p>
    </div>
    <?php endif; ?>
    <?php if ( isset( $_GET['nexus_updated'] ) ) : ?>
    <div class="notice notice-success is-dismissible">
        <p>✅ Nexus threshold CSV imported: <strong><?php echo (int)$_GET['nexus_updated']; ?> states updated</strong>.</p>
    </div>
    <?php endif; ?>

    <!-- ─── Section 1: WC Tax Rate CSV ─────────────────────────── -->
    <div class="ntm-card-block">
        <h2>📋 WooCommerce Tax Rate CSV</h2>
        <p>Currently <strong><?php echo $rate_count; ?> tax rates</strong> are loaded in WooCommerce.</p>

        <div class="ntm-two-col">
            <!-- Import -->
            <div class="ntm-col">
                <h3>⬆️ Import New Tax Rates CSV</h3>
                <p>Upload a CSV file to update WooCommerce tax rates. This is the same format as WooCommerce's built-in CSV import.</p>

                <div class="ntm-info-box">
                    <strong>📌 Required CSV columns:</strong><br>
                    <code>country_code, state_code, zip_code, city, rate, tax_name, priority, compound, shipping</code><br><br>
                    <strong>Example row:</strong><br>
                    <code>US, CA, 90210, *, 9.5, Tax, 1, 0, 1</code>
                </div>

                <div class="ntm-info-box ntm-info-box-blue">
                    <strong>🔍 Where to get tax rate CSV files:</strong>
                    <ul>
                        <li><strong>TaxJar:</strong> <a href="https://www.taxjar.com/sales-tax-api" target="_blank">taxjar.com</a> — Free CSV download by state</li>
                        <li><strong>Avalara:</strong> <a href="https://www.avalara.com" target="_blank">avalara.com</a> — Paid, very accurate</li>
                        <li><strong>TaxCloud:</strong> <a href="https://taxcloud.com" target="_blank">taxcloud.com</a> — Free tier available</li>
                        <li><strong>Tax Foundation:</strong> <a href="https://taxfoundation.org/data/" target="_blank">taxfoundation.org/data</a> — Free state-level data</li>
                        <li><strong>WooCommerce built-in:</strong> Go to <em>WooCommerce → Settings → Tax → Standard Rates</em> — Export existing rates, update, re-import here.</li>
                        <li><strong>Google Commerce / Shopping:</strong> Your existing Google CSV can be converted using the same column format.</li>
                    </ul>
                    <strong>💡 Recommended update frequency:</strong> At least once per year (July 1 when most state rates change), or whenever you receive notice of a rate change.
                </div>

                <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" enctype="multipart/form-data">
                    <?php wp_nonce_field('ntm_import_tax_csv'); ?>
                    <input type="hidden" name="action" value="ntm_import_tax_csv">
                    <div class="ntm-file-upload">
                        <input type="file" name="ntm_tax_csv" id="ntm_tax_csv" accept=".csv" required class="ntm-file-input">
                        <label for="ntm_tax_csv" class="ntm-file-label">📄 Choose CSV File</label>
                        <span id="ntm-tax-csv-name" class="ntm-file-chosen">No file chosen</span>
                    </div>
                    <div class="ntm-warning-box">
                        ⚠️ <strong>Warning:</strong> Importing will update existing rates and add new ones. It will NOT delete rates not in the CSV. Export a backup first if unsure.
                    </div>
                    <button type="submit" class="button button-primary">⬆️ Import Tax Rates CSV</button>
                </form>
            </div>

            <!-- Export -->
            <div class="ntm-col">
                <h3>⬇️ Export Current Tax Rates CSV</h3>
                <p>Download all current WooCommerce tax rates as a CSV backup. You can edit this and re-import it.</p>
                <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
                    <?php wp_nonce_field('ntm_export_tax_csv'); ?>
                    <input type="hidden" name="action" value="ntm_export_tax_csv">
                    <button type="submit" class="button button-secondary">⬇️ Export Current Tax Rates CSV</button>
                </form>

                <br><br>
                <h3>📖 CSV Format Reference</h3>
                <table class="ntm-table widefat">
                    <thead><tr><th>Column</th><th>Required</th><th>Notes</th></tr></thead>
                    <tbody>
                        <tr><td><code>country_code</code></td><td>✅ Yes</td><td>Use "US" for all US rates</td></tr>
                        <tr><td><code>state_code</code></td><td>✅ Yes</td><td>2-letter code: CA, TX, NY, etc.</td></tr>
                        <tr><td><code>zip_code</code></td><td>No</td><td>5-digit ZIP. Use * for all ZIPs. Multiple: separate with semicolons</td></tr>
                        <tr><td><code>city</code></td><td>No</td><td>City name or * for all. Multiple: semicolons</td></tr>
                        <tr><td><code>rate</code></td><td>✅ Yes</td><td>Tax rate as percentage: 9.5 means 9.5%</td></tr>
                        <tr><td><code>tax_name</code></td><td>✅ Yes</td><td>Label shown at checkout: "Tax" or "Sales Tax"</td></tr>
                        <tr><td><code>priority</code></td><td>No</td><td>1 = normal. Use 1 for all US rates.</td></tr>
                        <tr><td><code>compound</code></td><td>No</td><td>0 = no, 1 = yes. Use 0 always.</td></tr>
                        <tr><td><code>shipping</code></td><td>No</td><td>1 = tax shipping, 0 = don't. Check your state laws.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ─── Section 2: Nexus Threshold CSV ─────────────────────── -->
    <div class="ntm-card-block">
        <h2>⚖️ Import Nexus Threshold CSV</h2>
        <p>If a state changes its nexus threshold (e.g., a state raises their $100k limit), you can update thresholds in bulk by uploading a CSV rather than editing each state manually.</p>

        <div class="ntm-info-box">
            <strong>📌 Required columns:</strong> <code>state_code, threshold_revenue</code><br>
            <strong>Optional columns:</strong> <code>threshold_txn, txn_and_logic (yes/no), measurement, notes</code><br><br>
            <strong>Example:</strong><br>
            <code>state_code,threshold_revenue,threshold_txn,txn_and_logic,measurement<br>
CA,500000,0,no,calendar_year<br>
TX,500000,0,no,trailing_12<br>
NY,500000,100,yes,4_quarters</code>
        </div>

        <div class="ntm-info-box ntm-info-box-blue">
            <strong>🔍 How to source latest nexus thresholds:</strong>
            <ul>
                <li><a href="https://www.taxjar.com/sales-tax/economic-nexus" target="_blank">TaxJar Economic Nexus Guide</a> — Updated frequently, free</li>
                <li><a href="https://taxcloud.com/blog/sales-tax-nexus-by-state-2025/" target="_blank">TaxCloud Nexus by State 2025</a> — Free</li>
                <li><a href="https://www.avalara.com/us/en/learn/guides/state-by-state-guide-economic-nexus-laws.html" target="_blank">Avalara Nexus Guide</a> — Comprehensive, free</li>
                <li><a href="https://www.salestaxinstitute.com/resources/economic-nexus-state-guide" target="_blank">Sales Tax Institute</a> — Detailed reference</li>
            </ul>
            You can also edit thresholds one state at a time in the <a href="<?php echo esc_url( admin_url('admin.php?page=ntm-thresholds') ); ?>">Threshold Config</a> page.
        </div>

        <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" enctype="multipart/form-data">
            <?php wp_nonce_field('ntm_import_nexus_csv'); ?>
            <input type="hidden" name="action" value="ntm_import_nexus_csv">
            <div class="ntm-file-upload">
                <input type="file" name="ntm_nexus_csv" id="ntm_nexus_csv" accept=".csv" required class="ntm-file-input">
                <label for="ntm_nexus_csv" class="ntm-file-label">📄 Choose CSV File</label>
                <span id="ntm-nexus-csv-name" class="ntm-file-chosen">No file chosen</span>
            </div>
            <button type="submit" class="button button-primary">⬆️ Import Nexus Thresholds</button>
        </form>
    </div>
</div>
