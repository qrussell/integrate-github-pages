<?php
/**
 * Plugin-wide settings (defaults for new saved pages).
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings.
 */
class IGP_Settings {

	const OPTION = 'igp_settings';

	/**
	 * Settings with defaults applied.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return array_merge(
			array(
				'cache_hours'   => 12,
				'iframe_height' => 800,
				'menu_style'    => 'theme',
				'menu_accent'   => '',
				'menu_bg'       => '',
				'menu_align'    => 'left',
				'color_scheme'  => 'site',
				'default_blend' => 'balanced',
				'bridge_font'         => '',
				'bridge_heading_font' => '',
				'bridge_text'         => '',
				'bridge_heading'      => '',
				'bridge_link'         => '',
			),
			is_array( $saved ) ? $saved : array()
		);
	}

	/**
	 * Sanitize the settings form.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out = array(
			'cache_hours'   => max( 1, min( 720, (int) ( isset( $input['cache_hours'] ) ? $input['cache_hours'] : 12 ) ) ),
			'iframe_height' => max( 100, min( 10000, (int) ( isset( $input['iframe_height'] ) ? $input['iframe_height'] : 800 ) ) ),
			'menu_style'    => isset( $input['menu_style'] ) && in_array( $input['menu_style'], array_keys( self::menu_styles() ), true ) ? $input['menu_style'] : 'theme',
			'menu_accent'   => isset( $input['menu_accent'] ) ? (string) sanitize_hex_color( $input['menu_accent'] ) : '',
			'menu_bg'       => isset( $input['menu_bg'] ) ? (string) sanitize_hex_color( $input['menu_bg'] ) : '',
			'color_scheme'  => isset( $input['color_scheme'] ) && array_key_exists( $input['color_scheme'], self::color_schemes() ) ? $input['color_scheme'] : 'site',
			'menu_align'    => isset( $input['menu_align'] ) && array_key_exists( $input['menu_align'], self::menu_aligns() ) ? $input['menu_align'] : 'left',
			'default_blend' => isset( $input['default_blend'] ) && in_array( $input['default_blend'], IGP_Theme_Bridge::LEVELS, true ) ? $input['default_blend'] : 'balanced',
		);
		foreach ( self::bridge_fields() as $key => $var ) {
			$value = isset( $input[ 'bridge_' . $key ] ) ? trim( (string) $input[ 'bridge_' . $key ] ) : '';
			if ( in_array( $key, array( 'font', 'heading_font' ), true ) ) {
				// A font-family list: names, quotes, commas, spaces and hyphens only.
				$value = trim( preg_replace( '/[^\w\s,\'"-]/u', '', $value ) );
			} else {
				$value = (string) sanitize_hex_color( $value );
			}
			$out[ 'bridge_' . $key ] = $value;
		}
		return $out;
	}

	/**
	 * Theme values the embeds take on, as Settings keys (after "bridge_") and the
	 * CSS variables they set. Left empty, igp-frame.js reads them from the theme.
	 *
	 * @return array Key => CSS variable.
	 */
	public static function bridge_fields() {
		return array(
			'font'         => '--igp-font',
			'heading_font' => '--igp-heading-font',
			'text'         => '--igp-text',
			'heading'      => '--igp-heading',
			'link'         => '--igp-link',
		);
	}

	/**
	 * Blend levels.
	 *
	 * @return array Level => label.
	 */
	public static function blend_levels() {
		return array(
			'original' => __( 'Original: the site looks exactly as on GitHub Pages', 'integrate-github-pages' ),
			'balanced' => __( 'Balanced: the site\'s layout and colours, with your theme\'s fonts', 'integrate-github-pages' ),
			'theme'    => __( 'Theme: your theme\'s fonts, text, heading and link colours, and background', 'integrate-github-pages' ),
		);
	}

	/**
	 * Section menu styles.
	 *
	 * @return array Style key => label.
	 */
	public static function menu_styles() {
		return array(
			'theme' => __( 'Theme: plain links, styled by your WordPress theme', 'integrate-github-pages' ),
			'pills' => __( 'Pills: rounded buttons', 'integrate-github-pages' ),
			'tabs'  => __( 'Tabs: links with an underline on the current section', 'integrate-github-pages' ),
			'underline' => __( 'Underline: plain links, a thin accent line under the current one', 'integrate-github-pages' ),
			'outline'   => __( 'Outline: outlined buttons', 'integrate-github-pages' ),
			'segmented' => __( 'Segmented: joined buttons, like a switch', 'integrate-github-pages' ),
			'bar'       => __( 'Bar: a solid bar in the accent colour with light links', 'integrate-github-pages' ),
		);
	}

	/**
	 * Light and dark mode choices.
	 *
	 * @return array Key => label.
	 */
	public static function color_schemes() {
		return array(
			'site'   => __( 'As the site designs it (no switching)', 'integrate-github-pages' ),
			'auto'   => __( 'Follow the visitor\'s device (light or dark)', 'integrate-github-pages' ),
			'toggle' => __( 'Follow the visitor\'s device, with a light/dark button on the page', 'integrate-github-pages' ),
			'light'  => __( 'Always light', 'integrate-github-pages' ),
			'dark'   => __( 'Always dark', 'integrate-github-pages' ),
		);
	}

	/**
	 * Section menu alignments.
	 *
	 * @return array Alignment => label.
	 */
	public static function menu_aligns() {
		return array(
			'left'   => __( 'Left', 'integrate-github-pages' ),
			'center' => __( 'Center', 'integrate-github-pages' ),
			'right'  => __( 'Right', 'integrate-github-pages' ),
		);
	}
}
