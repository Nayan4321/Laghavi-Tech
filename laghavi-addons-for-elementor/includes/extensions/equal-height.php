<?php
/**
 * Equal Height: give chosen widgets (or the child boxes) inside a container the same height.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Equal Height.
 */
class LGAE_Ext_Equal_Height {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_eh', __( 'Equal Height', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ), array( 'container', 'section' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAE_Ext::want( 'equal-height', '"lgae_eh_enable":"yes"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$on = array( 'lgae_eh_enable' => 'yes' );
		$el->add_control(
			'lgae_eh_enable',
			array(
				'label'              => __( 'Equal height', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'prefix_class'       => 'lgae-eh-',
				'frontend_available' => true,
				'render_type'        => 'template',
			)
		);
		$el->add_control(
			'lgae_eh_target',
			array(
				'label'              => __( 'Make these the same height', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'widget',
				'options'            => array(
					'widget'   => __( 'Widgets of one type', 'laghavi-addons-for-elementor' ),
					'children' => __( 'Inner containers or columns', 'laghavi-addons-for-elementor' ),
					'selector' => __( 'My own CSS selector', 'laghavi-addons-for-elementor' ),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgae_eh_widget',
			array(
				'label'              => __( 'Widget', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'text-editor',
				'options'            => array(
					'heading'     => __( 'Heading', 'laghavi-addons-for-elementor' ),
					'text-editor' => __( 'Text Editor', 'laghavi-addons-for-elementor' ),
					'icon-box'    => __( 'Icon Box', 'laghavi-addons-for-elementor' ),
					'image-box'   => __( 'Image Box', 'laghavi-addons-for-elementor' ),
					'image'       => __( 'Image', 'laghavi-addons-for-elementor' ),
					'icon-list'   => __( 'Icon List', 'laghavi-addons-for-elementor' ),
					'testimonial' => __( 'Testimonial', 'laghavi-addons-for-elementor' ),
					'lgae'        => __( 'Any Laghavi widget', 'laghavi-addons-for-elementor' ),
					'any'         => __( 'Any widget', 'laghavi-addons-for-elementor' ),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => array(
					'lgae_eh_enable' => 'yes',
					'lgae_eh_target' => 'widget',
				),
			)
		);
		$el->add_control(
			'lgae_eh_selector',
			array(
				'label'              => __( 'CSS selector', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::TEXT,
				'placeholder'        => '.my-card-text',
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => array(
					'lgae_eh_enable' => 'yes',
					'lgae_eh_target' => 'selector',
				),
			)
		);
		$el->add_control(
			'lgae_eh_rows',
			array(
				'label'              => __( 'Match each row on its own', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'default'            => 'yes',
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgae_eh_off',
			array(
				'label'              => __( 'Turn off on', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'mobile',
				'options'            => array(
					''       => __( 'Nothing (always on)', 'laghavi-addons-for-elementor' ),
					'mobile' => __( 'Mobile', 'laghavi-addons-for-elementor' ),
					'tablet' => __( 'Tablet and mobile', 'laghavi-addons-for-elementor' ),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
	}

	/**
	 * Load the script where it is used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( ! empty( $s['lgae_eh_enable'] ) && 'yes' === $s['lgae_eh_enable'] ) {
			LGAE_Ext::enqueue( 'equal-height' );
		}
	}
}
