<?php
/**
 * Optional license, through the Cielo License SDK.
 *
 * The plugin works fully with or without a license: no feature is ever switched
 * off for lack of one. Every site's update check goes to Cielo Cloud's license
 * server, which decides where updates come from (this plugin's GitHub releases)
 * and what sites with and without a license get. The SDK (cielo-license/, an
 * unchanged copy from Cielo License Server, registered in the main plugin file)
 * does the work; its settings are in cielo-license.json next to the main file.
 *
 * This file adds what the SDK leaves to the plugin when it has no License page of
 * its own ('license_page' => false): the License box on GitHub Pages > Settings
 * and the "Add license (optional)" link on the Plugins screen.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This plugin's product slug on the license server ("slug" in cielo-license.json).
define( 'IGP_LICENSE_PRODUCT', 'integrate-github-pages' );
define( 'IGP_ISSUES_URL', 'https://github.com/qrussell/integrate-github-pages/issues' );

/**
 * The SDK's license client for this plugin, or null (before plugins_loaded, or in
 * a build without the SDK).
 *
 * @return Cielo_License_Client|null
 */
function igp_license_client() {
	return function_exists( 'cielo_license' ) ? cielo_license( IGP_LICENSE_PRODUCT ) : null;
}

/**
 * Whether this site holds a valid license, from the last signed answer (no request).
 *
 * @return bool
 */
function igp_license_is_active() {
	$client = igp_license_client();
	return $client ? $client->is_active() : false;
}

/**
 * Whether this site's license includes something, such as "updates" (no request).
 * Nothing in the plugin is locked behind a license.
 *
 * @param string $type updates, templates, addons or support.
 * @return bool
 */
function igp_license_includes( $type ) {
	$client = igp_license_client();
	return $client ? $client->includes( $type ) : false;
}

/**
 * The License box on the settings page (administrators only).
 */
function igp_render_license_box() {
	$client = igp_license_client();
	if ( ! $client || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$links = array(
		'a' => array(
			'href'   => array(),
			'target' => array(),
			'rel'    => array(),
		),
	);
	?>
	<div id="igp-license" style="margin: 20px 0;">
		<?php $client->render_box(); ?>
		<p class="description" style="max-width: 760px;">
			<?php
			/* translators: %s: link to the GitHub issues page */
			echo wp_kses( sprintf( __( 'A license is optional: Integrate GitHub Pages works the same with or without one, updates included. Questions or problems? <a href="%s" target="_blank" rel="noopener">Report them on GitHub</a>, with or without a license.', 'integrate-github-pages' ), esc_url( IGP_ISSUES_URL ) ), $links );
			?>
		</p>
	</div>
	<?php
}

/**
 * "Add license (optional)" on the Plugins row while the site has no active license.
 *
 * @param array $links Action links.
 * @return array
 */
function igp_license_action_link( $links ) {
	if ( current_user_can( 'manage_options' ) && igp_license_client() && ! igp_license_is_active() ) {
		$links[] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=igp_source&page=igp-settings#igp-license' ) ) . '">' . esc_html__( 'Add license (optional)', 'integrate-github-pages' ) . '</a>';
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( IGP_FILE ), 'igp_license_action_link' );
