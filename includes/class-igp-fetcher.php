<?php
/**
 * Fetches pages and stylesheets over HTTP with WordPress's safe HTTP API.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTTP fetcher.
 */
class IGP_Fetcher {

	/** Largest page or stylesheet the plugin will read, in bytes. */
	const MAX_BYTES = 3145728;

	/**
	 * Fetch a URL.
	 *
	 * wp_safe_remote_get() refuses local and private network addresses, so a
	 * saved URL can't be used to reach the server's own network.
	 *
	 * @param string $url  URL to fetch.
	 * @param string $kind "page" or "css": what the response should be.
	 * @return array|WP_Error Array with 'body' and 'url' (the final URL after redirects).
	 */
	public static function get( $url, $kind = 'page' ) {
		if ( ! IGP_Url::is_http( $url ) ) {
			return new WP_Error( 'igp_bad_url', __( 'The URL is not a valid http(s) address.', 'integrate-github-pages' ) );
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => (int) apply_filters( 'igp_fetch_timeout', 10 ),
				'redirection'         => 5,
				'limit_response_size' => self::MAX_BYTES,
				'user-agent'          => 'IntegrateGitHubPages/' . IGP_VERSION . '; ' . home_url( '/' ),
				'headers'             => array( 'Accept' => 'page' === $kind ? 'text/html,application/xhtml+xml' : 'text/css,*/*;q=0.1' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'igp_http',
				/* translators: %s: error message from the HTTP request. */
				sprintf( __( 'Could not connect: %s', 'integrate-github-pages' ), $response->get_error_message() )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error(
				'igp_status',
				/* translators: %d: HTTP status code. */
				sprintf( __( 'The site answered with HTTP status %d.', 'integrate-github-pages' ), $code ),
				array( 'status' => $code )
			);
		}

		$type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
		if ( 'page' === $kind && '' !== $type && false === strpos( $type, 'html' ) ) {
			return new WP_Error(
				'igp_type',
				/* translators: %s: content type. */
				sprintf( __( 'The URL is not an HTML page (%s).', 'integrate-github-pages' ), $type )
			);
		}

		$body = (string) wp_remote_retrieve_body( $response );
		if ( '' === trim( $body ) ) {
			return new WP_Error( 'igp_empty', __( 'The page is empty.', 'integrate-github-pages' ) );
		}

		// The final URL after redirects, so relative links resolve correctly.
		$final = $url;
		if ( isset( $response['http_response'] ) && is_object( $response['http_response'] ) && method_exists( $response['http_response'], 'get_response_object' ) ) {
			$raw = $response['http_response']->get_response_object();
			if ( is_object( $raw ) && ! empty( $raw->url ) ) {
				$final = $raw->url;
			}
		}

		return array(
			'body' => $body,
			'url'  => $final,
		);
	}
}
