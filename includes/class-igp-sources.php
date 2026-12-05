<?php
/**
 * Saved pages ("sources"): a private post type holding each GitHub Pages URL
 * and how it is shown.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saved pages.
 */
class IGP_Sources {

	const POST_TYPE = 'igp_source';

	/**
	 * Settings of a saved page and their defaults. Stored as post meta "_igp_<key>".
	 *
	 * @return array
	 */
	public static function defaults() {
		$global = IGP_Settings::get();
		return array(
			'url'           => '',
			'mode'          => 'auto',    // auto | shadow | inline | iframe | mirror.
			'blend'         => 'default', // default (the Settings page's choice) | original | balanced | theme.
			'selector'      => '',        // Content selector; '' = automatic.
			'exclude'       => '',        // Selectors to remove, e.g. ".banner".
			'hide_chrome'   => true,      // Remove the site's own header, menu and footer.
			'section_menu'  => 'off',   // off | auto | menu | headings.
			'sticky_menu'   => true,    // Keep the section menu visible while scrolling.
			'scroll_offset' => 0,       // Extra space above a section when scrolling to it, px.
			'menu_style'    => 'default', // default (the Settings page's choice) | theme | pills | tabs.
			'menu_accent'   => '',      // '' = the Settings page's colour.
			'menu_align'    => 'default', // default | left | center | right.
			'color_scheme'  => 'default', // default | site | auto | toggle | light | dark.
			'site_nav'      => 'hide',  // The site's own menu bar: hide | show | section (kept as the section menu).
			'sticky_header' => false,   // With show: keep the site's menu bar in view while scrolling.
			'styles'        => 'scoped',  // scoped | none.
			'scripts'       => false,     // Trust the site's scripts (Blended inline, Mirrored app).
			'cache_hours'   => (int) $global['cache_hours'],
			'height'        => (int) $global['iframe_height'],
			'auto_height'   => true,
		);
	}

