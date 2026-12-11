<?php
/**
 * Related Products: products from the same categories or tags as a product, as product cards.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/woo-pro/class-lgaep-woo-linked-widget.php';

/**
 * Related Products widget.
 */
class LGAEP_Widget_Product_Related extends LGAEP_Woo_Linked_Widget {

	const LGAE_KEY = 'product-related';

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
		return __( 'Related products', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Editor note when there are no related products.
	 *
	 * @return string
	 */
	protected function empty_note() {
		return __( 'No related products were found for this product, so your newest products are shown as a sample (only here in the editor).', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Product IDs.
	 *
	 * @param array $s Settings.
	 * @return int[]
	 */
	protected function product_ids( $s ) {
		$p = $this->get_product( $s );
		if ( ! $p ) {
			return array();
		}
		$limit = max( 1, min( 24, absint( $s['limit'] ) ) );
		return wc_get_related_products( $p->get_id(), $limit, $p->get_upsell_ids() );
	}
}
