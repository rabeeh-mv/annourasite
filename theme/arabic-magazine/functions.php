<?php
/**
 * Arabic Magazine Theme Functions
 *
 * @package ArabicMagazine
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ─── Theme constants ──────────────────────────────────────────────────────────
define( 'AM_VERSION',   '1.0.0' );
define( 'AM_DIR',       get_template_directory() );
define( 'AM_URI',       get_template_directory_uri() );

// ─── Theme setup ─────────────────────────────────────────────────────────────
function am_setup() {
    // Language support
    load_theme_textdomain( 'arabic-magazine', AM_DIR . '/languages' );

    // Document title tag
    add_theme_support( 'title-tag' );

    // Post thumbnails
    add_theme_support( 'post-thumbnails' );
    add_image_size( 'am-hero',      1200, 630,  true );
    add_image_size( 'am-card',       600, 400,  true );
    add_image_size( 'am-card-sm',    400, 266,  true );
    add_image_size( 'am-issue',      480, 640,  true ); // portrait cover
    add_image_size( 'am-event',      800, 450,  true );

    // HTML5 markup
    add_theme_support( 'html5', [
        'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script',
    ] );

    // Automatic feed links
    add_theme_support( 'automatic-feed-links' );

    // Custom logo
    add_theme_support( 'custom-logo', [
        'height'      => 80,
        'width'       => 200,
        'flex-height' => true,
        'flex-width'  => true,
    ] );

    // Selective refresh for widgets
    add_theme_support( 'customize-selective-refresh-widgets' );

    // Block editor
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'assets/css/editor.css' );

    // Menus
    register_nav_menus( [
        'primary'  => __( 'القائمة الرئيسية', 'arabic-magazine' ),
        'footer'   => __( 'قائمة التذييل', 'arabic-magazine' ),
        'social'   => __( 'روابط التواصل الاجتماعي', 'arabic-magazine' ),
    ] );
}
add_action( 'after_setup_theme', 'am_setup' );

// ─── Content width ────────────────────────────────────────────────────────────
function am_content_width() {
    $GLOBALS['content_width'] = apply_filters( 'am_content_width', 780 );
}
add_action( 'after_setup_theme', 'am_content_width', 0 );

// ─── Enqueue assets ───────────────────────────────────────────────────────────
function am_enqueue_assets() {
    // Google Fonts — Amiri, IBM Plex Sans Arabic, Noto Naskh Arabic + Inter
    wp_enqueue_style(
        'am-fonts',
        'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&family=Noto+Naskh+Arabic:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap',
        [],
        null
    );

    // Main stylesheet
    wp_enqueue_style(
        'am-main',
        AM_URI . '/assets/css/main.css',
        [ 'am-fonts' ],
        AM_VERSION
    );

    // RTL: WordPress loads this automatically when locale is RTL
    // Our main.css is written RTL-first so no separate RTL override needed.

    // Main script
    wp_enqueue_script(
        'am-main',
        AM_URI . '/assets/js/main.js',
        [],
        AM_VERSION,
        true
    );

    // Inline script: pass PHP data to JS
    wp_localize_script( 'am-main', 'amData', [
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'am_nonce' ),
        'homeUrl' => home_url( '/' ),
        'isRtl'   => is_rtl() ? 'true' : 'false',
    ] );

    // Comment reply script
    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'am_enqueue_assets' );

// ─── Widget areas ─────────────────────────────────────────────────────────────
function am_register_sidebars() {
    $defaults = [
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ];

    register_sidebar( array_merge( $defaults, [
        'name'        => __( 'الشريط الجانبي للمقالات', 'arabic-magazine' ),
        'id'          => 'sidebar-articles',
        'description' => __( 'يظهر في صفحة المقالات والمقال المفرد', 'arabic-magazine' ),
    ] ) );

    register_sidebar( array_merge( $defaults, [
        'name'        => __( 'تذييل - العمود الأول', 'arabic-magazine' ),
        'id'          => 'footer-1',
        'description' => __( 'العمود الأول في التذييل', 'arabic-magazine' ),
    ] ) );

    register_sidebar( array_merge( $defaults, [
        'name'        => __( 'تذييل - العمود الثاني', 'arabic-magazine' ),
        'id'          => 'footer-2',
        'description' => __( 'العمود الثاني في التذييل', 'arabic-magazine' ),
    ] ) );

    register_sidebar( array_merge( $defaults, [
        'name'        => __( 'تذييل - العمود الثالث', 'arabic-magazine' ),
        'id'          => 'footer-3',
        'description' => __( 'العمود الثالث في التذييل', 'arabic-magazine' ),
    ] ) );
}
add_action( 'widgets_init', 'am_register_sidebars' );

// ─── Custom excerpt length and more ───────────────────────────────────────────
function am_excerpt_length( $length ) {
    return is_admin() ? $length : 25;
}
add_filter( 'excerpt_length', 'am_excerpt_length' );

function am_excerpt_more( $more ) {
    return is_admin() ? $more : '&hellip;';
}
add_filter( 'excerpt_more', 'am_excerpt_more' );

// ─── Body classes ─────────────────────────────────────────────────────────────
function am_body_classes( $classes ) {
    if ( is_singular() ) {
        $classes[] = 'am-singular';
    }
    if ( is_front_page() ) {
        $classes[] = 'am-front-page';
    }
    if ( has_post_thumbnail() ) {
        $classes[] = 'has-featured-image';
    }
    return $classes;
}
add_filter( 'body_class', 'am_body_classes' );

// ─── Page title helper ────────────────────────────────────────────────────────
function am_page_title() {
    if ( is_front_page() ) {
        return get_bloginfo( 'name' );
    } elseif ( is_home() ) {
        return __( 'المقالات', 'arabic-magazine' );
    } elseif ( is_archive() ) {
        return get_the_archive_title();
    } elseif ( is_search() ) {
        /* translators: %s: search term */
        return sprintf( __( 'نتائج البحث عن: %s', 'arabic-magazine' ), get_search_query() );
    } elseif ( is_404() ) {
        return __( 'الصفحة غير موجودة', 'arabic-magazine' );
    } else {
        return get_the_title();
    }
}

