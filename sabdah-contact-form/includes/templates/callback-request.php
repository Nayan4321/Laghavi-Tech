<?php
/**
 * Template: Callback request.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'        => __( 'Callback Request', 'sabdah-contact-form' ),
	'summary'      => __( 'A short form so people can ask you to call them back.', 'sabdah-contact-form' ),
	'categories'   => array( 'contact', 'business' ),
	'icon'         => 'dashicons-phone',
	'description'  => __( 'Leave your number and we will call you back.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field(
			1,
			'text',
			__( 'Your name', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'autocomplete' => 'name',
			)
		),
		$sabdah_t::field(
			2,
			'phone',
			__( 'Phone number', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'phoneFormat'  => 'international',
				'autocomplete' => 'tel',
			)
		),
		$sabdah_t::field(
			3,
			'radio',
			__( 'Best time to call', 'sabdah-contact-form' ),
			array(
				'isRequired'    => 1,
				'choiceColumns' => 'inline',
				'choices'       => array(
					__( 'Morning', 'sabdah-contact-form' ),
					__( 'Afternoon', 'sabdah-contact-form' ),
					__( 'Evening', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			4,
			'text',
			__( 'What is it about?', 'sabdah-contact-form' ),
			array( 'placeholder' => __( 'A few words, so we can prepare', 'sabdah-contact-form' ) )
		),
	),
	'settings'     => array(
		'button' => array( 'text' => __( 'Call me back', 'sabdah-contact-form' ) ),
	),
	'confirmation' => __( 'Thanks, {Your name:1}! We will call you on {Phone number:2} in the {Best time to call:3}.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'Callback request: {Your name:1}, {Phone number:2}', 'sabdah-contact-form' ),
	),
);
