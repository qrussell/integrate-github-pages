<?php
/**
 * The HTML snippet: for builders and places that can't run shortcodes.
 *
 *     <div data-ghpages="3"></div>
 *     <div data-ghpages="my-docs" data-mode="iframe" data-menu="headings"></div>
 *
 * In post content the snippet is replaced on the server. Anywhere else (a
 * builder's HTML element, a widget, a theme option) assets/js/igp-loader.js
 * loads it in the browser from the REST API.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML snippet.
 */
class IGP_Snippet {

	/**
	 * Hook up.
	 */
	public static function init() {
		// After shortcodes (11), so a snippet inside a shortcode's output is handled too.
		add_filter( 'the_content', array( __CLASS__, 'replace' ), 12 );
		add_filter( 'widget_text', array( __CLASS__, 'replace' ), 12 );
		add_filter( 'widget_block_content', array( __CLASS__, 'replace' ), 12 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_loader' ), 20 );
	}

	/**
	 * Replace snippets in HTML with rendered embeds.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function replace( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'data-ghpages' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#<div\b([^>]*\bdata-ghpages\s*=\s*(["\'])([\w-]+)\2[^>]*)>\s*</div>#i',
			function ( $m ) {
				$attrs = $m[1];
				return IGP_Embed::render(
					$m[3],
					array(
						'mode'  => self::attr( $attrs, 'data-mode' ),
						'blend' => self::attr( $attrs, 'data-blend' ),
						'site_menu' => self::attr( $attrs, 'data-site-menu' ),
						'scheme'    => self::attr( $attrs, 'data-scheme' ),
						'menu'  => self::attr( $attrs, 'data-menu' ),
						'class' => self::attr( $attrs, 'class' ),
					)
				);
			},
			$html
		);
	}

	/**
	 * Value of an attribute in an attribute string.
	 *
	 * @param string $attrs Attributes.
	 * @param string $name  Attribute name.
	 * @return string
	 */
	private static function attr( $attrs, $name ) {
		if ( preg_match( '#\b' . preg_quote( $name, '#' ) . '\s*=\s*(["\'])([^"\']*)\1#i', $attrs, $m ) ) {
			return $m[2];
		}
		return '';
	}

	/**
	 * The browser loader, for snippets that didn't pass through post content.
	 */
	public static function enqueue_loader() {
		IGP_Embed::register_assets();
		wp_enqueue_script( 'igp-loader', IGP_URL . 'assets/js/igp-loader.js', array( 'igp-frame' ), IGP_VERSION, true );
		wp_add_inline_script( 'igp-loader', 'window.igpLoader = ' . wp_json_encode( array( 'root' => esc_url_raw( rest_url( IGP_Rest::NS . '/embed/' ) ) ) ) . ';', 'before' );
	}

	/**
	 * The snippet for a saved page.
	 *
	 * @param int $id Saved page id.
	 * @return string
	 */
	public static function for_source( $id ) {
		return '<div data-ghpages="' . (int) $id . '"></div>';
	}
}
