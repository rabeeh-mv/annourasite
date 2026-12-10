<?php
/**
 * Home template — صفحة المقالات الرئيسية
 * Used for the blog/articles index when front page is set to a static page
 *
 * @package ArabicMagazine
 */

get_header();

// Category filter
$current_cat = isset( $_GET['cat'] ) ? absint( $_GET['cat'] ) : 0;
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

        <!-- Category filter bar -->
        <?php if ( ! empty( $categories ) ) : ?>
        <div class="am-filter-bar" role="search" aria-label="<?php esc_attr_e( 'تصفية المقالات', 'arabic-magazine' ); ?>">
            <label for="filter-category"><?php esc_html_e( 'تصفية حسب التصنيف:', 'arabic-magazine' ); ?></label>
            <select id="filter-category" name="cat" aria-label="<?php esc_attr_e( 'اختر التصنيف', 'arabic-magazine' ); ?>">
                <option value=""><?php esc_html_e( 'جميع التصنيفات', 'arabic-magazine' ); ?></option>
                <?php foreach ( $categories as $cat ) : ?>
                <option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( $current_cat, $cat->term_id ); ?>>
                    <?php echo esc_html( $cat->name ); ?> (<?php echo esc_html( $cat->count ); ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <?php if ( have_posts() ) : ?>
            <div class="grid grid--3">
                <?php
                while ( have_posts() ) :
                    the_post();
                    get_template_part( 'template-parts/card', 'article' );
                endwhile;
                ?>
            </div>

            <?php am_pagination(); ?>

        <?php else : ?>
            <div class="am-empty-state" role="status">
                <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'file-text' ); ?></div>
                <h2><?php esc_html_e( 'لا توجد مقالات للعرض', 'arabic-magazine' ); ?></h2>
                <p><?php esc_html_e( 'لم يتم العثور على أي مقالات منشورة في هذا التصنيف حالياً.', 'arabic-magazine' ); ?></p>
                <a href="<?php echo esc_url( home_url( '/articles/' ) ); ?>" class="btn btn--primary">
                    <?php esc_html_e( 'عرض جميع المقالات', 'arabic-magazine' ); ?>
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>
