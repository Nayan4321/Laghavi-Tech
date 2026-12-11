<?php
/**
 * Image Banner: an image with a title, description and button on top, and a hover animation.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

/**
 * Banner widget.
 */
class LGAE_Widget_Banner extends LGAE_Widget {

	const LGAE_KEY = 'banner';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image-rollover';
	}

	/**
	 * Hover effects.
	 *
	 * @return array
	 */
	private static function effects() {
		return array(
			'zoom-in'   => __( 'Zoom in', 'laghavi-addons-for-elementor' ),
			'zoom-out'  => __( 'Zoom out', 'laghavi-addons-for-elementor' ),
			'shine'     => __( 'Shine', 'laghavi-addons-for-elementor' ),
			'slide-up'  => __( 'Slide up the text', 'laghavi-addons-for-elementor' ),
			'gradient'  => __( 'Colour fades in', 'laghavi-addons-for-elementor' ),
			'tilt'      => __( 'Tilt and zoom', 'laghavi-addons-for-elementor' ),
			'blur'      => __( 'Blur the image', 'laghavi-addons-for-elementor' ),
			'grayscale' => __( 'Grey to colour', 'laghavi-addons-for-elementor' ),
			'none'      => __( 'None', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_image', array( 'label' => __( 'Image', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAE_URL . 'assets/img/content-banner-1.svg' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image file size', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => array(
					'medium'       => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'medium_large' => __( 'Medium large', 'laghavi-addons-for-elementor' ),
					'large'        => __( 'Large', 'laghavi-addons-for-elementor' ),
					'full'         => __( 'Full', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 1000,
					),
					'vh' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 380,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-banner' => '--lgae-bn-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'     => __( 'Hover effect', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'zoom-in',
				'options'   => self::effects(),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_content', array( 'label' => __( 'Text and button', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'New season collection', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
				),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Description', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => __( 'Fresh designs for every room. Up to 30% off this week only.', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Shop now', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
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
			'link_box',
			array(
				'label'        => __( 'Link the whole banner', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'h_align',
			array(
				'label'     => __( 'Horizontal position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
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
				'separator' => 'before',
			)
		);
		$this->add_control(
			'v_align',
			array(
				'label'   => __( 'Vertical position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'bottom',
				'toggle'  => false,
				'options' => array(
					'top'    => array(
						'title' => __( 'Top', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
					'middle' => array(
						'title' => __( 'Middle', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-middle',
					),
					'bottom' => array(
						'title' => __( 'Bottom', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-bottom',
					),
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Banner', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'overlay',
			array(
				'label'     => __( 'Shade over the image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,13,51,0.55)',
				'selectors' => array( '{{WRAPPER}} .lgae-banner' => '--lgae-bn-shade: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'overlay_h',
			array(
				'label'     => __( 'Shade on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(226,21,107,0.7)',
				'selectors' => array( '{{WRAPPER}} .lgae-banner' => '--lgae-bn-shade-h: {{VALUE}};' ),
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
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-banner' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Space inside', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-banner__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'content_w',
			array(
				'label'      => __( 'Text width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 1000,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-banner__inner' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-banner',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-banner__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-banner__title',
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Description colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-banner__text' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_type',
				'label'    => __( 'Description font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-banner__text',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-banner__btn',
			)
		);
		$this->add_control(
			'btn_fg',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-banner' => '--lgae-bn-btn-fg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-banner' => '--lgae-bn-btn-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_fg_h',
			array(
				'label'     => __( 'Text colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-banner' => '--lgae-bn-btn-fg-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bg_h',
			array(
				'label'     => __( 'Background on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-banner' => '--lgae-bn-btn-bg-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-banner__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$effect = array_key_exists( $s['effect'], self::effects() ) ? $s['effect'] : 'zoom-in';
		$tag    = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div' ), true ) ? $s['title_tag'] : 'h3';
		$size   = in_array( $s['image_size'], array( 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'large';
		$h      = in_array( $s['h_align'], array( 'left', 'center', 'right' ), true ) ? $s['h_align'] : 'left';
		$v      = in_array( $s['v_align'], array( 'top', 'middle', 'bottom' ), true ) ? $s['v_align'] : 'bottom';
		$title  = trim( (string) $s['title'] );
		$url    = ! empty( $s['link']['url'] );
		$whole  = $url && 'yes' === $s['link_box'];
		if ( $url ) {
			$this->add_link_attributes( 'link', $s['link'] );
		}

		$img = '';
		$id  = isset( $s['image']['id'] ) ? (int) $s['image']['id'] : 0;
		if ( $id ) {
			$img = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'class'   => 'lgae-banner__img',
					'loading' => 'lazy',
				)
			);
		}
		if ( ! $img && ! empty( $s['image']['url'] ) ) {
			$img = '<img class="lgae-banner__img" src="' . esc_url( $s['image']['url'] ) . '" alt="" loading="lazy" />';
		}

		$cls = 'lgae-banner lgae-banner--fx-' . $effect . ' lgae-banner--h-' . $h . ' lgae-banner--v-' . $v . ( $whole ? ' lgae-banner--linked' : '' );
		echo '<div class="' . esc_attr( $cls ) . '">';
		echo '<div class="lgae-banner__media">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above / WordPress image markup.
		echo '<div class="lgae-banner__shade" aria-hidden="true"></div>';
		echo '<div class="lgae-banner__content"><div class="lgae-banner__inner">';
		if ( '' !== $title ) {
			echo '<' . esc_html( $tag ) . ' class="lgae-banner__title">';
			if ( $whole ) {
				echo '<a class="lgae-banner__link" ' . $this->get_render_attribute_string( 'link' ) . '>' . esc_html( $title ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attributes.
			} else {
				echo esc_html( $title );
			}
			echo '</' . esc_html( $tag ) . '>';
		}
		$text = trim( (string) $s['text'] );
		$btn  = trim( (string) $s['button_text'] );
		if ( '' !== $text || '' !== $btn ) {
			echo '<div class="lgae-banner__reveal"><div class="lgae-banner__reveal-inner">';
			if ( '' !== $text ) {
				echo '<p class="lgae-banner__text">' . esc_html( $text ) . '</p>';
			}
			if ( '' !== $btn ) {
				if ( $url && ! $whole ) {
					echo '<a class="lgae-banner__btn" ' . $this->get_render_attribute_string( 'link' ) . '>' . esc_html( $btn ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attributes.
				} else {
					echo '<span class="lgae-banner__btn">' . esc_html( $btn ) . '</span>';
				}
			}
			echo '</div></div>';
		}
		echo '</div></div></div>';
	}
}
