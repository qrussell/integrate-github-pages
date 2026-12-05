<?php
/**
 * Mirror: a copy of a GitHub Pages site in the WordPress uploads folder,
 * served from the WordPress site's own address in a seamless iframe. The site's
 * scripts run unchanged (they share the WordPress site's origin, so this is
 * only offered for sites whose scripts are trusted).
 *
 * A sync downloads the site into a new folder (uploads/ghpages/<id>/<version>/)
 * and switches to it only when the whole download succeeded, so visitors always
 * get the last complete copy. Unchanged sites (same content hash) are left as
 * they are. Only static file types are written; the folder refuses to run PHP.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site mirror.
 */
class IGP_Mirror {

	/** Most files in one copy. */
	const MAX_FILES = 400;

	/** Most pages (HTML files) in one copy. */
	const MAX_PAGES = 40;

	/** Largest file, in bytes. */
	const MAX_FILE = 15728640;

	/** Largest copy, in bytes. */
	const MAX_TOTAL = 104857600;

	/** Longest a sync may take, in seconds. */
	const TIME_BUDGET = 120;

	/** Post meta: the current copy. */
	const META = '_igp_mirror';

	/**
	 * Folder and URL of all mirrors.
	 *
	 * @return array ['dir' => path, 'url' => URL] (no trailing slash).
	 */
	public static function root() {
		$up = wp_upload_dir( null, false );
		return array(
			'dir' => untrailingslashit( $up['basedir'] ) . '/ghpages',
			'url' => untrailingslashit( set_url_scheme( $up['baseurl'] ) ) . '/ghpages',
		);
	}

	/**
	 * Whether a saved page should have a mirror: its scripts are trusted, and
	 * it is set to Mirror, or to Auto and the page has scripts.
	 *
	 * @param array      $source Saved page settings.
	 * @param array|null $data   Its snapshot, if any.
	 * @return bool
	 */
	public static function wanted( array $source, $data = null ) {
		if ( empty( $source['scripts'] ) ) {
			return false;
		}
		if ( 'mirror' === $source['mode'] ) {
			return true;
		}
		return 'auto' === $source['mode'] && is_array( $data ) && ! empty( $data['has_scripts'] );
	}

	/**
	 * The current copy of a saved page.
	 *
	 * @param int $id Saved page id.
	 * @return array|null 'version', 'entry', 'files', 'bytes', 'hash', 'time'.
	 */
	public static function current( $id ) {
		$m = get_post_meta( (int) $id, self::META, true );
		if ( ! is_array( $m ) || empty( $m['version'] ) || empty( $m['entry'] ) ) {
			return null;
		}
		$root = self::root();
		if ( ! is_file( $root['dir'] . '/' . (int) $id . '/' . $m['version'] . '/' . $m['entry'] ) ) {
			return null;
		}
		return $m;
	}

	/**
	 * URL of a saved page's copy, or '' when there is none.
	 *
	 * @param array $source Saved page settings.
	 * @return string
	 */
	public static function url( array $source ) {
		$m = self::current( $source['id'] );
		if ( ! $m ) {
			return '';
		}
		$root = self::root();
		$path = implode( '/', array_map( 'rawurlencode', explode( '/', $m['entry'] ) ) );
		return $root['url'] . '/' . (int) $source['id'] . '/' . rawurlencode( $m['version'] ) . '/' . $path;
	}

