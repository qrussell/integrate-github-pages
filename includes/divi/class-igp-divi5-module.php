<?php
/**
 * Divi 5 module registration and render callback. Only loaded by Divi 5.
 *
 * @package IntegrateGitHubPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

/**
 * Divi 5 "GitHub Page" module.
 */
class IGP_Divi5_Module implements DependencyInterface {

	/**
	 * Register the module.
	 */
	public function load() {
		$folder = __DIR__ . '/modules-json/github-page/';
		$cb     = array( __CLASS__, 'render_callback' );
		$fn     = function () use ( $folder, $cb ) {
			ModuleRegistration::register_module( $folder, array( 'render_callback' => $cb ) );
		};
		if ( did_action( 'init' ) ) {
			$fn();
		} else {
			add_action( 'init', $fn );
		}
	}

	/**
	 * Front-end output.
	 *
	 * @param array     $attrs    Module attributes saved by the builder.
	 * @param string    $content  Inner content (unused).
	 * @param \WP_Block $block    Parsed block.
	 * @param object    $elements Divi ModuleElements.
	 * @return string
	 */
	public static function render_callback( $attrs, $content, $block, $elements ) {
		$value = function ( $name ) use ( $attrs ) {
			return isset( $attrs[ $name ]['innerContent']['desktop']['value'] ) ? (string) $attrs[ $name ]['innerContent']['desktop']['value'] : '';
		};

		$id   = (int) $value( 'source' );
		$html = $id
			? IGP_Embed::render(
				$id,
				array(
					'mode' => $value( 'mode' ),
					'menu' => $value( 'menu' ),
				)
			)
			: IGP_Embed::notice( __( 'Choose a saved GitHub page in the module settings.', 'integrate-github-pages' ) );

		$parent = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );

		return Module::render(
			array(
				'orderIndex'     => $block->parsed_block['orderIndex'],
				'storeInstance'  => $block->parsed_block['storeInstance'],
				'id'             => $block->parsed_block['id'],
				'name'           => $block->block_type->name,
				'moduleCategory' => $block->block_type->category,
				'attrs'          => $attrs,
				'elements'       => $elements,
				'stylesComponent' => array( __CLASS__, 'module_styles' ),
				'parentAttrs'    => isset( $parent->attrs ) ? $parent->attrs : array(),
				'parentId'       => isset( $parent->id ) ? $parent->id : '',
				'parentName'     => isset( $parent->blockName ) ? $parent->blockName : '', // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Divi's property.
				'children'       => array(
					$elements->style_components( array( 'attrName' => 'module' ) ),
					$html,
				),
			)
		);
	}

	/**
	 * Divi design settings (spacing, background, border and so on) of the module.
	 *
	 * @param array $args Arguments from Module::render().
	 */
	public static function module_styles( $args ) {
		$settings = isset( $args['settings'] ) ? $args['settings'] : array();
		$defaults = isset( $args['defaultPrintedStyleAttrs']['module']['decoration'] ) ? $args['defaultPrintedStyleAttrs']['module']['decoration'] : array();

		Style::add(
			array(
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => array(
					$args['elements']->style(
						array(
							'attrName'   => 'module',
							'styleProps' => array(
								'defaultPrintedStyleAttrs' => $defaults,
								'disabledOn'               => array(
									'disabledModuleVisibility' => isset( $settings['disabledModuleVisibility'] ) ? $settings['disabledModuleVisibility'] : null,
								),
							),
						)
					),
				),
			)
		);
	}
}
