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
define( 'AM_VERSION',   '1.3.0' );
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

    // Publication design system. Loaded after the existing component styles;
    // the Customizer's accent variables remain on am-main.
    wp_enqueue_style(
        'am-editorial',
        AM_URI . '/assets/css/editorial.css',
        [ 'am-main' ],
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
        'menu'           => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
        'close'          => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
        'search'         => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
        'arrow'          => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>',
        'calendar'       => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'user'           => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'tag'            => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
        'chevron'        => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>',
        'map-pin'        => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
        'book'           => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>',
        'file-text'      => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
        'inbox'          => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>',
        'flag'           => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>',
        'check'          => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
        'check-circle'   => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
        'x-circle'       => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        'newspaper'      => '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
        'megaphone'      => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 11 18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>',
        'building'       => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="21" x2="21" y2="21"/><line x1="4" y1="10" x2="20" y2="10"/><polyline points="12 3 2 10 22 10 12 3"/><line x1="6" y1="10" x2="6" y2="21"/><line x1="10" y1="10" x2="10" y2="21"/><line x1="14" y1="10" x2="14" y2="21"/><line x1="18" y1="10" x2="18" y2="21"/></svg>',
        'zap'            => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
        'credit-card'    => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
        'graduation-cap' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>',
        'edit'           => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
        'clock'          => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        'mail'           => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>',
        'alert-circle'   => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
        'paperclip'      => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>',
        'ruler'          => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.3 8.7 8.7 21.3c-.4.4-1 .4-1.4 0l-6-6c-.4-.4-.4-1 0-1.4L13.9 1.3c.4-.4 1-.4 1.4 0l6 6c.4.4.4 1 0 1.4Z"/><path d="m14.5 3.5 1.5 1.5"/><path d="m11.5 6.5 1.5 1.5"/><path d="m8.5 9.5 1.5 1.5"/><path d="m5.5 12.5 1.5 1.5"/></svg>',
        'upload'         => '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>',
        'trash'          => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
    ];

    $classes = 'am-icon' . ( $class ? ' ' . esc_attr( $class ) : '' );
    return isset( $icons[ $name ] ) ? '<span class="' . $classes . '">' . $icons[ $name ] . '</span>' : '';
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
        'author'           => [ '@type' => 'Person', 'name' => am_article_writer( get_the_ID() ) ],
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
function am_pagination( $args = [] ) {
    $links = paginate_links( array_merge( [
        'type'      => 'array',
        'prev_text' => is_rtl() ? am_icon( 'arrow', 'icon-flip' ) . __( 'السابق', 'arabic-magazine' ) : am_icon( 'arrow', 'icon-flip' ) . __( 'Previous', 'arabic-magazine' ),
        'next_text' => is_rtl() ? __( 'التالي', 'arabic-magazine' ) . am_icon( 'arrow' ) : __( 'Next', 'arabic-magazine' ) . am_icon( 'arrow' ),
    ], $args ) );
    if ( $links ) {
        echo '<nav class="am-pagination" aria-label="' . esc_attr__( 'تنقل بين الصفحات', 'arabic-magazine' ) . '"><ul class="am-pagination__list">';
        foreach ( $links as $link ) {
            echo '<li class="am-pagination__item">' . $link . '</li>';
        }
        echo '</ul></nav>';
    }
}

// ─── Public magazine article metadata ────────────────────────────────────────
function am_article_types() {
    return [
        'poetry' => 'قصيدة',
        'short-story' => 'قصة قصيرة',
        'essay' => 'مقالة',
        'serialized-novel' => 'رواية مسلسلة',
        'interview' => 'حوار',
        'criticism-review' => 'نقد ومراجعات',
    ];
}

function am_article_writer( $post_id = 0 ) {
    $post_id = $post_id ?: get_the_ID();
    $writer = get_post_meta( $post_id, '_am_writer_name', true );
    return '' !== $writer ? $writer : get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) );
}

function am_article_type_label( $post_id = 0 ) {
    $types = am_article_types();
    $type = get_post_meta( $post_id ?: get_the_ID(), '_am_content_type', true );
    return $types[$type] ?? '';
}

function am_article_type_badge( $post_id = 0 ) {
    $type = get_post_meta( $post_id ?: get_the_ID(), '_am_content_type', true );
    $types = am_article_types();
    if ( ! isset( $types[$type] ) ) return '';
    return '<a class="am-article-type-badge" href="' . esc_url( add_query_arg( 'article_type', $type, am_public_url( 'articles' ) ) ) . '">' . esc_html( $types[$type] ) . '</a>';
}

