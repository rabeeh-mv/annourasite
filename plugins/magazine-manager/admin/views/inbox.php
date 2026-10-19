<?php
/**
 * External Article Submissions Inbox — Section 7
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_review_inbox' );

$search_q = sanitize_text_field( $_GET['search'] ?? '' );
$status_f = sanitize_text_field( $_GET['status'] ?? '' );

$submissions = AM_Inbox::get_all( [
    'search' => $search_q,
    'status' => $status_f,
] );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Article Submissions Inbox</h1>
        <p class="am-page-desc">Review unsolicited research papers and articles submitted by public writers. Acceptance never auto-publishes; it converts into a draft for editorial polishing.</p>
    </div>
</div>

<div class="am-table-card">
    <div class="am-table-card__header">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-table-filter">
            <input type="hidden" name="tab" value="inbox">

            <input type="search" name="search" class="am-input" placeholder="Search by author, title, ref…" value="<?php echo esc_attr( $search_q ); ?>" style="width:260px;">

            <select name="status" class="am-select">
                <option value="">All Review Statuses</option>
                <option value="Received" <?php selected( $status_f, 'Received' ); ?>>Received (New)</option>
                <option value="Under Review" <?php selected( $status_f, 'Under Review' ); ?>>Under Review</option>
                <option value="Revision Requested" <?php selected( $status_f, 'Revision Requested' ); ?>>Revision Requested</option>
                <option value="Accepted" <?php selected( $status_f, 'Accepted' ); ?>>Accepted</option>
                <option value="Rejected" <?php selected( $status_f, 'Rejected' ); ?>>Rejected</option>
            </select>

            <button type="submit" class="am-btn am-btn--outline am-btn--sm">Filter</button>
            <?php if ( $search_q || $status_f ) : ?>
                <a href="<?php echo esc_url( add_query_arg( 'tab', 'inbox', $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>Author</th>
                    <th>Article Title &amp; Summary</th>
                    <th>Document</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $submissions ) ) : ?>
                    <?php foreach ( $submissions as $sub ) :
                        $status_cls = 'neutral';
                        if ( $sub->status === 'Accepted' ) $status_cls = 'success';
                        elseif ( in_array( $sub->status, [ 'Received', 'Under Review' ], true ) ) $status_cls = 'warning';
                        elseif ( $sub->status === 'Rejected' ) $status_cls = 'danger';
                    ?>
                    <tr>
                        <td><code><?php echo esc_html( $sub->submission_reference ); ?></code></td>
                        <td>
                            <strong><?php echo esc_html( $sub->author_name ); ?></strong><br>
                            <span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $sub->author_email ); ?></span>
                            <?php if ( $sub->author_phone ) : ?>
                                <br><span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $sub->author_phone ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong style="font-size:14px;"><?php echo esc_html( $sub->article_title ); ?></strong>
                            <p style="font-size:12px;color:var(--am-text-muted);margin-top:4px;">
                                <?php echo esc_html( wp_trim_words( $sub->summary, 20 ) ); ?>
                            </p>
                        </td>
                        <td>
                            <?php if ( ! empty( $sub->protected_file_path ) && file_exists( $sub->protected_file_path ) ) : ?>
                                <span class="am-status-badge am-status-badge--neutral">
                                    📎 <?php echo esc_html( $sub->original_file_name ?: 'Document' ); ?>
                                </span>
                            <?php else : ?>
                                <span style="font-size:11px;color:var(--am-text-muted);">No file</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( date( 'M j, Y', strtotime( $sub->submitted_at ) ) ); ?></td>
                        <td>
                            <span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>">
                                <?php echo esc_html( $sub->status ); ?>
                            </span>
                            <?php if ( $sub->converted_post_id ) : ?>
                                <br><span style="font-size:10px;color:var(--am-success);">Draft Created</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <?php if ( ! $sub->converted_post_id ) : ?>
                                    <button type="button" class="am-btn am-btn--outline am-btn--sm"
                                            data-open-modal="review-decision-modal"
                                            data-submission-id="<?php echo esc_attr( $sub->id ); ?>">
                                        Review
                                    </button>
                                <?php else : ?>
                                    <a href="<?php echo esc_url( get_edit_post_link( $sub->converted_post_id ) ); ?>" class="am-btn am-btn--outline am-btn--sm" target="_blank">
                                        Edit Draft
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No article submissions found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Review Decision & Draft Conversion -->
<div class="am-modal" id="review-decision-modal" role="dialog" aria-modal="true" aria-labelledby="rev-modal-title">
    <div class="am-modal__dialog">
        <form method="post" action="">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="inbox_decision">
            <input type="hidden" name="submission_id" value="">

            <div class="am-modal__header">
                <h3 id="rev-modal-title" style="font-size:16px;font-weight:700;">Record Editorial Decision</h3>
                <button type="button" data-close-modal style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div class="am-form-group">
                    <label>Decision Status *</label>
                    <select name="decision" required>
                        <option value="Under Review">Under Review</option>
                        <option value="Revision Requested">Revision Requested</option>
                        <option value="Accepted">Accepted</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>
                <div class="am-form-group">
                    <label class="am-checkbox-label" style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:0;">
                        <input type="checkbox" name="convert_to_draft" value="1" checked>
                        Automatically create a WordPress Article Draft if Accepted
                    </label>
                    <span style="display:block;font-size:11px;color:var(--am-text-muted);margin-top:4px;">
                        The article will be saved as an unlisted draft for editor polishing. It will never be published directly.
                    </span>
                </div>
                <div class="am-form-group">
                    <label>Internal Editorial Notes</label>
                    <textarea name="notes" rows="3" placeholder="Notes for the editorial team..."></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Save Decision</button>
            </div>
        </form>
    </div>
</div>
