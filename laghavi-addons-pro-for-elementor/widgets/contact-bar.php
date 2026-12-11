<?php
/**
 * Contact and Alert Bar: a bar at the top or bottom of the page with a message, buttons, an optional
 * countdown and a close button that is remembered.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Repeater;

require_once __DIR__ . '/parts/marketing-helpers.php';

/**
 * Contact and Alert Bar widget.
 */
class LGAEP_Widget_Contact_Bar extends LGAE_Widget {

	const LGAE_KEY = 'contact-bar';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-alert';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_bar', array( 'label' => __( 'Bar', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon before the message', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'gift',
				'options' => array( '' => __( 'None', 'laghavi-addons-pro-for-elementor' ) ) + LGAEP_Marketing_Icons::names(),
			)
		);
		$this->add_control(
			'message',
			array(
				'label'       => __( 'Message', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'default'     => __( 'Summer sale: 20% off everything with the code SUN20.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'You can use <strong>bold</strong> and links.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Shop now', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'type',
			array(
				'label'   => __( 'Link type', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'link',
				'options' => array(
					'link'     => __( 'Web address', 'laghavi-addons-pro-for-elementor' ),
					'phone'    => __( 'Phone call', 'laghavi-addons-pro-for-elementor' ),
					'whatsapp' => 'WhatsApp',
					'email'    => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'     => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'default'   => array( 'url' => '#' ),
				'condition' => array( 'type' => 'link' ),
			)
		);
		$r->add_control(
			'value',
			array(
				'label'     => __( 'Number or email', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'type!' => 'link' ),
			)
		);
		$r->add_control(
			'style',
			array(
				'label'   => __( 'Look', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'solid',
				'options' => array(
					'solid'   => __( 'Filled', 'laghavi-addons-pro-for-elementor' ),
					'outline' => __( 'Outline', 'laghavi-addons-pro-for-elementor' ),
					'text'    => __( 'Text link', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'buttons',
			array(
				'label'       => __( 'Buttons', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'text'  => __( 'Shop now', 'laghavi-addons-pro-for-elementor' ),
						'type'  => 'link',
						'link'  => array( 'url' => '#' ),
						'style' => 'solid',
					),
				),
				'title_field' => '{{{ text }}}',
			)
		);
		$this->add_control(
			'countdown',
			array(
				'label'        => __( 'Countdown', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'end',
			array(
				'label'       => __( 'Ends at', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::DATE_TIME,
				'default'     => gmdate( 'Y-m-d H:i', time() + 3 * DAY_IN_SECONDS ),
				'description' => __( 'In the site’s time zone.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'countdown' => 'yes' ),
			)
		);
		$this->add_control(
			'expired',
			array(
				'label'     => __( 'When it ends', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'hide',
				'options'   => array(
					'hide'    => __( 'Hide the bar', 'laghavi-addons-pro-for-elementor' ),
					'message' => __( 'Show a message instead', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'countdown' => 'yes' ),
			)
		);
		$this->add_control(
			'expired_text',
			array(
				'label'     => __( 'Message after the end', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'This offer has ended.', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array(
					'countdown' => 'yes',
					'expired'   => 'message',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_place', array( 'label' => __( 'Position and closing', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'position',
			array(
				'label'   => __( 'Position', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => __( 'Fixed to the top of the window', 'laghavi-addons-pro-for-elementor' ),
					'bottom' => __( 'Fixed to the bottom of the window', 'laghavi-addons-pro-for-elementor' ),
					'inline' => __( 'Where the widget is placed', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'push',
			array(
				'label'        => __( 'Push the page down (no overlap)', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'position' => 'top' ),
			)
		);
		$this->add_control(
			'dismiss',
			array(
				'label'        => __( 'Close button', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'remember',
			array(
				'label'       => __( 'Keep it closed for (days)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 365,
				'default'     => 7,
				'description' => __( '0 = only until the next page.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'dismiss' => 'yes' ),
			)
		);
		$this->add_control(
			'delay',
			array(
				'label'       => __( 'Show after (seconds)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 120,
				'default'     => 0,
				'condition'   => array( 'position!' => 'inline' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Bar', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'bar_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .lgaep-cbar',
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-cbar' => '--lgaep-cbar-text: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'msg_type',
				'label'    => __( 'Message font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-cbar__msg',
			)
		);
		$this->add_responsive_control(
			'pad_y',
			array(
				'label'      => __( 'Height (space above and below)', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 10,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-cbar' => '--lgaep-cbar-pad: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Button colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-cbar' => '--lgaep-cbar-btn: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'btn_text',
			array(
				'label'     => __( 'Button text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-cbar' => '--lgaep-cbar-btn-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'timer_bg',
			array(
				'label'     => __( 'Countdown box colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-cbar' => '--lgaep-cbar-timer: {{VALUE}};' ),
				'condition' => array( 'countdown' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$pos     = in_array( $s['position'], array( 'top', 'bottom', 'inline' ), true ) ? $s['position'] : 'top';
		$editor  = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$end_ts  = 0;
		if ( 'yes' === $s['countdown'] && ! empty( $s['end'] ) ) {
			$d = date_create_immutable( (string) $s['end'], wp_timezone() );
			if ( $d ) {
				$end_ts = $d->getTimestamp();
			}
		}
		$expired = $end_ts && $end_ts <= time();
		if ( $expired && 'hide' === $s['expired'] && ! $editor ) {
			return;
		}
		$cls = array( 'lgaep-cbar', 'lgaep-cbar--' . $pos );
		if ( 'top' === $pos && 'yes' === $s['push'] ) {
			$cls[] = 'lgaep-cbar--push';
		}
		$data = array(
			'id'       => $this->get_id(),
			'end'      => $end_ts ? $end_ts * 1000 : 0,
			'expired'  => 'message' === $s['expired'] ? 'message' : 'hide',
			'remember' => 'yes' === $s['dismiss'] ? max( 0, (int) $s['remember'] ) : -1,
			'delay'    => 'inline' === $pos ? 0 : max( 0, (int) $s['delay'] ),
		);
		$hidden = ( 'inline' !== $pos && ! $editor ) ? ' hidden' : '';
		echo '<div class="' . esc_attr( implode( ' ', $cls ) ) . '" data-bar="' . esc_attr( wp_json_encode( $data ) ) . '" role="region" aria-label="' . esc_attr__( 'Announcement', 'laghavi-addons-pro-for-elementor' ) . '"' . $hidden . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $hidden is a fixed string.
		echo '<div class="lgaep-cbar__inner">';
		if ( '' !== (string) $s['icon'] ) {
			echo '<span class="lgaep-cbar__icon">' . LGAEP_Marketing_Icons::svg( $s['icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		$allowed = array(
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'br'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
		echo '<p class="lgaep-cbar__msg">' . wp_kses( (string) $s['message'], $allowed ) . '</p>';
		if ( $end_ts ) {
			echo '<p class="lgaep-cbar__ended"' . ( $expired ? '' : ' hidden' ) . '>' . esc_html( $s['expired_text'] ) . '</p>';
			echo '<div class="lgaep-cbar__timer" role="timer" aria-live="off"' . ( $expired ? ' hidden' : '' ) . '>';
			$units = array(
				'd' => __( 'days', 'laghavi-addons-pro-for-elementor' ),
				'h' => __( 'hrs', 'laghavi-addons-pro-for-elementor' ),
				'm' => __( 'min', 'laghavi-addons-pro-for-elementor' ),
				's' => __( 'sec', 'laghavi-addons-pro-for-elementor' ),
			);
			$left  = max( 0, $end_ts - time() );
			$vals  = array(
				'd' => floor( $left / 86400 ),
				'h' => floor( $left % 86400 / 3600 ),
				'm' => floor( $left % 3600 / 60 ),
				's' => $left % 60,
			);
			foreach ( $units as $k => $label ) {
				echo '<span class="lgaep-cbar__unit"><b data-u="' . esc_attr( $k ) . '">' . esc_html( str_pad( (string) $vals[ $k ], 2, '0', STR_PAD_LEFT ) ) . '</b><small>' . esc_html( $label ) . '</small></span>';
			}
			echo '</div>';
		}
		$buttons = isset( $s['buttons'] ) && is_array( $s['buttons'] ) ? $s['buttons'] : array();
		if ( $buttons ) {
			echo '<div class="lgaep-cbar__btns">';
			foreach ( $buttons as $i => $b ) {
				$style = in_array( $b['style'], array( 'solid', 'outline', 'text' ), true ) ? $b['style'] : 'solid';
				$key   = 'btn_' . $i;
				$this->add_render_attribute( $key, 'class', array( 'lgaep-cbar__btn', 'lgaep-cbar__btn--' . $style, 'elementor-repeater-item-' . $b['_id'] ) );
				if ( 'link' === $b['type'] ) {
					if ( empty( $b['link']['url'] ) ) {
						continue;
					}
					$this->add_link_attributes( $key, $b['link'] );
				} else {
					$url = LGAEP_Marketing_Icons::contact_url( $b['type'], $b['value'] );
					if ( '' === $url ) {
						continue;
					}
					$this->add_render_attribute( $key, 'href', esc_url( $url ) );
				}
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $b['text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
			}
			echo '</div>';
		}
		echo '</div>';
		if ( 'yes' === $s['dismiss'] ) {
			echo '<button type="button" class="lgaep-cbar__close" aria-label="' . esc_attr__( 'Close this message', 'laghavi-addons-pro-for-elementor' ) . '">' . LGAEP_Marketing_Icons::svg( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</div>';
	}
}
