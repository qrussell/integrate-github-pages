<?php
/**
 * Block editor (Gutenberg) block: "GitHub Page". Rendered on the server, so
 * it shows the same output as the shortcode. No build step: the editor
 * script is plain JavaScript using the editor's own wp.* packages.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block.
 */
class IGP_Block {

	const NAME = 'integrate-github-pages/github-page';

	/**
	 * Register the block.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'igp-block-editor',
			IGP_URL . 'assets/js/igp-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			IGP_VERSION,
			true
		);
		wp_set_script_translations( 'igp-block-editor', 'integrate-github-pages', IGP_DIR . 'languages' );

		register_block_type(
			self::NAME,
			array(
				'api_version'     => 3,
				'title'           => __( 'GitHub Page', 'integrate-github-pages' ),
				'description'     => __( 'Show a saved website (GitHub Pages or any other site), inline or in an iframe.', 'integrate-github-pages' ),
				'category'        => 'embed',
				'icon'            => 'embed-generic',
				'keywords'        => array( 'github', 'pages', 'embed', 'iframe' ),
				'editor_script'   => 'igp-block-editor',
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'attributes'      => array(
					'source'    => array(
						'type'    => 'number',
						'default' => 0,
					),
					'mode'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'menu'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'className' => array(
						'type' => 'string',
					),
					'align'     => array(
						'type' => 'string',
					),
				),
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);

		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'editor_styles' ) );
	}

	/**
	 * The embed's styles inside the editor (its content is in an iframe of its
	 * own, which only gets block assets), so the preview's section menu and
	 * frames look as on the page.
	 */
	public static function editor_styles() {
		if ( ! is_admin() ) {
			return;
		}
		if ( ! wp_style_is( 'igp-embed', 'registered' ) ) {
			IGP_Embed::register_assets();
		}
		wp_enqueue_style( 'igp-embed' );
	}

	/**
	 * Saved pages and links for the editor script.
	 */
	public static function editor_data() {
		$data = array(
			'sources' => IGP_Sources::all(),
			'addUrl'  => admin_url( 'post-new.php?post_type=' . IGP_Sources::POST_TYPE ),
		);
		wp_add_inline_script( 'igp-block-editor', 'window.igpBlock = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Render the block.
	 *
	 * @param array $attrs Attributes.
	 * @return string
	 */
	public static function render( $attrs ) {
		$id = isset( $attrs['source'] ) ? (int) $attrs['source'] : 0;
		if ( ! $id ) {
			return IGP_Embed::notice( __( 'Choose a saved GitHub page in the block settings.', 'integrate-github-pages' ) );
		}
		$class = trim( ( isset( $attrs['className'] ) ? $attrs['className'] : '' ) . ( ! empty( $attrs['align'] ) ? ' align' . $attrs['align'] : '' ) );
		return IGP_Embed::render(
			$id,
			array(
				'mode'  => isset( $attrs['mode'] ) ? $attrs['mode'] : '',
				'menu'  => isset( $attrs['menu'] ) ? $attrs['menu'] : '',
				'class' => $class,
			)
		);
	}
}
