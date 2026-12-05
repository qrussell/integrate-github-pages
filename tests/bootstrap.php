<?php
/**
 * Loads the plugin's pure classes (no WordPress calls) for unit tests.
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/class-igp-url.php';
require_once dirname( __DIR__ ) . '/includes/class-igp-css-scoper.php';
require_once dirname( __DIR__ ) . '/includes/class-igp-inline-renderer.php';
require_once dirname( __DIR__ ) . '/includes/class-igp-theme-bridge.php';
require_once dirname( __DIR__ ) . '/includes/class-igp-mirror-rewriter.php';
