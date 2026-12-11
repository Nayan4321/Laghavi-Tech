<?php
/**
 * Text and content widgets: headings, buttons, boxes, lists and dividers.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets' => array(
		'dual-heading'    => array(
			'title'    => __( 'Dual Colour Heading', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Dual_Heading',
			'file'     => 'widgets/dual-heading.php',
			'keywords' => array( 'heading', 'title', 'dual', 'two colour', 'gradient', 'headline' ),
		),
		'animated-text'   => array(
			'title'    => __( 'Animated Text', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Animated_Text',
			'file'     => 'widgets/animated-text.php',
			'keywords' => array( 'animated', 'fancy', 'typing', 'rotating', 'words', 'headline', 'text' ),
		),
		'text-highlight'  => array(
			'title'    => __( 'Highlighted Heading', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Text_Highlight',
			'file'     => 'widgets/text-highlight.php',
			'keywords' => array( 'highlight', 'underline', 'circle', 'marker', 'headline', 'heading', 'svg' ),
		),
		'creative-button' => array(
			'title'    => __( 'Creative Button', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Creative_Button',
			'file'     => 'widgets/creative-button.php',
			'keywords' => array( 'button', 'link', 'hover', 'effect', 'call to action', 'cta' ),
		),
		'dual-button'     => array(
			'title'    => __( 'Dual Button', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Dual_Button',
			'file'     => 'widgets/dual-button.php',
			'keywords' => array( 'button', 'two buttons', 'dual', 'or', 'link' ),
		),
		'info-box'        => array(
			'title'    => __( 'Info Box', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Info_Box',
			'file'     => 'widgets/info-box.php',
			'keywords' => array( 'info', 'box', 'icon box', 'feature', 'service', 'card' ),
		),
		'feature-list'    => array(
			'title'    => __( 'Feature List', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Feature_List',
			'file'     => 'widgets/feature-list.php',
			'keywords' => array( 'feature', 'list', 'steps', 'timeline', 'icon', 'process' ),
		),
		'icon-list'       => array(
			'title'    => __( 'Styled List', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Icon_List',
			'file'     => 'widgets/icon-list.php',
			'keywords' => array( 'list', 'icon list', 'bullet', 'check', 'numbered', 'badge' ),
		),
		'cta-box'         => array(
			'title'    => __( 'Call to Action', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Cta_Box',
			'file'     => 'widgets/cta-box.php',
			'keywords' => array( 'call to action', 'cta', 'box', 'banner', 'button', 'promo' ),
		),
		'banner'          => array(
			'title'    => __( 'Image Banner', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Banner',
			'file'     => 'widgets/banner.php',
			'keywords' => array( 'banner', 'image', 'hover', 'promo', 'overlay', 'card' ),
		),
		'flip-box'        => array(
			'title'    => __( 'Flip Box', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Flip_Box',
			'file'     => 'widgets/flip-box.php',
			'keywords' => array( 'flip', 'box', 'card', 'hover', '3d', 'rotate' ),
		),
		'divider'         => array(
			'title'    => __( 'Divider', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Divider',
			'file'     => 'widgets/divider.php',
			'keywords' => array( 'divider', 'separator', 'line', 'spacer', 'hr' ),
		),
	),
);
