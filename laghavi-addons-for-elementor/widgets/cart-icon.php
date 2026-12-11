<?php
/**
 * Cart Icon (WooCommerce): a cart icon with the item count and total that opens the mini cart or links to the cart page.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;

/**
 * Cart Icon widget.
 */
class LGAE_Widget_Cart_Icon extends LGAE_Widget {

	const LGAE_KEY = 'cart-icon';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart';
	}

	/**
	 * WooCommerce refreshes the mini cart with its cart fragments script.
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
	 * Built-in icons.
	 *
	 * @param string $name bag|cart|basket.
	 * @return string
	 */
	private static function svg( $name ) {
		$p = array(
			'bag'    => '<path d="M5 8h14l-1 12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1Z"/><path d="M9 10V7a3 3 0 0 1 6 0v3"/>',
			'cart'   => '<path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="16.5" cy="19.5" r="1.4"/>',
			'basket' => '<path d="M3 10h18l-2 10H5Z"/><path d="M8 10l3-6M16 10l-3-6M9 14v3M15 14v3M12 14v3"/>',
		);
		$d = isset( $p[ $name ] ) ? $p[ $name ] : $p['bag'];
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_cart', array( 'label' => __( 'Cart icon', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'icon_style',
			array(
				'label'   => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bag',
				'options' => array(
					'bag'    => __( 'Shopping bag', 'laghavi-addons-for-elementor' ),
					'cart'   => __( 'Trolley', 'laghavi-addons-for-elementor' ),
					'basket' => __( 'Basket', 'laghavi-addons-for-elementor' ),
					'custom' => __( 'Choose an icon', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Custom icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-shopping-cart',
					'library' => 'fa-solid',
				),
				'condition' => array( 'icon_style' => 'custom' ),
			)
		);
		$this->add_control(
			'action',
			array(
				'label'   => __( 'When clicked', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dropdown',
				'options' => array(
					'dropdown' => __( 'Open the mini cart', 'laghavi-addons-for-elementor' ),
					'link'     => __( 'Go to the cart page', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'open_on',
			array(
				'label'     => __( 'Open the mini cart on', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'click',
				'options'   => array(
					'click' => __( 'Click', 'laghavi-addons-for-elementor' ),
					'hover' => __( 'Hover', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'action' => 'dropdown' ),
			)
		);
		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show number of items', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'Hide the number when the cart is empty', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'show_count' => 'yes' ),
			)
		);
		$this->add_control(
			'show_total',
			array(
				'label'        => __( 'Show cart total', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'total_position',
			array(
				'label'     => __( 'Total position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'before',
				'options'   => array(
					'before' => __( 'Before the icon', 'laghavi-addons-for-elementor' ),
					'after'  => __( 'After the icon', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'show_total' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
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
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => 'justify-content: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: icon ---------- */
		$this->start_controls_section(
			'section_icon_style',
			array(
				'label' => __( 'Icon and total', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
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
						'min' => 12,
						'max' => 60,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_hover',
			array(
				'label'     => __( 'Colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-hover: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'total_type',
				'label'     => __( 'Total font', 'laghavi-addons-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgae-cart-icon__total',
				'condition' => array( 'show_total' => 'yes' ),
			)
		);
		$this->add_control(
			'badge_heading',
			array(
				'label'     => __( 'Number badge', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'show_count' => 'yes' ),
			)
		);
		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-badge-bg: {{VALUE}};' ),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);
		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-badge-color: {{VALUE}};' ),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: mini cart ---------- */
		$this->start_controls_section(
			'section_mini_style',
			array(
				'label'     => __( 'Mini cart', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'action' => 'dropdown' ),
			)
		);
		$this->add_responsive_control(
			'mini_width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 240,
						'max' => 520,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-mini-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'mini_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-mini-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'mini_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-mini-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'mini_btn_bg',
			array(
				'label'     => __( 'Button background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-btn-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'mini_btn_color',
			array(
				'label'     => __( 'Button text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-cart-icon' => '--lgae-cart-btn-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'mini_shadow',
				'selector' => '{{WRAPPER}} .lgae-cart-icon__dropdown',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * The cart, when WooCommerce has one for this request.
	 *
	 * @return WC_Cart|null
	 */
	private static function cart() {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		$wc = WC();
		return isset( $wc->cart ) && $wc->cart ? $wc->cart : null;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$cart   = self::cart();
		$count  = $cart ? (int) $cart->get_cart_contents_count() : 0;
		$total  = $cart ? $cart->get_cart_subtotal() : ( function_exists( 'wc_price' ) ? wc_price( 0 ) : '' );
		$action = 'link' === $s['action'] ? 'link' : 'dropdown';
		$uid    = 'lgae-cart-' . $this->get_id();
		$url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
		$cls    = 'lgae-cart-icon lgae-cart-icon--' . $action . ( 'hover' === $s['open_on'] && 'dropdown' === $action ? ' lgae-cart-icon--hover' : '' ) . ( 'yes' === $s['hide_empty'] ? ' lgae-cart-icon--hide-empty' : '' ) . ( 0 === $count ? ' is-empty' : '' );
		$data   = array( 'api' => esc_url_raw( rest_url( 'wc/store/v1/cart' ) ) );

		$icon = '';
		if ( 'custom' === $s['icon_style'] && ! empty( $s['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			$icon = ob_get_clean();
		} else {
			$icon = self::svg( $s['icon_style'] );
		}
		/* translators: %d: number of items. */
		$label = sprintf( _n( 'Cart, %d item', 'Cart, %d items', $count, 'laghavi-addons-for-elementor' ), $count );
		$inner = '<span class="lgae-cart-icon__icon">' . $icon;
		if ( 'yes' === $s['show_count'] ) {
			$inner .= '<span class="lgae-cart-icon__count" aria-hidden="true">' . esc_html( number_format_i18n( $count ) ) . '</span>';
		}
		$inner     .= '</span>';
		$total_html = 'yes' === $s['show_total'] ? '<span class="lgae-cart-icon__total">' . wp_kses_post( $total ) . '</span>' : '';
		$inner      = 'after' === $s['total_position'] ? $inner . $total_html : $total_html . $inner;
		$inner     .= '<span class="lgae-sr-only lgae-cart-icon__label">' . esc_html( $label ) . '</span>';

		echo '<div class="' . esc_attr( $cls ) . '" data-lgae-cart="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( 'link' === $action ) {
			echo '<a class="lgae-cart-icon__button" href="' . esc_url( $url ) . '">' . $inner . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		} else {
			echo '<button type="button" class="lgae-cart-icon__button" aria-expanded="false" aria-controls="' . esc_attr( $uid . '-mini' ) . '">' . $inner . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			echo '<div class="lgae-cart-icon__dropdown" id="' . esc_attr( $uid . '-mini' ) . '">';
			echo '<div class="lgae-cart-icon__head"><span>' . esc_html__( 'Your cart', 'laghavi-addons-for-elementor' ) . '</span><a href="' . esc_url( $url ) . '">' . esc_html__( 'View cart', 'laghavi-addons-for-elementor' ) . '</a></div>';
			echo '<div class="widget_shopping_cart_content">';
			if ( $cart && function_exists( 'woocommerce_mini_cart' ) ) {
				woocommerce_mini_cart();
			} else {
				echo '<p class="woocommerce-mini-cart__empty-message">' . esc_html__( 'No products in the cart.', 'laghavi-addons-for-elementor' ) . '</p>';
			}
			echo '</div></div>';
		}
		echo '</div>';
	}
}
