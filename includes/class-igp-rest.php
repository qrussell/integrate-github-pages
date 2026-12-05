<?php
/**
 * REST API: rendered embeds (for the HTML snippet loader and builder previews)
 * and the list of saved pages (for builder pickers).
 *
 * GET /wp-json/igp/v1/embed/<id or slug>?mode=&menu=   Public: published saved pages only.
 * GET /wp-json/igp/v1/sources                          Editors only.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST routes.
 */
class IGP_Rest {

	const NS = 'igp/v1';

	/**
	 * Register routes.
	 */
	public static function register() {
		register_rest_route(
			self::NS,
			'/embed/(?P<key>[\w-]+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'embed' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'mode' => array(
						'type' => 'string',
						'enum' => array( '', 'auto', 'shadow', 'inline', 'iframe', 'mirror' ),
					),
					'site_menu' => array(
						'type' => 'string',
						'enum' => array( '', 'show', 'hide', 'section' ),
					),
					'scheme' => array(
						'type' => 'string',
						'enum' => array( '', 'site', 'auto', 'toggle', 'light', 'dark' ),
					),
					'blend' => array(
						'type' => 'string',
						'enum' => array( '', 'original', 'balanced', 'theme' ),
					),
					'menu' => array(
						'type' => 'string',
						'enum' => array( '', 'off', 'auto', 'menu', 'headings' ),
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/sources',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'sources' ),
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Rendered embed.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function embed( $request ) {
		$html = IGP_Embed::render(
			(string) $request['key'],
			array(
				'mode'  => (string) $request->get_param( 'mode' ),
				'blend' => (string) $request->get_param( 'blend' ),
				'menu'  => (string) $request->get_param( 'menu' ),
				'site_menu' => (string) $request->get_param( 'site_menu' ),
				'scheme'    => (string) $request->get_param( 'scheme' ),
			)
		);
		return rest_ensure_response( array( 'html' => $html ) );
	}

	/**
	 * Saved pages.
	 *
	 * @return WP_REST_Response
	 */
	public static function sources() {
		return rest_ensure_response( IGP_Sources::all() );
	}
}
