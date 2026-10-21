<?php
/**
 * The header template
 *
 * @package ArabicMagazine
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main-content"><?php esc_html_e( 'تخطي إلى المحتوى', 'arabic-magazine' ); ?></a>

<!-- ═══════ HEADER ═══════ -->
<header class="am-header" id="am-header" role="banner">
    <div class="container">
        <div class="am-header__inner">

            <!-- Logo -->
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="am-header__logo" rel="home" aria-label="<?php bloginfo( 'name' ); ?>">
                <?php
                if ( has_custom_logo() ) {
                    the_custom_logo();
                } else {
                ?>
                <div class="am-header__logo-text">
                    <div class="am-header__site-name"><?php bloginfo( 'name' ); ?></div>
                    <?php if ( get_bloginfo( 'description' ) ) : ?>
                    <div class="am-header__site-tagline"><?php bloginfo( 'description' ); ?></div>
                    <?php endif; ?>
                </div>
                <?php } ?>
            </a>

            <!-- Primary navigation -->
            <nav class="am-nav" id="am-primary-nav" aria-label="<?php esc_attr_e( 'القائمة الرئيسية', 'arabic-magazine' ); ?>">
                <?php
                wp_nav_menu( [
                    'theme_location' => 'primary',
                    'menu_class'     => 'am-nav__list',
                    'container'      => false,
                    'fallback_cb'    => 'am_fallback_nav',
                ] );
                ?>
            </nav>

            <!-- Header actions -->
            <div class="am-header__actions">
                <!-- Search -->
                <button
                    class="am-search-btn"
                    id="am-search-toggle"
                    aria-label="<?php esc_attr_e( 'بحث', 'arabic-magazine' ); ?>"
                    aria-expanded="false"
                    aria-controls="am-search-bar"
                >
                    <?php echo am_icon( 'search' ); ?>
                </button>

                <!-- Subscribe CTA -->
                <a href="<?php echo esc_url( get_permalink( get_page_by_path( 'subscriptions' ) ) ?: home_url( '/subscriptions/' ) ); ?>"
                   class="btn btn--primary btn--sm"
                   id="header-subscribe-btn">
                    <?php esc_html_e( 'اشترك الآن', 'arabic-magazine' ); ?>
                </a>

                <!-- Mobile menu button -->
                <button
                    class="am-menu-btn"
                    id="am-menu-btn"
                    aria-label="<?php esc_attr_e( 'فتح القائمة', 'arabic-magazine' ); ?>"
                    aria-expanded="false"
                    aria-controls="am-mobile-nav"
                >
                    <?php echo am_icon( 'menu' ); ?>
                </button>
            </div>

        </div><!-- /.am-header__inner -->
    </div><!-- /.container -->

    <!-- Search bar -->
    <div class="am-search-bar" id="am-search-bar" role="search" aria-hidden="true">
        <div class="container">
            <form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search">
                <label for="am-search-input" class="sr-only"><?php esc_html_e( 'بحث في المقالات', 'arabic-magazine' ); ?></label>
                <input
                    id="am-search-input"
                    type="search"
                    name="s"
                    placeholder="<?php esc_attr_e( 'ابحث في المقالات…', 'arabic-magazine' ); ?>"
                    value="<?php echo esc_attr( get_search_query() ); ?>"
                    autocomplete="off"
                >
                <button type="submit"><?php esc_html_e( 'بحث', 'arabic-magazine' ); ?></button>
            </form>
        </div>
    </div>
</header><!-- /.am-header -->

<!-- ═══════ MOBILE NAV ═══════ -->
<div class="am-mobile-nav" id="am-mobile-nav" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'القائمة', 'arabic-magazine' ); ?>">
    <div class="am-mobile-nav__overlay" tabindex="-1"></div>
    <div class="am-mobile-nav__panel">
        <div class="am-mobile-nav__header">
            <div class="am-header__site-name"><?php bloginfo( 'name' ); ?></div>
            <button class="am-mobile-nav__close" aria-label="<?php esc_attr_e( 'إغلاق القائمة', 'arabic-magazine' ); ?>">
                <?php echo am_icon( 'close' ); ?>
            </button>
        </div>

        <?php
        wp_nav_menu( [
            'theme_location' => 'primary',
            'menu_class'     => 'am-mobile-nav__list',
            'container'      => false,
            'fallback_cb'    => 'am_fallback_nav',
        ] );
        ?>

        <a href="<?php echo esc_url( home_url( '/subscriptions/' ) ); ?>" class="btn btn--primary" style="margin-top:auto;">
            <?php esc_html_e( 'اشترك في المجلة', 'arabic-magazine' ); ?>
        </a>
    </div>
</div><!-- /.am-mobile-nav -->

<main id="main-content" class="am-main">
<?php

/**
 * Fallback navigation when no menu is assigned.
 */
function am_fallback_nav() {
    echo '<ul class="am-nav__list">';
    echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'الرئيسية', 'arabic-magazine' ) . '</a></li>';
    echo '<li><a href="' . esc_url( home_url( '/articles/' ) ) . '">' . esc_html__( 'المقالات', 'arabic-magazine' ) . '</a></li>';
    echo '<li><a href="' . esc_url( home_url( '/issues/' ) ) . '">' . esc_html__( 'أعداد المجلة', 'arabic-magazine' ) . '</a></li>';
    echo '<li><a href="' . esc_url( home_url( '/updates/' ) ) . '">' . esc_html__( 'المستجدات', 'arabic-magazine' ) . '</a></li>';
    echo '<li><a href="' . esc_url( home_url( '/events/' ) ) . '">' . esc_html__( 'الفعاليات', 'arabic-magazine' ) . '</a></li>';
    echo '<li><a href="' . esc_url( home_url( '/about/' ) ) . '">' . esc_html__( 'من نحن', 'arabic-magazine' ) . '</a></li>';
    echo '<li><a href="' . esc_url( home_url( '/subscriptions/' ) ) . '">' . esc_html__( 'الاشتراك', 'arabic-magazine' ) . '</a></li>';
    echo '</ul>';
}
