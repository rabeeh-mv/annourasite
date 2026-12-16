<?php
/**
 * Theme Customizer — Arabic Magazine
 *
 * Provides non-technical staff with safe, configurable options
 * for contact details, accent colour, and social links.
 *
 * @package ArabicMagazine
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register Customizer settings, sections, and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function am_customizer_register( WP_Customize_Manager $wp_customize ) {

    // ── Panel: Magazine Settings ────────────────────────────────────────────
    $wp_customize->add_panel( 'am_magazine', [
        'title'       => __( 'Magazine Settings', 'arabic-magazine' ),
        'description' => __( 'Configure magazine contact details, branding, and social links.', 'arabic-magazine' ),
        'priority'    => 130,
    ] );

    // ─────────────────────────────────────────────────────────────
    // Section: Contact Information
    // ─────────────────────────────────────────────────────────────
    $wp_customize->add_section( 'am_contact', [
        'panel'    => 'am_magazine',
        'title'    => __( 'Contact Information', 'arabic-magazine' ),
        'priority' => 10,
    ] );

    // Contact email
    $wp_customize->add_setting( 'am_contact_email', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_email',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'am_contact_email', [
        'section'     => 'am_contact',
        'label'       => __( 'Contact Email', 'arabic-magazine' ),
        'description' => __( 'Displayed on the About page and footer.', 'arabic-magazine' ),
        'type'        => 'email',
    ] );

    // Contact phone
    $wp_customize->add_setting( 'am_contact_phone', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'am_contact_phone', [
        'section' => 'am_contact',
        'label'   => __( 'Contact Phone', 'arabic-magazine' ),
        'type'    => 'tel',
    ] );

    // Contact address
    $wp_customize->add_setting( 'am_contact_address', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_textarea_field',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'am_contact_address', [
        'section' => 'am_contact',
        'label'   => __( 'Contact Address', 'arabic-magazine' ),
        'type'    => 'textarea',
    ] );

    // ─────────────────────────────────────────────────────────────
    // Section: Social Links
    // ─────────────────────────────────────────────────────────────
    $wp_customize->add_section( 'am_social', [
        'panel'    => 'am_magazine',
        'title'    => __( 'Social Media Links', 'arabic-magazine' ),
        'priority' => 20,
    ] );

    $social_networks = [
        'twitter'   => __( 'Twitter / X URL', 'arabic-magazine' ),
        'facebook'  => __( 'Facebook URL', 'arabic-magazine' ),
        'instagram' => __( 'Instagram URL', 'arabic-magazine' ),
        'youtube'   => __( 'YouTube URL', 'arabic-magazine' ),
        'whatsapp'  => __( 'WhatsApp URL', 'arabic-magazine' ),
        'telegram'  => __( 'Telegram URL', 'arabic-magazine' ),
    ];

    foreach ( $social_networks as $key => $label ) {
        $wp_customize->add_setting( 'am_social_' . $key, [
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( 'am_social_' . $key, [
            'section' => 'am_social',
            'label'   => $label,
            'type'    => 'url',
        ] );
    }

    // ─────────────────────────────────────────────────────────────
    // Section: Brand / Accent Colour
    // ─────────────────────────────────────────────────────────────
    $wp_customize->add_section( 'am_brand', [
        'panel'    => 'am_magazine',
        'title'    => __( 'Brand Colour', 'arabic-magazine' ),
        'priority' => 30,
    ] );

    $wp_customize->add_setting( 'am_accent_color', [
        'default'           => '#a24e2d',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'am_accent_color', [
        'section'     => 'am_brand',
        'label'       => __( 'Accent Colour', 'arabic-magazine' ),
        'description' => __( 'Main brand colour used for links, badges, buttons, and highlights.', 'arabic-magazine' ),
    ] ) );

    $wp_customize->add_section( 'am_payments', [
        'panel' => 'am_magazine',
        'title' => __( 'Public payments', 'arabic-magazine' ),
        'priority' => 35,
    ] );
    $wp_customize->add_setting( 'am_public_payments_enabled', [
        'default' => false,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ] );
    $wp_customize->add_control( 'am_public_payments_enabled', [
        'section' => 'am_payments',
        'label' => __( 'Enable public subscription payments', 'arabic-magazine' ),
        'description' => __( 'Enable only after verifying the saved UPI ID in Magazine Manager, activating real plans, publishing subscription terms, and testing the workflow.', 'arabic-magazine' ),
        'type' => 'checkbox',
    ] );

    // ─────────────────────────────────────────────────────────────
    // Section: Subscription CTA text (home page)
    // ─────────────────────────────────────────────────────────────
    $wp_customize->add_section( 'am_cta', [
        'panel'    => 'am_magazine',
        'title'    => __( 'Subscription CTA', 'arabic-magazine' ),
        'priority' => 40,
    ] );

    $wp_customize->add_setting( 'am_cta_heading', [
        'default'           => __( 'اشترك في المجلة', 'arabic-magazine' ),
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'am_cta_heading', [
        'section' => 'am_cta',
        'label'   => __( 'CTA Heading', 'arabic-magazine' ),
        'type'    => 'text',
    ] );

    $wp_customize->add_setting( 'am_cta_text', [
        'default'           => __( 'احصل على نسختك من كل عدد. تصفح خطط الاشتراك واختر ما يناسبك.', 'arabic-magazine' ),
        'sanitize_callback' => 'sanitize_textarea_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'am_cta_text', [
        'section' => 'am_cta',
        'label'   => __( 'CTA Body Text', 'arabic-magazine' ),
        'type'    => 'textarea',
    ] );

    $wp_customize->add_setting( 'am_cta_button_label', [
        'default'           => __( 'تعرف على خطط الاشتراك', 'arabic-magazine' ),
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'am_cta_button_label', [
        'section' => 'am_cta',
        'label'   => __( 'CTA Button Label', 'arabic-magazine' ),
        'type'    => 'text',
    ] );
}
add_action( 'customize_register', 'am_customizer_register' );

/**
 * Output dynamic CSS from Customizer settings.
 * Uses wp_add_inline_style for proper caching.
 */
