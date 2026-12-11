<?php
/**
 * Purchase Summary: a compact summary of what is being bought – the cart on cart and checkout pages,
 * or the order just placed on the thank-you page.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Purchase Summary widget.
 */
class LGAEP_Widget_Purchase_Summary extends LGAE_Woo_Widget {

	const LGAE_KEY = 'purchase-summary';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-info';
	}

	/**
	 * The output depends on the visitor's cart.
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
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Summary', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'  => __( 'The order just placed, otherwise the cart', 'laghavi-addons-pro-for-elementor' ),
					'cart'  => __( 'Always the cart', 'laghavi-addons-pro-for-elementor' ),
					'order' => __( 'Only the order just placed', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Your order', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->sw( 'show_images', __( 'Product pictures', 'laghavi-addons-pro-for-elementor' ) );
		$this->sw( 'show_count', __( 'Number of items next to the title', 'laghavi-addons-pro-for-elementor' ) );
		$this->sw( 'collapse', __( 'Can be folded away on phones', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->sw( 'show_button', __( 'Button to the checkout (cart only)', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Go to checkout', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_button' => 'yes' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'   => __( 'Empty cart text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Your cart is empty.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ps-bg: {{VALUE}};' ) );
		$this->colour( 'line', __( 'Lines', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ps-line: {{VALUE}};' ) );
		$this->colour( 'text', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ps-text: {{VALUE}};' ) );
		$this->colour( 'accent', __( 'Accent', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ps-accent: {{VALUE}};' ) );
		$this->slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ps-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->padding( 'pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-purchase-summary' );
		$this->typo( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-purchase-summary__title' );
		$this->typo( 'text_type', __( 'Text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-purchase-summary__body' );
		$this->typo( 'total_type', __( 'Total font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-purchase-summary__row--total' );
		$this->shadow( 'box_shadow', '{{WRAPPER}} .lgaep-purchase-summary' );
		$this->end_controls_section();
	}

	/**
	 * Lines of the cart: list of [ image, name, qty, price, meta ] and the total rows.
	 *
	 * @param array $s Settings.
	 * @return array|null
	 */
	private static function cart_data( $s ) {
		$cart = class_exists( 'LGAEP_Woo_Pro' ) ? LGAEP_Woo_Pro::cart() : null;
		if ( ! $cart ) {
			return null;
		}
		if ( $cart->is_empty() && self::in_editor() ) {
			$p = self::sample_product();
			if ( ! $p ) {
				return null;
			}
			return array(
				'count'  => 1,
				'lines'  => array(
					array(
						'img'   => 'yes' === $s['show_images'] ? $p->get_image( 'woocommerce_gallery_thumbnail' ) : '',
						'name'  => esc_html( $p->get_name() ),
						'qty'   => 1,
						'price' => wc_price( (float) wc_get_price_to_display( $p ) ),
						'meta'  => '',
					),
				),
				'totals' => array(
					'subtotal' => array( __( 'Subtotal', 'laghavi-addons-pro-for-elementor' ), wc_price( (float) wc_get_price_to_display( $p ) ) ),
					'total'    => array( __( 'Total', 'laghavi-addons-pro-for-elementor' ), wc_price( (float) wc_get_price_to_display( $p ) ) ),
				),
			);
		}
		$cart->calculate_totals();
		$lines = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$p = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $p instanceof WC_Product ) {
				continue;
			}
			$lines[] = array(
				'img'   => 'yes' === $s['show_images'] ? $p->get_image( 'woocommerce_gallery_thumbnail' ) : '',
				'name'  => esc_html( apply_filters( 'woocommerce_cart_item_name', $p->get_name(), $item, $key ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce filter.
				'qty'   => (int) $item['quantity'],
				'price' => $cart->get_product_subtotal( $p, $item['quantity'] ),
				'meta'  => wc_get_formatted_cart_item_data( $item ),
			);
		}
		$totals = array( 'subtotal' => array( __( 'Subtotal', 'laghavi-addons-pro-for-elementor' ), $cart->get_cart_subtotal() ) );
		foreach ( $cart->get_coupons() as $code => $coupon ) {
			/* translators: %s: coupon code. */
			$totals[ 'coupon-' . sanitize_html_class( $code ) ] = array( sprintf( __( 'Coupon: %s', 'laghavi-addons-pro-for-elementor' ), wc_format_coupon_code( $code ) ), '-' . wc_price( $cart->get_coupon_discount_amount( $code, $cart->display_cart_ex_tax ) ) );
		}
		if ( $cart->needs_shipping() && $cart->show_shipping() ) {
			$ship                 = (float) $cart->get_shipping_total() + ( $cart->display_prices_including_tax() ? (float) $cart->get_shipping_tax() : 0 );
			$totals['shipping'] = array( __( 'Delivery', 'laghavi-addons-pro-for-elementor' ), $ship > 0 ? wc_price( $ship ) : esc_html__( 'Free or worked out at checkout', 'laghavi-addons-pro-for-elementor' ) );
		}
		foreach ( $cart->get_fees() as $fee ) {
			$totals[ 'fee-' . sanitize_html_class( $fee->id ) ] = array( esc_html( $fee->name ), wc_price( (float) $fee->total ) );
		}
		if ( wc_tax_enabled() && ! $cart->display_prices_including_tax() ) {
			$totals['tax'] = array( WC()->countries->tax_or_vat(), wc_price( (float) $cart->get_taxes_total() ) );
		}
		$totals['total'] = array( __( 'Total', 'laghavi-addons-pro-for-elementor' ), $cart->get_total() );
		return array(
			'count'  => (int) $cart->get_cart_contents_count(),
			'lines'  => $lines,
			'totals' => $totals,
		);
	}

	/**
	 * Lines of an order.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $s     Settings.
	 * @return array
	 */
	private static function order_data( $order, $s ) {
		$lines = array();
		$count = 0;
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$p       = $item->get_product();
			$count  += (int) $item->get_quantity();
			$lines[] = array(
				'img'   => 'yes' === $s['show_images'] && $p ? $p->get_image( 'woocommerce_gallery_thumbnail' ) : '',
				'name'  => esc_html( $item->get_name() ),
				'qty'   => (int) $item->get_quantity(),
				'price' => $order->get_formatted_line_subtotal( $item ),
				'meta'  => wc_display_item_meta( $item, array( 'echo' => false ) ),
			);
		}
		$totals = array();
		foreach ( $order->get_order_item_totals() as $key => $row ) {
			$k            = 'order_total' === $key ? 'total' : sanitize_html_class( $key );
			$totals[ $k ] = array( wp_strip_all_tags( rtrim( $row['label'], ':' ) ), $row['value'] );
		}
		return array(
			'count'  => $count,
			'lines'  => $lines,
			'totals' => $totals,
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$order = null;
		if ( 'cart' !== $s['source'] && class_exists( 'LGAEP_Woo_Pro' ) ) {
			$order = LGAEP_Woo_Pro::received_order();
			if ( ! $order && 'order' === $s['source'] && self::in_editor() ) {
				$order = LGAEP_Woo_Pro::sample_order();
			}
		}
		if ( 'order' === $s['source'] && ! $order ) {
			self::editor_note( __( 'This shows the order on the thank-you page. There are no orders to preview yet.', 'laghavi-addons-pro-for-elementor' ) );
			return;
		}
		$data = $order ? self::order_data( $order, $s ) : self::cart_data( $s );
		if ( null === $data ) {
			return;
		}
		$id     = 'lgaep-ps-' . $this->get_id();
		$fold   = 'yes' === $s['collapse'];
		$is_box = $fold ? ' lgaep-purchase-summary--fold' : '';
		echo '<div class="lgaep-purchase-summary' . esc_attr( $is_box ) . '">';
		$count = '';
		if ( 'yes' === $s['show_count'] ) {
			/* translators: %d: number of items. */
			$count = '<span class="lgaep-purchase-summary__count">' . esc_html( sprintf( _n( '%d item', '%d items', $data['count'], 'laghavi-addons-pro-for-elementor' ), $data['count'] ) ) . '</span>';
		}
		$total = isset( $data['totals']['total'] ) ? $data['totals']['total'][1] : '';
		if ( $fold ) {
			echo '<h2 class="lgaep-purchase-summary__title"><button type="button" class="lgaep-purchase-summary__toggle" aria-expanded="true" aria-controls="' . esc_attr( $id ) . '"><span class="lgaep-purchase-summary__label">' . esc_html( $s['title'] ) . '</span>' . $count . '<span class="lgaep-purchase-summary__peek">' . wp_kses_post( $total ) . '</span><svg class="lgaep-purchase-summary__chev" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button></h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $count escaped above.
		} elseif ( '' !== trim( (string) $s['title'] ) || $count ) {
			echo '<h2 class="lgaep-purchase-summary__title"><span class="lgaep-purchase-summary__label">' . esc_html( $s['title'] ) . '</span>' . $count . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $count escaped above.
		}
		echo '<div class="lgaep-purchase-summary__body" id="' . esc_attr( $id ) . '">';
		if ( ! $data['lines'] ) {
			echo '<p class="lgaep-purchase-summary__empty">' . esc_html( $s['empty_text'] ) . '</p></div></div>';
			return;
		}
		echo '<ul class="lgaep-purchase-summary__lines">';
		foreach ( $data['lines'] as $l ) {
			echo '<li class="lgaep-purchase-summary__line">';
			if ( $l['img'] ) {
				echo '<span class="lgaep-purchase-summary__thumb">' . wp_kses_post( $l['img'] ) . '<span class="lgaep-purchase-summary__badge">' . esc_html( (string) $l['qty'] ) . '</span></span>';
			}
			echo '<span class="lgaep-purchase-summary__name">' . wp_kses_post( $l['name'] );
			if ( ! $l['img'] ) {
				echo ' <span class="lgaep-purchase-summary__qty">&times;&nbsp;' . esc_html( (string) $l['qty'] ) . '</span>';
			}
			if ( $l['meta'] ) {
				echo '<span class="lgaep-purchase-summary__meta">' . wp_kses_post( $l['meta'] ) . '</span>';
			}
			echo '</span><span class="lgaep-purchase-summary__price">' . wp_kses_post( $l['price'] ) . '</span></li>';
		}
		echo '</ul><dl class="lgaep-purchase-summary__totals">';
		foreach ( $data['totals'] as $key => $row ) {
			echo '<div class="lgaep-purchase-summary__row lgaep-purchase-summary__row--' . esc_attr( $key ) . '"><dt>' . wp_kses_post( $row[0] ) . '</dt><dd>' . wp_kses_post( $row[1] ) . '</dd></div>';
		}
		echo '</dl>';
		if ( ! $order && 'yes' === $s['show_button'] && function_exists( 'wc_get_checkout_url' ) ) {
			echo '<a class="lgaep-purchase-summary__button" href="' . esc_url( wc_get_checkout_url() ) . '">' . esc_html( $s['button_text'] ) . '</a>';
		}
		echo '</div></div>';
	}
}
