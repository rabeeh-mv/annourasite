<?php
/**
 * Magazine Subscription Plans & Global Pricing Handler
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Plans {

    /**
     * Ensure database columns exist in am_subscription_plans.
     */
    public static function ensure_schema() {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscription_plans';

        // Check if table exists
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table'" );
        if ( ! $table_exists ) {
            AM_DB::install();
            return;
        }

        // Check if new columns exist; if not, add them
        $cols = $wpdb->get_col( "DESC $table", 0 );
        if ( ! in_array( 'copies_included', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN copies_included int(11) NOT NULL DEFAULT 1 AFTER price" );
        }
        if ( ! in_array( 'price_per_extra_copy', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN price_per_extra_copy decimal(10,2) NOT NULL DEFAULT 0.00 AFTER copies_included" );
        }
        if ( ! in_array( 'min_copies', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN min_copies int(11) NOT NULL DEFAULT 1 AFTER price_per_extra_copy" );
        }
        if ( ! in_array( 'max_copies', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN max_copies int(11) NOT NULL DEFAULT 50 AFTER min_copies" );
        }
        if ( ! in_array( 'digital_access', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN digital_access varchar(50) NOT NULL DEFAULT 'included' AFTER max_copies" );
        }
        if ( ! in_array( 'badge_text', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN badge_text varchar(100) DEFAULT '' AFTER digital_access" );
        }
        if ( ! in_array( 'sort_order', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN sort_order int(11) NOT NULL DEFAULT 0 AFTER badge_text" );
        }

        // Seed default plans if empty
        AM_DB::seed_default_plans();
    }

    /**
     * Get all subscription plans.
     *
     * @param bool $include_inactive
     * @return array
     */
    public static function get_all( $include_inactive = true ) {
        global $wpdb;
        self::ensure_schema();
        $table = $wpdb->prefix . 'am_subscription_plans';

        $where = $include_inactive ? '1=1' : 'is_active = 1';
        return $wpdb->get_results( "SELECT * FROM $table WHERE $where ORDER BY sort_order ASC, price DESC" );
    }

    /**
     * Get single plan by ID.
     *
     * @param int $id
     * @return object|null
     */
    public static function get( $id ) {
        global $wpdb;
        self::ensure_schema();
        $table = $wpdb->prefix . 'am_subscription_plans';

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", absint( $id ) ) );
    }

    /**
     * Get single plan by slug.
     *
     * @param string $slug
     * @return object|null
     */
    public static function get_by_slug( $slug ) {
        global $wpdb;
        self::ensure_schema();
        $table = $wpdb->prefix . 'am_subscription_plans';

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE slug = %s", sanitize_title( $slug ) ) );
    }

    /**
     * Save (insert or update) a subscription plan.
     *
     * @param array $data
     * @return int|WP_Error Plan ID on success, or WP_Error.
     */
    public static function save( $data ) {
        global $wpdb;
        self::ensure_schema();
        $table = $wpdb->prefix . 'am_subscription_plans';

        $id = ! empty( $data['id'] ) ? absint( $data['id'] ) : 0;
        $name = sanitize_text_field( $data['name'] ?? '' );
        if ( empty( $name ) ) {
            return new WP_Error( 'missing_name', __( 'Plan name is required.', 'magazine-manager' ) );
        }

        $raw_slug = ! empty( $data['slug'] ) ? $data['slug'] : $name;
        $slug = sanitize_title( $raw_slug );

        // Check unique slug
        $existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE slug = %s AND id != %d", $slug, $id ) );
        if ( $existing ) {
            $slug = $slug . '-' . wp_generate_password( 4, false, false );
        }

        $duration_months      = max( 1, absint( $data['duration_months'] ?? 12 ) );
        $issues_included      = max( 1, absint( $data['issues_included'] ?? 6 ) );
        $price                = max( 0, (float) ( $data['price'] ?? 0.00 ) );
        $copies_included      = max( 1, absint( $data['copies_included'] ?? 1 ) );
        $price_per_extra_copy = max( 0, (float) ( $data['price_per_extra_copy'] ?? 0.00 ) );
        $min_copies           = max( 1, absint( $data['min_copies'] ?? 1 ) );
        $max_copies           = max( $min_copies, absint( $data['max_copies'] ?? 50 ) );
        $digital_access       = sanitize_text_field( $data['digital_access'] ?? 'included' );
        $badge_text           = sanitize_text_field( $data['badge_text'] ?? '' );
        $sort_order           = absint( $data['sort_order'] ?? 0 );
        $description          = sanitize_textarea_field( $data['description'] ?? '' );
        $is_active            = isset( $data['is_active'] ) ? ( $data['is_active'] ? 1 : 0 ) : 1;

        // Eligible subscriber types
        $types = ! empty( $data['eligible_types'] ) ? (array) $data['eligible_types'] : [ 'personal', 'student', 'institution' ];
        $clean_types = array_intersect( array_map( 'sanitize_text_field', $types ), [ 'personal', 'student', 'institution' ] );
        $eligible_types_str = ! empty( $clean_types ) ? implode( ',', $clean_types ) : 'personal,student,institution';

        $payload = [
            'name'                 => $name,
            'slug'                 => $slug,
            'duration_months'      => $duration_months,
            'issues_included'      => $issues_included,
            'price'                => $price,
            'copies_included'      => $copies_included,
            'price_per_extra_copy' => $price_per_extra_copy,
            'min_copies'           => $min_copies,
            'max_copies'           => $max_copies,
            'digital_access'       => $digital_access,
            'badge_text'           => $badge_text,
            'sort_order'           => $sort_order,
            'description'          => $description,
            'eligible_types'       => $eligible_types_str,
            'is_active'            => $is_active,
        ];

        if ( $id ) {
            $updated = $wpdb->update( $table, $payload, [ 'id' => $id ] );
            return $id;
        } else {
            $payload['created_at'] = current_time( 'mysql' );
            $wpdb->insert( $table, $payload );
            return (int) $wpdb->insert_id;
        }
    }

    /**
     * Delete or soft-deactivate a plan.
     *
     * @param int $id
     * @return bool
     */
    public static function delete( $id ) {
        global $wpdb;
        $id = absint( $id );
        if ( ! $id ) {
            return false;
        }

        $table_plans = $wpdb->prefix . 'am_subscription_plans';
        $table_subs  = $wpdb->prefix . 'am_subscriptions';

        // Check if subscriptions are assigned to this plan
        $linked_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_subs WHERE plan_id = %d", $id ) );

        if ( $linked_count > 0 ) {
            // Soft delete: deactivate so historical records remain valid
            return (bool) $wpdb->update( $table_plans, [ 'is_active' => 0 ], [ 'id' => $id ] );
        }

        // Hard delete if no subscriptions exist
        return (bool) $wpdb->delete( $table_plans, [ 'id' => $id ] );
    }

    /**
     * Toggle plan active state.
     *
     * @param int $id
     * @return int New status (1 or 0)
     */
    public static function toggle_active( $id ) {
        global $wpdb;
        $id = absint( $id );
        $table = $wpdb->prefix . 'am_subscription_plans';

        $current = (int) $wpdb->get_var( $wpdb->prepare( "SELECT is_active FROM $table WHERE id = %d", $id ) );
        $new = $current ? 0 : 1;
        $wpdb->update( $table, [ 'is_active' => $new ], [ 'id' => $id ] );
        return $new;
    }

    /**
     * Calculate price for a plan and copy count.
     *
     * @param int|string $plan_identifier ID or slug
     * @param int $copies
     * @param string $subscriber_type
     * @return float
     */
    public static function calculate_price( $plan_identifier, $copies = 1, $subscriber_type = 'personal' ) {
        $copies = max( 1, absint( $copies ) );
        $plan = is_numeric( $plan_identifier ) ? self::get( $plan_identifier ) : self::get_by_slug( $plan_identifier );

        if ( ! $plan ) {
            return 1200.00 * $copies;
        }

        $settings = self::get_settings();
        $base_price = (float) $plan->price;
        $included_copies = ! empty( $plan->copies_included ) ? (int) $plan->copies_included : 1;
        $extra_price = ! empty( $plan->price_per_extra_copy ) ? (float) $plan->price_per_extra_copy : ( $base_price / $included_copies );

        // If subscriber type has custom rate defined in settings
        if ( $subscriber_type === 'student' && ! empty( $settings['student_copy_rate'] ) && $settings['student_copy_rate'] > 0 ) {
            // Student bulk per-copy pricing
            return (float) $settings['student_copy_rate'] * $copies;
        } elseif ( $subscriber_type === 'institution' && ! empty( $settings['institution_copy_rate'] ) && $settings['institution_copy_rate'] > 0 ) {
            return (float) $settings['institution_copy_rate'] * $copies;
        }

        if ( $copies <= $included_copies ) {
            return $base_price;
        }

        $extra_copies = $copies - $included_copies;
        return $base_price + ( $extra_copies * $extra_price );
    }

    /**
     * Get global pricing and operational settings.
     *
     * @return array
     */
    public static function get_settings() {
        $defaults = [
            'currency_symbol'       => '₹',
            'currency_code'         => 'INR',
            'single_issue_price'    => 150.00,
            'student_copy_rate'     => 80.00,
            'institution_copy_rate' => 120.00,
            'free_shipping'         => 1,
            'tax_percentage'        => 0.00,
            'bank_name'             => 'State Bank of India',
            'bank_account_name'     => 'Al-Manahil Arabic Magazine',
            'bank_account_no'       => '39824510294',
            'bank_ifsc'             => 'SBIN0001234',
            'upi_id'                => 'almanahil@sbi',
            'payment_instructions'  => 'Please transfer your subscription fee via UPI or Bank Transfer. Keep your transaction reference number and upload the screenshot.',
        ];

        $saved = get_option( 'am_pricing_settings', [] );
        return wp_parse_args( is_array( $saved ) ? $saved : [], $defaults );
    }

    /**
     * Save global pricing and operational settings.
     *
     * @param array $data
     * @return bool
     */
    public static function save_settings( $data ) {
        $existing = self::get_settings();
        $clean = [
            'currency_symbol'       => '₹',
            'currency_code'         => 'INR',
            'single_issue_price'    => isset( $data['single_issue_price'] ) ? max( 0, (float) $data['single_issue_price'] ) : $existing['single_issue_price'],
            'student_copy_rate'     => isset( $data['student_copy_rate'] ) ? max( 0, (float) $data['student_copy_rate'] ) : $existing['student_copy_rate'],
            'institution_copy_rate' => isset( $data['institution_copy_rate'] ) ? max( 0, (float) $data['institution_copy_rate'] ) : $existing['institution_copy_rate'],
            'free_shipping'         => isset( $data['single_issue_price'] ) ? ( ! empty( $data['free_shipping'] ) ? 1 : 0 ) : $existing['free_shipping'],
            'tax_percentage'        => $existing['tax_percentage'] ?? 0.00,
            'bank_name'             => $existing['bank_name'] ?? '',
            'bank_account_name'     => $existing['bank_account_name'] ?? '',
            'bank_account_no'       => $existing['bank_account_no'] ?? '',
            'bank_ifsc'             => $existing['bank_ifsc'] ?? '',
            'upi_id'                => isset( $data['upi_id'] ) ? sanitize_text_field( $data['upi_id'] ) : $existing['upi_id'],
            'payment_instructions'  => $existing['payment_instructions'] ?? '',
        ];

        return update_option( 'am_pricing_settings', $clean );
    }
}
