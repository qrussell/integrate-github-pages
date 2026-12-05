=== Integrate GitHub Pages ===
Contributors: qrussell
Tags: github pages, embed, iframe, shortcode, divi
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.2.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show GitHub Pages sites on WordPress pages, inline so they blend with your theme, or in an iframe.

== Description ==

Save a GitHub Pages URL, copy its shortcode and place it on any page.

* Engines: Isolated (Shadow DOM, the site's styles sealed off), Blended inline (CSS limited to the embed, scripts optional), Seamless iframe (the site runs as is, sized to fit and themed), and Auto (iframe for pages with scripts, Isolated for the rest).
* Blend levels: Original, Balanced (the theme's fonts) or Theme (fonts, colours, background), with a site-wide default and a per-page choice.
* Full-width pages without a builder: the theme's header and footer, and the site across the whole width.
* Side-by-side preview against the original site.
* Stored copies refreshed in the background: visitors never wait on GitHub, and a failed refresh keeps the last good copy.
* Mirrored app engine: interactive sites copied to your uploads folder and run from your own address.
* Iframe mode: the page is shown exactly as on GitHub Pages, with optional auto-height.
* The site's own header, menu and footer are hidden by default.
* If inline loading fails, the page is shown in an iframe instead; logged-in editors see why.

== Usage ==

1. Go to GitHub Pages > Add page, enter a name and the URL, choose an engine (Auto is a good start) and a blend level, and publish.
2. Copy the shortcode, for example [ghpages id="3"], into a page or any builder's shortcode or text element.
3. Or use the "GitHub Page" module (Divi 4 and Divi 5), block (block editor), Elementor widget or sidebar widget.
4. In a builder without shortcodes, paste the HTML snippet: <div data-ghpages="3"></div>
5. In theme templates use: <?php echo igp_render( 3 ); ?>

Shortcode options: mode="auto|shadow|inline|iframe", blend="original|balanced|theme", scheme="site|auto|toggle|light|dark" (light and dark mode), site_menu="show|hide|section" (the site's own header, menu and footer; section keeps its menu bar as the page's section menu), height="900" (fixed iframe height), menu="off|auto|menu|headings", class="my-class".
Section menu on its own: [ghpages_menu id="3"]

== Changelog ==

= 0.2.4 =
* First version in development.
