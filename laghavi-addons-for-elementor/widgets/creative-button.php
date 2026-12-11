<?php
/**
 * Creative Button: a button with an icon and one of many hover effects.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;

/**
 * Creative button widget.
 */
class LGAE_Widget_Creative_Button extends LGAE_Widget {

	const LGAE_KEY = 'creative-button';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-button';
	}

	/**
	 * Hover effects.
	 *
	 * @return array
	 */
	public static function effects() {
		return array(
			'none'        => __( 'Colour change only', 'laghavi-addons-for-elementor' ),
			'fill-left'   => __( 'Fill from the left', 'laghavi-addons-for-elementor' ),
			'fill-right'  => __( 'Fill from the right', 'laghavi-addons-for-elementor' ),
			'fill-up'     => __( 'Fill from the bottom', 'laghavi-addons-for-elementor' ),
			'shutter'     => __( 'Shutter from the centre', 'laghavi-addons-for-elementor' ),
			'diagonal'    => __( 'Diagonal sweep', 'laghavi-addons-for-elementor' ),
			'glow'        => __( 'Glow', 'laghavi-addons-for-elementor' ),
			'slide-icon'  => __( 'Slide in the icon', 'laghavi-addons-for-elementor' ),
			'border-draw' => __( 'Draw the border', 'laghavi-addons-for-elementor' ),
			'shine'       => __( 'Shine', 'laghavi-addons-for-elementor' ),
			'swap-text'   => __( 'Swap the text', 'laghavi-addons-for-elementor' ),
			'lift'        => __( 'Lift with shadow', 'laghavi-addons-for-elementor' ),
			'pulse'       => __( 'Pulse ring', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_button', array( 'label' => __( 'Button', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Get started', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'default'     => array( 'url' => '#' ),
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Hover effect', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fill-left',
				'options' => self::effects(),
			)
		);
		$this->add_control(
			'hover_text',
			array(
				'label'       => __( 'Text on hover', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Let’s go', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'condition'   => array( 'effect' => 'swap-text' ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-arrow-right',
					'library' => 'fa-solid',
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon_pos',
			array(
				'label'   => __( 'Icon position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'after',
				'toggle'  => false,
				'options' => array(
					'before' => array(
						'title' => __( 'Before the text', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'after'  => array(
						'title' => __( 'After the text', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
			)
		);
		$this->add_control(
			'icon_gap',
			array(
				'label'      => __( 'Space next to the icon', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'default'    => array(
					'size' => 10,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'size',
			array(
				'label'     => __( 'Size', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'md',
				'options'   => array(
					'xs' => __( 'Extra small', 'laghavi-addons-for-elementor' ),
					'sm' => __( 'Small', 'laghavi-addons-for-elementor' ),
					'md' => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'lg' => __( 'Large', 'laghavi-addons-for-elementor' ),
					'xl' => __( 'Extra large', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'        => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'default'      => 'center',
				'options'      => array(
					'left'    => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => __( 'Full width', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'prefix_class' => 'lgae-cb%s-align-',
			)
		);
		$this->add_control(
			'css_id',
			array(
				'label'       => __( 'Button ID', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional, for tracking or anchor links. Letters, numbers, dashes and underscores only.', 'laghavi-addons-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-creative-button__btn',
			)
		);
		$this->start_controls_tabs( 'tabs_colors' );
		$this->start_controls_tab( 'tab_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'fg',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-fg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1b1449',
				'selectors' => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bd',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-bd: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'fg_h',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-fg-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bg_h',
			array(
				'label'     => __( 'Background / fill colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-bg-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bd_h',
			array(
				'label'     => __( 'Border / line colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-bd-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'glow',
			array(
				'label'     => __( 'Glow / ring colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-glow: {{VALUE}};' ),
				'condition' => array( 'effect' => array( 'glow', 'pulse' ) ),
			)
		);
		$this->add_control(
			'speed',
			array(
				'label'      => __( 'Effect speed', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'ms' ),
				'range'      => array(
					'ms' => array(
						'min'  => 100,
						'max'  => 2000,
						'step' => 50,
					),
				),
				'default'    => array(
					'size' => 400,
					'unit' => 'ms',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-speed: {{SIZE}}ms;' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'border_w',
			array(
				'label'      => __( 'Border width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 10 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-bw: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 8,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-creative-button__btn' => '--lgae-cb-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-creative-button__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 6,
						'max' => 60,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-creative-button__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-creative-button__btn',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$effect = array_key_exists( $s['effect'], self::effects() ) ? $s['effect'] : 'none';
		$size   = in_array( $s['size'], array( 'xs', 'sm', 'md', 'lg', 'xl' ), true ) ? $s['size'] : 'md';
		$pos    = 'before' === $s['icon_pos'] ? 'before' : 'after';
		$icon   = Icons_Manager::try_get_icon_html( $s['icon'], array( 'aria-hidden' => 'true' ) );
		$text   = (string) $s['text'];

		$this->add_render_attribute( 'btn', 'class', array( 'lgae-creative-button__btn', 'lgae-creative-button--' . $effect, 'lgae-creative-button--' . $size, 'lgae-creative-button--icon-' . $pos ) );
		$id = isset( $s['css_id'] ) ? sanitize_html_class( $s['css_id'] ) : '';
		if ( '' !== $id ) {
			$this->add_render_attribute( 'btn', 'id', $id );
		}
		$tag = 'span';
		if ( ! empty( $s['link']['url'] ) ) {
			$this->add_link_attributes( 'btn', $s['link'] );
			$tag = 'a';
		}

		$label = '<span class="lgae-creative-button__label">' . esc_html( $text ) . '</span>';
		if ( 'swap-text' === $effect ) {
			$hover = '' !== trim( (string) $s['hover_text'] ) ? $s['hover_text'] : $text;
			$label = '<span class="lgae-creative-button__label">' . esc_html( $text ) . '</span><span class="lgae-creative-button__label lgae-creative-button__label--hover" aria-hidden="true">' . esc_html( $hover ) . '</span>';
		}
		$icon_html = $icon ? '<span class="lgae-creative-button__icon">' . $icon . '</span>' : '';

		echo '<div class="lgae-creative-button">';
		echo '<' . esc_html( $tag ) . ' ' . $this->get_render_attribute_string( 'btn' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attributes.
		echo '<span class="lgae-creative-button__inner">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup from Elementor; label escaped above.
		echo ( 'before' === $pos ? $icon_html : '' ) . '<span class="lgae-creative-button__text">' . $label . '</span>' . ( 'after' === $pos ? $icon_html : '' );
		echo '</span></' . esc_html( $tag ) . '></div>';
	}
}
