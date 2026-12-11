<?php
/**
 * World Clock: one or more clocks for chosen time zones (or the visitor's own), digital or analogue (SVG),
 * 12 or 24 hours, with the date. Time is shown right away from the server and kept up to date in the browser (Intl API).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * World Clock widget.
 */
class LGAE_Widget_World_Clock extends LGAE_Widget {

	const LGAE_KEY = 'world-clock';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-clock-o';
	}

	/**
	 * Time zone choices.
	 *
	 * @return array
	 */
	private static function zones() {
		$out = array(
			'local' => __( 'Visitor\'s own time', 'laghavi-addons-for-elementor' ),
			'site'  => __( 'This website\'s time zone', 'laghavi-addons-for-elementor' ),
		);
		foreach ( timezone_identifiers_list() as $z ) {
			$out[ $z ] = str_replace( '_', ' ', $z );
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_clocks', array( 'label' => __( 'Clocks', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'label',
			array(
				'label'       => __( 'Name', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'London', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$r->add_control(
			'zone',
			array(
				'label'       => __( 'Time zone', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => self::zones(),
				'default'     => 'Europe/London',
				'label_block' => true,
			)
		);
		$this->add_control(
			'clocks',
			array(
				'label'       => __( 'Clocks', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'label' => 'New York',
						'zone'  => 'America/New_York',
					),
					array(
						'label' => 'London',
						'zone'  => 'Europe/London',
					),
					array(
						'label' => 'Dubai',
						'zone'  => 'Asia/Dubai',
					),
					array(
						'label' => 'Tokyo',
						'zone'  => 'Asia/Tokyo',
					),
				),
				'title_field' => '{{{ label }}}',
			)
		);
		$this->add_control(
			'design',
			array(
				'label'     => __( 'Clock type', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'analogue',
				'separator' => 'before',
				'options'   => array(
					'analogue' => __( 'Analogue (hands)', 'laghavi-addons-for-elementor' ),
					'digital'  => __( 'Digital', 'laghavi-addons-for-elementor' ),
					'both'     => __( 'Analogue with digital time', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'hours',
			array(
				'label'   => __( 'Hours', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '12',
				'options' => array(
					'12' => __( '12-hour (2:30 pm)', 'laghavi-addons-for-elementor' ),
					'24' => __( '24-hour (14:30)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'seconds',
			array(
				'label'        => __( 'Show seconds', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'date',
			array(
				'label'   => __( 'Date', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'short',
				'options' => array(
					''      => __( 'Hide', 'laghavi-addons-for-elementor' ),
					'short' => __( 'Short (Mon, 4 Mar)', 'laghavi-addons-for-elementor' ),
					'long'  => __( 'Long (Monday, 4 March 2025)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'offset',
			array(
				'label'        => __( 'Show the difference to UTC', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'daynight',
			array(
				'label'        => __( 'Show a sun or moon (day or night)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'numbers',
			array(
				'label'     => __( 'Numbers on the face', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'four',
				'options'   => array(
					'none' => __( 'None (marks only)', 'laghavi-addons-for-elementor' ),
					'four' => __( '12, 3, 6 and 9', 'laghavi-addons-for-elementor' ),
					'all'  => __( 'All twelve', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'design!' => 'digital' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Layout ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Clocks per row', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 4,
				'tablet_default' => 2,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}} .lgae-world-clock' => '--lgae-cols: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between clocks', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-world-clock' => '--lgae-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: card ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-world-clock' => '--lgae-card-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'card_pad',
			array(
				'label'      => __( 'Inner space', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-world-clock__item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-world-clock' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .lgae-world-clock__item',
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Name colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .lgae-world-clock__label' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'label'    => __( 'Name font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-world-clock__label',
			)
		);
		$this->add_control(
			'time_color',
			array(
				'label'     => __( 'Digital time colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-world-clock__time' => 'color: {{VALUE}};' ),
				'condition' => array( 'design!' => 'analogue' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'time_type',
				'label'     => __( 'Digital time font', 'laghavi-addons-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgae-world-clock__time',
				'condition' => array( 'design!' => 'analogue' ),
			)
		);
		$this->add_control(
			'date_color',
			array(
				'label'     => __( 'Date colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-world-clock__date' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: face ---------- */
		$this->start_controls_section(
			'section_face_style',
			array(
				'label'     => __( 'Clock face', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'design!' => 'digital' ),
			)
		);
		$this->add_responsive_control(
			'face_size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 60,
						'max' => 400,
					),
				),
				'default'    => array(
					'size' => 150,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-world-clock' => '--lgae-face: {{SIZE}}{{UNIT}};' ),
			)
		);
		$colours = array(
			'face_bg'     => array( __( 'Face colour', 'laghavi-addons-for-elementor' ), '#f9fafb', '--lgae-face-bg' ),
			'face_border' => array( __( 'Rim colour', 'laghavi-addons-for-elementor' ), '#111827', '--lgae-rim' ),
			'marks'       => array( __( 'Marks and numbers', 'laghavi-addons-for-elementor' ), '#374151', '--lgae-marks' ),
			'hands'       => array( __( 'Hour and minute hands', 'laghavi-addons-for-elementor' ), '#111827', '--lgae-hands' ),
			'second_hand' => array( __( 'Second hand', 'laghavi-addons-for-elementor' ), '#e2156b', '--lgae-sec' ),
		);
		foreach ( $colours as $key => $c ) {
			$this->add_control(
				$key,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'default'   => $c[1],
					'selectors' => array( '{{WRAPPER}} .lgae-world-clock' => $c[2] . ': {{VALUE}};' ),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Real time zone name for a choice.
	 *
	 * @param string $zone Choice.
	 * @return string '' for the visitor's own zone.
	 */
	private static function zone_name( $zone ) {
		if ( 'local' === $zone ) {
			return '';
		}
		if ( 'site' === $zone || '' === (string) $zone ) {
			return wp_timezone_string();
		}
		return in_array( $zone, timezone_identifiers_list(), true ) ? $zone : 'UTC';
	}

	/**
	 * Analogue face.
	 *
	 * @param string $numbers none|four|all.
	 * @param array  $deg     Hour, minute, second angles.
	 * @param bool   $seconds Show the second hand.
	 * @return string
	 */
	private static function face( $numbers, $deg, $seconds ) {
		$o = '<svg class="lgae-world-clock__face" viewBox="0 0 100 100" aria-hidden="true" focusable="false">';
		$o .= '<circle class="lgae-world-clock__rim" cx="50" cy="50" r="47"/>';
		for ( $i = 0; $i < 60; $i++ ) {
			$major = 0 === $i % 5;
			if ( $major && ( 'all' === $numbers || ( 'four' === $numbers && 0 === $i % 15 ) ) ) {
				continue;
			}
			$a  = deg2rad( $i * 6 );
			$r1 = $major ? 38 : 41;
			$o .= sprintf(
				'<line class="lgae-world-clock__mark%s" x1="%.2f" y1="%.2f" x2="%.2f" y2="%.2f"/>',
				$major ? ' is-major' : '',
				50 + $r1 * sin( $a ),
				50 - $r1 * cos( $a ),
				50 + 43 * sin( $a ),
				50 - 43 * cos( $a )
			);
		}
		if ( 'none' !== $numbers ) {
			for ( $n = 1; $n <= 12; $n++ ) {
				if ( 'four' === $numbers && 0 !== $n % 3 ) {
					continue;
				}
				$a  = deg2rad( $n * 30 );
				$o .= sprintf( '<text class="lgae-world-clock__num" x="%.2f" y="%.2f">%d</text>', 50 + 36 * sin( $a ), 50 - 36 * cos( $a ), $n );
			}
		}
		$o .= '<line class="lgae-world-clock__hand lgae-world-clock__hand--h" x1="50" y1="54" x2="50" y2="27" style="transform:rotate(' . (float) $deg[0] . 'deg)"/>';
		$o .= '<line class="lgae-world-clock__hand lgae-world-clock__hand--m" x1="50" y1="56" x2="50" y2="17" style="transform:rotate(' . (float) $deg[1] . 'deg)"/>';
		if ( $seconds ) {
			$o .= '<line class="lgae-world-clock__hand lgae-world-clock__hand--s" x1="50" y1="60" x2="50" y2="12" style="transform:rotate(' . (float) $deg[2] . 'deg)"/>';
		}
		$o .= '<circle class="lgae-world-clock__pin" cx="50" cy="50" r="2.6"/></svg>';
		return $o;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$clocks = isset( $s['clocks'] ) && is_array( $s['clocks'] ) ? $s['clocks'] : array();
		if ( ! $clocks ) {
			return;
		}
		$design  = in_array( $s['design'], array( 'analogue', 'digital', 'both' ), true ) ? $s['design'] : 'analogue';
		$h12     = '24' !== (string) $s['hours'];
		$seconds = 'yes' === $s['seconds'];
		$date    = in_array( $s['date'], array( '', 'short', 'long' ), true ) ? $s['date'] : 'short';
		$numbers = in_array( $s['numbers'], array( 'none', 'four', 'all' ), true ) ? $s['numbers'] : 'four';
		$opts    = array(
			'h12'      => $h12,
			'seconds'  => $seconds,
			'date'     => $date,
			'offset'   => 'yes' === $s['offset'],
			'daynight' => 'yes' === $s['daynight'],
		);

		echo '<div class="lgae-world-clock lgae-world-clock--' . esc_attr( $design ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '" role="list">';
		foreach ( $clocks as $c ) {
			$zone = self::zone_name( isset( $c['zone'] ) ? $c['zone'] : '' );
			try {
				$now = new DateTime( 'now', new DateTimeZone( '' !== $zone ? $zone : wp_timezone_string() ) );
			} catch ( Exception $e ) {
				$now = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
			}
			$hh   = (int) $now->format( 'G' );
			$mm   = (int) $now->format( 'i' );
			$ss   = (int) $now->format( 's' );
			$deg  = array( ( $hh % 12 ) * 30 + $mm * 0.5, $mm * 6 + $ss * 0.1, $ss * 6 );
			$time = $now->format( $h12 ? ( $seconds ? 'g:i:s a' : 'g:i a' ) : ( $seconds ? 'H:i:s' : 'H:i' ) );
			$day  = $hh >= 6 && $hh < 18;
			$name = trim( (string) $c['label'] );

			echo '<div class="lgae-world-clock__item elementor-repeater-item-' . esc_attr( $c['_id'] ) . '" role="listitem" data-zone="' . esc_attr( $zone ) . '">';
			if ( 'digital' !== $design ) {
				echo self::face( $numbers, $deg, $seconds ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Numbers only, built above.
			}
			echo '<div class="lgae-world-clock__body">';
			if ( '' !== $name ) {
				echo '<p class="lgae-world-clock__label">';
				if ( $opts['daynight'] ) {
					echo '<span class="lgae-world-clock__dn' . ( $day ? ' is-day' : '' ) . '" aria-hidden="true"><svg class="lgae-world-clock__sun" viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="4.5" fill="currentColor"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><svg class="lgae-world-clock__moon" viewBox="0 0 24 24" focusable="false"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z" fill="currentColor"/></svg></span>';
				}
				echo esc_html( $name ) . '</p>';
			}
			// The time is announced on demand only (no live region), so screen readers are not flooded every second.
			echo '<p class="lgae-world-clock__time"><time>' . esc_html( $time ) . '</time></p>';
			if ( '' !== $date ) {
				echo '<p class="lgae-world-clock__date">' . esc_html( wp_date( 'long' === $date ? 'l, j F Y' : 'D, j M', null, $now->getTimezone() ) ) . '</p>';
			}
			if ( $opts['offset'] ) {
				echo '<p class="lgae-world-clock__offset">UTC' . esc_html( $now->format( 'P' ) ) . '</p>';
			}
			echo '</div></div>';
		}
		echo '</div>';
	}
}
