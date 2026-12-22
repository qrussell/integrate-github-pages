<?php
/**
 * The optional license (includes/license.php): the plugin works and updates
 * without one; the license server is asked as a keyless active-install check;
 * only signed answers count; a license sends its email and key.
 *
 * A pretend license server answers here, signed like the real one with the
 * test key pair the bootstrap adds through igp_license_public_keys.
 *
 * @package IntegrateGitHubPages
 */

/**
 * License.
 */
class LicenseTest extends IGP_TestCase {

	const API  = 'https://cielocloud.org/wp-json/cielo-licenses/v1/';
	const ZIP  = 'pretend zip bytes';
	const REPO = 'https://api.github.com/repos/qrussell/integrate-github-pages/releases?per_page=30';

	/**
	 * Bodies sent to the pretend license server, with '_action'.
	 *
	 * @var array
	 */
	private $sent = array();

	/**
	 * How the pretend server answers: 'anon' (nothing|version|download), 'bad_sig', 'tamper', 'down', 'digest'.
	 *
	 * @var array
	 */
	private $server = array();

	/**
	 * Licenses on the pretend server: key => email, site.
	 *
	 * @var array
	 */
	private $licenses = array();

	public function set_up() {
		parent::set_up();
		$this->sent     = array();
		$this->server   = array( 'anon' => 'download' );
		$this->licenses = array(
			'IGP-KEY-1' => array(
				'email' => 'owner@example.com',
				'site'  => '',
			),
		);
		// After the fake web (priority 10), which answers 404 for these addresses.
		add_filter( 'pre_http_request', array( $this, 'pretend' ), 15, 3 );
		delete_option( 'igp_license' );
		foreach ( array( 'cls_client_', 'cls_client_anon_' ) as $prefix ) {
			delete_transient( $prefix . md5( 'igp_license' ) );
		}
		delete_transient( 'cls_client_rel_' . md5( 'igp_license|github:qrussell/integrate-github-pages' ) );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'pretend' ), 15 );
		parent::tear_down();
	}

	/**
	 * Signs an answer like the real server (cls-sig-v1, Ed25519).
	 *
	 * @param string $action Call.
	 * @param string $domain Site.
	 * @param array  $out    Answer.
	 * @return array
	 */
	private function sign( $action, $domain, array $out ) {
		$seed = empty( $this->server['bad_sig'] ) ? str_repeat( 'k', SODIUM_CRYPTO_SIGN_SEEDBYTES ) : str_repeat( 'x', SODIUM_CRYPTO_SIGN_SEEDBYTES );
		$sk   = sodium_crypto_sign_secretkey( sodium_crypto_sign_seed_keypair( $seed ) );
		$ts   = time();
		$lines = array( 'cls-sig-v1', $action, $domain, 'integrate-github-pages' );
		foreach ( array( 'status', 'expires', 'updates_end', 'new_version', 'package', 'package_sha256', 'includes' ) as $field ) {
			$lines[] = isset( $out[ $field ] ) ? (string) $out[ $field ] : '';
		}
		$lines[]          = (string) $ts;
		$out['signature'] = array(
			'v'    => 1,
			'alg'  => 'ed25519',
			'kid'  => IGP_TEST_LICENSE_KID,
			'site' => $domain,
			'ts'   => $ts,
			'sig'  => base64_encode( sodium_crypto_sign_detached( implode( "\n", $lines ), $sk ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		);
		if ( ! empty( $this->server['tamper'] ) ) {
			$out['new_version'] = '100.0.0';
		}
		return $out;
	}

	/**
	 * A response array.
	 *
	 * @param mixed $body Body (encoded to JSON unless a string).
	 * @param int   $code Status.
	 * @return array
	 */
	private static function reply( $body, $code = 200 ) {
		return array(
			'headers'  => array(),
			'body'     => is_string( $body ) ? $body : wp_json_encode( $body ),
			'response' => array(
				'code'    => $code,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * pre_http_request: the pretend license server and GitHub.
	 *
	 * @param false|array $pre  Short-circuit value.
	 * @param array       $args Request arguments.
	 * @param string      $url  URL.
	 * @return mixed
	 */
	public function pretend( $pre, $args, $url ) {
		if ( self::REPO === $url ) {
			$digest = isset( $this->server['digest'] ) ? $this->server['digest'] : hash( 'sha256', self::ZIP );
			$asset  = function ( $tag ) use ( $digest ) {
				return array(
					array(
						'name'                 => 'integrate-github-pages.zip',
						'browser_download_url' => 'https://github.com/qrussell/integrate-github-pages/releases/download/' . $tag . '/integrate-github-pages.zip',
						'digest'               => 'sha256:' . $digest,
					),
				);
			};
			return self::reply(
				array(
					array( 'tag_name' => 'v100.0.0', 'draft' => true, 'prerelease' => false, 'assets' => $asset( 'v100.0.0' ) ),
					array( 'tag_name' => 'v99.1.0-beta.1', 'draft' => false, 'prerelease' => true, 'assets' => $asset( 'v99.1.0-beta.1' ) ),
					array( 'tag_name' => 'v99.0.0', 'draft' => false, 'prerelease' => false, 'assets' => $asset( 'v99.0.0' ) ),
				)
			);
		}
		if ( 0 === strpos( $url, 'https://github.com/qrussell/integrate-github-pages/releases/download/' ) ) {
			if ( ! empty( $args['filename'] ) ) {
				file_put_contents( $args['filename'], self::ZIP ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
			$out             = self::reply( '' );
			$out['filename'] = isset( $args['filename'] ) ? $args['filename'] : null;
			return $out;
		}
		if ( 0 !== strpos( $url, self::API ) ) {
			return $pre;
		}
		$action          = substr( $url, strlen( self::API ) );
		$body            = json_decode( (string) $args['body'], true );
		$body['_action'] = $action;
		$this->sent[]    = $body;
		if ( ! empty( $this->server['down'] ) ) {
			return new WP_Error( 'http_request_failed', 'down' );
		}
		$key    = (string) $body['license_key'];
		$domain = (string) $body['domain'];
		if ( '' === $key && 'update' === $action ) {
			$out = array( 'status' => 'no_license' );
			if ( 'nothing' !== $this->server['anon'] ) {
				$out['new_version'] = '99.0.0';
			}
			if ( 'download' === $this->server['anon'] ) {
				$out['package'] = 'github:qrussell/integrate-github-pages';
			}
			return self::reply( $this->sign( $action, $domain, $out ) );
		}
		$lic = isset( $this->licenses[ $key ] ) ? $this->licenses[ $key ] : null;
		if ( ! $lic ) {
			$out = array( 'status' => 'invalid' );
		} elseif ( $lic['email'] !== $body['email'] ) {
			$out = array( 'status' => 'email_mismatch' );
		} elseif ( 'activate' === $action ) {
			$this->licenses[ $key ]['site'] = $domain;
			$out = array( 'status' => 'valid', 'expires' => 'lifetime', 'plan' => 'free', 'includes' => 'updates' );
		} elseif ( 'deactivate' === $action ) {
			$this->licenses[ $key ]['site'] = '';
			$out = array( 'status' => 'deactivated' );
		} else {
			$here = $lic['site'] === $domain;
			$out  = array(
				'status'      => $here ? 'valid' : 'site_inactive',
				'expires'     => 'lifetime',
				'new_version' => '99.0.0',
			);
			if ( $here ) {
				$out += array( 'plan' => 'free', 'includes' => 'updates', 'package' => 'github:qrussell/integrate-github-pages' );
			}
		}
		return self::reply( $this->sign( $action, $domain, $out ) );
	}

	/**
	 * Runs WordPress's update check for this plugin and returns the transient.
	 *
	 * @return object
	 */
	private function update_check() {
		$transient          = new stdClass();
		$transient->checked = array( plugin_basename( IGP_FILE ) => IGP_VERSION );
		return apply_filters( 'pre_set_site_transient_update_plugins', $transient );
	}

	/**
	 * The calls sent to the license server, without the action.
	 *
	 * @return array
	 */
	private function calls( $action ) {
		return array_values(
			array_filter(
				$this->sent,
				function ( $b ) use ( $action ) {
					return $action === $b['_action'];
				}
			)
		);
	}

	public function test_without_a_license_the_update_check_is_a_keyless_active_install_check_and_updates_still_come() {
		$t     = $this->update_check();
		$file  = plugin_basename( IGP_FILE );
		$calls = $this->calls( 'update' );

		$this->assertCount( 1, $calls );
		$this->assertSame( '', $calls[0]['license_key'] );
		$this->assertSame( '', $calls[0]['email'] );
		$this->assertSame( 'example.org', $calls[0]['domain'] );
		$this->assertSame( 'integrate-github-pages', $calls[0]['plugin'] );
		$this->assertSame( IGP_VERSION, $calls[0]['version'] );
		$this->assertSame( array( '_action', 'domain', 'email', 'license_key', 'plugin', 'version' ), self::sorted_keys( $calls[0] ), 'Only the site, plugin and version (key and email empty).' );

		$this->assertArrayHasKey( $file, $t->response, 'Sites without a license are offered the update.' );
		$this->assertSame( '99.0.0', $t->response[ $file ]->new_version, 'Newest full release: not the beta, not the draft.' );
		$this->assertSame( 'https://github.com/qrussell/integrate-github-pages/releases/download/v99.0.0/integrate-github-pages.zip', $t->response[ $file ]->package );
		$this->assertFalse( get_option( 'igp_license' ), 'Nothing is saved without a license.' );
		$this->assertFalse( igp_license_is_active() );

		// At most every 12 hours.
		$this->update_check();
		$this->assertCount( 1, $this->calls( 'update' ) );
	}

	/**
	 * Keys of a sent body, sorted.
	 *
	 * @param array $body Body.
	 * @return array
	 */
	private static function sorted_keys( array $body ) {
		$keys = array_keys( $body );
		sort( $keys );
		return $keys;
	}

	public function test_a_store_that_offers_nothing_to_unlicensed_sites_is_followed() {
		$this->server['anon'] = 'version';
		$t                    = $this->update_check();
		$file                 = plugin_basename( IGP_FILE );
		$this->assertSame( '99.0.0', $t->response[ $file ]->new_version );
		$this->assertSame( '', $t->response[ $file ]->package, 'Version only: no download link.' );
	}

	/**
	 * @dataProvider bad_answers
	 */
	public function test_unsigned_wrongly_signed_tampered_or_missing_answers_offer_nothing( $switch ) {
		$this->server[ $switch ] = true;
		$t                       = $this->update_check();
		$this->assertFalse( isset( $t->response[ plugin_basename( IGP_FILE ) ] ) );
		$this->assertNotEmpty( $this->calls( 'update' ), 'The server was asked.' );
	}

	public function bad_answers() {
		return array(
			'bad signature' => array( 'bad_sig' ),
			'tampered'      => array( 'tamper' ),
			'server down'   => array( 'down' ),
		);
	}

	public function test_the_download_must_match_githubs_digest() {
		$this->server['digest'] = str_repeat( '0', 64 );
		$this->update_check();
		$file = igp_license_client()->download_package( false, 'x', null, array( 'plugin' => plugin_basename( IGP_FILE ) ) );
		$this->assertWPError( $file );
		$this->assertSame( 'license_package_mismatch', $file->get_error_code() );

		$this->server['digest'] = hash( 'sha256', self::ZIP );
		$file                   = igp_license_client()->download_package( false, 'x', null, array( 'plugin' => plugin_basename( IGP_FILE ) ) );
		$this->assertIsString( $file );
		$this->assertSame( self::ZIP, file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		wp_delete_file( $file );
	}

	public function test_an_activated_license_sends_email_key_and_domain_and_deactivate_frees_it() {
		$this->assertTrue( igp_license_client()->activate( 'owner@example.com', 'IGP-KEY-1' ) );
		$this->assertTrue( igp_license_is_active() );
		$this->assertTrue( igp_license_includes( 'updates' ) );
		$this->assertSame( 'example.org', $this->licenses['IGP-KEY-1']['site'] );

		$this->update_check();
		$calls = $this->calls( 'update' );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'IGP-KEY-1', $calls[0]['license_key'] );
		$this->assertSame( 'owner@example.com', $calls[0]['email'] );
		$this->assertSame( 'example.org', $calls[0]['domain'] );
		$this->assertSame( array( '_action', 'domain', 'email', 'license_key', 'plugin', 'version' ), self::sorted_keys( $calls[0] ), 'Only key, email, site, plugin and version are sent.' );

		$this->assertTrue( igp_license_client()->deactivate() );
		$this->assertSame( '', $this->licenses['IGP-KEY-1']['site'] );
		$this->assertFalse( get_option( 'igp_license' ) );
		$this->assertFalse( igp_license_is_active() );
	}

	public function test_a_wrong_email_is_refused() {
		$result = igp_license_client()->activate( 'someone@example.com', 'IGP-KEY-1' );
		$this->assertWPError( $result );
		$this->assertFalse( igp_license_is_active() );
	}

	public function test_the_plugin_works_the_same_without_a_license_or_a_reachable_server() {
		$this->server['down'] = true;
		$this->serve_demo();
		$id   = $this->saved_page();
		$html = igp_render( $id );
		$this->assertStringContainsString( 'igp-embed', $html );
		$this->assertEmpty( $this->calls( 'update' ), 'Showing a page never asks the license server.' );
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
		$links = igp_license_action_link( array() );
		$this->assertCount( 1, $links );
		$this->assertStringContainsString( 'page=igp-settings#igp-license', $links[0] );
	}

	public function test_view_details_works_without_the_old_updater() {
		$t    = apply_filters( 'site_transient_update_plugins', new stdClass() );
		$file = plugin_basename( IGP_FILE );
		$this->assertSame( IGP_VERSION, $t->no_update[ $file ]->new_version, 'Listed, so WordPress shows View details.' );
		$this->assertNotEmpty( $t->no_update[ $file ]->icons );

		$info = IGP_Update_Details::base( false, 'plugin_information', (object) array( 'slug' => 'integrate-github-pages' ) );
		$this->assertIsObject( $info );
		$this->assertSame( 'Integrate GitHub Pages', $info->name );
		$this->assertFalse( IGP_Update_Details::base( false, 'plugin_information', (object) array( 'slug' => 'other' ) ) );
	}
}
