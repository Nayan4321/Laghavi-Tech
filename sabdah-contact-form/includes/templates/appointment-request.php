<?php
/**
 * Template: Appointment request.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'             => __( 'Appointment Request', 'sabdah-contact-form' ),
	'summary'           => __( 'Service, preferred date and time, and how to reach the person.', 'sabdah-contact-form' ),
	'categories'        => array( 'business', 'support' ),
	'icon'              => 'dashicons-clock',
	'description'       => __( 'Pick a day and time that suits you. We will confirm by email or phone.', 'sabdah-contact-form' ),
	'fields'            => array(
		$sabdah_t::field( 1, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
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
			'select',
			__( 'Service', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'Choose a service', 'sabdah-contact-form' ),
				'choices'     => array(
					__( 'First consultation (30 minutes)', 'sabdah-contact-form' ),
					__( 'Follow-up visit', 'sabdah-contact-form' ),
					__( 'Online video call', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			5,
			'date',
			__( 'Preferred date', 'sabdah-contact-form' ),
			array(
				'isRequired' => 1,
				'dateType'   => 'picker',
				'dateFormat' => 'dmy',
				'columnSpan' => 6,
			)
		),
		$sabdah_t::field(
			6,
			'time',
			__( 'Preferred time', 'sabdah-contact-form' ),
			array(
				'isRequired' => 1,
				'timeFormat' => '12',
				'columnSpan' => 6,
			)
		),
		$sabdah_t::field(
			7,
			'radio',
			__( 'How should we confirm?', 'sabdah-contact-form' ),
			array(
				'choiceColumns' => 'inline',
				'choices'       => array(
					array( __( 'Email', 'sabdah-contact-form' ), '', true ),
					__( 'Phone call', 'sabdah-contact-form' ),
					__( 'Text message', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			8,
			'textarea',
			__( 'Anything we should know?', 'sabdah-contact-form' ),
			array( 'textareaHeight' => 100 )
		),
	),
	'settings'          => array(
		'button' => array( 'text' => __( 'Request appointment', 'sabdah-contact-form' ) ),
	),
	'confirmation'      => __( 'Thank you, {Name:1.3}! We will confirm your appointment on {Preferred date:5} at {Preferred time:6} soon.', 'sabdah-contact-form' ),
	'notification'      => array(
		'subject' => __( 'Appointment request: {Service:4} on {Preferred date:5} {Preferred time:6}', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
	'user_notification' => array(
		'toField' => '2',
		'subject' => __( 'We got your appointment request', 'sabdah-contact-form' ),
		'message' => __( "Hello {Name:1.3},\n\nThank you for your request for {Service:4} on {Preferred date:5} at {Preferred time:6}. This is not a confirmation yet: we will contact you soon to confirm.\n\n{site_title}", 'sabdah-contact-form' ),
	),
);
