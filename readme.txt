=== Integrate GitHub Pages ===
Contributors: qrussell
Tags: github pages, embed, iframe, shortcode, divi
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed GitHub Pages, or any website, seamlessly in WordPress: inline so it blends with your theme, or in a frame that fits the page.

== Description ==

Save a GitHub Pages URL (or any public website), copy its shortcode, and place it on any page with `[ghpages id="3"]`.

* Five engines per saved page: Isolated (Shadow DOM, the site's styles sealed off), Blended inline (CSS limited to the embed, scripts optional), Seamless iframe (the site runs as is, sized to fit and themed), Mirrored app (a copy of an interactive site run from your own address) and Auto (picks one for each page).
* Blend levels: Original, Balanced (your theme's fonts) or Theme (fonts, colours and background), with a site-wide default and a per-page choice.
* No double menus: the site's own header, menu and footer are hidden by default, or its menu bar becomes the page's section menu.
* An optional section menu that smoothly scrolls to each section, in seven styles, with alignment and accent colour.
* Light and dark mode: follow the visitor's device, add a light/dark button, or always use one look.
* Stored copies refreshed in the background: visitors never wait on the embedded site, and a failed refresh keeps the last good copy.
* Never an error page: if inline loading fails, the site is shown in an iframe instead, and logged-in editors see why.
* Side-by-side preview against the original site.
* Full-width pages without a builder: your theme's header and footer, and the site across the whole width.
* Works in any builder: Divi 4 and Divi 5 modules, a block, an Elementor widget, a sidebar widget, an HTML snippet and igp_render() for theme templates.
* In English, Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese: the plugin's screens follow the site's or your profile's language. The embedded sites show in their own language.

A full user guide, including hooks, the REST API and the data the plugin stores, is at https://github.com/qrussell/integrate-github-pages/blob/main/docs/USER_GUIDE.md. Website: https://ghpages.cielocloud.org/

== Installation ==

1. Upload the plugin ZIP under Plugins → Add New → Upload Plugin, then activate it.
2. Go to GitHub Pages → Add a website, enter a name and the site's address (for example https://example.github.io/my-app/), and publish.
3. Copy the shortcode from the "Use it on a page" box, for example [ghpages id="3"], into a page or any builder's shortcode or text element.
4. Or use the "GitHub Page" module (Divi 4 and Divi 5), block, Elementor widget or sidebar widget, the HTML snippet <div data-ghpages="3"></div>, or <?php echo igp_render( 3 ); ?> in theme templates.

Site-wide defaults are under GitHub Pages → Settings. Background refreshes run on WP-Cron; on quiet sites a real cron job for wp-cron.php keeps them on time.

Shortcode options: mode="auto|shadow|inline|iframe|mirror", blend="original|balanced|theme", scheme="site|auto|toggle|light|dark", site_menu="hide|section|show", menu="off|auto|menu|headings", height="900" (fixed iframe height), class="my-class". The section menu on its own: [ghpages_menu id="3"].

== Frequently Asked Questions ==

= Does it only work with GitHub Pages? =

No. Any public website that can be fetched, or shown in a frame, works. GitHub Pages sites are the main use: the plugin was built to showcase projects on GitHub on a WordPress site.

= Which languages does it come in? =

English, Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese. The plugin's screens, the block, the widgets and the Divi and Elementor modules follow the site language (Settings > General) or each user's profile language. Other variants of these languages, such as Spanish (Argentina) or French (Canada), get the closest one. The translations were made with AI; corrections are welcome on GitHub. The websites you embed are not translated: they show in their own language.

= Which engine should I choose? =

Start with Auto. It shows pages without scripts with the Isolated engine (part of your page, counted by search engines) and pages with scripts as a Seamless iframe, or as a Mirrored app if you trust the site's scripts.

= Will my visitors see an error if the site is down? =

No. Visitors get the last good stored copy. If there is no copy yet, the site is shown in an iframe. Only logged-in editors see notices about problems.

= Do I need to change the embedded site? =

No, except for a Seamless iframe: auto-height, hiding the site's own menu, the section menu and the theme's fonts and colours need one script line in the site. The saved page shows the exact line.

= How do I make the site look like part of my theme? =

Choose the Balanced or Theme blend level, hide the site's own menu, and use Compare side by side to check the result.

= Which settings suit an interactive app? =

Choose the Mirrored app engine and tick "Trust this site's scripts" (only for sites you control), then press Sync now. Auto picks it by itself when the page has scripts and its scripts are trusted. The user guide has a recipe for each kind of site.

= The embedded frame doesn't grow to fit the page. =

Update to 0.2.9 or newer, press Sync now, and for a Seamless iframe of another site add the one-line helper script shown on the saved page. As a last resort set a fixed height.

= The site's menu bar is missing or scrolls away. =

Set "The site's own menu" to "Use it as this page's section menu" or "Show everything" and leave "Content to show" empty. To keep the bar visible while scrolling, tick the option under "Show everything".

= Is data removed when I delete the plugin? =

Yes. Deleting the plugin removes all saved pages, their stored copies, mirrored copies in uploads/ghpages and the settings. Deactivating keeps everything.

== External services ==

This plugin connects to websites that an administrator chooses, to GitHub for the details of new versions, and to Cielo Cloud's license server for updates (below). It collects no statistics about your visitors or content.

= The websites you embed =

Each saved page has an address (for example a GitHub Pages site such as https://example.github.io/my-app/). The plugin connects to that address, and to the stylesheets, scripts, images and fonts the page uses, in these cases:

* From your server: when a saved page is published or its settings change, when you press Sync now, and in a background job (WP-Cron) that refreshes each saved page, every 12 hours by default. The request identifies itself as IntegrateGitHubPages with the plugin version and your site's address (the User-Agent). No visitor or user data is sent.
* From your visitors' browsers: with the Seamless iframe engine, and for the images and fonts an inline page links to, the visitor's browser loads them from the embedded site, which then sees the visitor's IP address and browser details like any website does.

What the embedded site does with requests is governed by that site's own terms. For sites hosted on GitHub Pages, see the GitHub Terms of Service (https://docs.github.com/en/site-policy/github-terms/github-terms-of-service) and the GitHub Privacy Statement (https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement).

= Updates and the optional license (Cielo Cloud) =

A license is optional: the plugin works the same, updates included, with or without one.

Licenses and updates: this plugin contacts Cielo Cloud's license server (cielocloud.org) when you use Get license, Activate or Deactivate, when you install a template or add-on from the store, when the plugin is turned off or deleted, and about twice a day with WordPress's update check. It sends the license key and email when one is saved, this site's domain (and, on a multisite network where the plugin is turned on for the whole network, the main site's domain), the plugin's slug and its version. With the update check it also sends whether the plugin is active and licensed and the WordPress and PHP versions, and, unless the site's administrator chooses "Send only the minimum" in the plugin's License box, a system report to help reproduce problems: web server, database, memory limits, language, multisite, theme and parent theme, the version of the license code, and the other active plugins with their versions. No names, email addresses, users or content are sent. Update downloads come from GitHub (api.github.com, github.com), which receives only an ordinary download request. Terms and privacy: https://cielocloud.org/licenses/

Answers from the license server are accepted only when signed with Cielo Cloud's key, and a download is installed only when its checksum matches. When an administrator opens View details, the plugin also loads this readme and the screenshots, banner and icon from raw.githubusercontent.com. GitHub Terms of Service: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service. GitHub Privacy Statement: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement.

== Privacy ==

The plugin stores only what administrators enter and copies of the embedded sites: saved pages (a private post type) with their settings and stored copies, site-wide settings, short-lived locks and cache entries, and Mirrored app copies in wp-content/uploads/ghpages/, and, if you add one, the license email, key and the license server's last answer (option igp_license). It stores no personal data about visitors and sets no cookies. A visitor's light/dark choice made with the plugin's button is kept in their own browser (localStorage and sessionStorage), never sent to your server.

Deleting the plugin removes all of this, on every site of a multisite network. Deactivating keeps it.

== Screenshots ==

1. GitHub Pages → Saved pages: every saved page with its shortcode, address, engine and the state of its stored copy. Hover a row for Preview and Sync now.
2. Adding a saved page: a name, the site's address and the engine. Auto suits most sites.
3. The "Use it on a page" box: the shortcode, HTML snippet and PHP line with Copy buttons, Create page, Preview, Compare side by side and Sync now.
4. A GitHub Pages site on a WordPress page: one menu, the theme's fonts and a section menu that scrolls to each part.
5. Compare side by side: the embed next to the original site, with links to try every blend level and engine.
6. The GitHub Page block in the block editor, with the saved page, engine and section menu in the sidebar.
7. GitHub Pages → Settings: defaults for blending, light and dark mode and the section menu.

== Changelog ==

The full changelog, with every change explained, is at https://github.com/qrussell/integrate-github-pages/blob/main/CHANGELOG.md.

= 0.3.2 =
* Feature: translations in Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese. Regional variants such as Spanish (Argentina) or French (Canada) get the closest language.
* Fix: the block editor and the Divi 5 module labels can be translated.

= 0.3.1 =
* Fix: Seamless iframe and Mirrored app frames no longer flicker between two heights on sites whose content starts or ends with a margin.
* Change: labels say "website" where any website works (Website URL, Add a website, Original site). The GitHub Pages menu stays.

= 0.3.0 =
* Feature: optional license from Cielo Cloud (License box on GitHub Pages > Settings). The plugin works the same, updates included, with or without one.
* Feature: Check for updates link on the Plugins screen.
* Change: updates come through Cielo Cloud's license server, from the same GitHub release zip, instead of the bundled updater. See External services.

= 0.2.13 =
* Change: the author name is spelled "Cielo Cloud Plugins", as on the website.

= 0.2.12 =
* Change: the plugin is listed as by CieloCloud Plugins, linked to https://cielocloud.org/, and its plugin page is https://ghpages.cielocloud.org/.

= 0.2.11 =
* Compatibility: tested with WordPress 7.0, 7.1 and 7.2.
* Change: the Plugins screen shows the plugin as "By cielocloud.org".

= 0.2.10 =
* Feature: Plugins → View details shows Description, Installation, FAQ, Screenshots and Changelog tabs with the plugin's banner and icon.
* Change: The author link on the Plugins screen goes to cielocloud.org.
* Fix: Seamless iframes and Mirrored apps shrink to fit short pages.
* Fix: Shortcode, block and module options such as site_menu and menu now work on Isolated and Blended inline embeds.
* Fix: The block editor previews the embedded site, and the Saved pages list shows the whole shortcode.

= 0.2.9 =
* Fix: Blended inline and Isolated embeds keep the site's menu bar when it sits outside the main content and is set to be kept, shown or kept in view.
* Fix: Mirrored apps get the helper script (auto-height, menu options) even when the site's text mentions it.

= 0.2.8 =
* Fix: iframe and Mirrored app embeds grow to fit the site again (broken in 0.2.7).

= 0.2.7 =
* Feature: option to keep the site's menu bar in view while scrolling, with "Show everything".
* Fix: a site's own sticky menu bar stays in view in Seamless iframe and Mirrored app.
* Fix: Original blend in Blended inline no longer takes the theme's heading colour and font.
* Fix: spacing of the Preview, Compare and Sync now buttons.
* Translation template included.

= 0.2.6 =
* First release on GitHub: same plugin as 0.2.5, which was only released on GitLab.

= 0.2.5 =
* First public test release.

== Upgrade Notice ==

= 0.3.2 =
The plugin now comes in English, Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese, following your WordPress language.

= 0.3.1 =
Stops auto-height frames flickering on sites whose content starts or ends with a margin, and labels say "website" where any website works.

= 0.3.0 =
Adds an optional license and a Check for updates link. Updates now come through Cielo Cloud's license server; the plugin works the same without a license.

= 0.2.13 =
Spells the author name "Cielo Cloud Plugins", as on cielocloud.org.

= 0.2.12 =
Shows the plugin as by CieloCloud Plugins, with links to cielocloud.org and the plugin's website.

= 0.2.11 =
Tested with WordPress 7.2. Removes the "not tested with your version of WordPress" warning.

= 0.2.10 =
Adds a full View details listing with screenshots, and fixes frames that stayed too tall and embed options that were ignored.

= 0.2.9 =
Fixes missing menu bars in Blended inline and Isolated embeds, and Mirrored apps of sites that mention the plugin.

= 0.2.8 =
Fixes iframe and Mirrored app embeds that stopped growing to fit the site in 0.2.7. Update right away.

= 0.2.7 =
Adds an option to keep the site's menu bar in view and fixes heading styles and sticky menus.

= 0.2.6 =
First release on GitHub, so WordPress sites can update to it from the plugin's built-in updater.
