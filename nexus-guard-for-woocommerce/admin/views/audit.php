<?php
defined( 'ABSPATH' ) || exit;
global $wpdb;

$page     = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
$per_page = 50;
$offset   = ( $page - 1 ) * $per_page;

$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ntm_audit_log" );
$logs  = $wpdb->get_results( $wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}ntm_audit_log ORDER BY created_at DESC LIMIT %d OFFSET %d",
    $per_page, $offset
) );

$event_icons = array(
    'auto_threshold_crossed'   => '🚨',
    'auto_threshold_dropped'   => '📉',
    'admin_force_on'           => '✅',
    'admin_force_off'          => '⛔',
    'manual_override'          => '🔧',
);
?>
<div class="wrap ntm-wrap">
    <div class="ntm-header">
        <h1>📋 Audit Log</h1>
        <span class="ntm-version"><?php echo absint( $total ); ?> total entries</span>
    </div>

    <div class="ntm-card-block">
        <p>Every nexus status change is logged here with timestamp, state, and reason. This is your compliance paper trail.</p>
        <?php if ( $logs ) : ?>
        <table class="ntm-table widefat">
            <thead>
                <tr>
                    <th width="160">Date / Time</th>
                    <th width="60">State</th>
                    <th width="180">Event</th>
                    <th>Message</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $logs as $log ) :
                $icon = $event_icons[ $log->event_type ] ?? '📌';
                $row_class = strpos($log->event_type, 'crossed') !== false || strpos($log->event_type, 'force_on') !== false ? 'ntm-row-active' : '';
            ?>
            <tr class="<?php echo esc_attr( $row_class ); ?>">
                <td><code><?php echo esc_html( $log->created_at ); ?></code></td>
                <td><strong><?php echo esc_html( $log->state_code ); ?></strong></td>
                <td><?php echo esc_html( $icon ); ?> <?php echo esc_html( str_replace('_',' ', $log->event_type) ); ?></td>
                <td><?php echo esc_html( $log->message ); ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php
        $total_pages = ceil( $total / $per_page );
        if ( $total_pages > 1 ) :
        ?>
        <div class="tablenav">
            <div class="tablenav-pages">
                <?php
                echo paginate_links( array(
                    'base'    => add_query_arg( 'paged', '%#%' ),
                    'format'  => '',
                    'current' => $page,
                    'total'   => $total_pages,
                ) );
                ?>
            </div>
        </div>
        <?php endif; ?>

        <?php else : ?>
        <p>No audit events recorded yet. Events will appear here when nexus statuses change.</p>
        <?php endif; ?>
    </div>
</div>
