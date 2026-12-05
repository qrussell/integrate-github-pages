<?php
/**
 * Full-width pages: a WordPress page that shows a saved page between the
 * theme's header and footer, across the whole browser width, without a page
 * builder. Works with classic themes (Divi 4 and 5 included) and block themes.
 *
 * The page's content is the [ghpages] shortcode, so it still shows the embed if
 * another template is picked for it.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Full-width page template.
 */
class IGP_Page {

	/** Value of _wp_page_template for the plugin's template. */
	const TEMPLATE = 'igp-full-width';

	/** Page meta: the saved page a created page shows. */
	const META = '_igp_source';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'theme_page_templates', array( __CLASS__, 'add_template' ) );
		// Before Divi's Theme Builder (98), which then wraps it with its header and footer layouts.
		add_filter( 'template_include', array( __CLASS__, 'template_include' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_post_igp_create_page', array( __CLASS__, 'create_page' ) );
	}

	/**
	 * The template in the page editor's Template list.
	 *
	 * @param array $templates Templates.
	 * @return array
	 */
	public static function add_template( $templates ) {
		$templates[ self::TEMPLATE ] = __( 'GitHub Page: full width', 'integrate-github-pages' );
		return $templates;
	}

	/**
	 * Whether the current request is a page using the template.
	 *
	 * @return bool
	 */
	public static function is_full_width() {
		return is_singular( 'page' ) && self::TEMPLATE === get_page_template_slug( get_queried_object_id() );
	}

	/**
	 * Use the plugin's template.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function template_include( $template ) {
		return self::is_full_width() ? IGP_DIR . 'templates/full-width.php' : $template;
	}

	/**
	 * Body classes: the plugin's, and the ones that tell Divi there is no sidebar
	 * and no content box.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( ! self::is_full_width() ) {
			return $classes;
		}
		$classes   = array_diff( $classes, array( 'et_right_sidebar', 'et_left_sidebar' ) );
		$classes[] = 'igp-full-width';
		$classes[] = 'et_full_width_page';
		$classes[] = 'et_no_sidebar';
		return $classes;
	}

	/**
	 * Pages created for a saved page.
	 *
	 * @param int $source_id Saved page id.
	 * @return WP_Post[]
	 */
	public static function pages_for( $source_id ) {
		return get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 20,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- admin only, few rows.
				'meta_key'       => self::META,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- admin only, few rows.
				'meta_value'     => (int) $source_id,
			)
		);
	}

	/**
	 * URL of the Create page action.
	 *
	 * @param int $source_id Saved page id.
	 * @return string
	 */
	public static function create_url( $source_id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=igp_create_page&id=' . (int) $source_id ), 'igp_create_page_' . (int) $source_id );
	}

	/**
	 * Create page handler: a draft page with the template, then its editor.
	 */
	public static function create_page() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'integrate-github-pages' ), 403 );
		}
		check_admin_referer( 'igp_create_page_' . $id );

		$source = IGP_Sources::get( $id );
		if ( ! $source ) {
			wp_die( esc_html__( 'Publish the saved page first.', 'integrate-github-pages' ) );
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $source['title'],
				// The site exactly as on GitHub Pages, its own menu included; change
				// blend="original" to match the theme more, site_menu="hide" to drop its menu.
				'post_content' => '[' . IGP_Shortcode::TAG . ' id="' . (int) $id . '" blend="original" site_menu="show"]',
				'meta_input'   => array(
					'_wp_page_template' => self::TEMPLATE,
					self::META          => (int) $id,
				),
			),
			true
		);
		if ( is_wp_error( $page_id ) ) {
			wp_die( esc_html( $page_id->get_error_message() ) );
		}

		wp_safe_redirect( get_edit_post_link( $page_id, 'raw' ) );
		exit;
	}

	/**
	 * Print a page: the theme's header, the given content and the theme's footer.
	 * Classic themes (Divi included) use header.php and footer.php, which Divi's
	 * Theme Builder replaces with its layouts; block themes use their header and
	 * footer template parts.
	 *
	 * @param string $main Content markup (already escaped).
	 */
	public static function document( $main ) {
		if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() ) {
			get_header();
			echo $main; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller.
			get_footer();
			return;
		}

		// Render the parts first, so their styles are enqueued before wp_head().
		ob_start();
		block_template_part( 'header' );
		$header = (string) ob_get_clean();
		ob_start();
		block_template_part( 'footer' );
		$footer = (string) ob_get_clean();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
<div class="wp-site-blocks">
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by WordPress, and escaped by the caller.
		echo '<header class="wp-block-template-part">' . $header . '</header>';
		echo $main;
		echo '<footer class="wp-block-template-part">' . $footer . '</footer>';
		// phpcs:enable
		?>
</div>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/**
	 * The content area of the template: the page's content (the shortcode) across
	 * the full width.
	 */
	public static function content() {
		echo '<main id="igp-page" class="igp-page igp-page--full">';
		while ( have_posts() ) {
			the_post();
			echo '<div class="igp-page__content">';
			the_content();
			echo '</div>';
		}
		echo '</main>';
		rewind_posts();
		wp_reset_postdata();
	}
}
