<?php
/**
 * Product Upsells: the products set as "Upsells" of a product, as product cards.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/woo-pro/class-lgaep-woo-linked-widget.php';

/**
 * Product Upsells widget.
 */
class LGAEP_Widget_Product_Upsells extends LGAEP_Woo_Linked_Widget {

	const LGAE_KEY = 'product-upsells';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-upsell';
	}

	/**
	 * Default heading text.
	 *
	 * @return string
	 */
	protected function default_heading() {
		return __( 'You may also like', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Editor note when the product has no upsells.
	 *
	 * @return string
	 */
	protected function empty_note() {
		return __( 'This product has no upsells yet, so your newest products are shown as a sample (only here in the editor). Add upsells under Product data → Linked products.', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Product IDs.
	 *
	 * @param array $s Settings.
	 * @return int[]
	 */
	protected function product_ids( $s ) {
		$p = $this->get_product( $s );
		return $p ? $p->get_upsell_ids() : array();
	}
}
