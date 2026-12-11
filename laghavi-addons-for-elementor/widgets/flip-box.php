<?php
/**
 * Flip Box: a card with a front and a back that turns, slides, fades or zooms on hover or click.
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
use Elementor\Utils;

/**
 * Flip box widget.
 */
class LGAE_Widget_Flip_Box extends LGAE_Widget {

	const LGAE_KEY = 'flip-box';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-flip-box';
	}

	/**
	 * Content controls for one side.
	 *
	 * @param string $p     front|back.
	 * @param string $label Section label.
	 * @param array  $def   Defaults: media, icon, title, text.
	 */
	private function side_content( $p, $label, $def ) {
		$this->start_controls_section( 'section_' . $p, array( 'label' => $label ) );
		$this->add_control(
			$p . '_media',
			array(
				'label'   => __( 'Show', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $def['media'],
				'options' => array(
					'icon'  => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'image' => __( 'Image', 'laghavi-addons-for-elementor' ),
					'none'  => __( 'Nothing', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			$p . '_icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => $def['icon'],
				'condition' => array( $p . '_media' => 'icon' ),
			)
		);
		$this->add_control(
			$p . '_image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( $p . '_media' => 'image' ),
			)
		);
		$this->add_control(
			$p . '_title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $def['title'],
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			$p . '_text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => $def['text'],
				'dynamic' => array( 'active' => true ),
			)
		);
		if ( 'back' === $p ) {
			$this->add_control(
				'button_text',
				array(
					'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::TEXT,
					'default'   => __( 'Find out more', 'laghavi-addons-for-elementor' ),
					'separator' => 'before',
				)
			);
			$this->add_control(
				'link',
				array(
					'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
					'type'        => Controls_Manager::URL,
					'dynamic'     => array( 'active' => true ),
					'placeholder' => 'https://',
					'default'     => array( 'url' => '#' ),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Style controls for one side.
	 *
	 * @param string $p     front|back.
	 * @param string $label Section label.
	 * @param array  $bg    Background defaults: type, color, color_b.
	 */
	private function side_style( $p, $label, $bg ) {
		$this->start_controls_section(
			'section_' . $p . '_style',
			array(
				'label' => $label,
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel     = '{{WRAPPER}} .lgae-flip-box__' . $p;
		$options = array(
			'background' => array( 'default' => $bg['type'] ),
			'color'      => array( 'default' => $bg['color'] ),
		);
		if ( 'gradient' === $bg['type'] ) {
			$options['color_b']        = array( 'default' => $bg['color_b'] );
			$options['gradient_angle'] = array(
				'default' => array(
					'unit' => 'deg',
					'size' => 135,
				),
			);
		}
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => $p . '_bg',
				'types'          => array( 'classic', 'gradient' ),
				'selector'       => $sel,
				'fields_options' => $options,
			)
		);
		$this->add_control(
			$p . '_overlay',
			array(
				'label'     => __( 'Colour over a background image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $sel => '--lgae-fb-overlay: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			$p . '_padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( $sel . ' .lgae-flip-box__layer' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			$p . '_align',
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
				'selectors' => array( $sel . ' .lgae-flip-box__layer' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_control(
			$p . '_valign',
			array(
				'label'     => __( 'Vertical position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					''           => __( 'Default', 'laghavi-addons-for-elementor' ),
					'flex-start' => __( 'Top', 'laghavi-addons-for-elementor' ),
					'center'     => __( 'Middle', 'laghavi-addons-for-elementor' ),
					'flex-end'   => __( 'Bottom', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( $sel . ' .lgae-flip-box__layer' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->add_control(
			$p . '_icon_heading',
			array(
				'label'     => __( 'Icon or image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( $p . '_media!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			$p . '_icon_size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 300,
					),
				),
				'selectors'  => array(
					$sel . ' .lgae-flip-box__icon'      => 'font-size: {{SIZE}}{{UNIT}};',
					$sel . ' .lgae-flip-box__image img' => 'width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( $p . '_media!' => 'none' ),
			)
		);
		$this->add_control(
			$p . '_icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $sel . ' .lgae-flip-box__icon' => 'color: {{VALUE}};' ),
				'condition' => array( $p . '_media' => 'icon' ),
			)
		);
		$this->add_control(
			$p . '_title_heading',
			array(
				'label'     => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			$p . '_title_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $sel . ' .lgae-flip-box__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $p . '_title_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => $sel . ' .lgae-flip-box__title',
			)
		);
		$this->add_control(
			$p . '_text_heading',
			array(
				'label'     => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			$p . '_text_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $sel . ' .lgae-flip-box__text' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $p . '_text_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => $sel . ' .lgae-flip-box__text',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->side_content(
			'front',
			__( 'Front', 'laghavi-addons-for-elementor' ),
			array(
				'media' => 'icon',
				'icon'  => array(
					'value'   => 'fas fa-gem',
					'library' => 'fa-solid',
				),
				'title' => __( 'Premium quality', 'laghavi-addons-for-elementor' ),
				'text'  => __( 'Hover over this card to see the other side.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->side_content(
			'back',
			__( 'Back', 'laghavi-addons-for-elementor' ),
			array(
				'media' => 'none',
				'icon'  => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'title' => __( 'Made to last', 'laghavi-addons-for-elementor' ),
				'text'  => __( 'Careful details and solid materials, tested for years of daily use.', 'laghavi-addons-for-elementor' ),
			)
		);

		$this->start_controls_section( 'section_settings', array( 'label' => __( 'Animation', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Effect', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'flip',
				'options' => array(
					'flip'     => __( 'Flip', 'laghavi-addons-for-elementor' ),
					'slide'    => __( 'Slide over', 'laghavi-addons-for-elementor' ),
					'push'     => __( 'Push', 'laghavi-addons-for-elementor' ),
					'fade'     => __( 'Fade', 'laghavi-addons-for-elementor' ),
					'zoom-in'  => __( 'Zoom in', 'laghavi-addons-for-elementor' ),
					'zoom-out' => __( 'Zoom out', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'direction',
			array(
				'label'     => __( 'Direction', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'toggle'    => false,
				'options'   => array(
					'left'  => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-arrow-left',
					),
					'right' => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-arrow-right',
					),
					'up'    => array(
						'title' => __( 'Up', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-arrow-up',
					),
					'down'  => array(
						'title' => __( 'Down', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-arrow-down',
					),
				),
				'condition' => array( 'effect' => array( 'flip', 'slide', 'push' ) ),
			)
		);
		$this->add_control(
			'depth',
			array(
				'label'        => __( '3D depth', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'The text floats above the card while it turns.', 'laghavi-addons-for-elementor' ),
				'condition'    => array( 'effect' => 'flip' ),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Turn on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover' => __( 'Hover (tap on phones)', 'laghavi-addons-for-elementor' ),
					'click' => __( 'Click', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'speed',
			array(
				'label'      => __( 'Speed', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'ms' ),
				'range'      => array(
					'ms' => array(
						'min'  => 200,
						'max'  => 2000,
						'step' => 50,
					),
				),
				'default'    => array(
					'size' => 700,
					'unit' => 'ms',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-flip-box' => '--lgae-fb-speed: {{SIZE}}ms;' ),
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 900,
					),
				),
				'default'    => array(
					'size' => 300,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-flip-box' => '--lgae-fb-h: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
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
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-flip-box' => '--lgae-fb-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'border',
				'selector' => '{{WRAPPER}} .lgae-flip-box__side',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-flip-box__side',
			)
		);
		$this->end_controls_section();

		$this->side_style(
			'front',
			__( 'Front', 'laghavi-addons-for-elementor' ),
			array(
				'type'    => 'gradient',
				'color'   => '#1b1449',
				'color_b' => '#5b3df5',
			)
		);
		$this->side_style(
			'back',
			__( 'Back', 'laghavi-addons-for-elementor' ),
			array(
				'type'    => 'classic',
				'color'   => '#e2156b',
				'color_b' => '',
			)
		);

		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-flip-box__btn',
			)
		);
		$this->start_controls_tabs( 'tabs_btn' );
		$this->start_controls_tab( 'tab_btn_n', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'btn_fg',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-flip-box__btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-flip-box__btn' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bd',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-flip-box__btn' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_btn_h', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'btn_fg_h',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-flip-box__btn:hover, {{WRAPPER}} .lgae-flip-box__btn:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bg_h',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-flip-box__btn:hover, {{WRAPPER}} .lgae-flip-box__btn:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bd_h',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-flip-box__btn:hover, {{WRAPPER}} .lgae-flip-box__btn:focus-visible' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-flip-box__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Icon or image of one side.
	 *
	 * @param array  $s Settings.
	 * @param string $p front|back.
	 * @return string
	 */
	private function media( $s, $p ) {
		if ( 'icon' === $s[ $p . '_media' ] ) {
			$icon = Icons_Manager::try_get_icon_html( $s[ $p . '_icon' ], array( 'aria-hidden' => 'true' ) );
			return $icon ? '<div class="lgae-flip-box__icon">' . $icon . '</div>' : '';
		}
		if ( 'image' === $s[ $p . '_media' ] && ! empty( $s[ $p . '_image' ]['url'] ) ) {
			$id  = isset( $s[ $p . '_image' ]['id'] ) ? (int) $s[ $p . '_image' ]['id'] : 0;
			$img = $id ? wp_get_attachment_image( $id, 'medium', false, array( 'loading' => 'lazy' ) ) : '';
			$img = $img ? $img : '<img src="' . esc_url( $s[ $p . '_image' ]['url'] ) . '" alt="" loading="lazy" />';
			return '<div class="lgae-flip-box__image">' . $img . '</div>';
		}
		return '';
	}

	/**
	 * One side.
	 *
	 * @param array  $s   Settings.
	 * @param string $p   front|back.
	 * @param string $tag Title tag.
	 * @return string
	 */
	private function side( $s, $p, $tag ) {
		$out = '<div class="lgae-flip-box__side lgae-flip-box__' . $p . '"><div class="lgae-flip-box__layer">' . $this->media( $s, $p );
		if ( '' !== trim( (string) $s[ $p . '_title' ] ) ) {
			$out .= '<' . $tag . ' class="lgae-flip-box__title">' . esc_html( $s[ $p . '_title' ] ) . '</' . $tag . '>';
		}
		if ( '' !== trim( (string) $s[ $p . '_text' ] ) ) {
			$out .= '<p class="lgae-flip-box__text">' . esc_html( $s[ $p . '_text' ] ) . '</p>';
		}
		if ( 'back' === $p && '' !== trim( (string) $s['button_text'] ) ) {
			if ( ! empty( $s['link']['url'] ) ) {
				$this->add_link_attributes( 'link', $s['link'] );
				$out .= '<div class="lgae-flip-box__actions"><a class="lgae-flip-box__btn" ' . $this->get_render_attribute_string( 'link' ) . '>' . esc_html( $s['button_text'] ) . '</a></div>';
			} else {
				$out .= '<div class="lgae-flip-box__actions"><span class="lgae-flip-box__btn">' . esc_html( $s['button_text'] ) . '</span></div>';
			}
		}
		return $out . '</div></div>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$tag     = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div' ), true ) ? $s['title_tag'] : 'h3';
		$effect  = in_array( $s['effect'], array( 'flip', 'slide', 'push', 'fade', 'zoom-in', 'zoom-out' ), true ) ? $s['effect'] : 'flip';
		$dir     = in_array( $s['direction'], array( 'left', 'right', 'up', 'down' ), true ) ? $s['direction'] : 'left';
		$trigger = 'click' === $s['trigger'] ? 'click' : 'hover';
		$cls     = 'lgae-flip-box lgae-flip-box--' . $effect . ' lgae-flip-box--dir-' . $dir . ' lgae-flip-box--' . $trigger . ( 'flip' === $effect && 'yes' === $s['depth'] ? ' lgae-flip-box--depth' : '' );

		echo '<div class="' . esc_attr( $cls ) . '"><div class="lgae-flip-box__card">';
		echo $this->side( $s, 'front', $tag ) . $this->side( $s, 'back', $tag ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in side(); $tag is from a fixed list.
		echo '</div>';
		if ( 'click' === $trigger ) {
			echo '<button type="button" class="lgae-flip-box__toggle" aria-pressed="false">' . esc_html__( 'Show the other side', 'laghavi-addons-for-elementor' ) . '</button>';
		}
		echo '</div>';
	}
}
