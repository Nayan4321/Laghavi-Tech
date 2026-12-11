<?php
/**
 * Event Calendar: events entered in a list, shown as a month or as a list, with previous / next month,
 * a "Today" button and a pop-up with the event details.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

/**
 * Event Calendar widget.
 */
class LGAE_Widget_Event_Calendar extends LGAE_Widget {

	const LGAE_KEY = 'event-calendar';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-calendar';
	}

	/**
	 * Sample events in the current month.
	 *
	 * @return array
	 */
	private static function sample_events() {
		$ym  = wp_date( 'Y-m' );
		$out = array();
		$set = array(
			array( __( 'Team breakfast', 'laghavi-addons-for-elementor' ), '03 09:00', '03 10:30', '', '#e2156b' ),
			array( __( 'Product launch', 'laghavi-addons-for-elementor' ), '12 18:00', '12 21:00', '', '#1b1449' ),
			array( __( 'Design workshop', 'laghavi-addons-for-elementor' ), '15 00:00', '17 00:00', 'yes', '#0ea5e9' ),
			array( __( 'Open studio day', 'laghavi-addons-for-elementor' ), '22 10:00', '22 16:00', '', '#10b981' ),
			array( __( 'Monthly review', 'laghavi-addons-for-elementor' ), '27 14:00', '27 15:00', '', '#f59e0b' ),
		);
		foreach ( $set as $e ) {
			$out[] = array(
				'title'   => $e[0],
				'start'   => $ym . '-' . $e[1],
				'end'     => $ym . '-' . $e[2],
				'all_day' => $e[3],
				'color'   => $e[4],
				'details' => __( 'A short description of the event: what happens, who it is for and what to bring.', 'laghavi-addons-for-elementor' ),
			);
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_events', array( 'label' => __( 'Events', 'laghavi-addons-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Event', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'all_day',
			array(
				'label'        => __( 'All day', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$r->add_control(
			'start',
			array(
				'label'          => __( 'Starts', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array( 'time_24hr' => true ),
			)
		);
		$r->add_control(
			'end',
			array(
				'label'          => __( 'Ends', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array( 'time_24hr' => true ),
			)
		);
		$r->add_control(
			'details',
			array(
				'label'   => __( 'Details', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'place',
			array(
				'label'   => __( 'Place', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'color',
			array(
				'label'   => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#e2156b',
			)
		);
		$this->add_control(
			'events',
			array(
				'label'       => __( 'Events', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => self::sample_events(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_calendar', array( 'label' => __( 'Calendar', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'view',
			array(
				'label'   => __( 'Start with', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'month',
				'options' => array(
					'month' => __( 'Month', 'laghavi-addons-for-elementor' ),
					'list'  => __( 'List', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'phone_list',
			array(
				'label'        => __( 'Use the list on phones', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'switcher',
			array(
				'label'        => __( 'Month / List buttons', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'today_button',
			array(
				'label'        => __( '"Today" button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'start_month',
			array(
				'label'       => __( 'First month shown', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '2026-09',
				'description' => __( 'Year and month like 2026-09. Leave empty for this month.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'max_per_day',
			array(
				'label'   => __( 'Events shown per day', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 10,
				'default' => 3,
			)
		);
		$this->add_control(
			'link_text',
			array(
				'label'   => __( 'Link text in the pop-up', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'More details', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'no_events',
			array(
				'label'       => __( 'Text for a month without events', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No events this month.', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Calendar', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$colours = array(
			'bg'          => array( __( 'Background', 'laghavi-addons-for-elementor' ), '#ffffff', '--lgae-bg' ),
			'text'        => array( __( 'Text', 'laghavi-addons-for-elementor' ), '#1f2937', '--lgae-text' ),
			'border'      => array( __( 'Lines', 'laghavi-addons-for-elementor' ), '#e5e7eb', '--lgae-border' ),
			'head_bg'     => array( __( 'Day names background', 'laghavi-addons-for-elementor' ), '#f9fafb', '--lgae-head-bg' ),
			'other_month' => array( __( 'Days of other months', 'laghavi-addons-for-elementor' ), '#fafafa', '--lgae-other' ),
			'today_bg'    => array( __( 'Today', 'laghavi-addons-for-elementor' ), '#e2156b', '--lgae-today' ),
			'accent'      => array( __( 'Buttons', 'laghavi-addons-for-elementor' ), '#1b1449', '--lgae-accent' ),
		);
		foreach ( $colours as $k => $c ) {
			$this->add_control(
				$k,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'default'   => $c[1],
					'selectors' => array( '{{WRAPPER}} .lgae-event-calendar' => $c[2] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Month title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-event-calendar__title',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'event_type',
				'label'    => __( 'Event font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-event-calendar__event, {{WRAPPER}} .lgae-event-calendar__item-title',
			)
		);
		$this->add_responsive_control(
			'cell_height',
			array(
				'label'      => __( 'Day height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 50,
						'max' => 200,
					),
				),
				'default'    => array(
					'size' => 110,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-event-calendar' => '--lgae-cell-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 30 ) ),
				'default'    => array(
					'size' => 14,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-event-calendar' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * A saved date as "Y-m-d H:i", or '' if not a date.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	private static function clean_date( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/', $v, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return $m[1] . '-' . $m[2] . '-' . $m[3] . ' ' . ( isset( $m[4] ) ? $m[4] . ':' . $m[5] : '00:00' );
		}
		return '';
	}

	/**
	 * Output.
	 */
	protected function render() {
		global $wp_locale;
		$s      = $this->get_settings_for_display();
		$events = array();
		foreach ( (array) $s['events'] as $e ) {
			$start = self::clean_date( $e['start'] );
			if ( '' === $start ) {
				continue;
			}
			$end = self::clean_date( $e['end'] );
			if ( '' === $end || $end < $start ) {
				$end = $start;
			}
			$url      = ! empty( $e['link']['url'] ) ? esc_url( $e['link']['url'] ) : '';
			$events[] = array(
				'id'     => (string) $e['_id'],
				'title'  => wp_strip_all_tags( (string) $e['title'] ),
				'start'  => $start,
				'end'    => $end,
				'allDay' => 'yes' === $e['all_day'],
				'text'   => wp_strip_all_tags( (string) $e['details'] ),
				'place'  => wp_strip_all_tags( (string) $e['place'] ),
				'url'    => $url,
				'ext'    => $url && ! empty( $e['link']['is_external'] ),
				'color'  => sanitize_hex_color( $e['color'] ) ? sanitize_hex_color( $e['color'] ) : '#e2156b',
			);
		}
		usort(
			$events,
			function ( $a, $b ) {
				return strcmp( $a['start'], $b['start'] );
			}
		);
		$months = array();
		$short  = array();
		for ( $i = 1; $i <= 12; $i++ ) {
			$months[] = $wp_locale->get_month( $i );
		}
		for ( $i = 0; $i < 7; $i++ ) {
			$short[] = $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $i ) );
		}
		$first = preg_match( '/^\d{4}-\d{2}$/', trim( (string) $s['start_month'] ) ) ? trim( (string) $s['start_month'] ) : wp_date( 'Y-m' );
		$data  = array(
			'events'    => $events,
			'view'      => 'list' === $s['view'] ? 'list' : 'month',
			'phoneList' => 'yes' === $s['phone_list'],
			'month'     => $first,
			'today'     => wp_date( 'Y-m-d' ),
			'weekStart' => (int) get_option( 'start_of_week', 1 ),
			'locale'    => str_replace( '_', '-', get_locale() ),
			'months'    => $months,
			'days'      => $short,
			'perDay'    => max( 1, min( 10, absint( $s['max_per_day'] ) ) ),
			'i18n'      => array(
				/* translators: %s: number of events. */
				'more'     => __( '+%s more', 'laghavi-addons-for-elementor' ),
				'allDay'   => __( 'All day', 'laghavi-addons-for-elementor' ),
				'none'     => (string) $s['no_events'],
				'link'     => (string) $s['link_text'],
				'close'    => __( 'Close', 'laghavi-addons-for-elementor' ),
				/* translators: %s: date. */
				'eventsOn' => __( 'Events on %s', 'laghavi-addons-for-elementor' ),
			),
		);
		$uid   = 'lgae-ec-' . $this->get_id();

		echo '<div class="lgae-event-calendar" data-lgae="' . esc_attr( wp_json_encode( $data ) ) . '">';
		echo '<div class="lgae-event-calendar__top">';
		echo '<div class="lgae-event-calendar__nav">';
		echo '<button type="button" class="lgae-event-calendar__btn lgae-event-calendar__arrow" data-go="-1" aria-label="' . esc_attr__( 'Previous month', 'laghavi-addons-for-elementor' ) . '"><span aria-hidden="true">‹</span></button>';
		echo '<button type="button" class="lgae-event-calendar__btn lgae-event-calendar__arrow" data-go="1" aria-label="' . esc_attr__( 'Next month', 'laghavi-addons-for-elementor' ) . '"><span aria-hidden="true">›</span></button>';
		if ( 'yes' === $s['today_button'] ) {
			echo '<button type="button" class="lgae-event-calendar__btn" data-go="today">' . esc_html__( 'Today', 'laghavi-addons-for-elementor' ) . '</button>';
		}
		echo '</div>';
		echo '<h3 class="lgae-event-calendar__title" id="' . esc_attr( $uid ) . '-t" aria-live="polite"></h3>';
		if ( 'yes' === $s['switcher'] ) {
			echo '<div class="lgae-event-calendar__views" role="group" aria-label="' . esc_attr__( 'View', 'laghavi-addons-for-elementor' ) . '">';
			echo '<button type="button" class="lgae-event-calendar__btn" data-view="month" aria-pressed="false">' . esc_html__( 'Month', 'laghavi-addons-for-elementor' ) . '</button>';
			echo '<button type="button" class="lgae-event-calendar__btn" data-view="list" aria-pressed="false">' . esc_html__( 'List', 'laghavi-addons-for-elementor' ) . '</button>';
			echo '</div>';
		}
		echo '</div>';
		echo '<div class="lgae-event-calendar__view" aria-labelledby="' . esc_attr( $uid ) . '-t">';
		// Without the script: a plain list of the events.
		echo '<ul class="lgae-event-calendar__list">';
		foreach ( $events as $e ) {
			echo '<li class="lgae-event-calendar__item" style="--lgae-ev: ' . esc_attr( $e['color'] ) . '"><span class="lgae-event-calendar__item-title">' . esc_html( $e['title'] ) . '</span> <time datetime="' . esc_attr( str_replace( ' ', 'T', $e['start'] ) ) . '">' . esc_html( $e['start'] ) . '</time></li>';
		}
		echo '</ul></div>';
		echo '<dialog class="lgae-event-calendar__dialog" aria-labelledby="' . esc_attr( $uid ) . '-d"><div class="lgae-event-calendar__pop">';
		echo '<button type="button" class="lgae-event-calendar__close" aria-label="' . esc_attr__( 'Close', 'laghavi-addons-for-elementor' ) . '"><span aria-hidden="true">×</span></button>';
		echo '<h4 class="lgae-event-calendar__pop-title" id="' . esc_attr( $uid ) . '-d"></h4><div class="lgae-event-calendar__pop-body"></div>';
		echo '</div></dialog>';
		echo '</div>';
	}
}
