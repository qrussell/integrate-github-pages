<?php
/**
 * Elementor widget. Loaded only when Elementor is active.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor "GitHub Page" widget.
 */
class IGP_Elementor_Widget extends \Elementor\Widget_Base {

	/** @return string */
	public function get_name() {
		return 'igp_github_page';
	}

	/** @return string */
	public function get_title() {
		return __( 'GitHub Page', 'integrate-github-pages' );
	}

	/** @return string */
	public function get_icon() {
		return 'eicon-code';
	}

	/** @return string[] */
	public function get_categories() {
		return array( 'general' );
	}

	/** @return string[] */
	public function get_keywords() {
		return array( 'github', 'pages', 'embed', 'iframe' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$sources = array( '0' => __( '— Choose —', 'integrate-github-pages' ) );
		foreach ( IGP_Sources::all() as $s ) {
			$sources[ (string) $s['id'] ] = $s['title'];
		}

		$this->start_controls_section( 'igp_content', array( 'label' => __( 'GitHub Page', 'integrate-github-pages' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Saved page', 'integrate-github-pages' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $sources,
				'default' => '0',
			)
		);
		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Display mode', 'integrate-github-pages' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''       => __( 'As saved', 'integrate-github-pages' ),
					'auto'   => __( 'Auto', 'integrate-github-pages' ),
					'shadow' => __( 'Isolated', 'integrate-github-pages' ),
					'inline' => __( 'Blended inline', 'integrate-github-pages' ),
					'iframe' => __( 'Seamless iframe', 'integrate-github-pages' ),
					'mirror' => __( 'Mirrored app', 'integrate-github-pages' ),
				),
				'default' => '',
			)
		);
		$this->add_control(
			'menu',
			array(
				'label'   => __( 'Section menu', 'integrate-github-pages' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''         => __( 'As saved', 'integrate-github-pages' ),
					'off'      => __( 'Off', 'integrate-github-pages' ),
					'auto'     => __( 'Automatic', 'integrate-github-pages' ),
					'menu'     => __( 'Site menu links', 'integrate-github-pages' ),
					'headings' => __( 'Headings', 'integrate-github-pages' ),
				),
				'default' => '',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview (rendered on the server).
	 */
	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = isset( $s['source'] ) ? (int) $s['source'] : 0;
		if ( ! $id ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in IGP_Embed::notice().
			echo IGP_Embed::notice( __( 'Choose a saved GitHub page in the widget settings.', 'integrate-github-pages' ) );
			return;
		}
		$html = IGP_Embed::render(
			$id,
			array(
				'mode' => isset( $s['mode'] ) ? $s['mode'] : '',
				'menu' => isset( $s['menu'] ) ? $s['menu'] : '',
			)
		);
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- embed markup escaped in IGP_Embed.
		echo $html;
	}
}
