<?php
/**
 * Popups and marketing: the popup builder, marketing widgets and the helper behind Protected Content.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'off-canvas'        => array(
			'title'    => __( 'Off-Canvas Panel', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'marketing',
			'class'    => 'LGAEP_Widget_Off_Canvas',
			'file'     => 'widgets/off-canvas.php',
			'keywords' => array( 'off-canvas', 'offcanvas', 'side panel', 'drawer', 'slide out', 'sidebar', 'menu' ),
		),
		'floating-buttons'  => array(
			'title'    => __( 'Floating Contact Buttons', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'marketing',
			'class'    => 'LGAEP_Widget_Floating_Buttons',
			'file'     => 'widgets/floating-buttons.php',
			'keywords' => array( 'whatsapp', 'chat', 'floating', 'contact', 'call', 'messenger', 'telegram', 'sticky button' ),
		),
		'contact-bar'       => array(
			'title'    => __( 'Contact and Alert Bar', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'marketing',
			'class'    => 'LGAEP_Widget_Contact_Bar',
			'file'     => 'widgets/contact-bar.php',
			'keywords' => array( 'bar', 'notice', 'alert', 'announcement', 'sticky', 'top bar', 'countdown', 'promo' ),
		),
		'link-in-bio'       => array(
			'title'    => __( 'Link in Bio', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'marketing',
			'class'    => 'LGAEP_Widget_Link_In_Bio',
			'file'     => 'widgets/link-in-bio.php',
			'keywords' => array( 'link in bio', 'links', 'profile', 'social', 'linktree', 'bio', 'card' ),
		),
		'share-buttons'     => array(
			'title'    => __( 'Share Buttons', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'marketing',
			'class'    => 'LGAEP_Widget_Share_Buttons',
			'file'     => 'widgets/share-buttons.php',
			'keywords' => array( 'share', 'social', 'facebook', 'whatsapp', 'linkedin', 'copy link', 'print' ),
		),
		'protected-content' => array(
			'title'    => __( 'Protected Content', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'marketing',
			'class'    => 'LGAEP_Widget_Protected_Content',
			'file'     => 'widgets/protected-content.php',
			'keywords' => array( 'password', 'protect', 'members', 'private', 'login', 'role', 'lock', 'restrict' ),
		),
	),
	'extensions' => array(
		'popup-builder'  => array(
			'title'       => __( 'Popup Builder', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Design popups, slide-ins, bars and side panels with Elementor; choose the pages, triggers and how often they show.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Popup_Builder',
			'file'        => 'includes/modules/popup-builder.php',
		),
		'marketing-core' => array(
			'title'       => __( 'Marketing helper', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Checks Protected Content passwords on the server. Always on.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Marketing_Core',
			'file'        => 'includes/modules/marketing-core.php',
			'always'      => true,
		),
	),
);
