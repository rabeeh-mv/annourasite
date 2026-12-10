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
            'summary'               => sanitize_textarea_field( $data['summary'] ?? '' ),
            'status'                => sanitize_text_field( $data['status'] ?? 'draft' ),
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
     * Prevents subscribers whose plan has completed (e.g. 1-month subscriber who already received their edition)
     * from being allocated again in subsequent issues, and prunes any spurious un-dispatched allocations on re-sync.
     */
    public static function allocate( $issue_id ) {
        global $wpdb;
        $table_subs  = $wpdb->prefix . 'am_subscriptions';
        $table_alloc = $wpdb->prefix . 'am_subscription_issues';
        $table_plans = $wpdb->prefix . 'am_subscription_plans';

        $issue = self::get( $issue_id );
        if ( ! $issue ) {
            return 0;
        }

        // 1. RE-SYNC CLEANUP:
        // Find existing allocations on this issue that are still in 'allocated' status (pending dispatch).
        // If the subscriber has already completed their plan quota prior to this issue,
        // or their subscription is inactive/expired/cancelled, prune the allocation so re-syncing
        // immediately removes any previously mistakenly allocated rows.
        $pending_allocs = $wpdb->get_results( $wpdb->prepare(
            "SELECT a.id, a.subscription_id, a.status 
             FROM $table_alloc a 
             WHERE a.magazine_issue_id = %d AND a.status = 'allocated'",
            $issue_id
        ) );

        if ( ! empty( $pending_allocs ) ) {
            foreach ( $pending_allocs as $pa ) {
                $sub = AM_Subscriptions::get( $pa->subscription_id );
                if ( ! $sub || in_array( $sub->status, [ 'Cancelled', 'Rejected', 'Expired' ], true ) || AM_Subscriptions::is_plan_completed( $sub, $issue_id ) ) {
                    $wpdb->delete( $table_alloc, [ 'id' => $pa->id ] );
                    if ( $sub && $sub->status === 'Active' && AM_Subscriptions::is_plan_completed( $sub, $issue_id ) ) {
                        $wpdb->update( $table_subs, [ 'status' => 'Expired' ], [ 'id' => $sub->id ] );
                    }
                }
            }
        }

        // 2. ALLOCATE TO ELIGIBLE ACTIVE SUBSCRIPTIONS:
        $subs = $wpdb->get_results(
            "SELECT s.*, p.issues_included, p.duration_months
             FROM $table_subs s
             LEFT JOIN $table_plans p ON s.plan_id = p.id
             WHERE s.status = 'Active'"
        );
        $count = 0;
        $today = current_time( 'Y-m-d' );

        foreach ( $subs as $sub ) {
            // Check end_date expiration
            if ( ! empty( $sub->end_date ) && $sub->end_date !== '0000-00-00' && $sub->end_date < $today ) {
                $wpdb->update( $table_subs, [ 'status' => 'Expired' ], [ 'id' => $sub->id ] );
                continue;
            }

            // Check if subscriber's plan quota is already completed (excluding this issue)
            if ( AM_Subscriptions::is_plan_completed( $sub, $issue_id ) ) {
                $wpdb->update( $table_subs, [ 'status' => 'Expired' ], [ 'id' => $sub->id ] );
                continue;
            }

            // Check if already allocated to this specific issue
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

                // Check if this newly added allocation now completes their total plan quota
                $max_issues = AM_Subscriptions::get_plan_issues_limit( $sub );
                $total_allocated = AM_Subscriptions::get_allocated_issues_count( $sub->id );
                if ( $total_allocated >= $max_issues ) {
                    $wpdb->update( $table_subs, [ 'status' => 'Expired' ], [ 'id' => $sub->id ] );
                }
            }
        }

        return $count;
    }

    /**
     * Get allocations for an issue with plan and subscriber metadata.
     */
    public static function get_allocations( $issue_id ) {
        global $wpdb;
        $table_alloc = $wpdb->prefix . 'am_subscription_issues';
        $table_subs  = $wpdb->prefix . 'am_subscriptions';
        $table_plans = $wpdb->prefix . 'am_subscription_plans';

        $sql = "SELECT a.*, s.subscriber_code, s.name, s.phone, s.email, s.delivery_address, s.subscriber_type, 
                       s.student_identifier, s.students_json, s.status AS sub_status,
                       s.issues_included_snapshot, s.duration_months_snapshot,
                       p.name AS plan_name, p.issues_included AS plan_issues_included
                FROM $table_alloc a
                LEFT JOIN $table_subs s ON a.subscription_id = s.id
                LEFT JOIN $table_plans p ON s.plan_id = p.id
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
