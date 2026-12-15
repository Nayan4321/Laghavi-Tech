<?php
/**
 * Template: Support ticket.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'             => __( 'Support Ticket', 'sabdah-contact-form' ),
	'summary'           => __( 'Problem type, priority, steps and a screenshot upload.', 'sabdah-contact-form' ),
	'categories'        => array( 'support' ),
	'icon'              => 'dashicons-sos',
	'description'       => __( 'Tell us what went wrong. The more details you give, the faster we can help.', 'sabdah-contact-form' ),
	'fields'            => array(
		$sabdah_t::field( 1, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'placeholder'  => __( 'you@example.com', 'sabdah-contact-form' ),
				'columnSpan'   => 6,
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			3,
			'text',
			__( 'Order or account number', 'sabdah-contact-form' ),
			array( 'columnSpan' => 6 )
		),
		$sabdah_t::field(
			4,
			'select',
			__( 'Problem type', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'columnSpan'  => 6,
				'placeholder' => __( 'Choose one', 'sabdah-contact-form' ),
				'choices'     => array(
					__( 'I cannot log in', 'sabdah-contact-form' ),
					__( 'Billing or payment', 'sabdah-contact-form' ),
					__( 'Something does not work', 'sabdah-contact-form' ),
					__( 'Feature request', 'sabdah-contact-form' ),
					__( 'Other', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			5,
			'radio',
			__( 'Priority', 'sabdah-contact-form' ),
			array(
				'isRequired'    => 1,
				'columnSpan'    => 6,
				'choiceColumns' => 'inline',
				'choices'       => array(
					array( __( 'Low', 'sabdah-contact-form' ), 'low' ),
					array( __( 'Normal', 'sabdah-contact-form' ), 'normal', true ),
					array( __( 'High', 'sabdah-contact-form' ), 'high' ),
					array( __( 'Urgent', 'sabdah-contact-form' ), 'urgent' ),
				),
				'enableChoiceValue' => 1,
			)
		),
		$sabdah_t::field(
			6,
			'text',
			__( 'Subject', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'Short summary of the problem', 'sabdah-contact-form' ),
				'maxLength'   => 120,
			)
		),
		$sabdah_t::field(
			7,
			'textarea',
			__( 'What happened?', 'sabdah-contact-form' ),
			array(
				'maxLength'   => 2000,
				'isRequired'  => 1,
				'placeholder' => __( 'What did you do, what did you expect, and what happened instead?', 'sabdah-contact-form' ),
			)
		),
		$sabdah_t::field(
			8,
			'textarea',
			__( 'Why is it urgent?', 'sabdah-contact-form' ),
			array(
				'maxLength'   => 2000,
				'description'      => __( 'Help us understand the impact on your work.', 'sabdah-contact-form' ),
				'textareaHeight'   => 100,
				'conditionalLogic' => $sabdah_t::logic( array( array( '5', 'is', 'urgent' ) ) ),
			)
		),
		$sabdah_t::field(
			9,
			'fileupload',
			__( 'Screenshots or files', 'sabdah-contact-form' ),
			array(
				'description'       => __( 'Up to 3 files. Images, PDF or text, up to 5 MB each.', 'sabdah-contact-form' ),
				'allowedExtensions' => 'jpg,jpeg,png,gif,webp,pdf,txt,log',
				'maxFileSize'       => 5,
				'multipleFiles'     => 1,
				'maxFiles'          => 3,
			)
		),
	),
	'settings'          => array(
		'button' => array( 'text' => __( 'Send ticket', 'sabdah-contact-form' ) ),
	),
	'confirmation'      => __( 'Your ticket is in. Ticket number: #{entry_id}. We sent a copy to {Email:2}.', 'sabdah-contact-form' ),
	'notification'      => array(
		'subject'           => __( '[{Priority:5}] Ticket #{entry_id}: {Subject:6}', 'sabdah-contact-form' ),
		'replyTo'           => '{Email:2}',
		'enableAttachments' => 1,
	),
	'user_notification' => array(
		'toField' => '2',
		'subject' => __( 'We got your ticket #{entry_id}', 'sabdah-contact-form' ),
		'message' => __( "Hello {Name:1.3},\n\nThank you for contacting support. Your ticket number is #{entry_id}. We will reply to this email address.\n\nYour message:\n{all_fields}\n\n{site_title}", 'sabdah-contact-form' ),
	),
);
