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
string with a placeholder. JavaScript uses `wp.i18n.__()`; register the script with
`wp_set_script_translations()` so the block editor gets its texts.

The plugin ships Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese in `languages/`: a `.po` file per language
(the one to edit), and the `.mo` and `.json` files WordPress reads, built from it. After
changing strings, run [WP-CLI](https://wp-cli.org/)'s i18n command through:

```sh
bin/update-translations.sh            # WP="php wp-cli.phar" to use a downloaded WP-CLI
```

It regenerates `languages/integrate-github-pages.pot`, adds new texts to each `.po` file
(untranslated) and rebuilds the `.mo` and `.json` files. Translate the new texts in each
`.po` file (Poedit, or any text editor), run the script again and commit everything in
`languages/`. `tests/Integration/TranslationsTest.php` fails while any text is missing a
translation or a translation changes a placeholder such as `%s` or `%1$s`.

To add a language, copy the template to `languages/integrate-github-pages-<locale>.po`,
set its `Language` and `Plural-Forms` headers, translate it, run the script and add the
locale to `TranslationsTest::locales()`. For a new language (not a variant of one already
included), add it to `IGP_I18n::FALLBACKS` so the language's other variants use it too.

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
