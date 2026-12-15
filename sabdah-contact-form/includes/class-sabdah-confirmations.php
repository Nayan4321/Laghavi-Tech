<?php
/**
 * Confirmations: pick the right confirmation for an entry and build its output.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Confirmations.
 */
class Sabdah_Confirmations {

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Confirmation types.
	 *
	 * @return array
	 */
	public static function types() {
		return array(
			'message'  => __( 'Text', 'sabdah-contact-form' ),
			'page'     => __( 'Page', 'sabdah-contact-form' ),
			'redirect' => __( 'Redirect', 'sabdah-contact-form' ),
		);
	}

	/**
	 * A ready spam confirmation.
	 *
	 * @return array
	 */
	public static function spam_confirmation() {
		$c              = Sabdah_Forms::default_confirmation();
		$c['name']      = __( 'Spam Confirmation', 'sabdah-contact-form' );
		$c['isDefault'] = 0;
		$c['event']     = 'spam';
		$c['message']   = __( 'Thank you. We received your message.', 'sabdah-contact-form' );
		return $c;
	}

	/**
	 * Find the confirmation to use.
	 *
	 * @param array $form    Form.
	 * @param array $entry   Entry.
	 * @param bool  $is_spam Is the entry spam.
	 * @return array|null Confirmation.
	 */
	public static function pick( $form, $entry, $is_spam = false ) {
		$list    = isset( $form['confirmations'] ) ? (array) $form['confirmations'] : array();
		$default = null;
		$spam    = null;
		foreach ( $list as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			if ( ! empty( $c['isDefault'] ) && null === $default ) {
				$default = $c;
			}
			if ( isset( $c['event'] ) && 'spam' === $c['event'] && null === $spam ) {
				$spam = $c;
			}
		}
		if ( $is_spam && $spam && ! empty( $form['settings']['spamConfirmation'] ) ) {
			return $spam;
		}
		if ( ! $is_spam ) {
			foreach ( $list as $c ) {
				if ( ! is_array( $c ) || ! empty( $c['isDefault'] ) || ( isset( $c['event'] ) && '' !== $c['event'] ) ) {
					continue;
				}
				if ( isset( $c['isActive'] ) && ! $c['isActive'] ) {
					continue;
				}
				if ( Sabdah_Notifications::logic_met( isset( $c['conditionalLogic'] ) ? $c['conditionalLogic'] : null, $form, $entry ) ) {
					return $c;
				}
			}
		}
		if ( ! $default ) {
			$default = Sabdah_Forms::default_confirmation();
		}
		return $default;
	}

	/**
	 * The confirmation output for an entry.
	 *
	 * @param array $form    Form.
	 * @param array $entry   Entry.
	 * @param bool  $is_spam Is the entry spam.
	 * @return array type message|redirect, message (HTML), url.
	 */
	public static function get( $form, $entry, $is_spam = false ) {
		$c      = self::pick( $form, $entry, $is_spam );
		$type   = isset( $c['type'] ) ? $c['type'] : 'message';
		$result = array(
			'type'    => 'message',
			'message' => '',
			'url'     => '',
			'id'      => isset( $c['id'] ) ? $c['id'] : '',
		);
		if ( 'page' === $type || 'redirect' === $type ) {
			$url = '';
			if ( 'page' === $type ) {
				$url = ! empty( $c['pageId'] ) ? (string) get_permalink( (int) $c['pageId'] ) : '';
			} else {
				$url = trim( Sabdah_Merge_Tags::replace( isset( $c['url'] ) ? (string) $c['url'] : '', $form, $entry, array( 'format' => 'text', 'url_encode' => true ) ) );
				// Only the tags were encoded; the URL itself must stay readable.
				$url = esc_url_raw( $url );
			}
			if ( '' !== $url ) {
				$qs = trim( isset( $c['queryString'] ) ? (string) $c['queryString'] : '' );
				if ( '' !== $qs ) {
					$qs = Sabdah_Merge_Tags::replace( $qs, $form, $entry, array( 'format' => 'text', 'url_encode' => true ) );
					$qs = ltrim( str_replace( array( "\r", "\n" ), '', $qs ), '?&' );
					$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . $qs;
				}
				$result['type'] = 'redirect';
				$result['url']  = $url;
			}
		}
		if ( 'message' === $result['type'] ) {
			$message = Sabdah_Merge_Tags::replace(
				isset( $c['message'] ) ? (string) $c['message'] : '',
				$form,
				$entry,
				array(
					'format' => 'html',
					'nl2br'  => ! empty( $c['disableAutoformat'] ),
				)
			);
			if ( empty( $c['disableAutoformat'] ) ) {
				$message = wpautop( $message );
			}
			$result['message'] = wp_kses_post( do_shortcode( $message ) );
		}
		/**
		 * Filter the confirmation result.
		 *
		 * @param array $result       type, message, url, id.
		 * @param array $confirmation Confirmation.
		 * @param array $form         Form.
		 * @param array $entry        Entry.
		 * @param bool  $is_spam      Spam.
		 */
		return (array) apply_filters( 'sabdah_confirmation', $result, $c, $form, $entry, $is_spam );
	}
}
