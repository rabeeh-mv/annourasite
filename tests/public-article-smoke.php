<?php
// Pure CLI smoke tests: php tests/public-article-smoke.php
if ( PHP_SAPI !== 'cli' ) exit;
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
    public $code;
    public function __construct( $code, $message ) { $this->code = $code; }
}
class AM_Issues {
    public static function get( $id ) { return 7 === $id ? (object) ['id' => 7] : null; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $value ) ); }
function wp_kses_post( $value ) { return $value; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function term_exists( $term, $taxonomy ) { return 3 === $term ? ['term_id' => 3] : null; }
function wp_insert_term( $name, $taxonomy ) { return ['term_id' => 9]; }
function get_current_user_id() { return 11; }
function wp_slash( $record ) { return $record; }
function wp_insert_post( $record, $return_error ) { global $saved_record; $saved_record = $record; return 42; }
function wp_update_post( $record, $return_error ) { global $saved_record; $saved_record = $record; return $record['ID']; }
function get_post( $id ) { return (object) ['ID' => $id, 'post_type' => 'post', 'post_status' => 'draft', 'post_author' => 11]; }
function metadata_exists( $type, $id, $key ) { return 99 === $id; }
function get_post_meta( $id, $key, $single ) { return 0; }
function wp_get_post_categories( $id ) { return [3]; }
function delete_post_meta( $id, $key ) {}
function verify( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
require __DIR__ . '/../plugins/magazine-manager/includes/class-am-public-articles.php';
$input = [
    'title' => 'قصيدة جديدة', 'writer_name' => 'اسم الكاتب', 'content_type' => 'poetry',
    'content' => '<p>بيت أول<br>بيت ثان</p><p>مقطع آخر</p>', 'article_category' => 3,
    'magazine_issue_id' => 7, 'save_as' => 'publish',
];
verify( 6 === count( AM_Public_Articles::types() ), 'Six requested content types' );
verify( 'invalid_type' === AM_Public_Articles::save( array_replace( $input, ['content_type' => 'invalid'] ), [] )->code, 'Reject invalid type' );
verify( 'invalid_issue' === AM_Public_Articles::save( array_replace( $input, ['magazine_issue_id' => 8] ), [] )->code, 'Reject unknown issue' );
verify( 'missing_fields' === AM_Public_Articles::save( array_replace( $input, ['writer_name' => ''] ), [] )->code, 'Writer required to publish' );
verify( 'invalid_article' === AM_Public_Articles::save( array_replace( $input, ['article_id' => 99] ), [] )->code, 'Legacy inbox drafts are excluded' );
verify( 42 === AM_Public_Articles::save( $input, [] ), 'Create public article' );
verify( $input['content'] === $saved_record['post_content'], 'Preserve paragraph and line break markup' );
verify( 'اسم الكاتب' === $saved_record['meta_input']['_am_writer_name'], 'Writer metadata' );
verify( 'poetry' === $saved_record['meta_input']['_am_content_type'], 'Type metadata' );
verify( 7 === $saved_record['meta_input']['_am_magazine_issue_id'], 'Issue metadata' );
verify( [3] === $saved_record['post_category'], 'Native article category' );
verify( 12 === AM_Public_Articles::save( array_replace( $input, ['article_id' => 12, 'magazine_issue_id' => 0, 'save_as' => 'draft'] ), [] ), 'Edit a public article' );
verify( 0 === $saved_record['meta_input']['_am_magazine_issue_id'] && 'draft' === $saved_record['post_status'], 'Unlink issue and save draft' );
echo "Public article smoke checks passed.\n";
