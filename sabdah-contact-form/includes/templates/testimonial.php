<?php
/**
 * Template: Testimonial submission.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

return array(
	'title'        => __( 'Testimonial Submission', 'sabdah-contact-form' ),
	'summary'      => __( 'Collect reviews with a photo and permission to publish.', 'sabdah-contact-form' ),
	'categories'   => array( 'feedback', 'marketing' ),
	'icon'         => 'dashicons-format-quote',
	'description'  => __( 'Share your experience with us. We may show it on our website.', 'sabdah-contact-form' ),
	'fields'       => array(
		$sabdah_t::field( 1, 'name', __( 'Name', 'sabdah-contact-form' ), array( 'isRequired' => 1 ) ),
		$sabdah_t::field(
			2,
			'email',
			__( 'Email', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'description'  => __( 'We will not publish your email.', 'sabdah-contact-form' ),
				'columnSpan'   => 6,
				'autocomplete' => 'email',
			)
		),
		$sabdah_t::field(
			3,
			'text',
			__( 'Company and job title', 'sabdah-contact-form' ),
			array(
				'placeholder' => __( 'For example: Owner, Blue Cafe', 'sabdah-contact-form' ),
				'columnSpan'  => 6,
			)
		),
		$sabdah_t::field(
			4,
			'radio',
			__( 'Your rating', 'sabdah-contact-form' ),
			array(
				'isRequired'        => 1,
				'choiceColumns'     => 'inline',
				'enableChoiceValue' => 1,
				'choices'           => array(
					array( __( '5 stars', 'sabdah-contact-form' ), '5', true ),
					array( __( '4 stars', 'sabdah-contact-form' ), '4' ),
					array( __( '3 stars', 'sabdah-contact-form' ), '3' ),
					array( __( '2 stars', 'sabdah-contact-form' ), '2' ),
					array( __( '1 star', 'sabdah-contact-form' ), '1' ),
				),
			)
		),
		$sabdah_t::field(
			5,
			'textarea',
			__( 'Your testimonial', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'placeholder' => __( 'What was it like to work with us?', 'sabdah-contact-form' ),
				'maxLength'   => 600,
			)
		),
		$sabdah_t::field(
			6,
			'fileupload',
			__( 'Your photo or logo (optional)', 'sabdah-contact-form' ),
			array(
				'description'       => __( 'A square image works best. JPG, PNG or WebP, up to 2 MB.', 'sabdah-contact-form' ),
				'allowedExtensions' => 'jpg,jpeg,png,webp',
				'maxFileSize'       => 2,
			)
		),
		$sabdah_t::field(
			7,
			'consent',
			__( 'Permission to publish', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'consentText' => __( 'You may publish my testimonial, name and photo on your website and social media.', 'sabdah-contact-form' ),
			)
		),
	),
	'settings'     => array(
		'button' => array( 'text' => __( 'Send testimonial', 'sabdah-contact-form' ) ),
	),
	'confirmation' => __( 'Thank you so much, {Name:1.3}! Your kind words mean a lot to us.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'New testimonial from {Name:1.3} {Name:1.6} ({Your rating:4} stars)', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
);
