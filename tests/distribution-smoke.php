<?php
// Run with PHP CLI: php tests/distribution-smoke.php
if ( PHP_SAPI !== 'cli' ) exit;
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
    public $code;
    public function __construct( $code, $message ) { $this->code = $code; }
}
function absint( $value ) { return abs( (int) $value ); }
function current_time( $format ) { return '2027-01-02 12:00:00'; }
function verify( $condition, $message ) {
    if ( ! $condition ) throw new RuntimeException( $message );
}
class Distribution_Test_DB {
    public $prefix = 'wp_';
    public $last_error = '';
    public $last_query = '';
    public $query_count = 0;
    public $fail = false;
    public $match_count = 2;
    public function prepare( $sql, ...$args ) { return $sql; }
    public function get_row( $sql ) { return (object) [ 'id' => 3 ]; }
    public function get_var( $sql ) { return $this->match_count; }
    public function get_results( $sql ) { return []; }
    public function query( $sql ) {
        $this->last_query = $sql;
        $this->query_count++;
        return $this->fail ? false : 2;
    }
}
require __DIR__ . '/../plugins/magazine-manager/includes/class-am-issues.php';
$wpdb = new Distribution_Test_DB();
verify( 'invalid_status' === AM_Issues::batch_update_delivery( 3, [ 1, 2 ], 'fake' )->code, 'Reject unknown status' );
verify( 'empty_selection' === AM_Issues::batch_update_delivery( 3, [], 'delivered' )->code, 'Require selection' );
$wpdb->match_count = 1;
verify( 'invalid_selection' === AM_Issues::batch_update_delivery( 3, [ 1, 2 ], 'delivered' )->code, 'Reject allocations outside selected issue' );
verify( 0 === $wpdb->query_count, 'Do not write invalid selections' );
$wpdb->match_count = 2;
verify( 2 === AM_Issues::batch_update_delivery( 3, [ 1, 2, 1 ], 'dispatched' ), 'Update selected recipients once' );
verify( strpos( $wpdb->last_query, 'magazine_issue_id = %d' ) !== false, 'Scope write to edition' );
verify( strpos( $wpdb->last_query, 'COALESCE(dispatched_at' ) !== false, 'Keep original dispatch time on repeat' );
verify( 2 === AM_Issues::batch_update_delivery( 3, [ 1, 2 ], 'delivered' ), 'Mark delivered' );
verify( strpos( $wpdb->last_query, 'COALESCE(delivered_at' ) !== false, 'Keep original delivery time on repeat' );
verify( 2 === AM_Issues::batch_update_delivery( 3, [ 1, 2 ], 'allocated' ), 'Reset pending' );
verify( strpos( $wpdb->last_query, 'dispatched_at = NULL, delivered_at = NULL' ) !== false, 'Clear dates on correction' );
verify( strpos( $wpdb->last_query, 'tracking_reference' ) === false, 'No tracking write' );
$wpdb->fail = true;
verify( 'distribution_save_failed' === AM_Issues::batch_update_delivery( 3, [ 1, 2 ], 'delivered' )->code, 'Surface failed writes' );
$wpdb->fail = false;
verify( 0 === AM_Issues::allocate( 3 ), 'Sync adds no rows when no active subscribers remain' );
// Fake DB deliberately has no delete method: a repeated sync cannot prune existing pending recipients.
echo "Distribution smoke checks passed.\n";
