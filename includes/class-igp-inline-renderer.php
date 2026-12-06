<?php
/**
 * Turns a fetched HTML page into content that can sit inside a WordPress page:
 * picks the main content, removes unwanted parts, fixes links and images, and
 * scopes the page's CSS to a wrapper element.
 *
 * Pure PHP (DOM extension), no WordPress calls, so it can be unit tested. The
 * caller passes a function that fetches stylesheets.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline renderer.
 */
class IGP_Inline_Renderer {

	/** Most external stylesheets read from one page. */
	const MAX_STYLESHEETS = 12;

	/**
	 * Placeholder selector the cached CSS is scoped to. The embed swaps it for
	 * the real wrapper (inline) or the shadow root's element (isolated).
	 */
	const SCOPE = '.__igp_scope__';

	/** Attributes holding a single URL. */
	const URL_ATTRIBUTES = array( 'href', 'src', 'poster', 'action', 'data-src', 'data-href', 'cite', 'background' );

	/**
	 * Options.
	 *
	 * @var array
	 */
	private $opts;

	/**
	 * Fetches a stylesheet: function ( string $url ): ?array{body:string,url:string}.
	 *
	 * @var callable|null
	 */
	private $fetch_css;

	/**
	 * Web font stylesheet URLs found while collecting CSS.
	 *
	 * @var string[]
	 */
	private $font_links = array();

	/**
	 * Constructor.
	 *
	 * @param array         $opts {
	 *     @type string $scope      Wrapper selector, e.g. ".igp-embed-3". Required.
	 *     @type string $selector   Content selector; '' picks main, [role=main], article or body.
	 *     @type string $exclude    Comma-separated selectors to remove (e.g. "nav, footer").
	 *     @type string $styles     "scoped" (the site's CSS, scoped) or "none" (theme styles only).
	 *     @type bool   $scripts    Keep the page's scripts.
	 *     @type bool   $hide_chrome Remove the site's own header, menu and footer.
	 *     @type bool   $keep_site_nav With hide_chrome: keep the site's menu bar (marked
	 *                                 data-igp-site-nav) as the page's section menu.
	 *     @type bool   $mark_site_nav Without hide_chrome: mark the site's menu bar
	 *                                 (data-igp-site-nav) so it stays in view.
	 *     @type string $section_menu "off", "auto" (the site menu's anchor links, else
	 *                                the h2 headings), "menu" or "headings".
	 * }
	 * @param callable|null $fetch_css Stylesheet fetcher.
	 */
	public function __construct( array $opts, $fetch_css = null ) {
		$this->opts      = array_merge(
			array(
				'scope'        => '.igp-embed',
				'selector'     => '',
				'exclude'      => '',
				'styles'       => 'scoped',
				'scripts'      => false,
				'hide_chrome'  => true,
				'keep_site_nav' => false,
				'mark_site_nav' => false,
				'section_menu' => 'off',
			),
			$opts
		);
		$this->fetch_css = $fetch_css;
	}

