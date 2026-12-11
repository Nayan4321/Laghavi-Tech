<?php
/**
 * Actions after a form is sent: save, email, confirmation email, Mailchimp, webhook, redirect and popup.
 *
 * Remote services are only contacted when the site owner sets them up (their own Mailchimp key, their own webhook URL).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Actions.
 */
class LGAEP_Forms_Actions {

	/**
	 * Run the chosen actions.
	 *
	 * @param array $config  Form config.
	 * @param array $entries Entries.
	 * @param array $meta    Details (page, browser).
	 * @return array log, error (message for the visitor or ''), redirect, popup, id.
	 */
	public static function run( $config, $entries, $meta ) {
		$s       = $config['settings'];
		$acts    = $config['actions'];
		$log     = array();
		$error   = '';
		$id      = 0;
		$private = self::mask( $entries );

		if ( in_array( 'save', $acts, true ) ) {
			$id          = LGAEP_Forms::insert( $config, $private, $meta );
			$log['save'] = $id ? 'ok' : 'failed';
		}
		if ( in_array( 'email', $acts, true ) ) {
			$log['email'] = self::email( $s, 'email', $config, $private, $meta );
		}
		if ( in_array( 'email2', $acts, true ) ) {
			$log['email2'] = self::email( $s, 'email2', $config, $private, $meta );
		}
		if ( in_array( 'mailchimp', $acts, true ) ) {
			$res              = self::mailchimp( $s, $entries );
			$log['mailchimp'] = is_wp_error( $res ) ? $res->get_error_message() : $res;
			if ( is_wp_error( $res ) && 'lgaep_mc_skip' !== $res->get_error_code() ) {
				$error = 'mailchimp' === $config['widget'] && isset( $s['msg_mc_error'] ) && '' !== trim( (string) $s['msg_mc_error'] ) ? (string) $s['msg_mc_error'] : __( 'We could not add you to the mailing list. Please check your email address and try again later.', 'laghavi-addons-pro-for-elementor' );
			}
		}
		if ( in_array( 'webhook', $acts, true ) ) {
			$log['webhook'] = self::webhook( $s, $config, $entries, $meta, $id );
		}
		$redirect = '';
		if ( in_array( 'redirect', $acts, true ) ) {
			$redirect = self::redirect_url( isset( $s['redirect_to'] ) ? (string) $s['redirect_to'] : '', $entries );
		}
		$popup = array();
		if ( in_array( 'popup', $acts, true ) ) {
			$popup = array(
				'action' => isset( $s['popup_action'] ) && 'open' === $s['popup_action'] ? 'open' : 'close',
				'id'     => isset( $s['popup_id'] ) ? absint( $s['popup_id'] ) : 0,
				'delay'  => isset( $s['popup_delay'] ) ? max( 0, min( 10000, (int) $s['popup_delay'] ) ) : 1500,
			);
		}

		if ( $id ) {
			$meta['actions'] = $log;
			LGAEP_Forms::update_meta( $id, $meta );
		} else {
			// Not saved: the files were only needed for the emails.
			LGAEP_Forms::delete_files( LGAEP_Forms::entry_files( $entries ) );
		}
		return array(
			'log'      => $log,
			'error'    => $error,
			'redirect' => $redirect,
			'popup'    => $popup,
			'id'       => $id,
		);
	}

	/**
	 * Hide passwords (emails, saved entries and webhooks never carry them).
	 *
	 * @param array $entries Entries.
	 * @return array
	 */
	public static function mask( $entries ) {
		foreach ( $entries as $i => $e ) {
			if ( 'password' === $e['type'] && '' !== $e['value'] ) {
				$entries[ $i ]['value'] = '********';
			}
		}
		return $entries;
	}

	/**
	 * Entries without spam traps and layout-only fields.
	 *
	 * @param array $entries Entries.
	 * @return array
	 */
	private static function visible( $entries ) {
		return array_values(
			array_filter(
				$entries,
				static function ( $e ) {
					return ! in_array( $e['type'], array( 'html', 'step', 'honeypot' ), true );
				}
			)
		);
	}

