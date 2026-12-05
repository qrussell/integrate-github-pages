<?php
/**
 * Removes the plugin's saved pages, their stored copies and mirrors, and its
 * settings when the plugin is deleted. Cached stylesheets are transients and
 * expire on their own.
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

// Mirrors in uploads/ghpages (only that folder, and only what is inside it).
$igp_up   = wp_upload_dir( null, false );
$igp_root = realpath( untrailingslashit( $igp_up['basedir'] ) . '/ghpages' );
$igp_base = realpath( $igp_up['basedir'] );
if ( $igp_root && $igp_base && dirname( $igp_root ) === $igp_base && is_dir( $igp_root ) ) {
	$igp_items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $igp_root, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $igp_items as $igp_item ) {
		if ( $igp_item->isDir() && ! $igp_item->isLink() ) {
			@rmdir( $igp_item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		} else {
			wp_delete_file( $igp_item->getPathname() );
		}
	}
	@rmdir( $igp_root ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}

wp_clear_scheduled_hook( 'igp_sync_tick' );
wp_unschedule_hook( 'igp_sync_one' );

delete_option( 'igp_settings' );
delete_option( 'igp_cache_version' );
