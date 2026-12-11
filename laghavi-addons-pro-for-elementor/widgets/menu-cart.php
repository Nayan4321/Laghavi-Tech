<?php
/**
 * Menu Cart: a cart icon with item count and subtotal that opens a side panel with the mini cart,
 * where shoppers can change quantities or remove items without leaving the page.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Menu Cart widget.
 */
class LGAEP_Widget_Menu_Cart extends LGAE_Woo_Widget {

	const LGAE_KEY = 'menu-cart';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart';
	}

	/**
	 * WooCommerce keeps the count and panel fresh with its cart fragments.
	 *
	 * @return array
	 */
	public function get_script_depends(): array {
		$deps = parent::get_script_depends();
		if ( wp_script_is( 'wc-cart-fragments', 'registered' ) ) {
			$deps[] = 'wc-cart-fragments';
		}
		return $deps;
	}

	/**
	 * The count belongs to the visitor.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-pro-for-elementor/';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Menu cart', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bag',
				'options' => array(
					'bag'    => __( 'Shopping bag', 'laghavi-addons-pro-for-elementor' ),
					'cart'   => __( 'Trolley', 'laghavi-addons-pro-for-elementor' ),
					'basket' => __( 'Basket', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'count_style',
			array(
				'label'   => __( 'Number of items', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bubble',
				'options' => array(
					'bubble' => __( 'Bubble on the icon', 'laghavi-addons-pro-for-elementor' ),
					'inline' => __( 'Next to the icon', 'laghavi-addons-pro-for-elementor' ),
					'none'   => __( 'Hidden', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->sw( 'hide_zero', __( 'Hide the number when the cart is empty', 'laghavi-addons-pro-for-elementor' ), '', array( 'condition' => array( 'count_style!' => 'none' ) ) );
		$this->sw( 'show_subtotal', __( 'Subtotal', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->add_control(
			'click',
			array(
				'label'     => __( 'On click', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'panel',
				'options'   => array(
					'panel' => __( 'Open the side panel', 'laghavi-addons-pro-for-elementor' ),
					'page'  => __( 'Go to the cart page', 'laghavi-addons-pro-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'side',
			array(
				'label'     => __( 'Panel side', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
					'left'  => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'click' => 'panel' ),
			)
		);
		$this->add_control(
			'panel_title',
			array(
				'label'     => __( 'Panel title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Your cart', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'click' => 'panel' ),
			)
		);
		$this->sw( 'auto_open', __( 'Open the panel when something is added', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'condition' => array( 'click' => 'panel' ) ) );
		$this->sw( 'preview_open', __( 'Keep the panel open while editing', 'laghavi-addons-pro-for-elementor' ), '', array( 'condition' => array( 'click' => 'panel' ) ) );
		$this->align( 'align', array( '{{WRAPPER}} .lgaep-menu-cart' => 'justify-content: {{VALUE}};' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider( 'icon_size', __( 'Icon size', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-icon: {{SIZE}}{{UNIT}};' ), 64 );
		$this->colour( 'icon_color', __( 'Icon colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-color: {{VALUE}};' ) );
		$this->colour( 'icon_bg', __( 'Button background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-btn-bg: {{VALUE}};' ) );
		$this->colour( 'badge_bg', __( 'Number background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-badge-bg: {{VALUE}};' ) );
		$this->colour( 'badge_color', __( 'Number colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-badge: {{VALUE}};' ) );
		$this->typo( 'subtotal_type', __( 'Subtotal font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-menu-cart__toggle', array( 'condition' => array( 'show_subtotal' => 'yes' ) ) );
		$this->padding( 'btn_pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-menu-cart .lgaep-menu-cart__toggle' );
		$this->slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-btn-radius: {{SIZE}}{{UNIT}};' ), 60 );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_panel_style',
			array(
				'label'     => __( 'Side panel', 'laghavi-addons-pro-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'click' => 'panel' ),
			)
		);
		$this->slider( 'panel_width', __( 'Width', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-width: {{SIZE}}{{UNIT}};' ), 720 );
		$this->colour( 'panel_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-panel-bg: {{VALUE}};' ) );
		$this->colour( 'panel_text', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-panel-text: {{VALUE}};' ) );
		$this->colour( 'overlay', __( 'Page shade', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-shade: {{VALUE}};' ) );
		$this->colour( 'accent', __( 'Buttons', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-accent: {{VALUE}};' ) );
		$this->colour( 'accent_text', __( 'Button text', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-mc-accent-text: {{VALUE}};' ) );
		$this->typo( 'panel_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-menu-cart__drawer' );
		$this->end_controls_section();
	}

	/**
	 * Icon drawing.
	 *
	 * @param string $which Icon.
	 * @return string
	 */
	private static function icon_svg( $which ) {
		$paths = array(
			'bag'    => 'M6 8h12l-1 12H7L6 8Zm3 0V6.5a3 3 0 0 1 6 0V8',
			'cart'   => 'M3 4h2.2l2.2 11h10.4l2-8H6.3M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
			'basket' => 'M3 10h18l-2 10H5L3 10Zm4 0 4-6m6 6-4-6M9 14v3m6-3v3',
		);
		$d = isset( $paths[ $which ] ) ? $paths[ $which ] : $paths['bag'];
		return '<svg class="lgaep-menu-cart__icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="' . esc_attr( $d ) . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		if ( ! class_exists( 'LGAEP_Woo_Pro' ) || ! function_exists( 'wc_get_cart_url' ) ) {
			return;
		}
		$s      = $this->get_settings_for_display();
		$panel  = 'page' !== $s['click'];
		$id     = 'lgaep-mc-' . $this->get_id();
		$editor = self::in_editor();
		$cls    = 'lgaep-menu-cart lgaep-menu-cart--count-' . sanitize_html_class( $s['count_style'] );
		if ( 'yes' === $s['hide_zero'] ) {
			$cls .= ' lgaep-menu-cart--hide-zero';
		}
		$opts = array(
			'auto'  => 'yes' === $s['auto_open'] && ! is_cart() && ! is_checkout(),
			'page'  => is_cart() ? 'cart' : ( is_checkout() ? 'checkout' : '' ),
			'ajax'  => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
			'error' => __( 'Sorry, the cart could not be updated. Please try again.', 'laghavi-addons-pro-for-elementor' ),
		);
		echo '<div class="' . esc_attr( $cls ) . '" data-lgaep="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		$inner  = self::icon_svg( $s['icon'] );
		$inner .= LGAEP_Woo_Pro::label_html();
		if ( 'none' !== $s['count_style'] ) {
			$inner .= LGAEP_Woo_Pro::count_html();
		}
		if ( 'yes' === $s['show_subtotal'] ) {
			$inner .= LGAEP_Woo_Pro::subtotal_html();
		}
		if ( $panel ) {
			$open = $editor && 'yes' === $s['preview_open'];
			echo '<button type="button" class="lgaep-menu-cart__toggle" aria-haspopup="dialog" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $id ) . '">' . $inner . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			echo '<div class="lgaep-menu-cart__panel lgaep-menu-cart__panel--' . esc_attr( 'left' === $s['side'] ? 'left' : 'right' ) . ( $open ? ' is-open lgaep-menu-cart__panel--preview' : '' ) . '" id="' . esc_attr( $id ) . '"' . ( $open ? '' : ' hidden' ) . '>';
			echo '<div class="lgaep-menu-cart__shade" data-lgaep-close></div>';
			echo '<div class="lgaep-menu-cart__drawer" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $id ) . '-title" tabindex="-1">';
			echo '<div class="lgaep-menu-cart__head"><h2 class="lgaep-menu-cart__title" id="' . esc_attr( $id ) . '-title">' . esc_html( $s['panel_title'] ) . '</h2>';
			echo '<button type="button" class="lgaep-menu-cart__close" data-lgaep-close aria-label="' . esc_attr__( 'Close the cart', 'laghavi-addons-pro-for-elementor' ) . '"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button></div>';
			echo '<div class="lgaep-menu-cart__status lgae-sr-only" role="status" aria-live="polite"></div>';
			echo LGAEP_Woo_Pro::mini_cart_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
			echo '</div></div>';
		} else {
			echo '<a class="lgaep-menu-cart__toggle" href="' . esc_url( wc_get_cart_url() ) . '">' . $inner . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
		echo '</div>';
	}
}