	/**
	 * Render a page.
	 *
	 * @param string $html     The page's HTML.
	 * @param string $page_url The page's URL (after redirects).
	 * @return array {
	 *     @type string   $html    Content HTML ('' on error).
	 *     @type string   $css     Scoped CSS.
	 *     @type string[] $imports Stylesheet URLs to load as <link> tags (from @import).
	 *     @type array[]  $scripts Scripts to append: each ['src' => url] or ['code' => js].
	 *     @type array[]  $menu    Section menu: each ['id' => element id, 'label' => text].
	 *     @type string   $body_class Classes of the page's <html> and <body>, to put on the
	 *                               wrapper (utility-class sites set colours there).
	 *     @type bool     $tailwind   The page uses the Tailwind CDN script.
	 *     @type bool     $has_scripts The page has scripts (whether or not they are kept).
	 *     @type string[] $imports  Web font stylesheets (Google Fonts and the like) to load as links.
	 *     @type string   $error   Error message, '' on success.
	 * }
	 */
	public function render( $html, $page_url ) {
		$result = array(
			'html'    => '',
			'css'     => '',
			'imports' => array(),
			'scripts' => array(),
			'menu'       => array(),
			'body_class' => '',
			'tailwind'   => false,
			'has_scripts' => false,
			'error'      => '',
		);

		$doc = $this->load( $html );
		if ( ! $doc ) {
			$result['error'] = 'The page could not be read as HTML.';
			return $result;
		}

		$xpath = new DOMXPath( $doc );
		$base  = $page_url;

		$base_el = $xpath->query( '//base[@href]' )->item( 0 );
		if ( $base_el instanceof DOMElement ) {
			$base = IGP_Url::resolve( $base_el->getAttribute( 'href' ), $page_url );
		}

		$classes = array();
		foreach ( array( '//html', '//body' ) as $q ) {
			$node = $xpath->query( $q )->item( 0 );
			if ( $node instanceof DOMElement ) {
				$classes[] = $node->getAttribute( 'class' );
			}
		}
		$result['body_class'] = trim( preg_replace( '/\s+/', ' ', preg_replace( '/[^\w\s:\/.\[\]#%()-]/', '', implode( ' ', $classes ) ) ) );

		// 1. Pick the content element.
		$content = $this->find_content( $xpath );
		if ( ! $content ) {
			$result['error'] = '' !== $this->opts['selector']
				? sprintf( 'Nothing on the page matches the content selector "%s".', $this->opts['selector'] )
				: 'The page has no content to show.';
			return $result;
		}

		// 2. Styles and scripts, in document order, from the whole page.
		if ( 'scoped' === $this->opts['styles'] ) {
			$scoper        = new IGP_Css_Scoper( $this->opts['scope'] );
			$result['css'] = $this->collect_css( $xpath, $base, $scoper );
			$result['imports'] = $this->font_links;
		}
		$all_scripts           = $this->collect_scripts( $xpath, $base );
		$result['has_scripts'] = count( $all_scripts ) > 0;
		if ( $this->opts['scripts'] ) {
			$result['scripts'] = $all_scripts;
			foreach ( $result['scripts'] as $script ) {
				if ( isset( $script['src'] ) && preg_match( '#//cdn\.tailwindcss\.com#i', $script['src'] ) ) {
					$result['tailwind'] = true;
				}
			}
		}

		// The site menu's same-page links, read before the menu is removed.
		$menu_mode  = $this->opts['section_menu'];
		$menu_links = in_array( $menu_mode, array( 'auto', 'menu' ), true ) ? $this->collect_menu_links( $xpath, $base, $page_url ) : array();

		// 3. Clean the content.
		if ( $this->opts['hide_chrome'] ) {
			$this->remove_chrome( $xpath, $content );
		} elseif ( $this->opts['mark_site_nav'] ) {
			$bar = $this->site_menu_bar( $xpath, $content );
			if ( $bar ) {
				$bar->setAttribute( 'data-igp-site-nav', '1' );
			}
		}
		$this->remove_excluded( $xpath, $content );
		$this->clean( $xpath, $content );
		$this->absolutize( $xpath, $content, $base, $page_url );

		if ( 'off' !== $menu_mode && '' !== $menu_mode ) {
			$result['menu'] = $this->build_menu( $xpath, $content, $menu_mode, $menu_links );
		}

		// 4. Inner HTML (the body or a <main> element's children).
		$out = '';
		if ( 'body' === strtolower( $content->nodeName ) ) {
			foreach ( iterator_to_array( $content->childNodes ) as $child ) {
				$out .= $doc->saveHTML( $child );
			}
		} else {
			$out = $doc->saveHTML( $content );
		}

		$out = trim( $out );
		if ( '' === $out ) {
			$result['error'] = 'The page has no content to show.';
			return $result;
		}

		$result['html']    = $out;
		$result['imports'] = array_values( array_unique( $result['imports'] ) );
		return $result;
	}

