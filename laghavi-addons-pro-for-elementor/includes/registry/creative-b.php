<?php
/**
 * Creative group (part B): content and data widgets – price lists and menus, pricing, hotspots, quotes,
 * content switches, progress, charts, checklists, mega menu and live search.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'price-list'          => array(
			'title'    => __( 'Price List', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Price_List',
			'file'     => 'widgets/price-list.php',
			'keywords' => array( 'price', 'list', 'menu', 'services', 'dotted', 'leader', 'cost' ),
		),
		'price-menu'          => array(
			'title'    => __( 'Restaurant Menu', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Price_Menu',
			'file'     => 'widgets/price-menu.php',
			'keywords' => array( 'menu', 'restaurant', 'food', 'cafe', 'price', 'categories', 'tabs', 'drinks' ),
		),
		'pricing-slider'      => array(
			'title'    => __( 'Pricing Slider', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Pricing_Slider',
			'file'     => 'widgets/pricing-slider.php',
			'keywords' => array( 'pricing', 'price', 'slider', 'range', 'calculator', 'plan', 'monthly', 'yearly' ),
		),
		'multicolumn-pricing' => array(
			'title'    => __( 'Pricing Comparison Table', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Multicolumn_Pricing',
			'file'     => 'widgets/multicolumn-pricing.php',
			'keywords' => array( 'pricing', 'comparison', 'compare', 'plans', 'table', 'features', 'multi column' ),
		),
		'hotspots'            => array(
			'title'    => __( 'Image Hotspots', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Hotspots',
			'file'     => 'widgets/hotspots.php',
			'keywords' => array( 'hotspot', 'image', 'points', 'pins', 'tooltip', 'product', 'tour', 'map' ),
		),
		'blockquote'          => array(
			'title'    => __( 'Blockquote', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Blockquote',
			'file'     => 'widgets/blockquote.php',
			'keywords' => array( 'quote', 'blockquote', 'citation', 'tweet', 'share', 'pull quote' ),
		),
		'content-toggle'      => array(
			'title'    => __( 'Content Switch', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Content_Toggle',
			'file'     => 'widgets/content-toggle.php',
			'keywords' => array( 'toggle', 'switch', 'content', 'monthly', 'yearly', 'tabs', 'template' ),
		),
		'progress-tracker'    => array(
			'title'    => __( 'Progress Tracker', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Progress_Tracker',
			'file'     => 'widgets/progress-tracker.php',
			'keywords' => array( 'progress', 'reading', 'scroll', 'tracker', 'bar', 'circle', 'percentage' ),
		),
		'fancy-chart'         => array(
			'title'    => __( 'Chart', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Fancy_Chart',
			'file'     => 'widgets/fancy-chart.php',
			'keywords' => array( 'chart', 'graph', 'bar', 'line', 'pie', 'doughnut', 'radar', 'data', 'csv', 'statistics' ),
		),
		'checklist'           => array(
			'title'    => __( 'Checklist', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Checklist',
			'file'     => 'widgets/checklist.php',
			'keywords' => array( 'checklist', 'todo', 'list', 'tick', 'check', 'tasks', 'steps' ),
		),
		'mega-menu'           => array(
			'title'    => __( 'Mega Menu', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAEP_Widget_Mega_Menu',
			'file'     => 'widgets/mega-menu.php',
			'keywords' => array( 'menu', 'mega', 'navigation', 'nav', 'dropdown', 'header', 'template' ),
		),
		'advanced-search'     => array(
			'title'    => __( 'Live Search', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'site',
			'class'    => 'LGAEP_Widget_Advanced_Search',
			'file'     => 'widgets/advanced-search.php',
			'keywords' => array( 'search', 'live', 'ajax', 'instant', 'find', 'autocomplete', 'popular' ),
		),
	),
	'extensions' => array(
		'live-search-api' => array(
			'title'       => __( 'Live search results', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Gives the Live Search widget its results (titles, images and short text of published content). Keep it on if you use that widget.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Live_Search_API',
			'always'      => true,
			'file'        => 'includes/modules/live-search-api.php',
		),
	),
);
