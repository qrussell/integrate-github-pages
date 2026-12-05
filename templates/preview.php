<?php
/**
 * Front-end preview of a saved page (IGP_Admin::preview()), between the theme's
 * header and footer.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

IGP_Page::document( IGP_Admin::$preview_html );
