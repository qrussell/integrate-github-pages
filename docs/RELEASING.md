# Releasing Integrate GitHub Pages

GitLab (`gitlab.cielocloud.dev/lab/integrate-github-pages`) is the main repository. A push mirror copies `main` and `v*` tags to GitHub (`qrussell/integrate-github-pages`). Never push to GitHub directly. Each site builds its own release from the same tag:

| Where  | What runs                         | Result                                                                    |
|--------|-----------------------------------|---------------------------------------------------------------------------|
| GitLab | `.gitlab-ci.yml`                  | GitLab release, zip in the project's package registry                     |
| GitHub | `.github/workflows/release.yml`   | GitHub release with `integrate-github-pages.zip` (used by the auto-updater) |

Both run `bin/build-zip.sh`, so the zips have the same contents, and both publish `bin/release-notes.sh`, so the notes match.

On merge requests and `main`, GitLab also runs the checks: PHP syntax, the PHPUnit unit tests and the blocking PHPCS rules in `phpcs.xml.dist`, each on PHP 7.4, 8.3 and 8.5; the integration tests in a real WordPress with a MariaDB service on the same PHP versions, once as a multisite network and once on the oldest supported WordPress (6.4); the browser script tests (`npm test`); and a full WordPress Coding Standards report that is allowed to fail. The release job needs all of them except the report (see [tests/README.md](../tests/README.md)). GitHub runs the same checks on the same PHP versions (`.github/workflows/ci.yml`) on every mirrored push to `main`, and again on the tag before it releases. **Keep the PHP lists in `.gitlab-ci.yml` and `ci.yml` the same**: when they differed (GitLab tested only the newest PHP, GitHub 8.3), a test that failed only on 8.3 went unnoticed until the GitHub release of 0.2.5 failed after tagging. Before tagging, check that GitHub's CI run for the `main` commit you are about to tag passed.

