<?php
/**
 * Front page template — الرئيسية
 * Used when "Front page displays: A static page" is configured,
 * or automatically when this is the home page.
 *
 * @package ArabicMagazine
 */

get_header();

// ─── Featured issue (from Magazine Manager plugin option) ─────────────────────
// The plugin stores the featured issue ID in option 'am_featured_issue_id'
$featured_issue_id = (int) get_option( 'am_featured_issue_id', 0 );

// ─── Latest articles ─────────────────────────────────────────────────────────
$latest_args = [
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 6,
    'meta_key'       => '',
];
$latest_query = new WP_Query( $latest_args );

// ─── Updates (custom post type 'am_update', or posts with category 'updates') ─
$updates_query = new WP_Query( [
    'post_type'      => post_type_exists( 'am_update' ) ? 'am_update' : 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 4,
    'tax_query'      => post_type_exists( 'am_update' ) ? [] : [
        [
            'taxonomy' => 'category',
            'field'    => 'slug',
            'terms'    => 'updates',
        ],
    ],
] );

// ─── Events (upcoming) ────────────────────────────────────────────────────────
$events_query = new WP_Query( [
    'post_type'      => post_type_exists( 'am_event' ) ? 'am_event' : 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 3,
    'meta_key'       => '_am_event_date',
    'orderby'        => 'meta_value',
    'order'          => 'ASC',
    'meta_query'     => post_type_exists( 'am_event' ) ? [
        [
            'key'     => '_am_event_date',
            'value'   => date( 'Y-m-d' ),
            'compare' => '>=',
            'type'    => 'DATE',
        ],
    ] : [],
] );
?>

<!-- ═══════ HERO: Featured Issue ═══════ -->
<section class="am-hero" aria-label="<?php esc_attr_e( 'العدد المميز', 'arabic-magazine' ); ?>">
    <div class="container">
        <div class="am-hero__inner">

            <!-- Issue info -->
            <div class="am-hero__content">
                <div class="am-hero__meta">
                    <span class="am-hero__issue-badge">
                        <?php
                        if ( $featured_issue_id ) {
                            $issue_number = get_post_meta( $featured_issue_id, '_am_issue_number', true );
                            /* translators: %s: issue number */
                            echo esc_html( sprintf( __( 'العدد %s', 'arabic-magazine' ), $issue_number ) );
                        } else {
                            esc_html_e( 'آخر إصدار', 'arabic-magazine' );
                        }
                        ?>
                    </span>

                    <?php if ( $featured_issue_id ) : ?>
                    <span class="am-hero__date">
                        <?php
                        $pub_date = get_post_meta( $featured_issue_id, '_am_publication_date', true );
                        if ( $pub_date ) {
                            echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $pub_date ) ) );
                        }
                        ?>
                    </span>
                    <?php endif; ?>
                </div>

                <?php if ( $featured_issue_id ) : ?>
                    <h1 class="am-hero__title"><?php echo esc_html( get_the_title( $featured_issue_id ) ); ?></h1>
                    <p class="am-hero__summary">
                        <?php echo esc_html( get_post_meta( $featured_issue_id, '_am_summary', true ) ); ?>
                    </p>
                <?php else : ?>
                    <h1 class="am-hero__title"><?php bloginfo( 'name' ); ?></h1>
                    <p class="am-hero__summary"><?php bloginfo( 'description' ); ?></p>
                <?php endif; ?>

                <div class="am-hero__actions">
                    <?php if ( $featured_issue_id ) : ?>
                    <a href="<?php echo esc_url( get_permalink( $featured_issue_id ) ); ?>" class="btn btn--primary btn--lg" id="hero-issue-link">
                        <?php esc_html_e( 'تصفح العدد', 'arabic-magazine' ); ?>
                    </a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( home_url( '/subscriptions/' ) ); ?>" class="btn btn--outline btn--lg" id="hero-subscribe-btn">
                        <?php esc_html_e( 'اشترك الآن', 'arabic-magazine' ); ?>
                    </a>
                </div>
            </div><!-- /.am-hero__content -->

            <!-- Issue cover -->
            <div class="am-hero__cover" aria-hidden="true">
                <?php if ( $featured_issue_id && has_post_thumbnail( $featured_issue_id ) ) : ?>
                    <?php echo get_the_post_thumbnail( $featured_issue_id, 'am-issue', [ 'alt' => get_the_title( $featured_issue_id ), 'loading' => 'eager' ] ); ?>
                <?php else : ?>
                    <!-- Placeholder cover -->
                    <div style="aspect-ratio:3/4;background:var(--clr-accent-lt);border-radius:var(--radius-lg);display:flex;align-items:center;justify-content:center;color:var(--clr-accent);font-size:var(--fs-2xl);font-weight:700;">
                        <?php bloginfo( 'name' ); ?>
                    </div>
                <?php endif; ?>
            </div>

        </div><!-- /.am-hero__inner -->
    </div><!-- /.container -->
