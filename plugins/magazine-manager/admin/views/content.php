<?php
/**
 * Public Articles — simplified magazine publishing.
 * Private contributor submissions use the separate Article Inbox.
 *
 * @package MagazineManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;
AM_Roles::check( 'am_manage_content' );
$url = add_query_arg( 'tab', 'content', $base_url );
$types = AM_Public_Articles::types();
$categories = get_categories( [ 'hide_empty' => false ] );
$issues = AM_Issues::get_all() ?: [];
$error = $GLOBALS['am_public_article_error'] ?? '';
$input = $error ? wp_unslash( $_POST ) : [];
$editing = $error || isset( $_GET['article'] );
$id = $error ? absint( $input['article_id'] ?? 0 ) : absint( $_GET['article'] ?? 0 );
$post_record = $id ? AM_Public_Articles::get( $id ) : null;

if ( $editing ) :
    if ( $id && ! $post_record ) :
        echo '<div class="am-alert-banner am-alert-banner--danger">Public article not found.</div>';
        ?>
        <a href="<?php echo esc_url( $url ); ?>" class="am-btn am-btn--outline">Back to articles</a>
        <?php return;
    endif;
    $title = $error ? sanitize_text_field( $input['title'] ?? '' ) : ( $post_record->post_title ?? '' );
    $writer = $error ? sanitize_text_field( $input['writer_name'] ?? '' ) : ( $post_record ? AM_Public_Articles::writer( $post_record ) : '' );
    $type = $error ? sanitize_key( $input['content_type'] ?? '' ) : ( $id ? get_post_meta( $id, '_am_content_type', true ) : '' );
    $content = $error ? wp_kses_post( $input['content'] ?? '' ) : ( $post_record->post_content ?? '' );
    $issue_id = $error ? absint( $input['magazine_issue_id'] ?? 0 ) : ( $id ? (int) get_post_meta( $id, '_am_magazine_issue_id', true ) : 0 );
    $post_categories = $id ? wp_get_post_categories( $id ) : [];
    $category_id = $error ? absint( $input['article_category'] ?? 0 ) : ( $post_categories[0] ?? 0 );
    $status = $post_record->post_status ?? 'draft';
    $image_url = $id ? get_the_post_thumbnail_url( $id, 'medium_large' ) : '';
?>
<div class="am-page-header">
    <div>
        <a class="am-inbox-back" href="<?php echo esc_url( $url ); ?>">← Public Articles</a>
        <h1 class="am-page-title"><?php echo $id ? 'Edit Article' : 'New Article'; ?></h1>
        <p class="am-page-desc">Create magazine articles for the public website.</p>
    </div>
    <?php if ( 'publish' === $status ) : ?>
        <a class="am-btn am-btn--outline" href="<?php echo esc_url( get_permalink( $id ) ); ?>" target="_blank" rel="noopener">View live article ↗</a>
    <?php endif; ?>
</div>
<?php if ( $error ) : ?><div class="am-alert-banner am-alert-banner--danger" role="alert"><?php echo esc_html( $error ); ?></div><?php endif; ?>

<form method="post" action="<?php echo esc_url( add_query_arg( 'article', $id, $url ) ); ?>" enctype="multipart/form-data" id="am-public-article-form" class="am-public-article-form">
    <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
    <input type="hidden" name="am_admin_action" value="save_public_article">
    <input type="hidden" name="article_id" value="<?php echo esc_attr( $id ); ?>">
    <div class="am-article-editor-main">
        <section class="am-card">
            <div class="am-card__header"><h2 class="am-card__title">Article content</h2></div>
            <div class="am-card__body">
                <div class="am-form-group">
                    <label for="article-title">Title</label>
                    <input type="text" id="article-title" dir="auto" name="title" required value="<?php echo esc_attr( $title ); ?>" placeholder="عنوان المقال">
                </div>
                <div class="am-form-group">
                    <label for="article-writer">Writer name</label>
                    <input type="text" id="article-writer" dir="auto" name="writer_name" value="<?php echo esc_attr( $writer ); ?>" placeholder="اسم الكاتب">
                </div>
                <div class="am-form-group">
                    <label for="article-content">Content</label>
                    <div id="am-article-rich-editor" hidden>
                        <div class="am-format-toolbar" role="group" aria-label="Article formatting">
                            <button type="button" data-format="formatBlock" data-value="p" title="Paragraph">Paragraph</button>
                            <button type="button" data-format="formatBlock" data-value="h2" title="Heading">H2</button>
                            <button type="button" data-format="formatBlock" data-value="h3" title="Subheading">H3</button>
                            <button type="button" data-format="bold" title="Bold" aria-label="Bold"><strong>B</strong></button>
                            <button type="button" data-format="italic" title="Italic" aria-label="Italic"><em>I</em></button>
                            <button type="button" data-format="insertUnorderedList" title="Bulleted list">• List</button>
                            <button type="button" data-format="insertOrderedList" title="Numbered list">1. List</button>
                            <button type="button" data-format="formatBlock" data-value="blockquote" title="Quote">Quote</button>
                            <button type="button" data-format="createLink" title="Add link">Link</button>
                            <button type="button" data-format="insertLineBreak" title="Poetry line break">Line break</button>
                            <button type="button" data-format="undo" title="Undo">↶</button>
                            <button type="button" data-format="redo" title="Redo">↷</button>
                        </div>
                        <div id="am-article-visual" class="am-article-visual" contenteditable="true" role="textbox" aria-label="Article content" aria-multiline="true" dir="rtl" lang="ar"><?php echo wp_kses_post( wpautop( $content ) ); ?></div>
                        <div class="am-editor-bottom"><span>Enter: paragraph · Shift+Enter: line break</span></div>
                    </div>
                    <textarea name="content" id="article-content" rows="18" dir="auto" placeholder="اكتب محتوى المقال هنا"><?php echo esc_textarea( $content ); ?></textarea>
                </div>
            </div>
        </section>
    </div>
    <aside class="am-article-editor-sidebar">
        <section class="am-card">
            <div class="am-card__header"><h2 class="am-card__title">Cover image</h2></div>
            <div class="am-card__body">
                <div id="am-article-image-preview" class="am-article-image-preview">
                    <?php if ( $image_url ) : ?><img src="<?php echo esc_url( $image_url ); ?>" alt="Current cover"><?php else : ?><span>No image selected</span><?php endif; ?>
                </div>
                <div class="am-form-group">
                    <label for="article-image">Upload image</label>
                    <input id="article-image" name="article_image" type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif">
                </div>
                <?php if ( $image_url ) : ?><label class="am-article-remove-image"><input type="checkbox" name="remove_image" value="1"> Remove current image</label><?php endif; ?>
            </div>
        </section>
        <section class="am-card">
            <div class="am-card__header"><h2 class="am-card__title">Article details</h2></div>
            <div class="am-card__body">
                <div class="am-form-group">
                    <label for="article-type">Content type</label>
                    <select id="article-type" name="content_type">
                        <option value="">Select type</option>
                        <?php foreach ( $types as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="am-form-group">
                    <label for="article-category">Article category</label>
                    <select id="article-category" name="article_category">
                        <option value="0">Select category</option>
                        <?php foreach ( $categories as $category ) : ?>
                        <option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( (int) $category_id, (int) $category->term_id ); ?>><?php echo esc_html( $category->name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <details class="am-add-category"><summary>Add a category</summary><label for="new-category">New category name</label><input type="text" id="new-category" name="new_category" dir="auto" value="<?php echo esc_attr( $error ? sanitize_text_field( $input['new_category'] ?? '' ) : '' ); ?>" placeholder="مثال: تاريخ"></details>
                </div>
                <div class="am-form-group">
                    <label for="article-magazine">Connect magazine (optional)</label>
                    <select id="article-magazine" name="magazine_issue_id">
                        <option value="0">Standalone article</option>
                        <?php foreach ( $issues as $issue ) : ?>
                        <option value="<?php echo esc_attr( $issue->id ); ?>" <?php selected( $issue_id, (int) $issue->id ); ?>><?php echo esc_html( $issue->issue_number . ' — ' . $issue->title ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>
        <section class="am-card">
            <div class="am-card__header"><h2 class="am-card__title">Publishing</h2></div>
            <div class="am-card__body am-publish-actions">
                <span class="am-status-badge am-status-badge--<?php echo 'publish' === $status ? 'success' : 'neutral'; ?>"><?php echo esc_html( 'publish' === $status ? 'Published' : ucfirst( $status ) ); ?></span>
                <button type="submit" name="save_as" value="publish" class="am-btn am-btn--primary"><?php echo 'publish' === $status ? 'Update article' : 'Publish article'; ?></button>
                <?php if ( 'future' === $status || 'private' === $status ) : ?><button type="submit" name="save_as" value="keep" class="am-btn am-btn--outline">Save without changing status</button><?php endif; ?>
                <button type="submit" name="save_as" value="draft" class="am-btn am-btn--outline"><?php echo 'publish' === $status ? 'Move to draft' : 'Save draft'; ?></button>
                <a href="<?php echo esc_url( $url ); ?>" class="am-btn am-btn--ghost">Cancel</a>
            </div>
        </section>
    </aside>
</form>
<?php return; endif;

$search = sanitize_text_field( wp_unslash( $_GET['search'] ?? '' ) );
$filter_status = sanitize_key( $_GET['status'] ?? '' );
$filter_cat = absint( $_GET['cat'] ?? 0 );
$filter_type = sanitize_key( $_GET['content_type'] ?? '' );
$page = max( 1, absint( $_GET['article_page'] ?? 1 ) );
$meta = [ [ 'key' => '_am_submission_ref', 'compare' => 'NOT EXISTS' ] ];
if ( isset( $types[$filter_type] ) ) $meta[] = [ 'key' => '_am_content_type', 'value' => $filter_type ];
$args = [
    'post_type' => 'post',
    'post_status' => in_array( $filter_status, [ 'publish', 'draft', 'future', 'pending', 'private' ], true ) ? $filter_status : [ 'publish', 'draft', 'future', 'pending', 'private' ],
    'posts_per_page' => 20, 'paged' => $page, 'meta_query' => $meta,
];
if ( $search ) $args['s'] = $search;
if ( $filter_cat ) $args['cat'] = $filter_cat;
$query = new WP_Query( $args );
?>
<div class="am-page-header">
    <div><h1 class="am-page-title">Public Articles</h1><p class="am-page-desc">Manage and publish content on the magazine website.</p></div>
    <a href="<?php echo esc_url( add_query_arg( 'article', 0, $url ) ); ?>" class="am-btn am-btn--primary">+ New article</a>
</div>
<div class="am-table-card">
    <div class="am-table-card__header">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-table-filter">
            <input type="hidden" name="tab" value="content">
            <input type="search" name="search" class="am-input" aria-label="Search articles" placeholder="Search title or content" value="<?php echo esc_attr( $search ); ?>">
            <select class="am-select" name="content_type" aria-label="Filter content type"><option value="">All types</option><?php foreach ( $types as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filter_type, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
            <select class="am-select" name="cat" aria-label="Filter category"><option value="0">All categories</option><?php foreach ( $categories as $category ) : ?><option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( $filter_cat, (int) $category->term_id ); ?>><?php echo esc_html( $category->name ); ?></option><?php endforeach; ?></select>
            <select class="am-select" name="status" aria-label="Filter status"><option value="">All statuses</option><?php foreach ( [ 'publish' => 'Published', 'draft' => 'Draft', 'future' => 'Scheduled', 'pending' => 'Pending', 'private' => 'Private' ] as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filter_status, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
            <button class="am-btn am-btn--outline am-btn--sm" type="submit">Filter</button>
            <a href="<?php echo esc_url( $url ); ?>" class="am-btn am-btn--ghost am-btn--sm">Clear</a>
        </form>
    </div>
    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead><tr><th>Article / writer</th><th>Content type</th><th>Category</th><th>Magazine</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ( $query->posts as $article ) :
                $id = $article->ID;
                $type = get_post_meta( $id, '_am_content_type', true );
                $issue_id = (int) get_post_meta( $id, '_am_magazine_issue_id', true );
                $issue = $issue_id ? AM_Issues::get( $issue_id ) : null;
                $cats = get_the_category( $id );
            ?>
            <tr>
                <td><div class="am-article-list-title"><?php if ( has_post_thumbnail( $id ) ) echo get_the_post_thumbnail( $id, 'thumbnail' ); ?><div><strong dir="auto"><?php echo esc_html( $article->post_title ); ?></strong><p><?php echo esc_html( AM_Public_Articles::writer( $article ) ); ?></p></div></div></td>
                <td><?php echo esc_html( $types[$type] ?? '—' ); ?></td>
                <td><?php echo esc_html( implode( ', ', wp_list_pluck( $cats, 'name' ) ) ?: '—' ); ?></td>
                <td><?php echo esc_html( $issue ? $issue->issue_number . ' — ' . $issue->title : 'Standalone' ); ?></td>
                <td><span class="am-status-badge am-status-badge--<?php echo 'publish' === $article->post_status ? 'success' : 'neutral'; ?>"><?php echo esc_html( 'publish' === $article->post_status ? 'Published' : ucfirst( $article->post_status ) ); ?></span></td>
                <td><a class="am-btn am-btn--outline am-btn--sm" href="<?php echo esc_url( add_query_arg( 'article', $id, $url ) ); ?>">Edit</a><?php if ( 'publish' === $article->post_status ) : ?> <a class="am-btn am-btn--ghost am-btn--sm" href="<?php echo esc_url( get_permalink( $id ) ); ?>" target="_blank" rel="noopener">View</a><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if ( ! $query->posts ) : ?><tr><td colspan="6" style="text-align:center;padding:32px;">No matching public articles.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ( $query->max_num_pages > 1 ) : ?>
        <div class="am-table-card__header"><?php echo wp_kses_post( paginate_links( [ 'base' => str_replace( '999999999', '%#%', add_query_arg( [ 'article_page' => 999999999, 'search' => $search, 'cat' => $filter_cat, 'status' => $filter_status, 'content_type' => $filter_type ], $url ) ), 'format' => '', 'current' => $page, 'total' => $query->max_num_pages ] ) ); ?></div>
    <?php endif; ?>
</div>
