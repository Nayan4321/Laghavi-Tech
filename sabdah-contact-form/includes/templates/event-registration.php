<?php
/**
 * Template: Event registration.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'             => __( 'Event Registration', 'sabdah-contact-form' ),
	'summary'           => __( 'Ticket type, sessions, number of guests and food needs.', 'sabdah-contact-form' ),
	'categories'        => array( 'events', 'registration' ),
	'icon'              => 'dashicons-tickets-alt',
	'description'       => __( 'Save your place at our event. Seats are limited.', 'sabdah-contact-form' ),
	'fields'            => array(
		$sabdah_t::field( 1, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'noDuplicates' => 1,
				'columnSpan'   => 6,
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			3,
			'phone',
			__( 'Phone', 'sabdah-contact-form' ),
			array(
				'columnSpan'  => 6,
				'phoneFormat' => 'international',
			)
		),
		$sabdah_t::field(
			4,
			'text',
			__( 'Company or organisation', 'sabdah-contact-form' ),
			array( 'autocomplete' => 'organization' )
		),
		$sabdah_t::field(
			5,
			'radio',
			__( 'Ticket type', 'sabdah-contact-form' ),
			array(
				'isRequired' => 1,
				'choices'    => array(
					array( __( 'Full day', 'sabdah-contact-form' ), '', true ),
					__( 'Morning only', 'sabdah-contact-form' ),
					__( 'Afternoon only', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			6,
			'checkbox',
			__( 'Which sessions will you join?', 'sabdah-contact-form' ),
			array(
				'choices' => array(
					__( 'Opening talk', 'sabdah-contact-form' ),
					__( 'Workshop', 'sabdah-contact-form' ),
					__( 'Panel discussion', 'sabdah-contact-form' ),
					__( 'Networking dinner', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			7,
			'select',
			__( 'Food needs', 'sabdah-contact-form' ),
			array(
				'choices'          => array(
					__( 'None', 'sabdah-contact-form' ),
					__( 'Vegetarian', 'sabdah-contact-form' ),
					__( 'Vegan', 'sabdah-contact-form' ),
					__( 'Halal', 'sabdah-contact-form' ),
					__( 'Gluten free', 'sabdah-contact-form' ),
					__( 'Other', 'sabdah-contact-form' ),
				),
				'conditionalLogic' => $sabdah_t::logic( array( array( '6', 'is', __( 'Networking dinner', 'sabdah-contact-form' ) ) ) ),
			)
		),
		$sabdah_t::field(
			8,
			'number',
			__( 'Extra guests', 'sabdah-contact-form' ),
			array(
				'description'  => __( 'How many people are coming with you?', 'sabdah-contact-form' ),
				'defaultValue' => '0',
				'rangeMin'     => '0',
				'rangeMax'     => '5',
				'size'         => 'small',
			)
		),
		$sabdah_t::field(
			9,
			'list',
			__( 'Guest names', 'sabdah-contact-form' ),
			array(
				'enableColumns'    => 1,
				'listColumns'      => array(
					array( 'text' => __( 'Name', 'sabdah-contact-form' ) ),
					array( 'text' => __( 'Email', 'sabdah-contact-form' ) ),
				),
				'maxRows'          => 5,
				'conditionalLogic' => $sabdah_t::logic( array( array( '8', '>', '0' ) ) ),
			)
		),
	),
	'settings'          => array(
		'button' => array( 'text' => __( 'Register', 'sabdah-contact-form' ) ),
	),
	'confirmation'      => __( 'You are registered, {Name:1.3}! A confirmation email is on its way to {Email:2}.', 'sabdah-contact-form' ),
	'notification'      => array(
		'subject' => __( 'New registration: {Name:1.3} {Name:1.6} ({Ticket type:5})', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
	'user_notification' => array(
		'toField' => '2',
		'subject' => __( 'Your registration is confirmed', 'sabdah-contact-form' ),
		'message' => __( "Hello {Name:1.3},\n\nThank you for registering. Here are your details:\n\n{all_fields}\n\nSee you there!\n{site_title}", 'sabdah-contact-form' ),
	),
);
