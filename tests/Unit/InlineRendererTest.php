<?php
use PHPUnit\Framework\TestCase;

class InlineRendererTest extends TestCase {

	private $page = <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Example Project</title>
  <link rel="stylesheet" href="css/site.css">
  <link rel="icon" href="favicon.ico">
  <style>body{background:#000;color:#fff} .hero{padding:2rem}</style>
  <script src="js/app.js"></script>
</head>
<body>
  <nav class="site-nav"><a href="/">Home</a></nav>
  <main id="content">
    <section class="hero" onclick="track()">
      <h1>Example Project — café ✓</h1>
      <img src="img/shot.png" srcset="img/shot.png 1x, img/shot@2x.png 2x" alt="">
      <a href="docs/">Docs</a> <a href="#install">Install</a> <a href="javascript:evil()">x</a>
      <div style="background:url(img/bg.jpg)"></div>
      <style>.inside{color:red}</style>
      <script>inline()</script>
    </section>
  </main>
  <footer>Footer</footer>
  <script type="application/ld+json">{"a":1}</script>
  <script>window.ready = true;</script>
</body>
</html>
HTML;

	private function renderer( array $opts = array(), $sheets = array() ) {
		$fetch = function ( $url ) use ( $sheets ) {
			return isset( $sheets[ $url ] ) ? array( 'body' => $sheets[ $url ], 'url' => $url ) : null;
		};
		return new IGP_Inline_Renderer( array_merge( array( 'scope' => '.igp-embed-1' ), $opts ), $fetch );
	}

	public function test_default_picks_main_and_cleans_it() {
		$r = $this->renderer(
			array(),
			array(
				'https://example.github.io/css/site.css'  => '@import "base.css"; @import url("https://fonts.googleapis.com/css2?family=Inter"); .card{background:url(../img/c.png)}',
				'https://example.github.io/css/base.css' => '.base{color:red} @import "deeper.css";',
			)
		)->render( $this->page, 'https://example.github.io/' );

		$this->assertSame( '', $r['error'] );
		$html = $r['html'];

		$this->assertStringStartsWith( '<main id="content">', $html );
		$this->assertStringNotContainsString( 'site-nav', $html );
		$this->assertStringNotContainsString( 'Footer', $html );
		$this->assertStringContainsString( 'café ✓', $html );

		// Links and images.
		$this->assertStringContainsString( 'src="https://example.github.io/img/shot.png"', $html );
		$this->assertStringContainsString( 'https://example.github.io/img/shot@2x.png 2x', $html );
		$this->assertStringContainsString( 'href="https://example.github.io/docs/"', $html );
		$this->assertStringContainsString( 'href="#install"', $html );
		// PHP 8.3 writes the quotes in a style attribute as &quot;, PHP 8.4+ as ". Same HTML either way.
		$this->assertStringContainsString( 'background:url("https://example.github.io/img/bg.jpg")', html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$this->assertStringNotContainsString( 'javascript:', $html );

		// No scripts, no event handlers, no style elements in the content.
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'onclick', $html );
		$this->assertStringNotContainsString( '<style', $html );
		$this->assertSame( array(), $r['scripts'] );

		// CSS: linked sheet first, then <style> blocks, all scoped.
		$this->assertStringContainsString( '.igp-embed-1 .card {background:url("https://example.github.io/img/c.png")}', $r['css'] );
		$this->assertStringContainsString( '.igp-embed-1 {background:#000;color:#fff}', $r['css'] );
		$this->assertStringContainsString( '.igp-embed-1 .inside {color:red}', $r['css'] );
		$this->assertLessThan( strpos( $r['css'], '.hero' ), strpos( $r['css'], '.card' ) );
		// Imported stylesheets are fetched and scoped (before the importing sheet);
		// web font services stay links.
		$this->assertStringContainsString( '.igp-embed-1 .base {color:red}', $r['css'] );
		$this->assertLessThan( strpos( $r['css'], '.card' ), strpos( $r['css'], '.base' ) );
		$this->assertSame( array( 'https://fonts.googleapis.com/css2?family=Inter' ), $r['imports'] );
		$this->assertTrue( $r['has_scripts'] );
	}

	public function test_selector_and_exclude() {
		$r = $this->renderer( array( 'selector' => 'body', 'exclude' => 'nav, footer, .hero img' ) )
			->render( $this->page, 'https://example.github.io/' );
		$this->assertSame( '', $r['error'] );
		$this->assertStringContainsString( '<main id="content">', $r['html'] );
		$this->assertStringNotContainsString( '<nav', $r['html'] );
		$this->assertStringNotContainsString( 'Footer', $r['html'] );
		$this->assertStringNotContainsString( '<img', $r['html'] );
	}

	public function test_site_menu_removed() {
		$html = '<html><body><header class="top"><nav><a href="/">Home</a></nav></header>'
			. '<div class="page"><article><header><h2>Post title</h2></header><nav class="toc">TOC</nav><p>Text</p></article></div>'
			. '<div role="navigation">Side menu</div><footer>Footer</footer></body></html>';

		// Whole body, option on (default): page-level header, menus and footer go,
		// the header and table of contents inside <article> stay.
		$r = $this->renderer( array( 'selector' => 'body' ) )->render( $html, 'https://x.io/' );
		$this->assertStringNotContainsString( 'class="top"', $r['html'] );
		$this->assertStringNotContainsString( 'Home', $r['html'] );
		$this->assertStringNotContainsString( 'Side menu', $r['html'] );
		$this->assertStringNotContainsString( 'Footer', $r['html'] );
		$this->assertStringContainsString( 'Post title', $r['html'] );
		$this->assertStringContainsString( 'TOC', $r['html'] );

		// Option off: everything stays.
		$r = $this->renderer( array( 'selector' => 'body', 'hide_chrome' => false ) )->render( $html, 'https://x.io/' );
		$this->assertStringContainsString( 'Home', $r['html'] );
		$this->assertStringContainsString( 'Footer', $r['html'] );
	}

	public function test_section_menu_from_site_menu() {
		$html = '<html><body><header><nav>'
			. '<a href="#features">Features</a><a href="index.html#install">Install</a>'
			. '<a href="https://x.io/#faq">FAQ</a><a href="other.html">Other</a><a href="#missing">Gone</a>'
			. '</nav></header><main><section id="features"><h2>Features</h2></section>'
			. '<section id="install"><h2>Install</h2><a href="index.html#features">back</a></section>'
			. '<a name="faq"></a></main></body></html>';

		$r = $this->renderer( array( 'section_menu' => 'auto' ) )->render( $html, 'https://x.io/' );
		$this->assertSame(
			array(
				array( 'id' => 'features', 'label' => 'Features' ),
				array( 'id' => 'install', 'label' => 'Install' ),
				array( 'id' => 'faq', 'label' => 'FAQ' ),
			),
			$r['menu']
		);
		// Same-page links in the content scroll on the WordPress page.
		$this->assertStringContainsString( 'href="#features">back', $r['html'] );

		$r = $this->renderer()->render( $html, 'https://x.io/' );
		$this->assertSame( array(), $r['menu'] );
	}

	public function test_section_menu_from_headings() {
		$html = '<html><body><main><h2 id="a">Already named</h2><h2>Get   started</h2><h2>Get started</h2><h3>Small</h3></main></body></html>';
		$r    = $this->renderer( array( 'section_menu' => 'auto' ) )->render( $html, 'https://x.io/' );
		$this->assertSame(
			array(
				array( 'id' => 'a', 'label' => 'Already named' ),
				array( 'id' => 'igp-get-started', 'label' => 'Get started' ),
				array( 'id' => 'igp-get-started-2', 'label' => 'Get started' ),
			),
			$r['menu']
		);
		$this->assertStringContainsString( '<h2 id="igp-get-started">', $r['html'] );
	}

	public function test_missing_selector_is_an_error() {
		$r = $this->renderer( array( 'selector' => '#nope' ) )->render( $this->page, 'https://example.github.io/' );
		$this->assertSame( '', $r['html'] );
		$this->assertStringContainsString( '#nope', $r['error'] );
	}

	public function test_styles_none() {
		$r = $this->renderer( array( 'styles' => 'none' ) )->render( $this->page, 'https://example.github.io/' );
		$this->assertSame( '', $r['css'] );
		$this->assertSame( array(), $r['imports'] );
	}

	public function test_scripts_kept_in_order_when_allowed() {
		$r = $this->renderer( array( 'scripts' => true ) )->render( $this->page, 'https://example.github.io/app/' );
		$this->assertSame(
			array(
				array( 'module' => false, 'src' => 'https://example.github.io/app/js/app.js' ),
				array( 'module' => false, 'code' => 'inline()' ),
				array( 'module' => false, 'code' => 'window.ready = true;' ),
			),
			$r['scripts']
		);
		$this->assertStringContainsString( 'onclick="track()"', $r['html'] );
		$this->assertStringNotContainsString( '<script', $r['html'] );
	}

	public function test_base_href() {
		$html = '<html><head><base href="https://user.github.io/repo/"></head><body><img src="a.png"></body></html>';
		$r    = $this->renderer()->render( $html, 'https://user.github.io/repo/sub/page.html' );
		$this->assertStringContainsString( 'https://user.github.io/repo/a.png', $r['html'] );
	}

	public function test_empty_page() {
		$r = $this->renderer()->render( '', 'https://x.io/' );
		$this->assertNotSame( '', $r['error'] );
	}

	public function test_selector_to_xpath() {
		$this->assertSame( '//main', IGP_Inline_Renderer::selector_to_xpath( 'main' ) );
		$this->assertSame( '//*[@id="content"]', IGP_Inline_Renderer::selector_to_xpath( '#content' ) );
		$this->assertSame(
			'//div[contains(concat(" ", normalize-space(@class), " "), " a ") and @id="b"]//p',
			IGP_Inline_Renderer::selector_to_xpath( 'div.a#b p' )
		);
		$this->assertNull( IGP_Inline_Renderer::selector_to_xpath( 'a > b' ) );
		$this->assertNull( IGP_Inline_Renderer::selector_to_xpath( '[x]' ) );
	}

	public function test_hero_header_stays_site_header_goes() {
		$html = '<body><header class="site"><a href="/">Logo</a><nav><a href="#a">A</a></nav></header>'
			. '<nav class="top"><a href="#b">B</a></nav>'
			. '<header class="hero"><h1>Big title</h1><p>Intro</p></header>'
			. '<section id="a">Content</section><footer>Foot</footer></body>';
		$r    = $this->renderer( array( 'selector' => 'body' ) )->render( $html, 'https://x.io/' );
		$this->assertStringNotContainsString( 'Logo', $r['html'] );
		$this->assertStringNotContainsString( 'class="top"', $r['html'] );
		$this->assertStringContainsString( 'Big title', $r['html'] );
		$this->assertStringContainsString( 'Content', $r['html'] );
		$this->assertStringNotContainsString( 'Foot', $r['html'] );
	}

	public function test_site_menu_bar_kept_as_section_menu() {
		$html = '<body><nav class="bar"><a href="#a">A</a><a href="#b">B</a></nav>'
			. '<header class="hero"><h1>Big</h1></header>'
			. '<main><section id="a">One</section><section id="b">Two</section></main><footer>Foot</footer></body>';
		$r    = $this->renderer( array( 'selector' => 'body', 'keep_site_nav' => true ) )->render( $html, 'https://x.io/' );
		$this->assertStringContainsString( 'data-igp-site-nav="1"', $r['html'] );
		$this->assertStringContainsString( 'href="#a"', $r['html'] );
		$this->assertStringContainsString( 'Big', $r['html'] );
		$this->assertStringNotContainsString( 'Foot', $r['html'] );

		$r = $this->renderer( array( 'selector' => 'body' ) )->render( $html, 'https://x.io/' );
		$this->assertStringNotContainsString( 'class="bar"', $r['html'] );
	}

	public function test_site_menu_bar_marked_when_shown_and_sticky() {
		$html = '<body><nav class="bar"><a href="#a">A</a></nav><main><section id="a">One</section></main><footer>Foot</footer></body>';
		$r    = $this->renderer( array( 'selector' => 'body', 'hide_chrome' => false, 'mark_site_nav' => true ) )->render( $html, 'https://x.io/' );
		$this->assertStringContainsString( '<nav class="bar" data-igp-site-nav="1">', $r['html'] );
		$this->assertStringContainsString( 'Foot', $r['html'] );

		$r = $this->renderer( array( 'selector' => 'body', 'hide_chrome' => false ) )->render( $html, 'https://x.io/' );
		$this->assertStringNotContainsString( 'data-igp-site-nav', $r['html'] );
	}

	public function test_site_menu_bar_outside_main_kept() {
		$html = '<body><header class="top"><nav><a href="#a">A</a></nav></header>'
			. '<main><section id="a"><h1>Title</h1>One</section></main><footer>Foot</footer></body>';
		$r    = $this->renderer( array( 'keep_site_nav' => true ) )->render( $html, 'https://x.io/' );
		$this->assertStringContainsString( 'data-igp-site-nav="1"', $r['html'] );
		$this->assertStringContainsString( 'One', $r['html'] );
		$this->assertStringNotContainsString( 'Foot', $r['html'] );

		$r = $this->renderer( array( 'hide_chrome' => false ) )->render( $html, 'https://x.io/' );
		$this->assertStringContainsString( 'Foot', $r['html'] );

		$r = $this->renderer( array() )->render( $html, 'https://x.io/' );
		$this->assertStringNotContainsString( 'class="top"', $r['html'] );
		$this->assertStringContainsString( '<main>', $r['html'] );
	}
}
