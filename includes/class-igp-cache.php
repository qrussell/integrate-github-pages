<?php
/**
 * Cache of rendered inline embeds and fetched stylesheets, in transients.
 *
 * Clearing works by bumping a version number that is part of every cache key,
 * so old entries are never read again and expire on their own.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache.
 */
class IGP_Cache {

	/** Option holding the version for all saved pages. */
	const GLOBAL_VERSION = 'igp_cache_version';

	/** How long a failed load is remembered before it is tried again, in seconds. */
	const FAILURE_TTL = 300;

	/**
	 * Cache key for a saved page's rendered output.
	 *
	 * @param array $source Saved page settings.
	 * @return string
	 */
	public static function key( array $source ) {
		$version = (int) get_post_meta( $source['id'], '_igp_cache_version', true );
		$global  = (int) get_option( self::GLOBAL_VERSION, 0 );
		// Only the settings that change what is fetched and how it is read.
		$parts = array_intersect_key( $source, array_flip( array( 'id', 'url', 'selector', 'exclude', 'styles', 'scripts', 'hide_chrome', 'site_nav', 'sticky_header', 'section_menu', 'cache_hours' ) ) );
		return 'igp_r_' . md5( wp_json_encode( array( $parts, $version, $global, IGP_VERSION ) ) );
	}

	/**
	 * Cache key for a stylesheet URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function css_key( $url ) {
		return 'igp_c_' . md5( $url . '|' . (int) get_option( self::GLOBAL_VERSION, 0 ) );
	}

	/**
	 * Read a cached value.
	 *
	 * @param string $key Key.
	 * @return mixed|false
	 */
	public static function get( $key ) {
		return get_transient( $key );
	}

	/**
	 * Store a value.
	 *
	 * @param string $key     Key.
	 * @param mixed  $value   Value.
	 * @param int    $seconds Lifetime; 0 stores nothing.
	 */
	public static function set( $key, $value, $seconds ) {
		if ( $seconds > 0 ) {
			set_transient( $key, $value, $seconds );
		}
	}

	/**
	 * Clear one saved page's cache, or every saved page's cache when $post_id is 0.
	 *
	 * @param int $post_id Post id, or 0 for all.
	 */
	public static function clear( $post_id = 0 ) {
		if ( $post_id ) {
			update_post_meta( $post_id, '_igp_cache_version', (int) get_post_meta( $post_id, '_igp_cache_version', true ) + 1 );
			return;
		}
		update_option( self::GLOBAL_VERSION, (int) get_option( self::GLOBAL_VERSION, 0 ) + 1, false );
	}
}
