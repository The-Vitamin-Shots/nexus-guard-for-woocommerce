/* US Nexus Tax Compliance — Admin JS */
/* global NTM, jQuery */
jQuery( function ( $ ) {

    // ─── Override Modal ───────────────────────────────────────────────────────

    $( document ).on( 'click', '.ntm-override-btn', function () {
        var $btn  = $( this );
        var state = $btn.data( 'state' );
        var name  = $btn.data( 'name' ) || state;

        $( '#ntm-modal-state-name' ).text( name + ' (' + state + ')' );
        $( '#ntm-modal-state-code' ).val( state );

        // Pre-select radio based on current override status
        var override = parseInt( $btn.data( 'override' ), 10 );
        var active   = parseInt( $btn.data( 'active' ), 10 );
        if ( override ) {
            $( 'input[name="override_action"]' ).val( [ active ? 'force_on' : 'force_off' ] );
        } else {
            $( 'input[name="override_action"]' ).val( [ 'auto' ] );
        }

        // Highlight currently selected radio
        $( '.ntm-radio-label' ).css( 'border-color', '#e5e7eb' );
        $( 'input[name="override_action"]:checked' ).closest( '.ntm-radio-label' ).css( 'border-color', '#2563eb' );

        $( '#ntm-override-modal' ).fadeIn( 150 );
    } );

    $( document ).on( 'click', '.ntm-modal-close', function () {
        $( '#ntm-override-modal' ).fadeOut( 150 );
    } );

    $( document ).on( 'click', '#ntm-override-modal', function ( e ) {
        if ( $( e.target ).is( '#ntm-override-modal' ) ) {
            $( '#ntm-override-modal' ).fadeOut( 150 );
        }
    } );

    // ESC key closes modal
    $( document ).on( 'keydown', function ( e ) {
        if ( e.key === 'Escape' ) {
            $( '#ntm-override-modal' ).fadeOut( 150 );
        }
    } );

    // Highlight radio on change
    $( document ).on( 'change', '.ntm-radio-label input[type="radio"]', function () {
        $( '.ntm-radio-label' ).css( 'border-color', '#e5e7eb' );
        $( this ).closest( '.ntm-radio-label' ).css( 'border-color', '#2563eb' );
    } );

    // ─── State search / filter ────────────────────────────────────────────────

    $( '#ntm-state-search' ).on( 'input', function () {
        var q = $( this ).val().toLowerCase();
        $( '.ntm-state-row' ).each( function () {
            var name = ( $( this ).data( 'state' ) || '' ).toLowerCase();
            $( this ).toggle( name.indexOf( q ) > -1 || q === '' );
        } );
    } );

    // ─── File upload label update ─────────────────────────────────────────────

    $( document ).on( 'change', '.ntm-file-input', function () {
        var fname = $( this ).val().split( '\\' ).pop() || 'No file chosen';
        $( this ).siblings( '.ntm-file-chosen' ).text( fname );
    } );

    // ─── Rebuild sales data ───────────────────────────────────────────────────

    $( '#ntm-rebuild-btn' ).on( 'click', function () {
        if ( ! confirm( NTM.confirm_rebuild ) ) return;

        var $btn    = $( this );
        var $status = $( '#ntm-rebuild-status' );

        $btn.prop( 'disabled', true ).text( NTM.rebuilding );
        $status.text( '' ).css( 'color', '' );

        $.post( NTM.ajax_url, { action: 'ntm_rebuild_sales', nonce: NTM.nonce }, function ( res ) {
            $btn.prop( 'disabled', false ).text( '⟳ Rebuild Sales Data from All Orders' );
            if ( res.success ) {
                var msg = NTM.rebuild_done.replace( '%d', res.data.orders_processed );
                $status.css( 'color', '#16a34a' ).text( '✅ ' + msg );
            } else {
                $status.css( 'color', '#dc2626' ).text( '❌ Error: ' + ( res.data || 'Unknown error' ) );
            }
        } ).fail( function () {
            $btn.prop( 'disabled', false ).text( '⟳ Rebuild Sales Data from All Orders' );
            $status.css( 'color', '#dc2626' ).text( '❌ Server error. Check your error log.' );
        } );
    } );

    // ─── Re-evaluate all states ───────────────────────────────────────────────

    $( '#ntm-reevaluate-btn' ).on( 'click', function () {
        var $btn    = $( this );
        var $status = $( '#ntm-reevaluate-status' );

        $btn.prop( 'disabled', true ).text( '🔄 Re-evaluating...' );
        $status.text( '' );

        $.post( NTM.ajax_url, { action: 'ntm_reevaluate_all', nonce: NTM.nonce }, function ( res ) {
            $btn.prop( 'disabled', false ).text( '🔄 Re-evaluate All States Now' );
            if ( res.success ) {
                $status.css( 'color', '#16a34a' ).text( '✅ Done. Active nexus states: ' + res.data.active_states + '. Reload to see updated dashboard.' );
            } else {
                $status.css( 'color', '#dc2626' ).text( '❌ Error. Please try again.' );
            }
        } ).fail( function () {
            $btn.prop( 'disabled', false ).text( '🔄 Re-evaluate All States Now' );
            $status.css( 'color', '#dc2626' ).text( '❌ Server error.' );
        } );
    } );

    // ─── Test alert email ─────────────────────────────────────────────────────

    $( '#ntm-test-email-btn' ).on( 'click', function () {
        var $btn    = $( this );
        var $status = $( '#ntm-test-email-status' );

        $btn.prop( 'disabled', true ).text( NTM.test_sending );
        $status.text( '' );

        $.post( NTM.ajax_url, { action: 'ntm_test_alert_email', nonce: NTM.nonce }, function ( res ) {
            $btn.prop( 'disabled', false ).text( '📤 Send Test Email Now' );
            if ( res.success ) {
                $status.css( 'color', '#16a34a' ).text( '✅ ' + NTM.test_sent + ' (' + res.data.email + ')' );
            } else {
                $status.css( 'color', '#dc2626' ).text( '❌ ' + NTM.test_failed );
            }
        } ).fail( function () {
            $btn.prop( 'disabled', false ).text( '📤 Send Test Email Now' );
            $status.css( 'color', '#dc2626' ).text( '❌ Server error.' );
        } );
    } );

    // ─── Business state input — auto uppercase ────────────────────────────────

    $( 'input[name="ntm_business_state"]' ).on( 'input', function () {
        $( this ).val( $( this ).val().toUpperCase() );
    } );

    $( 'input[name="ntm_physical_nexus_states"]' ).on( 'input', function () {
        $( this ).val( $( this ).val().toUpperCase() );
    } );

    // ─── Dismiss notices ──────────────────────────────────────────────────────

    $( document ).on( 'click', '.ntm-dismiss-notice', function () {
        var notice = $( this ).data( 'notice' );
        $( this ).closest( '.ntm-dismissible-notice' ).fadeOut( 200 );
        if ( notice ) {
            $.post( NTM.ajax_url, { action: 'ntm_dismiss_notice', nonce: NTM.nonce, notice: notice } );
        }
    } );

} );
