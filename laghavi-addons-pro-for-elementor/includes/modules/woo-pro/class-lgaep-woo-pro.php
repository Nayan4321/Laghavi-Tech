<?php
/**
 * WooCommerce Pro helpers: the Product Filter query, the Menu Cart (mini cart markup, cart fragments,
 * quantity changes) and the order shown by the Thank You and Purchase Summary widgets.
 *
 * The helpers are always available to the widgets (they require this file). The hooks are only added
 * when the extension is on (init()).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce Pro helpers.
 */
class LGAEP_Woo_Pro {

	/**
	 * Option that holds the page used as the "thank you" page.
	 */
	const THANKYOU_OPTION = 'lgaep_thankyou_page';

	/**
	 * Address parameters of the Product Filter.
	 */
	const P_MIN    = 'lgaep_min';
	const P_MAX    = 'lgaep_max';
	const P_CAT    = 'lgaep_cat';
	const P_RATING = 'lgaep_rating';
	const P_STOCK  = 'lgaep_stock';
	const P_SALE   = 'lgaep_sale';
	const P_ATTR   = 'lgaep_pa_';

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
		add_action( 'wc_ajax_lgaep_cart_qty', array( __CLASS__, 'ajax_quantity' ) );
		add_action( 'woocommerce_product_query', array( __CLASS__, 'filter_shop_query' ) );
		add_filter( 'lgae_woo_products_query', array( __CLASS__, 'filter_widget_query' ), 10, 2 );
		add_filter( 'woocommerce_get_checkout_order_received_url', array( __CLASS__, 'thankyou_url' ), 20, 2 );
		add_action( 'elementor/document/after_save', array( __CLASS__, 'remember_thankyou_page' ), 10, 2 );
		add_filter( 'woocommerce_is_account_page', array( __CLASS__, 'account_page' ) );
	}

	/**
	 * A page built with the My Account widget works as an account page (its sub-pages such as
	 * /orders/ load instead of "not found", and WooCommerce's account forms work there).
	 *
	 * @param bool $is Whether WooCommerce already sees an account page.
	 * @return bool
	 */
	public static function account_page( $is ) {
		if ( $is || ! is_singular( 'page' ) ) {
			return $is;
		}
		$id   = (int) get_queried_object_id();
		$data = $id ? get_post_meta( $id, '_elementor_data', true ) : '';
		return is_string( $data ) && false !== strpos( $data, '"widgetType":"lgae-my-account"' );
	}

	/**
	 * In the Elementor editor or its preview?
	 *
	 * @return bool
	 */
	public static function editing() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/* ---------------------------------------------------------------------
	 * Menu Cart
	 * ------------------------------------------------------------------- */

	/**
	 * The cart, when WooCommerce has one for this request.
	 *
	 * @return WC_Cart|null
	 */
	public static function cart() {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		$wc = WC();
		return isset( $wc->cart ) && $wc->cart ? $wc->cart : null;
	}

	/**
	 * Number badge (also a cart fragment).
	 *
	 * @return string
	 */
	public static function count_html() {
		$cart  = self::cart();
		$count = $cart ? (int) $cart->get_cart_contents_count() : 0;
		return '<span class="lgaep-menu-cart__count" data-count="' . esc_attr( (string) $count ) . '">' . esc_html( number_format_i18n( $count ) ) . '</span>';
	}

	/**
	 * Subtotal (also a cart fragment).
	 *
	 * @return string
	 */
	public static function subtotal_html() {
		$cart = self::cart();
		return '<span class="lgaep-menu-cart__subtotal">' . wp_kses_post( $cart ? $cart->get_cart_subtotal() : wc_price( 0 ) ) . '</span>';
	}

	/**
	 * Screen reader label of the cart button (also a cart fragment).
	 *
	 * @return string
	 */
	public static function label_html() {
		$cart  = self::cart();
		$count = $cart ? (int) $cart->get_cart_contents_count() : 0;
		/* translators: %d: number of items. */
		return '<span class="lgae-sr-only lgaep-menu-cart__label">' . esc_html( sprintf( _n( 'Cart, %d item', 'Cart, %d items', $count, 'laghavi-addons-pro-for-elementor' ), $count ) ) . '</span>';
	}

	/**
	 * Mini cart contents (also a cart fragment).
	 *
	 * @return string
	 */
	public static function mini_cart_html() {
		$cart = self::cart();
		$o    = '<div class="lgaep-menu-cart__body" data-nonce="' . esc_attr( wp_create_nonce( 'lgaep_cart' ) ) . '">';
		if ( ! $cart || $cart->is_empty() ) {
			$o .= '<div class="lgaep-menu-cart__empty">';
			$o .= '<svg viewBox="0 0 24 24" width="48" height="48" aria-hidden="true" focusable="false"><path d="M6 6h15l-1.5 9h-12L6 6Zm0 0L5 3H2m6 17a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm9 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			$o .= '<p>' . esc_html__( 'Your cart is empty.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			$o .= '<a class="lgaep-menu-cart__btn lgaep-menu-cart__btn--alt" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Continue shopping', 'laghavi-addons-pro-for-elementor' ) . '</a>';
			return $o . '</div></div>';
		}
		$o .= '<ul class="lgaep-menu-cart__items">';
		foreach ( $cart->get_cart() as $key => $item ) {
			$p = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $p instanceof WC_Product || ! $p->exists() || $item['quantity'] <= 0 ) {
				continue;
			}
			$name  = $p->get_name();
			$link  = $p->is_visible() ? $p->get_permalink( $item ) : '';
			$qty   = (int) $item['quantity'];
			$max   = $p->get_max_purchase_quantity();
			$price = $cart->get_product_price( $p );
			$o    .= '<li class="lgaep-menu-cart__item" data-key="' . esc_attr( $key ) . '">';
			$img   = $p->get_image( 'woocommerce_gallery_thumbnail', array( 'class' => 'lgaep-menu-cart__img' ) );
			$o    .= $link ? '<a class="lgaep-menu-cart__thumb" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>' : '<span class="lgaep-menu-cart__thumb">' . $img . '</span>';
			$o    .= '<div class="lgaep-menu-cart__info">';
			$o    .= $link ? '<a class="lgaep-menu-cart__name" href="' . esc_url( $link ) . '">' . esc_html( $name ) . '</a>' : '<span class="lgaep-menu-cart__name">' . esc_html( $name ) . '</span>';
			$meta  = wc_get_formatted_cart_item_data( $item, true );
			if ( '' !== $meta ) {
				$o .= '<span class="lgaep-menu-cart__meta">' . esc_html( str_replace( "\n", ', ', trim( $meta ) ) ) . '</span>';
			}
			$o .= '<span class="lgaep-menu-cart__price">' . wp_kses_post( $price ) . '</span>';
			if ( $p->is_sold_individually() ) {
				/* translators: %d: quantity. */
				$o .= '<span class="lgaep-menu-cart__qty-text">' . esc_html( sprintf( __( 'Quantity: %d', 'laghavi-addons-pro-for-elementor' ), $qty ) ) . '</span>';
			} else {
				$o .= '<div class="lgaep-menu-cart__qty">';
				/* translators: %s: product name. */
				$o .= '<button type="button" class="lgaep-menu-cart__step" data-step="-1" aria-label="' . esc_attr( sprintf( __( 'One less %s', 'laghavi-addons-pro-for-elementor' ), $name ) ) . '">−</button>';
				/* translators: %s: product name. */
				$o .= '<input type="number" class="lgaep-menu-cart__input" value="' . esc_attr( (string) $qty ) . '" min="0" ' . ( $max > 0 ? 'max="' . esc_attr( (string) $max ) . '" ' : '' ) . 'step="1" inputmode="numeric" aria-label="' . esc_attr( sprintf( __( 'Quantity of %s', 'laghavi-addons-pro-for-elementor' ), $name ) ) . '">';
				/* translators: %s: product name. */
				$o .= '<button type="button" class="lgaep-menu-cart__step" data-step="1" aria-label="' . esc_attr( sprintf( __( 'One more %s', 'laghavi-addons-pro-for-elementor' ), $name ) ) . '"' . ( $max > 0 && $qty >= $max ? ' disabled' : '' ) . '>+</button>';
				$o .= '</div>';
			}
			$o .= '</div>';
			/* translators: %s: product name. */
			$o .= '<button type="button" class="lgaep-menu-cart__remove" aria-label="' . esc_attr( sprintf( __( 'Remove %s from the cart', 'laghavi-addons-pro-for-elementor' ), $name ) ) . '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>';
			$o .= '</li>';
		}
		$o .= '</ul>';
		$o .= '<div class="lgaep-menu-cart__foot">';
		$o .= '<p class="lgaep-menu-cart__total"><span>' . esc_html__( 'Subtotal', 'laghavi-addons-pro-for-elementor' ) . '</span> <strong>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</strong></p>';
		$o .= '<div class="lgaep-menu-cart__actions">';
		$o .= '<a class="lgaep-menu-cart__btn lgaep-menu-cart__btn--alt" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'View cart', 'laghavi-addons-pro-for-elementor' ) . '</a>';
		$o .= '<a class="lgaep-menu-cart__btn" href="' . esc_url( wc_get_checkout_url() ) . '">' . esc_html__( 'Checkout', 'laghavi-addons-pro-for-elementor' ) . '</a>';
		$o .= '</div></div>';
		return $o . '</div>';
	}

	/**
	 * Our parts in WooCommerce's cart fragments (refreshed after "add to cart" and on cached pages).
	 *
	 * @param array $fragments Fragments.
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['span.lgaep-menu-cart__count']    = self::count_html();
		$fragments['span.lgaep-menu-cart__subtotal'] = self::subtotal_html();
		$fragments['span.lgaep-menu-cart__label']    = self::label_html();
		$fragments['div.lgaep-menu-cart__body']      = self::mini_cart_html();
		return $fragments;
	}

	/**
	 * Change the quantity of a cart line (wc-ajax=lgaep_cart_qty), then answer with fresh fragments.
	 */
	public static function ajax_quantity() {
		check_ajax_referer( 'lgaep_cart', 'nonce' );
		$cart = self::cart();
		$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$qty  = isset( $_POST['qty'] ) ? absint( wp_unslash( $_POST['qty'] ) ) : 0;
		if ( ! $cart || '' === $key || ! $cart->get_cart_item( $key ) ) {
			wp_send_json_error( array( 'message' => __( 'This item is no longer in the cart.', 'laghavi-addons-pro-for-elementor' ) ), 404 );
		}
		$item = $cart->get_cart_item( $key );
		$p    = $item['data'];
		if ( $qty > 0 && $p instanceof WC_Product ) {
			$max = $p->get_max_purchase_quantity();
			if ( $max > 0 ) {
				$qty = min( $qty, $max );
			}
			if ( $p->is_sold_individually() ) {
				$qty = 1;
			}
		}
		if ( 0 === $qty ) {
			$cart->remove_cart_item( $key );
		} else {
			$cart->set_quantity( $key, $qty, true );
		}
		WC_AJAX::get_refreshed_fragments();
	}

	/* ---------------------------------------------------------------------
	 * Product Filter
	 * ------------------------------------------------------------------- */

	/**
	 * A list value from the address: "a,b" or a[]=a&a[]=b.
	 *
	 * @param string $name Parameter.
	 * @return string[] Slugs.
	 */
	private static function list_param( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only shop filter.
		if ( ! isset( $_GET[ $name ] ) ) {
			return array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Public, read-only shop filter; every part is sanitised below.
		$raw = wp_unslash( $_GET[ $name ] );
		$raw = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
		$out = array();
		foreach ( array_slice( $raw, 0, 30 ) as $v ) {
			$v = sanitize_title( (string) $v );
			if ( '' !== $v ) {
				$out[] = $v;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * A number from the address.
	 *
	 * @param string $name Parameter.
	 * @return float|null
	 */
	private static function num_param( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only shop filter.
		if ( ! isset( $_GET[ $name ] ) || ! is_string( $_GET[ $name ] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only shop filter.
		$v = sanitize_text_field( wp_unslash( $_GET[ $name ] ) );
		return is_numeric( $v ) ? max( 0, (float) $v ) : null;
	}

	/**
	 * Product attribute taxonomies: pa_colour => Colour.
	 *
	 * @return array
	 */
	public static function attribute_taxonomies() {
		$out = array();
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			$tax = wc_attribute_taxonomy_name( $a->attribute_name );
			if ( taxonomy_exists( $tax ) ) {
				$out[ $tax ] = $a->attribute_label ? $a->attribute_label : $a->attribute_name;
			}
		}
		return $out;
	}

	/**
	 * The filters chosen in the address.
	 *
	 * @return array min, max, cat, rating, stock, sale, attr (tax => slugs)
	 */
	public static function chosen() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$attr = array();
		foreach ( array_keys( self::attribute_taxonomies() ) as $tax ) {
			$v = self::list_param( self::P_ATTR . substr( $tax, 3 ) );
			if ( $v ) {
				$attr[ $tax ] = $v;
			}
		}
		$rating = self::num_param( self::P_RATING );
		$out    = array(
			'min'    => self::num_param( self::P_MIN ),
			'max'    => self::num_param( self::P_MAX ),
			'cat'    => self::list_param( self::P_CAT ),
			'rating' => $rating ? max( 1, min( 5, (int) $rating ) ) : 0,
			'stock'  => (bool) self::num_param( self::P_STOCK ),
			'sale'   => (bool) self::num_param( self::P_SALE ),
			'attr'   => $attr,
		);
		return $out;
	}

	/**
	 * Is any filter chosen?
	 *
	 * @return bool
	 */
	public static function has_filters() {
		$c = self::chosen();
		return null !== $c['min'] || null !== $c['max'] || $c['cat'] || $c['rating'] || $c['stock'] || $c['sale'] || $c['attr'];
	}

	/**
	 * Query parts for the chosen filters.
	 *
	 * @return array tax (tax_query items), meta (meta_query items), in (post__in or null)
	 */
	public static function query_parts() {
		$c    = self::chosen();
		$tax  = array();
		$meta = array();
		$in   = null;
		if ( $c['cat'] ) {
			$tax[] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'slug',
				'terms'            => $c['cat'],
				'include_children' => true,
			);
		}
		foreach ( $c['attr'] as $t => $slugs ) {
			$tax[] = array(
				'taxonomy' => $t,
				'field'    => 'slug',
				'terms'    => $slugs,
			);
		}
		if ( null !== $c['min'] || null !== $c['max'] ) {
			$meta[] = array(
				'key'     => '_price',
				'value'   => array( null !== $c['min'] ? $c['min'] : 0, null !== $c['max'] ? $c['max'] : PHP_INT_MAX ),
				'compare' => 'BETWEEN',
				'type'    => 'DECIMAL(10,2)',
			);
		}
		if ( $c['rating'] ) {
			$meta[] = array(
				'key'     => '_wc_average_rating',
				'value'   => $c['rating'],
				'compare' => '>=',
				'type'    => 'DECIMAL(3,2)',
			);
		}
		if ( $c['stock'] ) {
			$meta[] = array(
				'key'   => '_stock_status',
				'value' => array( 'instock', 'onbackorder' ),
				'compare' => 'IN',
			);
		}
		if ( $c['sale'] ) {
			$in = array_merge( array( 0 ), array_map( 'intval', wc_get_product_ids_on_sale() ) );
		}
		return array(
			'tax'  => $tax,
			'meta' => $meta,
			'in'   => $in,
		);
	}

	/**
	 * Narrow a post__in list (keeps an existing list's limits).
	 *
	 * @param array|null $old Existing post__in.
	 * @param array      $new Allowed IDs.
	 * @return array
	 */
	private static function narrow_in( $old, $new ) {
		if ( empty( $old ) ) {
			return $new;
		}
		$both = array_values( array_intersect( array_map( 'intval', (array) $old ), $new ) );
		return $both ? $both : array( 0 );
	}

	/**
	 * Apply the filters to the shop's own product query.
	 *
	 * @param WP_Query $q Query.
	 */
	public static function filter_shop_query( $q ) {
		if ( ! self::has_filters() ) {
			return;
		}
		$parts = self::query_parts();
		if ( $parts['tax'] ) {
			$tq = (array) $q->get( 'tax_query' );
			$q->set( 'tax_query', array_merge( $tq, $parts['tax'] ) );
		}
		if ( $parts['meta'] ) {
			$mq = (array) $q->get( 'meta_query' );
			$q->set( 'meta_query', array_merge( $mq, $parts['meta'] ) );
		}
		if ( null !== $parts['in'] ) {
			$q->set( 'post__in', self::narrow_in( $q->get( 'post__in' ), $parts['in'] ) );
		}
	}

	/**
	 * Apply the filters to the Laghavi Product Grid / Carousel / List queries.
	 *
	 * @param array $args WP_Query args.
	 * @param array $s    Widget settings.
	 * @return array
	 */
	public static function filter_widget_query( $args, $s ) {
		if ( ! self::has_filters() || ( isset( $s['source'] ) && 'manual' === $s['source'] ) ) {
			return $args;
		}
		$parts = self::query_parts();
		if ( $parts['tax'] ) {
			$args['tax_query'] = array_merge( isset( $args['tax_query'] ) ? (array) $args['tax_query'] : array( 'relation' => 'AND' ), $parts['tax'] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Shop filter.
		}
		if ( $parts['meta'] ) {
			$args['meta_query'] = array_merge( isset( $args['meta_query'] ) ? (array) $args['meta_query'] : array(), $parts['meta'] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Shop filter.
		}
		if ( null !== $parts['in'] ) {
			$args['post__in'] = self::narrow_in( isset( $args['post__in'] ) ? $args['post__in'] : null, $parts['in'] );
		}
		return $args;
	}

	/**
	 * Lowest and highest product price in the shop (cached for an hour).
	 *
	 * @return array min, max
	 */
	public static function price_bounds() {
		$b = get_transient( 'lgaep_price_bounds' );
		if ( is_array( $b ) ) {
			return $b;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- WooCommerce's own lookup table has no API for this; the result is cached below.
		$row = $wpdb->get_row( "SELECT MIN( min_price ) AS lo, MAX( max_price ) AS hi FROM {$wpdb->wc_product_meta_lookup}" );
		$b   = array(
			'min' => $row && null !== $row->lo ? (float) floor( (float) $row->lo ) : 0.0,
			'max' => $row && null !== $row->hi ? (float) ceil( (float) $row->hi ) : 100.0,
		);
		if ( $b['max'] <= $b['min'] ) {
			$b['max'] = $b['min'] + 1;
		}
		set_transient( 'lgaep_price_bounds', $b, HOUR_IN_SECONDS );
		return $b;
	}

	/* ---------------------------------------------------------------------
	 * Orders (Thank You and Purchase Summary)
	 * ------------------------------------------------------------------- */

	/**
	 * The order the visitor just placed, checked with its order key.
	 *
	 * @return WC_Order|null
	 */
	public static function received_order() {
		global $wp;
		$id = 0;
		if ( isset( $wp->query_vars['order-received'] ) ) {
			$id = absint( $wp->query_vars['order-received'] );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The order key is the check, as on WooCommerce's own page.
		if ( ! $id && isset( $_GET['lgaep-order'] ) ) {
			$id = absint( wp_unslash( $_GET['lgaep-order'] ) );
		}
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( ! $id || '' === $key ) {
			return null;
		}
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order || ! hash_equals( $order->get_order_key(), $key ) ) {
			return null;
		}
		// An order of a registered customer is only shown to that customer (or shop staff).
		$owner = (int) $order->get_customer_id();
		if ( $owner && get_current_user_id() !== $owner && ! current_user_can( 'edit_shop_orders' ) ) {
			return null;
		}
		return $order;
	}

	/**
	 * A sample order for shop staff while they design the page.
	 *
	 * @return WC_Order|null
	 */
	public static function sample_order() {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return null;
		}
		$orders = wc_get_orders(
			array(
				'limit'   => 1,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
			)
		);
		return $orders && $orders[0] instanceof WC_Order ? $orders[0] : null;
	}

	/**
	 * Send customers to the page that holds a Thank You widget set to be the thank-you page.
	 *
	 * @param string   $url   WooCommerce's order received address.
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function thankyou_url( $url, $order ) {
		$page = (int) get_option( self::THANKYOU_OPTION, 0 );
		if ( ! $page || ! $order instanceof WC_Order || 'publish' !== get_post_status( $page ) ) {
			return $url;
		}
		return add_query_arg(
			array(
				'lgaep-order' => $order->get_id(),
				'key'         => $order->get_order_key(),
			),
			get_permalink( $page )
		);
	}

	/**
	 * Does an element list hold a Thank You widget with "Use this page" on?
	 *
	 * @param array $elements Elements.
	 * @return bool
	 */
	private static function has_thankyou_widget( $elements ) {
		foreach ( (array) $elements as $el ) {
			if ( isset( $el['widgetType'] ) && 'lgae-thank-you' === $el['widgetType'] && ! empty( $el['settings']['use_page'] ) ) {
				return true;
			}
			if ( ! empty( $el['elements'] ) && self::has_thankyou_widget( $el['elements'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Remember (or forget) the thank-you page when a page is saved in Elementor.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @param array                         $data     Saved data.
	 */
	public static function remember_thankyou_page( $document, $data ) {
		$post = method_exists( $document, 'get_main_post' ) ? $document->get_main_post() : null;
		if ( ! $post || 'page' !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		$has = self::has_thankyou_widget( isset( $data['elements'] ) && is_array( $data['elements'] ) ? $data['elements'] : (array) $document->get_json_meta( '_elementor_data' ) );
		$now = (int) get_option( self::THANKYOU_OPTION, 0 );
		if ( $has && current_user_can( 'manage_woocommerce' ) ) {
			update_option( self::THANKYOU_OPTION, (int) $post->ID, false );
		} elseif ( ! $has && $now === (int) $post->ID ) {
			delete_option( self::THANKYOU_OPTION );
		}
	}
}
