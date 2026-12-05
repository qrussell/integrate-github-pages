# Project website

The project website is a static page in this `docs/` folder, built for GitHub Pages. Once Pages is turned on (below), it is served at **https://qrussell.github.io/integrate-github-pages/**. No custom domain is set up yet.

| File | What it is |
|---|---|
| `docs/index.html` | The whole site in one file: hero, features, engines, resilience, section menu, builders, light and dark mode, get started, FAQ. Styles and scripts are inline. |
| `docs/.nojekyll` | Tells GitHub Pages to serve the files as they are, without Jekyll |
| `docs/USER_GUIDE.md`, `docs/RELEASING.md`, `docs/WEBSITE.md` | Documentation. GitHub Pages serves them too, but the site doesn't link to them as pages. |

There is no build step: edit the file and push. `docs/` is left out of the plugin zip (`.gitattributes` `export-ignore`).

## Turn on GitHub Pages (one time)

GitLab is the primary repository and push-mirrors to GitHub, so the site reaches GitHub when it is merged into `main` on GitLab. Then:

1. Open **https://github.com/qrussell/integrate-github-pages/settings/pages** (repository **Settings → Pages**).
2. Under **Build and deployment → Source**, choose **Deploy from a branch**.
3. Under **Branch**, choose **`main`** and the folder **`/docs`**, then click **Save**.
4. Wait a minute or two. The **Actions** tab shows a *pages build and deployment* run; when it is green, the address appears at the top of the Pages settings page.
5. Optional: tick **Enforce HTTPS** (on by default for `github.io` addresses).

Every later push to `main` (including the mirror push from GitLab) republishes the site automatically. Nothing needs to be changed or merged on GitHub itself, which keeps the mirror in step.

### Custom domain (optional)

To serve the site on a domain of your own, for example `igp.example.org`:

1. At the DNS provider, add a `CNAME` record for `igp` that points to `qrussell.github.io`.
2. On GitHub, enter the domain under **Settings → Pages → Custom domain** and tick **Enforce HTTPS**.
3. Add `docs/CNAME` in GitLab, holding just the domain, through a merge request. **Keep this file.** GitHub stores the custom domain in it, and the mirror push replaces GitHub's `main` with GitLab's, so if the file is missing from GitLab, every merge removes the domain from the site.

## Preview locally

```sh
cd docs
python3 -m http.server 8000
# open http://localhost:8000
```

## How the dynamic parts work

Everything runs in the visitor's browser; GitHub Pages only serves files.

- **Theme:** dark by default, with a light/dark toggle that remembers the choice in the visitor's browser (`localStorage` key `gp-scheme`). `?theme=light` or `?igp_scheme=light` in the address picks one.
- **Embedded in WordPress:** the page follows the plugin's light and dark mode (`igp:scheme` messages and events, and the `dark`/`light` classes on `<html>`), so it can be used as a live example of the plugin, and it reads the theme's accent colour from `--igp-accent`.
- **Downloads:** the buttons link to the latest GitHub release, `https://github.com/qrussell/integrate-github-pages/releases/latest`.
- **Without JavaScript** everything is still readable: the animated parts only start when scripts run, and animations are turned off for visitors who ask their device for reduced motion.
