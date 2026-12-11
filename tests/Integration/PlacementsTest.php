<?php
/**
 * Every way to place an embed: shortcodes, the HTML snippet, the block, the
 * classic widget, the REST API, and the Divi and Elementor modules.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Placements.
 */
class PlacementsTest extends IGP_TestCase {

	/**
	 * Saved page with a stored copy.
	 *
	 * @var int
	 */
	private $id;

	public function set_up() {
		parent::set_up();
		_set_cron_array( array() );
		$this->serve_demo();
		$this->id = $this->saved_page( array( 'section_menu' => 'auto' ) );
		IGP_Sync::sync( $this->id, false );
	}

	public function test_shortcodes_are_registered() {
		foreach ( array( 'ghpages', 'integrate_github_pages', 'ghpages_menu' ) as $tag ) {
			$this->assertTrue( shortcode_exists( $tag ), $tag );
		}
		$this->assertSame( '[ghpages id="' . $this->id . '"]', IGP_Shortcode::for_source( $this->id ) );
	}

	public function test_shortcode_by_id_slug_and_alias() {
		$slug = get_post_field( 'post_name', $this->id );
		foreach ( array(
			'[ghpages id="' . $this->id . '"]',
			'[ghpages slug="' . $slug . '"]',
			'[ghpages ' . $this->id . ']',
			'[integrate_github_pages id="' . $this->id . '"]',
		) as $code ) {
			$this->assertStringContainsString( 'igp-embed-' . $this->id, do_shortcode( $code ), $code );
		}
	}

	public function test_shortcode_options_reach_the_embed() {
		$html = do_shortcode( '[ghpages id="' . $this->id . '" mode="iframe" height="500" class="wide" menu="off" scheme="light"]' );
		$this->assertStringContainsString( 'igp-embed--iframe', $html );
		$this->assertStringContainsString( 'height:500px', $html );
		$this->assertStringContainsString( ' wide', $html );
		$this->assertStringContainsString( 'igp_scheme=light', $html );
		$this->assertStringNotContainsString( 'igp-subnav', $html );
	}

	public function test_shortcode_without_id() {
		$this->assertSame( '', do_shortcode( '[ghpages]' ) );
		$this->as_role( 'editor' );
		$this->assertStringContainsString( 'needs an id', do_shortcode( '[ghpages]' ) );
	}

	public function test_menu_shortcode() {
		$this->assertStringContainsString( 'data-igp-for="' . $this->id . '"', do_shortcode( '[ghpages_menu id="' . $this->id . '"]' ) );
		$this->assertSame( '', do_shortcode( '[ghpages_menu]' ) );
	}

	public function test_snippet_in_post_content() {
		$post = self::factory()->post->create(
			array( 'post_content' => '<p>Before</p><div data-ghpages="' . $this->id . '" data-mode="iframe" data-site-menu="section" class="x"></div><p>After</p>' )
		);
		$this->go_to( get_permalink( $post ) );
		$html = apply_filters( 'the_content', get_post_field( 'post_content', $post ) );
		$this->assertStringContainsString( 'igp-embed--iframe', $html );
		$this->assertStringContainsString( 'igp_site_nav=1', $html );
		$this->assertStringContainsString( 'Before', $html );
		$this->assertStringContainsString( 'After', $html );
		$this->assertStringNotContainsString( 'data-ghpages=', $html );
		$this->assertSame( '<div data-ghpages="' . $this->id . '"></div>', IGP_Snippet::for_source( $this->id ) );
	}

