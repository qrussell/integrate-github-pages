<?php
/**
 * Divi 4 module "GitHub Page". Loaded on et_builder_ready.
 *
 * The Visual Builder shows the real output (vb_support "partial": Divi renders
 * it on the server). Its shortcode is [igp_ghpages]; Divi 5 converts it into
 * the native Divi 5 module (see class-igp-divi5.php).
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi 4 module.
 */
class IGP_Divi4_Module extends ET_Builder_Module {

	/**
	 * Slug, also the shortcode tag.
	 *
	 * @var string
	 */
	public $slug = 'igp_ghpages';

	/**
	 * Visual Builder support.
	 *
	 * @var string
	 */
	public $vb_support = 'partial';

	/**
	 * Module icon in the builder. Declared because Divi sets it on the module,
	 * and PHP 8.2+ deprecates creating undeclared properties.
	 *
	 * @var string
	 */
	public $icon;

	/**
	 * Credits shown in the builder.
	 *
	 * @var array
	 */
	protected $module_credits = array(
		'module_uri' => 'https://ghpages.cielocloud.org/',
		'author'     => 'Cielo Cloud Plugins',
		'author_uri' => 'https://cielocloud.org/',
	);

	/**
	 * Setup.
	 */
	public function init() {
		$this->name             = esc_html__( 'GitHub Page', 'integrate-github-pages' );
		$this->plural           = esc_html__( 'GitHub Pages', 'integrate-github-pages' );
		$this->icon             = '&';
		$this->main_css_element = '%%order_class%%';

		$this->settings_modal_toggles = array(
			'general' => array(
				'toggles' => array(
					'main_content' => esc_html__( 'GitHub Page', 'integrate-github-pages' ),
				),
			),
		);

		$this->advanced_fields = array(
			'fonts'        => false,
			'text'         => false,
			'button'       => false,
			'link_options' => false,
		);
	}

	/**
	 * Fields.
	 *
	 * @return array
	 */
	public function get_fields() {
		$sources = array( '0' => esc_html__( '— Choose a saved page —', 'integrate-github-pages' ) );
		foreach ( IGP_Sources::all() as $s ) {
			$sources[ (string) $s['id'] ] = esc_html( $s['title'] );
		}

		return array(
			'source' => array(
				'label'       => esc_html__( 'Saved page', 'integrate-github-pages' ),
				'type'        => 'select',
				'options'     => $sources,
				'default'     => '0',
				'toggle_slug' => 'main_content',
				'description' => esc_html__( 'Add pages under GitHub Pages in the WordPress admin.', 'integrate-github-pages' ),
			),
			'mode'   => array(
				'label'       => esc_html__( 'Display mode', 'integrate-github-pages' ),
				'type'        => 'select',
				'options'     => array(
					''       => esc_html__( 'As saved', 'integrate-github-pages' ),
					'auto'   => esc_html__( 'Auto', 'integrate-github-pages' ),
					'shadow' => esc_html__( 'Isolated', 'integrate-github-pages' ),
					'inline' => esc_html__( 'Blended inline', 'integrate-github-pages' ),
					'iframe' => esc_html__( 'Seamless iframe', 'integrate-github-pages' ),
					'mirror' => esc_html__( 'Mirrored app', 'integrate-github-pages' ),
				),
				'default'     => '',
				'toggle_slug' => 'main_content',
			),
			'menu'   => array(
				'label'       => esc_html__( 'Section menu', 'integrate-github-pages' ),
				'type'        => 'select',
				'options'     => array(
					''         => esc_html__( 'As saved', 'integrate-github-pages' ),
					'off'      => esc_html__( 'Off', 'integrate-github-pages' ),
					'auto'     => esc_html__( 'Automatic', 'integrate-github-pages' ),
					'menu'     => esc_html__( 'Site menu links', 'integrate-github-pages' ),
					'headings' => esc_html__( 'Headings', 'integrate-github-pages' ),
				),
				'default'     => '',
				'toggle_slug' => 'main_content',
			),
		);
	}

	/**
	 * Output.
	 *
	 * @param array  $attrs       Attributes.
	 * @param string $content     Content.
	 * @param string $render_slug Slug.
	 * @return string
	 */
	public function render( $attrs, $content, $render_slug ) {
		$id = (int) $this->props['source'];
		if ( ! $id ) {
			return IGP_Embed::notice( __( 'Choose a saved GitHub page in the module settings.', 'integrate-github-pages' ) );
		}
		return IGP_Embed::render(
			$id,
			array(
				'mode' => $this->props['mode'],
				'menu' => $this->props['menu'],
			)
		);
	}
}

new IGP_Divi4_Module();
