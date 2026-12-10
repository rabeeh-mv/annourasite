<?php
/**
 * Subscription Data Handler & Business Logic
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Subscriptions {

    /**
     * Get filtered list of subscriptions.
     */
    public static function get_all( $args = [] ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscriptions';
        $plans_table = $wpdb->prefix . 'am_subscription_plans';

        $where = [ '1=1' ];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[] = 's.status = %s';
            $params[] = $args['status'];
        }

        if ( ! empty( $args['payment_status'] ) ) {
            $where[] = 's.payment_status = %s';
            $params[] = $args['payment_status'];
        }

        if ( ! empty( $args['type'] ) ) {
            $where[] = 's.subscriber_type = %s';
            $params[] = $args['type'];
        }

        if ( ! empty( $args['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[] = '(s.name LIKE %s OR s.phone LIKE %s OR s.email LIKE %s OR s.subscriber_code LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = implode( ' AND ', $where );
        $limit = isset( $args['limit'] ) ? absint( $args['limit'] ) : 20;
        $offset = isset( $args['offset'] ) ? absint( $args['offset'] ) : 0;

        $sql = "SELECT s.*, p.name AS plan_name, p.duration_months, p.issues_included
                FROM $table s
                LEFT JOIN $plans_table p ON s.plan_id = p.id
                WHERE $where_sql
                ORDER BY s.id DESC
                LIMIT $offset, $limit";

        if ( ! empty( $params ) ) {
            return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        }
        return $wpdb->get_results( $sql );
    }

    /**
     * Get single subscription by ID.
     */
    public static function get( $id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscriptions';
        $plans_table = $wpdb->prefix . 'am_subscription_plans';

        $sql = "SELECT s.*, p.name AS plan_name
                FROM $table s
                LEFT JOIN $plans_table p ON s.plan_id = p.id
                WHERE s.id = %d";

        return $wpdb->get_row( $wpdb->prepare( $sql, $id ) );
    }

    /**
     * Calculate financial balance for a subscription:
     * Agreed amount - verified payments.
     */
    public static function get_balance( $sub_id ) {
        global $wpdb;
        $table_subs = $wpdb->prefix . 'am_subscriptions';
        $table_pays = $wpdb->prefix . 'am_payments';

        $agreed = (float) $wpdb->get_var( $wpdb->prepare( "SELECT agreed_amount FROM $table_subs WHERE id = %d", $sub_id ) );
        $verified_paid = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM $table_pays WHERE subscription_id = %d AND status = 'verified'", $sub_id ) );

        return max( 0, $agreed - $verified_paid );
    }

    /**
     * Update subscription status (e.g. Approve, Reject, Cancel, Activate).
     */
    public static function update_status( $sub_id, $status ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscriptions';

        $data = [ 'status' => $status ];
        if ( $status === 'Active' ) {
            // Set start and end date if not set
            $sub = self::get( $sub_id );
            if ( $sub && empty( $sub->start_date ) ) {
                $start = current_time( 'Y-m-d' );
                $months = $sub->duration_months_snapshot ?: 12;
                $end = date( 'Y-m-d', strtotime( "+$months months", strtotime( $start ) ) );
                $data['start_date'] = $start;
                $data['end_date']   = $end;
            }
        }

        return $wpdb->update( $table, $data, [ 'id' => $sub_id ] );
    }

    /**
     * Recalculate payment status based on verified payments.
     */
    public static function sync_payment_status( $sub_id ) {
        global $wpdb;
        $table_subs = $wpdb->prefix . 'am_subscriptions';
        $table_pays = $wpdb->prefix . 'am_payments';

        $agreed = (float) $wpdb->get_var( $wpdb->prepare( "SELECT agreed_amount FROM $table_subs WHERE id = %d", $sub_id ) );
        $verified_paid = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM $table_pays WHERE subscription_id = %d AND status = 'verified'", $sub_id ) );

        $status = 'Unpaid';
        if ( $verified_paid >= $agreed && $agreed > 0 ) {
            $status = 'Paid';
        } elseif ( $verified_paid > 0 ) {
            $status = 'Partially Paid';
        }

        $wpdb->update( $table_subs, [ 'payment_status' => $status ], [ 'id' => $sub_id ] );
        return $status;
    }

    /**
     * Get the maximum number of issues included in a subscription's plan.
     *
     * @param object|int $sub Subscription object or ID.
     * @return int
     */
    public static function get_plan_issues_limit( $sub ) {
        if ( is_numeric( $sub ) ) {
            $sub = self::get( $sub );
        }
        if ( ! $sub ) {
            return 6;
        }

        // 1. Explicit snapshot on the subscription row
        if ( ! empty( $sub->issues_included_snapshot ) && (int) $sub->issues_included_snapshot > 0 ) {
            return (int) $sub->issues_included_snapshot;
        }

        // 2. Check the linked plan if present
        if ( ! empty( $sub->issues_included ) && (int) $sub->issues_included > 0 ) {
            return (int) $sub->issues_included;
        }
        if ( ! empty( $sub->plan_id ) ) {
            global $wpdb;
            $table_plans = $wpdb->prefix . 'am_subscription_plans';
            $p_issues = $wpdb->get_var( $wpdb->prepare( "SELECT issues_included FROM $table_plans WHERE id = %d", $sub->plan_id ) );
            if ( $p_issues && (int) $p_issues > 0 ) {
                return (int) $p_issues;
            }
        }

        // 3. Infer from duration months if issues count is not recorded
        $months = ! empty( $sub->duration_months_snapshot ) ? (int) $sub->duration_months_snapshot : ( ! empty( $sub->duration_months ) ? (int) $sub->duration_months : 12 );
        if ( $months <= 1 ) {
            return 1;
        } elseif ( $months <= 6 ) {
            return 3;
        }

        return 6;
    }

    /**
     * Get count of distinct magazine issues allocated to a subscription.
     *
     * @param int $sub_id Subscription ID.
     * @param int $exclude_issue_id Optional issue ID to exclude (e.g. when checking eligibility for that issue).
     * @return int
     */
    public static function get_allocated_issues_count( $sub_id, $exclude_issue_id = 0 ) {
        global $wpdb;
        $table_alloc = $wpdb->prefix . 'am_subscription_issues';

        if ( $exclude_issue_id ) {
            return (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(DISTINCT magazine_issue_id) FROM $table_alloc WHERE subscription_id = %d AND magazine_issue_id != %d",
                $sub_id, $exclude_issue_id
            ) );
        }

        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT magazine_issue_id) FROM $table_alloc WHERE subscription_id = %d",
            $sub_id
        ) );
    }

    /**
     * Check if a subscription has completed all editions/issues included in their plan
     * or expired, making them ineligible for further magazine issues.
     *
     * @param object|int $sub Subscription object or ID.
     * @param int $for_issue_id Optional issue ID to check eligibility against (excludes that issue from count).
     * @return bool True if plan is exhausted/completed/expired, False if still eligible for issues.
     */
    public static function is_plan_completed( $sub, $for_issue_id = 0 ) {
        if ( is_numeric( $sub ) ) {
            $sub = self::get( $sub );
        }
        if ( ! $sub ) {
            return true;
        }

        // Definitively inactive statuses
        if ( in_array( $sub->status, [ 'Expired', 'Cancelled', 'Rejected' ], true ) ) {
            return true;
        }

        // Expiry by end_date
        if ( ! empty( $sub->end_date ) && $sub->end_date !== '0000-00-00' ) {
            $today = current_time( 'Y-m-d' );
            if ( $sub->end_date < $today ) {
                return true;
            }
        }

        $max_issues      = self::get_plan_issues_limit( $sub );
        $allocated_count = self::get_allocated_issues_count( $sub->id, $for_issue_id );

        return ( $allocated_count >= $max_issues );
    }

    /**
     * Synchronize and transition a subscription to 'Expired' status if its plan issues
     * quota is exhausted or its end date has elapsed.
     *
     * @param int $sub_id Subscription ID.
     * @return bool True if updated to Expired, False otherwise.
     */
    public static function sync_plan_completion( $sub_id ) {
        global $wpdb;
        $table_subs = $wpdb->prefix . 'am_subscriptions';

        $sub = self::get( $sub_id );
        if ( ! $sub || in_array( $sub->status, [ 'Expired', 'Cancelled', 'Rejected' ], true ) ) {
            return false;
        }

        $max_issues      = self::get_plan_issues_limit( $sub );
        $allocated_count = self::get_allocated_issues_count( $sub->id );
        $today           = current_time( 'Y-m-d' );

        $is_expired_date  = ( ! empty( $sub->end_date ) && $sub->end_date !== '0000-00-00' && $sub->end_date < $today );
        $is_quota_reached = ( $allocated_count >= $max_issues );

        if ( $is_quota_reached || $is_expired_date ) {
            $wpdb->update( $table_subs, [ 'status' => 'Expired' ], [ 'id' => $sub_id ] );
            return true;
        }

        return false;
    }

    /**
     * Get list of active subscription plans.
     *
     * @return array
     */
    public static function get_plans() {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscription_plans';
        return $wpdb->get_results( "SELECT * FROM $table WHERE is_active = 1 ORDER BY price DESC" );
    }

    /**
     * Create a new subscription/subscriber record.
     *
     * @param array $data
     * @return int|WP_Error Subscription ID on success, or WP_Error.
     */
    public static function create( $data ) {
        global $wpdb;
        $table       = $wpdb->prefix . 'am_subscriptions';
        $table_plans = $wpdb->prefix . 'am_subscription_plans';

        $name    = sanitize_text_field( $data['name'] ?? '' );
        $phone   = sanitize_text_field( $data['phone'] ?? '' );
        $address = sanitize_textarea_field( $data['subscriber_address'] ?? '' );

        if ( empty( $name ) || empty( $phone ) ) {
            return new WP_Error( 'missing_fields', __( 'Subscriber Name and Phone are required.', 'magazine-manager' ) );
        }

        $subscriber_type = sanitize_text_field( $data['subscriber_type'] ?? 'personal' );
        if ( ! in_array( $subscriber_type, [ 'personal', 'student', 'institution' ], true ) ) {
            $subscriber_type = 'personal';
        }

        $email              = sanitize_email( $data['email'] ?? '' );
        $student_identifier = sanitize_text_field( $data['student_identifier'] ?? '' );
        $institute_id       = ! empty( $data['institute_id'] ) ? absint( $data['institute_id'] ) : null;
        $delivery_address   = ! empty( $data['delivery_address'] ) ? sanitize_textarea_field( $data['delivery_address'] ) : $address;

        $plan_id = ! empty( $data['plan_id'] ) ? absint( $data['plan_id'] ) : 0;
        $plan    = null;
        if ( $plan_id ) {
            $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_plans WHERE id = %d", $plan_id ) );
        }
        if ( ! $plan && ! empty( $data['plan_slug'] ) ) {
            $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_plans WHERE slug = %s", sanitize_text_field( $data['plan_slug'] ) ) );
        }
        if ( ! $plan ) {
            $plan = $wpdb->get_row( "SELECT * FROM $table_plans WHERE is_active = 1 ORDER BY price DESC LIMIT 1" );
        }

        $copies_count    = ! empty( $data['copies_count'] ) ? max( 1, absint( $data['copies_count'] ) ) : 1;
        $duration_months = $plan ? (int) $plan->duration_months : 12;
        $issues_included = $plan ? (int) $plan->issues_included : 6;

        if ( isset( $data['agreed_amount'] ) && $data['agreed_amount'] !== '' && is_numeric( $data['agreed_amount'] ) ) {
            $agreed_amount = max( 0, (float) $data['agreed_amount'] );
        } else {
            $plan_price    = $plan ? (float) $plan->price : 1200.00;
            $agreed_amount = $plan_price * $copies_count;
        }

        $status = sanitize_text_field( $data['status'] ?? 'Active' );
        if ( ! in_array( $status, [ 'Active', 'Pending Review', 'Rejected', 'Expired', 'Cancelled' ], true ) ) {
            $status = 'Active';
        }

        $start_date = ! empty( $data['start_date'] ) ? sanitize_text_field( $data['start_date'] ) : current_time( 'Y-m-d' );
        $end_date   = ! empty( $data['end_date'] ) ? sanitize_text_field( $data['end_date'] ) : date( 'Y-m-d', strtotime( "+$duration_months months", strtotime( $start_date ) ) );

        $custom_code = sanitize_text_field( $data['subscriber_code'] ?? '' );
        if ( ! empty( $custom_code ) ) {
            $subscriber_code = strtoupper( $custom_code );
        } else {
            $subscriber_code = 'SUB-' . strtoupper( wp_generate_password( 7, false, false ) );
        }

        $code_exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE subscriber_code = %s", $subscriber_code ) );
        if ( $code_exists ) {
            $subscriber_code = 'SUB-' . strtoupper( wp_generate_password( 7, false, false ) );
        }

        $app_source = sanitize_text_field( $data['application_source'] ?? 'admin' );

        $insert_data = [
            'subscriber_code'          => $subscriber_code,
            'application_source'       => $app_source,
            'subscriber_type'          => $subscriber_type,
            'name'                     => $name,
            'phone'                    => $phone,
            'email'                    => $email,
            'institute_id'             => $institute_id,
            'student_identifier'       => $student_identifier,
            'students_json'            => ! empty( $data['students_json'] ) ? ( is_array( $data['students_json'] ) ? wp_json_encode( $data['students_json'] ) : $data['students_json'] ) : null,
            'subscriber_address'       => $address,
            'delivery_address'         => $delivery_address,
            'plan_id'                  => $plan ? $plan->id : null,
            'copies_count'             => $copies_count,
            'duration_months_snapshot' => $duration_months,
            'issues_included_snapshot' => $issues_included,
            'agreed_amount'            => $agreed_amount,
            'start_date'               => ( $status === 'Active' ) ? $start_date : null,
            'end_date'                 => ( $status === 'Active' ) ? $end_date : null,
            'status'                   => $status,
            'payment_status'           => 'Unpaid',
            'created_by'               => get_current_user_id() ?: null,
            'created_at'               => current_time( 'mysql' ),
        ];

        $inserted = $wpdb->insert( $table, $insert_data );
        if ( ! $inserted ) {
            return new WP_Error( 'db_error', $wpdb->last_error ?: __( 'Could not save subscriber to database.', 'magazine-manager' ) );
        }

        $sub_id = $wpdb->insert_id;

        // Record initial payment if requested
        if ( ! empty( $data['record_payment'] ) && ! empty( $data['payment_amount'] ) ) {
            $pay_amount = (float) $data['payment_amount'];
            if ( $pay_amount > 0 ) {
                $pay_ref    = ! empty( $data['payment_reference'] ) ? sanitize_text_field( $data['payment_reference'] ) : 'INIT-' . strtoupper( wp_generate_password( 6, false, false ) );
                $pay_method = sanitize_text_field( $data['payment_method'] ?? 'Cash' );
                $pay_status = sanitize_text_field( $data['payment_verification'] ?? 'verified' );

                AM_Payments::record_payment( [
                    'subscription_id'       => $sub_id,
                    'amount'                => $pay_amount,
                    'payment_method'        => $pay_method,
                    'transaction_reference' => $pay_ref,
                    'status'                => $pay_status,
                    'paid_at'               => current_time( 'mysql' ),
                    'notes'                 => sanitize_textarea_field( $data['payment_notes'] ?? 'Initial payment recorded during subscriber creation.' ),
                ] );

                self::sync_payment_status( $sub_id );
            }
        }

        return $sub_id;
    }

    /**
     * Get students list for an institutional subscription.
     */
    public static function get_students( $sub ) {
        if ( is_numeric( $sub ) ) {
            $sub = self::get( $sub );
        }
        if ( ! $sub ) {
            return [];
        }

        // 1. Direct from students_json column
        if ( ! empty( $sub->students_json ) ) {
            $decoded = json_decode( $sub->students_json, true );
            if ( is_array( $decoded ) && ! empty( $decoded ) ) {
                return $decoded;
            }
        }

        // 2. From am_pending_subscriptions option
        $pending = get_option( 'am_pending_subscriptions', [] );
        if ( ! empty( $sub->subscriber_code ) && isset( $pending[ $sub->subscriber_code ]['students'] ) ) {
            return $pending[ $sub->subscriber_code ]['students'];
        }

        return [];
    }
}
