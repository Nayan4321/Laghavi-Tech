<?php
/**
 * Loop builder and dynamic tags: loop item templates, Loop Grid, Loop Carousel, Taxonomy Filter.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'loop-grid'       => array(
			'title'    => __( 'Loop Grid', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAEP_Widget_Loop_Grid',
			'file'     => 'widgets/loop-grid.php',
			'keywords' => array( 'loop', 'grid', 'posts', 'query', 'template', 'archive', 'masonry', 'load more', 'infinite', 'listing' ),
		),
		'loop-carousel'   => array(
			'title'    => __( 'Loop Carousel', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAEP_Widget_Loop_Carousel',
			'file'     => 'widgets/loop-carousel.php',
			'keywords' => array( 'loop', 'carousel', 'slider', 'posts', 'query', 'template', 'listing' ),
		),
		'taxonomy-filter' => array(
			'title'    => __( 'Taxonomy Filter', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAEP_Widget_Taxonomy_Filter',
			'file'     => 'widgets/taxonomy-filter.php',
			'keywords' => array( 'filter', 'taxonomy', 'category', 'tags', 'terms', 'loop', 'buttons' ),
		),
	),
	'extensions' => array(
		'dynamic-tags' => array(
			'title'       => __( 'Dynamic tags', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Adds a "Laghavi" group of dynamic tags to Elementor: post, author, site, archive, user and product details, custom fields (and ACF), request parameters and shortcodes.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Dynamic_Tags',
			'file'        => 'includes/modules/dynamic-tags/class-lgaep-dynamic-tags.php',
		),
		'loop-builder' => array(
			'title'       => __( 'Loop builder', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Design a "loop item" with Elementor and repeat it for every post in the Loop Grid and Loop Carousel widgets. Also runs their "Load more", page numbers and filters.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Loop_Builder',
			'file'        => 'includes/modules/loop-builder/class-lgaep-loop-builder.php',
		),
	),
);
