<?php
/**
 * Product Cross-sells: products suggested for what is in the cart (or for one product), as product cards.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/woo-pro/class-lgaep-woo-linked-widget.php';

use Elementor\Controls_Manager;

/**
 * Product Cross-sells widget.
 */
class LGAEP_Widget_Product_Cross_Sells extends LGAEP_Woo_Linked_Widget {

	const LGAE_KEY = 'product-cross-sells';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-related';
	}

	/**
	 * Default heading text.
	 *
	 * @return string
	 */
	protected function default_heading() {
		return __( 'You may be interested in…', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Editor note when there are no cross-sells.
	 *
	 * @return string
	 */
	protected function empty_note() {
		return __( 'There are no cross-sells to show right now, so your newest products are shown as a sample (only here in the editor). Cross-sells are set under Product data → Linked products.', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * "Based on" control.
	 */
	protected function source_controls() {
		$this->add_control(
			'cross_source',
			array(
				'label'   => __( 'Based on', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cart',
				'options' => array(
					'cart'    => __( 'Products in the cart', 'laghavi-addons-pro-for-elementor' ),
					'product' => __( 'One product', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => self::product_options(),
				'label_block' => true,
				'description' => __( 'Leave empty to use the product being viewed.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'cross_source' => 'product' ),
			)
		);
	}

	/**
	 * Product IDs.
	 *
	 * @param array $s Settings.
	 * @return int[]
	 */
	protected function product_ids( $s ) {
		if ( 'product' === $s['cross_source'] ) {
			$s['product_source'] = ! empty( $s['product_id'] ) ? 'chosen' : 'current';
			$p                   = $this->get_product( $s );
			return $p ? $p->get_cross_sell_ids() : array();
		}
		$cart = LGAEP_Woo_Pro::cart();
		if ( ! $cart ) {
			return array();
		}
		$in  = array();
		foreach ( $cart->get_cart() as $item ) {
			$in[] = (int) $item['product_id'];
		}
		return array_diff( $cart->get_cross_sells(), $in );
	}
}
