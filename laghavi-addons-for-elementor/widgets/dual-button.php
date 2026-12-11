<?php
/**
 * Dual Button: two buttons side by side, joined or apart, with an optional "or" connector between them.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;

/**
 * Dual button widget.
 */
class LGAE_Widget_Dual_Button extends LGAE_Widget {

	const LGAE_KEY = 'dual-button';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-dual-button';
	}

	/**
	 * Content controls for one button.
	 *
	 * @param int    $n     1 or 2.
	 * @param string $label Section label.
	 * @param string $text  Default text.
	 * @param array  $icon  Default icon.
	 */
	private function button_content( $n, $label, $text, $icon ) {
		$this->start_controls_section( 'section_btn' . $n, array( 'label' => $label ) );
		$this->add_control(
			'text' . $n,
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $text,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link' . $n,
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'default'     => array( 'url' => '#' ),
			)
		);
		$this->add_control(
			'icon' . $n,
			array(
				'label'   => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::ICONS,
				'default' => $icon,
			)
		);
		$this->add_control(
			'icon_pos' . $n,
			array(
				'label'   => __( 'Icon position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 1 === $n ? 'before' : 'after',
				'options' => array(
					'before' => __( 'Before the text', 'laghavi-addons-for-elementor' ),
					'after'  => __( 'After the text', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Colour controls for one button.
	 *
	 * @param int    $n     1 or 2.
	 * @param string $label Section label.
	 * @param array  $def   Default colours: fg, bg, bd, fg_h, bg_h, bd_h.
	 */
	private function button_style( $n, $label, $def ) {
		$this->start_controls_section(
			'section_btn' . $n . '_style',
			array(
				'label' => $label,
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgae-dual-button__btn--' . $n;
		$this->start_controls_tabs( 'tabs_btn' . $n );
		foreach ( array(
			''   => __( 'Normal', 'laghavi-addons-for-elementor' ),
			'_h' => __( 'Hover', 'laghavi-addons-for-elementor' ),
		) as $sfx => $tab ) {
			$this->start_controls_tab( 'tab_btn' . $n . $sfx, array( 'label' => $tab ) );
			$this->add_control(
				'fg' . $n . $sfx,
				array(
					'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $def[ 'fg' . $sfx ],
					'selectors' => array( $sel => '--lgae-db-fg' . str_replace( '_', '-', $sfx ) . ': {{VALUE}};' ),
				)
			);
			$this->add_control(
				'bg' . $n . $sfx,
				array(
					'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $def[ 'bg' . $sfx ],
					'selectors' => array( $sel => '--lgae-db-bg' . str_replace( '_', '-', $sfx ) . ': {{VALUE}};' ),
				)
			);
			$this->add_control(
				'bd' . $n . $sfx,
				array(
					'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $def[ 'bd' . $sfx ],
					'selectors' => array( $sel => '--lgae-db-bd' . str_replace( '_', '-', $sfx ) . ': {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'shadow' . $n,
				'selector'  => $sel,
				'separator' => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->button_content(
			1,
			__( 'First button', 'laghavi-addons-for-elementor' ),
			__( 'Start free', 'laghavi-addons-for-elementor' ),
			array(
				'value'   => 'fas fa-rocket',
				'library' => 'fa-solid',
			)
		);
		$this->button_content(
			2,
			__( 'Second button', 'laghavi-addons-for-elementor' ),
			__( 'See pricing', 'laghavi-addons-for-elementor' ),
			array(
				'value'   => '',
				'library' => '',
			)
		);

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout and connector', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'joined',
			array(
				'label'        => __( 'Join the buttons', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between buttons', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-button' => '--lgae-db-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'joined' => '' ),
			)
		);
		$this->add_control(
			'stack',
			array(
				'label'   => __( 'Put one under the other on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'mobile',
				'options' => array(
					'none'   => __( 'Never', 'laghavi-addons-for-elementor' ),
					'tablet' => __( 'Tablet and mobile', 'laghavi-addons-for-elementor' ),
					'mobile' => __( 'Mobile', 'laghavi-addons-for-elementor' ),
					'all'    => __( 'All screens', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => array(
					'left'    => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'  => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
					'justify' => array(
						'title' => __( 'Full width', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'selectors_dictionary' => array(
					'left'    => 'flex-start; --lgae-db-grow: 0',
					'center'  => 'center; --lgae-db-grow: 0',
					'right'   => 'flex-end; --lgae-db-grow: 0',
					'justify' => 'stretch; --lgae-db-grow: 1',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-dual-button' => '--lgae-db-justify: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'connector',
			array(
				'label'        => __( 'Show connector', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'connector_type',
			array(
				'label'     => __( 'Connector', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'text',
				'options'   => array(
					'text' => __( 'Text', 'laghavi-addons-for-elementor' ),
					'icon' => __( 'Icon', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'connector' => 'yes' ),
			)
		);
		$this->add_control(
			'connector_text',
			array(
				'label'     => __( 'Connector text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'or', 'laghavi-addons-for-elementor' ),
				'condition' => array(
					'connector'      => 'yes',
					'connector_type' => 'text',
				),
			)
		);
		$this->add_control(
			'connector_icon',
			array(
				'label'     => __( 'Connector icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-bolt',
					'library' => 'fa-solid',
				),
				'condition' => array(
					'connector'      => 'yes',
					'connector_type' => 'icon',
				),
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'     => __( 'Hover effect', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'fill',
				'options'   => array(
					'none' => __( 'Colour change only', 'laghavi-addons-for-elementor' ),
					'fill' => __( 'Fill from the side', 'laghavi-addons-for-elementor' ),
					'up'   => __( 'Fill from the bottom', 'laghavi-addons-for-elementor' ),
					'lift' => __( 'Lift', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Both buttons', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-dual-button__btn',
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-button__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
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
					'size' => 40,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-button' => '--lgae-db-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'border_w',
			array(
				'label'      => __( 'Border width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 8 ) ),
				'default'    => array(
					'size' => 2,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-button' => '--lgae-db-bw: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 6,
						'max' => 50,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-button__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->button_style(
			1,
			__( 'First button', 'laghavi-addons-for-elementor' ),
			array(
				'fg'   => '#ffffff',
				'bg'   => '#e2156b',
				'bd'   => '#e2156b',
				'fg_h' => '#ffffff',
				'bg_h' => '#1b1449',
				'bd_h' => '#1b1449',
			)
		);
		$this->button_style(
			2,
			__( 'Second button', 'laghavi-addons-for-elementor' ),
			array(
				'fg'   => '#1b1449',
				'bg'   => '#ffffff',
				'bd'   => '#1b1449',
				'fg_h' => '#ffffff',
				'bg_h' => '#1b1449',
				'bd_h' => '#1b1449',
			)
		);

		$this->start_controls_section(
			'section_connector_style',
			array(
				'label'     => __( 'Connector', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'connector' => 'yes' ),
			)
		);
		$this->add_control(
			'con_size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 80,
					),
				),
				'default'    => array(
					'size' => 34,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-button' => '--lgae-db-con: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'con_fg',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-dual-button__connector span' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'con_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-dual-button__connector span' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'con_bd',
			array(
				'label'     => __( 'Ring colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-dual-button__connector span' => 'box-shadow: 0 0 0 3px {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'con_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-dual-button__connector span',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * One button.
	 *
	 * @param array $s Settings.
	 * @param int   $n 1 or 2.
	 * @return string
	 */
	private function button( $s, $n ) {
		$text = (string) $s[ 'text' . $n ];
		$icon = Icons_Manager::try_get_icon_html( $s[ 'icon' . $n ], array( 'aria-hidden' => 'true' ) );
		$icon = $icon ? '<span class="lgae-dual-button__icon">' . $icon . '</span>' : '';
		$key  = 'btn' . $n;
		$this->add_render_attribute( $key, 'class', array( 'lgae-dual-button__btn', 'lgae-dual-button__btn--' . $n ) );
		$tag = 'span';
		if ( ! empty( $s[ 'link' . $n ]['url'] ) ) {
			$this->add_link_attributes( $key, $s[ 'link' . $n ] );
			$tag = 'a';
		}
		$label = '' !== $text ? '<span class="lgae-dual-button__text">' . esc_html( $text ) . '</span>' : '';
		$body  = 'after' === $s[ 'icon_pos' . $n ] ? $label . $icon : $icon . $label;
		return '<' . $tag . ' ' . $this->get_render_attribute_string( $key ) . '><span class="lgae-dual-button__inner">' . $body . '</span></' . $tag . '>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$stack  = in_array( $s['stack'], array( 'none', 'tablet', 'mobile', 'all' ), true ) ? $s['stack'] : 'mobile';
		$effect = in_array( $s['effect'], array( 'none', 'fill', 'up', 'lift' ), true ) ? $s['effect'] : 'none';
		$cls    = 'lgae-dual-button lgae-dual-button--stack-' . $stack . ' lgae-dual-button--fx-' . $effect . ( 'yes' === $s['joined'] ? ' lgae-dual-button--joined' : '' );

		$con = '';
		if ( 'yes' === $s['connector'] ) {
			$inner = '';
			if ( 'icon' === $s['connector_type'] ) {
				$inner = Icons_Manager::try_get_icon_html( $s['connector_icon'], array( 'aria-hidden' => 'true' ) );
			} elseif ( '' !== trim( (string) $s['connector_text'] ) ) {
				$inner = esc_html( $s['connector_text'] );
			}
			if ( $inner ) {
				$con = '<span class="lgae-dual-button__connector" aria-hidden="true"><span>' . $inner . '</span></span>';
			}
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Parts are escaped in button() and above.
		echo '<div class="' . esc_attr( $cls ) . '">' . $this->button( $s, 1 ) . $con . $this->button( $s, 2 ) . '</div>';
	}
}
