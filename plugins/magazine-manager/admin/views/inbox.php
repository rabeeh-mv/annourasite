<?php
/**
 * Private article submission inbox.
 * @package MagazineManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;
AM_Roles::check( 'am_review_inbox' );
$inbox_url = add_query_arg( 'tab', 'inbox', $base_url );
if ( '3' !== get_option( 'am_inbox_schema_version' ) ) {
    echo '<div class="am-alert-banner am-alert-banner--danger">The inbox database upgrade is incomplete. Please contact the site administrator.</div>';
    return;
}
$statuses = AM_Inbox::statuses();
$groups = AM_Inbox::groups();
$submission_id = absint( $_GET['submission'] ?? 0 );
$sub = $submission_id ? AM_Inbox::get( $submission_id ) : null;
if ( $submission_id && ! $sub ) {
    echo '<p>Submission not found.</p><a href="' . esc_url( $inbox_url ) . '">Back to inbox</a>';
    return;
}
?>
<?php if ( $sub ) : ?>
    <div class="am-page-header">
        <div>
            <a class="am-inbox-back" href="<?php echo esc_url( $inbox_url ); ?>">← Article inbox</a>
            <h1 class="am-page-title" dir="auto"><?php echo esc_html( $sub->article_title ); ?></h1>
            <p class="am-page-desc"><?php echo esc_html( $sub->submission_reference . ' · ' . AM_Inbox::display_status( $sub->status ) ); ?></p>
        </div>
    </div>
    <div class="am-inbox-workspace">
        <div class="am-inbox-primary">
            <section class="am-card">
                <div class="am-card__header"><h2 class="am-card__title">Article</h2></div>
                <div class="am-card__body">
                    <p class="am-inbox-hint"><?php echo esc_html( ( $sub->category_id ? get_cat_name( $sub->category_id ) : 'Uncategorized' ) . ' · ' . $sub->submitted_at ); ?></p>
                    <?php if ( ! empty( $sub->summary ) ) : ?>
                        <h3>Summary / Abstract</h3>
                        <p class="am-inbox-original" dir="auto"><?php echo esc_html( $sub->summary ); ?></p>
                    <?php endif; ?>
                    <?php if ( ! empty( $sub->article_text ) ) : ?>
                        <h3>Article Content</h3>
                        <div class="am-inbox-original" dir="auto"><?php echo esc_html( AM_Inbox::manuscript_text( (object) [ 'article_text' => $sub->article_text ] ) ); ?></div>
                    <?php endif; ?>
                    <?php
                    $attachments = [
                        [ $sub->protected_file_path, $sub->original_file_name, 1 ],
                        [ $sub->protected_file_path_2, $sub->original_file_name_2, 2 ],
                    ];
                    foreach ( $attachments as [ $path, $name, $number ] ) :
                        if ( ! $path ) continue;
                        $url = wp_nonce_url( add_query_arg( [ 'action' => 'download_submission_file', 'id' => $sub->id, 'file' => $number ], $base_url ), 'am_download_sub_file' );
                    ?>
                        <p><a class="am-btn am-btn--outline am-btn--sm" href="<?php echo esc_url( $url ); ?>">↓ <?php echo esc_html( $name ?: 'Document ' . $number ); ?></a></p>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
        <div class="am-inbox-sidebar">
            <section class="am-card">
                <div class="am-card__header"><h2 class="am-card__title">Contributor</h2></div>
                <div class="am-card__body am-inbox-contributor">
                    <strong><?php echo esc_html( $sub->author_name ); ?></strong>
                    <?php if ( $sub->author_phone ) : ?><span><?php echo esc_html( $sub->author_phone ); ?></span><?php endif; ?>
                    <?php if ( $sub->author_email ) : ?><span><?php echo esc_html( $sub->author_email ); ?></span><?php endif; ?>
                    <?php if ( $sub->academic_affiliation ) : ?><span><?php echo esc_html( $sub->academic_affiliation ); ?></span><?php endif; ?>
                </div>
            </section>
            <section class="am-card">
                <div class="am-card__header"><h2 class="am-card__title">Manage submission</h2></div>
                <form class="am-card__body" method="post" action="<?php echo esc_url( $inbox_url ); ?>">
                    <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                    <input type="hidden" name="am_admin_action" value="inbox_save">
                    <input type="hidden" name="submission_id" value="<?php echo esc_attr( $sub->id ); ?>">
                    <div class="am-form-group">
                        <label for="am-inbox-status">Status</label>
                        <select id="am-inbox-status" name="status">
                            <?php foreach ( $statuses as $status ) : ?>
                                <option value="<?php echo esc_attr( $status ); ?>" <?php selected( AM_Inbox::display_status( $sub->status ), $status ); ?>><?php echo esc_html( $status ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="am-form-group">
                        <label for="am-inbox-group">Group</label>
                        <select id="am-inbox-group" name="inbox_group_id">
                            <option value="0">Ungrouped</option>
                            <?php foreach ( $groups as $group ) : ?>
                                <option value="<?php echo esc_attr( $group->id ); ?>" <?php selected( (int) $sub->inbox_group_id, (int) $group->id ); ?>><?php echo esc_html( $group->name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="am-btn am-btn--primary am-inbox-save" type="submit">Save</button>
                </form>
            </section>
        </div>
    </div>
    <?php return; ?>
<?php endif; ?>
<?php
$search_q = sanitize_text_field( wp_unslash( $_GET['search'] ?? '' ) );
$status_f = sanitize_text_field( wp_unslash( $_GET['status'] ?? '' ) );
$group_f = isset( $_GET['group'] ) && '' !== $_GET['group'] ? (string) absint( $_GET['group'] ) : '';
$submissions = AM_Inbox::get_all( [ 'search' => $search_q, 'status' => $status_f, 'group' => $group_f ] );
?>
<div class="am-page-header">
    <div><h1 class="am-page-title">Article Inbox</h1><p class="am-page-desc">Manage submitted articles.</p></div>
</div>
<div class="am-card" style="margin-bottom:18px">
    <div class="am-card__header"><h2 class="am-card__title">Groups</h2></div>
    <div class="am-card__body">
        <form method="post" action="<?php echo esc_url( $inbox_url ); ?>" class="am-table-filter">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="inbox_group_save">
            <input type="text" name="group_name" placeholder="New group name" aria-label="New group name" maxlength="150" required class="am-input">
            <button class="am-btn am-btn--primary am-btn--sm" type="submit">Create group</button>
        </form>
        <?php if ( $groups ) : ?>
            <details style="margin-top:12px"><summary>Manage groups</summary>
                <?php foreach ( $groups as $group ) : ?>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:10px">
                        <form method="post" action="<?php echo esc_url( $inbox_url ); ?>" class="am-table-filter">
                            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                            <input type="hidden" name="am_admin_action" value="inbox_group_save">
                            <input type="hidden" name="group_id" value="<?php echo esc_attr( $group->id ); ?>">
                            <input name="group_name" type="text" class="am-input" aria-label="Group name" maxlength="150" required value="<?php echo esc_attr( $group->name ); ?>">
                            <button class="am-btn am-btn--outline am-btn--sm" type="submit">Rename</button>
                        </form>
                        <form method="post" action="<?php echo esc_url( $inbox_url ); ?>" onsubmit="return confirm('Delete this group? Articles will stay in the inbox.');">
                            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                            <input type="hidden" name="am_admin_action" value="inbox_group_delete">
                            <input type="hidden" name="group_id" value="<?php echo esc_attr( $group->id ); ?>">
                            <button class="am-btn am-btn--outline am-btn--sm" type="submit">Delete group</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </details>
        <?php endif; ?>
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
            <select name="group" class="am-select" aria-label="Filter by group">
                <option value="">All groups</option><option value="0" <?php selected( $group_f, '0' ); ?>>Ungrouped</option>
                <?php foreach ( $groups as $group ) : ?>
                    <option value="<?php echo esc_attr( $group->id ); ?>" <?php selected( $group_f, (string) $group->id ); ?>><?php echo esc_html( $group->name ); ?></option>
                <?php endforeach; ?>
            </select>
            <button class="am-btn am-btn--outline am-btn--sm" type="submit">Filter</button>
            <a class="am-btn am-btn--outline am-btn--sm" href="<?php echo esc_url( $inbox_url ); ?>">Clear</a>
        </form>
    </div>
    <form action="<?php echo esc_url( $inbox_url ); ?>" method="post">
        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
        <input type="hidden" name="am_admin_action" value="inbox_move">
        <div class="am-table-card__header am-table-filter">
            <select name="inbox_group_id" class="am-select" aria-label="Move selected to">
                <option value="0">Ungrouped</option>
                <?php foreach ( $groups as $group ) : ?><option value="<?php echo esc_attr( $group->id ); ?>"><?php echo esc_html( $group->name ); ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="am-btn am-btn--outline am-btn--sm">Move selected</button>
        </div>
        <div class="am-table-responsive">
            <table class="am-data-table">
                <thead><tr><th><input type="checkbox" aria-label="Select all submissions" onchange="this.closest('table').querySelectorAll('tbody input[type=checkbox]').forEach(c => c.checked = this.checked)"></th><th>Article / contributor</th><th>Submitted</th><th>Status</th><th>Group</th><th>Action</th></tr></thead>
                <tbody>
                <?php if ( $submissions ) : foreach ( $submissions as $item ) :
                    $status = AM_Inbox::display_status( $item->status );
                    $status_cls = 'Approved' === $status ? 'success' : ( 'Submitted' === $status ? 'warning' : 'neutral' );
                ?>
                    <tr>
                        <td><input type="checkbox" name="submission_ids[]" value="<?php echo esc_attr( $item->id ); ?>" aria-label="Select <?php echo esc_attr( $item->article_title ); ?>"></td>
                        <td><strong dir="auto"><?php echo esc_html( $item->article_title ); ?></strong><p class="am-inbox-hint"><?php echo esc_html( $item->author_name . ' · ' . $item->submission_reference ); ?></p></td>
                        <td><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $item->submitted_at ) ) ); ?></td>
                        <td><span class="am-status-badge am-status-badge--<?php echo esc_attr( $status_cls ); ?>"><?php echo esc_html( $status ); ?></span></td>
                        <td><?php echo esc_html( $item->group_name ?: 'Ungrouped' ); ?></td>
                        <td><a class="am-btn am-btn--outline am-btn--sm" href="<?php echo esc_url( add_query_arg( 'submission', $item->id, $inbox_url ) ); ?>">Open</a></td>
                    </tr>
                <?php endforeach; else : ?>
                    <tr><td colspan="6" style="text-align:center;padding:32px">No matching article submissions.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>
