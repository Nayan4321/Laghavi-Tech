<?php
/**
 * Shared carousel controls and markup for the Creative carousel widgets. They all use one
 * script (assets/vendor/carousel-engine.js, handle lgaep-vendor-carousel) and one stylesheet, so they behave the same.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-helpers.php';

use Elementor\Controls_Manager;

/**
 * Carousel controls, markup and assets for a widget.
 */
trait LGAEP_Carousel {

	/**
	 * Add the shared carousel stylesheet before the widget's own.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		$deps = parent::get_style_depends();
		if ( ! wp_style_is( 'lgaep-carousel', 'registered' ) ) {
			wp_register_style( 'lgaep-carousel', LGAEP_URL . 'assets/css/carousel-engine.css', array(), LGAEP_VERSION );
		}
		array_splice( $deps, 1, 0, array( 'lgaep-carousel' ) );
		return $deps;
	}

	/**
	 * "Carousel" content section.
	 *
	 * @param array $d Defaults and options: per_view (false to leave out), per_view_tablet, per_view_mobile, gap,
	 *                 autoplay, delay, loop, arrows, dots, arrow_pos, fade (offer the fade effect), ticker (offer ticker mode).
	 */
	protected function lgaep_car_controls( $d = array() ) {
		$d = wp_parse_args(
			$d,
			array(
				'per_view'        => 3,
				'per_view_tablet' => 2,
				'per_view_mobile' => 1,
				'gap'             => 24,
				'autoplay'        => '',
				'delay'           => 5,
				'loop'            => 'yes',
				'arrows'          => 'yes',
				'dots'            => 'yes',
				'arrow_pos'       => 'inside',
				'fade'            => false,
				'effect'          => 'slide',
				'ticker'          => false,
			)
		);
		$not_ticker = $d['ticker'] ? array( 'car_mode' => 'carousel' ) : array();

		$this->start_controls_section( 'section_carousel', array( 'label' => __( 'Carousel', 'laghavi-addons-pro-for-elementor' ) ) );
		if ( $d['ticker'] ) {
			$this->add_control(
				'car_mode',
				array(
					'label'   => __( 'Movement', 'laghavi-addons-pro-for-elementor' ),
					'type'    => Controls_Manager::SELECT,
					'default' => 'carousel',
					'options' => array(
						'carousel' => __( 'Carousel (one step at a time)', 'laghavi-addons-pro-for-elementor' ),
						'ticker'   => __( 'Ticker (steady, endless scroll)', 'laghavi-addons-pro-for-elementor' ),
					),
				)
			);
			$this->add_control(
				'car_ticker_speed',
				array(
					'label'       => __( 'Ticker speed (pixels per second)', 'laghavi-addons-pro-for-elementor' ),
					'type'        => Controls_Manager::NUMBER,
					'min'         => 5,
					'max'         => 400,
					'default'     => 50,
					'condition'   => array( 'car_mode' => 'ticker' ),
				)
			);
			$this->add_control(
				'car_ticker_reverse',
				array(
					'label'        => __( 'Scroll the other way', 'laghavi-addons-pro-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'default'      => '',
					'return_value' => 'yes',
					'condition'    => array( 'car_mode' => 'ticker' ),
				)
			);
		}
		if ( false !== $d['per_view'] ) {
			$this->add_responsive_control(
				'car_per_view',
				array(
					'label'          => __( 'Slides in view', 'laghavi-addons-pro-for-elementor' ),
					'type'           => Controls_Manager::NUMBER,
					'min'            => 1,
					'max'            => 8,
					'step'           => 0.1,
					'default'        => $d['per_view'],
					'tablet_default' => $d['per_view_tablet'],
					'mobile_default' => $d['per_view_mobile'],
					'description'    => __( 'Use a decimal such as 2.3 to show part of the next slide.', 'laghavi-addons-pro-for-elementor' ),
					'selectors'      => array( '{{WRAPPER}} .lgaep-car' => '--lgaep-per: {{VALUE}};' ),
					'condition'      => $not_ticker,
				)
			);
		}
		$this->add_responsive_control(
			'car_gap',
			array(
				'label'      => __( 'Space between slides', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'default'    => array(
					'size' => $d['gap'],
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-car' => '--lgaep-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		if ( $d['fade'] ) {
			$this->add_control(
				'car_effect',
				array(
					'label'   => __( 'Transition', 'laghavi-addons-pro-for-elementor' ),
					'type'    => Controls_Manager::SELECT,
					'default' => $d['effect'],
					'options' => array(
						'slide' => __( 'Slide', 'laghavi-addons-pro-for-elementor' ),
						'fade'  => __( 'Fade', 'laghavi-addons-pro-for-elementor' ),
					),
				)
			);
			$this->add_control(
				'car_speed',
				array(
					'label'     => __( 'Fade time (ms)', 'laghavi-addons-pro-for-elementor' ),
					'type'      => Controls_Manager::NUMBER,
					'min'       => 100,
					'max'       => 3000,
					'step'      => 50,
					'default'   => 700,
					'selectors' => array( '{{WRAPPER}} .lgaep-car' => '--lgaep-speed: {{VALUE}}ms;' ),
					'condition' => array( 'car_effect' => 'fade' ),
				)
			);
		}
		$this->add_control(
			'car_autoplay',
			array(
				'label'        => __( 'Play automatically', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => $d['autoplay'],
				'return_value' => 'yes',
				'separator'    => 'before',
				'condition'    => $not_ticker,
			)
		);
		$this->add_control(
			'car_delay',
			array(
				'label'     => __( 'Seconds on each slide', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 30,
				'step'      => 0.5,
				'default'   => $d['delay'],
				'condition' => array_merge( $not_ticker, array( 'car_autoplay' => 'yes' ) ),
			)
		);
		$this->add_control(
			'car_pause',
			array(
				'label'        => __( 'Pause while the mouse is over it', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'It also pauses while it has keyboard focus, in a hidden browser tab and when the visitor asked for less motion. A pause button is added.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'car_loop',
			array(
				'label'        => __( 'Go back to the start after the last slide', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => $d['loop'],
				'return_value' => 'yes',
				'condition'    => $not_ticker,
			)
		);
		$this->add_control(
			'car_arrows',
			array(
				'label'        => __( 'Arrows', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => $d['arrows'],
				'return_value' => 'yes',
				'separator'    => 'before',
				'condition'    => $not_ticker,
			)
		);
		$this->add_control(
			'car_arrow_pos',
			array(
				'label'     => __( 'Arrow position', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => $d['arrow_pos'],
				'options'   => array(
					'inside'  => __( 'Over the slides', 'laghavi-addons-pro-for-elementor' ),
					'outside' => __( 'Beside the slides', 'laghavi-addons-pro-for-elementor' ),
					'below'   => __( 'Below, next to the dots', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array_merge( $not_ticker, array( 'car_arrows' => 'yes' ) ),
			)
		);
		$this->add_control(
			'car_dots',
			array(
				'label'        => __( 'Dots', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => $d['dots'],
				'return_value' => 'yes',
				'condition'    => $not_ticker,
			)
		);
		$this->add_control(
			'car_dot_style',
			array(
				'label'     => __( 'Dot style', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dots',
				'options'   => array(
					'dots' => __( 'Round dots', 'laghavi-addons-pro-for-elementor' ),
					'line' => __( 'Current dot as a line', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array_merge( $not_ticker, array( 'car_dots' => 'yes' ) ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * "Arrows and dots" style section.
	 *
	 * @param array $d Defaults: arrow_bg, arrow_color, dot_active.
	 */
	protected function lgaep_car_style_controls( $d = array() ) {
		$sel = '{{WRAPPER}} .lgaep-car';
		$this->start_controls_section(
			'section_car_style',
			array(
				'label' => __( 'Arrows and dots', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'car_arrow_size',
			array(
				'label'      => __( 'Arrow button size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 24,
						'max' => 90,
					),
				),
				'selectors'  => array( $sel => '--lgaep-arrow: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'car_arrow_icon',
			array(
				'label'      => __( 'Arrow icon size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 48,
					),
				),
				'selectors'  => array( $sel => '--lgaep-arrow-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'car_arrow_radius',
			array(
				'label'      => __( 'Arrow corner roundness', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'max' => 50 ),
					'%'  => array( 'max' => 50 ),
				),
				'selectors'  => array( $sel => '--lgaep-arrow-r: {{SIZE}}{{UNIT}};' ),
			)
		);
		$colours = array(
			'car_arrow_color'  => array( __( 'Arrow colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-arrow-c' ),
			'car_arrow_bg'     => array( __( 'Arrow background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-arrow-bg' ),
			'car_arrow_hcolor' => array( __( 'Arrow colour on hover', 'laghavi-addons-pro-for-elementor' ), '--lgaep-arrow-hc' ),
			'car_arrow_hbg'    => array( __( 'Arrow background on hover', 'laghavi-addons-pro-for-elementor' ), '--lgaep-arrow-hbg' ),
			'car_dot_color'    => array( __( 'Dot colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-dot-c' ),
			'car_dot_active'   => array( __( 'Current dot colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-dot-on' ),
		);
		foreach ( $colours as $key => $c ) {
			$args = array(
				'label'     => $c[0],
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $sel => $c[1] . ': {{VALUE}};' ),
			);
			if ( 'car_dot_color' === $key ) {
				$args['separator'] = 'before';
			}
			$this->add_control( $key, $args );
		}
		$this->add_control(
			'car_dot_size',
			array(
				'label'      => __( 'Dot size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 4,
						'max' => 24,
					),
				),
				'selectors'  => array( $sel => '--lgaep-dot: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'car_dots_gap',
			array(
				'label'      => __( 'Space above the dots', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'selectors'  => array( $sel => '--lgaep-dots-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Carousel opening markup: the wrapper and the track.
	 *
	 * @param array $s    Settings.
	 * @param array $args class (extra classes), label (accessible name), mode (slide|fade|ticker), align (start|center), data (extra options), dots_inside (bool).
	 * @return string
	 */
	protected function lgaep_car_open( $s, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'class'       => '',
				'label'       => '',
				'mode'        => '',
				'align'       => 'start',
				'data'        => array(),
				'dots_inside' => false,
			)
		);
		$ticker = isset( $s['car_mode'] ) && 'ticker' === $s['car_mode'];
		$mode   = $args['mode'];
		if ( '' === $mode ) {
			$mode = $ticker ? 'ticker' : ( isset( $s['car_effect'] ) && 'fade' === $s['car_effect'] ? 'fade' : 'slide' );
		}
		$autoplay = ! $ticker && isset( $s['car_autoplay'] ) && 'yes' === $s['car_autoplay'];
		$delay    = isset( $s['car_delay'] ) ? (float) $s['car_delay'] : 5;
		$data     = array(
			'mode'     => $mode,
			'align'    => 'center' === $args['align'] ? 'center' : 'start',
			'autoplay' => $autoplay ? (int) round( max( 1, min( 30, $delay ) ) * 1000 ) : 0,
			'pause'    => isset( $s['car_pause'] ) && 'yes' === $s['car_pause'],
			'loop'     => isset( $s['car_loop'] ) && 'yes' === $s['car_loop'],
			'speed'    => isset( $s['car_ticker_speed'] ) ? max( 5, min( 400, (int) $s['car_ticker_speed'] ) ) : 50,
			'reverse'  => isset( $s['car_ticker_reverse'] ) && 'yes' === $s['car_ticker_reverse'],
			'i18n'     => array(
				'prev'  => __( 'Previous slide', 'laghavi-addons-pro-for-elementor' ),
				'next'  => __( 'Next slide', 'laghavi-addons-pro-for-elementor' ),
				/* translators: 1: slide number, 2: number of slides. */
				'go'    => __( 'Go to slide %1$s of %2$s', 'laghavi-addons-pro-for-elementor' ),
				/* translators: 1: slide number, 2: number of slides. */
				'slide' => __( '%1$s of %2$s', 'laghavi-addons-pro-for-elementor' ),
				'pause' => __( 'Pause the slides', 'laghavi-addons-pro-for-elementor' ),
				'play'  => __( 'Play the slides', 'laghavi-addons-pro-for-elementor' ),
			),
		);
		$data = array_merge( $data, $args['data'] );

		$pos = isset( $s['car_arrow_pos'] ) && in_array( $s['car_arrow_pos'], array( 'inside', 'outside', 'below' ), true ) ? $s['car_arrow_pos'] : 'inside';
		$cls = 'lgaep-car lgaep-car--arrows-' . $pos;
		if ( isset( $s['car_dot_style'] ) && 'line' === $s['car_dot_style'] ) {
			$cls .= ' lgaep-car--dots-line';
		}
		if ( $args['dots_inside'] ) {
			$cls .= ' lgaep-car--dots-inside';
		}
		if ( '' !== $args['class'] ) {
			$cls .= ' ' . $args['class'];
		}
		$this->lgaep_car_state = array(
			'arrows' => ! $ticker && isset( $s['car_arrows'] ) && 'yes' === $s['car_arrows'],
			'dots'   => ! $ticker && isset( $s['car_dots'] ) && 'yes' === $s['car_dots'],
			'play'   => $autoplay || $ticker,
		);
		$label = '' !== $args['label'] ? $args['label'] : $this->get_title();
		return '<div class="' . esc_attr( $cls ) . '" role="region" aria-label="' . esc_attr( $label ) . '" data-lgaep-car="' . esc_attr( wp_json_encode( $data ) ) . '"><div class="lgaep-car__track">';
	}

	/**
	 * What lgaep_car_open() decided (arrows, dots, play button).
	 *
	 * @var array
	 */
	protected $lgaep_car_state = array();

	/**
	 * Carousel closing markup: the end of the track, arrows, dots and the pause button.
	 *
	 * @return string
	 */
	protected function lgaep_car_close() {
		$st  = wp_parse_args(
			$this->lgaep_car_state,
			array(
				'arrows' => false,
				'dots'   => false,
				'play'   => false,
			)
		);
		$out = '</div><div class="lgaep-car__nav">';
		if ( $st['arrows'] ) {
			$out .= '<button type="button" class="lgaep-car__arrow lgaep-car__arrow--prev" aria-label="' . esc_attr__( 'Previous slide', 'laghavi-addons-pro-for-elementor' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7"/></svg></button>';
		}
		if ( $st['dots'] ) {
			$out .= '<div class="lgaep-car__dots"></div>';
		}
		if ( $st['arrows'] ) {
			$out .= '<button type="button" class="lgaep-car__arrow lgaep-car__arrow--next" aria-label="' . esc_attr__( 'Next slide', 'laghavi-addons-pro-for-elementor' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7"/></svg></button>';
		}
		if ( $st['play'] ) {
			$out .= '<button type="button" class="lgaep-car__play" aria-label="' . esc_attr__( 'Pause the slides', 'laghavi-addons-pro-for-elementor' ) . '">'
				. '<svg class="lgaep-car__i-pause" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><rect x="2" y="1" width="3" height="10"/><rect x="7" y="1" width="3" height="10"/></svg>'
				. '<svg class="lgaep-car__i-play" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M3 1.5v9l7.5-4.5z"/></svg></button>';
		}
		$out .= '</div></div>';
		return $out;
	}
}
