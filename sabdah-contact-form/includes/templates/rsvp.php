<?php
/**
 * Template: RSVP.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

$sabdah_yes = __( 'Yes, I will be there', 'sabdah-contact-form' );

return array(
	'title'             => __( 'RSVP', 'sabdah-contact-form' ),
	'summary'           => __( 'Will you come? Guests and meal choice only show for a yes.', 'sabdah-contact-form' ),
	'categories'        => array( 'events' ),
	'icon'              => 'dashicons-calendar-alt',
	'description'       => __( 'Please let us know if you can come.', 'sabdah-contact-form' ),
	'fields'            => array(
		$sabdah_t::field( 1, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			3,
			'radio',
			__( 'Will you come?', 'sabdah-contact-form' ),
			array(
				'isRequired' => 1,
				'choices'    => array(
					$sabdah_yes,
					__( 'Sorry, I cannot come', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			4,
			'select',
			__( 'Number of guests (including you)', 'sabdah-contact-form' ),
			array(
				'isRequired'       => 1,
				'columnSpan'       => 6,
				'choices'          => array( '1', '2', '3', '4', '5' ),
				'conditionalLogic' => $sabdah_t::logic( array( array( '3', 'is', $sabdah_yes ) ) ),
			)
		),
		$sabdah_t::field(
			5,
			'select',
			__( 'Meal choice', 'sabdah-contact-form' ),
			array(
				'columnSpan'       => 6,
				'choices'          => array(
					__( 'Chicken', 'sabdah-contact-form' ),
					__( 'Fish', 'sabdah-contact-form' ),
					__( 'Vegetarian', 'sabdah-contact-form' ),
				),
				'conditionalLogic' => $sabdah_t::logic( array( array( '3', 'is', $sabdah_yes ) ) ),
			)
		),
		$sabdah_t::field(
			6,
			'textarea',
			__( 'A note for the hosts', 'sabdah-contact-form' ),
			array(
				'placeholder'    => __( 'Allergies, songs you would like, or just a kind word', 'sabdah-contact-form' ),
				'textareaHeight' => 100,
			)
		),
	),
	'settings'          => array(
		'button' => array( 'text' => __( 'Send RSVP', 'sabdah-contact-form' ) ),
	),
	'confirmation'      => __( 'Thank you, {Name:1.3}! Your answer has been saved.', 'sabdah-contact-form' ),
	'notification'      => array(
		'subject' => __( 'RSVP from {Name:1.3} {Name:1.6}: {Will you come?:3}', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
	'user_notification' => array(
		'toField' => '2',
		'subject' => __( 'Thanks for your RSVP', 'sabdah-contact-form' ),
		'message' => __( "Hello {Name:1.3},\n\nWe got your answer: {Will you come?:3}.\n\n{site_title}", 'sabdah-contact-form' ),
	),
);
