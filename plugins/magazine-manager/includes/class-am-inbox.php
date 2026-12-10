<?php
/**
 * External Article Submissions Review Queue & Draft Conversion
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Inbox {

    /**
     * Get submissions.
     */
    public static function get_all( $args = [] ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';

        $where = [ '1=1' ];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $params[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[] = '(submission_reference LIKE %s OR author_name LIKE %s OR author_email LIKE %s OR article_title LIKE %s OR academic_affiliation LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = implode( ' AND ', $where );
        $sql = "SELECT s.*, u.display_name AS reviewer_name
                FROM $table s
                LEFT JOIN {$wpdb->users} u ON s.reviewer_user_id = u.ID
                WHERE $where_sql
                ORDER BY s.id DESC";

        if ( ! empty( $params ) ) {
            return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        }
        return $wpdb->get_results( $sql );
    }

    /**
     * Get single submission.
     */
    public static function get( $id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    }

    /**
     * Update review decision and notes.
     */
    public static function update_decision( $id, $status, $notes = '', $reviewer_id = 0 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';

        $data = [
            'status'           => sanitize_text_field( $status ),
            'editorial_notes'  => sanitize_textarea_field( $notes ),
            'reviewer_user_id' => $reviewer_id ?: get_current_user_id(),
            'reviewed_at'      => current_time( 'mysql' ),
        ];

        return $wpdb->update( $table, $data, [ 'id' => $id ] );
    }

    /**
     * Convert an accepted submission into a WordPress draft post.
     * Note: Per product.md §3.8: Acceptance never auto-publishes; it creates a draft for editor review.
     */
    public static function convert_to_draft( $submission_id, $actor_id = 0 ) {
        global $wpdb;
        $sub = self::get( $submission_id );
        if ( ! $sub ) {
            return false;
        }

        $content          = ! empty( $sub->article_text ) ? $sub->article_text : $sub->summary;
        $affiliation_note = ! empty( $sub->academic_affiliation ) ? " | {$sub->academic_affiliation}" : '';

        // Create draft post
        $post_data = [
            'post_title'    => $sub->article_title,
            'post_content'  => "<!-- Submitted by: {$sub->author_name}{$affiliation_note} <{$sub->author_email}> -->\n\n" . $content,
            'post_status'   => 'draft',
            'post_type'     => 'post',
            'post_author'   => $actor_id ?: get_current_user_id(),
        ];

        if ( $sub->category_id ) {
            $post_data['post_category'] = [ $sub->category_id ];
        }

        $post_id = wp_insert_post( $post_data );

        if ( ! is_wp_error( $post_id ) ) {
            // Store meta linking back to submission reference
            update_post_meta( $post_id, '_am_submission_ref', $sub->submission_reference );
            update_post_meta( $post_id, '_am_original_author', $sub->author_name );
            update_post_meta( $post_id, '_am_original_email', $sub->author_email );
            if ( ! empty( $sub->academic_affiliation ) ) {
                update_post_meta( $post_id, '_am_academic_affiliation', $sub->academic_affiliation );
            }
            if ( ! empty( $sub->protected_file_path ) ) {
                update_post_meta( $post_id, '_am_submission_file', $sub->protected_file_path );
            }
            if ( ! empty( $sub->protected_file_path_2 ) ) {
                update_post_meta( $post_id, '_am_submission_file_2', $sub->protected_file_path_2 );
            }
            if ( ! empty( $sub->original_file_name ) ) {
                update_post_meta( $post_id, '_am_submission_filename', $sub->original_file_name );
            }
            if ( ! empty( $sub->original_file_name_2 ) ) {
                update_post_meta( $post_id, '_am_submission_filename_2', $sub->original_file_name_2 );
            }

            // Update submission record with converted post ID and Accepted status
            $table = $wpdb->prefix . 'am_article_submissions';
            $wpdb->update( $table, [
                'converted_post_id' => $post_id,
                'status'            => 'Accepted',
                'reviewer_user_id'  => $actor_id ?: get_current_user_id(),
                'reviewed_at'       => current_time( 'mysql' ),
            ], [ 'id' => $submission_id ] );

            return $post_id;
        }

        return false;
    }
}
