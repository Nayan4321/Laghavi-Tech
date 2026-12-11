<?php
/**
 * Site Title: the site name from Settings › General, linked to the home page.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Icons_Manager;

/**
 * Site Title widget.
 */
class LGAE_Widget_Site_Title extends LGAE_Widget {

	const LGAE_KEY = 'site-title';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-site-title';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_title', array( 'label' => __( 'Site title', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The text comes from Settings › General › Site Title.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_control(
			'before',
			array(
				'label'   => __( 'Text before', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$this->add_control(
			'after',
			array(
				'label'   => __( 'Text after', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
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
				'default' => 'p',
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
			'link_home',
			array(
				'label'        => __( 'Link to the home page', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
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
				'selectors' => array( '{{WRAPPER}} .lgae-site-title' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Site title', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgae-site-title',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-site-title' => '--lgae-st-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'color_hover',
			array(
				'label'     => __( 'Colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-site-title' => '--lgae-st-hover: {{VALUE}};' ),
				'condition' => array( 'link_home' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-site-title',
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-site-title__icon' => 'color: {{VALUE}}; fill: {{VALUE}};' ),
				'condition' => array( 'icon[value]!' => '' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon_gap',
			array(
				'label'      => __( 'Space after the icon', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-site-title__icon' => 'margin-right: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'icon[value]!' => '' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$tag  = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), true ) ? $s['tag'] : 'p';
		$name = get_bloginfo( 'name' );
		echo '<' . esc_html( $tag ) . ' class="lgae-site-title">';
		if ( 'yes' === $s['link_home'] ) {
			echo '<a class="lgae-site-title__link" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';
		}
		if ( ! empty( $s['icon']['value'] ) ) {
			echo '<span class="lgae-site-title__icon">';
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
		}
		if ( '' !== (string) $s['before'] ) {
			echo '<span class="lgae-site-title__before">' . esc_html( $s['before'] ) . ' </span>';
		}
		echo '<span class="lgae-site-title__text">' . esc_html( $name ) . '</span>';
		if ( '' !== (string) $s['after'] ) {
			echo '<span class="lgae-site-title__after"> ' . esc_html( $s['after'] ) . '</span>';
		}
		if ( 'yes' === $s['link_home'] ) {
			echo '</a>';
		}
		echo '</' . esc_html( $tag ) . '>';
	}
}
