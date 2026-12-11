<?php
/**
 * Base class for the integration tests: a fake web, so no test reaches the
 * internet, and helpers to make saved pages.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Integration test case.
 */
abstract class IGP_TestCase extends WP_UnitTestCase {

	/**
	 * The fake web: URL => response (see serve()).
	 *
	 * @var array
	 */
	protected $web = array();

	/**
	 * Every URL requested during the test, in order.
	 *
	 * @var string[]
	 */
	protected $requests = array();

	/**
	 * Set up: every HTTP request goes to the fake web.
	 */
	public function set_up() {
		parent::set_up();
		$this->web      = array();
		$this->requests = array();
		add_filter( 'pre_http_request', array( $this, 'fake_http' ), 10, 3 );
		wp_set_current_user( 0 );
	}

	/**
	 * Tear down: remove mirrors written by the test.
	 */
	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'fake_http' ), 10 );
		$root = IGP_Mirror::root();
		if ( is_dir( $root['dir'] ) ) {
			foreach ( (array) glob( $root['dir'] . '/*', GLOB_ONLYDIR ) as $dir ) {
				IGP_Mirror::remove( $dir );
			}
		}
		parent::tear_down();
	}

	/**
	 * Put a response on the fake web.
	 *
	 * @param string $url  URL.
	 * @param string $body Body.
	 * @param array  $opts 'status' (200), 'type' (by extension), 'final' (URL after redirects), 'error' (WP_Error message).
	 */
	protected function serve( $url, $body, array $opts = array() ) {
		$this->web[ $url ] = array_merge(
			array(
				'status' => 200,
				'type'   => self::type_for( $url ),
				'final'  => $url,
				'error'  => '',
			),
			$opts,
			array( 'body' => $body )
		);
	}

	/**
	 * Content type for a URL's extension.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function type_for( $url ) {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		$map  = array(
			'css'  => 'text/css',
			'js'   => 'application/javascript',
			'png'  => 'image/png',
			'svg'  => 'image/svg+xml',
			'json' => 'application/json',
		);
		return isset( $map[ $ext ] ) ? $map[ $ext ] : 'text/html; charset=utf-8';
	}

	/**
	 * pre_http_request: answer from the fake web; anything else is a 404.
	 *
	 * @param false|array $pre  Short-circuit value.
	 * @param array       $args Request arguments.
	 * @param string      $url  URL.
	 * @return array|WP_Error
	 */
	public function fake_http( $pre, $args, $url ) {
		$this->requests[] = $url;
		$page             = isset( $this->web[ $url ] ) ? $this->web[ $url ] : null;
		if ( $page && '' !== $page['error'] ) {
			return new WP_Error( 'http_request_failed', $page['error'] );
		}
		if ( ! $page ) {
			$page = array(
				'status' => 404,
				'type'   => 'text/html',
				'final'  => $url,
				'body'   => 'Not found',
			);
		}

		$raw              = new WpOrg\Requests\Response();
		$raw->url         = $page['final'];
		$raw->status_code = $page['status'];
		$raw->body        = $page['body'];
		$raw->headers     = new WpOrg\Requests\Response\Headers( array( 'content-type' => array( $page['type'] ) ) );
		$raw->success     = $page['status'] >= 200 && $page['status'] < 300;

		return array(
			'headers'       => new WpOrg\Requests\Utility\CaseInsensitiveDictionary( array( 'content-type' => $page['type'] ) ),
			'body'          => $page['body'],
			'response'      => array(
				'code'    => $page['status'],
				'message' => get_status_header_desc( $page['status'] ),
			),
			'cookies'       => array(),
			'filename'      => null,
			'http_response' => new WP_HTTP_Requests_Response( $raw ),
		);
	}

	/**
	 * Make a published saved page.
	 *
	 * @param array  $settings Settings (merged over the defaults, then sanitized as the admin form does).
	 * @param string $status   Post status.
	 * @return int Post id.
	 */
	protected function saved_page( array $settings = array(), $status = 'publish' ) {
		$id = self::factory()->post->create(
			array(
				'post_type'   => IGP_Sources::POST_TYPE,
				'post_status' => $status,
				'post_title'  => isset( $settings['title'] ) ? $settings['title'] : 'Demo app',
			)
		);
		unset( $settings['title'] );
		$input = array_merge(
			array(
				'url'          => 'https://demo.example.com/app/',
				'mode'         => 'auto',
				'site_nav'     => 'hide',
				'section_menu' => 'off',
				'sticky_menu'  => '1',
				'auto_height'  => '1',
				'cache_hours'  => 12,
				'height'       => 800,
			),
			$settings
		);
		IGP_Sources::save( $id, IGP_Sources::sanitize( $input ) );
		return $id;
	}

	/**
	 * Log in as an administrator.
	 *
	 * @return int User id.
	 */
	protected function as_admin() {
		$id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $id );
		}
		wp_set_current_user( $id );
		return $id;
	}

	/**
	 * Log in with a role.
	 *
	 * @param string $role Role.
	 * @return int User id.
	 */
	protected function as_role( $role ) {
		$id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $id );
		return $id;
	}

	/**
	 * A simple static page, as GitHub Pages serves one.
	 *
	 * @param string $extra_head Extra markup in <head>.
	 * @param string $main       Content of <main>.
	 * @return string
	 */
	protected static function page( $extra_head = '', $main = '' ) {
		if ( '' === $main ) {
			$main = '<section id="intro"><h2>Intro</h2><p>Hello from the app.</p></section>'
				. '<section id="usage"><h2>Usage</h2><p>How to use it.</p></section>';
		}
		return '<!DOCTYPE html><html><head><title>Demo</title>'
			. '<link rel="stylesheet" href="style.css">' . $extra_head . '</head>'
			. '<body><header><nav><a href="#intro">Intro</a> <a href="#usage">Usage</a></nav></header>'
			. '<main>' . $main . '</main>'
			. '<footer>Footer text</footer></body></html>';
	}

	/**
	 * Serve the demo app (page and stylesheet).
	 *
	 * @param string $extra_head Extra markup in <head>.
	 */
	protected function serve_demo( $extra_head = '' ) {
		$this->serve( 'https://demo.example.com/app/', self::page( $extra_head ) );
		$this->serve( 'https://demo.example.com/app/style.css', 'body{font-family:Inter,sans-serif;color:#222} .card{padding:1rem}' );
	}
}
