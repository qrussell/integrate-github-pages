<?php
/**
 * Mirror paths and rewriting.
 */

use PHPUnit\Framework\TestCase;

class MirrorRewriterTest extends TestCase {

	public function test_local_paths() {
		$this->assertSame( 'index.html', IGP_Mirror_Rewriter::local_path( 'https://x.org/', 'text/html' ) );
		$this->assertSame( 'app/index.html', IGP_Mirror_Rewriter::local_path( 'https://x.org/app/?a=1#b', 'text/html' ) );
		$this->assertSame( 'about.html', IGP_Mirror_Rewriter::local_path( 'https://x.org/about', 'text/html; charset=utf-8' ) );
		$this->assertSame( 'js/app.js', IGP_Mirror_Rewriter::local_path( 'https://x.org/js/app.js?v=3', 'text/javascript' ) );
		$this->assertSame( 'img/my_photo.png', IGP_Mirror_Rewriter::local_path( 'https://x.org/img/my%20photo.png', 'image/png' ) );
	}

	public function test_unsafe_paths_are_refused() {
		$this->assertNull( IGP_Mirror_Rewriter::local_path( 'https://x.org/shell.php', 'text/plain' ) );
		$this->assertNull( IGP_Mirror_Rewriter::local_path( 'https://x.org/.htaccess', 'text/plain' ) );
		$this->assertNull( IGP_Mirror_Rewriter::local_path( 'https://x.org/a/%2E%2E/b.js', 'text/javascript' ) );
		$this->assertNull( IGP_Mirror_Rewriter::local_path( 'https://x.org/.git/config', '' ) );
		// A PHP file served as HTML is saved as .html, never as .php.
		$this->assertSame( 'x.php.html', IGP_Mirror_Rewriter::local_path( 'https://x.org/x.php', 'text/html' ) );
	}

	public function test_relative() {
		$this->assertSame( 'js/app.js', IGP_Mirror_Rewriter::relative( 'index.html', 'js/app.js' ) );
		$this->assertSame( '../css/a.css', IGP_Mirror_Rewriter::relative( 'docs/index.html', 'css/a.css' ) );
		$this->assertSame( 'b.png', IGP_Mirror_Rewriter::relative( 'css/a.css', 'css/b.png' ) );
		$this->assertSame( '../../index.html', IGP_Mirror_Rewriter::relative( 'a/b/c.html', 'index.html' ) );
	}

	public function test_walk_html_collects_and_rewrites() {
		$html = '<html><head><link rel="stylesheet" href="/css/site.css"><style>.a{background:url(img/bg.png)}</style>'
			. '<script src="/js/app.js"></script><script>var u = "<a href=\'/x\'>";</script></head>'
			. '<body><a href="/about">About</a><a href="https://other.org/">Other</a><img src="logo.png" srcset="logo.png 1x, logo@2x.png 2x">'
			. '<!-- <img src="/hidden.png"> --><div style="background-image:url(\'/bg2.jpg\')"></div></body></html>';
		$found = array();
		$out   = IGP_Mirror_Rewriter::walk_html(
			$html,
			'https://x.org/',
			function ( $abs, $page ) use ( &$found ) {
				$found[] = array( $abs, $page );
				return 'https://other.org/' === $abs ? null : 'L:' . parse_url( $abs, PHP_URL_PATH );
			}
		);
		$urls = array_map( function ( $f ) { return $f[0] . ( $f[1] ? ' (page)' : '' ); }, $found );
		$this->assertContains( 'https://x.org/css/site.css', $urls );
		$this->assertContains( 'https://x.org/img/bg.png', $urls );
		$this->assertContains( 'https://x.org/js/app.js', $urls );
		$this->assertContains( 'https://x.org/about (page)', $urls );
		$this->assertContains( 'https://x.org/logo@2x.png', $urls );
		$this->assertContains( 'https://x.org/bg2.jpg', $urls );
		$this->assertNotContains( 'https://x.org/hidden.png', $urls );
		$this->assertNotContains( 'https://x.org/x (page)', $urls ); // Inside a script body.

		$this->assertStringContainsString( '<link rel="stylesheet" href="L:/css/site.css">', $out );
		$this->assertStringContainsString( 'url("L:/img/bg.png")', $out );
		$this->assertStringContainsString( 'srcset="L:/logo.png 1x, L:/logo@2x.png 2x"', $out );
		$this->assertStringContainsString( '<a href="https://other.org/">', $out );
		$this->assertStringContainsString( 'var u = "<a href=\'/x\'>";', $out );
		$this->assertStringContainsString( '<!-- <img src="/hidden.png"> -->', $out );
	}

	public function test_css_imports() {
		$out = IGP_Mirror_Rewriter::walk_css(
			'@import "base.css"; .x{background:url(../i.png)}',
			'https://x.org/css/site.css',
			function ( $abs ) {
				return basename( $abs );
			}
		);
		$this->assertSame( '@import "base.css"; .x{background:url("i.png")}', $out );
	}

	public function test_add_script() {
		$this->assertSame( '<body>x<script src="c.js" data-igp-child defer></script></body>', IGP_Mirror_Rewriter::add_script( '<body>x</body>', 'c.js' ) );
		$this->assertSame( '<p>x</p><script src="c.js" data-igp-child defer></script>', IGP_Mirror_Rewriter::add_script( '<p>x</p>', 'c.js' ) );
	}

	public function test_add_head_script() {
		$out = IGP_Mirror_Rewriter::add_head_script( '<html><head><title>x</title></head><body></body></html>', 'var a=1;' );
		$this->assertSame( '<html><head><script data-igp-head>var a=1;</script><title>x</title></head><body></body></html>', $out );
		$this->assertSame( $out, IGP_Mirror_Rewriter::add_head_script( $out, 'var a=1;' ) );
	}

	public function test_child_script_added_when_page_only_mentions_it() {
		$html = '<html><head></head><body><p>The plugin adds <code>igp-child.js</code> and data-igp-head.</p></body></html>';
		$out  = IGP_Mirror_Rewriter::add_script( $html, 'https://wp.test/igp-child.js?ver=1' );
		$this->assertStringContainsString( '<script src="https://wp.test/igp-child.js?ver=1" data-igp-child defer></script></body>', $out );
		$this->assertSame( $out, IGP_Mirror_Rewriter::add_script( $out, 'https://wp.test/igp-child.js?ver=1' ) );

		$head = IGP_Mirror_Rewriter::add_head_script( $html, 'var x=1;' );
		$this->assertStringContainsString( '<head><script data-igp-head>var x=1;</script>', $head );
		$this->assertSame( $head, IGP_Mirror_Rewriter::add_head_script( $head, 'var x=1;' ) );
	}
}
