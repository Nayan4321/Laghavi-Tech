<?php
/**
 * Template: Newsletter sign-up.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'        => __( 'Newsletter Sign-up', 'sabdah-contact-form' ),
	'summary'      => __( 'First name, email, topics and a clear consent box.', 'sabdah-contact-form' ),
	'categories'   => array( 'marketing' ),
	'icon'         => 'dashicons-megaphone',
	'description'  => __( 'Get our best tips and news by email. No spam, unsubscribe at any time.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field(
			1,
			'text',
			__( 'First name', 'sabdah-contact-form' ),
			array(
				'columnSpan'   => 6,
				'autocomplete' => 'given-name',
			)
		),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'noDuplicates' => 1,
				'columnSpan'   => 6,
				'placeholder'  => __( 'you@example.com', 'sabdah-contact-form' ),
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			3,
			'checkbox',
			__( 'What would you like to hear about?', 'sabdah-contact-form' ),
			array(
				'choiceColumns' => 'inline',
				'choices'       => array(
					array( __( 'News', 'sabdah-contact-form' ), '', true ),
					array( __( 'Offers', 'sabdah-contact-form' ), '', true ),
					__( 'Events', 'sabdah-contact-form' ),
					__( 'Tips and guides', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			4,
			'consent',
			__( 'Consent', 'sabdah-contact-form' ),
			array(
				'isRequired'         => 1,
				'consentText'        => __( 'Yes, send me emails. I can unsubscribe at any time.', 'sabdah-contact-form' ),
				'consentDescription' => __( 'We use your email only for this newsletter and never share it.', 'sabdah-contact-form' ),
				'labelPlacement'     => 'hidden',
			)
		),
	),
	'settings'     => array(
		'button' => array(
			'text'  => __( 'Subscribe', 'sabdah-contact-form' ),
			'width' => 'full',
		),
	),
	'confirmation' => __( 'You are in! Thanks for subscribing.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'New newsletter subscriber: {Email:2}', 'sabdah-contact-form' ),
	),
);
