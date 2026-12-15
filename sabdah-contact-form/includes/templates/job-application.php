<?php
/**
 * Template: Job application (three pages, CV upload).
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'             => __( 'Job Application', 'sabdah-contact-form' ),
	'summary'           => __( 'Three steps: about you, the job, and your CV upload.', 'sabdah-contact-form' ),
	'categories'        => array( 'business', 'registration' ),
	'icon'              => 'dashicons-id-alt',
	'description'       => __( 'Apply in three short steps. It takes about 5 minutes.', 'sabdah-contact-form' ),
	'fields'            => array(
		$sabdah_t::field( 1, 'name', __( 'Full name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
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
		$sabdah_t::field( 4, 'address', __( 'Address', 'sabdah-contact-form' ), array( 'addressType' => 'international' ) ),
		$sabdah_t::field(
			5,
			'page',
			'',
			array(
				'nextButton'     => array(
					'type'     => 'text',
					'text'     => __( 'Next: the job', 'sabdah-contact-form' ),
					'imageUrl' => '',
				),
				'previousButton' => array(
					'type'     => 'text',
					'text'     => __( 'Back', 'sabdah-contact-form' ),
					'imageUrl' => '',
				),
			)
		),
		$sabdah_t::field(
			6,
			'select',
			__( 'Which job are you applying for?', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'Choose a job', 'sabdah-contact-form' ),
				'choices'     => array(
					__( 'Sales assistant', 'sabdah-contact-form' ),
					__( 'Office manager', 'sabdah-contact-form' ),
					__( 'Designer', 'sabdah-contact-form' ),
					__( 'Developer', 'sabdah-contact-form' ),
					__( 'Other', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			7,
			'website',
			__( 'Portfolio link', 'sabdah-contact-form' ),
			array(
				'isRequired'       => 1,
				'placeholder'      => 'https://',
				'conditionalLogic' => $sabdah_t::logic(
					array(
						array( '6', 'is', __( 'Designer', 'sabdah-contact-form' ) ),
						array( '6', 'is', __( 'Developer', 'sabdah-contact-form' ) ),
					),
					'show',
					'any'
				),
			)
		),
		$sabdah_t::field(
			8,
			'radio',
			__( 'Years of experience', 'sabdah-contact-form' ),
			array(
				'isRequired'    => 1,
				'choiceColumns' => 'inline',
				'choices'       => array(
					__( 'Less than 1', 'sabdah-contact-form' ),
					__( '1 to 3', 'sabdah-contact-form' ),
					__( '3 to 5', 'sabdah-contact-form' ),
					__( 'More than 5', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			9,
			'date',
			__( 'When can you start?', 'sabdah-contact-form' ),
			array(
				'dateType'   => 'picker',
				'dateFormat' => 'dmy',
				'columnSpan' => 6,
			)
		),
		$sabdah_t::field(
			10,
			'text',
			__( 'Expected salary', 'sabdah-contact-form' ),
			array( 'columnSpan' => 6 )
		),
		$sabdah_t::field(
			11,
			'page',
			'',
			array(
				'nextButton'     => array(
					'type'     => 'text',
					'text'     => __( 'Next: your CV', 'sabdah-contact-form' ),
					'imageUrl' => '',
				),
				'previousButton' => array(
					'type'     => 'text',
					'text'     => __( 'Back', 'sabdah-contact-form' ),
					'imageUrl' => '',
				),
			)
		),
		$sabdah_t::field(
			12,
			'fileupload',
			__( 'CV / resume', 'sabdah-contact-form' ),
			array(
				'isRequired'        => 1,
				'description'       => __( 'PDF or Word, up to 5 MB.', 'sabdah-contact-form' ),
				'allowedExtensions' => 'pdf,doc,docx',
				'maxFileSize'       => 5,
			)
		),
		$sabdah_t::field(
			13,
			'textarea',
			__( 'Cover letter', 'sabdah-contact-form' ),
			array(
				'maxLength'   => 2000,
				'placeholder' => __( 'Why do you want this job?', 'sabdah-contact-form' ),
			)
		),
		$sabdah_t::field(
			14,
			'consent',
			__( 'Privacy', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'consentText' => __( 'I agree that you keep my application for 6 months.', 'sabdah-contact-form' ),
			)
		),
	),
	'settings'          => array(
		'pagination' => array(
			'type'  => 'steps',
			'pages' => array(
				__( 'About you', 'sabdah-contact-form' ),
				__( 'The job', 'sabdah-contact-form' ),
				__( 'Your CV', 'sabdah-contact-form' ),
			),
		),
		'button'     => array( 'text' => __( 'Send application', 'sabdah-contact-form' ) ),
	),
	'confirmation'      => __( 'Thank you for applying, {Full name:1.3}! We read every application and will contact you within two weeks.', 'sabdah-contact-form' ),
	'notification'      => array(
		'subject'           => __( 'New application: {Which job are you applying for?:6} from {Full name:1.3} {Full name:1.6}', 'sabdah-contact-form' ),
		'replyTo'           => '{Email:2}',
		'enableAttachments' => 1,
	),
	'user_notification' => array(
		'toField' => '2',
		'subject' => __( 'We got your application', 'sabdah-contact-form' ),
		'message' => __( "Hello {Full name:1.3},\n\nThank you for applying for the {Which job are you applying for?:6} job. We will contact you within two weeks.\n\n{site_title}", 'sabdah-contact-form' ),
	),
);
