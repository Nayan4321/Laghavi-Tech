<?php
/**
 * Template: Customer feedback.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'        => __( 'Customer Feedback', 'sabdah-contact-form' ),
	'summary'      => __( 'A 1 to 5 rating, what went well, and what to improve.', 'sabdah-contact-form' ),
	'categories'   => array( 'feedback' ),
	'icon'         => 'dashicons-star-filled',
	'description'  => __( 'How did we do? Your answers help us get better.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field(
			1,
			'radio',
			__( 'How happy are you with us overall?', 'sabdah-contact-form' ),
			array(
				'isRequired'        => 1,
				'choiceColumns'     => 'inline',
				'enableChoiceValue' => 1,
				'choices'           => array(
					array( __( '1 - Very unhappy', 'sabdah-contact-form' ), '1' ),
					array( __( '2 - Unhappy', 'sabdah-contact-form' ), '2' ),
					array( __( '3 - Okay', 'sabdah-contact-form' ), '3' ),
					array( __( '4 - Happy', 'sabdah-contact-form' ), '4' ),
					array( __( '5 - Very happy', 'sabdah-contact-form' ), '5' ),
				),
			)
		),
		$sabdah_t::field(
			2,
			'radio',
			__( 'Would you recommend us to a friend?', 'sabdah-contact-form' ),
			array(
				'choiceColumns' => 'inline',
				'choices'       => array(
					__( 'Yes', 'sabdah-contact-form' ),
					__( 'Maybe', 'sabdah-contact-form' ),
					__( 'No', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			3,
			'textarea',
			__( 'What did you like most?', 'sabdah-contact-form' ),
			array(
				'textareaHeight'   => 100,
				'conditionalLogic' => $sabdah_t::logic( array( array( '1', '>', '3' ) ) ),
			)
		),
		$sabdah_t::field(
			4,
			'textarea',
			__( 'What can we do better?', 'sabdah-contact-form' ),
			array(
				'isRequired'       => 1,
				'textareaHeight'   => 100,
				'conditionalLogic' => $sabdah_t::logic( array( array( '1', '<', '4' ) ) ),
			)
		),
		$sabdah_t::field(
			5,
			'checkbox',
			__( 'May we contact you about your feedback?', 'sabdah-contact-form' ),
			array(
				'choices' => array( __( 'Yes, you may contact me', 'sabdah-contact-form' ) ),
			)
		),
		$sabdah_t::field(
			6,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'       => 1,
				'conditionalLogic' => $sabdah_t::logic( array( array( '5', 'is', __( 'Yes, you may contact me', 'sabdah-contact-form' ) ) ) ),
			)
		),
	),
	'settings'     => array(
		'button' => array( 'text' => __( 'Send feedback', 'sabdah-contact-form' ) ),
	),
	'confirmation' => __( 'Thank you for your feedback! We read every answer.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'New feedback: {How happy are you with us overall?:1} of 5', 'sabdah-contact-form' ),
	),
);
