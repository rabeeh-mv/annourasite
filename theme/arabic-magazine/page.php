<?php
/**
 * Generic page template
 *
 * @package ArabicMagazine
 */

get_header();

while ( have_posts() ) :
    the_post();
?>

<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php the_title(); ?></span>
        </nav>
        <h1><?php the_title(); ?></h1>
    </div>
</div>

<div class="section">
    <div class="container container--narrow">
        <?php if ( has_post_thumbnail() ) : ?>
        <figure style="margin-bottom:var(--sp-10);border-radius:var(--radius-lg);overflow:hidden;">
            <?php the_post_thumbnail( 'am-hero', [ 'alt' => get_the_title() ] ); ?>
        </figure>
        <?php endif; ?>

        <div class="am-article__content">
            <?php the_content(); ?>
        </div>
    </div>
</div>

<?php
endwhile;

get_footer();
?>
