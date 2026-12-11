<?php
/**
 * Cart Page: the WooCommerce cart (classic cart) with styling controls for the table, buttons and totals.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Cart page widget.
 */
class LGAE_Widget_Cart_Page extends LGAE_Woo_Widget {

	const LGAE_KEY = 'cart-page';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->start_controls_section( 'section_cart', array( 'label' => __( 'Cart', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'two',
				'options' => array(
					'two' => __( 'Totals next to the cart', 'laghavi-addons-for-elementor' ),
					'one' => __( 'Totals below the cart', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->sw( 'show_coupon', __( 'Coupon field', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_cross_sells', __( '"You may be interested in" products', 'laghavi-addons-for-elementor' ), '' );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Tip: set this page as the Cart page in WooCommerce > Settings > Advanced so links and redirects lead here.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		/* Table */
		$this->start_controls_section(
			'section_table_style',
			array(
				'label' => __( 'Cart table', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'table_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-bg: {{VALUE}};' ) );
		$this->colour( 'table_border', __( 'Lines and border', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-line: {{VALUE}};' ) );
		$this->slider( 'table_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->colour( 'head_bg', __( 'Header background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-head-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'head_color', __( 'Header text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-head: {{VALUE}};' ) );
		$this->typo( 'head_type', __( 'Header font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-cart-page table.shop_table thead th' );
		$this->colour( 'cell_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-text: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'link_color', __( 'Product name colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-link: {{VALUE}};' ) );
		$this->typo( 'cell_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-cart-page table.shop_table td' );
		$this->slider( 'cell_pad', __( 'Cell padding', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-pad: {{SIZE}}{{UNIT}};' ), 40 );
		$this->slider( 'img_size', __( 'Product image width', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-img: {{SIZE}}{{UNIT}};' ), 160 );
		$this->colour( 'remove_color', __( 'Remove icon colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-remove: {{VALUE}};' ) );
		$this->end_controls_section();

		/* Inputs */
		$this->start_controls_section(
			'section_input_style',
			array(
				'label' => __( 'Quantity and coupon fields', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'input_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-input-bg: {{VALUE}};' ) );
		$this->colour( 'input_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-input: {{VALUE}};' ) );
		$this->colour( 'input_border', __( 'Border colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-input-border: {{VALUE}};' ) );
		$this->colour( 'input_focus', __( 'Border colour when typing', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-focus: {{VALUE}};' ) );
		$this->slider( 'input_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-input-radius: {{SIZE}}{{UNIT}};' ), 30 );
		$this->end_controls_section();

		/* Buttons */
		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( 'Buttons', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->typo( 'btn_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-cart-page .button' );
		$this->slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-btn-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->start_controls_tabs( 'btn_tabs' );
		$this->start_controls_tab( 'btn_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'btn_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-btn-bg: {{VALUE}};' ) );
		$this->colour( 'btn_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-btn: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'btn_hover_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-btn-hover-bg: {{VALUE}};' ) );
		$this->colour( 'btn_hover_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-btn-hover: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control(
			'checkout_heading',
			array(
				'label'     => __( '"Proceed to checkout" button', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->colour( 'co_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-co-bg: {{VALUE}};' ) );
		$this->colour( 'co_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-co: {{VALUE}};' ) );
		$this->colour( 'co_hover_bg', __( 'Background on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-co-hover-bg: {{VALUE}};' ) );
		$this->typo( 'co_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-cart-page .wc-proceed-to-checkout .checkout-button' );
		$this->end_controls_section();

		/* Totals */
		$this->start_controls_section(
			'section_totals_style',
			array(
				'label' => __( 'Cart totals', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider(
			'totals_width',
			__( 'Width', 'laghavi-addons-for-elementor' ),
			array( $w => '--lgae-cart-totals-w: {{SIZE}}{{UNIT}};' ),
			600,
			array(
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 240,
						'max' => 600,
					),
					'%'  => array(
						'min' => 20,
						'max' => 60,
					),
				),
				'condition'  => array( 'layout' => 'two' ),
			)
		);
		$this->colour( 'totals_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-totals-bg: {{VALUE}};' ) );
		$this->colour( 'totals_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-totals: {{VALUE}};' ) );
		$this->slider( 'totals_pad', __( 'Inner space', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cart-totals-pad: {{SIZE}}{{UNIT}};' ), 60 );
		$this->colour( 'totals_head_color', __( 'Heading colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-cart-page .cart_totals > h2' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->typo( 'totals_head_type', __( 'Heading font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-cart-page .cart_totals > h2' );
		$this->typo( 'totals_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-cart-page .cart_totals table' );
		$this->shadow( 'totals_shadow', '{{WRAPPER}} .lgae-cart-page .cart_totals' );
		$this->end_controls_section();
	}

	/**
	 * Make sure the cart is loaded (the editor renders through admin-ajax).
	 *
	 * @return bool
	 */
	public static function cart_ready() {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		return null !== WC()->cart;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! self::cart_ready() ) {
			return;
		}
		if ( empty( $s['show_coupon'] ) ) {
			add_filter( 'woocommerce_coupons_enabled', '__return_false', 99 );
		}
		$cross = has_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
		if ( empty( $s['show_cross_sells'] ) && false !== $cross ) {
			remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display', $cross );
		}
		$layout = 'one' === $s['layout'] ? 'one' : 'two';
		echo '<div class="lgae-cart-page lgae-cart-page--' . esc_attr( $layout ) . '">';
		if ( WC()->cart->is_empty() && self::in_editor() ) {
			self::editor_note( __( 'Your cart is empty, so the empty-cart message is shown. Add a product to the cart in another tab to style the cart table.', 'laghavi-addons-for-elementor' ) );
		}
		echo do_shortcode( '[woocommerce_cart]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce output.
		echo '</div>';
		if ( empty( $s['show_coupon'] ) ) {
			remove_filter( 'woocommerce_coupons_enabled', '__return_false', 99 );
		}
		if ( empty( $s['show_cross_sells'] ) && false !== $cross ) {
			add_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display', $cross );
		}
	}
}
