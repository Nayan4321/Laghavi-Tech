<?php
/**
 * Particles: an animated canvas behind the content of a container or section – floating dots, a linked network,
 * snow, rising bubbles or twinkling stars. Own small engine (no library), one animation loop for the page,
 * paused while the element is off screen, a still picture for visitors who ask for less motion.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Particles.
 */
class LGAEP_Ext_Particles {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		LGAEP_Ext_Pro::section( 'lgaep_section_particles', __( 'Particles', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'controls' ), array( 'container', 'section' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAEP_Ext_Pro::want( 'particles', '"lgaep_particles":"yes"' );
	}

	/**
	 * A slider shown when particles are on.
	 *
	 * @param \Elementor\Controls_Stack $el      Element.
	 * @param string                    $key     Key.
	 * @param string                    $label   Label.
	 * @param float                     $min     Minimum.
	 * @param float                     $max     Maximum.
	 * @param float                     $step    Step.
	 * @param float                     $default Default.
	 */
	private static function slider( $el, $key, $label, $min, $max, $step, $default ) {
		$el->add_control(
			'lgaep_particles_' . $key,
			array(
				'label'              => $label,
				'type'               => Controls_Manager::SLIDER,
				'range'              => array(
					'px' => array(
						'min'  => $min,
						'max'  => $max,
						'step' => $step,
					),
				),
				'default'            => array( 'size' => $default ),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => array( 'lgaep_particles' => 'yes' ),
			)
		);
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$on = array( 'lgaep_particles' => 'yes' );
		$el->add_control(
			'lgaep_particles',
			array(
				'label'              => __( 'Particles background', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'prefix_class'       => 'lgaep-particles-',
				'frontend_available' => true,
				'render_type'        => 'template',
			)
		);
		$el->add_control(
			'lgaep_particles_preset',
			array(
				'label'              => __( 'Style', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'links',
				'options'            => array(
					'dots'    => __( 'Floating dots', 'laghavi-addons-pro-for-elementor' ),
					'links'   => __( 'Linked network', 'laghavi-addons-pro-for-elementor' ),
					'snow'    => __( 'Snow', 'laghavi-addons-pro-for-elementor' ),
					'bubbles' => __( 'Bubbles', 'laghavi-addons-pro-for-elementor' ),
					'stars'   => __( 'Twinkling stars', 'laghavi-addons-pro-for-elementor' ),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_particles_color',
			array(
				'label'              => __( 'Particle colour', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::COLOR,
				'default'            => '#ffffff',
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_particles_line',
			array(
				'label'              => __( 'Line colour', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::COLOR,
				'default'            => '',
				'description'        => __( 'Empty: same as the particles.', 'laghavi-addons-pro-for-elementor' ),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => array(
					'lgaep_particles'        => 'yes',
					'lgaep_particles_preset' => 'links',
				),
			)
		);
		self::slider( $el, 'count', __( 'Number of particles', 'laghavi-addons-pro-for-elementor' ), 5, 400, 1, 80 );
		self::slider( $el, 'size', __( 'Size', 'laghavi-addons-pro-for-elementor' ), 1, 20, 0.5, 3 );
		self::slider( $el, 'speed', __( 'Speed', 'laghavi-addons-pro-for-elementor' ), 0, 5, 0.1, 1 );
		self::slider( $el, 'opacity', __( 'Opacity', 'laghavi-addons-pro-for-elementor' ), 0.1, 1, 0.05, 0.8 );
		$el->add_control(
			'lgaep_particles_mouse',
			array(
				'label'              => __( 'When the mouse moves over it', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'repel',
				'options'            => array(
					'none'    => __( 'Nothing', 'laghavi-addons-pro-for-elementor' ),
					'repel'   => __( 'Push particles away', 'laghavi-addons-pro-for-elementor' ),
					'attract' => __( 'Pull particles closer', 'laghavi-addons-pro-for-elementor' ),
				),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
		$el->add_control(
			'lgaep_particles_mobile',
			array(
				'label'              => __( 'Show on phones', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'default'            => 'yes',
				'description'        => __( 'Phones get half as many particles.', 'laghavi-addons-pro-for-elementor' ),
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $on,
			)
		);
	}

	/**
	 * Load the files where particles are used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( isset( $s['lgaep_particles'] ) && 'yes' === $s['lgaep_particles'] ) {
			LGAEP_Ext_Pro::enqueue( 'particles' );
		}
	}
}