	public function test_snippet_loader_for_other_places() {
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'igp-loader', 'enqueued' ) );
		$inline = wp_scripts()->get_data( 'igp-loader', 'before' );
		$this->assertStringContainsString( 'igp\/v1\/embed\/', implode( '', (array) $inline ) );
	}

	public function test_block() {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( IGP_Block::NAME );
		$this->assertNotNull( $type );
		$this->assertSame( array( 'source', 'mode', 'menu', 'className', 'align' ), array_keys( array_intersect_key( $type->attributes, array_flip( array( 'source', 'mode', 'menu', 'className', 'align' ) ) ) ) );

		$html = do_blocks( '<!-- wp:' . IGP_Block::NAME . ' {"source":' . $this->id . ',"mode":"iframe","align":"full","className":"mine"} /-->' );
		$this->assertStringContainsString( 'igp-embed--iframe', $html );
		$this->assertStringContainsString( 'alignfull', $html );
		$this->assertStringContainsString( 'mine', $html );

		$this->as_role( 'editor' );
		$this->assertStringContainsString( 'Choose a saved GitHub page', do_blocks( '<!-- wp:' . IGP_Block::NAME . ' /-->' ) );
	}

	public function test_classic_widget() {
		require_once IGP_DIR . 'includes/integrations/class-igp-widget.php';
		ob_start();
		the_widget(
			'IGP_Widget',
			array(
				'source' => $this->id,
				'title'  => 'My <b>app</b>',
				'mode'   => 'iframe',
			),
			array(
				'before_widget' => '<section class="w">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2>',
				'after_title'   => '</h2>',
			)
		);
		$html = ob_get_clean();
		$this->assertStringContainsString( '<h2>My &lt;b&gt;app&lt;/b&gt;</h2>', $html );
		$this->assertStringContainsString( 'igp-embed--iframe', $html );

		$widget = new IGP_Widget();
		$saved  = $widget->update(
			array(
				'source' => (string) $this->id,
				'mode'   => 'evil',
				'title'  => '<script>x</script>Hi',
			),
			array()
		);
		$this->assertSame( $this->id, (int) $saved['source'] );
		$this->assertNotSame( 'evil', $saved['mode'] );
		$this->assertStringNotContainsString( '<script>', $saved['title'] );
	}

	public function test_rest_embed_is_public_for_published_pages() {
		$response = rest_do_request( new WP_REST_Request( 'GET', '/igp/v1/embed/' . $this->id ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertStringContainsString( 'igp-embed-' . $this->id, $response->get_data()['html'] );

		$request = new WP_REST_Request( 'GET', '/igp/v1/embed/' . $this->id );
		$request->set_query_params( array( 'mode' => 'iframe', 'site_menu' => 'section' ) );
		$this->assertStringContainsString( 'igp_site_nav=1', rest_do_request( $request )->get_data()['html'] );
	}

	public function test_rest_embed_hides_drafts_and_rejects_bad_options() {
		$draft    = $this->saved_page( array( 'title' => 'Secret' ), 'draft' );
		$response = rest_do_request( new WP_REST_Request( 'GET', '/igp/v1/embed/' . $draft ) );
		$this->assertSame( '', $response->get_data()['html'] );
		$this->assertStringNotContainsString( 'demo.example.com', wp_json_encode( $response->get_data() ) );

		$request = new WP_REST_Request( 'GET', '/igp/v1/embed/' . $this->id );
		$request->set_query_params( array( 'mode' => 'evil' ) );
		$this->assertSame( 400, rest_do_request( $request )->get_status() );
	}

	public function test_rest_sources_needs_an_editor() {
		$request = new WP_REST_Request( 'GET', '/igp/v1/sources' );
		$this->assertSame( 401, rest_do_request( $request )->get_status() );

		$this->as_role( 'subscriber' );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );

		$this->as_role( 'editor' );
		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $this->id, $response->get_data()[0]['id'] );
		$this->assertSame( 'https://demo.example.com/app/', $response->get_data()[0]['url'] );
	}

	public function test_divi4_module() {
		if ( class_exists( 'ET_Builder_Module' ) && ! isset( ET_Builder_Module::$made ) ) {
			$this->markTestSkipped( 'Real Divi is active: see DiviTest.' );
		}
		require_once __DIR__ . '/stubs/builders.php';
		require_once IGP_DIR . 'includes/divi/class-igp-divi4-module.php';
		$module = new IGP_Divi4_Module();

		$this->assertSame( 'igp_ghpages', $module->slug, 'Divi 5 converts this shortcode (module.json d4Shortcode).' );
		$fields = $module->get_fields();
		$this->assertArrayHasKey( (string) $this->id, $fields['source']['options'] );
		$this->assertSame( array( '', 'auto', 'shadow', 'inline', 'iframe', 'mirror' ), array_map( 'strval', array_keys( $fields['mode']['options'] ) ) );

		$module->props = array(
			'source' => (string) $this->id,
			'mode'   => 'iframe',
			'menu'   => 'off',
		);
		$this->assertStringContainsString( 'igp-embed--iframe', $module->render( array(), '', 'igp_ghpages' ) );
	}

	public function test_divi5_module_definition_matches_the_divi4_module() {
		$json = json_decode( file_get_contents( IGP_DIR . 'includes/divi/modules-json/github-page/module.json' ), true );
		$this->assertSame( 'igp/github-page', $json['name'] );
		$this->assertSame( 'igp_ghpages', $json['d4Shortcode'] );
		foreach ( array( 'source', 'mode', 'menu' ) as $attr ) {
			$this->assertArrayHasKey( $attr, $json['attributes'], $attr );
			$this->assertArrayHasKey( 'desktop', $json['attributes'][ $attr ]['default']['innerContent'], 'render_callback reads innerContent.desktop.value of ' . $attr );
		}
	}

	public function test_divi5_builder_script_needs_an_editor() {
		$this->assertNotFalse( has_action( 'wp_ajax_igp_divi5_js', array( 'IGP_Divi5', 'serve_builder_script' ) ) );
		$this->assertFalse( has_action( 'wp_ajax_nopriv_igp_divi5_js' ), 'Visitors can\'t load the builder data.' );
	}

	public function test_elementor_widget() {
		require_once __DIR__ . '/stubs/builders.php';
		require_once IGP_DIR . 'includes/integrations/class-igp-elementor-widget.php';
		$widget = new IGP_Elementor_Widget();
		$widget->run_register_controls();
		$this->assertArrayHasKey( (string) $this->id, $widget->controls['source']['options'] );
		$this->assertSame( array_merge( array( '' ), IGP_Embed::MODES ), array_map( 'strval', array_keys( $widget->controls['mode']['options'] ) ) );

		$widget->settings = array(
			'source' => (string) $this->id,
			'mode'   => 'iframe',
		);
		$this->assertStringContainsString( 'igp-embed--iframe', $widget->run_render() );
	}
}
