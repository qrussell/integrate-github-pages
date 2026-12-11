<?php
/**
 * Background sync: stored copies, keeping the last good copy, locks, the
 * recurring job and per-embed variants.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Sync.
 */
class SyncTest extends IGP_TestCase {

	public function set_up() {
		parent::set_up();
		_set_cron_array( array() );
	}

	public function test_sync_stores_a_snapshot_and_records_success() {
		$this->serve_demo();
		$id = $this->saved_page();

		$result = IGP_Sync::sync( $id );
		$this->assertTrue( $result['snapshot'] );
		$this->assertNull( $result['mirror'], 'No mirror without trusted scripts.' );

		$data = IGP_Sync::snapshot( $id );
		$this->assertStringContainsString( 'Hello from the app.', $data['html'] );
		$this->assertStringNotContainsString( 'Footer text', $data['html'], 'The site\'s footer is hidden by default.' );
		$this->assertStringContainsString( 'font-family:Inter', $data['css'] );
		$this->assertSame( IGP_Sync::key( IGP_Sources::get( $id ) ), get_post_meta( $id, IGP_Sync::KEY, true ) );
		$this->assertNotEmpty( get_post_meta( $id, IGP_Sync::HASH, true ) );
		$this->assertFalse( IGP_Sync::is_due( IGP_Sources::get( $id ) ) );
	}

	public function test_an_unchanged_page_is_not_rewritten() {
		$this->serve_demo();
		$id = $this->saved_page();
		IGP_Sync::sync( $id );

		$writes = 0;
		$count  = function ( $meta_id, $object_id, $key ) use ( &$writes ) {
			if ( IGP_Sync::SNAPSHOT === $key ) {
				++$writes;
			}
		};
		add_action( 'updated_post_meta', $count, 10, 3 );
		IGP_Sync::sync( $id );
		remove_action( 'updated_post_meta', $count, 10 );

		$this->assertSame( 0, $writes );
	}

	/**
	 * @dataProvider failures
	 */
	public function test_a_failed_refresh_keeps_the_last_good_copy( $break ) {
		$this->serve_demo();
		$id = $this->saved_page();
		IGP_Sync::sync( $id );
		$good = IGP_Sync::snapshot( $id );

		$break( $this );
		$result = IGP_Sync::sync( $id );

		$this->assertWPError( $result['snapshot'] );
		$this->assertSame( $good, IGP_Sync::snapshot( $id ), 'Visitors keep the last good copy.' );
		$this->assertNotEmpty( get_post_meta( $id, IGP_Sync::ERROR, true ) );
		$this->assertGreaterThan( 0, (int) get_post_meta( $id, IGP_Sync::ERROR_AT, true ) );
	}

	public function failures() {
		return array(
			'site down'                  => array(
				function ( $t ) {
					$t->serve( 'https://demo.example.com/app/', '', array( 'error' => 'Connection refused' ) );
				},
			),
			'server error'               => array(
				function ( $t ) {
					$t->serve( 'https://demo.example.com/app/', 'Oops', array( 'status' => 503 ) );
				},
			),
			'empty page'                 => array(
				function ( $t ) {
					$t->serve( 'https://demo.example.com/app/', ' ' );
				},
			),
			'stylesheet server error'    => array(
				function ( $t ) {
					$t->serve( 'https://demo.example.com/app/style.css', 'x', array( 'status' => 502 ) );
				},
			),
			'stylesheet connection lost' => array(
				function ( $t ) {
					$t->serve( 'https://demo.example.com/app/style.css', '', array( 'error' => 'Connection reset' ) );
				},
			),
		);
	}

	public function serve( $url, $body, array $opts = array() ) {
		parent::serve( $url, $body, $opts );
	}

	public function test_a_stylesheet_the_site_lacks_is_skipped() {
		$this->serve( 'https://demo.example.com/app/', self::page() );
		$id = $this->saved_page();
		$this->assertTrue( IGP_Sync::sync( $id )['snapshot'], 'A 404 stylesheet is the site\'s own problem: the copy is still made.' );
		$this->assertNotNull( IGP_Sync::snapshot( $id ) );
	}

	public function test_a_running_refresh_is_not_started_twice() {
		$this->serve_demo();
		$id = $this->saved_page();
		add_option( 'igp_lock_src_' . $id, time(), '', false );

		$result = IGP_Sync::sync( $id );
		$this->assertSame( 'igp_busy', $result['snapshot']->get_error_code() );
		$this->assertSame( array(), $this->requests );

		// An abandoned lock (older than ten minutes) is taken over.
		update_option( 'igp_lock_src_' . $id, time() - HOUR_IN_SECONDS );
		$this->assertTrue( IGP_Sync::sync( $id )['snapshot'] );
		$this->assertFalse( get_option( 'igp_lock_src_' . $id ), 'The lock is released.' );
	}

