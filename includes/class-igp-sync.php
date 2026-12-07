<?php
/**
 * Background sync. Visitors only ever get stored content: each saved page keeps
 * its last good snapshot (the page's cleaned HTML and scoped CSS) in post meta,
 * and a mirror (a copy of the site in uploads) when it uses one. A WP-Cron job
 * refreshes a few of the oldest every run. A failed refresh keeps the last good
 * copy and records the error for the admin.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Snapshots and scheduling.
 */
class IGP_Sync {

	/** Recurring job. */
	const TICK = 'igp_sync_tick';

	/** One saved page, soon. */
	const ONE = 'igp_sync_one';

	/** Saved pages refreshed per run. */
	const BATCH = 3;

	/** Post meta keys. */
	const SNAPSHOT = '_igp_snapshot';
	const HASH     = '_igp_snapshot_hash';
	const KEY      = '_igp_snapshot_key';
	const SYNCED   = '_igp_last_synced';
	const ERROR    = '_igp_last_sync_error';
	const ERROR_AT = '_igp_last_sync_error_time';

	/**
	 * Variants: stored copies for embeds whose own options change what is stored
	 * (a shortcode, block or module with site_menu="section" or menu="headings",
	 * for example). VARIANTS lists the option sets asked for, VARIANT_KEYS the
	 * meta keys of the copies made from them, and each copy is in VARIANT . key.
	 */
	const VARIANTS     = '_igp_variants';
	const VARIANT_KEYS = '_igp_variant_keys';
	const VARIANT      = '_igp_variant_';

	/** Most option sets kept per saved page. */
	const MAX_VARIANTS = 8;

	/** The settings an embed can change that also change the stored copy. */
	const VARIANT_FIELDS = array( 'hide_chrome', 'site_nav', 'section_menu' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( self::TICK, array( __CLASS__, 'tick' ) );
		add_action( self::ONE, array( __CLASS__, 'sync' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'on_delete' ) );
	}

