<?php
/**
 * The footer template
 *
 * @package ArabicMagazine
 */
?>

</main><!-- /#main-content -->

<!-- Back to top -->
<button
    id="back-to-top"
    aria-label="<?php esc_attr_e( 'العودة إلى الأعلى', 'arabic-magazine' ); ?>"
    style="position:fixed;bottom:var(--sp-6);left:var(--sp-6);z-index:50;width:44px;height:44px;border-radius:50%;background:var(--clr-accent);color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-lg);opacity:0;pointer-events:none;transition:opacity 250ms ease;"
>
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
</button>

<!-- ═══════ FOOTER ═══════ -->
<footer class="am-footer" id="am-footer" role="contentinfo">
    <div class="container">
        <div class="am-footer__grid">

            <!-- Brand column -->
            <div class="am-footer__brand">
                <div class="am-header__site-name" style="margin-bottom:var(--sp-4);">
                    <?php bloginfo( 'name' ); ?>
                </div>
                <?php if ( get_bloginfo( 'description' ) ) : ?>
                <p class="am-footer__desc"><?php bloginfo( 'description' ); ?></p>
                <?php endif; ?>

                <?php
                // Social links from footer nav
                if ( has_nav_menu( 'social' ) ) :
                ?>
                <nav class="am-footer__social" aria-label="<?php esc_attr_e( 'روابط التواصل الاجتماعي', 'arabic-magazine' ); ?>">
                    <?php
                    wp_nav_menu( [
                        'theme_location' => 'social',
                        'container'      => false,
                        'link_before'    => '<span class="sr-only">',
                        'link_after'     => '</span>',
                        'depth'          => 1,
                        'fallback_cb'    => false,
                    ] );
                    ?>
                </nav>
                <?php else : ?>
                <!-- Default social placeholder links -->
                <div class="am-footer__social" aria-label="<?php esc_attr_e( 'روابط التواصل الاجتماعي', 'arabic-magazine' ); ?>">
                    <?php
                    $socials = [
                        'تويتر'    => '#',
                        'فيسبوك'  => '#',
                        'يوتيوب'  => '#',
                        'إنستغرام' => '#',
                    ];
                    foreach ( $socials as $name => $url ) :
                    ?>
                    <a href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $name ); ?>">
                        <?php echo mb_substr( $name, 0, 1 ); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div><!-- /.am-footer__brand -->

            <!-- Widget area 1 -->
            <div class="am-footer__col">
                <?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
                    <?php dynamic_sidebar( 'footer-1' ); ?>
                <?php else : ?>
                    <h3 class="am-footer__col-title"><?php esc_html_e( 'روابط سريعة', 'arabic-magazine' ); ?></h3>
                    <ul class="am-footer__links">
                        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/articles/' ) ); ?>"><?php esc_html_e( 'المقالات', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/updates/' ) ); ?>"><?php esc_html_e( 'المستجدات', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php esc_html_e( 'الفعاليات', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'من نحن', 'arabic-magazine' ); ?></a></li>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Widget area 2 -->
            <div class="am-footer__col">
                <?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
                    <?php dynamic_sidebar( 'footer-2' ); ?>
                <?php else : ?>
                    <h3 class="am-footer__col-title"><?php esc_html_e( 'الاشتراك', 'arabic-magazine' ); ?></h3>
                    <ul class="am-footer__links">
                        <li><a href="<?php echo esc_url( home_url( '/subscriptions/' ) ); ?>"><?php esc_html_e( 'اشترك الآن', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/subscriptions/#plans' ) ); ?>"><?php esc_html_e( 'خطط الاشتراك', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/submit-article/' ) ); ?>"><?php esc_html_e( 'إرسال مقال', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/issues/' ) ); ?>"><?php esc_html_e( 'أعداد المجلة', 'arabic-magazine' ); ?></a></li>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Widget area 3 / Contact -->
            <div class="am-footer__col">
                <?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
                    <?php dynamic_sidebar( 'footer-3' ); ?>
                <?php else : ?>
                    <h3 class="am-footer__col-title"><?php esc_html_e( 'تواصل معنا', 'arabic-magazine' ); ?></h3>
                    <ul class="am-footer__links">
                        <li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'من نحن', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'سياسة الخصوصية', 'arabic-magazine' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>"><?php esc_html_e( 'الشروط والأحكام', 'arabic-magazine' ); ?></a></li>
                        <?php
                        $email = get_option( 'admin_email' );
                        if ( $email ) :
                        ?>
                        <li><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>

        </div><!-- /.am-footer__grid -->

        <!-- Bottom bar -->
        <div class="am-footer__bottom">
            <p>
                &copy; <?php echo date_i18n( 'Y' ); ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>.
                <?php esc_html_e( 'جميع الحقوق محفوظة.', 'arabic-magazine' ); ?>
            </p>
            <div style="display:flex;gap:var(--sp-4);flex-wrap:wrap;justify-content:center;">
                <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'الخصوصية', 'arabic-magazine' ); ?></a>
                <a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>"><?php esc_html_e( 'الشروط', 'arabic-magazine' ); ?></a>
            </div>
        </div>
    </div><!-- /.container -->
</footer><!-- /.am-footer -->

<?php wp_footer(); ?>
</body>
</html>
