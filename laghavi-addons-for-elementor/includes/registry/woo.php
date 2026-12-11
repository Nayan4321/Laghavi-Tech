<?php
/**
 * WooCommerce widgets.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets' => array(
		'product-grid'              => array(
			'title'    => __( 'Product Grid', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Grid',
			'file'     => 'widgets/product-grid.php',
			'keywords' => array( 'woocommerce', 'product', 'products', 'grid', 'shop', 'store', 'load more' ),
			'requires' => 'woocommerce',
		),
		'product-carousel'          => array(
			'title'    => __( 'Product Carousel', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Carousel',
			'file'     => 'widgets/product-carousel.php',
			'keywords' => array( 'woocommerce', 'product', 'products', 'carousel', 'slider', 'shop' ),
			'requires' => 'woocommerce',
		),
		'product-list'              => array(
			'title'    => __( 'Product List', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_List',
			'file'     => 'widgets/product-list.php',
			'keywords' => array( 'woocommerce', 'product', 'products', 'list', 'sidebar', 'widget' ),
			'requires' => 'woocommerce',
		),
		'add-to-cart'               => array(
			'title'    => __( 'Add to Cart Button', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Add_To_Cart',
			'file'     => 'widgets/add-to-cart.php',
			'keywords' => array( 'woocommerce', 'cart', 'add to cart', 'buy', 'button', 'product' ),
			'requires' => 'woocommerce',
		),
		'cart-page'                 => array(
			'title'    => __( 'Cart Page', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Cart_Page',
			'file'     => 'widgets/cart-page.php',
			'keywords' => array( 'woocommerce', 'cart', 'basket', 'shop' ),
			'requires' => 'woocommerce',
		),
		'checkout-page'             => array(
			'title'    => __( 'Checkout Page', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Checkout_Page',
			'file'     => 'widgets/checkout-page.php',
			'keywords' => array( 'woocommerce', 'checkout', 'payment', 'order', 'shop' ),
			'requires' => 'woocommerce',
		),
		'product-compare'           => array(
			'title'    => __( 'Product Compare', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Compare',
			'file'     => 'widgets/product-compare.php',
			'keywords' => array( 'woocommerce', 'compare', 'comparison', 'table', 'product' ),
			'requires' => 'woocommerce',
		),
		'product-title'             => array(
			'title'    => __( 'Product Title', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Title',
			'file'     => 'widgets/product-title.php',
			'keywords' => array( 'woocommerce', 'title', 'name', 'heading' ),
			'requires' => 'woocommerce',
		),
		'product-price'             => array(
			'title'    => __( 'Product Price', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Price',
			'file'     => 'widgets/product-price.php',
			'keywords' => array( 'woocommerce', 'price', 'cost', 'sale' ),
			'requires' => 'woocommerce',
		),
		'product-rating'            => array(
			'title'    => __( 'Product Rating', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Rating',
			'file'     => 'widgets/product-rating.php',
			'keywords' => array( 'woocommerce', 'rating', 'stars', 'reviews' ),
			'requires' => 'woocommerce',
		),
		'product-short-description' => array(
			'title'    => __( 'Product Short Description', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Short_Description',
			'file'     => 'widgets/product-short-description.php',
			'keywords' => array( 'woocommerce', 'excerpt', 'summary', 'short description' ),
			'requires' => 'woocommerce',
		),
		'product-description'       => array(
			'title'    => __( 'Product Description', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Description',
			'file'     => 'widgets/product-description.php',
			'keywords' => array( 'woocommerce', 'description', 'content', 'text' ),
			'requires' => 'woocommerce',
		),
		'product-tabs'              => array(
			'title'    => __( 'Product Tabs', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Tabs',
			'file'     => 'widgets/product-tabs.php',
			'keywords' => array( 'woocommerce', 'tabs', 'reviews', 'additional information', 'description' ),
			'requires' => 'woocommerce',
		),
		'product-images'            => array(
			'title'    => __( 'Product Images', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Images',
			'file'     => 'widgets/product-images.php',
			'keywords' => array( 'woocommerce', 'gallery', 'images', 'photos', 'zoom', 'lightbox' ),
			'requires' => 'woocommerce',
		),
		'product-meta'              => array(
			'title'    => __( 'Product Meta', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Meta',
			'file'     => 'widgets/product-meta.php',
			'keywords' => array( 'woocommerce', 'meta', 'sku', 'categories', 'tags' ),
			'requires' => 'woocommerce',
		),
		'product-stock'             => array(
			'title'    => __( 'Product Stock', 'laghavi-addons-for-elementor' ),
			'group'    => 'woo',
			'class'    => 'LGAE_Widget_Product_Stock',
			'file'     => 'widgets/product-stock.php',
			'keywords' => array( 'woocommerce', 'stock', 'inventory', 'availability' ),
			'requires' => 'woocommerce',
		),
	),
);
