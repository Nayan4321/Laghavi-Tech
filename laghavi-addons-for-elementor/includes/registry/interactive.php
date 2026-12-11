<?php
/**
 * Interactive widgets: tabs, accordions, popups, counters, pricing and more.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets' => array(
		'tabs'               => array(
			'title'    => __( 'Tabs', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Tabs',
			'file'     => 'widgets/tabs.php',
			'keywords' => array( 'tabs', 'tab', 'vertical tabs', 'switch', 'panels' ),
		),
		'accordion'          => array(
			'title'    => __( 'Accordion and FAQ', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Accordion',
			'file'     => 'widgets/accordion.php',
			'keywords' => array( 'accordion', 'toggle', 'faq', 'questions', 'collapse', 'schema' ),
		),
		'image-accordion'    => array(
			'title'    => __( 'Image Accordion', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Image_Accordion',
			'file'     => 'widgets/image-accordion.php',
			'keywords' => array( 'image', 'accordion', 'gallery', 'expand', 'hover', 'panels' ),
		),
		'modal-box'          => array(
			'title'    => __( 'Popup Box', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Modal_Box',
			'file'     => 'widgets/modal-box.php',
			'keywords' => array( 'modal', 'popup', 'lightbox', 'dialog', 'box' ),
		),
		'tooltip'            => array(
			'title'    => __( 'Tooltip', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Tooltip',
			'file'     => 'widgets/tooltip.php',
			'keywords' => array( 'tooltip', 'hint', 'hover', 'info', 'popover' ),
		),
		'countdown'          => array(
			'title'    => __( 'Countdown', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Countdown',
			'file'     => 'widgets/countdown.php',
			'keywords' => array( 'countdown', 'timer', 'clock', 'launch', 'sale', 'evergreen' ),
		),
		'counter'            => array(
			'title'    => __( 'Counter', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Counter',
			'file'     => 'widgets/counter.php',
			'keywords' => array( 'counter', 'number', 'stats', 'count up', 'facts' ),
		),
		'progress-bar'       => array(
			'title'    => __( 'Progress Bar', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Progress_Bar',
			'file'     => 'widgets/progress-bar.php',
			'keywords' => array( 'progress', 'bar', 'skill', 'circle', 'percentage', 'gauge' ),
		),
		'pricing-table'      => array(
			'title'    => __( 'Pricing Table', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Pricing_Table',
			'file'     => 'widgets/pricing-table.php',
			'keywords' => array( 'pricing', 'price', 'plan', 'table', 'package', 'subscription' ),
		),
		'testimonials'       => array(
			'title'    => __( 'Testimonials', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Testimonials',
			'file'     => 'widgets/testimonials.php',
			'keywords' => array( 'testimonial', 'review', 'quote', 'slider', 'carousel', 'rating' ),
		),
		'interactive-circle' => array(
			'title'    => __( 'Interactive Circle', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Interactive_Circle',
			'file'     => 'widgets/interactive-circle.php',
			'keywords' => array( 'circle', 'infographic', 'process', 'steps', 'interactive' ),
		),
		'section-scroll'     => array(
			'title'    => __( 'Section Scroll Dots', 'laghavi-addons-for-elementor' ),
			'group'    => 'interactive',
			'class'    => 'LGAE_Widget_Section_Scroll',
			'file'     => 'widgets/section-scroll.php',
			'keywords' => array( 'scroll', 'navigation', 'dots', 'one page', 'sections', 'full page' ),
		),
	),
);