	/**
	 * Download a fresh copy and switch to it if it is complete and different.
	 *
	 * @param array $source Saved page settings.
	 * @return true|WP_Error
	 */
	public static function sync( array $source ) {
		$id    = (int) $source['id'];
		$start = (string) $source['url'];
		$host  = IGP_Mirror_Rewriter::origin( $start );
		if ( '' === $host ) {
			return new WP_Error( 'igp_mirror_url', __( 'The URL is not a valid http(s) address.', 'integrate-github-pages' ) );
		}

		$root = self::root();
		if ( ! self::protect( $root['dir'] ) ) {
			return new WP_Error( 'igp_mirror_dir', __( 'The uploads folder is not writable, so the site can\'t be copied.', 'integrate-github-pages' ) );
		}
		$site_dir = $root['dir'] . '/' . $id;
		$version  = gmdate( 'YmdHis' ) . '-' . strtolower( wp_generate_password( 6, false, false ) );
		$tmp      = $site_dir . '/.tmp-' . $version;
		if ( ! wp_mkdir_p( $tmp ) ) {
			return new WP_Error( 'igp_mirror_dir', __( 'Could not create a folder in uploads for the copy.', 'integrate-github-pages' ) );
		}

		$result = self::download( $start, $host, $tmp );
		if ( is_wp_error( $result ) ) {
			self::remove( $tmp );
			return $result;
		}

		$current = self::current( $id );
		if ( $current && isset( $current['hash'] ) && hash_equals( (string) $current['hash'], $result['hash'] ) ) {
			// Nothing changed: keep the copy visitors already have.
			self::remove( $tmp );
			$current['time'] = time();
			update_post_meta( $id, self::META, $current );
			return true;
		}

		self::finish( $tmp, $result, $start );

		$final = $site_dir . '/' . $version;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- an atomic switch within uploads.
		if ( ! @rename( $tmp, $final ) ) {
			self::remove( $tmp );
			return new WP_Error( 'igp_mirror_dir', __( 'Could not move the new copy into place.', 'integrate-github-pages' ) );
		}

		update_post_meta(
			$id,
			self::META,
			array(
				'version' => $version,
				'entry'   => $result['entry'],
				'files'   => count( $result['files'] ),
				'bytes'   => $result['bytes'],
				'hash'    => $result['hash'],
				'time'    => time(),
				'skipped' => $result['skipped'],
			)
		);

		self::prune( $site_dir, $version, $current ? $current['version'] : '' );
		return true;
	}

	/**
	 * Crawl the site into a folder.
	 *
	 * @param string $start Start URL.
	 * @param string $host  Its origin.
	 * @param string $dir   Folder to write to.
	 * @return array|WP_Error 'entry', 'files' (local path => ['url', 'html', 'css']), 'map' (URL key => local path), 'bytes', 'hash', 'skipped'.
	 */
	private static function download( $start, $host, $dir ) {
		$began     = time();
		$scope     = preg_replace( '#[^/]*$#', '', (string) parse_url( IGP_Mirror_Rewriter::key( $start ), PHP_URL_PATH ) );
		$queue     = array( array( $start, true ) );
		$seen      = array( IGP_Mirror_Rewriter::key( $start ) => true );
		$map       = array();
		$files     = array();
		$bytes     = 0;
		$pages     = 0;
		$skipped   = 0;
		$hash      = hash_init( 'sha256' );
		hash_update( $hash, IGP_VERSION . "\0" ); // A plugin update rewrites the copy (new script version).
		$entry     = '';
		$user_agent = 'IntegrateGitHubPages/' . IGP_VERSION . '; ' . home_url( '/' );

		while ( $queue ) {
			if ( time() - $began > self::TIME_BUDGET ) {
				return new WP_Error( 'igp_mirror_time', __( 'Copying the site took too long, so the last complete copy is kept.', 'integrate-github-pages' ) );
			}
			if ( count( $files ) >= self::MAX_FILES ) {
				$skipped += count( $queue );
				break;
			}

			list( $url, $is_page ) = array_shift( $queue );
			$is_start              = '' === $entry && IGP_Mirror_Rewriter::key( $url ) === IGP_Mirror_Rewriter::key( $start );

			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => 15,
					'redirection'         => 3,
					'limit_response_size' => self::MAX_FILE + 1,
					'user-agent'          => $user_agent,
				)
			);
			$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
			$body = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_body( $response );

			if ( $code < 200 || $code >= 300 || strlen( $body ) > self::MAX_FILE ) {
				if ( $is_start ) {
					$reason = is_wp_error( $response )
						/* translators: %s: error message. */
						? sprintf( __( 'Could not connect: %s', 'integrate-github-pages' ), $response->get_error_message() )
						/* translators: %d: HTTP status code. */
						: sprintf( __( 'The site answered with HTTP status %d.', 'integrate-github-pages' ), $code );
					return new WP_Error( 'igp_mirror_start', $reason );
				}
				++$skipped;
				continue;
			}

			// Redirects must stay on the site.
			$final = $url;
			if ( isset( $response['http_response'] ) && is_object( $response['http_response'] ) && method_exists( $response['http_response'], 'get_response_object' ) ) {
				$raw = $response['http_response']->get_response_object();
				if ( is_object( $raw ) && ! empty( $raw->url ) ) {
					$final = $raw->url;
				}
			}
			if ( IGP_Mirror_Rewriter::origin( $final ) !== $host ) {
				if ( $is_start ) {
					return new WP_Error( 'igp_mirror_start', __( 'The site redirects to another address. Save that address instead.', 'integrate-github-pages' ) );
				}
				++$skipped;
				continue;
			}

