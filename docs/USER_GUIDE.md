# 🧩 Integrate GitHub Pages: User Guide

This guide is for the people who add and look after embedded sites on a WordPress site. It covers version 0.3.1. New here? Read [Getting started](#1-getting-started), then [Recipes: which setup for which site](#recipes-which-setup-for-which-site). Something not right? Go straight to [Troubleshooting](#14-troubleshooting). If you also maintain the site being embedded (for example your project's GitHub Pages site), read [Setting up the embedded site](#11-setting-up-the-embedded-site) too. Developers will find hooks and the REST endpoint under [For developers](#for-developers) at the end.

The examples use `https://example.github.io/my-app/` for the embedded site and `https://www.example.com` for your WordPress site. Use your own addresses instead.

**Contents**

1. [Getting started](#1-getting-started)
2. [Saved pages](#2-saved-pages)
3. [Choosing an engine](#3-choosing-an-engine)
4. [Blending with your theme](#4-blending-with-your-theme)
5. [The site's own menu](#5-the-sites-own-menu)
6. [The section menu](#6-the-section-menu)
7. [Light and dark mode](#7-light-and-dark-mode)
8. [Placing a saved page](#8-placing-a-saved-page)
9. [Preview and compare](#9-preview-and-compare)
10. [Stored copies, refreshing and errors](#10-stored-copies-refreshing-and-errors)
11. [Setting up the embedded site](#11-setting-up-the-embedded-site)
12. [Settings](#12-settings)
13. [Who can do what](#13-who-can-do-what)
14. [Troubleshooting](#14-troubleshooting)
15. [For developers](#for-developers)

---

## 1. Getting started

### Requirements

- WordPress 6.4 or newer and PHP 7.4 or newer, with the PHP DOM extension (almost every host has it).
- An administrator account.
- Any language: the plugin's screens come in English, Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese, and follow your WordPress language (see [Translations](#translations)).
- A site to embed that is public, such as a GitHub Pages site (`https://example.github.io/my-app/`) or the same site on its own domain (`https://my-app.example.org/`). Any public website works, as long as it allows being shown on other sites.

### Install

1. Download `integrate-github-pages.zip` from the [latest release](https://github.com/qrussell/integrate-github-pages/releases/latest). Use the attached zip, not GitHub's "Source code" download.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, choose the zip, click **Install Now**, then **Activate**.

A **GitHub Pages** menu appears in the admin, with **Saved pages**, **Add a website** and **Settings**. New versions show up in **Dashboard → Updates** like any other plugin.

### Your first embed in five minutes

1. Go to **GitHub Pages → Add a website**.
2. Type a name, for example *My App*, and paste the address into **Website URL**: `https://example.github.io/my-app/`.

   ![Add a website: the name My App, the address and the engine choices](images/add-page.png)

3. Leave everything else as it is and click **Publish**. The plugin loads the site straight away and keeps a copy.
4. In the **Use it on a page** box on the right, click **Copy** next to the shortcode, for example `[ghpages id="3"]`.

   <img src="images/use-it-on-a-page.png" alt="The Use it on a page box: shortcode, HTML snippet and PHP line with Copy buttons, Create page, Preview, Compare side by side and Sync now" width="260">

5. Edit any WordPress page, paste the shortcode into a Shortcode block (or a Divi Text or Code module, or your builder's shortcode element) and update the page.

   ![The shortcode in a Shortcode block in the block editor](images/shortcode-block.png)


That's it. The rest of this guide explains how to make the embed look exactly the way you want.

| The site on its own | The same site on your WordPress page |
|---|---|
| ![The example site with its own header, menu and footer](images/before-original-site.png) | ![The same site on a WordPress page: the theme's header and fonts, the site's menu hidden and a Pills section menu above it](images/after-embedded-page.png) |

On the right, the engine is Auto (it became Isolated, as the site has no scripts), the blend level is Balanced and the section menu is Automatic with the Pills style.

---

## 2. Saved pages

Every site you embed is a **saved page**: a name, an address and its settings. Saved pages are private to the admin; they are not pages on your site by themselves. You show one by placing it on a page (see [Placing a saved page](#8-placing-a-saved-page)).

### The list of saved pages

**GitHub Pages → Saved pages** lists every saved page with:

- **Shortcode:** ready to copy.
- **URL:** the address it shows.
- **Mode:** the engine it uses.
- **Status:** whether its stored copy is up to date, and the last error, if any.

Hover over a row for **Preview** and **Sync now** next to the usual Edit and Trash links.

![Saved pages: two saved pages with their shortcodes, addresses, engines and status; the row links Edit, Trash, Preview and Sync now show on hover](images/saved-pages.png)

### Editing a saved page

The edit screen has two boxes.

**Page settings** (the main column) holds everything about how the site is shown:

| Setting | What it does | Read more |
|---|---|---|
| **Website URL** | The address to show: any public website, on GitHub Pages (custom domains too) or any other host. | |
| **Engine** | How the site is put on the page: Auto, Isolated, Blended inline, Seamless iframe or Mirrored app. | [Choosing an engine](#3-choosing-an-engine) |
| **Blend with the theme** | How much of your theme the site takes on. | [Blending](#4-blending-with-your-theme) |
| **Light and dark mode** | Which look to use, for sites that have both. | [Light and dark mode](#7-light-and-dark-mode) |
| **The site's own menu** | Hide it, use it as the section menu, or show everything (optionally keeping its menu bar in view while scrolling). | [The site's own menu](#5-the-sites-own-menu) |
| **Section menu** | An optional menu that scrolls to each section, with its style, alignment and accent colour. | [The section menu](#6-the-section-menu) |
| **Content to show** | *Isolated and inline options.* A CSS selector such as `main`, `#content` or `.page`. Empty uses the page's `<main>` element, or the whole body if it has none. | |
| **Leave out** | *Isolated and inline options.* Comma-separated selectors of anything else to remove, such as `.banner, .cookie-notice`. | |
| **Styling** | *Isolated and inline options.* Keep the site's styles (limited to the embed) or use only your theme's styles. | |
| **Scripts** | *Isolated and inline options.* **Trust this site's scripts**, needed by Blended inline pages with scripts and by the Mirrored app. | [Scripts and trust](#scripts-and-trust) |
| **Refresh** | How often the stored copy is refreshed, in hours (1 to 720, default 12). | [Stored copies](#10-stored-copies-refreshing-and-errors) |
| **Height** | *Iframe options.* The frame's height in pixels (100 to 10000), used until auto-height works. | |
| **Fit the frame to the page (auto-height)** | *Iframe options.* The frame grows and shrinks with the page. Needs one line in the embedded site. | [Setting up the embedded site](#11-setting-up-the-embedded-site) |

**Use it on a page** (the side column) appears once the saved page is published. It has the shortcode, the HTML snippet and the PHP line, each with a **Copy** button, the **Create page** button for a full-width page, the pages already created from it, the **Preview**, **Compare side by side** and **Sync now** buttons, and the status of the stored copy.

Saving the form refreshes the stored copy straight away.

---

## 3. Choosing an engine

The engine decides how the site gets onto your page. Leave it on **Auto** unless you have a reason to change it.

| Engine | How it works | Good for |
|---|---|---|
| **Auto (recommended)** | Pages with scripts become a Mirrored app (if you trust the site's scripts) or a Seamless iframe; the rest are Isolated. | Most sites |
| **Isolated** | The page becomes part of the WordPress page, sealed off so neither its styles nor the theme's can change the other. Scripts don't run. | Static pages: docs, landing pages, feature lists |
| **Blended inline** | The page becomes part of the WordPress page with its styles limited to the embed; the theme's styles can reach it. Can run the site's scripts. | Pages that should pick up the theme's styling |
| **Seamless iframe** | The page runs as it does on its own site, in a frame that sizes itself and takes on the theme (with the script from [section 11](#11-setting-up-the-embedded-site) in the site). | Interactive apps you don't want copied |
| **Mirrored app** | A copy of the site is kept on your WordPress site and runs unchanged in a seamless frame, from your own address. No script is needed in the embedded site. Needs **Trust this site's scripts**. | Interactive apps, demos and tools |

![The Engine setting with its five choices; Mirrored app is selected](images/engine-choices.png)

### How Auto chooses

Auto looks at the stored copy of the page each time it is shown:

1. **The page can't be loaded inline** (no good copy yet, or the page couldn't be read): a Seamless iframe, plus a notice for logged-in editors.
2. **The page has no scripts:** Isolated.
3. **The page has scripts and *Trust this site's scripts* is on:** Mirrored app. If its copy isn't ready yet, a Seamless iframe until it is.
4. **The page has scripts and the scripts aren't trusted:** Seamless iframe.

So the way to switch an interactive site from a frame to a Mirrored app is to tick **Trust this site's scripts**, then **Sync now**.

Good to know:

- **Search engines:** Isolated and Blended inline content counts as part of the WordPress page; iframe and Mirrored app content does not.
- **Scripts in Isolated:** if a page has scripts and you choose Isolated, logged-in editors see a note that they won't run. Choose Auto or Seamless iframe if something is missing or doesn't respond.
- **Never an error page:** if the page can't be loaded inline, it is shown with the iframe method instead, and logged-in editors see a notice saying why.

### Scripts and trust

**Trust this site's scripts** lets the site's JavaScript run on your WordPress site's own address (Blended inline and Mirrored app). Only turn it on for sites you control: their scripts run with the same access as your own WordPress pages. Only users who can publish unfiltered HTML (administrators on a normal single site) can change it.

![The Scripts setting with Trust this site's scripts ticked](images/trust-scripts.png)

### The Mirrored app

The Mirrored app engine copies the site's pages, scripts, styles, images and fonts into `wp-content/uploads/ghpages/` and shows that copy in a seamless frame.

- A new copy replaces the old one only when it downloaded completely; the previous copy is kept as a backup.
- Only static file types are saved, and the folder refuses to run PHP or list its files.
- Limits per site: 400 files, 40 HTML pages, 15 MB per file, 100 MB in total and 2 minutes per copy. Files over the limits, or missing, load from the original site instead, and the status box says how many.
- The status box shows the number of files, the size and when it was last checked, or the last mirror error.
- Until the first copy is ready, the site is shown from its own address in an iframe.

![A calculator app shown as a Mirrored app on a WordPress page, with its own header and footer (Show everything) and the Original blend level](images/mirrored-app.png)

### Recipes: which setup for which site

| Your site | Engine | Also set | Result |
|---|---|---|---|
| Documentation or a landing page, no scripts | Auto (becomes Isolated) | Blend *Balanced*; site menu *Hide it*; section menu *Automatic* | Part of your page, counted by search engines, one menu plus a section menu |
| A page that should look like your theme | Blended inline | Blend *Theme* | Takes your theme's fonts, colours and links; the theme's own styles can reach it |
| An interactive app or demo you control | Mirrored app | **Trust this site's scripts**; blend *Original*; site menu *Show everything* | Runs unchanged from your own address, grows to fit, no change needed in the site |
| An interactive app you don't control, or one too big to copy | Seamless iframe | Add `igp-child.js` if you can ([section 11](#11-setting-up-the-embedded-site)); otherwise set a fixed **Height** | Runs on its own site, in a frame |
| A site with a menu bar you want as the page's menu | Any | Site menu *Use it as this page's section menu* | The site's menu bar sits below your WordPress menu and scrolls this page |
| A whole app on its own full-width page | Mirrored app or Seamless iframe | Use **Create page** | Your theme's header and footer, the site across the full width between them |
| A site with a light and dark look | Any | **Light and dark mode** *with a button* | Follows the visitor's device, with their own switch |

---

## 4. Blending with your theme

**Blend with the theme** sets how much of your WordPress theme the embedded site takes on.

| Level | What changes |
|---|---|
| **Original** | Nothing. The site looks exactly as on its own site. |
| **Balanced** | The site keeps its layout and colours, but its main body and heading fonts become your theme's. Other fonts it uses (monospace, display fonts) stay. |
| **Theme** | Balanced, plus your theme's text, heading and link colours, and no page background of its own. |

Each saved page can pick a level or use **Default**, which follows the site-wide choice under **GitHub Pages → Settings** (Balanced to begin with). The site's layout, colours and features are always kept below Theme.

The theme's fonts and colours are read automatically from the page your visitor is looking at. If the theme's own value doesn't suit the embedded sites, fix it under [Settings](#12-settings).

> Tip: use [Compare side by side](#9-preview-and-compare) to switch between the three levels before you choose.

---

## 5. The site's own menu

Most sites have a header, a menu and a footer. On your WordPress page those would sit under your own menu, so you would have two. **The site's own menu** decides what happens to them:

- **Hide it** (default): only your WordPress menu shows, with the optional [section menu](#6-the-section-menu).
- **Use it as this page's section menu:** the site's menu bar stays at the top of the embed, just below your WordPress menu, and its links scroll this page. Your WordPress menu goes to other pages; this one moves around this page.
- **Show everything:** the site's header, menu and footer as on its own site.
  - **Keep the site's menu bar in view while scrolling:** a checkbox under *Show everything*. The site's menu bar stays at the top while visitors scroll, even if the site doesn't make it sticky itself. It works in every engine; a Seamless iframe of another site needs the helper script from [section 11](#11-setting-up-the-embedded-site) in that site, a Mirrored app has it already. A bar that is already sticky on the site stays in view without this option; the option is for bars that aren't. In shortcodes use `site_menu="show"`; the checkbox itself is set on the saved page.

Page banners (a header with the page title) always stay. Links to other websites open in the whole browser window instead of inside the frame.

![The site's own menu setting: Hide it, Use it as this page's section menu, Show everything, and the sticky menu bar checkbox](images/site-menu-and-section-menu.png)

A Seamless iframe needs the script from [section 11](#11-setting-up-the-embedded-site) in the embedded site for this; Isolated, Blended inline and Mirrored app embeds handle it on their own.

---

## 6. The section menu

The section menu is a menu above the embed whose links smoothly scroll to each section of the page. Turn it on under **Section menu**:

- **Off** (default).
- **Automatic:** the site menu's section links, or the page's headings if it has none.
- **The site menu's section links only.**
- **The page's main headings (h2).**

It needs at least two sections. When the site's own menu is used as the section menu (see [above](#5-the-sites-own-menu)), no second menu is added.

![A Pills section menu kept at the top while scrolling, with Features highlighted as the current section](images/section-menu.png)

Options next to it:

- **Keep the menu visible while scrolling** (on by default).
- **Extra space above a section when scrolling to it**, in pixels (0 to 500). Fixed headers, such as Divi's, and the admin bar are allowed for automatically.
- **Menu style:** *Default* or one of the seven styles below.
- **Alignment:** *Default*, Left, Center or Right.
- **Accent colour:** empty uses the default from Settings.

| Style | Looks like |
|---|---|
| **Theme** | Plain links, styled by your WordPress theme |
| **Pills** | Rounded buttons |
| **Tabs** | Links with an underline on the current section |
| **Underline** | Plain links, a thin accent line under the current one |
| **Outline** | Outlined buttons |
| **Segmented** | Joined buttons, like a switch |
| **Bar** | A solid bar in the accent colour with light links |

On phones the menu scrolls sideways instead of wrapping. In iframe mode the section menu needs the script from [section 11](#11-setting-up-the-embedded-site) in the embedded site.

To put the menu somewhere else, such as a sidebar or a header area, place `[ghpages_menu id="3"]` there and set the embed itself to `menu="off"`. `[ghpages_menu]` takes an optional `mode="auto|menu|headings"`.

---

## 7. Light and dark mode

For sites that have both a light and a dark look, **Light and dark mode** chooses which one visitors see:

- **As the site designs it (no switching).**
- **Follow the visitor's device (light or dark).**
- **Follow the visitor's device, with a light/dark button on the page.** A round button in the bottom-right corner switches the look, and remembers each visitor's choice in their browser.
- **Always light.**
- **Always dark.**

![The example site in its dark look on a WordPress page, with the round light/dark button in the bottom-right corner](images/light-dark-mode.png)

Each saved page can choose, or use **Default**, which follows the site-wide setting under **GitHub Pages → Settings** (*As the site designs it* to begin with).

The plugin tells the site which look to show by setting, on its `<html>` element, the class `dark` or `light`, `data-theme` and `color-scheme`, and by sending an `igp:scheme` event. Sites built with Tailwind's `darkMode: 'class'` work as they are. Isolated and Blended inline embeds get the same classes on their wrapper, so the site's `html.light …` and `html[data-theme=dark] …` rules follow the chosen look. A Seamless iframe gets the choice each time it loads; a Mirrored app gets it before the page shows. See [section 11](#11-setting-up-the-embedded-site) for what the site needs.

---

## 8. Placing a saved page

Every way of placing a saved page shows the same thing; pick the one that suits your builder. Each one can also override a few of the saved page's settings for that one placement.

### Shortcode

```text
[ghpages id="3"]
```

Paste it into a Shortcode block, a Divi Text or Code module, an Elementor Shortcode widget, or any builder's shortcode or text element. You can use the saved page's slug instead of its id: `[ghpages slug="my-app"]`. `[integrate_github_pages id="3"]` is a longer alias.

| Attribute | Values | What it does |
|---|---|---|
| `id` or `slug` | The saved page's id or slug | Which saved page to show. Required. |
| `mode` | `auto`, `shadow` (Isolated), `inline` (Blended inline), `iframe` (Seamless iframe), `mirror` (Mirrored app) | Use a different engine here. |
| `blend` | `original`, `balanced`, `theme` | Use a different blend level here. |
| `scheme` | `site`, `auto`, `toggle`, `light`, `dark` | Light and dark mode here. |
| `site_menu` | `hide`, `section`, `show` | The site's own header, menu and footer here. |
| `menu` | `off`, `auto`, `menu`, `headings` | The section menu here. |
| `height` | Pixels, e.g. `900` | A fixed iframe height (turns auto-height off). |
| `class` | A CSS class name | An extra class on the wrapper, for your own CSS. |

`site_menu` and `menu` change what is stored for the page, so a placement that uses them gets a stored copy of its own. It is made in the background the first time the page is shown (or at the next **Sync now**); until then the placement looks like the saved page. The same goes for the block, module and widget settings.

Examples:

```text
[ghpages id="3" mode="iframe" height="900"]
[ghpages slug="my-app" blend="theme" scheme="toggle"]
[ghpages id="3" site_menu="section"]
[ghpages id="3" menu="off"] … [ghpages_menu id="3"]
```

### Divi 4 and Divi 5

Add the **GitHub Page** module, choose the **Saved page**, and optionally a **Display mode** and **Section menu** (*As saved* keeps the saved page's settings). In Divi 5 it is a native module; Divi 4 layouts that use it are converted automatically when you open them in Divi 5. A shortcode in a Divi Text or Code module works in both.

### Block editor

Add the **GitHub Page** block (in the *Embed* group), and choose the saved page, display mode and section menu in the block settings. The editor shows a live preview.

| Find the block | Choose the saved page |
|---|---|
| ![Typing /GitHub Page in the editor offers the GitHub Page block](images/block-inserter.png) | ![The GitHub Page block showing a preview of My App, with its settings in the sidebar: saved page, display mode and section menu](images/block-editor.png) |

### Elementor

Add the **GitHub Page** widget and choose the saved page, display mode and section menu.

### Sidebar widget

Under **Appearance → Widgets** (or a Divi widget area), add the **GitHub Page** widget. It has a title, the saved page, a display mode and a section menu choice.

### HTML snippet (builders without shortcodes)

```html
<div data-ghpages="3"></div>
```

Paste it into a builder's HTML or code element. Optional attributes: `data-mode`, `data-blend`, `data-scheme`, `data-site-menu` and `data-menu`, with the same values as the shortcode, for example `<div data-ghpages="3" data-mode="iframe" data-menu="headings"></div>`. Snippets in post content and text widgets are replaced on the server; anywhere else, a small script loads them in the browser.

### PHP (theme templates)

```php
<?php echo igp_render( 3 ); ?>
<?php echo igp_render( 'my-app', array( 'mode' => 'iframe', 'height' => 900 ) ); ?>
```

The second argument takes the shortcode's options as array keys (`mode`, `blend`, `scheme`, `site_menu`, `menu`, `height`, `class`).

### A full-width page, without a builder

**Create page** in the **Use it on a page** box makes a draft WordPress page titled like the saved page, using the template **GitHub Page: full width**: your theme's header and footer, and the site across the whole browser width between them. It works with Divi 4 and 5 (including Theme Builder headers and footers), other classic themes and block themes.

The new page contains `[ghpages id="3" blend="original" site_menu="show"]`, so the site looks exactly as on its own site, menu included. Edit the shortcode to change that, for example to `site_menu="hide"` to rely on your WordPress menu. Publish the page when you're happy with it. Pages created this way are listed under the button. The template can also be chosen for any page under **Page → Template**.

![A full-width page made with Create page: the theme's header, then the app across the whole browser width](images/full-width-page.png)

---

## 9. Preview and compare

- **Preview** opens the saved page on your site's front end, inside your theme's header and footer, as visitors will see it.
- **Compare side by side** shows **On your WordPress page** next to **Original site**. Links at the top switch between the blend levels and the engines. They only change the preview; save your choice on the saved page.

Both buttons are in the **Use it on a page** box, and Preview is also a row link in the list. Preview links are only for administrators and expire after a while; open them again from the admin if they do.

![Compare side by side: On your WordPress page next to the original site, with links to switch blend level and engine at the top](images/compare-side-by-side.png)

---

## 10. Stored copies, refreshing and errors

Visitors never wait for the embedded site. Each saved page keeps its **last good copy** in the WordPress database, and that copy is what visitors get.

- A background job runs every hour and refreshes a few saved pages that are due (three per run). A page is due when its **Refresh** interval has passed (12 hours by default) or its settings changed.
- Saving a saved page, or clicking **Sync now**, refreshes it straight away. **Refresh all saved pages in the background** under **GitHub Pages → Settings** queues every page.
- A copy that hasn't changed isn't rewritten.
- If a refresh fails (a connection error, an error status, an empty page or a missing stylesheet), visitors keep getting the last good copy, and the admin shows the error. The failed page is tried again at the next run instead of waiting a full interval.

### What the status says

| Status | Meaning |
|---|---|
| **Stored copy OK. Checked …** | All good. |
| **Not loaded yet.** | It loads in the background, when you save, or with Sync now. |
| **The last refresh failed; visitors get the last good copy.** | The site couldn't be reached or read this time. The reason is in *Last error*. |
| **The page can't be loaded; visitors see it from GitHub Pages in an iframe.** | There is no good copy yet, so the iframe fallback is used. |
| **Mirror: … files, … , checked …** | The Mirrored app's copy, for saved pages that use one. |
| **Mirror error: …** | The last mirror copy failed; the previous copy is still used. |

![After Sync now: the notice Synced. Visitors now get the fresh copy, above the saved page's settings](images/sync-now.png)

### Notices on the page

When something isn't right, logged-in editors see a yellow notice above the embed, such as *"Loading "My App" into the page failed: … It is shown with the iframe method instead."*, with an **Open settings** link for administrators. Visitors never see these notices.

---

## 11. Setting up the embedded site

Isolated, Blended inline and Mirrored app embeds need nothing from the embedded site. A **Seamless iframe** works without changes too, but browsers don't let WordPress look inside another site's frame, so a few features need one line in the embedded site:

- auto-height (the frame fits the page),
- hiding the site's own header, menu and footer, or keeping its menu bar as the section menu,
- the section menu in iframe mode,
- taking on your theme's fonts and colours.

Add this line to every page of the site, just before `</head>` (the exact address is shown under **Iframe options** on the saved page):

```html
<script src="https://www.example.com/wp-content/plugins/integrate-github-pages/assets/js/igp-child.js" defer></script>
```

You can also copy `igp-child.js` into the site and load it from there. It does nothing when the page is not in a frame. It sends the page's height and section positions to the WordPress page, and takes on the theme values the plugin sends; it reads nothing else from the WordPress page.

### Light and dark mode in the site

The plugin chooses a look for the site; the site decides what that look is. Style both looks with any of:

```css
html.dark body { background: #0f1117; color: #e6e6e6; }
html.light body { background: #ffffff; color: #1d2327; }
html[data-theme="dark"] .card { … }
```

Tailwind sites with `darkMode: 'class'` already work. Scripts can listen for the change:

```js
window.addEventListener( 'igp:scheme', function ( e ) {
	console.log( 'Now showing the', e.detail.scheme, 'look' );
} );
```

When a site is opened in a frame with `?igp_scheme=light` or `?igp_scheme=dark` in its address, `igp-child.js` applies that look before the page shows.

### Using the theme's values in the site

The embed sets these CSS variables, so the site can use the WordPress theme's look directly, with its own value as a fallback:

| Variable | Value |
|---|---|
| `--igp-font` | The theme's body font |
| `--igp-heading-font` | The theme's heading font |
| `--igp-text` | The theme's text colour |
| `--igp-heading` | The theme's heading colour |
| `--igp-link` | The theme's link colour |
| `--igp-accent` | The theme's accent colour |

```css
.button { background: var(--igp-accent, #6c5ce7); }
```

### Allowing the site in a frame

If the embedded site sends `X-Frame-Options: DENY` or a `Content-Security-Policy` with `frame-ancestors` that leaves out your WordPress site, browsers won't show it in a frame. GitHub Pages doesn't send these headers. Isolated and Blended inline embeds aren't affected.

---

## 12. Settings

**GitHub Pages → Settings** holds the defaults for every saved page. Each saved page can change them.

![GitHub Pages settings: refresh interval, iframe height, blend level, theme values, light and dark mode and the default section menu style](images/settings.png)

| Setting | Default | What it does |
|---|---|---|
| **Refresh every** | 12 hours | The refresh interval for new saved pages. |
| **Iframe height** | 800 px | The frame height for new saved pages, until auto-height works. |
| **Blend with the theme → Default level** | Balanced | The blend level for saved pages set to *Default*. |
| **Body font, Heading font, Text colour, Heading colour, Link colour** | Empty | Leave empty to use the values your theme shows on the page (read automatically). Fill one in to fix it, for example when the theme's own value doesn't suit the embedded pages. |
| **Light and dark mode → Default** | As the site designs it | The look for saved pages set to *Default*. |
| **Default section menu style → Style** | Theme | The section menu style for saved pages set to *Default*. |
| **Alignment** | Left | The section menu's alignment. |
| **Accent colour** | Empty | The colour of the current section and of the accented styles, such as Pills, Tabs and Bar. Empty uses the theme's text colour. |
| **Background colour** | White | Behind a menu that stays visible while scrolling. |
| **Refresh all saved pages in the background** | | Queues every saved page for a refresh, a few at a time. |

### License (optional)

At the bottom of the settings page, administrators see a **License** box. A license is optional: the plugin works the same, updates included, with or without one. **Get license** asks for an email address and sends a confirm link; once you click it, the free license is activated on this site by itself. If you already have a key, enter it with its email under *Already have a key?*. One license works on one site at a time: to move it, click **Deactivate** on the old site first. While no license is active, the Plugins screen shows an **Add license (optional)** link under the plugin's name.

Updates come through Cielo Cloud's license server for every site, with or without a license. The plugin's row on the Plugins screen has a **Check for updates** link that asks at once. About twice a day the update check sends this site's domain, the plugin's slug and version, the WordPress and PHP versions and a short system report (tick *Send only the minimum* in the License box to leave the report out); with a license it also sends the license email and key. See *External services* in `readme.txt` for the details.

---

## 13. Who can do what

| | Administrator | Editor, author | Visitor |
|---|:-:|:-:|:-:|
| Add, change and delete saved pages | ✅ | ❌ | ❌ |
| Change Settings, Sync now, Preview, Compare | ✅ | ❌ | ❌ |
| Turn on "Trust this site's scripts" | ✅ (needs unfiltered HTML) | ❌ | ❌ |
| Create a full-width page | ✅ | ❌ | ❌ |
| Place a saved page with a shortcode, block, module or widget | ✅ | ✅ | ❌ |
| See notices about loading problems on the page | ✅ | ✅ | ❌ |
| See the embedded site | ✅ | ✅ | ✅ |

---

## 14. Troubleshooting

**"No published saved page matches "…"."** The id or slug in the shortcode, block or module is wrong, or the saved page is still a draft. Copy the shortcode again from the saved page.

**"Saved page 3 is in the Trash."** Restore it under **GitHub Pages → Saved pages → Trash**, or change the id.

**The embed is in an iframe and a notice says loading failed.** The site couldn't be loaded inline, so the fallback is shown. The notice and the saved page's status give the reason, for example a missing stylesheet or a content selector that matches nothing. Fix it, then click **Sync now**.

**"Nothing on the page matches the content selector."** Clear **Content to show**, or change it to an element the page really has.

**Buttons or forms in the embed don't respond.** The page needs its scripts. Choose **Auto** or **Seamless iframe**, or turn on **Trust this site's scripts** and choose **Mirrored app** or **Blended inline**.

**The iframe is too short or has a scrollbar.** Add `igp-child.js` to the embedded site (see [section 11](#11-setting-up-the-embedded-site)) and tick **Fit the frame to the page**, or set a fixed **Height**.

**I see two menus.** Set **The site's own menu** to *Hide it* or *Use it as this page's section menu*. In a Seamless iframe this needs `igp-child.js` in the embedded site; or switch to the Mirrored app.

**The site's dark background shows on my light theme.** Choose the **Theme** blend level, which drops the site's page background, or set **Light and dark mode** to *Always light*.

**The section menu doesn't appear.** It needs at least two sections (section links in the site menu, or `h2` headings). It is also left out when the site's own menu is used as the section menu.

**Changes on the embedded site don't show up.** Visitors get the stored copy until the next refresh. Click **Sync now**, or lower **Refresh**. A page caching plugin or CDN may keep its own copy too; clear it as well.

**Refreshes don't run on time.** Background refreshes use WP-Cron, which runs only when someone visits the site. On a quiet site, set up a real cron job that calls `wp-cron.php`.

**The site's menu bar is missing in a Blended inline or Isolated embed.** The bar sits outside the page's `<main>` element. Set **The site's own menu** to *Use it as this page's section menu* or *Show everything* and leave **Content to show** empty: since 0.2.9 the plugin then takes the whole page instead of only `<main>`, and the bar is kept. If you typed a selector such as `main`, the bar is left out on purpose; clear the selector or use one that includes the bar. Click **Sync now** afterwards.

**The menu bar scrolls away instead of staying in view.** Tick **Keep the site's menu bar in view while scrolling** under *Show everything*. In a Seamless iframe of a site you don't host, add `igp-child.js` to it first ([section 11](#11-setting-up-the-embedded-site)); without it the frame can't tell the WordPress page where its menu bar is. A frame grows to fit its content and never scrolls inside, so the bar follows the WordPress page's scrolling.

**The frame doesn't grow: it keeps a fixed height and has its own scrollbar.** Check, in order: (1) you run 0.2.9 or newer (0.2.7 had a bug that made frames keep only the window's height, fixed in 0.2.8); (2) for a **Seamless iframe**, `igp-child.js` is in the embedded site and **Fit the frame to the page** is ticked; (3) for a **Mirrored app**, the site's text may have mentioned `igp-child.js` in 0.2.8 or older, which kept the helper script out of the copy (fixed in 0.2.9): update, then **Sync now**; (4) the copy is current: after changing the site, click **Sync now**. As a last resort set a fixed **Height**.

**Divi: the page header or the section menu overlaps, or sits in the wrong place.** The plugin allows for a fixed Divi header and the admin bar when it scrolls to a section, and it keeps embeds and the section menu below the theme's header and dropdown menus. If a custom header is taller than the plugin thinks, raise **Extra space above a section when scrolling to it** (Section menu options). If the site's own menu bar is hidden behind Divi's fixed header, use *Use it as this page's section menu* instead of *Show everything*, so there is one bar. On the full-width template, Theme Builder headers and footers are kept; if the header is missing, check that the page uses the **GitHub Page: full width** template under **Page → Template**. Divi caches its generated CSS, so after changing a Divi setting, clear Divi's static CSS cache as well.

**After updating the plugin the embed looks the same.** Embeds come from stored copies and from the page cache. Click **Sync now** on the saved page, and clear your caching plugin or CDN.

**The site shows a blank frame.** It may refuse to be framed (see [Allowing the site in a frame](#allowing-the-site-in-a-frame)). Try **Isolated** or **Blended inline**, which don't use a frame.

**"Copying the site failed" or files were skipped.** The Mirrored app hit one of its limits or couldn't download a file. Files that weren't copied load from the original site. Very large sites are better shown as a Seamless iframe.

**"The PHP DOM extension is not installed on this server."** Ask your host to enable PHP's DOM (`php-xml`) extension. Until then, saved pages are shown in an iframe.

---

## For developers

### Template tag

`igp_render( $id_or_slug, $args = array() )` returns the embed's HTML. `$args` takes `mode`, `blend`, `scheme`, `site_menu`, `menu`, `height` and `class`.

### Shortcodes

| Shortcode | What it shows |
|---|---|
| `[ghpages id="3"]` or `[ghpages slug="my-app"]` | The saved page, with its saved settings. Takes `mode`, `blend`, `scheme`, `site_menu`, `menu`, `height` and `class` (see [Shortcode](#shortcode)). |
| `[integrate_github_pages …]` | The same as `[ghpages]`, under a longer name, for sites where another plugin already uses `ghpages`. |
| `[ghpages_menu id="3"]` | Only the saved page's section menu, to place it elsewhere (then use `menu="off"` on the embed). |

The HTML snippet `<div data-ghpages="3"></div>` takes the same options as `data-mode`, `data-blend`, `data-scheme`, `data-site-menu` and `data-menu`.

### Filters

| Filter | Default | Use |
|---|---|---|
| `igp_show_notices` | `current_user_can( 'edit_posts' )` | Who sees the plugin's notices on the page. Return `false` to hide them for everyone. |
| `igp_fetch_timeout` | `10` | Seconds to wait for the embedded site when refreshing. |
| `igp_sync_batch` | `3` | Saved pages refreshed per hourly run. |
| `igp_inline_data` | | Filters the cleaned page (HTML, scoped CSS, section menu items) before it is stored. |

### REST API

- `GET /wp-json/igp/v1/embed/<id-or-slug>` returns `{ "html": "…" }`, the same markup the shortcode gives. Optional parameters: `mode`, `blend`, `menu`, `site_menu`. Used by the HTML snippet loader.
- `GET /wp-json/igp/v1/sources` lists published saved pages (`id`, `title`, `url`) for users who can edit posts. Used by the builder pickers.

### Background jobs

| WP-Cron event | When | What it does |
|---|---|---|
| `igp_sync_tick` | Hourly | Refreshes the saved pages whose stored copy is older than the refresh interval, `igp_sync_batch` pages per run. |
| `igp_sync_one` | Once, right after a saved page is published or changed, or **Sync now** | Refreshes one saved page. |

Deactivating the plugin removes both events.

The Divi 5 Visual Builder loads its module script from `admin-ajax.php?action=igp_divi5_js` (logged-in users only).

### Messages between the page and the frame

`igp-frame.js` on the WordPress page and `igp-child.js` in the embedded site talk with `postMessage`, using messages whose `type` starts with `igp:` (`igp:ready`, `igp:height`, `igp:anchor`, `igp:theme`, `igp:scheme`, `igp:scrollTo`, `igp:viewport`, `igp:ping`). The light/dark choice made with the button is kept in the visitor's browser under `localStorage` key `igp-scheme`.

### Data and uninstalling

What the plugin stores, all of it about the embedded sites and none of it about visitors:

| Where | Name | What |
|---|---|---|
| Post type | `igp_source` | Saved pages (not public, managed by administrators) |
| Post meta | `_igp_url`, `_igp_mode`, `_igp_scripts`, `_igp_site_nav` and the other `_igp_*` settings | A saved page's settings |
| Post meta | `_igp_snapshot`, `_igp_snapshot_hash`, `_igp_snapshot_key`, `_igp_last_synced` | The last good stored copy and when it was refreshed |
| Post meta | `_igp_mirror` | The current Mirrored app copy |
| Post meta | `_igp_last_success`, `_igp_last_error`, `_igp_last_sync_error`, `_igp_mirror_error` (each with `_time`) | Status shown in the admin |
| Option | `igp_settings` | Site-wide settings |
| Option | `igp_cache_version` | Bumped to empty the cache |
| Option | `igp_license` | The optional license: email, key and the license server's last signed answer |
| Options and transients | `cls_client_*`, `cielo_license_*` | The license code's cached answers and settings |
| Options | `igp_lock_*` | Short-lived locks, so two refreshes of one page never run at once |
| Transients | `igp_*` | Cached embed markup |
| Files | `wp-content/uploads/ghpages/<id>/` | Mirrored app copies (static files only; PHP is never copied) |
| Visitor's browser | `localStorage` `igp-scheme`, `sessionStorage` `igp_scheme` | The light/dark choice. No cookies. |

- Deactivating the plugin stops the background job and keeps everything. **Deleting** the plugin from the Plugins screen removes all saved pages, their stored copies, the `uploads/ghpages/` folder and the settings, and frees the license (if any) on the license server so it can be used on another site. Your own WordPress pages are kept, so remove the shortcodes, blocks and modules from them first, or the shortcode text will show on the page.

On a multisite network each site keeps its own saved pages and settings. Deleting the plugin from the network removes the data from every site.

### Translations

The plugin's screens, the block, the widgets and the Divi and Elementor modules come in English, Spanish for Spain (`es_ES`), Spanish for Mexico and Latin America (`es_MX`), Brazilian Portuguese (`pt_BR`), French (`fr_FR`), German (`de_DE`), Italian (`it_IT`), Dutch (`nl_NL`) and Japanese (`ja`). They follow the site language under **Settings > General**, or each user's own **Language** in their profile. The translations were made with AI and have not yet been checked by native speakers; corrections are welcome as [issues on GitHub](https://github.com/qrussell/integrate-github-pages/issues).

A site in another variant of one of these languages gets the closest one instead of English: every other Spanish (such as Argentina `es_AR` or Colombia `es_CO`) gets the Latin American Spanish, Portuguese (Portugal) gets Brazilian Portuguese, French (Canada, Belgium) gets French, German (formal, Switzerland, Austria) gets German, Dutch (formal, Belgium) gets Dutch. German and Dutch use the informal "du" and "je" everywhere.

The websites you embed are not translated: they show in the language they were written in. A visitor's browser can still offer to translate the WordPress page as it would any page. That covers Isolated and Blended inline embeds, which are part of the page; Seamless iframe and Mirrored app embeds are separate frames, which browsers may leave in the original language.

All text uses the `integrate-github-pages` text domain. The template for translators is [`languages/integrate-github-pages.pot`](../languages/integrate-github-pages.pot). To add a language, make `integrate-github-pages-<locale>.po` from the template in the plugin's `languages/` folder and run `bin/update-translations.sh`, as described in [CONTRIBUTING](../.github/CONTRIBUTING.md). Your own `.mo` files in `wp-content/languages/plugins/` take priority over the plugin's.

### Security

- Pages are fetched with `wp_safe_remote_get()`, which refuses local and private network addresses.
- Stored HTML is cleaned before it is shown: scripts are removed unless the site's scripts are trusted, and links with `javascript:` addresses are neutralised.
- Only administrators manage saved pages; only users with `unfiltered_html` can trust a site's scripts.