	/**
	 * Parse HTML into a DOMDocument (UTF-8 safe, errors silenced).
	 *
	 * @param string $html HTML.
	 * @return DOMDocument|null
	 */
	private function load( $html ) {
		if ( '' === trim( (string) $html ) ) {
			return null;
		}
		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		// The XML declaration makes libxml read the text as UTF-8.
		$ok = $doc->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		return $ok ? $doc : null;
	}

	/**
	 * The element whose content is shown.
	 *
	 * @param DOMXPath $xpath XPath.
	 * @return DOMElement|null
	 */
	private function find_content( DOMXPath $xpath ) {
		$queries = array();
		if ( '' !== trim( $this->opts['selector'] ) ) {
			foreach ( self::split_list( $this->opts['selector'] ) as $sel ) {
				$q = self::selector_to_xpath( $sel );
				if ( null !== $q ) {
					$queries[] = $q;
				}
			}
			if ( ! $queries ) {
				return null;
			}
		} elseif ( ! $this->opts['hide_chrome'] || $this->opts['keep_site_nav'] || $this->opts['mark_site_nav'] ) {
			// The site's header and menu bar are wanted (shown, or kept as the section
			// menu), and they usually sit outside <main>: take the whole page.
			$queries = array( '//body' );
		} else {
			$queries = array( '//main', '//*[@role="main"]', '//article', '//body' );
		}

		foreach ( $queries as $q ) {
			$node = $xpath->query( $q )->item( 0 );
			if ( $node instanceof DOMElement ) {
				return $node;
			}
		}
		return null;
	}

	/**
	 * Inline <style> blocks and linked stylesheets, scoped, in document order.
	 *
	 * @param DOMXPath        $xpath  XPath.
	 * @param string          $base   Base URL.
	 * @param IGP_Css_Scoper  $scoper Scoper.
	 * @return string
	 */
	private function collect_css( DOMXPath $xpath, $base, IGP_Css_Scoper $scoper ) {
		$css     = '';
		$fetched = 0;
		$nodes   = $xpath->query( '//style | //link[@href]' );

		foreach ( $nodes as $node ) {
			/** @var DOMElement $node */
			$media = trim( $node->getAttribute( 'media' ) );

			if ( 'style' === strtolower( $node->nodeName ) ) {
				$css .= $this->wrap_media( $this->scope_sheet( $node->textContent, $base, $scoper, $fetched, 0 ), $media );
				continue;
			}

			$rel = strtolower( ' ' . $node->getAttribute( 'rel' ) . ' ' );
			if ( false === strpos( $rel, ' stylesheet ' ) || false !== strpos( $rel, ' alternate ' ) ) {
				continue;
			}
			$url = IGP_Url::resolve( $node->getAttribute( 'href' ), $base );
			if ( ! IGP_Url::is_http( $url ) ) {
				continue;
			}
			if ( self::is_font_css( $url ) ) {
				// Web font services: load as they are (only @font-face rules).
				$this->font_links[] = $url;
				continue;
			}
			$sheet = $this->fetch_sheet( $url, $fetched );
			if ( null === $sheet ) {
				continue;
			}
			$css .= $this->wrap_media( $this->scope_sheet( $sheet['body'], $sheet['url'], $scoper, $fetched, 0 ), $media );
		}

		return $css;
	}

	/**
	 * Scope one stylesheet. Its @import rules are loaded too: web font services
	 * as links, other stylesheets fetched and scoped (one level deep).
	 *
	 * @param string         $text    CSS.
	 * @param string         $url     URL of the stylesheet (or page, for <style>).
	 * @param IGP_Css_Scoper $scoper  Scoper.
	 * @param int            $fetched Stylesheets fetched so far (updated).
	 * @param int            $depth   Import depth.
	 * @return string
	 */
	private function scope_sheet( $text, $url, IGP_Css_Scoper $scoper, &$fetched, $depth ) {
		$before = count( $scoper->imports );
		$scoped = $scoper->scope( IGP_Url::resolve_css_urls( $text, $url ) );
		$new    = array_slice( $scoper->imports, $before );
		array_splice( $scoper->imports, $before );

		$imported = '';
		foreach ( $new as $import ) {
			$import = IGP_Url::resolve( $import, $url );
			if ( ! IGP_Url::is_http( $import ) ) {
				continue;
			}
			if ( self::is_font_css( $import ) ) {
				$this->font_links[] = $import;
				continue;
			}
			if ( $depth > 0 ) {
				continue;
			}
			$sheet = $this->fetch_sheet( $import, $fetched );
			if ( null !== $sheet ) {
				$imported .= $this->scope_sheet( $sheet['body'], $sheet['url'], $scoper, $fetched, $depth + 1 );
			}
		}

		// Imported rules come first, as they would in the browser.
		return $imported . $scoped;
	}

