<?php
/**
 * The admin: saving a saved page's settings, permissions, the list screen,
 * Sync now, the preview and the full-width page template.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Admin.
 */
class AdminTest extends IGP_TestCase {

	public function set_up() {
		parent::set_up();
		_set_cron_array( array() );
		$_POST = array();
		$_GET  = array();
		$_REQUEST = array();
	}

	public function tear_down() {
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	private function post_form( $id, array $igp ) {
		$_POST = array(
			'igp_nonce' => wp_create_nonce( 'igp_save_' . $id ),
			'igp'       => wp_slash( $igp ),
		);
		IGP_Admin::save( $id, get_post( $id ) );
	}

	public function test_saving_the_form_stores_settings_and_makes_the_copy() {
		$this->serve_demo();
		$this->as_admin();
		$id = self::factory()->post->create( array( 'post_type' => IGP_Sources::POST_TYPE ) );

		$this->post_form(
			$id,
			array(
				'url'          => 'https://demo.example.com/app/',
				'mode'         => 'inline',
				'site_nav'     => 'section',
				'section_menu' => 'headings',
				'scripts'      => '1',
				'height'       => '900',
			)
		);

		$source = IGP_Sources::get( $id );
		$this->assertSame( 'inline', $source['mode'] );
		$this->assertSame( 'section', $source['site_nav'] );
		$this->assertTrue( $source['scripts'] );
		$this->assertSame( 900, $source['height'] );
		$this->assertNotNull( IGP_Sync::snapshot( $id ), 'Saving makes the stored copy right away.' );
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ), 'And the mirror, if any, in the background.' );
	}

	public function test_saving_needs_a_valid_nonce() {
		$this->as_admin();
		$id    = self::factory()->post->create( array( 'post_type' => IGP_Sources::POST_TYPE ) );
		$_POST = array(
			'igp_nonce' => 'forged',
			'igp'       => array( 'url' => 'https://evil.example.com/' ),
		);
		IGP_Admin::save( $id, get_post( $id ) );
		$this->assertSame( '', get_post_meta( $id, '_igp_url', true ) );
	}

	public function test_saving_needs_manage_options() {
		$this->as_role( 'editor' );
		$id = self::factory()->post->create( array( 'post_type' => IGP_Sources::POST_TYPE ) );
		$this->post_form( $id, array( 'url' => 'https://evil.example.com/' ) );
		$this->assertSame( '', get_post_meta( $id, '_igp_url', true ) );
	}

	public function test_only_unfiltered_html_users_can_trust_scripts() {
		$this->as_admin();
		$id = self::factory()->post->create( array( 'post_type' => IGP_Sources::POST_TYPE, 'post_status' => 'draft' ) );
		$deny = function ( $caps, $cap ) {
			return 'unfiltered_html' === $cap ? array( 'do_not_allow' ) : $caps;
		};
		add_filter( 'map_meta_cap', $deny, 10, 2 );
		$this->post_form( $id, array( 'url' => 'https://demo.example.com/app/', 'scripts' => '1' ) );
		$this->assertSame( '0', (string) get_post_meta( $id, '_igp_scripts', true ), 'Turning scripts on is refused.' );

		remove_filter( 'map_meta_cap', $deny, 10 );
		$this->post_form( $id, array( 'url' => 'https://demo.example.com/app/', 'scripts' => '1' ) );
		add_filter( 'map_meta_cap', $deny, 10, 2 );
		$this->post_form( $id, array( 'url' => 'https://demo.example.com/app/' ) );
		$this->assertSame( '1', (string) get_post_meta( $id, '_igp_scripts', true ), 'And so is turning them off.' );
		remove_filter( 'map_meta_cap', $deny, 10 );
	}

	public function test_list_screen_columns_and_actions() {
		$id      = $this->saved_page();
		$columns = IGP_Admin::columns( array( 'cb' => '', 'title' => 'Title', 'date' => 'Date' ) );
		$this->assertSame( array( 'cb', 'title', 'igp_shortcode', 'igp_url' ), array_slice( array_keys( $columns ), 0, 4 ) );

		ob_start();
		IGP_Admin::column( 'igp_shortcode', $id );
		$this->assertStringContainsString( esc_attr( '[ghpages id="' . $id . '"]' ), ob_get_clean() );

		$actions = IGP_Admin::row_actions( array( 'inline hide-if-no-js' => 'Quick edit' ), get_post( $id ) );
		$this->assertArrayNotHasKey( 'inline hide-if-no-js', $actions );
		$this->assertStringContainsString( 'action=igp_clear_cache', $actions['igp_clear'] );
		$this->assertStringContainsString( '_wpnonce=', $actions['igp_clear'] );
		$this->assertStringContainsString( 'igp_preview=' . $id, $actions['igp_preview'] );
	}

	public function test_sync_now_is_refused_without_permission_or_nonce() {
		$this->as_role( 'editor' );
		try {
			IGP_Admin::clear_cache();
			$this->fail( 'Editors may not sync.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'not allowed', $e->getMessage() );
		}

		$this->as_admin();
		$_GET['id'] = $this->saved_page();
		$this->expectException( WPDieException::class );
		IGP_Admin::clear_cache();
	}

	public function test_settings_are_registered_with_sanitizing() {
		IGP_Admin::register_settings();
		$registered = get_registered_settings();
		$this->assertArrayHasKey( IGP_Settings::OPTION, $registered );
		update_option( IGP_Settings::OPTION, array( 'cache_hours' => 99999, 'menu_style' => 'evil' ) );
		$this->assertSame( 720, get_option( IGP_Settings::OPTION )['cache_hours'] );
		$this->assertSame( 'theme', get_option( IGP_Settings::OPTION )['menu_style'] );
	}

	public function test_preview_needs_an_admin_and_a_nonce() {
		$id                  = $this->saved_page();
		$_GET['igp_preview'] = $id;
		$this->as_role( 'editor' );
		$_GET['_wpnonce'] = wp_create_nonce( 'igp_preview' );
		try {
			IGP_Admin::preview();
			$this->fail( 'Editors may not preview.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'expired', $e->getMessage() );
		}

		$this->as_admin();
		$_GET['_wpnonce'] = wp_create_nonce( 'igp_preview' );
		$this->serve_demo();
		IGP_Admin::preview();
		$this->assertStringContainsString( 'igp-embed-' . $id, IGP_Admin::$preview_html );
		$this->assertSame( IGP_DIR . 'templates/preview.php', apply_filters( 'template_include', 'theme.php' ) );
	}

	public function test_compare_preview_shows_both_sides() {
		$id   = $this->saved_page();
		$this->as_admin();
		$this->serve_demo();
		$_GET = array(
			'igp_preview' => $id,
			'igp_compare' => '1',
			'igp_blend'   => 'theme',
			'_wpnonce'    => wp_create_nonce( 'igp_preview' ),
		);
		IGP_Admin::preview();
		$this->assertStringContainsString( 'igp-compare', IGP_Admin::$preview_html );
		$this->assertStringContainsString( 'data-igp-blend="theme"', IGP_Admin::$preview_html );
		$this->assertStringContainsString( '<iframe src="https://demo.example.com/app/"', IGP_Admin::$preview_html );
	}

	public function test_full_width_page_template() {
		$this->assertArrayHasKey( IGP_Page::TEMPLATE, IGP_Page::add_template( array() ) );

		$source = $this->saved_page();
		$page   = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '[ghpages id="' . $source . '"]',
				'meta_input'   => array(
					'_wp_page_template' => IGP_Page::TEMPLATE,
					IGP_Page::META      => $source,
				),
			)
		);
		$this->go_to( get_permalink( $page ) );
		$this->assertTrue( IGP_Page::is_full_width() );
		$this->assertSame( IGP_DIR . 'templates/full-width.php', IGP_Page::template_include( 'page.php' ) );
		$classes = IGP_Page::body_class( array( 'et_right_sidebar', 'page' ) );
		$this->assertContains( 'igp-full-width', $classes );
		$this->assertNotContains( 'et_right_sidebar', $classes );
		$this->assertSame( array( $page ), wp_list_pluck( IGP_Page::pages_for( $source ), 'ID' ) );

		ob_start();
		IGP_Page::content();
		$this->assertStringContainsString( '<main id="igp-page" class="igp-page igp-page--full">', ob_get_clean() );

		$other = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->go_to( get_permalink( $other ) );
		$this->assertFalse( IGP_Page::is_full_width() );
		$this->assertSame( 'page.php', IGP_Page::template_include( 'page.php' ) );
	}
}
