<?php
/**
 * Simple physical magazine distribution.
 *
 * @package MagazineManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;
AM_Roles::check( 'am_manage_issues' );

$issues = AM_Issues::get_all() ?: [];
$selected_id = absint( $_GET['issue_id'] ?? ( $issues[0]->id ?? 0 ) );
$issue = $selected_id ? AM_Issues::get( $selected_id ) : null;
$allocations = $issue ? ( AM_Issues::get_allocations( $selected_id ) ?: [] ) : [];
$labels = [ 'allocated' => 'Pending', 'dispatched' => 'Sent', 'delivered' => 'Delivered' ];
$badge = [ 'allocated' => 'warning', 'dispatched' => 'info', 'delivered' => 'success' ];
$active_filter = sanitize_key( $_GET['delivery_filter'] ?? 'all' );
if ( ! isset( $labels[$active_filter] ) ) $active_filter = 'all';
$active_type = sanitize_key( $_GET['subscriber_filter'] ?? 'all' );
if ( ! in_array( $active_type, [ 'all', 'personal', 'student', 'institution' ], true ) ) $active_type = 'all';
$counts = array_fill_keys( array_keys( $labels ), 0 );
$copies = $counts;
foreach ( $allocations as $allocation ) {
    $status = isset( $labels[$allocation->status] ) ? $allocation->status : 'allocated';
    $counts[$status]++;
    $copies[$status] += max( 1, (int) $allocation->delivery_quantity );
}
$distribution_url = add_query_arg( [ 'tab' => 'distribution', 'issue_id' => $selected_id ], $base_url );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Distribution</h1>
        <p class="am-page-desc">Manage who receives each magazine edition and its delivery status.</p>
    </div>
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'issues', $base_url ) ); ?>" class="am-btn am-btn--outline">Magazine issues</a>
</div>

<?php if ( ! $issues ) : ?>
    <div class="am-card"><div class="am-card__body">Create a magazine issue before preparing its distribution list.</div></div>
    <?php return; ?>
<?php endif; ?>

<section class="am-card am-distribution-edition">
    <div class="am-card__body am-distribution-edition-row">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-distribution-picker">
            <input type="hidden" name="tab" value="distribution">
            <div>
                <label for="am-distribution-issue">Magazine edition</label>
                <select id="am-distribution-issue" name="issue_id" class="am-select" onchange="this.form.submit()">
                    <?php if ( ! $issue ) : ?><option value="0">Choose an edition</option><?php endif; ?>
                    <?php foreach ( $issues as $item ) : ?>
                        <option value="<?php echo esc_attr( $item->id ); ?>" <?php selected( $selected_id, (int) $item->id ); ?>><?php echo esc_html( $item->issue_number . ' — ' . $item->title ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <noscript><button type="submit" class="am-btn am-btn--outline">Open</button></noscript>
        </form>
        <?php if ( $issue ) : ?>
        <form method="post" action="<?php echo esc_url( $distribution_url ); ?>">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="allocate_issue">
            <input type="hidden" name="issue_id" value="<?php echo esc_attr( $selected_id ); ?>">
            <button type="submit" class="am-btn am-btn--primary"><?php echo $allocations ? 'Add new recipients' : 'Generate recipient list'; ?></button>
        </form>
        <?php endif; ?>
    </div>
    <?php if ( $issue ) : ?><p class="am-distribution-helper">Adds eligible active subscribers only. Existing recipients and delivery statuses are kept.</p><?php endif; ?>
</section>

<?php if ( ! $issue ) return; ?>

<section class="am-table-card am-distribution-list" id="am-distribution">
    <div class="am-distribution-summary">
        <div>
            <h2 class="am-table-card__title">Recipients</h2>
            <p class="am-distribution-subtitle"><?php echo esc_html( 'Issue ' . $issue->issue_number . ' — ' . $issue->title ); ?></p>
        </div>
        <div class="am-distribution-totals">
            <span><strong><?php echo esc_html( number_format_i18n( count( $allocations ) ) ); ?></strong> recipients</span>
            <span><strong><?php echo esc_html( number_format_i18n( array_sum( $copies ) ) ); ?></strong> copies</span>
        </div>
    </div>

    <?php if ( ! $allocations ) : ?>
        <div class="am-distribution-empty">No recipients yet. Generate the recipient list for this edition.</div>
    <?php else : ?>
        <div class="am-distribution-controls">
            <div class="am-distribution-tabs" role="group" aria-label="Delivery status filter">
                <button type="button" class="is-active" data-dist-filter="all" aria-pressed="true">All <span><?php echo esc_html( count( $allocations ) ); ?></span></button>
                <?php foreach ( $labels as $key => $label ) : ?>
                    <button type="button" data-dist-filter="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?> <span><?php echo esc_html( $counts[$key] ); ?></span></button>
                <?php endforeach; ?>
            </div>
            <div class="am-distribution-search">
                <input id="am-dist-search" type="search" class="am-input" placeholder="Search name, phone or address" aria-label="Search recipients">
                <select id="am-dist-type" class="am-select" aria-label="Subscriber type">
                    <option value="all">All subscriber types</option>
                    <option value="personal">Personal</option>
                    <option value="student">Student</option>
                    <option value="institution">Institution</option>
                </select>
                <button type="button" class="am-btn am-btn--outline am-btn--sm" id="am-dist-print">Print list</button>
            </div>
        </div>

        <form id="am-distribution-form" method="post" action="<?php echo esc_url( $distribution_url ); ?>">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="batch_update_distribution">
            <input type="hidden" name="issue_id" value="<?php echo esc_attr( $selected_id ); ?>">
            <input type="hidden" name="selected_alloc_ids" id="am-dist-selected-ids" value="">
            <input type="hidden" name="active_filter" id="am-dist-active-filter" value="<?php echo esc_attr( $active_filter ); ?>">
            <input type="hidden" name="active_type" id="am-dist-active-type" value="<?php echo esc_attr( $active_type ); ?>">
            <div class="am-distribution-bulk">
                <div class="am-distribution-selection">
                    <label><input type="checkbox" id="am-dist-select-all"> Select all shown</label>
                    <span id="am-dist-selection-count" aria-live="polite">0 selected</span>
                </div>
                <div class="am-distribution-bulk-actions">
                    <select name="delivery_status" id="am-dist-bulk-status" class="am-select" aria-label="Set selected delivery status">
                        <option value="">Set status</option>
                        <?php foreach ( $labels as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="am-btn am-btn--primary am-btn--sm" id="am-dist-apply">Apply</button>
                </div>
            </div>

            <p id="am-dist-results" class="am-distribution-results" role="status"><?php echo esc_html( count( $allocations ) ); ?> recipients · <?php echo esc_html( array_sum( $copies ) ); ?> copies</p>

            <div class="am-table-responsive">
                <table class="am-data-table am-distribution-table">
                    <thead><tr><th class="am-dist-check-cell" scope="col">Select</th><th scope="col">Recipient</th><th scope="col">Delivery address</th><th scope="col">Copies</th><th scope="col">Status</th><th class="am-dist-action-cell" scope="col">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ( $allocations as $allocation ) :
                            $status = isset( $labels[$allocation->status] ) ? $allocation->status : 'allocated';
                            $type = $allocation->subscriber_type ?: 'personal';
                            $type = 'individual' === $type ? 'personal' : $type;
                            $name = $allocation->name ?: 'Subscriber unavailable';
                            $qty = max( 1, (int) $allocation->delivery_quantity );
                        ?>
                            <tr class="am-distribution-row" data-status="<?php echo esc_attr( $status ); ?>" data-type="<?php echo esc_attr( $type ); ?>" data-copies="<?php echo esc_attr( $qty ); ?>">
                                <td class="am-dist-check-cell"><input name="alloc_ids[]" value="<?php echo esc_attr( $allocation->id ); ?>" type="checkbox" class="am-dist-checkbox" aria-label="<?php echo esc_attr( 'Select ' . $name ); ?>"></td>
                                <td class="am-dist-recipient-cell">
                                    <strong><?php echo esc_html( $name ); ?></strong>
                                    <span class="am-dist-recipient-meta"><?php echo esc_html( implode( ' · ', array_filter( [ $allocation->subscriber_code, ucfirst( $type ), $allocation->phone ] ) ) ); ?></span>
                                    <?php if ( in_array( $allocation->sub_status, [ 'Cancelled', 'Rejected' ], true ) ) : ?><span class="am-dist-recipient-meta am-dist-cancelled"><?php echo esc_html( $allocation->sub_status ); ?> subscription</span><?php endif; ?>
                                </td>
                                <td class="am-dist-address-cell"><?php echo nl2br( esc_html( $allocation->delivery_address ?: 'No address' ) ); ?></td>
                                <td class="am-dist-qty-cell"><strong><?php echo esc_html( $qty ); ?></strong></td>
                                <td class="am-dist-status-cell"><span class="am-status-badge am-status-badge--<?php echo esc_attr( $badge[$status] ); ?>"><?php echo esc_html( $labels[$status] ); ?></span>
                                    <?php
                                    $date = 'delivered' === $status ? $allocation->delivered_at : ( 'dispatched' === $status ? $allocation->dispatched_at : null );
                                    if ( $date && strtotime( $date ) ) : ?><span class="am-dist-recipient-meta"><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $date ) ) ); ?></span><?php endif; ?>
                                </td>
                                <td class="am-dist-action-cell">
                                    <?php if ( 'allocated' === $status ) : ?>
                                        <button type="submit" name="row_action" value="<?php echo esc_attr( $allocation->id . ':dispatched' ); ?>" class="am-btn am-btn--outline am-btn--sm">Mark sent</button>
                                    <?php elseif ( 'dispatched' === $status ) : ?>
                                        <button type="submit" name="row_action" value="<?php echo esc_attr( $allocation->id . ':delivered' ); ?>" class="am-btn am-btn--outline am-btn--sm">Mark delivered</button>
                                    <?php else : ?>
                                        <span class="am-dist-recipient-meta">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p id="am-dist-no-results" class="am-distribution-empty" hidden>No recipients match your filters.</p>
        </form>
    <?php endif; ?>
</section>

<style>
@media print {
    .am-sidebar, .am-sidebar-overlay, .am-topbar, .am-admin-footer,
    .am-page-header, .am-distribution-edition, .am-distribution-controls,
    .am-distribution-bulk, .am-dist-check-cell, .am-dist-action-cell,
    .am-alert-banner { display:none !important; }
    .am-admin-layout, .am-admin-content, .am-admin-main { display:block !important; margin:0 !important; padding:0 !important; width:100% !important; }
    #am-distribution { box-shadow:none !important; border:0 !important; }
    #am-distribution .am-table-responsive { overflow:visible !important; }
    #am-distribution .am-distribution-table { display:table !important; width:100% !important; }
    #am-distribution .am-distribution-table thead { display:table-header-group !important; }
    #am-distribution .am-distribution-table tbody { display:table-row-group !important; }
    #am-distribution .am-distribution-table tr:not([hidden]) { display:table-row !important; break-inside:avoid; }
    #am-distribution .am-distribution-table td:not(.am-dist-check-cell):not(.am-dist-action-cell) { display:table-cell !important; padding:6px !important; }
}
</style>
