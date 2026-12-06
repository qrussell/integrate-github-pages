<?php
/**
 * The pure parts of the mirror (no WordPress or file calls, so they can be unit
 * tested): which local file a URL is saved as, which URLs a page or stylesheet
 * refers to, and rewriting those references to the local copies.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mirror paths and rewriting.
 */
class IGP_Mirror_Rewriter {

	/**
	 * File types a mirror may hold, by extension. Anything else (PHP and other
	 * server-side scripts, .htaccess and the like) is never written.
	 */
	const EXTENSIONS = array(
		'html', 'htm', 'css', 'js', 'mjs', 'json', 'map', 'txt', 'xml', 'webmanifest', 'wasm', 'pdf',
		'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'bmp',
		'woff', 'woff2', 'ttf', 'otf', 'eot',
		'mp4', 'webm', 'ogg', 'ogv', 'mp3', 'wav', 'm4a', 'vtt',
	);

	/** Attributes holding one URL. */
	const URL_ATTRS = array( 'href', 'src', 'poster', 'data-src', 'data-href', 'background' );

	/** Attributes holding a srcset. */
	const SRCSET_ATTRS = array( 'srcset', 'data-srcset', 'imagesrcset' );

	/** Elements whose href or src is another page (crawled when in scope), not an asset. */
	const PAGE_TAGS = array( 'a', 'area', 'iframe', 'frame' );

	/**
	 * Origin of a URL ("https://host:port"), lowercase; '' if not http(s).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function origin( $url ) {
		$p = parse_url( (string) $url );
		if ( ! $p || empty( $p['host'] ) || empty( $p['scheme'] ) || ! in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true ) ) {
			return '';
		}
		return strtolower( $p['scheme'] . '://' . $p['host'] ) . ( isset( $p['port'] ) ? ':' . (int) $p['port'] : '' );
	}

	/**
	 * A URL without its fragment and query, for use as a key.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function key( $url ) {
		$url = preg_replace( '/#.*$/s', '', (string) $url );
		return preg_replace( '/\?.*$/s', '', $url );
	}

	/**
	 * The local path (relative to the mirror's root) a URL is saved as, or null
	 * when it must not be saved.
	 *
	 * @param string $url  Absolute URL.
	 * @param string $type Content type of the response ('' if unknown).
	 * @return string|null
	 */
	public static function local_path( $url, $type = '' ) {
		$path = parse_url( self::key( $url ), PHP_URL_PATH );
		$path = null === $path || '' === $path ? '/' : rawurldecode( (string) $path );
		if ( '/' === substr( $path, -1 ) ) {
			$path .= 'index.html';
		}

		$segments = array();
		foreach ( explode( '/', $path ) as $segment ) {
			if ( '' === $segment ) {
				continue;
			}
			// Safe characters only; no hidden files, no "." or "..".
			$segment = preg_replace( '/[^A-Za-z0-9._~@+-]/', '_', $segment );
			$segment = substr( $segment, 0, 100 );
			if ( '' === $segment || '.' === $segment[0] ) {
				return null;
			}
			$segments[] = $segment;
		}
		if ( ! $segments || count( $segments ) > 12 ) {
			return null;
		}

		$type = strtolower( (string) $type );
		$last = count( $segments ) - 1;
		$ext  = strtolower( (string) pathinfo( $segments[ $last ], PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, self::EXTENSIONS, true ) ) {
			// Pretty URLs ("/about") and files served by type.
			if ( false !== strpos( $type, 'html' ) ) {
				$segments[ $last ] .= '.html';
			} elseif ( false !== strpos( $type, 'css' ) ) {
				$segments[ $last ] .= '.css';
			} elseif ( false !== strpos( $type, 'javascript' ) ) {
				$segments[ $last ] .= '.js';
			} elseif ( false !== strpos( $type, 'json' ) ) {
				$segments[ $last ] .= '.json';
			} else {
				return null;
			}
		}
		return implode( '/', $segments );
	}

	/**
	 * Whether a local path is an HTML page.
	 *
	 * @param string $path Local path.
	 * @return bool
	 */
	public static function is_html( $path ) {
		return (bool) preg_match( '/\.html?$/i', $path );
	}

