<?php
/**
 * Internal manuscript inbox and editorial workspace.
 *
 * @package MagazineManager
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_review_inbox' );
$inbox_url = add_query_arg( 'tab', 'inbox', $base_url );

if ( '2' !== get_option( 'am_inbox_schema_version' ) ) {
    echo '<div class="am-alert-banner am-alert-banner--danger">The manuscript database upgrade is incomplete. Please contact the site administrator.</div>';
    return;
}

$statuses = AM_Inbox::statuses();
$issues = AM_Issues::get_all() ?: [];
$submission_id = absint( $_GET['submission'] ?? 0 );
$sub = $submission_id ? AM_Inbox::get( $submission_id ) : null;
?>

<?php if ( $submission_id && ! $sub ) : ?>
    <div class="am-alert-banner am-alert-banner--danger">Submission not found.</div>
    <a class="am-btn am-btn--outline" href="<?php echo esc_url( $inbox_url ); ?>">Back to inbox</a>
    <?php return; ?>
<?php endif; ?>

<?php if ( $sub ) :
    $reviewers = get_users( [
        'role__in' => [ 'administrator', 'magazine_manager', 'magazine_editor', 'article_reviewer' ],
        'orderby'  => 'display_name',
        'fields'   => [ 'ID', 'display_name' ],
    ] );
    $reviewers_by_id = [];
    foreach ( $reviewers as $reviewer ) {
        if ( user_can( $reviewer->ID, 'am_review_inbox' ) || user_can( $reviewer->ID, 'administrator' ) ) {
            $reviewers_by_id[ $reviewer->ID ] = $reviewer->display_name;
        }
    }
    // Include a previously assigned reviewer or the current user if authorized
    // through individually granted capabilities rather than a standard role.
    foreach ( array_filter( [ (int) $sub->reviewer_user_id, get_current_user_id() ] ) as $uid ) {
        if ( ! isset( $reviewers_by_id[ $uid ] ) && ( user_can( $uid, 'am_review_inbox' ) || user_can( $uid, 'administrator' ) ) ) {
            $user = get_userdata( $uid );
            if ( $user ) {
                $reviewers_by_id[ $uid ] = $user->display_name;
            }
        }
    }
    $export_url = wp_nonce_url( add_query_arg( [ 'action' => 'export_manuscript', 'id' => $sub->id ], $base_url ), 'am_export_manuscript_' . $sub->id );
    $category = $sub->category_id ? get_cat_name( $sub->category_id ) : '';
?>
    <div class="am-page-header">
        <div>
            <a class="am-inbox-back" href="<?php echo esc_url( $inbox_url ); ?>">← Article inbox</a>
            <h1 class="am-page-title"><?php echo esc_html( AM_Inbox::manuscript_title( $sub ) ); ?></h1>
            <p class="am-page-desc"><?php echo esc_html( $sub->submission_reference . ' · ' . $sub->status ); ?> · Private magazine manuscript</p>
        </div>
        <a class="am-btn am-btn--outline" href="<?php echo esc_url( $export_url ); ?>">Download saved manuscript (.txt)</a>
    </div>

    <form method="post" action="<?php echo esc_url( add_query_arg( 'submission', $sub->id, $inbox_url ) ); ?>" class="am-inbox-workspace">
        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
        <input type="hidden" name="am_admin_action" value="inbox_save">
        <input type="hidden" name="submission_id" value="<?php echo esc_attr( $sub->id ); ?>">

        <div class="am-inbox-primary">
            <section class="am-card">
                <div class="am-card__header"><h2 class="am-card__title">Working manuscript</h2></div>
                <div class="am-card__body">
                    <p class="am-inbox-hint">Edit the magazine copy here. The author's original text and documents are preserved; saving never creates a website article.</p>
                    <div class="am-form-group">
                        <label for="am-manuscript-title">Working title</label>
                        <input id="am-manuscript-title" name="edited_article_title" type="text" maxlength="255" required value="<?php echo esc_attr( AM_Inbox::manuscript_title( $sub ) ); ?>">
                    </div>
                    <div class="am-form-group">
                        <label for="am-manuscript-text">Article text</label>
                        <textarea id="am-manuscript-text" name="edited_article_text" class="am-inbox-manuscript" dir="auto" rows="18" placeholder="Paste or edit the manuscript for magazine production…"><?php echo esc_textarea( AM_Inbox::manuscript_text( $sub ) ); ?></textarea>
                        <?php if ( ! empty( $sub->edited_at ) ) : ?>
                            <p class="am-inbox-hint">Last edited: <?php echo esc_html( $sub->edited_at ); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="am-card">
                <div class="am-card__header"><h2 class="am-card__title">Original submission</h2></div>
                <div class="am-card__body">
                    <h3 class="am-inbox-original-title" dir="auto"><?php echo esc_html( $sub->article_title ); ?></h3>
                    <p class="am-inbox-hint"><?php echo esc_html( $category ?: 'Uncategorized' ); ?> · <?php echo esc_html( $sub->submitted_at ); ?></p>
                    <h4>Abstract / summary</h4>
                    <p class="am-inbox-original" dir="auto"><?php echo esc_html( $sub->summary ); ?></p>
                    <?php if ( ! empty( $sub->article_text ) ) : ?>
                        <details class="am-inbox-original-details">
                            <summary>Read original submitted text</summary>
                            <div class="am-inbox-original" dir="auto"><?php echo esc_html( AM_Inbox::manuscript_text( (object) [ 'article_text' => $sub->article_text ] ) ); ?></div>
                        </details>
                    <?php endif; ?>
                    <h4>Submitted documents</h4>
                    <?php
                    $attachments = [
                        [ $sub->protected_file_path, $sub->original_file_name, 1 ],
                        [ $sub->protected_file_path_2, $sub->original_file_name_2, 2 ],
                    ];
                    $has_attachment = false;
                    foreach ( $attachments as [ $path, $name, $number ] ) :
                        if ( ! $path ) continue;
                        $has_attachment = true;
                        $url = wp_nonce_url( add_query_arg( [ 'action' => 'download_submission_file', 'id' => $sub->id, 'file' => $number ], $base_url ), 'am_download_sub_file' );
                    ?>
                        <p><a class="am-btn am-btn--outline am-btn--sm" href="<?php echo esc_url( $url ); ?>">↓ <?php echo esc_html( $name ?: 'Document ' . $number ); ?></a></p>
                    <?php endforeach; ?>
                    <?php if ( ! $has_attachment ) : ?><p class="am-inbox-hint">No documents attached.</p><?php endif; ?>
                </div>
            </section>
        </div>

        <div class="am-inbox-sidebar">
            <section class="am-card">
                <div class="am-card__header"><h2 class="am-card__title">Editorial workflow</h2></div>
                <div class="am-card__body">
                    <div class="am-form-group">
                        <label for="am-inbox-status">Status</label>
                        <select id="am-inbox-status" name="status" required>
                            <?php foreach ( $statuses as $status ) : ?>
                                <option value="<?php echo esc_attr( $status ); ?>" <?php selected( $sub->status, $status ); ?>><?php echo esc_html( $status ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="am-form-group">
                        <label for="am-inbox-reviewer">Assigned reviewer</label>
                        <select id="am-inbox-reviewer" name="reviewer_user_id">
                            <option value="0">Unassigned</option>
                            <?php foreach ( $reviewers_by_id as $uid => $name ) : ?>
                                <option value="<?php echo esc_attr( $uid ); ?>" <?php selected( (int) $sub->reviewer_user_id, $uid ); ?>><?php echo esc_html( $name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ( $sub->reviewed_at ) : ?><p class="am-inbox-hint">Last review: <?php echo esc_html( $sub->reviewed_at ); ?></p><?php endif; ?>
                    </div>
                    <div class="am-form-group">
                        <label for="am-inbox-issue">Magazine edition</label>
                        <select id="am-inbox-issue" name="magazine_issue_id">
                            <option value="0">Not assigned</option>
                            <?php foreach ( $issues as $issue ) : ?>
                                <option value="<?php echo esc_attr( $issue->id ); ?>" <?php selected( (int) $sub->magazine_issue_id, (int) $issue->id ); ?>><?php echo esc_html( $issue->issue_number . ' — ' . $issue->title ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="am-inbox-hint">Required when marking an article as included. This is an internal production link only.</p>
                        <?php if ( ! empty( $sub->included_at ) ) : ?><p class="am-inbox-hint">Included: <?php echo esc_html( $sub->included_at ); ?></p><?php endif; ?>
                    </div>
                    <div class="am-form-group">
                        <label for="am-inbox-notes">Internal editorial notes</label>
                        <textarea id="am-inbox-notes" name="editorial_notes" rows="5" placeholder="Review feedback or production notes…"><?php echo esc_textarea( $sub->editorial_notes ); ?></textarea>
                    </div>
                    <button type="submit" class="am-btn am-btn--primary am-inbox-save">Save manuscript</button>
                </div>
            </section>

            <section class="am-card">
                <div class="am-card__header"><h2 class="am-card__title">Contributor</h2></div>
                <div class="am-card__body am-inbox-contributor">
                    <strong><?php echo esc_html( $sub->author_name ); ?></strong>
                    <span><?php echo esc_html( $sub->author_email ); ?></span>
                    <?php if ( $sub->author_phone ) : ?><span><?php echo esc_html( $sub->author_phone ); ?></span><?php endif; ?>
                    <?php if ( $sub->academic_affiliation ) : ?><span><?php echo esc_html( $sub->academic_affiliation ); ?></span><?php endif; ?>
                </div>
            </section>
        </div>
    </form>
    <?php return; ?>
<?php endif; ?>

<?php
$search_q = sanitize_text_field( wp_unslash( $_GET['search'] ?? '' ) );
$status_f = sanitize_text_field( wp_unslash( $_GET['status'] ?? '' ) );
$issue_f = absint( $_GET['magazine_issue_id'] ?? 0 );
$submissions = AM_Inbox::get_all( [ 'search' => $search_q, 'status' => $status_f, 'magazine_issue_id' => $issue_f ] );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Article Inbox</h1>
        <p class="am-page-desc">Review and prepare private manuscripts for magazine editions.</p>
    </div>
</div>

<div class="am-table-card">
    <div class="am-table-card__header">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-table-filter">
            <input type="hidden" name="tab" value="inbox">
            <input type="search" name="search" class="am-input" aria-label="Search submissions" placeholder="Author, title or reference…" value="<?php echo esc_attr( $search_q ); ?>">
            <select name="status" class="am-select" aria-label="Filter by status">
                <option value="">All statuses</option>
                <?php foreach ( $statuses as $status ) : ?>
                    <option value="<?php echo esc_attr( $status ); ?>" <?php selected( $status_f, $status ); ?>><?php echo esc_html( $status ); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="magazine_issue_id" class="am-select" aria-label="Filter by magazine edition">
                <option value="0">All editions</option>
                <?php foreach ( $issues as $issue ) : ?>
                    <option value="<?php echo esc_attr( $issue->id ); ?>" <?php selected( $issue_f, (int) $issue->id ); ?>><?php echo esc_html( $issue->issue_number . ' — ' . $issue->title ); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="am-btn am-btn--outline am-btn--sm">Filter</button>
            <?php if ( $search_q || $status_f || $issue_f ) : ?><a href="<?php echo esc_url( $inbox_url ); ?>" class="am-btn am-btn--outline am-btn--sm">Clear</a><?php endif; ?>
        </form>
    </div>
    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead><tr><th>Reference</th><th>Article / contributor</th><th>Received</th><th>Status</th><th>Edition</th><th>Reviewer</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ( ! empty( $submissions ) ) : foreach ( $submissions as $item ) :
                $status_cls = in_array( $item->status, [ 'Ready for Magazine', 'Included in Magazine', 'Accepted' ], true ) ? 'success' : ( $item->status === 'Rejected' ? 'danger' : 'warning' );
            ?>
                <tr>
                    <td><code><?php echo esc_html( $item->submission_reference ); ?></code></td>
                    <td>
                        <strong dir="auto"><?php echo esc_html( AM_Inbox::manuscript_title( $item ) ); ?></strong>
                        <p class="am-inbox-hint"><?php echo esc_html( $item->author_name ); ?><?php if ( $item->academic_affiliation ) echo esc_html( ' · ' . $item->academic_affiliation ); ?></p>
                        <p class="am-inbox-hint" dir="auto"><?php echo esc_html( wp_trim_words( $item->summary, 16 ) ); ?></p>
                    </td>
                    <td><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $item->submitted_at ) ) ); ?></td>
                    <td><span class="am-status-badge am-status-badge--<?php echo esc_attr( $status_cls ); ?>"><?php echo esc_html( $item->status ); ?></span></td>
                    <td><?php echo esc_html( $item->issue_title ? $item->issue_number . ' — ' . $item->issue_title : 'Unassigned' ); ?></td>
                    <td><?php echo esc_html( $item->reviewer_name ?: 'Unassigned' ); ?></td>
                    <td><a class="am-btn am-btn--outline am-btn--sm" href="<?php echo esc_url( add_query_arg( 'submission', $item->id, $inbox_url ) ); ?>">Open manuscript</a></td>
                </tr>
            <?php endforeach; else : ?>
                <tr><td colspan="7" style="text-align:center;padding:32px;">No matching article submissions.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
