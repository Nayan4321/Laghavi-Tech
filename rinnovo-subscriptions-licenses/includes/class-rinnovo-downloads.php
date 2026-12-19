<?php
/**
 * "1,234 downloads" or "1,234 active licenses" on product pages: how many times a product has been
 * bought, or how many of its license keys are active now, shown only on the products where the shop
 * owner turns it on.
 *
 * @package RinnovoSubscriptions
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Utilities\OrderUtil;

/**
 * Download counts.
 */
class RINNOVO_Downloads {

	/**
	 * Product meta: show the count on this product ("yes").
	 */
	const META_SHOW = '_rinnovo_show_downloads';

	/**
	 * Product meta: number added to the count (downloads from elsewhere, e.g. WordPress.org).
	 */
	const META_EXTRA = '_rinnovo_downloads_extra';

	/**
	 * Product meta: cached count from orders.
	 */
	const META_CACHE = '_rinnovo_downloads_cache';

	/**
	 * Product meta: what the badge counts, "downloads" (default) or "licenses" (active license keys).
	 */
	const META_TYPE = '_rinnovo_count_type';

	/**
	 * Transient prefix: cached number of active licenses of a product (keys expire with time, so it is
	 * kept for an hour at most).
	 */
	const LICENSES_CACHE = 'rinnovo_active_lic_';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'fields' ), 30 );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'show' ), 15 );
		// Block themes build the product page from blocks, without the hook above: the count goes under the price block.
		add_filter( 'render_block_woocommerce/product-price', array( __CLASS__, 'after_price_block' ), 10, 2 );
		add_shortcode( 'rinnovo_downloads', array( __CLASS__, 'shortcode' ) );
		// A paid, refunded or cancelled order changes the count of the products in it.
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'order_changed' ) );
	}

	/**
	 * How many times a product has been bought: the quantity on paid orders (subscription renewals not
	 * counted again), plus the number added by hand.
	 *
	 * @param int $product_id Product ID (all its order items count, whatever option was chosen).
	 * @return int
	 */
	public static function count( $product_id ) {
		$product_id = (int) $product_id;
		$cached     = get_post_meta( $product_id, self::META_CACHE, true );
		if ( '' === $cached ) {
			$cached = self::count_orders( $product_id );
			update_post_meta( $product_id, self::META_CACHE, $cached );
		}
		return (int) $cached + (int) get_post_meta( $product_id, self::META_EXTRA, true );
	}

	/**
	 * Count from the orders table.
	 *
	 * @param int $product_id Product ID.
	 * @return int
	 */
	private static function count_orders( $product_id ) {
		global $wpdb;
		$statuses = array_map(
			static function ( $status ) {
				return 'wc-' . $status;
			},
			wc_get_is_paid_statuses()
		);
		$in       = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		if ( class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$orders = $wpdb->prefix . 'wc_orders';
			$meta   = $wpdb->prefix . 'wc_orders_meta';
			$join   = "JOIN {$orders} o ON o.id = oi.order_id AND o.type = 'shop_order' AND o.status IN ({$in})";
			$skip   = "NOT EXISTS ( SELECT 1 FROM {$meta} m WHERE m.order_id = o.id AND m.meta_key = '_rinnovo_renewal' )";
		} else {
			$join = "JOIN {$wpdb->posts} o ON o.ID = oi.order_id AND o.post_type = 'shop_order' AND o.post_status IN ({$in})";
			$skip = "NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = o.ID AND m.meta_key = '_rinnovo_renewal' )";
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names and placeholders built above; cached in product meta.
		$sql   = "SELECT COALESCE( SUM( CAST( qty.meta_value AS SIGNED ) ), 0 )
			FROM {$wpdb->prefix}woocommerce_order_items oi
			JOIN {$wpdb->prefix}woocommerce_order_itemmeta pid ON pid.order_item_id = oi.order_item_id AND pid.meta_key = '_product_id' AND pid.meta_value = %d
			JOIN {$wpdb->prefix}woocommerce_order_itemmeta qty ON qty.order_item_id = oi.order_item_id AND qty.meta_key = '_qty'
			{$join}
			WHERE oi.order_item_type = 'line_item' AND {$skip}";
		$count = (int) $wpdb->get_var( $wpdb->prepare( $sql, array_merge( array( $product_id ), $statuses ) ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $sql is fixed SQL built above with placeholders for every value.
		// phpcs:enable
		return max( 0, $count );
	}

	/**
	 * What a product's badge counts.
	 *
	 * @param int $product_id Product ID.
	 * @return string "downloads" or "licenses".
	 */
	public static function type( $product_id ) {
		return 'licenses' === get_post_meta( (int) $product_id, self::META_TYPE, true ) ? 'licenses' : 'downloads';
	}

	/**
	 * Number of license keys of a product (and its variations) that are active now: not revoked, not
	 * past their expiry date, and, for keys bought with a subscription, while that subscription is paid.
	 * Plus the number added by hand.
	 *
	 * @param int $product_id Product ID.
	 * @return int
	 */
	public static function active_licenses( $product_id ) {
		$product_id = (int) $product_id;
		$cached     = get_transient( self::LICENSES_CACHE . $product_id );
		if ( false === $cached ) {
			$cached = 0;
			if ( class_exists( 'RINNOVO_Licenses' ) ) {
				global $wpdb;
				$ids   = array_merge( array( $product_id ), array_map( 'intval', (array) get_children( array( 'post_parent' => $product_id, 'post_type' => 'product_variation', 'fields' => 'ids', 'post_status' => 'any' ) ) ) );
				$table = RINNOVO_Licenses::tables()['licenses'];
				$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
				// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Plugin's own table; placeholders built above; cached for an hour.
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, order_id, status, expires_at FROM %i WHERE status = 'active' AND product_id IN ({$in})", array_merge( array( $table ), $ids ) ) );
				// phpcs:enable
				foreach ( (array) $rows as $license ) {
					if ( 'active' === RINNOVO_Licenses::status( $license ) ) {
						++$cached;
					}
				}
			}
			set_transient( self::LICENSES_CACHE . $product_id, (int) $cached, HOUR_IN_SECONDS );
		}
		return (int) $cached + (int) get_post_meta( $product_id, self::META_EXTRA, true );
	}

	/**
	 * Recount the products of an order whose status changed.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function order_changed( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			delete_post_meta( $item->get_product_id(), self::META_CACHE );
			delete_transient( self::LICENSES_CACHE . $item->get_product_id() );
		}
	}

	/**
	 * The count as text: "1,234 downloads" or "1,234 active licenses".
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       "downloads" or "licenses" ('' = the product's setting).
	 * @return string
	 */
	public static function label( $product_id, $type = '' ) {
		$type = in_array( $type, array( 'downloads', 'licenses' ), true ) ? $type : self::type( $product_id );
		if ( 'licenses' === $type ) {
			$count = self::active_licenses( $product_id );
			/* translators: %s: number of active licenses. */
			$text = sprintf( _n( '%s active license', '%s active licenses', $count, 'rinnovo-subscriptions-licenses' ), number_format_i18n( $count ) );
			/**
			 * Change the active license count text.
			 *
			 * @param string $text       Text.
			 * @param int    $count      Number of active licenses.
			 * @param int    $product_id Product ID.
			 */
			return (string) apply_filters( 'rinnovo_active_licenses_text', $text, $count, $product_id );
		}
		$count = self::count( $product_id );
		/* translators: %s: number of downloads. */
		$text = sprintf( _n( '%s download', '%s downloads', $count, 'rinnovo-subscriptions-licenses' ), number_format_i18n( $count ) );
		/**
		 * Change the download count text.
		 *
		 * @param string $text       Text.
		 * @param int    $count      Number of downloads.
		 * @param int    $product_id Product ID.
		 */
		return (string) apply_filters( 'rinnovo_downloads_text', $text, $count, $product_id );
	}

	/**
	 * Badge HTML.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       "downloads" or "licenses" ('' = the product's setting).
	 * @return string
	 */
	public static function badge( $product_id, $type = '' ) {
		$type = in_array( $type, array( 'downloads', 'licenses' ), true ) ? $type : self::type( $product_id );
		$icon = 'licenses' === $type
			? '<path d="M15 7a4 4 0 1 1-3.9 4.9L4 19v-3h3v-3h3l1.1-1.1A4 4 0 0 1 15 7z"/><path d="M16 10h.01"/>'
			: '<path d="M12 3v12m0 0-5-5m5 5 5-5M4 19h16"/>';
		return '<p class="rinnovo-downloads rinnovo-count-' . esc_attr( $type ) . '"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icon . '</svg> ' . esc_html( self::label( $product_id, $type ) ) . '</p>';
	}

	/**
	 * Whether the count was already shown on this page.
	 *
	 * @var bool
	 */
	private static $shown = false;

	/**
	 * On the product page, under the price, when turned on for the product.
	 */
	public static function show() {
		global $product;
		if ( ! self::$shown && $product instanceof WC_Product && 'yes' === get_post_meta( $product->get_id(), self::META_SHOW, true ) ) {
			self::$shown = true;
			echo wp_kses( self::badge( $product->get_id() ), self::allowed_html() );
		}
	}

	/**
	 * Block themes: the count under the main product's price block (not under related products).
	 *
	 * @param string $html  Block HTML.
	 * @param array  $block Block.
	 * @return string
	 */
	public static function after_price_block( $html, $block ) {
		if ( self::$shown || ! is_product() || empty( $block['attrs']['isDescendentOfSingleProductTemplate'] ) ) {
			return $html;
		}
		$id = (int) get_queried_object_id();
		if ( ! $id || 'yes' !== get_post_meta( $id, self::META_SHOW, true ) ) {
			return $html;
		}
		self::$shown = true;
		return $html . wp_kses( self::badge( $id ), self::allowed_html() );
	}

	/**
	 * Markup allowed in the badge (wp_kses_post would strip the icon).
	 *
	 * @return array
	 */
	private static function allowed_html() {
		return array(
			'p'    => array( 'class' => true ),
			'svg'  => array(
				'viewbox'         => true,
				'width'           => true,
				'height'          => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
			),
			'path' => array( 'd' => true ),
		);
	}

	/**
	 * [rinnovo_downloads] or [rinnovo_downloads id="123"] for page builders and custom layouts. Shows the
	 * count even when the product's checkbox is off, because placing the shortcode is the choice.
	 * show="downloads" or show="licenses" picks the count; without it the product's setting is used.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'   => 0,
				'show' => '',
			),
			$atts,
			'rinnovo_downloads'
		);
		$id   = absint( $atts['id'] );
		if ( ! $id ) {
			global $product;
			$id = $product instanceof WC_Product ? $product->get_id() : (int) get_the_ID();
		}
		$show = sanitize_key( $atts['show'] );
		$show = in_array( $show, array( 'license', 'licenses', 'active_licenses', 'active-licenses' ), true ) ? 'licenses' : ( 'downloads' === $show ? 'downloads' : '' );
		return 'product' === get_post_type( $id ) ? wp_kses( self::badge( $id, $show ), self::allowed_html() ) : '';
	}

	/**
	 * Fields in the product's General tab.
	 */
	public static function fields() {
		global $post;
		echo '<div class="options_group rinnovo-downloads-fields">';
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_SHOW,
				'label'       => __( 'Show count', 'rinnovo-subscriptions-licenses' ),
				'description' => __( 'Show a count under the price on the product page.', 'rinnovo-subscriptions-licenses' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => self::META_TYPE,
				'label'   => __( 'Count to show', 'rinnovo-subscriptions-licenses' ),
				'value'   => self::type( $post->ID ),
				'options' => array(
					/* translators: %s: current number of downloads. */
					'downloads' => sprintf( __( 'Number of downloads (now: %s)', 'rinnovo-subscriptions-licenses' ), number_format_i18n( self::count( $post->ID ) ) ),
					/* translators: %s: current number of active licenses. */
					'licenses'  => sprintf( __( 'Number of active licenses (now: %s)', 'rinnovo-subscriptions-licenses' ), number_format_i18n( self::active_licenses( $post->ID ) ) ),
				),
				'description' => __( 'Downloads: quantity on paid orders. Active licenses: license keys of this product that are active now (not expired or revoked).', 'rinnovo-subscriptions-licenses' ),
				'desc_tip'    => true,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => self::META_EXTRA,
				'label'             => __( 'Add to the count', 'rinnovo-subscriptions-licenses' ),
				'description'       => __( 'Added to the count shown, e.g. downloads from WordPress.org or sales from before you used this shop. Leave empty for none.', 'rinnovo-subscriptions-licenses' ),
				'desc_tip'          => true,
				'type'              => 'number',
				'custom_attributes' => array( 'min' => 0 ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save the fields.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function save( $product_id ) {
		if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			return;
		}
		update_post_meta( $product_id, self::META_SHOW, isset( $_POST[ self::META_SHOW ] ) ? 'yes' : 'no' );
		$type = isset( $_POST[ self::META_TYPE ] ) ? sanitize_key( wp_unslash( $_POST[ self::META_TYPE ] ) ) : 'downloads';
		update_post_meta( $product_id, self::META_TYPE, 'licenses' === $type ? 'licenses' : 'downloads' );
		$extra = isset( $_POST[ self::META_EXTRA ] ) ? absint( $_POST[ self::META_EXTRA ] ) : 0;
		if ( $extra ) {
			update_post_meta( $product_id, self::META_EXTRA, $extra );
		} else {
			delete_post_meta( $product_id, self::META_EXTRA );
		}
	}
}
