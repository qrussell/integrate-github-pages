<?php
/**
 * Template "GitHub Page: full width": the theme's header and footer, and the
 * page's content (a saved page) across the whole browser width.
 *
 * Classic themes (Divi included) use their header.php and footer.php; block
 * themes use their header and footer template parts.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
	// Render first, so the parts' styles and the embed's assets are enqueued before wp_head().
	ob_start();
	block_template_part( 'header' );
	$igp_header = ob_get_clean();
	ob_start();
	IGP_Page::content();
	$igp_main = ob_get_clean();
	ob_start();
	block_template_part( 'footer' );
	$igp_footer = ob_get_clean();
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
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by WordPress and the plugin's escaped embed.
	echo '<header class="wp-block-template-part">' . $igp_header . '</header>';
	echo $igp_main;
	echo '<footer class="wp-block-template-part">' . $igp_footer . '</footer>';
	// phpcs:enable
	?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

// Classic themes. Render the content first, so the embed's styles are enqueued before the header prints.
ob_start();
IGP_Page::content();
$igp_main = ob_get_clean();

get_header();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the page's content, filtered by WordPress.
echo $igp_main;
get_footer();
