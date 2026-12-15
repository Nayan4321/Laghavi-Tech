<?php
/**
 * Silence is golden.
 *
 * When Sabdah includes this file it returns the list of form templates, in the order they show in the
 * New Form window. Each slug has a file {slug}.php in this folder that returns a template array.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

return array(
	'simple-contact',
	'contact-topic',
	'quote-request',
	'callback-request',
	'support-ticket',
	'job-application',
	'event-registration',
	'rsvp',
	'appointment-request',
	'customer-feedback',
	'newsletter-signup',
	'volunteer-signup',
	'testimonial',
	'order-enquiry',
	'multi-step-contact',
);
