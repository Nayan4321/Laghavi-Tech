<?php
/**
 * Template: Simple contact form.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'        => __( 'Simple Contact Form', 'sabdah-contact-form' ),
	'summary'      => __( 'Name, email and message. The classic contact form.', 'sabdah-contact-form' ),
	'categories'   => array( 'contact' ),
	'icon'         => 'dashicons-email-alt',
	'description'  => __( 'Send us a message and we will reply soon.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field( 1, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'placeholder'  => __( 'you@example.com', 'sabdah-contact-form' ),
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			3,
			'textarea',
			__( 'Message', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'How can we help?', 'sabdah-contact-form' ),
			)
		),
	),
	'settings'     => array(
		'button' => array( 'text' => __( 'Send message', 'sabdah-contact-form' ) ),
	),
	'confirmation' => __( 'Thank you! Your message has been sent. We will reply within one working day.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'New message from {Name:1.3} {Name:1.6}', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
);
