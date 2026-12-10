<?php
/**
 * Search results template
 *
 * @package ArabicMagazine
 */

get_header();
?>

<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php esc_html_e( 'نتائج البحث', 'arabic-magazine' ); ?></span>
        </nav>
        <h1>
            <?php
            /* translators: %s: search query */
            printf( esc_html__( 'نتائج البحث عن: %s', 'arabic-magazine' ),
                '<mark style="background:var(--clr-accent-lt);color:var(--clr-accent);border-radius:2px;padding:0 4px;">' . esc_html( get_search_query() ) . '</mark>'
            );
            ?>
        </h1>
        <?php global $wp_query; ?>
        <p>
            <?php
            printf(
                /* translators: %d: number of results */
                esc_html( _n( 'تم العثور على نتيجة واحدة', 'تم العثور على %d نتيجة', $wp_query->found_posts, 'arabic-magazine' ) ),
                absint( $wp_query->found_posts )
            );
            ?>
        </p>
    </div>
</div>

<div class="section">
    <div class="container">
        <?php if ( have_posts() ) : ?>
        <div class="grid grid--3">
            <?php while ( have_posts() ) :
                the_post();
                get_template_part( 'template-parts/card', 'article' );
            endwhile; ?>
        </div>
        <?php am_pagination(); ?>
        <?php else : ?>
        <div class="am-empty-state" role="status">
            <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'search' ); ?></div>
            <h2><?php esc_html_e( 'لم يتم العثور على نتائج', 'arabic-magazine' ); ?></h2>
            <p>
                <?php
                printf(
                    /* translators: %s: search query */
                    esc_html__( 'لم تُعثر على أي نتائج لـ «%s». جرّب كلمات بحث مختلفة.', 'arabic-magazine' ),
                    esc_html( get_search_query() )
                );
                ?>
            </p>
            <form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search"
                  style="max-width:420px;margin:var(--sp-8) auto;display:flex;gap:var(--sp-3);">
                <label for="empty-search-input" class="sr-only"><?php esc_html_e( 'بحث جديد', 'arabic-magazine' ); ?></label>
                <input
                    id="empty-search-input"
                    type="search"
                    name="s"
                    placeholder="<?php esc_attr_e( 'بحث جديد…', 'arabic-magazine' ); ?>"
                    style="flex:1;padding:var(--sp-3) var(--sp-4);border:1px solid var(--clr-border);border-radius:var(--radius-sm);font-family:var(--font-arabic);font-size:var(--fs-base);"
                >
                <button type="submit" class="btn btn--primary"><?php esc_html_e( 'بحث', 'arabic-magazine' ); ?></button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>