	/**
	 * Fetch a stylesheet through the fetcher, within the per-page limit.
	 *
	 * @param string $url     URL.
	 * @param int    $fetched Count so far (updated).
	 * @return array|null ['body' => css, 'url' => final URL]
	 */
	private function fetch_sheet( $url, &$fetched ) {
		if ( ! $this->fetch_css || $fetched >= self::MAX_STYLESHEETS ) {
			return null;
		}
		++$fetched;
		$sheet = call_user_func( $this->fetch_css, $url );
		if ( ! is_array( $sheet ) || ! isset( $sheet['body'] ) ) {
			return null;
		}
		return array(
			'body' => $sheet['body'],
			'url'  => isset( $sheet['url'] ) ? $sheet['url'] : $url,
		);
	}

	/**
	 * Whether a stylesheet URL belongs to a web font service.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_font_css( $url ) {
		$host = strtolower( (string) parse_url( $url, PHP_URL_HOST ) );
		return in_array( $host, array( 'fonts.googleapis.com', 'fonts.bunny.net', 'use.typekit.net', 'p.typekit.net', 'fonts.cdnfonts.com', 'api.fontshare.com' ), true );
	}

	/**
	 * Wrap CSS in @media when the <link> or <style> had a media attribute.
	 *
	 * @param string $css   CSS.
	 * @param string $media Media query.
	 * @return string
	 */
	private function wrap_media( $css, $media ) {
		if ( '' === trim( $css ) ) {
			return '';
		}
		if ( '' === $media || 'all' === strtolower( $media ) ) {
			return $css;
		}
		return '@media ' . $media . " {\n" . $css . "}\n";
	}

	/**
	 * Scripts of the page, in document order.
	 *
	 * @param DOMXPath $xpath XPath.
	 * @param string   $base  Base URL.
	 * @return array[]
	 */
	private function collect_scripts( DOMXPath $xpath, $base ) {
		$scripts = array();
		foreach ( $xpath->query( '//script' ) as $node ) {
			/** @var DOMElement $node */
			$type = strtolower( trim( $node->getAttribute( 'type' ) ) );
			if ( '' !== $type && ! in_array( $type, array( 'text/javascript', 'module', 'application/javascript' ), true ) ) {
				continue; // JSON data, templates and the like.
			}
			$item = array( 'module' => 'module' === $type );
			if ( $node->hasAttribute( 'src' ) ) {
				$src = IGP_Url::resolve( $node->getAttribute( 'src' ), $base );
				if ( ! IGP_Url::is_http( $src ) ) {
					continue;
				}
				$item['src'] = $src;
			} else {
				$code = trim( $node->textContent );
				if ( '' === $code ) {
					continue;
				}
				$item['code'] = $code;
			}
			$scripts[] = $item;
		}
		return $scripts;
	}

