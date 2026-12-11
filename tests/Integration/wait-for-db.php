<?php
/**
 * Wait (up to a minute) until the test database accepts connections. CI starts
 * the database service alongside the job, and it may still be starting.
 *
 * @package IntegrateGitHubPages
 */

$igp_host = getenv( 'WP_TESTS_DB_HOST' ) ? getenv( 'WP_TESTS_DB_HOST' ) : '127.0.0.1';
$igp_user = getenv( 'WP_TESTS_DB_USER' ) ? getenv( 'WP_TESTS_DB_USER' ) : 'root';
$igp_pass = getenv( 'WP_TESTS_DB_PASS' ) ? getenv( 'WP_TESTS_DB_PASS' ) : '';

mysqli_report( MYSQLI_REPORT_OFF );
for ( $igp_i = 0; $igp_i < 60; $igp_i++ ) {
	$igp_db = @mysqli_connect( $igp_host, $igp_user, $igp_pass );
	if ( $igp_db ) {
		echo "Database is ready.\n";
		exit( 0 );
	}
	sleep( 1 );
}
fwrite( STDERR, "The database at $igp_host did not answer within a minute.\n" );
exit( 1 );
