<?php
/**
 * Roles & Capability Management
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Roles {

    /**
     * Register custom roles & assign capabilities.
     */
    public static function init_roles() {
        // 1. Magazine Manager
        add_role( 'magazine_manager', __( 'Magazine Manager', 'magazine-manager' ), [
            'read'                     => true,
            'upload_files'             => true,
            'am_access_dashboard'      => true,
            'am_manage_subscriptions'  => true,
            'am_verify_payments'       => true,
            'am_manage_institutes'     => true,
            'am_manage_issues'         => true,
            'am_manage_content'        => true,
            'am_review_inbox'          => true,
        ] );

        // 2. Subscription Manager
        add_role( 'subscription_manager', __( 'Subscription Manager', 'magazine-manager' ), [
            'read'                     => true,
            'am_access_dashboard'      => true,
            'am_manage_subscriptions'  => true,
            'am_manage_institutes'     => true,
        ] );

        // 3. Payment Manager
        add_role( 'payment_manager', __( 'Payment Manager', 'magazine-manager' ), [
            'read'                     => true,
            'am_access_dashboard'      => true,
            'am_verify_payments'       => true,
        ] );

        // 4. Editor
        add_role( 'magazine_editor', __( 'Magazine Editor', 'magazine-manager' ), [
            'read'                     => true,
            'upload_files'             => true,
            'edit_posts'               => true,
            'publish_posts'            => true,
            'am_access_dashboard'      => true,
            'am_manage_issues'         => true,
            'am_manage_content'        => true,
            'am_review_inbox'          => true,
        ] );

        // 5. Article Reviewer
        add_role( 'article_reviewer', __( 'Article Reviewer', 'magazine-manager' ), [
            'read'                     => true,
            'am_access_dashboard'      => true,
            'am_review_inbox'          => true,
        ] );

        // Give administrator all custom capabilities
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $admin->add_cap( 'am_access_dashboard' );
            $admin->add_cap( 'am_manage_subscriptions' );
            $admin->add_cap( 'am_verify_payments' );
            $admin->add_cap( 'am_manage_institutes' );
            $admin->add_cap( 'am_manage_issues' );
            $admin->add_cap( 'am_manage_content' );
            $admin->add_cap( 'am_review_inbox' );
        }
    }

    /**
     * Verify if current user can access a specific capability.
     * Dies or returns false if unauthorized.
     *
     * @param string $cap Capability string.
     * @param bool   $die Whether to trigger wp_die on failure.
     * @return bool
     */
    public static function check( $cap, $die = true ) {
        if ( ! is_user_logged_in() ) {
            if ( $die ) {
                auth_redirect();
                exit;
            }
            return false;
        }

        if ( ! current_user_can( $cap ) && ! current_user_can( 'administrator' ) ) {
            if ( $die ) {
                wp_die(
                    '<h1>' . esc_html__( 'Access Denied', 'magazine-manager' ) . '</h1>' .
                    '<p>' . esc_html__( 'You do not have the required permissions to view this section.', 'magazine-manager' ) . '</p>' .
                    '<p><a href="' . esc_url( home_url( '/magazine-admin/' ) ) . '">' . esc_html__( 'Back to Dashboard', 'magazine-manager' ) . '</a></p>',
                    esc_html__( 'Forbidden', 'magazine-manager' ),
                    [ 'response' => 403 ]
                );
            }
            return false;
        }

        return true;
    }
}