	/**
	 * Remove the site's own header, menu and footer, so the WordPress page doesn't
	 * show two menus. Only page-level ones are removed: a <nav> or <header>
	 * inside <main> or <article> (a table of contents, a section heading) stays.
	 *
	 * @param DOMXPath   $xpath   XPath.
	 * @param DOMElement $content Content element.
	 */
	private function remove_chrome( DOMXPath $xpath, DOMElement $content ) {
		$outside = 'not(ancestor-or-self::main) and not(ancestor-or-self::article) and not(ancestor-or-self::*[@role="main"])';
		// Menus and footers go. A header goes only when it holds a menu and no page
		// title (h1): a header that is the page's hero section stays, and a menu
		// inside it goes on its own.
		$site_header = '(self::header or @role="banner") and (.//nav or .//*[@role="navigation"]) and not(.//h1)';
		$query       = './/*[(self::nav or self::footer or @role="navigation" or @role="contentinfo" or (' . $site_header . ')) and ' . $outside . ']';

		// The site's menu bar (its first page-level menu) stays, marked, when it is
		// to be the page's section menu.
		$keep = null;
		if ( $this->opts['keep_site_nav'] ) {
			$keep = $this->site_menu_bar( $xpath, $content );
			if ( $keep ) {
				$keep->setAttribute( 'data-igp-site-nav', '1' );
			}
		}

		foreach ( iterator_to_array( $xpath->query( $query, $content ) ) as $node ) {
			if ( $keep && ( $node->isSameNode( $keep ) || self::contains( $node, $keep ) || self::contains( $keep, $node ) ) ) {
				continue;
			}
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}
	}

	/**
	 * The site's menu bar: its first page-level menu, or a header holding one
	 * that isn't the page's hero (no h1).
	 *
	 * @param DOMXPath   $xpath   XPath.
	 * @param DOMElement $content Content element.
	 * @return DOMElement|null
	 */
	private function site_menu_bar( DOMXPath $xpath, DOMElement $content ) {
		$outside     = 'not(ancestor-or-self::main) and not(ancestor-or-self::article) and not(ancestor-or-self::*[@role="main"])';
		$site_header = '(self::header or @role="banner") and (.//nav or .//*[@role="navigation"]) and not(.//h1)';
		$menu_bar    = '(self::nav or @role="navigation" or (' . $site_header . '))';
		$bar         = $xpath->query( './/*[' . $menu_bar . ' and ' . $outside . ' and not(ancestor::nav) and not(ancestor::header)]', $content )->item( 0 );
		return $bar instanceof DOMElement ? $bar : null;
	}

	/**
	 * Remove elements matching the "exclude" selectors.
	 *
	 * @param DOMXPath   $xpath   XPath.
	 * @param DOMElement $content Content element.
	 */
	private function remove_excluded( DOMXPath $xpath, DOMElement $content ) {
		foreach ( self::split_list( $this->opts['exclude'] ) as $sel ) {
			$q = self::selector_to_xpath( $sel );
			if ( null === $q ) {
				continue;
			}
			// Relative to the content element.
			foreach ( iterator_to_array( $xpath->query( '.' . $q, $content ) ) as $node ) {
				if ( $node->parentNode ) {
					$node->parentNode->removeChild( $node );
				}
			}
		}
	}

	/**
	 * Remove what must not be copied into the WordPress page.
	 *
	 * Styles were collected and scoped already, so <style> and stylesheet links
	 * are removed from the content (they would apply to the whole page). Scripts
	 * and event-handler attributes are removed unless scripts are allowed;
	 * allowed scripts are re-added after the content in document order.
	 *
	 * @param DOMXPath   $xpath   XPath.
	 * @param DOMElement $content Content element.
	 */
	private function clean( DOMXPath $xpath, DOMElement $content ) {
		$remove = './/style | .//link | .//meta | .//base | .//title | .//script';
		foreach ( iterator_to_array( $xpath->query( $remove, $content ) ) as $node ) {
			$node->parentNode->removeChild( $node );
		}

		if ( $this->opts['scripts'] ) {
			return;
		}

		foreach ( $xpath->query( './/@*', $content ) as $attr ) {
			/** @var DOMAttr $attr */
			if ( 0 === stripos( $attr->nodeName, 'on' ) ) {
				$attr->ownerElement->removeAttribute( $attr->nodeName );
			}
		}
	}

