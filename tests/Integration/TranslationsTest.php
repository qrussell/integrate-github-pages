<?php
/**
 * The translations in languages/: every one complete and loadable, for the
 * PHP screens, the block editor and the Divi 5 module.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Translations.
 */
class TranslationsTest extends IGP_TestCase {

	const DOMAIN = 'integrate-github-pages';

	public function tear_down() {
		remove_all_filters( 'determine_locale' );
		unload_textdomain( self::DOMAIN );
		parent::tear_down();
	}

	/**
	 * The languages shipped with the plugin, and a text each one translates.
	 *
	 * @return array
	 */
	public static function locales() {
		return array(
			'Spanish' => array( 'es_ES', 'Páginas guardadas', 'Ajustes de GitHub Pages' ),
			'French'  => array( 'fr_FR', 'Pages enregistrées', 'Réglages de GitHub Pages' ),
			'German'  => array( 'de_DE', 'Gespeicherte Seiten', 'GitHub-Pages-Einstellungen' ),
		);
	}

	/**
	 * Load the plugin's translations as WordPress does for a site in $locale.
	 *
	 * @param string $locale Locale.
	 */
	private function use_locale( $locale ) {
		add_filter(
			'determine_locale',
			function () use ( $locale ) {
				return $locale;
			}
		);
		unload_textdomain( self::DOMAIN );
		load_textdomain( self::DOMAIN, IGP_DIR . 'languages/' . self::DOMAIN . '-' . $locale . '.mo', $locale );
	}

	/**
	 * Every text of the template is translated, with the same placeholders.
	 *
	 * @dataProvider locales
	 *
	 * @param string $locale Locale.
	 */
	public function test_translation_is_complete( $locale ) {
		require_once ABSPATH . WPINC . '/pomo/po.php';
		$template = new PO();
		$this->assertTrue( $template->import_from_file( IGP_DIR . 'languages/' . self::DOMAIN . '.pot' ) );
		$mo = new MO();
		$this->assertTrue( $mo->import_from_file( IGP_DIR . 'languages/' . self::DOMAIN . '-' . $locale . '.mo' ), 'The .mo file is missing; run bin/update-translations.sh.' );

		$json = json_decode( (string) file_get_contents( IGP_DIR . 'languages/' . self::DOMAIN . '-' . $locale . '-' . md5( 'assets/js/igp-block.js' ) . '.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$this->assertIsArray( $json, 'The block editor translation is missing; run bin/update-translations.sh.' );
		$js = $json['locale_data']['messages'];

		$this->assertNotEmpty( $template->entries );
		foreach ( $template->entries as $key => $entry ) {
			$in_php = (bool) preg_grep( '/\.php(:\d+)?$/', $entry->references );
			// Texts used only by JavaScript are in the .json file, not the .mo file.
			if ( ! $in_php ) {
				$this->assertArrayHasKey( $key, $js, "$locale has no block editor translation for: {$entry->singular}" );
				$translation = $js[ $key ][0];
			} else {
				$this->assertArrayHasKey( $key, $mo->entries, "$locale has no translation for: {$entry->singular}" );
				$translation = $mo->entries[ $key ]->translations[0];
			}
			$this->assertNotSame( '', $translation, "$locale has an empty translation for: {$entry->singular}" );
			preg_match_all( '/%(?:\d\$)?[sd]/', $entry->singular, $want );
			preg_match_all( '/%(?:\d\$)?[sd]/', $translation, $got );
			sort( $want[0] );
			sort( $got[0] );
			$this->assertSame( $want[0], $got[0], "$locale changes the placeholders of: {$entry->singular}" );
		}
	}

	/**
	 * The admin screens use the translation.
	 *
	 * @dataProvider locales
	 *
	 * @param string $locale   Locale.
	 * @param string $menu     "Saved pages" translated.
	 * @param string $settings "GitHub Pages settings" translated.
	 */
	public function test_php_texts_are_translated( $locale, $menu, $settings ) {
		$this->use_locale( $locale );
		$this->assertSame( $menu, __( 'Saved pages', 'integrate-github-pages' ) );
		$this->assertSame( $settings, __( 'GitHub Pages settings', 'integrate-github-pages' ) );
	}

	/**
	 * The block editor script loads its translations.
	 *
	 * @dataProvider locales
	 *
	 * @param string $locale Locale.
	 */
	public function test_block_editor_texts_are_translated( $locale ) {
		$script = wp_scripts()->registered['igp-block-editor'];
		$this->assertSame( self::DOMAIN, $script->textdomain );

		// WordPress finds the file by the script's path in the plugin folder.
		// The tests load the plugin from outside wp-content/plugins, so give
		// the script the address it has on a normal site.
		$script->src = plugins_url( 'integrate-github-pages/assets/js/igp-block.js' );

		$this->use_locale( $locale );
		$json = load_script_textdomain( 'igp-block-editor', self::DOMAIN, IGP_DIR . 'languages' );
		$this->assertIsString( $json, 'No JSON translation for assets/js/igp-block.js; run bin/update-translations.sh.' );
		$data = json_decode( $json, true );
		$this->assertArrayHasKey( 'Seamless iframe', $data['locale_data']['messages'] );
		$this->assertNotSame( 'Seamless iframe', $data['locale_data']['messages']['Seamless iframe'][0] );
	}

	/**
	 * The Divi 5 module's labels from module.json are translated.
	 */
	public function test_divi5_labels_are_translated() {
		$metadata = json_decode( (string) file_get_contents( IGP_DIR . 'includes/divi/modules-json/github-page/module.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		// In English nothing changes.
		$this->assertSame( $metadata, IGP_Divi5::translate_metadata( $metadata ) );

		$this->use_locale( 'de_DE' );
		$json = wp_json_encode( IGP_Divi5::translate_metadata( $metadata ) );
		$this->assertStringContainsString( '"label":"Gespeicherte Seite"', $json );
		$this->assertStringContainsString( '"label":"Nahtloses iframe"', $json );
		$this->assertStringContainsString( '"title":"GitHub-Seite"', $json );
		// Names Divi uses as keys stay as they are.
		$this->assertStringContainsString( '"name":"igp\/github-page"', $json );
		$this->assertStringNotContainsString( '"label":"Saved page"', $json );
	}
}
