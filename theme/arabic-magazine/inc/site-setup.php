<?php
/**
 * Non-destructive setup for the theme's public pages.
 * @package ArabicMagazine
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function am_site_page_specs() {
    return [
        'articles' => [ 'المقالات', '', [ 'mag-articles' ] ],
        'issues' => [ 'أعداد المجلة', 'page-templates/page-issues.php', [ 'packets', 'resources' ] ],
        'updates' => [ 'المستجدات', 'page-templates/page-updates.php', [ 'update', 'announcements' ] ],
        'events' => [ 'الفعاليات', 'page-templates/page-events.php', [ 'event' ] ],
        'about' => [ 'من نحن', 'page-templates/page-about.php', [ 'about-us' ] ],
        'subscriptions' => [ 'Subscriptions', 'page-templates/page-subscriptions.php', [ 'subscription', 'subscribe' ] ],
        'submit-article' => [ 'إرسال مقال', 'page-templates/page-submit-article.php', [ 'submit', 'article-submission' ] ],
    ];
}

function am_find_site_page( $slug, $aliases ) {
    if ( 'articles' === $slug && get_option( 'page_for_posts' ) ) {
        $page = get_post( (int) get_option( 'page_for_posts' ) );
        if ( $page && 'publish' === $page->post_status ) { return $page; }
    }
    foreach ( array_merge( [ $slug ], $aliases ) as $path ) {
        $page = get_page_by_path( $path, OBJECT, 'page' );
        if ( $page && 'trash' !== $page->post_status ) { return $page; }
    }
    return null;
}

add_action( 'admin_menu', function () {
    add_theme_page( 'Annoura setup', 'Annoura setup', 'manage_options', 'annoura-setup', 'am_site_setup_screen' );
} );

function am_site_setup_screen() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    ?>
    <div class="wrap">
        <h1>Annoura — Site setup</h1>
        <p>Create any missing public pages without changing existing pages, content, menus or reading settings.</p>
        <table class="widefat striped"><thead><tr><th>Page</th><th>Status</th></tr></thead><tbody>
        <?php foreach ( am_site_page_specs() as $slug => $spec ) :
            $page = am_find_site_page( $slug, $spec[2] );
        ?>
            <tr><td><?php echo esc_html( $spec[0] ); ?> (<?php echo esc_html( $slug ); ?>)</td><td>
            <?php if ( $page ) : ?><a href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>"><?php echo esc_html( $page->post_status ); ?></a>
            <?php else : ?>Missing<?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
            <input type="hidden" name="action" value="am_create_public_pages">
            <?php wp_nonce_field( 'am_create_public_pages' ); submit_button( 'Create missing pages' ); ?>
        </form>
        <?php if ( isset( $_GET['created'] ) ) : ?><p role="status"><?php echo esc_html( sprintf( 'Created %d page(s). Check the table above for remaining pages.', absint( $_GET['created'] ) ) ); ?></p><?php endif; ?>
        <p>Magazine Manager: <?php echo class_exists( 'AM_Issues' ) ? 'Active' : 'Not detected — activate the companion plugin before publishing issues and accepting subscriptions.'; ?></p>
        <p>Before launch: set the logo, site title, contact details, privacy policy and terms; publish real issues and articles; configure subscription plans and the verified UPI ID in Magazine Manager, publish a page with the slug terms, enable public payments in Appearance → Customize → Magazine Settings → Public payments; and test the forms with the magazine team.</p>
    </div>
    <?php
}

add_action( 'admin_post_am_create_public_pages', function () {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.', '', [ 'response' => 403 ] ); }
    check_admin_referer( 'am_create_public_pages' );
    $created = 0;
    foreach ( am_site_page_specs() as $slug => $spec ) {
        if ( am_find_site_page( $slug, $spec[2] ) ) { continue; }
        $id = wp_insert_post( [
            'post_type' => 'page', 'post_status' => 'publish',
            'post_name' => $slug, 'post_title' => $spec[0],
        ], true );
        if ( ! is_wp_error( $id ) && $id ) {
            if ( $spec[1] ) { update_post_meta( $id, '_wp_page_template', $spec[1] ); }
            $created++;
        }
    }
    wp_safe_redirect( add_query_arg( [ 'page' => 'annoura-setup', 'created' => $created ], admin_url( 'themes.php' ) ) );
    exit;
} );
