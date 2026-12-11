<?php
/**
 * Site Logo: the logo set in the Customizer (or an image you choose), linked to the home page.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Typography;

/**
 * Site Logo widget.
 */
class LGAE_Widget_Site_Logo extends LGAE_Widget {

	const LGAE_KEY = 'site-logo';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-site-logo';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_logo', array( 'label' => __( 'Logo', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Logo', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'site',
				'options' => array(
					'site'   => __( 'Site logo (from the Customizer)', 'laghavi-addons-for-elementor' ),
					'custom' => __( 'Choose an image', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'site_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Set the site logo in Appearance › Customise › Site Identity (or Elementor › Site Settings). Until then a sample logo is shown.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => array( 'source' => 'site' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => LGAE_URL . 'assets/img/site-logo.svg' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'source' => 'custom' ),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image file size', 'laghavi-addons-for-elementor' ),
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
			'link_to',
			array(
				'label'     => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'home',
				'options'   => array(
					'home'   => __( 'Home page', 'laghavi-addons-for-elementor' ),
					'custom' => __( 'Custom link', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'No link', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Custom link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'condition'   => array( 'link_to' => 'custom' ),
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'   => __( 'Caption (optional)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-site-logo' => 'align-items: {{VALUE}}; text-align: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_logo_style',
			array(
				'label' => __( 'Logo', 'laghavi-addons-for-elementor' ),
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
						'min' => 20,
						'max' => 600,
					),
				),
				'default'    => array(
					'size' => 180,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-site-logo__img' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'max_height',
			array(
				'label'      => __( 'Maximum height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 16,
						'max' => 300,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-site-logo__img' => 'max-height: {{SIZE}}{{UNIT}}; width: auto;' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'max' => 100 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-site-logo__img' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-site-logo__img',
			)
		);
		$this->start_controls_tabs( 'logo_tabs' );
		$this->start_controls_tab( 'logo_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'opacity',
			array(
				'label'     => __( 'Opacity', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'max'  => 1,
						'min'  => 0.1,
						'step' => 0.05,
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-site-logo__img' => 'opacity: {{SIZE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'filters',
				'selector' => '{{WRAPPER}} .lgae-site-logo__img',
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'logo_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'opacity_hover',
			array(
				'label'     => __( 'Opacity', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'max'  => 1,
						'min'  => 0.1,
						'step' => 0.05,
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-site-logo__link:hover .lgae-site-logo__img' => 'opacity: {{SIZE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'filters_hover',
				'selector' => '{{WRAPPER}} .lgae-site-logo__link:hover .lgae-site-logo__img',
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section(
			'section_caption_style',
			array(
				'label'     => __( 'Caption', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'caption!' => '' ),
			)
		);
		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-site-logo__caption' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_type',
				'selector' => '{{WRAPPER}} .lgae-site-logo__caption',
			)
		);
		$this->add_control(
			'caption_gap',
			array(
				'label'      => __( 'Space above', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-site-logo__caption' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Logo image markup.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function image( $s ) {
		$size = in_array( $s['image_size'], array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'full';
		$alt  = get_bloginfo( 'name' );
		$id   = 0;
		$url  = '';
		if ( 'custom' === $s['source'] ) {
			$id  = isset( $s['image']['id'] ) ? (int) $s['image']['id'] : 0;
			$url = isset( $s['image']['url'] ) ? $s['image']['url'] : '';
		} else {
			$id = (int) get_theme_mod( 'custom_logo' );
		}
		if ( $id ) {
			$img = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'class' => 'lgae-site-logo__img',
					'alt'   => get_post_meta( $id, '_wp_attachment_image_alt', true ) ? get_post_meta( $id, '_wp_attachment_image_alt', true ) : $alt,
				)
			);
			if ( $img ) {
				return $img;
			}
		}
		if ( '' === $url ) {
			$url = LGAE_URL . 'assets/img/site-logo.svg';
		}
		return '<img class="lgae-site-logo__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" width="200" height="48" />';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$link = '';
		if ( 'home' === $s['link_to'] ) {
			$this->add_render_attribute( 'link', 'href', esc_url( home_url( '/' ) ) );
			$this->add_render_attribute( 'link', 'rel', 'home' );
			$link = 'link';
		} elseif ( 'custom' === $s['link_to'] && ! empty( $s['link']['url'] ) ) {
			$this->add_link_attributes( 'link', $s['link'] );
			$link = 'link';
		}
		$tag = '' !== trim( (string) $s['caption'] ) ? 'figure' : 'div';
		echo '<' . esc_html( $tag ) . ' class="lgae-site-logo">';
		if ( $link ) {
			$this->add_render_attribute( 'link', 'class', 'lgae-site-logo__link' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
			echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>';
		}
		echo $this->image( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in image().
		if ( $link ) {
			echo '</a>';
		}
		if ( 'figure' === $tag ) {
			echo '<figcaption class="lgae-site-logo__caption">' . esc_html( $s['caption'] ) . '</figcaption>';
		}
		echo '</' . esc_html( $tag ) . '>';
	}
}
