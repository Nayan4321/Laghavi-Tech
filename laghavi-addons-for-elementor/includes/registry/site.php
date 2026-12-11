<?php
/**
 * Header, footer and site widgets, and the Header & Footer builder.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'nav-menu'     => array(
			'title'    => __( 'Navigation Menu', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Nav_Menu',
			'file'     => 'widgets/nav-menu.php',
			'keywords' => array( 'menu', 'nav', 'navigation', 'header', 'mobile menu', 'hamburger', 'off-canvas' ),
		),
		'search-form'  => array(
			'title'    => __( 'Search Form', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Search_Form',
			'file'     => 'widgets/search-form.php',
			'keywords' => array( 'search', 'find', 'form', 'header', 'live search' ),
		),
		'breadcrumbs'  => array(
			'title'    => __( 'Breadcrumbs', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Breadcrumbs',
			'file'     => 'widgets/breadcrumbs.php',
			'keywords' => array( 'breadcrumbs', 'trail', 'path', 'navigation', 'schema' ),
		),
		'site-logo'    => array(
			'title'    => __( 'Site Logo', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Site_Logo',
			'file'     => 'widgets/site-logo.php',
			'keywords' => array( 'logo', 'brand', 'site', 'header', 'image' ),
		),
		'site-title'   => array(
			'title'    => __( 'Site Title', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Site_Title',
			'file'     => 'widgets/site-title.php',
			'keywords' => array( 'site title', 'name', 'brand', 'header' ),
		),
		'site-tagline' => array(
			'title'    => __( 'Site Tagline', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Site_Tagline',
			'file'     => 'widgets/site-tagline.php',
			'keywords' => array( 'tagline', 'description', 'slogan', 'header' ),
		),
		'copyright'    => array(
			'title'    => __( 'Copyright', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Copyright',
			'file'     => 'widgets/copyright.php',
			'keywords' => array( 'copyright', 'footer', 'year', 'rights' ),
		),
		'page-title'   => array(
			'title'    => __( 'Page Title', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Page_Title',
			'file'     => 'widgets/page-title.php',
			'keywords' => array( 'title', 'page title', 'archive title', 'heading' ),
		),
		'post-info'    => array(
			'title'    => __( 'Post Info', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Post_Info',
			'file'     => 'widgets/post-info.php',
			'keywords' => array( 'post info', 'meta', 'author', 'date', 'reading time', 'categories' ),
		),
		'retina-image' => array(
			'title'    => __( 'Retina Image', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Retina_Image',
			'file'     => 'widgets/retina-image.php',
			'keywords' => array( 'retina', 'image', 'hidpi', '2x', 'srcset', 'logo' ),
		),
		'cart-icon'    => array(
			'title'    => __( 'Cart Icon', 'laghavi-addons-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAE_Widget_Cart_Icon',
			'file'     => 'widgets/cart-icon.php',
			'keywords' => array( 'cart', 'basket', 'mini cart', 'woocommerce', 'shop', 'header' ),
			'requires' => 'woocommerce',
		),
	),
	'extensions' => array(
		'header-footer' => array(
			'title'       => __( 'Header & Footer builder', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Design your site header, footer and a block before the footer with Elementor, and choose where each one shows.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Header_Footer',
			'file'        => 'includes/extensions/header-footer.php',
		),
	),
);