	/**
	 * Make URLs absolute so links and images still point at the GitHub Pages site.
	 *
	 * Links to a section of the same page become plain "#section" links, so they
	 * scroll the WordPress page instead of opening the GitHub Pages site.
	 *
	 * @param DOMXPath   $xpath    XPath.
	 * @param DOMElement $content  Content element.
	 * @param string     $base     Base URL.
	 * @param string     $page_url URL of the page.
	 */
	private function absolutize( DOMXPath $xpath, DOMElement $content, $base, $page_url ) {
		$nodes = iterator_to_array( $xpath->query( './/*', $content ) );
		array_unshift( $nodes, $content );

		foreach ( $nodes as $el ) {
			/** @var DOMElement $el */
			foreach ( self::URL_ATTRIBUTES as $name ) {
				if ( $el->hasAttribute( $name ) ) {
					$url = IGP_Url::resolve( $el->getAttribute( $name ), $base );
					if ( 'href' === $name ) {
						$fragment = IGP_Url::same_document_fragment( $url, $page_url );
						if ( null !== $fragment ) {
							$url = $fragment;
						}
					}
					$el->setAttribute( $name, $url );
				}
			}
			foreach ( array( 'srcset', 'data-srcset', 'imagesrcset' ) as $name ) {
				if ( $el->hasAttribute( $name ) ) {
					$el->setAttribute( $name, IGP_Url::resolve_srcset( $el->getAttribute( $name ), $base ) );
				}
			}
			if ( $el->hasAttribute( 'xlink:href' ) ) {
				$el->setAttribute( 'xlink:href', IGP_Url::resolve( $el->getAttribute( 'xlink:href' ), $base ) );
			}
			if ( $el->hasAttribute( 'style' ) && false !== stripos( $el->getAttribute( 'style' ), 'url(' ) ) {
				$el->setAttribute( 'style', IGP_Url::resolve_css_urls( $el->getAttribute( 'style' ), $base ) );
			}
		}
	}

	/**
	 * Same-page links ("#features") in the site's page-level menus, in order.
	 *
	 * @param DOMXPath $xpath    XPath.
	 * @param string   $base     Base URL.
	 * @param string   $page_url URL of the page.
	 * @return array[] Each ['id' => …, 'label' => …].
	 */
	private function collect_menu_links( DOMXPath $xpath, $base, $page_url ) {
		$outside = 'not(ancestor-or-self::main) and not(ancestor-or-self::article) and not(ancestor-or-self::*[@role="main"])';
		$query   = '//*[(self::header or self::nav or @role="navigation" or @role="banner") and ' . $outside . ']//a[@href]';
		$links   = array();
		foreach ( $xpath->query( $query ) as $a ) {
			/** @var DOMElement $a */
			$href = trim( $a->getAttribute( 'href' ) );
			$frag = '' !== $href && '#' === $href[0] ? $href : IGP_Url::same_document_fragment( IGP_Url::resolve( $href, $base ), $page_url );
			if ( null === $frag || strlen( $frag ) < 2 ) {
				continue;
			}
			$id    = rawurldecode( substr( $frag, 1 ) );
			$label = self::label( $a->textContent );
			if ( '' !== $label && ! isset( $links[ $id ] ) ) {
				$links[ $id ] = array(
					'id'    => $id,
					'label' => $label,
				);
			}
		}
		return array_values( $links );
	}

	/**
	 * Section menu items whose targets exist in the content.
	 *
	 * @param DOMXPath   $xpath      XPath.
	 * @param DOMElement $content    Content element (already cleaned).
	 * @param string     $mode       "auto", "menu" or "headings".
	 * @param array[]    $menu_links Links collected from the site menu.
	 * @return array[]
	 */
	private function build_menu( DOMXPath $xpath, DOMElement $content, $mode, array $menu_links ) {
		$items = array();
		if ( 'headings' !== $mode ) {
			foreach ( $menu_links as $link ) {
				if ( $this->has_target( $xpath, $content, $link['id'] ) ) {
					$items[] = $link;
				}
			}
		}
		if ( 'headings' === $mode || ( 'auto' === $mode && count( $items ) < 2 ) ) {
			$items = $this->heading_items( $xpath, $content );
		}
		return $items;
	}

