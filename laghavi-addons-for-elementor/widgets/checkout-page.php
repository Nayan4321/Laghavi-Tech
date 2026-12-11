<?php
/**
 * Checkout Page: the WooCommerce checkout (classic checkout) in one or two columns, with styling controls for fields, headings, buttons and the order review.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Checkout page widget.
 */
class LGAE_Widget_Checkout_Page extends LGAE_Woo_Widget {

	const LGAE_KEY = 'checkout-page';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-checkout';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->start_controls_section( 'section_checkout', array( 'label' => __( 'Checkout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'two',
				'options' => array(
					'two' => __( 'Two columns (order on the right)', 'laghavi-addons-for-elementor' ),
					'one' => __( 'One column', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->slider(
			'right_width',
			__( 'Order column width', 'laghavi-addons-for-elementor' ),
			array( $w => '--lgae-co-right: {{SIZE}}%;' ),
			60,
			array(
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 30,
						'max' => 55,
					),
				),
				'condition'  => array( 'layout' => 'two' ),
			)
		);
		$this->sw( 'show_coupon', __( '"Have a coupon?" box', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_login', __( '"Returning customer?" login box', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'order_heading',
			array(
				'label'       => __( 'Order heading', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Your order', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Use this widget on the page set as the Checkout page in WooCommerce > Settings > Advanced, so payment and order steps work as usual.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		/* Sections */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Boxes', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider( 'col_gap', __( 'Space between columns', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-gap: {{SIZE}}{{UNIT}};' ), 100 );
		$this->colour( 'box_bg', __( 'Details background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-box-bg: {{VALUE}};' ) );
		$this->colour( 'review_bg', __( 'Order background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-review-bg: {{VALUE}};' ) );
		$this->colour( 'box_border', __( 'Border and lines', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-line: {{VALUE}};' ) );
		$this->slider( 'box_pad', __( 'Inner space', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-pad: {{SIZE}}{{UNIT}};' ), 60 );
		$this->slider( 'box_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->end_controls_section();

		/* Headings */
		$this->start_controls_section(
			'section_heading_style',
			array(
				'label' => __( 'Headings', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'heading_color', __( 'Colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-checkout-page h3' => 'color: {{VALUE}};' ) );
		$this->typo( 'heading_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-checkout-page h3' );
		$this->end_controls_section();

		/* Fields */
		$this->start_controls_section(
			'section_field_style',
			array(
				'label' => __( 'Fields', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'label_color', __( 'Label colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-label: {{VALUE}};' ) );
		$this->typo( 'label_type', __( 'Label font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-checkout-page .form-row label' );
		$this->colour( 'input_bg', __( 'Field background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-input-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'input_color', __( 'Field text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-input: {{VALUE}};' ) );
		$this->colour( 'input_border', __( 'Field border colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-input-border: {{VALUE}};' ) );
		$this->colour( 'input_focus', __( 'Border colour when typing', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-focus: {{VALUE}};' ) );
		$this->slider( 'input_radius', __( 'Field roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-input-radius: {{SIZE}}{{UNIT}};' ), 30 );
		$this->slider( 'input_height', __( 'Field height', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-input-h: {{SIZE}}{{UNIT}};' ), 70 );
		$this->typo( 'input_type', __( 'Field font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-checkout-page .input-text, {{WRAPPER}} .lgae-checkout-page select' );
		$this->slider( 'row_gap', __( 'Space between fields', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-row: {{SIZE}}{{UNIT}};' ), 40, array( 'separator' => 'before' ) );
		$this->end_controls_section();

		/* Order review */
		$this->start_controls_section(
			'section_review_style',
			array(
				'label' => __( 'Order review and payment', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'review_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-review: {{VALUE}};' ) );
		$this->typo( 'review_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-checkout-page .woocommerce-checkout-review-order-table' );
		$this->colour( 'total_color', __( 'Total colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-total: {{VALUE}};' ) );
		$this->colour( 'payment_bg', __( 'Payment box background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-pay-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'payment_color', __( 'Payment box text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-pay: {{VALUE}};' ) );
		$this->end_controls_section();

		/* Buttons */
		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( '"Place order" button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->typo( 'btn_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-checkout-page #place_order' );
		$this->slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-btn-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->sw( 'btn_full', __( 'Full width', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->colour( 'btn_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-btn-bg: {{VALUE}};' ) );
		$this->colour( 'btn_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-btn: {{VALUE}};' ) );
		$this->colour( 'btn_hover_bg', __( 'Background on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-btn-hover-bg: {{VALUE}};' ) );
		$this->colour( 'btn_hover_color', __( 'Text colour on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-co-btn-hover: {{VALUE}};' ) );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! function_exists( 'WC' ) ) {
			return;
		}
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( null === WC()->cart ) {
			return;
		}
		$layout = 'one' === $s['layout'] ? 'one' : 'two';
		$cls    = 'lgae-checkout-page lgae-checkout-page--' . $layout . ( ! empty( $s['btn_full'] ) ? ' lgae-checkout-page--btn-full' : '' );
		echo '<div class="' . esc_attr( $cls ) . '">';
		if ( WC()->cart->is_empty() && ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' ) ) {
			echo '<div class="lgae-checkout-page__empty">';
			self::editor_note( __( 'The cart is empty, so WooCommerce shows no checkout form. Add a product to the cart in another tab to style the form.', 'laghavi-addons-for-elementor' ) );
			echo '<p class="lgae-checkout-page__empty-text">' . esc_html__( 'Your cart is empty, so there is nothing to check out yet.', 'laghavi-addons-for-elementor' ) . '</p>';
			$shop = wc_get_page_permalink( 'shop' );
			if ( $shop ) {
				echo '<p><a class="button lgae-checkout-page__shop" href="' . esc_url( $shop ) . '">' . esc_html__( 'Return to shop', 'laghavi-addons-for-elementor' ) . '</a></p>';
			}
			echo '</div></div>';
			return;
		}

		$restore = array();
		if ( empty( $s['show_coupon'] ) ) {
			$p = has_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form' );
			if ( false !== $p ) {
				remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', $p );
				$restore['woocommerce_checkout_coupon_form'] = $p;
			}
		}
		if ( empty( $s['show_login'] ) ) {
			$p = has_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form' );
			if ( false !== $p ) {
				remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', $p );
				$restore['woocommerce_checkout_login_form'] = $p;
			}
		}
		$heading = (string) $s['order_heading'];
		$filter  = null;
		if ( '' !== $heading ) {
			$filter = function ( $translation, $text, $domain ) use ( $heading ) {
				return ( 'woocommerce' === $domain && 'Your order' === $text ) ? $heading : $translation;
			};
			add_filter( 'gettext', $filter, 10, 3 );
		}
		wp_enqueue_script( 'wc-checkout' );
		echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce output.
		if ( $filter ) {
			remove_filter( 'gettext', $filter, 10 );
		}
		foreach ( $restore as $fn => $prio ) {
			add_action( 'woocommerce_before_checkout_form', $fn, $prio );
		}
		echo '</div>';
	}
}
