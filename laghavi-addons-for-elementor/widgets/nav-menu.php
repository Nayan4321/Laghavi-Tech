<?php
/**
 * Navigation Menu: a WordPress menu, horizontal or vertical, with dropdown submenus (hover or click, keyboard friendly),
 * hover effects and a mobile toggle that opens a dropdown or an off-canvas panel.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Icons_Manager;

require_once __DIR__ . '/class-lgae-nav-menu-walker.php';

/**
 * Navigation Menu widget.
 */
class LGAE_Widget_Nav_Menu extends LGAE_Widget {

	const LGAE_KEY = 'nav-menu';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-nav-menu';
	}

	/**
	 * Menus to choose from.
	 *
	 * @return array term_id => name
	 */
	private static function menus() {
		$out = array();
		foreach ( wp_get_nav_menus() as $m ) {
			$out[ (string) $m->term_id ] = $m->name;
		}
		return $out;
	}

	/**
	 * The menu to use when none is chosen: the one in the theme's first menu location, else the first menu.
	 *
	 * @param array $menus Menus.
	 * @return string
	 */
	private static function default_menu( $menus ) {
		foreach ( (array) get_nav_menu_locations() as $id ) {
			if ( $id && isset( $menus[ (string) $id ] ) ) {
				return (string) $id;
			}
		}
		return $menus ? (string) array_key_first( $menus ) : '';
	}

	/**
	 * Small SVGs.
	 *
	 * @param string $name chevron|plus|caret|bars|close.
	 * @return string
	 */
	private static function svg( $name ) {
		$p = array(
			'chevron' => '<path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>',
			'caret'   => '<path d="M7 10l5 5 5-5z" fill="currentColor"/>',
			'plus'    => '<path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>',
			'bars'    => '<path d="M3 6h18M3 12h18M3 18h18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>',
			'close'   => '<path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>',
		);
		return isset( $p[ $name ] ) ? '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>' : '';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$menus = self::menus();

		/* ---------- Content: menu ---------- */
		$this->start_controls_section( 'section_menu', array( 'label' => __( 'Menu', 'laghavi-addons-for-elementor' ) ) );
		if ( $menus ) {
			$this->add_control(
				'menu',
				array(
					'label'       => __( 'Menu', 'laghavi-addons-for-elementor' ),
					'type'        => Controls_Manager::SELECT,
					'options'     => $menus,
					'default'     => self::default_menu( $menus ),
					'description' => __( 'Edit your menus in Appearance › Menus.', 'laghavi-addons-for-elementor' ),
				)
			);
		} else {
			$this->add_control(
				'no_menu',
				array(
					'type'       => Controls_Manager::ALERT,
					'alert_type' => 'info',
					'content'    => __( 'You have no menus yet. Create one in Appearance › Menus. Until then your top-level pages are shown.', 'laghavi-addons-for-elementor' ),
				)
			);
		}
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal', 'laghavi-addons-for-elementor' ),
					'vertical'   => __( 'Vertical', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-start',
				'options'   => array(
					'flex-start'    => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'        => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'      => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
					'space-between' => array(
						'title' => __( 'Spread out', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-justify: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'open_on',
			array(
				'label'     => __( 'Open submenus on', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'hover',
				'options'   => array(
					'hover' => __( 'Hover', 'laghavi-addons-for-elementor' ),
					'click' => __( 'Click', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'indicator',
			array(
				'label'   => __( 'Submenu indicator', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'chevron',
				'options' => array(
					'chevron' => __( 'Chevron', 'laghavi-addons-for-elementor' ),
					'caret'   => __( 'Triangle', 'laghavi-addons-for-elementor' ),
					'plus'    => __( 'Plus', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'pointer',
			array(
				'label'     => __( 'Hover effect', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'underline',
				'options'   => array(
					'none'       => __( 'None', 'laghavi-addons-for-elementor' ),
					'underline'  => __( 'Underline', 'laghavi-addons-for-elementor' ),
					'overline'   => __( 'Overline', 'laghavi-addons-for-elementor' ),
					'double'     => __( 'Lines above and below', 'laghavi-addons-for-elementor' ),
					'background' => __( 'Background', 'laghavi-addons-for-elementor' ),
					'text'       => __( 'Text colour only', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'pointer_anim',
			array(
				'label'     => __( 'Effect animation', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'grow',
				'options'   => array(
					'grow'  => __( 'Grow from the centre', 'laghavi-addons-for-elementor' ),
					'slide' => __( 'Slide from the left', 'laghavi-addons-for-elementor' ),
					'fade'  => __( 'Fade', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'pointer' => array( 'underline', 'overline', 'double', 'background' ) ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: mobile ---------- */
		$this->start_controls_section( 'section_mobile', array( 'label' => __( 'Mobile menu', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'breakpoint',
			array(
				'label'   => __( 'Show the menu button on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tablet',
				'options' => array(
					'mobile' => __( 'Mobile (up to 767px)', 'laghavi-addons-for-elementor' ),
					'tablet' => __( 'Tablet and mobile (up to 1024px)', 'laghavi-addons-for-elementor' ),
					'all'    => __( 'All screens', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'Never', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'mobile_style',
			array(
				'label'     => __( 'Menu opens as', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dropdown',
				'options'   => array(
					'dropdown'  => __( 'Dropdown below the button', 'laghavi-addons-for-elementor' ),
					'offcanvas' => __( 'Side panel (off-canvas)', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);
		$this->add_control(
			'offcanvas_side',
			array(
				'label'     => __( 'Panel side', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'right',
				'options'   => array(
					'left'  => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'condition' => array(
					'breakpoint!'  => 'none',
					'mobile_style' => 'offcanvas',
				),
			)
		);
		$this->add_control(
			'full_width',
			array(
				'label'        => __( 'Full-width dropdown', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array(
					'breakpoint!'  => 'none',
					'mobile_style' => 'dropdown',
				),
			)
		);
		$this->add_responsive_control(
			'toggle_align',
			array(
				'label'     => __( 'Button alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-end',
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-toggle-align: {{VALUE}};' ),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);
		$this->add_control(
			'toggle_text',
			array(
				'label'       => __( 'Button text (optional)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Menu', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'breakpoint!' => 'none' ),
			)
		);
		$this->add_control(
			'toggle_icon',
			array(
				'label'       => __( 'Button icon', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the built-in three-line icon.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'breakpoint!' => 'none' ),
			)
		);
		$this->add_control(
			'close_on_click',
			array(
				'label'        => __( 'Close after a link is clicked', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Useful for one-page sites with #anchor links.', 'laghavi-addons-for-elementor' ),
				'condition'    => array( 'breakpoint!' => 'none' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: main menu ---------- */
		$this->start_controls_section(
			'section_main_style',
			array(
				'label' => __( 'Main menu', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_type',
				'selector' => '{{WRAPPER}} .lgae-nav-menu__item--top > .lgae-nav-menu__link',
			)
		);
		$this->add_responsive_control(
			'item_pad_x',
			array(
				'label'      => __( 'Item side padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-pad-x: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'item_pad_y',
			array(
				'label'      => __( 'Item top and bottom padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-pad-y: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Space between items', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->start_controls_tabs( 'item_tabs' );
		$this->start_controls_tab( 'item_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'item_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'item_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'item_color_hover',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-color-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'pointer_color',
			array(
				'label'     => __( 'Effect colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-pointer: {{VALUE}};' ),
				'condition' => array( 'pointer!' => array( 'none', 'text' ) ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'item_active', array( 'label' => __( 'Current', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'item_color_active',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-color-active: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control(
			'pointer_width',
			array(
				'label'      => __( 'Line thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 10,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-line: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'pointer' => array( 'underline', 'overline', 'double' ) ),
				'separator'  => 'before',
			)
		);
		$this->add_control(
			'item_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'pointer' => 'background' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: submenu ---------- */
		$this->start_controls_section(
			'section_sub_style',
			array(
				'label' => __( 'Submenu', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sub_type',
				'selector' => '{{WRAPPER}} .lgae-nav-menu__link--sub',
			)
		);
		$this->add_control(
			'sub_width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 420,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-sub-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'sub_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-sub-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sub_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-sub-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sub_color_hover',
			array(
				'label'     => __( 'Text colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-sub-color-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sub_bg_hover',
			array(
				'label'     => __( 'Background on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-sub-bg-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sub_pad',
			array(
				'label'      => __( 'Item padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu__link--sub' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'sub_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 24 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-sub-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'sub_border',
				'selector' => '{{WRAPPER}} .lgae-nav-menu__sub',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'sub_shadow',
				'selector' => '{{WRAPPER}} .lgae-nav-menu__sub',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: menu button ---------- */
		$this->start_controls_section(
			'section_toggle_style',
			array(
				'label'     => __( 'Menu button', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);
		$this->add_control(
			'toggle_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 14,
						'max' => 48,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-toggle-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-toggle-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'toggle_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-toggle-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'toggle_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-toggle-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: mobile menu ---------- */
		$this->start_controls_section(
			'section_panel_style',
			array(
				'label'     => __( 'Mobile menu', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);
		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-panel-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'panel_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-panel-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'panel_color_hover',
			array(
				'label'     => __( 'Text colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-panel-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'panel_divider',
			array(
				'label'     => __( 'Line between items', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-panel-line: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'panel_pad',
			array(
				'label'      => __( 'Item padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-panel-pad: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'panel_width',
			array(
				'label'      => __( 'Side panel width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 220,
						'max' => 520,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-panel-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'mobile_style' => 'offcanvas' ),
			)
		);
		$this->add_control(
			'overlay',
			array(
				'label'     => __( 'Page overlay', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-nav-menu' => '--lgae-nav-overlay: {{VALUE}};' ),
				'condition' => array( 'mobile_style' => 'offcanvas' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Menu items as <li> markup.
	 *
	 * @param array  $s   Settings.
	 * @param string $uid Unique ID.
	 * @param string $ind Indicator markup.
	 * @return array html, label
	 */
	private function items( $s, $uid, $ind ) {
		$menus   = self::menus();
		$menu_id = isset( $s['menu'] ) && isset( $menus[ (string) $s['menu'] ] ) ? (int) $s['menu'] : (int) self::default_menu( $menus );
		if ( $menu_id ) {
			// Walk the items ourselves (not wp_nav_menu()) so other plugins' menu filters cannot change our markup.
			$items = wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) );
			$html  = '';
			if ( $items ) {
				_wp_menu_item_classes_by_context( $items );
				$parents = array();
				foreach ( $items as $item ) {
					if ( $item->menu_item_parent ) {
						$parents[ (int) $item->menu_item_parent ] = true;
					}
				}
				$sorted = array();
				foreach ( $items as $item ) {
					if ( isset( $parents[ (int) $item->ID ] ) ) {
						$item->classes   = (array) $item->classes;
						$item->classes[] = 'menu-item-has-children';
					}
					$sorted[ (int) $item->menu_order ] = $item;
				}
				ksort( $sorted );
				$walker            = new LGAE_Nav_Menu_Walker();
				$walker->uid       = $uid;
				$walker->indicator = $ind;
				$html              = $walker->walk( $sorted, 4, (object) array() );
			}
			return array( (string) $html, $menus[ (string) $menu_id ] );
		}
		$html = '';
		foreach ( get_pages(
			array(
				'parent'      => 0,
				'number'      => 6,
				'sort_column' => 'menu_order,post_title',
			)
		) as $p ) {
			$cur   = is_page( $p->ID );
			$html .= '<li class="lgae-nav-menu__item lgae-nav-menu__item--top' . ( $cur ? ' is-current' : '' ) . '"><a class="lgae-nav-menu__link' . ( $cur ? ' is-current' : '' ) . '" href="' . esc_url( get_permalink( $p ) ) . '"' . ( $cur ? ' aria-current="page"' : '' ) . '><span class="lgae-nav-menu__text">' . esc_html( get_the_title( $p ) ) . '</span></a></li>';
		}
		return array( $html, __( 'Main menu', 'laghavi-addons-for-elementor' ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$uid    = 'lgae-nav-' . $this->get_id();
		$layout = 'vertical' === $s['layout'] ? 'vertical' : 'horizontal';
		$open   = 'click' === $s['open_on'] ? 'click' : 'hover';
		$ind    = in_array( $s['indicator'], array( 'chevron', 'caret', 'plus' ), true ) ? $s['indicator'] : 'chevron';
		$bp     = in_array( $s['breakpoint'], array( 'mobile', 'tablet', 'all', 'none' ), true ) ? $s['breakpoint'] : 'tablet';
		$mstyle = 'offcanvas' === $s['mobile_style'] ? 'offcanvas' : 'dropdown';
		$ptr    = in_array( $s['pointer'], array( 'none', 'underline', 'overline', 'double', 'background', 'text' ), true ) ? $s['pointer'] : 'underline';
		$anim   = in_array( $s['pointer_anim'], array( 'grow', 'slide', 'fade' ), true ) ? $s['pointer_anim'] : 'grow';

		list( $items, $label ) = $this->items( $s, $uid, self::svg( $ind ) );
		if ( '' === trim( $items ) ) {
			return;
		}

		$cls = array(
			'lgae-nav-menu',
			'lgae-nav-menu--' . $layout,
			'lgae-nav-menu--open-' . $open,
			'lgae-nav-menu--bp-' . $bp,
			'lgae-nav-menu--' . $mstyle,
			'lgae-nav-menu--pointer-' . $ptr,
			'lgae-nav-menu--anim-' . $anim,
			'lgae-nav-menu--ind-' . $ind,
		);
		if ( 'offcanvas' === $mstyle ) {
			$cls[] = 'lgae-nav-menu--side-' . ( 'left' === $s['offcanvas_side'] ? 'left' : 'right' );
		} elseif ( 'yes' === $s['full_width'] ) {
			$cls[] = 'lgae-nav-menu--full';
		}
		$data = array(
			'open'  => $open,
			'close' => 'yes' === $s['close_on_click'],
		);
		echo '<nav class="' . esc_attr( implode( ' ', $cls ) ) . '" aria-label="' . esc_attr( $label ) . '" data-lgae-nav="' . esc_attr( wp_json_encode( $data ) ) . '">';

		if ( 'none' !== $bp ) {
			$text = trim( (string) $s['toggle_text'] );
			echo '<button type="button" class="lgae-nav-menu__toggle" aria-expanded="false" aria-controls="' . esc_attr( $uid . '-panel' ) . '">';
			echo '<span class="lgae-nav-menu__toggle-icon lgae-nav-menu__toggle-icon--open">';
			if ( ! empty( $s['toggle_icon']['value'] ) ) {
				Icons_Manager::render_icon( $s['toggle_icon'], array( 'aria-hidden' => 'true' ) );
			} else {
				echo self::svg( 'bars' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			}
			echo '</span><span class="lgae-nav-menu__toggle-icon lgae-nav-menu__toggle-icon--close">' . self::svg( 'close' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			if ( '' !== $text ) {
				echo '<span class="lgae-nav-menu__toggle-text">' . esc_html( $text ) . '</span>';
			} else {
				echo '<span class="lgae-sr-only">' . esc_html__( 'Menu', 'laghavi-addons-for-elementor' ) . '</span>';
			}
			echo '</button>';
		}

		echo '<div class="lgae-nav-menu__panel" id="' . esc_attr( $uid . '-panel' ) . '">';
		if ( 'none' !== $bp && 'offcanvas' === $mstyle ) {
			echo '<button type="button" class="lgae-nav-menu__close" aria-label="' . esc_attr__( 'Close menu', 'laghavi-addons-for-elementor' ) . '">' . self::svg( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		}
		echo '<ul class="lgae-nav-menu__list">' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by the walker from escaped parts.
		echo '</div>';
		if ( 'none' !== $bp && 'offcanvas' === $mstyle ) {
			echo '<div class="lgae-nav-menu__overlay"></div>';
		}
		echo '</nav>';
	}
}
