<?php
/**
 * Akismet spam check for entries. Uses only the Akismet plugin's own functions; Sabdah never
 * talks to the Akismet service by itself.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Akismet.
 */
class Sabdah_Akismet {

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Is the Akismet plugin active and set up with a key.
	 *
	 * @return bool
	 */
	public static function plugin_ready() {
		return class_exists( 'Akismet' ) && method_exists( 'Akismet', 'get_api_key' ) && method_exists( 'Akismet', 'http_post' ) && (bool) Akismet::get_api_key();
	}

	/**
	 * Is the Akismet plugin active (with or without key).
	 *
	 * @return bool
	 */
	public static function plugin_active() {
		return class_exists( 'Akismet' );
	}

	/**
	 * Is the check on for this form.
	 *
	 * @param array $form Form.
	 * @return bool
	 */
	public static function enabled( $form ) {
		if ( ! self::plugin_ready() || ! class_exists( 'Sabdah_Settings' ) || ! Sabdah_Settings::get( 'akismet' ) ) {
			return false;
		}
		return ! isset( $form['settings']['akismet'] ) || ! empty( $form['settings']['akismet'] );
	}

	/**
	 * Ask Akismet if an entry is spam.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry (values and ip, user_agent, source_url).
	 * @return bool
	 */
	public static function is_spam( $form, $entry ) {
		if ( ! self::enabled( $form ) ) {
			return false;
		}
		$data = self::data( $form, $entry );
		/**
		 * Filter the data sent to Akismet through the Akismet plugin.
		 *
		 * @param array $data  Data.
		 * @param array $form  Form.
		 * @param array $entry Entry.
		 */
		$data  = (array) apply_filters( 'sabdah_akismet_data', $data, $form, $entry );
		$query = method_exists( 'Akismet', 'build_query' ) ? Akismet::build_query( $data ) : http_build_query( $data );
		$resp  = Akismet::http_post( $query, 'comment-check' );
		$spam  = is_array( $resp ) && isset( $resp[1] ) && 'true' === trim( (string) $resp[1] );
		if ( class_exists( 'Sabdah_Logger' ) ) {
			Sabdah_Logger::log( sprintf( 'Akismet: form %d says %s.', isset( $form['id'] ) ? (int) $form['id'] : 0, $spam ? 'spam' : 'not spam' ), 'info' );
		}
		/**
		 * Filter the Akismet result.
		 *
		 * @param bool  $spam  Spam.
		 * @param array $form  Form.
		 * @param array $entry Entry.
		 */
		return (bool) apply_filters( 'sabdah_akismet_is_spam', $spam, $form, $entry );
	}

	/**
	 * Build the comment-check data from the entry fields.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @return array
	 */
	public static function data( $form, $entry ) {
		$name    = '';
		$email   = '';
		$url     = '';
		$content = array();
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			$id   = (string) $field['id'];
			switch ( $type ) {
				case 'name':
					if ( '' === $name ) {
						$name = trim( Sabdah_Merge_Tags::raw_value( $field, $entry ) );
					}
					break;
				case 'email':
					if ( '' === $email && isset( $entry[ $id ] ) ) {
						$email = (string) $entry[ $id ];
					}
					break;
				case 'website':
					if ( '' === $url && isset( $entry[ $id ] ) ) {
						$url = (string) $entry[ $id ];
					}
					break;
				case 'textarea':
				case 'text':
					if ( isset( $entry[ $id ] ) && '' !== trim( (string) $entry[ $id ] ) ) {
						$content[] = (string) $entry[ $id ];
					}
					break;
			}
		}
		$data = array(
			'blog'                 => get_option( 'home' ),
			'user_ip'              => isset( $entry['ip'] ) ? (string) $entry['ip'] : '',
			'user_agent'           => isset( $entry['user_agent'] ) ? (string) $entry['user_agent'] : '',
			'referrer'             => isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '',
			'permalink'            => isset( $entry['source_url'] ) ? (string) $entry['source_url'] : '',
			'comment_type'         => 'contact-form',
			'comment_author'       => $name,
			'comment_author_email' => $email,
			'comment_author_url'   => $url,
			'comment_content'      => implode( "\n\n", $content ),
			'blog_lang'            => get_locale(),
			'blog_charset'         => get_option( 'blog_charset' ),
		);
		if ( '' === $data['user_ip'] && method_exists( 'Akismet', 'get_ip_address' ) ) {
			$data['user_ip'] = (string) Akismet::get_ip_address();
		}
		return $data;
	}
}
