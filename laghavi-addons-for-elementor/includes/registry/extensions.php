<?php
/**
 * Extensions: options added to every section, container, column or widget, plus site-wide extras.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'extensions' => array(
		'display-conditions' => array(
			'title'       => __( 'Display Conditions', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Show or hide any element by login, user role, device, date, day, time, page, URL parameter, browser language or cart.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Display_Conditions',
			'file'        => 'includes/extensions/display-conditions.php',
		),
		'wrapper-link'       => array(
			'title'       => __( 'Wrapper Link', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Make a whole container, section or column clickable.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Wrapper_Link',
			'file'        => 'includes/extensions/wrapper-link.php',
		),
		'floating-effects'   => array(
			'title'       => __( 'Floating Effects', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Gentle looping move, turn, grow and fade animations for any element.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Floating_Effects',
			'file'        => 'includes/extensions/floating-effects.php',
		),
		'equal-height'       => array(
			'title'       => __( 'Equal Height', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Give chosen widgets inside a container the same height.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Equal_Height',
			'file'        => 'includes/extensions/equal-height.php',
		),
		'shape-divider'      => array(
			'title'       => __( 'More Shape Dividers', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Extra top and bottom dividers: waves, blobs, tilt, zigzag, clouds and more.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Shape_Divider',
			'file'        => 'includes/extensions/shape-divider.php',
		),
		'background-shapes'  => array(
			'title'       => __( 'Background Shapes', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Animated blobs, circles and soft gradients behind a container.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Background_Shapes',
			'file'        => 'includes/extensions/background-shapes.php',
		),
		'liquid-glass'       => array(
			'title'       => __( 'Liquid Glass', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Frosted glass look with blur, tint and a light edge.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Liquid_Glass',
			'file'        => 'includes/extensions/liquid-glass.php',
		),
		'tooltips'           => array(
			'title'       => __( 'Tooltips', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Add a tooltip to any widget.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Tooltips',
			'file'        => 'includes/extensions/tooltips.php',
		),
		'hover-effect'       => array(
			'title'       => __( 'Hover Effects', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Lift, grow, shrink, tilt, glow or colour overlay when the mouse is over a widget.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Hover_Effect',
			'file'        => 'includes/extensions/hover-effect.php',
		),
		'image-masking'      => array(
			'title'       => __( 'Image Masking', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Cut the Image widget into a shape: blob, arch, hexagon, star or your own SVG.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Image_Masking',
			'file'        => 'includes/extensions/image-masking.php',
		),
		'vertical-text'      => array(
			'title'       => __( 'Vertical Text', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Run Heading and Text widgets from top to bottom.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Vertical_Text',
			'file'        => 'includes/extensions/vertical-text.php',
		),
		'custom-js'          => array(
			'title'       => __( 'Custom JavaScript', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Add your own JavaScript to one page (administrators only).', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Custom_JS',
			'file'        => 'includes/extensions/custom-js.php',
		),
		'reading-progress'   => array(
			'title'       => __( 'Reading Progress Bar', 'laghavi-addons-for-elementor' ),
			'description' => __( 'A thin bar at the top or bottom that fills as the visitor reads.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Reading_Progress',
			'file'        => 'includes/extensions/reading-progress.php',
		),
		'scroll-to-top'      => array(
			'title'       => __( 'Scroll to Top', 'laghavi-addons-for-elementor' ),
			'description' => __( 'A button that takes the visitor back to the top of the page.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Scroll_To_Top',
			'file'        => 'includes/extensions/scroll-to-top.php',
		),
		'table-of-contents'  => array(
			'title'       => __( 'Table of Contents', 'laghavi-addons-for-elementor' ),
			'description' => __( 'A list of the page headings, inline or in a sticky box, that follows the reader.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Table_Of_Contents',
			'file'        => 'includes/extensions/table-of-contents.php',
		),
		'post-duplicator'    => array(
			'title'       => __( 'Duplicate Posts', 'laghavi-addons-for-elementor' ),
			'description' => __( 'A "Duplicate" link for posts, pages and Elementor templates.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Ext_Post_Duplicator',
			'file'        => 'includes/extensions/post-duplicator.php',
		),
	),
);
