<?php
// Run with PHP CLI: php tests/issue-schema-smoke.php
if ( PHP_SAPI !== 'cli' ) exit;
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
$options = [];
$backup_failure = false;
function get_option( $name, $default = false ) {
    global $options;
    return $options[ $name ] ?? $default;
}
function update_option( $name, $value, $autoload = null ) {
    global $options, $backup_failure;
    if ( $backup_failure && 'am_legacy_issue_fields' === $name ) return false;
    $options[ $name ] = $value;
    return true;
}
class Issue_Test_DB {
    public $prefix = 'wp_';
    public $columns = [ 'id', 'title', 'pdf_file', 'digital_access_policy' ];
    public $last_error = '';
    public $queries = [];
    public $alter_fails = false;
    public function get_col( $sql, $index ) { return $this->columns; }
    public function get_results( $sql, $type ) {
        $row = [ 'id' => '17', 'pdf_file' => 'old.pdf', 'digital_access_policy' => 'restricted' ];
        return [ array_intersect_key( $row, array_flip( $this->columns ) ) ];
    }
    public function query( $sql ) {
        $this->queries[] = $sql;
        if ( $this->alter_fails ) return false;
        foreach ( [ 'pdf_file', 'digital_access_policy' ] as $column ) {
            if ( strpos( $sql, 'DROP COLUMN ' . $column ) !== false ) {
                $this->columns = array_values( array_diff( $this->columns, [ $column ] ) );
            }
        }
        return 1;
    }
}
function verify( $condition, $message ) {
    if ( ! $condition ) throw new RuntimeException( $message );
}
require __DIR__ . '/../plugins/magazine-manager/includes/class-am-db.php';
$wpdb = new Issue_Test_DB();
$backup_failure = true;
AM_DB::maybe_upgrade_issues();
verify( ! $wpdb->queries, 'No ALTER before successful backup' );
verify( ! isset( $options['am_issue_schema_version'] ), 'Do not mark migration completed' );
$backup_failure = false;
$wpdb->alter_fails = true;
AM_DB::maybe_upgrade_issues();
verify( 'old.pdf' === $options['am_legacy_issue_fields'][17]['pdf_file'], 'Preserve legacy PDF path' );
verify( ! isset( $options['am_issue_schema_version'] ), 'Retry when ALTER fails' );
$wpdb->alter_fails = false;
AM_DB::maybe_upgrade_issues();
verify( [ 'id', 'title' ] === $wpdb->columns, 'Drop only the retired fields' );
verify( '2' === $options['am_issue_schema_version'], 'Record successful migration' );
$count = count( $wpdb->queries );
AM_DB::maybe_upgrade_issues();
verify( $count === count( $wpdb->queries ), 'Idempotent migration' );
$options = [];
AM_DB::maybe_upgrade_issues();
verify( '2' === $options['am_issue_schema_version'], 'Fresh installation already has correct schema' );
verify( $count === count( $wpdb->queries ), 'No unnecessary ALTER on fresh install' );
echo "Issue schema smoke checks passed.\n";