			$type  = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
			$local = IGP_Mirror_Rewriter::local_path( $final, $type );
			if ( null === $local || isset( $files[ $local ] ) ) {
				if ( null !== $local ) {
					$map[ IGP_Mirror_Rewriter::key( $url ) ] = $local;
				}
				if ( $is_start ) {
					return new WP_Error( 'igp_mirror_start', __( 'The start page can\'t be saved as a file.', 'integrate-github-pages' ) );
				}
				continue;
			}
			$html = IGP_Mirror_Rewriter::is_html( $local );
			if ( $is_start && ( ! $html || '' === trim( $body ) ) ) {
				return new WP_Error( 'igp_mirror_start', __( 'The URL is not an HTML page.', 'integrate-github-pages' ) );
			}
			if ( $html && $pages >= self::MAX_PAGES ) {
				++$skipped;
				continue;
			}
			if ( $bytes + strlen( $body ) > self::MAX_TOTAL ) {
				return new WP_Error( 'igp_mirror_size', __( 'The site is larger than the copy limit (100 MB), so the last complete copy is kept.', 'integrate-github-pages' ) );
			}

			$path = $dir . '/' . $local;
			if ( ! wp_mkdir_p( dirname( $path ) ) || false === file_put_contents( $path, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				return new WP_Error( 'igp_mirror_write', __( 'Could not write the copy to the uploads folder.', 'integrate-github-pages' ) );
			}

			$bytes += strlen( $body );
			$pages += $html ? 1 : 0;
			hash_update( $hash, $local . "\0" . $body . "\0" );
			$css                                      = (bool) preg_match( '/\.css$/i', $local );
			$files[ $local ]                          = array(
				'url'  => $final,
				'html' => $html,
				'css'  => $css,
			);
			$map[ IGP_Mirror_Rewriter::key( $url ) ]   = $local;
			$map[ IGP_Mirror_Rewriter::key( $final ) ] = $local;
			if ( $is_start ) {
				$entry = $local;
			}

			// Queue what it refers to.
			if ( $html || $css ) {
				$found   = array();
				$collect = function ( $abs, $page ) use ( &$found ) {
					$found[] = array( $abs, $page );
					return null;
				};
				if ( $html ) {
					IGP_Mirror_Rewriter::walk_html( $body, $final, $collect );
				} else {
					IGP_Mirror_Rewriter::walk_css( $body, $final, $collect );
				}
				foreach ( $found as $ref ) {
					list( $abs, $page ) = $ref;
					$key                = IGP_Mirror_Rewriter::key( $abs );
					if ( isset( $seen[ $key ] ) || IGP_Mirror_Rewriter::origin( $abs ) !== $host ) {
						continue;
					}
					if ( $page ) {
						// Pages: only those under the start page's folder.
						$path_of = (string) parse_url( $key, PHP_URL_PATH );
						if ( 0 !== strpos( $path_of, $scope ) || ! IGP_Mirror_Rewriter::looks_like_page( $abs ) ) {
							continue;
						}
					}
					$seen[ $key ] = true;
					$queue[]      = array( $key, $page );
				}
			}
		}

		if ( '' === $entry ) {
			return new WP_Error( 'igp_mirror_start', __( 'The start page could not be copied.', 'integrate-github-pages' ) );
		}

