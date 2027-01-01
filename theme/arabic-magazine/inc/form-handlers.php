<?php
/**
 * Form Handlers & Public Routing
 *
 * Handles:
 * 1. Subscription application submissions (am_subscription_apply)
 * 2. External article submissions with secure file upload (am_article_submit)
 * 3. AJAX live search suggestions (am_quick_search)
 * 4. Automatic page template routing for seamless URL loading
 * 5. Standalone fallback functions for plans and notices
 *
 * @package ArabicMagazine
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ═════════════════════════════════════════════════════════════════════════════
// 1. Standalone fallback functions for theme templates
// ═════════════════════════════════════════════════════════════════════════════

if ( ! function_exists( 'am_get_active_plans' ) ) {
    /**
     * Active subscription plans definition (queries plugin table if present, else fallback).
     *
     * @return array
     */
    function am_get_active_plans() {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscription_plans';

        // Check if custom table exists
        $table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
        if ( $table_exists === $table ) {
            $results = $wpdb->get_results( "SELECT * FROM $table WHERE is_active = 1 ORDER BY price DESC" );
            if ( ! empty( $results ) ) {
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

        return [
            'annual' => [
                'id'          => 'annual',
                'name'        => 'Annual',
                'period'      => '12 months',
                'price'       => get_option( 'am_plan_price_annual', 1200 ),
                'issues'      => 6,
                'featured'    => true,
                'description' => 'Full annual subscription with all printed issues and digital access.',
                'features'    => [
                    '6 issues delivered to your door',
                    'Complete access to digital archives',
                    'Special annual supplements',
                    'Complimentary priority delivery',
                ],
            ],
            'halfyear' => [
                'id'          => 'halfyear',
                'name'        => 'Half-Year',
                'period'      => '6 months',
                'price'       => get_option( 'am_plan_price_halfyear', 650 ),
                'issues'      => 3,
                'featured'    => false,
                'description' => 'Half-year subscription covering 3 consecutive magazine issues.',
                'features'    => [
                    '3 consecutive printed issues',
                    'Digital archive access',
                    'Physical delivery included',
                ],
            ],
            'monthly' => [
                'id'          => 'monthly',
                'name'        => 'Monthly',
                'period'      => '1 month',
                'price'       => get_option( 'am_plan_price_monthly', 120 ),
                'issues'      => 1,
                'featured'    => false,
                'description' => 'Single issue trial or monthly continuous reader plan.',
                'features'    => [
                    '1 issue delivered',
                    'Standard physical delivery',
                    'All subscriber types eligible',
                ],
            ],
        ];
    }
}

if ( ! function_exists( 'am_subscription_notices' ) ) {
    /**
     * Displays transient notices or URL-based messages on forms.
     */
    function am_subscription_notices() {
        if ( isset( $_GET['am_error'] ) ) {
            $msg = sanitize_text_field( wp_unslash( $_GET['am_error'] ) );
            echo '<div class="am-alert am-alert--error" role="alert" style="margin-bottom:var(--sp-6);padding:var(--sp-4);background:#fef2f2;border:1px solid #fecaca;border-radius:var(--radius);color:#dc2626;">' . esc_html( $msg ) . '</div>';
        }
    }
}

// ═════════════════════════════════════════════════════════════════════════════
// 2. Subscription application handler
// ═════════════════════════════════════════════════════════════════════════════

function am_handle_subscription_apply() {
    // 1. Verify nonce
    if ( ! isset( $_POST['am_sub_nonce'] ) || ! wp_verify_nonce( $_POST['am_sub_nonce'], 'am_subscription_apply' ) ) {
        wp_die( esc_html__( 'Security check failed. Please refresh the page and try again.', 'arabic-magazine' ), 403 );
    }

    // 2. Check honeypot (spam bot trap)
    if ( ! empty( $_POST['am_hp'] ) ) {
        // Silently redirect bot to home
        wp_safe_redirect( home_url( '/' ) );
        exit;
    }

    $redirect_base = ! empty( $_POST['redirect_to'] ) ? esc_url_raw( $_POST['redirect_to'] ) : home_url( '/subscriptions/' );

    $redirect_base = am_public_url( 'subscriptions' );
    $plans = am_get_active_plans();
    if ( ! am_public_subscription_ready( $plans ) ) {
        wp_safe_redirect( add_query_arg( 'am_error', 'Subscriptions are currently unavailable.', $redirect_base ) );
        exit;
    }

    // 3. Sanitize inputs
    $subscriber_type    = isset( $_POST['subscriber_type'] ) && in_array( $_POST['subscriber_type'], [ 'personal', 'institution' ], true ) ? sanitize_text_field( wp_unslash( $_POST['subscriber_type'] ) ) : 'personal';
    $applicant_name     = isset( $_POST['applicant_name'] ) ? sanitize_text_field( wp_unslash( $_POST['applicant_name'] ) ) : '';
    $phone              = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $email              = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    
    // Address components
    $street_address     = isset( $_POST['street_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['street_address'] ) ) : '';
    $city               = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
    $pincode            = isset( $_POST['pincode'] ) ? sanitize_text_field( wp_unslash( $_POST['pincode'] ) ) : '';
    $raw_address        = isset( $_POST['subscriber_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['subscriber_address'] ) ) : '';
    
    // Build combined delivery address
    $full_address = $street_address;
    if ( $city ) $full_address .= ( $full_address ? ', ' : '' ) . $city;
    if ( $pincode ) $full_address .= ( $full_address ? ' - ' : '' ) . $pincode;
    if ( ! $full_address && $raw_address ) $full_address = $raw_address;

    $institution_name   = isset( $_POST['institution_name'] ) ? sanitize_text_field( wp_unslash( $_POST['institution_name'] ) ) : '';
    $coordinator_name   = isset( $_POST['coordinator_name'] ) ? sanitize_text_field( wp_unslash( $_POST['coordinator_name'] ) ) : '';
    $contract_number    = isset( $_POST['contract_number'] ) ? sanitize_text_field( wp_unslash( $_POST['contract_number'] ) ) : '';
    $payment_ref        = isset( $_POST['payment_reference'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_reference'] ) ) : '';
    $plan_slug          = isset( $_POST['plan_id'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_id'] ) ) : ( isset( $_POST['plan_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_slug'] ) ) : 'annual' );
    $copy_quantity      = isset( $_POST['copy_quantity'] ) ? max( 1, absint( $_POST['copy_quantity'] ) ) : 1;
    $agreed_amount      = isset( $_POST['agreed_amount'] ) ? (float) $_POST['agreed_amount'] : 0.00;
    $accept_terms       = ! empty( $_POST['accept_terms'] );

    // Parse students data if institution
    $students_data = [];
    if ( $subscriber_type === 'institution' && ! empty( $_POST['students_json'] ) ) {
        $decoded = json_decode( wp_unslash( $_POST['students_json'] ), true );
        if ( is_array( $decoded ) ) {
            foreach ( $decoded as $st ) {
                $students_data[] = [
                    'name'        => sanitize_text_field( $st['name'] ?? '' ),
                    'class_grade' => sanitize_text_field( $st['classGrade'] ?? ( $st['class'] ?? '' ) ),
                    'reg_no'      => sanitize_text_field( $st['regNo'] ?? ( $st['reg_no'] ?? '' ) ),
                    'phone'       => sanitize_text_field( $st['phone'] ?? '' ),
                    'plan'        => sanitize_text_field( $st['plan'] ?? 'annual' ),
                    'price'       => (float) ( $st['price'] ?? 1200 ),
                ];
            }
        }
    }

    // Determine applicant name for institution
    if ( $subscriber_type === 'institution' ) {
        if ( empty( $applicant_name ) ) {
            $applicant_name = $institution_name . ( $coordinator_name ? ' (Attn: ' . $coordinator_name . ')' : '' );
        }
        $copy_quantity = 1 + count( $students_data ); // 1 union copy + student copies
    }

    // 4. Validate mandatory fields
    if ( empty( $applicant_name ) || empty( $phone ) || empty( $full_address ) || ! $accept_terms || empty( $payment_ref ) || ! isset( $plans[ $plan_slug ] ) ) {
        $error_url = add_query_arg( 'am_error', urlencode( 'Please complete all required fields and accept the terms.' ), $redirect_base );
        wp_safe_redirect( $error_url );
        exit;
    }

    // Recompute the advertised per-copy total using trusted active plan prices.
    if ( 'institution' === $subscriber_type ) {
        $agreed_amount = (float) $plans[ $plan_slug ]['price'];
        foreach ( $students_data as &$student ) {
            if ( ! isset( $plans[ $student['plan'] ] ) || empty( $student['name'] ) || empty( $student['class_grade'] ) || empty( $student['reg_no'] ) ) {
                wp_safe_redirect( add_query_arg( 'am_error', 'Please review each student and plan.', $redirect_base ) );
                exit;
            }
            $student['price'] = (float) $plans[ $student['plan'] ]['price'];
            $agreed_amount += $student['price'];
        }
        unset( $student );
    } else {
        $agreed_amount = (float) $plans[ $plan_slug ]['price'] * $copy_quantity;
    }
    $agreed_amount = round( $agreed_amount, 2 );

    // 5. Generate unique reference code
    $ref = 'SUB-' . strtoupper( wp_generate_password( 7, false, false ) );

    // 6. Save submission record
    $application_record = [
        'ref'                => $ref,
        'subscriber_type'    => $subscriber_type,
        'applicant_name'     => $applicant_name,
        'institution_name'   => $institution_name,
        'coordinator_name'   => $coordinator_name,
        'contract_number'    => $contract_number,
        'phone'              => $phone,
        'email'              => $email,
        'plan'               => $plan_slug,
        'copy_quantity'      => $copy_quantity,
        'agreed_amount'      => $agreed_amount,
        'subscriber_address' => $full_address,
        'delivery_address'   => $full_address,
        'students'           => $students_data,
        'payment_reference'  => $payment_ref,
        'status'             => 'Pending Review',
        'created_at'         => current_time( 'mysql' ),
        'ip'                 => sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ),
    ];

    // If Magazine Manager plugin is active, save directly into custom database tables
    if ( class_exists( 'AM_Subscriptions' ) ) {
        $sub_id = AM_Subscriptions::create( [
            'subscriber_code'    => $ref,
            'application_source' => 'public_form',
            'subscriber_type'    => $subscriber_type,
            'name'               => $applicant_name,
            'phone'              => $phone,
            'email'              => $email,
            'student_identifier' => $coordinator_name ?: $institution_name,
            'contract_number'    => $contract_number,
            'plan_slug'          => $plan_slug,
            'copies_count'       => $copy_quantity,
            'agreed_amount'      => $agreed_amount,
            'subscriber_address' => $full_address,
            'delivery_address'   => $full_address,
            'students_json'      => ! empty( $students_data ) ? wp_json_encode( $students_data ) : null,
            'status'             => 'Pending Review',
            'record_payment'     => ! empty( $payment_ref ) ? 1 : 0,
            'payment_amount'     => $agreed_amount,
            'payment_reference'  => $payment_ref,
            'payment_method'     => 'UPI',
            'payment_verification' => 'pending',
        ] );

        if ( is_wp_error( $sub_id ) || ! $sub_id ) {
            wp_safe_redirect( add_query_arg( 'am_error', 'Application could not be saved. Contact the magazine team before paying again.', $redirect_base ) );
            exit;
        }

        // If students exist, record notes/meta for admin fulfillment
        if ( ! is_wp_error( $sub_id ) && ! empty( $students_data ) ) {
            global $wpdb;
            $notes = "Institutional Batch (" . count( $students_data ) . " students + 1 Union copy):\n";
            $notes .= "Coordinator: " . $coordinator_name . " (" . $phone . ")\n";
            foreach ( $students_data as $i => $st ) {
                $notes .= ($i + 1) . ". " . $st['name'] . " | " . $st['class_grade'] . " | ID: " . $st['reg_no'] . " | Plan: " . $st['plan'] . "\n";
            }
            $wpdb->update(
                $wpdb->prefix . 'am_subscriptions',
                [ 'delivery_address' => $full_address . "\n\n" . $notes ],
                [ 'id' => $sub_id ]
            );
        }
    }

    $all_subscriptions = get_option( 'am_pending_subscriptions', [] );
    if ( ! is_array( $all_subscriptions ) ) {
        $all_subscriptions = [];
    }
    $all_subscriptions[ $ref ] = $application_record;
    update_option( 'am_pending_subscriptions', $all_subscriptions, false );

    // 7. Notification email to site administrator
    $admin_email = get_option( 'admin_email' );
    if ( is_email( $admin_email ) ) {
        $subject = sprintf( '[%s] New %s Subscription Application #%s', get_bloginfo( 'name' ), ucfirst( $subscriber_type ), $ref );
        $body    = "A new subscription application has been submitted on the website:\n\n"
                 . "Reference: {$ref}\n"
                 . "Applicant / Institution: {$applicant_name}\n"
                 . "Subscriber Type: " . ucfirst( $subscriber_type ) . "\n"
                 . "Phone: {$phone}\n"
                 . "Email: {$email}\n"
                 . "Total Copies: {$copy_quantity}\n"
                 . "Total Amount: INR {$agreed_amount}\n"
                 . "Payment UTR / Ref: {$payment_ref}\n"
                 . "Delivery Address: {$full_address}\n"
                 . ( ! empty( $students_data ) ? "\nStudents Included (" . count( $students_data ) . "):\n" . wp_json_encode( $students_data, JSON_PRETTY_PRINT ) . "\n" : "" )
                 . "\nDate: " . current_time( 'mysql' ) . "\n"
                 . "Status: Pending Review\n";
        wp_mail( $admin_email, $subject, $body );
    }

    // 8. Redirect back with confirmation ref
    $success_url = add_query_arg( [ 'ref' => $ref ], $redirect_base );
    wp_safe_redirect( $success_url );
    exit;
}
add_action( 'admin_post_nopriv_am_subscription_apply', 'am_handle_subscription_apply' );
add_action( 'admin_post_am_subscription_apply',        'am_handle_subscription_apply' );

// ═════════════════════════════════════════════════════════════════════════════
// 3. Article submission handler (with secure file upload)
// ═════════════════════════════════════════════════════════════════════════════

function am_handle_article_submit() {
    // 1. Verify nonce
    if ( ! isset( $_POST['am_article_nonce'] ) || ! wp_verify_nonce( $_POST['am_article_nonce'], 'am_article_submit' ) ) {
        wp_die( esc_html__( 'Security check failed. Please refresh the page and try again.', 'arabic-magazine' ), 403 );
    }

    // 2. Check honeypot
    if ( ! empty( $_POST['am_hp'] ) ) {
        wp_safe_redirect( home_url( '/' ) );
        exit;
    }

    $redirect_base = ! empty( $_POST['redirect_to'] ) ? esc_url_raw( $_POST['redirect_to'] ) : home_url( '/submit-article/' );

    // 3. Sanitize inputs
    $author_name       = isset( $_POST['author_name'] )       ? sanitize_text_field( wp_unslash( $_POST['author_name'] ) )       : '';
    $author_email      = isset( $_POST['author_email'] )      ? sanitize_email( wp_unslash( $_POST['author_email'] ) )           : '';
    $author_phone      = isset( $_POST['author_phone'] )      ? sanitize_text_field( wp_unslash( $_POST['author_phone'] ) )      : '';
    $author_affiliation = isset( $_POST['author_affiliation'] ) ? sanitize_text_field( wp_unslash( $_POST['author_affiliation'] ) ) : '';
    $article_title     = isset( $_POST['article_title'] )     ? sanitize_text_field( wp_unslash( $_POST['article_title'] ) )     : '';
    $article_cat       = isset( $_POST['article_category'] )  ? absint( $_POST['article_category'] )                            : 0;
    $article_summary   = isset( $_POST['article_summary'] )   ? sanitize_textarea_field( wp_unslash( $_POST['article_summary'] ) ) : '';
    $article_text      = isset( $_POST['article_text'] )      ? wp_kses_post( wp_unslash( $_POST['article_text'] ) )            : '';
    // 4. Only name, phone, title and one content source are required.
    $raw_email = trim( (string) wp_unslash( $_POST['author_email'] ?? '' ) );
    if ( '' === $author_name || '' === $author_phone || '' === $article_title ) {
        wp_safe_redirect( add_query_arg( 'am_error', 'Please enter your name, phone number and article title.', $redirect_base ) );
        exit;
    }
    if ( '' !== $raw_email && ! is_email( $raw_email ) ) {
        wp_safe_redirect( add_query_arg( 'am_error', 'Please enter a valid email address or leave it blank.', $redirect_base ) );
        exit;
    }
    if ( $article_cat && ! term_exists( $article_cat, 'category' ) ) {
        wp_safe_redirect( add_query_arg( 'am_error', 'Please select an existing category or leave it blank.', $redirect_base ) );
        exit;
    }

    // 5. Handle file uploads (up to 2 files; both optional if article_text provided)
    $allowed_ext   = [ 'pdf', 'doc', 'docx' ];
    $max_size      = 10 * 1024 * 1024;
    $uploaded_files = []; // array of file data arrays

    // Require access protection before saving a manuscript attachment.
    $wp_upload_dir = wp_upload_dir();
    $target_dir = trailingslashit( $wp_upload_dir['basedir'] ) . 'am-submissions';
    if ( ! empty( $_FILES['article_file_1']['name'] ) || ! empty( $_FILES['article_file_2']['name'] ) ) {
        $protected = false;
        if ( is_dir( $target_dir ) || wp_mkdir_p( $target_dir ) ) {
            if ( class_exists( 'AM_DB' ) && method_exists( 'AM_DB', 'protect_submission_directory' ) ) {
                $protected = AM_DB::protect_submission_directory( $target_dir );
            } else {
                // The theme can receive submissions before the companion plugin is activated.
                $file = $target_dir . '/.htaccess';
                $existing = is_file( $file ) ? file_get_contents( $file ) : '';
                $protected = false !== $existing && (
                    strpos( $existing, '# Annoura private submissions' ) !== false ||
                    false !== file_put_contents( $file, "\n# Annoura private submissions\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n", FILE_APPEND | LOCK_EX )
                );
            }
        }
        if ( ! $protected ) {
            wp_safe_redirect( add_query_arg( 'am_error', 'Private document storage is unavailable. Please contact the editorial team.', $redirect_base ) );
            exit;
        }
    }

    foreach ( [ 'article_file_1', 'article_file_2' ] as $file_key ) {
        if ( ! isset( $_FILES[ $file_key ] ) || empty( $_FILES[ $file_key ]['name'] ) ) {
            continue; // optional
        }
        $file = $_FILES[ $file_key ];

        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            $error_url = add_query_arg( 'am_error', urlencode( 'Error uploading file. Please try again.' ), $redirect_base );
            wp_safe_redirect( $error_url );
            exit;
        }
        if ( $file['size'] > $max_size ) {
            $error_url = add_query_arg( 'am_error', urlencode( 'A file exceeds the 10 MB limit. Please compress or choose a smaller file.' ), $redirect_base );
            wp_safe_redirect( $error_url );
            exit;
        }
        $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, $allowed_ext, true ) ) {
            $error_url = add_query_arg( 'am_error', urlencode( 'Only PDF, DOC, and DOCX files are permitted.' ), $redirect_base );
            wp_safe_redirect( $error_url );
            exit;
        }

        $safe_filename = 'submission-' . wp_generate_password( 12, false, false ) . '.' . $ext;
        $target_path   = $target_dir . '/' . $safe_filename;

        if ( ! move_uploaded_file( $file['tmp_name'], $target_path ) ) {
            $error_url = add_query_arg( 'am_error', urlencode( 'Could not save the uploaded document on the server.' ), $redirect_base );
            wp_safe_redirect( $error_url );
            exit;
        }

        $uploaded_files[] = [
            'original_name' => sanitize_file_name( $file['name'] ),
            'stored_file'   => $safe_filename,
            'file_path'     => $target_path,
            'file_size'     => $file['size'],
        ];
    }

    // 6. Require at least one content source (text or file)
    if ( empty( trim( $article_text ) ) && empty( $uploaded_files ) ) {
        $error_url = add_query_arg( 'am_error', urlencode( 'Please paste your article text or upload at least one document file.' ), $redirect_base );
        wp_safe_redirect( $error_url );
        exit;
    }

    // 7. Generate unique submission reference
    $ref = 'ART-' . strtoupper( wp_generate_password( 7, false, false ) );

    // Primary and secondary file data (for backward compat with DB columns)
    $file_1 = $uploaded_files[0] ?? [];
    $file_2 = $uploaded_files[1] ?? [];

    // 8. Store in DB via AM_Inbox (plugin) if available; fallback to wp_options
    if ( class_exists( 'AM_Inbox' ) ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';
        $saved = $wpdb->insert( $table, [
            'submission_reference'  => $ref,
            'author_name'           => $author_name,
            'author_email'          => $author_email,
            'author_phone'          => $author_phone,
            'academic_affiliation'  => $author_affiliation,
            'article_title'         => $article_title,
            'category_id'           => $article_cat ?: null,
            'summary'               => $article_summary,
            'article_text'          => $article_text,
            'protected_file_path'   => $file_1['file_path'] ?? '',
            'original_file_name'    => $file_1['original_name'] ?? '',
            'protected_file_path_2' => $file_2['file_path'] ?? '',
            'original_file_name_2'  => $file_2['original_name'] ?? '',
            'status'                => 'Submitted',
            'submitted_at'          => current_time( 'mysql' ),
        ] );
        if ( false === $saved ) {
            foreach ( $uploaded_files as $uploaded ) {
                wp_delete_file( $uploaded['file_path'] );
            }
            wp_safe_redirect( add_query_arg( 'am_error', 'Your article could not be saved. Please try again.', $redirect_base ) );
            exit;
        }
    } else {
        // Fallback: store in wp_options for migration later
        $article_record = [
            'ref'              => $ref,
            'author_name'      => $author_name,
            'author_email'     => $author_email,
            'author_phone'     => $author_phone,
            'author_affiliation' => $author_affiliation,
            'article_title'    => $article_title,
            'category_id'      => $article_cat,
            'summary'          => $article_summary,
            'article_text'     => $article_text,
            'file'             => $file_1,
            'file_2'           => $file_2,
            'status'           => 'Submitted',
            'created_at'       => current_time( 'mysql' ),
        ];
        $all_submissions = get_option( 'am_submitted_articles', [] );
        if ( ! is_array( $all_submissions ) ) $all_submissions = [];
        $all_submissions[ $ref ] = $article_record;
        update_option( 'am_submitted_articles', $all_submissions, false );
    }

    // 9. Notify editorial team by email
    $admin_email = get_option( 'admin_email' );
    if ( is_email( $admin_email ) ) {
        $files_info = implode( ', ', array_column( $uploaded_files, 'original_name' ) ) ?: 'None (text only)';
        $subject = sprintf( '[%s] New Article Submission #%s: %s', get_bloginfo( 'name' ), $ref, $article_title );
        $body    = "A new article has been submitted for editorial review:\n\n"
                 . "Reference: {$ref}\n"
                 . "Title: {$article_title}\n"
                 . "Author: {$author_name} ({$author_email})\n"
                 . "Phone: {$author_phone}\n"
                 . ( $author_affiliation ? "Affiliation: {$author_affiliation}\n" : '' )
                 . "Documents: {$files_info}\n"
                 . ( $article_text ? "[Article text included in submission]\n" : '' ) . "\n"
                 . "Abstract:\n{$article_summary}\n\n"
                 . "Status: Submitted\n"
                 . "Review this in the Magazine Manager Inbox.";
        wp_mail( $admin_email, $subject, $body );
    }

    // 10. Redirect with reference
    wp_safe_redirect( add_query_arg( [ 'ref' => $ref ], $redirect_base ) );
    exit;
}
add_action( 'admin_post_nopriv_am_article_submit', 'am_handle_article_submit' );
add_action( 'admin_post_am_article_submit',        'am_handle_article_submit' );

// ═════════════════════════════════════════════════════════════════════════════
// 4. AJAX Live Search Handler
// ═════════════════════════════════════════════════════════════════════════════

function am_ajax_quick_search() {
    check_ajax_referer( 'am_nonce', 'nonce' );

    $query_str = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
    if ( mb_strlen( $query_str ) < 2 ) {
        wp_send_json_success( [] );
    }

    $search_query = new WP_Query( [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        's'              => $query_str,
        'posts_per_page' => 5,
    ] );

    $results = [];
    if ( $search_query->have_posts() ) {
        while ( $search_query->have_posts() ) {
            $search_query->the_post();
            $cats = get_the_category();
            $results[] = [
                'id'       => get_the_ID(),
                'title'    => get_the_title(),
                'url'      => get_permalink(),
                'date'     => am_arabic_date(),
                'category' => ! empty( $cats ) ? $cats[0]->name : '',
            ];
        }
        wp_reset_postdata();
    }

    wp_send_json_success( $results );
}
add_action( 'wp_ajax_nopriv_am_quick_search', 'am_ajax_quick_search' );
add_action( 'wp_ajax_am_quick_search',        'am_ajax_quick_search' );

// ═════════════════════════════════════════════════════════════════════════════
// 5. Automatic Page Template Routing
// ═════════════════════════════════════════════════════════════════════════════

/**
 * Ensures pages load their respective template by slug even before an admin
 * manually selects the Page Template in Page Attributes.
 *
 * @param string $template Path to the template.
 * @return string
 */
function am_smart_template_router( $template ) {
    if ( is_page() ) {
        $post = get_queried_object();
        if ( ! $post ) {
            return $template;
        }

        $slug = $post->post_name;
        $dir  = get_template_directory() . '/page-templates/';

        // Map slug aliases to templates
        $mapping = [
            'subscriptions'      => $dir . 'page-subscriptions.php',
            'subscription'       => $dir . 'page-subscriptions.php',
            'subscribe'          => $dir . 'page-subscriptions.php',
            'submit-article'     => $dir . 'page-submit-article.php',
            'submit'             => $dir . 'page-submit-article.php',
            'article-submission' => $dir . 'page-submit-article.php',
            'events'             => $dir . 'page-events.php',
            'event'              => $dir . 'page-events.php',
            'updates'            => $dir . 'page-updates.php',
            'update'             => $dir . 'page-updates.php',
            'announcements'      => $dir . 'page-updates.php',
            'about'              => $dir . 'page-about.php',
            'about-us'           => $dir . 'page-about.php',
            'issues'              => $dir . 'page-issues.php',
            'packets'            => $dir . 'page-packets.php',
            'packet'             => $dir . 'page-packets.php',
            'resources'          => $dir . 'page-packets.php',
        ];

        if ( isset( $mapping[ $slug ] ) && file_exists( $mapping[ $slug ] ) ) {
            return $mapping[ $slug ];
        }

        // If the page is titled "articles" or "المقالات", route to home.php or archive
        if ( in_array( $slug, [ 'articles', 'mag-articles' ], true ) ) {
            $home_tpl = get_template_directory() . '/home.php';
            if ( file_exists( $home_tpl ) ) {
                return $home_tpl;
            }
        }
    }

    return $template;
}
add_filter( 'template_include', 'am_smart_template_router', 99 );