	/**
	 * Whether a URL looks like a page (not a file such as a PDF or image).
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function looks_like_page( $url ) {
		$path = (string) parse_url( self::key( $url ), PHP_URL_PATH );
		if ( '' === $path || '/' === substr( $path, -1 ) ) {
			return true;
		}
		$ext = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
		return '' === $ext || in_array( $ext, array( 'html', 'htm' ), true );
	}

	/**
	 * Path from one local file to another, relative to the first file's folder.
	 *
	 * @param string $from Local path of the referring file.
	 * @param string $to   Local path of the target.
	 * @return string
	 */
	public static function relative( $from, $to ) {
		$from_dir = explode( '/', $from );
		array_pop( $from_dir );
		$to_parts = explode( '/', $to );
		$i        = 0;
		while ( $i < count( $from_dir ) && $i < count( $to_parts ) - 1 && $from_dir[ $i ] === $to_parts[ $i ] ) {
			++$i;
		}
		$up = count( $from_dir ) - $i;
		return str_repeat( '../', $up ) . implode( '/', array_slice( $to_parts, $i ) );
	}

	/**
	 * Walk the URL references of an HTML page. The callback gets the absolute URL
	 * and whether it is a page link, and returns the replacement text for the
	 * reference (or null to keep it). Script bodies and comments are left alone.
	 *
	 * @param string   $html     HTML.
	 * @param string   $page_url The page's URL.
	 * @param callable $callback function ( string $abs, bool $is_page, string $raw ): ?string.
	 * @return string The HTML with replacements.
	 */
	public static function walk_html( $html, $page_url, $callback ) {
		$base = $page_url;
		if ( preg_match( '/<base\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1/i', $html, $m ) ) {
			$base = IGP_Url::resolve( html_entity_decode( $m[2], ENT_QUOTES ), $page_url );
		}

		$parts = preg_split( '#(<!--.*?-->|<script\b[^>]*>.*?</script\s*>|<style\b[^>]*>.*?</style\s*>)#is', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		$out   = '';
		foreach ( $parts as $i => $part ) {
			if ( 0 === $i % 2 ) {
				$out .= self::walk_tags( $part, $base, $callback );
			} elseif ( 0 === strpos( $part, '<!--' ) ) {
				$out .= $part;
			} elseif ( preg_match( '#^(<script\b[^>]*>)(.*)$#is', $part, $m ) ) {
				$out .= self::walk_tags( $m[1], $base, $callback ) . $m[2];
			} elseif ( preg_match( '#^(<style\b[^>]*>)(.*?)(</style\s*>)$#is', $part, $m ) ) {
				$out .= $m[1] . self::walk_css( $m[2], $base, $callback ) . $m[3];
			} else {
				$out .= $part;
			}
		}
		return $out;
	}

	/**
	 * Walk the URL attributes of the tags in a piece of markup.
	 *
	 * @param string   $markup   Markup without script bodies or comments.
	 * @param string   $base     Base URL.
	 * @param callable $callback See walk_html().
	 * @return string
	 */
	private static function walk_tags( $markup, $base, $callback ) {
		return preg_replace_callback(
			'#<([a-zA-Z][\w:-]*)((?:\s+[^\s"\'>/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)(\s*/?)>#',
			function ( $tag ) use ( $base, $callback ) {
				$name    = strtolower( $tag[1] );
				$is_page = in_array( $name, self::PAGE_TAGS, true );
				$attrs   = preg_replace_callback(
					'#(\s+)([^\s"\'>/=]+)(\s*=\s*)("([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))#',
					function ( $a ) use ( $base, $callback, $is_page ) {
						$attr  = strtolower( $a[2] );
						$value = isset( $a[7] ) && '' !== $a[7] ? $a[7] : ( isset( $a[6] ) && '' !== $a[6] ? $a[6] : $a[5] );
						$raw   = html_entity_decode( $value, ENT_QUOTES );
						$new   = null;

						if ( in_array( $attr, self::URL_ATTRS, true ) ) {
							// <a href> and <iframe src> are pages; everything else (<link>, <img>, <script>) is an asset.
							$new = self::replace_one( $raw, $base, $is_page, $callback );
						} elseif ( in_array( $attr, self::SRCSET_ATTRS, true ) ) {
							$new = self::replace_srcset( $raw, $base, $callback );
						} elseif ( 'style' === $attr ) {
							$css = self::walk_css( $raw, $base, $callback );
							$new = $css !== $raw ? $css : null;
						}

						if ( null === $new ) {
							return $a[0];
						}
						return $a[1] . $a[2] . $a[3] . '"' . htmlspecialchars( $new, ENT_QUOTES ) . '"';
					},
					$tag[2]
				);
				return '<' . $tag[1] . $attrs . $tag[3] . '>';
			},
			(string) $markup
		);
	}

	/**
	 * Walk the url() and @import references of CSS.
	 *
	 * @param string   $css      CSS.
	 * @param string   $base     The stylesheet's URL.
	 * @param callable $callback See walk_html().
	 * @return string
	 */
	public static function walk_css( $css, $base, $callback ) {
		$css = preg_replace_callback(
			'/url\(\s*([\'"]?)(.*?)\1\s*\)/i',
			function ( $m ) use ( $base, $callback ) {
				$new = self::replace_one( $m[2], $base, false, $callback );
				return null === $new ? $m[0] : 'url("' . str_replace( '"', '%22', $new ) . '")';
			},
			(string) $css
		);
		return preg_replace_callback(
			'/@import\s+([\'"])(.*?)\1/i',
			function ( $m ) use ( $base, $callback ) {
				$new = self::replace_one( $m[2], $base, false, $callback );
				return null === $new ? $m[0] : '@import "' . str_replace( '"', '%22', $new ) . '"';
			},
			$css
		);
	}

	/**
	 * One reference.
	 *
	 * @param string   $raw      Reference as written.
	 * @param string   $base     Base URL.
	 * @param bool     $is_page  Whether it links to a page.
	 * @param callable $callback See walk_html().
	 * @return string|null
	 */
	private static function replace_one( $raw, $base, $is_page, $callback ) {
		$raw = trim( $raw );
		if ( '' === $raw || '#' === $raw[0] || preg_match( '/^(data|blob|mailto|tel|javascript|about):/i', $raw ) ) {
			return null;
		}
		$abs = IGP_Url::resolve( $raw, $base );
		if ( ! IGP_Url::is_http( $abs ) ) {
			return null;
		}
		return call_user_func( $callback, $abs, (bool) $is_page, $raw );
	}

	/**
	 * A srcset.
	 *
	 * @param string   $srcset   Value.
	 * @param string   $base     Base URL.
	 * @param callable $callback See walk_html().
	 * @return string|null
	 */
	private static function replace_srcset( $srcset, $base, $callback ) {
		$changed = false;
		$parts   = array();
		foreach ( explode( ',', $srcset ) as $candidate ) {
			$candidate = trim( $candidate );
			if ( '' === $candidate ) {
				continue;
			}
			$bits = preg_split( '/\s+/', $candidate, 2 );
			$new  = self::replace_one( $bits[0], $base, false, $callback );
			if ( null !== $new ) {
				$bits[0] = $new;
				$changed = true;
			}
			$parts[] = implode( ' ', $bits );
		}
		return $changed ? implode( ', ', $parts ) : null;
	}

	/**
	 * Inline script for the head of copied pages: sets light or dark mode before
	 * the page shows (igp-child.js then keeps it in step with the WordPress page).
	 */
	const SCHEME_SCRIPT = '(function(){try{var m=/[?&]igp_scheme=(auto|toggle|light|dark)(&|$)/.exec(location.search),s=sessionStorage,v=m?m[1]:s.getItem("igp_scheme")||"";if(m){s.setItem("igp_scheme",v);}if(!v||window.parent===window){return;}var c=v;if(v==="auto"||v==="toggle"){var t=v==="toggle"?localStorage.getItem("igp-scheme"):"";c=t==="light"||t==="dark"?t:(matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light");}var r=document.documentElement;r.classList.add(c);r.classList.remove(c==="dark"?"light":"dark");r.setAttribute("data-theme",c);r.setAttribute("data-color-scheme",c);r.style.colorScheme=c;}catch(e){}})();';

	/**
	 * Add an inline script at the start of a page's <head>, once.
	 *
	 * @param string $html HTML.
	 * @param string $js   Script.
	 * @return string
	 */
	public static function add_head_script( $html, $js ) {
		// Only a script tag of ours counts: the page's text may mention the name.
		if ( preg_match( '/<script\b[^>]*\bdata-igp-head\b/i', $html ) ) {
			return $html;
		}
		$tag = '<script data-igp-head>' . str_ireplace( '</script', '<\/script', $js ) . '</script>';
		if ( preg_match( '/<head\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			$at = $m[0][1] + strlen( $m[0][0] );
			return substr( $html, 0, $at ) . $tag . substr( $html, $at );
		}
		return $tag . $html;
	}

	/**
	 * Add a script tag before </body> (or at the end) of a page, once.
	 *
	 * @param string $html HTML.
	 * @param string $src  Script URL.
	 * @return string
	 */
	public static function add_script( $html, $src ) {
		// Only a script tag that loads igp-child.js counts: the page's text may
		// mention the file (the plugin's own showcase site does).
		if ( preg_match( '/<script\b[^>]*\bsrc=["\'][^"\']*igp-child\.js/i', $html ) ) {
			return $html;
		}
		$tag = '<script src="' . htmlspecialchars( $src, ENT_QUOTES ) . '" data-igp-child defer></script>';
		$pos = strripos( $html, '</body>' );
		return false === $pos ? $html . $tag : substr( $html, 0, $pos ) . $tag . substr( $html, $pos );
	}
}
