<?php
/**
 * The optional license through the Cielo License SDK: registered from
 * cielo-license.json with the plugin's settings, never in the way of the plugin,
 * and the License box only for administrators.
 *
 * The SDK's behaviour against the store (signed answers, updates, activation,
 * local and copied sites, uninstall) is covered by the license server's
 * conformance test kit, which CI runs too (see tests/README.md).
 *
 * @package IntegrateGitHubPages
 */

/**
 * License.
 */
class LicenseTest extends IGP_TestCase {

	/**
	 * The client's settings, read the way the conformance kit reads them.
	 *
	 * @return array
	 */
	private function settings() {
		$client = igp_license_client();
		$prop   = new ReflectionProperty( $client, 'args' );
		if ( PHP_VERSION_ID < 80100 ) {
			$prop->setAccessible( true );
		}
		return $prop->getValue( $client );
	}

	/**
	 * Requests that went to a license server.
	 *
	 * @return string[]
	 */
	private function license_calls() {
		return array_values(
			array_filter(
				$this->requests,
				function ( $url ) {
					return false !== strpos( $url, 'cielo-licenses/v1/' );
				}
			)
		);
	}

	public function test_the_sdk_is_registered_from_cielo_license_json() {
		$json = json_decode( (string) file_get_contents( IGP_DIR . 'cielo-license.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertSame( 'integrate-github-pages', $json['slug'] );

		$this->assertInstanceOf( 'Cielo_License_Client', igp_license_client() );
		$args = $this->settings();
		$this->assertSame( 'integrate-github-pages', $args['product'] );
		$this->assertSame( 'igp_license', $args['option'], 'Same option as the earlier client, so a saved license carries over.' );
		$this->assertFalse( $args['license_page'], 'The License box is on our Settings page.' );
		$this->assertSame( $json['client']['servers'], array_values( $args['servers'] ) );
		$this->assertSame( $json['client']['public_keys'], $args['public_keys'] );
		$this->assertSame( array(), $json['client']['premium_features'], 'Nothing is gated.' );
	}

	public function test_without_a_license_nothing_is_locked_and_pages_never_ask_the_server() {
		$this->assertFalse( igp_license_is_active() );
		$this->assertTrue( igp_license_client()->features_unlocked() );
		$this->serve_demo();
		$id   = $this->saved_page();
		$html = igp_render( $id );
		$this->assertStringContainsString( 'igp-embed', $html );
		$this->assertSame( array(), $this->license_calls(), 'Showing a page never asks the license server.' );
	}

	public function test_license_box_and_plugins_link_are_for_administrators_only() {
		$this->as_role( 'editor' );
		ob_start();
		igp_render_license_box();
		$this->assertSame( '', ob_get_clean() );
		$this->assertSame( array(), igp_license_action_link( array() ) );

		$this->as_admin();
		ob_start();
		igp_render_license_box();
		$box = ob_get_clean();
		$this->assertStringContainsString( 'id="igp-license"', $box );
		$this->assertStringContainsString( 'optional', $box );
		$this->assertSame( array(), $this->license_calls(), 'Opening the License box asks no server.' );
		$links = igp_license_action_link( array() );
		$this->assertCount( 1, $links );
		$this->assertStringContainsString( 'page=igp-settings#igp-license', $links[0] );
	}

	public function test_no_license_page_or_second_license_link_from_the_sdk() {
		$this->as_admin();
		$links = apply_filters( 'plugin_action_links_' . plugin_basename( IGP_FILE ), array(), plugin_basename( IGP_FILE ), array(), 'all' );
		$this->assertCount( 1, $links, 'Only our "Add license (optional)" link.' );
	}

	public function test_view_details_has_the_readme_tabs_banner_and_icon() {
		$t    = apply_filters( 'site_transient_update_plugins', new stdClass() );
		$file = plugin_basename( IGP_FILE );
		$this->assertSame( IGP_VERSION, $t->no_update[ $file ]->new_version, 'Listed, so WordPress shows View details.' );
		$this->assertNotEmpty( $t->no_update[ $file ]->icons );

		$this->serve( 'https://raw.githubusercontent.com/qrussell/integrate-github-pages/v' . IGP_VERSION . '/readme.txt', (string) file_get_contents( IGP_DIR . 'readme.txt' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		// The SDK answers View details (its version and release notes); the test
		// checkout's folder isn't named like the plugin, so start from an answer like its.
		$this->assertSame( 10, has_filter( 'plugins_api', array( igp_license_client(), 'details' ) ) );
		$sdk  = (object) array(
			'name'     => 'Integrate GitHub Pages',
			'slug'     => 'integrate-github-pages',
			'version'  => IGP_VERSION,
			'sections' => array( 'changelog' => '<p>Notes</p>' ),
		);
		$info = apply_filters( 'plugins_api', $sdk, 'plugin_information', (object) array( 'slug' => 'integrate-github-pages' ) );
		$this->assertSame( 'Integrate GitHub Pages', $info->name );
		$this->assertArrayHasKey( 'description', $info->sections, 'Completed from the readme.' );
		$this->assertSame( '<p>Notes</p>', $info->sections['changelog'], 'The release notes from the store are kept.' );
		$this->assertNotEmpty( $info->banners );
		$this->assertTrue( $info->external );
	}

	public function test_uninstall_without_a_license_calls_no_server() {
		cielo_license_uninstall( 'integrate-github-pages' );
		$this->assertFalse( get_option( 'igp_license' ) );
		$this->assertSame( array(), $this->license_calls() );
	}
}
