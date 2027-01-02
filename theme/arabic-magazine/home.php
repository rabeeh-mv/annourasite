<?php
/**
 * Home template — صفحة المقالات الرئيسية
 * Used for the blog/articles index when front page is set to a static page
 *
 * @package ArabicMagazine
 */

get_header();

// Article categories and literary types are independent filters.
$articles_url = am_public_url( 'articles' );
$types = am_article_types();
$current_type = sanitize_key( $_GET['article_type'] ?? '' );
if ( ! isset( $types[$current_type] ) ) $current_type = '';
$current_category = absint( $_GET['article_category'] ?? 0 );
$page_number = max( 1, absint( $_GET['article_page'] ?? get_query_var( 'paged', 1 ) ) );
$query_args = [
    'post_type' => 'post', 'post_status' => 'publish',
    'posts_per_page' => (int) get_option( 'posts_per_page', 10 ),
    'paged' => $page_number,
];
if ( $current_category ) $query_args['cat'] = $current_category;
if ( $current_type ) $query_args['meta_query'] = [ [ 'key' => '_am_content_type', 'value' => $current_type ] ];
$article_query = new WP_Query( $query_args );
$categories = get_categories( [ 'hide_empty' => true ] );
$filter_url = static function ( $category, $type ) use ( $articles_url ) {
    $args = [];
    if ( $category ) $args['article_category'] = $category;
    if ( $type ) $args['article_type'] = $type;
    return $args ? add_query_arg( $args, $articles_url ) : $articles_url;
};
?>

<!-- Archive hero -->
<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php esc_html_e( 'المقالات', 'arabic-magazine' ); ?></span>
        </nav>
        <h1><?php esc_html_e( 'المقالات والدراسات', 'arabic-magazine' ); ?></h1>
        <p><?php esc_html_e( 'تصفح أحدث المقالات الفكرية، والأدبية، والدراسات النقدية المنشورة في المجلة.', 'arabic-magazine' ); ?></p>
    </div>
</div>

<div class="section">
    <div class="container">

        <div class="am-article-filters">
            <div class="am-filter-group">
            <span class="am-filter-group__label"><?php esc_html_e( 'التصنيف', 'arabic-magazine' ); ?></span>
            <nav class="am-category-nav" aria-label="تصنيف المقالات">
                <a class="<?php echo ! $current_category ? 'is-active' : ''; ?>" <?php if ( ! $current_category ) : ?>aria-current="true"<?php endif; ?> href="<?php echo esc_url( $filter_url( 0, $current_type ) ); ?>">جميع التصنيفات</a>
                <?php foreach ( $categories as $cat ) : ?>
                    <a class="<?php echo $current_category === (int) $cat->term_id ? 'is-active' : ''; ?>" <?php if ( $current_category === (int) $cat->term_id ) : ?>aria-current="true"<?php endif; ?> href="<?php echo esc_url( $filter_url( $cat->term_id, $current_type ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
                <?php endforeach; ?>
            </nav>
            </div>
            <div class="am-filter-group">
            <span class="am-filter-group__label"><?php esc_html_e( 'نوع المحتوى', 'arabic-magazine' ); ?></span>
            <nav class="am-category-nav am-content-type-nav" aria-label="نوع المحتوى">
                <a class="<?php echo ! $current_type ? 'is-active' : ''; ?>" <?php if ( ! $current_type ) : ?>aria-current="true"<?php endif; ?> href="<?php echo esc_url( $filter_url( $current_category, '' ) ); ?>">جميع الأنواع</a>
                <?php foreach ( $types as $key => $label ) : ?>
                    <a class="<?php echo $current_type === $key ? 'is-active' : ''; ?>" <?php if ( $current_type === $key ) : ?>aria-current="true"<?php endif; ?> href="<?php echo esc_url( $filter_url( $current_category, $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
                <?php endforeach; ?>
            </nav>
            </div>
        </div>

        <?php if ( $article_query->have_posts() ) : ?>
            <div class="grid grid--3 am-article-archive-grid">
                <?php
                while ( $article_query->have_posts() ) :
                    $article_query->the_post();
                    get_template_part( 'template-parts/card', 'article' );
                endwhile;
                ?>
            </div>

            <?php
            am_pagination( [
                'base' => str_replace( '999999999', '%#%', esc_url_raw( add_query_arg( 'article_page', 999999999, $filter_url( $current_category, $current_type ) ) ) ),
                'format' => '',
                'total' => $article_query->max_num_pages,
                'current' => $page_number,
            ] );
            wp_reset_postdata();
            ?>

        <?php else : ?>
            <div class="am-empty-state" role="status">
                <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'file-text' ); ?></div>
                <h2><?php esc_html_e( 'لا توجد مقالات للعرض', 'arabic-magazine' ); ?></h2>
                <p><?php esc_html_e( 'لم يتم العثور على أي مقالات منشورة في هذا التصنيف حالياً.', 'arabic-magazine' ); ?></p>
                <a href="<?php echo esc_url( am_public_url( 'articles' ) ); ?>" class="btn btn--primary">
                    <?php esc_html_e( 'عرض جميع المقالات', 'arabic-magazine' ); ?>
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>

