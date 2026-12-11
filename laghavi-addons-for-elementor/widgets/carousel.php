<?php
/**
 * Media Carousel: slides of images (with caption and link) or saved Elementor templates.
 * Effects: slide, fade and a 3D "media wheel" (coverflow). Own lightweight slider, no library.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Repeater;
use Elementor\Utils;

/**
 * Carousel widget.
 */
class LGAE_Widget_Carousel extends LGAE_Widget {

	const LGAE_KEY = 'carousel';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-media-carousel';
	}

	/**
	 * Saved Elementor templates for the "template" slide type.
	 *
	 * @return array id => title
	 */
	public static function saved_templates() {
		$out   = array( '' => __( '– Choose a template –', 'laghavi-addons-for-elementor' ) );
		$posts = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $p ) {
			$out[ (string) $p->ID ] = $p->post_title ? $p->post_title : '#' . $p->ID;
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content: slides ---------- */
		$this->start_controls_section( 'section_slides', array( 'label' => __( 'Slides', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'source',
			array(
				'label'   => __( 'Slide content', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'image',
				'options' => array(
					'image'    => __( 'Image', 'laghavi-addons-for-elementor' ),
					'template' => __( 'Saved template', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'source' => 'image' ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'source' => 'image' ),
			)
		);
		$r->add_control(
			'caption',
			array(
				'label'     => __( 'Caption', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'rows'      => 2,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'source' => 'image' ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'condition'   => array( 'source' => 'image' ),
			)
		);
		$r->add_control(
			'template',
			array(
				'label'       => __( 'Template', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => self::saved_templates(),
				'default'     => '',
				'label_block' => true,
				'description' => __( 'Save a section as a template first (Templates > Saved Templates).', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'source' => 'template' ),
			)
		);

		$slides = array();
		$names  = array(
			array( 'Mountains at sunset', 'Warm light over the far hills.' ),
			array( 'Blue hills', 'Cool air and a clear sky.' ),
			array( 'Desert dunes', 'Soft sand in the midday sun.' ),
			array( 'Night hills', 'A full moon over quiet valleys.' ),
			array( 'Red canyon', 'Deep colours at the end of the day.' ),
		);
		foreach ( array( 1, 2, 3, 5, 7 ) as $k => $n ) {
			$slides[] = array(
				'source'  => 'image',
				'image'   => array( 'url' => LGAE_URL . 'assets/img/media-' . $n . '.svg' ),
				'title'   => $names[ $k ][0],
				'caption' => $names[ $k ][1],
			);
		}
		$this->add_control(
			'slides',
			array(
				'label'       => __( 'Slides', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $slides,
				'title_field' => '{{{ "template" === source ? "' . esc_js( __( 'Template', 'laghavi-addons-for-elementor' ) ) . '" + ( template ? " #" + template : "" ) : ( title || "' . esc_js( __( 'Image', 'laghavi-addons-for-elementor' ) ) . '" ) }}}',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image file size', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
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
			'ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '3 / 2',
				'options'   => array(
					'auto'   => __( 'Original', 'laghavi-addons-for-elementor' ),
					'1 / 1'  => __( 'Square', 'laghavi-addons-for-elementor' ),
					'4 / 3'  => __( 'Landscape 4:3', 'laghavi-addons-for-elementor' ),
					'3 / 2'  => __( 'Landscape 3:2', 'laghavi-addons-for-elementor' ),
					'16 / 9' => __( 'Wide 16:9', 'laghavi-addons-for-elementor' ),
					'21 / 9' => __( 'Extra wide 21:9', 'laghavi-addons-for-elementor' ),
					'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-for-elementor' ),
					'5 / 2'  => __( 'Logo strip 5:2', 'laghavi-addons-for-elementor' ),
				),
				'render_type' => 'template', // Read in render(): keep it in the front-end settings.
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-ratio: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'fit',
			array(
				'label'     => __( 'Image fit', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Fill the frame (crop)', 'laghavi-addons-for-elementor' ),
					'contain' => __( 'Show the whole image', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-fit: {{VALUE}};' ),
				'condition' => array( 'ratio!' => 'auto' ),
			)
		);
		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show title', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_caption',
			array(
				'label'        => __( 'Show caption', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'text_place',
			array(
				'label'   => __( 'Text position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'over',
				'options' => array(
					'below' => __( 'Below the image', 'laghavi-addons-for-elementor' ),
					'over'  => __( 'Over the image (bottom)', 'laghavi-addons-for-elementor' ),
					'hover' => __( 'Over the image, on hover', 'laghavi-addons-for-elementor' ),
				),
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
					'p'   => 'p',
				),
			)
		);
		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Name for screen readers', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Image carousel', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();

		/* ---------- Content: slider settings ---------- */
		$this->start_controls_section( 'section_slider', array( 'label' => __( 'Slider', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Effect', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slide',
				'options' => array(
					'slide'     => __( 'Slide', 'laghavi-addons-for-elementor' ),
					'fade'      => __( 'Fade', 'laghavi-addons-for-elementor' ),
					'coverflow' => __( 'Media wheel (3D)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'per_view',
			array(
				'label'          => __( 'Slides in view', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'step'           => 0.1,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'description'    => __( 'Use a decimal such as 1.2 to show a peek of the next slide.', 'laghavi-addons-for-elementor' ),
				'selectors'      => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-spv: {{VALUE}};' ),
				'condition'      => array( 'effect' => 'slide' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between slides', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'effect' => 'slide' ),
			)
		);
		$this->add_responsive_control(
			'wheel_width',
			array(
				'label'          => __( 'Front slide width', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( '%' ),
				'range'          => array(
					'%' => array(
						'min' => 20,
						'max' => 100,
					),
				),
				'default'        => array(
					'size' => 46,
					'unit' => '%',
				),
				'tablet_default' => array(
					'size' => 60,
					'unit' => '%',
				),
				'mobile_default' => array(
					'size' => 78,
					'unit' => '%',
				),
				'selectors'      => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-wheel-w: {{SIZE}}%;' ),
				'condition'      => array( 'effect' => 'coverflow' ),
			)
		);
		$this->add_control(
			'wheel_rotate',
			array(
				'label'     => __( 'Side slide turn (degrees)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 75,
					),
				),
				'default'   => array( 'size' => 40 ),
				'condition' => array( 'effect' => 'coverflow' ),
			)
		);
		$this->add_control(
			'wheel_depth',
			array(
				'label'     => __( 'Side slide depth', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 600,
					),
				),
				'default'   => array( 'size' => 180 ),
				'condition' => array( 'effect' => 'coverflow' ),
			)
		);
		$this->add_control(
			'wheel_spread',
			array(
				'label'     => __( 'Side slide spread (%)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 20,
						'max' => 100,
					),
				),
				'default'   => array( 'size' => 55 ),
				'condition' => array( 'effect' => 'coverflow' ),
			)
		);
		$this->add_control(
			'wheel_fade',
			array(
				'label'        => __( 'Darken side slides', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'effect' => 'coverflow' ),
			)
		);
		$this->add_control(
			'speed',
			array(
				'label'     => __( 'Transition time (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'max'       => 3000,
				'step'      => 50,
				'default'   => 500,
				'separator' => 'before',
				'render_type' => 'template', // Read in render(): keep it in the front-end settings.
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-speed: {{VALUE}}ms;' ),
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop (go back to the start)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'delay',
			array(
				'label'     => __( 'Time on each slide (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'max'       => 20000,
				'step'      => 250,
				'default'   => 4000,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);
		$this->add_control(
			'pause_hover',
			array(
				'label'        => __( 'Pause on hover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);
		$this->add_control(
			'pause_button',
			array(
				'label'        => __( 'Show pause button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Lets visitors stop the movement (recommended for accessibility).', 'laghavi-addons-for-elementor' ),
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);
		$this->add_control(
			'arrows',
			array(
				'label'        => __( 'Arrows', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'dots',
			array(
				'label'        => __( 'Dots', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'drag',
			array(
				'label'        => __( 'Drag with the mouse', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Swiping on touch screens always works.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: slides ---------- */
		$this->start_controls_section(
			'section_slide_style',
			array(
				'label' => __( 'Slides', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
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
					'size' => 14,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'slide_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-slide-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'slide_pad',
			array(
				'label'      => __( 'Inner space', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-carousel__figure' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'slide_shadow',
				'selector' => '{{WRAPPER}} .lgae-carousel__figure',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'img_filter',
				'label'    => __( 'Image filter', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-carousel__img',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'img_filter_hover',
				'label'    => __( 'Image filter on hover', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-carousel__figure:hover .lgae-carousel__img',
			)
		);
		$this->add_control(
			'hover_zoom',
			array(
				'label'        => __( 'Zoom image on hover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Title and caption', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Shade behind the text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,24,39,0.72)',
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-shade: {{VALUE}};' ),
				'condition' => array( 'text_place!' => 'below' ),
			)
		);
		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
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
				'selectors' => array( '{{WRAPPER}} .lgae-carousel__text' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-carousel__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-carousel__title',
			)
		);
		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Caption colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-carousel__caption' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_type',
				'label'    => __( 'Caption font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-carousel__caption',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: arrows and dots ---------- */
		$this->start_controls_section(
			'section_nav_style',
			array(
				'label' => __( 'Arrows and dots', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'arrow_place',
			array(
				'label'   => __( 'Arrow position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'inside',
				'options' => array(
					'inside'  => __( 'On the slides', 'laghavi-addons-for-elementor' ),
					'outside' => __( 'Outside the slides', 'laghavi-addons-for-elementor' ),
					'below'   => __( 'Below, next to the dots', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'arrow_size',
			array(
				'label'      => __( 'Arrow button size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 24,
						'max' => 80,
					),
				),
				'default'    => array(
					'size' => 44,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-arrow: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Arrow colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-arrow-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Arrow background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-arrow-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_hover_color',
			array(
				'label'     => __( 'Arrow colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-arrow-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_hover_bg',
			array(
				'label'     => __( 'Arrow background on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-arrow-hover-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'dot_size',
			array(
				'label'      => __( 'Dot size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 4,
						'max' => 24,
					),
				),
				'default'    => array(
					'size' => 10,
					'unit' => 'px',
				),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-dot: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'dot_color',
			array(
				'label'     => __( 'Dot colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d1d5db',
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-dot-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'dot_active',
			array(
				'label'     => __( 'Current dot colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-dot-active: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'nav_gap',
			array(
				'label'      => __( 'Space above the dots', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 18,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-carousel' => '--lgae-nav-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Image markup.
	 *
	 * @param array  $slide Slide.
	 * @param string $size  Image size.
	 * @param bool   $lazy  Lazy load.
	 * @return string
	 */
	private function image( $slide, $size, $lazy ) {
		$alt = '';
		$id  = isset( $slide['image']['id'] ) ? (int) $slide['image']['id'] : 0;
		if ( $id ) {
			$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		}
		if ( '' === $alt && ! empty( $slide['title'] ) ) {
			$alt = $slide['title'];
		}
		$attr = array(
			'class'   => 'lgae-carousel__img',
			'alt'     => $alt,
			'loading' => $lazy ? 'lazy' : 'eager',
		);
		if ( $id ) {
			$img = wp_get_attachment_image( $id, $size, false, $attr );
			if ( $img ) {
				return $img;
			}
		}
		$url = ! empty( $slide['image']['url'] ) ? $slide['image']['url'] : Utils::get_placeholder_image_src();
		return '<img class="lgae-carousel__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="' . ( $lazy ? 'lazy' : 'eager' ) . '" />';
	}

	/**
	 * Saved template content (guarded against a template that holds this carousel again).
	 *
	 * @param int $id Template id.
	 * @return string
	 */
	private function template_html( $id ) {
		static $depth = 0;
		if ( ! $id || $depth > 2 || 'elementor_library' !== get_post_type( $id ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}
		if ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'edit_post', $id ) ) {
			return '';
		}
		++$depth;
		$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
		--$depth;
		return (string) $html;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$slides = isset( $s['slides'] ) && is_array( $s['slides'] ) ? $s['slides'] : array();
		if ( ! $slides ) {
			return;
		}
		$effect = in_array( $s['effect'], array( 'slide', 'fade', 'coverflow' ), true ) ? $s['effect'] : 'slide';
		$size   = in_array( $s['image_size'], array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'large';
		$tag    = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['title_tag'] : 'h3';
		$place  = in_array( $s['text_place'], array( 'below', 'over', 'hover' ), true ) ? $s['text_place'] : 'over';
		$arrows = in_array( $s['arrow_place'], array( 'inside', 'outside', 'below' ), true ) ? $s['arrow_place'] : 'inside';
		$count  = count( $slides );
		$opts   = array(
			'effect'   => $effect,
			'loop'     => 'yes' === $s['loop'],
			'autoplay' => 'yes' === $s['autoplay'] ? max( 1000, (int) $s['delay'] ) : 0,
			'hover'    => 'yes' === $s['pause_hover'],
			'speed'    => max( 100, (int) $s['speed'] ),
			'drag'     => 'yes' === $s['drag'],
			'rotate'   => isset( $s['wheel_rotate']['size'] ) ? (float) $s['wheel_rotate']['size'] : 40,
			'depth'    => isset( $s['wheel_depth']['size'] ) ? (float) $s['wheel_depth']['size'] : 180,
			'spread'   => isset( $s['wheel_spread']['size'] ) ? (float) $s['wheel_spread']['size'] : 55,
			'shade'    => 'yes' === $s['wheel_fade'],
		);
		$cls    = 'lgae-carousel lgae-carousel--' . $effect . ' lgae-carousel--text-' . $place . ' lgae-carousel--arrows-' . $arrows;
		if ( 'auto' === $s['ratio'] ) {
			$cls .= ' lgae-carousel--natural';
		}
		if ( 'yes' === $s['hover_zoom'] ) {
			$cls .= ' lgae-carousel--zoom';
		}
		$label = '' !== trim( (string) $s['aria_label'] ) ? $s['aria_label'] : __( 'Carousel', 'laghavi-addons-for-elementor' );
		$uid   = 'lgae-car-' . $this->get_id();

		echo '<div class="' . esc_attr( $cls ) . '" role="region" aria-roledescription="' . esc_attr__( 'carousel', 'laghavi-addons-for-elementor' ) . '" aria-label="' . esc_attr( $label ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		echo '<div class="lgae-carousel__stage">';
		echo '<div class="lgae-carousel__track" id="' . esc_attr( $uid ) . '" aria-live="' . ( $opts['autoplay'] ? 'off' : 'polite' ) . '">';
		foreach ( $slides as $i => $slide ) {
			/* translators: 1: slide number, 2: number of slides. */
			$slide_label = sprintf( __( '%1$d of %2$d', 'laghavi-addons-for-elementor' ), $i + 1, $count );
			echo '<div class="lgae-carousel__slide elementor-repeater-item-' . esc_attr( $slide['_id'] ) . '" role="group" aria-roledescription="' . esc_attr__( 'slide', 'laghavi-addons-for-elementor' ) . '" aria-label="' . esc_attr( $slide_label ) . '" data-index="' . esc_attr( $i ) . '">';
			if ( 'template' === $slide['source'] ) {
				echo '<div class="lgae-carousel__figure lgae-carousel__figure--template">';
				$html = $this->template_html( (int) $slide['template'] );
				if ( '' === $html && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
					echo '<p class="lgae-carousel__empty">' . esc_html__( 'Choose a saved template for this slide.', 'laghavi-addons-for-elementor' ) . '</p>';
				}
				echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds the template markup.
				echo '</div></div>';
				continue;
			}
			$link_key = 'link_' . $i;
			$has_link = ! empty( $slide['link']['url'] );
			if ( $has_link ) {
				$this->add_link_attributes( $link_key, $slide['link'] );
				$this->add_render_attribute( $link_key, 'class', 'lgae-carousel__link' );
			}
			$title   = 'yes' === $s['show_title'] ? trim( (string) $slide['title'] ) : '';
			$caption = 'yes' === $s['show_caption'] ? trim( (string) $slide['caption'] ) : '';
			echo '<figure class="lgae-carousel__figure">';
			echo '<div class="lgae-carousel__media">';
			if ( $has_link ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo '<a ' . $this->get_render_attribute_string( $link_key ) . ( '' === $title ? '' : ' aria-label="' . esc_attr( $title ) . '"' ) . '>';
			}
			echo $this->image( $slide, $size, $i > 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in image().
			echo $has_link ? '</a>' : '';
			echo '</div>';
			if ( '' !== $title || '' !== $caption ) {
				echo '<figcaption class="lgae-carousel__text">';
				if ( '' !== $title ) {
					echo '<' . esc_html( $tag ) . ' class="lgae-carousel__title">' . esc_html( $title ) . '</' . esc_html( $tag ) . '>';
				}
				if ( '' !== $caption ) {
					echo '<p class="lgae-carousel__caption">' . esc_html( $caption ) . '</p>';
				}
				echo '</figcaption>';
			}
			echo '</figure></div>';
		}
		echo '</div>';
		$nav_arrows = 'yes' === $s['arrows'] && $count > 1;
		$prev       = '<button type="button" class="lgae-carousel__arrow lgae-carousel__arrow--prev" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Previous slide', 'laghavi-addons-for-elementor' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
		$next       = '<button type="button" class="lgae-carousel__arrow lgae-carousel__arrow--next" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Next slide', 'laghavi-addons-for-elementor' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
		if ( $nav_arrows && 'below' !== $arrows ) {
			echo $prev . $next; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup with escaped attributes.
		}
		echo '</div>';
		$show_pause = $opts['autoplay'] && 'yes' === $s['pause_button'];
		$show_dots  = 'yes' === $s['dots'] && $count > 1;
		$below      = $nav_arrows && 'below' === $arrows;
		if ( $show_dots || $show_pause || $below ) {
			echo '<div class="lgae-carousel__nav">';
			if ( $show_pause ) {
				echo '<button type="button" class="lgae-carousel__pause" aria-pressed="false" aria-label="' . esc_attr__( 'Pause the carousel', 'laghavi-addons-for-elementor' ) . '" data-play="' . esc_attr__( 'Play the carousel', 'laghavi-addons-for-elementor' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path class="lgae-carousel__i-pause" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/><path class="lgae-carousel__i-play" d="M8 5l11 7-11 7z"/></svg></button>';
			}
			if ( $below ) {
				echo $prev; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup with escaped attributes.
			}
			if ( $show_dots ) {
				/* translators: %d: slide number. */
				$dot_label = __( 'Go to slide %d', 'laghavi-addons-for-elementor' );
				echo '<div class="lgae-carousel__dots" aria-label="' . esc_attr__( 'Choose a slide', 'laghavi-addons-for-elementor' ) . '" role="group" data-label="' . esc_attr( $dot_label ) . '"></div>';
			}
			if ( $below ) {
				echo $next; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup with escaped attributes.
			}
			echo '</div>';
		}
		echo '</div>';
	}
}
