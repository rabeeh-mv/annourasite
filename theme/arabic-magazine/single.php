<?php
/**
 * Single article template — المقال
 *
 * @package ArabicMagazine
 */

get_header();

while ( have_posts() ) :
    the_post();

    $author_id   = get_the_author_meta( 'ID' );
    $custom_writer = get_post_meta( get_the_ID(), '_am_writer_name', true );
    $author_name = am_article_writer();
    $author_bio  = $custom_writer ? '' : get_the_author_meta( 'description' );
    $author_url  = $custom_writer ? '' : get_author_posts_url( $author_id );
    $categories  = get_the_category();
    $tags        = get_the_tags();
?>

<!-- Single article hero -->
<div class="am-single-hero">
    <div class="container container--narrow">

        <!-- Breadcrumb -->
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <a href="<?php echo esc_url( am_public_url( 'articles' ) ); ?>"><?php esc_html_e( 'المقالات', 'arabic-magazine' ); ?></a>
            <?php if ( $categories ) : ?>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <a href="<?php echo esc_url( get_category_link( $categories[0]->term_id ) ); ?>">
                <?php echo esc_html( $categories[0]->name ); ?>
            </a>
            <?php endif; ?>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php the_title(); ?></span>
        </nav>

        <!-- Meta -->
        <div class="am-single-hero__meta">
            <?php echo am_category_badge(); ?>
            <?php echo am_article_type_badge(); ?>

            <?php
            // Connected Magazine Issue Badge
            $connected_issue_id = (int) get_post_meta( get_the_ID(), '_am_magazine_issue_id', true );
            if ( $connected_issue_id && class_exists( 'AM_Issues' ) ) {
                $issue_obj = AM_Issues::get( $connected_issue_id );
                if ( $issue_obj && $issue_obj->status === 'published' ) {
                    $page_num = get_post_meta( get_the_ID(), '_am_article_issue_page', true );
                    ?>
                    <a href="<?php echo esc_url( add_query_arg( 'issue', $issue_obj->id, am_public_url( 'issues' ) ) ); ?>" class="am-badge" style="background:var(--clr-accent-lt);color:var(--clr-accent-dk);border:1px solid var(--clr-accent-border);text-decoration:none;display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:4px;font-size:var(--fs-xs);font-weight:600;">
                        <?php echo am_icon( 'book' ); ?>
                        <span>العدد <?php echo esc_html( $issue_obj->issue_number ); ?><?php if ( $page_num ) echo ' (ص ' . esc_html( $page_num ) . ')'; ?></span>
                    </a>
                    <?php
                }
            }
            ?>

            <time class="am-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                <?php echo am_icon( 'calendar' ); ?>
                <?php echo am_arabic_date(); ?>
            </time>
            <span class="am-card__date" aria-label="<?php esc_attr_e( 'وقت القراءة', 'arabic-magazine' ); ?>">
                <?php echo am_reading_time(); ?>
            </span>
        </div>

        <!-- Title -->
        <h1 class="am-single-hero__title"><?php the_title(); ?></h1>

        <!-- Excerpt -->
        <?php if ( has_excerpt() ) : ?>
        <p class="am-single-hero__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
        <?php endif; ?>

        <!-- Author -->
        <div class="am-single-hero__author">
            <div class="am-single-hero__author-avatar" aria-hidden="true">
                <?php
                $avatar = $custom_writer ? false : get_avatar( $author_id, 96 );
                if ( $avatar ) {
                    echo $avatar;
                } else {
                    echo esc_html( mb_substr( $author_name, 0, 1 ) );
                }
                ?>
            </div>
            <div>
                <?php if ( $author_url ) : ?>
                <a href="<?php echo esc_url( $author_url ); ?>" class="am-single-hero__author-name"><?php echo esc_html( $author_name ); ?></a>
                <?php else : ?>
                <span class="am-single-hero__author-name"><?php echo esc_html( $author_name ); ?></span>
                <?php endif; ?>
                <div class="am-single-hero__author-date">
                    <?php
                    /* translators: %1$s: published date, %2$s: modified date */
                    printf(
                        esc_html__( 'نشر في %1$s · آخر تحديث %2$s', 'arabic-magazine' ),
                        '<time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time>',
                        '<time datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . esc_html( get_the_modified_date() ) . '</time>'
                    );
                    ?>
                </div>
            </div>
        </div>

    </div><!-- /.container--narrow -->

    <!-- Featured image (full-width within container) -->
    <?php if ( has_post_thumbnail() ) : ?>
    <div class="container" style="margin-top:var(--sp-8);">
        <figure class="am-single-hero__cover">
            <?php the_post_thumbnail( 'am-hero', [
                'alt'     => get_the_title(),
                'loading' => 'eager',
            ] ); ?>
            <?php if ( get_the_post_thumbnail_caption() ) : ?>
            <figcaption style="text-align:center;font-size:var(--fs-sm);color:var(--clr-text-3);padding:var(--sp-3);">
                <?php the_post_thumbnail_caption(); ?>
            </figcaption>
            <?php endif; ?>
        </figure>
    </div>
    <?php endif; ?>

