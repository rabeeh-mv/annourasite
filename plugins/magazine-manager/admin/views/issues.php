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
$selected_issue_id = absint( $_GET['issue_id'] ?? ( ! empty( $issues ) ? $issues[0]->id : 0 ) );
$edit_issue_id = absint( $_GET['edit_issue'] ?? 0 );
$edit_issue = $edit_issue_id ? AM_Issues::get( $edit_issue_id ) : null;
$selected_issue = $selected_issue_id ? AM_Issues::get( $selected_issue_id ) : null;
$allocations = $selected_issue_id ? AM_Issues::get_allocations( $selected_issue_id ) : [];

// Calculate distribution stats
$dist_total_subs = count( $allocations );
$dist_total_copies = 0;
$dist_pending_count = 0;
$dist_dispatched_count = 0;
$dist_delivered_count = 0;

foreach ( $allocations as $a ) {
    $qty = absint( $a->delivery_quantity ?: 1 );
    $dist_total_copies += $qty;
    $st = strtolower( $a->status );
    if ( $st === 'dispatched' ) {
        $dist_dispatched_count++;
    } elseif ( $st === 'delivered' ) {
        $dist_delivered_count++;
    } else {
        $dist_pending_count++;
    }
}
$dist_completed_pct = $dist_total_subs > 0 ? round( ( ( $dist_dispatched_count + $dist_delivered_count ) / $dist_total_subs ) * 100 ) : 0;
?>

<style>
/* ─── Distribution Management Scoped Styles ─── */
.am-dist-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    margin: 16px 0 20px;
}
.am-dist-stat-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.am-dist-stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}
.am-dist-stat-val {
    font-size: 24px;
    font-weight: 800;
    color: #0f172a;
    margin: 4px 0 2px;
}
.am-dist-stat-sub {
    font-size: 11px;
    color: #94a3b8;
}

/* Distribution Toolbar */
.am-dist-toolbar {
    padding: 14px 20px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.am-dist-filters {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

/* Sticky Bulk Action Bar */
.am-dist-bulk-bar {
    position: sticky;
    bottom: 20px;
    left: 0;
    right: 0;
    z-index: 90;
    background: #0f172a;
    color: #ffffff;
    border-radius: 10px;
    padding: 12px 20px;
    margin: 16px auto 0;
    max-width: 98%;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    animation: amSlideUp 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes amSlideUp {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}
.am-dist-bulk-badge {
    background: #b5622e;
    color: #ffffff;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}
.am-dist-bulk-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

/* Row selection state */
.am-dist-row-selected {
    background-color: #fef7f2 !important;
}
.am-dist-row-checkbox {
    width: 16px;
    height: 16px;
    cursor: pointer;
    accent-color: #b5622e;
}
.am-dist-select-all {
    width: 16px;
    height: 16px;
    cursor: pointer;
    accent-color: #b5622e;
}

/* Inline tracking input */
.am-inline-tracking-input {
    padding: 4px 8px;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    font-size: 12px;
    width: 120px;
    font-family: monospace;
}
.am-inline-tracking-input:focus {
    border-color: #b5622e;
    outline: none;
    box-shadow: 0 0 0 2px rgba(181, 98, 46, 0.15);
}

/* Distribution Progress Bar */
.am-dist-progress-track {
    width: 100%;
    height: 8px;
    background: #e2e8f0;
    border-radius: 999px;
    overflow: hidden;
    margin-top: 10px;
}
.am-dist-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #b5622e, #059669);
    border-radius: 999px;
    transition: width 0.3s ease;
}

/* Print Styles */
#am-dist-print-manifest {
    display: none;
}
@media print {
    body * {
        visibility: hidden !important;
    }
    #am-dist-print-manifest, #am-dist-print-manifest * {
        visibility: visible !important;
    }
    #am-dist-print-manifest {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: #fff;
        padding: 20px;
        box-sizing: border-box;
    }
}
</style>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Magazine Issues &amp; Distribution</h1>
        <p class="am-page-desc">Manage printed and digital issues, upload magazine covers, schedule publication, and track delivery allocation.</p>
    </div>
    <button type="button" class="am-btn am-btn--primary" data-open-modal="new-issue-modal">
        + Create New Issue
    </button>
</div>

<?php if ( isset( $_GET['msg'] ) && $_GET['msg'] === 'issue_saved' ) : ?>
<div class="am-alert am-alert--success" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;padding:12px 16px;border-radius:6px;margin-bottom:20px;">
    ✓ Magazine issue saved successfully! Only issues set to <strong>Published</strong> are visible on the public website.
</div>
<?php endif; ?>

