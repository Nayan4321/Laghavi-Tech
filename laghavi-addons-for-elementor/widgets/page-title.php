<?php
/**
 * Page Title: the title of the current page, post or archive, with text before/after and an icon.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Icons_Manager;

/**
 * Page Title widget.
 */
class LGAE_Widget_Page_Title extends LGAE_Widget {

	const LGAE_KEY = 'page-title';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-archive-title';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_title', array( 'label' => __( 'Page title', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'before',
			array(
				'label'   => __( 'Text before', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'after',
			array(
				'label'   => __( 'Text after', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'archive_prefix',
			array(
				'label'        => __( 'Keep “Category:” style words on archives', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h1',
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link (optional)', 'laghavi-addons-for-elementor' ),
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
				'selectors' => array( '{{WRAPPER}} .lgae-page-title' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Page title', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgae-page-title',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-page-title, {{WRAPPER}} .lgae-page-title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'affix_color',
			array(
				'label'     => __( 'Before/after text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-page-title__affix' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'affix_typo',
				'label'    => __( 'Before/after text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-page-title__affix',
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-page-title',
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-page-title__icon' => 'color: {{VALUE}}; fill: {{VALUE}};' ),
				'condition' => array( 'icon[value]!' => '' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 100,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-page-title__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'icon[value]!' => '' ),
			)
		);
		$this->add_control(
			'icon_gap',
			array(
				'label'      => __( 'Space after the icon', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-page-title__icon' => 'margin-right: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'icon[value]!' => '' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Title of what is being shown.
	 *
	 * @param bool $keep_prefix Keep "Category:" etc. on archives.
	 * @return string
	 */
	public static function current_title( $keep_prefix = false ) {
		if ( is_home() && ! is_front_page() ) {
			$blog = (int) get_option( 'page_for_posts' );
			return $blog ? get_the_title( $blog ) : __( 'Blog', 'laghavi-addons-for-elementor' );
		}
		if ( is_search() ) {
			/* translators: %s: search words. */
			return sprintf( __( 'Search results for: %s', 'laghavi-addons-for-elementor' ), get_search_query( false ) );
		}
		if ( is_404() ) {
			return __( 'Page not found', 'laghavi-addons-for-elementor' );
		}
		if ( is_archive() ) {
			if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
				return get_the_title( wc_get_page_id( 'shop' ) );
			}
			if ( $keep_prefix ) {
				return wp_strip_all_tags( get_the_archive_title() );
			}
			$o = get_queried_object();
			if ( $o instanceof WP_Term ) {
				return $o->name;
			}
			if ( $o instanceof WP_User ) {
				return $o->display_name;
			}
			if ( is_post_type_archive() ) {
				return post_type_archive_title( '', false );
			}
			add_filter( 'get_the_archive_title_prefix', '__return_empty_string', 99 );
			$t = wp_strip_all_tags( get_the_archive_title() );
			remove_filter( 'get_the_archive_title_prefix', '__return_empty_string', 99 );
			return $t;
		}
		$id = is_singular() ? get_queried_object_id() : get_the_ID();
		return $id ? get_the_title( $id ) : get_bloginfo( 'name' );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$tag   = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), true ) ? $s['tag'] : 'h1';
		$title = self::current_title( 'yes' === $s['archive_prefix'] );
		echo '<' . esc_html( $tag ) . ' class="lgae-page-title">';
		$has_link = ! empty( $s['link']['url'] );
		if ( $has_link ) {
			$this->add_link_attributes( 'link', $s['link'] );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
			echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>';
		}
		if ( ! empty( $s['icon']['value'] ) ) {
			echo '<span class="lgae-page-title__icon">';
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
		}
		if ( '' !== (string) $s['before'] ) {
			echo '<span class="lgae-page-title__affix lgae-page-title__before">' . esc_html( $s['before'] ) . ' </span>';
		}
		echo '<span class="lgae-page-title__text">' . esc_html( wp_strip_all_tags( $title ) ) . '</span>';
		if ( '' !== (string) $s['after'] ) {
			echo '<span class="lgae-page-title__affix lgae-page-title__after"> ' . esc_html( $s['after'] ) . '</span>';
		}
		if ( $has_link ) {
			echo '</a>';
		}
		echo '</' . esc_html( $tag ) . '>';
	}
}
