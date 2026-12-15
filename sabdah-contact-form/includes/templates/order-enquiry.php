<?php
/**
 * Template: Order enquiry.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

$sabdah_t = 'Sabdah_New_Form';

$sabdah_delivery = __( 'Delivery to my address', 'sabdah-contact-form' );

return array(
	'title'        => __( 'Order Enquiry', 'sabdah-contact-form' ),
	'summary'      => __( 'Product, quantity, delivery or pick-up, and the address when needed.', 'sabdah-contact-form' ),
	'categories'   => array( 'business' ),
	'icon'         => 'dashicons-cart',
	'description'  => __( 'Ask about price and stock before you order. We reply with a quote.', 'sabdah-contact-form' ),
	'fields'       => array(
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
				'columnSpan'  => 6,
				'phoneFormat' => 'international',
			)
		),
		$sabdah_t::field(
			4,
			'select',
			__( 'Product', 'sabdah-contact-form' ),
			array(
				'isRequired'  => 1,
				'columnSpan'  => 8,
				'placeholder' => __( 'Choose a product', 'sabdah-contact-form' ),
				'choices'     => array(
					__( 'Product A', 'sabdah-contact-form' ),
					__( 'Product B', 'sabdah-contact-form' ),
					__( 'Product C', 'sabdah-contact-form' ),
					__( 'Something else', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			5,
			'number',
			__( 'Quantity', 'sabdah-contact-form' ),
			array(
				'isRequired'   => 1,
				'columnSpan'   => 4,
				'defaultValue' => '1',
				'rangeMin'     => '1',
				'rangeMax'     => '1000',
			)
		),
		$sabdah_t::field(
			6,
			'text',
			__( 'Which product?', 'sabdah-contact-form' ),
			array(
				'isRequired'       => 1,
				'conditionalLogic' => $sabdah_t::logic( array( array( '4', 'is', __( 'Something else', 'sabdah-contact-form' ) ) ) ),
			)
		),
		$sabdah_t::field(
			7,
			'radio',
			__( 'Delivery', 'sabdah-contact-form' ),
			array(
				'isRequired' => 1,
				'choices'    => array(
					array( $sabdah_delivery, '', true ),
					__( 'I will pick it up', 'sabdah-contact-form' ),
				),
			)
		),
		$sabdah_t::field(
			8,
			'address',
			__( 'Delivery address', 'sabdah-contact-form' ),
			array(
				'isRequired'       => 1,
				'addressType'      => 'international',
				'conditionalLogic' => $sabdah_t::logic( array( array( '7', 'is', $sabdah_delivery ) ) ),
			)
		),
		$sabdah_t::field(
			9,
			'date',
			__( 'Needed by', 'sabdah-contact-form' ),
			array(
				'dateType'   => 'picker',
				'dateFormat' => 'dmy',
				'size'       => 'medium',
			)
		),
		$sabdah_t::field(
			10,
			'textarea',
			__( 'Notes', 'sabdah-contact-form' ),
			array(
				'placeholder'    => __( 'Colour, size or other wishes', 'sabdah-contact-form' ),
				'textareaHeight' => 100,
			)
		),
	),
	'settings'     => array(
		'button' => array( 'text' => __( 'Send enquiry', 'sabdah-contact-form' ) ),
	),
	'confirmation' => __( 'Thanks, {Name:1.3}! We will check stock for {Quantity:5} x {Product:4} and send you a price soon.', 'sabdah-contact-form' ),
	'notification' => array(
		'subject' => __( 'Order enquiry: {Quantity:5} x {Product:4} from {Name:1.3} {Name:1.6}', 'sabdah-contact-form' ),
		'replyTo' => '{Email:2}',
	),
);
