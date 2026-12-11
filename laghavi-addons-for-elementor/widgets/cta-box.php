<?php
/**
 * Call to Action: a box with a title, text and one or two buttons – stacked, side by side, or with an icon.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Background;
use Elementor\Icons_Manager;

/**
 * Call to action widget.
 */
class LGAE_Widget_Cta_Box extends LGAE_Widget {

	const LGAE_KEY = 'cta-box';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-call-to-action';
	}

	/**
	 * Colour controls for one button.
	 *
	 * @param string $p   Prefix (btn1|btn2).
	 * @param array  $def Defaults: fg, bg, bd, fg_h, bg_h, bd_h.
	 */
	private function button_colors( $p, $def ) {
		$sel = '{{WRAPPER}} .lgae-cta-box__btn--' . ( 'btn1' === $p ? '1' : '2' );
		$this->start_controls_tabs( 'tabs_' . $p );
		foreach ( array(
			''   => __( 'Normal', 'laghavi-addons-for-elementor' ),
			'_h' => __( 'Hover', 'laghavi-addons-for-elementor' ),
		) as $sfx => $tab ) {
			$this->start_controls_tab( 'tab_' . $p . $sfx, array( 'label' => $tab ) );
			$var = str_replace( '_', '-', $sfx );
			$this->add_control(
				$p . '_fg' . $sfx,
				array(
					'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $def[ 'fg' . $sfx ],
					'selectors' => array( $sel => '--lgae-cta-fg' . $var . ': {{VALUE}};' ),
				)
			);
			$this->add_control(
				$p . '_bg' . $sfx,
				array(
					'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $def[ 'bg' . $sfx ],
					'selectors' => array( $sel => '--lgae-cta-bg' . $var . ': {{VALUE}};' ),
				)
			);
			$this->add_control(
				$p . '_bd' . $sfx,
				array(
					'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $def[ 'bd' . $sfx ],
					'selectors' => array( $sel => '--lgae-cta-bd' . $var . ': {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_content', array( 'label' => __( 'Content', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'flex',
				'options' => array(
					'classic' => __( 'Classic (stacked)', 'laghavi-addons-for-elementor' ),
					'flex'    => __( 'Text left, buttons right', 'laghavi-addons-for-elementor' ),
					'icon'    => __( 'Icon, text and buttons in a row', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-paper-plane',
					'library' => 'fa-solid',
				),
				'condition' => array( 'layout' => 'icon' ),
			)
		);
		$this->add_control(
			'eyebrow',
			array(
				'label'       => __( 'Small text above the title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Ready to build something great?', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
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
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'default' => __( 'Join thousands of site owners who build faster pages with less effort.', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'left',
				'options'              => array(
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
				'selectors_dictionary' => array(
					'left'   => 'left; --lgae-cta-items: flex-start',
					'center' => 'center; --lgae-cta-items: center',
					'right'  => 'right; --lgae-cta-items: flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-cta-box' => '--lgae-cta-align: {{VALUE}};' ),
				'condition'            => array( 'layout' => 'classic' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_buttons', array( 'label' => __( 'Buttons', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'btn1_text',
			array(
				'label'       => __( 'Main button text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Get started', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'btn1_link',
			array(
				'label'       => __( 'Main button link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'default'     => array( 'url' => '#' ),
			)
		);
		$this->add_control(
			'btn1_icon',
			array(
				'label' => __( 'Main button icon', 'laghavi-addons-for-elementor' ),
				'type'  => Controls_Manager::ICONS,
			)
		);
		$this->add_control(
			'btn2_show',
			array(
				'label'        => __( 'Second button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'btn2_text',
			array(
				'label'       => __( 'Second button text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Talk to us', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'btn2_show' => 'yes' ),
			)
		);
		$this->add_control(
			'btn2_link',
			array(
				'label'       => __( 'Second button link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'default'     => array( 'url' => '#' ),
				'condition'   => array( 'btn2_show' => 'yes' ),
			)
		);
		$this->add_control(
			'btn2_icon',
			array(
				'label'     => __( 'Second button icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => array( 'btn2_show' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: box ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'box_bg',
				'types'          => array( 'classic', 'gradient' ),
				'selector'       => '{{WRAPPER}} .lgae-cta-box',
				'fields_options' => array(
					'background'     => array( 'default' => 'gradient' ),
					'color'          => array( 'default' => '#1b1449' ),
					'color_b'        => array( 'default' => '#5b3df5' ),
					'gradient_angle' => array(
						'default' => array(
							'unit' => 'deg',
							'size' => 120,
						),
					),
				),
			)
		);
		$this->add_control(
			'overlay',
			array(
				'label'       => __( 'Colour over a background image', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array( '{{WRAPPER}} .lgae-cta-box' => '--lgae-cta-overlay: {{VALUE}};' ),
				'description' => __( 'Makes text easier to read on a photo.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-cta-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .lgae-cta-box',
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-cta-box' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgae-cta-box',
			)
		);
		$this->add_control(
			'decor',
			array(
				'label'        => __( 'Soft circles in the background', 'laghavi-addons-for-elementor' ),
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
				'label' => __( 'Text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'eyebrow_color',
			array(
				'label'     => __( 'Small text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cta-box__eyebrow' => 'color: {{VALUE}};' ),
				'condition' => array( 'eyebrow!' => '' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'eyebrow_type',
				'label'     => __( 'Small text font', 'laghavi-addons-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgae-cta-box__eyebrow',
				'condition' => array( 'eyebrow!' => '' ),
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-cta-box__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-cta-box__title',
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255,255,255,0.82)',
				'selectors' => array( '{{WRAPPER}} .lgae-cta-box__text' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_type',
				'label'    => __( 'Text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-cta-box__text',
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cta-box__icon' => 'color: {{VALUE}};' ),
				'condition' => array( 'layout' => 'icon' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Icon background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cta-box__icon' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'layout' => 'icon' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 120,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-cta-box__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'layout' => 'icon' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: buttons ---------- */
		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( 'Buttons', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-cta-box__btn',
			)
		);
		$this->add_responsive_control(
			'btn_padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-cta-box__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-cta-box__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'btn1_heading',
			array(
				'label'     => __( 'Main button', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->button_colors(
			'btn1',
			array(
				'fg'   => '#1b1449',
				'bg'   => '#ffffff',
				'bd'   => '#ffffff',
				'fg_h' => '#ffffff',
				'bg_h' => '#e2156b',
				'bd_h' => '#e2156b',
			)
		);
		$this->add_control(
			'btn2_heading',
			array(
				'label'     => __( 'Second button', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'btn2_show' => 'yes' ),
			)
		);
		$this->button_colors(
			'btn2',
			array(
				'fg'   => '#ffffff',
				'bg'   => 'rgba(255,255,255,0)',
				'bd'   => 'rgba(255,255,255,0.6)',
				'fg_h' => '#1b1449',
				'bg_h' => '#ffffff',
				'bd_h' => '#ffffff',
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
		$text = trim( (string) $s[ 'btn' . $n . '_text' ] );
		if ( '' === $text ) {
			return '';
		}
		$key = 'cta_btn' . $n;
		$this->add_render_attribute( $key, 'class', 'lgae-cta-box__btn lgae-cta-box__btn--' . $n );
		$tag = 'span';
		if ( ! empty( $s[ 'btn' . $n . '_link' ]['url'] ) ) {
			$this->add_link_attributes( $key, $s[ 'btn' . $n . '_link' ] );
			$tag = 'a';
		}
		$icon = ! empty( $s[ 'btn' . $n . '_icon' ] ) ? Icons_Manager::try_get_icon_html( $s[ 'btn' . $n . '_icon' ], array( 'aria-hidden' => 'true' ) ) : '';
		$icon = $icon ? '<span class="lgae-cta-box__btn-icon">' . $icon . '</span>' : '';
		return '<' . $tag . ' ' . $this->get_render_attribute_string( $key ) . '><span>' . esc_html( $text ) . '</span>' . $icon . '</' . $tag . '>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$layout = in_array( $s['layout'], array( 'classic', 'flex', 'icon' ), true ) ? $s['layout'] : 'flex';
		$tag    = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['title_tag'] : 'h2';
		$cls    = 'lgae-cta-box lgae-cta-box--' . $layout . ( 'yes' === $s['decor'] ? ' lgae-cta-box--decor' : '' );

		$buttons = $this->button( $s, 1 ) . ( 'yes' === $s['btn2_show'] ? $this->button( $s, 2 ) : '' );

		echo '<div class="' . esc_attr( $cls ) . '"><div class="lgae-cta-box__inner">';
		if ( 'icon' === $layout ) {
			$icon = Icons_Manager::try_get_icon_html( $s['icon'], array( 'aria-hidden' => 'true' ) );
			if ( $icon ) {
				echo '<div class="lgae-cta-box__icon">' . $icon . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
			}
		}
		echo '<div class="lgae-cta-box__content">';
		if ( '' !== trim( (string) $s['eyebrow'] ) ) {
			echo '<p class="lgae-cta-box__eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>';
		}
		if ( '' !== trim( (string) $s['title'] ) ) {
			echo '<' . esc_html( $tag ) . ' class="lgae-cta-box__title">' . esc_html( $s['title'] ) . '</' . esc_html( $tag ) . '>';
		}
		if ( '' !== trim( (string) $s['text'] ) ) {
			echo '<div class="lgae-cta-box__text">' . wp_kses_post( wpautop( $s['text'] ) ) . '</div>';
		}
		echo '</div>';
		if ( '' !== $buttons ) {
			echo '<div class="lgae-cta-box__actions">' . $buttons . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		}
		echo '</div></div>';
	}
}
