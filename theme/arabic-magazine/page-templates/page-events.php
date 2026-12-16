<?php
/**
 * Template Name: Events Page
 * Template Post Type: page
 *
 * Public events listing page — الفعاليات
 *
 * @package ArabicMagazine
 */

get_header();

$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
$tab   = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'upcoming';

// Use am_event CPT if plugin is active, otherwise fall back to posts w/ category
$cpt = post_type_exists( 'am_event' ) ? 'am_event' : 'post';
$today = date( 'Y-m-d' );

// Upcoming events
$upcoming_args = [
    'post_type'      => $cpt,
    'post_status'    => 'publish',
    'posts_per_page' => 10,
    'paged'          => $paged,
];

if ( $cpt === 'am_event' ) {
    $upcoming_args['meta_key']     = '_am_event_date';
    $upcoming_args['orderby']      = 'meta_value';
    $upcoming_args['order']        = 'ASC';
    $upcoming_args['meta_query']   = [
        [
            'key'     => '_am_event_date',
            'value'   => $today,
            'compare' => '>=',
            'type'    => 'DATE',
        ],
    ];
}

$upcoming_query = new WP_Query( $upcoming_args );

// Past events
$past_args = [
    'post_type'      => $cpt,
    'post_status'    => 'publish',
    'posts_per_page' => 10,
    'paged'          => $paged,
];

if ( $cpt === 'am_event' ) {
    $past_args['meta_key']   = '_am_event_date';
    $past_args['orderby']    = 'meta_value';
    $past_args['order']      = 'DESC';
    $past_args['meta_query'] = [
        [
            'key'     => '_am_event_date',
            'value'   => $today,
            'compare' => '<',
            'type'    => 'DATE',
        ],
    ];
}

$past_query = new WP_Query( $past_args );
?>

<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php esc_html_e( 'الفعاليات', 'arabic-magazine' ); ?></span>
        </nav>
        <h1><?php esc_html_e( 'الفعاليات', 'arabic-magazine' ); ?></h1>
        <p><?php esc_html_e( 'الفعاليات القادمة والماضية لمجلتنا.', 'arabic-magazine' ); ?></p>
    </div>
</div>

