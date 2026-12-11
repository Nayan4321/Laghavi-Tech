<?php
/**
 * Featured Image: the featured image of the current post, with size, shape, link, caption and a fallback image.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Typography;
use Elementor\Utils;

/**
 * Featured Image widget.
 */
class LGAEP_Widget_Featured_Image extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'featured-image';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-featured-image';
	}

	/**
	 * Registered image sizes.
	 *
	 * @return array
	 */
	private static function sizes() {
		$out = array();
		foreach ( get_intermediate_image_sizes() as $size ) {
			$out[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}
		$out['full'] = __( 'Full size', 'laghavi-addons-pro-for-elementor' );
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_image', array( 'label' => __( 'Image', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'size',
			array(
				'label'   => __( 'Image size', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => self::sizes(),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'   => __( 'Shape', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''     => __( 'As uploaded', 'laghavi-addons-pro-for-elementor' ),
					'16-9' => __( 'Wide (16:9)', 'laghavi-addons-pro-for-elementor' ),
					'21-9' => __( 'Banner (21:9)', 'laghavi-addons-pro-for-elementor' ),
					'3-2'  => __( 'Photo (3:2)', 'laghavi-addons-pro-for-elementor' ),
					'4-3'  => __( 'Classic (4:3)', 'laghavi-addons-pro-for-elementor' ),
					'1-1'  => __( 'Square (1:1)', 'laghavi-addons-pro-for-elementor' ),
					'3-4'  => __( 'Portrait (3:4)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'position',
			array(
				'label'     => __( 'Focus point', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center center',
				'options'   => array(
					'center center' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
					'center top'    => __( 'Top', 'laghavi-addons-pro-for-elementor' ),
					'center bottom' => __( 'Bottom', 'laghavi-addons-pro-for-elementor' ),
					'left center'   => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
					'right center'  => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-featured-image img' => 'object-position: {{VALUE}};' ),
				'condition' => array( 'ratio!' => '' ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none' => __( 'None', 'laghavi-addons-pro-for-elementor' ),
					'post' => __( 'The post', 'laghavi-addons-pro-for-elementor' ),
					'file' => __( 'The full-size image', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'        => __( 'Show the caption', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'fallback',
			array(
				'label'       => __( 'Image when the post has none', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Leave empty to show nothing.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => '' ),
				'separator'   => 'before',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgaep-featured-image' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array(
						'min' => 10,
						'max' => 100,
					),
					'px' => array(
						'min' => 50,
						'max' => 1600,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-featured-image__frame' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-featured-image__frame' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgaep-featured-image__frame',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'filters',
				'selector' => '{{WRAPPER}} .lgaep-featured-image img',
			)
		);
		$this->add_control(
			'zoom',
			array(
				'label'        => __( 'Zoom a little on hover', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'prefix_class' => 'lgaep-featured-image--zoom-',
			)
		);
		$this->add_control(
			'caption_heading',
			array(
				'label'     => __( 'Caption', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'caption' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'caption_typo',
				'selector'  => '{{WRAPPER}} .lgaep-featured-image__caption',
				'condition' => array( 'caption' => 'yes' ),
			)
		);
		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Caption colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-featured-image__caption' => 'color: {{VALUE}};' ),
				'condition' => array( 'caption' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$post  = $this->post();
		$size  = array_key_exists( (string) $s['size'], self::sizes() ) ? (string) $s['size'] : 'large';
		$thumb = $post ? (int) get_post_thumbnail_id( $post ) : 0;
		$alt   = $post ? get_the_title( $post ) : '';
		$img   = '';
		$file  = '';
		$cap   = '';
		$attrs = array(
			'class'   => 'lgaep-featured-image__img',
			'loading' => 'eager',
		);
		if ( $thumb ) {
			$img  = wp_get_attachment_image( $thumb, $size, false, $attrs );
			$file = (string) wp_get_attachment_image_url( $thumb, 'full' );
			$cap  = (string) wp_get_attachment_caption( $thumb );
		} elseif ( ! empty( $s['fallback']['id'] ) ) {
			$img  = wp_get_attachment_image( (int) $s['fallback']['id'], $size, false, $attrs );
			$file = (string) wp_get_attachment_image_url( (int) $s['fallback']['id'], 'full' );
		} elseif ( ! empty( $s['fallback']['url'] ) ) {
			$img  = '<img class="lgaep-featured-image__img" src="' . esc_url( $s['fallback']['url'] ) . '" alt="' . esc_attr( $alt ) . '" />';
			$file = $s['fallback']['url'];
		} elseif ( $this->designing() ) {
			$img = '<img class="lgaep-featured-image__img" src="' . esc_url( Utils::get_placeholder_image_src() ) . '" alt="" />';
		}
		if ( '' === $img ) {
			return;
		}
		$ratio = preg_match( '/^\d+-\d+$/', (string) $s['ratio'] ) ? (string) $s['ratio'] : '';
		$frame = '<span class="lgaep-featured-image__frame' . ( $ratio ? ' lgaep-featured-image__frame--ratio" style="aspect-ratio:' . esc_attr( str_replace( '-', ' / ', $ratio ) ) : '' ) . '">' . $img . '</span>';
		if ( 'post' === $s['link'] && $post ) {
			$frame = '<a href="' . esc_url( get_permalink( $post ) ) . '" aria-label="' . esc_attr( $alt ) . '">' . $frame . '</a>';
		} elseif ( 'file' === $s['link'] && '' !== $file ) {
			$frame = '<a href="' . esc_url( $file ) . '" data-elementor-open-lightbox="yes">' . $frame . '</a>';
		}
		$caption = 'yes' === $s['caption'] && '' !== $cap ? '<figcaption class="lgaep-featured-image__caption">' . esc_html( $cap ) . '</figcaption>' : '';
		echo '<figure class="lgaep-featured-image">' . $frame . $caption . '</figure>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts and core image markup.
	}
}
