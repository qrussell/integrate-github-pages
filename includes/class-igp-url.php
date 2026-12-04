<?php
/**
 * URL helpers: turn the relative links, images and stylesheet references of a
 * fetched page into absolute URLs, so they still work on the WordPress page.
 *
 * Pure PHP, no WordPress calls, so it can be unit tested on its own.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves relative references against a base URL (RFC 3986, section 5.2).
 */
class IGP_Url {

	/**
	 * Resolve $ref against $base.
	 *
	 * Fragments ("#top") are kept as they are, so in-page anchors keep working.
	 * Unsafe schemes such as javascript: become "#".
	 *
	 * @param string $ref  The reference found in the page.
	 * @param string $base The absolute URL of the page or stylesheet.
	 * @return string
	 */
	public static function resolve( $ref, $base ) {
		$ref = trim( (string) $ref );

		if ( '' === $ref || '#' === $ref[0] ) {
			return $ref;
		}

		// Already absolute with a scheme.
		if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $ref, $m ) ) {
			$scheme = strtolower( $m[1] );
			if ( in_array( $scheme, array( 'javascript', 'vbscript' ), true ) ) {
				return '#';
			}
			return $ref;
		}

		$b = parse_url( $base );
		if ( ! $b || empty( $b['scheme'] ) || empty( $b['host'] ) ) {
			return $ref;
		}

		$authority = $b['host'] . ( isset( $b['port'] ) ? ':' . $b['port'] : '' );

		// Protocol-relative.
		if ( 0 === strpos( $ref, '//' ) ) {
			return $b['scheme'] . ':' . $ref;
		}

		$base_path = isset( $b['path'] ) ? $b['path'] : '/';

		if ( '?' === $ref[0] ) {
			return $b['scheme'] . '://' . $authority . $base_path . $ref;
		}

		if ( '/' === $ref[0] ) {
			$path = $ref;
		} else {
			$dir  = substr( $base_path, 0, strrpos( $base_path, '/' ) + 1 );
			$path = ( '' === $dir ? '/' : $dir ) . $ref;
		}

		// Split off query and fragment before removing dot segments.
		$suffix = '';
		$cut    = strcspn( $path, '?#' );
		if ( $cut < strlen( $path ) ) {
			$suffix = substr( $path, $cut );
			$path   = substr( $path, 0, $cut );
		}

		return $b['scheme'] . '://' . $authority . self::remove_dot_segments( $path ) . $suffix;
	}

	/**
	 * Remove "." and ".." segments from a path.
	 *
	 * @param string $path Absolute path.
	 * @return string
	 */
	public static function remove_dot_segments( $path ) {
		$out      = array();
		$segments = explode( '/', $path );
		$last     = count( $segments ) - 1;

		foreach ( $segments as $i => $seg ) {
			if ( '.' === $seg ) {
				if ( $i === $last ) {
					$out[] = '';
				}
				continue;
			}
			if ( '..' === $seg ) {
				if ( count( $out ) > 1 ) {
					array_pop( $out );
				}
				if ( $i === $last ) {
					$out[] = '';
				}
				continue;
			}
			$out[] = $seg;
		}

		$result = implode( '/', $out );
		return '' === $result || '/' !== $result[0] ? '/' . $result : $result;
	}

	/**
	 * Resolve every candidate of a srcset attribute.
	 *
	 * @param string $srcset Attribute value.
	 * @param string $base   Base URL.
	 * @return string
	 */
	public static function resolve_srcset( $srcset, $base ) {
		$parts = array();
		foreach ( explode( ',', (string) $srcset ) as $candidate ) {
			$candidate = trim( $candidate );
			if ( '' === $candidate ) {
				continue;
			}
			$bits    = preg_split( '/\s+/', $candidate, 2 );
			$bits[0] = self::resolve( $bits[0], $base );
			$parts[] = implode( ' ', $bits );
		}
		return implode( ', ', $parts );
	}

	/**
	 * Resolve url(...) references inside CSS text.
	 *
	 * @param string $css  CSS text.
	 * @param string $base URL of the stylesheet (or page, for inline CSS).
	 * @return string
	 */
	public static function resolve_css_urls( $css, $base ) {
		return preg_replace_callback(
			'/url\(\s*([\'"]?)(.*?)\1\s*\)/i',
			function ( $m ) use ( $base ) {
				$url = trim( $m[2] );
				if ( '' === $url || 0 === stripos( $url, 'data:' ) || '#' === $url[0] ) {
					return $m[0];
				}
				return 'url("' . str_replace( '"', '%22', self::resolve( $url, $base ) ) . '")';
			},
			(string) $css
		);
	}

	/**
	 * If $url points into the document at $page_url ("…/index.html#features",
	 * "/#features"), return just its fragment ("#features"); otherwise null.
	 *
	 * @param string $url      Absolute URL.
	 * @param string $page_url URL of the page.
	 * @return string|null
	 */
	public static function same_document_fragment( $url, $page_url ) {
		$hash = strpos( (string) $url, '#' );
		if ( false === $hash ) {
			return null;
		}
		$fragment = substr( $url, $hash );
		if ( strlen( $fragment ) < 2 ) {
			return null;
		}
		return self::normalize_document( substr( $url, 0, $hash ) ) === self::normalize_document( $page_url ) ? $fragment : null;
	}

	/**
	 * A page URL without fragment, "index.html" or trailing slash, for comparing.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function normalize_document( $url ) {
		$url = preg_replace( '/#.*$/', '', (string) $url );
		$url = preg_replace( '#/index\.html?$#i', '/', $url );
		return strtolower( rtrim( $url, '/' ) );
	}

	/**
	 * Whether a URL is an http(s) URL with a host.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_http( $url ) {
		$p = parse_url( (string) $url );
		return $p && ! empty( $p['host'] ) && isset( $p['scheme'] ) && in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true );
	}
}
