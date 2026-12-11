<?php
/**
 * More Shape Dividers: extra top and bottom dividers for containers and sections, printed as inline SVG.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Shape Divider.
 */
class LGAE_Ext_Shape_Divider {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_sd', __( 'More Shape Dividers', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ), array( 'container', 'section' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		add_filter( 'elementor/container/print_template', array( __CLASS__, 'editor_template' ) );
		add_filter( 'elementor/section/print_template', array( __CLASS__, 'editor_template' ) );
		LGAE_Ext::want( 'shape-divider', '"lgae_sd_top":"' );
		LGAE_Ext::want( 'shape-divider', '"lgae_sd_bottom":"' );
	}

	/**
	 * Shape names.
	 *
	 * @return array
	 */
	public static function names() {
		return array(
			''              => __( 'None', 'laghavi-addons-for-elementor' ),
			'waves'         => __( 'Waves', 'laghavi-addons-for-elementor' ),
			'waves-layered' => __( 'Waves, layered', 'laghavi-addons-for-elementor' ),
			'ripple'        => __( 'Small ripples', 'laghavi-addons-for-elementor' ),
			'blob'          => __( 'Blob', 'laghavi-addons-for-elementor' ),
			'blob-layered'  => __( 'Blob, layered', 'laghavi-addons-for-elementor' ),
			'tilt'          => __( 'Tilt', 'laghavi-addons-for-elementor' ),
			'tilt-layered'  => __( 'Tilt, layered', 'laghavi-addons-for-elementor' ),
			'peak'          => __( 'Peak', 'laghavi-addons-for-elementor' ),
			'zigzag'        => __( 'Zigzag', 'laghavi-addons-for-elementor' ),
			'clouds'        => __( 'Clouds', 'laghavi-addons-for-elementor' ),
			'curve'         => __( 'Curve', 'laghavi-addons-for-elementor' ),
			'curve-side'    => __( 'Curve to one side', 'laghavi-addons-for-elementor' ),
			'arrow'         => __( 'Arrow', 'laghavi-addons-for-elementor' ),
			'mountains'     => __( 'Mountains', 'laghavi-addons-for-elementor' ),
			'steps'         => __( 'Steps', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * SVG paths of each shape (view box 1000 × 100, the filled part touches the top edge).
	 * Each entry: list of array( path, opacity ).
	 *
	 * @return array
	 */
	public static function paths() {
		$zig = 'M0 0V35';
		for ( $i = 1; $i <= 40; $i++ ) {
			$zig .= 'L' . ( $i * 25 ) . ' ' . ( $i % 2 ? 75 : 35 );
		}
		$zig   .= 'V0Z';
		$clouds = 'M0 0V40';
		$x      = 0;
		$bumps  = array( 70, 50, 90, 60, 80, 55, 95, 65, 75, 60, 85, 70, 95, 100 );
		foreach ( $bumps as $w ) {
			if ( $x >= 1000 ) {
				break;
			}
			$w       = min( $w, 1000 - $x );
			$clouds .= 'a' . round( $w / 2, 1 ) . ' ' . round( $w / 2.4, 1 ) . ' 0 0 0 ' . $w . ' 0';
			$x      += $w;
		}
		$clouds .= 'V0Z';
		$ripple  = 'M0 0V40';
		for ( $i = 0; $i < 20; $i++ ) {
			$ripple .= 'q12.5 20 25 0t25 0';
		}
		$ripple .= 'V0Z';
		return array(
			'waves'         => array( array( 'M0 0v46c83 26 167 34 250 18s167-40 250-24 167 50 250 44 167-34 250-30V0Z', 1 ) ),
			'waves-layered' => array(
				array( 'M0 0v70c90 22 180 22 270 0s180-40 270-28 180 50 260 42 130-24 200-30V0Z', 0.25 ),
				array( 'M0 0v54c100 26 200 22 290-6s180-30 270-8 190 44 280 30 110-18 160-20V0Z', 0.5 ),
				array( 'M0 0v36c90 20 170 18 250 0s170-28 260-12 170 34 260 26 160-20 230-22V0Z', 1 ),
			),
			'ripple'        => array( array( $ripple, 1 ) ),
			'blob'          => array( array( 'M0 0v58c120 44 236 46 330 14 96-32 168-40 290-6 128 36 240 52 380 6V0Z', 1 ) ),
			'blob-layered'  => array(
				array( 'M0 0v80c140 22 250 6 350-24s220-20 330 14 210 30 320-4V0Z', 0.35 ),
				array( 'M0 0v58c120 44 236 46 330 14 96-32 168-40 290-6 128 36 240 52 380 6V0Z', 1 ),
			),
			'tilt'          => array( array( 'M0 0v100L1000 0Z', 1 ) ),
			'tilt-layered'  => array(
				array( 'M0 0v100L1000 20V0Z', 0.3 ),
				array( 'M0 0v70L1000 0Z', 1 ),
			),
			'peak'          => array( array( 'M0 0h1000v10L500 100 0 10Z', 1 ) ),
			'zigzag'        => array( array( $zig, 1 ) ),
			'clouds'        => array( array( $clouds, 1 ) ),
			'curve'         => array( array( 'M0 0v8Q500 170 1000 8V0Z', 1 ) ),
			'curve-side'    => array( array( 'M0 0v100C300 100 700 60 1000 0Z', 1 ) ),
			'arrow'         => array( array( 'M0 0v30h460l40 40 40-40h460V0Z', 1 ) ),
			'mountains'     => array(
				array( 'M0 0v70l110-40 120 50 150-62 140 46 150-50 160 60 170-36V0Z', 0.35 ),
				array( 'M0 0v40l140-20 130 42 160-48 120 34 170-30 140 40 140-22V0Z', 1 ),
			),
			'steps'         => array( array( 'M0 0v80h200V60h200V40h200V60h200V30h200V0Z', 1 ) ),
		);
	}

	/**
	 * SVG for one shape.
	 *
	 * @param string $shape Shape key.
	 * @return string
	 */
	public static function svg( $shape ) {
		$all = self::paths();
		if ( ! isset( $all[ $shape ] ) ) {
			return '';
		}
		$out = '<svg viewBox="0 0 1000 100" preserveAspectRatio="none" focusable="false" aria-hidden="true">';
		foreach ( $all[ $shape ] as $p ) {
			$out .= '<path d="' . esc_attr( $p[0] ) . '"' . ( $p[1] < 1 ? ' opacity="' . esc_attr( $p[1] ) . '"' : '' ) . '/>';
		}
		return $out . '</svg>';
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$el->start_controls_tabs( 'lgae_sd_tabs' );
		foreach ( array(
			'top'    => __( 'Top', 'laghavi-addons-for-elementor' ),
			'bottom' => __( 'Bottom', 'laghavi-addons-for-elementor' ),
		) as $pos => $label ) {
			$sel = '{{WRAPPER}} > .lgae-sd--' . $pos;
			$on  = array( 'lgae_sd_' . $pos . '!' => '' );
			$el->start_controls_tab( 'lgae_sd_tab_' . $pos, array( 'label' => $label ) );
			$el->add_control(
				'lgae_sd_' . $pos,
				array(
					'label'       => __( 'Shape', 'laghavi-addons-for-elementor' ),
					'type'        => Controls_Manager::SELECT,
					'default'     => '',
					'options'     => self::names(),
					'render_type' => 'template',
				)
			);
			$el->add_control(
				'lgae_sd_' . $pos . '_color',
				array(
					'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => '#ffffff',
					'selectors' => array( $sel => '--lgae-sd-color: {{VALUE}};' ),
					'condition' => $on,
				)
			);
			$el->add_responsive_control(
				'lgae_sd_' . $pos . '_height',
				array(
					'label'      => __( 'Height', 'laghavi-addons-for-elementor' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', 'vw' ),
					'range'      => array(
						'px' => array( 'max' => 500 ),
						'vw' => array( 'max' => 40 ),
					),
					'default'    => array(
						'size' => 70,
						'unit' => 'px',
					),
					'selectors'  => array( $sel => '--lgae-sd-h: {{SIZE}}{{UNIT}};' ),
					'condition'  => $on,
				)
			);
			$el->add_responsive_control(
				'lgae_sd_' . $pos . '_width',
				array(
					'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( '%' ),
					'range'      => array(
						'%' => array(
							'min' => 100,
							'max' => 300,
						),
					),
					'default'    => array(
						'size' => 100,
						'unit' => '%',
					),
					'selectors'  => array( $sel => '--lgae-sd-w: {{SIZE}}%;' ),
					'condition'  => $on,
				)
			);
			$el->add_control(
				'lgae_sd_' . $pos . '_flip',
				array(
					'label'        => __( 'Mirror left to right', 'laghavi-addons-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'selectors'    => array( $sel . ' svg' => '--lgae-sd-flip: -1;' ),
					'condition'    => $on,
				)
			);
			$el->add_control(
				'lgae_sd_' . $pos . '_invert',
				array(
					'label'        => __( 'Upside down', 'laghavi-addons-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'selectors'    => array( $sel => '--lgae-sd-inv: -1;' ),
					'condition'    => $on,
				)
			);
			$el->add_control(
				'lgae_sd_' . $pos . '_front',
				array(
					'label'        => __( 'In front of the content', 'laghavi-addons-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'selectors'    => array( $sel => 'z-index: 3;' ),
					'condition'    => $on,
				)
			);
			$el->end_controls_tab();
		}
		$el->end_controls_tabs();
	}

	/**
	 * Print the dividers inside the element.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		if ( ! in_array( $el->get_type(), array( 'container', 'section' ), true ) ) {
			return;
		}
		$s    = $el->get_settings();
		$html = '';
		foreach ( array( 'top', 'bottom' ) as $pos ) {
			$shape = isset( $s[ 'lgae_sd_' . $pos ] ) ? (string) $s[ 'lgae_sd_' . $pos ] : '';
			$svg   = '' !== $shape ? self::svg( $shape ) : '';
			if ( '' !== $svg ) {
				$html .= '<div class="lgae-sd lgae-sd--' . esc_attr( $pos ) . '" aria-hidden="true">' . $svg . '</div>';
			}
		}
		if ( '' === $html ) {
			return;
		}
		$el->add_render_attribute( '_wrapper', 'class', 'lgae-sd-host' );
		LGAE_Ext::add_html( $el, $html );
		LGAE_Ext::enqueue( 'shape-divider' );
	}

	/**
	 * Show the dividers in the editor too (containers and sections are drawn there by JavaScript templates).
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public static function editor_template( $template ) {
		$svgs = array();
		foreach ( array_keys( self::paths() ) as $k ) {
			$svgs[ $k ] = self::svg( $k );
		}
		ob_start();
		?>
		<#
		var lgaeSdShapes = <?php echo wp_json_encode( $svgs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON of our own fixed SVG markup. ?>;
		_.each( [ 'top', 'bottom' ], function ( lgaePos ) {
			var lgaeShape = settings[ 'lgae_sd_' + lgaePos ];
			if ( lgaeShape && lgaeSdShapes[ lgaeShape ] ) {
				print( '<div class="lgae-sd lgae-sd--' + lgaePos + '" aria-hidden="true">' + lgaeSdShapes[ lgaeShape ] + '</div>' );
			}
		} );
		#>
		<?php
		return ob_get_clean() . $template;
	}
}
