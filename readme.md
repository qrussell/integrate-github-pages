# 🧩 Integrate GitHub Pages
### Embed GitHub Pages, or any website, seamlessly in WordPress

[![Latest release](https://img.shields.io/github/v/release/qrussell/integrate-github-pages?label=release)](https://github.com/qrussell/integrate-github-pages/releases/latest)
[![License: GPL v2 or later](https://img.shields.io/badge/license-GPLv2%2B-blue)](LICENSE)
[![WordPress 6.4+](https://img.shields.io/badge/WordPress-6.4%2B-21759b?logo=wordpress)](https://wordpress.org/download/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white)](https://www.php.net/supported-versions.php)
[![Release build](https://img.shields.io/github/actions/workflow/status/qrussell/integrate-github-pages/release.yml?label=release%20build)](https://github.com/qrussell/integrate-github-pages/actions/workflows/release.yml)

Integrate GitHub Pages shows a website that lives somewhere else, such as a project's GitHub Pages site, on a page of your WordPress site, so that it looks like it belongs there. Save the site's address once, copy the shortcode it gives you, and place it on any page, with the block editor, Divi 4 or 5, Elementor, a widget, a plain HTML snippet or a line of PHP.

It was built for people who keep their apps and plugins on GitHub, each with its own GitHub Pages site, and want to showcase them on their WordPress site without copying content by hand or keeping two versions up to date. It works with any public website you are allowed to embed, not only GitHub Pages.

---

🌐 **Website: [ghpages.cielocloud.org](https://ghpages.cielocloud.org/)**  
📖 **New to the plugin? Read the [User Guide](docs/USER_GUIDE.md)**, also on the **[wiki](https://github.com/qrussell/integrate-github-pages/wiki)**.  
📝 **What changed in each version: [Changelog](CHANGELOG.md) · [Releases](https://github.com/qrussell/integrate-github-pages/releases)**

---

## ✨ Highlights

- **🔌 One shortcode per site:** add a URL under **GitHub Pages → Add a website**, publish, and copy `[ghpages id="3"]`.
- **🧪 Five engines:** *Isolated*, *Blended inline*, *Seamless iframe*, *Mirrored app*, and *Auto*, which picks the right one for each page.
- **🎨 Blend with your theme:** *Original*, *Balanced* (your theme's fonts) or *Theme* (fonts, text, heading and link colours, and background).
- **🧭 No double menus:** the site's own header, menu and footer are hidden, or its menu bar becomes the page's **section menu**.
- **🌗 Light and dark mode:** follow the visitor's device, add a light/dark button, or always use one look.
- **⚡ Fast and resilient:** visitors always get a stored copy that refreshes in the background, so pages load fast and stay up if the site is down.
- **🛟 Never an error page:** if inline loading fails, the site is shown in an iframe instead, and only logged-in editors see why.
- **🏗 Works in any builder:** Divi 4 and Divi 5 modules, a block, an Elementor widget, a sidebar widget, an HTML snippet and `igp_render()`.
- **🌍 In eight languages:** English, Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese. The plugin follows your site's or your profile's language; the embedded sites keep their own. See [Translations](docs/USER_GUIDE.md#translations).

---

## 📸 Screenshots

| Before: the site on GitHub Pages | After: the same site on a WordPress page |
|---|---|
| ![An example project site with its own header, menu and footer](docs/images/before-original-site.png) | ![The same site on a WordPress page in the theme's fonts, with a section menu](docs/images/after-embedded-page.png) |

| Every saved page in one list | Copy the shortcode, preview, compare and sync |
|---|---|
| ![GitHub Pages, Saved pages, with each page's shortcode, address, engine and status](docs/images/saved-pages.png) | <img src="docs/images/use-it-on-a-page.png" alt="The Use it on a page box with the shortcode, HTML snippet, PHP line and buttons" width="220"> |

| Compare side by side | An interactive app as a Mirrored app |
|---|---|
| ![The embed next to the original site, with links to try each blend level and engine](docs/images/compare-side-by-side.png) | ![A calculator app running on a WordPress page](docs/images/mirrored-app.png) |

More screenshots, step by step, are in the **[User Guide](docs/USER_GUIDE.md)**.

---

## 🧩 Core Features

### Saved pages and shortcodes
- Each site you embed is a **saved page** under **GitHub Pages** in the WordPress admin, with its own URL and settings.
- The **Use it on a page** box gives you the shortcode, an HTML snippet, a PHP line and a **Create page** button, each with a **Copy** button.
- The list of saved pages shows each one's shortcode, URL, engine and status (stored copy OK, last error).

### 🧪 Engines
| Engine | What visitors get | Scripts | Counts for search engines |
|---|---|:-:|:-:|
| **Auto** (default) | Isolated for pages without scripts; a Mirrored app or Seamless iframe for pages with scripts | – | – |
| **Isolated** | The page inside the WordPress page, sealed off in a Shadow DOM so neither its styles nor the theme's leak | ❌ | ✅ |
| **Blended inline** | The page inside the WordPress page, its CSS limited to the embed; the theme's styles can reach it | optional | ✅ |
| **Seamless iframe** | The page as it runs on its own site, in a frame that sizes itself and takes on the theme | ✅ | ❌ |
| **Mirrored app** | A copy of the site in your uploads folder, run unchanged in a seamless frame from your own address | ✅ | ❌ |

### 🎨 Blending, menus and light/dark mode
- **Blend levels** with a site-wide default and a per-page choice. Theme values are read from your live theme, or fixed under **Settings**.
- **The site's own menu:** hide it, show everything (optionally keeping its menu bar in view while scrolling), or keep its menu bar as this page's **section menu**, just below your WordPress menu.
- **Section menu** built from the site menu's section links or the page's headings, with smooth scrolling, an optional sticky bar, seven styles (Theme, Pills, Tabs, Underline, Outline, Segmented, Bar), left, center or right alignment and an accent colour.
- **Light and dark mode** for sites with both looks, passed to the site through its `<html>` element and an `igp:scheme` event.

### ⚡ Stored copies and the Mirrored app
- Each saved page keeps its **last good copy** in the WordPress database. An hourly background job refreshes a few pages per run (every 12 hours per page by default). **Sync now** refreshes one on demand.
- A failed refresh (connection error, error status, empty page, missing stylesheet) keeps the last good copy and shows the error in the admin.
- The **Mirrored app** keeps a full copy of an interactive site in `wp-content/uploads/ghpages/`. A new copy replaces the old one only when it downloaded completely.

### 🔍 Preview and full-width pages
- **Preview** shows the embed inside your theme. **Compare side by side** shows it next to the original, with links to try every blend level and engine.
- **Create page** makes a draft WordPress page with the *GitHub Page: full width* template: your theme's header and footer with the site across the whole browser width. Works with Divi 4 and 5, other classic themes and block themes.

---

## 📦 Installation

1. Download `integrate-github-pages.zip` from the [latest release](https://github.com/qrussell/integrate-github-pages/releases/latest).  
2. In your WordPress Admin, go to **Plugins → Add New → Upload Plugin**.  
3. Upload `integrate-github-pages.zip` and click **Install Now**, then **Activate**.  
4. A **GitHub Pages** menu appears in the admin, with **Saved pages**, **Add a website** and **Settings**.

*(Note: the plugin needs the PHP DOM extension, which almost every host has. Only administrators can add and change saved pages.)*

Site-wide defaults live under **GitHub Pages → Settings**: refresh interval, iframe height, default blend level, theme values, light and dark mode, and the section menu's style. Background refreshes run on WP-Cron; on low-traffic sites a real cron job calling `wp-cron.php` keeps them on time. New versions show up in **Dashboard → Updates** like any other plugin.

---

## 🧰 How to Use

1. **Add a site:** go to **GitHub Pages → Add a website**, give it a name (for example *My App*) and enter its address, such as `https://example.github.io/my-app/`.

   ![Adding a saved page: a name, the site's address and the engine](docs/images/add-page.png)

2. **Choose how it looks:** leave **Engine** on *Auto* and **Blend with the theme** on *Default* to start, then **Publish**.
3. **Copy the shortcode** from the **Use it on a page** box, for example `[ghpages id="3"]`.
4. **Place it:** paste it into a page, a Divi Text or Code module, or any builder's shortcode element. Or use the **GitHub Page** module, block or widget and pick the saved page.

   ![The GitHub Page block in the block editor, with the saved page chosen in the sidebar](docs/images/block-editor.png)

5. **Check it:** click **Compare side by side** to see the embed next to the original and try other blend levels and engines.
6. **Fine-tune:** decide what happens to the site's own menu, turn on a section menu, or set light and dark mode.

Other ways to place a saved page:

```text
[ghpages id="3"]                                 Shortcode (also [ghpages slug="my-app"])
[ghpages id="3" mode="iframe" blend="theme"]     Shortcode with per-placement options
[ghpages_menu id="3"]                            Only the section menu, placed elsewhere
<div data-ghpages="3"></div>                     HTML snippet, for builders without shortcodes
<?php echo igp_render( 3 ); ?>                   PHP, in theme templates
```

See the **[User Guide](docs/USER_GUIDE.md)** for every setting, [recipes for each kind of site](docs/USER_GUIDE.md#recipes-which-setup-for-which-site), all shortcode options, setting up the GitHub Pages site, and troubleshooting. Developers will find the hooks, REST API, background jobs and the data the plugin stores under [For developers](docs/USER_GUIDE.md#for-developers).

🛝 **Try it without installing:** [open it in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/qrussell/integrate-github-pages/main/.wordpress-org/blueprints/blueprint.json) (a temporary WordPress site in your browser, with the plugin from `main` installed).

## 🔒 Privacy and external services

The plugin connects only to the websites you embed (to store and refresh copies of them) and to GitHub (to check for plugin updates). It stores no data about visitors and sets no cookies. Details are in `readme.txt` under *External services* and *Privacy*, and in the [data table](docs/USER_GUIDE.md#data-and-uninstalling) of the User Guide.

---

## 🗂️ Folder Structure

```text
integrate-github-pages/
├── integrate-github-pages.php   # Main plugin file, igp_render() and the update checker
├── readme.txt                   # WP repository readme
├── uninstall.php                # Removes saved pages, copies and settings on delete
├── languages/                   # Translation template (integrate-github-pages.pot)
├── admin/
│   └── class-igp-admin.php      # Saved page screens, Settings, Preview and Compare
├── assets/
│   ├── css/igp-embed.css        # Embed, section menu and light/dark button styles
│   └── js/
│       ├── igp-frame.js         # On the WordPress page: iframe sizing, theme values, section menu
│       ├── igp-child.js         # Optional script for the embedded site (auto-height, menus, theme)
│       ├── igp-loader.js        # Loads HTML snippets that WordPress didn't render
│       ├── igp-block.js         # Block editor block
│       └── igp-divi5.js         # Divi 5 Visual Builder module
├── includes/
│   ├── class-igp-embed.php      # Renders a saved page with each engine
│   ├── class-igp-sources.php    # Saved pages (private post type) and their settings
│   ├── class-igp-sync.php       # Stored copies and the background refresh
│   ├── class-igp-mirror*.php    # The Mirrored app engine's copy of the site
│   ├── class-igp-inline-renderer.php, class-igp-css-scoper.php  # Cleans the page and scopes its CSS
│   ├── class-igp-theme-bridge.php  # Blend levels and theme CSS variables
│   ├── class-igp-shortcode.php, class-igp-snippet.php, class-igp-rest.php
│   ├── class-igp-page.php       # The "GitHub Page: full width" template
│   ├── divi/                    # Divi 4 and Divi 5 modules
│   └── integrations/            # Block, Elementor widget, classic widget
├── templates/                   # Full-width and preview templates
├── docs/
│   ├── USER_GUIDE.md            # User guide
│   ├── images/                  # Screenshots used by the docs and the website
│   ├── wiki/                    # Wiki-only pages: Home and Screenshots
│   ├── WEBSITE.md               # The project website (GitHub Pages)
│   └── RELEASING.md             # How releases are built and published
├── bin/                         # Release scripts, and build-wiki.py (docs → GitHub wiki)
├── tests/                       # Unit, integration (real WordPress) and browser script tests: see tests/README.md
└── .wordpress-org/              # Playground blueprint and readme.txt screenshots (screenshot-N.png)
```

## 🤝 Contributing

The [wiki](https://github.com/qrussell/integrate-github-pages/wiki) is built from the files in `docs/` (and `CHANGELOG.md`) on every update of `main`, so to improve the documentation, change those files rather than the wiki.

Issues, ideas and pull requests are welcome on GitHub. This repository is a mirror of the main (private) repository, so accepted pull requests are applied there with you credited and arrive here with the next sync. See [CONTRIBUTING.md](.github/CONTRIBUTING.md) for setup and tests.

Found a security problem? Please report it privately, as described in [SECURITY.md](.github/SECURITY.md).

## 📝 License

Integrate GitHub Pages is free software, licensed under the [GNU GPL v2 or later](LICENSE).

## ❤️ Credits

Created by Quentin to show off apps and plugins that live on GitHub, on the WordPress site where people find them, without keeping two copies of every page.
