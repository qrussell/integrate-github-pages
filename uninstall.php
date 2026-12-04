<?php
/**
 * Removes the plugin's saved pages and settings when the plugin is deleted.
 * Cached pages are transients and expire on their own.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$igp_ids = get_posts(
	array(
		'post_type'      => 'igp_source',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $igp_ids as $igp_id ) {
	wp_delete_post( $igp_id, true );
}

delete_option( 'igp_settings' );
delete_option( 'igp_cache_version' );
