<?php
/**
 * Theme bridge: lets an embedded page take on the WordPress theme's look to a
 * chosen degree ("blend level"), through CSS variables set on the embed:
 *
 *   --igp-font          The theme's body font.
 *   --igp-heading-font  The theme's heading font.
 *   --igp-text          The theme's text colour.
 *   --igp-heading       The theme's heading colour.
 *   --igp-link          The theme's link colour.
 *   --igp-accent        The theme's accent colour.
 *
 * assets/js/igp-frame.js reads them from the live page (Settings can override
 * them). GitHub Pages sites can also use them directly, for example
 * `color: var(--igp-accent, #e52521)`.
 *
 * Blend levels:
 *   original  The site's own look, untouched.
 *   balanced  The site's main body and heading fonts become the theme's.
 *             Other fonts it uses (monospace, display fonts) stay.
 *   theme     Balanced, plus the theme's text, heading and link colours and
 *             no page background of its own.
 *
 * Pure PHP, no WordPress calls, so it can be unit tested on its own.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme bridge.
 */
class IGP_Theme_Bridge {

	const LEVELS = array( 'original', 'balanced', 'theme' );

	/**
	 * The site's main body and heading fonts, read from its scoped CSS.
	 *
	 * @param string $css   Scoped CSS.
	 * @param string $scope The selector the CSS is scoped to (it stands for html/body).
	 * @return array ['body' => font-family value or '', 'heading' => … or '']
	 */
	public static function detect_fonts( $css, $scope ) {
		$fonts = array(
			'body'    => '',
			'heading' => '',
		);
		$q     = preg_quote( $scope, '/' );

		if ( ! preg_match_all( '/([^{}]+)\{([^{}]*)\}/', (string) $css, $rules, PREG_SET_ORDER ) ) {
			return $fonts;
		}

		foreach ( $rules as $rule ) {
			if ( ! preg_match( '/(?:^|;)\s*font-family\s*:\s*([^;}]+)/i', $rule[2], $m ) ) {
				continue;
			}
			$family    = self::normalize( $m[1] );
			$selectors = array_map( 'trim', explode( ',', $rule[1] ) );

			$is_root = false;
			foreach ( $selectors as $sel ) {
				if ( preg_match( '/^' . $q . '(?:[.#\[][^\s>+~]*)?$/', $sel ) ) {
					$is_root = true;
				}
			}
			if ( $is_root ) {
				$fonts['body'] = $family; // The last one wins, as in the cascade.
				continue;
			}

			$all_headings = true;
			foreach ( $selectors as $sel ) {
				if ( ! preg_match( '/^' . $q . '\s+h[1-6]$/i', $sel ) ) {
					$all_headings = false;
				}
			}
			if ( $all_headings && '' === $fonts['heading'] ) {
				$fonts['heading'] = $family;
			}
		}

		if ( $fonts['heading'] === $fonts['body'] ) {
			$fonts['heading'] = '';
		}
		return $fonts;
	}

	/**
	 * Replace the site's main fonts with the theme's (keeping them as fallbacks,
	 * so nothing changes when the variables are not set).
	 *
	 * @param string $css   Scoped CSS.
	 * @param array  $fonts From detect_fonts().
	 * @return string
	 */
	public static function swap_fonts( $css, array $fonts ) {
		$map = array();
		if ( '' !== $fonts['body'] ) {
			$map[ $fonts['body'] ] = 'var(--igp-font, ' . $fonts['body'] . ')';
		}
		if ( '' !== $fonts['heading'] ) {
			$map[ $fonts['heading'] ] = 'var(--igp-heading-font, var(--igp-font, ' . $fonts['heading'] . '))';
		}
		if ( ! $map ) {
			return $css;
		}
		return preg_replace_callback(
			'/(font-family\s*:\s*)([^;}]+)/i',
			function ( $m ) use ( $map ) {
				$important = '';
				$value     = $m[2];
				if ( preg_match( '/\s*!important\s*$/i', $value, $imp ) ) {
					$important = ' !important';
					$value     = substr( $value, 0, -strlen( $imp[0] ) );
				}
				$key = self::normalize( $value );
				return isset( $map[ $key ] ) ? $m[1] . $map[ $key ] . $important : $m[0];
			},
			(string) $css
		);
	}

	/**
	 * Extra rules for a blend level.
	 *
	 * @param string $root  Selector of the embed's root (the wrapper or .igp-root).
	 * @param string $level original|balanced|theme.
	 * @param array  $fonts From detect_fonts(): when the site sets no font of its
	 *                      own, the root gets the theme's.
	 * @return string
	 */
	public static function level_css( $root, $level, array $fonts ) {
		if ( 'original' === $level ) {
			return '';
		}
		$css = '';
		if ( '' === $fonts['body'] ) {
			$css .= $root . '{font-family:var(--igp-font,inherit)}';
		}
		if ( '' === $fonts['heading'] ) {
			$css .= $root . ' :is(h1,h2,h3,h4,h5,h6){font-family:var(--igp-heading-font,var(--igp-font,inherit))}';
		}
		if ( 'theme' === $level ) {
			$css .= $root . '{color:var(--igp-text,inherit) !important;background:transparent !important}'
				. $root . ' :is(h1,h2,h3,h4,h5,h6){color:var(--igp-heading,var(--igp-text,inherit)) !important}'
				. $root . ' a{color:var(--igp-link,inherit) !important}';
		}
		return $css . "\n";
	}

	/**
	 * Normalize a font-family value for comparing.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function normalize( $value ) {
		$value = preg_replace( '/\s*!important\s*$/i', '', trim( (string) $value ) );
		$value = str_replace( '"', "'", $value );
		return preg_replace( '/\s*,\s*/', ', ', $value );
	}
}
