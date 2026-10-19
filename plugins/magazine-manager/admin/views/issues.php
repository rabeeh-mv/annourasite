<?php
/**
 * Magazine Issues & Allocation Management — Section 4
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_manage_issues' );

$issues = AM_Issues::get_all();
$selected_issue_id = absint( $_GET['issue_id'] ?? 0 );
$allocations = $selected_issue_id ? AM_Issues::get_allocations( $selected_issue_id ) : [];
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Magazine Issues &amp; Distribution</h1>
        <p class="am-page-desc">Manage printed and digital issues, schedule publication, and track delivery allocation.</p>
    </div>
    <button type="button" class="am-btn am-btn--primary" data-open-modal="new-issue-modal">
        + Create New Issue
    </button>
</div>

<div class="am-table-card">
    <div class="am-table-card__header">
        <h2 class="am-table-card__title">Magazine Issues Catalog</h2>
    </div>

    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th>Issue No.</th>
                    <th>Title</th>
                    <th>Publication Date</th>
                    <th>Access Policy</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $issues ) ) : ?>
                    <?php foreach ( $issues as $issue ) :
                        $status_cls = 'neutral';
                        if ( $issue->status === 'published' ) $status_cls = 'success';
                        elseif ( $issue->status === 'scheduled' ) $status_cls = 'warning';
                        elseif ( $issue->status === 'archived' ) $status_cls = 'neutral';
                    ?>
                    <tr>
                        <td><strong>#<?php echo esc_html( $issue->issue_number ); ?></strong></td>
                        <td>
                            <strong><?php echo esc_html( $issue->title ); ?></strong>
                            <?php if ( $issue->summary ) : ?>
                                <p style="font-size:12px;color:var(--am-text-muted);margin-top:2px;"><?php echo esc_html( wp_trim_words( $issue->summary, 12 ) ); ?></p>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( date( 'M j, Y', strtotime( $issue->publication_date ) ) ); ?></td>
                        <td><span class="am-status-badge am-status-badge--neutral"><?php echo esc_html( ucfirst( $issue->digital_access_policy ) ); ?></span></td>
                        <td><span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>"><?php echo esc_html( ucfirst( $issue->status ) ); ?></span></td>
                        <td>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <form method="post" action="" style="display:inline;">
                                    <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                    <input type="hidden" name="am_admin_action" value="allocate_issue">
                                    <input type="hidden" name="issue_id" value="<?php echo esc_attr( $issue->id ); ?>">
                                    <button type="submit" class="am-btn am-btn--outline am-btn--sm" title="Allocate this issue to all current active subscribers">
                                        Allocate Copies
                                    </button>
                                </form>
                                <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'issues', 'issue_id' => $issue->id ], $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">
                                    Delivery Tracking
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No magazine issues created yet. Click "+ Create New Issue" to start.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Allocations & Delivery Tracking if issue selected -->
<?php if ( $selected_issue_id ) : ?>
<div class="am-table-card" style="margin-top:24px;">
    <div class="am-table-card__header">
        <h2 class="am-table-card__title">Subscriber Issue Allocations (#<?php echo esc_html( $selected_issue_id ); ?>)</h2>
        <a href="<?php echo esc_url( add_query_arg( 'tab', 'issues', $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">Close Tracking</a>
    </div>

    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th>Subscriber Code</th>
                    <th>Name &amp; Phone</th>
                    <th>Delivery Address</th>
                    <th>Copies</th>
                    <th>Status</th>
                    <th>Tracking / Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $allocations ) ) : ?>
                    <?php foreach ( $allocations as $alloc ) : ?>
                    <tr>
                        <td><code><?php echo esc_html( $alloc->subscriber_code ); ?></code></td>
                        <td>
                            <strong><?php echo esc_html( $alloc->name ); ?></strong><br>
                            <span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $alloc->phone ); ?></span>
                        </td>
                        <td><?php echo esc_html( $alloc->delivery_address ); ?></td>
                        <td>&times;<?php echo absint( $alloc->delivery_quantity ); ?></td>
                        <td><span class="am-status-badge am-status-badge--neutral"><?php echo esc_html( ucfirst( $alloc->status ) ); ?></span></td>
                        <td>
                            <span style="font-size:11px;color:var(--am-text-muted);">
                                <?php echo esc_html( $alloc->tracking_reference ?: 'Direct physical delivery' ); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:24px;color:var(--am-text-muted);">
                            No subscriber allocations recorded for this issue yet. Click "Allocate Copies" above to generate them.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Modal: New Issue -->
<div class="am-modal" id="new-issue-modal" role="dialog" aria-modal="true" aria-labelledby="new-issue-title">
    <div class="am-modal__dialog">
        <form method="post" action="">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_issue">

            <div class="am-modal__header">
                <h3 id="new-issue-title" style="font-size:16px;font-weight:700;">Create Magazine Issue</h3>
                <button type="button" data-close-modal style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div class="am-form-group">
                    <label>Issue Number *</label>
                    <input type="text" name="issue_number" required placeholder="e.g. 14">
                </div>
                <div class="am-form-group">
                    <label>Issue Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Issue 14: Contemporary Arabic Thought">
                </div>
                <div class="am-form-group">
                    <label>Publication Date</label>
                    <input type="date" name="publication_date" value="<?php echo esc_attr( date('Y-m-d') ); ?>">
                </div>
                <div class="am-form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="draft">Draft</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="published">Published</option>
                    </select>
                </div>
                <div class="am-form-group">
                    <label>Digital Access Policy</label>
                    <select name="digital_access_policy">
                        <option value="restricted">Restricted (Subscribers &amp; Institutional Only)</option>
                        <option value="public">Public (Open access PDF)</option>
                    </select>
                </div>
                <div class="am-form-group">
                    <label>Summary / Editorial Note</label>
                    <textarea name="summary" rows="3" placeholder="Brief description of this issue's themes..."></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Create Issue</button>
            </div>
        </form>
    </div>
</div>