	/**
	 * Replace [field-id], [all-fields] and the other shortcodes.
	 *
	 * @param string $text    Text.
	 * @param array  $entries Entries.
	 * @param array  $config  Form config.
	 * @param array  $meta    Details.
	 * @param string $mode    html|plain|url.
	 * @return string
	 */
	public static function shortcodes( $text, $entries, $config, $meta, $mode = 'plain' ) {
		$map = array();
		foreach ( $entries as $e ) {
			$v                           = (string) $e['value'];
			$map[ '[' . $e['id'] . ']' ] = 'url' === $mode ? rawurlencode( $v ) : ( 'html' === $mode ? nl2br( esc_html( $v ) ) : $v );
		}
		if ( 'url' !== $mode ) {
			$map['[all-fields]'] = self::all_fields( $entries, $mode );
		}
		$extra = array(
			'[form-name]'  => $config['name'],
			'[page-url]'   => isset( $meta['page_url'] ) ? $meta['page_url'] : '',
			'[page-title]' => isset( $meta['page_title'] ) ? $meta['page_title'] : '',
			'[site-name]'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'[date]'       => wp_date( get_option( 'date_format' ) ),
			'[time]'       => wp_date( get_option( 'time_format' ) ),
		);
		foreach ( $extra as $k => $v ) {
			$map[ $k ] = 'url' === $mode ? rawurlencode( $v ) : ( 'html' === $mode ? esc_html( $v ) : $v );
		}
		return strtr( (string) $text, $map );
	}

	/**
	 * Every field as a table (HTML) or lines (plain).
	 *
	 * @param array  $entries Entries.
	 * @param string $mode    html|plain.
	 * @return string
	 */
	public static function all_fields( $entries, $mode ) {
		$out = '';
		foreach ( self::visible( $entries ) as $e ) {
			if ( '' === (string) $e['value'] ) {
				continue;
			}
			$value = (string) $e['value'];
			if ( 'html' === $mode ) {
				$out .= '<tr><th style="text-align:left;vertical-align:top;padding:6px 12px 6px 0;color:#555;font-weight:600">' . esc_html( $e['label'] ) . '</th><td style="padding:6px 0">' . ( '' === $value ? '&mdash;' : nl2br( esc_html( $value ) ) ) . '</td></tr>';
			} else {
				$out .= $e['label'] . ': ' . ( '' === $value ? '-' : $value ) . "\n";
			}
		}
		return 'html' === $mode ? '<table role="presentation" style="border-collapse:collapse">' . $out . '</table>' : trim( $out );
	}

	/**
	 * Remove line breaks from a header value.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	private static function header_value( $v ) {
		return trim( str_replace( array( "\r", "\n", '%0a', '%0d' ), '', (string) $v ) );
	}

	/**
	 * Valid email addresses from a comma-separated list.
	 *
	 * @param string $list List.
	 * @return array
	 */
	private static function emails( $list ) {
		$out = array();
		foreach ( explode( ',', self::header_value( $list ) ) as $e ) {
			$e = sanitize_email( trim( $e ) );
			if ( is_email( $e ) ) {
				$out[] = $e;
			}
		}
		return array_unique( $out );
	}

	/**
	 * Send the main email or the confirmation email.
	 *
	 * @param array  $s       Settings.
	 * @param string $p       Prefix: email|email2.
	 * @param array  $config  Form config.
	 * @param array  $entries Entries (passwords masked).
	 * @param array  $meta    Details.
	 * @return string ok|failed|no recipient.
	 */
	private static function email( $s, $p, $config, $entries, $meta ) {
		$get    = static function ( $k, $d = '' ) use ( $s, $p ) {
			return isset( $s[ $p . '_' . $k ] ) && is_string( $s[ $p . '_' . $k ] ) && '' !== trim( $s[ $p . '_' . $k ] ) ? $s[ $p . '_' . $k ] : $d;
		};
		$html   = 'plain' !== $get( 'format', 'html' );
		$host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host   = preg_replace( '/^www\./', '', $host );
		$def_to = 'email' === $p ? get_option( 'admin_email' ) : '[email]';
		$to     = self::emails( self::shortcodes( $get( 'to', $def_to ), $entries, $config, $meta ) );
		if ( ! $to ) {
			return 'no recipient';
		}
		$subject = self::header_value( self::shortcodes( $get( 'subject', 'email' === $p ? __( 'New entry from [form-name]', 'laghavi-addons-pro-for-elementor' ) : __( 'Thank you for your message', 'laghavi-addons-pro-for-elementor' ) ), $entries, $config, $meta ) );
		$message = $get( 'message', '[all-fields]' );
		if ( $html ) {
			$body = self::shortcodes( nl2br( wp_kses_post( $message ), false ), $entries, $config, $meta, 'html' );
			$body = '<div style="font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;font-size:15px;line-height:1.6;color:#1f2937">' . $body . '</div>';
		} else {
			$body = self::shortcodes( wp_strip_all_tags( $message ), $entries, $config, $meta, 'plain' );
		}
		$from_email = sanitize_email( self::header_value( $get( 'from', 'noreply@' . $host ) ) );
		$from_email = is_email( $from_email ) ? $from_email : 'noreply@' . $host;
		$from_name  = self::header_value( self::shortcodes( $get( 'from_name', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), $entries, $config, $meta ) );
		$headers    = array( 'From: ' . str_replace( array( '<', '>', '"' ), '', $from_name ) . ' <' . $from_email . '>' );
		$reply      = self::emails( self::shortcodes( $get( 'reply_to', 'email' === $p ? '[email]' : '' ), $entries, $config, $meta ) );
		if ( $reply ) {
			$headers[] = 'Reply-To: ' . $reply[0];
		}
		foreach ( array(
			'cc'  => 'Cc',
			'bcc' => 'Bcc',
		) as $k => $h ) {
			foreach ( self::emails( self::shortcodes( $get( $k ), $entries, $config, $meta ) ) as $addr ) {
				$headers[] = $h . ': ' . $addr;
			}
		}
		$headers[] = 'Content-Type: ' . ( $html ? 'text/html' : 'text/plain' ) . '; charset=UTF-8';

		$attach = array();
		if ( 'email' === $p && 'yes' === $get( 'attach', '' ) ) {
			$dir = LGAEP_Forms::upload_dir();
			foreach ( LGAEP_Forms::entry_files( $entries ) as $f ) {
				if ( '' !== $dir['path'] && is_file( $dir['path'] . '/' . $f ) ) {
					$attach[] = $dir['path'] . '/' . $f;
				}
			}
		}
		/**
		 * Filters a form email before it is sent.
		 *
		 * @param array  $mail   to, subject, message, headers, attachments.
		 * @param string $p      email|email2.
		 * @param array  $config Form config.
		 */
		$mail = apply_filters(
			'lgaep_form_email',
			array(
				'to'          => $to,
				'subject'     => $subject,
				'message'     => $body,
				'headers'     => $headers,
				'attachments' => $attach,
			),
			$p,
			$config
		);
		return wp_mail( $mail['to'], $mail['subject'], $mail['message'], $mail['headers'], $mail['attachments'] ) ? 'ok' : 'failed';
	}

