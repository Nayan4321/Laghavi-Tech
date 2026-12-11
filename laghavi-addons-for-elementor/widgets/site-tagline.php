<?php
/**
 * Site Tagline: the tagline from Settings › General.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Icons_Manager;

/**
 * Site Tagline widget.
 */
class LGAE_Widget_Site_Tagline extends LGAE_Widget {

	const LGAE_KEY = 'site-tagline';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-site-tagline';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_tagline', array( 'label' => __( 'Site tagline', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The text comes from Settings › General › Tagline.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_control(
			'fallback',
			array(
				'label'       => __( 'Text when the tagline is empty', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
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
				'selectors' => array( '{{WRAPPER}} .lgae-site-tagline' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Site tagline', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgae-site-tagline',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-site-tagline' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-site-tagline',
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-site-tagline__icon' => 'color: {{VALUE}}; fill: {{VALUE}};' ),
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
				'selectors'  => array( '{{WRAPPER}} .lgae-site-tagline__icon' => 'margin-right: {{SIZE}}{{UNIT}};' ),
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
		$tag  = in_array( $s['tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), true ) ? $s['tag'] : 'p';
		$text = get_bloginfo( 'description' );
		if ( '' === trim( $text ) ) {
			$text = (string) $s['fallback'];
		}
		if ( '' === trim( $text ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$text = __( 'Your site tagline goes here', 'laghavi-addons-for-elementor' );
			} else {
				return;
			}
		}
		echo '<' . esc_html( $tag ) . ' class="lgae-site-tagline">';
		if ( ! empty( $s['icon']['value'] ) ) {
			echo '<span class="lgae-site-tagline__icon">';
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
		}
		echo esc_html( $text ) . '</' . esc_html( $tag ) . '>';
	}
}
