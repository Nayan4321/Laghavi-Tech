<?php
/**
 * Image Scroll: a tall screenshot that scrolls inside a frame on hover (or with the mouse wheel),
 * with an optional device frame drawn in CSS (browser, laptop, tablet, phone).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;

/**
 * Image Scroll widget.
 */
class LGAE_Widget_Image_Scroll extends LGAE_Widget {

	const LGAE_KEY = 'image-scroll';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-scroll';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_image', array( 'label' => __( 'Image', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'image',
			array(
				'label'       => __( 'Tall image', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => LGAE_URL . 'assets/img/media-screenshot.svg' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'For example a full-page screenshot of a website.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'alt',
			array(
				'label'       => __( 'Image description (alt text)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Website screenshot', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$this->add_control(
			'device',
			array(
				'label'     => __( 'Device frame', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'browser',
				'separator' => 'before',
				'options'   => array(
					'none'    => __( 'None', 'laghavi-addons-for-elementor' ),
					'browser' => __( 'Browser window', 'laghavi-addons-for-elementor' ),
					'laptop'  => __( 'Laptop', 'laghavi-addons-for-elementor' ),
					'tablet'  => __( 'Tablet', 'laghavi-addons-for-elementor' ),
					'phone'   => __( 'Phone', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'direction',
			array(
				'label'   => __( 'Scroll direction', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'vertical',
				'options' => array(
					'vertical'   => __( 'Up and down', 'laghavi-addons-for-elementor' ),
					'horizontal' => __( 'Left and right', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'How it scrolls', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover'  => __( 'By itself on hover', 'laghavi-addons-for-elementor' ),
					'scroll' => __( 'With the mouse wheel or finger', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'reverse',
			array(
				'label'        => __( 'Start from the end', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'trigger' => 'hover' ),
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'     => __( 'Scroll time (seconds)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.5,
						'max'  => 20,
						'step' => 0.5,
					),
				),
				'default'   => array( 'size' => 4 ),
				'selectors' => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-time: {{SIZE}}s;' ),
				'condition' => array( 'trigger' => 'hover' ),
			)
		);
		$this->add_control(
			'hint',
			array(
				'label'        => __( 'Show a scroll hint icon', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: frame ---------- */
		$this->start_controls_section(
			'section_frame_style',
			array(
				'label' => __( 'Frame', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Visible height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 1000,
					),
				),
				'default'    => array(
					'size' => 420,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-h: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'device' => array( 'none', 'browser' ) ),
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Largest width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 160,
						'max' => 1600,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-max: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'margin-right: auto; margin-left: 0;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors' => array( '{{WRAPPER}} .lgae-image-scroll' => '{{VALUE}}' ),
			)
		);
		$this->add_control(
			'device_color',
			array(
				'label'     => __( 'Device colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-device: {{VALUE}};' ),
				'condition' => array( 'device!' => 'none' ),
			)
		);
		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Browser bar colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-bar: {{VALUE}};' ),
				'condition' => array( 'device' => 'browser' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 10,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'device' => array( 'none', 'browser' ) ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'           => 'shadow',
				'selector'       => '{{WRAPPER}} .lgae-image-scroll__device',
				'fields_options' => array(
					'box_shadow_type' => array( 'default' => 'yes' ),
					'box_shadow'      => array(
						'default' => array(
							'horizontal' => 0,
							'vertical'   => 18,
							'blur'       => 40,
							'spread'     => -12,
							'color'      => 'rgba(17,24,39,0.35)',
						),
					),
				),
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'img_filter',
				'selector' => '{{WRAPPER}} .lgae-image-scroll__img',
			)
		);
		$this->add_control(
			'hint_color',
			array(
				'label'     => __( 'Hint icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-hint: {{VALUE}};' ),
				'condition' => array( 'hint' => 'yes' ),
			)
		);
		$this->add_control(
			'hint_bg',
			array(
				'label'     => __( 'Hint background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,24,39,0.55)',
				'selectors' => array( '{{WRAPPER}} .lgae-image-scroll' => '--lgae-hint-bg: {{VALUE}};' ),
				'condition' => array( 'hint' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$device  = in_array( $s['device'], array( 'none', 'browser', 'laptop', 'tablet', 'phone' ), true ) ? $s['device'] : 'browser';
		$dir     = 'horizontal' === $s['direction'] ? 'horizontal' : 'vertical';
		$trigger = 'scroll' === $s['trigger'] ? 'scroll' : 'hover';
		$id      = isset( $s['image']['id'] ) ? (int) $s['image']['id'] : 0;
		$url     = ! empty( $s['image']['url'] ) ? $s['image']['url'] : '';
		if ( $id ) {
			$src = wp_get_attachment_image_url( $id, 'full' );
			$url = $src ? $src : $url;
		}
		if ( '' === $url ) {
			return;
		}
		$cls = 'lgae-image-scroll lgae-image-scroll--' . $dir . ' lgae-image-scroll--' . $trigger . ' lgae-image-scroll--' . $device;
		if ( 'hover' === $trigger && 'yes' === $s['reverse'] ) {
			$cls .= ' lgae-image-scroll--reverse';
		}
		$has_link = ! empty( $s['link']['url'] );
		if ( $has_link ) {
			$this->add_link_attributes( 'link', $s['link'] );
			$this->add_render_attribute( 'link', 'class', 'lgae-image-scroll__link' );
		}
		$alt = (string) $s['alt'];

		echo '<div class="' . esc_attr( $cls ) . '">';
		echo '<div class="lgae-image-scroll__device">';
		if ( 'scroll' === $trigger ) {
			echo '<div class="lgae-image-scroll__screen" tabindex="0" role="region" aria-label="' . esc_attr( '' !== $alt ? $alt : __( 'Scrolling image', 'laghavi-addons-for-elementor' ) ) . '">';
		} else {
			echo '<div class="lgae-image-scroll__screen"' . ( $has_link ? '' : ' tabindex="0"' ) . '>';
		}
		if ( $has_link ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
			echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>';
		}
		echo '<img class="lgae-image-scroll__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
		echo $has_link ? '</a>' : '';
		echo '</div>';
		if ( 'yes' === $s['hint'] ) {
			$path = 'vertical' === $dir ? 'M12 5v14M8 9l4-4 4 4M8 15l4 4 4-4' : 'M5 12h14M9 8l-4 4 4 4M15 8l4 4-4 4';
			echo '<span class="lgae-image-scroll__hint" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="' . esc_attr( $path ) . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
		}
		echo '</div></div>';
	}
}
