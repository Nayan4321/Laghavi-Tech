<?php
/**
 * Info Box: an icon, image or number with a title, text and button – on top or at the side, with hover effects.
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
 * Info box widget.
 */
class LGAE_Widget_Info_Box extends LGAE_Widget {

	const LGAE_KEY = 'info-box';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-info-box';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content: media ---------- */
		$this->start_controls_section( 'section_media', array( 'label' => __( 'Icon or image', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'media',
			array(
				'label'   => __( 'Show', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => array(
					'icon'   => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'image'  => __( 'Image', 'laghavi-addons-for-elementor' ),
					'number' => __( 'Number or short text', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'Nothing', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-rocket',
					'library' => 'fa-solid',
				),
				'condition' => array( 'media' => 'icon' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'media' => 'image' ),
			)
		);
		$this->add_control(
			'number',
			array(
				'label'     => __( 'Number or text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '01',
				'condition' => array( 'media' => 'number' ),
			)
		);
		$this->add_responsive_control(
			'position',
			array(
				'label'        => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'default'      => 'top',
				'toggle'       => false,
				'options'      => array(
					'left'  => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'top'   => array(
						'title' => __( 'Top', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
					'right' => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'prefix_class' => 'lgae-ib%s-pos-',
				'condition'    => array( 'media!' => 'none' ),
			)
		);
		$this->add_control(
			'v_align',
			array(
				'label'     => __( 'Line up with the text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex-start',
				'options'   => array(
					'flex-start' => __( 'Top', 'laghavi-addons-for-elementor' ),
					'center'     => __( 'Middle', 'laghavi-addons-for-elementor' ),
					'flex-end'   => __( 'Bottom', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-valign: {{VALUE}};' ),
				'condition' => array(
					'media!'    => 'none',
					'position!' => 'top',
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: text ---------- */
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Text', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Launch faster', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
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
				'default' => __( 'Ready-made sections that look right on every screen, so you can spend your time on the content.', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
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
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: link ---------- */
		$this->start_controls_section( 'section_link', array( 'label' => __( 'Link and button', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$this->add_control(
			'link_on',
			array(
				'label'   => __( 'Link on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'button',
				'options' => array(
					'button' => __( 'Button', 'laghavi-addons-for-elementor' ),
					'title'  => __( 'Title', 'laghavi-addons-for-elementor' ),
					'box'    => __( 'Whole box', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_button',
			array(
				'label'        => __( 'Show button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Learn more', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_button' => 'yes' ),
			)
		);
		$this->add_control(
			'button_style',
			array(
				'label'     => __( 'Button look', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'text',
				'options'   => array(
					'text'    => __( 'Text link with arrow', 'laghavi-addons-for-elementor' ),
					'filled'  => __( 'Filled', 'laghavi-addons-for-elementor' ),
					'outline' => __( 'Outline', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'show_button' => 'yes' ),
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
		$this->add_control(
			'hover',
			array(
				'label'   => __( 'Hover effect', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lift',
				'options' => array(
					'none'   => __( 'None', 'laghavi-addons-for-elementor' ),
					'lift'   => __( 'Lift with shadow', 'laghavi-addons-for-elementor' ),
					'fill'   => __( 'Colour fill from the bottom', 'laghavi-addons-for-elementor' ),
					'border' => __( 'Coloured line at the bottom', 'laghavi-addons-for-elementor' ),
					'icon'   => __( 'Spin the icon', 'laghavi-addons-for-elementor' ),
					'zoom'   => __( 'Grow a little', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'accent',
			array(
				'label'     => __( 'Hover colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-accent: {{VALUE}};' ),
				'condition' => array( 'hover' => array( 'fill', 'border' ) ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'box_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .lgae-info-box',
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .lgae-info-box',
			)
		);
		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgae-info-box',
			)
		);
		$this->add_control(
			'equal_height',
			array(
				'label'        => __( 'Fill the column height', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'selectors'    => array( '{{WRAPPER}}, {{WRAPPER}} .lgae-info-box' => 'height: 100%;' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: icon ---------- */
		$this->start_controls_section(
			'section_icon_style',
			array(
				'label'     => __( 'Icon, image or number', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'media!' => 'none' ),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'     => __( 'Shape behind', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'circle',
				'options'   => array(
					'none'    => __( 'None', 'laghavi-addons-for-elementor' ),
					'circle'  => __( 'Circle', 'laghavi-addons-for-elementor' ),
					'rounded' => __( 'Rounded square', 'laghavi-addons-for-elementor' ),
					'square'  => __( 'Square', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'media!' => 'image' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon or number size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 120,
					),
				),
				'default'    => array(
					'size' => 28,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-icon: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'media!' => 'image' ),
			)
		);
		$this->add_responsive_control(
			'box_size',
			array(
				'label'      => __( 'Shape size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 220,
					),
				),
				'default'    => array(
					'size' => 72,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-box: {{SIZE}}{{UNIT}};' ),
				'condition'  => array(
					'media!' => 'image',
					'shape!' => 'none',
				),
			)
		);
		$this->add_responsive_control(
			'image_w',
			array(
				'label'      => __( 'Image width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 600,
					),
				),
				'default'    => array(
					'size' => 120,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box__image' => 'width: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'media' => 'image' ),
			)
		);
		$this->add_control(
			'image_radius',
			array(
				'label'      => __( 'Image corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'max' => 200 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box__image img' => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'media' => 'image' ),
			)
		);
		$this->start_controls_tabs( 'tabs_icon', array( 'condition' => array( 'media!' => 'image' ) ) );
		$this->start_controls_tab( 'tab_icon_n', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-icon-c: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Shape colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#fde7f0',
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-icon-bg: {{VALUE}};' ),
				'condition' => array( 'shape!' => 'none' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_icon_h', array( 'label' => __( 'Box hover', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'icon_color_h',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-icon-c-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_bg_h',
			array(
				'label'     => __( 'Shape colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-icon-bg-h: {{VALUE}};' ),
				'condition' => array( 'shape!' => 'none' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'number_type',
				'label'     => __( 'Number font', 'laghavi-addons-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgae-info-box__number',
				'condition' => array( 'media' => 'number' ),
			)
		);
		$this->add_responsive_control(
			'media_gap',
			array(
				'label'      => __( 'Space to the text', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 100 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-gap: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Title and text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-title: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_color_h',
			array(
				'label'     => __( 'Title colour on box hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-title-h: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-info-box__title',
			)
		);
		$this->add_responsive_control(
			'title_gap',
			array(
				'label'      => __( 'Space below the title', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-text: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'text_color_h',
			array(
				'label'     => __( 'Text colour on box hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-text-h: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_type',
				'label'    => __( 'Text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-info-box__text',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: button ---------- */
		$this->start_controls_section(
			'section_button_style',
			array(
				'label'     => __( 'Button', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_button' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-info-box__btn',
			)
		);
		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Main colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-btn: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_text_color',
			array(
				'label'     => __( 'Text colour on filled button', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-btn-fg: {{VALUE}};' ),
				'condition' => array( 'button_style!' => 'text' ),
			)
		);
		$this->add_control(
			'btn_color_h',
			array(
				'label'     => __( 'Colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-info-box' => '--lgae-ib-btn-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'button_style!' => 'text' ),
			)
		);
		$this->add_responsive_control(
			'btn_gap',
			array(
				'label'      => __( 'Space above the button', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-info-box__footer' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Icon, image or number.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function media( $s ) {
		switch ( $s['media'] ) {
			case 'icon':
				$icon = Icons_Manager::try_get_icon_html( $s['icon'], array( 'aria-hidden' => 'true' ) );
				return $icon ? '<span class="lgae-info-box__icon">' . $icon . '</span>' : '';
			case 'number':
				return '' !== (string) $s['number'] ? '<span class="lgae-info-box__icon lgae-info-box__number">' . esc_html( $s['number'] ) . '</span>' : '';
			case 'image':
				$id  = isset( $s['image']['id'] ) ? (int) $s['image']['id'] : 0;
				$img = $id ? wp_get_attachment_image( $id, 'medium_large', false, array( 'loading' => 'lazy' ) ) : '';
				if ( ! $img && ! empty( $s['image']['url'] ) ) {
					$img = '<img src="' . esc_url( $s['image']['url'] ) . '" alt="" loading="lazy" />';
				}
				return $img ? '<span class="lgae-info-box__image">' . $img . '</span>' : '';
		}
		return '';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$tag     = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['title_tag'] : 'h3';
		$has_url = ! empty( $s['link']['url'] );
		$link_on = in_array( $s['link_on'], array( 'button', 'title', 'box' ), true ) ? $s['link_on'] : 'button';
		$shape   = in_array( $s['shape'], array( 'none', 'circle', 'rounded', 'square' ), true ) ? $s['shape'] : 'circle';
		$hover   = in_array( $s['hover'], array( 'none', 'lift', 'fill', 'border', 'icon', 'zoom' ), true ) ? $s['hover'] : 'none';
		$bstyle  = in_array( $s['button_style'], array( 'text', 'filled', 'outline' ), true ) ? $s['button_style'] : 'text';
		if ( $has_url ) {
			$this->add_link_attributes( 'link', $s['link'] );
		}
		$media = 'none' !== $s['media'] ? $this->media( $s ) : '';
		$cls   = 'lgae-info-box lgae-info-box--hover-' . $hover . ' lgae-info-box--shape-' . ( 'image' === $s['media'] ? 'none' : $shape );
		if ( $has_url && 'box' === $link_on ) {
			$cls .= ' lgae-info-box--linked';
		}

		echo '<div class="' . esc_attr( $cls ) . '">';
		if ( $media ) {
			echo '<div class="lgae-info-box__media">' . $media . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in media().
		}
		echo '<div class="lgae-info-box__body">';
		if ( '' !== trim( (string) $s['title'] ) ) {
			echo '<' . esc_html( $tag ) . ' class="lgae-info-box__title">';
			if ( $has_url && in_array( $link_on, array( 'title', 'box' ), true ) ) {
				// The whole-box link stretches over the box from the title, so it stays one real link.
				echo '<a class="lgae-info-box__title-link" ' . $this->get_render_attribute_string( 'link' ) . '>' . esc_html( $s['title'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attributes.
			} else {
				echo esc_html( $s['title'] );
			}
			echo '</' . esc_html( $tag ) . '>';
		}
		if ( '' !== trim( (string) $s['text'] ) ) {
			echo '<div class="lgae-info-box__text">' . wp_kses_post( wpautop( $s['text'] ) ) . '</div>';
		}
		if ( 'yes' === $s['show_button'] && '' !== trim( (string) $s['button_text'] ) ) {
			$arrow = 'text' === $bstyle ? '<span class="lgae-info-box__arrow" aria-hidden="true">&rarr;</span>' : '';
			echo '<div class="lgae-info-box__footer">';
			if ( $has_url && 'button' === $link_on ) {
				echo '<a class="lgae-info-box__btn lgae-info-box__btn--' . esc_attr( $bstyle ) . '" ' . $this->get_render_attribute_string( 'link' ) . '>' . esc_html( $s['button_text'] ) . $arrow . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attributes.
			} else {
				echo '<span class="lgae-info-box__btn lgae-info-box__btn--' . esc_attr( $bstyle ) . '">' . esc_html( $s['button_text'] ) . $arrow . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static arrow markup.
			}
			echo '</div>';
		}
		echo '</div></div>';
	}
}
