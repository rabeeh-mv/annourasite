<?php
/**
 * Single Event template — تفاصيل الفعالية
 *
 * @package ArabicMagazine
 */

get_header();

while ( have_posts() ) :
    the_post();

    $event_date    = get_post_meta( get_the_ID(), '_am_event_date', true );
    $event_time    = get_post_meta( get_the_ID(), '_am_event_time', true );
    $event_venue   = get_post_meta( get_the_ID(), '_am_event_venue', true );
    $event_link    = get_post_meta( get_the_ID(), '_am_event_link', true );
    $event_status  = get_post_meta( get_the_ID(), '_am_event_status', true ) ?: 'upcoming';

    $is_past = $event_date && $event_date < date( 'Y-m-d' );
    if ( $is_past && $event_status === 'upcoming' ) {
        $event_status = 'completed';
    }

    $day   = $event_date ? date_i18n( 'j', strtotime( $event_date ) ) : '';
    $month = $event_date ? date_i18n( 'F', strtotime( $event_date ) ) : '';
    $year  = $event_date ? date_i18n( 'Y', strtotime( $event_date ) ) : '';
?>

<div class="am-single-hero">
    <div class="container container--narrow">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <a href="<?php echo esc_url( am_public_url( 'events' ) ); ?>"><?php esc_html_e( 'الفعاليات', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php the_title(); ?></span>
        </nav>

        <div class="am-single-hero__meta">
            <?php if ( $event_status === 'upcoming' ) : ?>
                <span class="am-badge" style="background:#ecfdf5;color:#059669;">
                    <?php esc_html_e( 'فعالية قادمة', 'arabic-magazine' ); ?>
                </span>
            <?php elseif ( $event_status === 'cancelled' ) : ?>
                <span class="am-badge" style="background:#fef2f2;color:#dc2626;">
                    <?php esc_html_e( 'ملغاة', 'arabic-magazine' ); ?>
                </span>
            <?php else : ?>
                <span class="am-badge" style="background:var(--clr-divider);color:var(--clr-text-3);">
                    <?php esc_html_e( 'مكتملة', 'arabic-magazine' ); ?>
                </span>
            <?php endif; ?>

            <?php if ( $event_date ) : ?>
            <span class="am-card__date">
                <?php echo am_icon( 'calendar' ); ?>
                <?php echo esc_html( "$day $month $year" ); ?>
            </span>
            <?php endif; ?>
        </div>

        <h1 class="am-single-hero__title"><?php the_title(); ?></h1>
    </div>
</div>

<article class="am-article">
    <div class="container container--narrow">

        <!-- Event Details Bar -->
        <div style="background:var(--clr-surface);border:1px solid var(--clr-border);border-radius:var(--radius-lg);padding:var(--sp-6);margin-bottom:var(--sp-10);display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:var(--sp-6);align-items:center;">
            <?php if ( $event_date ) : ?>
            <div>
                <strong style="display:block;font-size:var(--fs-xs);color:var(--clr-text-3);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px;">
                    <?php esc_html_e( 'التاريخ والتوقيت', 'arabic-magazine' ); ?>
                </strong>
                <span style="font-size:var(--fs-base);font-weight:600;color:var(--clr-text);">
                    <?php echo esc_html( "$day $month $year" ); ?>
                    <?php if ( $event_time ) : ?>
                        <span style="font-weight:normal;color:var(--clr-text-2);font-size:var(--fs-sm);"> — <?php echo esc_html( $event_time ); ?></span>
                    <?php endif; ?>
                </span>
            </div>
            <?php endif; ?>

            <?php if ( $event_venue ) : ?>
            <div>
                <strong style="display:block;font-size:var(--fs-xs);color:var(--clr-text-3);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px;">
                    <?php esc_html_e( 'المكان / المنصة', 'arabic-magazine' ); ?>
                </strong>
                <span style="font-size:var(--fs-base);font-weight:600;color:var(--clr-text);">
                    <?php echo esc_html( $event_venue ); ?>
                </span>
            </div>
            <?php endif; ?>

            <?php if ( $event_status === 'upcoming' && $event_link ) : ?>
            <div style="text-align:left;">
                <a href="<?php echo esc_url( $event_link ); ?>" class="btn btn--primary btn--md" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'التسجيل في الفعالية', 'arabic-magazine' ); ?>
                    <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <?php if ( has_post_thumbnail() ) : ?>
        <figure style="margin-bottom:var(--sp-10);border-radius:var(--radius-lg);overflow:hidden;">
            <?php the_post_thumbnail( 'am-event', [ 'alt' => get_the_title() ] ); ?>
        </figure>
        <?php endif; ?>

        <div class="am-article__content">
            <?php the_content(); ?>
        </div>

        <div style="margin-top:var(--sp-12);padding-top:var(--sp-6);border-top:1px solid var(--clr-border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:var(--sp-4);">
            <a href="<?php echo esc_url( am_public_url( 'events' ) ); ?>" class="btn btn--outline">
                <?php echo am_icon( 'arrow' ); ?>
                <?php esc_html_e( 'العودة إلى كافة الفعاليات', 'arabic-magazine' ); ?>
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

