<?php
/**
 * Template Name: Magazine Issues Page — أعداد المجلة
 * Template Post Type: page
 *
 * Public Magazine Issues Archive & Issue Detail Page — أعداد المجلة
 * Displays published magazine issues with cover pages, titles, summaries, and connected articles.
 * Only issues marked as 'published' are displayed.
 *
 * @package ArabicMagazine
 */

get_header();

// Selected issue ID for focus view
$selected_issue_id = isset( $_GET['issue'] ) ? absint( $_GET['issue'] ) : 0;
$focused_issue     = null;
$connected_articles = [];

// Fetch published issues from Magazine Manager plugin
$published_issues = [];
if ( class_exists( 'AM_Issues' ) ) {
    $published_issues = AM_Issues::get_published();

    if ( $selected_issue_id ) {
        $candidate = AM_Issues::get( $selected_issue_id );
        // Only allow public viewing if published or logged-in staff
        if ( $candidate && ( $candidate->status === 'published' || current_user_can( 'edit_posts' ) ) ) {
            $focused_issue      = $candidate;
            $connected_articles = AM_Issues::get_connected_articles( $candidate->id );
        }
    }
}

// Fallback curated issues if database has no published issues yet
if ( empty( $published_issues ) ) {
    $published_issues = [
        (object) [
            'id'               => 12,
            'issue_number'     => '12',
            'title'            => 'سؤال الهوية وتجديد الفكر العربي والإسلامي المعاصر',
            'publication_date' => '2026-10-01',
            'summary'          => 'ملف خاص يناقش إشكاليات الهوية، وأسئلة الحداثة، والتجديد المعرفي، بمشاركة نخبة من المفكرين والباحثين العرب، بالإضافة إلى حوارات نقدية ودراسات أدبية معمقة.',
            'status'           => 'published',
            'cover_image_url'  => get_template_directory_uri() . '/assets/images/cover-issue-12.svg',
            'cover_image_id'   => 0,
        ],
        (object) [
            'id'               => 11,
            'issue_number'     => '11',
            'title'            => 'تحولات الرواية العربية وأسئلة النص المعاصر',
            'publication_date' => '2026-09-01',
            'summary'          => 'دراسات نقدية متخصصة حول تطور السرد العربي المعاصر، والأساليب التجريبية في الكتابة الروائية، ومراجعات لأحدث الإصدارات الأدبية في العالم العربي.',
            'status'           => 'published',
            'cover_image_url'  => get_template_directory_uri() . '/assets/images/cover-issue-12.svg',
            'cover_image_id'   => 0,
        ],
        (object) [
            'id'               => 10,
            'issue_number'     => '10',
            'title'            => 'الترجمة والتفاعل الثقافي بين الشرق والغرب',
            'publication_date' => '2026-08-01',
            'summary'          => 'استعراض تاريخي ونقدي لحركة الترجمة والتبادل المعرفي، ومناقشة التحديات اللغوية والاصطلاحية في نقل الفلسفة والعلوم الإنسانية إلى اللغة العربية.',
            'status'           => 'published',
            'cover_image_url'  => get_template_directory_uri() . '/assets/images/cover-issue-12.svg',
            'cover_image_id'   => 0,
        ],
    ];

    if ( $selected_issue_id && ! $focused_issue ) {
        foreach ( $published_issues as $fb ) {
            if ( $fb->id === $selected_issue_id ) {
                $focused_issue = $fb;
                break;
            }
        }
    }
}
?>

<!-- Archive hero -->
<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <?php if ( $focused_issue ) : ?>
                <a href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'أعداد المجلة', 'arabic-magazine' ); ?></a>
                <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
                <span class="current">العدد <?php echo esc_html( $focused_issue->issue_number ); ?></span>
            <?php else : ?>
                <span class="current"><?php esc_html_e( 'أعداد المجلة', 'arabic-magazine' ); ?></span>
            <?php endif; ?>
        </nav>
        <h1><?php esc_html_e( 'أعداد المجلة — Magazine Issues', 'arabic-magazine' ); ?></h1>
        <p><?php esc_html_e( 'تصفح أعداد مجلة أنورة (annoura)، واطلع على الأغلفة والفهارس والمقالات المنشورة في كل عدد.', 'arabic-magazine' ); ?></p>
    </div>
</div>

