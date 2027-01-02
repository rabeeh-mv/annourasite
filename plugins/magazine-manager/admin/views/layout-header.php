<?php
/**
 * Custom Admin Layout Header — v2.0 Sidebar Design
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_user = wp_get_current_user();
$base_url     = home_url( '/magazine-admin/' );

// Unread counts for badges
global $wpdb;
$pending_subs_count   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}am_subscriptions WHERE status = 'Pending Review'" );
$pending_pay_count    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}am_payments WHERE status = 'pending'" );
$received_inbox_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}am_article_submissions WHERE status = 'Received'" );

// Nav items with icons
$tabs = [
    'dashboard'      => [ 'label' => 'Dashboard',        'icon' => '📊', 'cap' => 'am_access_dashboard',     'badge' => 0 ],
    'subscriptions'  => [ 'label' => 'Subscriptions',    'icon' => '👥', 'cap' => 'am_manage_subscriptions', 'badge' => $pending_subs_count ],
    'payments'       => [ 'label' => 'Payments',         'icon' => '💳', 'cap' => 'am_verify_payments',      'badge' => $pending_pay_count ],
    'issues'         => [ 'label' => 'Magazine Issues',  'icon' => '📦', 'cap' => 'am_manage_issues',        'badge' => 0 ],
    'distribution'   => [ 'label' => 'Distribution',     'icon' => '🚚', 'cap' => 'am_manage_issues',        'badge' => 0 ],
    'events-updates' => [ 'label' => 'Events & Updates', 'icon' => '🗓️', 'cap' => 'am_manage_content',       'badge' => 0 ],
    'content'        => [ 'label' => 'Public Articles', 'icon' => '📝', 'cap' => 'am_manage_content',       'badge' => 0 ],
    'inbox'          => [ 'label' => 'Article Inbox',    'icon' => '📥', 'cap' => 'am_review_inbox',         'badge' => $received_inbox_count ],
    'settings'       => [ 'label' => 'Plan Settings',    'icon' => '⚙️', 'cap' => 'am_manage_subscriptions', 'badge' => 0 ],
];

$msg_code = sanitize_text_field( $_GET['msg'] ?? '' );
$messages = [
    'sub_created'          => 'New subscriber added successfully.',
    'sub_create_error'     => isset( $_GET['err'] ) ? urldecode( sanitize_text_field( $_GET['err'] ) ) : 'Could not create subscriber. Please check required fields.',
    'sub_updated'          => 'Subscription status updated successfully.',
    'payment_recorded'     => 'Payment record created successfully.',
    'payment_verified'     => 'Payment verified successfully and balance updated.',
    'payment_rejected'     => 'Payment marked as rejected with reason recorded.',
    'public_article_saved' => 'Public article saved successfully.',
    'issue_saved'          => 'Magazine issue saved successfully.',
    'issue_allocated'      => sprintf( '%d new recipients added to this edition.', absint( $_GET['allocated'] ?? 0 ) ),
    'distribution_updated' => sprintf( '%d delivery records updated.', absint( $_GET['updated'] ?? 0 ) ),
    'distribution_error'  => isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : 'Unable to update delivery records.',
    'inbox_updated'        => 'Private manuscript saved successfully.',
    'inbox_error'          => isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : 'Unable to save the manuscript.',
    'plan_saved'           => 'Subscription plan saved successfully.',
    'plan_error'           => isset( $_GET['err'] ) ? urldecode( sanitize_text_field( $_GET['err'] ) ) : 'Could not save plan. Please check fields.',
    'plan_deleted'         => 'Subscription plan deleted or deactivated successfully.',
    'plan_status_toggled'  => 'Plan active status updated successfully.',
    'settings_saved'       => 'Magazine pricing & payment settings saved successfully.',
];

// Page titles for topbar breadcrumb
$page_titles = [
    'dashboard'      => 'Executive Dashboard',
    'subscriptions'  => 'Subscriptions',
    'payments'       => 'Payment Verification',
    'issues'         => 'Magazine Issues',
    'distribution'   => 'Distribution',
    'events-updates' => 'Events & Updates',
    'content'        => 'Public Articles',
    'inbox'          => 'Article Inbox',
    'settings'       => 'Plan Settings',
];
$current_page_title = $page_titles[ $tab ] ?? ucfirst( str_replace( '-', ' ', $tab ) );

// User initials
$initials = '';
$parts    = explode( ' ', $current_user->display_name );
foreach ( array_slice( $parts, 0, 2 ) as $p ) {
    $initials .= strtoupper( substr( $p, 0, 1 ) );
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html( $current_page_title ); ?> — Magazine Manager</title>
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo esc_url( AM_PLUGIN_URL . 'admin/assets/css/admin.css?v=' . AM_PLUGIN_VERSION ); ?>">
</head>
<body class="am-admin-body">

<div class="am-admin-layout">

    <!-- ════════════════════════════════
         SIDEBAR
    ════════════════════════════════ -->
    <aside class="am-sidebar" id="am-sidebar" role="navigation" aria-label="Admin Navigation">

        <!-- Brand -->
        <div class="am-sidebar__brand">
            <a href="<?php echo esc_url( $base_url ); ?>">
                <div class="am-sidebar__logo">م</div>
                <div class="am-sidebar__brand-text">
                    <span class="am-sidebar__site-name"><?php bloginfo( 'name' ); ?></span>
                    <span class="am-sidebar__sub-label">Staff Admin</span>
                </div>
            </a>
        </div>

        <!-- Navigation -->
        <nav class="am-sidebar__nav" aria-label="Admin Sections">
            <span class="am-sidebar__section-label">Navigation</span>

            <?php foreach ( $tabs as $key => $item ) :
                if ( ! current_user_can( $item['cap'] ) && ! current_user_can( 'administrator' ) ) continue;
                $is_active = ( $tab === $key );
            ?>
            <a href="<?php echo esc_url( add_query_arg( 'tab', $key, $base_url ) ); ?>"
               class="am-nav-item <?php echo $is_active ? 'is-active' : ''; ?>"
               aria-current="<?php echo $is_active ? 'page' : 'false'; ?>">
                <span class="am-nav-item__icon"><?php echo esc_html( $item['icon'] ); ?></span>
                <span class="am-nav-item__label"><?php echo esc_html( $item['label'] ); ?></span>
                <?php if ( ! empty( $item['badge'] ) ) : ?>
                    <span class="am-nav-badge" aria-label="<?php echo absint( $item['badge'] ); ?> pending"><?php echo absint( $item['badge'] ); ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- User / Footer -->
        <div class="am-sidebar__footer">
            <div class="am-sidebar__user">
                <div class="am-sidebar__avatar"><?php echo esc_html( $initials ); ?></div>
                <div class="am-sidebar__user-info">
                    <div class="am-sidebar__user-name"><?php echo esc_html( $current_user->display_name ); ?></div>
                    <div class="am-sidebar__user-role">Staff Admin</div>
                </div>
            </div>
            <div class="am-sidebar__user-links">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
                    <span>🌐</span> View Public Site
                </a>
                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                <a href="<?php echo esc_url( admin_url() ); ?>" target="_blank">
                    <span>🔧</span> WP Admin
                </a>
                <?php endif; ?>
                <a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>">
                    <span>🚪</span> Log Out
                </a>
            </div>
        </div>

    </aside>

    <!-- Sidebar overlay (mobile) -->
    <div class="am-sidebar-overlay" id="am-sidebar-overlay" role="button" tabindex="-1" aria-label="Close menu"></div>

    <!-- ════════════════════════════════
         MAIN CONTENT AREA
    ════════════════════════════════ -->
    <div class="am-admin-content">

        <!-- Topbar -->
        <header class="am-topbar">
            <div class="am-topbar__left">
                <!-- Mobile menu button -->
                <button class="am-mobile-menu-btn" id="am-mobile-menu-btn" aria-label="Toggle menu" aria-expanded="false">☰</button>

                <div>
                    <div class="am-topbar__page-title"><?php echo esc_html( $current_page_title ); ?></div>
                    <div class="am-topbar__breadcrumb">
                        Magazine Manager <span>/</span> <?php echo esc_html( $current_page_title ); ?>
                    </div>
                </div>
            </div>

            <div class="am-topbar__right">
                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                <a href="<?php echo esc_url( admin_url() ); ?>" target="_blank" class="am-topbar__wp-admin">
                    WP Admin
                </a>
                <?php endif; ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener" class="am-topbar__view-site">
                    <span>↗</span> View Site
                </a>
            </div>
        </header>

        <!-- Main page content -->
        <main class="am-admin-main">

            <?php if ( $msg_code && isset( $messages[ $msg_code ] ) ) :
                $is_error = str_ends_with( $msg_code, '_error' );
            ?>
            <div class="am-alert-banner <?php echo $is_error ? 'am-alert-banner--danger' : 'am-alert-banner--success'; ?>" role="status">
                <span><?php echo $is_error ? '✕' : '✓'; ?> <?php echo esc_html( $messages[ $msg_code ] ); ?></span>
                <button type="button" class="am-alert-banner__close" onclick="this.parentElement.remove()" aria-label="Dismiss">×</button>
            </div>
            <?php endif; ?>