<div class="am-table-card">
    <div class="am-table-card__header">
        <h2 class="am-table-card__title">Magazine Issues Catalog</h2>
    </div>

    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th style="width:70px;">Cover</th>
                    <th>Issue No.</th>
                    <th>Title &amp; Summary</th>
                    <th>Publication Date</th>
                    <th>Articles</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $issues ) ) : ?>
                    <?php foreach ( $issues as $issue ) :
                        $status_cls = 'neutral';
                        $status_label = 'Draft (Hidden)';
                        if ( $issue->status === 'published' ) {
                            $status_cls = 'success';
                            $status_label = '✓ Published (Visible)';
                        } elseif ( $issue->status === 'scheduled' ) {
                            $status_cls = 'warning';
                            $status_label = 'Scheduled';
                        } elseif ( $issue->status === 'archived' ) {
                            $status_cls = 'neutral';
                            $status_label = 'Archived';
                        }
                        
                        $cover_url = AM_Issues::get_cover_url( $issue );
                        $connected_articles = AM_Issues::get_connected_articles( $issue->id );
                        $article_count = count( $connected_articles );
                    ?>
                    <tr>
                        <td>
                            <div style="width:52px;aspect-ratio:3/4;border-radius:4px;overflow:hidden;background:#eee;border:1px solid var(--am-border);box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                                <?php if ( $cover_url ) : ?>
                                    <img src="<?php echo esc_url( $cover_url ); ?>" alt="Cover" style="width:100%;height:100%;object-fit:cover;display:block;">
                                <?php else : ?>
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#999;font-size:10px;">No Cover</div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><strong>#<?php echo esc_html( $issue->issue_number ); ?></strong></td>
                        <td>
                            <strong><?php echo esc_html( $issue->title ); ?></strong>
                            <?php if ( $issue->summary ) : ?>
                                <p style="font-size:12px;color:var(--am-text-muted);margin-top:2px;"><?php echo esc_html( wp_trim_words( $issue->summary, 14 ) ); ?></p>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( date( 'M j, Y', strtotime( $issue->publication_date ) ) ); ?></td>
                        <td>
                            <span class="am-status-badge am-status-badge--neutral">
                                📖 <?php echo esc_html( $article_count ); ?> <?php echo $article_count === 1 ? 'article' : 'articles'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>" style="font-weight:600;">
                                <?php echo esc_html( $status_label ); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                <button type="button" class="am-btn am-btn--outline am-btn--sm btn-edit-issue" 
                                        data-id="<?php echo esc_attr( $issue->id ); ?>"
                                        data-number="<?php echo esc_attr( $issue->issue_number ); ?>"
                                        data-title="<?php echo esc_attr( $issue->title ); ?>"
                                        data-date="<?php echo esc_attr( $issue->publication_date ); ?>"
                                        data-status="<?php echo esc_attr( $issue->status ); ?>"
                                        data-policy="<?php echo esc_attr( $issue->digital_access_policy ); ?>"
                                        data-summary="<?php echo esc_attr( $issue->summary ); ?>"
                                        data-cover="<?php echo esc_url( $cover_url ); ?>"
                                        data-cover-id="<?php echo esc_attr( $issue->cover_image_id ); ?>"
                                        data-cover-url="<?php echo esc_attr( $issue->cover_image_url ); ?>"
                                        title="Edit this issue and cover image">
                                    Edit
                                </button>

                                <form method="post" action="" style="display:inline;">
                                    <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                    <input type="hidden" name="am_admin_action" value="allocate_issue">
                                    <input type="hidden" name="issue_id" value="<?php echo esc_attr( $issue->id ); ?>">
                                    <button type="submit" class="am-btn am-btn--outline am-btn--sm" title="Allocate this issue to all current active subscribers">
                                        Allocate
                                    </button>
                                </form>

                                <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'issues', 'issue_id' => $issue->id ], $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">
                                    Tracking
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No magazine issues created yet. Click "+ Create New Issue" to start.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Allocations & Distribution Management -->
<?php if ( $selected_issue_id ) : ?>
<div class="am-table-card" id="distribution-management" style="margin-top:28px;">
    <div class="am-table-card__header" style="flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <h2 class="am-table-card__title" style="margin:0;">
                📦 Distribution &amp; Delivery Management
            </h2>
            <?php if ( $selected_issue ) : ?>
                <span class="am-badge am-badge--subtle" style="font-weight:700;">Issue #<?php echo esc_html( $selected_issue->issue_number ); ?> — <?php echo esc_html( $selected_issue->title ); ?></span>
            <?php endif; ?>
        </div>

        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <label style="font-size:12px;font-weight:600;color:var(--am-text-muted);">Switch Issue:</label>
            <form method="get" action="" style="display:inline-flex;margin:0;">
                <input type="hidden" name="page" value="magazine-manager">
                <input type="hidden" name="tab" value="issues">
                <select name="issue_id" onchange="this.form.submit()" style="padding:6px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;font-weight:600;">
                    <?php foreach ( $issues as $iss ) : ?>
                        <option value="<?php echo esc_attr( $iss->id ); ?>" <?php selected( $iss->id, $selected_issue_id ); ?>>
                            #<?php echo esc_html( $iss->issue_number ); ?>: <?php echo esc_html( wp_trim_words( $iss->title, 5 ) ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <form method="post" action="" style="display:inline-flex;margin:0;">
                <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                <input type="hidden" name="am_admin_action" value="allocate_issue">
                <input type="hidden" name="issue_id" value="<?php echo esc_attr( $selected_issue_id ); ?>">
                <button type="submit" class="am-btn am-btn--outline am-btn--sm" title="Re-sync and allocate to all active subscribers">
                    🔄 Sync Allocations
                </button>
            </form>
        </div>
    </div>

    <!-- Distribution KPI Statistics Cards -->
    <div style="padding:16px 20px 0;background:#ffffff;">
        <div class="am-dist-stats-grid">
            <div class="am-dist-stat-box">
                <div class="am-dist-stat-label">Total Subscriptions</div>
                <div class="am-dist-stat-val"><?php echo number_format_i18n( $dist_total_subs ); ?></div>
                <div class="am-dist-stat-sub">Allocated recipients</div>
            </div>
            <div class="am-dist-stat-box">
                <div class="am-dist-stat-label">Printed Copies</div>
                <div class="am-dist-stat-val" style="color:#b5622e;"><?php echo number_format_i18n( $dist_total_copies ); ?></div>
                <div class="am-dist-stat-sub">Total physical copies</div>
            </div>
            <div class="am-dist-stat-box" style="border-left:4px solid #f59e0b;">
                <div class="am-dist-stat-label" style="color:#b45309;">Pending Dispatch</div>
                <div class="am-dist-stat-val" style="color:#b45309;"><?php echo number_format_i18n( $dist_pending_count ); ?></div>
                <div class="am-dist-stat-sub">Awaiting packaging/post</div>
            </div>
            <div class="am-dist-stat-box" style="border-left:4px solid #3b82f6;">
                <div class="am-dist-stat-label" style="color:#1d4ed8;">Dispatched</div>
                <div class="am-dist-stat-val" style="color:#1d4ed8;"><?php echo number_format_i18n( $dist_dispatched_count ); ?></div>
                <div class="am-dist-stat-sub">In transit with courier</div>
            </div>
            <div class="am-dist-stat-box" style="border-left:4px solid #10b981;">
                <div class="am-dist-stat-label" style="color:#047857;">Delivered</div>
                <div class="am-dist-stat-val" style="color:#047857;"><?php echo number_format_i18n( $dist_delivered_count ); ?></div>
                <div class="am-dist-stat-sub">Confirmed received</div>
            </div>
        </div>

        <!-- Fulfillment Progress Bar -->
        <div style="margin-bottom:16px;background:#f8fafc;padding:12px 16px;border-radius:8px;border:1px solid #e2e8f0;">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;font-weight:600;color:#334155;">
                <span>Fulfillment Progress (<?php echo esc_html( $dist_dispatched_count + $dist_delivered_count ); ?> of <?php echo esc_html( $dist_total_subs ); ?> processed)</span>
                <span style="color:#b5622e;font-weight:700;"><?php echo esc_html( $dist_completed_pct ); ?>% Complete</span>
            </div>
            <div class="am-dist-progress-track">
                <div class="am-dist-progress-fill" style="width: <?php echo esc_attr( $dist_completed_pct ); ?>%;"></div>
            </div>
        </div>
    </div>

    <!-- Filter & Selection Toolbar -->
    <div class="am-dist-toolbar">
        <div class="am-dist-filters">
            <!-- Search Filter -->
            <div style="position:relative;">
                <input type="text" id="am-dist-search-input" placeholder="Search name, code, phone, address..." style="padding:6px 12px 6px 30px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;width:240px;" oninput="amDistFilterTable()">
                <span style="position:absolute;left:10px;top:7px;color:#94a3b8;font-size:13px;">🔍</span>
            </div>

            <!-- Status Filter -->
            <select id="am-dist-status-filter" onchange="amDistFilterTable()" style="padding:6px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                <option value="all">All Delivery Statuses</option>
                <option value="allocated">Pending / Allocated (<?php echo esc_html( $dist_pending_count ); ?>)</option>
                <option value="dispatched">Dispatched (<?php echo esc_html( $dist_dispatched_count ); ?>)</option>
                <option value="delivered">Delivered (<?php echo esc_html( $dist_delivered_count ); ?>)</option>
            </select>

            <!-- Subscriber Type Filter -->
            <select id="am-dist-type-filter" onchange="amDistFilterTable()" style="padding:6px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                <option value="all">All Subscriber Types</option>
                <option value="individual">Individual</option>
                <option value="student">Student / Bulk</option>
                <option value="institution">Institution / Library</option>
            </select>

            <!-- Reset Filters -->
            <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistResetFilters()" style="color:#64748b;">
                ✕ Reset
            </button>
            <span id="am-dist-count-info" style="font-size:12px;color:var(--am-text-muted);font-weight:600;">
                Showing <?php echo esc_html( $dist_total_subs ); ?> of <?php echo esc_html( $dist_total_subs ); ?>
            </span>
        </div>

        <!-- Quick Select Shortcuts -->
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <span style="font-size:12px;font-weight:600;color:var(--am-text-muted);">Select:</span>
            <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistSelectMatching('all')" style="font-size:11px;padding:4px 8px;">All</button>
            <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistSelectMatching('allocated')" style="font-size:11px;padding:4px 8px;border-color:#f59e0b;color:#b45309;">Pending</button>
            <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistSelectMatching('dispatched')" style="font-size:11px;padding:4px 8px;border-color:#3b82f6;color:#1d4ed8;">Dispatched</button>
            <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistSelectMatching('none')" style="font-size:11px;padding:4px 8px;">Clear</button>
        </div>
    </div>

    <!-- Active Allocations Form & Table -->
    <form id="am-dist-batch-form" method="post" action="">
        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
        <input type="hidden" name="am_admin_action" value="batch_update_distribution">
        <input type="hidden" name="issue_id" value="<?php echo esc_attr( $selected_issue_id ); ?>">
        <input type="hidden" name="delivery_status" id="am-batch-status-input" value="">
        <input type="hidden" name="tracking_reference" id="am-batch-tracking-input" value="">

        <div class="am-table-responsive" style="max-height:600px;overflow-y:auto;">
            <table class="am-data-table" id="am-dist-table">
                <thead>
                    <tr style="position:sticky;top:0;background:#f8fafc;z-index:10;box-shadow:0 1px 0 #e2e8f0;">
                        <th style="width:40px;text-align:center;">
                            <input type="checkbox" id="am-dist-master-check" class="am-dist-select-all" title="Select / Deselect All Visible" onchange="amDistToggleAll(this.checked)">
                        </th>
                        <th>Subscriber Code</th>
                        <th>Recipient Details</th>
                        <th>Delivery Address</th>
                        <th style="text-align:center;">Copies</th>
                        <th>Delivery Status</th>
                        <th>Tracking / Courier</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody id="am-dist-table-body">
                    <?php if ( ! empty( $allocations ) ) : ?>
                        <?php foreach ( $allocations as $alloc ) : 
                            $st = strtolower( $alloc->status ?: 'allocated' );
                            $badge_class = 'am-status-badge--neutral';
                            $status_label = 'Pending';
                            if ( $st === 'dispatched' ) {
                                $badge_class = 'am-status-badge--info';
                                $status_label = 'Dispatched';
                            } elseif ( $st === 'delivered' ) {
                                $badge_class = 'am-status-badge--success';
                                $status_label = 'Delivered';
                            }
                            $sub_type = strtolower( $alloc->subscriber_type ?: 'individual' );
                        ?>
                        <tr class="am-dist-row" 
                            data-alloc-id="<?php echo esc_attr( $alloc->id ); ?>"
                            data-status="<?php echo esc_attr( $st ); ?>"
                            data-type="<?php echo esc_attr( $sub_type ); ?>"
                            data-name="<?php echo esc_attr( $alloc->name ); ?>"
                            data-code="<?php echo esc_attr( $alloc->subscriber_code ); ?>"
                            data-phone="<?php echo esc_attr( $alloc->phone ); ?>"
                            data-address="<?php echo esc_attr( $alloc->delivery_address ); ?>"
                            data-qty="<?php echo esc_attr( $alloc->delivery_quantity ?: 1 ); ?>"
                            data-tracking="<?php echo esc_attr( $alloc->tracking_reference ?: '' ); ?>">
                            
                            <td style="text-align:center;">
                                <input type="checkbox" 
                                       name="alloc_ids[]" 
                                       value="<?php echo esc_attr( $alloc->id ); ?>" 
                                       class="am-dist-row-checkbox" 
                                       onchange="amDistRowCheckChanged(this)">
                            </td>
                            <td>
                                <code><?php echo esc_html( $alloc->subscriber_code ); ?></code>
                                <?php if ( $sub_type === 'student' ) : ?>
                                    <span style="display:inline-block;margin-left:4px;font-size:10px;background:#eef2ff;color:#4338ca;padding:2px 6px;border-radius:4px;font-weight:700;">Student</span>
                                <?php elseif ( $sub_type === 'institution' ) : ?>
                                    <span style="display:inline-block;margin-left:4px;font-size:10px;background:#fef3c7;color:#92400e;padding:2px 6px;border-radius:4px;font-weight:700;">Institution</span>
                                <?php endif; ?>
                                <?php if ( ! empty( $alloc->plan_name ) ) : ?>
                                    <div style="margin-top:3px;">
                                        <span class="am-badge am-badge--subtle" style="font-size:10px;font-weight:600;">
                                            <?php echo esc_html( $alloc->plan_name ); ?>
                                            <?php 
                                            $p_limit = ! empty( $alloc->issues_included_snapshot ) ? (int) $alloc->issues_included_snapshot : ( ! empty( $alloc->plan_issues_included ) ? (int) $alloc->plan_issues_included : 0 );
                                            if ( $p_limit > 0 ) :
                                                echo ' (' . $p_limit . ' ' . ( $p_limit === 1 ? 'issue' : 'issues' ) . ')';
                                            endif; 
                                            ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $alloc->name ); ?></strong>
                                <?php if ( ! empty( $alloc->phone ) ) : ?>
                                    <div style="font-size:11px;color:var(--am-text-muted);margin-top:2px;">
                                        📞 <a href="tel:<?php echo esc_attr( $alloc->phone ); ?>" style="color:inherit;text-decoration:none;"><?php echo esc_html( $alloc->phone ); ?></a>
                                    </div>
                                <?php endif; ?>
                                <?php if ( ! empty( $alloc->student_identifier ) ) : ?>
                                    <div style="font-size:11px;color:#6366f1;">
                                        🎓 ID: <?php echo esc_html( $alloc->student_identifier ); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="max-width:240px;font-size:12px;line-height:1.4;">
                                <?php echo nl2br( esc_html( $alloc->delivery_address ?: 'No address specified' ) ); ?>
                            </td>
                            <td style="text-align:center;font-weight:700;">
                                <span style="background:#f1f5f9;padding:3px 8px;border-radius:999px;font-size:12px;">
                                    &times;<?php echo absint( $alloc->delivery_quantity ?: 1 ); ?>
                                </span>
                            </td>
                            <td>
                                <span class="am-status-badge <?php echo esc_attr( $badge_class ); ?>">
                                    <?php echo esc_html( $status_label ); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ( ! empty( $alloc->tracking_reference ) ) : ?>
                                    <code style="font-size:11px;background:#f8fafc;padding:2px 6px;border:1px solid #e2e8f0;border-radius:4px;color:#0f172a;">
                                        <?php echo esc_html( $alloc->tracking_reference ); ?>
                                    </code>
                                <?php else : ?>
                                    <span style="font-size:11px;color:var(--am-text-muted);font-style:italic;">Direct physical</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex;align-items:center;gap:4px;">
                                    <?php if ( ! empty( $alloc->phone ) ) : 
                                        $wa_phone = preg_replace( '/[^0-9]/', '', $alloc->phone );
                                        $issue_title = $selected_issue ? $selected_issue->title : 'Current Issue';
                                        $wa_msg = rawurlencode( "Dear " . $alloc->name . ", your copy of Al-Manahil Magazine (" . $issue_title . ") status: " . ucfirst( $st ) . ( $alloc->tracking_reference ? " (Tracking: " . $alloc->tracking_reference . ")" : "" ) . ". Thank you!" );
                                    ?>
                                        <a href="https://wa.me/<?php echo esc_attr( $wa_phone ); ?>?text=<?php echo esc_attr( $wa_msg ); ?>" 
                                           target="_blank" 
                                           class="am-btn am-btn--outline am-btn--sm" 
                                           style="padding:3px 7px;font-size:11px;color:#15803d;border-color:#bbf7d0;"
                                           title="Send WhatsApp Notification">
                                            💬 WA
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" 
                                            class="am-btn am-btn--outline am-btn--sm" 
                                            style="padding:3px 7px;font-size:11px;"
                                            onclick="amDistOpenSingleEdit(<?php echo esc_attr( $alloc->id ); ?>, '<?php echo esc_attr( $st ); ?>', '<?php echo esc_attr( $alloc->tracking_reference ?: '' ); ?>', '<?php echo esc_attr( addslashes( $alloc->name ) ); ?>')"
                                            title="Update status & tracking">
                                        ✏️ Edit
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr id="am-dist-empty-row">
                            <td colspan="8" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                                No subscriber allocations recorded for this issue yet. Click "🔄 Sync Allocations" above to allocate to eligible active subscribers (subscribers who have completed their plan are automatically excluded).
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Sticky Floating Bulk Action Bar (Visible when 1+ checkboxes selected) -->
        <div id="am-dist-bulk-toolbar" class="am-dist-bulk-bar" style="display:none;">
            <div style="display:flex;align-items:center;gap:12px;">
                <span class="am-dist-bulk-badge" id="am-dist-selected-counter">0 Selected</span>
                <span style="font-size:13px;font-weight:600;color:#f8fafc;">Bulk Actions:</span>
            </div>

            <div class="am-dist-bulk-actions">
                <button type="button" class="am-btn am-btn--sm" onclick="amDistBatchSubmit('dispatched')" style="background:#2563eb;color:#ffffff;border:none;">
                    🚚 Mark Dispatched
                </button>
                <button type="button" class="am-btn am-btn--sm" onclick="amDistBatchSubmit('delivered')" style="background:#059669;color:#ffffff;border:none;">
                    ✅ Mark Delivered
                </button>
                <button type="button" class="am-btn am-btn--sm" onclick="amDistBatchSubmit('allocated')" style="background:#475569;color:#ffffff;border:none;">
                    ⏳ Reset to Pending
                </button>
                <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistOpenBatchTrackingModal()" style="border-color:#cbd5e1;color:#ffffff;">
                    🏷️ Assign Tracking #
                </button>
                <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistOpenManifestModal()" style="border-color:#cbd5e1;color:#ffffff;">
                    📄 Print Manifest / Slips
                </button>
                <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amDistSelectMatching('none')" style="border-color:#64748b;color:#cbd5e1;">
                    ✕ Deselect
                </button>
            </div>
        </div>
    </form>
