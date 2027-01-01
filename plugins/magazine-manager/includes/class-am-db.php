<?php
/**
 * Database Management & Custom Table Installer
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_DB {

    /**
     * Install or update all custom relational tables.
     */
    public static function install() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // 1. Institutes
        $table_institutes = $wpdb->prefix . 'am_institutes';
        $sql_institutes = "CREATE TABLE $table_institutes (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            institute_name varchar(255) NOT NULL,
            registration_number varchar(100) DEFAULT '',
            contact_person varchar(150) NOT NULL,
            contact_phone varchar(50) NOT NULL,
            email varchar(150) DEFAULT '',
            address text NOT NULL,
            billing_address text DEFAULT NULL,
            district varchar(100) DEFAULT '',
            notes text DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY institute_name (institute_name(191))
        ) $charset_collate;";
        dbDelta( $sql_institutes );

        // 2. Subscription Plans
        $table_plans = $wpdb->prefix . 'am_subscription_plans';
        $sql_plans = "CREATE TABLE $table_plans (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL,
            duration_months int(11) NOT NULL DEFAULT 12,
            issues_included int(11) NOT NULL DEFAULT 6,
            price decimal(10,2) NOT NULL DEFAULT 0.00,
            description text DEFAULT NULL,
            eligible_types varchar(255) NOT NULL DEFAULT 'personal,student,institution',
            is_active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug),
            KEY is_active (is_active)
        ) $charset_collate;";
        dbDelta( $sql_plans );

        // 3. Contracts
        $table_contracts = $wpdb->prefix . 'am_contracts';
        $sql_contracts = "CREATE TABLE $table_contracts (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            institute_id bigint(20) unsigned NOT NULL,
            contract_number varchar(100) NOT NULL,
            academic_year varchar(50) NOT NULL DEFAULT '',
            start_date date NOT NULL,
            end_date date NOT NULL,
            copies_count int(11) NOT NULL DEFAULT 1,
            price_per_copy decimal(10,2) NOT NULL DEFAULT 0.00,
            total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
            contract_file varchar(255) DEFAULT '',
            status varchar(50) NOT NULL DEFAULT 'active',
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY contract_number (contract_number),
            KEY institute_id (institute_id),
            KEY status (status)
        ) $charset_collate;";
        dbDelta( $sql_contracts );

        // 4. Subscriptions
        $table_subscriptions = $wpdb->prefix . 'am_subscriptions';
        $sql_subscriptions = "CREATE TABLE $table_subscriptions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            subscriber_code varchar(64) NOT NULL,
            application_source varchar(50) NOT NULL DEFAULT 'public_form',
            subscriber_type varchar(50) NOT NULL DEFAULT 'personal',
            name varchar(150) NOT NULL,
            phone varchar(50) NOT NULL,
            email varchar(150) DEFAULT '',
            institute_id bigint(20) unsigned DEFAULT NULL,
            student_identifier varchar(100) DEFAULT '',
            students_json longtext DEFAULT NULL,
            subscriber_address text NOT NULL,
            delivery_address text NOT NULL,
            plan_id bigint(20) unsigned DEFAULT NULL,
            contract_id bigint(20) unsigned DEFAULT NULL,
            copies_count int(11) NOT NULL DEFAULT 1,
            duration_months_snapshot int(11) NOT NULL DEFAULT 12,
            issues_included_snapshot int(11) NOT NULL DEFAULT 6,
            agreed_amount decimal(10,2) NOT NULL DEFAULT 0.00,
            start_date date DEFAULT NULL,
            end_date date DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'Pending Review',
            payment_status varchar(50) NOT NULL DEFAULT 'Unpaid',
            created_by bigint(20) unsigned DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY subscriber_code (subscriber_code),
            KEY subscriber_type (subscriber_type),
            KEY status (status),
            KEY payment_status (payment_status),
            KEY institute_id (institute_id),
            KEY plan_id (plan_id)
        ) $charset_collate;";
        dbDelta( $sql_subscriptions );

        // 5. Payments
        $table_payments = $wpdb->prefix . 'am_payments';
        $sql_payments = "CREATE TABLE $table_payments (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            subscription_id bigint(20) unsigned DEFAULT NULL,
            contract_id bigint(20) unsigned DEFAULT NULL,
            institute_id bigint(20) unsigned DEFAULT NULL,
            amount decimal(10,2) NOT NULL DEFAULT 0.00,
            currency varchar(10) NOT NULL DEFAULT 'INR',
            payment_method varchar(50) NOT NULL DEFAULT 'UPI',
            transaction_reference varchar(100) NOT NULL,
            receipt_file varchar(255) DEFAULT '',
            status varchar(50) NOT NULL DEFAULT 'pending',
            submitted_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            paid_at datetime DEFAULT NULL,
            verified_by bigint(20) unsigned DEFAULT NULL,
            verified_at datetime DEFAULT NULL,
            rejection_reason text DEFAULT NULL,
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY subscription_id (subscription_id),
            KEY contract_id (contract_id),
            KEY status (status),
            KEY transaction_reference (transaction_reference)
        ) $charset_collate;";
        dbDelta( $sql_payments );

        // 6. Magazine Issues
        $table_issues = $wpdb->prefix . 'am_magazine_issues';
        $sql_issues = "CREATE TABLE $table_issues (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            issue_number varchar(50) NOT NULL,
            title varchar(255) NOT NULL,
            publication_date date NOT NULL,
            cover_image_id bigint(20) unsigned DEFAULT NULL,
            cover_image_url varchar(500) DEFAULT '',
            summary text DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'draft',
            created_by bigint(20) unsigned DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY issue_number (issue_number),
            KEY status (status)
        ) $charset_collate;";
        dbDelta( $sql_issues );

        // 7. Subscription Issues (Allocation & Delivery)
        $table_sub_issues = $wpdb->prefix . 'am_subscription_issues';
        $sql_sub_issues = "CREATE TABLE $table_sub_issues (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            subscription_id bigint(20) unsigned NOT NULL,
            magazine_issue_id bigint(20) unsigned NOT NULL,
            status varchar(50) NOT NULL DEFAULT 'allocated',
            digital_available_at datetime DEFAULT NULL,
            dispatched_at datetime DEFAULT NULL,
            delivered_at datetime DEFAULT NULL,
            delivery_quantity int(11) NOT NULL DEFAULT 1,
            tracking_reference varchar(100) DEFAULT '',
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY sub_issue (subscription_id, magazine_issue_id),
            KEY status (status)
        ) $charset_collate;";
        dbDelta( $sql_sub_issues );

        // 8. Article Submissions (Public Contributors Inbox)
        $table_submissions = $wpdb->prefix . 'am_article_submissions';
        $sql_submissions = "CREATE TABLE $table_submissions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            submission_reference varchar(64) NOT NULL,
            author_name varchar(150) NOT NULL,
            author_email varchar(150) NOT NULL,
            author_phone varchar(50) DEFAULT '',
            academic_affiliation varchar(255) DEFAULT '',
            article_title varchar(255) NOT NULL,
            category_id bigint(20) unsigned DEFAULT NULL,
            summary text NOT NULL,
            article_text longtext DEFAULT NULL,
            protected_file_path varchar(255) NOT NULL DEFAULT '',
            original_file_name varchar(255) NOT NULL DEFAULT '',
            protected_file_path_2 varchar(255) NOT NULL DEFAULT '',
            original_file_name_2 varchar(255) NOT NULL DEFAULT '',
            status varchar(50) NOT NULL DEFAULT 'Submitted',
            inbox_group_id bigint(20) unsigned DEFAULT NULL,
            reviewer_user_id bigint(20) unsigned DEFAULT NULL,
            editorial_notes text DEFAULT NULL,
            magazine_issue_id bigint(20) unsigned DEFAULT NULL,
            edited_article_title varchar(255) DEFAULT NULL,
            edited_article_text longtext DEFAULT NULL,
            editor_user_id bigint(20) unsigned DEFAULT NULL,
            edited_at datetime DEFAULT NULL,
            included_at datetime DEFAULT NULL,
            submitted_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            reviewed_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY submission_reference (submission_reference),
            KEY status (status),
            KEY inbox_group_id (inbox_group_id),
            KEY magazine_issue_id (magazine_issue_id)
        ) $charset_collate;";
        dbDelta( $sql_submissions );

        // Upgrade existing submissions table with new columns if missing
        self::upgrade_submissions_table();

        // 9. Payment Audit Log
        $table_audit = $wpdb->prefix . 'am_payment_audit_log';
        $sql_audit = "CREATE TABLE $table_audit (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            payment_id bigint(20) unsigned NOT NULL,
            actor_user_id bigint(20) unsigned NOT NULL,
            action varchar(50) NOT NULL,
            old_status varchar(50) DEFAULT '',
            new_status varchar(50) DEFAULT '',
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY payment_id (payment_id)
        ) $charset_collate;";
        dbDelta( $sql_audit );

        // Seed default plans and migrate any option-stored submissions
        self::seed_default_plans();
        self::migrate_theme_options_data();
    }

    /**
     * Remove retired issue fields from existing databases. dbDelta does not
     * drop columns. Keep a non-autoloaded backup of old values before doing so.
     */
    public static function maybe_upgrade_issues() {
        if ( '2' === get_option( 'am_issue_schema_version' ) ) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'am_magazine_issues';
        $columns = $wpdb->get_col( "SHOW COLUMNS FROM $table", 0 );
        if ( empty( $columns ) ) {
            return;
        }

        $retired = array_values( array_intersect( [ 'pdf_file', 'digital_access_policy' ], $columns ) );
        if ( $retired ) {
            $fields = implode( ', ', $retired );
            $rows = $wpdb->get_results( "SELECT id, $fields FROM $table", ARRAY_A );
            if ( ! is_array( $rows ) || $wpdb->last_error ) {
                return;
            }
            if ( $rows ) {
                $archive = get_option( 'am_legacy_issue_fields', [] );
                if ( ! is_array( $archive ) ) {
                    return;
                }
                foreach ( $rows as $row ) {
                    $id = (int) $row['id'];
                    unset( $row['id'] );
                    $archive[ $id ] = array_replace( $archive[ $id ] ?? [], $row );
                }
                update_option( 'am_legacy_issue_fields', $archive, false );
                // Never drop data unless its backup has been saved.
                if ( get_option( 'am_legacy_issue_fields', [] ) !== $archive ) {
                    return;
                }
            }

            $drop = array_map( static function ( $column ) {
                return 'DROP COLUMN ' . $column;
            }, $retired );
            if ( false === $wpdb->query( "ALTER TABLE $table " . implode( ', ', $drop ) ) ) {
                return;
            }
        }

        update_option( 'am_issue_schema_version', '2', false );
    }

    /**
     * Run the inbox schema upgrade on activated sites without requiring reactivation.
     */
    public static function maybe_upgrade_inbox() {
        if ( '3' !== get_option( 'am_inbox_schema_version' ) && self::upgrade_submissions_table() && self::ensure_inbox_groups() ) {
            // Also protect legacy uploads created before the private workflow.
            $uploads = wp_upload_dir();
            $dir = trailingslashit( $uploads['basedir'] ) . 'am-submissions';
            if ( is_dir( $dir ) ) {
                self::protect_submission_directory( $dir );
            }
            update_option( 'am_inbox_schema_version', '3', false );
        }
    }

    /**
     * Deny direct HTTP access on Apache/LiteSpeed. Nginx needs a server-level rule.
     */
    public static function protect_submission_directory( $dir ) {
        $file = trailingslashit( $dir ) . '.htaccess';
        $existing = is_file( $file ) ? file_get_contents( $file ) : '';
        if ( false === $existing ) {
            return false;
        }
        if ( strpos( $existing, '# Annoura private submissions' ) !== false ) {
            return true;
        }
        $rule = "\n# Annoura private submissions\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";
        return false !== file_put_contents( $file, $rule, FILE_APPEND | LOCK_EX );
    }

    public static function upgrade_submissions_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';

        $columns = $wpdb->get_col( "SHOW COLUMNS FROM $table", 0 );
        if ( empty( $columns ) ) return false;

        $alters = [];
        if ( ! in_array( 'academic_affiliation', $columns, true ) ) {
            $alters[] = "ADD COLUMN academic_affiliation varchar(255) DEFAULT '' AFTER author_phone";
        }
        if ( ! in_array( 'article_text', $columns, true ) ) {
            $alters[] = "ADD COLUMN article_text longtext DEFAULT NULL AFTER summary";
        }
        if ( ! in_array( 'protected_file_path_2', $columns, true ) ) {
            $alters[] = "ADD COLUMN protected_file_path_2 varchar(255) NOT NULL DEFAULT '' AFTER original_file_name";
        }
        if ( ! in_array( 'original_file_name_2', $columns, true ) ) {
            $alters[] = "ADD COLUMN original_file_name_2 varchar(255) NOT NULL DEFAULT '' AFTER protected_file_path_2";
        }

        // Keep any historical converted_post_id column untouched on upgraded installations.
        // It is no longer read or written by the inbox; existing posts are not deleted.
        $new_columns = [
            'inbox_group_id'       => 'bigint(20) unsigned DEFAULT NULL',
            'magazine_issue_id'    => 'bigint(20) unsigned DEFAULT NULL',
            'edited_article_title' => 'varchar(255) DEFAULT NULL',
            'edited_article_text'  => 'longtext DEFAULT NULL',
            'editor_user_id'       => 'bigint(20) unsigned DEFAULT NULL',
            'edited_at'            => 'datetime DEFAULT NULL',
            'included_at'          => 'datetime DEFAULT NULL',
        ];
        foreach ( $new_columns as $column => $definition ) {
            if ( ! in_array( $column, $columns, true ) ) {
                $alters[] = "ADD COLUMN $column $definition";
            }
        }
        if ( ! in_array( 'magazine_issue_id', $columns, true ) ) {
            $alters[] = 'ADD KEY magazine_issue_id (magazine_issue_id)';
        }

        if ( ! in_array( 'inbox_group_id', $columns, true ) ) {
            $alters[] = 'ADD KEY inbox_group_id (inbox_group_id)';
        }

        if ( ! empty( $alters ) && false === $wpdb->query( "ALTER TABLE $table " . implode( ', ', $alters ) ) ) {
            return false;
        }
        return true;
    }

    private static function ensure_inbox_groups() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = $wpdb->prefix . 'am_inbox_groups';
        $charset = $wpdb->get_charset_collate();
        dbDelta( "CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(150) NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY name (name)
        ) $charset;" );
        $columns = $wpdb->get_col( "SHOW COLUMNS FROM $table", 0 );
        return is_array( $columns ) && in_array( 'id', $columns, true ) && in_array( 'name', $columns, true );
    }

    /**
     * Seed the 3 default configurable plans if not present.
     */
    public static function seed_default_plans() {
        global $wpdb;
        $table_plans = $wpdb->prefix . 'am_subscription_plans';

        $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_plans" );
        if ( $count === 0 ) {
            $wpdb->insert( $table_plans, [
                'name'            => 'Annual',
                'slug'            => 'annual',
                'duration_months' => 12,
                'issues_included' => 6,
                'price'           => 1200.00,
                'description'     => 'Full annual magazine subscription with all printed issues and digital access.',
                'eligible_types'  => 'personal,student,institution',
                'is_active'       => 1,
            ] );

            $wpdb->insert( $table_plans, [
                'name'            => 'Half-Year',
                'slug'            => 'halfyear',
                'duration_months' => 6,
                'issues_included' => 3,
                'price'           => 650.00,
                'description'     => 'Half-year subscription covering 3 consecutive issues.',
                'eligible_types'  => 'personal,student,institution',
                'is_active'       => 1,
            ] );

            $wpdb->insert( $table_plans, [
                'name'            => 'Monthly',
                'slug'            => 'monthly',
                'duration_months' => 1,
                'issues_included' => 1,
                'price'           => 120.00,
                'description'     => 'Single issue or monthly continuous reader plan.',
                'eligible_types'  => 'personal,student,institution',
                'is_active'       => 1,
            ] );
        }
    }

    /**
     * Migrate temporary data stored in wp_options by the theme stubs into the relational tables.
     */
    public static function migrate_theme_options_data() {
        global $wpdb;

        // Migrate pending subscriptions
        $saved_subs = get_option( 'am_pending_subscriptions', [] );
        if ( ! empty( $saved_subs ) && is_array( $saved_subs ) ) {
            $table_subs  = $wpdb->prefix . 'am_subscriptions';
            $table_plans = $wpdb->prefix . 'am_subscription_plans';

            foreach ( $saved_subs as $ref => $data ) {
                $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table_subs WHERE subscriber_code = %s", $ref ) );
                if ( ! $exists ) {
                    // Find plan ID
                    $plan_slug = $data['plan'] ?? 'annual';
                    $plan = $wpdb->get_row( $wpdb->prepare( "SELECT id, duration_months, issues_included, price FROM $table_plans WHERE slug = %s", $plan_slug ) );

                    $wpdb->insert( $table_subs, [
                        'subscriber_code'          => $ref,
                        'application_source'       => 'public_form',
                        'subscriber_type'          => $data['subscriber_type'] ?? 'personal',
                        'name'                     => $data['applicant_name'] ?? 'Unknown',
                        'phone'                    => $data['phone'] ?? '',
                        'email'                    => $data['email'] ?? '',
                        'institute_id'             => null,
                        'student_identifier'       => $data['student_id'] ?? '',
                        'subscriber_address'       => $data['subscriber_address'] ?? '',
                        'delivery_address'         => $data['delivery_address'] ?? '',
                        'plan_id'                  => $plan ? $plan->id : 1,
                        'copies_count'             => $data['copy_quantity'] ?? 1,
                        'duration_months_snapshot' => $plan ? $plan->duration_months : 12,
                        'issues_included_snapshot' => $plan ? $plan->issues_included : 6,
                        'agreed_amount'            => $plan ? ( $plan->price * ( $data['copy_quantity'] ?? 1 ) ) : 1200.00,
                        'status'                   => 'Pending Review',
                        'payment_status'           => 'Unpaid',
                        'created_at'               => $data['created_at'] ?? current_time( 'mysql' ),
                    ] );
                }
            }
        }

        // Migrate submitted articles
        $saved_articles = get_option( 'am_submitted_articles', [] );
        if ( ! empty( $saved_articles ) && is_array( $saved_articles ) ) {
            $table_inbox = $wpdb->prefix . 'am_article_submissions';

            foreach ( $saved_articles as $ref => $data ) {
                $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table_inbox WHERE submission_reference = %s", $ref ) );
                if ( ! $exists ) {
                    $file_data = $data['file'] ?? [];
                    $wpdb->insert( $table_inbox, [
                        'submission_reference' => $ref,
                        'author_name'          => $data['author_name'] ?? 'Unknown',
                        'author_email'         => $data['author_email'] ?? '',
                        'author_phone'         => $data['author_phone'] ?? '',
                        'academic_affiliation' => $data['author_affiliation'] ?? $data['academic_affiliation'] ?? '',
                        'article_title'        => $data['article_title'] ?? 'Untitled Submission',
                        'category_id'          => $data['category_id'] ?? null,
                        'summary'              => $data['summary'] ?? '',
                        'article_text'         => $data['article_text'] ?? null,
                        'protected_file_path'  => $file_data['file_path'] ?? '',
                        'original_file_name'   => $file_data['original_name'] ?? '',
                        'protected_file_path_2' => $data['file_2']['file_path'] ?? '',
                        'original_file_name_2' => $data['file_2']['original_name'] ?? '',
                        'status'               => 'Submitted',
                        'submitted_at'         => $data['created_at'] ?? current_time( 'mysql' ),
                    ] );
                }
            }
        }
    }
}

