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
            'cover_image_url'       => ! empty( $data['cover_image_url'] ) ? esc_url_raw( $data['cover_image_url'] ) : '',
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
     * Get published issues only (for public website).
     */
    public static function get_published() {
        return self::get_all( [ 'status' => 'published' ] );
    }

    /**
     * Get cover image URL for an issue (uploaded attachment, custom URL, or theme fallback).
     */
    public static function get_cover_url( $issue ) {
        if ( ! empty( $issue->cover_image_id ) ) {
            $attach_url = wp_get_attachment_image_url( $issue->cover_image_id, 'full' );
            if ( $attach_url ) {
                return $attach_url;
            }
        }

        if ( ! empty( $issue->cover_image_url ) ) {
            return $issue->cover_image_url;
        }

        // Default editorial fallback
        if ( function_exists( 'get_template_directory_uri' ) ) {
            return get_template_directory_uri() . '/assets/images/cover-issue-12.svg';
        }

        return '';
    }

    /**
     * Get all articles connected to this magazine issue.
     */
    public static function get_connected_articles( $issue_id ) {
        if ( ! $issue_id ) {
            return [];
        }

        return get_posts( [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => [
                [
                    'key'     => '_am_magazine_issue_id',
                    'value'   => $issue_id,
                    'compare' => '=',
                ],
            ],
            'orderby'        => 'meta_value_num date',
            'order'          => 'ASC',
        ] );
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

        $sql = "SELECT a.*, s.subscriber_code, s.name, s.phone, s.email, s.delivery_address, s.subscriber_type, s.student_identifier, s.students_json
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
            $update['tracking_reference'] = sanitize_text_field( $tracking );
        }

        if ( $status === 'dispatched' ) {
            $update['dispatched_at'] = current_time( 'mysql' );
        } elseif ( $status === 'delivered' ) {
            $update['delivered_at'] = current_time( 'mysql' );
        }

        return $wpdb->update( $table, $update, [ 'id' => absint( $alloc_id ) ] );
    }

    /**
     * Batch update delivery status and tracking references.
     */
    public static function batch_update_delivery( $alloc_ids, $status, $tracking = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscription_issues';

        if ( empty( $alloc_ids ) ) {
            return 0;
        }

        $clean_ids = array_filter( array_map( 'absint', (array) $alloc_ids ) );
        if ( empty( $clean_ids ) ) {
            return 0;
        }

        $ids_in = implode( ',', $clean_ids );
        $update_data = [ 'status' => $status ];

        if ( ! empty( $tracking ) ) {
            $update_data['tracking_reference'] = sanitize_text_field( $tracking );
        }

        if ( $status === 'dispatched' ) {
            $update_data['dispatched_at'] = current_time( 'mysql' );
        } elseif ( $status === 'delivered' ) {
            $update_data['delivered_at'] = current_time( 'mysql' );
        }

        $set_parts = [];
        $params    = [];
        foreach ( $update_data as $col => $val ) {
            $set_parts[] = "$col = %s";
            $params[]    = $val;
        }
        $set_sql = implode( ', ', $set_parts );

        $sql = "UPDATE $table SET $set_sql WHERE id IN ($ids_in)";
        return $wpdb->query( $wpdb->prepare( $sql, $params ) );
    }
}
