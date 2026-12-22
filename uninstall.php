<?php
/**
 * Removes the plugin's saved pages, their stored copies and mirrors, and its
 * settings when the plugin is deleted, on every site of a network.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function igp_uninstall_site() {
	global $wpdb;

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

	// The optional license: free it on the license server so it can be used on
	// another site, then forget it.
	if ( file_exists( __DIR__ . '/includes/license.php' ) ) {
		if ( ! defined( 'IGP_FILE' ) ) {
			define( 'IGP_FILE', __DIR__ . '/integrate-github-pages.php' );
		}
		require_once __DIR__ . '/includes/license.php';
		igp_license_client()->deactivate();
	}
	delete_option( 'igp_license' );
	delete_option( 'igp_settings' );
	delete_option( 'igp_cache_version' );

	// Locks and cached copies (transients, when they live in the options table).
	// Found with a query, removed with the options API, so a persistent object
	// cache forgets them too (a lock left in the cache would hold up the
	// background refresh if the plugin were installed again).
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$igp_names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'igp\\_lock\\_%' OR option_name LIKE '\\_transient\\_igp\\_%'" );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery
	foreach ( $igp_names as $igp_name ) {
		if ( 0 === strpos( $igp_name, '_transient_' ) ) {
			delete_transient( substr( $igp_name, strlen( '_transient_' ) ) );
		} else {
			delete_option( $igp_name );
		}
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $igp_site_id ) {
		switch_to_blog( $igp_site_id );
		igp_uninstall_site();
		restore_current_blog();
	}
} else {
	igp_uninstall_site();
}
