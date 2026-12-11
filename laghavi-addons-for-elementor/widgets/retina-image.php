<?php
/**
 * Retina Image: an image with a separate double-size file for sharp screens (served with srcset), a link and a caption.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Css_Filter;
use Elementor\Utils;

/**
 * Retina Image widget.
 */
class LGAE_Widget_Retina_Image extends LGAE_Widget {

	const LGAE_KEY = 'retina-image';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_image', array( 'label' => __( 'Image', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'image',
			array(
				'label'   => __( 'Normal image (1x)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'image_2x',
			array(
				'label'       => __( 'Sharp-screen image (2x)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'The same picture at twice the width and height. Shown on retina and other high-density screens.', 'laghavi-addons-for-elementor' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Normal image file size', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'full',
				'options' => array(
					'thumbnail'    => __( 'Thumbnail', 'laghavi-addons-for-elementor' ),
					'medium'       => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'medium_large' => __( 'Medium large', 'laghavi-addons-for-elementor' ),
					'large'        => __( 'Large', 'laghavi-addons-for-elementor' ),
					'full'         => __( 'Full', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'alt',
			array(
				'label'       => __( 'Alternative text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave empty to use the alt text from the Media Library.', 'laghavi-addons-for-elementor' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'caption_source',
			array(
				'label'     => __( 'Caption', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => array(
					'none'       => __( 'None', 'laghavi-addons-for-elementor' ),
					'attachment' => __( 'From the Media Library', 'laghavi-addons-for-elementor' ),
					'custom'     => __( 'Custom', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'     => __( 'Caption text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'caption_source' => 'custom' ),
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
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-retina-image' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_image_style',
			array(
				'label' => __( 'Image', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 1200,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-retina-image__img' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Maximum width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 1200,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-retina-image__img' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'hover',
			array(
				'label'   => __( 'Hover effect', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none' => __( 'None', 'laghavi-addons-for-elementor' ),
					'zoom' => __( 'Zoom in', 'laghavi-addons-for-elementor' ),
					'lift' => __( 'Lift up', 'laghavi-addons-for-elementor' ),
					'fade' => __( 'Fade', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'border',
				'selector' => '{{WRAPPER}} .lgae-retina-image__frame',
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'max' => 200 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-retina-image__frame' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-retina-image__frame',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'filters',
				'selector' => '{{WRAPPER}} .lgae-retina-image__img',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_caption_style',
			array(
				'label'     => __( 'Caption', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'caption_source!' => 'none' ),
			)
		);
		$this->add_control(
			'caption_align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-retina-image__caption' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-retina-image__caption' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_type',
				'selector' => '{{WRAPPER}} .lgae-retina-image__caption',
			)
		);
		$this->add_control(
			'caption_gap',
			array(
				'label'      => __( 'Space above', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-retina-image__caption' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$size = in_array( $s['image_size'], array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'full';
		$id   = isset( $s['image']['id'] ) ? (int) $s['image']['id'] : 0;
		$src  = '';
		$w    = 0;
		$h    = 0;
		if ( $id ) {
			$img = wp_get_attachment_image_src( $id, $size );
			if ( $img ) {
				list( $src, $w, $h ) = $img;
			}
		}
		if ( '' === $src ) {
			$src = ! empty( $s['image']['url'] ) ? $s['image']['url'] : Utils::get_placeholder_image_src();
		}
		$id2  = isset( $s['image_2x']['id'] ) ? (int) $s['image_2x']['id'] : 0;
		$src2 = $id2 ? (string) wp_get_attachment_image_url( $id2, 'full' ) : '';
		if ( '' === $src2 && ! empty( $s['image_2x']['url'] ) ) {
			$src2 = $s['image_2x']['url'];
		}
		$alt = trim( (string) $s['alt'] );
		if ( '' === $alt && $id ) {
			$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		}
		$caption = '';
		if ( 'attachment' === $s['caption_source'] && $id ) {
			$caption = (string) wp_get_attachment_caption( $id );
		} elseif ( 'custom' === $s['caption_source'] ) {
			$caption = (string) $s['caption'];
		}
		$hover = in_array( $s['hover'], array( 'none', 'zoom', 'lift', 'fade' ), true ) ? $s['hover'] : 'none';

		$img = '<img class="lgae-retina-image__img" src="' . esc_url( $src ) . '"';
		if ( '' !== $src2 ) {
			$img .= ' srcset="' . esc_attr( esc_url( $src ) . ' 1x, ' . esc_url( $src2 ) . ' 2x' ) . '"';
		}
		if ( $w && $h ) {
			$img .= ' width="' . (int) $w . '" height="' . (int) $h . '"';
		}
		$img .= ' alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" />';

		$tag = '' !== trim( $caption ) ? 'figure' : 'div';
		echo '<' . esc_html( $tag ) . ' class="lgae-retina-image lgae-retina-image--hover-' . esc_attr( $hover ) . '">';
		$has_link = ! empty( $s['link']['url'] );
		if ( $has_link ) {
			$this->add_link_attributes( 'link', $s['link'] );
			$this->add_render_attribute( 'link', 'class', 'lgae-retina-image__frame' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
			echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>';
		} else {
			echo '<span class="lgae-retina-image__frame">';
		}
		echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		echo $has_link ? '</a>' : '</span>';
		if ( 'figure' === $tag ) {
			echo '<figcaption class="lgae-retina-image__caption">' . esc_html( $caption ) . '</figcaption>';
		}
		echo '</' . esc_html( $tag ) . '>';
	}
}
