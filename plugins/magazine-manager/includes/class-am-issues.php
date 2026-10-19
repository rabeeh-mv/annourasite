<?php
/**
 * Magazine Issues & Issue Delivery Allocation
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Issues {

    /**
     * Get all issues.
     */
    public static function get_all( $args = [] ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_magazine_issues';

        $where = [ '1=1' ];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $params[] = $args['status'];
        }

        $where_sql = implode( ' AND ', $where );
        $sql = "SELECT * FROM $table WHERE $where_sql ORDER BY publication_date DESC, id DESC";

        if ( ! empty( $params ) ) {
            return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        }
        return $wpdb->get_results( $sql );
    }

    /**
     * Get single issue.
     */
    public static function get( $id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_magazine_issues';
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    }

    /**
     * Save issue (create or update).
     */
    public static function save( $data, $id = 0 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_magazine_issues';

        $save_data = [
            'issue_number'          => sanitize_text_field( $data['issue_number'] ?? '' ),
            'title'                 => sanitize_text_field( $data['title'] ?? '' ),
            'publication_date'      => sanitize_text_field( $data['publication_date'] ?? current_time( 'Y-m-d' ) ),
            'cover_image_id'        => ! empty( $data['cover_image_id'] ) ? absint( $data['cover_image_id'] ) : null,
            'pdf_file'              => sanitize_text_field( $data['pdf_file'] ?? '' ),
            'summary'               => sanitize_textarea_field( $data['summary'] ?? '' ),
            'status'                => sanitize_text_field( $data['status'] ?? 'draft' ),
            'digital_access_policy' => sanitize_text_field( $data['digital_access_policy'] ?? 'restricted' ),
        ];

        if ( $id > 0 ) {
            $wpdb->update( $table, $save_data, [ 'id' => $id ] );
            return $id;
        } else {
            $save_data['created_by'] = get_current_user_id();
            $wpdb->insert( $table, $save_data );
            return $wpdb->insert_id;
        }
    }

    /**
     * Allocate issue to all active eligible subscriptions.
     */
    public static function allocate( $issue_id ) {
        global $wpdb;
        $table_subs  = $wpdb->prefix . 'am_subscriptions';
        $table_alloc = $wpdb->prefix . 'am_subscription_issues';

        $issue = self::get( $issue_id );
        if ( ! $issue ) {
            return 0;
        }

        // Active subscriptions
        $subs = $wpdb->get_results( "SELECT id, copies_count FROM $table_subs WHERE status = 'Active'" );
        $count = 0;

        foreach ( $subs as $sub ) {
            // Check if already allocated
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM $table_alloc WHERE subscription_id = %d AND magazine_issue_id = %d",
                $sub->id, $issue_id
            ) );

            if ( ! $exists ) {
                $wpdb->insert( $table_alloc, [
                    'subscription_id'   => $sub->id,
                    'magazine_issue_id' => $issue_id,
                    'status'            => 'allocated',
                    'delivery_quantity' => $sub->copies_count ?: 1,
                    'created_at'        => current_time( 'mysql' ),
                ] );
                $count++;
            }
        }

        return $count;
    }

    /**
     * Get allocations for an issue.
     */
    public static function get_allocations( $issue_id ) {
        global $wpdb;
        $table_alloc = $wpdb->prefix . 'am_subscription_issues';
        $table_subs  = $wpdb->prefix . 'am_subscriptions';

        $sql = "SELECT a.*, s.subscriber_code, s.name, s.phone, s.delivery_address, s.subscriber_type
                FROM $table_alloc a
                LEFT JOIN $table_subs s ON a.subscription_id = s.id
                WHERE a.magazine_issue_id = %d
                ORDER BY a.id DESC";

        return $wpdb->get_results( $wpdb->prepare( $sql, $issue_id ) );
    }

    /**
     * Update dispatch or delivery status.
     */
    public static function update_delivery( $alloc_id, $status, $tracking = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscription_issues';

        $update = [ 'status' => $status ];
        if ( ! empty( $tracking ) ) {
            $update['tracking_reference'] = $tracking;
        }

        if ( $status === 'dispatched' ) {
            $update['dispatched_at'] = current_time( 'mysql' );
        } elseif ( $status === 'delivered' ) {
            $update['delivered_at'] = current_time( 'mysql' );
        }

        return $wpdb->update( $table, $update, [ 'id' => $alloc_id ] );
    }
}
