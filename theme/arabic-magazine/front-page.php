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
    'posts_per_page' => 5,
    'ignore_sticky_posts' => true,
    'no_found_rows' => true,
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
            'value'   => current_time( 'Y-m-d' ),
            'compare' => '>=',
            'type'    => 'DATE',
        ],
    ] : [],
] );
?>

<?php
// Issues are managed in the Magazine Manager database, not WordPress posts.
$issues = class_exists( 'AM_Issues' ) ? (array) AM_Issues::get_published() : [];
$hero_issue = $issues[0] ?? null;
foreach ( $issues as $issue ) {
    if ( (int) $issue->id === $featured_issue_id ) {
        $hero_issue = $issue;
        break;
    }
}
$hero_issue_url = $hero_issue ? add_query_arg( 'issue', $hero_issue->id, am_public_url( 'issues' ) ) : am_public_url( 'issues' );
$hero_cover = $hero_issue ? am_issue_cover( $hero_issue ) : '';
$hero_topics = $hero_issue ? array_slice( AM_Issues::get_connected_articles( $hero_issue->id ), 0, 2 ) : [];
$recent_issues = array_slice( array_values( array_filter( $issues, static function ( $item ) use ( $hero_issue ) {
    return ! $hero_issue || (int) $item->id !== (int) $hero_issue->id;
} ) ), 0, 4 );
?>
<section class="an-hero<?php echo $hero_issue ? '' : ' an-hero--intro'; ?>" lang="ar" dir="rtl" aria-labelledby="an-hero-title">
    <div class="an-hero__inner">
        <div class="an-hero__text">
            <?php if ( $hero_issue ) : ?>
                <p class="an-hero__badge"><?php esc_html_e( 'إصدار المجلة', 'arabic-magazine' ); ?> <span aria-hidden="true">/</span> <?php echo esc_html( $hero_issue->issue_number ); ?></p>
                <h1 id="an-hero-title" class="an-hero__title"><?php echo esc_html( $hero_issue->title ); ?></h1>
                <?php if ( ! empty( $hero_issue->publication_date ) ) : ?>
                    <p class="an-hero__issue"><?php echo esc_html( date_i18n( 'F Y', strtotime( $hero_issue->publication_date ) ) ); ?></p>
                <?php endif; ?>
                <?php if ( ! empty( $hero_issue->summary ) ) : ?>
                    <p class="an-hero__desc"><?php echo esc_html( wp_trim_words( $hero_issue->summary, 34 ) ); ?></p>
                <?php endif; ?>
                <?php if ( $hero_topics ) : ?>
                    <ul class="an-hero__topics" aria-label="<?php esc_attr_e( 'في هذا العدد', 'arabic-magazine' ); ?>">
                        <?php foreach ( $hero_topics as $topic ) : ?>
                            <li><a href="<?php echo esc_url( get_permalink( $topic ) ); ?>"><?php echo esc_html( get_the_title( $topic ) ); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php else : ?>
                <h1 id="an-hero-title" class="an-hero__title"><?php bloginfo( 'name' ); ?></h1>
                <?php if ( get_bloginfo( 'description' ) ) : ?>
                    <p class="an-hero__desc"><?php bloginfo( 'description' ); ?></p>
                <?php endif; ?>
                <p class="an-hero__issue"><?php esc_html_e( 'تابع المقالات والإصدارات الجديدة للمجلة.', 'arabic-magazine' ); ?></p>
            <?php endif; ?>
            <div class="an-hero__actions">
                <a class="an-btn an-btn--solid" href="<?php echo esc_url( $hero_issue ? $hero_issue_url : am_public_url( 'articles' ) ); ?>">
                    <?php echo $hero_issue ? esc_html__( 'تصفّح العدد', 'arabic-magazine' ) : esc_html__( 'تصفّح المقالات', 'arabic-magazine' ); ?> <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                </a>
                <a class="an-btn an-btn--ghost" href="<?php echo esc_url( am_public_url( 'subscriptions' ) ); ?>"><?php esc_html_e( 'اشترك الآن', 'arabic-magazine' ); ?></a>
            </div>
        </div>
        <?php if ( $hero_issue ) : ?>
            <div class="an-hero__visual">
                <a class="an-hero__cover" href="<?php echo esc_url( $hero_issue_url ); ?>" aria-label="<?php esc_attr_e( 'تصفّح هذا العدد', 'arabic-magazine' ); ?>">
                <span class="an-hero__cover-frame">
                    <?php if ( $hero_cover ) : ?>
                        <img src="<?php echo esc_url( $hero_cover ); ?>" alt="<?php echo esc_attr( sprintf( __( 'غلاف العدد %s', 'arabic-magazine' ), $hero_issue->issue_number ) ); ?>" width="480" height="640" fetchpriority="high">
                    <?php else : ?>
                        <span class="am-cover-placeholder"><strong><?php bloginfo( 'name' ); ?></strong><span><?php echo esc_html( $hero_issue->issue_number ); ?></span><span><?php echo esc_html( $hero_issue->title ); ?></span></span>
                    <?php endif; ?>
                </span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
// Browse published article categories without leaving the article filters.
$categories = get_categories( [
    'orderby' => 'count',
    'order' => 'DESC',
    'number' => 8,
    'hide_empty' => true,
] );
if ( $categories ) :
?>
<nav class="am-home-topics container" aria-label="<?php esc_attr_e( 'تصفح حسب التصنيف', 'arabic-magazine' ); ?>">
    <span class="am-home-topics__label"><?php esc_html_e( 'التصنيفات', 'arabic-magazine' ); ?></span>
    <ul class="am-home-topics__list">
        <?php foreach ( $categories as $cat ) : ?>
            <li><a href="<?php echo esc_url( add_query_arg( 'article_category', (int) $cat->term_id, am_public_url( 'articles' ) ) ); ?>"><?php echo esc_html( $cat->name ); ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<!-- ═══════ LATEST ARTICLES ═══════ -->
