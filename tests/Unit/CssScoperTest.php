<?php
use PHPUnit\Framework\TestCase;

class CssScoperTest extends TestCase {

	private function scope( $css ) {
		$s = new IGP_Css_Scoper( '.igp-embed-3' );
		return trim( preg_replace( '/\s+/', ' ', $s->scope( $css ) ) );
	}

	/**
	 * @dataProvider selector_cases
	 */
	public function test_selectors( $selector, $expected ) {
		$s = new IGP_Css_Scoper( '.igp-embed-3' );
		$this->assertSame( $expected, $s->scope_selector( $selector ) );
	}

	public function selector_cases() {
		return array(
			'class'             => array( '.hero', '.igp-embed-3 .hero' ),
			'element'           => array( 'h1', '.igp-embed-3 h1' ),
			'body'              => array( 'body', '.igp-embed-3' ),
			'html'              => array( 'html', '.igp-embed-3' ),
			':root'             => array( ':root', '.igp-embed-3' ),
			'html body'         => array( 'html body', '.igp-embed-3' ),
			'html > body .x'    => array( 'html > body .x', '.igp-embed-3 .x' ),
			'html descendant'   => array( 'html .x', '.igp-embed-3 .x' ),
			'html class'        => array( 'html.light .x', '.igp-embed-3.light .x' ),
			'html attribute'    => array( 'html[data-theme="dark"] .x', '.igp-embed-3[data-theme="dark"] .x' ),
			'root and body'     => array( ':root.dark body.home .x', '.igp-embed-3.dark.home .x' ),
			'body class'        => array( 'body.dark .card', '.igp-embed-3.dark .card' ),
			'body child'        => array( 'body > header', '.igp-embed-3 > header' ),
			'body pseudo'       => array( 'body::before', '.igp-embed-3::before' ),
			'not body'          => array( 'bodyx', '.igp-embed-3 bodyx' ),
			'not html'          => array( 'html-foo', '.igp-embed-3 html-foo' ),
			'universal'         => array( '*', '.igp-embed-3 *' ),
			'attribute'         => array( '[data-theme="dark"] a', '.igp-embed-3 [data-theme="dark"] a' ),
		);
	}

	public function test_selector_list_and_is() {
		$s = new IGP_Css_Scoper( '.s' );
		$this->assertSame( '.s a, .s :is(h1, h2) span', $s->scope_selector_list( 'a, :is(h1, h2) span' ) );
	}

	public function test_rules_media_and_keyframes() {
		$css = '/* c */ body{margin:0} @media (max-width:600px){ .a, .b{color:red} } @keyframes spin{from{transform:rotate(0)} to{transform:rotate(360deg)}} @font-face{font-family:X;src:url(x.woff)}';
		$out = $this->scope( $css );
		$this->assertStringContainsString( '.igp-embed-3 {margin:0}', $out );
		$this->assertStringContainsString( '@media (max-width:600px) { .igp-embed-3 .a, .igp-embed-3 .b {color:red} }', $out );
		$this->assertStringContainsString( '@keyframes spin {from{transform:rotate(0)} to{transform:rotate(360deg)}}', $out );
		$this->assertStringContainsString( '@font-face {font-family:X;src:url(x.woff)}', $out );
		$this->assertStringNotContainsString( '/* c */', $out );
	}

	public function test_imports_are_collected_and_charset_dropped() {
		$s   = new IGP_Css_Scoper( '.s' );
		$out = $s->scope( '@charset "utf-8"; @import url("https://fonts.googleapis.com/css2?family=Inter"); @import \'local.css\' screen; p{x:y}' );
		$this->assertSame( array( 'https://fonts.googleapis.com/css2?family=Inter', 'local.css' ), $s->imports );
		$this->assertStringNotContainsString( '@charset', $out );
		$this->assertStringNotContainsString( '@import', $out );
		$this->assertStringContainsString( '.s p {x:y}', $out );
	}

	public function test_strings_with_braces() {
		$out = $this->scope( '.a::after{content:"}{;"} .b{color:blue}' );
		$this->assertStringContainsString( '.igp-embed-3 .a::after {content:"}{;"}', $out );
		$this->assertStringContainsString( '.igp-embed-3 .b {color:blue}', $out );
	}

	public function test_nested_supports_in_media() {
		$out = $this->scope( '@media screen{@supports (display:grid){.g{display:grid}}}' );
		$this->assertStringContainsString( '@supports (display:grid) { .igp-embed-3 .g {display:grid}', $out );
	}

	public function test_custom_properties_on_root() {
		$out = $this->scope( ':root{--brand:#123} a{color:var(--brand)}' );
		$this->assertStringContainsString( '.igp-embed-3 {--brand:#123}', $out );
	}
}
