<?php
/**
 * Custom Admin Layout Header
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
$pending_subs_count    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}am_subscriptions WHERE status = 'Pending Review'" );
$pending_pay_count     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}am_payments WHERE status = 'pending'" );
$received_inbox_count  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}am_article_submissions WHERE status = 'Received'" );

$tabs = [
    'dashboard'      => [ 'label' => 'Dashboard',       'cap' => 'am_access_dashboard',     'badge' => 0 ],
    'subscriptions'  => [ 'label' => 'Subscription',    'cap' => 'am_manage_subscriptions', 'badge' => $pending_subs_count ],
    'payments'       => [ 'label' => 'Payment',         'cap' => 'am_verify_payments',      'badge' => $pending_pay_count ],
    'issues'         => [ 'label' => 'Magazine Issue',  'cap' => 'am_manage_issues',        'badge' => 0 ],
    'events-updates' => [ 'label' => 'Events & Updates','cap' => 'am_manage_content',       'badge' => 0 ],
    'content'        => [ 'label' => 'Content',         'cap' => 'am_manage_content',       'badge' => 0 ],
    'inbox'          => [ 'label' => 'Inbox Article',   'cap' => 'am_review_inbox',         'badge' => $received_inbox_count ],
    'settings'       => [ 'label' => 'Plan Settings',   'cap' => 'am_manage_subscriptions', 'badge' => 0 ],
];

$msg_code = sanitize_text_field( $_GET['msg'] ?? '' );
$messages = [
    'sub_created'          => 'New subscriber added successfully.',
    'sub_create_error'     => isset( $_GET['err'] ) ? urldecode( sanitize_text_field( $_GET['err'] ) ) : 'Could not create subscriber. Please check required fields.',
    'sub_updated'          => 'Subscription status updated successfully.',
    'payment_recorded'     => 'Payment record created successfully.',
    'payment_verified'     => 'Payment verified successfully and balance updated.',
    'payment_rejected'     => 'Payment marked as rejected with reason recorded.',
    'issue_saved'          => 'Magazine issue saved successfully.',
    'issue_allocated'      => sprintf( 'Issue allocated to %d eligible active subscriptions.', absint( $_GET['allocated'] ?? 0 ) ),
    'distribution_updated' => 'Distribution allocations and tracking references updated successfully.',
    'article_converted'    => 'Article submission accepted and draft post created in WordPress.',
    'inbox_updated'        => 'Article review decision recorded successfully.',
    'plan_saved'           => 'Subscription plan saved successfully.',
    'plan_error'           => isset( $_GET['err'] ) ? urldecode( sanitize_text_field( $_GET['err'] ) ) : 'Could not save plan. Please check fields.',
    'plan_deleted'         => 'Subscription plan deleted or deactivated successfully.',
    'plan_status_toggled'  => 'Plan active status updated successfully.',
    'settings_saved'       => 'Magazine pricing & payment settings saved successfully.',
];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html( ucfirst( str_replace( '-', ' ', $tab ) ) ); ?> — Magazine Manager</title>
    <link rel="stylesheet" href="<?php echo esc_url( AM_PLUGIN_URL . 'admin/assets/css/admin.css?v=' . AM_PLUGIN_VERSION ); ?>">
</head>
<body class="am-admin-body">

    <!-- Top Navigation Bar -->
    <header class="am-admin-header">
        <div class="am-admin-topbar">
            <a href="<?php echo esc_url( $base_url ); ?>" class="am-admin-brand">
                <span class="am-admin-brand__badge">Staff Admin</span>
                <span class="am-admin-brand__title"><?php bloginfo( 'name' ); ?></span>
            </a>

            <div class="am-admin-user">
                <span>Logged in as <strong><?php echo esc_html( $current_user->display_name ); ?></strong></span>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">View Public Magazine &rarr;</a>
                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                    <a href="<?php echo esc_url( admin_url() ); ?>" target="_blank">WP Admin</a>
                <?php endif; ?>
                <a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>">Log Out</a>
            </div>
        </div>

        <div class="am-admin-nav-wrap">
            <nav class="am-admin-nav" aria-label="Admin Sections">
                <?php foreach ( $tabs as $key => $item ) :
                    if ( ! current_user_can( $item['cap'] ) && ! current_user_can( 'administrator' ) ) continue;
                    $is_active = ( $tab === $key );
                ?>
                <a href="<?php echo esc_url( add_query_arg( 'tab', $key, $base_url ) ); ?>"
                   class="am-nav-item <?php echo $is_active ? 'is-active' : ''; ?>">
                    <?php echo esc_html( $item['label'] ); ?>
                    <?php if ( ! empty( $item['badge'] ) ) : ?>
                        <span class="am-nav-badge"><?php echo absint( $item['badge'] ); ?></span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="am-admin-main">

        <?php if ( $msg_code && isset( $messages[ $msg_code ] ) ) : ?>
        <div class="am-alert-banner am-alert-banner--success" role="status">
            <span>✓ <?php echo esc_html( $messages[ $msg_code ] ); ?></span>
            <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-size:16px;">&times;</button>
        </div>
        <?php endif; ?>
