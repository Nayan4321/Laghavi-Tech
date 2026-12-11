<?php
/**
 * Vertical Text: run Heading and Text Editor widgets from top to bottom (or bottom to top, or stacked letters). Pure CSS.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Vertical Text.
 */
class LGAE_Ext_Vertical_Text {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action(
			'elementor/element/heading/section_title_style/after_section_end',
			function ( $el ) {
				LGAE_Ext_Vertical_Text::controls( $el, '{{WRAPPER}} .elementor-heading-title' );
			}
		);
		add_action(
			'elementor/element/text-editor/section_style/after_section_end',
			function ( $el ) {
				LGAE_Ext_Vertical_Text::controls( $el, '{{WRAPPER}}' );
			}
		);
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el  Widget.
	 * @param string                    $sel CSS selector of the text.
	 */
	public static function controls( $el, $sel ) {
		$el->start_controls_section(
			'lgae_section_vt',
			array(
				'label' => __( 'Vertical Text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$el->add_responsive_control(
			'lgae_vt',
			array(
				'label'                => __( 'Direction', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '',
				'options'              => array(
					''           => __( 'Default', 'laghavi-addons-for-elementor' ),
					'horizontal' => __( 'Normal (left to right)', 'laghavi-addons-for-elementor' ),
					'down'       => __( 'Top to bottom', 'laghavi-addons-for-elementor' ),
					'up'         => __( 'Bottom to top', 'laghavi-addons-for-elementor' ),
					'stack'      => __( 'Letters stacked', 'laghavi-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'horizontal' => 'writing-mode: horizontal-tb; text-orientation: mixed; rotate: none;',
					'down'       => 'writing-mode: vertical-rl; text-orientation: mixed; rotate: none;',
					'up'         => 'writing-mode: vertical-rl; text-orientation: mixed; rotate: 180deg;',
					'stack'      => 'writing-mode: vertical-rl; text-orientation: upright; rotate: none;',
				),
				'selectors'            => array( $sel => '{{VALUE}}' ),
				'description'          => __( 'Pick "Normal" on mobile if the text gets too tall there.', 'laghavi-addons-for-elementor' ),
			)
		);
		$el->add_responsive_control(
			'lgae_vt_height',
			array(
				'label'      => __( 'Tallest', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 50,
						'max' => 1200,
					),
					'vh' => array( 'max' => 100 ),
				),
				'selectors'  => array( $sel => 'max-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$el->add_responsive_control(
			'lgae_vt_spacing',
			array(
				'label'      => __( 'Space between letters', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => -5,
						'max' => 30,
					),
					'em' => array(
						'min'  => -0.2,
						'max'  => 2,
						'step' => 0.05,
					),
				),
				'selectors'  => array( $sel => 'letter-spacing: {{SIZE}}{{UNIT}};' ),
			)
		);
		$el->end_controls_section();
	}
}
