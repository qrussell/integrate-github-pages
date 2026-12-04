=== Integrate GitHub Pages ===
Contributors: qrussell
Tags: github pages, embed, iframe, shortcode, divi
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show GitHub Pages sites on WordPress pages, inline so they blend with your theme, or in an iframe.

== Description ==

Save a GitHub Pages URL, copy its shortcode and place it on any page.

* Inline mode: the page's content becomes part of the WordPress page and picks up your theme's look. The site's CSS is limited to the embed.
* Iframe mode: the page is shown exactly as on GitHub Pages, with optional auto-height.
* The site's own header, menu and footer are hidden by default.
* If inline loading fails, the page is shown in an iframe instead; logged-in editors see why.
* Caching per page, with Clear cache buttons.

== Usage ==

1. Go to GitHub Pages > Add page, enter a name and the URL, choose Inline or Iframe, and publish.
2. Copy the shortcode, for example [ghpages id="3"], into a page or any builder's shortcode or text element.
3. Or use the "GitHub Page" module (Divi 4 and Divi 5), block (block editor), Elementor widget or sidebar widget.
4. In a builder without shortcodes, paste the HTML snippet: <div data-ghpages="3"></div>
5. In theme templates use: <?php echo igp_render( 3 ); ?>

Shortcode options: mode="inline|iframe", height="900" (fixed iframe height), menu="off|auto|menu|headings", class="my-class".
Section menu on its own: [ghpages_menu id="3"]

== Changelog ==

= 0.1.0 =
* First version in development.