	/**
	 * Register the post type.
	 */
	public static function register() {
		$caps = array();
		foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $cap ) {
			$caps[ $cap ] = 'manage_options';
		}

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'GitHub Pages', 'integrate-github-pages' ),
					'singular_name'      => __( 'GitHub Page', 'integrate-github-pages' ),
					'menu_name'          => __( 'GitHub Pages', 'integrate-github-pages' ),
					'all_items'          => __( 'Saved pages', 'integrate-github-pages' ),
					'add_new'            => __( 'Add page', 'integrate-github-pages' ),
					'add_new_item'       => __( 'Add GitHub Pages URL', 'integrate-github-pages' ),
					'edit_item'          => __( 'Edit GitHub Pages URL', 'integrate-github-pages' ),
					'new_item'           => __( 'New page', 'integrate-github-pages' ),
					'search_items'       => __( 'Search saved pages', 'integrate-github-pages' ),
					'not_found'          => __( 'No saved pages yet. Add a GitHub Pages URL to get a shortcode.', 'integrate-github-pages' ),
					'not_found_in_trash' => __( 'No saved pages in the trash.', 'integrate-github-pages' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-embed-generic',
				'menu_position'       => 81,
				'supports'            => array( 'title' ),
				'capabilities'        => $caps,
				'map_meta_cap'        => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
			)
		);
	}

	/**
	 * A saved page's settings, by id or slug.
	 *
	 * @param int|string $key Post id, or post slug.
	 * @return array|null Settings plus 'id', 'title' and 'slug'; null if not found or not published.
	 */
	public static function get( $key ) {
		$post = null;
		if ( is_numeric( $key ) ) {
			$post = get_post( (int) $key );
		} elseif ( is_string( $key ) && '' !== $key ) {
			$found = get_posts(
				array(
					'post_type'      => self::POST_TYPE,
					'name'           => sanitize_title( $key ),
					'posts_per_page' => 1,
					'post_status'    => 'publish',
				)
			);
			$post  = $found ? $found[0] : null;
		}

		if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}

		$settings = array();
		foreach ( self::defaults() as $name => $default ) {
			$value             = get_post_meta( $post->ID, '_igp_' . $name, true );
			$settings[ $name ] = '' === $value ? $default : self::cast( $name, $value );
		}

		$settings          = IGP_Embed::site_nav( $settings );
		$settings['id']    = $post->ID;
		$settings['title'] = get_the_title( $post );
		$settings['slug']  = $post->post_name;
		return $settings;
	}

	/**
	 * All published saved pages, for pickers in builders.
	 *
	 * @return array[] Each with 'id', 'title' and 'url'.
	 */
	public static function all() {
		$out = array();
		foreach ( get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		) as $post ) {
			$out[] = array(
				'id'    => $post->ID,
				'title' => get_the_title( $post ),
				'url'   => (string) get_post_meta( $post->ID, '_igp_url', true ),
			);
		}
		return $out;
	}

	/**
	 * Cast a stored meta value to its setting's type.
	 *
	 * @param string $name  Setting.
	 * @param mixed  $value Stored value.
	 * @return mixed
	 */
	public static function cast( $name, $value ) {
		$defaults = array(
			'url'           => '',
			'mode'          => 'auto',
			'blend'         => 'default',
			'selector'      => '',
			'exclude'       => '',
			'hide_chrome'   => true,
			'section_menu'  => 'off',
			'sticky_menu'   => true,
			'scroll_offset' => 0,
			'menu_style'    => 'default',
			'menu_accent'   => '',
			'menu_align'    => 'default',
			'color_scheme'  => 'default',
			'site_nav'      => 'hide',
			'sticky_header' => false,
			'styles'        => 'scoped',
			'scripts'       => false,
			'cache_hours'   => 0,
			'height'        => 0,
			'auto_height'   => true,
		);
		if ( ! array_key_exists( $name, $defaults ) ) {
			return $value;
		}
		$type = gettype( $defaults[ $name ] );
		if ( 'boolean' === $type ) {
			return (bool) (int) $value;
		}
		if ( 'integer' === $type ) {
			return (int) $value;
		}
		return (string) $value;
	}

	/**
	 * Sanitize settings from the edit form.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$out = array();

		$out['url']           = esc_url_raw( trim( (string) ( isset( $input['url'] ) ? $input['url'] : '' ) ), array( 'http', 'https' ) );
		$mode                 = isset( $input['mode'] ) ? (string) $input['mode'] : 'auto';
		$out['mode']          = in_array( $mode, IGP_Embed::MODES, true ) ? $mode : 'auto';
		$blend                = isset( $input['blend'] ) ? (string) $input['blend'] : 'default';
		$out['blend']         = in_array( $blend, IGP_Theme_Bridge::LEVELS, true ) ? $blend : 'default';
		$out['selector']      = self::sanitize_selector_list( isset( $input['selector'] ) ? $input['selector'] : '' );
		$out['exclude']       = self::sanitize_selector_list( isset( $input['exclude'] ) ? $input['exclude'] : '' );
		$scheme               = isset( $input['color_scheme'] ) ? (string) $input['color_scheme'] : 'default';
		$out['color_scheme']  = 'default' === $scheme || array_key_exists( $scheme, IGP_Settings::color_schemes() ) ? $scheme : 'default';
		$nav                  = isset( $input['site_nav'] ) ? (string) $input['site_nav'] : 'hide';
		$out['site_nav']      = in_array( $nav, array( 'hide', 'show', 'section' ), true ) ? $nav : 'hide';
		$out['hide_chrome']   = 'show' !== $out['site_nav'];
		$out['sticky_header'] = ! empty( $input['sticky_header'] );
		$menu                 = isset( $input['section_menu'] ) ? (string) $input['section_menu'] : 'off';
		$out['section_menu']  = in_array( $menu, array( 'off', 'auto', 'menu', 'headings' ), true ) ? $menu : 'off';
		$out['sticky_menu']   = ! empty( $input['sticky_menu'] );
		$style                = isset( $input['menu_style'] ) ? (string) $input['menu_style'] : 'default';
		$out['menu_style']    = array_key_exists( $style, IGP_Settings::menu_styles() ) ? $style : 'default';
		$out['menu_accent']   = isset( $input['menu_accent'] ) ? (string) sanitize_hex_color( $input['menu_accent'] ) : '';
		$align                = isset( $input['menu_align'] ) ? (string) $input['menu_align'] : 'default';
		$out['menu_align']    = array_key_exists( $align, IGP_Settings::menu_aligns() ) ? $align : 'default';
		$out['scroll_offset'] = max( 0, min( 500, (int) ( isset( $input['scroll_offset'] ) ? $input['scroll_offset'] : 0 ) ) );
		$out['styles']        = isset( $input['styles'] ) && 'none' === $input['styles'] ? 'none' : 'scoped';
		$out['scripts']       = ! empty( $input['scripts'] );
		$out['cache_hours']   = max( 1, min( 720, (int) ( isset( $input['cache_hours'] ) ? $input['cache_hours'] : 12 ) ) );
		$out['height']        = max( 100, min( 10000, (int) ( isset( $input['height'] ) ? $input['height'] : 800 ) ) );
		$out['auto_height']   = ! empty( $input['auto_height'] );

		return $out;
	}

	/**
	 * Keep only characters the simple selector support understands.
	 *
	 * @param string $list Comma-separated selectors.
	 * @return string
	 */
	private static function sanitize_selector_list( $list ) {
		$list = preg_replace( '/[^\w\s#.,*-]/', '', (string) $list );
		return trim( preg_replace( '/\s+/', ' ', $list ) );
	}

	/**
	 * Save settings as post meta.
	 *
	 * @param int   $post_id  Post id.
	 * @param array $settings Sanitized settings.
	 */
	public static function save( $post_id, array $settings ) {
		foreach ( $settings as $name => $value ) {
			if ( is_bool( $value ) ) {
				$value = $value ? 1 : 0;
			}
			update_post_meta( $post_id, '_igp_' . $name, $value );
		}
		IGP_Cache::clear( $post_id );
	}

	/**
	 * Record the outcome of the last inline load, for the admin status column.
	 *
	 * @param int    $post_id Post id.
	 * @param string $error   Error message, '' on success.
	 */
	public static function record_status( $post_id, $error ) {
		// The last error is kept after a later success, so it can still be looked up.
		if ( '' === $error ) {
			update_post_meta( $post_id, '_igp_last_success', time() );
			return;
		}
		update_post_meta( $post_id, '_igp_last_error', $error );
		update_post_meta( $post_id, '_igp_last_error_time', time() );
	}
}
