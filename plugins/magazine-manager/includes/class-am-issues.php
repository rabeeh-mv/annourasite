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
     * Adds missing eligible recipients without removing already allocated copies.
     */
    public static function allocate( $issue_id ) {
        global $wpdb;
        $table_subs  = $wpdb->prefix . 'am_subscriptions';
        $table_alloc = $wpdb->prefix . 'am_subscription_issues';
        $table_plans = $wpdb->prefix . 'am_subscription_plans';

        $issue = self::get( $issue_id );
        if ( ! $issue ) {
            return new WP_Error( 'invalid_issue', 'Choose a valid magazine edition.' );
        }

        // Re-running this function must never remove existing allocations.
        // A final issue can legitimately leave the subscription Expired while
        // its physical delivery is still pending.
        $subs = $wpdb->get_results(
            "SELECT s.*, p.issues_included, p.duration_months
             FROM $table_subs s
             LEFT JOIN $table_plans p ON s.plan_id = p.id
             WHERE s.status = 'Active'"
        );
        if ( ! is_array( $subs ) || $wpdb->last_error ) {
            return new WP_Error( 'recipient_load_failed', 'Could not load eligible subscribers.' );
        }
        $count = 0;
        $failed = 0;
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
                $inserted = $wpdb->insert( $table_alloc, [
                    'subscription_id'   => $sub->id,
                    'magazine_issue_id' => $issue_id,
                    'status'            => 'allocated',
                    'delivery_quantity' => $sub->copies_count ?: 1,
                    'created_at'        => current_time( 'mysql' ),
                ] );
                if ( ! $inserted ) {
                    // Another request may already have allocated this subscriber.
                    $existing = $wpdb->get_var( $wpdb->prepare(
                        "SELECT id FROM $table_alloc WHERE subscription_id = %d AND magazine_issue_id = %d", $sub->id, $issue_id
                    ) );
                    if ( ! $existing ) $failed++;
                    continue;
                }
                $count++;

                // Check if this newly added allocation now completes their total plan quota
                $max_issues = AM_Subscriptions::get_plan_issues_limit( $sub );
                $total_allocated = AM_Subscriptions::get_allocated_issues_count( $sub->id );
                if ( $total_allocated >= $max_issues ) {
                    $wpdb->update( $table_subs, [ 'status' => 'Expired' ], [ 'id' => $sub->id ] );
                }
            }
        }

        if ( $failed ) {
            return new WP_Error( 'allocation_failed', sprintf( '%d recipients added; %d could not be added. Retry to add the remaining recipients.', $count, $failed ) );
        }
        return $count;
    }

    /**
     * Get physical delivery recipients and their contact details.
     */
    public static function get_allocations( $issue_id ) {
        global $wpdb;
        $table_alloc = $wpdb->prefix . 'am_subscription_issues';
        $table_subs  = $wpdb->prefix . 'am_subscriptions';
        $sql = "SELECT a.id, a.subscription_id, a.magazine_issue_id, a.status,
                       a.delivery_quantity, a.dispatched_at, a.delivered_at,
                       s.subscriber_code, s.name, s.phone, s.delivery_address,
                       s.subscriber_type, s.status AS sub_status
                FROM $table_alloc a
                LEFT JOIN $table_subs s ON a.subscription_id = s.id
                WHERE a.magazine_issue_id = %d
                ORDER BY s.name ASC, a.id ASC";

        return $wpdb->get_results( $wpdb->prepare( $sql, $issue_id ) );
    }

    /**
     * Change selected recipients' physical delivery status for one issue.
     * Repeated saves preserve dates; corrections clear dates that no longer apply.
     */
    public static function batch_update_delivery( $issue_id, $alloc_ids, $status ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_subscription_issues';
        $issue_id = absint( $issue_id );
        if ( ! $issue_id || ! self::get( $issue_id ) ) {
            return new WP_Error( 'invalid_issue', 'Choose a valid magazine edition.' );
        }
        if ( ! in_array( $status, [ 'allocated', 'dispatched', 'delivered' ], true ) ) {
            return new WP_Error( 'invalid_status', 'Choose a valid delivery status.' );
        }
        $ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $alloc_ids ) ) ) );
        if ( ! $ids ) {
            return new WP_Error( 'empty_selection', 'Select at least one recipient.' );
        }
        $ids_in = implode( ',', $ids );
        $matched = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE magazine_issue_id = %d AND id IN ($ids_in)",
            $issue_id
        ) );
        if ( count( $ids ) !== $matched ) {
            return new WP_Error( 'invalid_selection', 'One or more recipients do not belong to this edition. Refresh the list.' );
        }

        $now = current_time( 'mysql' );
        if ( 'allocated' === $status ) {
            $sql = $wpdb->prepare( "UPDATE $table SET status = %s, dispatched_at = NULL, delivered_at = NULL WHERE magazine_issue_id = %d AND id IN ($ids_in)", $status, $issue_id );
        } elseif ( 'dispatched' === $status ) {
            $sql = $wpdb->prepare( "UPDATE $table SET status = %s, dispatched_at = COALESCE(dispatched_at, %s), delivered_at = NULL WHERE magazine_issue_id = %d AND id IN ($ids_in)", $status, $now, $issue_id );
        } else {
            $sql = $wpdb->prepare( "UPDATE $table SET status = %s, delivered_at = COALESCE(delivered_at, %s) WHERE magazine_issue_id = %d AND id IN ($ids_in)", $status, $now, $issue_id );
        }
        $result = $wpdb->query( $sql );
        return false === $result ? new WP_Error( 'distribution_save_failed', 'Unable to update the delivery status.' ) : $result;
    }
}
