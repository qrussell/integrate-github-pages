<?php
/**
 * Saved pages: the post type, saving and reading settings, and Settings.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Saved pages and Settings.
 */
class SourcesTest extends IGP_TestCase {

	public function test_post_type_is_private_and_admin_only() {
		$type = get_post_type_object( IGP_Sources::POST_TYPE );
		$this->assertNotNull( $type );
		$this->assertFalse( $type->public );
		$this->assertFalse( $type->publicly_queryable );
		$this->assertSame( 'manage_options', $type->cap->edit_posts );
		$this->assertSame( 'manage_options', $type->cap->create_posts );

		$this->as_role( 'editor' );
		$this->assertFalse( current_user_can( $type->cap->edit_posts ) );
		$this->as_admin();
		$this->assertTrue( current_user_can( $type->cap->edit_posts ) );
	}

	public function test_saved_settings_round_trip_with_types() {
		$id     = $this->saved_page(
			array(
				'title'         => 'Docs',
				'mode'          => 'iframe',
				'scripts'       => '1',
				'height'        => '650',
				'scroll_offset' => '12',
				'section_menu'  => 'headings',
			)
		);
		$source = IGP_Sources::get( $id );

		$this->assertSame( $id, $source['id'] );
		$this->assertSame( 'Docs', $source['title'] );
		$this->assertSame( 'https://demo.example.com/app/', $source['url'] );
		$this->assertSame( 'iframe', $source['mode'] );
		$this->assertTrue( $source['scripts'] );
		$this->assertSame( 650, $source['height'] );
		$this->assertSame( 12, $source['scroll_offset'] );
		$this->assertSame( 'headings', $source['section_menu'] );
		$this->assertTrue( $source['hide_chrome'] );
		$this->assertSame( 'hide', $source['site_nav'] );
	}

	public function test_get_by_slug() {
		$id   = $this->saved_page( array( 'title' => 'My Docs' ) );
		$slug = get_post_field( 'post_name', $id );
		$this->assertSame( $id, IGP_Sources::get( $slug )['id'] );
		$this->assertNull( IGP_Sources::get( 'no-such-page' ) );
	}

	public function test_only_published_saved_pages_are_found() {
		$draft = $this->saved_page( array(), 'draft' );
		$this->assertNull( IGP_Sources::get( $draft ) );

		$post = self::factory()->post->create();
		$this->assertNull( IGP_Sources::get( $post ), 'An ordinary post is not a saved page.' );
		$this->assertNull( IGP_Sources::get( '' ) );
		$this->assertNull( IGP_Sources::get( 999999 ) );
	}

	public function test_all_lists_published_pages_by_title() {
		$this->saved_page( array( 'title' => 'Zebra' ) );
		$this->saved_page( array( 'title' => 'Apple' ) );
		$this->saved_page( array( 'title' => 'Hidden' ), 'draft' );

		$titles = wp_list_pluck( IGP_Sources::all(), 'title' );
		$this->assertSame( array( 'Apple', 'Zebra' ), $titles );
	}

	public function test_sanitize_rejects_bad_values() {
		$out = IGP_Sources::sanitize(
			array(
				'url'           => 'javascript:alert(1)',
				'mode'          => 'evil',
				'blend'         => 'nope',
				'selector'      => 'main<script>',
				'site_nav'      => 'sideways',
				'section_menu'  => 'everything',
				'menu_style'    => 'comic-sans',
				'menu_accent'   => 'red;background:url(x)',
				'menu_align'    => 'up',
				'color_scheme'  => 'purple',
				'scroll_offset' => '-50',
				'cache_hours'   => '99999',
				'height'        => '5',
			)
		);
		$this->assertSame( '', $out['url'] );
		$this->assertSame( 'auto', $out['mode'] );
		$this->assertSame( 'default', $out['blend'] );
		$this->assertSame( 'mainscript', $out['selector'] );
		$this->assertSame( 'hide', $out['site_nav'] );
		$this->assertSame( 'off', $out['section_menu'] );
		$this->assertSame( 'default', $out['menu_style'] );
		$this->assertSame( '', $out['menu_accent'] );
		$this->assertSame( 'default', $out['menu_align'] );
		$this->assertSame( 'default', $out['color_scheme'] );
		$this->assertSame( 0, $out['scroll_offset'] );
		$this->assertSame( 720, $out['cache_hours'] );
		$this->assertSame( 100, $out['height'] );
		$this->assertFalse( $out['scripts'] );
	}

