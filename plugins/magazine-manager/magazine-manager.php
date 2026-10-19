<?php
/**
 * Plugin Name: Magazine Manager
 * Plugin URI: https://example.com/magazine-manager
 * Description: Editorial, subscription, payment, and issue distribution management system for the Arabic Magazine. Provides an English LTR operations dashboard at /magazine-admin/.
 * Version: 1.0.0
 * Author: Editorial Platform Team
 * Text Domain: magazine-manager
 * Domain Path: /languages
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ─── Plugin Constants ────────────────────────────────────────────────────────
define( 'AM_PLUGIN_VERSION', '1.0.0' );
define( 'AM_PLUGIN_DIR',     plugin_dir_path( __FILE__ ) );
define( 'AM_PLUGIN_URL',     plugin_dir_url( __FILE__ ) );

// ─── Includes ────────────────────────────────────────────────────────────────
require_once AM_PLUGIN_DIR . 'includes/class-am-db.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-roles.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-cpt.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-subscriptions.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-payments.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-issues.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-inbox.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-admin-router.php';

// ─── Activation & Deactivation ───────────────────────────────────────────────
function am_plugin_activate() {
    AM_DB::install();
    AM_Roles::init_roles();
    AM_Admin_Router::add_rewrite_rules();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'am_plugin_activate' );

function am_plugin_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'am_plugin_deactivate' );

// ─── Initialization ──────────────────────────────────────────────────────────
function am_plugin_init() {
    AM_CPT::register();
    AM_Admin_Router::init();
}
add_action( 'init', 'am_plugin_init' );

// ─── Public Theme Interoperability Helpers ───────────────────────────────────

if ( ! function_exists( 'am_get_active_plans' ) ) {
    /**
     * Returns active subscription plans directly from the custom database table.
     */
    function am_get_active_plans() {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscription_plans';

        $results = $wpdb->get_results( "SELECT * FROM $table WHERE is_active = 1 ORDER BY price DESC" );
        if ( empty( $results ) ) {
            return [];
        }

        $plans = [];
        foreach ( $results as $row ) {
            $plans[ $row->slug ] = [
                'id'          => $row->slug,
                'db_id'       => $row->id,
                'name'        => $row->name,
                'period'      => $row->duration_months . ' months',
                'price'       => (float) $row->price,
                'issues'      => (int) $row->issues_included,
                'featured'    => ( $row->slug === 'annual' ),
                'description' => $row->description,
                'features'    => [
                    $row->issues_included . ' issues included',
                    'Physical delivery included',
                    'All subscriber types eligible',
                ],
            ];
        }
        return $plans;
    }
}

if ( ! function_exists( 'am_subscription_notices' ) ) {
    /**
     * Helper to display notices if any.
     */
    function am_subscription_notices() {
        if ( isset( $_GET['ref'] ) ) {
            return; // Success state is rendered by template
        }
        if ( isset( $_GET['am_error'] ) ) {
            $msg = sanitize_text_field( wp_unslash( $_GET['am_error'] ) );
            echo '<div class="am-alert am-alert--error" role="alert" style="margin-bottom:var(--sp-6);padding:var(--sp-4);background:#fef2f2;border:1px solid #fecaca;border-radius:var(--radius);color:#dc2626;">' . esc_html( $msg ) . '</div>';
        }
    }
}
