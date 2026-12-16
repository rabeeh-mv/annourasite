<?php
/**
 * Template Name: Magazine Issues Page — أعداد المجلة
 * Template Post Type: page
 * @package ArabicMagazine
 */
get_header();
$issues = class_exists( 'AM_Issues' ) ? (array) AM_Issues::get_published() : [];
$issue_id = isset( $_GET['issue'] ) ? absint( $_GET['issue'] ) : 0;
$focused = null;
foreach ( $issues as $issue ) {
    if ( (int) $issue->id === $issue_id ) {
        $focused = $issue;
        break;
    }
}
$archive_url = get_permalink( get_queried_object_id() );
?>
<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <?php if ( $focused ) : ?>
            <a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'أعداد المجلة', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span aria-current="page"><?php echo esc_html( $focused->issue_number ); ?></span>
            <?php else : ?>
            <span aria-current="page"><?php esc_html_e( 'أعداد المجلة', 'arabic-magazine' ); ?></span>
            <?php endif; ?>
        </nav>
        <h1><?php echo $focused ? esc_html( $focused->title ) : esc_html__( 'أعداد المجلة', 'arabic-magazine' ); ?></h1>
        <?php if ( ! $focused ) : ?><p><?php esc_html_e( 'تصفح الإصدارات والفهارس والمقالات المنشورة في كل عدد.', 'arabic-magazine' ); ?></p><?php endif; ?>
    </div>
</div>
<section class="section">
    <div class="container">
        <?php if ( $focused ) :
            $cover = am_issue_cover( $focused );
            $articles = AM_Issues::get_connected_articles( $focused->id );
        ?>
        <div class="am-issue-detail">
            <div class="am-issue-detail__cover">
                <?php if ( $cover ) : ?>
                    <img src="<?php echo esc_url( $cover ); ?>" width="480" height="640" alt="<?php echo esc_attr( sprintf( __( 'غلاف العدد %s', 'arabic-magazine' ), $focused->issue_number ) ); ?>">
                <?php else : ?>
                    <span class="am-cover-placeholder"><strong><?php bloginfo( 'name' ); ?></strong><span><?php echo esc_html( $focused->issue_number ); ?></span></span>
                <?php endif; ?>
            </div>
            <div class="am-issue-detail__info">
                <p class="am-issue-kicker"><?php esc_html_e( 'العدد', 'arabic-magazine' ); ?> <?php echo esc_html( $focused->issue_number ); ?> · <?php echo esc_html( date_i18n( 'F Y', strtotime( $focused->publication_date ) ) ); ?></p>
                <?php if ( $focused->summary ) : ?><div class="am-article__content"><p><?php echo nl2br( esc_html( $focused->summary ) ); ?></p></div><?php endif; ?>
                <div class="an-hero__actions">
                    <a class="btn btn--primary" href="<?php echo esc_url( am_public_url( 'subscriptions' ) ); ?>"><?php esc_html_e( 'اشترك لتصلك النسخة المطبوعة', 'arabic-magazine' ); ?></a>
                    <a class="btn btn--outline" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'جميع الأعداد', 'arabic-magazine' ); ?></a>
                </div>
            </div>
        </div>
        <div class="am-section-head am-issue-toc-heading">
            <h2 class="am-section-head__title"><?php esc_html_e( 'فهرس العدد', 'arabic-magazine' ); ?></h2>
            <span class="text-muted"><?php echo esc_html( sprintf( __( '%d مقالات', 'arabic-magazine' ), count( $articles ) ) ); ?></span>
        </div>
        <?php if ( $articles ) : ?>
            <div class="grid grid--3">
                <?php foreach ( $articles as $post ) : setup_postdata( $post );
                    get_template_part( 'template-parts/card', 'article', [ 'issue_page' => get_post_meta( $post->ID, '_am_article_issue_page', true ) ] );
                endforeach; wp_reset_postdata(); ?>
            </div>
        <?php else : ?>
            <p class="am-empty-inline"><?php esc_html_e( 'لا توجد مقالات رقمية متاحة لهذا العدد حتى الآن.', 'arabic-magazine' ); ?></p>
        <?php endif; ?>
        <?php elseif ( $issue_id ) : ?>
            <div class="am-empty-state"><h2><?php esc_html_e( 'هذا العدد غير متاح', 'arabic-magazine' ); ?></h2><a class="btn btn--primary" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'جميع الأعداد', 'arabic-magazine' ); ?></a></div>
        <?php elseif ( $issues ) : ?>
            <div class="am-issues-grid">
                <?php foreach ( $issues as $issue ) :
                    $cover = am_issue_cover( $issue );
                    $url = add_query_arg( 'issue', $issue->id, $archive_url );
                ?>
                    <article class="am-issue-card">
                        <a href="<?php echo esc_url( $url ); ?>" class="am-issue-card__art" tabindex="-1" aria-hidden="true">
                            <?php if ( $cover ) : ?>
                                <img src="<?php echo esc_url( $cover ); ?>" alt="" width="480" height="640" loading="lazy">
                            <?php else : ?>
                                <span class="am-cover-placeholder"><strong><?php bloginfo( 'name' ); ?></strong><span><?php echo esc_html( $issue->issue_number ); ?></span></span>
                            <?php endif; ?>
                        </a>
                        <div class="am-issue-card__body">
                            <p class="am-issue-kicker"><?php esc_html_e( 'العدد', 'arabic-magazine' ); ?> <?php echo esc_html( $issue->issue_number ); ?> · <?php echo esc_html( date_i18n( 'F Y', strtotime( $issue->publication_date ) ) ); ?></p>
                            <h2><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $issue->title ); ?></a></h2>
                            <?php if ( $issue->summary ) : ?><p><?php echo esc_html( wp_trim_words( $issue->summary, 20 ) ); ?></p><?php endif; ?>
                            <a class="am-section-head__link" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'تصفّح العدد', 'arabic-magazine' ); ?> <?php echo am_icon( 'arrow', 'icon-flip' ); ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="am-empty-state">
                <h2><?php esc_html_e( 'لا توجد أعداد منشورة حالياً', 'arabic-magazine' ); ?></h2>
                <p><?php esc_html_e( 'ستظهر الإصدارات هنا عند نشرها.', 'arabic-magazine' ); ?></p>
                <a href="<?php echo esc_url( am_public_url( 'articles' ) ); ?>" class="btn btn--primary"><?php esc_html_e( 'تصفح المقالات', 'arabic-magazine' ); ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php get_footer(); ?>