	/**
	 * Make sure the recurring job is scheduled.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::TICK ) ) {
			wp_schedule_event( time() + 60, 'hourly', self::TICK );
		}
	}

	/**
	 * Remove the jobs (plugin deactivated).
	 *
	 * @param bool $network_wide Deactivated for the whole network.
	 */
	public static function unschedule( $network_wide = false ) {
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
				switch_to_blog( $site_id );
				self::unschedule( false );
				restore_current_blog();
			}
			return;
		}
		wp_clear_scheduled_hook( self::TICK );
		wp_unschedule_hook( self::ONE );
	}

	/**
	 * Fingerprint of the settings a snapshot depends on.
	 *
	 * @param array $source Saved page settings.
	 * @return string
	 */
	public static function key( array $source ) {
		$parts = array_intersect_key( $source, array_flip( array( 'url', 'selector', 'exclude', 'styles', 'scripts', 'hide_chrome', 'site_nav', 'sticky_header', 'section_menu' ) ) );
		ksort( $parts );
		return md5( wp_json_encode( array( $parts, IGP_VERSION ) ) );
	}

	/**
	 * The stored snapshot of a saved page (possibly from older settings), or null.
	 *
	 * @param int $id Saved page id.
	 * @return array|null
	 */
	public static function snapshot( $id ) {
		$data = get_post_meta( (int) $id, self::SNAPSHOT, true );
		return is_array( $data ) && isset( $data['html'] ) && '' !== $data['html'] ? $data : null;
	}

	/**
	 * Whether a saved page's snapshot needs refreshing.
	 *
	 * @param array $source Saved page settings.
	 * @return bool
	 */
	public static function is_due( array $source ) {
		if ( self::key( $source ) !== get_post_meta( $source['id'], self::KEY, true ) ) {
			return true;
		}
		$every = max( 1, (int) $source['cache_hours'] ) * HOUR_IN_SECONDS;
		return (int) get_post_meta( $source['id'], self::SYNCED, true ) + $every <= time();
	}

	/**
	 * Refresh a saved page in the background, soon.
	 *
	 * @param int $id Saved page id.
	 */
	public static function queue( $id ) {
		$args = array( (int) $id );
		if ( ! wp_next_scheduled( self::ONE, $args ) ) {
			wp_schedule_single_event( time(), self::ONE, $args );
		}
	}

	/**
	 * Recurring job: refresh the saved pages that are due, oldest first, a few
	 * per run.
	 */
	public static function tick() {
		if ( ! self::lock( 'tick', 15 * MINUTE_IN_SECONDS ) ) {
			return;
		}
		$due = array();
		foreach ( get_posts(
			array(
				'post_type'      => IGP_Sources::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		) as $id ) {
			$source = IGP_Sources::get( $id );
			if ( $source && '' !== $source['url'] && self::is_due( $source ) ) {
				$due[ $id ] = (int) get_post_meta( $id, self::SYNCED, true );
			}
		}
		asort( $due );

		/**
		 * Filters how many saved pages one background run refreshes.
		 *
		 * @param int $batch Default 3.
		 */
		$batch = max( 1, (int) apply_filters( 'igp_sync_batch', self::BATCH ) );
		foreach ( array_slice( array_keys( $due ), 0, $batch ) as $id ) {
			self::sync( $id );
		}
		self::unlock( 'tick' );
	}

	/**
	 * Refresh one saved page: its snapshot, and its mirror if it uses one.
	 *
	 * @param int  $id          Saved page id.
	 * @param bool $with_mirror Also refresh the mirror.
	 * @return array ['snapshot' => true|WP_Error, 'mirror' => true|WP_Error|null]
	 */
	public static function sync( $id, $with_mirror = true ) {
		$id     = (int) $id;
		$result = array(
			'snapshot' => true,
			'mirror'   => null,
		);
		$source = IGP_Sources::get( $id );
		if ( ! $source || '' === $source['url'] ) {
			return $result;
		}
		if ( ! self::lock( 'src_' . $id, 10 * MINUTE_IN_SECONDS ) ) {
			$result['snapshot'] = new WP_Error( 'igp_busy', __( 'A refresh of this page is already running.', 'integrate-github-pages' ) );
			return $result;
		}

		$result['snapshot'] = self::sync_snapshot( $source );

		if ( $with_mirror && IGP_Mirror::wanted( $source, self::snapshot( $id ) ) ) {
			$mirror = IGP_Mirror::sync( $source );
			if ( is_wp_error( $mirror ) ) {
				update_post_meta( $id, '_igp_mirror_error', $mirror->get_error_message() );
				update_post_meta( $id, '_igp_mirror_error_time', time() );
			}
			$result['mirror'] = $mirror;
		}

		self::unlock( 'src_' . $id );
		return $result;
	}

	/**
	 * Refresh a snapshot. On any failure the stored one is kept.
	 *
	 * @param array $source Saved page settings.
	 * @return true|WP_Error
	 */
	private static function sync_snapshot( array $source ) {
		$id   = (int) $source['id'];
		$data = IGP_Embed::build_inline( $source );

		if ( '' !== $data['error'] ) {
			update_post_meta( $id, self::ERROR, $data['error'] );
			update_post_meta( $id, self::ERROR_AT, time() );
			// Try again at the next run rather than waiting a full interval.
			return new WP_Error( 'igp_sync', $data['error'] );
		}

		$hash = hash( 'sha256', wp_json_encode( $data ) );
		$key  = self::key( $source );
		if ( ! hash_equals( (string) get_post_meta( $id, self::HASH, true ), $hash ) || get_post_meta( $id, self::KEY, true ) !== $key ) {
			// Changed: store it (post meta has no revisions).
			update_post_meta( $id, self::SNAPSHOT, wp_slash( $data ) );
			update_post_meta( $id, self::HASH, $hash );
			update_post_meta( $id, self::KEY, $key );
		}
		update_post_meta( $id, self::SYNCED, time() );
		IGP_Sources::record_status( $id, '' );
		self::sync_variants( $source );
		return true;
	}

	/**
	 * The stored copy for an embed whose own options change what is stored, or
	 * null to use the saved page's copy. A variant that hasn't been made yet is
	 * asked for, and made in the background with the next refresh of the page;
	 * until then the saved page's copy is used. Nothing is fetched here.
	 *
	 * @param array $source The embed's settings (the saved page's, with its overrides).
	 * @param array $saved  The saved page's own settings.
	 * @return array|null
	 */
	public static function variant( array $source, array $saved ) {
		$key = self::key( $source );
		if ( self::key( $saved ) === $key ) {
			return null;
		}
		$id   = (int) $saved['id'];
		$data = get_post_meta( $id, self::VARIANT . $key, true );
		if ( is_array( $data ) && isset( $data['html'] ) && '' !== $data['html'] ) {
			return $data;
		}

		$wanted = array_intersect_key( $source, array_flip( self::VARIANT_FIELDS ) );
		ksort( $wanted );
		$list = get_post_meta( $id, self::VARIANTS, true );
		$list = is_array( $list ) ? $list : array();
		if ( ! in_array( $wanted, $list, true ) ) {
			$list[] = $wanted;
			update_post_meta( $id, self::VARIANTS, array_slice( $list, -self::MAX_VARIANTS ) );
		}
		self::queue( $id );
		return null;
	}

	/**
	 * Make the variants of a saved page asked for by its embeds, and remove the
	 * ones no longer made. A variant that fails keeps its last good copy.
	 *
	 * @param array $source Saved page settings.
	 */
	private static function sync_variants( array $source ) {
		$id   = (int) $source['id'];
		$list = get_post_meta( $id, self::VARIANTS, true );
		$list = is_array( $list ) ? $list : array();
		$base = self::key( IGP_Embed::site_nav( $source ) );
		$made = array();
		foreach ( $list as $wanted ) {
			if ( ! is_array( $wanted ) ) {
				continue;
			}
			$variant = IGP_Embed::site_nav( array_merge( $source, array_intersect_key( $wanted, array_flip( self::VARIANT_FIELDS ) ) ) );
			$key     = self::key( $variant );
			if ( $key === $base || isset( $made[ $key ] ) ) {
				continue;
			}
			$made[ $key ] = true;
			$data         = IGP_Embed::build_inline( $variant );
			if ( '' === $data['error'] ) {
				update_post_meta( $id, self::VARIANT . $key, wp_slash( $data ) );
			}
		}
		$old = get_post_meta( $id, self::VARIANT_KEYS, true );
		foreach ( is_array( $old ) ? $old : array() as $key ) {
			if ( ! isset( $made[ $key ] ) ) {
				delete_post_meta( $id, self::VARIANT . $key );
			}
		}
		update_post_meta( $id, self::VARIANT_KEYS, array_keys( $made ) );
	}

	/**
	 * A lock that holds across requests (an option, added atomically).
	 *
	 * @param string $name Lock name.
	 * @param int    $ttl  Seconds after which a lock is considered abandoned.
	 * @return bool Whether the lock was taken.
	 */
	private static function lock( $name, $ttl ) {
		$option = 'igp_lock_' . $name;
		if ( add_option( $option, time(), '', false ) ) {
			return true;
		}
		$since = (int) get_option( $option, 0 );
		if ( $since && $since < time() - $ttl ) {
			delete_option( $option );
			return add_option( $option, time(), '', false );
		}
		return false;
	}

	/**
	 * Release a lock.
	 *
	 * @param string $name Lock name.
	 */
	private static function unlock( $name ) {
		delete_option( 'igp_lock_' . $name );
	}

	/**
	 * Remove a saved page's mirror when it is deleted.
	 *
	 * @param int $post_id Post id.
	 */
	public static function on_delete( $post_id ) {
		if ( IGP_Sources::POST_TYPE === get_post_type( $post_id ) ) {
			IGP_Mirror::delete( $post_id );
		}
	}
}
