<?php
// Run from the repository root: php tests/inbox-smoke.php
if ( PHP_SAPI !== 'cli' ) {
    exit;
}

define( 'ABSPATH', __DIR__ . '/' );
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function current_time( $format ) { return '2027-01-01 12:00:00'; }
function user_can( $user, $cap ) { return 7 === $user && 'am_review_inbox' === $cap; }
class WP_Error {
    public $code;
    public function __construct( $code, $message ) { $this->code = $code; }
}
class AM_Issues {
    public static function get( $id ) { return 5 === $id ? (object) [ 'id' => 5 ] : null; }
}
class Fake_Inbox_DB {
    public $prefix = 'wp_';
    public $record;
    public $last_data;
    public $fail = false;
    public function prepare( $sql, $params ) { return $sql; }
    public function get_row( $sql ) { return clone $this->record; }
    public function update( $table, $data, $where ) {
        if ( $this->fail ) return false;
        if ( 'wp_am_article_submissions' !== $table ) throw new RuntimeException( 'Unexpected write outside inbox' );
        $this->last_data = $data;
        foreach ( $data as $key => $value ) $this->record->$key = $value;
        return 1;
    }
}
function check( $condition, $message ) {
    if ( ! $condition ) throw new RuntimeException( $message );
}
require __DIR__ . '/../plugins/magazine-manager/includes/class-am-inbox.php';
$wpdb = new Fake_Inbox_DB();
$wpdb->record = (object) [
    'id' => 1, 'article_title' => 'Original', 'article_text' => "<p>مرحبا</p><p>Original text</p>",
    'edited_article_title' => null, 'edited_article_text' => null, 'status' => 'Received',
    'editorial_notes' => '', 'reviewer_user_id' => null, 'magazine_issue_id' => null,
    'included_at' => null, 'edited_at' => null,
];
$base = [
    'status' => 'Accepted', 'edited_article_title' => 'Working title',
    'edited_article_text' => "نص محرر\nEdited text", 'reviewer_user_id' => 7,
    'editorial_notes' => 'Private review', 'magazine_issue_id' => 0,
];
check( AM_Inbox::save_editorial( 1, $base, 7 ) === true, 'Accept manuscript' );
check( 'Original' === $wpdb->record->article_title, 'Original title preserved' );
check( strpos( $wpdb->record->article_text, 'Original text' ) !== false, 'Original text preserved' );
check( "نص محرر\nEdited text" === AM_Inbox::manuscript_text( $wpdb->record ), 'Edited text preserved' );
check( 7 === $wpdb->record->editor_user_id, 'Editor attribution preserved' );
check( ! array_key_exists( 'converted_post_id', $wpdb->last_data ), 'No WordPress post relationship' );
$included = array_replace( $base, [ 'status' => 'Included in Magazine' ] );
check( 'missing_issue' === AM_Inbox::save_editorial( 1, $included, 7 )->code, 'Require issue on inclusion' );
check( 'invalid_issue' === AM_Inbox::save_editorial( 1, array_replace( $included, [ 'magazine_issue_id' => 9 ] ), 7 )->code, 'Reject nonexistent issue' );
check( 'invalid_status' === AM_Inbox::save_editorial( 1, array_replace( $base, [ 'status' => 'publish' ] ), 7 )->code, 'Reject unsupported status' );
check( 'invalid_reviewer' === AM_Inbox::save_editorial( 1, array_replace( $base, [ 'reviewer_user_id' => 2 ] ), 7 )->code, 'Reject unauthorized reviewer' );
check( true === AM_Inbox::save_editorial( 1, array_replace( $included, [ 'magazine_issue_id' => 5 ] ), 7 ), 'Assign and include manuscript' );
check( 5 === $wpdb->record->magazine_issue_id && ! empty( $wpdb->record->included_at ), 'Issue and inclusion timestamp saved' );
check( true === AM_Inbox::save_editorial( 1, array_replace( $base, [ 'status' => 'Editing' ] ), 7 ), 'Reopen manuscript for editing' );
check( null === $wpdb->record->included_at, 'Clear inclusion timestamp when reopened' );
$wpdb->fail = true;
check( 'inbox_save_failed' === AM_Inbox::save_editorial( 1, $base, 7 )->code, 'Database errors are surfaced' );
echo "Inbox smoke checks passed.\n";
