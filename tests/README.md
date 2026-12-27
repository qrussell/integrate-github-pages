# Tests

Three suites. CI runs all of them on every merge request, on `main` and before a release
(`.gitlab-ci.yml` on GitLab, `.github/workflows/ci.yml` on GitHub).

| Suite | Where | What it checks | Run it |
|---|---|---|---|
| Unit | `tests/Unit/` | The pure parts, with no WordPress: URL handling, CSS scoping, the inline renderer, mirror link rewriting, the theme bridge, embed markup, View details. | `composer test` |
| Integration | `tests/Integration/` | The plugin inside a real WordPress with a real database: saved pages and Settings, fetching, background sync and stored copies, the Mirrored app, every engine and its fallbacks, shortcodes, the HTML snippet, the block, the classic widget, the REST API, the Divi and Elementor modules, the admin screens, the full-width template, uninstall, and the translations (each complete, loaded by the PHP screens, the block editor and the Divi 5 module, and regional variants such as `es_AR` or `fr_CA` falling back to the closest included language). | `composer test:integration` |
| Browser scripts | `tests/js/` | `assets/js/igp-frame.js` (the WordPress page), `igp-child.js` (inside the embedded site) and `igp-loader.js` (the HTML snippet), in [jsdom](https://github.com/jsdom/jsdom): auto-height, hiding the site's header and footer, menu bars kept in view, section menus, light and dark mode, the theme bridge and links that leave the frame. | `npm test` |

Tests named "regression x.y.z" pin a bug fixed in that version, so it can't come back.

## Integration tests

They use WordPress's own test suite: [wp-phpunit/wp-phpunit](https://github.com/wp-phpunit/wp-phpunit),
with WordPress itself from [johnpbloch/wordpress-core](https://github.com/johnpbloch/wordpress-core).
`composer install` installs both. They need an empty MySQL or MariaDB database, **which the
tests wipe**:

```sh
# For example with Docker:
docker run -d --name igp-db -p 3306:3306 -e MARIADB_ROOT_PASSWORD=root -e MARIADB_DATABASE=wordpress_test mariadb:11

WP_TESTS_DB_PASS=root composer test:integration
WP_MULTISITE=1 WP_TESTS_DB_PASS=root composer test:integration    # as a multisite network
```

| Variable | Default |
|---|---|
| `WP_TESTS_DB_HOST` | `127.0.0.1` |
| `WP_TESTS_DB_NAME` | `wordpress_test` |
| `WP_TESTS_DB_USER` | `root` |
| `WP_TESTS_DB_PASS` | (empty) |
| `WP_MULTISITE` | `0` (`1` runs the suite as a multisite network) |

To test another WordPress version, for example the oldest the plugin supports:

```sh
composer require --dev -W "johnpbloch/wordpress-core:6.4.*" "wp-phpunit/wp-phpunit:6.4.*"
```

(then `git checkout composer.json` to go back).

No test reaches the internet. `IGP_TestCase` (`tests/Integration/class-igp-testcase.php`)
answers every HTTP request from a fake web that each test fills with `serve()`, records the
URLs requested in `$this->requests`, and answers 404 for anything else. Use it for new tests:

```php
class MyTest extends IGP_TestCase {
	public function test_something() {
		$this->serve_demo();                       // https://demo.example.com/app/ and its stylesheet
		$id = $this->saved_page( array( 'mode' => 'inline' ) );
		IGP_Sync::sync( $id );                     // make the stored copy
		$this->assertStringContainsString( 'Hello from the app.', IGP_Embed::render( $id ) );
	}
}
```

Divi and Elementor aren't installed in the test site by default. `tests/Integration/stubs/builders.php`
provides just enough of their base classes to check the plugin's modules: the settings they
offer and what they render.

**Real Divi.** Divi is a paid theme, so it is kept out of this repository (which mirrors to
public GitHub), in the private GitLab project
[lab/wp-test-fixtures](https://gitlab.cielocloud.dev/lab/wp-test-fixtures) as
`themes/divi4/Divi.zip` (Divi 4) and `themes/divi5/Divi.zip` (Divi 5). The GitLab job `integration-divi` clones that project with its own job
token (this project is on its CI/CD job token allowlist, so no token is stored), installs each Divi
into the test WordPress and runs the whole suite with it active (one job per version), including
`tests/Integration/DiviTest.php`. GitHub has no access, so its CI uses the stand-ins only. To
run it locally, unzip Divi into `vendor/johnpbloch/wordpress-core/wp-content/themes/` and run
`IGP_TEST_THEME=Divi composer test:integration`. Without Divi, `DiviTest` is skipped.

## Browser script tests

Node 22 or later:

```sh
npm ci
npm test
```

`tests/js/helpers.js` loads a script from `assets/js/` into a jsdom window. jsdom has no
layout, so sizes and positions the scripts measure are set by hand (`size()`, `box()`), and a
frame's parent is a second window whose `postMessage` is recorded.

Not covered here: the block editor script (`igp-block.js`) and the Divi 5 builder script
(`igp-divi5.js`), which run inside those editors.

## License conformance test kit

The optional license comes from the Cielo License SDK (`cielo-license/`, never edited). `tests/Integration/LicenseTest.php` checks how the plugin uses it. The SDK's behaviour against the store is checked by the license server's conformance test kit, from a checkout of the server tag that matches the SDK version (`cielo-license/cielo-license.php`; 1.2.6 = server `v1.4.9`). Run it on the built zip, before every release:

```sh
bin/build-zip.sh && unzip -q dist/integrate-github-pages.zip -d /tmp/kit
php <server checkout>/test-kit/check-files.php /tmp/kit/integrate-github-pages
# A throwaway WordPress site with the plugin installed and active (the kit runs uninstall.php):
php <server checkout>/test-kit/play-store.php --wp=/path/to/wordpress --plugin=integrate-github-pages --test-site
```

Expected warnings in `check-files.php`: one server address (the store's License API is on its own site, so there is no separate fallback) and `class-igp-update-details.php` (it only completes View details and offers no downloads).