		return array(
			'entry'   => $entry,
			'files'   => $files,
			'map'     => $map,
			'bytes'   => $bytes,
			'hash'    => hash_final( $hash ),
			'skipped' => $skipped,
		);
	}

	/**
	 * Point the copy's pages and stylesheets at the copied files, and add the
	 * plugin's script (auto-height, hidden site menu, theme) to its pages.
	 * References to anything that wasn't copied go to the original site.
	 *
	 * @param string $dir    Folder of the copy.
	 * @param array  $result download() result.
	 * @param string $start  Start URL.
	 */
	private static function finish( $dir, array $result, $start ) {
		$child = IGP_URL . 'assets/js/igp-child.js?ver=' . rawurlencode( IGP_VERSION );
		$host  = IGP_Mirror_Rewriter::origin( $start );

		foreach ( $result['files'] as $local => $info ) {
			if ( ! $info['html'] && ! $info['css'] ) {
				continue;
			}
			$path = $dir . '/' . $local;
			$body = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( false === $body ) {
				continue;
			}
			$map     = $result['map'];
			$rewrite = function ( $abs ) use ( $map, $local, $host ) {
				if ( IGP_Mirror_Rewriter::origin( $abs ) !== $host ) {
					return null;
				}
				$key      = IGP_Mirror_Rewriter::key( $abs );
				$fragment = false !== strpos( $abs, '#' ) ? substr( $abs, strpos( $abs, '#' ) ) : '';
				if ( isset( $map[ $key ] ) ) {
					return IGP_Mirror_Rewriter::relative( $local, $map[ $key ] ) . $fragment;
				}
				return $abs; // Not copied: load it from the original site.
			};
			$body = $info['html']
				? IGP_Mirror_Rewriter::add_head_script( IGP_Mirror_Rewriter::add_script( IGP_Mirror_Rewriter::walk_html( $body, $info['url'], $rewrite ), $child ), IGP_Mirror_Rewriter::SCHEME_SCRIPT )
				: IGP_Mirror_Rewriter::walk_css( $body, $info['url'], $rewrite );
			file_put_contents( $path, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	/**
	 * Make sure the mirrors folder exists and can't run server-side code or list
	 * its files.
	 *
	 * @param string $dir Folder.
	 * @return bool
	 */
	public static function protect( $dir ) {
		if ( ! wp_mkdir_p( $dir ) || ! wp_is_writable( $dir ) ) {
			return false;
		}
		$files = array(
			'.htaccess'  => "# Integrate GitHub Pages: copies of static sites. No server-side code runs here.\n"
				. "Options -Indexes -ExecCGI\n"
				. "<IfModule mod_php.c>\nphp_flag engine off\n</IfModule>\n"
				. "<IfModule mod_php7.c>\nphp_flag engine off\n</IfModule>\n"
				. "<FilesMatch \"\\.(php[0-9]?|phtml|phar|pl|py|cgi|sh|asp|aspx|jsp)$\">\nRequire all denied\n</FilesMatch>\n"
				. "RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><handlers accessPolicy=\"Read\" /><directoryBrowse enabled=\"false\" /></system.webServer></configuration>\n",
			'index.html' => '',
		);
		foreach ( $files as $name => $content ) {
			if ( ! file_exists( $dir . '/' . $name ) ) {
				file_put_contents( $dir . '/' . $name, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
		}
		return true;
	}

	/**
	 * Remove old copies of a site, keeping the current and the previous one.
	 *
	 * @param string $site_dir Site folder.
	 * @param string $keep     Current version.
	 * @param string $previous Previous version.
	 */
	private static function prune( $site_dir, $keep, $previous ) {
		foreach ( (array) glob( $site_dir . '/*', GLOB_ONLYDIR ) as $path ) {
			$name = basename( $path );
			if ( $name !== $keep && $name !== $previous ) {
				self::remove( $path );
			}
		}
		// Unfinished downloads older than a day.
		foreach ( (array) glob( $site_dir . '/.tmp-*', GLOB_ONLYDIR ) as $path ) {
			if ( filemtime( $path ) < time() - DAY_IN_SECONDS ) {
				self::remove( $path );
			}
		}
	}

	/**
	 * Delete a folder inside the mirrors folder, with everything in it.
	 *
	 * @param string $path Folder.
	 * @return bool
	 */
	public static function remove( $path ) {
		$root = realpath( self::root()['dir'] );
		$real = realpath( $path );
		// Never outside the mirrors folder, never the folder itself.
		if ( ! $root || ! $real || 0 !== strpos( $real, $root . DIRECTORY_SEPARATOR ) || ! is_dir( $real ) ) {
			return false;
		}
		$items = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $real, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $items as $item ) {
			if ( $item->isDir() && ! $item->isLink() ) {
				@rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			} else {
				wp_delete_file( $item->getPathname() );
			}
		}
		return @rmdir( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}

	/**
	 * Delete every copy of a saved page.
	 *
	 * @param int $id Saved page id.
	 */
	public static function delete( $id ) {
		self::remove( self::root()['dir'] . '/' . (int) $id );
		delete_post_meta( (int) $id, self::META );
	}
}
