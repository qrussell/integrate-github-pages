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
		return array(
			'cache_hours'   => max( 0, min( 720, (int) ( isset( $input['cache_hours'] ) ? $input['cache_hours'] : 12 ) ) ),
			'iframe_height' => max( 100, min( 10000, (int) ( isset( $input['iframe_height'] ) ? $input['iframe_height'] : 800 ) ) ),
			'menu_style'    => isset( $input['menu_style'] ) && in_array( $input['menu_style'], array_keys( self::menu_styles() ), true ) ? $input['menu_style'] : 'theme',
			'menu_accent'   => isset( $input['menu_accent'] ) ? (string) sanitize_hex_color( $input['menu_accent'] ) : '',
			'menu_bg'       => isset( $input['menu_bg'] ) ? (string) sanitize_hex_color( $input['menu_bg'] ) : '',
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
		);
	}
}