</div>
<?php else : ?>
<div class="am-table-card" style="margin-top:24px;text-align:center;padding:48px 24px;">
    <div style="font-size:36px;margin-bottom:12px;">📦</div>
    <h3 style="font-size:18px;font-weight:700;margin:0 0 8px;">No Issue Selected</h3>
    <p style="color:var(--am-text-muted);font-size:14px;max-width:440px;margin:0 auto 16px;">
        Please create or select a magazine issue to view and manage its subscriber distribution and delivery allocations.
    </p>
    <button type="button" class="am-btn am-btn--primary" data-open-modal="new-issue-modal">
        + Create New Issue
    </button>
</div>
<?php endif; ?>

<!-- Single Allocation Quick Edit Modal -->
<div class="am-modal" id="am-dist-single-modal" role="dialog" aria-modal="true" style="display:none;align-items:center;justify-content:center;">
    <div class="am-modal__dialog" style="max-width:440px;width:100%;">
        <form method="post" action="">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="update_single_distribution">
            <input type="hidden" name="issue_id" value="<?php echo esc_attr( $selected_issue_id ); ?>">
            <input type="hidden" name="alloc_id" id="am-single-alloc-id" value="">

            <div class="am-modal__header">
                <h3 style="font-size:16px;font-weight:700;margin:0;">Update Distribution Record</h3>
                <button type="button" onclick="amDistCloseModal('am-dist-single-modal')" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <p style="font-size:13px;color:var(--am-text-muted);margin-bottom:14px;">
                    Subscriber: <strong id="am-single-sub-name" style="color:var(--am-text);"></strong>
                </p>
                <div class="am-form-group" style="margin-bottom:14px;">
                    <label style="font-size:12px;font-weight:600;display:block;margin-bottom:6px;">Delivery Status</label>
                    <select name="status" id="am-single-status-select" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                        <option value="allocated">Pending / Allocated</option>
                        <option value="dispatched">Dispatched (In Transit)</option>
                        <option value="delivered">Delivered (Completed)</option>
                    </select>
                </div>
                <div class="am-form-group">
                    <label style="font-size:12px;font-weight:600;display:block;margin-bottom:6px;">Tracking / Consignment Number</label>
                    <input type="text" name="tracking_reference" id="am-single-tracking-input" placeholder="e.g. POST-KL-98214" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                </div>
            </div>
            <div class="am-modal__footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid #e2e8f0;">
                <button type="button" class="am-btn am-btn--outline" onclick="amDistCloseModal('am-dist-single-modal')">Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Update Distribution</button>
            </div>
        </form>
    </div>
