<?php
/**
 * Minimal stand-ins for the page builders' base classes (Divi 4 and
 * Elementor are not installed in the test site). They provide only what the
 * plugin's modules call, so the tests check the plugin's side: which settings
 * the modules offer and what they render.
 *
 * @package IntegrateGitHubPages
 */

// phpcs:disable Generic.Files.OneObjectStructurePerFile, PSR1.Classes.ClassDeclaration

namespace {
	if ( ! class_exists( 'ET_Builder_Module' ) ) {
		/**
		 * Divi 4 module base.
		 */
		class ET_Builder_Module {
			public $name;
			public $plural;
			public $slug;
			public $main_css_element;
			public $settings_modal_toggles = array();
			public $advanced_fields        = array();
			public $props                  = array();

			/** @var ET_Builder_Module[] Modules created, as Divi keeps them. */
			public static $made = array();

			public function __construct() {
				$this->init();
				self::$made[] = $this;
			}

			public function init() {}
		}
	}
}

namespace Elementor {
	if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
		/**
		 * Elementor control types.
		 */
		class Controls_Manager {
			const SELECT = 'select';
		}

		/**
		 * Elementor widget base.
		 */
		abstract class Widget_Base {
			public $controls = array();
			public $settings = array();

			public function start_controls_section( $id, $args ) {}
			public function end_controls_section() {}
			public function add_control( $id, $args ) {
				$this->controls[ $id ] = $args;
			}
			public function get_settings_for_display() {
				return $this->settings;
			}
			public function run_register_controls() {
				$this->register_controls();
			}
			public function run_render() {
				ob_start();
				$this->render();
				return ob_get_clean();
			}
		}
	}
}
