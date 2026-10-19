<?php
/**
 * Template Name: About Us Page
 * Template Post Type: page
 *
 * من نحن — About the magazine
 *
 * @package ArabicMagazine
 */

get_header();

while ( have_posts() ) :
    the_post();
?>

<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current"><?php the_title(); ?></span>
        </nav>
        <h1><?php the_title(); ?></h1>
    </div>
</div>

<div class="section">
    <div class="container">
        <div style="display:grid;grid-template-columns:1fr 300px;gap:var(--sp-12);align-items:start;">

            <!-- Main content -->
            <div class="am-article__content">
                <?php if ( has_post_thumbnail() ) : ?>
                <figure style="margin-bottom:var(--sp-10);border-radius:var(--radius-lg);overflow:hidden;">
                    <?php the_post_thumbnail( 'am-hero', [ 'alt' => get_the_title() ] ); ?>
                </figure>
                <?php endif; ?>

                <?php the_content(); ?>
            </div>

            <!-- Contact sidebar -->
            <aside style="position:sticky;top:calc(72px + var(--sp-6));" aria-label="<?php esc_attr_e( 'معلومات التواصل', 'arabic-magazine' ); ?>">
                <div class="am-sidebar-widget">
                    <h3 class="widget-title"><?php esc_html_e( 'تواصل معنا', 'arabic-magazine' ); ?></h3>
                    <ul style="display:flex;flex-direction:column;gap:var(--sp-4);font-size:var(--fs-sm);">
                        <?php
                        $contact_email = get_theme_mod( 'am_contact_email', get_option( 'admin_email' ) );
                        $contact_phone = get_theme_mod( 'am_contact_phone', '' );
                        $contact_addr  = get_theme_mod( 'am_contact_address', '' );
                        ?>
                        <?php if ( $contact_email ) : ?>
                        <li>
                            <strong style="display:block;color:var(--clr-text-3);font-size:var(--fs-xs);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px;">
                                <?php esc_html_e( 'البريد الإلكتروني', 'arabic-magazine' ); ?>
                            </strong>
                            <a href="mailto:<?php echo esc_attr( $contact_email ); ?>" style="color:var(--clr-accent);">
                                <?php echo esc_html( $contact_email ); ?>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ( $contact_phone ) : ?>
                        <li>
                            <strong style="display:block;color:var(--clr-text-3);font-size:var(--fs-xs);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px;">
                                <?php esc_html_e( 'الهاتف', 'arabic-magazine' ); ?>
                            </strong>
                            <a href="tel:<?php echo esc_attr( $contact_phone ); ?>" style="color:var(--clr-accent);">
                                <?php echo esc_html( $contact_phone ); ?>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ( $contact_addr ) : ?>
                        <li>
                            <strong style="display:block;color:var(--clr-text-3);font-size:var(--fs-xs);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px;">
                                <?php esc_html_e( 'العنوان', 'arabic-magazine' ); ?>
                            </strong>
                            <address style="font-style:normal;color:var(--clr-text-2);line-height:var(--lh-base);">
                                <?php echo nl2br( esc_html( $contact_addr ) ); ?>
                            </address>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="am-sidebar-widget" style="background:var(--clr-accent-lt);border-color:var(--clr-accent);">
                    <h3 class="widget-title" style="color:var(--clr-accent-dk);"><?php esc_html_e( 'اشترك في المجلة', 'arabic-magazine' ); ?></h3>
                    <p class="text-sm" style="margin-bottom:var(--sp-4);"><?php esc_html_e( 'احصل على نسختك من كل عدد مباشرة إلى عنوانك.', 'arabic-magazine' ); ?></p>
                    <a href="<?php echo esc_url( home_url( '/subscriptions/' ) ); ?>" class="btn btn--primary btn--sm">
                        <?php esc_html_e( 'اشترك الآن', 'arabic-magazine' ); ?>
                    </a>
                </div>
            </aside>

        </div>
    </div>
</div>

<?php
endwhile;
get_footer();
?>
