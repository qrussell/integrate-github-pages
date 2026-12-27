# Changelog

## 0.3.2 (2026-12-27)

The plugin now comes in eight languages.

### New

- **The plugin speaks eight languages:** English, Spanish for Spain and for Mexico and Latin America, Brazilian Portuguese, French, German, Italian, Dutch and Japanese. Its screens, the block, the widgets and the Divi and Elementor modules follow the site language (**Settings > General**) or each user's profile language. Other variants of these languages, such as Spanish (Argentina), French (Canada) or Swiss German, get the closest one instead of English. The translations were made with AI; corrections are welcome at https://github.com/qrussell/integrate-github-pages/issues. The websites you embed are not translated.

### Fixes

- **The block editor's labels can be translated.** The GitHub Page block never loaded its translations, and the Divi 5 module's labels were always in English.

## 0.3.1 (2026-12-25)

Frames stop flickering on sites with an edge margin, and the plugin's labels say "website" where any website works.

### Changed

- **Labels say "website" where any website works.** The address field is now **Website URL** ("Any website address: GitHub Pages, a custom domain or any other host"), the add screen and submenu are **Add a website**, Compare side by side shows **Original site**, and help texts say "the embedded site" or "the original site" instead of GitHub Pages. The plugin's name and its **GitHub Pages** admin menu stay as they are.

### Fixed

- **Frames no longer flicker on sites whose content starts or ends with a margin.** A Seamless iframe or Mirrored app with auto-height kept switching between two heights (32 px apart on a page whose `<main>` had `margin: 32px auto`), so the WordPress page below it jumped several times a second. A margin that collapses through the edge of the site's `<body>` now counts in the height.

### Under the hood

- **`cielo-license.json` is the license store's own download** for this plugin, instead of a hand-built copy. The license server address and key are unchanged.

## 0.3.0 (2026-12-24)

An optional license from Cielo Cloud. The plugin works the same, updates included, with or without one.

### New

- **Optional license.** GitHub Pages → Settings has a License box: Get license emails a confirm link and activates a free license on this site. The Plugins screen shows "Add license (optional)" until one is active. Nothing in the plugin needs a license.
- **Check for updates** link in the plugin's row on the Plugins screen: asks for a new version at once.

### Under the hood

- **Updates come through Cielo Cloud's license server** (https://cielocloud.org/) for every site, with or without a license, through Cielo Cloud's license code (SDK 1.2.6, in `cielo-license/`), instead of the bundled plugin-update-checker. Checks run in the background, so no page waits for the server. An update the server already allowed still installs when the server can't be reached, for up to 30 days. The server points the plugin at the same GitHub release zip, which is checked against GitHub's SHA-256 digest before it is installed. About twice a day the update check sends the site's domain, the plugin's slug and version, and a short system report (tick "Send only the minimum" in the License box to leave the report out); with a license, also the license email and key. See External services in the readme: https://github.com/qrussell/integrate-github-pages/blob/main/readme.txt
- **`cielo-license.json`** holds the license server's address and public key for the license code, and lets the server set up this product from the GitHub link.

## 0.2.13 (2026-12-09)

The author name is spelled as on the website.

### Changes

- **"By Cielo Cloud Plugins".** The Plugins screen, View details and the Divi module now spell the author "Cielo Cloud Plugins", two words, as on https://cielocloud.org/. The link is unchanged.

## 0.2.12 (2026-12-09)

The plugin is listed as by CieloCloud Plugins, with links to cielocloud.org and the plugin's website.

### Changes

- **Listed as by CieloCloud Plugins.** The Plugins screen, View details and the Divi module show "By CieloCloud Plugins", linked to https://cielocloud.org/.
- **The plugin's own link goes to its website.** The plugin's address in its header and in the Divi module is now https://ghpages.cielocloud.org/ instead of the GitHub repository, matching the plugin homepage link in View details.

### Under the hood

- **Previews are published as pre-releases.** A preview version (for example `1.0.0-beta.1`) becomes a GitHub pre-release, so sites on a stable version are never offered it.

## 0.2.11 (2026-12-09)

Tested with WordPress 7, and the plugin is now listed as by cielocloud.org.

### Changes

- **Tested with WordPress 7.0, 7.1 and 7.2.** `Tested up to` is now 7.2, so the Plugins screen no longer warns that the plugin hasn't been tested with your version of WordPress. Saving pages, Sync now, Settings, the GitHub Page block and every engine (Isolated, Blended inline, Seamless iframe, Mirrored app and Auto) were checked on WordPress 7.0, 7.1 and 7.2 with no errors or notices; no code changes were needed.
- **The plugin is listed as by cielocloud.org.** The Plugins screen, View details and the Divi module now show "By cielocloud.org" instead of "By Quentin Russell". The link still goes to https://cielocloud.org.

## 0.2.10 (2026-12-08)

A complete View details listing on the Plugins screen, frames that fit short pages, and embed options that now work everywhere.

### New