	public function test_due_when_settings_change_or_time_passes() {
		$this->serve_demo();
		$id = $this->saved_page( array( 'cache_hours' => 2 ) );
		IGP_Sync::sync( $id );
		$source = IGP_Sources::get( $id );
		$this->assertFalse( IGP_Sync::is_due( $source ) );

		$source['selector'] = '#intro';
		$this->assertTrue( IGP_Sync::is_due( $source ), 'New content settings need a new copy.' );

		update_post_meta( $id, IGP_Sync::SYNCED, time() - 3 * HOUR_IN_SECONDS );
		$this->assertTrue( IGP_Sync::is_due( IGP_Sources::get( $id ) ) );
	}

	public function test_tick_refreshes_the_oldest_due_pages_a_few_at_a_time() {
		$ids = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$url = 'https://demo.example.com/app' . $i . '/';
			$this->serve( $url, self::page() );
			$ids[ $i ] = $this->saved_page( array( 'url' => $url ) );
			IGP_Sync::sync( $ids[ $i ] );
			update_post_meta( $ids[ $i ], IGP_Sync::SYNCED, time() - DAY_IN_SECONDS - $i * 100 );
		}
		$fresh = $ids[0];
		update_post_meta( $fresh, IGP_Sync::SYNCED, time() );

		$this->requests = array();
		add_filter(
			'igp_sync_batch',
			function () {
				return 2;
			}
		);
		IGP_Sync::tick();

		$pages = array_values( array_filter( $this->requests, function ( $u ) {
			return '/' === substr( $u, -1 );
		} ) );
		$this->assertSame( array( 'https://demo.example.com/app4/', 'https://demo.example.com/app3/' ), $pages, 'Oldest first, two per run.' );
		$this->assertFalse( get_option( 'igp_lock_tick' ), 'The run releases its lock.' );
	}

	public function test_queue_and_schedule() {
		$id = $this->saved_page();
		IGP_Sync::queue( $id );
		IGP_Sync::queue( $id );
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ) );
		$this->assertCount( 1, _get_cron_array(), 'Queued once.' );

		IGP_Sync::schedule();
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::TICK ) );

		IGP_Sync::unschedule();
		$this->assertFalse( wp_next_scheduled( IGP_Sync::TICK ) );
		$this->assertFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ) );
	}

	public function test_plugin_hooks_are_in_place() {
		$this->assertNotFalse( has_action( IGP_Sync::TICK, array( 'IGP_Sync', 'tick' ) ) );
		$this->assertNotFalse( has_action( IGP_Sync::ONE, array( 'IGP_Sync', 'sync' ) ) );
		$this->assertNotFalse( has_action( 'before_delete_post', array( 'IGP_Sync', 'on_delete' ) ) );
	}

	/**
	 * Regression (0.2.10): shortcode options such as site_menu="section" were
	 * ignored because every embed used the saved page's copy.
	 */
	public function test_embed_options_get_their_own_copy() {
		$this->serve_demo();
		$id    = $this->saved_page();
		IGP_Sync::sync( $id );
		$saved = IGP_Embed::site_nav( IGP_Sources::get( $id ) );

		$section = IGP_Embed::site_nav( array_merge( $saved, array( 'site_nav' => 'section' ) ) );
		$this->assertNull( IGP_Sync::variant( $section, $saved ), 'Not made yet: the saved page\'s copy is used.' );
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ), 'And it is made in the background.' );
		$this->assertNull( IGP_Sync::variant( $saved, $saved ), 'The saved page\'s own settings need no variant.' );

		IGP_Sync::sync( $id );
		$variant = IGP_Sync::variant( $section, $saved );
		$this->assertIsArray( $variant );
		$this->assertStringContainsString( 'data-igp-site-nav', $variant['html'], 'The variant keeps the site\'s menu bar.' );
		$this->assertStringNotContainsString( 'data-igp-site-nav', IGP_Sync::snapshot( $id )['html'] );

		// Once no embed asks for it, the next refresh removes it.
		update_post_meta( $id, IGP_Sync::VARIANTS, array() );
		IGP_Sync::sync( $id );
		$this->assertSame( array(), get_post_meta( $id, IGP_Sync::VARIANT_KEYS, true ) );
	}

	public function test_variants_are_limited() {
		$this->serve_demo();
		$id    = $this->saved_page();
		$saved = IGP_Embed::site_nav( IGP_Sources::get( $id ) );
		foreach ( array( 'off', 'auto', 'menu', 'headings' ) as $menu ) {
			foreach ( array( 'show', 'section', 'hide' ) as $nav ) {
				IGP_Sync::variant( IGP_Embed::site_nav( array_merge( $saved, array( 'section_menu' => $menu, 'site_nav' => $nav ) ) ), $saved );
			}
		}
		$this->assertLessThanOrEqual( IGP_Sync::MAX_VARIANTS, count( get_post_meta( $id, IGP_Sync::VARIANTS, true ) ) );
	}
}