// ─── Category badge helper ────────────────────────────────────────────────────
function am_category_badge( $post_id = null ) {
    $cats = get_the_category( $post_id );
    if ( empty( $cats ) ) return '';
    $cat = $cats[0];
    return '<a href="' . esc_url( add_query_arg( 'article_category', $cat->term_id, am_public_url( 'articles' ) ) ) . '" class="am-badge am-badge--category" rel="category">' . esc_html( $cat->name ) . '</a>';
}

// ─── Reading time estimate (Arabic words) ─────────────────────────────────────
function am_reading_time( $post_id = null ) {
    $content    = get_post_field( 'post_content', $post_id );
    $word_count = preg_match_all( '/[\p{L}\p{N}]+/u', wp_strip_all_tags( $content ) );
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


// Resolve real WordPress page permalinks, including the site's legacy aliases.
function am_public_url( $slug ) {
    if ( 'articles' === $slug && get_option( 'page_for_posts' ) ) {
        return get_permalink( (int) get_option( 'page_for_posts' ) );
    }
    $aliases = [
        'articles' => [ 'mag-articles' ],
        'issues' => [ 'packets', 'resources' ],
        'subscriptions' => [ 'subscription', 'subscribe' ],
        'submit-article' => [ 'submit', 'article-submission' ],
        'updates' => [ 'update', 'announcements' ],
        'events' => [ 'event' ],
        'about' => [ 'about-us' ],
    ];
    foreach ( array_merge( [ $slug ], $aliases[ $slug ] ?? [] ) as $path ) {
        $page = get_page_by_path( $path, OBJECT, 'page' );
        if ( $page && 'publish' === $page->post_status ) {
            return get_permalink( $page );
        }
    }
    return home_url( '/' . $slug . '/' );
}

// Never use a sample issue artwork for a real issue without a cover.
function am_issue_cover( $issue ) {
    if ( ! empty( $issue->cover_image_id ) ) {
        $url = wp_get_attachment_image_url( $issue->cover_image_id, 'large' );
        if ( $url ) {
            return $url;
        }
    }
    return ! empty( $issue->cover_image_url ) ? $issue->cover_image_url : '';
}

function am_fallback_nav( $args = [] ) {
    $items = [
        '' => __( 'الرئيسية', 'arabic-magazine' ),
        'articles' => __( 'المقالات', 'arabic-magazine' ),
        'issues' => __( 'أعداد المجلة', 'arabic-magazine' ),
        'updates' => __( 'المستجدات', 'arabic-magazine' ),
        'events' => __( 'الفعاليات', 'arabic-magazine' ),
        'about' => __( 'من نحن', 'arabic-magazine' ),
    ];
    $args = (array) $args;
    $html = '<ul class="' . esc_attr( $args['menu_class'] ?? 'am-nav__list' ) . '">';
    foreach ( $items as $slug => $label ) {
        $url = $slug ? am_public_url( $slug ) : home_url( '/' );
        $active = $slug ? ( is_page() && get_permalink( get_queried_object_id() ) === $url ) || ( 'articles' === $slug && ( is_home() || is_singular( 'post' ) || is_category() || is_tag() ) ) : is_front_page();
        $html .= '<li' . ( $active ? ' class="current-menu-item"' : '' ) . '><a href="' . esc_url( $url ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
    }
    $html .= '</ul>';
    if ( isset( $args['echo'] ) && ! $args['echo'] ) {
        return $html;
    }
    echo $html; // All dynamic values are escaped above.
}

require_once AM_DIR . '/inc/site-setup.php';

// Payment instructions must be explicitly configured and confirmed before
// accepting applications; never display the plugin's demonstration defaults.
function am_public_upi_id() {
    $saved = get_option( 'am_pricing_settings', [] );
    $upi = is_array( $saved ) ? trim( (string) ( $saved['upi_id'] ?? '' ) ) : '';
    return get_theme_mod( 'am_public_payments_enabled', false ) && preg_match( '/^[a-z0-9._-]+@[a-z0-9.-]+$/i', $upi ) ? $upi : '';
}
function am_public_subscription_ready( $plans ) {
    $terms = get_page_by_path( 'terms', OBJECT, 'page' );
    return class_exists( 'AM_Subscriptions' ) && ! empty( $plans ) && am_public_upi_id() &&
        $terms && 'publish' === $terms->post_status;
}
