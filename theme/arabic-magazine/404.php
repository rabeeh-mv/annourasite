<?php
/**
 * 404 Not Found template
 *
 * @package ArabicMagazine
 */

get_header();
?>

<div class="section section--lg">
    <div class="container">
        <div class="am-empty-state">
            <div style="font-size:6rem;margin-bottom:var(--sp-4);line-height:1;" aria-hidden="true">٤٠٤</div>
            <h1><?php esc_html_e( 'الصفحة غير موجودة', 'arabic-magazine' ); ?></h1>
            <p><?php esc_html_e( 'عذراً، الصفحة التي تبحث عنها غير موجودة أو ربما تم نقلها.', 'arabic-magazine' ); ?></p>

            <!-- Search -->
            <form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search"
                  style="max-width:480px;margin:var(--sp-8) auto;display:flex;gap:var(--sp-3);">
                <label for="not-found-search" class="sr-only"><?php esc_html_e( 'ابحث في الموقع', 'arabic-magazine' ); ?></label>
                <input
                    id="not-found-search"
                    type="search"
                    name="s"
                    placeholder="<?php esc_attr_e( 'ابحث في الموقع…', 'arabic-magazine' ); ?>"
                    style="flex:1;padding:var(--sp-3) var(--sp-4);border:1px solid var(--clr-border);border-radius:var(--radius-sm);font-family:var(--font-arabic);font-size:var(--fs-base);"
                >
                <button type="submit" class="btn btn--primary"><?php esc_html_e( 'بحث', 'arabic-magazine' ); ?></button>
            </form>

            <div style="display:flex;gap:var(--sp-4);justify-content:center;flex-wrap:wrap;">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--primary">
                    <?php esc_html_e( 'العودة إلى الرئيسية', 'arabic-magazine' ); ?>
                </a>
                <a href="<?php echo esc_url( am_public_url( 'articles' ) ); ?>" class="btn btn--outline">
                    <?php esc_html_e( 'تصفح المقالات', 'arabic-magazine' ); ?>
                </a>
            </div>
        </div>
    </div>
</div>

<?php get_footer(); ?>