- **A complete View details listing.** Plugins → View details now shows the same tabs as a plugin from WordPress.org: Description, Installation, FAQ, Screenshots with pictures, and Changelog, with the plugin's banner, icon, requirements and contributors. It is built from the released readme.txt and the images in the repository. (Reviews and ratings only exist for plugins hosted on WordPress.org.)

### Changes

- **The author link on the Plugins screen goes to cielocloud.org.** "By Quentin Russell" now links to https://cielocloud.org instead of the GitHub profile.

### Fixes

- **Frames shrink to fit short pages.** Auto-height only ever made a Seamless iframe or Mirrored app taller, so a short app sat in a frame as tall as the *Height* setting, with empty space below. The frame now fits the page's content both ways.
- **Shortcode, block and module options that change the content work.** `site_menu="section"`, `site_menu="show"`, `menu="…"` (and the same choices in the block, modules and widget) were ignored on Isolated and Blended inline embeds, because every embed used the saved page's stored copy. Such an embed now gets its own stored copy, made in the background the first time it is shown; until then it looks like the saved page.
- **The block editor shows the site.** The GitHub Page block's preview showed only the section menu as a bulleted list. It now shows the embed as on the page, with the plugin's styles.
- **The shortcode shows in full in the Saved pages list,** instead of being cut off.

### Documentation

- **User guide brought up to date with 0.2.9.** It now explains how Auto chooses an engine, the option that keeps the site's menu bar in view, recipes for each kind of site, and troubleshooting for a missing or scrolling menu bar, a frame that doesn't grow, and Divi headers. The readme, the `readme.txt` FAQ and the project website point to it.
- **Screenshots.** The readme, the User Guide and the project website now show the plugin's screens: adding a saved page, the list of saved pages, the *Use it on a page* box, engines, the block editor, Compare side by side, Sync now, Settings, and a site before and after it is embedded. `readme.txt` lists seven screenshots, stored in `.wordpress-org/`.

## 0.2.9 (2026-12-06)

Fixes for Mirrored apps of sites that mention the plugin and for menu bars outside <main>.

### Fixes

- **The site's menu bar shows in Blended inline and Isolated** when it is kept as the section menu, shown as is, or kept in view. With an automatic content selector the plugin took only the page's `<main>`, which left out the site's header and menu bar; it now takes the whole page in those cases.
- **Mirrored apps of sites that mention the plugin.** If a site's text mentioned `igp-child.js`, the copy didn't get the plugin's helper script, so the frame didn't grow to fit the site and its menu options didn't work. Only a real script tag counts now.

## 0.2.8 (2026-12-06)

A quick fix for a bug in 0.2.7. Update right away if you use iframe or Mirrored app embeds.

### Fixes

- **Frames size to their content again.** In 0.2.7, iframe and Mirrored app embeds stopped growing to fit the site and kept only the window's height, with a scrollbar of their own, so the WordPress page hardly scrolled and its header seemed to stay put.

## 0.2.7 (2026-12-06)

An option to keep the site's menu bar in view, fixes for headings and sticky menus, and translation support.

### New

- **Keep the site's menu bar in view.** With "The site's own menu" set to *Show everything*, a new option keeps the site's menu bar at the top while visitors scroll, even if the site doesn't make it sticky itself. Works in every engine; a Seamless iframe of another site needs the plugin's helper script in that site, as for the other menu options.

### Fixes

- **The site's own sticky menu bar stays in view** when a Seamless iframe or Mirrored app shows the site as on GitHub Pages. A frame grows to fit its content and never scrolls, so the bar now follows the WordPress page's scrolling, as the kept section menu does.
- **Spacing in *Use it on a page*.** When the Preview, Compare side by side and Sync now buttons wrap onto more than one line, the lines no longer touch.
- **Original really is original in Blended inline.** The theme's plain heading, paragraph and link styles (for example Divi's heading colour and font) no longer reach text that the site doesn't style itself.

### Under the hood

- **Ready for translation.** The plugin now ships a translation template, `languages/integrate-github-pages.pot`.
- **Clearer readme.** `readme.txt` now lists the outside connections the plugin makes (the sites you embed and GitHub for updates), what it stores, and an upgrade notice for each version.
- **The plugin header names its update source** (`Update URI`), so WordPress never offers an unrelated plugin from WordPress.org with a similar name as an update.
- Checks run on PHP 7.4, 8.3 and 8.5 on both GitLab and GitHub, and GitHub now checks every change to `main`, not only releases.

## 0.2.6 (2026-12-05)

