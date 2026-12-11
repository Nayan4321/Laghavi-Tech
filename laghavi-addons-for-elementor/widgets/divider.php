<?php
/**
 * Divider: a separator line in several styles with optional text, icon or image in the middle.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

/**
 * Divider widget.
 */
class LGAE_Widget_Divider extends LGAE_Widget {

	const LGAE_KEY = 'divider';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-divider';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_line', array( 'label' => __( 'Divider', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'style',
			array(
				'label'   => __( 'Line style', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'gradient',
				'options' => array(
					'solid'    => __( 'Solid', 'laghavi-addons-for-elementor' ),
					'dashed'   => __( 'Dashed', 'laghavi-addons-for-elementor' ),
					'dotted'   => __( 'Dotted', 'laghavi-addons-for-elementor' ),
					'double'   => __( 'Double', 'laghavi-addons-for-elementor' ),
					'gradient' => __( 'Gradient', 'laghavi-addons-for-elementor' ),
					'fade'     => __( 'Fading ends', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'content',
			array(
				'label'   => __( 'In the middle', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => array(
					'none'  => __( 'Nothing', 'laghavi-addons-for-elementor' ),
					'text'  => __( 'Text', 'laghavi-addons-for-elementor' ),
					'icon'  => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'image' => __( 'Image', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'     => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Our story', 'laghavi-addons-for-elementor' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'content' => 'text' ),
			)
		);
		$this->add_control(
			'text_tag',
			array(
				'label'     => __( 'Text HTML tag', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'span',
				'options'   => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'span' => 'span',
					'p'    => 'p',
				),
				'condition' => array( 'content' => 'text' ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'condition' => array( 'content' => 'icon' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'content' => 'image' ),
			)
		);
		$this->add_control(
			'position',
			array(
				'label'     => __( 'Position of the middle part', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'toggle'    => false,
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
				'condition' => array( 'content!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array(
						'min' => 5,
						'max' => 100,
					),
					'px' => array(
						'min' => 20,
						'max' => 1600,
					),
				),
				'default'    => array(
					'size' => 100,
					'unit' => '%',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider' => '--lgae-dv-width: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => array(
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
					'left'   => '0 auto 0 0',
					'center' => '0 auto',
					'right'  => '0 0 0 auto',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-divider' => 'margin: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'space',
			array(
				'label'      => __( 'Space above and below', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 200 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider' => 'padding-block: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_line_style',
			array(
				'label' => __( 'Line', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-divider' => '--lgae-dv-c1: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'color2',
			array(
				'label'     => __( 'Second colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5b3df5',
				'selectors' => array( '{{WRAPPER}} .lgae-divider' => '--lgae-dv-c2: {{VALUE}};' ),
				'condition' => array( 'style' => 'gradient' ),
			)
		);
		$this->add_control(
			'weight',
			array(
				'label'      => __( 'Thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 20,
					),
				),
				'default'    => array(
					'size' => 3,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider' => '--lgae-dv-weight: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'rounded',
			array(
				'label'        => __( 'Round ends', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'selectors'    => array( '{{WRAPPER}} .lgae-divider' => '--lgae-dv-round: 20px;' ),
				'condition'    => array( 'style' => array( 'solid', 'gradient', 'fade' ) ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space around the middle part', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 100 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider' => '--lgae-dv-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'content!' => 'none' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_mid_style',
			array(
				'label'     => __( 'Middle part', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'content!' => 'none' ),
			)
		);
		$this->add_control(
			'mid_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-divider__mid' => 'color: {{VALUE}};' ),
				'condition' => array( 'content' => array( 'text', 'icon' ) ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'text_type',
				'label'     => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgae-divider__text',
				'condition' => array( 'content' => 'text' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 120,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'content' => 'icon' ),
			)
		);
		$this->add_responsive_control(
			'image_w',
			array(
				'label'      => __( 'Image width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 400,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider__image img' => 'width: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'content' => 'image' ),
			)
		);
		$this->add_control(
			'mid_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-divider__mid' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'mid_padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider__mid' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'mid_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'max' => 100 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-divider__mid' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'mid_border',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-divider__mid' => 'border: 2px solid {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$style   = in_array( $s['style'], array( 'solid', 'dashed', 'dotted', 'double', 'gradient', 'fade' ), true ) ? $s['style'] : 'solid';
		$content = in_array( $s['content'], array( 'none', 'text', 'icon', 'image' ), true ) ? $s['content'] : 'none';
		$pos     = in_array( $s['position'], array( 'left', 'center', 'right' ), true ) ? $s['position'] : 'center';

		$mid = '';
		if ( 'text' === $content && '' !== trim( (string) $s['text'] ) ) {
			$tag = in_array( $s['text_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'span', 'p' ), true ) ? $s['text_tag'] : 'span';
			$mid = '<' . $tag . ' class="lgae-divider__mid lgae-divider__text">' . esc_html( $s['text'] ) . '</' . $tag . '>';
		} elseif ( 'icon' === $content ) {
			$icon = Icons_Manager::try_get_icon_html( $s['icon'], array( 'aria-hidden' => 'true' ) );
			$mid  = $icon ? '<span class="lgae-divider__mid lgae-divider__icon">' . $icon . '</span>' : '';
		} elseif ( 'image' === $content && ! empty( $s['image']['url'] ) ) {
			$id  = isset( $s['image']['id'] ) ? (int) $s['image']['id'] : 0;
			$img = $id ? wp_get_attachment_image( $id, 'thumbnail', false, array( 'loading' => 'lazy' ) ) : '';
			$img = $img ? $img : '<img src="' . esc_url( $s['image']['url'] ) . '" alt="" loading="lazy" />';
			$mid = '<span class="lgae-divider__mid lgae-divider__image">' . $img . '</span>';
		}

		$cls = 'lgae-divider lgae-divider--' . $style . ( $mid ? ' lgae-divider--pos-' . $pos : '' );
		// A plain divider is decorative for screen readers; with text it is read as a separator label.
		echo '<div class="' . esc_attr( $cls ) . '"' . ( $mid && 'text' === $content ? '' : ' role="separator"' ) . '>';
		echo '<span class="lgae-divider__line lgae-divider__line--start" aria-hidden="true"></span>';
		if ( $mid ) {
			echo $mid; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above; $tag is from a fixed list.
			echo '<span class="lgae-divider__line lgae-divider__line--end" aria-hidden="true"></span>';
		}
		echo '</div>';
	}
}