<?php if ( $latest_query->have_posts() ) : ?>
<section class="section am-latest" id="latest-articles" aria-label="<?php esc_attr_e( 'أحدث المقالات', 'arabic-magazine' ); ?>">
    <div class="container">
        <div class="am-section-head">
            <div>
                <h2 class="am-section-head__title"><?php esc_html_e( 'أحدث المقالات', 'arabic-magazine' ); ?></h2>
            </div>
            <a href="<?php echo esc_url( am_public_url( 'articles' ) ); ?>" class="am-section-head__link">
                <?php esc_html_e( 'عرض الكل', 'arabic-magazine' ); ?>
                <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
            </a>
        </div>

        <div class="am-editorial-grid<?php echo $latest_query->post_count >= 5 ? ' am-editorial-grid--lead' : ''; ?>">
            <?php
            $first = true;
            while ( $latest_query->have_posts() ) :
                $latest_query->the_post();
                get_template_part( 'template-parts/card', 'article', [
                    'featured' => $first && $latest_query->post_count >= 5,
                ] );
                $first = false;
            endwhile;
            wp_reset_postdata();
            ?>
        </div>
    </div><!-- /.container -->
</section>
<?php else : ?>
<section class="section am-latest"><div class="container"><h2 class="section-title"><?php esc_html_e( 'أحدث المقالات', 'arabic-magazine' ); ?></h2><p class="am-empty-inline"><?php esc_html_e( 'ستظهر المقالات هنا بعد نشرها.', 'arabic-magazine' ); ?></p></div></section>
<?php endif; ?>

<?php if ( $recent_issues ) : ?>
<section class="section am-home-issues" aria-labelledby="am-home-issues-title">
    <div class="container">
        <div class="am-section-head">
            <h2 id="am-home-issues-title" class="am-section-head__title"><?php esc_html_e( 'أعداد المجلة', 'arabic-magazine' ); ?></h2>
            <a class="am-section-head__link" href="<?php echo esc_url( am_public_url( 'issues' ) ); ?>"><?php esc_html_e( 'جميع الأعداد', 'arabic-magazine' ); ?> <?php echo am_icon( 'arrow', 'icon-flip' ); ?></a>
        </div>
        <div class="am-home-issues__grid">
            <?php foreach ( $recent_issues as $issue ) : ?>
                <a class="am-home-issue" href="<?php echo esc_url( add_query_arg( 'issue', $issue->id, am_public_url( 'issues' ) ) ); ?>">
                    <span class="am-home-issue__cover">
                    <?php if ( $cover = am_issue_cover( $issue ) ) : ?>
                        <img src="<?php echo esc_url( $cover ); ?>" alt="" width="480" height="640" loading="lazy">
                    <?php else : ?><span class="am-cover-placeholder"><strong><?php bloginfo( 'name' ); ?></strong><span><?php echo esc_html( $issue->issue_number ); ?></span></span><?php endif; ?>
                    </span>
                    <span class="am-home-issue__number"><?php esc_html_e( 'العدد', 'arabic-magazine' ); ?> <?php echo esc_html( $issue->issue_number ); ?></span>
                    <strong><?php echo esc_html( $issue->title ); ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════ UPDATES & EVENTS (two columns) ═══════ -->
<?php if ( $updates_query->have_posts() || $events_query->have_posts() ) : ?>
<section class="section am-home-desk">
    <div class="container">
        <div class="grid grid--2">

            <!-- Updates -->
            <div>
                <div class="am-section-head">
                    <div>
                        
                        <h2 class="am-section-head__title" style="font-size:var(--fs-xl);"><?php esc_html_e( 'المستجدات', 'arabic-magazine' ); ?></h2>
                    </div>
                    <a href="<?php echo esc_url( am_public_url( 'updates' ) ); ?>" class="am-section-head__link">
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
                        
                        <h2 class="am-section-head__title" style="font-size:var(--fs-xl);"><?php esc_html_e( 'الفعاليات', 'arabic-magazine' ); ?></h2>
                    </div>
                    <a href="<?php echo esc_url( am_public_url( 'events' ) ); ?>" class="am-section-head__link">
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
                            <p class="am-event-card__desc"><?php echo esc_html( get_the_excerpt() ); ?></p>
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
<?php endif; ?>

<!-- ═══════ SUBSCRIPTION CTA ═══════ -->
<section class="am-cta" id="home-cta" aria-label="<?php esc_attr_e( 'دعوة للاشتراك', 'arabic-magazine' ); ?>">
    <div class="container am-cta__inner">
        <div class="am-cta__copy">
        <h2><?php echo esc_html( get_theme_mod( 'am_cta_heading', __( 'اشترك في المجلة', 'arabic-magazine' ) ) ); ?></h2>
        <p><?php echo esc_html( get_theme_mod( 'am_cta_text', __( 'احصل على نسختك من كل عدد. تصفح خطط الاشتراك واختر ما يناسبك.', 'arabic-magazine' ) ) ); ?></p>
        </div>
        <a href="<?php echo esc_url( am_public_url( 'subscriptions' ) ); ?>" class="btn btn--primary" id="cta-subscribe-btn">
            <?php echo esc_html( get_theme_mod( 'am_cta_button_label', __( 'تعرف على خطط الاشتراك', 'arabic-magazine' ) ) ); ?>
        </a>
    </div>
</section>

<?php get_footer(); ?>