First release on GitHub, so WordPress sites can update to it. The plugin is the same as 0.2.5, which was only released on GitLab. For everything the plugin does, see 0.2.5 in the [changelog](https://github.com/qrussell/integrate-github-pages/blob/main/CHANGELOG.md).

### Under the hood

- A unit test now passes on every supported PHP version (PHP 8.3 writes quotes in a style attribute differently from PHP 8.4 and later).

## 0.2.5 (2026-12-05)

First public test release.

### New

- **Saved pages.** Add a GitHub Pages URL under *GitHub Pages* in the WordPress admin and copy its shortcode, `[ghpages id="3"]`.
- **Four engines, per page.** *Isolated* puts the page into the WordPress page inside a Shadow DOM, so the site's styles and the theme's can't affect each other. *Blended inline* puts it in with its CSS limited to the embed, and can run its scripts. *Seamless iframe* runs the site as it is, in a frame that sizes itself and takes on the theme. *Auto* (the default) uses the iframe for pages with scripts and Isolated for the rest.
- **Blend with the theme: Original, Balanced or Theme.** Original keeps the site exactly as on GitHub Pages. Balanced swaps only its main body and heading fonts for the theme's. Theme also takes on the theme's text, heading and link colours and drops the site's background. There is a site-wide default, and each page can choose its own. The theme's values are read from the page automatically, or can be fixed under Settings.
- **Side-by-side preview.** Compare the embed with the original site, and switch blend levels and engines in the preview.
- **Full-width pages without a builder.** *Create page* makes a draft WordPress page with the "GitHub Page: full width" template: your theme's header and footer, and the site across the whole browser width between them. Works with Divi 4 and 5, other classic themes and block themes.
- **Fast and resilient: visitors never wait on GitHub.** Each saved page keeps its last good copy in the WordPress database, and a background job refreshes a few pages per hourly run (every 12 hours per page by default). If GitHub Pages is down or a refresh fails (connection error, error status, empty page, missing stylesheet), visitors keep the last good copy and the admin shows the error. Unchanged pages aren't rewritten. *Sync now* refreshes a page on demand.
- **Mirrored app engine for interactive sites.** A copy of the site (pages, scripts, styles, images, fonts) is kept in `uploads/ghpages/` and runs unchanged in a seamless frame from your own site's address, with no script needed in the GitHub Pages site. A new copy replaces the old one only when it downloaded completely; the previous copy is kept as a backup. Only static file types are saved, the folder refuses to run PHP, and there are limits on files, size and time. Needs "Trust this site's scripts". Auto uses it for pages with scripts.
- **The site's own menu as the section menu.** For each saved page, choose what happens to the site's own menu: hide it, show everything as on GitHub Pages, or keep its menu bar as the page's section menu. Kept, it stays in view just below your WordPress menu and its links scroll the WordPress page: your WordPress menu goes to other pages, the site's menu moves around this one. Page banners always stay. Links to other sites, and in a Mirrored app links to the rest of your WordPress site, open in the whole window instead of inside the frame.
- **More section menu looks:** left, center or right alignment, and Underline, Outline, Segmented and Bar styles next to Theme, Pills and Tabs, each with a site-wide default and a per-page choice. On phones the menu scrolls sideways instead of wrapping.
- **Light and dark mode.** For sites that have both looks: follow the visitor's device, add a light/dark button that remembers each visitor's choice, or always use one. The plugin tells the site through its `<html>` element (class `dark` or `light`, `data-theme`, `color-scheme`; Tailwind's `darkMode: 'class'` works as is) and an `igp:scheme` event. Isolated and Blended embeds get the same classes on their wrapper, so the site's `html.light …` / `html[data-theme=dark] …` rules follow the chosen mode, and a Seamless iframe gets an `igp:scheme` message each time it loads. Mirrored apps get it before the page shows. Site-wide default and per-page choice; shortcode `scheme="auto|toggle|light|dark|site"`.
- **The theme's menus stay on top.** Embeds and the section menu stay below the theme's header and its dropdown menus.
- **No double menus.** The site's own header, menu and footer are hidden by default, in both modes.
- **Multisite and translations.** Deleting the plugin cleans up every site of a network (saved pages, copies, locks, cached data and scheduled jobs), and it is ready for translation (`languages/` folder).
- **Never an error for visitors.** If inline loading fails, the page is shown in an iframe instead, and logged-in editors see a notice saying why. The admin list shows the last error.
- **Or only the theme's styles.** The site's own CSS can be left out entirely.
- **Auto-height iframes** when the GitHub Pages site includes `igp-child.js`.
- **Section menu.** An optional menu above the embed, built from the site menu's section links or the page's headings, that smoothly scrolls to each section. It can stay visible while scrolling and clears Divi's fixed header. Its style (theme, pills or tabs) has a site-wide default and can be changed per page. `[ghpages_menu id="3"]` places it on its own.
- **Works in any builder.** A native Divi 5 module, a Divi 4 module (converted automatically by Divi 5), a block for the block editor, an Elementor widget and a classic widget.
- **HTML snippet for builders without shortcodes:** `<div data-ghpages="3"></div>`.
- `igp_render()` for theme templates, and a REST endpoint (`/wp-json/igp/v1/embed/3`).
- **Documentation.** A readme, a user guide covering every setting and shortcode option, a guide to the project website, and contributing, security and issue templates for the GitHub repository.
