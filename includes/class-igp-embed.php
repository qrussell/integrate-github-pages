<?php
/**
 * Renders a saved page. Every way of placing an embed (shortcode, builder
 * modules, blocks, template tag) ends up here.
 *
 * Engines:
 * - shadow:  the page's own HTML and CSS in a Shadow DOM, so its styles and the
 *            theme's can't reach each other. Scripts don't run.
 * - inline:  the page's HTML on the WordPress page with its CSS scoped to a
 *            wrapper (and its scripts, if allowed).
 * - iframe:  the page in a frame; igp-child.js on the site applies the theme.
 * - mirror:  a copy of the site in uploads, in a frame from the WordPress
 *            site's own address (IGP_Mirror); scripts run unchanged.
 * - auto:    for pages with scripts, the mirror (when the site's scripts are
 *            trusted) or the iframe; Isolated for the rest.
 *
 * Content comes from stored copies that refresh in the background (IGP_Sync),
 * so visitors never wait on GitHub and a failed refresh keeps the last copy.
 *
 * A blend level (original, balanced, theme) decides how much of the WordPress
 * theme (fonts, colours) the page takes on. Values come from CSS variables
 * (--igp-font, --igp-heading-font, --igp-text, --igp-heading, --igp-link) that
 * igp-frame.js reads from the theme, or that are fixed under Settings.
 *
 * Loading never shows visitors an error: if the page can't be fetched or read,
 * the embed falls back to the iframe method, and logged-in editors see a short
 * notice saying why.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Embed renderer.
 */
class IGP_Embed {

	const MODES = array( 'auto', 'shadow', 'inline', 'iframe', 'mirror' );

	/**
	 * Render a saved page.
	 *
	 * @param int|string $key       Saved page id or slug.
	 * @param array      $overrides Optional: 'mode' (auto|shadow|inline|iframe), 'blend'
	 *                              (original|balanced|theme), 'height' (px), 'class',
	 *                              'menu' (off|auto|menu|headings: the section menu),
	 *                              'site_menu' (show|hide: the site's own header, menu and footer).
	 * @return string HTML.
	 */
	public static function render( $key, array $overrides = array() ) {
		$source = IGP_Sources::get( $key );
		if ( ! $source && is_numeric( $key ) && 'trash' === get_post_status( (int) $key ) && IGP_Sources::POST_TYPE === get_post_type( (int) $key ) ) {
			return self::notice(
				/* translators: %s: id given to the shortcode or module. */
				sprintf( __( 'Saved page %s is in the Trash. Restore it, or change the id in the shortcode, block or module.', 'integrate-github-pages' ), (string) $key )
			);
		}
		if ( ! $source ) {
			return self::notice(
				/* translators: %s: id or slug given to the shortcode or module. */
				sprintf( __( 'No published saved page matches "%s". Check the id in the shortcode, block or module.', 'integrate-github-pages' ), (string) $key )
			);
		}
		if ( '' === $source['url'] ) {
			return self::notice( __( 'This saved page has no URL yet.', 'integrate-github-pages' ), $source );
		}

		if ( isset( $overrides['mode'] ) && in_array( $overrides['mode'], self::MODES, true ) ) {
			$source['mode'] = $overrides['mode'];
		}
		if ( isset( $overrides['blend'] ) && in_array( $overrides['blend'], IGP_Theme_Bridge::LEVELS, true ) ) {
			$source['blend'] = $overrides['blend'];
		}
		if ( ! empty( $overrides['height'] ) ) {
			$source['height']      = max( 100, min( 10000, (int) $overrides['height'] ) );
			$source['auto_height'] = false;
		}
		if ( isset( $overrides['menu'] ) && in_array( $overrides['menu'], array( 'off', 'auto', 'menu', 'headings' ), true ) ) {
			$source['section_menu'] = $overrides['menu'];
		}
		// The site's own header, menu and footer: hide them, show them, or keep the
		// site's menu bar as this page's section menu.
		if ( isset( $overrides['site_menu'] ) && in_array( $overrides['site_menu'], array( 'show', 'hide', 'section' ), true ) ) {
			$source['site_nav']    = $overrides['site_menu'];
			$source['hide_chrome'] = 'show' !== $overrides['site_menu'];
		}
		$source = self::site_nav( $source );
		if ( isset( $overrides['scheme'] ) && array_key_exists( $overrides['scheme'], IGP_Settings::color_schemes() ) ) {
			$source['color_scheme'] = $overrides['scheme'];
		}
		$source['color_scheme'] = self::scheme( $source );
		$source['blend']        = self::blend( $source );
		if ( 'toggle' === $source['color_scheme'] && ! has_action( 'wp_footer', array( __CLASS__, 'scheme_toggle' ) ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'scheme_toggle' ) );
		}
		$extra_class     = isset( $overrides['class'] ) ? sanitize_html_class( $overrides['class'] ) : '';

