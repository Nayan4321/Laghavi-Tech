<?php
/**
 * Core widgets.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets' => array(
		'team' => array(
			'title'    => __( 'Team Members', 'laghavi-addons-for-elementor' ),
			'group'    => 'content',
			'class'    => 'LGAE_Widget_Team',
			'file'     => 'widgets/team.php',
			'keywords' => array( 'team', 'member', 'person', 'staff', 'people', 'profile' ),
		),
	),
);
