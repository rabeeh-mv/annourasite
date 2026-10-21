<?php
/**
 * Content Management (Articles) — Section 6
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_manage_content' );

$search_q = sanitize_text_field( $_GET['search'] ?? '' );
$status_f = sanitize_text_field( $_GET['status'] ?? '' );
$cat_f    = absint( $_GET['cat'] ?? 0 );

$args = [
    'post_type'      => 'post',
    'posts_per_page' => 40,
    'post_status'    => $status_f ? [ $status_f ] : [ 'publish', 'draft', 'future' ],
];

if ( $search_q ) {
    $args['s'] = $search_q;
}
if ( $cat_f ) {
    $args['cat'] = $cat_f;
}

$articles   = get_posts( $args );
$categories = get_categories( [ 'hide_empty' => false ] );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Editorial Content &amp; Articles</h1>
        <p class="am-page-desc">Overview of published, draft, and scheduled Arabic magazine articles.</p>
    </div>
    <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="am-btn am-btn--primary" target="_blank">
        + Write New Article
    </a>
</div>

<div class="am-table-card">
    <div class="am-table-card__header">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-table-filter">
            <input type="hidden" name="tab" value="content">

            <input type="search" name="search" class="am-input" placeholder="Search articles by title…" value="<?php echo esc_attr( $search_q ); ?>" style="width:240px;">

            <select name="cat" class="am-select">
                <option value="">All Categories</option>
                <?php foreach ( $categories as $cat ) : ?>
                    <option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( $cat_f, $cat->term_id ); ?>>
                        <?php echo esc_html( $cat->name ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="am-select">
                <option value="">All Statuses</option>
                <option value="publish" <?php selected( $status_f, 'publish' ); ?>>Published</option>
                <option value="draft" <?php selected( $status_f, 'draft' ); ?>>Draft</option>
                <option value="future" <?php selected( $status_f, 'future' ); ?>>Scheduled</option>
            </select>

            <button type="submit" class="am-btn am-btn--outline am-btn--sm">Filter</button>
            <?php if ( $search_q || $status_f || $cat_f ) : ?>
                <a href="<?php echo esc_url( add_query_arg( 'tab', 'content', $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th>Article Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Magazine Issue</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $articles ) ) : ?>
                    <?php foreach ( $articles as $art ) :
                        $author_name = get_the_author_meta( 'display_name', $art->post_author );
                        $cats = get_the_category( $art->ID );
                        $edit_url = get_edit_post_link( $art->ID );
                        $view_url = get_permalink( $art->ID );
                        $issue_id = (int) get_post_meta( $art->ID, '_am_magazine_issue_id', true );
                        $issue_page = get_post_meta( $art->ID, '_am_article_issue_page', true );
                        $connected_issue = $issue_id && class_exists('AM_Issues') ? AM_Issues::get( $issue_id ) : null;

                        $status_cls = 'neutral';
                        if ( $art->post_status === 'publish' ) $status_cls = 'success';
                        elseif ( $art->post_status === 'draft' ) $status_cls = 'neutral';
                        elseif ( $art->post_status === 'future' ) $status_cls = 'warning';
                    ?>
                    <tr>
                        <td>
                            <strong style="font-size:14px;"><?php echo esc_html( $art->post_title ); ?></strong>
                        </td>
                        <td><?php echo esc_html( $author_name ); ?></td>
                        <td>
                            <?php if ( ! empty( $cats ) ) : ?>
                                <span class="am-status-badge am-status-badge--neutral"><?php echo esc_html( $cats[0]->name ); ?></span>
                            <?php else : ?>
                                <span style="color:var(--am-text-muted);">Uncategorized</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ( $connected_issue ) : ?>
                                <span class="am-status-badge am-status-badge--success" style="font-size:11px;">
                                    📖 Issue #<?php echo esc_html( $connected_issue->issue_number ); ?>
                                    <?php if ( $issue_page ) echo ' (p. ' . esc_html( $issue_page ) . ')'; ?>
                                </span>
                            <?php else : ?>
                                <span style="color:var(--am-text-muted);font-size:12px;">— Standalone</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( get_the_date( 'M j, Y', $art->ID ) ); ?></td>
                        <td><span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>"><?php echo esc_html( ucfirst( $art->post_status ) ); ?></span></td>
                        <td>
                            <div style="display:flex;gap:4px;">
                                <a href="<?php echo esc_url( $edit_url ); ?>" class="am-btn am-btn--outline am-btn--sm" target="_blank">Edit</a>
                                <a href="<?php echo esc_url( $view_url ); ?>" class="am-btn am-btn--outline am-btn--sm" target="_blank">View</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No articles match your filter.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
