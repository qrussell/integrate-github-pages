<?php
use PHPUnit\Framework\TestCase;

class ThemeBridgeTest extends TestCase {

	public function test_detect_fonts() {
		$css = ".s {color:#fff}\n.s {font-family: 'Inter', sans-serif; background:#000}\n.s h1, .s h2 {font-family:\"Silkscreen\",monospace}\n.s code {font-family: monospace}\n";
		$this->assertSame(
			array(
				'body'    => "'Inter', sans-serif",
				'heading' => "'Silkscreen', monospace",
			),
			IGP_Theme_Bridge::detect_fonts( $css, '.s' )
		);
	}

	public function test_detect_fonts_root_with_class_and_no_heading() {
		$fonts = IGP_Theme_Bridge::detect_fonts( '.s.dark {font-family:Roboto} .s .x h1 {font-family:Other}', '.s' );
		$this->assertSame( 'Roboto', $fonts['body'] );
		$this->assertSame( '', $fonts['heading'] );
	}

	public function test_swap_fonts_keeps_accent_fonts() {
		$css   = ".s {font-family: 'Inter', sans-serif}\n.s .lead {font-family:\"Inter\",sans-serif !important}\n.s h1, .s h2 {font-family:'Silkscreen', monospace}\n.s code {font-family: 'JetBrains Mono', monospace}";
		$fonts = IGP_Theme_Bridge::detect_fonts( $css, '.s' );
		$out   = IGP_Theme_Bridge::swap_fonts( $css, $fonts );

		$this->assertStringContainsString( ".s {font-family: var(--igp-font, 'Inter', sans-serif)}", $out );
		$this->assertStringContainsString( ".s .lead {font-family:var(--igp-font, 'Inter', sans-serif) !important}", $out );
		$this->assertStringContainsString( "font-family:var(--igp-heading-font, var(--igp-font, 'Silkscreen', monospace))", $out );
		$this->assertStringContainsString( "font-family: 'JetBrains Mono', monospace", $out );
	}

	public function test_level_css() {
		$none = array( 'body' => '', 'heading' => '' );
		$this->assertSame( '', IGP_Theme_Bridge::level_css( '.r', 'original', $none ) );

		$balanced = IGP_Theme_Bridge::level_css( '.r', 'balanced', $none );
		$this->assertStringContainsString( '.r{font-family:var(--igp-font,inherit)}', $balanced );
		$this->assertStringNotContainsString( 'color', $balanced );

		$has_fonts = IGP_Theme_Bridge::level_css( '.r', 'balanced', array( 'body' => 'Inter', 'heading' => 'X' ) );
		$this->assertSame( "\n", $has_fonts );

		$theme = IGP_Theme_Bridge::level_css( '.r', 'theme', $none );
		$this->assertStringContainsString( 'background:transparent !important', $theme );
		$this->assertStringContainsString( '.r a{color:var(--igp-link,inherit) !important}', $theme );
	}
}