		self::enqueue_assets();

		if ( 'iframe' === $source['mode'] ) {
			return self::iframe_menu( $source ) . self::iframe( $source, $extra_class );
		}

		if ( 'mirror' === $source['mode'] ) {
			$data = self::inline_data( $source );
			$menu = '' === $data['error'] ? self::menu( $source, $data['menu'] ) : '';
			return $menu . self::mirror_or_iframe( $source, $extra_class );
		}

		$data = self::inline_data( $source );
		if ( '' !== $data['error'] ) {
			$message = sprintf(
				/* translators: 1: saved page title, 2: reason. */
				__( 'Loading "%1$s" into the page failed: %2$s It is shown with the iframe method instead.', 'integrate-github-pages' ),
				$source['title'],
				rtrim( $data['error'], '.' ) . '.'
			);
			return self::notice( $message, $source ) . self::iframe( $source, $extra_class );
		}

		$has_scripts = ! empty( $data['has_scripts'] );
		if ( 'auto' === $source['mode'] ) {
			if ( $has_scripts ) {
				$menu = self::menu( $source, $data['menu'] );
				if ( ! empty( $source['scripts'] ) ) {
					return $menu . self::mirror_or_iframe( $source, $extra_class );
				}
				return $menu . self::iframe( $source, $extra_class );
			}
			return self::shadow( $source, $data, $extra_class );
		}

		if ( 'shadow' === $source['mode'] ) {
			$out = '';
			if ( $has_scripts ) {
				$out .= self::notice( __( 'This page has scripts, which don\'t run in the Isolated engine. If something is missing or doesn\'t respond, choose Auto or Seamless iframe.', 'integrate-github-pages' ), $source );
			}
			return $out . self::shadow( $source, $data, $extra_class );
		}

