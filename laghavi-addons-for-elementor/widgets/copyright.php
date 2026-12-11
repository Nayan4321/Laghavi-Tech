<?php
/**
 * Copyright: a footer line with [year] and [site_title] filled in for you.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Copyright widget.
 */
class LGAE_Widget_Copyright extends LGAE_Widget {

	const LGAE_KEY = 'copyright';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-footer';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_copyright', array( 'label' => __( 'Copyright', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'default'     => __( 'Copyright © [year] [site_title]. All rights reserved.', 'laghavi-addons-for-elementor' ),
				'description' => __( 'Use [year] for the current year, [site_title] for the site name and [site_url] for a link to the home page. Simple HTML (links, bold) is allowed.', 'laghavi-addons-for-elementor' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link the whole line (optional)', 'laghavi-addons-for-elementor' ),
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
				'selectors' => array( '{{WRAPPER}} .lgae-copyright' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Copyright', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgae-copyright',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-copyright' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-copyright a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_hover',
			array(
				'label'     => __( 'Link colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-copyright a:hover, {{WRAPPER}} .lgae-copyright a:focus' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Replace the tokens.
	 *
	 * @param string $text Text.
	 * @return string Safe HTML.
	 */
	public static function fill( $text ) {
		$text = wp_kses(
			(string) $text,
			array(
				'a'      => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
				),
				'strong' => array(),
				'b'      => array(),
				'em'     => array(),
				'i'      => array(),
				'br'     => array(),
				'span'   => array( 'class' => true ),
			)
		);
		return strtr(
			$text,
			array(
				'[year]'         => esc_html( wp_date( 'Y' ) ),
				'[current_year]' => esc_html( wp_date( 'Y' ) ),
				'[site_title]'   => esc_html( get_bloginfo( 'name' ) ),
				'[site_url]'     => '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a>',
			)
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = self::fill( $s['text'] );
		echo '<div class="lgae-copyright">';
		if ( ! empty( $s['link']['url'] ) ) {
			$this->add_link_attributes( 'link', $s['link'] );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes built by Elementor; text filtered in fill().
			echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>' . wp_strip_all_tags( $html ) . '</a>';
		} else {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses in fill().
		}
		echo '</div>';
	}
}
