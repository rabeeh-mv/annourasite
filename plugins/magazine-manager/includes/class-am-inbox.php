<?php
/**
 * Private article submissions and inbox folders.
 *
 * @package MagazineManager
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_Inbox {

    public static function statuses() {
        return [ 'Submitted', 'Read', 'Approved' ];
    }

    // Map old editorial states for display/filtering without overwriting historical records.
    public static function status_map() {
        return [
            'Submitted' => [ 'Submitted', 'Received' ],
            'Read'      => [ 'Read', 'Under Review', 'Revision Requested', 'Rejected' ],
            'Approved'  => [ 'Approved', 'Accepted', 'Editing', 'Ready for Magazine', 'Included in Magazine' ],
        ];
    }

    public static function display_status( $status ) {
        foreach ( self::status_map() as $label => $values ) {
            if ( in_array( $status, $values, true ) ) {
                return $label;
            }
        }
        return 'Read';
    }

    public static function get_all( $args = [] ) {
        global $wpdb;
        $table = $wpdb->prefix . 'am_article_submissions';
        $groups = $wpdb->prefix . 'am_inbox_groups';
        $where = [ '1=1' ];
        $params = [];
        $map = self::status_map();

        if ( isset( $map[ $args['status'] ?? '' ] ) ) {
            $values = $map[ $args['status'] ];
            $where[] = 's.status IN (' . implode( ',', array_fill( 0, count( $values ), '%s' ) ) . ')';
            $params = array_merge( $params, $values );
        }
        if ( isset( $args['group'] ) && '' !== $args['group'] ) {
            $id = absint( $args['group'] );
            if ( $id ) {
                $where[] = 'g.id = %d';
                $params[] = $id;
            } else {
                $where[] = 'g.id IS NULL';
            }
        }
        if ( ! empty( $args['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[] = '(s.submission_reference LIKE %s OR s.author_name LIKE %s OR s.author_email LIKE %s OR s.author_phone LIKE %s OR s.article_title LIKE %s)';
            $params = array_merge( $params, array_fill( 0, 5, $like ) );
        }
        $where_sql = implode( ' AND ', $where );
        $sql = "SELECT s.*, g.name AS group_name FROM $table s LEFT JOIN $groups g ON s.inbox_group_id = g.id WHERE $where_sql ORDER BY s.id DESC";
        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}am_article_submissions WHERE id = %d", $id ) );
    }

    // Kept for legacy manuscript downloads; original submission text is shown in the inbox.
    public static function manuscript_title( $sub ) {
        return $sub->edited_article_title ?? $sub->article_title;
    }

    public static function manuscript_text( $sub ) {
        if ( isset( $sub->edited_article_text ) ) {
            return $sub->edited_article_text;
        }
        return html_entity_decode( wp_strip_all_tags( preg_replace( '/<\/(?:p|div|li|h[1-6])\s*>|<br\s*\/?\s*>/i', "\n", (string) $sub->article_text ) ), ENT_QUOTES, 'UTF-8' );
    }

    public static function groups() {
        global $wpdb;
        return $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}am_inbox_groups ORDER BY name ASC" ) ?: [];
    }

    public static function group_exists( $id ) {
        global $wpdb;
        return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}am_inbox_groups WHERE id = %d", $id ) );
    }

    public static function save_group( $id, $name ) {
        global $wpdb;
        $name = sanitize_text_field( $name );
        if ( '' === $name || ( function_exists( 'mb_strlen' ) ? mb_strlen( $name ) : strlen( $name ) ) > 150 ) {
            return new WP_Error( 'invalid_group', 'Enter a group name of up to 150 characters.' );
        }
        $table = $wpdb->prefix . 'am_inbox_groups';
        if ( $id && ! self::group_exists( $id ) ) {
            return new WP_Error( 'missing_group', 'Group not found.' );
        }
        $duplicate = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE name = %s AND id <> %d", $name, $id ) );
        if ( $duplicate ) {
            return new WP_Error( 'duplicate_group', 'A group with that name already exists.' );
        }
        $result = $id ? $wpdb->update( $table, [ 'name' => $name ], [ 'id' => $id ] ) : $wpdb->insert( $table, [ 'name' => $name ] );
        return false === $result ? new WP_Error( 'group_save_failed', 'Could not save group.' ) : true;
    }

    public static function delete_group( $id ) {
        global $wpdb;
        if ( ! $id || ! self::group_exists( $id ) ) {
            return new WP_Error( 'missing_group', 'Group not found.' );
        }
        // Only clear the folder assignment; submissions and attachments are never deleted.
        $cleared = $wpdb->update( $wpdb->prefix . 'am_article_submissions', [ 'inbox_group_id' => null ], [ 'inbox_group_id' => $id ] );
        if ( false === $cleared ) {
            return new WP_Error( 'group_delete_failed', 'Could not clear group assignments.' );
        }
        $result = $wpdb->delete( $wpdb->prefix . 'am_inbox_groups', [ 'id' => $id ] );
        return false === $result ? new WP_Error( 'group_delete_failed', 'Could not delete group.' ) : true;
    }

    public static function move_submissions( $ids, $group_id ) {
        global $wpdb;
        $ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
        if ( ! $ids ) {
            return new WP_Error( 'no_selection', 'Select at least one submission.' );
        }
        if ( $group_id && ! self::group_exists( $group_id ) ) {
            return new WP_Error( 'missing_group', 'Group not found.' );
        }
        $table = $wpdb->prefix . 'am_article_submissions';
        $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
        $value = $group_id ? '%d' : 'NULL';
        $params = $group_id ? array_merge( [ $group_id ], $ids ) : $ids;
        $result = $wpdb->query( $wpdb->prepare( "UPDATE $table SET inbox_group_id = $value WHERE id IN ($placeholders)", $params ) );
        return false === $result ? new WP_Error( 'move_failed', 'Could not move submissions.' ) : true;
    }

    public static function save_editorial( $id, $data, $actor_id ) {
        global $wpdb;
        $sub = self::get( $id );
        if ( ! $sub ) {
            return new WP_Error( 'missing_submission', 'Submission not found.' );
        }
        $status = sanitize_text_field( $data['status'] ?? '' );
        if ( ! in_array( $status, self::statuses(), true ) ) {
            return new WP_Error( 'invalid_status', 'Choose a valid status.' );
        }
        $group_id = absint( $data['inbox_group_id'] ?? 0 );
        if ( $group_id && ! self::group_exists( $group_id ) ) {
            return new WP_Error( 'missing_group', 'Group not found.' );
        }
        $update = [ 'inbox_group_id' => $group_id ?: null ];
        // Preserve legacy status on a folder-only change.
        if ( $status !== self::display_status( $sub->status ) ) {
            $update['status'] = $status;
            $update['reviewed_at'] = current_time( 'mysql' );
            $update['reviewer_user_id'] = $actor_id;
        }
        $result = $wpdb->update( $wpdb->prefix . 'am_article_submissions', $update, [ 'id' => $id ] );
        return false === $result ? new WP_Error( 'inbox_save_failed', 'Could not save submission.' ) : true;
    }
}
