# Contributing to Integrate GitHub Pages

Thanks for helping make the plugin better. Bug reports, ideas and code are all welcome.

## Where things happen

The code is developed in a private GitLab repository. This GitHub repository is an
automatic mirror of it: `main` and the release tags are copied here after every change.

- **Issues:** open them here on GitHub. Use the bug report or feature request form.
- **Pull requests:** welcome here too, but they can't be merged on GitHub, because the
  mirror would overwrite them. Instead, an accepted pull request is applied in the main
  repository with you credited as the author, and arrives here with the next mirror push.
  The pull request is then closed with a link to the commit.
- **Security problems:** please don't open a public issue. See [SECURITY.md](SECURITY.md).

## Before you start

For anything bigger than a small fix, open an issue first so we can agree on the approach.

## Setting up

You need PHP 7.4 or later, with the DOM extension, and [Composer](https://getcomposer.org/).

```sh
composer install
composer test        # PHPUnit unit tests
composer lint        # PHP_CodeSniffer rules in phpcs.xml.dist
composer test:integration   # The plugin in a real WordPress (needs a MySQL/MariaDB database)
npm ci && npm test          # The browser scripts in assets/js (Node 22+)
```

[tests/README.md](../tests/README.md) explains the three test suites and how to run the
integration tests against a database.

To try the plugin, copy or symlink the folder into a WordPress site's
`wp-content/plugins/` (WordPress 6.4 or later) and activate it. Add a saved page under
**GitHub Pages → Add page** with any public site, for example
`https://example.github.io/my-app/`, and place its shortcode on a page.

## Translations

Wrap every string people see in `__()`, `esc_html__()` or a sibling with the
`integrate-github-pages` text domain, and add a `/* translators: */` comment above any
string with a placeholder. After changing strings, regenerate the template with
[WP-CLI](https://wp-cli.org/):

```sh
wp i18n make-pot . languages/integrate-github-pages.pot \
  --exclude=plugin-update-checker,vendor,tests,docs,bin,dist \
  --headers='{"Report-Msgid-Bugs-To":"https://github.com/qrussell/integrate-github-pages/issues"}'
```

## Guidelines

- Keep the plugin dependency-free at runtime: plain PHP and vanilla JavaScript, no build step.
- Escape output, check nonces and capabilities, and fetch remote pages with `wp_safe_remote_get()`.
- Never show visitors an error: if something can't load, fall back to the iframe and tell
  logged-in editors why.
- Check changes with each engine (Isolated, Blended inline, Seamless iframe, Mirrored app),
  in at least one builder, and in light and dark mode.
- Add or update a test with every change: `tests/Unit/` for the renderer, CSS scoping, URL
  handling and the theme bridge, `tests/Integration/` for anything that uses WordPress (saved
  pages, sync, mirrors, engines, shortcodes, blocks, modules, REST, admin), `tests/js/` for
  the scripts in `assets/js/`. A bug fix comes with a test that fails without the fix.
- Write commit messages in the imperative, in sentence case ("Keep the section menu below the admin bar").
- Note user-facing changes for the changelog in your pull request description.
- Use example addresses (`example.com`, `example.github.io`) in docs, tests and issues.

By contributing, you agree that your work is licensed under the
[GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html), like the rest of the plugin.
