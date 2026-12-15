<?php
/**
 * Template: Contact form with phone and topic.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'        => __( 'Contact Form with Phone and Topic', 'sabdah-contact-form' ),
	'summary'      => __( 'Asks for a phone number and a topic, and an order number for order questions.', 'sabdah-contact-form' ),
	'categories'   => array( 'contact', 'support' ),
	'icon'         => 'dashicons-phone',
	'description'  => __( 'Choose a topic so your message reaches the right person.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field(
			1,
			'name',
			__( 'Name', 'sabdah-contact-form' ),
			array( 'isRequired' => 1 )
		),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'placeholder'  => __( 'you@example.com', 'sabdah-contact-form' ),
				'columnSpan'   => 6,
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			3,
			'phone',
			__( 'Phone', 'sabdah-contact-form' ),
			array(
				'phoneFormat'  => 'international',
				'columnSpan'   => 6,
				'autocomplete' => 'tel',
			)
		),
		$sabdah_t::field(
			4,
			'select',
			__( 'Topic', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'Choose a topic', 'sabdah-contact-form' ),
				'choices'     => array(
					__( 'General question', 'sabdah-contact-form' ),
					__( 'Sales', 'sabdah-contact-form' ),
					__( 'Order question', 'sabdah-contact-form' ),
					__( 'Partnership', 'sabdah-contact-form' ),
					__( 'Other', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			5,
			'text',
			__( 'Order number', 'sabdah-contact-form' ),
			array(
				'placeholder'      => __( 'For example 10234', 'sabdah-contact-form' ),
				'description'      => __( 'You can find it in your order email.', 'sabdah-contact-form' ),
				'conditionalLogic' => $sabdah_t::logic( array( array( '4', 'is', __( 'Order question', 'sabdah-contact-form' ) ) ) ),
			)
		),
		$sabdah_t::field(
			6,
			'textarea',
			__( 'Message', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'Tell us a little more', 'sabdah-contact-form' ),
			)
		),
	),
	'confirmation' => __( 'Thanks, {Name:1.3}! We got your message about "{Topic:4}" and will reply soon.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( '[{Topic:4}] New message from {Name:1.3} {Name:1.6}', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
);
