<?php
/**
 * Sticky Elements: keep any container, section, column or widget in view at the top or bottom of the window,
 * with an offset, per device, optionally only inside its parent, and a class for "scrolled" styling
 * (for example a header that shrinks and gets a background once the page scrolls).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

/**
 * Sticky Elements.
 */
class LGAEP_Ext_Sticky {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		LGAEP_Ext_Pro::section( 'lgaep_section_sticky', __( 'Sticky', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'controls' ) );
		LGAEP_Ext_Pro::drop_teaser( 'section_effects', array( 'sticky_pro' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAEP_Ext_Pro::want( 'sticky', '"lgaep_sticky":"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$on = array( 'lgaep_sticky!' => '' );
		$el->add_control(
			'lgaep_sticky',
			array(
				'label'              => __( 'Sticky', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => array(
					''       => __( 'Off', 'laghavi-addons-pro-for-elementor' ),
					'top'    => __( 'Top', 'laghavi-addons-pro-for-elementor' ),
					'bottom' => __( 'Bottom', 'laghavi-addons-pro-for-elementor' ),
				),
				'prefix_class'       => 'lgaep-sticky-',
				'frontend_available' => true,
				'render_type'        => 'template',
			)
		);
		$el->add_control(
			'lgaep_sticky_on',
			array(
				'label'              => __( 'Sticky on', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SELECT2,
				'multiple'           => true,
				'label_block'        => true,
				'options'            => LGAEP_Ext_Pro::devices(),
				'default'            => array( 'desktop', 'tablet', 'mobile' ),
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_sticky_offset',
			array(
				'label'              => __( 'Distance from the edge (px)', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0,
				'min'                => 0,
				'max'                => 500,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_sticky_effects_offset',
			array(
				'label'              => __( 'Add the "scrolled" style after (px)', 'laghavi-addons-pro-for-elementor' ),
				'description'        => __( 'Once the page has scrolled this far while the element is stuck, it gets the class lgaep-sticky--effects and the styles below.', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0,
				'min'                => 0,
				'max'                => 5000,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_sticky_parent',
			array(
				'label'              => __( 'Stay inside its column or container', 'laghavi-addons-pro-for-elementor' ),
				'description'        => __( 'Stops being sticky at the end of the parent element.', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_sticky_z',
			array(
				'label'              => __( 'Stack order (z-index)', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 99,
				'min'                => 0,
				'max'                => 99999,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_sticky_fx_heading',
			array(
				'label'     => __( 'When scrolled', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgaep_sticky_fx_bg',
			array(
				'label'     => __( 'Background colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}}.lgaep-sticky--effects' => 'background-color: {{VALUE}}; --background-color: {{VALUE}};' ),
				'condition' => $on,
			)
		);
		$el->add_responsive_control(
			'lgaep_sticky_fx_padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}}.lgaep-sticky--effects' => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}}; padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'  => $on,
			)
		);
		$el->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'lgaep_sticky_fx_shadow',
				'selector'  => '{{WRAPPER}}.lgaep-sticky--effects',
				'condition' => $on,
			)
		);
	}

	/**
	 * Load the files where sticky is used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( ! empty( $s['lgaep_sticky'] ) ) {
			LGAEP_Ext_Pro::enqueue( 'sticky' );
		}
	}
}
