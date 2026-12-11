<?php
/**
 * Background Shapes: animated decorative blobs, circles, bubbles or a soft moving gradient behind a container's content.
 * Pure CSS: the shapes are empty spans placed and coloured by the stylesheet.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Background Shapes.
 */
class LGAE_Ext_Background_Shapes {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_bgs', __( 'Background Shapes', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ), array( 'container', 'section' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		add_filter( 'elementor/container/print_template', array( __CLASS__, 'editor_template' ) );
		add_filter( 'elementor/section/print_template', array( __CLASS__, 'editor_template' ) );
		LGAE_Ext::want( 'background-shapes', '"lgae_bgs":"' );
	}

	/**
	 * Designs.
	 *
	 * @return array
	 */
	private static function designs() {
		return array(
			''         => __( 'None', 'laghavi-addons-for-elementor' ),
			'blobs'    => __( 'Soft blobs', 'laghavi-addons-for-elementor' ),
			'circles'  => __( 'Circles and rings', 'laghavi-addons-for-elementor' ),
			'bubbles'  => __( 'Rising bubbles', 'laghavi-addons-for-elementor' ),
			'gradient' => __( 'Moving gradient', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$sel = '{{WRAPPER}} > .lgae-bgs';
		$on  = array( 'lgae_bgs!' => '' );
		$el->add_control(
			'lgae_bgs',
			array(
				'label'       => __( 'Shapes', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => self::designs(),
				'render_type' => 'template',
			)
		);
		$el->add_control(
			'lgae_bgs_count',
			array(
				'label'       => __( 'How many', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min' => 2,
						'max' => 12,
					),
				),
				'default'     => array( 'size' => 6 ),
				'render_type' => 'template',
				'condition'   => array( 'lgae_bgs' => array( 'circles', 'bubbles' ) ),
			)
		);
		$colours = array(
			'1' => '#7c3aed',
			'2' => '#ec4899',
			'3' => '#06b6d4',
		);
		foreach ( $colours as $n => $default ) {
			$el->add_control(
				'lgae_bgs_c' . $n,
				array(
					/* translators: %s: number. */
					'label'     => sprintf( __( 'Colour %s', 'laghavi-addons-for-elementor' ), $n ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $default,
					'selectors' => array( $sel => '--lgae-bgs-c' . $n . ': {{VALUE}};' ),
					'condition' => $on,
				)
			);
		}
		$el->add_control(
			'lgae_bgs_opacity',
			array(
				'label'     => __( 'Opacity', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.05,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'default'   => array( 'size' => 0.55 ),
				'selectors' => array( $sel => '--lgae-bgs-o: {{SIZE}};' ),
				'condition' => $on,
			)
		);
		$el->add_responsive_control(
			'lgae_bgs_size',
			array(
				'label'     => __( 'Shape size', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.3,
						'max'  => 2.5,
						'step' => 0.05,
					),
				),
				'default'   => array( 'size' => 1 ),
				'selectors' => array( $sel => '--lgae-bgs-k: {{SIZE}};' ),
				'condition' => array( 'lgae_bgs' => array( 'blobs', 'circles', 'bubbles' ) ),
			)
		);
		$el->add_control(
			'lgae_bgs_blur',
			array(
				'label'     => __( 'Blur', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 120 ) ),
				'default'   => array( 'size' => 40 ),
				'selectors' => array( $sel => '--lgae-bgs-blur: {{SIZE}}px;' ),
				'condition' => array( 'lgae_bgs' => array( 'blobs', 'gradient' ) ),
			)
		);
		$el->add_control(
			'lgae_bgs_animate',
			array(
				'label'        => __( 'Move', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'selectors'    => array( $sel => '--lgae-bgs-play: running;' ),
				'condition'    => $on,
			)
		);
		$el->add_control(
			'lgae_bgs_speed',
			array(
				'label'     => __( 'Speed (seconds per loop)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 4,
						'max' => 60,
					),
				),
				'default'   => array( 'size' => 18 ),
				'selectors' => array( $sel => '--lgae-bgs-dur: {{SIZE}}s;' ),
				'condition' => array(
					'lgae_bgs!'        => '',
					'lgae_bgs_animate' => 'yes',
				),
			)
		);
	}

	/**
	 * Number of spans for a design.
	 *
	 * @param string $design Design.
	 * @param array  $s      Settings.
	 * @return int
	 */
	private static function count( $design, $s ) {
		if ( 'blobs' === $design ) {
			return 3;
		}
		if ( 'gradient' === $design ) {
			return 1;
		}
		$n = isset( $s['lgae_bgs_count']['size'] ) ? (int) $s['lgae_bgs_count']['size'] : 6;
		return max( 2, min( 12, $n ) );
	}

	/**
	 * Print the shapes inside the element.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		if ( ! in_array( $el->get_type(), array( 'container', 'section' ), true ) ) {
			return;
		}
		$s      = $el->get_settings();
		$design = isset( $s['lgae_bgs'] ) ? (string) $s['lgae_bgs'] : '';
		if ( '' === $design || ! isset( self::designs()[ $design ] ) ) {
			return;
		}
		$el->add_render_attribute( '_wrapper', 'class', 'lgae-bgs-host' );
		LGAE_Ext::add_html( $el, '<div class="lgae-bgs lgae-bgs--' . esc_attr( $design ) . '" aria-hidden="true">' . str_repeat( '<span></span>', self::count( $design, $s ) ) . '</div>' );
		LGAE_Ext::enqueue( 'background-shapes' );
	}

	/**
	 * Show the shapes in the editor too.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public static function editor_template( $template ) {
		ob_start();
		?>
		<#
		if ( settings.lgae_bgs ) {
			var lgaeBgsN = 'blobs' === settings.lgae_bgs ? 3 : ( 'gradient' === settings.lgae_bgs ? 1 : Math.max( 2, Math.min( 12, parseInt( ( settings.lgae_bgs_count || {} ).size || 6, 10 ) ) ) );
			print( '<div class="lgae-bgs lgae-bgs--' + _.escape( settings.lgae_bgs ) + '" aria-hidden="true">' + new Array( lgaeBgsN + 1 ).join( '<span></span>' ) + '</div>' );
		}
		#>
		<?php
		return ob_get_clean() . $template;
	}
}
