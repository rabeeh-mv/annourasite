<?php
/**
 * Index template — fallback
 *
 * @package ArabicMagazine
 */

get_header();
?>

<div class="am-archive-hero">
    <div class="container">
        <h1><?php echo esc_html( am_page_title() ); ?></h1>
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
            <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'inbox' ); ?></div>
            <h2><?php esc_html_e( 'لا يوجد محتوى', 'arabic-magazine' ); ?></h2>
            <p><?php esc_html_e( 'لا يوجد محتوى للعرض في الوقت الحالي.', 'arabic-magazine' ); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>