</div><!-- /.am-single-hero -->

<!-- Article body + sidebar -->
<div class="am-article">
    <div class="container">
        <div class="am-article__layout">

            <!-- Main content -->
            <div class="am-article__content<?php echo 'poetry' === get_post_meta( get_the_ID(), '_am_content_type', true ) ? ' am-article__content--poetry' : ''; ?>" id="article-body" dir="rtl" lang="ar">
                <?php the_content(); ?>

                <?php
                // Post navigation within content
                wp_link_pages( [
                    'before'   => '<div class="am-page-links"><span>' . __( 'الصفحات:', 'arabic-magazine' ) . '</span>',
                    'after'    => '</div>',
                    'pagelink' => '<span class="am-badge am-badge--category">%</span>',
                ] );
                ?>

                <!-- Tags -->
                <?php if ( $tags ) : ?>
                <div style="margin-top:var(--sp-8);padding-top:var(--sp-6);border-top:1px solid var(--clr-divider);display:flex;flex-wrap:wrap;gap:var(--sp-2);align-items:center;">
                    <span class="text-muted text-sm"><?php esc_html_e( 'الكلمات المفتاحية:', 'arabic-magazine' ); ?></span>
                    <?php foreach ( $tags as $tag ) : ?>
                    <a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>" class="am-badge am-badge--category">
                        <?php echo am_icon( 'tag' ); ?>
                        <?php echo esc_html( $tag->name ); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Author bio box -->
                <?php if ( $author_bio ) : ?>
                <div style="margin-top:var(--sp-10);padding:var(--sp-6);background:var(--clr-divider);border-radius:var(--radius);display:flex;gap:var(--sp-5);" role="complementary" aria-label="<?php esc_attr_e( 'نبذة عن الكاتب', 'arabic-magazine' ); ?>">
                    <div class="am-single-hero__author-avatar" style="width:64px;height:64px;font-size:var(--fs-xl);flex-shrink:0;" aria-hidden="true">
                        <?php
                        $big_avatar = get_avatar( $author_id, 128 );
                        echo $big_avatar ?: esc_html( mb_substr( $author_name, 0, 1 ) );
                        ?>
                    </div>
                    <div>
                        <p style="font-weight:700;margin-bottom:var(--sp-2);">
                            <?php esc_html_e( 'عن الكاتب:', 'arabic-magazine' ); ?>
                            <a href="<?php echo esc_url( $author_url ); ?>"><?php echo esc_html( $author_name ); ?></a>
                        </p>
                        <p class="text-sm"><?php echo esc_html( $author_bio ); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Post navigation -->
                <div style="margin-top:var(--sp-10);display:flex;justify-content:space-between;gap:var(--sp-4);flex-wrap:wrap;">
                    <?php
                    $prev_post = get_previous_post();
                    $next_post = get_next_post();
                    if ( $prev_post ) :
                    ?>
                    <a href="<?php echo esc_url( get_permalink( $prev_post->ID ) ); ?>"
                       class="btn btn--ghost"
                       rel="prev"
                       aria-label="<?php echo esc_attr( sprintf( __( 'المقال السابق: %s', 'arabic-magazine' ), $prev_post->post_title ) ); ?>"
                    >
                        <?php echo am_icon( 'arrow' ); ?>
                        <?php esc_html_e( 'المقال السابق', 'arabic-magazine' ); ?>
                    </a>
                    <?php endif; ?>
                    <?php if ( $next_post ) : ?>
                    <a href="<?php echo esc_url( get_permalink( $next_post->ID ) ); ?>"
                       class="btn btn--ghost"
                       rel="next"
                       aria-label="<?php echo esc_attr( sprintf( __( 'المقال التالي: %s', 'arabic-magazine' ), $next_post->post_title ) ); ?>"
                    >
                        <?php esc_html_e( 'المقال التالي', 'arabic-magazine' ); ?>
                        <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                    </a>
                    <?php endif; ?>
                </div>

            </div><!-- /.am-article__content -->

            <!-- Sidebar -->
            <aside class="am-article__sidebar" aria-label="<?php esc_attr_e( 'شريط جانبي', 'arabic-magazine' ); ?>">
                <?php if ( is_active_sidebar( 'sidebar-articles' ) ) : ?>
                    <?php dynamic_sidebar( 'sidebar-articles' ); ?>
                <?php else : ?>

                    <!-- Categories widget (default) -->
                    <div class="am-sidebar-widget">
                        <h3 class="widget-title"><?php esc_html_e( 'التصنيفات', 'arabic-magazine' ); ?></h3>
                        <ul style="display:flex;flex-direction:column;gap:var(--sp-2);">
                            <?php
                            $sidebar_cats = get_categories( [ 'hide_empty' => true ] );
                            foreach ( $sidebar_cats as $sc ) :
                            ?>
                            <li>
                                <a href="<?php echo esc_url( get_category_link( $sc->term_id ) ); ?>"
                                   class="am-badge am-badge--category"
                                   style="width:100%;justify-content:space-between;">
                                    <?php echo esc_html( $sc->name ); ?>
                                    <span>(<?php echo absint( $sc->count ); ?>)</span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Submit article prompt -->
                    <div class="am-sidebar-widget" style="background:var(--clr-accent-lt);border-color:var(--clr-accent);">
                        <h3 class="widget-title" style="color:var(--clr-accent-dk);"><?php esc_html_e( 'أرسل مقالك', 'arabic-magazine' ); ?></h3>
                        <p class="text-sm" style="margin-bottom:var(--sp-4);">
                            <?php esc_html_e( 'هل تريد نشر مقالك في المجلة؟ أرسل عملك للمراجعة.', 'arabic-magazine' ); ?>
                        </p>
                        <a href="<?php echo esc_url( am_public_url( 'submit-article' ) ); ?>" class="btn btn--primary btn--sm">
                            <?php esc_html_e( 'أرسل مقالاً', 'arabic-magazine' ); ?>
                        </a>
                    </div>

                <?php endif; ?>
            </aside>

        </div><!-- /.am-article__layout -->
    </div><!-- /.container -->
</div><!-- /.am-article -->

<!-- Related articles -->
<?php
$related = new WP_Query( [
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 3,
    'post__not_in'   => [ get_the_ID() ],
    'category__in'   => array_column( $categories, 'term_id' ),
    'orderby'        => 'rand',
] );

if ( $related->have_posts() ) :
?>
<div class="am-related section section--sm" style="background:var(--clr-surface);border-top:1px solid var(--clr-border);">
    <div class="container">
        <h2 class="section-title"><?php esc_html_e( 'مقالات ذات صلة', 'arabic-magazine' ); ?></h2>
        <div class="grid grid--3">
            <?php while ( $related->have_posts() ) :
                $related->the_post();
                get_template_part( 'template-parts/card', 'article' );
            endwhile;
            wp_reset_postdata(); ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
endwhile;
get_footer();
?>

