<?php
/**
 * The [ghpages] shortcode.
 *
 * [ghpages id="3"]                       Saved page 3, with its saved settings.
 * [ghpages slug="my-docs"]                  The same, by slug.
 * [ghpages id="3" mode="iframe"]         Force a display mode.
 * [ghpages id="3" height="900"]          Fixed iframe height in pixels.
 * [ghpages id="3" class="my-class"]      Extra class on the wrapper.
 * [ghpages id="3" menu="headings"]       Section menu: off, auto, menu or headings.
 * [ghpages_menu id="3"]                  Only the section menu, to place it elsewhere
 *                                        (use menu="off" on the embed itself).
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode.
 */
class IGP_Shortcode {

	const TAG = 'ghpages';

	/**
	 * Register the shortcode (and a longer alias).
	 */
	public static function register() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
		add_shortcode( 'integrate_github_pages', array( __CLASS__, 'render' ) );
		add_shortcode( 'ghpages_menu', array( __CLASS__, 'render_menu' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'     => '',
				'slug'   => '',
				'mode'   => '',
				'blend'  => '',
				'height' => '',
				'class'  => '',
				'menu'   => '',
				'site_menu' => '',
				'scheme'    => '',
				0        => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);

		$key = '' !== $atts['id'] ? $atts['id'] : ( '' !== $atts['slug'] ? $atts['slug'] : $atts[0] );
		if ( '' === (string) $key ) {
			return IGP_Embed::notice( __( 'The [ghpages] shortcode needs an id, for example [ghpages id="3"].', 'integrate-github-pages' ) );
		}

		return IGP_Embed::render(
			$key,
			array(
				'mode'   => $atts['mode'],
				'blend'  => $atts['blend'],
				'height' => $atts['height'],
				'class'  => $atts['class'],
				'menu'   => $atts['menu'],
				'site_menu' => $atts['site_menu'],
				'scheme'    => $atts['scheme'],
			)
		);
	}

	/**
	 * [ghpages_menu] callback.
	 *
	 * @param array|string $atts Attributes: id or slug, and optional mode (auto|menu|headings).
	 * @return string
	 */
	public static function render_menu( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'   => '',
				'slug' => '',
				'mode' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'ghpages_menu'
		);
		$key  = '' !== $atts['id'] ? $atts['id'] : $atts['slug'];
		return '' === (string) $key ? '' : IGP_Embed::render_menu( $key, $atts['mode'] );
	}

	/**
	 * The shortcode text for a saved page.
	 *
	 * @param int $id Saved page id.
	 * @return string
	 */
	public static function for_source( $id ) {
		return '[' . self::TAG . ' id="' . (int) $id . '"]';
	}
}
