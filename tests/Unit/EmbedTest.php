<?php
/**
 * Markup of the Isolated and Blended inline engines (with small WordPress stubs).
 */

use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
	function esc_url( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
	function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
	function wp_json_encode( $v ) { return json_encode( $v ); }
	function get_option( $name, $default = false ) { return $GLOBALS['igp_test_options'][ $name ] ?? $default; }
	function __( $s ) { return $s; }
	function sanitize_hex_color( $c ) { return preg_match( '/^#[0-9a-f]{3,6}$/i', $c ) ? $c : ''; }
}

require_once dirname( __DIR__, 2 ) . '/includes/class-igp-settings.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-igp-embed.php';

class EmbedTest extends TestCase {

	private function call( $method, ...$args ) {
		$m = new ReflectionMethod( 'IGP_Embed', $method );
		$m->setAccessible( true );
		return $m->invoke( null, ...$args );
	}

	private function source( array $extra = array() ) {
		return array_merge(
			array(
				'id'           => 7,
				'title'        => 'Demo',
				'blend'        => 'balanced',
				'section_menu' => 'off',
			),
			$extra
		);
	}

	private function data() {
		$s = IGP_Inline_Renderer::SCOPE;
		return array(
			'html'        => '<h1 id="a">Hi</h1>',
			'css'         => "@font-face{font-family:Inter;src:url(x.woff2)}\n{$s}{font-family:Inter, sans-serif;color:#eee}\n{$s} .card{padding:1rem}",
			'imports'     => array( 'https://fonts.googleapis.com/css2?family=Inter' ),
			'scripts'     => array(),
			'menu'        => array(),
			'body_class'  => 'dark',
			'tailwind'    => false,
			'has_scripts' => false,
			'error'       => '',
		);
	}

	protected function setUp(): void {
		$GLOBALS['igp_test_options'] = array();
	}

	public function test_shadow_markup() {
		$out = $this->call( 'shadow', $this->source(), $this->data(), '' );
		$this->assertStringContainsString( '<template shadowrootmode="open">', $out );
		$this->assertStringContainsString( 'class="igp-root dark"', $out );
		$this->assertStringContainsString( '.igp-root .card{padding:1rem}', $out );
		$this->assertStringNotContainsString( IGP_Inline_Renderer::SCOPE, $out );
		$this->assertStringContainsString( 'data-igp-blend="balanced"', $out );
		// Fonts are declared outside the shadow root.
		$this->assertMatchesRegularExpression( '#<style class="igp-fonts">@font-face\{font-family:Inter;src:url\(x\.woff2\)\}</style>.*<template#s', $out );
		$this->assertSame( 1, substr_count( $out, '@font-face' ) );
		// Balanced: the site's font becomes the theme's, with the site's as fallback.
		$this->assertStringContainsString( 'font-family:var(--igp-font, Inter, sans-serif)', $out );
		$this->assertStringContainsString( '<link rel="stylesheet" class="igp-font-link" href="https://fonts.googleapis.com/css2?family=Inter">', $out );
	}

	public function test_original_keeps_fonts() {
		$out = $this->call( 'shadow', $this->source( array( 'blend' => 'original' ) ), $this->data(), '' );
		$this->assertStringContainsString( '.igp-root{font-family:Inter, sans-serif;color:#eee}', $out );
		$this->assertStringNotContainsString( '--igp-font', $out );
	}

	public function test_inline_scopes_to_wrapper() {
		$out = $this->call( 'inline', $this->source( array( 'blend' => 'theme' ) ), $this->data(), 'extra' );
		$this->assertStringContainsString( '.igp-embed-7 .card{padding:1rem}', $out );
		$this->assertStringContainsString( 'class="igp-embed igp-embed--inline igp-embed-7 dark extra"', $out );
		$this->assertStringContainsString( '.igp-embed-7{color:var(--igp-text,inherit) !important', $out );
		$this->assertStringNotContainsString( '<template', $out );
	}

	public function test_original_inline_undoes_theme_text_rules_before_site_css() {
		$out   = $this->call( 'inline', $this->source( array( 'blend' => 'original' ) ), $this->data(), '' );
		$reset = strpos( $out, '.igp-embed-7 :is(h1,h2,h3,h4,h5,h6,p,a,li,blockquote,th,td){color:revert;font-family:revert' );
		$this->assertNotFalse( $reset );
		$this->assertLessThan( strpos( $out, '.igp-embed-7 .card{padding:1rem}' ), $reset );

		$themed = $this->call( 'inline', $this->source( array( 'blend' => 'theme' ) ), $this->data(), '' );
		$this->assertStringNotContainsString( 'color:revert', $themed );
	}

	public function test_shown_site_menu_kept_in_view_when_asked() {
		$source = $this->source( array( 'site_nav' => 'show', 'hide_chrome' => false, 'sticky_header' => true ) );
		$this->assertTrue( IGP_Embed::sticky_shown_nav( $source ) );
		$this->assertStringContainsString( 'igp-site-nav-host', $this->call( 'inline', $source, $this->data(), '' ) );

		$plain = $this->source( array( 'site_nav' => 'show', 'hide_chrome' => false ) );
		$this->assertFalse( IGP_Embed::sticky_shown_nav( $plain ) );
		$this->assertStringNotContainsString( 'igp-site-nav-host', $this->call( 'inline', $plain, $this->data(), '' ) );
	}

	public function test_fixed_theme_values_on_wrapper() {
		$GLOBALS['igp_test_options']['igp_settings'] = array(
			'bridge_font' => 'Georgia, serif',
			'bridge_link' => '#ff0000',
		);
		$out = $this->call( 'shadow', $this->source(), $this->data(), '' );
		$this->assertStringContainsString( 'style="--igp-font:Georgia, serif;--igp-link:#ff0000;"', $out );
	}

	public function test_default_blend_from_settings() {
		$GLOBALS['igp_test_options']['igp_settings'] = array( 'default_blend' => 'theme' );
		$this->assertSame( 'theme', IGP_Embed::blend( array( 'blend' => 'default' ) ) );
		$this->assertSame( 'original', IGP_Embed::blend( array( 'blend' => 'original' ) ) );
		$GLOBALS['igp_test_options']['igp_settings'] = array();
		$this->assertSame( 'balanced', IGP_Embed::blend( array( 'blend' => 'default' ) ) );
	}
}