// ─── SVG icon helper ─────────────────────────────────────────────────────────
function am_icon( $name, $class = '' ) {
    $icons = [
        'menu'    => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
        'close'   => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
        'search'  => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
        'arrow'   => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>',
        'calendar'=> '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'user'    => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'tag'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
        'chevron' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>',
    ];

    $cls = $class ? ' class="' . esc_attr( $class ) . '"' : '';
    return isset( $icons[ $name ] ) ? '<span' . $cls . '>' . $icons[ $name ] . '</span>' : '';
}

// ─── Human-friendly Arabic date ───────────────────────────────────────────────
function am_arabic_date( $post_id = null ) {
    $timestamp = $post_id ? get_post_time( 'U', false, $post_id ) : get_the_time( 'U' );
    return date_i18n( get_option( 'date_format' ), $timestamp );
}

// ─── Schema.org: article structured data ─────────────────────────────────────
function am_article_schema() {
    if ( ! is_single() ) return;
    $schema = [
        '@context'         => 'https://schema.org',
        '@type'            => 'Article',
        'headline'         => get_the_title(),
        'datePublished'    => get_the_date( 'c' ),
        'dateModified'     => get_the_modified_date( 'c' ),
        'author'           => [ '@type' => 'Person', 'name' => get_the_author() ],
        'publisher'        => [ '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ],
        'inLanguage'       => 'ar',
    ];
    if ( has_post_thumbnail() ) {
        $schema['image'] = get_the_post_thumbnail_url( null, 'am-hero' );
    }
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'am_article_schema' );

// ─── Search results: limit to posts ───────────────────────────────────────────
function am_search_filter( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
        $query->set( 'post_type', 'post' );
    }
}
add_action( 'pre_get_posts', 'am_search_filter' );

// ─── Pagination helper ────────────────────────────────────────────────────────
function am_pagination() {
    $links = paginate_links( [
        'type'      => 'array',
        'prev_text' => is_rtl() ? am_icon( 'arrow', 'icon-flip' ) . __( 'التالي', 'arabic-magazine' ) : am_icon( 'arrow', 'icon-flip' ) . __( 'Previous', 'arabic-magazine' ),
        'next_text' => is_rtl() ? __( 'السابق', 'arabic-magazine' ) . am_icon( 'arrow' ) : __( 'Next', 'arabic-magazine' ) . am_icon( 'arrow' ),
    ] );
    if ( $links ) {
        echo '<nav class="am-pagination" aria-label="' . esc_attr__( 'تنقل بين الصفحات', 'arabic-magazine' ) . '"><ul class="am-pagination__list">';
        foreach ( $links as $link ) {
            echo '<li class="am-pagination__item">' . $link . '</li>';
        }
        echo '</ul></nav>';
    }
}

// ─── Category badge helper ────────────────────────────────────────────────────
function am_category_badge( $post_id = null ) {
    $cats = get_the_category( $post_id );
    if ( empty( $cats ) ) return '';
    $cat = $cats[0];
    return '<a href="' . esc_url( get_category_link( $cat->term_id ) ) . '" class="am-badge am-badge--category" rel="category">' . esc_html( $cat->name ) . '</a>';
}

// ─── Reading time estimate (Arabic words) ─────────────────────────────────────
function am_reading_time( $post_id = null ) {
    $content    = get_post_field( 'post_content', $post_id );
    $word_count = str_word_count( wp_strip_all_tags( $content ) );
    $minutes    = max( 1, (int) ceil( $word_count / 200 ) );
    /* translators: %d: minutes */
    return sprintf( _n( 'دقيقة واحدة للقراءة', '%d دقائق للقراءة', $minutes, 'arabic-magazine' ), $minutes );
}

// ─── Remove emoji scripts (performance) ──────────────────────────────────────
remove_action( 'wp_head',             'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles',     'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles',  'print_emoji_styles' );

// ─── Security: hide wp-version ────────────────────────────────────────────────
remove_action( 'wp_head', 'wp_generator' );

// ─── Includes ─────────────────────────────────────────────────────────────────
require_once AM_DIR . '/inc/customizer.php';
require_once AM_DIR . '/inc/form-handlers.php';
