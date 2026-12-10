<?php
/**
 * Template Name: Updates Page
 * Template Post Type: page
 *
 * Public updates and announcements page — المستجدات
 *
 * @package ArabicMagazine
 */

get_header();

$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;

// Use am_update CPT if plugin is active, otherwise fall back to posts w/ category 'updates'
$cpt = post_type_exists( 'am_update' ) ? 'am_update' : 'post';

$args = [
    'post_type'      => $cpt,
    'post_status'    => 'publish',
    'posts_per_page' => 10,
    'paged'          => $paged,
];

if ( $cpt === 'post' ) {
    $args['tax_query'] = [
        [
            'taxonomy' => 'category',
            'field'    => 'slug',
            'terms'    => 'updates',
        ],
    ];
}

$updates_query = new WP_Query( $args );
?>

<!-- Archive hero -->
<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php esc_html_e( 'المستجدات', 'arabic-magazine' ); ?></span>
        </nav>
        <h1><?php esc_html_e( 'المستجدات والإعلانات', 'arabic-magazine' ); ?></h1>
        <p><?php esc_html_e( 'تابع آخر مستجدات المجلة، والبيانات الإدارية، والإعلانات التحريرية المهمة.', 'arabic-magazine' ); ?></p>
    </div>
</div>

<div class="section">
    <div class="container container--narrow">

        <?php if ( $updates_query->have_posts() ) : ?>
            <div class="am-updates-timeline" role="feed" aria-label="<?php esc_attr_e( 'قائمة المستجدات', 'arabic-magazine' ); ?>">
                <?php
                while ( $updates_query->have_posts() ) :
                    $updates_query->the_post();
                    $is_pinned = get_post_meta( get_the_ID(), '_am_update_pinned', true );
                ?>
                <article class="am-update-card <?php echo $is_pinned ? 'am-update-card--pinned' : ''; ?>">
                    <header class="am-update-card__header">
                        <div class="am-update-card__meta">
                            <time class="am-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                                <?php echo am_icon( 'calendar' ); ?>
                                <?php echo am_arabic_date(); ?>
                            </time>
                            <?php if ( $is_pinned ) : ?>
                            <span class="am-badge am-badge--pinned" style="background:var(--clr-accent-lt);color:var(--clr-accent);font-size:var(--fs-xs);padding:2px 8px;border-radius:var(--radius-sm);font-weight:600;">
                                <?php esc_html_e( 'مثبّت', 'arabic-magazine' ); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <h2 class="am-update-card__title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                    </header>

                    <?php if ( has_post_thumbnail() ) : ?>
                    <div class="am-update-card__thumb">
                        <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
                            <?php the_post_thumbnail( 'am-card', [ 'alt' => get_the_title() ] ); ?>
                        </a>
                    </div>
                    <?php endif; ?>

                    <div class="am-update-card__body">
                        <?php if ( has_excerpt() ) : ?>
                            <p><?php the_excerpt(); ?></p>
                        <?php else : ?>
                            <p><?php echo wp_trim_words( get_the_content(), 35, '&hellip;' ); ?></p>
                        <?php endif; ?>
                    </div>

                    <footer class="am-update-card__footer">
                        <a href="<?php the_permalink(); ?>" class="btn btn--outline btn--sm">
                            <?php esc_html_e( 'قراءة الإعلان كاملاً', 'arabic-magazine' ); ?>
                            <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                        </a>
                    </footer>
                </article>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>

            <?php
            // Pagination
            $total_pages = $updates_query->max_num_pages;
            if ( $total_pages > 1 ) {
                $current_page = max( 1, get_query_var( 'paged' ) );
                echo '<nav class="am-pagination" aria-label="' . esc_attr__( 'تنقل بين صفحات المستجدات', 'arabic-magazine' ) . '">';
                echo paginate_links( [
                    'base'      => get_pagenum_link( 1 ) . '%_%',
                    'format'    => 'page/%#%/',
                    'current'   => $current_page,
                    'total'     => $total_pages,
                    'prev_text' => is_rtl() ? am_icon( 'arrow', 'icon-flip' ) . __( 'التالي', 'arabic-magazine' ) : __( 'السابق', 'arabic-magazine' ),
                    'next_text' => is_rtl() ? __( 'السابق', 'arabic-magazine' ) . am_icon( 'arrow' ) : __( 'التالي', 'arabic-magazine' ),
                ] );
                echo '</nav>';
            }
            ?>

        <?php else : ?>
            <div class="am-empty-state" role="status">
                <div class="am-empty-state__icon" aria-hidden="true"><?php echo am_icon( 'megaphone' ); ?></div>
                <h2><?php esc_html_e( 'لا توجد مستجدات حالياً', 'arabic-magazine' ); ?></h2>
                <p><?php esc_html_e( 'لم يتم نشر أي إعلانات أو مستجدات جديدة حتى الآن. ترقبوا جديدنا قريباً.', 'arabic-magazine' ); ?></p>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--outline">
                    <?php esc_html_e( 'العودة إلى الرئيسية', 'arabic-magazine' ); ?>
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>