</section><!-- /.am-hero -->

<!-- ═══════ LATEST ARTICLES ═══════ -->
<?php if ( $latest_query->have_posts() ) : ?>
<section class="section" id="latest-articles" aria-label="<?php esc_attr_e( 'أحدث المقالات', 'arabic-magazine' ); ?>">
    <div class="container">
        <div class="am-section-head">
            <div>
                <p class="section-label"><?php esc_html_e( 'محتوى جديد', 'arabic-magazine' ); ?></p>
                <h2 class="am-section-head__title"><?php esc_html_e( 'أحدث المقالات', 'arabic-magazine' ); ?></h2>
            </div>
            <a href="<?php echo esc_url( home_url( '/articles/' ) ); ?>" class="am-section-head__link">
                <?php esc_html_e( 'عرض الكل', 'arabic-magazine' ); ?>
                <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
            </a>
        </div>

        <div class="grid grid--3">
            <?php
            $first = true;
            while ( $latest_query->have_posts() ) :
                $latest_query->the_post();
                get_template_part( 'template-parts/card', 'article', [
                    'featured' => $first,
                ] );
                $first = false;
            endwhile;
            wp_reset_postdata();
            ?>
        </div>
    </div><!-- /.container -->
</section>
<?php endif; ?>

<!-- ═══════ UPDATES & EVENTS (two columns) ═══════ -->
<section class="section section--sm" style="background:var(--clr-surface);border-top:1px solid var(--clr-border);border-bottom:1px solid var(--clr-border);">
    <div class="container">
        <div class="grid grid--2">

            <!-- Updates -->
            <div>
                <div class="am-section-head">
                    <div>
                        <p class="section-label"><?php esc_html_e( 'جديد', 'arabic-magazine' ); ?></p>
                        <h2 class="am-section-head__title" style="font-size:var(--fs-xl);"><?php esc_html_e( 'المستجدات', 'arabic-magazine' ); ?></h2>
                    </div>
                    <a href="<?php echo esc_url( home_url( '/updates/' ) ); ?>" class="am-section-head__link">
                        <?php esc_html_e( 'المزيد', 'arabic-magazine' ); ?> <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                    </a>
                </div>

                <?php if ( $updates_query->have_posts() ) : ?>
                <div class="am-updates-list">
                    <?php while ( $updates_query->have_posts() ) :
                        $updates_query->the_post(); ?>
                    <article class="am-update-item">
                        <?php if ( has_post_thumbnail() ) : ?>
                        <div class="am-update-item__thumb">
                            <a href="<?php the_permalink(); ?>" tabindex="-1">
                                <?php the_post_thumbnail( 'thumbnail', [ 'alt' => '' ] ); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                        <div class="am-update-item__content">
                            <p class="am-update-item__date"><?php echo am_arabic_date(); ?></p>
                            <h3 class="am-update-item__title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                        </div>
                    </article>
                    <?php endwhile;
                    wp_reset_postdata(); ?>
                </div>
                <?php else : ?>
                <p class="text-muted"><?php esc_html_e( 'لا توجد مستجدات حالياً.', 'arabic-magazine' ); ?></p>
                <?php endif; ?>
            </div><!-- /Updates -->

            <!-- Events -->
            <div>
                <div class="am-section-head">
                    <div>
                        <p class="section-label"><?php esc_html_e( 'قادم', 'arabic-magazine' ); ?></p>
                        <h2 class="am-section-head__title" style="font-size:var(--fs-xl);"><?php esc_html_e( 'الفعاليات', 'arabic-magazine' ); ?></h2>
                    </div>
                    <a href="<?php echo esc_url( home_url( '/events/' ) ); ?>" class="am-section-head__link">
                        <?php esc_html_e( 'المزيد', 'arabic-magazine' ); ?> <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                    </a>
                </div>

                <?php if ( $events_query->have_posts() ) : ?>
                <div class="am-events-list" style="display:flex;flex-direction:column;gap:var(--sp-4);">
                    <?php while ( $events_query->have_posts() ) :
                        $events_query->the_post();
                        $event_date = get_post_meta( get_the_ID(), '_am_event_date', true );
                        $day   = $event_date ? date_i18n( 'j', strtotime( $event_date ) ) : '';
                        $month = $event_date ? date_i18n( 'M', strtotime( $event_date ) ) : '';
                    ?>
                    <article class="am-event-card">
                        <div class="am-event-card__date-block" aria-hidden="true">
                            <div class="am-event-card__day"><?php echo esc_html( $day ); ?></div>
                            <div class="am-event-card__month"><?php echo esc_html( $month ); ?></div>
                        </div>
                        <div class="am-event-card__body">
                            <h3 class="am-event-card__title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            <p class="am-event-card__desc"><?php the_excerpt(); ?></p>
                        </div>
                    </article>
                    <?php endwhile;
                    wp_reset_postdata(); ?>
                </div>
                <?php else : ?>
                <p class="text-muted"><?php esc_html_e( 'لا توجد فعاليات قادمة.', 'arabic-magazine' ); ?></p>
                <?php endif; ?>
            </div><!-- /Events -->

        </div><!-- /.grid -->
    </div><!-- /.container -->
