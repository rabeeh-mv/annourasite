<?php
/**
 * Home template — صفحة المقالات الرئيسية
 * Used for the blog/articles index when front page is set to a static page
 *
 * @package ArabicMagazine
 */

get_header();

// Category filter
$article_query = is_home() ? $GLOBALS['wp_query'] : new WP_Query( [
    'post_type' => 'post', 'post_status' => 'publish',
    'posts_per_page' => (int) get_option( 'posts_per_page', 10 ),
    'paged' => max( 1, absint( $_GET['article_page'] ?? 1 ) ),
] );
$categories  = get_categories( [ 'hide_empty' => true ] );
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

        <?php if ( $categories ) : ?>
        <nav class="am-category-nav" aria-label="<?php esc_attr_e( 'تصفية المقالات', 'arabic-magazine' ); ?>">
            <a class="is-active" aria-current="page" href="<?php echo esc_url( am_public_url( 'articles' ) ); ?>"><?php esc_html_e( 'جميع التصنيفات', 'arabic-magazine' ); ?></a>
            <?php foreach ( $categories as $cat ) : ?>
                <a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php if ( $article_query->have_posts() ) : ?>
            <div class="grid grid--3">
                <?php
                while ( $article_query->have_posts() ) :
                    $article_query->the_post();
                    get_template_part( 'template-parts/card', 'article' );
                endwhile;
                ?>
            </div>

            <?php
            if ( is_home() ) {
                am_pagination();
            } else {
                am_pagination( [
                    'base' => str_replace( '999999999', '%#%', esc_url_raw( add_query_arg( 'article_page', 999999999, am_public_url( 'articles' ) ) ) ),
                    'format' => '',
                    'total' => $article_query->max_num_pages,
                    'current' => max( 1, absint( $_GET['article_page'] ?? 1 ) ),
                ] );
            }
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

