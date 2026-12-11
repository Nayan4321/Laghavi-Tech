<?php
/**
 * Parallax Layers: several background images on a container or section that move at their own speed as the page
 * scrolls and, optionally, with the mouse. One animation loop for the page; still layers for visitors who ask for less motion.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Parallax Layers.
 */
class LGAEP_Ext_Parallax {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		LGAEP_Ext_Pro::section( 'lgaep_section_parallax', __( 'Parallax Layers', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'controls' ), array( 'container', 'section' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAEP_Ext_Pro::want( 'parallax', '"lgaep_parallax":"yes"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$el->add_control(
			'lgaep_parallax',
			array(
				'label'              => __( 'Parallax layers', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'prefix_class'       => 'lgaep-parallax-',
				'frontend_available' => true,
				'render_type'        => 'template',
			)
		);
		$r = new Repeater();
		$r->add_control(
			'image',
			array(
				'label' => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
		$r->add_control(
			'speed',
			array(
				'label'       => __( 'Scroll speed', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Positive: moves slower than the page (further away). Negative: moves faster (closer).', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min' => -100,
						'max' => 100,
					),
				),
				'default'     => array( 'size' => 30 ),
			)
		);
		$r->add_control(
			'mouse',
			array(
				'label'   => __( 'Mouse movement', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SLIDER,
				'range'   => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default' => array( 'size' => 0 ),
			)
		);
		$r->add_control(
			'size',
			array(
				'label'   => __( 'Image size', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => array(
					'cover'   => __( 'Fill the area', 'laghavi-addons-pro-for-elementor' ),
					'contain' => __( 'Fit inside', 'laghavi-addons-pro-for-elementor' ),
					'auto'    => __( 'Original size', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'position',
			array(
				'label'   => __( 'Position', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'center center',
				'options' => array(
					'center center' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
					'center top'    => __( 'Top', 'laghavi-addons-pro-for-elementor' ),
					'center bottom' => __( 'Bottom', 'laghavi-addons-pro-for-elementor' ),
					'left center'   => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
					'right center'  => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
					'left top'      => __( 'Top left', 'laghavi-addons-pro-for-elementor' ),
					'right top'     => __( 'Top right', 'laghavi-addons-pro-for-elementor' ),
					'left bottom'   => __( 'Bottom left', 'laghavi-addons-pro-for-elementor' ),
					'right bottom'  => __( 'Bottom right', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'opacity',
			array(
				'label'   => __( 'Opacity', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SLIDER,
				'range'   => array(
					'px' => array(
						'min'  => 0,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'default' => array( 'size' => 1 ),
			)
		);
		$el->add_control(
			'lgaep_parallax_layers',
			array(
				'label'              => __( 'Layers (first is at the back)', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::REPEATER,
				'fields'             => $r->get_controls(),
				'title_field'        => '{{{ speed.size }}} – {{{ size }}}',
				'default'            => array(
					array(
						'speed' => array( 'size' => 60 ),
						'image' => array( 'url' => LGAEP_URL . 'assets/img/extensions-pro-sky.svg' ),
					),
					array(
						'speed'    => array( 'size' => 35 ),
						'image'    => array( 'url' => LGAEP_URL . 'assets/img/extensions-pro-hills-back.svg' ),
						'position' => 'center bottom',
					),
					array(
						'speed'    => array( 'size' => 10 ),
						'image'    => array( 'url' => LGAEP_URL . 'assets/img/extensions-pro-hills-front.svg' ),
						'position' => 'center bottom',
					),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => array( 'lgaep_parallax' => 'yes' ),
			)
		);
		$el->add_control(
			'lgaep_parallax_devices',
			array(
				'label'              => __( 'Move on', 'laghavi-addons-pro-for-elementor' ),
				'description'        => __( 'On other devices the layers stay still.', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SELECT2,
				'multiple'           => true,
				'label_block'        => true,
				'options'            => LGAEP_Ext_Pro::devices(),
				'default'            => array( 'desktop', 'tablet', 'mobile' ),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => array( 'lgaep_parallax' => 'yes' ),
			)
		);
	}

	/**
	 * Load the files where parallax is used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( isset( $s['lgaep_parallax'] ) && 'yes' === $s['lgaep_parallax'] ) {
			LGAEP_Ext_Pro::enqueue( 'parallax' );
		}
	}
}
