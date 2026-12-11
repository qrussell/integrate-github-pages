<?php
/**
 * The Divi modules in the real Divi theme. Runs only when Divi is installed in
 * the test site and active (IGP_TEST_THEME=Divi), which the integration-divi
 * CI job does with the zip from the private test fixtures repository
 * (gitlab.cielocloud.dev/lab/wp-test-fixtures, themes/divi4/ and themes/divi5/).
 * Elsewhere these tests are skipped, and PlacementsTest checks the modules
 * against small stand-ins for Divi.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Real Divi.
 */
class DiviTest extends IGP_TestCase {

	/**
	 * Saved page with a stored copy.
	 *
	 * @var int
	 */
	private $id;

	public function set_up() {
		parent::set_up();
		if ( 'Divi' !== get_template() ) {
			$this->markTestSkipped( 'Divi is not installed: run with IGP_TEST_THEME=Divi (see tests/README.md).' );
		}
		_set_cron_array( array() );
		$this->serve_demo();
		$this->id = $this->saved_page();
		IGP_Sync::sync( $this->id, false );
	}

	/**
	 * What Divi loaded, for failure messages.
	 *
	 * @return string
	 */
	private function divi_state() {
		return wp_json_encode(
			array(
				'divi_version'      => wp_get_theme( 'Divi' )->get( 'Version' ),
				'et_builder_ready'  => did_action( 'et_builder_ready' ),
				'ET_Builder_Module' => class_exists( 'ET_Builder_Module', false ),
				'd5_enabled'        => function_exists( 'et_builder_d5_enabled' ) ? et_builder_d5_enabled() : null,
				'IGP_Divi4_Module'  => class_exists( 'IGP_Divi4_Module', false ),
				'IGP_Divi5_Module'  => class_exists( 'IGP_Divi5_Module', false ),
				'igp_ghpages'       => shortcode_exists( 'igp_ghpages' ),
			)
		);
	}

	/**
	 * Divi loads its builder on the front end; make sure it has run.
	 */
	private function load_builder() {
		if ( ! did_action( 'et_builder_ready' ) && function_exists( 'et_builder_init_global_settings' ) ) {
			$this->go_to( get_permalink( self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		}
		if ( ! did_action( 'et_builder_ready' ) && function_exists( 'et_builder_add_main_elements' ) ) {
			et_builder_add_main_elements();
		}
	}

	public function test_divi_is_active() {
		$this->assertSame( 'Divi', get_template() );
		$this->assertTrue( function_exists( 'et_setup_theme' ) || defined( 'ET_CORE_VERSION' ), 'Divi\'s code is loaded. ' . $this->divi_state() );
	}

	public function test_divi4_module_renders_the_embed() {
		$this->load_builder();
		if ( function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled() && ! class_exists( 'IGP_Divi4_Module', false ) ) {
			$this->markTestSkipped( 'Divi 5 without the Divi 4 builder: see the Divi 5 test.' );
		}
		$this->assertTrue( shortcode_exists( 'igp_ghpages' ), 'The Divi 4 module is registered. ' . $this->divi_state() );

		$html = do_shortcode( '[igp_ghpages source="' . $this->id . '" mode="iframe" menu="off" _builder_version="4.0"][/igp_ghpages]' );
		$this->assertStringContainsString( 'igp-embed--iframe', $html, $this->divi_state() );
		$this->assertStringContainsString( 'igp-embed-' . $this->id, $html );
	}

	public function test_divi4_module_offers_the_saved_pages() {
		$this->load_builder();
		if ( ! class_exists( 'IGP_Divi4_Module', false ) ) {
			$this->markTestSkipped( 'The Divi 4 module is not loaded. ' . $this->divi_state() );
		}
		$module = null;
		foreach ( (array) ET_Builder_Element::get_modules() as $slug => $instance ) {
			if ( 'igp_ghpages' === $slug ) {
				$module = $instance;
			}
		}
		$this->assertNotNull( $module, $this->divi_state() );
		$this->assertArrayHasKey( (string) $this->id, $module->get_fields()['source']['options'] );
	}

	public function test_divi5_module_renders_the_embed() {
		if ( ! function_exists( 'et_builder_d5_enabled' ) || ! et_builder_d5_enabled() ) {
			$this->markTestSkipped( 'This Divi is not Divi 5.' );
		}
		$registry = WP_Block_Type_Registry::get_instance();
		$this->assertTrue( $registry->is_registered( 'igp/github-page' ), 'The Divi 5 module is registered. ' . $this->divi_state() );

		$attrs = array(
			'source' => array( 'innerContent' => array( 'desktop' => array( 'value' => (string) $this->id ) ) ),
			'mode'   => array( 'innerContent' => array( 'desktop' => array( 'value' => 'iframe' ) ) ),
		);
		$html  = do_blocks(
			'<!-- wp:divi/placeholder --><!-- wp:divi/section --><!-- wp:divi/row --><!-- wp:divi/column -->'
			. '<!-- wp:igp/github-page ' . wp_json_encode( $attrs ) . ' /-->'
			. '<!-- /wp:divi/column --><!-- /wp:divi/row --><!-- /wp:divi/section --><!-- /wp:divi/placeholder -->'
		);
		$this->assertStringContainsString( 'igp-embed--iframe', $html, $this->divi_state() );
	}

	public function test_full_width_template_with_divi() {
		$page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '[ghpages id="' . $this->id . '" mode="iframe"]',
				'meta_input'   => array( '_wp_page_template' => IGP_Page::TEMPLATE ),
			)
		);
		$this->go_to( get_permalink( $page ) );
		$this->assertSame( IGP_DIR . 'templates/full-width.php', apply_filters( 'template_include', get_page_template() ) );
		$classes = get_body_class();
		$this->assertContains( 'et_full_width_page', $classes );
		$this->assertContains( 'et_no_sidebar', $classes );
	}
}
