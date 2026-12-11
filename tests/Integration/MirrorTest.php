<?php
/**
 * Mirrored app: copying a site into uploads, rewriting it, swapping copies
 * atomically and keeping the last complete copy.
 *
 * @package IntegrateGitHubPages
 */

/**
 * Mirror.
 */
class MirrorTest extends IGP_TestCase {

	const SITE = 'https://demo.example.com/app/';

	public function set_up() {
		parent::set_up();
		_set_cron_array( array() );
	}

	/**
	 * A small app: two pages, a stylesheet with an image, a script, and links
	 * to another site and to a page outside the app's folder.
	 *
	 * @param string $body Extra markup in the start page's body.
	 */
	private function serve_app( $body = '' ) {
		$this->serve(
			self::SITE,
			'<!DOCTYPE html><html><head><title>App</title><link rel="stylesheet" href="css/app.css"><script src="js/app.js"></script></head>'
			. '<body><nav><a href="about.html">About</a> <a href="https://other.example.net/x">Elsewhere</a> <a href="/other-app/">Other</a></nav>'
			. '<main><h1>App</h1><img src="img/logo.png" alt="">' . $body . '</main></body></html>'
		);
		$this->serve( self::SITE . 'about.html', '<!DOCTYPE html><html><head><link rel="stylesheet" href="css/app.css"></head><body><a href="./">Home</a></body></html>' );
		$this->serve( self::SITE . 'css/app.css', 'body{background:url(../img/bg.png)}' );
		$this->serve( self::SITE . 'js/app.js', 'console.log("app");' );
		$this->serve( self::SITE . 'img/logo.png', "\x89PNG logo" );
		$this->serve( self::SITE . 'img/bg.png', "\x89PNG bg" );
	}

	private function mirrored_page() {
		return IGP_Sources::get( $this->saved_page( array( 'mode' => 'mirror', 'scripts' => '1' ) ) );
	}

	private function dir_of( $source ) {
		$m = IGP_Mirror::current( $source['id'] );
		// Files keep their path on the site: https://demo.example.com/app/x is app/x.
		return IGP_Mirror::root()['dir'] . '/' . $source['id'] . '/' . $m['version'] . '/app';
	}

	public function test_copies_the_site_and_points_it_at_the_copy() {
		$this->serve_app();
		$source = $this->mirrored_page();

		$this->assertTrue( IGP_Mirror::sync( $source ) );
		$m   = IGP_Mirror::current( $source['id'] );
		$dir = $this->dir_of( $source );

		$this->assertSame( 'app/index.html', $m['entry'] );
		$this->assertSame( 6, $m['files'] );
		foreach ( array( 'index.html', 'about.html', 'css/app.css', 'js/app.js', 'img/logo.png', 'img/bg.png' ) as $file ) {
			$this->assertFileExists( $dir . '/' . $file );
		}

		$index = file_get_contents( $dir . '/index.html' );
		$this->assertStringContainsString( 'href="css/app.css"', $index );
		$this->assertStringContainsString( 'href="about.html"', $index );
		$this->assertStringContainsString( 'https://other.example.net/x', $index, 'Other sites are left alone.' );
		$this->assertStringContainsString( 'https://demo.example.com/other-app/', $index, 'Pages outside the app load from the original site.' );
		$this->assertStringContainsString( 'url("../img/bg.png")', file_get_contents( $dir . '/css/app.css' ) );

		$url = IGP_Mirror::url( $source );
		$this->assertStringStartsWith( IGP_Mirror::root()['url'] . '/' . $source['id'] . '/', $url );
		$this->assertStringEndsWith( '/app/index.html', $url );
	}

	public function test_pages_get_the_helper_script() {
		$this->serve_app();
		$source = $this->mirrored_page();
		IGP_Mirror::sync( $source );
		$dir = $this->dir_of( $source );
		foreach ( array( 'index.html', 'about.html' ) as $page ) {
			$this->assertMatchesRegularExpression( '#<script[^>]+src="[^"]*assets/js/igp-child\.js\?ver=#', file_get_contents( $dir . '/' . $page ), $page );
		}
	}

	/**
	 * Regression (0.2.9): a site whose text mentions igp-child.js still gets the script.
	 */
	public function test_a_page_that_mentions_the_helper_still_gets_it() {
		$this->serve_app( '<p>Add <code>&lt;script src="igp-child.js"&gt;</code> to your site.</p>' );
		$source = $this->mirrored_page();
		IGP_Mirror::sync( $source );
		$this->assertMatchesRegularExpression( '#<script[^>]+src="[^"]*assets/js/igp-child\.js\?ver=#', file_get_contents( $this->dir_of( $source ) . '/index.html' ) );
	}

	public function test_the_folder_refuses_to_run_code() {
		$this->serve_app();
		IGP_Mirror::sync( $this->mirrored_page() );
		$root = IGP_Mirror::root()['dir'];
		$this->assertStringContainsString( 'php_flag engine off', file_get_contents( $root . '/.htaccess' ) );
		$this->assertStringContainsString( 'Options -Indexes', file_get_contents( $root . '/.htaccess' ) );
		$this->assertFileExists( $root . '/web.config' );
		$this->assertFileExists( $root . '/index.html' );
	}

