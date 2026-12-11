<?php
/**
 * Product Compare: a side-by-side table of chosen products (image, price, rating, stock, attributes, add to cart).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product compare widget.
 */
class LGAE_Widget_Product_Compare extends LGAE_Woo_Widget {

	const LGAE_KEY = 'product-compare';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Styles: own file plus the shared star styles.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		$out = parent::get_style_depends();
		if ( wp_style_is( 'lgae-product-rating', 'registered' ) ) {
			$out[] = 'lgae-product-rating';
		}
		return $out;
	}

	/**
	 * Rows that can be shown: key => label.
	 *
	 * @return array
	 */
	private static function rows() {
		return array(
			'price'       => __( 'Price', 'laghavi-addons-for-elementor' ),
			'rating'      => __( 'Rating', 'laghavi-addons-for-elementor' ),
			'stock'       => __( 'Availability', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Description', 'laghavi-addons-for-elementor' ),
			'sku'         => __( 'SKU', 'laghavi-addons-for-elementor' ),
			'category'    => __( 'Category', 'laghavi-addons-for-elementor' ),
			'weight'      => __( 'Weight', 'laghavi-addons-for-elementor' ),
			'dimensions'  => __( 'Dimensions', 'laghavi-addons-for-elementor' ),
			'attributes'  => __( 'Attributes', 'laghavi-addons-for-elementor' ),
			'cart'        => __( 'Add to cart', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->start_controls_section( 'section_products', array( 'label' => __( 'Products', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'ids',
			array(
				'label'       => __( 'Products to compare', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::product_options(),
				'description' => __( 'Pick 2 to 5 products. Empty = your three newest products.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'label_heading',
			array(
				'label'   => __( 'Text in the top left cell', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Compare', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->sw( 'show_image', __( 'Image', 'laghavi-addons-for-elementor' ), 'yes' );
		$defaults = array( 'price', 'rating', 'stock', 'description', 'attributes', 'cart' );
		foreach ( self::rows() as $k => $label ) {
			$this->sw( 'row_' . $k, $label, in_array( $k, $defaults, true ) ? 'yes' : '' );
		}
		$this->add_control(
			'desc_words',
			array(
				'label'     => __( 'Description words', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 5,
				'default'   => 18,
				'condition' => array( 'row_description' => 'yes' ),
			)
		);
		$this->sw( 'highlight', __( 'Highlight rows that differ', 'laghavi-addons-for-elementor' ), '' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_table_style',
			array(
				'label' => __( 'Table', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider( 'label_width', __( 'First column width', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-label-w: {{SIZE}}{{UNIT}};' ), 300 );
		$this->slider( 'col_width', __( 'Smallest product column width', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-col-w: {{SIZE}}{{UNIT}};' ), 400 );
		$this->colour( 'bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-bg: {{VALUE}};' ) );
		$this->colour( 'stripe', __( 'Every other row', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-stripe: {{VALUE}};' ) );
		$this->colour( 'line', __( 'Lines', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-line: {{VALUE}};' ) );
		$this->colour( 'label_bg', __( 'First column background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-label-bg: {{VALUE}};' ) );
		$this->colour( 'label_color', __( 'First column text', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-label: {{VALUE}};' ) );
		$this->colour( 'diff_bg', __( 'Highlight colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-diff: {{VALUE}};' ), array( 'condition' => array( 'highlight' => 'yes' ) ) );
		$this->slider( 'radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->slider( 'pad', __( 'Cell padding', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-pad: {{SIZE}}{{UNIT}};' ), 40 );
		$this->typo( 'label_type', __( 'First column font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-compare__table tbody th' );
		$this->typo( 'cell_type', __( 'Cell font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-compare__table td' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_head_style',
			array(
				'label' => __( 'Product names and prices', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'title_color', __( 'Name colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-title: {{VALUE}};' ) );
		$this->typo( 'title_type', __( 'Name font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-compare__name' );
		$this->colour( 'price_color', __( 'Price colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-price: {{VALUE}};' ) );
		$this->typo( 'price_type', __( 'Price font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-compare__price' );
		$this->colour( 'star_color', __( 'Star colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-star: {{VALUE}};' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'btn_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-btn-bg: {{VALUE}};' ) );
		$this->colour( 'btn_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-btn: {{VALUE}};' ) );
		$this->colour( 'btn_hover_bg', __( 'Background on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-btn-hover-bg: {{VALUE}};' ) );
		$this->slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-cmp-btn-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->typo( 'btn_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-compare__cart .button' );
		$this->end_controls_section();
	}

	/**
	 * Attributes of a product: label => value.
	 *
	 * @param WC_Product $p Product.
	 * @return array
	 */
	private static function attributes( $p ) {
		$out = array();
		foreach ( $p->get_attributes() as $key => $attr ) {
			if ( ! $attr instanceof WC_Product_Attribute || ! $attr->get_visible() ) {
				continue;
			}
			if ( $attr->is_taxonomy() ) {
				$values = wc_get_product_terms( $p->get_id(), $attr->get_name(), array( 'fields' => 'names' ) );
			} else {
				$values = $attr->get_options();
			}
			$out[ wc_attribute_label( $attr->get_name(), $p ) ] = implode( ', ', array_map( 'wp_strip_all_tags', (array) $values ) );
		}
		return $out;
	}

	/**
	 * Cell content for a row.
	 *
	 * @param string     $row Row key.
	 * @param WC_Product $p   Product.
	 * @param array      $s   Settings.
	 * @return string Escaped HTML.
	 */
	private static function cell( $row, $p, $s ) {
		$dash = '<span class="lgae-product-compare__none" aria-label="' . esc_attr__( 'Not given', 'laghavi-addons-for-elementor' ) . '">&ndash;</span>';
		switch ( $row ) {
			case 'price':
				$h = $p->get_price_html();
				return '' !== $h ? '<span class="lgae-product-compare__price">' . wp_kses_post( $h ) . '</span>' : $dash;
			case 'rating':
				$n = (int) $p->get_review_count();
				/* translators: %s: number of reviews. */
				return self::stars( $p->get_average_rating() ) . ' <span class="lgae-product-compare__count">(' . esc_html( sprintf( _n( '%s review', '%s reviews', $n, 'laghavi-addons-for-elementor' ), number_format_i18n( $n ) ) ) . ')</span>';
			case 'stock':
				$st = $p->get_stock_status();
				if ( 'outofstock' === $st ) {
					return '<span class="lgae-product-compare__stock is-out">' . esc_html__( 'Out of stock', 'laghavi-addons-for-elementor' ) . '</span>';
				}
				if ( 'onbackorder' === $st ) {
					return '<span class="lgae-product-compare__stock is-back">' . esc_html__( 'On backorder', 'laghavi-addons-for-elementor' ) . '</span>';
				}
				return '<span class="lgae-product-compare__stock is-in">' . esc_html__( 'In stock', 'laghavi-addons-for-elementor' ) . '</span>';
			case 'description':
				$t = wp_trim_words( wp_strip_all_tags( $p->get_short_description() ? $p->get_short_description() : $p->get_description() ), max( 5, absint( $s['desc_words'] ) ) );
				return '' !== $t ? esc_html( $t ) : $dash;
			case 'sku':
				return '' !== $p->get_sku() ? esc_html( $p->get_sku() ) : $dash;
			case 'category':
				$c = wc_get_product_category_list( $p->get_id(), ', ' );
				return $c ? wp_kses_post( $c ) : $dash;
			case 'weight':
				return $p->has_weight() ? esc_html( wc_format_weight( $p->get_weight() ) ) : $dash;
			case 'dimensions':
				return $p->has_dimensions() ? esc_html( wc_format_dimensions( $p->get_dimensions( false ) ) ) : $dash;
			case 'cart':
				return '<span class="lgae-product-compare__cart">' . self::cart_button( $p ) . '</span>';
		}
		return $dash;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s   = $this->get_settings_for_display();
		$ids = array_slice( array_filter( array_map( 'absint', (array) $s['ids'] ) ), 0, 8 );
		if ( ! $ids ) {
			$ids = wc_get_products(
				array(
					'status'     => 'publish',
					'limit'      => 3,
					'return'     => 'ids',
					'visibility' => 'catalog',
				)
			);
		}
		$products = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p && 'publish' === $p->get_status() ) {
				$products[] = $p;
			}
		}
		if ( ! $products ) {
			self::editor_note( __( 'Choose the products to compare.', 'laghavi-addons-for-elementor' ) );
			return;
		}

		$rows = array();
		foreach ( self::rows() as $k => $label ) {
			if ( empty( $s[ 'row_' . $k ] ) ) {
				continue;
			}
			if ( 'attributes' === $k ) {
				$all = array();
				$per = array();
				foreach ( $products as $i => $p ) {
					$per[ $i ] = self::attributes( $p );
					$all       = array_merge( $all, array_keys( $per[ $i ] ) );
				}
				foreach ( array_unique( $all ) as $name ) {
					$cells = array();
					foreach ( $products as $i => $p ) {
						$cells[] = isset( $per[ $i ][ $name ] ) && '' !== $per[ $i ][ $name ] ? esc_html( $per[ $i ][ $name ] ) : '<span class="lgae-product-compare__none">&ndash;</span>';
					}
					$rows[] = array( 'attr', $name, $cells );
				}
				continue;
			}
			$cells = array();
			foreach ( $products as $p ) {
				$cells[] = self::cell( $k, $p, $s );
			}
			$rows[] = array( $k, $label, $cells );
		}

		$n = count( $products );
		echo '<div class="lgae-product-compare" style="--lgae-cmp-n:' . esc_attr( $n ) . '">';
		echo '<div class="lgae-product-compare__scroll" role="region" tabindex="0" aria-label="' . esc_attr__( 'Product comparison (scroll sideways on small screens)', 'laghavi-addons-for-elementor' ) . '">';
		echo '<table class="lgae-product-compare__table"><caption class="lgae-sr-only">' . esc_html__( 'Product comparison', 'laghavi-addons-for-elementor' ) . '</caption>';
		echo '<thead><tr><td class="lgae-product-compare__corner">' . esc_html( $s['label_heading'] ) . '</td>';
		foreach ( $products as $p ) {
			echo '<th scope="col" class="lgae-product-compare__product">';
			if ( ! empty( $s['show_image'] ) ) {
				$img = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'woocommerce_thumbnail', false, array( 'alt' => '' ) ) : wc_placeholder_img( 'woocommerce_thumbnail' );
				echo '<a class="lgae-product-compare__image" href="' . esc_url( $p->get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . wp_kses_post( $img ) . '</a>';
			}
			echo '<a class="lgae-product-compare__name" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $p->get_name() ) . '</a>';
			echo '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$diff = ! empty( $s['highlight'] ) && 'cart' !== $r[0] && count( array_unique( array_map( 'wp_strip_all_tags', $r[2] ) ) ) > 1;
			echo '<tr class="lgae-product-compare__row lgae-product-compare__row--' . esc_attr( $r[0] ) . ( $diff ? ' is-different' : '' ) . '"><th scope="row">' . esc_html( $r[1] ) . '</th>';
			foreach ( $r[2] as $c ) {
				echo '<td>' . $c . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cell().
			}
			echo '</tr>';
		}
		echo '</tbody></table></div></div>';
	}
}