function am_customizer_css() {
    $accent = get_theme_mod( 'am_accent_color', '#a24e2d' );
    if ( '#a24e2d' === $accent ) {
        return; // Nothing to override — default is already in main.css
    }

    // Simple dark/light variants (approximate)
    $accent_dk = am_adjust_color_lightness( $accent, -20 );
    $accent_lt = am_adjust_color_lightness( $accent, 85, true );

    $css = "
        :root {
            --clr-accent:    {$accent};
            --clr-accent-dk: {$accent_dk};
            --clr-accent-lt: {$accent_lt};
        }
    ";

    wp_add_inline_style( 'am-main', $css );
}
add_action( 'wp_enqueue_scripts', 'am_customizer_css', 20 );

/**
 * Postmessage JS for live preview of text settings.
 */
function am_customizer_preview_js() {
    wp_enqueue_script(
        'am-customizer-preview',
        AM_URI . '/assets/js/customizer-preview.js',
        [ 'customize-preview' ],
        AM_VERSION,
        true
    );
}
add_action( 'customize_preview_init', 'am_customizer_preview_js' );

/**
 * Lighten or darken a hex colour by percentage.
 *
 * @param string $hex       Hex colour.
 * @param int    $percent   Amount to shift (negative = darker, positive = lighter).
 * @param bool   $pastel    If true, creates a very light tint.
 * @return string Modified hex.
 */
function am_adjust_color_lightness( $hex, $percent, $pastel = false ) {
    $hex = ltrim( $hex, '#' );
    if ( strlen( $hex ) === 3 ) {
        $hex = str_repeat( substr( $hex, 0, 1 ), 2 )
             . str_repeat( substr( $hex, 1, 1 ), 2 )
             . str_repeat( substr( $hex, 2, 1 ), 2 );
    }

    $r = hexdec( substr( $hex, 0, 2 ) );
    $g = hexdec( substr( $hex, 2, 2 ) );
    $b = hexdec( substr( $hex, 4, 2 ) );

    if ( $pastel ) {
        // Mix with white (255,255,255) by $percent %
        $factor = absint( $percent ) / 100;
        $r = (int) round( $r + ( 255 - $r ) * $factor );
        $g = (int) round( $g + ( 255 - $g ) * $factor );
        $b = (int) round( $b + ( 255 - $b ) * $factor );
    } else {
        $r = max( 0, min( 255, (int) round( $r + 2.55 * $percent ) ) );
        $g = max( 0, min( 255, (int) round( $g + 2.55 * $percent ) ) );
        $b = max( 0, min( 255, (int) round( $b + 2.55 * $percent ) ) );
    }

    return sprintf( '#%02x%02x%02x', $r, $g, $b );
}