<div class="section">
    <div class="container">

        <!-- Tabs -->
        <div role="tablist" aria-label="<?php esc_attr_e( 'تصفية الفعاليات', 'arabic-magazine' ); ?>"
             style="display:flex;gap:var(--sp-2);margin-bottom:var(--sp-8);border-bottom:2px solid var(--clr-border);padding-bottom:0;">
            <button
                class="am-events-tab <?php echo $tab === 'upcoming' ? 'is-active' : ''; ?>"
                role="tab"
                aria-selected="<?php echo $tab === 'upcoming' ? 'true' : 'false'; ?>"
                aria-controls="panel-upcoming"
                id="tab-upcoming"
                data-tab="panel-upcoming"
                style="padding:var(--sp-3) var(--sp-5);border:none;background:none;font-family:var(--font-arabic);font-size:var(--fs-base);cursor:pointer;border-bottom:2px solid <?php echo $tab === 'upcoming' ? 'var(--clr-accent)' : 'transparent'; ?>;margin-bottom:-2px;color:<?php echo $tab === 'upcoming' ? 'var(--clr-accent)' : 'var(--clr-text-2)'; ?>;font-weight:600;transition:all var(--dur-fast) var(--ease);"
            >
                <?php esc_html_e( 'القادمة', 'arabic-magazine' ); ?>
                <span style="margin-inline-start:4px;background:var(--clr-accent-lt);color:var(--clr-accent);border-radius:10px;padding:1px 8px;font-size:var(--fs-xs);">
                    <?php echo absint( $upcoming_query->found_posts ); ?>
                </span>
            </button>
            <button
                class="am-events-tab <?php echo $tab === 'past' ? 'is-active' : ''; ?>"
                role="tab"
                aria-selected="<?php echo $tab === 'past' ? 'true' : 'false'; ?>"
                aria-controls="panel-past"
                id="tab-past"
                data-tab="panel-past"
                style="padding:var(--sp-3) var(--sp-5);border:none;background:none;font-family:var(--font-arabic);font-size:var(--fs-base);cursor:pointer;border-bottom:2px solid <?php echo $tab === 'past' ? 'var(--clr-accent)' : 'transparent'; ?>;margin-bottom:-2px;color:<?php echo $tab === 'past' ? 'var(--clr-accent)' : 'var(--clr-text-2)'; ?>;font-weight:600;transition:all var(--dur-fast) var(--ease);"
            >
                <?php esc_html_e( 'السابقة', 'arabic-magazine' ); ?>
                <span style="margin-inline-start:4px;background:var(--clr-divider);color:var(--clr-text-3);border-radius:10px;padding:1px 8px;font-size:var(--fs-xs);">
                    <?php echo absint( $past_query->found_posts ); ?>
                </span>
            </button>
        </div>

        <!-- Upcoming panel -->
        <div id="panel-upcoming" class="am-events-panel" role="tabpanel" aria-labelledby="tab-upcoming" <?php echo $tab === 'past' ? 'hidden' : ''; ?>>
            <?php if ( $upcoming_query->have_posts() ) : ?>
            <div style="display:flex;flex-direction:column;gap:var(--sp-4);">
                <?php while ( $upcoming_query->have_posts() ) :
                    $upcoming_query->the_post();
                    $event_date   = get_post_meta( get_the_ID(), '_am_event_date', true );
                    $event_time   = get_post_meta( get_the_ID(), '_am_event_time', true );
                    $event_venue  = get_post_meta( get_the_ID(), '_am_event_venue', true );
                    $event_link   = get_post_meta( get_the_ID(), '_am_event_registration_link', true );
                    $event_status = get_post_meta( get_the_ID(), '_am_event_status', true ) ?: 'upcoming';
                    $day   = $event_date ? date_i18n( 'j', strtotime( $event_date ) ) : '';
                    $month = $event_date ? date_i18n( 'M', strtotime( $event_date ) ) : '';
                ?>
                <article class="am-event-card" id="post-<?php the_ID(); ?>">
                    <div class="am-event-card__date-block" aria-label="<?php echo esc_attr( $event_date ? date_i18n( get_option( 'date_format' ), strtotime( $event_date ) ) : '' ); ?>">
                        <div class="am-event-card__day"><?php echo esc_html( $day ); ?></div>
                        <div class="am-event-card__month"><?php echo esc_html( $month ); ?></div>
                    </div>
                    <div class="am-event-card__body">
                        <span class="am-event-card__status am-event-card__status--upcoming">
                            <?php esc_html_e( 'قادم', 'arabic-magazine' ); ?>
                        </span>
                        <h2 class="am-event-card__title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                        <p class="am-event-card__desc"><?php echo esc_html( get_the_excerpt() ); ?></p>
                        <div class="am-event-card__meta">
                            <?php if ( $event_time ) : ?>
                            <span><?php echo am_icon( 'calendar' ); ?> <?php echo esc_html( $event_time ); ?></span>
                            <?php endif; ?>
                            <?php if ( $event_venue ) : ?>
                            <span><?php echo am_icon( 'map-pin' ); ?> <?php echo esc_html( $event_venue ); ?></span>
                            <?php endif; ?>
                            <?php if ( $event_link ) : ?>
                            <a href="<?php echo esc_url( $event_link ); ?>" class="btn btn--outline btn--sm" target="_blank" rel="noopener">
                                <?php esc_html_e( 'سجّل الآن', 'arabic-magazine' ); ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endwhile;
                wp_reset_postdata(); ?>
            </div>
            <?php am_pagination(); ?>
            <?php else : ?>
            <div class="am-empty-state" role="status">
                <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'calendar' ); ?></div>
                <h2><?php esc_html_e( 'لا توجد فعاليات قادمة', 'arabic-magazine' ); ?></h2>
                <p><?php esc_html_e( 'تابع هذه الصفحة للاطلاع على الفعاليات القادمة.', 'arabic-magazine' ); ?></p>
            </div>
            <?php endif; ?>
        </div><!-- /panel-upcoming -->

        <!-- Past panel -->
        <div id="panel-past" class="am-events-panel" role="tabpanel" aria-labelledby="tab-past" <?php echo $tab !== 'past' ? 'hidden' : ''; ?>>
            <?php if ( $past_query->have_posts() ) : ?>
            <div style="display:flex;flex-direction:column;gap:var(--sp-4);">
                <?php while ( $past_query->have_posts() ) :
                    $past_query->the_post();
                    $event_date  = get_post_meta( get_the_ID(), '_am_event_date', true );
                    $event_venue = get_post_meta( get_the_ID(), '_am_event_venue', true );
                    $day   = $event_date ? date_i18n( 'j', strtotime( $event_date ) ) : '';
                    $month = $event_date ? date_i18n( 'M', strtotime( $event_date ) ) : '';
                ?>
                <article class="am-event-card" id="post-<?php the_ID(); ?>">
                    <div class="am-event-card__date-block" style="background:var(--clr-text-3);">
                        <div class="am-event-card__day"><?php echo esc_html( $day ); ?></div>
                        <div class="am-event-card__month"><?php echo esc_html( $month ); ?></div>
                    </div>
                    <div class="am-event-card__body">
                        <span class="am-event-card__status am-event-card__status--completed">
                            <?php esc_html_e( 'منتهية', 'arabic-magazine' ); ?>
                        </span>
                        <h2 class="am-event-card__title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                        <p class="am-event-card__desc"><?php echo esc_html( get_the_excerpt() ); ?></p>
                        <?php if ( $event_venue ) : ?>
                        <div class="am-event-card__meta">
                            <span><?php echo am_icon( 'map-pin' ); ?> <?php echo esc_html( $event_venue ); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endwhile;
                wp_reset_postdata(); ?>
            </div>
            <?php else : ?>
            <div class="am-empty-state" role="status">
                <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'flag' ); ?></div>
                <h2><?php esc_html_e( 'لا توجد فعاليات سابقة', 'arabic-magazine' ); ?></h2>
            </div>
            <?php endif; ?>
        </div><!-- /panel-past -->

    </div><!-- /.container -->
</div>

<?php get_footer(); ?>

