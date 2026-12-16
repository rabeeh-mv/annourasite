<?php
/**
 * Archive template — المقالات
 * Used for the main blog archive and category/tag archives
 *
 * @package ArabicMagazine
 */

get_header();

// Category filter
$current_cat = isset( $_GET['cat'] ) ? absint( $_GET['cat'] ) : 0;

// Build query args (pre_get_posts handles main query;
// here we rebuild for our filter to work properly)
$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;

$args = [
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => get_option( 'posts_per_page', 9 ),
    'paged'          => $paged,
];

if ( is_category() ) {
    $args['cat'] = get_queried_object_id();
} elseif ( $current_cat ) {
    $args['cat'] = $current_cat;
}

if ( is_author() ) {
    $args['author'] = get_queried_object_id();
}

if ( is_date() ) {
    $args['year']      = get_query_var( 'year' );
    $args['monthnum']  = get_query_var( 'monthnum' );
}

$archive_query = new WP_Query( $args );
$categories    = get_categories( [ 'hide_empty' => true ] );
?>

<!-- Archive hero -->
<div class="am-archive-hero">
    <div class="container">
        <?php if ( ! is_home() && ! is_front_page() ) : ?>
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php echo esc_html( am_page_title() ); ?></span>
        </nav>
        <?php endif; ?>
        <h1><?php echo esc_html( am_page_title() ); ?></h1>
        <?php if ( is_category() && category_description() ) : ?>
        <p><?php echo category_description(); ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="section">
    <div class="container">

        <!-- Filter bar -->
        <div class="am-filter-bar" role="search" aria-label="<?php esc_attr_e( 'تصفية المقالات', 'arabic-magazine' ); ?>">
            <label for="filter-category"><?php esc_html_e( 'التصنيف:', 'arabic-magazine' ); ?></label>
            <select id="filter-category" name="cat" aria-label="<?php esc_attr_e( 'اختر تصنيفاً', 'arabic-magazine' ); ?>">
                <option value=""><?php esc_html_e( 'جميع التصنيفات', 'arabic-magazine' ); ?></option>
                <?php foreach ( $categories as $cat ) : ?>
                <option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( $current_cat, $cat->term_id ); ?>>
                    <?php echo esc_html( $cat->name ); ?> (<?php echo absint( $cat->count ); ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ( $archive_query->have_posts() ) : ?>

        <div class="grid grid--3">
            <?php while ( $archive_query->have_posts() ) :
                $archive_query->the_post();
                get_template_part( 'template-parts/card', 'article' );
            endwhile;
            wp_reset_postdata(); ?>
        </div>

        <?php
        // Pagination
        $big = 999999999;
        echo paginate_links( [
            'base'    => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
            'format'  => '?paged=%#%',
            'current' => max( 1, $paged ),
            'total'   => $archive_query->max_num_pages,
            'type'    => 'list',
            'prev_text' => is_rtl() ? '&rsaquo; ' . __( 'التالي', 'arabic-magazine' ) : '&lsaquo; ' . __( 'Previous', 'arabic-magazine' ),
            'next_text' => is_rtl() ? __( 'السابق', 'arabic-magazine' ) . ' &lsaquo;' : __( 'Next', 'arabic-magazine' ) . ' &rsaquo;',
            'before_page_number' => '<span class="sr-only">' . __( 'صفحة', 'arabic-magazine' ) . ' </span>',
        ] );
        ?>

        <?php else : ?>
        <div class="am-empty-state" role="status">
            <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'inbox' ); ?></div>
            <h2><?php esc_html_e( 'لم يتم العثور على مقالات', 'arabic-magazine' ); ?></h2>
            <p><?php esc_html_e( 'لا توجد مقالات مطابقة لعملية البحث أو التصفية الحالية.', 'arabic-magazine' ); ?></p>
            <a href="<?php echo esc_url( am_public_url( 'articles' ) ); ?>" class="btn btn--outline">
                <?php esc_html_e( 'عرض جميع المقالات', 'arabic-magazine' ); ?>
            </a>
        </div>
        <?php endif; ?>

    </div><!-- /.container -->
</div>

<?php get_footer(); ?>

