<?php
/**
 * Shared controls and helpers for the Loop Grid and Loop Carousel widgets.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-lgaep-loop-builder.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

/**
 * Base for loop widgets.
 */
abstract class LGAEP_Loop_Widget extends LGAE_Widget {

	/**
	 * The output depends on the posts, so Elementor must not cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-pro-for-elementor/';
	}

	/**
	 * "Loop item" section.
	 */
	protected function template_controls() {
		$this->start_controls_section( 'section_loop_item', array( 'label' => __( 'Loop item', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'template',
			array(
				'label'       => __( 'Loop item', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => LGAEP_Loop_Builder::template_options(),
				'label_block' => true,
			)
		);
		$this->add_control(
			'template_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to the Loop Items screen. */
					esc_html__( 'Design loop items with Elementor under %s, using the Laghavi dynamic tags. Reload the editor after you add one.', 'laghavi-addons-pro-for-elementor' ),
					'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . LGAEP_Loop_Builder::POST_TYPE ) ) . '" target="_blank">' . esc_html__( 'Laghavi Addons → Loop Items', 'laghavi-addons-pro-for-elementor' ) . '</a>'
				),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			'card_parts',
			array(
				'label'       => __( 'Card shows', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'image', 'terms', 'title', 'date', 'excerpt', 'more' ),
				'options'     => array(
					'image'   => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
					'terms'   => __( 'Category', 'laghavi-addons-pro-for-elementor' ),
					'title'   => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
					'date'    => __( 'Date', 'laghavi-addons-pro-for-elementor' ),
					'excerpt' => __( 'Excerpt', 'laghavi-addons-pro-for-elementor' ),
					'more'    => __( '"Read more" link', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition'   => array( 'template' => '' ),
			)
		);
		$this->add_control(
			'card_title_tag',
			array(
				'label'     => __( 'Title tag', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
				),
				'condition' => array( 'template' => '' ),
			)
		);
		$this->add_control(
			'card_words',
			array(
				'label'     => __( 'Excerpt words', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 3,
				'max'       => 100,
				'default'   => 18,
				'condition' => array( 'template' => '' ),
			)
		);
		$this->add_control(
			'card_more',
			array(
				'label'     => __( '"Read more" text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Read more', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'template' => '' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * "Query" section: the free plugin's query controls plus "Current query".
	 *
	 * @param int $per_page Default number of posts.
	 */
	protected function loop_query_controls( $per_page = 6 ) {
		LGAE_Posts_Requests::add_query_controls( $this, $per_page );
		$this->start_injection(
			array(
				'of' => 'post_type',
				'at' => 'before',
			)
		);
		$this->add_control(
			'q_source',
			array(
				'label'       => __( 'Source', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'custom',
				'options'     => array(
					'custom'  => __( 'Posts I choose below', 'laghavi-addons-pro-for-elementor' ),
					'current' => __( 'Current query (archive, search or blog page)', 'laghavi-addons-pro-for-elementor' ),
				),
				'description' => __( '"Current query" shows the posts of the archive or search page the widget is on, for archive templates.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_injection();
		foreach ( array( 'post_type', 'q_categories', 'q_tags', 'q_taxonomy', 'q_terms', 'q_authors', 'q_include', 'q_exclude', 'q_exclude_current', 'q_offset', 'q_sticky' ) as $id ) {
			$c = $this->get_controls( $id );
			if ( ! $c ) {
				continue;
			}
			$cond = isset( $c['condition'] ) && is_array( $c['condition'] ) ? $c['condition'] : array();
			$this->update_control( $id, array( 'condition' => array_merge( $cond, array( 'q_source' => 'custom' ) ) ) );
		}
	}

	/**
	 * Settings with the post being viewed filled in.
	 *
	 * @param int $cur Post being viewed.
	 * @return array
	 */
	protected function query_settings( $cur ) {
		$s                  = $this->get_settings_for_display();
		$s['_lgae_current'] = $cur;
		return $s;
	}

	/**
	 * Small helper: colour control writing a custom property.
	 *
	 * @param string $id    Control ID.
	 * @param string $label Label.
	 * @param string $var   Custom property.
	 * @param string $sel   Selector (defaults to the wrapper).
	 */
	protected function colour_var( $id, $label, $var, $sel = '{{WRAPPER}}' ) {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $sel => $var . ': {{VALUE}};' ),
			)
		);
	}

	/**
	 * Built-in card style section.
	 */
	protected function card_style_controls() {
		$this->start_controls_section(
			'section_card_style',
			array(
				'label'     => __( 'Built-in card', 'laghavi-addons-pro-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'template' => '' ),
			)
		);
		$this->colour_var( 'card_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-card-bg' );
		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}}' => '--lgaep-card-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Text padding', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-loop-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'card_ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''       => __( 'Default (3:2)', 'laghavi-addons-pro-for-elementor' ),
					'1 / 1'  => __( 'Square', 'laghavi-addons-pro-for-elementor' ),
					'4 / 3'  => '4:3',
					'16 / 9' => '16:9',
					'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-pro-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--lgaep-card-ratio: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .lgaep-loop-card',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .lgaep-loop-card',
			)
		);
		$this->colour_var( 'card_title_color', __( 'Title colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-card-title' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_title_type',
				'label'    => __( 'Title font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-loop-card__title',
			)
		);
		$this->colour_var( 'card_text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-card-text' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_text_type',
				'label'    => __( 'Text font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-loop-card__excerpt',
			)
		);
		$this->colour_var( 'card_accent', __( 'Category and link colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-card-accent' );
		$this->end_controls_section();
	}
}
