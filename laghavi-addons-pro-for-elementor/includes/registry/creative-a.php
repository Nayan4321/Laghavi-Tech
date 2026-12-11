<?php
/**
 * Creative widgets, part A: carousels and showcase widgets. All carousels share one engine (lgaep-vendor-carousel).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

$lgaep_car = array( 'lgaep-vendor-carousel' );

return array(
	'widgets' => array(
		'slides'             => array(
			'title'    => __( 'Hero Slides', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Slides',
			'file'     => 'widgets/slides.php',
			'keywords' => array( 'slides', 'slider', 'hero', 'banner', 'ken burns', 'carousel', 'fullwidth' ),
			'libs'     => $lgaep_car,
		),
		'reviews-carousel'   => array(
			'title'    => __( 'Reviews Carousel', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Reviews_Carousel',
			'file'     => 'widgets/reviews-carousel.php',
			'keywords' => array( 'reviews', 'rating', 'stars', 'google', 'carousel', 'testimonial', 'social proof' ),
			'libs'     => $lgaep_car,
		),
		'team-carousel'      => array(
			'title'    => __( 'Team Carousel', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Team_Carousel',
			'file'     => 'widgets/team-carousel.php',
			'keywords' => array( 'team', 'people', 'staff', 'member', 'carousel', 'slider' ),
			'libs'     => $lgaep_car,
		),
		'logo-carousel'      => array(
			'title'    => __( 'Logo Carousel', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Logo_Carousel',
			'file'     => 'widgets/logo-carousel.php',
			'keywords' => array( 'logo', 'clients', 'brands', 'partners', 'ticker', 'marquee', 'carousel' ),
			'libs'     => $lgaep_car,
		),
		'testimonial-slider' => array(
			'title'    => __( 'Testimonial Slider', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Testimonial_Slider',
			'file'     => 'widgets/testimonial-slider.php',
			'keywords' => array( 'testimonial', 'quote', 'review', 'slider', 'thumbnails', 'rating' ),
			'libs'     => $lgaep_car,
		),
		'flip-carousel'      => array(
			'title'    => __( 'Coverflow Carousel', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Flip_Carousel',
			'file'     => 'widgets/flip-carousel.php',
			'keywords' => array( 'coverflow', 'flip', '3d', 'carousel', 'gallery', 'images', 'slider' ),
			'libs'     => $lgaep_car,
		),
		'post-carousel'      => array(
			'title'    => __( 'Post Carousel', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Post_Carousel',
			'file'     => 'widgets/post-carousel.php',
			'keywords' => array( 'posts', 'blog', 'news', 'carousel', 'slider', 'articles' ),
			'libs'     => $lgaep_car,
		),
		'video-playlist'     => array(
			'title'    => __( 'Video Playlist', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Video_Playlist',
			'file'     => 'widgets/video-playlist.php',
			'keywords' => array( 'video', 'playlist', 'youtube', 'vimeo', 'chapters', 'course', 'lessons' ),
		),
		'stacked-cards'      => array(
			'title'    => __( 'Stacked Cards', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Stacked_Cards',
			'file'     => 'widgets/stacked-cards.php',
			'keywords' => array( 'stack', 'cards', 'sticky', 'scroll', 'steps', 'features' ),
		),
		'interactive-card'   => array(
			'title'    => __( 'Interactive Card', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Interactive_Card',
			'file'     => 'widgets/interactive-card.php',
			'keywords' => array( 'card', 'expand', 'reveal', 'more', 'image', 'interactive' ),
		),
		'interactive-promo'  => array(
			'title'    => __( 'Interactive Promo', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'creative',
			'class'    => 'LGAEP_Widget_Interactive_Promo',
			'file'     => 'widgets/interactive-promo.php',
			'keywords' => array( 'promo', 'banner', 'hover', 'effect', 'zoom', 'border', 'box' ),
		),
	),
	// Our own shared carousel engine (not a third-party library), kept in assets/js/.
	'vendor'  => array(
		'lgaep-vendor-carousel' => 'carousel-engine.js',
	),
);
