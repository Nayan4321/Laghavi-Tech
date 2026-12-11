<?php
/**
 * Liquid Glass: a frosted glass look for containers, sections, columns and widgets
 * (blur of what is behind, a light tint, a bright edge and a soft sheen). Pure CSS.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Liquid Glass.
 */
class LGAE_Ext_Liquid_Glass {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_glass', __( 'Liquid Glass', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAE_Ext::want( 'liquid-glass', '"lgae_glass":"yes"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$on = array( 'lgae_glass' => 'yes' );
		$el->add_control(
			'lgae_glass',
			array(
				'label'        => __( 'Glass effect', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'lgae-glass-',
				'description'  => __( 'Looks best over a photo or colourful background.', 'laghavi-addons-for-elementor' ),
			)
		);
		$el->add_control(
			'lgae_glass_blur',
			array(
				'label'     => __( 'Blur', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 60 ) ),
				'default'   => array( 'size' => 16 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-glass-blur: {{SIZE}}px;' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_glass_saturate',
			array(
				'label'     => __( 'Colour boost', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 50,
						'max' => 250,
					),
				),
				'default'   => array( 'size' => 160 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-glass-sat: {{SIZE}}%;' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_glass_tint',
			array(
				'label'     => __( 'Tint', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255,255,255,0.16)',
				'selectors' => array( '{{WRAPPER}}' => '--lgae-glass-tint: {{VALUE}};' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_glass_edge',
			array(
				'label'     => __( 'Edge light', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255,255,255,0.5)',
				'selectors' => array( '{{WRAPPER}}' => '--lgae-glass-edge: {{VALUE}};' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_glass_edge_width',
			array(
				'label'     => __( 'Edge width', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 6 ) ),
				'default'   => array( 'size' => 1 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-glass-edge-w: {{SIZE}}px;' ),
				'condition' => $on,
			)
		);
		$el->add_responsive_control(
			'lgae_glass_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}}' => '--lgae-glass-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => $on,
			)
		);
		$el->add_control(
			'lgae_glass_sheen',
			array(
				'label'        => __( 'Shine across the top', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'lgae-glass-sheen-',
				'condition'    => $on,
			)
		);
		$el->add_control(
			'lgae_glass_shadow',
			array(
				'label'     => __( 'Shadow', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'max'  => 0.6,
						'step' => 0.02,
					),
				),
				'default'   => array( 'size' => 0.18 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-glass-shadow: {{SIZE}};' ),
				'condition' => $on,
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
		if ( ! empty( $s['lgae_glass'] ) && 'yes' === $s['lgae_glass'] ) {
			LGAE_Ext::enqueue( 'liquid-glass' );
		}
	}
}
