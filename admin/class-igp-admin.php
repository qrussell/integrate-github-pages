<?php
/**
 * Admin screens: the saved page editor, the list of saved pages, the settings
 * page, cache clearing and the preview.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin.
 */
class IGP_Admin {

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . IGP_Sources::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . IGP_Sources::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'manage_' . IGP_Sources::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . IGP_Sources::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_igp_clear_cache', array( __CLASS__, 'clear_cache' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_footer', array( __CLASS__, 'copy_script' ) );
	}

	/**
	 * Placeholder for the title field.
	 *
	 * @param string  $text Placeholder.
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		return IGP_Sources::POST_TYPE === $post->post_type ? __( 'Name, e.g. My Project Docs', 'integrate-github-pages' ) : $text;
	}

	/**
	 * Meta boxes on the editor.
	 */
	public static function meta_boxes() {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery( function ( $ ) { $( ".igp-color" ).wpColorPicker(); } );' );
		add_meta_box( 'igp_settings', __( 'Page settings', 'integrate-github-pages' ), array( __CLASS__, 'settings_box' ), IGP_Sources::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'igp_usage', __( 'Use it on a page', 'integrate-github-pages' ), array( __CLASS__, 'usage_box' ), IGP_Sources::POST_TYPE, 'side', 'high' );
	}

	/**
	 * Current settings of the post being edited (saved or default).
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	private static function current( $post ) {
		$values = IGP_Sources::defaults();
		foreach ( $values as $name => $default ) {
			$stored = get_post_meta( $post->ID, '_igp_' . $name, true );
			if ( '' !== $stored ) {
				$values[ $name ] = IGP_Sources::cast( $name, $stored );
			}
		}
		// Older saved pages only have hide_chrome.
		if ( '' === get_post_meta( $post->ID, '_igp_site_nav', true ) ) {
			$values['site_nav'] = 'hide';
		}
		return IGP_Embed::site_nav( $values );
	}

	/**
	 * Engine names.
	 *
	 * @return array Mode => label.
	 */
	public static function engine_labels() {
		return array(
			'auto'   => __( 'Auto', 'integrate-github-pages' ),
			'shadow' => __( 'Isolated', 'integrate-github-pages' ),
			'inline' => __( 'Blended inline', 'integrate-github-pages' ),
			'iframe' => __( 'Seamless iframe', 'integrate-github-pages' ),
			'mirror' => __( 'Mirrored app', 'integrate-github-pages' ),
		);
	}

	/**
	 * Settings meta box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function settings_box( $post ) {
		$v           = self::current( $post );
		$can_scripts = current_user_can( 'unfiltered_html' );
		wp_nonce_field( 'igp_save_' . $post->ID, 'igp_nonce' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="igp_url"><?php esc_html_e( 'Website URL', 'integrate-github-pages' ); ?></label></th>
				<td>
					<input type="url" class="large-text" id="igp_url" name="igp[url]" value="<?php echo esc_attr( $v['url'] ); ?>" placeholder="https://username.github.io/project/" required>
					<p class="description"><?php esc_html_e( 'Any website address: GitHub Pages, a custom domain or any other host.', 'integrate-github-pages' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Engine', 'integrate-github-pages' ); ?></th>
				<td>
					<fieldset>
						<label><input type="radio" name="igp[mode]" value="auto" <?php checked( 'auto', $v['mode'] ); ?>> <strong><?php esc_html_e( 'Auto (recommended)', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'pages with scripts become a Mirrored app (if you trust the site\'s scripts) or a Seamless iframe; the rest are Isolated.', 'integrate-github-pages' ); ?></label><br>
						<label><input type="radio" name="igp[mode]" value="shadow" <?php checked( 'shadow', $v['mode'] ); ?>> <strong><?php esc_html_e( 'Isolated', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'the page becomes part of the WordPress page, sealed off so neither its styles nor the theme\'s can change the other. Scripts don\'t run.', 'integrate-github-pages' ); ?></label><br>
						<label><input type="radio" name="igp[mode]" value="inline" <?php checked( 'inline', $v['mode'] ); ?>> <strong><?php esc_html_e( 'Blended inline', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'the page becomes part of the WordPress page with its styles limited to the embed; the theme\'s styles can reach it. Can run the site\'s scripts.', 'integrate-github-pages' ); ?></label><br>
						<label><input type="radio" name="igp[mode]" value="iframe" <?php checked( 'iframe', $v['mode'] ); ?>> <strong><?php esc_html_e( 'Seamless iframe', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'the page runs as it does on its own site, in a frame that sizes itself and takes on the theme (with the script below in the site).', 'integrate-github-pages' ); ?></label><br>
						<label><input type="radio" name="igp[mode]" value="mirror" <?php checked( 'mirror', $v['mode'] ); ?>> <strong><?php esc_html_e( 'Mirrored app', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'a copy of the site is kept on this WordPress site and runs unchanged in a seamless frame, with no script needed in the embedded site. Needs "Trust this site\'s scripts" below.', 'integrate-github-pages' ); ?></label>
						<p class="description"><?php esc_html_e( 'Isolated and Blended inline content counts as part of the WordPress page for search engines; iframe content does not. If loading fails, the page is shown with the iframe method instead, and logged-in editors see a notice saying why.', 'integrate-github-pages' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="igp_blend"><?php esc_html_e( 'Blend with the theme', 'integrate-github-pages' ); ?></label></th>
				<td>
					<select id="igp_blend" name="igp[blend]">
						<?php
						$igp_levels = IGP_Settings::blend_levels();
						$igp_global = IGP_Settings::get()['default_blend'];
						?>
						<option value="default" <?php selected( 'default', $v['blend'] ); ?>>
							<?php
							/* translators: %s: the default chosen on the Settings page. */
							echo esc_html( sprintf( __( 'Default (%s)', 'integrate-github-pages' ), strtok( $igp_levels[ $igp_global ], ':' ) ) );
							?>
						</option>
						<?php foreach ( $igp_levels as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $v['blend'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'How much of your theme the page takes on. The site\'s layout, colours and features are always kept below Theme. Use the side-by-side preview to compare.', 'integrate-github-pages' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="igp_color_scheme"><?php esc_html_e( 'Light and dark mode', 'integrate-github-pages' ); ?></label></th>
				<td>
					<select id="igp_color_scheme" name="igp[color_scheme]">
						<option value="default" <?php selected( 'default', $v['color_scheme'] ); ?>>
							<?php
							$igp_schemes = IGP_Settings::color_schemes();
							/* translators: %s: the default chosen on the Settings page. */
							echo esc_html( sprintf( __( 'Default (%s)', 'integrate-github-pages' ), $igp_schemes[ IGP_Settings::get()['color_scheme'] ] ) );
							?>
						</option>
						<?php foreach ( $igp_schemes as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $v['color_scheme'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'For sites that have both a light and a dark look. The plugin tells the site which to show: class "dark" or "light", data-theme and color-scheme on its <html> element (Tailwind: darkMode: \'class\'). Works with the Mirrored app and Seamless iframe engines; the button remembers each visitor\'s choice.', 'integrate-github-pages' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'The site\'s own menu', 'integrate-github-pages' ); ?></th>
				<td>
					<fieldset>
						<label><input type="radio" name="igp[site_nav]" value="hide" <?php checked( 'hide', $v['site_nav'] ); ?>> <strong><?php esc_html_e( 'Hide it', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'only your WordPress menu shows (with the optional section menu below).', 'integrate-github-pages' ); ?></label><br>
						<label><input type="radio" name="igp[site_nav]" value="section" <?php checked( 'section', $v['site_nav'] ); ?>> <strong><?php esc_html_e( 'Use it as this page\'s section menu', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'the site\'s menu bar stays at the top of the embed, just below your WordPress menu, and its links scroll this page. Your WordPress menu goes to other pages; this one moves around this page.', 'integrate-github-pages' ); ?></label><br>
						<label><input type="radio" name="igp[site_nav]" value="show" <?php checked( 'show', $v['site_nav'] ); ?>> <strong><?php esc_html_e( 'Show everything', 'integrate-github-pages' ); ?></strong> &ndash; <?php esc_html_e( 'the site\'s header, menu and footer as on the original site.', 'integrate-github-pages' ); ?></label>
						<br><label style="margin-left:1.6em"><input type="checkbox" name="igp[sticky_header]" value="1" <?php checked( ! empty( $v['sticky_header'] ) ); ?>> <?php esc_html_e( 'With "Show everything": keep the site\'s menu bar in view while scrolling (sticky), even if the site doesn\'t make it sticky itself', 'integrate-github-pages' ); ?></label>
						<p class="description"><?php esc_html_e( 'Page banners (a header with the page title) always stay. A Seamless iframe needs the script below in the embedded site for this; a Mirrored app has it already.', 'integrate-github-pages' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="igp_section_menu"><?php esc_html_e( 'Section menu', 'integrate-github-pages' ); ?></label></th>
				<td>
					<select id="igp_section_menu" name="igp[section_menu]">
						<option value="off" <?php selected( 'off', $v['section_menu'] ); ?>><?php esc_html_e( 'Off', 'integrate-github-pages' ); ?></option>
						<option value="auto" <?php selected( 'auto', $v['section_menu'] ); ?>><?php esc_html_e( 'Automatic: the site menu\'s section links, or the headings', 'integrate-github-pages' ); ?></option>
						<option value="menu" <?php selected( 'menu', $v['section_menu'] ); ?>><?php esc_html_e( 'The site menu\'s section links only', 'integrate-github-pages' ); ?></option>
						<option value="headings" <?php selected( 'headings', $v['section_menu'] ); ?>><?php esc_html_e( 'The page\'s main headings (h2)', 'integrate-github-pages' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'A menu above the embed whose links smoothly scroll to each section of the page. It needs at least two sections. Its look is set under GitHub Pages > Settings. In iframe mode it needs the script below in the embedded site.', 'integrate-github-pages' ); ?></p>
					<p><label><input type="checkbox" name="igp[sticky_menu]" value="1" <?php checked( $v['sticky_menu'] ); ?>> <?php esc_html_e( 'Keep the menu visible while scrolling', 'integrate-github-pages' ); ?></label></p>
					<p><label><?php esc_html_e( 'Extra space above a section when scrolling to it:', 'integrate-github-pages' ); ?> <input type="number" min="0" max="500" class="small-text" name="igp[scroll_offset]" value="<?php echo esc_attr( $v['scroll_offset'] ); ?>"> px</label></p>
					<p class="description"><?php esc_html_e( 'Fixed headers (such as Divi\'s) and the admin bar are allowed for automatically.', 'integrate-github-pages' ); ?></p>
					<p>
						<label for="igp_menu_style"><?php esc_html_e( 'Menu style:', 'integrate-github-pages' ); ?></label>
						<select id="igp_menu_style" name="igp[menu_style]">
							<?php
							$igp_default_style = IGP_Settings::menu_styles()[ IGP_Settings::get()['menu_style'] ];
							?>
							<option value="default" <?php selected( 'default', $v['menu_style'] ); ?>>
								<?php
								/* translators: %s: the default chosen on the Settings page. */
								echo esc_html( sprintf( __( 'Default (%s)', 'integrate-github-pages' ), strtok( $igp_default_style, ':' ) ) );
								?>
							</option>
							<?php foreach ( IGP_Settings::menu_styles() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $v['menu_style'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="igp_menu_align_page"><?php esc_html_e( 'Alignment:', 'integrate-github-pages' ); ?></label>
						<select id="igp_menu_align_page" name="igp[menu_align]">
							<option value="default" <?php selected( 'default', $v['menu_align'] ); ?>>
								<?php
								/* translators: %s: the default chosen on the Settings page. */
								echo esc_html( sprintf( __( 'Default (%s)', 'integrate-github-pages' ), IGP_Settings::menu_aligns()[ IGP_Settings::get()['menu_align'] ] ) );
								?>
							</option>
							<?php foreach ( IGP_Settings::menu_aligns() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $v['menu_align'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="igp_menu_accent_page"><?php esc_html_e( 'Accent colour:', 'integrate-github-pages' ); ?></label>
						<input type="text" class="igp-color" id="igp_menu_accent_page" name="igp[menu_accent]" value="<?php echo esc_attr( $v['menu_accent'] ); ?>">
						<span class="description"><?php esc_html_e( 'Empty uses the default from Settings.', 'integrate-github-pages' ); ?></span>
					</p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Isolated and inline options', 'integrate-github-pages' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="igp_selector"><?php esc_html_e( 'Content to show', 'integrate-github-pages' ); ?></label></th>
				<td>
					<input type="text" class="regular-text code" id="igp_selector" name="igp[selector]" value="<?php echo esc_attr( $v['selector'] ); ?>" placeholder="main">
					<p class="description"><?php esc_html_e( 'A CSS selector such as main, #content or .page. Leave empty to use the page\'s <main> element, or the whole body if it has none.', 'integrate-github-pages' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="igp_exclude"><?php esc_html_e( 'Leave out', 'integrate-github-pages' ); ?></label></th>
				<td>
					<input type="text" class="regular-text code" id="igp_exclude" name="igp[exclude]" value="<?php echo esc_attr( $v['exclude'] ); ?>" placeholder=".banner, #cookie-notice">
					<p class="description"><?php esc_html_e( 'Comma-separated selectors of anything else to remove.', 'integrate-github-pages' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Styling', 'integrate-github-pages' ); ?></th>
				<td>
					<fieldset>
						<label><input type="radio" name="igp[styles]" value="scoped" <?php checked( 'scoped', $v['styles'] ); ?>> <?php esc_html_e( 'Keep the site\'s styles, limited to the embed so they can\'t change the rest of the page', 'integrate-github-pages' ); ?></label><br>
						<label><input type="radio" name="igp[styles]" value="none" <?php checked( 'none', $v['styles'] ); ?>> <?php esc_html_e( 'Use only the theme\'s styles', 'integrate-github-pages' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Scripts', 'integrate-github-pages' ); ?></th>
				<td>
					<label><input type="checkbox" name="igp[scripts]" value="1" <?php checked( $v['scripts'] ); ?> <?php disabled( ! $can_scripts ); ?>> <?php esc_html_e( 'Trust this site\'s scripts: run them on your WordPress site\'s address (Blended inline and Mirrored app)', 'integrate-github-pages' ); ?></label>
					<p class="description">
						<?php esc_html_e( 'Needed for interactive pages. Only turn this on for sites you control: their scripts run with the same access as your own WordPress pages.', 'integrate-github-pages' ); ?>
						<?php if ( ! $can_scripts ) : ?>
							<br><?php esc_html_e( 'Your account can\'t publish unfiltered HTML, so it can\'t change this setting.', 'integrate-github-pages' ); ?>
						<?php endif; ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="igp_cache_hours"><?php esc_html_e( 'Refresh', 'integrate-github-pages' ); ?></label></th>
				<td>
					<?php esc_html_e( 'Every', 'integrate-github-pages' ); ?> <input type="number" min="1" max="720" class="small-text" id="igp_cache_hours" name="igp[cache_hours]" value="<?php echo esc_attr( max( 1, (int) $v['cache_hours'] ) ); ?>"> <?php esc_html_e( 'hours', 'integrate-github-pages' ); ?>
					<p class="description"><?php esc_html_e( 'Visitors always get the stored copy, so pages load fast and stay up if the original site is down. A background job refreshes it this often (a few pages per hourly run); a failed refresh keeps the last good copy. Saving this form refreshes it now.', 'integrate-github-pages' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Iframe options', 'integrate-github-pages' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="igp_height"><?php esc_html_e( 'Height', 'integrate-github-pages' ); ?></label></th>
				<td>
					<input type="number" min="100" max="10000" class="small-text" id="igp_height" name="igp[height]" value="<?php echo esc_attr( $v['height'] ); ?>"> px
					<p><label><input type="checkbox" name="igp[auto_height]" value="1" <?php checked( $v['auto_height'] ); ?>> <?php esc_html_e( 'Fit the frame to the page (auto-height)', 'integrate-github-pages' ); ?></label></p>
					<p class="description">
						<?php esc_html_e( 'Auto-height needs one line in the embedded site, because browsers don\'t let WordPress measure another site\'s page. Until it is added, the height above is used:', 'integrate-github-pages' ); ?><br>
						<code>&lt;script src="<?php echo esc_html( IGP_URL . 'assets/js/igp-child.js' ); ?>" defer&gt;&lt;/script&gt;</code>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * "Use it on a page" meta box: shortcode, preview, cache and status.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function usage_box( $post ) {
		if ( 'publish' !== $post->post_status ) {
			echo '<p>' . esc_html__( 'Publish this saved page to get its shortcode.', 'integrate-github-pages' ) . '</p>';
			return;
		}
		$shortcode = IGP_Shortcode::for_source( $post->ID );
		?>
		<p><strong><?php esc_html_e( 'Shortcode', 'integrate-github-pages' ); ?></strong></p>
		<?php self::copy_field( $shortcode ); ?>
		<p class="description"><?php esc_html_e( 'Paste it into a page, a Divi Text or Code module, or any builder\'s shortcode element.', 'integrate-github-pages' ); ?></p>

		<p><strong><?php esc_html_e( 'HTML (any builder, no shortcode needed)', 'integrate-github-pages' ); ?></strong></p>
		<?php self::copy_field( IGP_Snippet::for_source( $post->ID ) ); ?>
		<p class="description"><?php esc_html_e( 'For a builder\'s HTML or code element. Optional: data-mode="iframe", data-menu="headings".', 'integrate-github-pages' ); ?></p>

		<p class="description"><?php esc_html_e( 'Or add it with the "GitHub Page" module in Divi 4 and Divi 5, the "GitHub Page" block in the block editor, the Elementor widget, or the "GitHub Page" widget in a sidebar.', 'integrate-github-pages' ); ?></p>

		<p><strong><?php esc_html_e( 'PHP (theme templates)', 'integrate-github-pages' ); ?></strong></p>
		<?php self::copy_field( '<?php echo igp_render( ' . (int) $post->ID . ' ); ?>' ); ?>

		<p><strong><?php esc_html_e( 'Full-width page (no builder)', 'integrate-github-pages' ); ?></strong></p>
		<p class="description"><?php esc_html_e( 'Creates a draft WordPress page that shows this site across the whole browser width, between your theme\'s header and footer, as it looks on its own site.', 'integrate-github-pages' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( IGP_Page::create_url( $post->ID ) ); ?>"><?php esc_html_e( 'Create page', 'integrate-github-pages' ); ?></a></p>
		<?php
		$igp_pages = IGP_Page::pages_for( $post->ID );
		if ( $igp_pages ) {
			echo '<ul>';
			foreach ( $igp_pages as $igp_page ) {
				$igp_state = 'publish' === $igp_page->post_status ? '' : ' (' . get_post_status_object( $igp_page->post_status )->label . ')';
				echo '<li><a href="' . esc_url( get_edit_post_link( $igp_page->ID, 'raw' ) ) . '">' . esc_html( get_the_title( $igp_page ) . $igp_state ) . '</a> &middot; <a href="' . esc_url( get_permalink( $igp_page ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'integrate-github-pages' ) . '</a></li>';
			}
			echo '</ul>';
		}
		?>

		<p class="igp-buttons" style="display:flex;flex-wrap:wrap;gap:6px;">
			<a class="button" href="<?php echo esc_url( self::preview_url( $post->ID ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'integrate-github-pages' ); ?></a>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'igp_compare', '1', self::preview_url( $post->ID ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Compare side by side', 'integrate-github-pages' ); ?></a>
			<a class="button" href="<?php echo esc_url( self::clear_url( $post->ID ) ); ?>"><?php esc_html_e( 'Sync now', 'integrate-github-pages' ); ?></a>
		</p>
		<?php
		echo wp_kses_post( self::status_html( $post->ID ) );
	}

	/**
	 * A read-only text field with a copy button.
	 *
	 * @param string $text Text.
	 * @param bool   $fit  Size the field to show all of the text (short texts, such as the shortcode in the list).
	 */
	private static function copy_field( $text, $fit = false ) {
		$style = $fit ? 'flex:0 0 auto;width:calc(' . ( strlen( $text ) + 1 ) . 'ch + 16px);max-width:100%;' : 'flex:1;min-width:0;';
		?>
		<span class="igp-copy" style="display:flex;flex-wrap:wrap;gap:4px;">
			<input type="text" readonly class="code" style="<?php echo esc_attr( $style ); ?>" value="<?php echo esc_attr( $text ); ?>" onfocus="this.select();">
			<button type="button" class="button igp-copy-btn"><?php esc_html_e( 'Copy', 'integrate-github-pages' ); ?></button>
		</span>
		<?php
	}

	/**
	 * Status text: last successful inline load and last error.
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	private static function status_html( $post_id ) {
		$format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$synced  = (int) get_post_meta( $post_id, IGP_Sync::SYNCED, true );
		$error   = (string) get_post_meta( $post_id, IGP_Sync::ERROR, true );
		$err_at  = (int) get_post_meta( $post_id, IGP_Sync::ERROR_AT, true );
		$has     = (bool) IGP_Sync::snapshot( $post_id );
		$out     = '';

		if ( $error && $err_at >= $synced ) {
			$out .= '<p style="color:#b32d2e;"><strong>' . esc_html(
				$has
					? __( 'The last refresh failed; visitors get the last good copy.', 'integrate-github-pages' )
					: __( 'The page can\'t be loaded; visitors see it from the original site in an iframe.', 'integrate-github-pages' )
			) . '</strong></p>';
		} elseif ( $synced ) {
			/* translators: %s: date and time. */
			$out .= '<p style="color:#008a20;">' . esc_html( sprintf( __( 'Stored copy OK. Checked %s.', 'integrate-github-pages' ), wp_date( $format, $synced ) ) ) . '</p>';
		} else {
			$out .= '<p>' . esc_html__( 'Not loaded yet. It loads in the background, when you save, or with Sync now.', 'integrate-github-pages' ) . '</p>';
		}
		if ( $error ) {
			/* translators: 1: error message, 2: date and time. */
			$out .= '<p class="description">' . esc_html( sprintf( __( 'Last error: %1$s (%2$s)', 'integrate-github-pages' ), $error, wp_date( $format, $err_at ) ) ) . '</p>';
		}

		$mirror = IGP_Mirror::current( $post_id );
		$m_err  = (string) get_post_meta( $post_id, '_igp_mirror_error', true );
		$m_at   = (int) get_post_meta( $post_id, '_igp_mirror_error_time', true );
		if ( $mirror ) {
			$out .= '<p>' . esc_html(
				sprintf(
					/* translators: 1: number of files, 2: size, 3: date and time. */
					__( 'Mirror: %1$d files, %2$s, checked %3$s.', 'integrate-github-pages' ),
					(int) $mirror['files'],
					size_format( (int) $mirror['bytes'] ),
					wp_date( $format, (int) $mirror['time'] )
				)
			) . '</p>';
			if ( ! empty( $mirror['skipped'] ) ) {
				/* translators: %d: number of files. */
				$out .= '<p class="description">' . esc_html( sprintf( __( '%d files were not copied (missing or over the limits); they load from the original site.', 'integrate-github-pages' ), (int) $mirror['skipped'] ) ) . '</p>';
			}
		}
		if ( $m_err && ( ! $mirror || $m_at >= (int) $mirror['time'] ) ) {
			/* translators: 1: error message, 2: date and time. */
			$out .= '<p class="description" style="color:#b32d2e;">' . esc_html( sprintf( __( 'Mirror error: %1$s (%2$s)', 'integrate-github-pages' ), $m_err, wp_date( $format, $m_at ) ) ) . '</p>';
		}
		return $out;
	}


	/**
	 * Save the settings meta box.
	 *
	 * @param int     $post_id Post id.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['igp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['igp_nonce'] ) ), 'igp_save_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in IGP_Sources::sanitize().
		$input    = isset( $_POST['igp'] ) && is_array( $_POST['igp'] ) ? wp_unslash( $_POST['igp'] ) : array();
		$settings = IGP_Sources::sanitize( $input );

		// Only users who may publish unfiltered HTML can turn scripts on or off.
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$settings['scripts'] = (bool) (int) get_post_meta( $post_id, '_igp_scripts', true );
		}

		IGP_Sources::save( $post_id, $settings );

		// Refresh the stored copy with the new settings now; a mirror copies in the background.
		if ( 'publish' === $post->post_status && '' !== $settings['url'] ) {
			IGP_Sync::sync( $post_id, false );
			IGP_Sync::queue( $post_id );
		}
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['igp_shortcode'] = __( 'Shortcode', 'integrate-github-pages' );
				$out['igp_url']       = __( 'URL', 'integrate-github-pages' );
				$out['igp_mode']      = __( 'Mode', 'integrate-github-pages' );
				$out['igp_status']    = __( 'Status', 'integrate-github-pages' );
			}
		}
		return $out;
	}

	/**
	 * List table cells.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post id.
	 */
	public static function column( $column, $post_id ) {
		switch ( $column ) {
			case 'igp_shortcode':
				if ( 'publish' === get_post_status( $post_id ) ) {
					self::copy_field( IGP_Shortcode::for_source( $post_id ), true );
				}
				break;
			case 'igp_url':
				$url = (string) get_post_meta( $post_id, '_igp_url', true );
				if ( $url ) {
					echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a>';
				}
				break;
			case 'igp_mode':
				$mode   = (string) get_post_meta( $post_id, '_igp_mode', true );
				$labels = self::engine_labels();
				echo esc_html( isset( $labels[ $mode ] ) ? $labels[ $mode ] : $labels['auto'] );
				break;
			case 'igp_status':
				echo wp_kses_post( self::status_html( $post_id ) );
				break;
		}
	}

	/**
	 * Preview and Clear cache links in the list.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( IGP_Sources::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		$actions['igp_preview'] = '<a href="' . esc_url( self::preview_url( $post->ID ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'integrate-github-pages' ) . '</a>';
		$actions['igp_clear']   = '<a href="' . esc_url( self::clear_url( $post->ID ) ) . '">' . esc_html__( 'Sync now', 'integrate-github-pages' ) . '</a>';
		return $actions;
	}

	/**
	 * URL that clears a saved page's cache (0 = all).
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	private static function clear_url( $post_id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=igp_clear_cache&id=' . (int) $post_id ), 'igp_clear_cache' );
	}

	/**
	 * URL of the front-end preview of a saved page.
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	private static function preview_url( $post_id ) {
		return wp_nonce_url( add_query_arg( 'igp_preview', (int) $post_id, home_url( '/' ) ), 'igp_preview' );
	}

	/**
	 * Clear cache handler.
	 */
	public static function clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'integrate-github-pages' ), 403 );
		}
		check_admin_referer( 'igp_clear_cache' );
		$id    = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$state = 'all';
		IGP_Cache::clear( $id );
		if ( $id ) {
			$result = IGP_Sync::sync( $id );
			$failed = is_wp_error( $result['snapshot'] ) || is_wp_error( $result['mirror'] );
			$state  = $failed ? 'failed' : 'ok';
		} else {
			// Every saved page becomes due; the background job takes a few per run.
			foreach ( get_posts( array( 'post_type' => IGP_Sources::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids' ) ) as $source_id ) {
				delete_post_meta( $source_id, IGP_Sync::SYNCED );
			}
			spawn_cron();
		}

		$back = wp_get_referer();
		if ( ! $back ) {
			$back = admin_url( 'edit.php?post_type=' . IGP_Sources::POST_TYPE );
		}
		wp_safe_redirect( add_query_arg( 'igp_cleared', $state, $back ) );
		exit;
	}

	/**
	 * "Cache cleared" notice.
	 */
	public static function notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$state = isset( $_GET['igp_cleared'] ) ? sanitize_key( wp_unslash( $_GET['igp_cleared'] ) ) : '';
		if ( 'ok' === $state ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Synced. Visitors now get the fresh copy.', 'integrate-github-pages' ) . '</p></div>';
		} elseif ( 'failed' === $state ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'The sync failed, so visitors keep getting the last good copy. The reason is under "Use it on a page".', 'integrate-github-pages' ) . '</p></div>';
		} elseif ( 'all' === $state ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'All saved pages will be refreshed in the background, a few at a time.', 'integrate-github-pages' ) . '</p></div>';
		}
	}

	/**
	 * Settings submenu.
	 */
	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . IGP_Sources::POST_TYPE,
			__( 'GitHub Pages settings', 'integrate-github-pages' ),
			__( 'Settings', 'integrate-github-pages' ),
			'manage_options',
			'igp-settings',
			array( __CLASS__, 'settings_page' )
		);
	}

	/**
	 * Register the settings option.
	 */
	public static function register_settings() {
		register_setting(
			'igp_settings',
			IGP_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'IGP_Settings', 'sanitize' ),
			)
		);
	}

	/**
	 * Settings page.
	 */
	public static function settings_page() {
		$s = IGP_Settings::get();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery( function ( $ ) { $( ".igp-color" ).wpColorPicker(); } );' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'GitHub Pages settings', 'integrate-github-pages' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'igp_settings' ); ?>
				<p><?php esc_html_e( 'Defaults for new saved pages. Each saved page can change them.', 'integrate-github-pages' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="igp_cache_hours"><?php esc_html_e( 'Refresh every', 'integrate-github-pages' ); ?></label></th>
						<td><input type="number" min="1" max="720" class="small-text" id="igp_cache_hours" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[cache_hours]" value="<?php echo esc_attr( $s['cache_hours'] ); ?>"> <?php esc_html_e( 'hours', 'integrate-github-pages' ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="igp_iframe_height"><?php esc_html_e( 'Iframe height', 'integrate-github-pages' ); ?></label></th>
						<td><input type="number" min="100" max="10000" class="small-text" id="igp_iframe_height" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[iframe_height]" value="<?php echo esc_attr( $s['iframe_height'] ); ?>"> px</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Blend with the theme', 'integrate-github-pages' ); ?></h2>
				<p><?php esc_html_e( 'How much of your theme the embedded pages take on, for every saved page set to "Default". Each saved page can choose a different level.', 'integrate-github-pages' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Default level', 'integrate-github-pages' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( IGP_Settings::blend_levels() as $key => $label ) : ?>
									<label><input type="radio" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[default_blend]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $s['default_blend'] ); ?>> <?php echo esc_html( $label ); ?></label><br>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<?php
					$igp_bridge_labels = array(
						'font'         => array( __( 'Body font', 'integrate-github-pages' ), '"Open Sans", Arial, sans-serif' ),
						'heading_font' => array( __( 'Heading font', 'integrate-github-pages' ), '"Open Sans", Arial, sans-serif' ),
						'text'         => array( __( 'Text colour', 'integrate-github-pages' ), '#666666' ),
						'heading'      => array( __( 'Heading colour', 'integrate-github-pages' ), '#333333' ),
						'link'         => array( __( 'Link colour', 'integrate-github-pages' ), '#2ea3f2' ),
					);
					foreach ( IGP_Settings::bridge_fields() as $key => $var ) :
						$is_font = in_array( $key, array( 'font', 'heading_font' ), true );
						?>
						<tr>
							<th scope="row"><label for="igp_bridge_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $igp_bridge_labels[ $key ][0] ); ?></label></th>
							<td>
								<input type="text" class="<?php echo $is_font ? 'regular-text' : 'igp-color'; ?>" id="igp_bridge_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[bridge_<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[ 'bridge_' . $key ] ); ?>" placeholder="<?php echo esc_attr( $igp_bridge_labels[ $key ][1] ); ?>">
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<p class="description"><?php esc_html_e( 'Leave these empty to use the values your theme shows on the page (read automatically). Fill one in to fix it, for example when the theme\'s own value doesn\'t suit the embedded pages.', 'integrate-github-pages' ); ?></p>

				<h2><?php esc_html_e( 'Light and dark mode', 'integrate-github-pages' ); ?></h2>
				<p><?php esc_html_e( 'For every saved page set to "Default". Only sites that have both a light and a dark look can switch.', 'integrate-github-pages' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Default', 'integrate-github-pages' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( IGP_Settings::color_schemes() as $key => $label ) : ?>
									<label><input type="radio" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[color_scheme]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $s['color_scheme'] ); ?>> <?php echo esc_html( $label ); ?></label><br>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Default section menu style', 'integrate-github-pages' ); ?></h2>
				<p><?php esc_html_e( 'Used by every saved page set to "Default". Each saved page can choose a different style.', 'integrate-github-pages' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Style', 'integrate-github-pages' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( IGP_Settings::menu_styles() as $key => $label ) : ?>
									<label><input type="radio" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[menu_style]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $s['menu_style'] ); ?>> <?php echo esc_html( $label ); ?></label><br>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Alignment', 'integrate-github-pages' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( IGP_Settings::menu_aligns() as $key => $label ) : ?>
									<label style="margin-right:1em;"><input type="radio" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[menu_align]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $s['menu_align'] ); ?>> <?php echo esc_html( $label ); ?></label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="igp_menu_accent"><?php esc_html_e( 'Accent colour', 'integrate-github-pages' ); ?></label></th>
						<td>
							<input type="text" class="igp-color" id="igp_menu_accent" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[menu_accent]" value="<?php echo esc_attr( $s['menu_accent'] ); ?>" placeholder="#2ea3f2">
							<p class="description"><?php esc_html_e( 'For the Pills and Tabs styles. Leave empty to use the theme\'s text colour.', 'integrate-github-pages' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="igp_menu_bg"><?php esc_html_e( 'Background colour', 'integrate-github-pages' ); ?></label></th>
						<td>
							<input type="text" class="igp-color" id="igp_menu_bg" name="<?php echo esc_attr( IGP_Settings::OPTION ); ?>[menu_bg]" value="<?php echo esc_attr( $s['menu_bg'] ); ?>" placeholder="#ffffff">
							<p class="description"><?php esc_html_e( 'Behind a menu that stays visible while scrolling. Default white.', 'integrate-github-pages' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Refresh', 'integrate-github-pages' ); ?></h2>
			<p><a class="button" href="<?php echo esc_url( self::clear_url( 0 ) ); ?>"><?php esc_html_e( 'Refresh all saved pages in the background', 'integrate-github-pages' ); ?></a></p>

			<?php
			if ( function_exists( 'igp_render_license_box' ) ) {
				igp_render_license_box();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Copy buttons.
	 */
	public static function copy_script() {
		$screen = get_current_screen();
		if ( ! $screen || IGP_Sources::POST_TYPE !== $screen->post_type ) {
			return;
		}
		?>
		<script>
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.igp-copy-btn' );
			if ( ! btn ) { return; }
			var input = btn.parentNode.querySelector( 'input' );
			var done = function () {
				var label = btn.textContent;
				btn.textContent = <?php echo wp_json_encode( __( 'Copied', 'integrate-github-pages' ) ); ?>;
				setTimeout( function () { btn.textContent = label; }, 1500 );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( input.value ).then( done );
			} else {
				input.select();
				document.execCommand( 'copy' );
				done();
			}
		} );
		</script>
		<?php
	}

	/**
	 * Markup of the preview's content area (see templates/preview.php).
	 *
	 * @var string
	 */
	public static $preview_html = '';

	/**
	 * Front-end preview: the saved page inside the theme's header and footer.
	 */
	public static function preview() {
		if ( ! isset( $_GET['igp_preview'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'igp_preview' ) ) {
			wp_die( esc_html__( 'The preview link has expired. Open it again from the admin.', 'integrate-github-pages' ), 403 );
		}

		$id      = absint( $_GET['igp_preview'] );
		$compare = ! empty( $_GET['igp_compare'] );
		$blend   = isset( $_GET['igp_blend'] ) ? sanitize_key( wp_unslash( $_GET['igp_blend'] ) ) : '';
		$mode    = isset( $_GET['igp_mode'] ) ? sanitize_key( wp_unslash( $_GET['igp_mode'] ) ) : '';
		$source  = IGP_Sources::get( $id );
		status_header( 200 );
		nocache_headers();
		// Render first, so the embed's styles and scripts are enqueued before the header prints.
		$html = IGP_Embed::render(
			$id,
			array(
				'blend' => $blend,
				'mode'  => $mode,
			)
		);
		ob_start();
		echo '<div id="main-content"><div class="container" style="padding:40px 0;">';
		if ( $compare && $source ) {
			$current_blend = in_array( $blend, IGP_Theme_Bridge::LEVELS, true ) ? $blend : IGP_Embed::blend( $source );
			$current_mode  = in_array( $mode, IGP_Embed::MODES, true ) ? $mode : $source['mode'];
			$base          = add_query_arg( 'igp_compare', '1', self::preview_url( $id ) );
			$links         = array();
			foreach ( IGP_Settings::blend_levels() as $key => $label ) {
				$text    = strtok( $label, ':' );
				$links[] = $key === $current_blend
					? '<strong>' . esc_html( $text ) . '</strong>'
					: '<a href="' . esc_url( add_query_arg( array( 'igp_blend' => $key, 'igp_mode' => $mode ), $base ) ) . '">' . esc_html( $text ) . '</a>';
			}
			$engines = array();
			foreach ( self::engine_labels() as $key => $text ) {
				$engines[] = $key === $current_mode
					? '<strong>' . esc_html( $text ) . '</strong>'
					: '<a href="' . esc_url( add_query_arg( array( 'igp_mode' => $key, 'igp_blend' => $blend ), $base ) ) . '">' . esc_html( $text ) . '</a>';
			}
			echo '<div class="igp-compare-bar" style="margin:0 0 16px;padding:10px 14px;border:1px solid #c3c4c7;background:#f6f7f7;color:#1d2327;font:14px/1.6 -apple-system,BlinkMacSystemFont,sans-serif;">';
			echo '<strong>' . esc_html__( 'Blend:', 'integrate-github-pages' ) . '</strong> ' . implode( ' &middot; ', $links ) . '<br>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			echo '<strong>' . esc_html__( 'Engine:', 'integrate-github-pages' ) . '</strong> ' . implode( ' &middot; ', $engines ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			echo ' <em>' . esc_html__( 'This only changes the preview. Save a choice on the saved page.', 'integrate-github-pages' ) . '</em></div>';
			echo '<div class="igp-compare" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,480px),1fr));gap:24px;align-items:start;">';
			echo '<section><h3 style="margin:0 0 8px;font-size:15px;">' . esc_html__( 'On your WordPress page', 'integrate-github-pages' ) . '</h3>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- embed markup built and escaped in IGP_Embed.
			echo $html;
			echo '</section><section style="position:sticky;top:40px;"><h3 style="margin:0 0 8px;font-size:15px;">' . esc_html__( 'Original site', 'integrate-github-pages' ) . '</h3>';
			echo '<iframe src="' . esc_url( $source['url'] ) . '" title="' . esc_attr__( 'Original', 'integrate-github-pages' ) . '" style="display:block;width:100%;height:80vh;border:1px solid #c3c4c7;" loading="lazy"></iframe></section>';
			echo '</div>';
		} else {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- embed markup built and escaped in IGP_Embed.
			echo $html;
		}
		echo '</div></div>';
		self::$preview_html = (string) ob_get_clean();

		// Printed by a template, so themes that wrap templates (Divi's Theme Builder
		// headers and footers) render the page as usual. Before Divi's (98).
		add_filter(
			'template_include',
			function () {
				return IGP_DIR . 'templates/preview.php';
			},
			20
		);
	}
}
