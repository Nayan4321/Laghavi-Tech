<?php
/**
 * Notifications: build and send the emails of a form.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notifications.
 */
class Sabdah_Notifications {

	const CRON_HOOK = 'sabdah_send_notifications';

	/**
	 * Last wp_mail error text.
	 *
	 * @var string
	 */
	private static $mail_error = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_cron' ), 20 );
	}

	/**
	 * Background sending: the submit module schedules the cron event and handles it. When it does
	 * not, this class handles the event itself.
	 */
	public static function maybe_cron() {
		if ( ! has_action( self::CRON_HOOK ) ) {
			add_action( self::CRON_HOOK, array( __CLASS__, 'background' ), 10, 3 );
		}
	}

	/**
	 * Notification events.
	 *
	 * @return array event => label
	 */
	public static function events() {
		/**
		 * Filter the events a notification can be sent on.
		 *
		 * @param array $events Event => label.
		 */
		return (array) apply_filters(
			'sabdah_notification_events',
			array(
				'form_submission'           => __( 'Form is submitted', 'sabdah-contact-form' ),
				'form_saved'                => __( 'Save and Continue: link is saved', 'sabdah-contact-form' ),
				'form_save_email_requested' => __( 'Save and Continue: email is requested', 'sabdah-contact-form' ),
			)
		);
	}

	/**
	 * Send all active notifications of a form for an event.
	 *
	 * @param array  $form  Form.
	 * @param array  $entry Entry.
	 * @param string $event form_submission|form_saved|form_save_email_requested.
	 * @param array  $args  Extra merge tag args (save_url, resume_token, ...), and 'to' for the
	 *                      save email event (the email the visitor typed).
	 * @return array Notification ids that were sent.
	 */
	public static function send( $form, $entry, $event = 'form_submission', $args = array() ) {
		$sent = array();
		if ( ! is_array( $form ) || ! is_array( $entry ) ) {
			return $sent;
		}
		if ( isset( $entry['status'] ) && 'spam' === $entry['status'] ) {
			self::log( sprintf( 'Entry %d is spam. No notifications sent.', isset( $entry['id'] ) ? (int) $entry['id'] : 0 ) );
			return $sent;
		}
		/**
		 * Stop all notifications for this entry.
		 *
		 * @param bool   $skip  Skip.
		 * @param array  $form  Form.
		 * @param array  $entry Entry.
		 * @param string $event Event.
		 */
		if ( apply_filters( 'sabdah_disable_notifications', false, $form, $entry, $event ) ) {
			return $sent;
		}
		foreach ( self::for_event( $form, $event ) as $id => $notification ) {
			if ( ! self::logic_met( isset( $notification['conditionalLogic'] ) ? $notification['conditionalLogic'] : null, $form, $entry ) ) {
				self::log( sprintf( 'Entry %d: notification "%s" skipped (conditional logic).', isset( $entry['id'] ) ? (int) $entry['id'] : 0, isset( $notification['name'] ) ? $notification['name'] : $id ) );
				continue;
			}
			if ( self::send_one( $notification, $form, $entry, $args ) ) {
				$sent[] = $id;
			}
		}
		return $sent;
	}

	/**
	 * Background job.
	 *
	 * @param int    $entry_id Entry id.
	 * @param string $event    Event.
	 * @param array  $args     Args.
	 */
	public static function background( $entry_id, $event = 'form_submission', $args = array() ) {
		$entry = Sabdah_Entries::get( $entry_id );
		$form  = $entry ? Sabdah_Forms::get( $entry['form_id'] ) : null;
		if ( ! $entry || ! $form ) {
			return;
		}
		self::send( $form, $entry, $event ? $event : 'form_submission', is_array( $args ) ? $args : array() );
	}

	/**
	 * Active notifications of a form for one event, in saved order.
	 *
	 * @param array  $form  Form.
	 * @param string $event Event.
	 * @return array
	 */
	public static function for_event( $form, $event ) {
		$out = array();
		foreach ( isset( $form['notifications'] ) ? (array) $form['notifications'] : array() as $id => $n ) {
			if ( ! is_array( $n ) ) {
				continue;
			}
			$n_event = isset( $n['event'] ) && '' !== $n['event'] ? $n['event'] : 'form_submission';
			$active  = ! isset( $n['isActive'] ) || ! empty( $n['isActive'] );
			if ( $active && $n_event === $event ) {
				$out[ $id ] = $n;
			}
		}
		return $out;
	}

	/**
	 * Build and send one notification. Adds an entry note and a log line.
	 *
	 * @param array $notification Notification.
	 * @param array $form         Form.
	 * @param array $entry        Entry.
	 * @param array $args         Extra merge tag args.
	 * @return bool
	 */
	public static function send_one( $notification, $form, $entry, $args = array() ) {
		$email    = self::build( $notification, $form, $entry, $args );
		$name     = isset( $notification['name'] ) ? (string) $notification['name'] : '';
		$entry_id = isset( $entry['id'] ) ? (int) $entry['id'] : 0;
		if ( ! empty( $email['abort'] ) ) {
			self::log( sprintf( 'Entry %d: notification "%s" stopped by a filter.', $entry_id, $name ) );
			return false;
		}
		if ( ! $email['to'] ) {
			/* translators: %s: notification name. */
			self::note( $entry_id, sprintf( __( 'Notification "%s" was not sent: there is no valid "Send To" email address.', 'sabdah-contact-form' ), $name ) );
			self::log( sprintf( 'Entry %d: notification "%s" has no valid recipient.', $entry_id, $name ), 'error' );
			return false;
		}
		self::$mail_error = '';
		add_action( 'wp_mail_failed', array( __CLASS__, 'catch_error' ) );
		$ok = wp_mail( $email['to'], $email['subject'], $email['message'], $email['headers'], $email['attachments'] );
		remove_action( 'wp_mail_failed', array( __CLASS__, 'catch_error' ) );
		$to = implode( ', ', (array) $email['to'] );
		if ( $ok ) {
			/* translators: 1: notification name, 2: email addresses. */
			self::note( $entry_id, sprintf( __( 'Notification "%1$s" sent to %2$s.', 'sabdah-contact-form' ), $name, $to ) );
			self::log( sprintf( 'Entry %d: notification "%s" sent to %s. Subject: %s', $entry_id, $name, $to, $email['subject'] ), 'info' );
		} else {
			$why = '' !== self::$mail_error ? self::$mail_error : __( 'The mail function returned an error.', 'sabdah-contact-form' );
			/* translators: 1: notification name, 2: email addresses, 3: error. */
			self::note( $entry_id, sprintf( __( 'Notification "%1$s" to %2$s failed: %3$s', 'sabdah-contact-form' ), $name, $to, $why ) );
			self::log( sprintf( 'Entry %d: notification "%s" to %s failed: %s', $entry_id, $name, $to, $why ), 'error' );
		}
		/**
		 * A notification was sent (or failed).
		 *
		 * @param bool  $ok           Sent.
		 * @param array $email        Email array.
		 * @param array $notification Notification.
		 * @param array $form         Form.
		 * @param array $entry        Entry.
		 */
		do_action( 'sabdah_notification_sent', $ok, $email, $notification, $form, $entry );
		return (bool) $ok;
	}

	/**
	 * Build the email array of a notification (no sending).
	 *
	 * @param array $notification Notification.
	 * @param array $form         Form.
	 * @param array $entry        Entry.
	 * @param array $args         Extra merge tag args.
	 * @return array to (array), subject, message, headers (array), attachments (array), abort (bool)
	 */
	public static function build( $notification, $form, $entry, $args = array() ) {
		$n    = wp_parse_args( (array) $notification, class_exists( 'Sabdah_Forms' ) ? Sabdah_Forms::default_notification() : array() );
		$text = array_merge( (array) $args, array( 'format' => 'text' ) );
		$html = array_merge( (array) $args, array( 'format' => 'html' ) );

		// Recipients.
		$to_raw = '';
		switch ( isset( $n['toType'] ) ? $n['toType'] : 'email' ) {
			case 'field':
				$key    = (string) $n['toField'];
				$to_raw = isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
				break;
			case 'routing':
				$list = array();
				foreach ( (array) $n['routing'] as $rule ) {
					if ( ! is_array( $rule ) || empty( $rule['email'] ) ) {
						continue;
					}
					$check = array(
						'logicType' => 'all',
						'rules'     => array( $rule ),
					);
					if ( self::logic_met( $check, $form, $entry ) ) {
						$list[] = Sabdah_Merge_Tags::replace( $rule['email'], $form, $entry, $text );
					}
				}
				$to_raw = implode( ',', $list );
				break;
			default:
				$to_raw = Sabdah_Merge_Tags::replace( (string) $n['to'], $form, $entry, $text );
		}
		if ( 'form_save_email_requested' === ( isset( $n['event'] ) ? $n['event'] : '' ) && '' === trim( $to_raw ) ) {
			$to_raw = ! empty( $args['to'] ) ? (string) $args['to'] : ( ! empty( $entry['resume_email'] ) ? (string) $entry['resume_email'] : '' );
		}
		$to = self::emails( $to_raw );

		// Sender.
		$from = sanitize_email( Sabdah_Merge_Tags::replace( (string) $n['from'], $form, $entry, $text ) );
		if ( ! is_email( $from ) ) {
			$from = get_option( 'admin_email' );
		}
		$from_name = self::header_text( Sabdah_Merge_Tags::replace( (string) $n['fromName'], $form, $entry, $text ) );
		if ( '' === $from_name ) {
			$from_name = self::header_text( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		}
		$headers   = array();
		$headers[] = 'From: "' . str_replace( '"', '', $from_name ) . '" <' . $from . '>';
		$reply     = self::emails( Sabdah_Merge_Tags::replace( (string) $n['replyTo'], $form, $entry, $text ) );
		if ( $reply ) {
			$headers[] = 'Reply-To: ' . implode( ', ', $reply );
		}
		$cc = self::emails( Sabdah_Merge_Tags::replace( (string) $n['cc'], $form, $entry, $text ) );
		if ( $cc ) {
			$headers[] = 'Cc: ' . implode( ', ', $cc );
		}
		$bcc = self::emails( Sabdah_Merge_Tags::replace( (string) $n['bcc'], $form, $entry, $text ) );
		if ( $bcc ) {
			$headers[] = 'Bcc: ' . implode( ', ', $bcc );
		}
		$headers[] = 'Content-Type: text/html; charset=UTF-8';

		$subject = self::header_text( wp_specialchars_decode( Sabdah_Merge_Tags::replace( (string) $n['subject'], $form, $entry, $text ), ENT_QUOTES ) );
		$message = Sabdah_Merge_Tags::replace( (string) $n['message'], $form, $entry, array_merge( $html, array( 'nl2br' => empty( $n['disableAutoformat'] ) ? false : true ) ) );
		if ( empty( $n['disableAutoformat'] ) ) {
			$message = wpautop( $message );
		}
		$message = self::wrap( $message );

		$email = array(
			'to'          => $to,
			'subject'     => $subject,
			'message'     => $message,
			'headers'     => $headers,
			'attachments' => ! empty( $n['enableAttachments'] ) ? self::attachments( $form, $entry ) : array(),
			'abort'       => false,
		);
		/**
		 * Filter a notification email before it is sent. Set 'abort' to true to stop it.
		 *
		 * @param array $email        to, subject, message, headers, attachments, abort.
		 * @param array $notification Notification.
		 * @param array $form         Form.
		 * @param array $entry        Entry.
		 */
		$email       = (array) apply_filters( 'sabdah_notification', $email, $n, $form, $entry );
		$email['to'] = self::emails( is_array( $email['to'] ) ? implode( ',', $email['to'] ) : (string) $email['to'] );
		return $email;
	}

	/**
	 * Wrap the message in a simple HTML document.
	 *
	 * @param string $message Message HTML.
	 * @return string
	 */
	private static function wrap( $message ) {
		if ( false !== stripos( $message, '<html' ) ) {
			return $message;
		}
		return '<!DOCTYPE html><html><head><meta charset="UTF-8" /></head><body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;font-size:14px;line-height:1.5;color:#2b2f3a;">' . $message . '</body></html>';
	}

	/**
	 * Text safe for a mail header (no line breaks).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function header_text( $text ) {
		return trim( preg_replace( '/[\r\n\t]+/', ' ', wp_strip_all_tags( (string) $text ) ) );
	}

	/**
	 * Valid email addresses from a comma or semicolon list.
	 *
	 * @param string $list List.
	 * @return array
	 */
	public static function emails( $list ) {
		$out = array();
		foreach ( preg_split( '/[,;\s]+/', (string) $list ) as $e ) {
			$e = sanitize_email( trim( $e ) );
			if ( '' !== $e && is_email( $e ) && ! in_array( $e, $out, true ) ) {
				$out[] = $e;
			}
		}
		return $out;
	}

	/**
	 * Files uploaded with the entry (only files inside uploads/sabdah/).
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @return array Paths.
	 */
	public static function attachments( $form, $entry ) {
		$up    = wp_upload_dir( null, false );
		$base  = trailingslashit( $up['baseurl'] ) . 'sabdah/';
		$root  = realpath( trailingslashit( $up['basedir'] ) . 'sabdah' );
		$paths = array();
		if ( ! $root ) {
			return $paths;
		}
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			if ( 'fileupload' !== ( isset( $field['type'] ) ? $field['type'] : '' ) ) {
				continue;
			}
			$v = isset( $entry[ (string) $field['id'] ] ) ? $entry[ (string) $field['id'] ] : '';
			if ( is_string( $v ) && '' !== $v && '[' === $v[0] ) {
				$v = json_decode( $v, true );
			}
			foreach ( (array) $v as $url ) {
				$url = (string) $url;
				// Same file whether the URL was saved with http or https.
				$url_n  = preg_replace( '#^https?:#', '', $url );
				$base_n = preg_replace( '#^https?:#', '', $base );
				if ( '' === $url || 0 !== strpos( $url_n, $base_n ) ) {
					continue;
				}
				$rel  = rawurldecode( substr( $url_n, strlen( $base_n ) ) );
				$path = realpath( $root . '/' . $rel );
				if ( $path && 0 === strpos( $path, $root . DIRECTORY_SEPARATOR ) && is_file( $path ) ) {
					$paths[] = $path;
				}
			}
		}
		return array_values( array_unique( $paths ) );
	}

	/**
	 * Remember the wp_mail error.
	 *
	 * @param WP_Error $error Error.
	 */
	public static function catch_error( $error ) {
		if ( is_wp_error( $error ) ) {
			self::$mail_error = $error->get_error_message();
		}
	}

	/**
	 * Add an entry note.
	 *
	 * @param int    $entry_id Entry id.
	 * @param string $text     Text.
	 */
	private static function note( $entry_id, $text ) {
		if ( $entry_id && class_exists( 'Sabdah_Entries' ) ) {
			Sabdah_Entries::add_note( $entry_id, $text, 'notification', 0 );
		}
	}

	/**
	 * Log.
	 *
	 * @param string $text  Text.
	 * @param string $level Level.
	 */
	private static function log( $text, $level = 'debug' ) {
		if ( class_exists( 'Sabdah_Logger' ) ) {
			Sabdah_Logger::log( 'Notifications: ' . $text, $level );
		}
	}

	/**
	 * Is a conditional logic object met for an entry. Empty logic is always met.
	 * Uses the front-end evaluator (Sabdah_Conditional) when it is there.
	 *
	 * @param array|null $logic     Logic: logicType all|any, rules.
	 * @param array      $form      Form.
	 * @param array      $entry     Entry (values).
	 * @param bool       $own_check Use the simple check here only (for routing rules).
	 * @return bool
	 */
	public static function logic_met( $logic, $form, $entry, $own_check = false ) {
		if ( is_string( $logic ) && '' !== $logic ) {
			$logic = json_decode( $logic, true );
		}
		if ( empty( $logic ) || ! is_array( $logic ) || empty( $logic['rules'] ) ) {
			return true;
		}
		if ( ! $own_check && class_exists( 'Sabdah_Conditional' ) && method_exists( 'Sabdah_Conditional', 'is_met' ) ) {
			return (bool) Sabdah_Conditional::is_met( $logic, $form, $entry );
		}
		$any = isset( $logic['logicType'] ) && 'any' === $logic['logicType'];
		foreach ( (array) $logic['rules'] as $rule ) {
			$ok = self::rule_matches( $rule, $form, $entry );
			if ( $any && $ok ) {
				return true;
			}
			if ( ! $any && ! $ok ) {
				return false;
			}
		}
		return ! $any;
	}

	/**
	 * Does one rule match.
	 *
	 * @param array $rule  fieldId, operator, value.
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @return bool
	 */
	public static function rule_matches( $rule, $form, $entry ) {
		$key      = isset( $rule['fieldId'] ) ? (string) $rule['fieldId'] : '';
		$operator = isset( $rule['operator'] ) ? (string) $rule['operator'] : 'is';
		$target   = isset( $rule['value'] ) ? (string) $rule['value'] : '';
		$values   = array();
		if ( isset( $entry[ $key ] ) ) {
			$values[] = $entry[ $key ];
		} elseif ( false === strpos( $key, '.' ) ) {
			foreach ( (array) $entry as $k => $v ) {
				if ( 0 === strpos( (string) $k, $key . '.' ) ) {
					$values[] = $v;
				}
			}
		}
		$flat = array();
		foreach ( $values as $v ) {
			if ( is_string( $v ) && '' !== $v && '[' === $v[0] ) {
				$d = json_decode( $v, true );
				if ( is_array( $d ) ) {
					foreach ( $d as $one ) {
						$flat[] = is_scalar( $one ) ? (string) $one : '';
					}
					continue;
				}
			}
			$flat[] = is_scalar( $v ) ? (string) $v : '';
		}
		$flat = array_values( array_filter( $flat, 'strlen' ) );
		if ( ! $flat ) {
			$flat = array( '' );
		}
		if ( 'isnot' === $operator ) {
			foreach ( $flat as $v ) {
				if ( self::compare( $v, 'is', $target ) ) {
					return false;
				}
			}
			return true;
		}
		foreach ( $flat as $v ) {
			if ( self::compare( $v, $operator, $target ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Compare one value.
	 *
	 * @param string $value    Value.
	 * @param string $operator Operator.
	 * @param string $target   Target.
	 * @return bool
	 */
	private static function compare( $value, $operator, $target ) {
		$a = strtolower( trim( $value ) );
		$b = strtolower( trim( $target ) );
		switch ( $operator ) {
			case '>':
			case '<':
				if ( ! is_numeric( $a ) || ! is_numeric( $b ) ) {
					return false;
				}
				return '>' === $operator ? (float) $a > (float) $b : (float) $a < (float) $b;
			case 'contains':
				return '' !== $b && false !== strpos( $a, $b );
			case 'starts_with':
				return '' !== $b && 0 === strpos( $a, $b );
			case 'ends_with':
				return '' !== $b && substr( $a, -strlen( $b ) ) === $b;
			case 'is':
			default:
				return $a === $b;
		}
	}
}
