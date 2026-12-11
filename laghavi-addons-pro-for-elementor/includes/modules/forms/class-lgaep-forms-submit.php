<?php
/**
 * Handle a sent form: rate limit, spam checks, server-side validation, uploads, then the actions.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Submit handler.
 */
class LGAEP_Forms_Submit {

	/**
	 * REST callback.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle( $request ) {
		if ( ! LGAEP_Forms::rate_ok() ) {
			return self::reply(
				array(
					'success' => false,
					'message' => __( 'Too many attempts. Please wait a while and try again.', 'laghavi-addons-pro-for-elementor' ),
				),
				429
			);
		}
		$config = LGAEP_Forms::load_form( (int) $request->get_param( 'lgaep_post' ), (string) $request->get_param( 'lgaep_form' ) );
		if ( is_wp_error( $config ) ) {
			return $config;
		}
		$msgs = $config['messages'];
		$raw  = $request->get_param( 'form_fields' );
		$raw  = is_array( $raw ) ? $raw : array(); // The REST server already unslashed the body.

		// Spam traps: answer as if all went well, but do nothing.
		$trap = (string) $request->get_param( 'lgaep_hp' );
		foreach ( $config['fields'] as $f ) {
			if ( 'honeypot' === $f['type'] && ! empty( $raw[ $f['id'] ] ) ) {
				$trap = 'x';
			}
		}
		if ( '' !== $trap ) {
			return self::reply(
				array(
					'success' => true,
					'message' => $msgs['success'],
				)
			);
		}

		$captcha = self::check_captcha( $config['captcha'], $request );
		if ( is_wp_error( $captcha ) ) {
			return self::reply(
				array(
					'success' => false,
					'message' => $captcha->get_error_message(),
				),
				403
			);
		}

		$files  = $request->get_file_params();
		$result = self::validate( $config, $raw, is_array( $files ) ? $files : array() );
		if ( $result['errors'] ) {
			return self::reply(
				array(
					'success' => false,
					'message' => __( 'Please correct the marked fields.', 'laghavi-addons-pro-for-elementor' ),
					'errors'  => $result['errors'],
				),
				400
			);
		}

		$entries = self::store_uploads( $result['entries'], $result['uploads'] );
		if ( is_wp_error( $entries ) ) {
			return self::reply(
				array(
					'success' => false,
					'message' => $msgs['error'],
				),
				500
			);
		}

		$page = esc_url_raw( (string) $request->get_param( 'lgaep_page' ) );
		if ( '' === $page || wp_parse_url( $page, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			$page = (string) get_permalink( $config['post_id'] );
		}
		$ua   = (string) $request->get_header( 'user_agent' );
		$meta = array(
			'page_url'   => $page,
			'page_title' => get_the_title( $config['post_id'] ),
			'user_agent' => LGAEP_Forms::setting( 'store_ip' ) ? substr( sanitize_text_field( $ua ), 0, 255 ) : '',
			'widget'     => $config['widget'],
		);
		$done = LGAEP_Forms_Actions::run( $config, $entries, $meta );

		$out = array(
			'success' => '' === $done['error'],
			'message' => '' === $done['error'] ? $msgs['success'] : $done['error'],
		);
		if ( '' !== $done['redirect'] ) {
			$out['redirect'] = $done['redirect'];
		}
		if ( $done['popup'] ) {
			$out['popup'] = $done['popup'];
		}
		/**
		 * Fires after a Laghavi form was sent and its actions ran.
		 *
		 * @param array $config  Form config.
		 * @param array $entries Entries.
		 * @param array $done    Action results.
		 */
		do_action( 'lgaep_form_sent', $config, $entries, $done );
		return self::reply( $out, '' === $done['error'] ? 200 : 502 );
	}

	/**
	 * JSON reply.
	 *
	 * @param array $data   Data.
	 * @param int   $status HTTP status.
	 * @return WP_REST_Response
	 */
	private static function reply( $data, $status = 200 ) {
		$r = new WP_REST_Response( $data, $status );
		$r->header( 'Cache-Control', 'no-store' );
		return $r;
	}

	/**
	 * Verify reCAPTCHA v3 or Turnstile with the site owner's secret key.
	 *
	 * @param string          $type    recaptcha|turnstile|none.
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	private static function check_captcha( $type, $request ) {
		if ( 'none' === $type || ! LGAEP_Forms::captcha_ready( $type ) ) {
			return true;
		}
		$fail  = new WP_Error( 'lgaep_captcha', __( 'The spam check failed. Please reload the page and try again.', 'laghavi-addons-pro-for-elementor' ) );
		$token = 'recaptcha' === $type ? (string) $request->get_param( 'lgaep_captcha' ) : (string) $request->get_param( 'cf-turnstile-response' );
		$token = sanitize_text_field( $token );
		if ( '' === $token ) {
			return $fail;
		}
		$url  = 'recaptcha' === $type ? 'https://www.google.com/recaptcha/api/siteverify' : 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
		$body = array(
			'secret'   => 'recaptcha' === $type ? LGAEP_Forms::setting( 'rc_secret' ) : LGAEP_Forms::setting( 'ts_secret' ),
			'response' => $token,
		);
		$ip   = LGAEP_Forms::client_ip();
		if ( '' !== $ip ) {
			$body['remoteip'] = $ip;
		}
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 10,
				'body'    => $body,
			)
		);
		if ( is_wp_error( $res ) ) {
			return $fail;
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $json ) || empty( $json['success'] ) ) {
			return $fail;
		}
		if ( 'recaptcha' === $type ) {
			$min = (float) LGAEP_Forms::setting( 'rc_score' );
			if ( ( isset( $json['score'] ) && (float) $json['score'] < $min ) || ( isset( $json['action'] ) && 'lgaep_form' !== $json['action'] ) ) {
				return $fail;
			}
		}
		return true;
	}

	/**
	 * Check every field again on the server.
	 *
	 * @param array $config Form config.
	 * @param array $raw    Posted values (unslashed).
	 * @param array $files  $_FILES-like array.
	 * @return array errors (field ID => message), entries, uploads (field ID => list of files).
	 */
	public static function validate( $config, $raw, $files ) {
		$m       = $config['messages'];
		$errors  = array();
		$entries = array();
		$uploads = array();
		foreach ( $config['fields'] as $f ) {
			$type = $f['type'];
			if ( in_array( $type, array( 'step', 'html', 'honeypot' ), true ) ) {
				continue;
			}
			$id    = $f['id'];
			$in    = isset( $raw[ $id ] ) ? $raw[ $id ] : '';
			$value = '';
			$err   = '';
			switch ( $type ) {
				case 'checkbox':
				case 'select':
					$list = is_array( $in ) ? $in : ( '' === $in ? array() : array( $in ) );
					$list = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', array_filter( $list, 'is_scalar' ) ) ), 'strlen' ) );
					if ( 'select' === $type && ! $f['multiple'] ) {
						$list = array_slice( $list, 0, 1 );
					}
					foreach ( $list as $v ) {
						if ( ! isset( $f['options'][ $v ] ) ) {
							$err = $m['invalid'];
						}
					}
					$value = implode( ', ', $list );
					break;
				case 'radio':
					$value = is_scalar( $in ) ? sanitize_text_field( (string) $in ) : '';
					if ( '' !== $value && ! isset( $f['options'][ $value ] ) ) {
						$err = $m['invalid'];
					}
					break;
				case 'acceptance':
					$value = is_scalar( $in ) && 'yes' === (string) $in ? 'yes' : '';
					break;
				case 'textarea':
					$value = is_scalar( $in ) ? mb_substr( sanitize_textarea_field( (string) $in ), 0, 5000 ) : '';
					break;
				case 'upload':
					$list = self::file_list( $files, 'lgaep_file_' . $id );
					$max  = min( $f['file_size'] * MB_IN_BYTES, wp_max_upload_size() );
					if ( count( $list ) > ( $f['multiple'] ? $f['file_count'] : 1 ) ) {
						$err = __( 'Too many files.', 'laghavi-addons-pro-for-elementor' );
					}
					foreach ( $list as $file ) {
						if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
							$err = $m['error'];
							break;
						}
						if ( (int) $file['size'] > $max ) {
							$err = __( 'This file is too large.', 'laghavi-addons-pro-for-elementor' );
							break;
						}
						$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
						$ext   = strtolower( (string) pathinfo( $file['name'], PATHINFO_EXTENSION ) );
						if ( ! in_array( $ext, $f['file_types'], true ) || empty( $check['ext'] ) || ! in_array( strtolower( $check['ext'] ), $f['file_types'], true ) ) {
							$err = __( 'This file type is not allowed.', 'laghavi-addons-pro-for-elementor' );
							break;
						}
					}
					if ( ! $err ) {
						$uploads[ $id ] = $list;
					}
					$value = implode( ', ', wp_list_pluck( $list, 'name' ) );
					break;
				default:
					$value = is_scalar( $in ) ? sanitize_text_field( (string) $in ) : '';
					$value = mb_substr( $value, 0, 'hidden' === $type ? 1000 : 500 );
					if ( '' !== $value ) {
						$err = self::check_format( $f, $value, $m );
					}
			}
			if ( '' === $err && $f['required'] && '' === $value ) {
				$err = $m['required'];
			}
			if ( '' !== $err ) {
				$errors[ $id ] = $err;
			}
			$entries[] = array(
				'id'    => $id,
				'label' => self::label( $f ),
				'type'  => $type,
				'value' => $value,
			);
		}
		return array(
			'errors'  => $errors,
			'entries' => $entries,
			'uploads' => $uploads,
		);
	}

	/**
	 * Name of a field in emails and saved entries.
	 *
	 * @param array $f Field.
	 * @return string
	 */
	private static function label( $f ) {
		if ( '' !== $f['label'] ) {
			return $f['label'];
		}
		if ( '' !== $f['placeholder'] ) {
			return $f['placeholder'];
		}
		if ( 'acceptance' === $f['type'] && '' !== trim( wp_strip_all_tags( $f['text'] ) ) ) {
			return wp_html_excerpt( wp_strip_all_tags( $f['text'] ), 60, '…' );
		}
		return $f['id'];
	}

	/**
	 * Format checks for single-line fields.
	 *
	 * @param array  $f     Field.
	 * @param string $value Value.
	 * @param array  $m     Messages.
	 * @return string Error or ''.
	 */
	private static function check_format( $f, $value, $m ) {
		switch ( $f['type'] ) {
			case 'email':
				return is_email( $value ) ? '' : __( 'Please enter a valid email address.', 'laghavi-addons-pro-for-elementor' );
			case 'url':
				$scheme = wp_parse_url( $value, PHP_URL_SCHEME );
				return filter_var( $value, FILTER_VALIDATE_URL ) && in_array( $scheme, array( 'http', 'https' ), true ) ? '' : __( 'Please enter a full web address, starting with https://', 'laghavi-addons-pro-for-elementor' );
			case 'tel':
				return preg_match( '/^[0-9+()\-.\s]{5,30}$/', $value ) && preg_match( '/[0-9].*[0-9].*[0-9]/', $value ) ? '' : __( 'Please enter a valid phone number.', 'laghavi-addons-pro-for-elementor' );
			case 'number':
				if ( ! is_numeric( $value ) || ( '' !== $f['min'] && (float) $value < (float) $f['min'] ) || ( '' !== $f['max'] && (float) $value > (float) $f['max'] ) ) {
					return __( 'Please enter a number in the allowed range.', 'laghavi-addons-pro-for-elementor' );
				}
				return '';
			case 'date':
				$d = DateTime::createFromFormat( '!Y-m-d', $value );
				if ( ! $d || $d->format( 'Y-m-d' ) !== $value || ( '' !== $f['min'] && $value < $f['min'] ) || ( '' !== $f['max'] && $value > $f['max'] ) ) {
					return $m['invalid'];
				}
				return '';
			case 'time':
				return preg_match( '/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $value ) ? '' : $m['invalid'];
		}
		return '';
	}

	/**
	 * Files of one input as a flat list.
	 *
	 * @param array  $files $_FILES-like array.
	 * @param string $key   Input name.
	 * @return array
	 */
	private static function file_list( $files, $key ) {
		if ( empty( $files[ $key ] ) || ! isset( $files[ $key ]['name'] ) ) {
			return array();
		}
		$in  = $files[ $key ];
		$out = array();
		if ( is_array( $in['name'] ) ) {
			foreach ( array_keys( $in['name'] ) as $i ) {
				if ( '' === (string) $in['name'][ $i ] && UPLOAD_ERR_NO_FILE === (int) $in['error'][ $i ] ) {
					continue;
				}
				$out[] = array(
					'name'     => sanitize_file_name( (string) $in['name'][ $i ] ),
					'tmp_name' => (string) $in['tmp_name'][ $i ],
					'size'     => (int) $in['size'][ $i ],
					'error'    => (int) $in['error'][ $i ],
					'type'     => (string) $in['type'][ $i ],
				);
			}
		} elseif ( '' !== (string) $in['name'] || UPLOAD_ERR_NO_FILE !== (int) $in['error'] ) {
			$out[] = array(
				'name'     => sanitize_file_name( (string) $in['name'] ),
				'tmp_name' => (string) $in['tmp_name'],
				'size'     => (int) $in['size'],
				'error'    => (int) $in['error'],
				'type'     => (string) $in['type'],
			);
		}
		return $out;
	}

	/**
	 * Current upload folder, for wp_handle_upload().
	 *
	 * @var string
	 */
	private static $dir = '';

	/**
	 * Point uploads at the private folder.
	 *
	 * @param array $up Upload dir.
	 * @return array
	 */
	public static function filter_upload_dir( $up ) {
		$up['path']   = self::$dir;
		$up['subdir'] = '/' . LGAEP_Forms::UPLOAD_DIR;
		$up['url']    = trailingslashit( $up['baseurl'] ) . LGAEP_Forms::UPLOAD_DIR;
		return $up;
	}

	/**
	 * Random, unguessable stored file name (the original name is kept in the entry).
	 *
	 * @param string $dir  Folder.
	 * @param string $name Name.
	 * @param string $ext  Extension with dot.
	 * @return string
	 */
	public static function random_name( $dir, $name, $ext ) {
		unset( $dir, $name );
		return strtolower( wp_generate_password( 24, false, false ) ) . strtolower( $ext );
	}

	/**
	 * Move checked uploads into the private folder.
	 *
	 * @param array $entries Entries.
	 * @param array $uploads Field ID => files.
	 * @return array|WP_Error Entries with 'files'.
	 */
	private static function store_uploads( $entries, $uploads ) {
		if ( ! $uploads ) {
			return $entries;
		}
		$dir = LGAEP_Forms::upload_dir();
		if ( '' === $dir['path'] ) {
			return new WP_Error( 'lgaep_upload_dir', 'Upload folder' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		self::$dir = $dir['path'];
		add_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
		$stored = array();
		$failed = false;
		foreach ( $uploads as $id => $list ) {
			foreach ( $list as $file ) {
				$res = wp_handle_upload(
					$file,
					array(
						'test_form'                => false,
						'action'                   => 'lgaep_form_upload',
						'unique_filename_callback' => array( __CLASS__, 'random_name' ),
					)
				);
				if ( empty( $res['file'] ) || ! empty( $res['error'] ) ) {
					$failed = true;
					break 2;
				}
				$stored[ $id ][] = array(
					'file' => basename( $res['file'] ),
					'name' => $file['name'],
					'size' => (int) $file['size'],
				);
			}
		}
		remove_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
		if ( $failed ) {
			foreach ( $stored as $list ) {
				LGAEP_Forms::delete_files( wp_list_pluck( $list, 'file' ) );
			}
			return new WP_Error( 'lgaep_upload', 'Upload failed' );
		}
		foreach ( $entries as $i => $e ) {
			if ( isset( $stored[ $e['id'] ] ) ) {
				$entries[ $i ]['files'] = $stored[ $e['id'] ];
			}
		}
		return $entries;
	}
}
