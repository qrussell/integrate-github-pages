<?php
/**
 * Plugin Name:       Integrate GitHub Pages
 * Plugin URI:        https://ghpages.cielocloud.org/
 * Description:       Show GitHub Pages sites on WordPress pages, inline so they blend with your theme or in an iframe. Save a URL, copy the shortcode, and place it with any builder.
 * Version:           0.3.2
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Cielo Cloud Plugins
 * Author URI:        https://cielocloud.org/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       integrate-github-pages
 * Domain Path:       /languages
 * Update URI:        https://github.com/qrussell/integrate-github-pages
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IGP_VERSION', '0.3.2' );
define( 'IGP_FILE', __FILE__ );
define( 'IGP_DIR', plugin_dir_path( __FILE__ ) );
define( 'IGP_URL', plugin_dir_url( __FILE__ ) );

require_once IGP_DIR . 'includes/class-igp-url.php';
require_once IGP_DIR . 'includes/class-igp-css-scoper.php';
require_once IGP_DIR . 'includes/class-igp-theme-bridge.php';
require_once IGP_DIR . 'includes/class-igp-inline-renderer.php';
require_once IGP_DIR . 'includes/class-igp-fetcher.php';
require_once IGP_DIR . 'includes/class-igp-settings.php';
require_once IGP_DIR . 'includes/class-igp-cache.php';
require_once IGP_DIR . 'includes/class-igp-sources.php';
require_once IGP_DIR . 'includes/class-igp-embed.php';
require_once IGP_DIR . 'includes/class-igp-shortcode.php';
require_once IGP_DIR . 'includes/class-igp-rest.php';
require_once IGP_DIR . 'includes/class-igp-snippet.php';
require_once IGP_DIR . 'includes/class-igp-page.php';
require_once IGP_DIR . 'includes/class-igp-mirror-rewriter.php';
require_once IGP_DIR . 'includes/class-igp-mirror.php';
require_once IGP_DIR . 'includes/class-igp-sync.php';
require_once IGP_DIR . 'includes/integrations/class-igp-block.php';
require_once IGP_DIR . 'includes/divi/class-igp-divi5.php';

require_once IGP_DIR . 'includes/class-igp-i18n.php';
require_once IGP_DIR . 'admin/class-igp-admin.php';

IGP_I18n::init();
add_action(
	'init',
	function () {
		load_plugin_textdomain( 'integrate-github-pages', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	},
	0
);
add_action( 'init', array( 'IGP_Sources', 'register' ) );
add_action( 'init', array( 'IGP_Shortcode', 'register' ) );
add_action( 'wp_enqueue_scripts', array( 'IGP_Embed', 'register_assets' ) );
add_action( 'rest_api_init', array( 'IGP_Rest', 'register' ) );
add_action( 'init', array( 'IGP_Block', 'register' ) );
IGP_Snippet::init();
IGP_Page::init();
IGP_Sync::init();
register_deactivation_hook( __FILE__, array( 'IGP_Sync', 'unschedule' ) );

// Classic widget (sidebars, Divi widget areas).
add_action(
	'widgets_init',
	function () {
		require_once IGP_DIR . 'includes/integrations/class-igp-widget.php';
		register_widget( 'IGP_Widget' );
	}
);

// Elementor widget.
add_action(
	'elementor/widgets/register',
	function ( $widgets_manager ) {
		require_once IGP_DIR . 'includes/integrations/class-igp-elementor-widget.php';
		$widgets_manager->register( new IGP_Elementor_Widget() );
	}
);

// Divi 4 module (also what Divi 5 converts from).
add_action(
	'et_builder_ready',
	function () {
		if ( class_exists( 'ET_Builder_Module' ) ) {
			require_once IGP_DIR . 'includes/divi/class-igp-divi4-module.php';
		}
	}
);

// Divi 5 native module.
IGP_Divi5::init();

if ( is_admin() ) {
	IGP_Admin::init();
} else {
	// The admin's Preview button opens the saved page on the front end.
	add_action( 'template_redirect', array( 'IGP_Admin', 'preview' ) );
}

/**
 * Render a saved GitHub Pages page. For theme templates and custom code.
 *
 *     <?php echo igp_render( 3 ); ?>
 *     <?php echo igp_render( 'my-docs', array( 'mode' => 'iframe' ) ); ?>
 *
 * @param int|string $id   Saved page id or slug.
 * @param array      $args Optional: 'mode' (inline|iframe), 'height' (px), 'class'.
 * @return string HTML.
 */
function igp_render( $id, $args = array() ) {
	return IGP_Embed::render( $id, is_array( $args ) ? $args : array() );
}

// Optional license through the Cielo License SDK (cielo-license/ and cielo-license.json):
// the plugin works the same without one. Updates for every site, licensed or not,
// come through Cielo Cloud's license server, which names where to download them
// (this plugin's GitHub releases). The License box is on GitHub Pages > Settings
// (includes/license.php), so no License page from the SDK. Guarded so a build
// without the SDK still loads.
if ( file_exists( __DIR__ . '/cielo-license/cielo-license.php' ) ) {
	require_once __DIR__ . '/cielo-license/cielo-license.php';
	cielo_license_register(
		__FILE__,
		array(
			// Keeps a license saved by a test build of the earlier client.
			'option'       => 'igp_license',
			'license_page' => false,
		)
	);
	require_once IGP_DIR . 'includes/license.php';
}

// Fills Plugins → View details (tabs, screenshots, banner, icon) from readme.txt and .wordpress-org/.
require_once IGP_DIR . 'includes/class-igp-update-details.php';
IGP_Update_Details::init();