</section>

<!-- ═══════ CATEGORIES BROWSE ═══════ -->
<?php
$categories = get_categories( [
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 8,
    'hide_empty' => true,
] );

if ( $categories ) :
?>
<section class="section section--sm" aria-label="<?php esc_attr_e( 'تصفح حسب التصنيف', 'arabic-magazine' ); ?>">
    <div class="container">
        <p class="section-label"><?php esc_html_e( 'أقسام المجلة', 'arabic-magazine' ); ?></p>
        <h2 class="section-title"><?php esc_html_e( 'تصفح حسب التصنيف', 'arabic-magazine' ); ?></h2>

        <div style="display:flex;flex-wrap:wrap;gap:var(--sp-3);">
            <?php foreach ( $categories as $cat ) : ?>
            <a
                href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>"
                class="am-badge am-badge--category"
                style="font-size:var(--fs-sm);padding:var(--sp-2) var(--sp-5);"
            >
                <?php echo esc_html( $cat->name ); ?>
                <span style="opacity:.6;margin-inline-start:4px;">(<?php echo absint( $cat->count ); ?>)</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════ SUBSCRIPTION CTA ═══════ -->
<section class="am-cta" id="home-cta" aria-label="<?php esc_attr_e( 'دعوة للاشتراك', 'arabic-magazine' ); ?>">
    <div class="container">
        <p class="section-label" style="justify-content:center;color:var(--clr-accent);"><?php esc_html_e( 'انضم إلينا', 'arabic-magazine' ); ?></p>
        <h2><?php esc_html_e( 'اشترك في المجلة', 'arabic-magazine' ); ?></h2>
        <p><?php esc_html_e( 'احصل على نسختك من كل عدد. تصفح خطط الاشتراك واختر ما يناسبك.', 'arabic-magazine' ); ?></p>
        <a href="<?php echo esc_url( home_url( '/subscriptions/' ) ); ?>" class="btn btn--primary" id="cta-subscribe-btn">
            <?php esc_html_e( 'تعرف على خطط الاشتراك', 'arabic-magazine' ); ?>
        </a>
    </div>
</section>

<?php get_footer(); ?>
