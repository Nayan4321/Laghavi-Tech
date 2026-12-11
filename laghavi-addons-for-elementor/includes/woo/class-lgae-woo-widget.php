<?php
/**
 * Shared base classes for the WooCommerce widgets: product picking, product queries, product cards and small control helpers.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

/**
 * Base for every WooCommerce widget.
 */
abstract class LGAE_Woo_Widget extends LGAE_Widget {

	/**
	 * True inside the Elementor editor or its preview.
	 *
	 * @return bool
	 */
	protected static function in_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/**
	 * Published products for pickers: id => title.
	 *
	 * @return array
	 */
	protected static function product_options() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$out = array();
		$ids = get_posts(
			array(
				'post_type'        => 'product',
				'post_status'      => 'publish',
				'numberposts'      => 300,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);
		foreach ( $ids as $id ) {
			$out[ (string) $id ] = get_the_title( $id ) . ' (#' . $id . ')';
		}
		return $out;
	}

	/**
	 * Terms of a product taxonomy for pickers: slug => name.
	 *
	 * @param string $tax Taxonomy.
	 * @return array
	 */
	protected static function term_options( $tax ) {
		$out   = array();
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'number'     => 300,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$out[ $t->slug ] = $t->name;
			}
		}
		return $out;
	}

	/**
	 * Latest published product (sample content for the editor and empty settings).
	 *
	 * @return WC_Product|null
	 */
	protected static function sample_product() {
		static $id = null;
		if ( null === $id ) {
			$ids = get_posts(
				array(
					'post_type'        => 'product',
					'post_status'      => 'publish',
					'numberposts'      => 1,
					'fields'           => 'ids',
					'meta_key'         => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One sample product with a photo.
					'suppress_filters' => false,
				)
			);
			if ( ! $ids ) {
				$ids = wc_get_products(
					array(
						'status' => 'publish',
						'limit'  => 1,
						'return' => 'ids',
					)
				);
			}
			$id = $ids ? (int) $ids[0] : 0;
		}
		return $id ? wc_get_product( $id ) : null;
	}

	/**
	 * "Which product" controls for single-product widgets.
	 */
	protected function product_source_controls() {
		$this->add_control(
			'product_source',
			array(
				'label'       => __( 'Product', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'current',
				'options'     => array(
					'current' => __( 'Current product', 'laghavi-addons-for-elementor' ),
					'chosen'  => __( 'Choose a product', 'laghavi-addons-for-elementor' ),
				),
				'description' => __( 'On a single product page "Current product" shows that product. Elsewhere (and while you edit a template) the product below is shown, or your newest product.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product to show', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => self::product_options(),
				'label_block' => true,
				'multiple'    => false,
			)
		);
	}

	/**
	 * The product this widget shows.
	 *
	 * @param array $s Settings.
	 * @return WC_Product|null
	 */
	protected function get_product( $s ) {
		$chosen = isset( $s['product_id'] ) ? absint( is_array( $s['product_id'] ) ? reset( $s['product_id'] ) : $s['product_id'] ) : 0;
		if ( isset( $s['product_source'] ) && 'chosen' === $s['product_source'] && $chosen ) {
			$p = wc_get_product( $chosen );
			if ( $p ) {
				return $p;
			}
		}
		global $product;
		if ( $product instanceof WC_Product ) {
			return $product;
		}
		$post = get_post();
		if ( $post && 'product' === $post->post_type ) {
			$p = wc_get_product( $post->ID );
			if ( $p ) {
				return $p;
			}
		}
		if ( is_singular( 'product' ) ) {
			$p = wc_get_product( get_queried_object_id() );
			if ( $p ) {
				return $p;
			}
		}
		if ( $chosen ) {
			$p = wc_get_product( $chosen );
			if ( $p ) {
				return $p;
			}
		}
		return self::sample_product();
	}

	/**
	 * Run a callback with the global $post and $product set to a product, then restore them.
	 *
	 * @param WC_Product $p  Product.
	 * @param callable   $fn Callback.
	 * @return mixed
	 */
	protected static function with_product( $p, $fn ) {
		global $post, $product;
		$old_post    = $post;
		$old_product = $product;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored right after the callback.
		$post = get_post( $p->get_id() );
		setup_postdata( $post );
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's global, restored right after the callback.
		$product = $p;
		$out     = call_user_func( $fn );
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring.
		$post = $old_post;
		if ( $old_post ) {
			setup_postdata( $old_post );
		}
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restoring WooCommerce's global.
		$product = $old_product;
		return $out;
	}

	/**
	 * Star rating markup (styles in product-rating.css).
	 *
	 * @param float $rating Average rating 0–5.
	 * @return string
	 */
	public static function stars( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		/* translators: %s: average rating. */
		$label = sprintf( __( 'Rated %s out of 5', 'laghavi-addons-for-elementor' ), number_format_i18n( $rating, 2 ) );
		return '<span class="lgae-product-rating__stars" role="img" aria-label="' . esc_attr( $label ) . '" style="--lgae-rating:' . esc_attr( round( $rating * 20, 2 ) ) . '%"></span>';
	}

	/**
	 * Woo "add to cart" button (AJAX for simple products through WooCommerce's own script, a link for the rest).
	 *
	 * @param WC_Product $p     Product.
	 * @param string     $class Extra classes.
	 * @param string     $text  Own button text ('' = WooCommerce text).
	 * @return string
	 */
	public static function cart_button( $p, $class = '', $text = '' ) {
		$ajax    = $p->supports( 'ajax_add_to_cart' ) && $p->is_purchasable() && $p->is_in_stock();
		$classes = array( 'button', 'product_type_' . $p->get_type(), $class );
		if ( $p->is_purchasable() && $p->is_in_stock() ) {
			$classes[] = 'add_to_cart_button';
		}
		if ( $ajax ) {
			$classes[] = 'ajax_add_to_cart';
			wp_enqueue_script( 'wc-add-to-cart' );
		}
		$label = ( '' !== $text && $ajax ) ? $text : $p->add_to_cart_text();
		return sprintf(
			'<a href="%1$s" data-quantity="1" class="%2$s" data-product_id="%3$d" data-product_sku="%4$s" aria-label="%5$s" rel="nofollow">%6$s</a>',
			esc_url( $p->add_to_cart_url() ),
			esc_attr( implode( ' ', array_filter( $classes ) ) ),
			$p->get_id(),
			esc_attr( $p->get_sku() ),
			esc_attr( wp_strip_all_tags( $p->add_to_cart_description() ) ),
			esc_html( $label )
		);
	}

	/* ---------- Small helpers that keep the control lists short ---------- */

	/**
	 * Switcher.
	 *
	 * @param string $id      Id.
	 * @param string $label   Label.
	 * @param string $default 'yes' or ''.
	 * @param array  $extra   More args.
	 */
	protected function sw( $id, $label, $default = 'yes', $extra = array() ) {
		$this->add_control(
			$id,
			array_merge(
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'default'      => $default,
					'return_value' => 'yes',
				),
				$extra
			)
		);
	}

	/**
	 * Colour that sets a CSS property or custom property.
	 *
	 * @param string $id    Id.
	 * @param string $label Label.
	 * @param array  $sel   Selectors.
	 * @param array  $extra More args.
	 */
	protected function colour( $id, $label, $sel, $extra = array() ) {
		$this->add_control(
			$id,
			array_merge(
				array(
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => $sel,
				),
				$extra
			)
		);
	}

	/**
	 * Responsive slider.
	 *
	 * @param string $id    Id.
	 * @param string $label Label.
	 * @param array  $sel   Selectors.
	 * @param int    $max   Max px.
	 * @param array  $extra More args.
	 */
	protected function slider( $id, $label, $sel, $max = 100, $extra = array() ) {
		$this->add_responsive_control(
			$id,
			array_merge(
				array(
					'label'      => $label,
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'max' => $max ) ),
					'selectors'  => $sel,
				),
				$extra
			)
		);
	}

	/**
	 * Typography group.
	 *
	 * @param string $name     Name.
	 * @param string $label    Label.
	 * @param string $selector Selector.
	 * @param array  $extra    More args.
	 */
	protected function typo( $name, $label, $selector, $extra = array() ) {
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array_merge(
				array(
					'name'     => $name,
					'label'    => $label,
					'selector' => $selector,
				),
				$extra
			)
		);
	}

	/**
	 * Padding (responsive dimensions).
	 *
	 * @param string $id    Id.
	 * @param string $label Label.
	 * @param string $sel   Selector.
	 * @param array  $extra More args.
	 */
	protected function padding( $id, $label, $sel, $extra = array() ) {
		$this->add_responsive_control(
			$id,
			array_merge(
				array(
					'label'      => $label,
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', 'em', '%' ),
					'selectors'  => array( $sel => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				),
				$extra
			)
		);
	}

	/**
	 * Border group.
	 *
	 * @param string $name     Name.
	 * @param string $selector Selector.
	 * @param array  $extra    More args.
	 */
	protected function border( $name, $selector, $extra = array() ) {
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array_merge(
				array(
					'name'     => $name,
					'selector' => $selector,
				),
				$extra
			)
		);
	}

	/**
	 * Box shadow group.
	 *
	 * @param string $name     Name.
	 * @param string $selector Selector.
	 * @param array  $extra    More args.
	 */
	protected function shadow( $name, $selector, $extra = array() ) {
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array_merge(
				array(
					'name'     => $name,
					'selector' => $selector,
				),
				$extra
			)
		);
	}

	/**
	 * Left / centre / right alignment.
	 *
	 * @param string $id      Id.
	 * @param array  $sel     Selectors ({{VALUE}} = left|center|right).
	 * @param string $label   Label.
	 * @param bool   $justify Offer "full width" as well.
	 */
	protected function align( $id, $sel, $label = '', $justify = false ) {
		$opts = array(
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
		);
		if ( $justify ) {
			$opts['justify'] = array(
				'title' => __( 'Full width', 'laghavi-addons-for-elementor' ),
				'icon'  => 'eicon-text-align-justify',
			);
		}
		$this->add_responsive_control(
			$id,
			array(
				'label'     => '' !== $label ? $label : __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => $opts,
				'selectors' => $sel,
			)
		);
	}

	/**
	 * Colour + typography + alignment for a simple text part (title, price, description …).
	 *
	 * @param string $selector Selector of the text.
	 * @param string $label    Section label.
	 */
	protected function text_style_section( $selector, $label ) {
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => $label,
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->align( 'align', array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ) );
		$this->colour( 'text_color', __( 'Colour', 'laghavi-addons-for-elementor' ), array( $selector => 'color: {{VALUE}};' ) );
		$this->typo( 'text_type', __( 'Font', 'laghavi-addons-for-elementor' ), $selector );
		$this->end_controls_section();
	}

	/**
	 * Note shown in the editor only.
	 *
	 * @param string $text Text.
	 */
	protected static function editor_note( $text ) {
		if ( self::in_editor() ) {
			echo '<p class="lgae-woo-note" style="padding:12px 16px;border:1px dashed #c3c4c7;border-radius:6px;font-size:13px;color:#50575e;margin:0">' . esc_html( $text ) . '</p>';
		}
	}
}

