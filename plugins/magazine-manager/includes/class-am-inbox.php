<?php
/**
 * Private manuscript review and magazine-production queue.
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Inbox {

    public static function statuses() {
        return [ 'Received', 'Under Review', 'Revision Requested', 'Accepted', 'Editing', 'Ready for Magazine', 'Included in Magazine', 'Rejected' ];
    }

    /**
     * Retrieve internal manuscripts, optionally filtered by issue or review status.
     */
    public static function get_all( $args = [] ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';
        $issues = $wpdb->prefix . 'am_magazine_issues';
        $where = [ '1=1' ];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[] = 's.status = %s';
            $params[] = $args['status'];
        }
        if ( ! empty( $args['magazine_issue_id'] ) ) {
            $where[] = 's.magazine_issue_id = %d';
            $params[] = absint( $args['magazine_issue_id'] );
        }
        if ( ! empty( $args['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[] = '(s.submission_reference LIKE %s OR s.author_name LIKE %s OR s.author_email LIKE %s OR s.article_title LIKE %s OR s.edited_article_title LIKE %s OR s.academic_affiliation LIKE %s)';
            $params = array_merge( $params, array_fill( 0, 6, $like ) );
        }

        $where_sql = implode( ' AND ', $where );
        $sql = "SELECT s.*, u.display_name AS reviewer_name, i.title AS issue_title, i.issue_number
                FROM $table s
                LEFT JOIN {$wpdb->users} u ON s.reviewer_user_id = u.ID
                LEFT JOIN $issues i ON s.magazine_issue_id = i.id
                WHERE $where_sql
                ORDER BY s.id DESC";

        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public static function get( $id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    }

    public static function manuscript_title( $sub ) {
        return $sub->edited_article_title ?? $sub->article_title;
    }

    public static function manuscript_text( $sub ) {
        if ( isset( $sub->edited_article_text ) ) {
            return $sub->edited_article_text;
        }
        // Original pasted text can contain allowed HTML; the production editor uses plain text.
        return html_entity_decode( wp_strip_all_tags( preg_replace( '/<\/(?:p|div|li|h[1-6])\s*>|<br\s*\/?\s*>/i', "\n", (string) $sub->article_text ) ), ENT_QUOTES, 'UTF-8' );
    }

    /**
     * Save review, working copy, and issue selection in the inbox table only.
     * Original submitted title, text, and files remain unchanged.
     */
    public static function save_editorial( $id, $data, $actor_id ) {
        global $wpdb;
        $sub = self::get( $id );
        if ( ! $sub ) {
            return new WP_Error( 'missing_submission', 'Submission not found.' );
        }

        $status = sanitize_text_field( $data['status'] ?? '' );
        if ( ! in_array( $status, self::statuses(), true ) ) {
            return new WP_Error( 'invalid_status', 'Choose a valid editorial status.' );
        }

        $issue_id = absint( $data['magazine_issue_id'] ?? 0 );
        if ( $issue_id && ! AM_Issues::get( $issue_id ) ) {
            return new WP_Error( 'invalid_issue', 'The selected magazine issue no longer exists.' );
        }
        if ( 'Included in Magazine' === $status && ! $issue_id ) {
            return new WP_Error( 'missing_issue', 'Choose a magazine issue before marking a manuscript as included.' );
        }

        $title = sanitize_text_field( $data['edited_article_title'] ?? self::manuscript_title( $sub ) );
        $text = sanitize_textarea_field( $data['edited_article_text'] ?? self::manuscript_text( $sub ) );
        $notes = sanitize_textarea_field( $data['editorial_notes'] ?? '' );
        if ( '' === $title ) {
            return new WP_Error( 'missing_title', 'The working title is required.' );
        }

        $reviewer_id = absint( $data['reviewer_user_id'] ?? 0 );
        if ( $reviewer_id && ! user_can( $reviewer_id, 'am_review_inbox' ) && ! user_can( $reviewer_id, 'administrator' ) ) {
            return new WP_Error( 'invalid_reviewer', 'Choose an authorized inbox reviewer.' );
        }
        $now = current_time( 'mysql' );
        $update = [
            'status'             => $status,
            'magazine_issue_id'  => $issue_id ?: null,
            'editorial_notes'    => $notes,
            'reviewer_user_id'   => $reviewer_id ?: null,
            'included_at'        => 'Included in Magazine' === $status
                ? ( 'Included in Magazine' === $sub->status && (int) $sub->magazine_issue_id === $issue_id && $sub->included_at ? $sub->included_at : $now )
                : null,
        ];

        // Review decisions/notes and copy edits have separate timestamps.
        if ( $status !== $sub->status || $notes !== (string) $sub->editorial_notes ) {
            $update['reviewed_at'] = $now;
            if ( ! $reviewer_id ) {
                $update['reviewer_user_id'] = $actor_id;
            }
        }
        if ( $title !== self::manuscript_title( $sub ) || $text !== self::manuscript_text( $sub ) ) {
            $update['edited_article_title'] = $title;
            $update['edited_article_text'] = $text;
            $update['editor_user_id'] = $actor_id;
            $update['edited_at'] = $now;
        }

        $result = $wpdb->update( $wpdb->prefix . 'am_article_submissions', $update, [ 'id' => $id ] );
        return false === $result ? new WP_Error( 'inbox_save_failed', 'Could not save the manuscript. Please retry.' ) : true;
    }
}
