<?php
/**
 * Optional license for updates.
 *
 * The plugin works fully with or without a license: no feature is ever switched
 * off for lack of one. A license, free from cielocloud.org, registers this site
 * with Cielo Cloud's license server. What sites with and without a license get
 * (updates, betas) is set per product on that server, not here.
 *
 * A license belongs to one email address and works on one site at a time.
 * Moving to a new domain: deactivate on the old site, then activate on the new
 * one (or free the old site under My licenses on cielocloud.org).
 *
 * The work is done by IGP_License_Client (class-igp-license-client.php), a
 * renamed copy of the Cielo License Server's drop-in client (GitLab
 * lab/cielo-license-server, examples/license-client/). The license server
 * decides where updates come from (a link, or a GitHub repo or other host it
 * names) and what sites without a license may have; the client follows its
 * signed answer, checks the zip's SHA-256 before installing and asks at most
 * every 12 hours (without a license, with no key or email). The plugin never
 * picks an update source itself. This file gives it Integrate GitHub Pages'
 * settings and adds the license box, the GitHub issues link and the Plugins
 * row link.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-igp-license-client.php';

// The license server's License API address. Fallback addresses can be added to the list in igp_license_client().
if ( ! defined( 'IGP_LICENSE_SERVER' ) ) {
	define( 'IGP_LICENSE_SERVER', 'https://cielocloud.org/wp-json/cielo-licenses/v1/' );
}
// This plugin's product slug on the license server (same as "slug" in cielo-license.json).
define( 'IGP_LICENSE_PRODUCT', 'integrate-github-pages' );
// Where people get a key.
if ( ! defined( 'IGP_LICENSE_GET_URL' ) ) {
	define( 'IGP_LICENSE_GET_URL', 'https://ghpages.cielocloud.org/' );
}
define( 'IGP_ISSUES_URL', 'https://github.com/qrussell/integrate-github-pages/issues' );

/**
 * The store's public signing keys (key id => base64 Ed25519 public key), from
 * Licenses > Setup on cielocloud.org. Built in, never fetched at run time.
 * When the store replaces its key, keep the old one here for one release.
 *
 * @return array
 */
function igp_license_public_keys() {
	$keys = array(
		// cielocloud.org > Licenses > Setup (Quentin, 2026-12-18). Key id = first 16 hex of sha256(key).
		'ad7c779d16052891' => 'kv+yfLcH4J87JrApT/Ste+F0Pm9VWXchmKSSoe7lWWM=',
	);
	// For tests only: the test's pretend server signs with its own key.
	return (array) apply_filters( 'igp_license_public_keys', $keys );
}

/**
 * The license client, made once.
 *
 * @return IGP_License_Client
 */
function igp_license_client() {
	static $client = null;
	if ( null === $client ) {
		$client = new IGP_License_Client(
			array(
				'servers'     => array( IGP_LICENSE_SERVER ),
				'public_keys' => igp_license_public_keys(),
				'product'     => IGP_LICENSE_PRODUCT,
				'file'        => IGP_FILE,
				'name'        => 'Integrate GitHub Pages',
				'get_url'     => IGP_LICENSE_GET_URL,
				'option'      => 'igp_license',
				// Get license: a free license by email confirm link. Not sold, so no Buy a license.
				'free_button' => true,
				'buy_button'  => false,
			)
		);
	}
	return $client;
}
igp_license_client();

/**
 * Whether this site holds a valid license, from the last signed answer (no request).
 *
 * @return bool
 */
function igp_license_is_active() {
	return igp_license_client()->is_active();
}

/**
 * Whether this site's license includes something, such as "updates" (no request).
 * Nothing in the plugin is locked behind a license today.
 *
 * @param string $type updates, templates, addons or support.
 * @return bool
 */
function igp_license_includes( $type ) {
	return igp_license_client()->includes( $type );
}

/**
 * The License box on the settings page (administrators only).
 */
function igp_render_license_box() {
	if ( ! current_user_can( 'manage_options' ) ) {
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
		<?php igp_license_client()->render_box(); ?>
		<div style="max-width: 760px;">
			<p class="description"><?php esc_html_e( 'A license is optional: Integrate GitHub Pages works the same with or without one, updates included. A free license tells Cielo Cloud who uses the plugin, so you can hear about support news. One license works on one site at a time: moving to a new domain, deactivate here first, then activate on the new site.', 'integrate-github-pages' ); ?></p>
			<p class="description"><?php esc_html_e( '"Lifetime updates" means updates for as long as Cielo Cloud offers them. Cielo Cloud may stop support or updates for Integrate GitHub Pages at its sole discretion, after giving license holders at least one year\'s notice. The plugin keeps working on your site either way.', 'integrate-github-pages' ); ?></p>
			<p>
				<?php
				/* translators: %s: link to the GitHub issues page */
				echo wp_kses( sprintf( __( 'Found a problem or have an idea? <a href="%s" target="_blank" rel="noopener">Report it on GitHub</a>. Anyone can, with or without a license.', 'integrate-github-pages' ), esc_url( IGP_ISSUES_URL ) ), $links );
				?>
			</p>
		</div>
	</div>
	<?php
}

/**
 * "Add license" on the Plugins row while the site has no active license.
 *
 * @param array $links Action links.
 * @return array
 */
function igp_license_action_link( $links ) {
	if ( current_user_can( 'manage_options' ) && ! igp_license_is_active() ) {
		$links[] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=igp_source&page=igp-settings#igp-license' ) ) . '">' . esc_html__( 'Add license (optional)', 'integrate-github-pages' ) . '</a>';
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( IGP_FILE ), 'igp_license_action_link' );