Updates come through the Cielo License Server (the license SDK in `cielo-license/`, an unchanged copy of the server's SDK, with its settings in `cielo-license.json`; the License box is in `includes/license.php`), for every site, with or without a license. The server decides where they come from; for this plugin its product row (filled in from `cielo-license.json`) says *Updates from: GitHub releases* and *Sites without a license: Can update*, so sites download the **first asset** of the newest non-draft GitHub release, `integrate-github-pages.zip`, and check it against GitHub's SHA-256 digest. Keep that zip the release's first and only asset, with `cielo-license/` and `cielo-license.json` in it. Before every release, run the license server's conformance test kit (`test-kit/check-files.php` and `test-kit/play-store.php`, from the checkout of the server tag that matches the SDK version in `cielo-license/cielo-license.php`). To upgrade the SDK, replace the `cielo-license/` folder with a fresh copy (Licenses > Integrate on cielocloud.org, or `bin/copy-sdk.sh` in the server repository); never edit it. Before the first release with the license client, the product row must exist on cielocloud.org, or sites get no updates.

## Previews

A preview uses `X.Y.Z-beta.N` or `X.Y.Z-rc.N` in every version place, its own CHANGELOG section and the tag `vX.Y.Z-beta.N`. Never use `-preview`: PHP's `version_compare()` reads the `p` as a patch level, so `1.0.0-preview` counts as newer than `1.0.0`. GitHub publishes any tag with a `-` as a pre-release. The license server's *Betas* setting decides who is offered one (by default only sites already running a beta).

## Cutting a release

All code changes for the release must already be merged. Do the bump in a `release/X.Y.Z` branch with one commit, "Release X.Y.Z: <headline>", through a merge request.

1. Bump the version in these places:
   - `Version:` and `IGP_VERSION` in `integrate-github-pages.php`
   - `Stable tag:` in `readme.txt` (and `Tested up to:` once the plugin has been tested on a newer WordPress: major version only, for example `7.0`)
   - the "It covers version" line at the top of `docs/USER_GUIDE.md`
2. Write the release notes in two places, with the same changes in each:
   - a `## X.Y.Z (YYYY-MM-DD)` section at the top of `CHANGELOG.md`: a one-line summary, then `### New`, `### Security`, `### Fixes`, `### Under the hood`, `### Upgrading` as needed. This section becomes the release notes on **both** GitLab and GitHub, word for word, so write for site owners and use full links (not `docs/...` paths).
   - a short `= X.Y.Z =` entry under `== Changelog ==` in `readme.txt`, for WordPress, and a one- or two-line `= X.Y.Z =` entry under `== Upgrade Notice ==` saying why to update (shown in the WordPress updates screen; keep it under 300 characters).

   If the release changes the plugin's text, regenerate `languages/integrate-github-pages.pot` (see CONTRIBUTING). If it adds a connection to another service or stores new data, update `== External services ==` and `== Privacy ==` in `readme.txt` and the data table in `docs/USER_GUIDE.md`.

   `bin/release-notes.sh X.Y.Z` prints exactly what the release pages will show. If you later edit an old CHANGELOG section, run the **Sync release notes** workflow on GitHub (Actions tab) to update the GitHub release pages, and update the GitLab release description to match.
3. Check, then merge the release merge request on GitLab:

   ```bash
   bin/release-notes.sh X.Y.Z
   RELEASE_TAG=vX.Y.Z bin/build-zip.sh && unzip -l dist/integrate-github-pages.zip
   ```

4. Tag the merge commit on `main` with an annotated tag and push it to GitLab:

   ```bash
   git fetch origin main && git checkout origin/main
   git tag -a vX.Y.Z -m "Integrate GitHub Pages X.Y.Z"
   git push origin vX.Y.Z
   ```

The build fails if the tag doesn't match the `Version:` header, `IGP_VERSION` or the `Stable tag`.

To build a zip locally, run `bin/build-zip.sh` on Linux, macOS or Git Bash, or `build-zip.ps1` on Windows. To run the checks: `composer install`, then `composer test`, `composer lint` and `composer lint:wpcs`; `composer test:integration` with a test database, and `npm ci && npm test` (see [tests/README.md](../tests/README.md)).

## Verifying

- GitLab: the tag pipeline's `build` job uploads the zip to the package registry and `release` creates the release.
- GitHub: the mirror pushes the tag within about a minute and the **Release** workflow runs. `releases/latest` must show the new tag with exactly one asset, `integrate-github-pages.zip`.
- The GitLab release description and the GitHub release body should both equal `bin/release-notes.sh X.Y.Z`.

## One-time setup

### GitLab

- **Runner:** the jobs use the instance's shared Docker runner with the `php`, `composer:2`, `debian:bookworm-slim` and `registry.gitlab.com/gitlab-org/release-cli` images. It needs outbound HTTPS to Docker Hub, `registry.gitlab.com`, Packagist and GitHub (Composer downloads).
- **Protected branch:** `main`, allowed to push: No one, allowed to merge: Maintainers.
- **Protected tags:** `v*`, allowed to create: Maintainers.

### Push mirror to GitHub

Under **Settings → Repository → Mirroring repositories**:

- URL: `https://github.com/qrussell/integrate-github-pages.git`
- Direction: Push, "Mirror only protected branches" on
- Password: a GitHub fine-grained token for that repo with **Contents: Read and write** and **Workflows: Read and write**. Without the Workflows permission, GitHub rejects pushes that change `.github/workflows/`.

On GitHub, make sure Actions are enabled for the repository (**Settings → Actions → General**). The workflows use the built-in `GITHUB_TOKEN`, so they need no secrets.

### GitHub wiki

The [wiki](https://github.com/qrussell/integrate-github-pages/wiki) is a copy of the docs, never edited by hand. On every push to `main` that changes `docs/`, `CHANGELOG.md` or the wiki tooling, the **Wiki** workflow (`.github/workflows/wiki.yml`) runs `bin/build-wiki.py` and replaces the wiki's pages with the result: one page per file (`docs/USER_GUIDE.md` → *User-Guide*, `CHANGELOG.md` → *Changelog*, `docs/WEBSITE.md` → *Website-Setup*, and so on), plus a sidebar and a footer. Pages that exist only for the wiki are in `docs/wiki/`: `Home.md` (the front page, with the website banner and screenshots) and `Screenshots.md` (the gallery). Write them like any other doc, linking to `../USER_GUIDE.md` and `../images/…`. Links between docs become wiki links, links to other files point at the repository, and images (screenshots) load from the same commit on `raw.githubusercontent.com`, so use ordinary relative paths in the docs. This is the one thing pushed to GitHub directly; the wiki is a separate repository that the mirror doesn't touch.

One time, before the first run:

1. **Settings → General → Features:** tick **Wikis**, and keep **Restrict editing to collaborators only** ticked so visitors can't edit it.
2. Open the **Wiki** tab and **Create the first page** (any text; it is replaced). GitHub creates the wiki's repository only then.
3. Run the workflow once from the **Actions** tab (**Wiki → Run workflow**), or wait for the next merge.

The workflow pushes with the built-in token (`contents: write`). If GitHub refuses that push, add a repository secret `WIKI_TOKEN` holding a fine-grained token for this repository with **Contents: Read and write**; the workflow uses it when it exists.

To preview the pages locally: `bin/build-wiki.py /tmp/wiki` and open the files in `/tmp/wiki`.
