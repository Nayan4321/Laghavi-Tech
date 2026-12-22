<?php
/**
 * Contact Form widget: receives a sent form and emails it.
 *
 * The widget's settings (fields, who gets the email) are read on the server from the page's Elementor data,
 * so the visitor's browser can not change where the email goes.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact form handler.
 */
class LGAE_Contact_Form {

	/**
	 * Widget name in Elementor data.
	 */
	const WIDGET = 'lgae-contact-form';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_lgae_contact_form', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_lgae_contact_form', array( __CLASS__, 'ajax' ) );
	}

	/**
	 * Field types the widget offers.
	 *
	 * @return array
	 */
	public static function types() {
		return array( 'text', 'email', 'tel', 'number', 'url', 'textarea', 'select' );
	}

	/**
	 * Options of a select field, one per line.
	 *
	 * @param string $raw Text from the setting.
	 * @return array
	 */
	public static function options( $raw ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$out[] = $line;
			}
		}
		return $out;
	}

	/**
	 * Find one element in Elementor data.
	 *
	 * @param array  $elements Elements.
	 * @param string $id       Element id.
	 * @return array|null
	 */
	private static function find( $elements, $id ) {
		foreach ( (array) $elements as $el ) {
			if ( isset( $el['id'] ) && $el['id'] === $id ) {
				return $el;
			}
			if ( ! empty( $el['elements'] ) ) {
				$found = self::find( $el['elements'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * The widget's settings (with defaults), read from the saved page.
	 *
	 * @param int    $post_id   Page that holds the form.
	 * @param string $widget_id Widget id.
	 * @return array|null
	 */
	private static function settings( $post_id, $widget_id ) {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! $post_id || '' === $widget_id ) {
			return null;
		}
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}
		$public = 'publish' === $post->post_status && empty( $post->post_password );
		if ( ! $public && ! current_user_can( 'edit_post', $post_id ) ) {
			return null;
		}
		$doc = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $doc ) {
			return null;
		}
		$el = self::find( $doc->get_elements_data(), $widget_id );
		if ( ! $el || ! isset( $el['widgetType'] ) || self::WIDGET !== $el['widgetType'] ) {
			return null;
		}
		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $el );
		return $widget ? $widget->get_settings_for_display() : null;
	}

	/**
	 * Visitor's IP address, for the sending limit.
	 *
	 * @return string
	 */
	private static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Send a JSON error with a message.
	 *
	 * @param string $message Message.
	 * @param array  $fields  Field ids with a problem: id => message.
	 */
	private static function fail( $message, $fields = array() ) {
		wp_send_json_error(
			array(
				'message' => $message,
				'fields'  => $fields,
			)
		);
	}

	/**
	 * A sent form.
	 */
	public static function ajax() {
		if ( ! check_ajax_referer( 'lgae_contact_form', 'nonce', false ) ) {
			self::fail( __( 'This page has expired. Please reload it and send the form again.', 'laghavi-addons-for-elementor' ) );
		}
		$post_id   = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$widget_id = isset( $_POST['widget_id'] ) ? sanitize_key( wp_unslash( $_POST['widget_id'] ) ) : '';
		$s         = self::settings( $post_id, $widget_id );
		if ( ! $s ) {
			self::fail( __( 'The form could not be found. Please reload the page.', 'laghavi-addons-for-elementor' ) );
		}
		$ok_message = '' !== trim( (string) $s['success_message'] ) ? (string) $s['success_message'] : __( 'Thank you. Your message has been sent.', 'laghavi-addons-for-elementor' );

		// Spam traps: a hidden field people never fill in, and a form sent within 3 seconds of loading.
		$trap  = isset( $_POST['lgae_website'] ) ? sanitize_text_field( wp_unslash( $_POST['lgae_website'] ) ) : '';
		$start = isset( $_POST['lgae_t'] ) ? absint( $_POST['lgae_t'] ) : 0;
		if ( '' !== $trap || ( $start && time() - $start < 3 ) ) {
			wp_send_json_success( array( 'message' => $ok_message ) );
		}

		// At most 5 forms per visitor in 10 minutes.
		$ip  = self::ip();
		$key = 'lgae_cf_' . md5( $ip . '|' . $post_id );
		$n   = (int) get_transient( $key );
		if ( $n >= 5 ) {
			self::fail( __( 'Too many messages were sent from here. Please try again in a few minutes.', 'laghavi-addons-for-elementor' ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised below by its field type.
		$posted = isset( $_POST['lgae_f'] ) && is_array( $_POST['lgae_f'] ) ? wp_unslash( $_POST['lgae_f'] ) : array();
		$values = array();
		$errors = array();
		$reply  = '';
		foreach ( (array) $s['fields'] as $i => $f ) {
			$id    = isset( $f['_id'] ) ? sanitize_key( $f['_id'] ) : 'f' . $i;
			$type  = in_array( $f['field_type'], self::types(), true ) ? $f['field_type'] : 'text';
			$label = '' !== trim( (string) $f['field_label'] ) ? (string) $f['field_label'] : (string) $f['field_placeholder'];
			$raw   = isset( $posted[ $id ] ) && is_scalar( $posted[ $id ] ) ? (string) $posted[ $id ] : '';
			$raw   = mb_substr( $raw, 0, 'textarea' === $type ? 5000 : 300 );
			if ( 'textarea' === $type ) {
				$val = sanitize_textarea_field( $raw );
			} elseif ( 'email' === $type ) {
				$val = sanitize_email( $raw );
				if ( '' !== trim( $raw ) && ! is_email( $val ) ) {
					$errors[ $id ] = __( 'Please enter a valid email address.', 'laghavi-addons-for-elementor' );
				} elseif ( '' === $reply && '' !== $val ) {
					$reply = $val;
				}
			} elseif ( 'url' === $type ) {
				$val = esc_url_raw( $raw );
			} elseif ( 'select' === $type ) {
				$val = sanitize_text_field( $raw );
				if ( '' !== $val && ! in_array( $val, self::options( $f['field_options'] ), true ) ) {
					$val = '';
				}
			} else {
				$val = sanitize_text_field( $raw );
			}
			if ( 'yes' === $f['field_required'] && '' === trim( $val ) && ! isset( $errors[ $id ] ) ) {
				$errors[ $id ] = __( 'Please fill in this field.', 'laghavi-addons-for-elementor' );
			}
			$values[ $id ] = array(
				'label' => $label,
				'value' => $val,
			);
		}
		if ( $errors ) {
			self::fail( __( 'Please check the highlighted fields.', 'laghavi-addons-for-elementor' ), $errors );
		}

		$to = array();
		foreach ( explode( ',', (string) $s['email_to'] ) as $addr ) {
			$addr = sanitize_email( trim( $addr ) );
			if ( is_email( $addr ) ) {
				$to[] = $addr;
			}
		}
		if ( ! $to ) {
			$to[] = get_option( 'admin_email' );
		}
		$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$subject = '' !== trim( (string) $s['email_subject'] ) ? (string) $s['email_subject'] : __( 'New message from your website', 'laghavi-addons-for-elementor' );
		$subject = str_replace( '{site}', $site, $subject );

		$lines = array();
		foreach ( $values as $v ) {
			$lines[] = $v['label'] . ': ' . ( '' === $v['value'] ? '-' : $v['value'] );
		}
		$lines[] = '';
		/* translators: %s: page address. */
		$lines[] = sprintf( __( 'Sent from: %s', 'laghavi-addons-for-elementor' ), get_permalink( $post_id ) );
		$headers = array();
		if ( '' !== $reply ) {
			$headers[] = 'Reply-To: ' . $reply;
		}

		/**
		 * Filters the email before it is sent. Return false as 'send' to stop the email (for example when you save it elsewhere).
		 *
		 * @param array $mail     to, subject, body, headers, send.
		 * @param array $values   Field id => label, value.
		 * @param int   $post_id  Page with the form.
		 * @param array $settings Widget settings.
		 */
		$mail = apply_filters(
			'lgae_contact_form_mail',
			array(
				'to'      => $to,
				'subject' => $subject,
				'body'    => implode( "\n", $lines ),
				'headers' => $headers,
				'send'    => true,
			),
			$values,
			$post_id,
			$s
		);
		$sent = empty( $mail['send'] ) ? true : wp_mail( $mail['to'], $mail['subject'], $mail['body'], $mail['headers'] );
		if ( ! $sent ) {
			$err = '' !== trim( (string) $s['error_message'] ) ? (string) $s['error_message'] : __( 'Sorry, the message could not be sent. Please try again later.', 'laghavi-addons-for-elementor' );
			self::fail( $err );
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

		/**
		 * After a form was sent.
		 *
		 * @param array $values  Field id => label, value.
		 * @param int   $post_id Page with the form.
		 */
		do_action( 'lgae_contact_form_sent', $values, $post_id );
		wp_send_json_success( array( 'message' => $ok_message ) );
	}
}