</div>

<!-- Batch Tracking Modal -->
<div class="am-modal" id="am-dist-batch-tracking-modal" role="dialog" aria-modal="true" style="display:none;align-items:center;justify-content:center;">
    <div class="am-modal__dialog" style="max-width:440px;width:100%;">
        <div class="am-modal__header">
            <h3 style="font-size:16px;font-weight:700;margin:0;">Assign Tracking / Consignment</h3>
            <button type="button" onclick="amDistCloseModal('am-dist-batch-tracking-modal')" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
        </div>
        <div class="am-modal__body">
            <p style="font-size:13px;color:var(--am-text-muted);margin-bottom:14px;">
                Assign a tracking code or courier consignment note to all <strong id="am-batch-tracking-count">0</strong> selected recipients:
            </p>
            <div class="am-form-group" style="margin-bottom:14px;">
                <label style="font-size:12px;font-weight:600;display:block;margin-bottom:6px;">Set Status</label>
                <select id="am-batch-modal-status" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                    <option value="dispatched" selected>Dispatched (In Transit)</option>
                    <option value="delivered">Delivered</option>
                    <option value="allocated">Keep as Pending</option>
                </select>
            </div>
            <div class="am-form-group">
                <label style="font-size:12px;font-weight:600;display:block;margin-bottom:6px;">Tracking / Consignment Code</label>
                <input type="text" id="am-batch-modal-tracking" placeholder="e.g. EMS-IND-2026-B4" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
            </div>
        </div>
        <div class="am-modal__footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid #e2e8f0;">
            <button type="button" class="am-btn am-btn--outline" onclick="amDistCloseModal('am-dist-batch-tracking-modal')">Cancel</button>
            <button type="button" class="am-btn am-btn--primary" onclick="amDistApplyBatchTracking()">Apply &amp; Save</button>
        </div>
    </div>
