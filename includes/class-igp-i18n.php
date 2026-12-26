<?php
/**
 * Translations: a site in a regional variant of a language the plugin ships,
 * such as Spanish (Argentina) or French (Canada), gets that language instead
 * of English.
 *
 * WordPress loads a translation only for the exact locale, so without this a
 * site in es_AR would stay in English although es_MX is included.
 *
 * @package IntegrateGitHubPages
 */

defined( 'ABSPATH' ) || exit;

/**
 * Translation fallbacks.
 */
class IGP_I18n {

	const DOMAIN = 'integrate-github-pages';

	/**
	 * For each language, the included translation that other variants use.
	 *
	 * @var string[]
	 */
	const FALLBACKS = array(
		'es' => 'es_MX',
		'pt' => 'pt_BR',
		'fr' => 'fr_FR',
		'de' => 'de_DE',
		'it' => 'it_IT',
		'nl' => 'nl_NL',
		'ja' => 'ja',
	);

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'load_textdomain_mofile', array( __CLASS__, 'translation_file' ), 10, 2 );
		add_filter( 'load_translation_file', array( __CLASS__, 'translation_file' ), 10, 2 );
		add_filter( 'load_script_translation_file', array( __CLASS__, 'script_translation_file' ), 10, 3 );
	}

	/**
	 * The included locale to use for $locale, or '' when there is none.
	 *
	 * @param string $locale Locale, such as es_AR or de_DE_formal.
	 * @return string
	 */
	public static function fallback_locale( $locale ) {
		$parts = explode( '_', (string) $locale );
		$lang  = strtolower( $parts[0] );
		if ( ! isset( self::FALLBACKS[ $lang ] ) || self::FALLBACKS[ $lang ] === $locale ) {
			return '';
		}
		return self::FALLBACKS[ $lang ];
	}

	/**
	 * The plugin's .mo (or .l10n.php) file for the site's locale, or for its
	 * fallback when the plugin has no file for that exact locale.
	 *
	 * @param string $file   Translation file WordPress is about to load.
	 * @param string $domain Text domain.
	 * @return string
	 */
	public static function translation_file( $file, $domain ) {
		return self::swap( $file, $domain, '/^(integrate-github-pages-)([A-Za-z_]+)(\.l10n\.php|\.mo)$/' );
	}

	/**
	 * The same for the block editor's .json files.
	 *
	 * @param string|false $file   Translation file WordPress is about to load.
	 * @param string       $handle Script handle.
	 * @param string       $domain Text domain.
	 * @return string|false
	 */
	public static function script_translation_file( $file, $handle, $domain ) {
		unset( $handle );
		return self::swap( $file, $domain, '/^(integrate-github-pages-)([A-Za-z_]+)(-[0-9a-f]{32}\.json)$/' );
	}

	/**
	 * Swap the locale in a missing translation file of the plugin's own
	 * languages/ folder for its fallback, when that file exists.
	 *
	 * @param string|false $file    Translation file.
	 * @param string       $domain  Text domain.
	 * @param string       $pattern File name: prefix, locale, rest.
	 * @return string|false
	 */
	private static function swap( $file, $domain, $pattern ) {
		if ( self::DOMAIN !== $domain || ! is_string( $file ) || '' === $file || is_readable( $file ) ) {
			return $file;
		}
		$dir = wp_normalize_path( dirname( $file ) );
		if ( untrailingslashit( wp_normalize_path( IGP_DIR . 'languages' ) ) !== $dir ) {
			return $file;
		}
		if ( ! preg_match( $pattern, basename( $file ), $m ) ) {
			return $file;
		}
		$fallback = self::fallback_locale( $m[2] );
		if ( '' === $fallback ) {
			return $file;
		}
		$alt = $dir . '/' . $m[1] . $fallback . $m[3];
		return is_readable( $alt ) ? $alt : $file;
	}
}
