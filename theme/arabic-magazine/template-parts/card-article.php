<?php
/**
 * Article card partial
 * Context: array( 'featured' => bool )
 *
 * @package ArabicMagazine
 */

$featured = isset( $args['featured'] ) && $args['featured'];
$card_class = 'am-card' . ( $featured ? ' am-card--featured' : '' );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $card_class ); ?> aria-label="<?php the_title_attribute(); ?>">

    <?php if ( has_post_thumbnail() ) : ?>
    <div class="am-card__thumb">
        <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
            <?php the_post_thumbnail( $featured ? 'am-hero' : 'am-card', [
                'alt'     => '',
                'loading' => 'lazy',
            ] ); ?>
        </a>
        <?php echo am_category_badge(); ?>
    </div>
    <?php else : ?>
    <div class="am-card__thumb" style="display:flex;align-items:center;justify-content:center;background:var(--clr-accent-lt);">
        <?php echo am_category_badge(); ?>
        <span style="color:var(--clr-accent);display:inline-flex;" aria-hidden="true"><?php echo am_icon( 'newspaper' ); ?></span>
    </div>
    <?php endif; ?>

    <div class="am-card__body">
        <div class="am-card__meta">
            <span class="am-card__date">
                <?php echo am_icon( 'calendar' ); ?>
                <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                    <?php echo am_arabic_date(); ?>
                </time>
            </span>
        </div>

        <h3 class="am-card__title<?php echo $featured ? ' text-xl' : ''; ?>">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>

        <p class="am-card__excerpt"><?php the_excerpt(); ?></p>

        <div class="am-card__footer">
            <span class="am-card__author">
                <?php echo am_icon( 'user' ); ?>
                <?php the_author(); ?>
            </span>
            <a href="<?php the_permalink(); ?>" class="am-card__read-more" aria-label="<?php echo esc_attr( sprintf( __( 'اقرأ المزيد: %s', 'arabic-magazine' ), get_the_title() ) ); ?>">
                <?php esc_html_e( 'اقرأ المزيد', 'arabic-magazine' ); ?>
                <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
            </a>
        </div>
    </div><!-- /.am-card__body -->

</article>