</div>

<!-- Print Manifest & Slips Modal -->
<div class="am-modal" id="am-dist-manifest-modal" role="dialog" aria-modal="true" style="display:none;align-items:center;justify-content:center;">
    <div class="am-modal__dialog" style="max-width:850px;width:100%;max-height:90vh;display:flex;flex-direction:column;">
        <div class="am-modal__header" style="flex-shrink:0;">
            <h3 style="font-size:16px;font-weight:700;margin:0;">📦 Dispatch Manifest &amp; Mailing Slips</h3>
            <div style="display:flex;align-items:center;gap:8px;">
                <button type="button" class="am-btn am-btn--primary am-btn--sm" onclick="window.print()">🖨️ Print Manifest</button>
                <button type="button" onclick="amDistCloseModal('am-dist-manifest-modal')" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
        </div>
        <div class="am-modal__body" style="overflow-y:auto;flex-grow:1;padding:20px;">
            <div id="am-dist-print-content">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:16px;">
                    <div>
                        <h2 style="font-size:20px;font-weight:800;margin:0 0 4px;color:#0f172a;">Al-Manahil Magazine — Dispatch Manifest</h2>
                        <div style="font-size:13px;color:#64748b;">
                            Issue #<?php echo esc_html( $selected_issue ? $selected_issue->issue_number : '' ); ?>: <?php echo esc_html( $selected_issue ? $selected_issue->title : '' ); ?>
                        </div>
                    </div>
                    <div style="text-align:right;font-size:12px;color:#64748b;">
                        Date: <strong><?php echo esc_html( date( 'Y-m-d' ) ); ?></strong><br>
                        Generated from Magazine Manager
                    </div>
                </div>

                <div id="am-manifest-items-container">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>
        </div>
        <div class="am-modal__footer" style="display:flex;justify-content:space-between;align-items:center;padding:12px 20px;border-top:1px solid #e2e8f0;flex-shrink:0;">
            <span style="font-size:12px;color:var(--am-text-muted);">Tip: Use your browser print preview to adjust margins or paper size.</span>
            <div style="display:flex;gap:8px;">
                <button type="button" class="am-btn am-btn--outline" onclick="amDistCloseModal('am-dist-manifest-modal')">Close</button>
                <button type="button" class="am-btn am-btn--primary" onclick="window.print()">🖨️ Print Now</button>
            </div>
        </div>
    </div>
