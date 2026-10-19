<?php
/**
 * Template Name: Packets Page
 * Template Post Type: page
 *
 * Public packets & resource packages page — الحزم
 *
 * @package ArabicMagazine
 */

get_header();

$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
$selected_category = isset( $_GET['packet_cat'] ) ? sanitize_text_field( $_GET['packet_cat'] ) : '';

// CPT query or fallback
$has_cpt = post_type_exists( 'am_packet' );
$cpt     = $has_cpt ? 'am_packet' : 'post';

$args = [
    'post_type'      => $cpt,
    'post_status'    => 'publish',
    'posts_per_page' => 9,
    'paged'          => $paged,
];

if ( ! $has_cpt ) {
    $args['tax_query'] = [
        [
            'taxonomy' => 'category',
            'field'    => 'slug',
            'terms'    => 'packets',
        ],
    ];
} elseif ( $selected_category && taxonomy_exists( 'am_packet_category' ) ) {
    $args['tax_query'] = [
        [
            'taxonomy' => 'am_packet_category',
            'field'    => 'slug',
            'terms'    => $selected_category,
        ],
    ];
}

$packets_query = new WP_Query( $args );

// Fallback sample packets to display if no DB entries exist yet (seamless first-run experience)
$sample_packets = [
    [
        'title'       => 'حزمة إرشادات الكتابة والنشر الأكاديمي',
        'desc'        => 'دليل شامل للكتاب والباحثين يوضح معايير التحرير، وضوابط التوثيق العلمي، وقواعد إعداد المقالات للنشر في المجلة.',
        'category'    => 'إرشادات',
        'format'      => 'PDF',
        'size'        => '2.4 MB',
        'date'        => 'أكتوبر ٢٠٢٦',
        'link'        => '#',
        'is_download' => true,
    ],
    [
        'title'       => 'ملف العدد الخاص: قضايا الفكر واللغة العربية',
        'desc'        => 'مجموعة مقالات ودراسات نقدية مختارة من الأعداد السابقة مجمعة في ملف مرجعي واحد للمهتمين بالدراسات اللغوية.',
        'category'    => 'ملفات خاصة',
        'format'      => 'PDF',
        'size'        => '8.1 MB',
        'date'        => 'سبتمبر ٢٠٢٦',
        'link'        => '#',
        'is_download' => true,
    ],
    [
        'title'       => 'حزمة المراجع والمصادر البحثية للمؤسسات التعليمية',
        'desc'        => 'فهرس توثيقي مصنف يضم ملخصات الأبحاث والدراسات التي نشرتها المجلة ومصنفة بحسب التخصص والموضوع.',
        'category'    => 'موارد بحثية',
        'format'      => 'ZIP',
        'size'        => '14.5 MB',
        'date'        => 'أغسطس ٢٠٢٦',
        'link'        => '#',
        'is_download' => true,
    ],
    [
        'title'       => 'حزمة المشتركين: فهرس الأعداد السنوية الكامل',
        'desc'        => 'فهرس شامل لجميع موضوعات وكتاب المجلة خلال الأعوام الماضية، مع مراجع المقالات وروابط القراءة الرقمية.',
        'category'    => 'أرشيف',
        'format'      => 'PDF',
        'size'        => '3.8 MB',
        'date'        => 'يوليو ٢٠٢٦',
        'link'        => '#',
        'is_download' => true,
    ],
];
?>

<!-- Archive hero -->
<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php esc_html_e( 'الحزم', 'arabic-magazine' ); ?></span>
        </nav>
        <h1><?php esc_html_e( 'الحزم والموارد — Packets', 'arabic-magazine' ); ?></h1>
        <p><?php esc_html_e( 'حزم الموارد البحثية، والملفات التوثيقية، والملاحق الخاصة المتاحة للباحثين والمشتركين.', 'arabic-magazine' ); ?></p>
    </div>
</div>

