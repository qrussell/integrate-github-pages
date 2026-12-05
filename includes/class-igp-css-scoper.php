<?php
/**
 * Scopes a page's CSS to one wrapper element, so an inline embed keeps its own
 * look without its rules leaking into the WordPress theme.
 *
 * "html", "body" and ":root" selectors are mapped onto the wrapper itself, every
 * other selector is prefixed with it. @media, @supports, @container and @layer
 * blocks are scoped recursively; @font-face, @keyframes and similar blocks are
 * kept as they are. @import rules are collected so they can be loaded as <link>
 * tags, and @charset is dropped.
 *
 * Pure PHP, no WordPress calls, so it can be unit tested on its own.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSS scoper.
 */
class IGP_Css_Scoper {

	/**
	 * At-rules whose block holds normal rules that must be scoped too.
	 *
	 * @var string[]
	 */
	const NESTED_AT_RULES = array( 'media', 'supports', 'container', 'layer', 'document', '-moz-document' );

	/**
	 * URLs found in @import rules, in order.
	 *
	 * @var string[]
	 */
	public $imports = array();

	/**
	 * The wrapper selector, e.g. ".igp-embed-3".
	 *
	 * @var string
	 */
	private $scope;

	/**
	 * Constructor.
	 *
	 * @param string $scope Wrapper selector.
	 */
	public function __construct( $scope ) {
		$this->scope = $scope;
	}

	/**
	 * Scope a stylesheet.
	 *
	 * @param string $css CSS text.
	 * @return string
	 */
	public function scope( $css ) {
		$css = preg_replace( '#/\*.*?\*/#s', '', (string) $css );
		return $this->scope_block( $css );
	}

	/**
	 * Scope a list of rules (a stylesheet or the inside of an @media block).
	 *
	 * @param string $css CSS without comments.
	 * @return string
	 */
	private function scope_block( $css ) {
		$out = '';
		$len = strlen( $css );
		$pos = 0;

		while ( $pos < $len ) {
			$stop = $this->find_top_level( $css, $pos, array( '{', ';', '}' ) );
			if ( null === $stop ) {
				break;
			}

			$prelude = trim( substr( $css, $pos, $stop - $pos ) );
			$char    = $css[ $stop ];

			if ( '}' === $char ) {
				// Stray closing brace: skip it.
				$pos = $stop + 1;
				continue;
			}

			if ( ';' === $char ) {
				// Statement at-rule (@import, @charset, @layer a, b;) or junk.
				if ( 0 === stripos( $prelude, '@import' ) ) {
					$url = $this->import_url( $prelude );
					if ( null !== $url ) {
						$this->imports[] = $url;
					}
				} elseif ( '' !== $prelude && '@' === $prelude[0] && 0 !== stripos( $prelude, '@charset' ) ) {
					$out .= $prelude . ";\n";
				}
				$pos = $stop + 1;
				continue;
			}

			// Block: find its matching closing brace.
			$end  = $this->find_block_end( $css, $stop );
			$body = substr( $css, $stop + 1, $end - $stop - 1 );
			$pos  = $end + 1;

			if ( '' === $prelude ) {
				continue;
			}

			if ( '@' === $prelude[0] ) {
				$name = strtolower( preg_replace( '/^@([\w-]+).*$/s', '$1', $prelude ) );
				if ( in_array( $name, self::NESTED_AT_RULES, true ) ) {
					$out .= $prelude . " {\n" . $this->scope_block( $body ) . "}\n";
				} else {
					$out .= $prelude . ' {' . $body . "}\n";
				}
				continue;
			}

			$out .= $this->scope_selector_list( $prelude ) . ' {' . $body . "}\n";
		}

		return $out;
	}

	/**
	 * Prefix every selector in a comma-separated list.
	 *
	 * @param string $list Selector list.
	 * @return string
	 */
	public function scope_selector_list( $list ) {
		$scoped = array();
		foreach ( $this->split_top_level_commas( $list ) as $selector ) {
			$selector = trim( $selector );
			if ( '' !== $selector ) {
				$scoped[] = $this->scope_selector( $selector );
			}
		}
		return implode( ', ', $scoped );
	}

