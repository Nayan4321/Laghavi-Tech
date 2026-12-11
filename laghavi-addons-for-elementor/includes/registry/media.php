<?php
/**
 * Media widgets: images, video, animation, maps, clocks and weather.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets' => array(
		'carousel'      => array(
			'title'    => __( 'Media Carousel', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Carousel',
			'file'     => 'widgets/carousel.php',
			'keywords' => array( 'carousel', 'slider', 'slides', 'logo', 'image', 'coverflow', 'template' ),
		),
		'gallery'       => array(
			'title'    => __( 'Filterable Gallery', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Gallery',
			'file'     => 'widgets/gallery.php',
			'keywords' => array( 'gallery', 'filter', 'portfolio', 'masonry', 'justified', 'lightbox', 'grid', 'images' ),
		),
		'image-scroll'  => array(
			'title'    => __( 'Image Scroll', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Image_Scroll',
			'file'     => 'widgets/image-scroll.php',
			'keywords' => array( 'image', 'scroll', 'screenshot', 'website', 'device', 'mockup', 'laptop', 'phone' ),
		),
		'image-compare' => array(
			'title'    => __( 'Before and After', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Image_Compare',
			'file'     => 'widgets/image-compare.php',
			'keywords' => array( 'before', 'after', 'compare', 'comparison', 'image', 'slider', 'difference' ),
		),
		'lottie'        => array(
			'title'    => __( 'Lottie Animation', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Lottie',
			'file'     => 'widgets/lottie.php',
			'keywords' => array( 'lottie', 'animation', 'json', 'bodymovin', 'motion' ),
			'libs'     => array( 'lgae-lottie' ),
		),
		'svg-draw'      => array(
			'title'    => __( 'SVG Line Drawing', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Svg_Draw',
			'file'     => 'widgets/svg-draw.php',
			'keywords' => array( 'svg', 'draw', 'line', 'stroke', 'icon', 'animation', 'scroll' ),
		),
		'video-box'     => array(
			'title'    => __( 'Video Box', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Video_Box',
			'file'     => 'widgets/video-box.php',
			'keywords' => array( 'video', 'youtube', 'vimeo', 'lightbox', 'popup', 'play', 'cover' ),
		),
		'sticky-video'  => array(
			'title'    => __( 'Sticky Video', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Sticky_Video',
			'file'     => 'widgets/sticky-video.php',
			'keywords' => array( 'video', 'sticky', 'floating', 'youtube', 'vimeo', 'corner', 'picture' ),
		),
		'map'           => array(
			'title'    => __( 'Map', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Map',
			'file'     => 'widgets/map.php',
			'keywords' => array( 'map', 'google', 'address', 'location', 'directions', 'embed' ),
		),
		'world-clock'   => array(
			'title'    => __( 'World Clock', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_World_Clock',
			'file'     => 'widgets/world-clock.php',
			'keywords' => array( 'clock', 'time', 'zone', 'world', 'analogue', 'digital', 'date' ),
		),
		'weather'       => array(
			'title'    => __( 'Weather', 'laghavi-addons-for-elementor' ),
			'group'    => 'media',
			'class'    => 'LGAE_Widget_Weather',
			'file'     => 'widgets/weather.php',
			'keywords' => array( 'weather', 'forecast', 'temperature', 'city', 'climate' ),
		),
	),
	'vendor'  => array(
		'lgae-vendor-lottie' => 'lottie_light.min.js',
	),
);