		return self::inline( $source, $data, $extra_class );
	}

	/**
	 * The light/dark choice of a saved page ('default' resolves to the site-wide one).
	 *
	 * @param array $source Saved page settings.
	 * @return string site|auto|toggle|light|dark
	 */
	public static function scheme( array $source ) {
		$scheme = isset( $source['color_scheme'] ) ? $source['color_scheme'] : 'default';
		if ( ! array_key_exists( $scheme, IGP_Settings::color_schemes() ) ) {
			$settings = IGP_Settings::get();
			$scheme   = $settings['color_scheme'];
		}
		return array_key_exists( $scheme, IGP_Settings::color_schemes() ) ? $scheme : 'site';
	}

	/**
	 * The light/dark button (once per page, for embeds set to "toggle"). The
	 * visitor's choice is remembered in their browser (assets/js/igp-frame.js).
	 */
	public static function scheme_toggle() {
		printf(
			'<button type="button" class="igp-scheme-toggle" aria-label="%1$s" title="%1$s"><span class="igp-scheme-toggle__icon" aria-hidden="true"></span></button>' . "\n",
			esc_attr__( 'Switch between light and dark mode', 'integrate-github-pages' )
		);
	}

	/**
	 * Make hide_chrome and site_nav agree (site_nav decides; older saved pages only
	 * have hide_chrome).
	 *
	 * @param array $source Saved page settings.
	 * @return array
	 */
	public static function site_nav( array $source ) {
		$nav = isset( $source['site_nav'] ) ? $source['site_nav'] : 'hide';
		if ( 'hide' === $nav && empty( $source['hide_chrome'] ) ) {
			$nav = 'show';
		}
		$source['site_nav']    = in_array( $nav, array( 'hide', 'show', 'section' ), true ) ? $nav : 'hide';
		$source['hide_chrome'] = 'show' !== $source['site_nav'];
		return $source;
	}

	/**
	 * The blend level of a saved page ('default' resolves to the site-wide one).
	 *
	 * @param array $source Saved page settings.
	 * @return string original|balanced|theme
	 */
	public static function blend( array $source ) {
		$blend = isset( $source['blend'] ) ? $source['blend'] : 'default';
		if ( ! in_array( $blend, IGP_Theme_Bridge::LEVELS, true ) ) {
			$settings = IGP_Settings::get();
			$blend    = $settings['default_blend'];
		}
		return in_array( $blend, IGP_Theme_Bridge::LEVELS, true ) ? $blend : 'balanced';
	}

	/**
	 * The mirror of a saved page in a seamless iframe; the site itself in an
	 * iframe while there is no copy yet (with a notice for editors).
	 *
	 * @param array  $source      Saved page settings.
	 * @param string $extra_class Extra wrapper class.
	 * @return string
	 */
	private static function mirror_or_iframe( array $source, $extra_class ) {
		$url = IGP_Mirror::url( $source );
		if ( '' !== $url ) {
			return self::iframe( $source, $extra_class, $url );
		}
		if ( empty( $source['scripts'] ) ) {
			$why = __( 'A copy on this site needs "Trust this site\'s scripts" in the saved page\'s settings.', 'integrate-github-pages' );
		} else {
			IGP_Sync::queue( $source['id'] );
			$error = (string) get_post_meta( $source['id'], '_igp_mirror_error', true );
			$why   = '' !== $error
				? sprintf(
					/* translators: %s: reason. */
					__( 'Copying the site failed: %s', 'integrate-github-pages' ),
					$error
				)
				: __( 'The site hasn\'t been copied yet; it is copied in the background.', 'integrate-github-pages' );
		}
		return self::notice( $why . ' ' . __( 'It is shown from the original site in an iframe meanwhile.', 'integrate-github-pages' ), $source )
			. self::iframe( $source, $extra_class );
	}

	/**
	 * Content of a saved page, from its stored snapshot. Visitors never trigger a
	 * fetch: without a snapshot the page is synced in the background (and the
	 * embed falls back to the iframe meanwhile). Administrators viewing a page
	 * with no snapshot get it fetched right away. Its CSS is scoped to
	 * IGP_Inline_Renderer::SCOPE, swapped at output time.
	 *
	 * @param array $source Saved page settings.
	 * @return array Renderer result ('html', 'css', 'imports', 'scripts', 'menu', 'has_scripts', 'error'…).
	 */
	public static function inline_data( array $source ) {
		$data = IGP_Sync::snapshot( $source['id'] );
		if ( $data ) {
			// Due by the saved settings (an embed's own overrides don't change what is stored).
			$saved = IGP_Sources::get( $source['id'] );
			if ( $saved && IGP_Sync::is_due( $saved ) ) {
				IGP_Sync::queue( $source['id'] );
			}
			// An embed whose own options change what is stored (such as
			// site_menu="section") gets its own copy once it has been made.
			$variant = $saved ? IGP_Sync::variant( $source, IGP_Embed::site_nav( $saved ) ) : null;
			if ( $variant ) {
				$data = $variant;
			}
			return array_merge(
				array(
					'imports'     => array(),
					'scripts'     => array(),
					'menu'        => array(),
					'body_class'  => '',
					'tailwind'    => false,
					'has_scripts' => false,
				),
				$data,
				array( 'error' => '' )
			);
		}

		if ( current_user_can( 'manage_options' ) ) {
			IGP_Sync::sync( $source['id'], false );
			$data = IGP_Sync::snapshot( $source['id'] );
			if ( $data ) {
				IGP_Sync::queue( $source['id'] ); // The mirror, if any, in the background.
				return array_merge( array( 'error' => '' ), $data );
			}
			$error = (string) get_post_meta( $source['id'], IGP_Sync::ERROR, true );
		} else {
			IGP_Sync::queue( $source['id'] );
			$error = __( 'The page hasn\'t been loaded yet; it loads in the background.', 'integrate-github-pages' );
		}

		return array(
			'html'        => '',
			'css'         => '',
			'imports'     => array(),
			'scripts'     => array(),
			'menu'        => array(),
			'body_class'  => '',
			'tailwind'    => false,
			'has_scripts' => false,
			'error'       => '' !== $error ? $error : __( 'The page could not be loaded.', 'integrate-github-pages' ),
		);
	}

	/**
	 * Fetch and render a page for inline display (used by the background sync).
	 *
	 * @param array $source Saved page settings.
	 * @return array
	 */
	public static function build_inline( array $source ) {
		$empty = array(
			'html'        => '',
			'css'         => '',
			'imports'     => array(),
			'scripts'     => array(),
			'menu'        => array(),
			'body_class'  => '',
			'tailwind'    => false,
			'has_scripts' => false,
			'error'       => '',
		);

		if ( ! class_exists( 'DOMDocument' ) ) {
			$empty['error'] = __( 'The PHP DOM extension is not installed on this server.', 'integrate-github-pages' );
			return $empty;
		}

		$page = IGP_Fetcher::get( $source['url'], 'page' );
		if ( is_wp_error( $page ) ) {
			$empty['error'] = $page->get_error_message();
			return $empty;
		}

		$failed   = '';
		$renderer = new IGP_Inline_Renderer(
			array(
				'scope'        => IGP_Inline_Renderer::SCOPE,
				'selector'     => $source['selector'],
				'exclude'      => $source['exclude'],
				'styles'       => $source['styles'],
				'scripts'      => (bool) $source['scripts'],
				'hide_chrome'  => (bool) $source['hide_chrome'],
				'keep_site_nav' => isset( $source['site_nav'] ) && 'section' === $source['site_nav'],
				'mark_site_nav' => self::sticky_shown_nav( $source ),
				'section_menu' => $source['section_menu'],
			),
			function ( $url ) use ( &$failed ) {
				$sheet = IGP_Fetcher::get( $url, 'css' );
				if ( is_wp_error( $sheet ) ) {
					// A stylesheet the site itself lacks (4xx) is skipped; a network error or
					// server error fails the refresh, so a half-styled copy never replaces a good one.
					$data   = $sheet->get_error_data();
					$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;
					if ( $status < 400 || $status >= 500 ) {
						$failed = $url;
					}
					return null;
				}
				return $sheet;
			}
		);

		$data = $renderer->render( $page['body'], $page['url'] );
		if ( '' === $data['error'] && '' !== $failed ) {
			/* translators: %s: stylesheet URL. */
			$data['error'] = sprintf( __( 'The stylesheet %s could not be loaded.', 'integrate-github-pages' ), $failed );
		}

		/**
		 * Filters the rendered inline data of a saved page before it is cached.
		 *
		 * @param array $data   'html', 'css', 'imports', 'scripts', 'menu', 'has_scripts', 'error'.
		 * @param array $source Saved page settings.
		 */
		return apply_filters( 'igp_inline_data', $data, $source );
	}

	/**
	 * The wrapper selector of a saved page's inline embed.
	 *
	 * @param array $source Saved page settings.
	 * @return string
	 */
	public static function scope( array $source ) {
		return '.igp-embed-' . (int) $source['id'];
	}

	/**
	 * Fixed theme values from Settings, as CSS variables for the wrapper's style.
	 *
	 * @return string
	 */
	private static function bridge_style() {
		$settings = IGP_Settings::get();
		$style    = '';
		foreach ( IGP_Settings::bridge_fields() as $key => $var ) {
			$value = isset( $settings[ 'bridge_' . $key ] ) ? trim( (string) $settings[ 'bridge_' . $key ] ) : '';
			if ( '' !== $value ) {
				$style .= $var . ':' . $value . ';';
			}
		}
		return $style;
	}

	/**
	 * Wrapper attributes shared by every engine.
	 *
	 * @param array  $source  Saved page settings.
	 * @param string $classes Classes.
	 * @return string
	 */
	private static function wrapper_attrs( array $source, $classes ) {
		$style = self::bridge_style();
		$scheme = isset( $source['color_scheme'] ) ? $source['color_scheme'] : 'site';
		return 'class="' . esc_attr( trim( preg_replace( '/\s+/', ' ', $classes ) ) ) . '"'
			. ' data-igp-source="' . (int) $source['id'] . '"'
			. ' data-igp-blend="' . esc_attr( $source['blend'] ) . '"'
			. ( 'site' !== $scheme ? ' data-igp-scheme-mode="' . esc_attr( $scheme ) . '"' : '' )
			. ( '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '' );
	}

	/**
	 * Apply the blend level to scoped CSS.
	 *
	 * @param string $css   CSS scoped to $root.
	 * @param string $root  Root selector.
	 * @param string $blend Blend level.
	 * @return string
	 */
	private static function blend_css( $css, $root, $blend ) {
		if ( 'original' === $blend ) {
			return $css;
		}
		$fonts = IGP_Theme_Bridge::detect_fonts( $css, $root );
		return IGP_Theme_Bridge::swap_fonts( $css, $fonts ) . IGP_Theme_Bridge::level_css( $root, $blend, $fonts );
	}

	/**
	 * Web font stylesheet links.
	 *
	 * @param array $data Renderer result.
	 * @return string
	 */
	private static function font_links( array $data ) {
		$out = '';
		foreach ( $data['imports'] as $href ) {
			$out .= '<link rel="stylesheet" class="igp-font-link" href="' . esc_url( $href ) . '">' . "\n";
		}
		return $out;
	}

	/**
	 * CSS made safe to print in a <style> element.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	private static function safe_css( $css ) {
		return str_ireplace( '</style', '<\/style', $css );
	}

	/**
	 * Whether the site is shown as is and its menu bar must stay in view while
	 * scrolling ("Keep the site's menu bar in view").
	 *
	 * @param array $source Saved page settings.
	 * @return bool
	 */
	public static function sticky_shown_nav( array $source ) {
		return isset( $source['site_nav'] ) && 'show' === $source['site_nav'] && ! empty( $source['sticky_header'] );
	}

	/**
	 * Wrapper class when the site's menu bar stays in view: kept as the section
	 * menu, or shown as is with "Keep the site's menu bar in view".
	 *
	 * @param array $source Saved page settings.
	 * @return string
	 */
	private static function nav_class( array $source ) {
		$section = isset( $source['site_nav'] ) && 'section' === $source['site_nav'];
		return $section || self::sticky_shown_nav( $source ) ? 'igp-site-nav-host' : '';
	}

	/**
	 * Blended inline markup: the page's HTML on the WordPress page, its CSS scoped
	 * to a wrapper, and its scripts when allowed.
	 *
	 * @param array  $source      Saved page settings.
	 * @param array  $data        Renderer result.
	 * @param string $extra_class Extra wrapper class.
	 * @return string
	 */
	private static function inline( array $source, array $data, $extra_class ) {
		$scope = self::scope( $source );
		$css   = str_replace( IGP_Inline_Renderer::SCOPE, $scope, $data['css'] );
		$css   = self::blend_css( $css, $scope, $source['blend'] );
		if ( ! empty( $data['tailwind'] ) ) {
			$css .= self::tailwind_reset( $scope );
		} elseif ( 'original' === $source['blend'] ) {
			$css = self::theme_text_reset( $scope ) . $css;
		}

		$out  = self::menu( $source, isset( $data['menu'] ) ? $data['menu'] : array() );
		$out .= self::font_links( $data );
		if ( '' !== trim( $css ) ) {
			$out .= '<style class="igp-style">' . self::safe_css( $css ) . "</style>\n";
		}

		$body_class = isset( $data['body_class'] ) ? $data['body_class'] : '';
		$classes    = 'igp-embed igp-embed--inline igp-embed-' . (int) $source['id'] . ' ' . self::nav_class( $source ) . ' ' . $body_class . ' ' . $extra_class;
		$out       .= '<div ' . self::wrapper_attrs( $source, $classes ) . ">\n" . $data['html'] . "\n</div>\n";

		foreach ( $data['scripts'] as $script ) {
			$type = ! empty( $script['module'] ) ? ' type="module"' : '';
			if ( isset( $script['src'] ) ) {
				$out .= '<script' . $type . ' src="' . esc_url( $script['src'] ) . '"></script>' . "\n";
			} elseif ( isset( $script['code'] ) ) {
				$out .= '<script' . $type . '>' . str_ireplace( '</script', '<\/script', $script['code'] ) . "</script>\n";
			}
		}

		if ( ! empty( $data['tailwind'] ) ) {
			// The Tailwind CDN script styles the whole document. Limit its utilities to
			// the embed and turn off its global reset (a scoped reset is in the CSS).
			// Above Original, its default sans font becomes the theme's.
			$fonts = 'original' === $source['blend'] ? '' : 'var t=c.theme||{};var e=Object.assign({},t.extend||{});e.fontFamily=Object.assign({},e.fontFamily||{},{sans:["var(--igp-font)","ui-sans-serif","system-ui","sans-serif"]});c=Object.assign({},c,{theme:Object.assign({},t,{extend:e})});';
			$out  .= '<script>(function(){if(!window.tailwind){return;}var c=window.tailwind.config||{};' . $fonts . 'var p=Object.assign({},c.corePlugins||{},{preflight:false});window.tailwind.config=Object.assign({},c,{important:' . wp_json_encode( $scope ) . ',corePlugins:p});})();</script>' . "\n";
		}

		return $out;
	}

	/**
	 * Isolated markup: the page's HTML and CSS in a declarative Shadow DOM, so the
	 * theme's styles can't change it and its styles can't leak out. The theme's
	 * values still reach it through inherited CSS variables. Fonts are declared
	 * outside the shadow root, where browsers load them.
	 *
	 * @param array  $source      Saved page settings.
	 * @param array  $data        Renderer result.
	 * @param string $extra_class Extra wrapper class.
	 * @return string
	 */
	private static function shadow( array $source, array $data, $extra_class ) {
		$root = '.igp-root';
		$css  = str_replace( IGP_Inline_Renderer::SCOPE, $root, $data['css'] );
		$css  = self::blend_css( $css, $root, $source['blend'] );

		$font_faces = '';
		if ( preg_match_all( '/@font-face\s*\{[^{}]*\}/i', $css, $m ) ) {
			$font_faces = implode( "\n", $m[0] );
			$css        = str_replace( $m[0], '', $css );
		}

		$out  = self::menu( $source, isset( $data['menu'] ) ? $data['menu'] : array() );
		$out .= self::font_links( $data );
		if ( '' !== $font_faces ) {
			$out .= '<style class="igp-fonts">' . self::safe_css( $font_faces ) . "</style>\n";
		}

		$body_class = isset( $data['body_class'] ) ? $data['body_class'] : '';
		$classes    = 'igp-embed igp-embed--shadow igp-embed-' . (int) $source['id'] . ' ' . self::nav_class( $source ) . ' ' . $extra_class;
		$out       .= '<div ' . self::wrapper_attrs( $source, $classes ) . '>'
			. '<template shadowrootmode="open">'
			. '<style>:host{display:block}' . $root . '{display:block}' . "\n" . self::safe_css( $css )
			. "\n" . '[data-igp-site-nav][data-igp-site-nav]{position:sticky !important;top:var(--igp-sticky-top,0px) !important;z-index:50}</style>'
			. '<div class="' . esc_attr( trim( 'igp-root ' . $body_class ) ) . '">' . "\n" . $data['html'] . "\n</div>"
			. "</template></div>\n";

		return $out;
	}

	/**
	 * For Original: undo the theme's plain element rules (Divi's "h1 { color;
	 * font-family }" and the like) on text inside the embed, so text the site
	 * doesn't style itself looks as it does on GitHub Pages. Printed before the
	 * site's CSS, whose scoped rules are as specific and so still win.
	 *
	 * @param string $s Wrapper selector.
	 * @return string
	 */
	private static function theme_text_reset( $s ) {
		return $s . ' :is(h1,h2,h3,h4,h5,h6,p,a,li,blockquote,th,td){color:revert;font-family:revert;font-weight:revert;font-style:revert;letter-spacing:revert;text-transform:revert;line-height:revert}' . "\n";
	}

	/**
	 * The parts of Tailwind's reset (preflight) that its utilities rely on,
	 * limited to the embed.
	 *
	 * @param string $s Wrapper selector.
	 * @return string
	 */
	private static function tailwind_reset( $s ) {
		return $s . ' *,' . $s . ' ::before,' . $s . ' ::after{box-sizing:border-box;border-width:0;border-style:solid;border-color:currentColor}'
			. $s . ' h1,' . $s . ' h2,' . $s . ' h3,' . $s . ' h4,' . $s . ' h5,' . $s . ' h6{font-size:inherit;font-weight:inherit;margin:0;padding:0;line-height:inherit;color:inherit}'
			. $s . ' p,' . $s . ' blockquote,' . $s . ' figure,' . $s . ' dl,' . $s . ' dd,' . $s . ' pre,' . $s . ' hr{margin:0;padding:0}'
			. $s . ' ol,' . $s . ' ul,' . $s . ' menu{list-style:none;margin:0;padding:0}'
			. $s . ' li{margin:0;padding:0}'
			. $s . ' img,' . $s . ' svg,' . $s . ' video,' . $s . ' canvas,' . $s . ' iframe{display:block;vertical-align:middle}'
			. $s . ' img,' . $s . ' video{max-width:100%;height:auto}'
			. $s . ' a{color:inherit;text-decoration:inherit}'
			. $s . ' button,' . $s . ' input,' . $s . ' select,' . $s . ' textarea{font:inherit;color:inherit;margin:0;padding:0;background-color:transparent;background-image:none;line-height:inherit;letter-spacing:inherit}'
			. $s . ' button{cursor:pointer;text-transform:none}'
			. $s . ' table{border-collapse:collapse;border-color:inherit}'
			. "\n";
	}

	/**
	 * Section menu for an iframe embed. The menu items come from the same fetch as
	 * inline mode (cached); if the page can't be read, there is no menu.
	 *
	 * @param array $source Saved page settings.
	 * @return string
	 */
	private static function iframe_menu( array $source ) {
		if ( 'off' === $source['section_menu'] ) {
			return '';
		}
		$data = self::inline_data( $source );
		return '' === $data['error'] ? self::menu( $source, $data['menu'] ) : '';
	}

	/**
	 * Render only the section menu of a saved page, e.g. to place it in a
	 * sidebar or header. Pair it with an embed that has menu="off".
	 *
	 * @param int|string $key  Saved page id or slug.
	 * @param string     $mode auto|menu|headings; '' uses the saved setting (auto if off).
	 * @return string
	 */
	public static function render_menu( $key, $mode = '' ) {
		$source = IGP_Sources::get( $key );
		if ( ! $source || '' === $source['url'] ) {
			return '';
		}
		if ( in_array( $mode, array( 'auto', 'menu', 'headings' ), true ) ) {
			$source['section_menu'] = $mode;
		} elseif ( 'off' === $source['section_menu'] ) {
			$source['section_menu'] = 'auto';
		}
		self::enqueue_assets();
		$data = self::inline_data( $source );
		return '' === $data['error'] ? self::menu( $source, $data['menu'] ) : '';
	}

	/**
	 * Section menu markup. Clicking a link smooth-scrolls to the section
	 * (assets/js/igp-frame.js), below any fixed header and the menu itself.
	 *
	 * @param array   $source Saved page settings.
	 * @param array[] $items  Items: 'id' and 'label'.
	 * @return string
	 */
	public static function menu( array $source, array $items ) {
		// The site's own menu bar is the section menu: no second one.
		if ( isset( $source['site_nav'] ) && 'section' === $source['site_nav'] ) {
			return '';
		}
		if ( 'off' === $source['section_menu'] || count( $items ) < 2 ) {
			return '';
		}
		$settings  = IGP_Settings::get();
		$menu_look = 'default' === $source['menu_style'] ? $settings['menu_style'] : $source['menu_style'];
		$accent    = '' !== $source['menu_accent'] ? $source['menu_accent'] : $settings['menu_accent'];
		$align     = isset( $source['menu_align'] ) && 'default' !== $source['menu_align'] ? $source['menu_align'] : $settings['menu_align'];
		$classes   = 'igp-subnav igp-subnav--' . sanitize_html_class( $menu_look ) . ' igp-subnav--align-' . sanitize_html_class( $align ) . ( $source['sticky_menu'] ? ' igp-subnav--sticky' : '' );
		$vars      = ( '' !== $accent ? '--igp-accent:' . $accent . ';' : '' )
			. ( '' !== $settings['menu_bg'] ? '--igp-menu-bg:' . $settings['menu_bg'] . ';' : '' );
		$style    = '' !== $vars ? ' style="' . esc_attr( $vars ) . '"' : '';

		$out = sprintf(
			'<nav class="%1$s" aria-label="%2$s" data-igp-for="%3$d" data-igp-offset="%4$d"%5$s><ul class="igp-subnav__list">',
			esc_attr( $classes ),
			/* translators: %s: saved page title. */
			esc_attr( sprintf( __( '%s sections', 'integrate-github-pages' ), $source['title'] ) ),
			(int) $source['id'],
			(int) $source['scroll_offset'],
			$style
		);
		foreach ( $items as $item ) {
			$out .= '<li class="igp-subnav__item"><a class="igp-subnav__link" href="#' . esc_attr( $item['id'] ) . '">' . esc_html( $item['label'] ) . '</a></li>';
		}
		return $out . "</ul></nav>\n";
	}

	/**
	 * Iframe markup. With auto-height on, assets/js/igp-frame.js resizes the frame
	 * when the embedded page reports its height (see assets/js/igp-child.js).
	 *
	 * @param array  $source      Saved page settings.
	 * @param string $extra_class Extra wrapper class.
	 * @param string $url         Address to show: the site's (default) or its mirror's.
	 * @return string
	 */
	public static function iframe( array $source, $extra_class = '', $url = '' ) {
		$mirrored = '' !== $url;
		$url      = $mirrored ? $url : $source['url'];
		// igp-child.js in the embedded page reads this flag and hides the site's own
		// header, menu and footer (browsers don't let WordPress change another site's page).
		$section = isset( $source['site_nav'] ) && 'section' === $source['site_nav'];
		$sticky  = self::sticky_shown_nav( $source );
		$src     = add_query_arg(
			array(
				'igp_hide_chrome' => $source['hide_chrome'] ? '1' : '0',
				'igp_site_nav'    => $section ? '1' : '0',
				// Shown as is: keep the site's menu bar in view even if the site doesn't make it sticky.
				'igp_sticky'      => $sticky ? '1' : '0',
				// Light/dark mode: igp-child.js applies it before the page shows.
				'igp_scheme'      => isset( $source['color_scheme'] ) && 'site' !== $source['color_scheme'] ? $source['color_scheme'] : false,
			),
			$url
		);

		if ( ! isset( $source['blend'] ) || ! in_array( $source['blend'], IGP_Theme_Bridge::LEVELS, true ) ) {
			$source['blend'] = self::blend( $source );
		}
		$classes = 'igp-embed igp-embed--iframe ' . ( $mirrored ? 'igp-embed--mirror ' : '' ) . 'igp-embed-' . (int) $source['id'] . ' ' . $extra_class;
		$style   = 'display:block;width:100%;border:0;background:transparent;height:' . (int) $source['height'] . 'px;';

		return sprintf(
			'<div %1$s><iframe class="igp-frame" src="%2$s" title="%3$s" style="%4$s" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen; clipboard-write" data-igp-auto="%5$s"%6$s></iframe></div>',
			self::wrapper_attrs( $source, $classes ),
			esc_url( $src ),
			esc_attr( $source['title'] ),
			esc_attr( $style ),
			$source['auto_height'] ? '1' : '0',
			$section || $sticky ? ' data-igp-site-nav="1"' : ''
		) . "\n";
	}

	/**
	 * A notice for logged-in editors. Visitors get an empty string.
	 *
	 * @param string     $message Message.
	 * @param array|null $source  Saved page, for the settings link.
	 * @return string
	 */
	public static function notice( $message, $source = null ) {
		/**
		 * Filters whether the current user sees the plugin's notices on the page.
		 *
		 * @param bool $show Default: users who can edit posts.
		 */
		if ( ! apply_filters( 'igp_show_notices', current_user_can( 'edit_posts' ) ) ) {
			return '';
		}

		$link = '';
		if ( $source && current_user_can( 'manage_options' ) ) {
			$link = ' <a href="' . esc_url( get_edit_post_link( $source['id'], 'raw' ) ) . '">' . esc_html__( 'Open settings', 'integrate-github-pages' ) . '</a>';
		}

		return '<div class="igp-notice" role="note" style="margin:0 0 8px;padding:8px 12px;border-left:4px solid #dba617;background:#fcf9e8;color:#1d2327;font-size:14px;line-height:1.5;">'
			. '<strong>' . esc_html__( 'Integrate GitHub Pages:', 'integrate-github-pages' ) . '</strong> '
			. esc_html( $message )
			. ' <em>' . esc_html__( 'Only logged-in editors see this message.', 'integrate-github-pages' ) . '</em>'
			. $link
			. "</div>\n";
	}

	/**
	 * Register front-end assets.
	 */
	public static function register_assets() {
		wp_register_style( 'igp-embed', IGP_URL . 'assets/css/igp-embed.css', array(), IGP_VERSION );
		wp_register_script( 'igp-frame', IGP_URL . 'assets/js/igp-frame.js', array(), IGP_VERSION, true );
	}

	/**
	 * Enqueue front-end assets (when an embed is rendered).
	 */
	public static function enqueue_assets() {
		if ( ! wp_style_is( 'igp-embed', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'igp-embed' );
		wp_enqueue_script( 'igp-frame' );
	}
}
