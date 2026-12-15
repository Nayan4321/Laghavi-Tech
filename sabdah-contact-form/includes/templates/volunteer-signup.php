<?php
/**
 * Template: Volunteer sign-up.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'             => __( 'Volunteer Sign-up', 'sabdah-contact-form' ),
	'summary'           => __( 'Contact details, areas to help with, days free and skills.', 'sabdah-contact-form' ),
	'categories'        => array( 'registration', 'events' ),
	'icon'              => 'dashicons-groups',
	'description'       => __( 'Thank you for wanting to help! Tell us how you would like to take part.', 'sabdah-contact-form' ),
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
				'isRequired'  => 1,
				'columnSpan'  => 6,
				'phoneFormat' => 'international',
			)
		),
		$sabdah_t::field(
			4,
			'checkbox',
			__( 'How would you like to help?', 'sabdah-contact-form' ),
			array(
				'isRequired'    => 1,
				'choiceColumns' => 2,
				'choices'       => array(
					__( 'Events', 'sabdah-contact-form' ),
					__( 'Fundraising', 'sabdah-contact-form' ),
					__( 'Office work', 'sabdah-contact-form' ),
					__( 'Driving', 'sabdah-contact-form' ),
					__( 'Teaching or mentoring', 'sabdah-contact-form' ),
					__( 'Something else', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			5,
			'text',
			__( 'Tell us what else you can do', 'sabdah-contact-form' ),
			array(
				'conditionalLogic' => $sabdah_t::logic( array( array( '4', 'is', __( 'Something else', 'sabdah-contact-form' ) ) ) ),
			)
		),
		$sabdah_t::field(
			6,
			'checkbox',
			__( 'Which days are you free?', 'sabdah-contact-form' ),
			array(
				'choiceColumns' => 'inline',
				'choices'       => array(
					__( 'Monday', 'sabdah-contact-form' ),
					__( 'Tuesday', 'sabdah-contact-form' ),
					__( 'Wednesday', 'sabdah-contact-form' ),
					__( 'Thursday', 'sabdah-contact-form' ),
					__( 'Friday', 'sabdah-contact-form' ),
					__( 'Saturday', 'sabdah-contact-form' ),
					__( 'Sunday', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			7,
			'radio',
			__( 'Are you 18 or older?', 'sabdah-contact-form' ),
			array(
				'isRequired'    => 1,
				'choiceColumns' => 'inline',
				'choices'       => array(
					__( 'Yes', 'sabdah-contact-form' ),
					__( 'No', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			8,
			'text',
			__( 'Parent or guardian name', 'sabdah-contact-form' ),
			array(
				'isRequired'       => 1,
				'conditionalLogic' => $sabdah_t::logic( array( array( '7', 'is', __( 'No', 'sabdah-contact-form' ) ) ) ),
			)
		),
		$sabdah_t::field(
			9,
			'textarea',
			__( 'Why do you want to volunteer?', 'sabdah-contact-form' ),
			array( 'textareaHeight' => 100 )
		),
	),
	'settings'          => array(
		'button' => array( 'text' => __( 'Sign me up', 'sabdah-contact-form' ) ),
	),
	'confirmation'      => __( 'Thank you, {Name:1.3}! Our volunteer team will contact you soon.', 'sabdah-contact-form' ),
	'notification'      => array(
		'subject' => __( 'New volunteer: {Name:1.3} {Name:1.6}', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
	'user_notification' => array(
		'toField' => '2',
		'subject' => __( 'Thanks for signing up to volunteer', 'sabdah-contact-form' ),
		'message' => __( "Hello {Name:1.3},\n\nThank you for signing up. Our volunteer team will contact you soon.\n\n{site_title}", 'sabdah-contact-form' ),
	),
);
