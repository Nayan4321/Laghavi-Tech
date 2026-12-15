<?php
/**
 * Template: Quote request.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'        => __( 'Quote Request', 'sabdah-contact-form' ),
	'summary'      => __( 'Service, budget, timeline and project details for a price quote.', 'sabdah-contact-form' ),
	'categories'   => array( 'business' ),
	'icon'         => 'dashicons-money-alt',
	'description'  => __( 'Tell us about your project and we will send you a free quote.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field( 1, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			2,
			'text',
			__( 'Company', 'sabdah-contact-form' ),
			array(
				'columnSpan'   => 6,
				'autocomplete' => 'organization',
			)
		),
		$sabdah_t::field(
			3,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'columnSpan'   => 6,
				'placeholder'  => __( 'you@example.com', 'sabdah-contact-form' ),
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			4,
			'phone',
			__( 'Phone', 'sabdah-contact-form' ),
			array(
				'phoneFormat' => 'international',
				'columnSpan'  => 6,
			)
		),
		$sabdah_t::field(
			5,
			'website',
			__( 'Website', 'sabdah-contact-form' ),
			array(
				'placeholder' => 'https://',
				'columnSpan'  => 6,
			)
		),
		$sabdah_t::field(
			6,
			'checkbox',
			__( 'Which services do you need?', 'sabdah-contact-form' ),
			array(
				'isRequired'    => 1,
				'choiceColumns' => 2,
				'choices'       => array(
					__( 'Website design', 'sabdah-contact-form' ),
					__( 'Online shop', 'sabdah-contact-form' ),
					__( 'Branding and logo', 'sabdah-contact-form' ),
					__( 'Search engine optimisation', 'sabdah-contact-form' ),
					__( 'Online ads', 'sabdah-contact-form' ),
					__( 'Something else', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			7,
			'select',
			__( 'Budget', 'sabdah-contact-form' ),
			array(
				'columnSpan'  => 6,
				'placeholder' => __( 'Choose a range', 'sabdah-contact-form' ),
				'choices'     => array(
					__( 'Under $1,000', 'sabdah-contact-form' ),
					__( '$1,000 to $5,000', 'sabdah-contact-form' ),
					__( '$5,000 to $20,000', 'sabdah-contact-form' ),
					__( 'More than $20,000', 'sabdah-contact-form' ),
					__( 'Not sure yet', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			8,
			'select',
			__( 'When do you want to start?', 'sabdah-contact-form' ),
			array(
				'columnSpan' => 6,
				'choices'    => array(
					__( 'As soon as possible', 'sabdah-contact-form' ),
					__( 'Within a month', 'sabdah-contact-form' ),
					__( 'In 1 to 3 months', 'sabdah-contact-form' ),
					__( 'Just looking', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			9,
			'textarea',
			__( 'Project details', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'What do you need? Any deadlines or examples you like?', 'sabdah-contact-form' ),
			)
		),
		$sabdah_t::field(
			10,
			'fileupload',
			__( 'Files (optional)', 'sabdah-contact-form' ),
			array(
				'description'       => __( 'A brief, sketch or document. PDF, Word or images, up to 5 MB.', 'sabdah-contact-form' ),
				'allowedExtensions' => 'pdf,doc,docx,jpg,jpeg,png',
				'maxFileSize'       => 5,
			)
		),
	),
	'settings'     => array(
		'button' => array( 'text' => __( 'Request a quote', 'sabdah-contact-form' ) ),
	),
	'confirmation' => __( 'Thank you, {Name:1.3}! We have your request and will send a quote within two working days.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'New quote request from {Name:1.3} {Name:1.6} ({Budget:7})', 'sabdah-contact-form' ),
		'replyTo' => '{Email:3}',
	),
);
