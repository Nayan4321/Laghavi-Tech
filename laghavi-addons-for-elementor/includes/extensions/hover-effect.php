<?php
/**
 * Hover Effects: lift, grow, shrink, tilt, glow or a colour overlay when the mouse is over a widget or container
 * (and when it has keyboard focus inside). Pure CSS, using translate / scale / rotate so Elementor's transforms still work.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Hover Effects.
 */
class LGAE_Ext_Hover_Effect {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_hfx', __( 'Hover Effect', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ), array( 'widget', 'container', 'column' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAE_Ext::want( 'hover-effect', '"lgae_hfx":"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$el->add_control(
			'lgae_hfx',
			array(
				'label'        => __( 'Effect', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => array(
					''        => __( 'None', 'laghavi-addons-for-elementor' ),
					'lift'    => __( 'Lift up', 'laghavi-addons-for-elementor' ),
					'grow'    => __( 'Grow', 'laghavi-addons-for-elementor' ),
					'shrink'  => __( 'Shrink', 'laghavi-addons-for-elementor' ),
					'tilt'    => __( 'Tilt', 'laghavi-addons-for-elementor' ),
					'glow'    => __( 'Glow', 'laghavi-addons-for-elementor' ),
					'overlay' => __( 'Colour overlay', 'laghavi-addons-for-elementor' ),
				),
				'prefix_class' => 'lgae-hfx lgae-hfx-',
			)
		);
		$el->add_control(
			'lgae_hfx_lift',
			array(
				'label'     => __( 'Lift by', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 40 ) ),
				'default'   => array( 'size' => 8 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-lift: -{{SIZE}}px;' ),
				'condition' => array( 'lgae_hfx' => 'lift' ),
			)
		);
		$el->add_control(
			'lgae_hfx_scale',
			array(
				'label'     => __( 'Size on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.7,
						'max'  => 1.3,
						'step' => 0.01,
					),
				),
				'default'   => array( 'size' => 1.05 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-scale: {{SIZE}};' ),
				'condition' => array( 'lgae_hfx' => array( 'grow', 'shrink' ) ),
			)
		);
		$el->add_control(
			'lgae_hfx_tilt',
			array(
				'label'     => __( 'Tilt angle', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => -15,
						'max' => 15,
					),
				),
				'default'   => array( 'size' => -3 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-tilt: {{SIZE}}deg;' ),
				'condition' => array( 'lgae_hfx' => 'tilt' ),
			)
		);
		$el->add_control(
			'lgae_hfx_glow',
			array(
				'label'     => __( 'Glow colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(124,58,237,0.55)',
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-glow: {{VALUE}};' ),
				'condition' => array( 'lgae_hfx' => array( 'glow', 'lift' ) ),
			)
		);
		$el->add_control(
			'lgae_hfx_glow_size',
			array(
				'label'     => __( 'Glow size', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 80 ) ),
				'default'   => array( 'size' => 28 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-glow-size: {{SIZE}}px;' ),
				'condition' => array( 'lgae_hfx' => array( 'glow', 'lift' ) ),
			)
		);
		$el->add_control(
			'lgae_hfx_overlay',
			array(
				'label'     => __( 'Overlay colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,24,39,0.35)',
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-overlay: {{VALUE}};' ),
				'condition' => array( 'lgae_hfx' => 'overlay' ),
			)
		);
		$el->add_control(
			'lgae_hfx_radius',
			array(
				'label'     => __( 'Overlay and glow corner roundness', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 60 ) ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-radius: {{SIZE}}px;' ),
				'condition' => array( 'lgae_hfx' => array( 'overlay', 'glow', 'lift' ) ),
			)
		);
		$el->add_control(
			'lgae_hfx_duration',
			array(
				'label'     => __( 'Speed (seconds)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 2,
						'step' => 0.05,
					),
				),
				'default'   => array( 'size' => 0.3 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-hfx-dur: {{SIZE}}s;' ),
				'condition' => array( 'lgae_hfx!' => '' ),
			)
		);
	}

	/**
	 * Load the CSS where it is used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( ! empty( $s['lgae_hfx'] ) ) {
			LGAE_Ext::enqueue( 'hover-effect' );
		}
	}
}
