<?php
/**
 * The header template
 *
 * @package ArabicMagazine
 */
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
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

            <div class="am-header__contribute">
                <a href="<?php echo esc_url( am_public_url( 'submit-article' ) ); ?>">
                    <?php echo am_icon( 'edit' ); ?>
                    <?php esc_html_e( 'أرسل مقالك', 'arabic-magazine' ); ?>
                </a>
            </div>

            <!-- Logo -->
            <div class="am-header__logo">
                <?php if ( has_custom_logo() ) : ?>
                    <?php the_custom_logo(); ?>
                <?php else : ?>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="am-header__logo-text" rel="home">
                        <span class="am-header__site-name"><?php bloginfo( 'name' ); ?></span>
                        <?php if ( get_bloginfo( 'description' ) ) : ?>
                            <span class="am-header__site-tagline"><?php bloginfo( 'description' ); ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            </div>
            <!-- Header actions -->
            <div class="am-header__actions">
                <!-- Search -->
                <button
                    class="am-search-btn"
                    id="am-search-toggle" type="button"
                    aria-label="<?php esc_attr_e( 'بحث', 'arabic-magazine' ); ?>"
                    aria-expanded="false"
                    aria-controls="am-search-bar"
                >
                    <?php echo am_icon( 'search' ); ?>
                </button>

                <!-- Subscribe CTA -->
                <a href="<?php echo esc_url( am_public_url( 'subscriptions' ) ); ?>"
                   class="btn btn--primary btn--sm"
                   id="header-subscribe-btn">
                    <?php esc_html_e( 'اشترك الآن', 'arabic-magazine' ); ?>
                </a>

                <!-- Mobile menu button -->
                <button
                    class="am-menu-btn"
                    id="am-menu-btn" type="button"
                    aria-label="<?php esc_attr_e( 'فتح القائمة', 'arabic-magazine' ); ?>"
                    aria-expanded="false"
                    aria-controls="am-mobile-nav"
                >
                    <?php echo am_icon( 'menu' ); ?>
                </button>
            </div>

        </div><!-- /.am-header__inner -->
    </div><!-- /.container -->
    <div class="am-header__nav-row"><div class="container">
            <!-- Primary navigation -->
            <nav class="am-nav" id="am-primary-nav" aria-label="<?php esc_attr_e( 'القائمة الرئيسية', 'arabic-magazine' ); ?>">
                <?php
                wp_nav_menu( [
                    'theme_location' => 'primary',
                    'menu_id'        => 'am-desktop-menu',
                    'menu_class'     => 'am-nav__list',
                    'container'      => false,
                    'fallback_cb'    => 'am_fallback_nav',
                ] );
                ?>
            </nav>

    </div></div>

    <!-- Search bar -->
    <div class="am-search-bar" id="am-search-bar" aria-hidden="true" inert>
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
<div class="am-mobile-nav" id="am-mobile-nav" role="dialog" aria-modal="true" aria-hidden="true" inert aria-label="<?php esc_attr_e( 'القائمة', 'arabic-magazine' ); ?>">
    <div class="am-mobile-nav__overlay" tabindex="-1"></div>
    <div class="am-mobile-nav__panel">
        <div class="am-mobile-nav__header">
            <div class="am-header__site-name"><?php bloginfo( 'name' ); ?></div>
            <button class="am-mobile-nav__close" type="button" aria-label="<?php esc_attr_e( 'إغلاق القائمة', 'arabic-magazine' ); ?>">
                <?php echo am_icon( 'close' ); ?>
            </button>
        </div>

        <?php
        wp_nav_menu( [
            'theme_location' => 'primary',
            'menu_id'        => 'am-drawer-menu',
            'menu_class'     => 'am-mobile-nav__list',
            'container'      => false,
            'fallback_cb'    => 'am_fallback_nav',
        ] );
        ?>

        <div class="am-mobile-nav__actions">
            <a href="<?php echo esc_url( am_public_url( 'subscriptions' ) ); ?>" class="btn btn--primary">
                <?php esc_html_e( 'اشترك في المجلة', 'arabic-magazine' ); ?>
            </a>
            <a href="<?php echo esc_url( am_public_url( 'submit-article' ) ); ?>" class="btn btn--outline">
                <?php esc_html_e( 'أرسل مقالك', 'arabic-magazine' ); ?>
            </a>
        </div>
    </div>
</div><!-- /.am-mobile-nav -->

<main id="main-content" class="am-main">
