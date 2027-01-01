<?php
// php tests/inbox-smoke.php
if ( PHP_SAPI !== 'cli' ) exit;
define( 'ABSPATH', __DIR__ . '/' );
function absint( $v ) { return abs( (int) $v ); }
function sanitize_text_field( $v ) { return trim( strip_tags( $v ) ); }
function wp_strip_all_tags( $v ) { return strip_tags( $v ); }
function current_time( $f ) { return '2027-01-01 12:00:00'; }
class WP_Error {
    public $code;
    public function __construct( $code, $message ) { $this->code = $code; }
}
class Fake_Inbox_DB {
    public $prefix = 'wp_';
    public $record;
    public $last_data;
    public $fail = false;
    public $group_present = true;
    public function prepare( $sql, $params ) { return $sql; }
    public function get_row( $sql ) { return clone $this->record; }
    public function get_var( $sql ) { return strpos( $sql, 'name = %s' ) !== false ? null : ( $this->group_present ? 5 : null ); }
    public function insert( $table, $data ) {
        if ( 'wp_am_inbox_groups' !== $table ) throw new RuntimeException( 'Unexpected insert.' );
        $this->group_present = true;
        return 1;
    }
    public function update( $table, $data, $where ) {
        if ( $this->fail ) return false;
        if ( 'wp_am_article_submissions' === $table ) {
            $this->last_data = $data;
            foreach ( $data as $key => $val ) $this->record->$key = $val;
        }
        return 1;
    }
    public function delete( $table, $where ) {
        if ( 'wp_am_inbox_groups' !== $table ) throw new RuntimeException( 'Must not delete articles.' );
        $this->group_present = false;
        return 1;
    }
    public function query( $sql ) { return $this->fail ? false : 1; }
}
function check( $condition, $message ) {
    if ( ! $condition ) throw new RuntimeException( $message );
}
require __DIR__ . '/../plugins/magazine-manager/includes/class-am-inbox.php';
$wpdb = new Fake_Inbox_DB();
$wpdb->record = (object) [
    'id' => 1, 'article_title' => 'Original', 'article_text' => '<p>Original text</p>',
    'edited_article_title' => 'Historical edit', 'edited_article_text' => 'Preserved',
    'status' => 'Received', 'magazine_issue_id' => 4, 'inbox_group_id' => null,
];
check( [ 'Submitted', 'Read', 'Approved' ] === AM_Inbox::statuses(), 'Exactly three statuses' );
check( 'Submitted' === AM_Inbox::display_status( 'Received' ), 'Legacy received' );
check( 'Read' === AM_Inbox::display_status( 'Rejected' ), 'Legacy rejected remains unapproved' );
check( 'Approved' === AM_Inbox::display_status( 'Included in Magazine' ), 'Legacy accepted' );
check( true === AM_Inbox::save_editorial( 1, [ 'status' => 'Submitted', 'inbox_group_id' => 5 ], 7 ), 'Set folder' );
check( 'Received' === $wpdb->record->status, 'Folder move preserves legacy status' );
check( 5 === $wpdb->record->inbox_group_id, 'Folder saved' );
check( true === AM_Inbox::save_editorial( 1, [ 'status' => 'Read', 'inbox_group_id' => 5 ], 7 ), 'Set read' );
check( 'Read' === $wpdb->record->status, 'Read saved' );
check( true === AM_Inbox::save_editorial( 1, [ 'status' => 'Approved', 'inbox_group_id' => 5 ], 7 ), 'Approve' );
check( 'Approved' === $wpdb->record->status, 'Approved saved' );
check( 'Original' === $wpdb->record->article_title && 4 === $wpdb->record->magazine_issue_id, 'Old manuscript data untouched' );
check( 'invalid_status' === AM_Inbox::save_editorial( 1, [ 'status' => 'publish' ], 7 )->code, 'No publishing' );
check( 'no_selection' === AM_Inbox::move_submissions( [], 5 )->code, 'No empty selection' );
check( true === AM_Inbox::move_submissions( [1,2], 5 ), 'Bulk move' );
check( true === AM_Inbox::save_group( 0, 'Test folder' ), 'Create group' );
check( true === AM_Inbox::save_group( 5, 'Renamed folder' ), 'Rename group' );
check( true === AM_Inbox::delete_group( 5 ), 'Delete folder' );
check( null === $wpdb->record->inbox_group_id && 'Original' === $wpdb->record->article_title, 'Group deleted without article loss' );
check( 'missing_group' === AM_Inbox::move_submissions( [1], 5 )->code, 'Cannot move to nonexistent folder' );
$wpdb->fail = true;
check( 'inbox_save_failed' === AM_Inbox::save_editorial( 1, [ 'status' => 'Read' ], 7 )->code, 'DB errors surfaced' );
echo "Inbox smoke checks passed.\n";
