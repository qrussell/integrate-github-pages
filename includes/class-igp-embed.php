<?php
/**
 * Renders a saved page, inline or in an iframe. Every way of placing an embed
 * (shortcode, builder modules, blocks, template tag) ends up here.
 *
 * Inline loading never shows visitors an error: if the page can't be fetched
 * or read, the embed falls back to the iframe method, and logged-in editors
 * see a short notice saying why.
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

	/**
	 * Render a saved page.
	 *
	 * @param int|string $key       Saved page id or slug.
	 * @param array      $overrides Optional: 'mode' (inline|iframe), 'height' (px), 'class',
	 *                              'menu' (off|auto|menu|headings: the section menu).
	 * @return string HTML.
	 */
	public static function render( $key, array $overrides = array() ) {
		$source = IGP_Sources::get( $key );
		if ( ! $source ) {
			return self::notice(
				/* translators: %s: id or slug given to the shortcode or module. */
				sprintf( __( 'No published saved page matches "%s". Check the id in the shortcode, block or module.', 'integrate-github-pages' ), (string) $key )
			);
		}
		if ( '' === $source['url'] ) {
			return self::notice( __( 'This saved page has no URL yet.', 'integrate-github-pages' ), $source );
		}

		if ( isset( $overrides['mode'] ) && in_array( $overrides['mode'], array( 'inline', 'iframe' ), true ) ) {
			$source['mode'] = $overrides['mode'];
		}
		if ( ! empty( $overrides['height'] ) ) {
			$source['height']      = max( 100, min( 10000, (int) $overrides['height'] ) );
			$source['auto_height'] = false;
		}
		if ( isset( $overrides['menu'] ) && in_array( $overrides['menu'], array( 'off', 'auto', 'menu', 'headings' ), true ) ) {
			$source['section_menu'] = $overrides['menu'];
		}
		$extra_class = isset( $overrides['class'] ) ? sanitize_html_class( $overrides['class'] ) : '';

		self::enqueue_assets();

		if ( 'iframe' === $source['mode'] ) {
			return self::iframe_menu( $source ) . self::iframe( $source, $extra_class );
		}

		$data = self::inline_data( $source );
		if ( '' !== $data['error'] ) {
			$message = sprintf(
				/* translators: 1: saved page title, 2: reason. */
				__( 'Inline loading of "%1$s" failed: %2$s It is shown with the iframe method instead.', 'integrate-github-pages' ),
				$source['title'],
				rtrim( $data['error'], '.' ) . '.'
			);
			return self::notice( $message, $source ) . self::iframe( $source, $extra_class );
		}

		return self::inline( $source, $data, $extra_class );
	}

	/**
	 * Inline content for a saved page, from the cache or freshly fetched.
	 *
	 * @param array $source Saved page settings.
	 * @return array Renderer result ('html', 'css', 'imports', 'scripts', 'error').
	 */
	public static function inline_data( array $source ) {
		$key    = IGP_Cache::key( $source );
		$cached = IGP_Cache::get( $key );
		if ( is_array( $cached ) && isset( $cached['error'] ) ) {
			return $cached;
		}

		$data = self::build_inline( $source );

		$ttl = '' === $data['error'] ? (int) $source['cache_hours'] * HOUR_IN_SECONDS : IGP_Cache::FAILURE_TTL;
		IGP_Cache::set( $key, $data, $ttl );
		IGP_Sources::record_status( $source['id'], $data['error'] );

		return $data;
	}

	/**
	 * Fetch and render a page for inline display.
	 *
	 * @param array $source Saved page settings.
	 * @return array
	 */
	private static function build_inline( array $source ) {
		$empty = array(
			'html'    => '',
			'css'     => '',
			'imports' => array(),
			'scripts' => array(),
			'menu'    => array(),
			'error'   => '',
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

		$ttl      = max( HOUR_IN_SECONDS, (int) $source['cache_hours'] * HOUR_IN_SECONDS );
		$renderer = new IGP_Inline_Renderer(
			array(
				'scope'        => self::scope( $source ),
				'selector'     => $source['selector'],
				'exclude'      => $source['exclude'],
				'styles'       => $source['styles'],
				'scripts'      => (bool) $source['scripts'],
				'hide_chrome'  => (bool) $source['hide_chrome'],
				'section_menu' => $source['section_menu'],
			),
			function ( $url ) use ( $ttl ) {
				$key    = IGP_Cache::css_key( $url );
				$cached = IGP_Cache::get( $key );
				if ( is_array( $cached ) ) {
					return $cached;
				}
				$sheet = IGP_Fetcher::get( $url, 'css' );
				if ( is_wp_error( $sheet ) ) {
					return null;
				}
				IGP_Cache::set( $key, $sheet, $ttl );
				return $sheet;
			}
		);

		$data = $renderer->render( $page['body'], $page['url'] );

		/**
		 * Filters the rendered inline data of a saved page before it is cached.
		 *
		 * @param array $data   'html', 'css', 'imports', 'scripts', 'error'.
		 * @param array $source Saved page settings.
		 */
		return apply_filters( 'igp_inline_data', $data, $source );
	}

	/**
	 * The wrapper selector that scopes a saved page's CSS.
	 *
	 * @param array $source Saved page settings.
	 * @return string
	 */
	public static function scope( array $source ) {
		return '.igp-embed-' . (int) $source['id'];
	}

	/**
	 * Inline markup.
	 *
	 * @param array  $source      Saved page settings.
	 * @param array  $data        Renderer result.
	 * @param string $extra_class Extra wrapper class.
	 * @return string
	 */
	private static function inline( array $source, array $data, $extra_class ) {
		$scope = self::scope( $source );
		$css   = $data['css'];

		if ( $source['transparent'] ) {
			$css .= $scope . "{background:transparent !important;min-height:0 !important;height:auto !important;margin:0 !important;}\n";
		}
		if ( $source['theme_fonts'] ) {
			$css .= $scope . ', ' . $scope . ' :where(h1,h2,h3,h4,h5,h6,p,li,dt,dd,blockquote,figcaption,a,span,strong,em,b,small,label,button,input,select,textarea,td,th,caption,div,section,article,header,footer,nav,main,aside):not([class*="icon"]):not([class^="fa"]):not([class*=" fa"]){font-family:inherit !important;}' . "\n";
		}

		$out = self::menu( $source, isset( $data['menu'] ) ? $data['menu'] : array() );
		foreach ( $data['imports'] as $href ) {
			$out .= '<link rel="stylesheet" href="' . esc_url( $href ) . '">' . "\n";
		}
		if ( '' !== trim( $css ) ) {
			// Stop a stylesheet from closing the <style> element early.
			$out .= '<style class="igp-style">' . str_ireplace( '</style', '<\/style', $css ) . "</style>\n";
		}

		if ( ! empty( $data['tailwind'] ) ) {
			$css .= self::tailwind_reset( $scope );
		}

		$body_class = isset( $data['body_class'] ) ? $data['body_class'] : '';
		$classes    = trim( 'igp-embed igp-embed--inline igp-embed-' . (int) $source['id'] . ' ' . $body_class . ' ' . $extra_class );
		$out    .= '<div class="' . esc_attr( $classes ) . '" data-igp-source="' . (int) $source['id'] . '">' . "\n";
		$out    .= $data['html'] . "\n";
		$out    .= "</div>\n";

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
			$out .= '<script>(function(){if(!window.tailwind){return;}var c=window.tailwind.config||{};var p=Object.assign({},c.corePlugins||{},{preflight:false});window.tailwind.config=Object.assign({},c,{important:' . wp_json_encode( $scope ) . ',corePlugins:p});})();</script>' . "\n";
		}

		return $out;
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
		if ( 'off' === $source['section_menu'] || count( $items ) < 2 ) {
			return '';
		}
		$settings  = IGP_Settings::get();
		$menu_look = 'default' === $source['menu_style'] ? $settings['menu_style'] : $source['menu_style'];
		$accent    = '' !== $source['menu_accent'] ? $source['menu_accent'] : $settings['menu_accent'];
		$classes   = 'igp-subnav igp-subnav--' . sanitize_html_class( $menu_look ) . ( $source['sticky_menu'] ? ' igp-subnav--sticky' : '' );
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
	 * @return string
	 */
	public static function iframe( array $source, $extra_class = '' ) {
		// igp-child.js in the embedded page reads this flag and hides the site's own
		// header, menu and footer (browsers don't let WordPress change another site's page).
		$src = $source['hide_chrome'] ? add_query_arg( 'igp_hide_chrome', '1', $source['url'] ) : $source['url'];

		$classes = trim( 'igp-embed igp-embed--iframe igp-embed-' . (int) $source['id'] . ' ' . $extra_class );
		$style   = 'display:block;width:100%;border:0;height:' . (int) $source['height'] . 'px;' . ( $source['transparent'] ? 'background:transparent;' : '' );

		return sprintf(
			'<div class="%1$s" data-igp-source="%2$d"><iframe class="igp-frame" src="%3$s" title="%4$s" style="%5$s" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen; clipboard-write" data-igp-auto="%6$s"></iframe></div>',
			esc_attr( $classes ),
			(int) $source['id'],
			esc_url( $src ),
			esc_attr( $source['title'] ),
			esc_attr( $style ),
			$source['auto_height'] ? '1' : '0'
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
