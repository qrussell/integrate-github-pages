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

// Render the content first, so the embed's styles are enqueued before the header prints.
ob_start();
IGP_Page::content();
IGP_Page::document( (string) ob_get_clean() );
