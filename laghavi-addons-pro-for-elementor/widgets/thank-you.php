<?php
/**
 * Thank You: the order received page – a personal message, order overview, payment instructions,
 * the ordered items with totals, and the customer's addresses.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Thank You widget.
 */
class LGAEP_Widget_Thank_You extends LGAE_Woo_Widget {

	const LGAE_KEY = 'thank-you';

	/**
	 * Fire WooCommerce's thank-you hook only once per request.
	 *
	 * @var bool
	 */
	private static $fired = false;

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-check-circle-o';
	}

	/**
	 * The output depends on the order in the address.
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
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Thank you page', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'use_page',
			array(
				'label'        => __( 'Send customers to this page after they order', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Works on a published page. Save the page to apply. Turn it off (or remove the widget) to go back to the standard page.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->sw( 'show_message', __( 'Message', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->add_control(
			'title',
			array(
				'label'     => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				/* translators: keep {name}: it becomes the customer's first name. */
				'default'   => __( 'Thank you, {name}!', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_message' => 'yes' ),
			)
		);
		$this->add_control(
			'message',
			array(
				'label'       => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => __( 'Your order {order} is in. We have sent a confirmation to your email and will let you know when it is on its way.', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'You can use {name}, {order}, {total} and {email}.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'show_message' => 'yes' ),
			)
		);
		$this->sw( 'show_overview', __( 'Order overview', 'laghavi-addons-pro-for-elementor' ) );
		$this->sw( 'show_instructions', __( 'Payment instructions', 'laghavi-addons-pro-for-elementor' ) );
		$this->sw( 'show_items', __( 'Order details', 'laghavi-addons-pro-for-elementor' ) );
		$this->sw( 'show_images', __( 'Product pictures', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'condition' => array( 'show_items' => 'yes' ) ) );
		$this->sw( 'show_addresses', __( 'Addresses', 'laghavi-addons-pro-for-elementor' ) );
		$this->add_control(
			'items_title',
			array(
				'label'     => __( 'Order details title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Order details', 'laghavi-addons-pro-for-elementor' ),
				'separator' => 'before',
				'condition' => array( 'show_items' => 'yes' ),
			)
		);
		$this->add_control(
			'billing_title',
			array(
				'label'     => __( 'Billing address title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Billing address', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_addresses' => 'yes' ),
			)
		);
		$this->add_control(
			'shipping_title',
			array(
				'label'     => __( 'Shipping address title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Shipping address', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_addresses' => 'yes' ),
			)
		);
		$this->add_control(
			'missing_text',
			array(
				'label'     => __( 'When there is no order to show', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => __( 'We could not find your order. Please use the link in your confirmation email, or log in to see your orders.', 'laghavi-addons-pro-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->sw( 'fire_hooks', __( 'Run other plugins\' thank-you code', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'description' => __( 'Lets tracking and payment plugins do what they normally do on the order received page.', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Boxes', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'box_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ty-bg: {{VALUE}};' ) );
		$this->colour( 'box_line', __( 'Lines', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ty-line: {{VALUE}};' ) );
		$this->colour( 'accent', __( 'Accent', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ty-accent: {{VALUE}};' ) );
		$this->slider( 'box_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ty-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->slider( 'box_gap', __( 'Space between boxes', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ty-gap: {{SIZE}}{{UNIT}};' ), 80 );
		$this->padding( 'box_pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-thank-you__box' );
		$this->shadow( 'box_shadow', '{{WRAPPER}} .lgaep-thank-you__box' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'title_color', __( 'Title colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-thank-you__title' => 'color: {{VALUE}};' ) );
		$this->typo( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-thank-you__title' );
		$this->colour( 'heading_color', __( 'Box heading colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-thank-you__heading' => 'color: {{VALUE}};' ) );
		$this->typo( 'heading_type', __( 'Box heading font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-thank-you__heading' );
		$this->colour( 'text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ty-text: {{VALUE}};' ) );
		$this->typo( 'text_type', __( 'Text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-thank-you' );
		$this->end_controls_section();
	}

	/**
	 * Replace {tokens} in a text.
	 *
	 * @param string   $text  Text.
	 * @param WC_Order $order Order.
	 * @return string
	 */
	private static function tokens( $text, $order ) {
		$name = $order->get_billing_first_name();
		return strtr(
			(string) $text,
			array(
				'{name}'  => '' !== $name ? $name : __( 'friend', 'laghavi-addons-pro-for-elementor' ),
				'{order}' => '#' . $order->get_order_number(),
				'{total}' => wp_strip_all_tags( $order->get_formatted_order_total() ),
				'{email}' => $order->get_billing_email(),
			)
		);
	}

	/**
	 * Overview: number, date, email, total, payment method.
	 *
	 * @param WC_Order $order Order.
	 */
	private function overview( $order ) {
		$rows = array(
			__( 'Order number', 'laghavi-addons-pro-for-elementor' ) => esc_html( $order->get_order_number() ),
			__( 'Date', 'laghavi-addons-pro-for-elementor' )         => esc_html( wc_format_datetime( $order->get_date_created() ) ),
		);
		if ( $order->get_billing_email() ) {
			$rows[ __( 'Email', 'laghavi-addons-pro-for-elementor' ) ] = esc_html( $order->get_billing_email() );
		}
		$rows[ __( 'Total', 'laghavi-addons-pro-for-elementor' ) ] = wp_kses_post( $order->get_formatted_order_total() );
		if ( $order->get_payment_method_title() ) {
			$rows[ __( 'Payment method', 'laghavi-addons-pro-for-elementor' ) ] = wp_kses_post( $order->get_payment_method_title() );
		}
		echo '<dl class="lgaep-thank-you__overview">';
		foreach ( $rows as $label => $value ) {
			echo '<div class="lgaep-thank-you__fact"><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		echo '</dl>';
	}

	/**
	 * Ordered items and totals.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $s     Settings.
	 */
	private function items( $order, $s ) {
		echo '<section class="lgaep-thank-you__box lgaep-thank-you__details">';
		if ( '' !== trim( (string) $s['items_title'] ) ) {
			echo '<h2 class="lgaep-thank-you__heading">' . esc_html( $s['items_title'] ) . '</h2>';
		}
		echo '<ul class="lgaep-thank-you__items">';
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			$link    = $product && $product->is_visible() ? $product->get_permalink( $item ) : '';
			echo '<li class="lgaep-thank-you__item">';
			if ( 'yes' === $s['show_images'] ) {
				echo '<span class="lgaep-thank-you__thumb">' . ( $product ? wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ) : '' ) . '</span>';
			}
			echo '<span class="lgaep-thank-you__name">';
			echo $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $item->get_name() ) . '</a>' : esc_html( $item->get_name() );
			echo ' <span class="lgaep-thank-you__qty">&times;&nbsp;' . esc_html( (string) $item->get_quantity() ) . '</span>';
			echo wp_kses_post( wc_display_item_meta( $item, array( 'echo' => false ) ) );
			echo '</span>';
			echo '<span class="lgaep-thank-you__line">' . wp_kses_post( $order->get_formatted_line_subtotal( $item ) ) . '</span>';
			echo '</li>';
		}
		echo '</ul><dl class="lgaep-thank-you__totals">';
		foreach ( $order->get_order_item_totals() as $key => $total ) {
			echo '<div class="lgaep-thank-you__total lgaep-thank-you__total--' . esc_attr( $key ) . '"><dt>' . wp_kses_post( $total['label'] ) . '</dt><dd>' . wp_kses_post( $total['value'] ) . '</dd></div>';
		}
		echo '</dl>';
		if ( $order->get_customer_note() ) {
			echo '<p class="lgaep-thank-you__note"><strong>' . esc_html__( 'Note:', 'laghavi-addons-pro-for-elementor' ) . '</strong> ' . wp_kses_post( nl2br( wptexturize( $order->get_customer_note() ) ) ) . '</p>';
		}
		echo '</section>';
	}

	/**
	 * Billing and shipping addresses.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $s     Settings.
	 */
	private function addresses( $order, $s ) {
		$billing = $order->get_formatted_billing_address();
		$ship    = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address() ? $order->get_formatted_shipping_address() : '';
		if ( ! $billing && ! $ship ) {
			return;
		}
		echo '<div class="lgaep-thank-you__addresses">';
		if ( $billing ) {
			echo '<section class="lgaep-thank-you__box lgaep-thank-you__address"><h2 class="lgaep-thank-you__heading">' . esc_html( $s['billing_title'] ) . '</h2><address>' . wp_kses_post( $billing );
			if ( $order->get_billing_phone() ) {
				echo '<br>' . esc_html( $order->get_billing_phone() );
			}
			if ( $order->get_billing_email() ) {
				echo '<br>' . esc_html( $order->get_billing_email() );
			}
			echo '</address></section>';
		}
		if ( $ship ) {
			echo '<section class="lgaep-thank-you__box lgaep-thank-you__address"><h2 class="lgaep-thank-you__heading">' . esc_html( $s['shipping_title'] ) . '</h2><address>' . wp_kses_post( $ship ) . '</address></section>';
		}
		echo '</div>';
	}

	/**
	 * Let payment and tracking plugins run their usual thank-you code (without a second details table).
	 *
	 * @param WC_Order $order Order.
	 */
	private static function fire( $order ) {
		if ( self::$fired || did_action( 'woocommerce_thankyou' ) ) {
			return;
		}
		self::$fired = true;
		$had         = has_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' );
		if ( false !== $had ) {
			remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $had );
		}
		echo '<div class="lgaep-thank-you__extra">';
		do_action( 'woocommerce_thankyou', $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
		echo '</div>';
		if ( false !== $had ) {
			add_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $had );
		}
	}

	/**
	 * Output.
	 */
	protected function render() {
		if ( ! class_exists( 'LGAEP_Woo_Pro' ) ) {
			return;
		}
		$s       = $this->get_settings_for_display();
		$order   = LGAEP_Woo_Pro::received_order();
		$sample  = false;
		$editing = self::in_editor();
		if ( ! $order && ( $editing || current_user_can( 'edit_shop_orders' ) ) ) {
			$order  = LGAEP_Woo_Pro::sample_order();
			$sample = (bool) $order;
		}
		echo '<div class="lgaep-thank-you">';
		if ( ! $order ) {
			if ( $editing ) {
				self::editor_note( __( 'There are no orders yet. Place a test order to see the full layout here.', 'laghavi-addons-pro-for-elementor' ) );
			}
			echo '<p class="lgaep-thank-you__box lgaep-thank-you__missing">' . esc_html( $s['missing_text'] ) . '</p></div>';
			return;
		}
		if ( $sample && ! $editing ) {
			echo '<p class="lgaep-thank-you__sample">' . esc_html__( 'Only shop staff see this: it shows your latest order as an example.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		}

		if ( $order->has_status( 'failed' ) ) {
			echo '<section class="lgaep-thank-you__box lgaep-thank-you__failed"><p>' . esc_html__( 'Unfortunately your order cannot be processed as the bank or payment provider declined the payment. Please try again.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			if ( $order->needs_payment() ) {
				echo '<p><a class="lgaep-thank-you__pay" href="' . esc_url( $order->get_checkout_payment_url() ) . '">' . esc_html__( 'Pay now', 'laghavi-addons-pro-for-elementor' ) . '</a></p>';
			}
			echo '</section></div>';
			return;
		}

		if ( 'yes' === $s['show_message'] ) {
			echo '<header class="lgaep-thank-you__intro">';
			echo '<span class="lgaep-thank-you__tick" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
			if ( '' !== trim( (string) $s['title'] ) ) {
				echo '<h2 class="lgaep-thank-you__title">' . esc_html( self::tokens( $s['title'], $order ) ) . '</h2>';
			}
			if ( '' !== trim( (string) $s['message'] ) ) {
				echo '<p class="lgaep-thank-you__message">' . esc_html( self::tokens( $s['message'], $order ) ) . '</p>';
			}
			echo '</header>';
		}
		if ( 'yes' === $s['show_overview'] ) {
			$this->overview( $order );
		}
		if ( 'yes' === $s['show_instructions'] && $order->get_payment_method() ) {
			WC()->payment_gateways(); // Payment methods add their instructions when they load.
			ob_start();
			do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- WooCommerce hook.
			$instructions = trim( (string) ob_get_clean() );
			if ( '' !== $instructions ) {
				echo '<section class="lgaep-thank-you__box lgaep-thank-you__instructions">' . $instructions . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output of the payment method's own template.
			}
		}
		if ( 'yes' === $s['show_items'] ) {
			$this->items( $order, $s );
		}
		if ( 'yes' === $s['show_addresses'] ) {
			$this->addresses( $order, $s );
		}
		if ( 'yes' === $s['fire_hooks'] && ! $sample && ! $editing ) {
			self::fire( $order );
		}
		echo '</div>';
	}
}