</div>

<!-- Standalone Printable Element for Native Browser Print -->
<div id="am-dist-print-manifest"></div>

<!-- Modal: New Issue -->
<div class="am-modal" id="new-issue-modal" role="dialog" aria-modal="true" aria-labelledby="new-issue-title">
    <div class="am-modal__dialog" style="max-width:560px;">
        <form method="post" action="" enctype="multipart/form-data">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_issue">

            <div class="am-modal__header">
                <h3 id="new-issue-title" style="font-size:16px;font-weight:700;">Create Magazine Issue</h3>
                <button type="button" data-close-modal style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Issue Number *</label>
                        <input type="text" name="issue_number" required placeholder="e.g. 14">
                    </div>
                    <div class="am-form-group">
                        <label>Issue Title *</label>
                        <input type="text" name="title" required placeholder="e.g. Contemporary Arabic Thought">
                    </div>
                </div>

                <!-- Cover Image Upload Section -->
                <div class="am-form-group" style="background:#fafaf8;border:1px dashed var(--am-border);border-radius:6px;padding:14px;">
                    <label style="display:flex;align-items:center;gap:6px;font-weight:600;margin-bottom:6px;">
                        <span>🖼️ Magazine Cover Page (غلاف المجلة)</span>
                    </label>
                    <input type="file" name="cover_image_file" accept="image/*" style="width:100%;font-size:13px;margin-bottom:8px;">
                    <span style="font-size:11px;color:var(--am-text-muted);display:block;margin-bottom:6px;">
                        Upload a front cover image (JPG, PNG, WebP) or provide an image URL below:
                    </span>
                    <input type="url" name="cover_image_url" placeholder="Optional: https://... cover image URL">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Publication Date</label>
                        <input type="date" name="publication_date" value="<?php echo esc_attr( date('Y-m-d') ); ?>">
                    </div>
                    <div class="am-form-group">
                        <label>Status <span style="color:#d32f2f;">*</span></label>
                        <select name="status">
                            <option value="draft">Draft (Hidden from public site)</option>
                            <option value="published" selected>Published (Visible on public site)</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="archived">Archived</option>
                        </select>
                        <span style="font-size:11px;color:var(--am-text-muted);display:block;margin-top:3px;">
                            Only issues marked <strong>Published</strong> appear on the public website.
                        </span>
                    </div>
                </div>



                <div class="am-form-group">
                    <label>Summary / Editorial Description (نبذة عن العدد)</label>
                    <textarea name="summary" rows="3" placeholder="Brief editorial note about this issue's main themes and features..."></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Create Issue</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Issue -->
<div class="am-modal" id="edit-issue-modal" role="dialog" aria-modal="true" aria-labelledby="edit-issue-title" style="display:none;">
    <div class="am-modal__dialog" style="max-width:560px;">
        <form method="post" action="" enctype="multipart/form-data">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_issue">
            <input type="hidden" name="issue_id" id="edit-issue-id" value="">

            <div class="am-modal__header">
                <h3 id="edit-issue-title" style="font-size:16px;font-weight:700;">Edit Magazine Issue</h3>
                <button type="button" class="btn-close-edit" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Issue Number *</label>
                        <input type="text" name="issue_number" id="edit-issue-number" required>
                    </div>
                    <div class="am-form-group">
                        <label>Issue Title *</label>
                        <input type="text" name="title" id="edit-issue-title-input" required>
                    </div>
                </div>

                <!-- Cover Image Section -->
                <div class="am-form-group" style="background:#fafaf8;border:1px dashed var(--am-border);border-radius:6px;padding:14px;">
                    <label style="display:flex;align-items:center;gap:6px;font-weight:600;margin-bottom:6px;">
                        <span>🖼️ Update Cover Page</span>
                    </label>
                    <div id="edit-cover-preview" style="margin-bottom:8px;display:none;">
                        <img id="edit-cover-img" src="" alt="Current cover" style="width:60px;aspect-ratio:3/4;object-fit:cover;border-radius:4px;border:1px solid #ddd;">
                    </div>
                    <input type="file" name="cover_image_file" accept="image/*" style="width:100%;font-size:13px;margin-bottom:8px;">
                    <input type="hidden" name="cover_image_id" id="edit-cover-image-id" value="">
                    <input type="url" name="cover_image_url" id="edit-cover-url" placeholder="https://... image URL (or upload above)">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Publication Date</label>
                        <input type="date" name="publication_date" id="edit-issue-date">
                    </div>
                    <div class="am-form-group">
                        <label>Status</label>
                        <select name="status" id="edit-issue-status">
                            <option value="draft">Draft (Hidden from public site)</option>
                            <option value="published">Published (Visible on public site)</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                </div>



                <div class="am-form-group">
                    <label>Summary / Editorial Description</label>
                    <textarea name="summary" id="edit-issue-summary" rows="3"></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline btn-close-edit">Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('edit-issue-modal');
    const closeBtns = document.querySelectorAll('.btn-close-edit');

    document.querySelectorAll('.btn-edit-issue').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('edit-issue-id').value = btn.dataset.id;
            document.getElementById('edit-issue-number').value = btn.dataset.number;
            document.getElementById('edit-issue-title-input').value = btn.dataset.title;
            document.getElementById('edit-issue-date').value = btn.dataset.date;
            document.getElementById('edit-issue-status').value = btn.dataset.status;
            document.getElementById('edit-issue-summary').value = btn.dataset.summary;
            document.getElementById('edit-cover-image-id').value = btn.dataset.coverId || '';
            document.getElementById('edit-cover-url').value = btn.dataset.coverUrl || '';

            if (btn.dataset.cover) {
                document.getElementById('edit-cover-img').src = btn.dataset.cover;
                document.getElementById('edit-cover-preview').style.display = 'block';
            } else {
                document.getElementById('edit-cover-preview').style.display = 'none';
            }

            editModal.style.display = 'flex';
        });
    });

    closeBtns.forEach(function(b) {
        b.addEventListener('click', function() {
            editModal.style.display = 'none';
        });
    });
});

