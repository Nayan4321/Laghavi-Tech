<?php
/**
 * Pro forms: form builder with saved entries, PayPal button and Mailchimp subscribe form.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'form'          => array(
			'title'    => __( 'Form', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAEP_Widget_Form',
			'file'     => 'widgets/form.php',
			'keywords' => array( 'form', 'contact', 'quote', 'multi-step', 'upload', 'email', 'builder' ),
		),
		'mailchimp'     => array(
			'title'    => __( 'Mailchimp Subscribe', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAEP_Widget_Mailchimp',
			'file'     => 'widgets/mailchimp.php',
			'keywords' => array( 'mailchimp', 'newsletter', 'subscribe', 'email', 'list', 'form' ),
		),
		'paypal-button' => array(
			'title'    => __( 'PayPal Button', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'forms',
			'class'    => 'LGAEP_Widget_Paypal_Button',
			'file'     => 'widgets/paypal-button.php',
			'keywords' => array( 'paypal', 'payment', 'buy', 'donate', 'button', 'checkout' ),
		),
	),
	'extensions' => array(
		'form-submissions' => array(
			'title'       => __( 'Form sending and saved entries', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Sends the Form and Mailchimp Subscribe widgets, saves entries, and adds the Form submissions and Form settings screens. Keep it on if you use those widgets.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Forms',
			'always'      => true,
			'file'        => 'includes/modules/forms/class-lgaep-forms.php',
		),
	),
);
