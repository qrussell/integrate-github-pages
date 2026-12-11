<?php
/**
 * Fetching pages and stylesheets, and the cache keys.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Fetcher and cache.
 */
class FetcherCacheTest extends IGP_TestCase {

	public function test_fetches_a_page_and_reports_the_final_url() {
		$this->serve( 'https://demo.example.com/app', '<p>Hi</p>', array( 'final' => 'https://demo.example.com/app/' ) );
		$page = IGP_Fetcher::get( 'https://demo.example.com/app' );
		$this->assertSame( '<p>Hi</p>', $page['body'] );
		$this->assertSame( 'https://demo.example.com/app/', $page['url'], 'Relative links resolve against the address after redirects.' );
	}

	public function test_error_status_carries_the_status() {
		$this->serve( 'https://demo.example.com/gone/', 'x', array( 'status' => 404 ) );
		$error = IGP_Fetcher::get( 'https://demo.example.com/gone/' );
		$this->assertWPError( $error );
		$this->assertSame( 'igp_status', $error->get_error_code() );
		$this->assertSame( array( 'status' => 404 ), $error->get_error_data() );
	}

	public function test_a_page_must_be_html() {
		$this->serve( 'https://demo.example.com/data.json', '{}' );
		$this->assertSame( 'igp_type', IGP_Fetcher::get( 'https://demo.example.com/data.json' )->get_error_code() );
		// A stylesheet may be any type.
		$this->assertIsArray( IGP_Fetcher::get( 'https://demo.example.com/data.json', 'css' ) );
	}

	public function test_empty_page_and_connection_errors() {
		$this->serve( 'https://demo.example.com/empty/', "  \n" );
		$this->assertSame( 'igp_empty', IGP_Fetcher::get( 'https://demo.example.com/empty/' )->get_error_code() );

		$this->serve( 'https://demo.example.com/down/', '', array( 'error' => 'cURL error 28: timed out' ) );
		$error = IGP_Fetcher::get( 'https://demo.example.com/down/' );
		$this->assertSame( 'igp_http', $error->get_error_code() );
		$this->assertStringContainsString( 'timed out', $error->get_error_message() );
	}

	public function test_bad_urls_are_never_requested() {
		$this->assertSame( 'igp_bad_url', IGP_Fetcher::get( 'ftp://demo.example.com/' )->get_error_code() );
		$this->assertSame( 'igp_bad_url', IGP_Fetcher::get( 'not a url' )->get_error_code() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_local_network_addresses_are_refused() {
		// Without the fake web, WordPress's own safe HTTP check runs (it refuses
		// before connecting, so this test needs no network).
		remove_filter( 'pre_http_request', array( $this, 'fake_http' ), 10 );
		$error = IGP_Fetcher::get( 'http://127.0.0.1/' );
		$this->assertWPError( $error );
		$this->assertSame( 'igp_http', $error->get_error_code() );
	}

	public function test_cache_keys_change_when_cleared() {
		$id     = $this->saved_page();
		$source = IGP_Sources::get( $id );
		$key    = IGP_Cache::key( $source );
		$css    = IGP_Cache::css_key( 'https://demo.example.com/app/style.css' );

		IGP_Cache::clear( $id );
		$this->assertNotSame( $key, IGP_Cache::key( $source ) );
		$this->assertSame( $css, IGP_Cache::css_key( 'https://demo.example.com/app/style.css' ), 'Clearing one page leaves stylesheets.' );

		$key = IGP_Cache::key( $source );
		IGP_Cache::clear();
		$this->assertNotSame( $key, IGP_Cache::key( $source ) );
		$this->assertNotSame( $css, IGP_Cache::css_key( 'https://demo.example.com/app/style.css' ) );
	}

	public function test_cache_stores_only_with_a_lifetime() {
		IGP_Cache::set( 'igp_test_a', 'value', 0 );
		$this->assertFalse( IGP_Cache::get( 'igp_test_a' ) );
		IGP_Cache::set( 'igp_test_a', 'value', 60 );
		$this->assertSame( 'value', IGP_Cache::get( 'igp_test_a' ) );
	}
}