/* ─── Distribution Management Controller Functions ─── */
function amDistToggleAll(checked) {
    const rows = document.querySelectorAll('#am-dist-table-body tr.am-dist-row');
    rows.forEach(function(row) {
        if (row.style.display !== 'none') {
            const cb = row.querySelector('.am-dist-row-checkbox');
            if (cb) {
                cb.checked = checked;
                if (checked) {
                    row.classList.add('am-dist-row-selected');
                } else {
                    row.classList.remove('am-dist-row-selected');
                }
            }
        }
    });
    amDistUpdateSelectedCount();
}

function amDistRowCheckChanged(cb) {
    const row = cb.closest('tr');
    if (row) {
        if (cb.checked) {
            row.classList.add('am-dist-row-selected');
        } else {
            row.classList.remove('am-dist-row-selected');
        }
    }
    amDistUpdateSelectedCount();
}

function amDistUpdateSelectedCount() {
    const visibleRows = Array.from(document.querySelectorAll('#am-dist-table-body tr.am-dist-row')).filter(r => r.style.display !== 'none');
    const checkedBoxes = Array.from(document.querySelectorAll('.am-dist-row-checkbox:checked')).filter(cb => cb.closest('tr').style.display !== 'none');
    const count = checkedBoxes.length;

    const toolbar = document.getElementById('am-dist-bulk-toolbar');
    const counter = document.getElementById('am-dist-selected-counter');
    const masterCheck = document.getElementById('am-dist-master-check');

    if (counter) {
        counter.textContent = count + ' Selected';
    }

    if (toolbar) {
        toolbar.style.display = count > 0 ? 'flex' : 'none';
    }

    if (masterCheck) {
        if (visibleRows.length > 0 && count === visibleRows.length) {
            masterCheck.checked = true;
            masterCheck.indeterminate = false;
        } else if (count > 0) {
            masterCheck.checked = false;
            masterCheck.indeterminate = true;
        } else {
            masterCheck.checked = false;
            masterCheck.indeterminate = false;
        }
    }
}

function amDistSelectMatching(type) {
    const rows = document.querySelectorAll('#am-dist-table-body tr.am-dist-row');
    rows.forEach(function(row) {
        if (row.style.display !== 'none') {
            const cb = row.querySelector('.am-dist-row-checkbox');
            if (cb) {
                const rowStatus = row.dataset.status;
                let shouldCheck = false;
                if (type === 'all') {
                    shouldCheck = true;
                } else if (type === 'allocated' && rowStatus === 'allocated') {
                    shouldCheck = true;
                } else if (type === 'dispatched' && rowStatus === 'dispatched') {
                    shouldCheck = true;
                } else if (type === 'none') {
                    shouldCheck = false;
                }
                cb.checked = shouldCheck;
                if (shouldCheck) {
                    row.classList.add('am-dist-row-selected');
                } else {
                    row.classList.remove('am-dist-row-selected');
                }
            }
        }
    });
    amDistUpdateSelectedCount();
}

function amDistFilterTable() {
    const searchVal = (document.getElementById('am-dist-search-input')?.value || '').toLowerCase().trim();
    const statusVal = document.getElementById('am-dist-status-filter')?.value || 'all';
    const typeVal = document.getElementById('am-dist-type-filter')?.value || 'all';

    const rows = document.querySelectorAll('#am-dist-table-body tr.am-dist-row');
    let visibleCount = 0;

    rows.forEach(function(row) {
        const name = (row.dataset.name || '').toLowerCase();
        const code = (row.dataset.code || '').toLowerCase();
        const phone = (row.dataset.phone || '').toLowerCase();
        const addr = (row.dataset.address || '').toLowerCase();
        const status = row.dataset.status || 'allocated';
        const type = row.dataset.type || 'individual';

        const matchesSearch = !searchVal || name.includes(searchVal) || code.includes(searchVal) || phone.includes(searchVal) || addr.includes(searchVal);
        const matchesStatus = (statusVal === 'all') || (status === statusVal);
        const matchesType = (typeVal === 'all') || (type === typeVal);

        if (matchesSearch && matchesStatus && matchesType) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
            // Uncheck hidden rows so bulk actions don't inadvertently affect hidden filtered items
            const cb = row.querySelector('.am-dist-row-checkbox');
            if (cb) {
                cb.checked = false;
                row.classList.remove('am-dist-row-selected');
            }
        }
    });

    const info = document.getElementById('am-dist-count-info');
    if (info) {
        info.textContent = 'Showing ' + visibleCount + ' of ' + rows.length;
    }

    amDistUpdateSelectedCount();
}