<div class="section">
    <div class="container">

        <!-- Info note -->
        <div style="background:var(--clr-surface);border:1px solid var(--clr-border);border-inline-start:4px solid var(--clr-accent);border-radius:var(--radius);padding:var(--sp-4) var(--sp-6);margin-bottom:var(--sp-8);display:flex;align-items:center;justify-content:space-between;gap:var(--sp-4);flex-wrap:wrap;">
            <p style="margin:0;font-size:var(--fs-sm);color:var(--clr-text-2);">
                <?php esc_html_e( 'تحتوي هذه الصفحة على حزم المطبوعات والملفات التعليمية والوثائقية المتكاملة المتاحة للتحميل المباشر.', 'arabic-magazine' ); ?>
            </p>
            <a href="<?php echo esc_url( home_url( '/subscriptions/' ) ); ?>" class="btn btn--outline btn--sm">
                <?php esc_html_e( 'اشتراكات المؤسسات والحزم', 'arabic-magazine' ); ?>
            </a>
        </div>

        <?php if ( $packets_query->have_posts() ) : ?>
            <div class="grid grid--3">
                <?php
                while ( $packets_query->have_posts() ) :
                    $packets_query->the_post();
                    $file_url    = get_post_meta( get_the_ID(), '_am_packet_file', true );
                    $file_format = get_post_meta( get_the_ID(), '_am_packet_format', true ) ?: 'PDF';
                    $file_size   = get_post_meta( get_the_ID(), '_am_packet_size', true ) ?: '';
                ?>
                <article class="am-packet-card">
                    <div class="am-packet-card__thumb">
                        <?php if ( has_post_thumbnail() ) : ?>
                            <?php the_post_thumbnail( 'am-card-sm', [ 'alt' => get_the_title() ] ); ?>
                        <?php else : ?>
                            <div class="am-packet-card__placeholder">
                                <span class="am-packet-card__icon" aria-hidden="true">📦</span>
                                <span class="am-packet-card__format-tag"><?php echo esc_html( strtoupper( $file_format ) ); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="am-packet-card__body">
                        <div class="am-packet-card__meta">
                            <span class="am-badge am-badge--category"><?php echo esc_html( strtoupper( $file_format ) ); ?></span>
                            <?php if ( $file_size ) : ?>
                            <span class="am-card__date"><?php echo esc_html( $file_size ); ?></span>
                            <?php endif; ?>
                            <time class="am-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                                <?php echo am_arabic_date(); ?>
                            </time>
                        </div>
                        <h2 class="am-packet-card__title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                        <div class="am-packet-card__desc">
                            <?php if ( has_excerpt() ) : ?>
                                <p><?php the_excerpt(); ?></p>
                            <?php else : ?>
                                <p><?php echo wp_trim_words( get_the_content(), 20, '&hellip;' ); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="am-packet-card__action">
                            <?php if ( $file_url ) : ?>
                            <a href="<?php echo esc_url( $file_url ); ?>" class="btn btn--primary btn--sm" download>
                                <?php esc_html_e( 'تحميل الحزمة', 'arabic-magazine' ); ?>
                                <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                            </a>
                            <?php else : ?>
                            <a href="<?php the_permalink(); ?>" class="btn btn--outline btn--sm">
                                <?php esc_html_e( 'عرض التفاصيل', 'arabic-magazine' ); ?>
                                <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>

            <?php am_pagination(); ?>

        <?php else : ?>
            <!-- Editorial Starter Packets -->
            <div class="grid grid--2" style="gap:var(--sp-6);">
                <?php foreach ( $sample_packets as $packet ) : ?>
                <article class="am-packet-card am-packet-card--horizontal">
                    <div class="am-packet-card__thumb">
                        <div class="am-packet-card__placeholder">
                            <span class="am-packet-card__icon" aria-hidden="true">📦</span>
                            <span class="am-packet-card__format-tag"><?php echo esc_html( $packet['format'] ); ?></span>
                        </div>
                    </div>
                    <div class="am-packet-card__body">
                        <div class="am-packet-card__meta">
                            <span class="am-badge am-badge--category"><?php echo esc_html( $packet['category'] ); ?></span>
                            <span class="am-card__date"><?php echo esc_html( $packet['size'] ); ?></span>
                            <span class="am-card__date"><?php echo esc_html( $packet['date'] ); ?></span>
                        </div>
                        <h2 class="am-packet-card__title">
                            <?php echo esc_html( $packet['title'] ); ?>
                        </h2>
                        <p class="am-packet-card__desc">
                            <?php echo esc_html( $packet['desc'] ); ?>
                        </p>
                        <div class="am-packet-card__action">
                            <a href="<?php echo esc_url( $packet['link'] ); ?>" class="btn btn--primary btn--sm" onclick="alert('<?php echo esc_js( __( 'جاري تجهيز رابط التحميل...', 'arabic-magazine' ) ); ?>'); return false;">
                                <?php esc_html_e( 'تحميل الحزمة', 'arabic-magazine' ); ?> (<?php echo esc_html( $packet['format'] ); ?>)
                                <?php echo am_icon( 'arrow', 'icon-flip' ); ?>
                            </a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>
