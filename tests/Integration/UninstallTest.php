<?php
/**
 * Deleting the plugin removes everything it stored.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Uninstall.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class UninstallTest extends IGP_TestCase {

	public function test_uninstall_removes_saved_pages_copies_settings_and_jobs() {
		$this->serve(
			'https://demo.example.com/app/',
			'<!DOCTYPE html><html><head><script src="a.js"></script></head><body><main><h1>App</h1></main></body></html>'
		);
		$this->serve( 'https://demo.example.com/app/a.js', 'x' );
		$id = $this->saved_page( array( 'mode' => 'mirror', 'scripts' => '1' ) );
		IGP_Sync::sync( $id );
		$this->assertNotNull( IGP_Mirror::current( $id ) );
		update_option( IGP_Settings::OPTION, array( 'cache_hours' => 3 ) );
		IGP_Cache::clear();
		set_transient( 'igp_r_test', 'x', 60 );
		add_option( 'igp_lock_tick', time() );
		IGP_Sync::schedule();
		IGP_Sync::queue( $id );
		$unrelated = self::factory()->post->create();

		define( 'WP_UNINSTALL_PLUGIN', 'integrate-github-pages/integrate-github-pages.php' );
		include IGP_DIR . 'uninstall.php';

		$this->assertNull( get_post( $id ) );
		$this->assertNotNull( get_post( $unrelated ), 'Other content is left alone.' );
		$this->assertDirectoryDoesNotExist( IGP_Mirror::root()['dir'] );
		$this->assertFalse( get_option( IGP_Settings::OPTION ) );
		$this->assertFalse( get_option( IGP_Cache::GLOBAL_VERSION ) );
		$this->assertFalse( get_option( 'igp_lock_tick' ) );
		$this->assertFalse( get_transient( 'igp_r_test' ) );
		$this->assertFalse( wp_next_scheduled( IGP_Sync::TICK ) );
		$this->assertFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ) );
	}

	public function test_uninstall_cleans_every_site_of_a_network() {
		$this->needs_multisite();
		$other = self::factory()->blog->create();
		switch_to_blog( $other );
		$there = $this->saved_page();
		update_option( IGP_Settings::OPTION, array( 'cache_hours' => 3 ) );
		IGP_Sync::schedule();
		restore_current_blog();
		$here = $this->saved_page();

		define( 'WP_UNINSTALL_PLUGIN', 'integrate-github-pages/integrate-github-pages.php' );
		include IGP_DIR . 'uninstall.php';

		$this->assertNull( get_post( $here ) );
		switch_to_blog( $other );
		$this->assertNull( get_post( $there ) );
		$this->assertFalse( get_option( IGP_Settings::OPTION ) );
		$this->assertFalse( wp_next_scheduled( IGP_Sync::TICK ) );
		restore_current_blog();
	}

	public function test_network_deactivation_stops_jobs_on_every_site() {
		$this->needs_multisite();
		$other = self::factory()->blog->create();
		switch_to_blog( $other );
		IGP_Sync::schedule();
		restore_current_blog();
		IGP_Sync::schedule();

		IGP_Sync::unschedule( true );

		$this->assertFalse( wp_next_scheduled( IGP_Sync::TICK ) );
		switch_to_blog( $other );
		$this->assertFalse( wp_next_scheduled( IGP_Sync::TICK ) );
		restore_current_blog();
	}

	private function needs_multisite() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only: run with WP_MULTISITE=1.' );
		}
	}
}