function amDistResetFilters() {
    const search = document.getElementById('am-dist-search-input');
    const status = document.getElementById('am-dist-status-filter');
    const type = document.getElementById('am-dist-type-filter');

    if (search) search.value = '';
    if (status) status.value = 'all';
    if (type) type.value = 'all';

    amDistFilterTable();
}

function amDistBatchSubmit(targetStatus) {
    const checkedBoxes = Array.from(document.querySelectorAll('.am-dist-row-checkbox:checked')).filter(cb => cb.closest('tr').style.display !== 'none');
    if (checkedBoxes.length === 0) {
        alert('Please select at least one subscriber using the checkboxes.');
        return;
    }

    const actionNames = {
        'dispatched': 'Mark as Dispatched',
        'delivered': 'Mark as Delivered',
        'allocated': 'Reset to Pending'
    };

    const confirmMsg = 'Are you sure you want to ' + (actionNames[targetStatus] || targetStatus) + ' for ' + checkedBoxes.length + ' subscriber(s)?';
    if (!confirm(confirmMsg)) {
        return;
    }

    const form = document.getElementById('am-dist-batch-form');
    document.getElementById('am-batch-status-input').value = targetStatus;
    form.submit();
}

function amDistOpenBatchTrackingModal() {
    const checkedBoxes = Array.from(document.querySelectorAll('.am-dist-row-checkbox:checked')).filter(cb => cb.closest('tr').style.display !== 'none');
    if (checkedBoxes.length === 0) {
        alert('Please select at least one subscriber using the checkboxes.');
        return;
    }

    document.getElementById('am-batch-tracking-count').textContent = checkedBoxes.length;
    document.getElementById('am-dist-batch-tracking-modal').style.display = 'flex';
}

function amDistApplyBatchTracking() {
    const trackingCode = (document.getElementById('am-batch-modal-tracking')?.value || '').trim();
    const status = document.getElementById('am-batch-modal-status')?.value || 'dispatched';

    document.getElementById('am-batch-status-input').value = status;
    document.getElementById('am-batch-tracking-input').value = trackingCode;

    const form = document.getElementById('am-dist-batch-form');
    form.submit();
}

function amDistOpenSingleEdit(allocId, status, tracking, name) {
    document.getElementById('am-single-alloc-id').value = allocId;
    document.getElementById('am-single-sub-name').textContent = name;
    document.getElementById('am-single-status-select').value = status;
    document.getElementById('am-single-tracking-input').value = tracking;
    document.getElementById('am-dist-single-modal').style.display = 'flex';
}

function amDistCloseModal(id) {
    const m = document.getElementById(id);
    if (m) m.style.display = 'none';
}

function amDistOpenManifestModal() {
    let rows = Array.from(document.querySelectorAll('.am-dist-row-checkbox:checked'))
        .filter(cb => cb.closest('tr').style.display !== 'none')
        .map(cb => cb.closest('tr'));

    if (rows.length === 0) {
        rows = Array.from(document.querySelectorAll('#am-dist-table-body tr.am-dist-row'))
            .filter(r => r.style.display !== 'none');
    }

    if (rows.length === 0) {
        alert('No subscribers to include in manifest.');
        return;
    }

    let html = `
        <table style="width:100%;border-collapse:collapse;font-size:12px;margin-bottom:16px;">
            <thead>
                <tr style="background:#f1f5f9;border-bottom:2px solid #cbd5e1;">
                    <th style="padding:8px 6px;text-align:center;width:32px;">#</th>
                    <th style="padding:8px 8px;text-align:left;">Code</th>
                    <th style="padding:8px 8px;text-align:left;">Subscriber Name</th>
                    <th style="padding:8px 8px;text-align:left;">Phone</th>
                    <th style="padding:8px 8px;text-align:left;">Delivery Address</th>
                    <th style="padding:8px 6px;text-align:center;width:40px;">Qty</th>
                    <th style="padding:8px 8px;text-align:left;">Status</th>
                    <th style="padding:8px 8px;text-align:left;width:120px;">Tracking / Sign</th>
                </tr>
            </thead>
            <tbody>
    `;

    rows.forEach(function(r, idx) {
        html += `
            <tr style="border-bottom:1px solid #e2e8f0;">
                <td style="padding:8px 6px;text-align:center;color:#64748b;">${idx + 1}</td>
                <td style="padding:8px 8px;font-family:monospace;font-weight:700;">${r.dataset.code || ''}</td>
                <td style="padding:8px 8px;font-weight:600;">${r.dataset.name || ''}</td>
                <td style="padding:8px 8px;color:#475569;">${r.dataset.phone || '—'}</td>
                <td style="padding:8px 8px;max-width:200px;">${(r.dataset.address || '—').replace(/\\n/g, '<br>')}</td>
                <td style="padding:8px 6px;text-align:center;font-weight:700;">&times;${r.dataset.qty || '1'}</td>
                <td style="padding:8px 8px;text-transform:capitalize;">${r.dataset.status || 'Allocated'}</td>
                <td style="padding:8px 8px;border-left:1px dashed #cbd5e1;font-size:11px;color:#64748b;">${r.dataset.tracking || '________________'}</td>
            </tr>
        `;
    });

    html += `
            </tbody>
        </table>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;padding-top:12px;border-top:1px solid #cbd5e1;font-size:12px;color:#64748b;">
            <div>Total Packages / Subscribers: <strong>${rows.length}</strong></div>
            <div>Dispatched By: ___________________________</div>
            <div>Courier Signature: ___________________________</div>
        </div>
    `;

    document.getElementById('am-manifest-items-container').innerHTML = html;
    document.getElementById('am-dist-print-manifest').innerHTML = document.getElementById('am-dist-print-content').innerHTML;
    document.getElementById('am-dist-manifest-modal').style.display = 'flex';
}
</script>
