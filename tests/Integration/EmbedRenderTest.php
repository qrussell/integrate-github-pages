<?php
/**
 * Rendering embeds in a real WordPress: engine choice, fallbacks, notices,
 * and that visitors never trigger a fetch.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Embed rendering.
 */
class EmbedRenderTest extends IGP_TestCase {

	public function set_up() {
		parent::set_up();
		_set_cron_array( array() );
		remove_all_actions( 'wp_footer' );
	}

	/**
	 * A saved page with a stored copy, made as an admin, then logged out.
	 */
	private function synced_page( array $settings = array(), $extra_head = '' ) {
		$this->serve_demo( $extra_head );
		$id = $this->saved_page( $settings );
		IGP_Sync::sync( $id, false );
		$this->requests = array();
		_set_cron_array( array() );
		return $id;
	}

	public function test_visitors_never_wait_on_github() {
		$this->serve_demo();
		$id   = $this->saved_page();
		$html = IGP_Embed::render( $id );

		$this->assertSame( array(), $this->requests, 'A visitor\'s page view fetches nothing.' );
		$this->assertStringContainsString( '<iframe class="igp-frame" src="https://demo.example.com/app/', $html, 'Without a copy yet, the site is shown in an iframe.' );
		$this->assertStringNotContainsString( 'igp-notice', $html, 'Visitors never see an error.' );
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ), 'The copy is made in the background.' );
	}

	public function test_admins_get_the_copy_made_right_away() {
		$this->serve_demo();
		$id = $this->saved_page();
		$this->as_admin();
		$html = IGP_Embed::render( $id );
		$this->assertContains( 'https://demo.example.com/app/', $this->requests );
		$this->assertStringContainsString( 'igp-embed--shadow', $html );
		$this->assertNotNull( IGP_Sync::snapshot( $id ) );
	}

	public function test_auto_uses_isolated_for_pages_without_scripts() {
		$id   = $this->synced_page();
		$html = IGP_Embed::render( $id );
		$this->assertSame( array(), $this->requests );
		$this->assertStringContainsString( 'class="igp-embed igp-embed--shadow igp-embed-' . $id, $html );
		$this->assertStringContainsString( '<template shadowrootmode="open">', $html );
		$this->assertStringContainsString( 'Hello from the app.', $html );
		$this->assertTrue( wp_script_is( 'igp-frame', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'igp-embed', 'enqueued' ) );
	}

	public function test_auto_uses_an_iframe_for_pages_with_scripts() {
		$id   = $this->synced_page( array( 'section_menu' => 'auto' ), '<script src="app.js"></script>' );
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'igp-embed--iframe', $html );
		$this->assertStringNotContainsString( 'igp-embed--mirror', $html );
		$this->assertStringContainsString( 'href="#intro"', $html, 'The section menu comes from the stored copy.' );
	}

	public function test_auto_with_trusted_scripts_waits_for_the_mirror_in_an_iframe() {
		$id = $this->synced_page( array( 'scripts' => '1' ), '<script src="app.js"></script>' );
		$this->as_role( 'editor' );
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'src="https://demo.example.com/app/', $html );
		$this->assertStringContainsString( 'copied in the background', $html, 'Editors are told why.' );
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ) );
	}

	public function test_iframe_tells_the_site_what_to_hide() {
		$id   = $this->synced_page( array( 'mode' => 'iframe' ) );
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'igp_hide_chrome=1', $html );
		$this->assertStringContainsString( 'igp_site_nav=0', $html );
		$this->assertStringContainsString( 'data-igp-auto="1"', $html );
		$this->assertStringContainsString( 'height:800px', $html );

		$html = IGP_Embed::render( $id, array( 'site_menu' => 'section', 'height' => 450, 'scheme' => 'dark' ) );
		$this->assertStringContainsString( 'igp_site_nav=1', $html );
		$this->assertStringContainsString( 'igp_scheme=dark', $html );
		$this->assertStringContainsString( 'data-igp-site-nav="1"', $html );
		$this->assertStringContainsString( 'height:450px', $html );
		$this->assertStringContainsString( 'data-igp-auto="0"', $html, 'A fixed height turns auto-height off.' );
	}

	/**
	 * Regression (0.2.7): "Keep the site's menu bar in view" with Show everything.
	 */
	public function test_sticky_shown_menu_bar_flag() {
		$id   = $this->synced_page( array( 'mode' => 'iframe', 'site_nav' => 'show', 'sticky_header' => '1' ) );
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'igp_hide_chrome=0', $html );
		$this->assertStringContainsString( 'igp_sticky=1', $html );
		$this->assertStringContainsString( 'data-igp-site-nav="1"', $html );
	}

	public function test_a_failed_load_falls_back_to_the_iframe_with_a_notice_for_editors() {
		$this->serve( 'https://demo.example.com/app/', 'Down', array( 'status' => 500 ) );
		$id = $this->saved_page( array( 'mode' => 'inline' ) );
		$this->as_admin();

		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'igp-notice', $html );
		$this->assertStringContainsString( 'HTTP status 500', $html );
		$this->assertStringContainsString( 'igp-embed--iframe', $html );

		wp_set_current_user( 0 );
		$html = IGP_Embed::render( $id );
		$this->assertStringNotContainsString( 'igp-notice', $html );
		$this->assertStringContainsString( 'igp-embed--iframe', $html );
	}

	public function test_a_stale_copy_is_shown_and_refreshed_in_the_background() {
		$id = $this->synced_page();
		update_post_meta( $id, IGP_Sync::SYNCED, time() - 30 * DAY_IN_SECONDS );
		$html = IGP_Embed::render( $id );
		$this->assertSame( array(), $this->requests );
		$this->assertStringContainsString( 'Hello from the app.', $html );
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ) );
	}

	public function test_blended_inline_scopes_css_to_the_embed() {
		$id   = $this->synced_page( array( 'mode' => 'inline' ) );
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'igp-embed--inline', $html );
		$this->assertStringContainsString( '.igp-embed-' . $id . ' .card', $html );
		$this->assertStringNotContainsString( IGP_Inline_Renderer::SCOPE, $html );
	}

	/**
	 * Regression (0.2.7): Original in Blended inline undoes the theme's plain text rules.
	 */
	public function test_original_blend_resets_theme_text_rules() {
		$id   = $this->synced_page( array( 'mode' => 'inline', 'blend' => 'original' ) );
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( ':is(h1,h2,h3,h4,h5,h6,p,a,li,blockquote,th,td){color:revert', $html );
		$this->assertStringContainsString( 'data-igp-blend="original"', $html );
	}

	public function test_blend_and_scheme_default_to_settings() {
		update_option( IGP_Settings::OPTION, array( 'default_blend' => 'theme', 'color_scheme' => 'toggle' ) );
		$id   = $this->synced_page();
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'data-igp-blend="theme"', $html );
		$this->assertStringContainsString( 'data-igp-scheme-mode="toggle"', $html );
		$this->assertNotFalse( has_action( 'wp_footer', array( 'IGP_Embed', 'scheme_toggle' ) ), 'Toggle adds the light/dark button.' );
	}

	/**
	 * Regression (0.2.9): the site's menu bar outside <main> is kept when it is
	 * the section menu.
	 */
	public function test_menu_bar_outside_main_kept_as_section_menu() {
		$id   = $this->synced_page( array( 'mode' => 'inline', 'site_nav' => 'section' ) );
		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'data-igp-site-nav', $html );
		$this->assertStringContainsString( 'href="#usage"', $html );
		$this->assertStringContainsString( 'igp-site-nav-host', $html );
		$this->assertStringNotContainsString( 'Footer text', $html );
	}

	public function test_notices_for_missing_trashed_and_empty_pages() {
		$this->as_role( 'editor' );
		$this->assertStringContainsString( 'No published saved page matches &quot;nope&quot;', IGP_Embed::render( 'nope' ) );

		$trashed = $this->saved_page();
		wp_trash_post( $trashed );
		$this->assertStringContainsString( 'is in the Trash', IGP_Embed::render( $trashed ) );

		$empty = $this->saved_page( array( 'url' => '' ) );
		$this->assertStringContainsString( 'has no URL yet', IGP_Embed::render( $empty ) );

		wp_set_current_user( 0 );
		$this->assertSame( '', IGP_Embed::render( 'nope' ) );
		$this->assertSame( '', IGP_Embed::render( $trashed ) );
	}

	public function test_notice_filter() {
		add_filter( 'igp_show_notices', '__return_true' );
		$this->assertStringContainsString( 'igp-notice', IGP_Embed::render( 'nope' ) );
	}

	public function test_extra_class_is_sanitized() {
		$id   = $this->synced_page();
		$html = IGP_Embed::render( $id, array( 'class' => 'my-class"><script>' ) );
		$this->assertStringNotContainsString( '"><script>', $html );
		$this->assertStringContainsString( 'my-classscript', $html );
	}

	public function test_section_menu_only() {
		$id = $this->synced_page();
		// The page's menu is off, so its copy has no menu items: placed on its own
		// the menu is "auto", which needs its own copy, made in the background.
		$this->assertSame( '', IGP_Embed::render_menu( $id ) );
		$this->assertNotFalse( wp_next_scheduled( IGP_Sync::ONE, array( $id ) ) );
		IGP_Sync::sync( $id );
		$menu = IGP_Embed::render_menu( $id );
		$this->assertStringContainsString( '<nav class="igp-subnav', $menu );
		$this->assertStringContainsString( 'data-igp-for="' . $id . '"', $menu );
		$this->assertSame( '', IGP_Embed::render_menu( 'nope' ) );
	}

	public function test_template_tag() {
		$id = $this->synced_page();
		$this->assertStringContainsString( 'igp-embed-' . $id, igp_render( $id ) );
		$this->assertStringContainsString( 'igp-embed--iframe', igp_render( $id, array( 'mode' => 'iframe' ) ) );
	}
}
