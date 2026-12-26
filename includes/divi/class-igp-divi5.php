<?php
/**
 * Divi 5 native module "GitHub Page".
 *
 * - PHP: the module is registered from modules-json/github-page/module.json and
 *   rendered on the server by IGP_Embed, inside Divi's module wrapper (so Divi's
 *   spacing, background, border and other design settings apply).
 * - Visual Builder: assets/js/igp-divi5.js registers the module with the
 *   saved pages as the "Saved page" options, and shows a live preview from the
 *   REST API. It is plain JavaScript (no build step) using Divi's globals.
 * - Pages built with the Divi 4 module ([igp_ghpages]) are converted to this
 *   module by Divi 5 (module.json "d4Shortcode" plus the conversion outline in
 *   the script).
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi 5 integration.
 */
class IGP_Divi5 {

	/**
	 * Hook up. Called on plugins_loaded; does nothing unless Divi 5 is active.
	 */
	public static function init() {
		add_action( 'divi_module_library_modules_dependency_tree', array( __CLASS__, 'add_dependency' ) );
		add_action( 'divi_visual_builder_assets_before_enqueue_scripts', array( __CLASS__, 'enqueue_builder_script' ) );
		add_action( 'wp_ajax_igp_divi5_js', array( __CLASS__, 'serve_builder_script' ) );
	}

	/**
	 * Add the module to Divi 5's module library.
	 *
	 * @param object $dependency_tree Divi's DependencyTree.
	 */
	public static function add_dependency( $dependency_tree ) {
		if ( ! interface_exists( '\ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface' ) ) {
			return;
		}
		require_once __DIR__ . '/class-igp-divi5-module.php';
		$dependency_tree->add_dependency( new IGP_Divi5_Module() );
	}

	/**
	 * Load the builder script in Divi 5's Visual Builder.
	 */
	public static function enqueue_builder_script() {
		if ( ! function_exists( 'et_builder_d5_enabled' ) || ! et_builder_d5_enabled() || ! function_exists( 'et_core_is_fb_enabled' ) || ! et_core_is_fb_enabled() ) {
			return;
		}
		if ( ! class_exists( '\ET\Builder\VisualBuilder\Assets\PackageBuildManager' ) ) {
			return;
		}

		// The script is served with the saved pages built in, so the module's
		// "Saved page" field lists them. The version changes when pages change.
		$version = IGP_VERSION . '-' . substr( md5( wp_json_encode( IGP_Sources::all() ) ), 0, 8 );
		$src     = add_query_arg(
			array(
				'action' => 'igp_divi5_js',
				'ver'    => $version,
			),
			admin_url( 'admin-ajax.php' )
		);

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			array(
				'name'    => 'igp-divi5-module',
				'version' => $version,
				'script'  => array(
					'src'                => $src,
					'deps'               => array( 'divi-module-library', 'divi-vendor-wp-hooks' ),
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				),
			)
		);
	}

	/**
	 * Serve the builder script: its data (module.json, saved pages, REST URL)
	 * followed by assets/js/igp-divi5.js.
	 */
	public static function serve_builder_script() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			status_header( 403 );
			exit;
		}

		$metadata = json_decode( (string) file_get_contents( __DIR__ . '/modules-json/github-page/module.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$data     = array(
			'metadata' => self::translate_metadata( $metadata ),
			'choose'   => __( '— Choose a saved page —', 'integrate-github-pages' ),
			'sources'  => IGP_Sources::all(),
			'restRoot' => esc_url_raw( rest_url( IGP_Rest::NS . '/embed/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
		);

		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Cache-Control: private, max-age=300' );
		echo 'window.igpDivi5 = ' . wp_json_encode( $data ) . ";\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON.
		readfile( IGP_DIR . 'assets/js/igp-divi5.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- local plugin file.
		exit;
	}

	/**
	 * Translate the labels in module.json. Divi 5 shows them as written, so
	 * each English text is mapped to its translation here.
	 *
	 * @param mixed  $node Part of the decoded module.json.
	 * @param string $key  The key that holds $node.
	 * @return mixed
	 */
	public static function translate_metadata( $node, $key = '' ) {
		if ( is_array( $node ) ) {
			foreach ( $node as $k => $v ) {
				$node[ $k ] = self::translate_metadata( $v, (string) $k );
			}
			return $node;
		}
		if ( ! is_string( $node ) || ! in_array( $key, array( 'label', 'title', 'titles', 'description' ), true ) ) {
			return $node;
		}
		$texts = array(
			'GitHub Page'                 => __( 'GitHub Page', 'integrate-github-pages' ),
			'GitHub Pages'                => __( 'GitHub Pages', 'integrate-github-pages' ),
			'Saved page'                  => __( 'Saved page', 'integrate-github-pages' ),
			'— Choose a saved page —'     => __( '— Choose a saved page —', 'integrate-github-pages' ),
			'Add pages under GitHub Pages in the WordPress admin.' => __( 'Add pages under GitHub Pages in the WordPress admin.', 'integrate-github-pages' ),
			'Display mode'                => __( 'Display mode', 'integrate-github-pages' ),
			'Inline blends with your theme; iframe shows the page exactly as on GitHub Pages.' => __( 'Inline blends with your theme; iframe shows the page exactly as on GitHub Pages.', 'integrate-github-pages' ),
			'As saved'                    => __( 'As saved', 'integrate-github-pages' ),
			'Auto'                        => __( 'Auto', 'integrate-github-pages' ),
			'Isolated'                    => __( 'Isolated', 'integrate-github-pages' ),
			'Blended inline'              => __( 'Blended inline', 'integrate-github-pages' ),
			'Seamless iframe'             => __( 'Seamless iframe', 'integrate-github-pages' ),
			'Mirrored app'                => __( 'Mirrored app', 'integrate-github-pages' ),
			'Section menu'                => __( 'Section menu', 'integrate-github-pages' ),
			'A menu above the embed that scrolls to each section.' => __( 'A menu above the embed that scrolls to each section.', 'integrate-github-pages' ),
			'Off'                         => __( 'Off', 'integrate-github-pages' ),
			'Automatic'                   => __( 'Automatic', 'integrate-github-pages' ),
			'Site menu links'             => __( 'Site menu links', 'integrate-github-pages' ),
			'Headings'                    => __( 'Headings', 'integrate-github-pages' ),
		);
		return isset( $texts[ $node ] ) ? $texts[ $node ] : $node;
	}
}