	/**
	 * Whether the content has an element with this id (or an <a name>).
	 *
	 * @param DOMXPath   $xpath   XPath.
	 * @param DOMElement $content Content element.
	 * @param string     $id      Id.
	 * @return bool
	 */
	private function has_target( DOMXPath $xpath, DOMElement $content, $id ) {
		if ( $content->getAttribute( 'id' ) === $id ) {
			return true;
		}
		$quoted = false === strpos( $id, '"' ) ? '"' . $id . '"' : "'" . str_replace( "'", '', $id ) . "'";
		return $xpath->query( './/*[@id=' . $quoted . '] | .//a[@name=' . $quoted . ']', $content )->length > 0;
	}

	/**
	 * Menu items from the content's h2 headings, giving them ids where missing.
	 *
	 * @param DOMXPath   $xpath   XPath.
	 * @param DOMElement $content Content element.
	 * @return array[]
	 */
	private function heading_items( DOMXPath $xpath, DOMElement $content ) {
		$used = array();
		foreach ( $xpath->query( './/*[@id]', $content ) as $el ) {
			$used[ $el->getAttribute( 'id' ) ] = true;
		}

		$items = array();
		foreach ( $xpath->query( './/h2', $content ) as $h ) {
			/** @var DOMElement $h */
			$label = self::label( $h->textContent );
			if ( '' === $label ) {
				continue;
			}
			$id = $h->getAttribute( 'id' );
			if ( '' === $id ) {
				$slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $label ) ), '-' );
				$slug = 'igp-' . ( '' === $slug ? 'section' : $slug );
				$id   = $slug;
				for ( $n = 2; isset( $used[ $id ] ); $n++ ) {
					$id = $slug . '-' . $n;
				}
				$h->setAttribute( 'id', $id );
				$used[ $id ] = true;
			}
			$items[] = array(
				'id'    => $id,
				'label' => $label,
			);
		}
		return $items;
	}

	/**
	 * Menu label from element text: whitespace collapsed, at most 60 characters.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function label( $text ) {
		$text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 60 ) {
			$text = rtrim( mb_substr( $text, 0, 59 ) ) . '…';
		}
		return $text;
	}

	/**
	 * Whether one node contains another.
	 *
	 * @param DOMNode $outer Outer node.
	 * @param DOMNode $inner Inner node.
	 * @return bool
	 */
	private static function contains( DOMNode $outer, DOMNode $inner ) {
		for ( $n = $inner->parentNode; $n; $n = $n->parentNode ) {
			if ( $n->isSameNode( $outer ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Convert a simple CSS selector to XPath.
	 *
	 * Supports type, #id and .class selectors, compounds of them (div.box#a), the
	 * universal selector and the descendant combinator (main .content). Returns
	 * null for anything else.
	 *
	 * @param string $selector Selector.
	 * @return string|null XPath starting with "//".
	 */
	public static function selector_to_xpath( $selector ) {
		$selector = trim( (string) $selector );
		if ( '' === $selector ) {
			return null;
		}
		$xp = '';
		foreach ( preg_split( '/\s+/', $selector ) as $part ) {
			if ( ! preg_match( '/^([a-zA-Z][\w-]*|\*)?((?:[#.][\w-]+)*)$/', $part, $m ) || '' === $m[0] ) {
				return null;
			}
			$tag  = '' !== $m[1] ? strtolower( $m[1] ) : '*';
			$cond = array();
			if ( '' !== $m[2] && preg_match_all( '/([#.])([\w-]+)/', $m[2], $bits, PREG_SET_ORDER ) ) {
				foreach ( $bits as $bit ) {
					$cond[] = '#' === $bit[1]
						? '@id="' . $bit[2] . '"'
						: 'contains(concat(" ", normalize-space(@class), " "), " ' . $bit[2] . ' ")';
				}
			}
			$xp .= '//' . $tag . ( $cond ? '[' . implode( ' and ', $cond ) . ']' : '' );
		}
		return $xp;
	}

	/**
	 * Split a comma-separated selector list.
	 *
	 * @param string $list List.
	 * @return string[]
	 */
	private static function split_list( $list ) {
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $list ) ), 'strlen' ) );
	}
}
