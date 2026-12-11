<?php
/**
 * WooCommerce Pro widgets: related products, categories, account, thank-you page, menu cart and product filter.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

$lgaep_woo = array(
	'product-upsells'     => array( __( 'Product Upsells', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Product_Upsells', array( 'upsells', 'upsell', 'related', 'recommend', 'single' ) ),
	'product-cross-sells' => array( __( 'Product Cross-sells', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Product_Cross_Sells', array( 'cross-sells', 'cross sells', 'cart', 'recommend' ) ),
	'product-related'     => array( __( 'Related Products', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Product_Related', array( 'related', 'similar', 'single', 'recommend' ) ),
	'product-categories'  => array( __( 'Product Categories', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Product_Categories', array( 'categories', 'category', 'collections', 'grid', 'carousel', 'shop' ) ),
	'my-account'          => array( __( 'My Account', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_My_Account', array( 'account', 'my account', 'orders', 'login', 'dashboard', 'customer' ) ),
	'thank-you'           => array( __( 'Thank You Page', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Thank_You', array( 'thank you', 'order received', 'confirmation', 'order', 'checkout' ) ),
	'woo-notices'         => array( __( 'Store Notices', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Woo_Notices', array( 'notices', 'messages', 'alerts', 'errors', 'woocommerce' ) ),
	'purchase-summary'    => array( __( 'Purchase Summary', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Purchase_Summary', array( 'purchase', 'summary', 'receipt', 'order', 'thank you' ) ),
	'menu-cart'           => array( __( 'Menu Cart', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Menu_Cart', array( 'cart', 'mini cart', 'side cart', 'basket', 'header', 'menu' ) ),
	'product-filter'      => array( __( 'Product Filter', 'laghavi-addons-pro-for-elementor' ), 'LGAEP_Widget_Product_Filter', array( 'filter', 'price', 'attributes', 'rating', 'stock', 'sale', 'shop', 'faceted' ) ),
);

$lgaep_widgets = array();
foreach ( $lgaep_woo as $lgaep_key => $lgaep_w ) {
	$lgaep_widgets[ $lgaep_key ] = array(
		'title'    => $lgaep_w[0],
		'group'    => 'woo',
		'class'    => $lgaep_w[1],
		'file'     => 'widgets/' . $lgaep_key . '.php',
		'keywords' => array_merge( array( 'woocommerce', 'shop' ), $lgaep_w[2] ),
		'requires' => 'woocommerce',
	);
}

return array(
	'widgets'    => $lgaep_widgets,
	'extensions' => array(
		'woo-pro' => array(
			'title'       => __( 'WooCommerce Pro helpers', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Runs the Product Filter (on the shop page and Laghavi Product Grids), the Menu Cart updates and the Thank You page redirect. Keep it on if you use those widgets.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Woo_Pro',
			'always'      => true,
			'file'        => 'includes/modules/woo-pro/class-lgaep-woo-pro.php',
		),
	),
);
