<?php
/**
 * Bootstrap for the integration tests: a real WordPress (the official test
 * suite from wp-phpunit/wp-phpunit) with the plugin loaded as an active plugin.
 *
 * Run with: composer test:integration (needs a MySQL or MariaDB database, see
 * tests/Integration/wp-tests-config.php and tests/README.md).
 *
 * @package IntegrateGitHubPages
 */

$igp_root = dirname( __DIR__, 2 );

if ( ! file_exists( $igp_root . '/vendor/wp-phpunit/wp-phpunit/includes/functions.php' ) ) {
	fwrite( STDERR, "The WordPress test suite is missing. Run composer install first.\n" );
	exit( 1 );
}

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $igp_root . '/vendor/yoast/phpunit-polyfills' );

require_once $igp_root . '/vendor/wp-phpunit/wp-phpunit/includes/functions.php';

// A real theme for the tests, such as Divi (the integration-divi CI job installs
// it from the private test fixtures repository): IGP_TEST_THEME=Divi.
$igp_theme = getenv( 'IGP_TEST_THEME' );
if ( $igp_theme ) {
	$igp_use_theme = static function () use ( $igp_theme ) {
		return $igp_theme;
	};
	tests_add_filter( 'pre_option_template', $igp_use_theme );
	tests_add_filter( 'pre_option_stylesheet', $igp_use_theme );
}

// The license tests' pretend license server signs with this key pair (LicenseTest).
define( 'IGP_TEST_LICENSE_KID', 'testkey000000001' );
tests_add_filter(
	'igp_license_public_keys',
	static function ( $keys ) {
		$pair                           = sodium_crypto_sign_seed_keypair( str_repeat( 'k', SODIUM_CRYPTO_SIGN_SEEDBYTES ) );
		$keys[ IGP_TEST_LICENSE_KID ] = base64_encode( sodium_crypto_sign_publickey( $pair ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return $keys;
	}
);

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $igp_root ) {
		require $igp_root . '/integrate-github-pages.php';
	}
);

require $igp_root . '/vendor/wp-phpunit/wp-phpunit/includes/bootstrap.php';

require_once __DIR__ . '/class-igp-testcase.php';
