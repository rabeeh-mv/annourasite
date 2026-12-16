<?php
/**
 * Single Update template — تفاصيل المستجدات والإعلانات
 *
 * @package ArabicMagazine
 */

get_header();

while ( have_posts() ) :
    the_post();
    $is_pinned = get_post_meta( get_the_ID(), '_am_update_pinned', true );
?>

<div class="am-single-hero">
    <div class="container container--narrow">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <a href="<?php echo esc_url( am_public_url( 'updates' ) ); ?>"><?php esc_html_e( 'المستجدات', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php the_title(); ?></span>
        </nav>

        <div class="am-single-hero__meta">
            <span class="am-badge am-badge--category" style="background:var(--clr-accent-lt);color:var(--clr-accent);">
                <?php esc_html_e( 'إعلان تحريري', 'arabic-magazine' ); ?>
            </span>
            <?php if ( $is_pinned ) : ?>
            <span class="am-badge" style="background:#ecfdf5;color:#059669;">
                <?php esc_html_e( 'مثبّت', 'arabic-magazine' ); ?>
            </span>
            <?php endif; ?>
            <time class="am-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                <?php echo am_icon( 'calendar' ); ?>
                <?php echo am_arabic_date(); ?>
            </time>
        </div>

        <h1 class="am-single-hero__title"><?php the_title(); ?></h1>
    </div>
</div>

<article class="am-article">
    <div class="container container--narrow">
        <?php if ( has_post_thumbnail() ) : ?>
        <figure style="margin-bottom:var(--sp-10);border-radius:var(--radius-lg);overflow:hidden;">
            <?php the_post_thumbnail( 'am-hero', [ 'alt' => get_the_title() ] ); ?>
        </figure>
        <?php endif; ?>

        <div class="am-article__content">
            <?php the_content(); ?>
        </div>

        <div style="margin-top:var(--sp-12);padding-top:var(--sp-6);border-top:1px solid var(--clr-border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:var(--sp-4);">
            <a href="<?php echo esc_url( am_public_url( 'updates' ) ); ?>" class="btn btn--outline">
                <?php echo am_icon( 'arrow' ); ?>
                <?php esc_html_e( 'العودة إلى كافة المستجدات', 'arabic-magazine' ); ?>
            </a>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--ghost">
                <?php esc_html_e( 'الصفحة الرئيسية', 'arabic-magazine' ); ?>
            </a>
        </div>
    </div>
</article>

<?php
endwhile;

get_footer();

