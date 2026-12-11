<?php
/**
 * Floating Effects: a looping move, turn, grow and fade animation for any element, always or on hover.
 * Pure CSS: the settings become CSS variables read by one keyframes rule. It uses the separate
 * translate / rotate / scale properties, so Elementor's own transform options still work.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Floating Effects.
 */
class LGAE_Ext_Floating_Effects {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_fe', __( 'Floating Effects', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAE_Ext::want( 'floating-effects', '"lgae_fe_enable":"yes"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$on = array( 'lgae_fe_enable' => 'yes' );
		$el->add_control(
			'lgae_fe_enable',
			array(
				'label'        => __( 'Floating effect', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'lgae-fe-',
				'render_type'  => 'template',
			)
		);
		$el->add_control(
			'lgae_fe_trigger',
			array(
				'label'        => __( 'Play', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'always',
				'options'      => array(
					'always' => __( 'All the time', 'laghavi-addons-for-elementor' ),
					'hover'  => __( 'Only when the mouse is over it', 'laghavi-addons-for-elementor' ),
				),
				'prefix_class' => 'lgae-fe-play-',
				'condition'    => $on,
			)
		);
		$sliders = array(
			'x'       => array( __( 'Move sideways', 'laghavi-addons-for-elementor' ), 'px', -200, 200, 0, '--lgae-fe-x: {{SIZE}}px;' ),
			'y'       => array( __( 'Move up or down', 'laghavi-addons-for-elementor' ), 'px', -200, 200, -14, '--lgae-fe-y: {{SIZE}}px;' ),
			'rotate'  => array( __( 'Turn', 'laghavi-addons-for-elementor' ), 'deg', -180, 180, 0, '--lgae-fe-r: {{SIZE}}deg;' ),
			'scale'   => array( __( 'Grow or shrink to', 'laghavi-addons-for-elementor' ), '', 0.5, 1.5, 1, '--lgae-fe-s: {{SIZE}};' ),
			'opacity' => array( __( 'Fade to', 'laghavi-addons-for-elementor' ), '', 0, 1, 1, '--lgae-fe-o: {{SIZE}};' ),
		);
		foreach ( $sliders as $k => $c ) {
			$el->add_control(
				'lgae_fe_' . $k,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::SLIDER,
					'range'     => array(
						'px' => array(
							'min'  => $c[2],
							'max'  => $c[3],
							'step' => ( $c[3] - $c[2] ) <= 2 ? 0.01 : 1,
						),
					),
					'default'   => array( 'size' => $c[4] ),
					'selectors' => array( '{{WRAPPER}}' => $c[5] ),
					'condition' => $on,
				)
			);
		}
		$el->add_control(
			'lgae_fe_duration',
			array(
				'label'     => __( 'One loop takes (seconds)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.3,
						'max'  => 20,
						'step' => 0.1,
					),
				),
				'default'   => array( 'size' => 3 ),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-fe-dur: {{SIZE}}s;' ),
				'separator' => 'before',
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_fe_delay',
			array(
				'label'     => __( 'Start after (seconds)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0,
						'max'  => 10,
						'step' => 0.1,
					),
				),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-fe-delay: {{SIZE}}s;' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_fe_ease',
			array(
				'label'     => __( 'Easing', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'ease-in-out',
				'options'   => array(
					'ease-in-out'                         => __( 'Smooth', 'laghavi-addons-for-elementor' ),
					'linear'                              => __( 'Even', 'laghavi-addons-for-elementor' ),
					'ease-in'                             => __( 'Slow start', 'laghavi-addons-for-elementor' ),
					'ease-out'                            => __( 'Slow end', 'laghavi-addons-for-elementor' ),
					'cubic-bezier(0.34, 1.56, 0.64, 1)'  => __( 'Springy', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-fe-ease: {{VALUE}};' ),
				'condition' => $on,
			)
		);
		$el->add_control(
			'lgae_fe_direction',
			array(
				'label'     => __( 'Loop', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'alternate',
				'options'   => array(
					'alternate' => __( 'There and back', 'laghavi-addons-for-elementor' ),
					'normal'    => __( 'Restart each time', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-fe-dir: {{VALUE}};' ),
				'condition' => $on,
			)
		);
	}

	/**
	 * Load the CSS where the effect is used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( ! empty( $s['lgae_fe_enable'] ) && 'yes' === $s['lgae_fe_enable'] ) {
			LGAE_Ext::enqueue( 'floating-effects' );
		}
	}
}