	public function test_a_failed_copy_keeps_the_last_complete_one() {
		$this->serve_app();
		$source = $this->mirrored_page();
		IGP_Mirror::sync( $source );
		$before = IGP_Mirror::current( $source['id'] );

		$this->serve( self::SITE, 'Down', array( 'status' => 503 ) );
		$error = IGP_Mirror::sync( $source );
		$this->assertWPError( $error );
		$this->assertStringContainsString( '503', $error->get_error_message() );
		$this->assertSame( $before['version'], IGP_Mirror::current( $source['id'] )['version'] );
		$this->assertSame( array(), glob( IGP_Mirror::root()['dir'] . '/' . $source['id'] . '/.tmp-*' ), 'The unfinished download is removed.' );
	}

	public function test_an_unchanged_site_keeps_its_copy() {
		$this->serve_app();
		$source = $this->mirrored_page();
		IGP_Mirror::sync( $source );
		$first = IGP_Mirror::current( $source['id'] )['version'];
		$this->assertTrue( IGP_Mirror::sync( $source ) );
		$this->assertSame( $first, IGP_Mirror::current( $source['id'] )['version'] );
	}

	public function test_a_changed_site_swaps_and_keeps_one_backup() {
		$this->serve_app();
		$source  = $this->mirrored_page();
		$site    = IGP_Mirror::root()['dir'] . '/' . $source['id'];
		$version = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$this->serve( self::SITE . 'js/app.js', 'console.log(' . $i . ');' );
			$this->assertTrue( IGP_Mirror::sync( $source ) );
			$version[] = IGP_Mirror::current( $source['id'] )['version'];
			sleep( 1 ); // Versions are named by the second.
		}
		$this->assertCount( 3, array_unique( $version ) );
		$left = array_map( 'basename', glob( $site . '/*', GLOB_ONLYDIR ) );
		sort( $left );
		$this->assertSame( array( $version[1], $version[2] ), $left, 'The current copy and the one before it.' );
	}

	public function test_a_start_page_that_redirects_elsewhere_is_refused() {
		$this->serve( self::SITE, '<html><body>Moved</body></html>', array( 'final' => 'https://elsewhere.example.org/' ) );
		$error = IGP_Mirror::sync( $this->mirrored_page() );
		$this->assertSame( 'igp_mirror_start', $error->get_error_code() );
	}

	public function test_only_static_files_are_written() {
		$this->serve_app( '<a href="shell.php">x</a><script src="evil.php"></script>' );
		$this->serve( self::SITE . 'evil.php', '<?php echo 1;', array( 'type' => 'application/x-httpd-php' ) );
		$source = $this->mirrored_page();
		IGP_Mirror::sync( $source );
		$php = array();
		$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( IGP_Mirror::root()['dir'], FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			if ( preg_match( '/\.(php\d?|phtml|phar)$/i', $file->getFilename() ) ) {
				$php[] = $file->getPathname();
			}
		}
		$this->assertSame( array(), $php );
	}

	public function test_remove_never_leaves_the_mirrors_folder() {
		IGP_Mirror::protect( IGP_Mirror::root()['dir'] );
		$outside = get_temp_dir() . 'igp-outside-' . wp_generate_password( 6, false );
		wp_mkdir_p( $outside );
		$this->assertFalse( IGP_Mirror::remove( $outside ) );
		$this->assertFalse( IGP_Mirror::remove( IGP_Mirror::root()['dir'] ), 'Not the mirrors folder itself.' );
		$this->assertFalse( IGP_Mirror::remove( IGP_Mirror::root()['dir'] . '/../' ) );
		$this->assertDirectoryExists( $outside );
		rmdir( $outside );
	}

	public function test_deleting_a_saved_page_deletes_its_copies() {
		$this->serve_app();
		$source = $this->mirrored_page();
		IGP_Mirror::sync( $source );
		wp_delete_post( $source['id'], true );
		$this->assertDirectoryDoesNotExist( IGP_Mirror::root()['dir'] . '/' . $source['id'] );
	}

	public function test_wanted() {
		$this->assertFalse( IGP_Mirror::wanted( array( 'scripts' => false, 'mode' => 'mirror' ) ), 'Never without trusted scripts.' );
		$this->assertTrue( IGP_Mirror::wanted( array( 'scripts' => true, 'mode' => 'mirror' ) ) );
		$this->assertFalse( IGP_Mirror::wanted( array( 'scripts' => true, 'mode' => 'auto' ), array( 'has_scripts' => false ) ) );
		$this->assertTrue( IGP_Mirror::wanted( array( 'scripts' => true, 'mode' => 'auto' ), array( 'has_scripts' => true ) ) );
		$this->assertFalse( IGP_Mirror::wanted( array( 'scripts' => true, 'mode' => 'iframe' ), array( 'has_scripts' => true ) ) );
	}

	public function test_sync_now_makes_the_copy_and_the_embed_uses_it() {
		$this->serve_app();
		$id     = $this->saved_page( array( 'mode' => 'mirror', 'scripts' => '1' ) );
		$result = IGP_Sync::sync( $id );
		$this->assertTrue( $result['mirror'] );

		$html = IGP_Embed::render( $id );
		$this->assertStringContainsString( 'igp-embed--mirror', $html );
		$this->assertStringContainsString( IGP_Mirror::root()['url'] . '/' . $id . '/', $html );
	}

	public function test_a_failed_mirror_is_reported_to_editors() {
		$this->serve( self::SITE, self::page() );
		$id = $this->saved_page( array( 'mode' => 'mirror', 'scripts' => '1' ) );
		IGP_Sync::sync( $id );
		$this->serve( self::SITE, 'x', array( 'status' => 500 ) );
		IGP_Sync::sync( $id );
		$this->assertNotEmpty( get_post_meta( $id, '_igp_mirror_error', true ) );
	}
}
