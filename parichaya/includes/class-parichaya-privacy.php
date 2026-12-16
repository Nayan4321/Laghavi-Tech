<?php
/**
 * WordPress privacy tools: personal data export and erase, and suggested privacy policy text.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Privacy.
 */
class Parichaya_Privacy {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $list Exporters.
	 * @return array
	 */
	public static function exporters( $list ) {
		$list['parichaya'] = array(
			'exporter_friendly_name' => __( 'Parichaya visitor details', 'parichaya' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $list;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $list Erasers.
	 * @return array
	 */
	public static function erasers( $list ) {
		$list['parichaya'] = array(
			'eraser_friendly_name' => __( 'Parichaya visitor details', 'parichaya' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $list;
	}

	/**
	 * Export.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function export( $email ) {
		$row  = Parichaya_Store::by_email( $email );
		$data = array();
		if ( $row ) {
			$sources = Parichaya_Store::sources();
			$data[]  = array(
				'group_id'    => 'parichaya',
				'group_label' => __( 'Details shared through the visitor popup', 'parichaya' ),
				'item_id'     => 'parichaya-' . (int) $row->id,
				'data'        => array(
					array(
						'name'  => __( 'Name', 'parichaya' ),
						'value' => $row->name,
					),
					array(
						'name'  => __( 'First name', 'parichaya' ),
						'value' => $row->first_name,
					),
					array(
						'name'  => __( 'Last name', 'parichaya' ),
						'value' => $row->last_name,
					),
					array(
						'name'  => __( 'Email', 'parichaya' ),
						'value' => $row->email,
					),
					array(
						'name'  => __( 'Phone', 'parichaya' ),
						'value' => $row->phone,
					),
					array(
						'name'  => __( 'Company website', 'parichaya' ),
						'value' => $row->company,
					),
					array(
						'name'  => __( 'IP address', 'parichaya' ),
						'value' => $row->ip,
					),
					array(
						'name'  => __( 'Approximate location', 'parichaya' ),
						'value' => Parichaya_Geo::label( $row ),
					),
					array(
						'name'  => __( 'Shared from', 'parichaya' ),
						'value' => isset( $sources[ $row->source ] ) ? $sources[ $row->source ] : $row->source,
					),
					array(
						'name'  => __( 'Allowed on (UTC)', 'parichaya' ),
						'value' => $row->first_seen,
					),
					array(
						'name'  => __( 'Last visit (UTC)', 'parichaya' ),
						'value' => $row->last_seen,
					),
					array(
						'name'  => __( 'Visits', 'parichaya' ),
						'value' => (string) (int) $row->visits,
					),
					array(
						'name'  => __( 'Page where you agreed', 'parichaya' ),
						'value' => $row->consent_page,
					),
					array(
						'name'  => __( 'Last page you viewed', 'parichaya' ),
						'value' => isset( $row->last_page ) ? $row->last_page : '',
					),
					array(
						'name'  => __( 'Pages viewed', 'parichaya' ),
						'value' => isset( $row->pages ) ? (string) (int) $row->pages : '0',
					),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erase.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function erase( $email ) {
		$row     = Parichaya_Store::by_email( $email );
		$removed = $row ? Parichaya_Store::delete( (int) $row->id, true ) : false;
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested text for Settings › Privacy.
	 */
	public static function policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Suggested text for the Parichaya visitor popup. Adjust it to what you switched on.', 'parichaya' ) . '</p>';
		$text .= '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'parichaya' ) . ' </strong>' . esc_html__( 'When you visit our website we ask, in a popup, whether you will share your name and email address with us. Nothing is collected unless you click Allow. If you allow it, we use the name and email you already gave this website (your account, a previous order, or the details saved when you left a comment), or the address in the newsletter link you clicked. If we do not have them, we ask Google to share the name and email of the Google account you are signed in to; Google shows its own window where you choose the account. If Google finds no account, you can choose to share through your Microsoft, Apple or Yahoo account instead, in that company\'s own window. If nothing is shared, we keep your choice and match it with your details if you give them to us later (for example when you order, register or comment), or through Google on a later visit. No account is created on our website. We store your first and last name, email address, phone number if you already gave it to us (for example with an order) or it was in the link, the company website from a work email address, your IP address and your approximate location (city, region and country, worked out from the IP address on our own server without sending it to anyone), where the details came from, the date you agreed, the page you were on, how often you return, and the last page of our website you viewed and how many pages you viewed. We never ask for or store passwords or card details. We use these details to know who visits us and to stay in touch. If you click Deny, we keep a record of that answer with the date and your IP address, but no name or email. You can see and remove your details at any time on our privacy page, or ask us to export or erase them.', 'parichaya' ) . '</p>';
		wp_add_privacy_policy_content( 'Parichaya Visitor Consent', wp_kses_post( $text ) );
	}
}