	public function test_site_nav_decides_hide_chrome() {
		$this->assertFalse( IGP_Sources::sanitize( array( 'site_nav' => 'show' ) )['hide_chrome'] );
		$this->assertTrue( IGP_Sources::sanitize( array( 'site_nav' => 'section' ) )['hide_chrome'] );

		// Saved pages from before site_nav existed only have hide_chrome.
		$id = $this->saved_page();
		delete_post_meta( $id, '_igp_site_nav' );
		update_post_meta( $id, '_igp_hide_chrome', 0 );
		$this->assertSame( 'show', IGP_Sources::get( $id )['site_nav'] );
	}

	public function test_saving_clears_the_page_cache() {
		$id     = $this->saved_page();
		$before = IGP_Cache::key( IGP_Sources::get( $id ) );
		IGP_Sources::save( $id, array( 'url' => 'https://demo.example.com/app/' ) );
		$this->assertNotSame( $before, IGP_Cache::key( IGP_Sources::get( $id ) ) );
	}

	public function test_record_status_keeps_the_last_error_after_a_success() {
		$id = $this->saved_page();
		IGP_Sources::record_status( $id, 'Boom' );
		IGP_Sources::record_status( $id, '' );
		$this->assertSame( 'Boom', get_post_meta( $id, '_igp_last_error', true ) );
		$this->assertGreaterThan( 0, (int) get_post_meta( $id, '_igp_last_success', true ) );
	}

	public function test_settings_defaults_and_sanitize() {
		delete_option( IGP_Settings::OPTION );
		$this->assertSame( 12, IGP_Settings::get()['cache_hours'] );
		$this->assertSame( 'balanced', IGP_Settings::get()['default_blend'] );

		$out = IGP_Settings::sanitize(
			array(
				'cache_hours'   => '0',
				'iframe_height' => '20000',
				'menu_style'    => 'pills',
				'menu_accent'   => '#ff0000',
				'menu_bg'       => 'url(javascript:x)',
				'color_scheme'  => 'toggle',
				'default_blend' => 'everything',
				'bridge_font'   => 'Inter, "Open Sans"; } body { display:none',
				'bridge_link'   => '#00f',
			)
		);
		$this->assertSame( 1, $out['cache_hours'] );
		$this->assertSame( 10000, $out['iframe_height'] );
		$this->assertSame( 'pills', $out['menu_style'] );
		$this->assertSame( '#ff0000', $out['menu_accent'] );
		$this->assertSame( '', $out['menu_bg'] );
		$this->assertSame( 'toggle', $out['color_scheme'] );
		$this->assertSame( 'balanced', $out['default_blend'] );
		$this->assertStringNotContainsString( ';', $out['bridge_font'] );
		$this->assertStringNotContainsString( '}', $out['bridge_font'] );
		$this->assertSame( '#00f', $out['bridge_link'] );
		$this->assertSame( array(), array_diff_key( IGP_Settings::sanitize( 'junk' ), IGP_Settings::get() ) );
	}

	public function test_new_saved_pages_take_the_settings_defaults() {
		update_option( IGP_Settings::OPTION, array( 'cache_hours' => 48, 'iframe_height' => 1200 ) );
		$defaults = IGP_Sources::defaults();
		$this->assertSame( 48, $defaults['cache_hours'] );
		$this->assertSame( 1200, $defaults['height'] );
	}
}
