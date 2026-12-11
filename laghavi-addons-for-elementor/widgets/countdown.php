<?php
/**
 * Countdown: to a date, or "evergreen" (a fixed time for each visitor). Boxes, circles or inline; hide, message or redirect at the end.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

/**
 * Countdown widget.
 */
class LGAE_Widget_Countdown extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'countdown';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-countdown';
	}

	/**
	 * Units: key => default label.
	 *
	 * @return array
	 */
	private static function units() {
		return array(
			'days'    => __( 'Days', 'laghavi-addons-for-elementor' ),
			'hours'   => __( 'Hours', 'laghavi-addons-for-elementor' ),
			'minutes' => __( 'Minutes', 'laghavi-addons-for-elementor' ),
			'seconds' => __( 'Seconds', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_timer', array( 'label' => __( 'Countdown', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Count down to', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'      => __( 'A date and time', 'laghavi-addons-for-elementor' ),
					'evergreen' => __( 'Evergreen – the same time for each visitor', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'due',
			array(
				'label'          => __( 'End date and time', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::DATE_TIME,
				'default'        => wp_date( 'Y-m-d H:i', time() + 7 * DAY_IN_SECONDS ),
				'description'    => __( 'In the site time zone (Settings › General).', 'laghavi-addons-for-elementor' ),
				'picker_options' => array( 'enableTime' => true ),
				'condition'      => array( 'mode' => 'date' ),
			)
		);
		$this->add_control(
			'ever_hours',
			array(
				'label'     => __( 'Hours', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => 47,
				'condition' => array( 'mode' => 'evergreen' ),
			)
		);
		$this->add_control(
			'ever_minutes',
			array(
				'label'     => __( 'Minutes', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 59,
				'default'   => 59,
				'condition' => array( 'mode' => 'evergreen' ),
			)
		);
		$this->add_control(
			'ever_restart',
			array(
				'label'        => __( 'Start again when it ends', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'mode' => 'evergreen' ),
			)
		);
		$this->add_control(
			'units_heading',
			array(
				'label'     => __( 'Units and labels', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		foreach ( self::units() as $k => $label ) {
			$this->add_control(
				'show_' . $k,
				array(
					/* translators: %s: Days, Hours, Minutes or Seconds. */
					'label'        => sprintf( __( 'Show %s', 'laghavi-addons-for-elementor' ), $label ),
					'type'         => Controls_Manager::SWITCHER,
					'default'      => 'yes',
					'return_value' => 'yes',
				)
			);
			$this->add_control(
				'label_' . $k,
				array(
					'label'       => __( 'Label', 'laghavi-addons-for-elementor' ),
					'type'        => Controls_Manager::TEXT,
					'default'     => $label,
					'placeholder' => $label,
					'condition'   => array( 'show_' . $k => 'yes' ),
				)
			);
		}
		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show labels', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Separator', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''  => __( 'None', 'laghavi-addons-for-elementor' ),
					':' => ':',
					'·' => '·',
					'/' => '/',
				),
			)
		);
		$this->end_controls_section();

		/* ---------- When it ends ---------- */
		$this->start_controls_section( 'section_expire', array( 'label' => __( 'When it ends', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'expire',
			array(
				'label'   => __( 'Then', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'message',
				'options' => array(
					'none'     => __( 'Keep showing zeros', 'laghavi-addons-for-elementor' ),
					'hide'     => __( 'Hide the countdown', 'laghavi-addons-for-elementor' ),
					'message'  => __( 'Show a message', 'laghavi-addons-for-elementor' ),
					'redirect' => __( 'Go to another page', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'expire_msg',
			array(
				'label'     => __( 'Message', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => '<p>' . __( 'This offer has ended. Thank you for your interest!', 'laghavi-addons-for-elementor' ) . '</p>',
				'condition' => array( 'expire' => 'message' ),
			)
		);
		$this->add_control(
			'expire_url',
			array(
				'label'       => __( 'Page address', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'options'     => false,
				'placeholder' => 'https://',
				'condition'   => array( 'expire' => 'redirect' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: layout ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Design', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'boxes',
				'options' => array(
					'boxes'   => __( 'Boxes', 'laghavi-addons-for-elementor' ),
					'circles' => __( 'Circles with progress ring', 'laghavi-addons-for-elementor' ),
					'inline'  => __( 'Inline text', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgae-countdown' => '--lgae-cd-align: {{VALUE}};' ),
			)
		);
		$this->size_control( 'gap', __( 'Space between units', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-gap', 80, 16 );
		$this->size_control( 'box_size', __( 'Box width', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-size', 300, 110, array( 'condition' => array( 'design!' => 'inline' ) ) );
		$this->color_control( 'box_bg', __( 'Box background', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-bg', '#1b1449', array( 'condition' => array( 'design' => 'boxes' ) ) );
		$this->size_control( 'box_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-radius', 60, 14, array( 'condition' => array( 'design' => 'boxes' ) ) );
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'box_border',
				'selector'  => '{{WRAPPER}} .lgae-countdown--boxes .lgae-countdown__unit',
				'condition' => array( 'design' => 'boxes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'box_shadow',
				'selector'  => '{{WRAPPER}} .lgae-countdown--boxes .lgae-countdown__unit',
				'condition' => array( 'design' => 'boxes' ),
			)
		);
		$this->color_control( 'ring_track', __( 'Ring track colour', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-track', '#e5e7eb', array( 'condition' => array( 'design' => 'circles' ) ) );
		$this->color_control( 'ring_color', __( 'Ring colour', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-ring', '#e2156b', array( 'condition' => array( 'design' => 'circles' ) ) );
		$this->size_control( 'ring_w', __( 'Ring thickness', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-ring-w', 20, 6, array( 'condition' => array( 'design' => 'circles' ) ) );
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Numbers and labels', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'num_color', __( 'Number colour', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-num' );
		$this->font_control( 'num_type', __( 'Number font', 'laghavi-addons-for-elementor' ), '.lgae-countdown__num' );
		$this->color_control( 'label_color', __( 'Label colour', 'laghavi-addons-for-elementor' ), '.lgae-countdown', '--lgae-cd-label' );
		$this->font_control( 'label_type', __( 'Label font', 'laghavi-addons-for-elementor' ), '.lgae-countdown__label' );
		$this->color_control( 'sep_color', __( 'Separator colour', 'laghavi-addons-for-elementor' ), '.lgae-countdown__sep', 'color', '', array( 'condition' => array( 'separator!' => '' ) ) );
		$this->color_control( 'msg_color', __( 'Message colour', 'laghavi-addons-for-elementor' ), '.lgae-countdown__message', 'color', '', array( 'separator' => 'before' ) );
		$this->font_control( 'msg_type', __( 'Message font', 'laghavi-addons-for-elementor' ), '.lgae-countdown__message' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$design = in_array( $s['design'], array( 'boxes', 'circles', 'inline' ), true ) ? $s['design'] : 'boxes';
		$expire = in_array( $s['expire'], array( 'none', 'hide', 'message', 'redirect' ), true ) ? $s['expire'] : 'none';
		$mode   = 'evergreen' === $s['mode'] ? 'evergreen' : 'date';
		$end    = 0;
		$length = 0;
		if ( 'date' === $mode ) {
			$due = (string) $s['due'];
			if ( '' !== $due ) {
				$end = (int) strtotime( get_gmt_from_date( $due ) . ' UTC' );
			}
			$left = max( 0, $end - time() );
		} else {
			$length = max( 0, (int) $s['ever_hours'] ) * HOUR_IN_SECONDS + max( 0, (int) $s['ever_minutes'] ) * MINUTE_IN_SECONDS;
			$left   = $length;
		}
		$data = array(
			'mode'    => $mode,
			'end'     => $end * 1000,
			'length'  => $length * 1000,
			'restart' => 'yes' === $s['ever_restart'],
			'id'      => $this->get_id(),
			'expire'  => $this->is_editor() ? 'none' : $expire,
			'url'     => 'redirect' === $expire && ! empty( $s['expire_url']['url'] ) ? esc_url_raw( $s['expire_url']['url'] ) : '',
		);

		$shown = array();
		foreach ( self::units() as $k => $label ) {
			if ( 'yes' === $s[ 'show_' . $k ] ) {
				$shown[ $k ] = '' !== (string) $s[ 'label_' . $k ] ? $s[ 'label_' . $k ] : $label;
			}
		}
		if ( ! $shown ) {
			return;
		}
		/* A hidden unit adds its time to the next bigger shown unit below it (no days: 50 hours). */
		$parts = array();
		$rest  = $left;
		$sizes = array(
			'days'    => DAY_IN_SECONDS,
			'hours'   => HOUR_IN_SECONDS,
			'minutes' => MINUTE_IN_SECONDS,
			'seconds' => 1,
		);
		foreach ( $sizes as $k => $size ) {
			if ( isset( $shown[ $k ] ) ) {
				$parts[ $k ] = intdiv( $rest, $size );
				$rest        = $rest % $size;
			}
		}

		echo '<div class="lgae-countdown lgae-countdown--' . esc_attr( $design ) . '" data-lgae-countdown="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( 'date' === $mode && $end ) {
			/* translators: %s: date and time. */
			echo '<p class="lgae-sr-only">' . esc_html( sprintf( __( 'Ends on %s', 'laghavi-addons-for-elementor' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end ) ) ) . '</p>';
		}
		echo '<div class="lgae-countdown__units" role="timer" aria-live="off">';
		$n = 0;
		foreach ( $shown as $k => $label ) {
			if ( $n++ && '' !== (string) $s['separator'] ) {
				echo '<span class="lgae-countdown__sep" aria-hidden="true">' . esc_html( $s['separator'] ) . '</span>';
			}
			echo '<div class="lgae-countdown__unit" data-unit="' . esc_attr( $k ) . '">';
			if ( 'circles' === $design ) {
				echo '<svg class="lgae-countdown__ring" viewBox="0 0 100 100" aria-hidden="true" focusable="false"><circle class="lgae-countdown__track" cx="50" cy="50" r="45" pathLength="100"/><circle class="lgae-countdown__bar" cx="50" cy="50" r="45" pathLength="100"/></svg>';
			}
			echo '<span class="lgae-countdown__num">' . esc_html( str_pad( (string) $parts[ $k ], 2, '0', STR_PAD_LEFT ) ) . '</span>';
			if ( 'yes' === $s['show_labels'] ) {
				echo '<span class="lgae-countdown__label">' . esc_html( $label ) . '</span>';
			}
			echo '</div>';
		}
		echo '</div>';
		if ( 'message' === $expire ) {
			echo '<div class="lgae-countdown__message" hidden>' . wp_kses_post( wpautop( (string) $s['expire_msg'] ) ) . '</div>';
		}
		echo '</div>';
	}
}