<div class="section">
    <div class="container">

        <?php if ( $focused_issue ) : 
            // ─── Single Issue Detail & Connected Articles View ───
            $issue_cover = class_exists( 'AM_Issues' ) ? AM_Issues::get_cover_url( $focused_issue ) : ( $focused_issue->cover_image_url ?? '' );
            if ( empty( $issue_cover ) ) {
                $issue_cover = get_template_directory_uri() . '/assets/images/cover-issue-12.svg';
            }
        ?>
        <div class="am-issue-detail-wrapper" style="margin-bottom:var(--sp-12);">
            
            <a href="<?php echo esc_url( get_permalink() ); ?>" class="btn btn--outline btn--sm" style="margin-bottom:var(--sp-6);">
                ← <?php esc_html_e( 'الرجوع إلى جميع الأعداد', 'arabic-magazine' ); ?>
            </a>

            <div style="background:var(--clr-surface);border:1px solid var(--clr-border);border-radius:var(--radius-lg);padding:var(--sp-8);box-shadow:var(--shadow);display:grid;grid-template-columns:320px 1fr;gap:var(--sp-8);align-items:start;">
                
                <!-- Cover Image -->
                <div style="position:relative;">
                    <div style="aspect-ratio:3/4;border-radius:var(--radius);overflow:hidden;box-shadow:0 12px 30px rgba(0,0,0,0.15);border:1px solid var(--clr-border);">
                        <img src="<?php echo esc_url( $issue_cover ); ?>" alt="غلاف العدد <?php echo esc_attr( $focused_issue->issue_number ); ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
                    </div>
                </div>

                <!-- Info & Summary -->
                <div>
                    <span class="am-badge am-badge--category" style="background:var(--clr-accent-lt);color:var(--clr-accent-dk);border:1px solid var(--clr-accent-border);padding:4px 12px;font-size:var(--fs-sm);font-weight:700;display:inline-block;margin-bottom:var(--sp-2);">
                        العدد <?php echo esc_html( $focused_issue->issue_number ); ?>
                    </span>

                    <h2 style="font-family:var(--font-arabic);font-size:var(--fs-2xl);font-weight:700;color:var(--clr-text);margin-bottom:var(--sp-3);line-height:1.4;">
                        <?php echo esc_html( $focused_issue->title ); ?>
                    </h2>

                    <div style="display:flex;gap:var(--sp-4);color:var(--clr-text-3);font-size:var(--fs-sm);margin-bottom:var(--sp-4);">
                        <span><?php echo am_icon( 'calendar' ); ?> <?php echo esc_html( date_i18n( 'F Y', strtotime( $focused_issue->publication_date ) ) ); ?></span>
                        <span><?php echo am_icon( 'book' ); ?> <?php echo count( $connected_articles ); ?> مقالات منشورة</span>
                    </div>

                    <div style="font-size:var(--fs-base);color:var(--clr-text-2);line-height:1.8;margin-bottom:var(--sp-6);border-top:1px solid var(--clr-border);padding-top:var(--sp-4);">
                        <strong>نبذة عن العدد:</strong>
                        <p style="margin-top:var(--sp-2);"><?php echo nl2br( esc_html( $focused_issue->summary ) ); ?></p>
                    </div>

                    <div style="display:flex;gap:var(--sp-3);">
                        <a href="<?php echo esc_url( home_url( '/subscriptions/' ) ); ?>" class="btn btn--primary">
                            <?php esc_html_e( 'اشترك لتصلك النسخة المطبوعة', 'arabic-magazine' ); ?>
                        </a>
                    </div>
                </div>

            </div>

            <!-- Connected Articles in this issue -->
            <div style="margin-top:var(--sp-10);">
                <div class="am-section-head">
                    <div>
                        <p class="section-label"><?php esc_html_e( 'فهرس العدد', 'arabic-magazine' ); ?></p>
                        <h3 class="am-section-head__title"><?php esc_html_e( 'مقالات وبحوث منشورة في هذا العدد', 'arabic-magazine' ); ?></h3>
                    </div>
                </div>

                <?php if ( ! empty( $connected_articles ) ) : ?>
                    <div class="grid grid--3">
                        <?php foreach ( $connected_articles as $post_obj ) : 
                            $post = $post_obj;
                            setup_postdata( $post );
                            $page_num = get_post_meta( $post->ID, '_am_article_issue_page', true );
                        ?>
                        <article class="am-card">
                            <?php if ( has_post_thumbnail() ) : ?>
                            <a href="<?php the_permalink(); ?>" class="am-card__thumb">
                                <?php the_post_thumbnail( 'am-card-sm' ); ?>
                            </a>
                            <?php endif; ?>
                            <div class="am-card__body">
                                <div class="am-card__meta">
                                    <?php echo am_category_badge(); ?>
                                    <?php if ( $page_num ) : ?>
                                        <span class="am-card__date">ص <?php echo esc_html( $page_num ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <h4 class="am-card__title" style="font-size:var(--fs-base);margin:var(--sp-2) 0;">
                                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                </h4>
                                <p class="am-card__excerpt" style="font-size:var(--fs-xs);color:var(--clr-text-3);">
                                    <?php echo esc_html( wp_trim_words( get_the_excerpt(), 15 ) ); ?>
                                </p>
                            </div>
                        </article>
                        <?php endforeach; wp_reset_postdata(); ?>
                    </div>
                <?php else : ?>
                    <div style="background:#fafaf8;border:1px dashed var(--clr-border);padding:var(--sp-8);border-radius:var(--radius);text-align:center;color:var(--clr-text-3);">
                        <p><?php esc_html_e( 'لم يتم ربط مقالات رقمية بهذا العدد حتى الآن. يمكنك ربط المقالات من لوحة تحكم WordPress عبر صندوق "عدد المجلة".', 'arabic-magazine' ); ?></p>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <?php else : 
            // ─── Grid View: All Published Magazine Issues ───
        ?>

        <div class="am-issues-grid" style="display:grid;grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));gap:var(--sp-8);">
            <?php foreach ( $published_issues as $issue ) : 
                $cover_url = class_exists( 'AM_Issues' ) ? AM_Issues::get_cover_url( $issue ) : ( $issue->cover_image_url ?? '' );
                if ( empty( $cover_url ) ) {
                    $cover_url = get_template_directory_uri() . '/assets/images/cover-issue-12.svg';
                }
                $art_count = class_exists( 'AM_Issues' ) ? count( AM_Issues::get_connected_articles( $issue->id ) ) : 0;
            ?>
            <article class="am-issue-card" style="background:var(--clr-surface);border:1px solid var(--clr-border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-sm);transition:all var(--dur) var(--ease);display:flex;flex-direction:column;">
                
                <!-- Issue Cover Header -->
                <div style="position:relative;background:#f7ede4;padding:var(--sp-6) var(--sp-6) var(--sp-4);text-align:center;">
                    <a href="<?php echo esc_url( add_query_arg( 'issue', $issue->id, get_permalink() ) ); ?>" style="display:inline-block;max-width:200px;margin:0 auto;text-decoration:none;">
                        <div style="aspect-ratio:3/4;border-radius:4px 8px 8px 4px;overflow:hidden;box-shadow:0 8px 20px rgba(0,0,0,0.18);transition:transform 0.3s ease;">
                            <img src="<?php echo esc_url( $cover_url ); ?>" alt="غلاف العدد <?php echo esc_attr( $issue->issue_number ); ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
                        </div>
                    </a>
                </div>

                <!-- Issue Body -->
                <div style="padding:var(--sp-6);display:flex;flex-direction:column;flex:1;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--sp-2);">
                        <span class="am-badge" style="background:var(--clr-accent-lt);color:var(--clr-accent-dk);border:1px solid var(--clr-accent-border);font-weight:700;">
                            العدد <?php echo esc_html( $issue->issue_number ); ?>
                        </span>
                        <time style="font-size:var(--fs-xs);color:var(--clr-text-3);">
                            <?php echo esc_html( date_i18n( 'F Y', strtotime( $issue->publication_date ) ) ); ?>
                        </time>
                    </div>

                    <h2 style="font-family:var(--font-arabic);font-size:var(--fs-lg);font-weight:700;color:var(--clr-text);margin-bottom:var(--sp-3);line-height:1.4;">
                        <a href="<?php echo esc_url( add_query_arg( 'issue', $issue->id, get_permalink() ) ); ?>" style="text-decoration:none;color:inherit;">
                            <?php echo esc_html( $issue->title ); ?>
                        </a>
                    </h2>

                    <p style="font-size:var(--fs-sm);color:var(--clr-text-2);line-height:1.7;margin-bottom:var(--sp-4);flex:1;">
                        <?php echo esc_html( wp_trim_words( $issue->summary, 20 ) ); ?>
                    </p>

                    <div style="display:flex;align-items:center;justify-content:space-between;border-top:1px solid var(--clr-border);padding-top:var(--sp-4);margin-top:auto;">
                        <span style="font-size:var(--fs-xs);color:var(--clr-text-3);display:inline-flex;align-items:center;gap:4px;">
                            <?php echo am_icon( 'book' ); ?> <?php echo $art_count; ?> مقالات
                        </span>
                        <a href="<?php echo esc_url( add_query_arg( 'issue', $issue->id, get_permalink() ) ); ?>" class="btn btn--outline btn--sm">
                            <?php esc_html_e( 'تصفح العدد', 'arabic-magazine' ); ?> <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                        </a>
                    </div>
                </div>

            </article>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>

    </div>
</div>

<style>
@media (max-width: 768px) {
    .am-issue-detail-wrapper > div {
        grid-template-columns: 1fr !important;
    }
}
.am-issue-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}
</style>

<?php get_footer(); ?>
