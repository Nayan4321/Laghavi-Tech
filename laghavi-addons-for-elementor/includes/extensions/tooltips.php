<?php
/**
 * Tooltips: a small tip bubble for any widget, shown on hover and keyboard focus, or on click.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Tooltips.
 */
class LGAE_Ext_Tooltips {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_tip', __( 'Tooltip', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ), array( 'widget' ) );
		add_action( 'elementor/frontend/widget/before_render', array( __CLASS__, 'before_render' ) );
		LGAE_Ext::want( 'tooltips', '"lgae_tip":"yes"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$on = array( 'lgae_tip' => 'yes' );
		$el->add_control(
			'lgae_tip',
			array(
				'label'              => __( 'Tooltip', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'prefix_class'       => 'lgae-tip-',
				'frontend_available' => true,
				'render_type'        => 'template',
			)
		);
		$el->add_control(
			'lgae_tip_text',
			array(
				'label'              => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::TEXTAREA,
				'rows'               => 3,
				'default'            => __( 'A helpful tip', 'laghavi-addons-for-elementor' ),
				'dynamic'            => array( 'active' => true ),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgae_tip_position',
			array(
				'label'              => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'top',
				'options'            => array(
					'top'    => __( 'Above', 'laghavi-addons-for-elementor' ),
					'bottom' => __( 'Below', 'laghavi-addons-for-elementor' ),
					'left'   => __( 'Left', 'laghavi-addons-for-elementor' ),
					'right'  => __( 'Right', 'laghavi-addons-for-elementor' ),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgae_tip_trigger',
			array(
				'label'              => __( 'Show on', 'laghavi-addons-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'hover',
				'options'            => array(
					'hover' => __( 'Hover and keyboard focus', 'laghavi-addons-for-elementor' ),
					'click' => __( 'Click or tap', 'laghavi-addons-for-elementor' ),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgae_tip_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}}' => '--lgae-tip-bg: {{VALUE}};' ),
				'separator' => 'before',
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_tip_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}}' => '--lgae-tip-color: {{VALUE}};' ),
				'condition' => $on,
			)
		);
		$el->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'lgae_tip_type',
				'selector'  => '{{WRAPPER}} > .lgae-tip',
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_tip_width',
			array(
				'label'     => __( 'Widest', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 80,
						'max' => 500,
					),
				),
				'default'   => array( 'size' => 240 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-tip-w: {{SIZE}}px;' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_tip_radius',
			array(
				'label'     => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 30 ) ),
				'default'   => array( 'size' => 8 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-tip-radius: {{SIZE}}px;' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_tip_gap',
			array(
				'label'     => __( 'Distance', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 40 ) ),
				'default'   => array( 'size' => 10 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-tip-gap: {{SIZE}}px;' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_tip_arrow',
			array(
				'label'        => __( 'Arrow', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'lgae-tip-arrow-',
				'condition'    => $on,
			)
		);
	}

	/**
	 * Load the files where a tooltip is used.
	 *
	 * @param \Elementor\Widget_Base $el Widget.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( ! empty( $s['lgae_tip'] ) && 'yes' === $s['lgae_tip'] ) {
			LGAE_Ext::enqueue( 'tooltips' );
		}
	}
}
