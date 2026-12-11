<?php
/**
 * Post Grid: posts of any public type as a grid, masonry, list or cards with the image on the left,
 * with a category filter and numbered pages or a "Load more" button.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/extensions/posts-requests.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

/**
 * Post Grid widget.
 */
class LGAE_Widget_Post_Grid extends LGAE_Widget {

	const LGAE_KEY = 'post-grid';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-posts-grid';
	}

	/**
	 * The output depends on the posts, so Elementor must not cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Allowed values.
	 *
	 * @return array
	 */
	private static function layouts() {
		return array(
			'grid'    => __( 'Grid', 'laghavi-addons-for-elementor' ),
			'masonry' => __( 'Masonry', 'laghavi-addons-for-elementor' ),
			'side'    => __( 'Cards with image on the left', 'laghavi-addons-for-elementor' ),
			'list'    => __( 'List', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		LGAE_Posts_Requests::add_query_controls( $this, 6 );

		/* ---------- Layout ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => self::layouts(),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-cols: {{VALUE}};' ),
				'condition'      => array( 'layout!' => 'list' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between posts', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 28,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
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
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Post parts ---------- */
		$this->start_controls_section( 'section_parts', array( 'label' => __( 'Post parts', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'show_image',
			array(
				'label'        => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image file size', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium_large',
				'options'   => array(
					'thumbnail'    => __( 'Thumbnail', 'laghavi-addons-for-elementor' ),
					'medium'       => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'medium_large' => __( 'Medium large', 'laghavi-addons-for-elementor' ),
					'large'        => __( 'Large', 'laghavi-addons-for-elementor' ),
					'full'         => __( 'Full', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'image_ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16 / 10',
				'options'   => array(
					'1 / 1'   => __( 'Square', 'laghavi-addons-for-elementor' ),
					'4 / 3'   => '4:3',
					'16 / 10' => '16:10',
					'16 / 9'  => '16:9',
					'3 / 4'   => __( 'Portrait 3:4', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-ratio: {{VALUE}};' ),
				'condition' => array(
					'show_image' => 'yes',
					'layout!'    => 'masonry',
				),
			)
		);
		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => __( 'Image width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 15,
						'max' => 60,
					),
				),
				'default'    => array(
					'size' => 40,
					'unit' => '%',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-thumb-w: {{SIZE}}%;' ),
				'condition'  => array(
					'show_image' => 'yes',
					'layout'     => array( 'side', 'list' ),
				),
			)
		);
		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
					'p'   => 'p',
				),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);
		$this->add_control(
			'excerpt_length',
			array(
				'label'       => __( 'Excerpt length (words)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 200,
				'default'     => 18,
				'description' => __( '0 hides the excerpt.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'meta',
			array(
				'label'       => __( 'Details to show', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'date', 'author', 'category' ),
				'options'     => array(
					'date'     => __( 'Date', 'laghavi-addons-for-elementor' ),
					'author'   => __( 'Author', 'laghavi-addons-for-elementor' ),
					'category' => __( 'Category', 'laghavi-addons-for-elementor' ),
					'comments' => __( 'Comments', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'category_style',
			array(
				'label'     => __( 'Category style', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'badge',
				'options'   => array(
					'badge'  => __( 'Badge above the title', 'laghavi-addons-for-elementor' ),
					'inline' => __( 'With the other details', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'meta' => 'category' ),
			)
		);
		$this->add_control(
			'meta_position',
			array(
				'label'   => __( 'Details position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'below',
				'options' => array(
					'above' => __( 'Above the title', 'laghavi-addons-for-elementor' ),
					'below' => __( 'Below the title', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_more',
			array(
				'label'        => __( 'Read more link', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Read more text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Read more', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_more' => 'yes' ),
			)
		);
		$this->add_control(
			'new_tab',
			array(
				'label'        => __( 'Open posts in a new tab', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'Text when nothing is found', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No posts found.', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Filter and pages ---------- */
		$this->start_controls_section( 'section_paging', array( 'label' => __( 'Filter and pages', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'show_filter',
			array(
				'label'        => __( 'Category filter buttons', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'filter_tax',
			array(
				'label'     => __( 'Filter by', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => LGAE_Posts_Requests::taxonomies(),
				'condition' => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_control(
			'filter_all',
			array(
				'label'     => __( '"All" button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_control(
			'filter_max',
			array(
				'label'     => __( 'Most buttons', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 30,
				'default'   => 8,
				'condition' => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_control(
			'pagination',
			array(
				'label'     => __( 'More posts', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => array(
					'none'    => __( 'None', 'laghavi-addons-for-elementor' ),
					'numbers' => __( 'Page numbers', 'laghavi-addons-for-elementor' ),
					'more'    => __( '"Load more" button', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'more_button',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load more', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'pagination' => 'more' ),
			)
		);
		$this->add_control(
			'max_pages',
			array(
				'label'       => __( 'Most pages', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 100,
				'default'     => 0,
				'description' => __( '0 for no limit.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'pagination!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			'pager_align',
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
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-bar-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->register_style_controls();
	}

	/**
	 * Style tab.
	 */
	private function register_style_controls() {
		/* ---------- Card ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-card-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'card_pad',
			array(
				'label'      => __( 'Text padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-grid__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .lgae-post-grid__item',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .lgae-post-grid__item',
			)
		);
		$this->add_control(
			'hover_lift',
			array(
				'label'        => __( 'Lift and zoom on hover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Title, details and excerpt', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid__title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_hover',
			array(
				'label'     => __( 'Title colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid__title a:hover, {{WRAPPER}} .lgae-post-grid__title a:focus' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-grid__title',
			)
		);
		$this->add_control(
			'meta_color',
			array(
				'label'     => __( 'Details colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid__meta, {{WRAPPER}} .lgae-post-grid__meta a' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'meta_type',
				'label'    => __( 'Details font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-grid__meta',
			)
		);
		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Category badge background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-badge-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Category badge text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-badge-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'excerpt_color',
			array(
				'label'     => __( 'Excerpt colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid__excerpt' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'excerpt_type',
				'label'    => __( 'Excerpt font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-grid__excerpt',
			)
		);
		$this->add_control(
			'more_color',
			array(
				'label'     => __( 'Read more colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-accent: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'more_type',
				'label'    => __( 'Read more font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-grid__link',
			)
		);
		$this->end_controls_section();

		/* ---------- Filter and pages ---------- */
		$this->start_controls_section(
			'section_bar_style',
			array(
				'label' => __( 'Filter buttons and pages', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bar_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-grid__filter button, {{WRAPPER}} .lgae-post-grid__pages a, {{WRAPPER}} .lgae-post-grid__pages span, {{WRAPPER}} .lgae-post-grid__load',
			)
		);
		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-bar-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bar_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#f3f4f6',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-bar-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bar_active_color',
			array(
				'label'     => __( 'Active / hover text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-bar-active-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bar_active_bg',
			array(
				'label'     => __( 'Active / hover background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1b1449',
				'selectors' => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-bar-active-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bar_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 999,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-grid' => '--lgae-bar-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Terms offered as filter buttons.
	 *
	 * @param array $s Settings.
	 * @return WP_Term[]
	 */
	private function filter_terms( $s ) {
		if ( empty( $s['show_filter'] ) ) {
			return array();
		}
		$tax  = isset( $s['filter_tax'] ) && taxonomy_exists( $s['filter_tax'] ) ? $s['filter_tax'] : 'category';
		$max  = isset( $s['filter_max'] ) ? max( 1, min( 30, absint( $s['filter_max'] ) ) ) : 8;
		$arg  = array(
			'taxonomy'   => $tax,
			'hide_empty' => true,
			'number'     => $max,
			'orderby'    => 'count',
			'order'      => 'DESC',
		);
		$cats = LGAE_Posts_Requests::ids( isset( $s['q_categories'] ) ? $s['q_categories'] : array() );
		if ( 'category' === $tax && $cats && 'post' === $s['post_type'] ) {
			$arg['include'] = $cats;
			$arg['orderby'] = 'include';
		}
		$terms = get_terms( $arg );
		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * Settings with the current post filled in.
	 *
	 * @param int $cur Post being viewed.
	 * @return array
	 */
	private function query_settings( $cur ) {
		$s                  = $this->get_settings_for_display();
		$s['_lgae_current'] = $cur;
		return $s;
	}

	/**
	 * One page of posts as HTML, for the REST route.
	 *
	 * @param int $page Page.
	 * @param int $term Filter term (0 for all).
	 * @param int $cur  Post being viewed.
	 * @return array|null html, page, pages; null for a term that is not one of the filter buttons.
	 */
	public function lgae_page( $page, $term, $cur ) {
		$s = $this->query_settings( $cur );
		if ( $term && ! in_array( $term, wp_list_pluck( $this->filter_terms( $s ), 'term_id' ), true ) ) {
			return null;
		}
		$q     = new WP_Query( LGAE_Posts_Requests::query_args( $s, $page, $term ) );
		$pages = $this->page_count( $q, $s );
		$html  = $page <= $pages ? $this->items_html( $q, $s ) : '';
		return array(
			'html'  => $html,
			'page'  => $page,
			'pages' => $pages,
		);
	}

	/**
	 * Pages, limited by "Most pages".
	 *
	 * @param WP_Query $q Query.
	 * @param array    $s Settings.
	 * @return int
	 */
	private function page_count( $q, $s ) {
		$pages = LGAE_Posts_Requests::max_pages( $q, $s );
		$limit = isset( $s['max_pages'] ) ? absint( $s['max_pages'] ) : 0;
		return $limit ? min( $limit, $pages ) : $pages;
	}

	/**
	 * Posts as HTML.
	 *
	 * @param WP_Query $q Query.
	 * @param array    $s Settings.
	 * @return string
	 */
	private function items_html( $q, $s ) {
		$out = '';
		while ( $q->have_posts() ) {
			$q->the_post();
			$out .= $this->item_html( get_post(), $s );
		}
		wp_reset_postdata();
		return $out;
	}

	/**
	 * Category / first term of a post.
	 *
	 * @param WP_Post $p Post.
	 * @param array   $s Settings.
	 * @return WP_Term|null
	 */
	private function first_term( $p, $s ) {
		$tax = 'category';
		if ( 'post' !== $p->post_type ) {
			$tax = ! empty( $s['q_taxonomy'] ) ? $s['q_taxonomy'] : ( ! empty( $s['filter_tax'] ) ? $s['filter_tax'] : '' );
		}
		if ( ! $tax || ! is_object_in_taxonomy( $p->post_type, $tax ) ) {
			return null;
		}
		$terms = get_the_terms( $p, $tax );
		return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
	}

	/**
	 * One post.
	 *
	 * @param WP_Post $p Post.
	 * @param array   $s Settings.
	 * @return string
	 */
	private function item_html( $p, $s ) {
		$url    = get_permalink( $p );
		$title  = get_the_title( $p );
		$target = 'yes' === $s['new_tab'] ? ' target="_blank" rel="noopener"' : '';
		$meta   = isset( $s['meta'] ) && is_array( $s['meta'] ) ? $s['meta'] : array();
		$term   = in_array( 'category', $meta, true ) ? $this->first_term( $p, $s ) : null;
		$badge  = $term && 'badge' === $s['category_style'];
		$tag    = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['title_tag'] : 'h3';
		$size   = in_array( $s['image_size'], array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'medium_large';

		$o = '<article class="lgae-post-grid__item">';
		if ( 'yes' === $s['show_image'] && has_post_thumbnail( $p ) ) {
			$o .= '<a class="lgae-post-grid__thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true"' . $target . '>';
			$o .= get_the_post_thumbnail(
				$p,
				$size,
				array(
					'class'   => 'lgae-post-grid__img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
			$o .= '</a>';
		}
		$o .= '<div class="lgae-post-grid__body">';
		if ( $badge ) {
			$link = get_term_link( $term );
			$o   .= '<div class="lgae-post-grid__cat"><a class="lgae-post-grid__badge" href="' . esc_url( is_wp_error( $link ) ? '#' : $link ) . '">' . esc_html( $term->name ) . '</a></div>';
		}

		$parts = array();
		foreach ( $meta as $m ) {
			if ( 'date' === $m ) {
				$parts[] = '<time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time>';
			} elseif ( 'author' === $m ) {
				$parts[] = '<span class="lgae-post-grid__author">' . esc_html( get_the_author_meta( 'display_name', $p->post_author ) ) . '</span>';
			} elseif ( 'category' === $m && $term && ! $badge ) {
				$link    = get_term_link( $term );
				$parts[] = '<a href="' . esc_url( is_wp_error( $link ) ? '#' : $link ) . '">' . esc_html( $term->name ) . '</a>';
			} elseif ( 'comments' === $m && post_type_supports( $p->post_type, 'comments' ) ) {
				$n = (int) get_comments_number( $p );
				/* translators: %s: number of comments. */
				$parts[] = '<span>' . esc_html( sprintf( _n( '%s comment', '%s comments', $n, 'laghavi-addons-for-elementor' ), number_format_i18n( $n ) ) ) . '</span>';
			}
		}
		$meta_html = $parts ? '<div class="lgae-post-grid__meta">' . implode( '<span class="lgae-post-grid__dot" aria-hidden="true"></span>', $parts ) . '</div>' : '';

		if ( 'above' === $s['meta_position'] ) {
			$o .= $meta_html;
		}
		if ( 'yes' === $s['show_title'] ) {
			$o .= '<' . $tag . ' class="lgae-post-grid__title"><a href="' . esc_url( $url ) . '"' . $target . '>' . esc_html( $title ) . '</a></' . $tag . '>';
		}
		if ( 'above' !== $s['meta_position'] ) {
			$o .= $meta_html;
		}
		$words = isset( $s['excerpt_length'] ) ? absint( $s['excerpt_length'] ) : 18;
		if ( $words ) {
			$ex = LGAE_Posts_Requests::excerpt( $p, $words );
			if ( '' !== $ex ) {
				$o .= '<p class="lgae-post-grid__excerpt">' . esc_html( $ex ) . '</p>';
			}
		}
		if ( 'yes' === $s['show_more'] && '' !== (string) $s['more_text'] ) {
			$o .= '<a class="lgae-post-grid__link" href="' . esc_url( $url ) . '"' . $target . '>' . esc_html( $s['more_text'] ) . '<span class="lgae-sr-only">: ' . esc_html( $title ) . '</span><span class="lgae-post-grid__arrow" aria-hidden="true">→</span></a>';
		}
		$o .= '</div></article>';
		return $o;
	}

	/**
	 * Page number links.
	 *
	 * @param int $page  Current page.
	 * @param int $pages Pages.
	 * @param int $term  Filter term.
	 * @return string
	 */
	private function numbers_html( $page, $pages, $term ) {
		if ( $pages < 2 ) {
			return '';
		}
		$id  = $this->get_id();
		$o   = '<nav class="lgae-post-grid__pages" aria-label="' . esc_attr__( 'Pages', 'laghavi-addons-for-elementor' ) . '">';
		$url = function ( $n ) use ( $id, $term ) {
			return add_query_arg(
				array(
					'lgae-page-' . $id => $n > 1 ? $n : false,
					'lgae-term-' . $id => $term ? $term : false,
				)
			);
		};
		if ( $page > 1 ) {
			$o .= '<a href="' . esc_url( $url( $page - 1 ) ) . '" data-page="' . esc_attr( $page - 1 ) . '" aria-label="' . esc_attr__( 'Previous page', 'laghavi-addons-for-elementor' ) . '">‹</a>';
		}
		for ( $n = 1; $n <= $pages; $n++ ) {
			if ( $pages > 7 && $n > 1 && $n < $pages && abs( $n - $page ) > 1 ) {
				if ( 2 === $n || $pages - 1 === $n ) {
					$o .= '<span class="lgae-post-grid__gap" aria-hidden="true">…</span>';
				}
				continue;
			}
			if ( $n === $page ) {
				$o .= '<span aria-current="page">' . esc_html( number_format_i18n( $n ) ) . '</span>';
			} else {
				$o .= '<a href="' . esc_url( $url( $n ) ) . '" data-page="' . esc_attr( $n ) . '">' . esc_html( number_format_i18n( $n ) ) . '</a>';
			}
		}
		if ( $page < $pages ) {
			$o .= '<a href="' . esc_url( $url( $page + 1 ) ) . '" data-page="' . esc_attr( $page + 1 ) . '" aria-label="' . esc_attr__( 'Next page', 'laghavi-addons-for-elementor' ) . '">›</a>';
		}
		return $o . '</nav>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$id    = $this->get_id();
		$cur   = LGAE_Posts_Requests::current_post_id();
		$s     = $this->query_settings( $cur );
		$terms = $this->filter_terms( $s );
		$term  = LGAE_Posts_Requests::url_term( $id );
		if ( $term && ! in_array( $term, wp_list_pluck( $terms, 'term_id' ), true ) ) {
			$term = 0;
		}
		$paging = in_array( $s['pagination'], array( 'numbers', 'more' ), true ) ? $s['pagination'] : 'none';
		$page   = 'none' === $paging ? 1 : LGAE_Posts_Requests::url_page( $id );
		$q      = new WP_Query( LGAE_Posts_Requests::query_args( $s, $page, $term ) );
		$pages  = $this->page_count( $q, $s );
		$layout = array_key_exists( $s['layout'], self::layouts() ) ? $s['layout'] : 'grid';
		$data   = array(
			'rest'  => esc_url_raw( rest_url( LGAE_Posts_Requests::REST_NS . '/posts' ) ),
			'doc'   => LGAE_Posts_Requests::document_id(),
			'el'    => $id,
			'cur'   => $cur,
			'page'  => $page,
			'pages' => $pages,
			'term'  => $term,
			'mode'  => $paging,
			'live'  => LGAE_Posts_Requests::active(),
			'nav'   => __( 'Pages', 'laghavi-addons-for-elementor' ),
			'prev'  => __( 'Previous page', 'laghavi-addons-for-elementor' ),
			'next'  => __( 'Next page', 'laghavi-addons-for-elementor' ),
		);
		$cls    = 'lgae-post-grid lgae-post-grid--' . $layout . ( 'yes' === $s['hover_lift'] ? ' lgae-post-grid--lift' : '' );
		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $data ) ) . '">';

		if ( $terms ) {
			echo '<div class="lgae-post-grid__filter" role="group" aria-label="' . esc_attr__( 'Filter posts', 'laghavi-addons-for-elementor' ) . '">';
			$all = '' !== (string) $s['filter_all'] ? $s['filter_all'] : __( 'All', 'laghavi-addons-for-elementor' );
			echo '<button type="button" data-term="0" aria-pressed="' . ( $term ? 'false' : 'true' ) . '">' . esc_html( $all ) . '</button>';
			foreach ( $terms as $t ) {
				echo '<button type="button" data-term="' . esc_attr( $t->term_id ) . '" aria-pressed="' . ( $term === $t->term_id ? 'true' : 'false' ) . '">' . esc_html( $t->name ) . '</button>';
			}
			echo '</div>';
		}

		echo '<div class="lgae-post-grid__items" aria-live="polite" aria-busy="false">';
		if ( $q->have_posts() ) {
			echo $this->items_html( $q, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in item_html().
		} else {
			wp_reset_postdata();
		}
		echo '</div>';
		echo '<p class="lgae-post-grid__empty"' . ( $q->post_count ? ' hidden' : '' ) . '>' . esc_html( $s['empty_text'] ) . '</p>';

		if ( 'numbers' === $paging ) {
			echo $this->numbers_html( $page, $pages, $term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in numbers_html().
		} elseif ( 'more' === $paging ) {
			$next = add_query_arg(
				array(
					'lgae-page-' . $id => $page + 1,
					'lgae-term-' . $id => $term ? $term : false,
				)
			);
			echo '<div class="lgae-post-grid__bar"' . ( $page >= $pages ? ' hidden' : '' ) . '>';
			echo '<a class="lgae-post-grid__load" href="' . esc_url( $next ) . '" role="button" data-page="' . esc_attr( $page + 1 ) . '">' . esc_html( $s['more_button'] ) . '</a>';
			echo '</div>';
		}
		echo '</div>';
	}
}