	/**
	 * Prefix one selector.
	 *
	 * @param string $selector Selector.
	 * @return string
	 */
	public function scope_selector( $selector ) {
		// Leading html / :root / body (in any combination) is the wrapper itself.
		// The lookahead makes sure "bodyx" or "html-foo" are not taken for them.
		$quals = '((?:\[[^\]]*\]|\.[\w-]+|#[\w-]+)*)(?=$|[\s>+~:,])';
		$rest  = $selector;
		$extra = '';
		$found = false;

		if ( preg_match( '/^(?:html|:root)' . $quals . '/i', $rest, $m ) ) {
			$rest  = substr( $rest, strlen( $m[0] ) );
			$extra = $m[1]; // Keeps "html.light" or "html[data-theme=dark]" tied to the wrapper's scheme.
			$found = true;
			if ( preg_match( '/^\s*>?\s*body' . $quals . '/i', $rest, $m2 ) ) {
				$rest   = substr( $rest, strlen( $m2[0] ) );
				$extra .= $m2[1];
			}
		} elseif ( preg_match( '/^body' . $quals . '/i', $rest, $m ) ) {
			$rest  = substr( $rest, strlen( $m[0] ) );
			$extra = $m[1];
			$found = true;
		}

		if ( $found ) {
			return $this->scope . $extra . $rest;
		}

		if ( '*' === $selector ) {
			return $this->scope . ' *';
		}
		return $this->scope . ' ' . $selector;
	}

	/**
	 * Find the next of $chars at nesting depth 0 (outside strings and parentheses).
	 *
	 * @param string   $css   CSS text.
	 * @param int      $from  Start offset.
	 * @param string[] $chars Characters to look for.
	 * @return int|null
	 */
	private function find_top_level( $css, $from, array $chars ) {
		$len   = strlen( $css );
		$paren = 0;
		for ( $i = $from; $i < $len; $i++ ) {
			$c = $css[ $i ];
			if ( '"' === $c || "'" === $c ) {
				$i = $this->skip_string( $css, $i );
				continue;
			}
			if ( '\\' === $c ) {
				++$i;
				continue;
			}
			if ( '(' === $c ) {
				++$paren;
			} elseif ( ')' === $c && $paren > 0 ) {
				--$paren;
			} elseif ( 0 === $paren && in_array( $c, $chars, true ) ) {
				return $i;
			}
		}
		return null;
	}

	/**
	 * Offset of the "}" matching the "{" at $open (or the end of the text).
	 *
	 * @param string $css  CSS text.
	 * @param int    $open Offset of "{".
	 * @return int
	 */
	private function find_block_end( $css, $open ) {
		$len   = strlen( $css );
		$depth = 0;
		for ( $i = $open; $i < $len; $i++ ) {
			$c = $css[ $i ];
			if ( '"' === $c || "'" === $c ) {
				$i = $this->skip_string( $css, $i );
				continue;
			}
			if ( '\\' === $c ) {
				++$i;
				continue;
			}
			if ( '{' === $c ) {
				++$depth;
			} elseif ( '}' === $c ) {
				--$depth;
				if ( 0 === $depth ) {
					return $i;
				}
			}
		}
		return $len;
	}

	/**
	 * Offset of the closing quote of the string starting at $start.
	 *
	 * @param string $css   CSS text.
	 * @param int    $start Offset of the opening quote.
	 * @return int
	 */
	private function skip_string( $css, $start ) {
		$quote = $css[ $start ];
		$len   = strlen( $css );
		for ( $i = $start + 1; $i < $len; $i++ ) {
			if ( '\\' === $css[ $i ] ) {
				++$i;
				continue;
			}
			if ( $quote === $css[ $i ] ) {
				return $i;
			}
		}
		return $len;
	}

	/**
	 * Split a selector list on commas that are not inside parentheses or brackets.
	 *
	 * @param string $list Selector list.
	 * @return string[]
	 */
	private function split_top_level_commas( $list ) {
		$parts = array();
		$depth = 0;
		$cur   = '';
		$len   = strlen( $list );
		for ( $i = 0; $i < $len; $i++ ) {
			$c = $list[ $i ];
			if ( '"' === $c || "'" === $c ) {
				$end  = $this->skip_string( $list, $i );
				$cur .= substr( $list, $i, $end - $i + 1 );
				$i    = $end;
				continue;
			}
			if ( '(' === $c || '[' === $c ) {
				++$depth;
			} elseif ( ( ')' === $c || ']' === $c ) && $depth > 0 ) {
				--$depth;
			} elseif ( ',' === $c && 0 === $depth ) {
				$parts[] = $cur;
				$cur     = '';
				continue;
			}
			$cur .= $c;
		}
		$parts[] = $cur;
		return $parts;
	}

	/**
	 * The URL of an @import rule, or null.
	 *
	 * @param string $rule The rule without its semicolon.
	 * @return string|null
	 */
	private function import_url( $rule ) {
		if ( preg_match( '/@import\s+(?:url\(\s*)?([\'"]?)([^\'")\s]+)\1/i', $rule, $m ) ) {
			return $m[2];
		}
		return null;
	}
}
