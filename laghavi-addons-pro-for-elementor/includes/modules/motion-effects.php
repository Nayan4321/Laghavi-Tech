<?php
/**
 * Motion Effects: scroll effects (move up/down and sideways, fade, blur, turn, grow) inside a chosen part of the
 * screen, and mouse effects (follow the mouse, 3D tilt) for any container, section, column or widget.
 * One requestAnimationFrame loop drives every element on the page; nothing moves for visitors who ask for less motion.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Motion Effects.
 */
class LGAEP_Ext_Motion_Effects {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		LGAEP_Ext_Pro::section( 'lgaep_section_motion', __( 'Motion Effects', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'controls' ) );
		LGAEP_Ext_Pro::drop_teaser( 'section_effects', array( 'scrolling_effects_pro', 'mouse_effects_pro' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAEP_Ext_Pro::want( 'motion-effects', '"lgaep_mfx_' );
	}

	/**
	 * A popover with a direction/mode select and a strength slider.
	 *
	 * @param \Elementor\Controls_Stack $el      Element.
	 * @param string                    $key     Effect key.
	 * @param string                    $label   Label.
	 * @param array                     $options Select options (first is the default).
	 * @param string                    $select  Select label.
	 * @param string                    $slider  Slider label.
	 * @param int|float                 $default Slider default.
	 * @param int|float                 $max     Slider maximum.
	 * @param array                     $cond    Condition.
	 */
	private static function popover( $el, $key, $label, $options, $select, $slider, $default, $max, $cond ) {
		$name = 'lgaep_mfx_' . $key;
		$el->add_control(
			$name,
			array(
				'label'              => $label,
				'type'               => Controls_Manager::POPOVER_TOGGLE,
				'return_value'       => 'yes',
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => $cond,
			)
		);
		$el->start_popover();
		$el->add_control(
			$name . '_dir',
			array(
				'label'              => $select,
				'type'               => Controls_Manager::SELECT,
				'default'            => (string) key( $options ),
				'options'            => $options,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => array_merge( $cond, array( $name => 'yes' ) ),
			)
		);
		$el->add_control(
			$name . '_speed',
			array(
				'label'              => $slider,
				'type'               => Controls_Manager::SLIDER,
				'range'              => array(
					'px' => array(
						'min'  => 0,
						'max'  => $max,
						'step' => 0.1,
					),
				),
				'default'            => array( 'size' => $default ),
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => array_merge( $cond, array( $name => 'yes' ) ),
			)
		);
		$el->end_popover();
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$scroll = array( 'lgaep_mfx_scroll' => 'yes' );
		$mouse  = array( 'lgaep_mfx_mouse' => 'yes' );
		$el->add_control(
			'lgaep_mfx_scroll',
			array(
				'label'              => __( 'Scroll effects', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'prefix_class'       => 'lgaep-mfx-scroll-',
				'frontend_available' => true,
				'render_type'        => 'template',
			)
		);
		$dirs_y  = array(
			'up'   => __( 'Up', 'laghavi-addons-pro-for-elementor' ),
			'down' => __( 'Down', 'laghavi-addons-pro-for-elementor' ),
		);
		$dirs_x  = array(
			'left'  => __( 'To the left', 'laghavi-addons-pro-for-elementor' ),
			'right' => __( 'To the right', 'laghavi-addons-pro-for-elementor' ),
		);
		$fades   = array(
			'in'     => __( 'Fade in', 'laghavi-addons-pro-for-elementor' ),
			'out'    => __( 'Fade out', 'laghavi-addons-pro-for-elementor' ),
			'in-out' => __( 'In, then out', 'laghavi-addons-pro-for-elementor' ),
			'out-in' => __( 'Out, then in', 'laghavi-addons-pro-for-elementor' ),
		);
		$blurs   = array(
			'in'     => __( 'Sharpen', 'laghavi-addons-pro-for-elementor' ),
			'out'    => __( 'Blur', 'laghavi-addons-pro-for-elementor' ),
			'in-out' => __( 'Sharp in the middle', 'laghavi-addons-pro-for-elementor' ),
			'out-in' => __( 'Blurred in the middle', 'laghavi-addons-pro-for-elementor' ),
		);
		$scales  = array(
			'grow'        => __( 'Grow', 'laghavi-addons-pro-for-elementor' ),
			'shrink'      => __( 'Shrink', 'laghavi-addons-pro-for-elementor' ),
			'grow-shrink' => __( 'Biggest in the middle', 'laghavi-addons-pro-for-elementor' ),
			'shrink-grow' => __( 'Smallest in the middle', 'laghavi-addons-pro-for-elementor' ),
		);
		$speed   = __( 'Speed', 'laghavi-addons-pro-for-elementor' );
		$level   = __( 'Strength', 'laghavi-addons-pro-for-elementor' );
		$dir     = __( 'Direction', 'laghavi-addons-pro-for-elementor' );
		$mode    = __( 'Effect', 'laghavi-addons-pro-for-elementor' );
		self::popover( $el, 'y', __( 'Move up or down', 'laghavi-addons-pro-for-elementor' ), $dirs_y, $dir, $speed, 4, 10, $scroll );
		self::popover( $el, 'x', __( 'Move sideways', 'laghavi-addons-pro-for-elementor' ), $dirs_x, $dir, $speed, 4, 10, $scroll );
		self::popover( $el, 'fade', __( 'Transparency', 'laghavi-addons-pro-for-elementor' ), $fades, $mode, $level, 10, 10, $scroll );
		self::popover( $el, 'blur', __( 'Blur', 'laghavi-addons-pro-for-elementor' ), $blurs, $mode, $level, 7, 15, $scroll );
		self::popover( $el, 'rotate', __( 'Rotate', 'laghavi-addons-pro-for-elementor' ), $dirs_x, $dir, $speed, 1, 10, $scroll );
		self::popover( $el, 'scale', __( 'Scale', 'laghavi-addons-pro-for-elementor' ), $scales, $mode, $speed, 4, 10, $scroll );
		$el->add_control(
			'lgaep_mfx_range',
			array(
				'label'              => __( 'Active while the element is between (% of the screen)', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SLIDER,
				'handles'            => 'range',
				'size_units'         => array( '%' ),
				'default'            => array(
					'sizes' => array(
						'start' => 0,
						'end'   => 100,
					),
					'unit'  => '%',
				),
				'labels'             => array(
					__( 'Bottom', 'laghavi-addons-pro-for-elementor' ),
					__( 'Top', 'laghavi-addons-pro-for-elementor' ),
				),
				'scales'             => 1,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => $scroll,
			)
		);
		$el->add_control(
			'lgaep_mfx_mouse',
			array(
				'label'              => __( 'Mouse effects', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'prefix_class'       => 'lgaep-mfx-mouse-',
				'frontend_available' => true,
				'render_type'        => 'template',
				'separator'          => 'before',
			)
		);
		$follow = array(
			'opposite' => __( 'Opposite to the mouse', 'laghavi-addons-pro-for-elementor' ),
			'direct'   => __( 'With the mouse', 'laghavi-addons-pro-for-elementor' ),
		);
		self::popover( $el, 'track', __( 'Follow the mouse', 'laghavi-addons-pro-for-elementor' ), $follow, $dir, $speed, 1, 10, $mouse );
		self::popover( $el, 'tilt', __( '3D tilt', 'laghavi-addons-pro-for-elementor' ), $follow, $dir, $speed, 4, 10, $mouse );
		$el->add_control(
			'lgaep_mfx_devices',
			array(
				'label'              => __( 'Run on', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SELECT2,
				'multiple'           => true,
				'label_block'        => true,
				'options'            => LGAEP_Ext_Pro::devices(),
				'default'            => array( 'desktop', 'tablet', 'mobile' ),
				'frontend_available' => true,
				'render_type'        => 'none',
				'separator'          => 'before',
				'conditions'         => array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'name'     => 'lgaep_mfx_scroll',
							'operator' => '===',
							'value'    => 'yes',
						),
						array(
							'name'     => 'lgaep_mfx_mouse',
							'operator' => '===',
							'value'    => 'yes',
						),
					),
				),
			)
		);
		$el->add_control(
			'lgaep_mfx_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Effects run on the live page. Visitors who ask their device for less motion see the element without effects.', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
				'conditions'      => array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'name'     => 'lgaep_mfx_scroll',
							'operator' => '===',
							'value'    => 'yes',
						),
						array(
							'name'     => 'lgaep_mfx_mouse',
							'operator' => '===',
							'value'    => 'yes',
						),
					),
				),
			)
		);
	}

	/**
	 * Load the files where an effect is used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( ( isset( $s['lgaep_mfx_scroll'] ) && 'yes' === $s['lgaep_mfx_scroll'] ) || ( isset( $s['lgaep_mfx_mouse'] ) && 'yes' === $s['lgaep_mfx_mouse'] ) ) {
			LGAEP_Ext_Pro::enqueue( 'motion-effects' );
		}
	}
}
