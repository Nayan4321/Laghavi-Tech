<?php
/**
 * Template: Multi-step contact form (three pages with a progress bar).
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

$sabdah_page_field = static function ( $id, $next ) use ( $sabdah_t ) {
	return $sabdah_t::field(
		$id,
		'page',
		'',
		array(
			'nextButton'     => array(
				'type'     => 'text',
				'text'     => $next,
				'imageUrl' => '',
			),
			'previousButton' => array(
				'type'     => 'text',
				'text'     => __( 'Back', 'sabdah-contact-form' ),
				'imageUrl' => '',
			),
		)
	);
};

return array(
	'title'        => __( 'Multi-step Contact Form', 'sabdah-contact-form' ),
	'summary'      => __( 'Three short steps with a progress bar. Feels shorter, gets more replies.', 'sabdah-contact-form' ),
	'categories'   => array( 'contact', 'marketing' ),
	'icon'         => 'dashicons-editor-ol',
	'description'  => __( 'Three quick steps. It takes less than a minute.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field(
			1,
			'radio',
			__( 'What can we help you with?', 'sabdah-contact-form' ),
			array(
				'isRequired' => 1,
				'choices'    => array(
					__( 'I want a price', 'sabdah-contact-form' ),
					__( 'I have a question', 'sabdah-contact-form' ),
					__( 'I need help with an order', 'sabdah-contact-form' ),
					__( 'Something else', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_page_field( 2, __( 'Next', 'sabdah-contact-form' ) ),
		$sabdah_t::field(
			3,
			'textarea',
			__( 'Tell us more', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'A few sentences are enough', 'sabdah-contact-form' ),
			)
		),
		$sabdah_t::field(
			4,
			'text',
			__( 'Order number', 'sabdah-contact-form' ),
			array(
				'conditionalLogic' => $sabdah_t::logic( array( array( '1', 'is', __( 'I need help with an order', 'sabdah-contact-form' ) ) ) ),
			)
		),
		$sabdah_page_field( 5, __( 'Last step', 'sabdah-contact-form' ) ),
		$sabdah_t::field( 6, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			7,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'columnSpan'   => 6,
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			8,
			'phone',
			__( 'Phone (optional)', 'sabdah-contact-form' ),
			array(
				'columnSpan'  => 6,
				'phoneFormat' => 'international',
			)
		),
	),
	'settings'     => array(
		'pagination' => array(
			'type'           => 'percentage',
			'pages'          => array(
				__( 'Your question', 'sabdah-contact-form' ),
				__( 'Details', 'sabdah-contact-form' ),
				__( 'Your contact details', 'sabdah-contact-form' ),
			),
			'completionText' => __( 'Done!', 'sabdah-contact-form' ),
		),
		'button'     => array( 'text' => __( 'Send', 'sabdah-contact-form' ) ),
	),
	'confirmation' => __( 'Thank you, {Name:6.3}! We will reply to {Email:7} soon.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'New enquiry: {What can we help you with?:1}', 'sabdah-contact-form' ),
		'replyTo' => '{Email:7}',
	),
);