/**
 * Base for widgets that list products (grid, carousel, list).
 */
abstract class LGAE_Woo_Products_Widget extends LGAE_Woo_Widget {

	/**
	 * Query controls.
	 *
	 * @param int $per_page Default number of products.
	 */
	protected function query_controls( $per_page = 8 ) {
		$this->start_controls_section( 'section_query', array( 'label' => __( 'Products', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'recent',
				'options' => array(
					'recent'       => __( 'Newest products', 'laghavi-addons-for-elementor' ),
					'featured'     => __( 'Featured products', 'laghavi-addons-for-elementor' ),
					'sale'         => __( 'Products on sale', 'laghavi-addons-for-elementor' ),
					'best_selling' => __( 'Best selling', 'laghavi-addons-for-elementor' ),
					'top_rated'    => __( 'Top rated', 'laghavi-addons-for-elementor' ),
					'categories'   => __( 'From categories', 'laghavi-addons-for-elementor' ),
					'tags'         => __( 'With tags', 'laghavi-addons-for-elementor' ),
					'manual'       => __( 'Products I choose', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'categories',
			array(
				'label'       => __( 'Categories', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::term_options( 'product_cat' ),
				'condition'   => array( 'source' => 'categories' ),
			)
		);
		$this->add_control(
			'tags',
			array(
				'label'       => __( 'Tags', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::term_options( 'product_tag' ),
				'condition'   => array( 'source' => 'tags' ),
			)
		);
		$this->add_control(
			'ids',
			array(
				'label'       => __( 'Products', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::product_options(),
				'condition'   => array( 'source' => 'manual' ),
			)
		);
		$this->add_control(
			'per_page',
			array(
				'label'   => __( 'Number of products', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 100,
				'default' => $per_page,
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'     => __( 'Order by', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'date',
				'options'   => array(
					'date'       => __( 'Date', 'laghavi-addons-for-elementor' ),
					'title'      => __( 'Name', 'laghavi-addons-for-elementor' ),
					'price'      => __( 'Price', 'laghavi-addons-for-elementor' ),
					'popularity' => __( 'Sales', 'laghavi-addons-for-elementor' ),
					'rating'     => __( 'Rating', 'laghavi-addons-for-elementor' ),
					'menu_order' => __( 'Menu order', 'laghavi-addons-for-elementor' ),
					'rand'       => __( 'Random', 'laghavi-addons-for-elementor' ),
					'post__in'   => __( 'As chosen', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'source!' => array( 'best_selling', 'top_rated' ) ),
			)
		);
		$this->add_control(
			'order',
			array(
				'label'     => __( 'Order', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'DESC',
				'options'   => array(
					'DESC' => __( 'Highest / newest first', 'laghavi-addons-for-elementor' ),
					'ASC'  => __( 'Lowest / oldest first', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'source!' => array( 'best_selling', 'top_rated' ) ),
			)
		);
		$this->add_control(
			'offset',
			array(
				'label'   => __( 'Skip the first', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'default' => 0,
			)
		);
		$this->sw( 'hide_out_of_stock', __( 'Hide out of stock products', 'laghavi-addons-for-elementor' ), '' );
		$this->sw( 'exclude_current', __( 'Leave out the product being viewed', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->end_controls_section();
	}

	/**
	 * Build the product query from the settings.
	 *
	 * @param array $s    Settings.
	 * @param int   $page Page number.
	 * @return WP_Query
	 */
	protected function query( $s, $page = 1 ) {
		$per    = max( 1, min( 100, absint( $s['per_page'] ) ) );
		$offset = isset( $s['offset'] ) ? absint( $s['offset'] ) : 0;
		$order  = isset( $s['order'] ) && 'ASC' === $s['order'] ? 'ASC' : 'DESC';
		$args   = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $per,
			'offset'              => $offset + ( max( 1, $page ) - 1 ) * $per,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
			'tax_query'           => array( 'relation' => 'AND' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Needed to filter products.
		);

		$hidden = array( 'exclude-from-catalog' );
		if ( ! empty( $s['hide_out_of_stock'] ) || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hidden[] = 'outofstock';
		}
		$args['tax_query'][] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => $hidden,
			'operator' => 'NOT IN',
		);

		$source = isset( $s['source'] ) ? $s['source'] : 'recent';
		switch ( $source ) {
			case 'featured':
				$args['tax_query'][] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'featured' ),
				);
				break;
			case 'sale':
				$args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
				break;
			case 'categories':
				if ( ! empty( $s['categories'] ) ) {
					$args['tax_query'][] = array(
						'taxonomy' => 'product_cat',
						'field'    => 'slug',
						'terms'    => array_map( 'sanitize_title', (array) $s['categories'] ),
					);
				}
				break;
			case 'tags':
				if ( ! empty( $s['tags'] ) ) {
					$args['tax_query'][] = array(
						'taxonomy' => 'product_tag',
						'field'    => 'slug',
						'terms'    => array_map( 'sanitize_title', (array) $s['tags'] ),
					);
				}
				break;
			case 'manual':
				$ids              = array_filter( array_map( 'absint', (array) ( isset( $s['ids'] ) ? $s['ids'] : array() ) ) );
				$args['post__in'] = $ids ? $ids : array( 0 );
				break;
		}

		$orderby = isset( $s['orderby'] ) ? $s['orderby'] : 'date';
		if ( 'best_selling' === $source ) {
			$orderby = 'popularity';
			$order   = 'DESC';
		} elseif ( 'top_rated' === $source ) {
			$orderby = 'rating';
			$order   = 'DESC';
		}
		switch ( $orderby ) {
			case 'price':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Sorting by price.
				$args['orderby']  = 'meta_value_num';
				break;
			case 'popularity':
				$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Sorting by sales.
				$args['orderby']  = array(
					'meta_value_num' => $order,
					'date'           => 'DESC',
				);
				break;
			case 'rating':
				$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Sorting by rating.
				$args['orderby']  = array(
					'meta_value_num' => $order,
					'date'           => 'DESC',
				);
				break;
			case 'post__in':
				$args['orderby'] = 'manual' === $source ? 'post__in' : 'date';
				break;
			case 'title':
			case 'menu_order':
			case 'rand':
				$args['orderby'] = $orderby;
				break;
			default:
				$args['orderby'] = 'date';
		}
		if ( ! is_array( $args['orderby'] ) ) {
			$args['order'] = $order;
		}

		if ( ! empty( $s['exclude_current'] ) && is_singular( 'product' ) ) {
			$args['post__not_in'] = array( get_queried_object_id() ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- One id.
		}
		/**
		 * Filter the product query of a Laghavi product widget.
		 *
		 * @param array $args WP_Query args.
		 * @param array $s    Widget settings.
		 */
		return new WP_Query( apply_filters( 'lgae_woo_products_query', $args, $s ) );
	}

	/**
	 * Card content controls ("what to show").
	 *
	 * @param bool $grid Grid widget (offers the excerpt for the list layout).
	 */
	protected function card_controls( $grid = true ) {
		$this->start_controls_section( 'section_card', array( 'label' => __( 'Product card', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'card_style',
			array(
				'label'   => __( 'Card design', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'classic',
				'options' => array(
					'classic'  => __( 'Classic', 'laghavi-addons-for-elementor' ),
					'overlay'  => __( 'Buttons on the image', 'laghavi-addons-for-elementor' ),
					'minimal'  => __( 'Minimal', 'laghavi-addons-for-elementor' ),
					'bordered' => __( 'Bordered box', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image file size', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'woocommerce_thumbnail',
				'options' => array(
					'woocommerce_thumbnail' => __( 'Shop thumbnail', 'laghavi-addons-for-elementor' ),
					'medium'                => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'medium_large'          => __( 'Medium large', 'laghavi-addons-for-elementor' ),
					'large'                 => __( 'Large', 'laghavi-addons-for-elementor' ),
					'full'                  => __( 'Full', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'image_ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => array(
					'1 / 1'  => __( 'Square', 'laghavi-addons-for-elementor' ),
					'4 / 5'  => __( 'Portrait 4:5', 'laghavi-addons-for-elementor' ),
					'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-for-elementor' ),
					'4 / 3'  => __( 'Landscape 4:3', 'laghavi-addons-for-elementor' ),
					'auto'   => __( 'Original', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-pg-ratio: {{VALUE}};' ),
			)
		);
		$this->sw( 'hover_image', __( 'Show the second image on hover', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_badge', __( 'Sale badge', 'laghavi-addons-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->add_control(
			'badge_type',
			array(
				'label'     => __( 'Badge shows', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'text',
				'options'   => array(
					'text'    => __( 'Text', 'laghavi-addons-for-elementor' ),
					'percent' => __( 'Percentage off', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'show_badge' => 'yes' ),
			)
		);
		$this->add_control(
			'badge_text',
			array(
				'label'     => __( 'Badge text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Sale', 'laghavi-addons-for-elementor' ),
				'condition' => array(
					'show_badge' => 'yes',
					'badge_type' => 'text',
				),
			)
		);
		$this->sw( 'show_category', __( 'Category', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_title', __( 'Title', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
					'p'   => 'p',
				),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);
		$this->sw( 'show_rating', __( 'Rating', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_empty_rating', __( 'Show stars without reviews too', 'laghavi-addons-for-elementor' ), '', array( 'condition' => array( 'show_rating' => 'yes' ) ) );
		$this->sw( 'show_price', __( 'Price', 'laghavi-addons-for-elementor' ), 'yes' );
		if ( $grid ) {
			$this->sw( 'show_excerpt', __( 'Short description', 'laghavi-addons-for-elementor' ), '' );
			$this->add_control(
				'excerpt_words',
				array(
					'label'     => __( 'Words', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::NUMBER,
					'min'       => 3,
					'max'       => 100,
					'default'   => 16,
					'condition' => array( 'show_excerpt' => 'yes' ),
				)
			);
		}
		$this->sw( 'show_cart', __( 'Add to cart button', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'cart_text',
			array(
				'label'       => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Add to cart', 'laghavi-addons-for-elementor' ),
				'description' => __( 'For products that can go straight into the cart. Leave empty for the WooCommerce text.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'show_cart' => 'yes' ),
			)
		);
		$this->sw( 'show_quick_view', __( 'Quick view button', 'laghavi-addons-for-elementor' ), '' );
		$this->add_control(
			'quick_view_text',
			array(
				'label'     => __( 'Quick view text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Quick view', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_quick_view' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Card style controls (all through custom properties on the widget).
	 */
	protected function card_style_controls() {
		$w = '{{WRAPPER}}';

		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->align( 'card_align', array( $w => '--lgae-pg-align: {{VALUE}};' ), __( 'Text alignment', 'laghavi-addons-for-elementor' ) );
		$this->colour( 'card_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-card-bg: {{VALUE}};' ) );
		$this->colour( 'card_border', __( 'Border colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-border: {{VALUE}};' ) );
		$this->slider( 'card_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->slider( 'card_pad', __( 'Inner space', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-pad: {{SIZE}}{{UNIT}};' ), 60 );
		$this->shadow( 'card_shadow', '{{WRAPPER}} .lgae-product-grid__card' );
		$this->shadow( 'card_shadow_hover', '{{WRAPPER}} .lgae-product-grid__card:hover', array( 'label' => __( 'Shadow on hover', 'laghavi-addons-for-elementor' ) ) );
		$this->sw( 'card_lift', __( 'Lift on hover', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_image_style',
			array(
				'label' => __( 'Image', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'image_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-img-bg: {{VALUE}};' ) );
		$this->slider( 'image_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-img-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->add_control(
			'image_fit',
			array(
				'label'     => __( 'Fit', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Fill the shape', 'laghavi-addons-for-elementor' ),
					'contain' => __( 'Show the whole image', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( $w => '--lgae-pg-fit: {{VALUE}};' ),
			)
		);
		$this->sw( 'image_zoom', __( 'Zoom on hover', 'laghavi-addons-for-elementor' ), '' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Title, category and price', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'title_color', __( 'Title colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-title: {{VALUE}};' ) );
		$this->colour( 'title_hover', __( 'Title colour on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-title-hover: {{VALUE}};' ) );
		$this->typo( 'title_type', __( 'Title font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-grid__title' );
		$this->colour( 'cat_color', __( 'Category colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-cat: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->typo( 'cat_type', __( 'Category font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-grid__cat' );
		$this->colour( 'price_color', __( 'Price colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-price: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'old_price_color', __( 'Old price colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-old-price: {{VALUE}};' ) );
		$this->typo( 'price_type', __( 'Price font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-grid__price' );
		$this->colour( 'star_color', __( 'Star colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-star: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'star_empty', __( 'Empty star colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-star-empty: {{VALUE}};' ) );
		$this->slider( 'star_size', __( 'Star size', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-star-size: {{SIZE}}{{UNIT}};' ), 40 );
		$this->colour( 'excerpt_color', __( 'Short description colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-text: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_badge_style',
			array(
				'label'     => __( 'Sale badge', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_badge' => 'yes' ),
			)
		);
		$this->add_control(
			'badge_pos',
			array(
				'label'   => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => array(
					'left'  => __( 'Top left', 'laghavi-addons-for-elementor' ),
					'right' => __( 'Top right', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->colour( 'badge_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-badge-bg: {{VALUE}};' ) );
		$this->colour( 'badge_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-badge: {{VALUE}};' ) );
		$this->slider( 'badge_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-badge-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->typo( 'badge_type_font', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-grid__badge' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => __( 'Buttons', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->typo( 'btn_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-grid__btn' );
		$this->slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-btn-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->padding( 'btn_pad', __( 'Padding', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-grid__btn' );
		$this->sw( 'btn_full', __( 'Full width', 'laghavi-addons-for-elementor' ), '' );
		$this->start_controls_tabs( 'btn_tabs' );
		$this->start_controls_tab( 'btn_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'btn_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-btn-bg: {{VALUE}};' ) );
		$this->colour( 'btn_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-btn: {{VALUE}};' ) );
		$this->colour( 'qv_bg', __( 'Quick view background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-qv-bg: {{VALUE}};' ) );
		$this->colour( 'qv_color', __( 'Quick view text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-qv: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'btn_hover_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-btn-hover-bg: {{VALUE}};' ) );
		$this->colour( 'btn_hover_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pg-btn-hover: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Image markup (main image plus the first gallery image for the hover swap).
	 *
	 * @param WC_Product $p     Product.
	 * @param array      $s     Settings.
	 * @param string     $class Class prefix.
	 * @return string
	 */
	protected static function card_images( $p, $s, $class = 'lgae-product-grid' ) {
		$size = in_array( $s['image_size'], array( 'woocommerce_thumbnail', 'medium', 'medium_large', 'large', 'full', 'thumbnail', 'woocommerce_gallery_thumbnail' ), true ) ? $s['image_size'] : 'woocommerce_thumbnail';
		$id   = $p->get_image_id();
		if ( $id ) {
			$out = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'class'   => $class . '__img',
					'alt'     => $p->get_name(),
					'loading' => 'lazy',
				)
			);
		} else {
			$out = wc_placeholder_img( $size, array( 'class' => $class . '__img' ) );
		}
		if ( ! empty( $s['hover_image'] ) ) {
			$gallery = $p->get_gallery_image_ids();
			if ( $gallery ) {
				$out .= wp_get_attachment_image(
					(int) $gallery[0],
					$size,
					false,
					array(
						'class'   => $class . '__img ' . $class . '__img--hover',
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
			}
		}
		return $out;
	}

	/**
	 * Sale badge text.
	 *
	 * @param WC_Product $p Product.
	 * @param array      $s Settings.
	 * @return string '' when not on sale.
	 */
	protected static function badge_text( $p, $s ) {
		if ( empty( $s['show_badge'] ) || ! $p->is_on_sale() ) {
			return '';
		}
		if ( isset( $s['badge_type'] ) && 'percent' === $s['badge_type'] ) {
			$max = 0;
			$ids = $p->is_type( 'variable' ) ? $p->get_visible_children() : array( $p->get_id() );
			foreach ( $ids as $cid ) {
				$c = $p->is_type( 'variable' ) ? wc_get_product( $cid ) : $p;
				if ( ! $c ) {
					continue;
				}
				$reg  = (float) $c->get_regular_price();
				$sale = (float) $c->get_sale_price();
				if ( $reg > 0 && $sale > 0 && $sale < $reg ) {
					$max = max( $max, round( ( $reg - $sale ) / $reg * 100 ) );
				}
			}
			if ( $max > 0 ) {
				return '-' . $max . '%';
			}
		}
		return isset( $s['badge_text'] ) && '' !== $s['badge_text'] ? $s['badge_text'] : __( 'Sale', 'laghavi-addons-for-elementor' );
	}

	/**
	 * Card buttons.
	 *
	 * @param WC_Product $p Product.
	 * @param array      $s Settings.
	 * @return string
	 */
	protected static function card_actions( $p, $s ) {
		$out = '';
		if ( ! empty( $s['show_cart'] ) ) {
			$out .= self::cart_button( $p, 'lgae-product-grid__btn lgae-product-grid__cart', isset( $s['cart_text'] ) ? (string) $s['cart_text'] : '' );
		}
		if ( ! empty( $s['show_quick_view'] ) ) {
			/* translators: %s: product name. */
			$aria = sprintf( __( 'Quick view: %s', 'laghavi-addons-for-elementor' ), $p->get_name() );
			$out .= '<button type="button" class="lgae-product-grid__btn lgae-product-grid__qv" data-product="' . esc_attr( $p->get_id() ) . '" aria-label="' . esc_attr( $aria ) . '" aria-haspopup="dialog">' . esc_html( $s['quick_view_text'] ? $s['quick_view_text'] : __( 'Quick view', 'laghavi-addons-for-elementor' ) ) . '</button>';
		}
		return '' === $out ? '' : '<div class="lgae-product-grid__actions">' . $out . '</div>';
	}

	/**
	 * One product card.
	 *
	 * @param WC_Product $p Product.
	 * @param array      $s Settings.
	 * @return string
	 */
	protected static function card( $p, $s ) {
		$style = isset( $s['card_style'] ) && in_array( $s['card_style'], array( 'classic', 'overlay', 'minimal', 'bordered' ), true ) ? $s['card_style'] : 'classic';
		$tag   = isset( $s['title_tag'] ) && in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['title_tag'] : 'h3';
		$link  = $p->get_permalink();
		$badge = self::badge_text( $p, $s );

		$o  = '<article class="lgae-product-grid__card">';
		$o .= '<div class="lgae-product-grid__media">';
		$o .= '<a class="lgae-product-grid__image" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . self::card_images( $p, $s ) . '</a>';
		if ( '' !== $badge ) {
			$o .= '<span class="lgae-product-grid__badge">' . esc_html( $badge ) . '</span>';
		}
		if ( ! $p->is_in_stock() ) {
			$o .= '<span class="lgae-product-grid__stock">' . esc_html__( 'Out of stock', 'laghavi-addons-for-elementor' ) . '</span>';
		}
		if ( 'overlay' === $style ) {
			$o .= self::card_actions( $p, $s );
		}
		$o .= '</div><div class="lgae-product-grid__body">';
		if ( ! empty( $s['show_category'] ) ) {
			$terms = get_the_terms( $p->get_id(), 'product_cat' );
			if ( is_array( $terms ) && $terms ) {
				$o .= '<span class="lgae-product-grid__cat">' . esc_html( $terms[0]->name ) . '</span>';
			}
		}
		if ( ! empty( $s['show_title'] ) ) {
			$o .= '<' . $tag . ' class="lgae-product-grid__title"><a href="' . esc_url( $link ) . '">' . esc_html( $p->get_name() ) . '</a></' . $tag . '>';
		}
		if ( ! empty( $s['show_rating'] ) && ( $p->get_rating_count() > 0 || ! empty( $s['show_empty_rating'] ) ) ) {
			$o .= '<div class="lgae-product-grid__rating">' . self::stars( $p->get_average_rating() ) . '</div>';
		}
		if ( ! empty( $s['show_price'] ) ) {
			$price = $p->get_price_html();
			if ( '' !== $price ) {
				$o .= '<div class="lgae-product-grid__price">' . wp_kses_post( $price ) . '</div>';
			}
		}
		if ( ! empty( $s['show_excerpt'] ) ) {
			$text = wp_trim_words( wp_strip_all_tags( $p->get_short_description() ? $p->get_short_description() : $p->get_description() ), isset( $s['excerpt_words'] ) ? max( 3, absint( $s['excerpt_words'] ) ) : 16 );
			if ( '' !== $text ) {
				$o .= '<p class="lgae-product-grid__excerpt">' . esc_html( $text ) . '</p>';
			}
		}
		if ( 'overlay' !== $style ) {
			$o .= self::card_actions( $p, $s );
		}
		$o .= '</div></article>';
		return $o;
	}

	/**
	 * Wrapper classes shared by grid and carousel.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function card_classes( $s ) {
		$style = isset( $s['card_style'] ) && in_array( $s['card_style'], array( 'classic', 'overlay', 'minimal', 'bordered' ), true ) ? $s['card_style'] : 'classic';
		$c     = 'lgae-product-grid--' . $style;
		if ( ! empty( $s['card_lift'] ) ) {
			$c .= ' lgae-product-grid--lift';
		}
		if ( ! empty( $s['image_zoom'] ) ) {
			$c .= ' lgae-product-grid--zoom';
		}
		if ( ! empty( $s['btn_full'] ) ) {
			$c .= ' lgae-product-grid--btn-full';
		}
		if ( isset( $s['badge_pos'] ) && 'right' === $s['badge_pos'] ) {
			$c .= ' lgae-product-grid--badge-right';
		}
		return $c;
	}

	/**
	 * Quick view dialog (filled by product-grid.js from the WooCommerce Store API).
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function quick_view_dialog( $s ) {
		if ( empty( $s['show_quick_view'] ) ) {
			return '';
		}
		$i18n = array(
			'close'   => __( 'Close', 'laghavi-addons-for-elementor' ),
			'loading' => __( 'Loading…', 'laghavi-addons-for-elementor' ),
			'error'   => __( 'Sorry, this product could not be loaded.', 'laghavi-addons-for-elementor' ),
			'details' => __( 'View full details', 'laghavi-addons-for-elementor' ),
			'title'   => __( 'Quick view', 'laghavi-addons-for-elementor' ),
		);
		wp_enqueue_script( 'wc-add-to-cart' );
		return '<dialog class="lgae-product-grid__dialog" data-api="' . esc_url( get_rest_url( null, 'wc/store/v1/products/' ) ) . '" data-i18n="' . esc_attr( wp_json_encode( $i18n ) ) . '" aria-label="' . esc_attr( $i18n['title'] ) . '"></dialog>';
	}
}

/**
 * Base for single product parts (title, price, images …).
 */
abstract class LGAE_Woo_Single_Widget extends LGAE_Woo_Widget {

	/**
	 * Search words shared by all single product parts.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'woocommerce', 'product', 'single' ) );
	}

	/**
	 * Content section with the product picker. Children add their own controls between start and end.
	 *
	 * @param string $label Section label.
	 */
	protected function start_product_section( $label ) {
		$this->start_controls_section( 'section_product', array( 'label' => $label ) );
		$this->product_source_controls();
	}
}
