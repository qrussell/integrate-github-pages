=== Integrate GitHub Pages ===
Contributors: qrussell
Tags: github pages, embed, iframe, shortcode, divi
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.2.6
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

A full user guide is in docs/USER_GUIDE.md.

== Installation ==

1. Upload the plugin ZIP under Plugins → Add New → Upload Plugin, then activate it.
2. Go to GitHub Pages → Add page, enter a name and the site's address (for example https://example.github.io/my-app/), and publish.
3. Copy the shortcode from the "Use it on a page" box, for example [ghpages id="3"], into a page or any builder's shortcode or text element.
4. Or use the "GitHub Page" module (Divi 4 and Divi 5), block, Elementor widget or sidebar widget, the HTML snippet <div data-ghpages="3"></div>, or <?php echo igp_render( 3 ); ?> in theme templates.

Site-wide defaults are under GitHub Pages → Settings. Background refreshes run on WP-Cron; on quiet sites a real cron job for wp-cron.php keeps them on time.

Shortcode options: mode="auto|shadow|inline|iframe|mirror", blend="original|balanced|theme", scheme="site|auto|toggle|light|dark", site_menu="hide|section|show", menu="off|auto|menu|headings", height="900" (fixed iframe height), class="my-class". The section menu on its own: [ghpages_menu id="3"].

== Frequently Asked Questions ==

= Does it only work with GitHub Pages? =

No. Any public website that can be fetched, or shown in a frame, works. GitHub Pages sites are the main use: the plugin was built to showcase projects on GitHub on a WordPress site.

= Which engine should I choose? =

Start with Auto. It shows pages without scripts with the Isolated engine (part of your page, counted by search engines) and pages with scripts as a Seamless iframe, or as a Mirrored app if you trust the site's scripts.

= Will my visitors see an error if the site is down? =

No. Visitors get the last good stored copy. If there is no copy yet, the site is shown in an iframe. Only logged-in editors see notices about problems.

= Do I need to change the embedded site? =

No, except for a Seamless iframe: auto-height, hiding the site's own menu, the section menu and the theme's fonts and colours need one script line in the site. The saved page shows the exact line.

= How do I make the site look like part of my theme? =

Choose the Balanced or Theme blend level, hide the site's own menu, and use Compare side by side to check the result.

= Is data removed when I delete the plugin? =

Yes. Deleting the plugin removes all saved pages, their stored copies, mirrored copies in uploads/ghpages and the settings. Deactivating keeps everything.

== Screenshots ==

1. A saved page's settings: engine, blend level, light and dark mode and the site's own menu.
2. The "Use it on a page" box with the shortcode, HTML snippet, PHP line and Create page.
3. Compare side by side: the embed next to the original site.
4. GitHub Pages → Settings.

== Changelog ==

= 0.2.6 =
* First release on GitHub: same plugin as 0.2.5, which was only released on GitLab.

= 0.2.5 =
* First public test release.
