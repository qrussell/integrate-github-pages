<?php
use PHPUnit\Framework\TestCase;

class UrlTest extends TestCase {

	/**
	 * @dataProvider resolve_cases
	 */
	public function test_resolve( $ref, $base, $expected ) {
		$this->assertSame( $expected, IGP_Url::resolve( $ref, $base ) );
	}

	public function resolve_cases() {
		$base = 'https://user.github.io/project/docs/index.html';
		return array(
			'relative file'      => array( 'img/logo.png', $base, 'https://user.github.io/project/docs/img/logo.png' ),
			'dot slash'          => array( './a.css', $base, 'https://user.github.io/project/docs/a.css' ),
			'parent'             => array( '../assets/a.js', $base, 'https://user.github.io/project/assets/a.js' ),
			'too many parents'   => array( '../../../../x.png', $base, 'https://user.github.io/x.png' ),
			'root relative'      => array( '/favicon.ico', $base, 'https://user.github.io/favicon.ico' ),
			'protocol relative'  => array( '//cdn.example.com/a.js', $base, 'https://cdn.example.com/a.js' ),
			'absolute'           => array( 'https://example.com/a', $base, 'https://example.com/a' ),
			'fragment kept'      => array( '#features', $base, '#features' ),
			'query'              => array( '?page=2', $base, 'https://user.github.io/project/docs/index.html?page=2' ),
			'query and fragment' => array( 'a/../b.html?x=1#top', $base, 'https://user.github.io/project/docs/b.html?x=1#top' ),
			'mailto kept'        => array( 'mailto:me@example.com', $base, 'mailto:me@example.com' ),
			'javascript blocked' => array( 'javascript:alert(1)', $base, '#' ),
			'directory base'     => array( 'a.png', 'https://wemo.cielocloud.org/', 'https://wemo.cielocloud.org/a.png' ),
			'base without slash' => array( 'a.png', 'https://wemo.cielocloud.org', 'https://wemo.cielocloud.org/a.png' ),
			'port kept'          => array( '/a', 'http://localhost:8080/x/', 'http://localhost:8080/a' ),
		);
	}

	public function test_srcset() {
		$this->assertSame(
			'https://a.io/p/s.png 1x, https://a.io/l.png 2x',
			IGP_Url::resolve_srcset( 's.png 1x, /l.png 2x', 'https://a.io/p/' )
		);
	}

	public function test_css_urls() {
		$css = 'a{background:url(img/bg.png)} b{background:url("data:image/png;base64,xx")} c{src:url(\'../f.woff2\') format("woff2")}';
		$out = IGP_Url::resolve_css_urls( $css, 'https://a.io/site/css/main.css' );
		$this->assertStringContainsString( 'url("https://a.io/site/css/img/bg.png")', $out );
		$this->assertStringContainsString( 'url("data:image/png;base64,xx")', $out );
		$this->assertStringContainsString( 'url("https://a.io/site/f.woff2")', $out );
	}

	public function test_is_http() {
		$this->assertTrue( IGP_Url::is_http( 'https://x.github.io/' ) );
		$this->assertFalse( IGP_Url::is_http( 'ftp://x.io/' ) );
		$this->assertFalse( IGP_Url::is_http( '/relative' ) );
	}
}
