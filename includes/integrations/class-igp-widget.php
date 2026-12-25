<?php
/**
 * Classic widget, for sidebars and widget areas (including Divi's).
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget.
 */
class IGP_Widget extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'igp_github_page',
			__( 'GitHub Page', 'integrate-github-pages' ),
			array( 'description' => __( 'A saved website (GitHub Pages or any other site), inline or in an iframe.', 'integrate-github-pages' ) )
		);
	}

	/**
	 * Front end.
	 *
	 * @param array $args     Widget area arguments.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		$id = isset( $instance['source'] ) ? (int) $instance['source'] : 0;
		if ( ! $id ) {
			return;
		}
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- widget area markup from the theme; embed markup escaped in IGP_Embed.
		echo $args['before_widget'];
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base ) ) . $args['after_title'];
		}
		echo IGP_Embed::render(
			$id,
			array(
				'mode' => isset( $instance['mode'] ) ? $instance['mode'] : '',
				'menu' => isset( $instance['menu'] ) ? $instance['menu'] : '',
			)
		);
		echo $args['after_widget'];
		// phpcs:enable
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 * @return string
	 */
	public function form( $instance ) {
		$title  = isset( $instance['title'] ) ? $instance['title'] : '';
		$source = isset( $instance['source'] ) ? (int) $instance['source'] : 0;
		$mode   = isset( $instance['mode'] ) ? $instance['mode'] : '';
		$menu   = isset( $instance['menu'] ) ? $instance['menu'] : '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'integrate-github-pages' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'source' ) ); ?>"><?php esc_html_e( 'Saved page:', 'integrate-github-pages' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'source' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'source' ) ); ?>">
				<option value="0"><?php esc_html_e( '— Choose —', 'integrate-github-pages' ); ?></option>
				<?php foreach ( IGP_Sources::all() as $s ) : ?>
					<option value="<?php echo (int) $s['id']; ?>" <?php selected( $source, $s['id'] ); ?>><?php echo esc_html( $s['title'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>"><?php esc_html_e( 'Display mode:', 'integrate-github-pages' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'mode' ) ); ?>">
				<option value="" <?php selected( $mode, '' ); ?>><?php esc_html_e( 'As saved', 'integrate-github-pages' ); ?></option>
				<option value="auto" <?php selected( $mode, 'auto' ); ?>><?php esc_html_e( 'Auto', 'integrate-github-pages' ); ?></option>
				<option value="shadow" <?php selected( $mode, 'shadow' ); ?>><?php esc_html_e( 'Isolated', 'integrate-github-pages' ); ?></option>
				<option value="inline" <?php selected( $mode, 'inline' ); ?>><?php esc_html_e( 'Blended inline', 'integrate-github-pages' ); ?></option>
				<option value="iframe" <?php selected( $mode, 'iframe' ); ?>><?php esc_html_e( 'Seamless iframe', 'integrate-github-pages' ); ?></option>
				<option value="mirror" <?php selected( $mode, 'mirror' ); ?>><?php esc_html_e( 'Mirrored app', 'integrate-github-pages' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'menu' ) ); ?>"><?php esc_html_e( 'Section menu:', 'integrate-github-pages' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'menu' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'menu' ) ); ?>">
				<option value="" <?php selected( $menu, '' ); ?>><?php esc_html_e( 'As saved', 'integrate-github-pages' ); ?></option>
				<option value="off" <?php selected( $menu, 'off' ); ?>><?php esc_html_e( 'Off', 'integrate-github-pages' ); ?></option>
				<option value="auto" <?php selected( $menu, 'auto' ); ?>><?php esc_html_e( 'Automatic', 'integrate-github-pages' ); ?></option>
				<option value="headings" <?php selected( $menu, 'headings' ); ?>><?php esc_html_e( 'Headings', 'integrate-github-pages' ); ?></option>
			</select>
		</p>
		<?php
		return '';
	}

	/**
	 * Save settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$mode = isset( $new_instance['mode'] ) ? (string) $new_instance['mode'] : '';
		$menu = isset( $new_instance['menu'] ) ? (string) $new_instance['menu'] : '';
		return array(
			'title'  => sanitize_text_field( isset( $new_instance['title'] ) ? $new_instance['title'] : '' ),
			'source' => absint( isset( $new_instance['source'] ) ? $new_instance['source'] : 0 ),
			'mode'   => in_array( $mode, array( '', 'auto', 'shadow', 'inline', 'iframe', 'mirror' ), true ) ? $mode : '',
			'menu'   => in_array( $menu, array( '', 'off', 'auto', 'menu', 'headings' ), true ) ? $menu : '',
		);
	}
}
