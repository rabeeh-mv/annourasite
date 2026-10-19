<?php
/**
 * Payment Ledger & Verification Handler
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Payments {

    /**
     * Get list of payments with filtering.
     */
    public static function get_all( $args = [] ) {
        global $wpdb;
        $table_pays = $wpdb->prefix . 'am_payments';
        $table_subs = $wpdb->prefix . 'am_subscriptions';

        $where = [ '1=1' ];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'p.status = %s';
            $params[] = $args['status'];
        }

        if ( ! empty( $args['subscription_id'] ) ) {
            $where[] = 'p.subscription_id = %d';
            $params[] = $args['subscription_id'];
        }

        if ( ! empty( $args['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[] = '(p.transaction_reference LIKE %s OR s.name LIKE %s OR s.subscriber_code LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = implode( ' AND ', $where );
        $limit  = isset( $args['limit'] ) ? absint( $args['limit'] ) : 20;
        $offset = isset( $args['offset'] ) ? absint( $args['offset'] ) : 0;

        $sql = "SELECT p.*, s.name AS subscriber_name, s.subscriber_code, s.subscriber_type, u.display_name AS verifier_name
                FROM $table_pays p
                LEFT JOIN $table_subs s ON p.subscription_id = s.id
                LEFT JOIN {$wpdb->users} u ON p.verified_by = u.ID
                WHERE $where_sql
                ORDER BY p.id DESC
                LIMIT $offset, $limit";

        if ( ! empty( $params ) ) {
            return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        }
        return $wpdb->get_results( $sql );
    }

    /**
     * Record a new payment entry.
     */
    public static function record_payment( $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_payments';

        $insert_data = [
            'subscription_id'       => ! empty( $data['subscription_id'] ) ? absint( $data['subscription_id'] ) : null,
            'amount'                => (float) ( $data['amount'] ?? 0.00 ),
            'currency'              => 'INR',
            'payment_method'        => sanitize_text_field( $data['payment_method'] ?? 'UPI' ),
            'transaction_reference' => sanitize_text_field( $data['transaction_reference'] ?? '' ),
            'status'                => sanitize_text_field( $data['status'] ?? 'pending' ),
            'paid_at'               => ! empty( $data['paid_at'] ) ? sanitize_text_field( $data['paid_at'] ) : current_time( 'mysql' ),
            'notes'                 => sanitize_textarea_field( $data['notes'] ?? '' ),
        ];

        // If recorded directly as verified by staff
        if ( $insert_data['status'] === 'verified' ) {
            $insert_data['verified_by'] = get_current_user_id();
            $insert_data['verified_at'] = current_time( 'mysql' );
        }

        $wpdb->insert( $table, $insert_data );
        $pay_id = $wpdb->insert_id;

        if ( $insert_data['subscription_id'] ) {
            AM_Subscriptions::sync_payment_status( $insert_data['subscription_id'] );
        }

        return $pay_id;
    }

    /**
     * Verify payment after checking actual bank/UPI records.
     */
    public static function verify( $payment_id, $actor_id, $notes = '' ) {
        global $wpdb;
        $table_pays  = $wpdb->prefix . 'am_payments';
        $table_audit = $wpdb->prefix . 'am_payment_audit_log';

        $payment = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_pays WHERE id = %d", $payment_id ) );
        if ( ! $payment ) {
            return false;
        }

        $wpdb->update( $table_pays, [
            'status'      => 'verified',
            'verified_by' => $actor_id,
            'verified_at' => current_time( 'mysql' ),
            'notes'       => ! empty( $notes ) ? $notes : $payment->notes,
        ], [ 'id' => $payment_id ] );

        // Audit log
        $wpdb->insert( $table_audit, [
            'payment_id'    => $payment_id,
            'actor_user_id' => $actor_id,
            'action'        => 'verified',
            'old_status'    => $payment->status,
            'new_status'    => 'verified',
            'notes'         => $notes,
        ] );

        // Recalculate subscription balance
        if ( $payment->subscription_id ) {
            AM_Subscriptions::sync_payment_status( $payment->subscription_id );
        }

        return true;
    }

    /**
     * Reject a payment.
     */
    public static function reject( $payment_id, $actor_id, $reason = '' ) {
        global $wpdb;
        $table_pays  = $wpdb->prefix . 'am_payments';
        $table_audit = $wpdb->prefix . 'am_payment_audit_log';

        $payment = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_pays WHERE id = %d", $payment_id ) );
        if ( ! $payment ) {
            return false;
        }

        $wpdb->update( $table_pays, [
            'status'           => 'rejected',
            'rejection_reason' => $reason,
        ], [ 'id' => $payment_id ] );

        // Audit log
        $wpdb->insert( $table_audit, [
            'payment_id'    => $payment_id,
            'actor_user_id' => $actor_id,
            'action'        => 'rejected',
            'old_status'    => $payment->status,
            'new_status'    => 'rejected',
            'notes'         => $reason,
        ] );

        if ( $payment->subscription_id ) {
            AM_Subscriptions::sync_payment_status( $payment->subscription_id );
        }

        return true;
    }

    /**
     * Totals for dashboard KPIs.
     */
    public static function get_verified_total() {
        global $wpdb;
        $table = $wpdb->prefix . 'am_payments';
        return (float) $wpdb->get_var( "SELECT SUM(amount) FROM $table WHERE status = 'verified'" );
    }

    public static function get_pending_total() {
        global $wpdb;
        $table = $wpdb->prefix . 'am_payments';
        return (float) $wpdb->get_var( "SELECT SUM(amount) FROM $table WHERE status = 'pending'" );
    }
}
