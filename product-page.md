---
tagline: Show your GitHub Pages site inside WordPress, as if it had always been there.
icon: .wordpress-org/icon-256x256.png
website: https://ghpages.cielocloud.org/
documentation: https://github.com/qrussell/integrate-github-pages/blob/main/docs/USER_GUIDE.md
support: mailto:info@cielocloud.org
---

Integrate GitHub Pages puts a GitHub Pages site, or any other public website, on a page of your WordPress site. It hides the extra menu, takes on your theme's fonts, and keeps itself up to date when the original changes.

It is for developers and makers who document their projects on GitHub and want to show them on their own website without writing everything twice.

## Features

- **Paste an address, get a page**: save the site's address and place it with a shortcode, a block or a module.
- **Looks like your site**: keep the original design, use your theme's fonts, or take on its fonts, colors and background.
- **No double menus**: the embedded site's header, menu and footer are hidden, or its menu becomes a section menu on your page.
- **Apps work too**: an interactive site can run from a copy on your own address.
- **Light and dark**: follow the visitor's device, add a button, or always use one look.
- **Stored copies**: pages shown as part of yours come from a copy that refreshes in the background, so they stay up when the original is down.
- **Compare side by side**: see the embedded page next to the original before you publish.
- **Works in your builder**: Divi 4 and 5, the block editor, Elementor, a sidebar widget, plain HTML or a PHP line in your theme.
- **In your language**: English, Spanish (Spain and Latin America), Brazilian Portuguese, French, German, Italian, Dutch and Japanese. The plugin follows your WordPress language.

## Screenshots

![A GitHub Pages site on a WordPress page, with one menu](.wordpress-org/screenshot-4.png)

![The embedded page next to the original](.wordpress-org/screenshot-5.png)

![Adding a site](.wordpress-org/screenshot-2.png)

![The block in the block editor](.wordpress-org/screenshot-6.png)

![The same page in dark mode](docs/images/light-dark-mode.png)

![Your saved sites, each with its shortcode](.wordpress-org/screenshot-1.png)

## Setting it up

1. Install and activate the plugin.
2. Go to **GitHub Pages > Add a website**, enter a name and the site's address, and publish.
3. Click **Create page**, or copy the shortcode into a page of your own.

## Frequently asked questions

### Does it only work with GitHub Pages?

No. It works with any public website that can be fetched or shown in a frame.

### Do I have to change the site I embed?

Usually not. For a site shown in a frame, matching its height and look to your page takes one line of script in that site. The plugin shows you the line.

### Do search engines see the content?

Yes, when the page is shown as part of yours (Isolated or Blended). Content in a frame counts for the original site instead.

### What leaves my site?

Your server fetches the sites you embed, and some images and fonts may load from them in the visitor's browser. Twice a day it asks Cielo Cloud's license server whether there is a new version. That request carries your site's domain, the plugin's version, your WordPress and PHP versions, your license details if you have saved any, and a system report (server, theme and active plugins). Tick **Send only the minimum** in the License box to leave the report out.

### What happens when I delete the plugin?

Deleting it removes the saved pages, stored copies and settings. Turning it off keeps them.
