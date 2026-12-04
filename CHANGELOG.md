# Changelog

## Unreleased

First version, in development.

### New

- **Saved pages.** Add a GitHub Pages URL under *GitHub Pages* in the WordPress admin and copy its shortcode, `[ghpages id="3"]`.
- **Inline or iframe, per page.** Inline mode puts the page's content into the WordPress page so it blends with your theme; iframe mode shows it exactly as on GitHub Pages.
- **No double menus.** The site's own header, menu and footer are hidden by default, in both modes.
- **Never an error for visitors.** If inline loading fails, the page is shown in an iframe instead, and logged-in editors see a notice saying why. The admin list shows the last error.
- **Blends with the theme.** The site's CSS is limited to the embed, with options to use the theme's fonts, drop the site's background, or use only the theme's styles.
- **Caching** with a cache time per page and *Clear cache* buttons.
- **Auto-height iframes** when the GitHub Pages site includes `igp-child.js`.
- `igp_render()` for theme templates.
