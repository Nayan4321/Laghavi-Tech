<?php
/**
 * Shared base for the Upsells, Cross-sells and Related Products widgets: a heading and product cards
 * that look like the free Product Grid's cards.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';
require_once __DIR__ . '/class-lgaep-woo-pro.php';

use Elementor\Controls_Manager;

/**
 * Base for linked product widgets.
 */
abstract class LGAEP_Woo_Linked_Widget extends LGAE_Woo_Products_Widget {

	/**
	 * The output depends on the product and the cart.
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
	 * Styles: the free Product Grid's card styles and stars.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		$out = parent::get_style_depends();
		foreach ( array( 'lgae-product-grid', 'lgae-product-rating' ) as $h ) {
			if ( wp_style_is( $h, 'registered' ) ) {
				$out[] = $h;
			}
		}
		return $out;
	}

	/**
	 * Scripts: WooCommerce's "add to cart" without a reload.
	 *
	 * @return array
	 */
	public function get_script_depends(): array {
		return array_merge( parent::get_script_depends(), wp_script_is( 'wc-add-to-cart', 'registered' ) ? array( 'wc-add-to-cart' ) : array() );
	}

	/**
	 * Default heading text.
	 *
	 * @return string
	 */
	abstract protected function default_heading();

	/**
	 * Product IDs to show.
	 *
	 * @param array $s Settings.
	 * @return int[]
	 */
	abstract protected function product_ids( $s );

	/**
	 * Extra controls at the top of the content section (product source…).
	 */
	protected function source_controls() {
		$this->product_source_controls();
	}

	/**
	 * Text for the editor when there is nothing to show.
	 *
	 * @return string
	 */
	abstract protected function empty_note();

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Products', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->source_controls();
		$this->add_control(
			'heading',
			array(
				'label'       => __( 'Heading', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $this->default_heading(),
				'label_block' => true,
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'heading_tag',
			array(
				'label'   => __( 'Heading tag', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'p'  => 'p',
				),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Most products', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 24,
				'default' => 4,
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order by', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rand',
				'options' => array(
					'rand'       => __( 'Random', 'laghavi-addons-pro-for-elementor' ),
					'date'       => __( 'Newest first', 'laghavi-addons-pro-for-elementor' ),
					'title'      => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
					'price'      => __( 'Price: low to high', 'laghavi-addons-pro-for-elementor' ),
					'price-desc' => __( 'Price: high to low', 'laghavi-addons-pro-for-elementor' ),
					'menu_order' => __( 'Menu order', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Products per row', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 4,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}}' => '--lgae-pg-cols: {{VALUE}};' ),
			)
		);
		$this->slider(
			'gap',
			__( 'Space between products', 'laghavi-addons-pro-for-elementor' ),
			array( '{{WRAPPER}}' => '--lgae-pg-gap: {{SIZE}}{{UNIT}};' ),
			80,
			array(
				'default' => array(
					'size' => 24,
					'unit' => 'px',
				),
			)
		);
		$this->sw( 'hide_empty', __( 'Hide the widget when there are no products', 'laghavi-addons-pro-for-elementor' ), 'yes' );
		$this->end_controls_section();

		$this->card_controls( true );
		$this->remove_control( 'show_quick_view' );
		$this->remove_control( 'quick_view_text' );

		$this->start_controls_section(
			'section_heading_style',
			array(
				'label' => __( 'Heading', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'heading_color', __( 'Colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-linked__heading' => 'color: {{VALUE}};' ) );
		$this->typo( 'heading_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-linked__heading' );
		$this->align( 'heading_align', array( '{{WRAPPER}} .lgaep-linked__heading' => 'text-align: {{VALUE}};' ), __( 'Alignment', 'laghavi-addons-pro-for-elementor' ) );
		$this->slider( 'heading_space', __( 'Space below', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-linked__heading' => 'margin-bottom: {{SIZE}}{{UNIT}};' ), 80 );
		$this->end_controls_section();

		$this->card_style_controls();
	}

	/**
	 * Sort and trim product IDs.
	 *
	 * @param int[] $ids Product IDs.
	 * @param array $s   Settings.
	 * @return WC_Product[]
	 */
	protected function products( $ids, $s ) {
		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$by      = isset( $s['orderby'] ) ? (string) $s['orderby'] : 'rand';
		$limit   = max( 1, min( 24, absint( $s['limit'] ) ) );
		$args    = array(
			'include'    => $ids,
			'limit'      => $limit,
			'status'     => 'publish',
			'visibility' => 'catalog',
			'orderby'    => in_array( $by, array( 'rand', 'date', 'title', 'menu_order' ), true ) ? $by : 'price',
			'order'      => in_array( $by, array( 'date', 'price-desc' ), true ) ? 'DESC' : 'ASC',
		);
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$args['stock_status'] = 'instock';
		}
		$out = wc_get_products( $args );
		return is_array( $out ) ? $out : array();
	}

	/**
	 * Newest products (sample content in the editor).
	 *
	 * @param int $limit Number.
	 * @return WC_Product[]
	 */
	protected static function sample_products( $limit ) {
		$out = wc_get_products(
			array(
				'limit'      => $limit,
				'status'     => 'publish',
				'visibility' => 'catalog',
				'orderby'    => 'date',
				'order'      => 'DESC',
			)
		);
		return is_array( $out ) ? $out : array();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$products = $this->products( $this->product_ids( $s ), $s );
		$editing  = self::in_editor();
		$sample   = false;
		if ( ! $products && $editing ) {
			$products = self::sample_products( max( 1, min( 24, absint( $s['limit'] ) ) ) );
			$sample   = true;
		}
		if ( ! $products ) {
			if ( 'yes' !== $s['hide_empty'] && '' !== (string) $s['heading'] ) {
				echo '<div class="lgaep-linked"><p class="lgaep-linked__none">' . esc_html__( 'No products to show.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
			}
			return;
		}
		$tag = in_array( $s['heading_tag'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $s['heading_tag'] : 'h2';
		echo '<section class="lgaep-linked">';
		if ( $sample ) {
			self::editor_note( $this->empty_note() );
		}
		if ( '' !== (string) $s['heading'] ) {
			echo '<' . esc_attr( $tag ) . ' class="lgaep-linked__heading">' . esc_html( $s['heading'] ) . '</' . esc_attr( $tag ) . '>';
		}
		echo '<div class="lgae-product-grid lgae-product-grid--grid ' . esc_attr( self::card_classes( $s ) ) . '"><ul class="lgae-product-grid__items">';
		foreach ( $products as $p ) {
			echo '<li class="lgae-product-grid__item">' . self::card( $p, $s ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in card().
		}
		echo '</ul></div></section>';
	}
}
