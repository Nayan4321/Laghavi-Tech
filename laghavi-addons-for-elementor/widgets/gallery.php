<?php
/**
 * Filterable Gallery: grid, masonry or justified rows, category filter buttons, hover overlays,
 * its own accessible lightbox (keyboard, swipe, captions) and a "load more" button.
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
 * Gallery widget.
 */
class LGAE_Widget_Gallery extends LGAE_Widget {

	const LGAE_KEY = 'gallery';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content: items ---------- */
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Images', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'caption',
			array(
				'label'   => __( 'Caption', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'cats',
			array(
				'label'       => __( 'Categories', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Nature, Travel', 'laghavi-addons-for-elementor' ),
				'description' => __( 'Separate several categories with commas. Each one becomes a filter button.', 'laghavi-addons-for-elementor' ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Custom link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'description' => __( 'Optional. When set, this image opens the link instead of the lightbox.', 'laghavi-addons-for-elementor' ),
			)
		);

		$items = array();
		$data  = array(
			array( 1, 'Mountains at sunset', 'Warm light over the far hills.', 'Mountains, Evening' ),
			array( 4, 'Green valley', 'Fresh grass after the rain.', 'Valleys' ),
			array( 2, 'Blue hills', 'Cool air and a clear sky.', 'Mountains' ),
			array( 6, 'Purple dusk', 'The sky turns violet.', 'Evening' ),
			array( 3, 'Desert dunes', 'Soft sand in the midday sun.', 'Deserts' ),
			array( 8, 'Lake at noon', 'Still water and blue light.', 'Valleys' ),
			array( 7, 'Red canyon', 'Deep colours at the end of the day.', 'Deserts, Evening' ),
			array( 5, 'Night hills', 'A full moon over quiet valleys.', 'Mountains, Evening' ),
		);
		foreach ( $data as $d ) {
			$items[] = array(
				'image'   => array( 'url' => LGAE_URL . 'assets/img/media-' . $d[0] . '.svg' ),
				'title'   => $d[1],
				'caption' => $d[2],
				'cats'    => $d[3],
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Images', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $items,
				'title_field' => '{{{ title || "' . esc_js( __( 'Image', 'laghavi-addons-for-elementor' ) ) . '" }}}',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image file size', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'medium_large',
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
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: layout ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'      => __( 'Even grid', 'laghavi-addons-for-elementor' ),
					'masonry'   => __( 'Masonry (columns)', 'laghavi-addons-for-elementor' ),
					'justified' => __( 'Justified rows', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 4,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-cols: {{VALUE}};' ),
				'condition'      => array( 'layout!' => 'justified' ),
			)
		);
		$this->add_responsive_control(
			'row_height',
			array(
				'label'          => __( 'Row height', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array(
					'px' => array(
						'min' => 60,
						'max' => 600,
					),
				),
				'default'        => array(
					'size' => 220,
					'unit' => 'px',
				),
				'mobile_default' => array(
					'size' => 130,
					'unit' => 'px',
				),
				'selectors'      => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-row-h: {{SIZE}}{{UNIT}};' ),
				'condition'      => array( 'layout' => 'justified' ),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => array(
					'1 / 1'  => __( 'Square', 'laghavi-addons-for-elementor' ),
					'4 / 3'  => __( 'Landscape 4:3', 'laghavi-addons-for-elementor' ),
					'3 / 2'  => __( 'Landscape 3:2', 'laghavi-addons-for-elementor' ),
					'16 / 9' => __( 'Wide 16:9', 'laghavi-addons-for-elementor' ),
					'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-for-elementor' ),
					'2 / 3'  => __( 'Tall 2:3', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-ratio: {{VALUE}};' ),
				'condition' => array( 'layout' => 'grid' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between images', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'hover',
			array(
				'label'     => __( 'Hover effect', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'fade',
				'separator' => 'before',
				'options'   => array(
					'fade'  => __( 'Shade with title in the middle', 'laghavi-addons-for-elementor' ),
					'slide' => __( 'Title slides up from the bottom', 'laghavi-addons-for-elementor' ),
					'zoom'  => __( 'Zoom only (no text)', 'laghavi-addons-for-elementor' ),
					'below' => __( 'Title always shown below', 'laghavi-addons-for-elementor' ),
					'none'  => __( 'None', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_caption',
			array(
				'label'        => __( 'Show caption', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'hover!' => array( 'zoom', 'none' ) ),
			)
		);
		$this->add_control(
			'show_icon',
			array(
				'label'        => __( 'Show magnifier icon', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'hover' => array( 'fade', 'slide' ) ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: filter ---------- */
		$this->start_controls_section( 'section_filter', array( 'label' => __( 'Filter buttons', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'show_filter',
			array(
				'label'        => __( 'Show filter buttons', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'all_label',
			array(
				'label'     => __( '"All" button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_control(
			'first_filter',
			array(
				'label'       => __( 'Category shown first', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Leave empty for all', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show number of images', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'filter_align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-gallery__filters' => 'justify-content: {{VALUE}};' ),
				'condition' => array( 'show_filter' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: click and lightbox ---------- */
		$this->start_controls_section( 'section_click', array( 'label' => __( 'Click and lightbox', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'click',
			array(
				'label'   => __( 'When an image is clicked', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lightbox',
				'options' => array(
					'lightbox' => __( 'Open it in a lightbox', 'laghavi-addons-for-elementor' ),
					'file'     => __( 'Open the image file', 'laghavi-addons-for-elementor' ),
					'none'     => __( 'Nothing', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'lb_caption',
			array(
				'label'        => __( 'Show title and caption in the lightbox', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'click' => 'lightbox' ),
			)
		);
		$this->add_control(
			'lb_counter',
			array(
				'label'        => __( 'Show image counter', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'click' => 'lightbox' ),
			)
		);
		$this->add_control(
			'lb_bg',
			array(
				'label'     => __( 'Lightbox background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(10,12,20,0.94)',
				'condition' => array( 'click' => 'lightbox' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: load more ---------- */
		$this->start_controls_section( 'section_more', array( 'label' => __( 'Load more', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'load_more',
			array(
				'label'        => __( 'Show a "load more" button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'initial',
			array(
				'label'     => __( 'Images shown at first', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'default'   => 6,
				'condition' => array( 'load_more' => 'yes' ),
			)
		);
		$this->add_control(
			'step',
			array(
				'label'     => __( 'Images added per click', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'default'   => 3,
				'condition' => array( 'load_more' => 'yes' ),
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load more', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'load_more' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: images ---------- */
		$this->start_controls_section(
			'section_item_style',
			array(
				'label' => __( 'Images', 'laghavi-addons-for-elementor' ),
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
					'size' => 10,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'item_shadow',
				'selector' => '{{WRAPPER}} .lgae-gallery__media',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'img_filter',
				'label'    => __( 'Image filter', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-gallery__img',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'img_filter_hover',
				'label'    => __( 'Image filter on hover', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-gallery__item:hover .lgae-gallery__img',
			)
		);
		$this->add_control(
			'overlay',
			array(
				'label'     => __( 'Shade colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,24,39,0.66)',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-shade: {{VALUE}};' ),
				'condition' => array( 'hover' => array( 'fade', 'slide' ) ),
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-gallery__title',
			)
		);
		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Caption colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-gallery__caption' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_type',
				'label'    => __( 'Caption font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-gallery__caption',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: filter buttons ---------- */
		$this->start_controls_section(
			'section_filter_style',
			array(
				'label'     => __( 'Filter buttons', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'filter_type',
				'selector' => '{{WRAPPER}} .lgae-gallery__filter',
			)
		);
		$this->add_control(
			'filter_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-f-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'filter_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#f3f4f6',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-f-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'filter_active_color',
			array(
				'label'     => __( 'Chosen text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-f-active: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'filter_active_bg',
			array(
				'label'     => __( 'Chosen background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-f-active-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'filter_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 40,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-f-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'filter_pad',
			array(
				'label'      => __( 'Inner space', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-gallery__filter:not(#lgae)' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'filter_space',
			array(
				'label'      => __( 'Space below the buttons', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 24,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-gallery__filters' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: load more ---------- */
		$this->start_controls_section(
			'section_more_style',
			array(
				'label'     => __( 'Load more button', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'load_more' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'more_type',
				'selector' => '{{WRAPPER}} .lgae-gallery__more',
			)
		);
		$this->add_control(
			'more_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-m-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'more_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-m-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'more_hover_bg',
			array(
				'label'     => __( 'Background on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-gallery' => '--lgae-m-hover: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Category names of one item.
	 *
	 * @param array $item Item.
	 * @return array slug => name
	 */
	private static function cats( $item ) {
		$out = array();
		foreach ( explode( ',', isset( $item['cats'] ) ? (string) $item['cats'] : '' ) as $c ) {
			$c = trim( $c );
			if ( '' !== $c ) {
				$out[ 'c-' . sanitize_title( $c ) ] = $c;
			}
		}
		return $out;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}
		$layout = in_array( $s['layout'], array( 'grid', 'masonry', 'justified' ), true ) ? $s['layout'] : 'grid';
		$hover  = in_array( $s['hover'], array( 'fade', 'slide', 'zoom', 'below', 'none' ), true ) ? $s['hover'] : 'fade';
		$size   = in_array( $s['image_size'], array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'medium_large';
		$tag    = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $s['title_tag'] : 'h3';
		$click  = in_array( $s['click'], array( 'lightbox', 'file', 'none' ), true ) ? $s['click'] : 'lightbox';

		$all_cats = array();
		$counts   = array();
		foreach ( $items as $item ) {
			foreach ( self::cats( $item ) as $slug => $name ) {
				$all_cats[ $slug ] = $name;
				$counts[ $slug ]   = isset( $counts[ $slug ] ) ? $counts[ $slug ] + 1 : 1;
			}
		}
		$first = '';
		if ( 'yes' === $s['show_filter'] && '' !== trim( (string) $s['first_filter'] ) ) {
			$slug  = 'c-' . sanitize_title( $s['first_filter'] );
			$first = isset( $all_cats[ $slug ] ) ? $slug : '';
		}
		$more = 'yes' === $s['load_more'];
		$opts = array(
			'lightbox' => 'lightbox' === $click,
			'caption'  => 'yes' === $s['lb_caption'],
			'counter'  => 'yes' === $s['lb_counter'],
			'bg'       => (string) $s['lb_bg'],
			'more'     => $more ? max( 1, (int) $s['initial'] ) : 0,
			'step'     => max( 1, (int) $s['step'] ),
			'first'    => $first,
			'i18n'     => array(
				'dialog' => __( 'Image viewer', 'laghavi-addons-for-elementor' ),
				'close'  => __( 'Close', 'laghavi-addons-for-elementor' ),
				'prev'   => __( 'Previous image', 'laghavi-addons-for-elementor' ),
				'next'   => __( 'Next image', 'laghavi-addons-for-elementor' ),
				/* translators: 1: image number, 2: number of images. */
				'count'  => __( '%1$s of %2$s', 'laghavi-addons-for-elementor' ),
			),
		);
		$uid  = 'lgae-gal-' . $this->get_id();
		$cls  = 'lgae-gallery lgae-gallery--' . $layout . ' lgae-gallery--hover-' . $hover;

		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '">';

		if ( 'yes' === $s['show_filter'] && $all_cats ) {
			echo '<div class="lgae-gallery__filters" role="group" aria-label="' . esc_attr__( 'Filter the gallery', 'laghavi-addons-for-elementor' ) . '">';
			$all_label = '' !== trim( (string) $s['all_label'] ) ? $s['all_label'] : __( 'All', 'laghavi-addons-for-elementor' );
			$buttons   = array( '*' => $all_label ) + $all_cats;
			foreach ( $buttons as $slug => $name ) {
				$on  = ( '' === $first && '*' === $slug ) || $first === $slug;
				$cnt = 'yes' === $s['show_count'] ? ( '*' === $slug ? count( $items ) : $counts[ $slug ] ) : 0;
				echo '<button type="button" class="lgae-gallery__filter" aria-controls="' . esc_attr( $uid ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '" data-filter="' . esc_attr( $slug ) . '">' . esc_html( $name );
				if ( $cnt ) {
					echo ' <span class="lgae-gallery__count">' . esc_html( (string) $cnt ) . '</span>';
				}
				echo '</button>';
			}
			echo '</div>';
		}

		echo '<div class="lgae-gallery__grid" id="' . esc_attr( $uid ) . '" aria-live="polite">';
		$shown = 0;
		foreach ( $items as $i => $item ) {
			$cats    = self::cats( $item );
			$title   = trim( (string) $item['title'] );
			$caption = 'yes' === $s['show_caption'] ? trim( (string) $item['caption'] ) : '';
			$id      = isset( $item['image']['id'] ) ? (int) $item['image']['id'] : 0;
			$url     = ! empty( $item['image']['url'] ) ? $item['image']['url'] : Utils::get_placeholder_image_src();
			$full    = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
			$full    = $full ? $full : $url;
			$ratio   = 1.5;
			$alt     = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
			$alt     = '' !== $alt ? $alt : $title;
			$img     = '';
			if ( $id ) {
				$src = wp_get_attachment_image_src( $id, $size );
				if ( $src && ! empty( $src[2] ) ) {
					$ratio = round( $src[1] / $src[2], 4 );
				}
				$img = wp_get_attachment_image(
					$id,
					$size,
					false,
					array(
						'class'   => 'lgae-gallery__img',
						'alt'     => $alt,
						'loading' => 'lazy',
					)
				);
			}
			if ( ! $img ) {
				$img = '<img class="lgae-gallery__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
			}
			$visible = ( '' === $first || isset( $cats[ $first ] ) );
			$hidden  = ! $visible || ( $more && $shown >= $opts['more'] );
			if ( $visible ) {
				++$shown;
			}

			$link_key = 'link_' . $i;
			$custom   = ! empty( $item['link']['url'] );
			if ( $custom ) {
				$this->add_link_attributes( $link_key, $item['link'] );
			} elseif ( 'none' !== $click ) {
				$this->add_render_attribute( $link_key, 'href', esc_url( $full ) );
			}
			if ( $custom || 'none' !== $click ) {
				$this->add_render_attribute( $link_key, 'class', 'lgae-gallery__link' );
				if ( ! $custom ) {
					// Keep Elementor's own lightbox away from our links.
					$this->add_render_attribute( $link_key, 'data-elementor-open-lightbox', 'no' );
				}
				if ( ! $custom && 'lightbox' === $click ) {
					$this->add_render_attribute( $link_key, 'data-lightbox', '1' );
					/* translators: %s: image title. */
					$this->add_render_attribute( $link_key, 'aria-label', '' !== $title ? sprintf( __( 'Open image: %s', 'laghavi-addons-for-elementor' ), $title ) : __( 'Open image', 'laghavi-addons-for-elementor' ) );
				} elseif ( '' !== $title ) {
					$this->add_render_attribute( $link_key, 'aria-label', $title );
				}
			}

			echo '<figure class="lgae-gallery__item elementor-repeater-item-' . esc_attr( $item['_id'] ) . ( $hidden ? ' is-hidden' : '' ) . '" data-cats="' . esc_attr( implode( ' ', array_keys( $cats ) ) ) . '" data-title="' . esc_attr( $title ) . '" data-caption="' . esc_attr( trim( (string) $item['caption'] ) ) . '" style="--lgae-r:' . esc_attr( (string) $ratio ) . '"' . ( $hidden ? ' hidden' : '' ) . '>';
			echo '<div class="lgae-gallery__media">';
			if ( $custom || 'none' !== $click ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo '<a ' . $this->get_render_attribute_string( $link_key ) . '>';
			}
			echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wp_get_attachment_image() or escaped above.
			if ( in_array( $hover, array( 'fade', 'slide' ), true ) ) {
				echo '<span class="lgae-gallery__overlay" aria-hidden="true">';
				if ( 'yes' === $s['show_icon'] ) {
					echo '<span class="lgae-gallery__icon"><svg viewBox="0 0 24 24" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15.5 15.5 21 21M10.5 7.5v6M7.5 10.5h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>';
				}
				if ( '' !== $title ) {
					echo '<span class="lgae-gallery__title">' . esc_html( $title ) . '</span>';
				}
				if ( '' !== $caption ) {
					echo '<span class="lgae-gallery__caption">' . esc_html( $caption ) . '</span>';
				}
				echo '</span>';
			}
			echo ( $custom || 'none' !== $click ) ? '</a>' : '';
			echo '</div>';
			if ( 'below' === $hover && ( '' !== $title || '' !== $caption ) ) {
				echo '<figcaption class="lgae-gallery__text">';
				if ( '' !== $title ) {
					echo '<' . esc_html( $tag ) . ' class="lgae-gallery__title">' . esc_html( $title ) . '</' . esc_html( $tag ) . '>';
				}
				if ( '' !== $caption ) {
					echo '<p class="lgae-gallery__caption">' . esc_html( $caption ) . '</p>';
				}
				echo '</figcaption>';
			}
			echo '</figure>';
		}
		echo '</div>';
		echo '<p class="lgae-gallery__empty" hidden>' . esc_html__( 'No images in this category.', 'laghavi-addons-for-elementor' ) . '</p>';
		if ( $more ) {
			$more_text = '' !== trim( (string) $s['more_text'] ) ? $s['more_text'] : __( 'Load more', 'laghavi-addons-for-elementor' );
			echo '<div class="lgae-gallery__more-wrap"><button type="button" class="lgae-gallery__more" aria-controls="' . esc_attr( $uid ) . '"' . ( $shown > $opts['more'] ? '' : ' hidden' ) . '>' . esc_html( $more_text ) . '</button></div>';
		}
		echo '</div>';
	}
}
