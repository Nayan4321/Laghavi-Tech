<?php
/**
 * Pro extensions: site-wide modules and options added to every element, plus the Saved widget.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'global-widget' => array(
			'title'    => __( 'Saved Widget', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAEP_Widget_Global_Widget',
			'file'     => 'widgets/global-widget.php',
			'keywords' => array( 'global', 'saved', 'template', 'reuse', 'shared' ),
		),
	),
	'extensions' => array(
		'motion-effects'     => array(
			'title'       => __( 'Motion Effects', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Scroll effects (move, fade, blur, turn, grow) and mouse effects (follow, 3D tilt) for any element.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Motion_Effects',
			'file'        => 'includes/modules/motion-effects.php',
		),
		'sticky'             => array(
			'title'       => __( 'Sticky Elements', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Keep any container, section or widget in view at the top or bottom while the page scrolls.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Sticky',
			'file'        => 'includes/modules/sticky.php',
		),
		'custom-css'         => array(
			'title'       => __( 'Custom CSS', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Your own CSS on any element, on a page and site-wide (administrators only).', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Custom_CSS',
			'file'        => 'includes/modules/custom-css.php',
		),
		'custom-code'        => array(
			'title'       => __( 'Custom Code', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Add code snippets (tracking, meta tags, scripts) to the head, body or footer of chosen pages.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Custom_Code',
			'file'        => 'includes/modules/custom-code.php',
		),
		'custom-attributes'  => array(
			'title'       => __( 'Custom Attributes', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Add your own HTML attributes (data-*, aria-*, rel and more) to any element.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Custom_Attributes',
			'file'        => 'includes/modules/custom-attributes.php',
		),
		'custom-fonts'       => array(
			'title'       => __( 'Custom Fonts', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Upload your own font files and use them in every typography control.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Custom_Fonts',
			'file'        => 'includes/modules/custom-fonts.php',
		),
		'custom-icons'       => array(
			'title'       => __( 'Custom Icons', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Upload a zip of SVG icons and pick them in every icon control.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Custom_Icons',
			'file'        => 'includes/modules/custom-icons.php',
		),
		'role-manager'       => array(
			'title'       => __( 'Role Manager', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Choose which user roles may only edit content, or may not use Elementor at all.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Role_Manager',
			'file'        => 'includes/modules/role-manager.php',
		),
		'page-transitions'   => array(
			'title'       => __( 'Page Transitions', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Smooth enter and leave animations between pages, with an optional preloader.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Page_Transitions',
			'file'        => 'includes/modules/page-transitions.php',
		),
		'particles'          => array(
			'title'       => __( 'Particles', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Animated dots, network lines, snow, bubbles or stars behind a container or section.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Particles',
			'file'        => 'includes/modules/particles.php',
		),
		'parallax'           => array(
			'title'       => __( 'Parallax Layers', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Background image layers that move at different speeds on scroll or with the mouse.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Parallax',
			'file'        => 'includes/modules/parallax.php',
		),
		'custom-cursor'      => array(
			'title'       => __( 'Custom Cursor', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'A dot, ring, image or text cursor for the whole site or for chosen elements.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Custom_Cursor',
			'file'        => 'includes/modules/custom-cursor.php',
		),
		'content-protection' => array(
			'title'       => __( 'Content Protection', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Turn off right-click, text selection, copying and image dragging on chosen pages.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Content_Protection',
			'file'        => 'includes/modules/content-protection.php',
		),
		'scroll-snap'        => array(
			'title'       => __( 'Scroll Snap', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Snap the page to each top-level section or container as the visitor scrolls.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Ext_Scroll_Snap',
			'file'        => 'includes/modules/scroll-snap.php',
		),
	),
);
