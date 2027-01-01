<?php
/**
 * Custom Admin Dashboard Router & Request Controller
 *
 * Handles routing for /magazine-admin/ outside standard wp-admin.
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Admin_Router {

    public static function init() {
        add_action( 'init', [ __CLASS__, 'add_rewrite_rules' ] );
        add_filter( 'query_vars', [ __CLASS__, 'add_query_vars' ] );
        add_action( 'template_redirect', [ __CLASS__, 'handle_request' ] );
        add_action( 'admin_menu', [ __CLASS__, 'register_wp_admin_menu' ] );
    }

    /**
     * Add rewrite rules for /magazine-admin/
     */
    public static function add_rewrite_rules() {
        add_rewrite_rule(
            '^magazine-admin(?:/([^/]+))?/?$',
            'index.php?magazine_admin=1&admin_page=$matches[1]',
            'top'
        );
    }

    /**
     * Whitelist query variables.
     */
    public static function add_query_vars( $vars ) {
        $vars[] = 'magazine_admin';
        $vars[] = 'admin_page';
        return $vars;
    }

    /**
     * Register convenience link in standard /wp-admin/
     */
    public static function register_wp_admin_menu() {
        add_menu_page(
            __( 'Magazine Manager', 'magazine-manager' ),
            __( 'Magazine Manager', 'magazine-manager' ),
            'read',
            'am-redirect-dashboard',
            function () {
                wp_redirect( home_url( '/magazine-admin/' ) );
                exit;
            },
            'dashicons-book-alt',
            3
        );

        // Access settings for Technical Administrators
        add_submenu_page(
            'am-redirect-dashboard',
            __( 'Access Settings', 'magazine-manager' ),
            __( 'Access Settings', 'magazine-manager' ),
            'manage_options',
            'am-access-settings',
            [ __CLASS__, 'render_access_settings' ]
        );
    }

    /**
     * Settings page for Technical Administrator in /wp-admin/
     */
    public static function render_access_settings() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'magazine-manager' ) );
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Magazine Access & Roles Settings', 'magazine-manager' ); ?></h1>
            <p><?php esc_html_e( 'The Magazine Manager system provides dedicated staff roles with least-privilege security.', 'magazine-manager' ); ?></p>
            <table class="widefat fixed striped" style="max-width:800px;margin-top:20px;">
                <thead>
                    <tr>
                        <th><strong>Role</strong></th>
                        <th><strong>Allowed Sections</strong></th>
                        <th><strong>Capabilities</strong></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Magazine Manager</strong></td>
                        <td>All daily operations (Dashboard, Subscriptions, Payments, Issues, Events, Articles, Inbox)</td>
                        <td><code>am_access_dashboard</code>, <code>am_manage_subscriptions</code>, <code>am_verify_payments</code>, <code>am_manage_issues</code>, <code>am_manage_content</code>, <code>am_review_inbox</code></td>
                    </tr>
                    <tr>
                        <td><strong>Subscription Manager</strong></td>
                        <td>Subscriptions, Institutes, Contracts, Applications</td>
                        <td><code>am_access_dashboard</code>, <code>am_manage_subscriptions</code>, <code>am_manage_institutes</code></td>
                    </tr>
                    <tr>
                        <td><strong>Payment Manager</strong></td>
                        <td>Payments, Verification, Balances, Financial Ledger</td>
                        <td><code>am_access_dashboard</code>, <code>am_verify_payments</code></td>
                    </tr>
                    <tr>
                        <td><strong>Magazine Editor</strong></td>
                        <td>Content, Issues, Events, Updates, Article Inbox</td>
                        <td><code>am_access_dashboard</code>, <code>am_manage_issues</code>, <code>am_manage_content</code>, <code>am_review_inbox</code></td>
                    </tr>
                    <tr>
                        <td><strong>Article Reviewer</strong></td>
                        <td>Private article inbox and folder management</td>
                        <td><code>am_access_dashboard</code>, <code>am_review_inbox</code></td>
                    </tr>
                </tbody>
            </table>
            <p style="margin-top:20px;">
                <a href="<?php echo esc_url( home_url( '/magazine-admin/' ) ); ?>" class="button button-primary button-large" target="_blank">
                    <?php esc_html_e( 'Open Custom Admin Dashboard (/magazine-admin/) &rarr;', 'magazine-manager' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Main request controller for /magazine-admin/
     */
    public static function handle_request() {
        if ( ! get_query_var( 'magazine_admin' ) ) {
            // Also check direct REQUEST_URI in case rewrite rules need flush
            $uri = trim( parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
            if ( $uri !== 'magazine-admin' && strpos( $uri, 'magazine-admin/' ) !== 0 ) {
                return;
            }
        }

        // 1. Authentication check
        if ( ! is_user_logged_in() ) {
            auth_redirect();
            exit;
        }

        // 2. Capability check
        AM_Roles::check( 'am_access_dashboard', true );

        // Authenticated dashboard and manuscripts must not be cached or indexed.
        nocache_headers();
        header( 'X-Robots-Tag: noindex, nofollow', true );

        if ( isset( $_GET['action'] ) && $_GET['action'] === 'export_manuscript' ) {
            self::handle_manuscript_export();
            exit;
        }

        // 2.1 Secure download of submission files
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'download_submission_file' ) {
            self::handle_file_download();
            exit;
        }

        // 3. Determine active tab
        $tab = get_query_var( 'admin_page' );
        if ( ! $tab && isset( $_GET['tab'] ) ) {
            $tab = sanitize_key( $_GET['tab'] );
        }
        $valid_tabs = [ 'dashboard', 'subscriptions', 'payments', 'issues', 'events-updates', 'content', 'inbox', 'settings' ];
        if ( ! in_array( $tab, $valid_tabs, true ) ) {
            $tab = 'dashboard';
        }

        // 4. Handle POST actions if submitted
        self::handle_actions();

        // 5. Render custom dashboard view
        self::render_view( $tab );
        exit;
    }

    /**
     * Handle state-changing POST actions with server-side validation.
     */
    private static function handle_actions() {
        if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || empty( $_POST['am_admin_action'] ) ) {
            return;
        }

        $action = sanitize_text_field( wp_unslash( $_POST['am_admin_action'] ) );
        check_admin_referer( 'am_admin_action_nonce', 'am_nonce' );

        $redirect_to = wp_get_referer() ?: home_url( '/magazine-admin/' );

        // Public website articles: independent of the private manuscript inbox.
        if ( $action === 'save_public_article' ) {
            AM_Roles::check( 'am_manage_content' );
            $result = AM_Public_Articles::save( wp_unslash( $_POST ), $_FILES );
            if ( is_wp_error( $result ) ) {
                $GLOBALS['am_public_article_error'] = $result->get_error_message();
                self::render_view( 'content' );
                exit;
            }
            wp_safe_redirect( add_query_arg( [ 'tab' => 'content', 'article' => $result, 'msg' => 'public_article_saved' ], home_url( '/magazine-admin/' ) ) );
            exit;
        }

        // ── Subscription actions ──
        if ( $action === 'create_subscriber' ) {
            AM_Roles::check( 'am_manage_subscriptions' );
            $result = AM_Subscriptions::create( $_POST );
            if ( is_wp_error( $result ) ) {
                $err_msg = urlencode( $result->get_error_message() );
                wp_safe_redirect( add_query_arg( [ 'msg' => 'sub_create_error', 'err' => $err_msg ], $redirect_to ) );
            } else {
                wp_safe_redirect( add_query_arg( 'msg', 'sub_created', $redirect_to ) );
            }
            exit;
        }

        if ( $action === 'update_subscription_status' ) {
            AM_Roles::check( 'am_manage_subscriptions' );
            $sub_id = absint( $_POST['sub_id'] ?? 0 );
            $status = sanitize_text_field( wp_unslash( $_POST['status'] ?? '' ) );
            if ( $sub_id && $status ) {
                AM_Subscriptions::update_status( $sub_id, $status );
            }
            wp_safe_redirect( add_query_arg( 'msg', 'sub_updated', $redirect_to ) );
            exit;
        }

        // ── Payment record ──
        if ( $action === 'record_payment' ) {
            AM_Roles::check( 'am_verify_payments' );
            $pay_id = AM_Payments::record_payment( [
                'subscription_id'       => absint( $_POST['subscription_id'] ?? 0 ),
                'amount'                => (float) ( $_POST['amount'] ?? 0 ),
                'payment_method'        => sanitize_text_field( $_POST['payment_method'] ?? 'UPI' ),
                'transaction_reference' => sanitize_text_field( $_POST['transaction_reference'] ?? '' ),
                'status'                => sanitize_text_field( $_POST['status'] ?? 'pending' ),
                'paid_at'               => sanitize_text_field( $_POST['paid_at'] ?? current_time( 'mysql' ) ),
                'notes'                 => sanitize_textarea_field( $_POST['notes'] ?? '' ),
            ] );
            wp_safe_redirect( add_query_arg( 'msg', 'payment_recorded', $redirect_to ) );
            exit;
        }

        // ── Payment verify ──
        if ( $action === 'verify_payment' ) {
            AM_Roles::check( 'am_verify_payments' );
            $pay_id = absint( $_POST['payment_id'] ?? 0 );
            $notes  = sanitize_textarea_field( $_POST['verification_notes'] ?? '' );
            if ( $pay_id ) {
                AM_Payments::verify( $pay_id, get_current_user_id(), $notes );
            }
            wp_safe_redirect( add_query_arg( 'msg', 'payment_verified', $redirect_to ) );
            exit;
        }

        // ── Payment reject ──
        if ( $action === 'reject_payment' ) {
            AM_Roles::check( 'am_verify_payments' );
            $pay_id = absint( $_POST['payment_id'] ?? 0 );
            $reason = sanitize_textarea_field( $_POST['rejection_reason'] ?? '' );
            if ( $pay_id ) {
                AM_Payments::reject( $pay_id, get_current_user_id(), $reason );
            }
            wp_safe_redirect( add_query_arg( 'msg', 'payment_rejected', $redirect_to ) );
            exit;
        }

        // ── Save Issue ──
        if ( $action === 'save_issue' ) {
            AM_Roles::check( 'am_manage_issues' );
            $issue_id = absint( $_POST['issue_id'] ?? 0 );

            $cover_image_id  = absint( $_POST['cover_image_id'] ?? 0 );
            $cover_image_url = ! empty( $_POST['cover_image_url'] ) ? esc_url_raw( $_POST['cover_image_url'] ) : '';

            // Handle cover image file upload
            if ( ! empty( $_FILES['cover_image_file']['name'] ) && ! empty( $_FILES['cover_image_file']['tmp_name'] ) ) {
                require_once ABSPATH . 'wp-admin/includes/image.php';
                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';

                $attachment_id = media_handle_upload( 'cover_image_file', 0 );
                if ( ! is_wp_error( $attachment_id ) ) {
                    $cover_image_id = $attachment_id;
                    $cover_image_url = wp_get_attachment_image_url( $attachment_id, 'full' );
                }
            }

            AM_Issues::save( [
                'issue_number'          => sanitize_text_field( $_POST['issue_number'] ?? '' ),
                'title'                 => sanitize_text_field( $_POST['title'] ?? '' ),
                'publication_date'      => sanitize_text_field( $_POST['publication_date'] ?? current_time( 'Y-m-d' ) ),
                'cover_image_id'        => $cover_image_id ?: null,
                'cover_image_url'       => $cover_image_url,
                'summary'               => sanitize_textarea_field( $_POST['summary'] ?? '' ),
                'status'                => sanitize_text_field( $_POST['status'] ?? 'draft' ),
            ], $issue_id );

            wp_safe_redirect( add_query_arg( 'msg', 'issue_saved', $redirect_to ) );
            exit;
        }

        // ── Allocate Issue ──
        if ( $action === 'allocate_issue' ) {
            AM_Roles::check( 'am_manage_issues' );
            $issue_id = absint( $_POST['issue_id'] ?? 0 );
            $count = AM_Issues::allocate( $issue_id );
            wp_safe_redirect( add_query_arg( [ 'msg' => 'issue_allocated', 'allocated' => $count ], $redirect_to ) );
            exit;
        }

        // ── Batch Update Distribution (Checkboxes Action) ──
        if ( $action === 'batch_update_distribution' ) {
            AM_Roles::check( 'am_manage_issues' );
            $issue_id  = absint( $_POST['issue_id'] ?? 0 );
            $alloc_ids = ! empty( $_POST['alloc_ids'] ) ? (array) $_POST['alloc_ids'] : [];
            $status    = sanitize_text_field( $_POST['delivery_status'] ?? '' );
            $tracking  = sanitize_text_field( $_POST['tracking_reference'] ?? '' );

            if ( ! empty( $alloc_ids ) && ! empty( $status ) ) {
                AM_Issues::batch_update_delivery( $alloc_ids, $status, $tracking );
            }

            $redir = add_query_arg( [ 'tab' => 'issues', 'issue_id' => $issue_id, 'msg' => 'distribution_updated' ], $redirect_to );
            wp_safe_redirect( $redir );
            exit;
        }

        // ── Single Distribution Status / Tracking Update ──
        if ( $action === 'update_single_distribution' ) {
            AM_Roles::check( 'am_manage_issues' );
            $alloc_id  = absint( $_POST['alloc_id'] ?? 0 );
            $issue_id  = absint( $_POST['issue_id'] ?? 0 );
            $status    = sanitize_text_field( $_POST['status'] ?? 'allocated' );
            $tracking  = sanitize_text_field( $_POST['tracking_reference'] ?? '' );

            if ( $alloc_id ) {
                AM_Issues::update_delivery( $alloc_id, $status, $tracking );
            }

            $redir = add_query_arg( [ 'tab' => 'issues', 'issue_id' => $issue_id, 'msg' => 'distribution_updated' ], $redirect_to );
            wp_safe_redirect( $redir );
            exit;
        }

        // ── Private article inbox ──
        if ( in_array( $action, [ 'inbox_save', 'inbox_group_save', 'inbox_group_delete', 'inbox_move' ], true ) ) {
            AM_Roles::check( 'am_review_inbox', true );
            if ( '3' !== get_option( 'am_inbox_schema_version' ) ) {
                wp_die( 'Article inbox database upgrade incomplete.', '', [ 'response' => 503 ] );
            }
            $data = wp_unslash( $_POST );
            $redirect = add_query_arg( 'tab', 'inbox', home_url( '/magazine-admin/' ) );
            if ( 'inbox_save' === $action ) {
                $submission_id = absint( $data['submission_id'] ?? 0 );
                $result = AM_Inbox::save_editorial( $submission_id, $data, get_current_user_id() );
                $redirect = add_query_arg( 'submission', $submission_id, $redirect );
            } elseif ( 'inbox_group_save' === $action ) {
                $result = AM_Inbox::save_group( absint( $data['group_id'] ?? 0 ), $data['group_name'] ?? '' );
            } elseif ( 'inbox_group_delete' === $action ) {
                $result = AM_Inbox::delete_group( absint( $data['group_id'] ?? 0 ) );
            } else {
                $result = AM_Inbox::move_submissions( $data['submission_ids'] ?? [], absint( $data['inbox_group_id'] ?? 0 ) );
            }
            if ( is_wp_error( $result ) ) {
                wp_safe_redirect( add_query_arg( [ 'msg' => 'inbox_error', 'err' => $result->get_error_message() ], $redirect ) );
            } else {
                wp_safe_redirect( add_query_arg( 'msg', 'inbox_updated', $redirect ) );
            }
            exit;
        }

        // ── Plan Settings Actions ──
        if ( $action === 'save_plan' ) {
            AM_Roles::check( 'am_manage_subscriptions' );
            $result = AM_Plans::save( $_POST );
            if ( is_wp_error( $result ) ) {
                $err = urlencode( $result->get_error_message() );
                wp_safe_redirect( add_query_arg( [ 'tab' => 'settings', 'msg' => 'plan_error', 'err' => $err ], $redirect_to ) );
            } else {
                wp_safe_redirect( add_query_arg( [ 'tab' => 'settings', 'msg' => 'plan_saved' ], $redirect_to ) );
            }
            exit;
        }

        if ( $action === 'delete_plan' ) {
            AM_Roles::check( 'am_manage_subscriptions' );
            $plan_id = absint( $_POST['plan_id'] ?? 0 );
            if ( $plan_id ) {
                AM_Plans::delete( $plan_id );
            }
            wp_safe_redirect( add_query_arg( [ 'tab' => 'settings', 'msg' => 'plan_deleted' ], $redirect_to ) );
            exit;
        }

        if ( $action === 'toggle_plan_status' ) {
            AM_Roles::check( 'am_manage_subscriptions' );
            $plan_id = absint( $_POST['plan_id'] ?? 0 );
            if ( $plan_id ) {
                AM_Plans::toggle_active( $plan_id );
            }
            wp_safe_redirect( add_query_arg( [ 'tab' => 'settings', 'msg' => 'plan_status_toggled' ], $redirect_to ) );
            exit;
        }

        if ( $action === 'save_pricing_settings' ) {
            AM_Roles::check( 'am_manage_subscriptions' );
            AM_Plans::save_settings( $_POST );
            wp_safe_redirect( add_query_arg( [ 'tab' => 'settings', 'msg' => 'settings_saved' ], $redirect_to ) );
            exit;
        }
    }

    /**
     * Render the admin view.
     */
    private static function render_view( $tab ) {
        $view_dir = AM_PLUGIN_DIR . 'admin/views/';
        include $view_dir . 'layout-header.php';
        
        $tab_file = $view_dir . $tab . '.php';
        if ( file_exists( $tab_file ) ) {
            include $tab_file;
        } else {
            include $view_dir . 'dashboard.php';
        }

        include $view_dir . 'layout-footer.php';
    }

    /**
     * Export an internal production manuscript as UTF-8 plain text.
     */
    private static function handle_manuscript_export() {
        AM_Roles::check( 'am_review_inbox', true );
        $id = absint( $_GET['id'] ?? 0 );
        if ( ! $id || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'am_export_manuscript_' . $id ) ) {
            wp_die( 'Invalid export request.', '', [ 'response' => 403 ] );
        }
        $sub = AM_Inbox::get( $id );
        if ( ! $sub ) {
            wp_die( 'Submission not found.', '', [ 'response' => 404 ] );
        }

        nocache_headers();
        header( 'Content-Type: text/plain; charset=UTF-8' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $sub->submission_reference ) . '.txt"' );
        echo AM_Inbox::manuscript_title( $sub ) . "\n" . $sub->author_name . "\n\n" . AM_Inbox::manuscript_text( $sub );
        exit;
    }

    /**
     * Securely stream a submitted manuscript or document file to an authorized reviewer.
     */
    private static function handle_file_download() {
        AM_Roles::check( 'am_review_inbox', true );

        $sub_id   = absint( $_GET['id'] ?? 0 );
        $file_num = absint( $_GET['file'] ?? 1 );

        if ( ! $sub_id || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'am_download_sub_file' ) ) {
            wp_die( esc_html__( 'Invalid download request or security token expired.', 'magazine-manager' ), 403 );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';
        $sub   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $sub_id ) );

        if ( ! $sub ) {
            wp_die( esc_html__( 'Submission not found.', 'magazine-manager' ), 404 );
        }

        $file_path = ( $file_num === 2 ) ? $sub->protected_file_path_2 : $sub->protected_file_path;
        $orig_name = ( $file_num === 2 ) ? ( $sub->original_file_name_2 ?: 'submission-document-2' ) : ( $sub->original_file_name ?: 'submission-document' );

        if ( empty( $file_path ) || ! file_exists( $file_path ) ) {
            wp_die( esc_html__( 'Requested file does not exist on the server.', 'magazine-manager' ), 404 );
        }

        // Prevent path traversal outside uploads directory
        $wp_upload_dir = wp_upload_dir();
        $real_base     = realpath( trailingslashit( $wp_upload_dir['basedir'] ) . 'am-submissions' );
        $real_file     = realpath( $file_path );

        if ( ! $real_file || ! $real_base || strpos( $real_file, trailingslashit( $real_base ) ) !== 0 || ! is_file( $real_file ) ) {
            wp_die( esc_html__( 'Access to this file path is forbidden.', 'magazine-manager' ), 403 );
        }

        $ext       = strtolower( pathinfo( $orig_name, PATHINFO_EXTENSION ) );
        $mime_type = 'application/octet-stream';
        if ( $ext === 'pdf' ) {
            $mime_type = 'application/pdf';
        } elseif ( in_array( $ext, [ 'doc', 'docx' ], true ) ) {
            $mime_type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        }

        nocache_headers();
        header( 'Content-Description: File Transfer' );
        header( 'Content-Type: ' . $mime_type );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $orig_name ) . '"' );
        header( 'Content-Transfer-Encoding: binary' );
        header( 'Expires: 0' );
        header( 'Cache-Control: must-revalidate, post-check=0, pre-check=0' );
        header( 'Pragma: public' );
        header( 'Content-Length: ' . filesize( $real_file ) );

        if ( ob_get_level() ) {
            ob_end_clean();
        }

        readfile( $real_file );
        exit;
    }
}

