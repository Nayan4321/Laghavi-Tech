<?php
/**
 * Add-Ons screen: Aarye Marketing Addon (free) and Aarye Pro, plus a note about Sabdah Pro.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add-Ons.
 */
class Sabdah_Addons {

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Screen.
	 */
	public static function render() {
		Sabdah_Admin::header( null, '', __( 'Add-Ons', 'sabdah-contact-form' ) );
		echo '<div class="sabdah-addons">';
		echo '<div class="sabdah-addons__intro">';
		echo '<h2>' . esc_html__( 'Do more with your form entries', 'sabdah-contact-form' ) . '</h2>';
		echo '<p>' . esc_html__( 'Sabdah builds your forms and keeps your entries. To learn where each lead came from, stop more spam and send entries to your other tools, add Aarye, from the same makers. You do not need to change your forms.', 'sabdah-contact-form' ) . '</p>';
		echo '</div>';
		if ( class_exists( 'Sabdah_Aarye' ) ) {
			Sabdah_Aarye::box( 'addons' );
		}
		echo '<div class="sabdah-addons__soon">';
		echo '<span class="sabdah-addons__soon-icon dashicons dashicons-star-filled" aria-hidden="true"></span>';
		echo '<div><h2>' . esc_html__( 'Sabdah Pro is coming soon', 'sabdah-contact-form' ) . '</h2>';
		echo '<p>' . esc_html__( 'Payments, pricing fields, user registration and more form types are planned for Sabdah Pro. Everything in the free plugin stays free.', 'sabdah-contact-form' ) . '</p></div>';
		echo '</div>';
		echo '</div>';
		Sabdah_Admin::footer();
	}
}
