<?php
/**
 * Form stylers: style forms made with Contact Form 7, WPForms, Fluent Forms, Gravity Forms, Ninja Forms and weForms.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets' => array(
		'contact-form' => array(
			'title'    => __( 'Contact Form', 'laghavi-addons-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAE_Widget_Contact_Form',
			'file'     => 'widgets/contact-form.php',
			'keywords' => array( 'contact', 'form', 'email', 'enquiry', 'message' ),
		),
		'form-cf7'     => array(
			'title'    => __( 'Contact Form 7 Styler', 'laghavi-addons-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAE_Widget_Form_CF7',
			'file'     => 'widgets/form-cf7.php',
			'requires' => 'cf7',
			'keywords' => array( 'contact form 7', 'cf7', 'form', 'contact', 'styler' ),
		),
		'form-wpforms' => array(
			'title'    => __( 'WPForms Styler', 'laghavi-addons-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAE_Widget_Form_WPForms',
			'file'     => 'widgets/form-wpforms.php',
			'requires' => 'wpforms',
			'keywords' => array( 'wpforms', 'form', 'contact', 'styler' ),
		),
		'form-fluent'  => array(
			'title'    => __( 'Fluent Forms Styler', 'laghavi-addons-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAE_Widget_Form_Fluent',
			'file'     => 'widgets/form-fluent.php',
			'requires' => 'fluentform',
			'keywords' => array( 'fluent forms', 'fluent', 'form', 'contact', 'styler' ),
		),
		'form-gravity' => array(
			'title'    => __( 'Gravity Forms Styler', 'laghavi-addons-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAE_Widget_Form_Gravity',
			'file'     => 'widgets/form-gravity.php',
			'requires' => 'gravityforms',
			'keywords' => array( 'gravity forms', 'gravity', 'form', 'contact', 'styler' ),
		),
		'form-ninja'   => array(
			'title'    => __( 'Ninja Forms Styler', 'laghavi-addons-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAE_Widget_Form_Ninja',
			'file'     => 'widgets/form-ninja.php',
			'requires' => 'ninjaforms',
			'keywords' => array( 'ninja forms', 'ninja', 'form', 'contact', 'styler' ),
		),
		'form-weforms' => array(
			'title'    => __( 'weForms Styler', 'laghavi-addons-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAE_Widget_Form_WeForms',
			'file'     => 'widgets/form-weforms.php',
			'requires' => 'weforms',
			'keywords' => array( 'weforms', 'form', 'contact', 'styler' ),
		),
	),
);