	/**
	 * Value of an entry by field ID.
	 *
	 * @param array  $entries Entries.
	 * @param string $id      Field ID.
	 * @return string
	 */
	private static function value( $entries, $id ) {
		foreach ( $entries as $e ) {
			if ( $e['id'] === $id ) {
				return (string) $e['value'];
			}
		}
		return '';
	}

	/**
	 * Add or update the visitor in the site owner's Mailchimp audience.
	 *
	 * @param array $s       Settings.
	 * @param array $entries Entries.
	 * @return string|WP_Error
	 */
	private static function mailchimp( $s, $entries ) {
		$field   = isset( $s['mc_email_field'] ) && '' !== $s['mc_email_field'] ? LGAEP_Forms::clean_id( $s['mc_email_field'] ) : 'email';
		$email   = sanitize_email( self::value( $entries, $field ) );
		$consent = isset( $s['mc_consent'] ) ? LGAEP_Forms::clean_id( $s['mc_consent'] ) : '';
		if ( '' !== $consent && 'yes' !== self::value( $entries, $consent ) ) {
			return new WP_Error( 'lgaep_mc_skip', 'skipped: no consent' );
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'lgaep_mc_skip', 'skipped: no email' );
		}
		$merge = array();
		foreach ( array(
			'mc_fname_field' => 'FNAME',
			'mc_lname_field' => 'LNAME',
			'mc_phone_field' => 'PHONE',
		) as $k => $tag ) {
			$fid = isset( $s[ $k ] ) ? LGAEP_Forms::clean_id( $s[ $k ] ) : '';
			if ( '' !== $fid && '' !== self::value( $entries, $fid ) ) {
				$merge[ $tag ] = self::value( $entries, $fid );
			}
		}
		foreach ( preg_split( '/\r\n|\r|\n/', isset( $s['mc_map'] ) ? (string) $s['mc_map'] : '' ) as $line ) {
			$parts = array_map( 'trim', explode( '=', $line, 2 ) );
			if ( 2 === count( $parts ) && preg_match( '/^[A-Z0-9_]{1,10}$/', strtoupper( $parts[0] ) ) ) {
				$v = self::value( $entries, LGAEP_Forms::clean_id( $parts[1] ) );
				if ( '' !== $v ) {
					$merge[ strtoupper( $parts[0] ) ] = $v;
				}
			}
		}
		$list = isset( $s['mc_list'] ) && '' !== trim( (string) $s['mc_list'] ) ? trim( (string) $s['mc_list'] ) : (string) LGAEP_Forms::setting( 'mc_list' );
		$tags = array_filter( array_map( 'trim', explode( ',', isset( $s['mc_tags'] ) ? (string) $s['mc_tags'] : '' ) ), 'strlen' );
		return self::mailchimp_subscribe( $email, $merge, $list, ! isset( $s['mc_double'] ) || 'yes' === $s['mc_double'], $tags );
	}

	/**
	 * Mailchimp Marketing API call (PUT list member, then optional tags).
	 *
	 * @param string $email  Email.
	 * @param array  $merge  Merge fields.
	 * @param string $list   Audience ID.
	 * @param bool   $double Double opt-in (status "pending").
	 * @param array  $tags   Tag names.
	 * @return string|WP_Error
	 */
	public static function mailchimp_subscribe( $email, $merge, $list, $double, $tags ) {
		$key = (string) LGAEP_Forms::setting( 'mc_key' );
		if ( '' === $key || '' === $list ) {
			return new WP_Error( 'lgaep_mc_setup', 'Mailchimp is not set up (API key or audience ID missing).' );
		}
		if ( ! preg_match( '/-([a-z]{2,4}[0-9]{1,3})$/', $key, $mm ) || ! preg_match( '/^[A-Za-z0-9]{1,32}$/', $list ) ) {
			return new WP_Error( 'lgaep_mc_setup', 'The Mailchimp API key or audience ID is not valid.' );
		}
		$url  = 'https://' . $mm[1] . '.api.mailchimp.com/3.0/lists/' . rawurlencode( $list ) . '/members/' . md5( strtolower( $email ) );
		$args = array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( 'lgaep:' . $key ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication header.
				'Content-Type'  => 'application/json',
			),
		);
		$body = array(
			'email_address' => $email,
			'status_if_new' => $double ? 'pending' : 'subscribed',
		);
		if ( $merge ) {
			$body['merge_fields'] = $merge;
		}
		$res  = wp_remote_request(
			$url,
			array_merge(
				$args,
				array(
					'method' => 'PUT',
					'body'   => wp_json_encode( $body ),
				)
			)
		);
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $code < 200 || $code > 299 ) {
			$json = json_decode( wp_remote_retrieve_body( $res ), true );
			return new WP_Error( 'lgaep_mc_api', 'Mailchimp ' . $code . ': ' . ( is_array( $json ) && isset( $json['detail'] ) ? sanitize_text_field( $json['detail'] ) : 'error' ) );
		}
		if ( $tags ) {
			$list_tags = array();
			foreach ( $tags as $t ) {
				$list_tags[] = array(
					'name'   => sanitize_text_field( $t ),
					'status' => 'active',
				);
			}
			wp_remote_post( $url . '/tags', array_merge( $args, array( 'body' => wp_json_encode( array( 'tags' => $list_tags ) ) ) ) );
		}
		return $double ? 'ok (pending confirmation)' : 'ok';
	}

	/**
	 * POST the entry as JSON to the site owner's webhook URL.
	 *
	 * @param array $s       Settings.
	 * @param array $config  Form config.
	 * @param array $entries Entries (passwords included).
	 * @param array $meta    Details.
	 * @param int   $id      Saved entry ID.
	 * @return string
	 */
	private static function webhook( $s, $config, $entries, $meta, $id ) {
		$url = isset( $s['webhook_url'] ) ? esc_url_raw( trim( (string) $s['webhook_url'] ) ) : '';
		if ( '' === $url ) {
			return 'no address';
		}
		$entries = self::mask( $entries );
		$fields  = array();
		foreach ( self::visible( $entries ) as $e ) {
			$fields[ $e['id'] ] = $e['value'];
		}
		$payload = array(
			'form'         => array(
				'id'      => $config['form_id'],
				'name'    => $config['name'],
				'post_id' => $config['post_id'],
			),
			'fields'       => $fields,
			'page_url'     => $meta['page_url'],
			'submitted_at' => gmdate( 'c' ),
			'entry_id'     => $id,
		);
		if ( isset( $s['webhook_full'] ) && 'yes' === $s['webhook_full'] ) {
			$payload['details'] = self::visible( $entries );
		}
		/**
		 * Filters the webhook data.
		 *
		 * @param array $payload Data sent as JSON.
		 * @param array $config  Form config.
		 */
		$payload = apply_filters( 'lgaep_form_webhook_payload', $payload, $config );
		$res     = wp_safe_remote_post(
			$url,
			array(
				'timeout'     => 10,
				'headers'     => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'        => wp_json_encode( $payload ),
				'data_format' => 'body',
			)
		);
		if ( is_wp_error( $res ) ) {
			return 'failed: ' . $res->get_error_message();
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		return ( $code >= 200 && $code < 300 ? 'ok ' : 'failed ' ) . $code;
	}

	/**
	 * Redirect address with field values filled in.
	 *
	 * @param string $to      Address.
	 * @param array  $entries Entries.
	 * @return string
	 */
	private static function redirect_url( $to, $entries ) {
		$to = trim( $to );
		if ( '' === $to ) {
			return '';
		}
		$url = self::shortcodes(
			$to,
			self::mask( $entries ),
			array( 'name' => '' ),
			array(),
			'url'
		);
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		return $url;
	}
}
