<?php
/**
 * Form checks: a daily test submission to the forms you choose (Contact Form 7 and Elementor Pro). A
 * signed test request stops the real emails (it only records who would have got them), is marked as a
 * test in Aarye and removed from its entries, so tests never count as leads. Also: an alert when a site
 * that normally gets leads gets none for a few days (Aarye entries, or Flamingo for Contact Form 7).
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Form checks.
 */
class TRP_Forms {

	const OPTION  = 'trp_forms';
	const SECRET  = 'trp_forms_secret';
	const QUIET   = 'trp_forms_quiet';
	const HEADER  = 'X-Transara-Form-Test';
	const MAX_AGE = 300;

	/**
	 * Token of the test running in this request ('' = not a test).
	 *
	 * @var string
	 */
	private static $test = '';

	/**
	 * Aarye entries made by this test request.
	 *
	 * @var int[]
	 */
	private static $entries = array();

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'init', array( 'Transara_Settings', 'flush' ), 0 );
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'trp_checks_tabs', array( __CLASS__, 'tab' ), 10 );
		add_action( 'trp_checks_page', array( __CLASS__, 'render' ) );
		add_action( 'init', array( __CLASS__, 'schedule_events' ) );
		add_action( 'trp_forms_daily', array( __CLASS__, 'daily' ) );
		add_action( 'admin_post_trp_forms_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_trp_forms_run', array( __CLASS__, 'handle_run' ) );
		self::detect_test();
	}

	/**
	 * Clear scheduled tasks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'trp_forms_daily' );
	}

	/**
	 * Remove everything.
	 */
	public static function uninstall() {
		foreach ( array( self::OPTION, self::SECRET, self::QUIET ) as $option ) {
			delete_option( $option );
		}
		wp_clear_scheduled_hook( 'trp_forms_daily' );
		self::delete_states();
		$saved = get_option( 'transara_settings' );
		if ( is_array( $saved ) ) {
			unset( $saved['trp_forms_daily'], $saved['trp_forms_quiet_days'] );
			update_option( 'transara_settings', $saved );
		}
	}

	/**
	 * Background events.
	 */
	public static function schedule_events() {
		if ( ! wp_next_scheduled( 'trp_forms_daily' ) ) {
			wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'daily', 'trp_forms_daily' );
		}
	}

	/**
	 * Settings (shown on Checks › Forms).
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		$schema['trp_forms'] = array(
			'title'    => __( 'Forms', 'transara-pro' ),
			'sections' => array(
				'trp_forms' => array(
					'title'       => __( 'Form checks', 'transara-pro' ),
					'description' => __( 'A form can look fine and still lose every message (a broken plugin update, email stopped working, a spam filter that is too strict). Transara sends a test message and tells you when it doesn\'t go through.', 'transara-pro' ),
					'fields'      => array(
						'trp_forms_daily'      => array(
							'type'        => 'checkbox',
							'label'       => __( 'Test the chosen forms once a day', 'transara-pro' ),
							'description' => __( 'No email goes out for a test and it is not saved as a lead.', 'transara-pro' ),
							'default'     => 0,
						),
						'trp_forms_quiet_days' => array(
							'type'    => 'number',
							'label'   => __( 'Alert when no leads arrive for', 'transara-pro' ),
							'unit'    => __( 'days (0 = off). Only for sites that usually get at least one lead a day.', 'transara-pro' ),
							'min'     => 0,
							'max'     => 60,
							'default' => 0,
						),
					),
				),
			),
		);
		return $schema;
	}

	/**
	 * Our tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['forms'] = __( 'Forms', 'transara-pro' );
		return $tabs;
	}

	/*
	 * Signed test requests.
	 */

	/**
	 * The secret used to sign test requests.
	 *
	 * @return string
	 */
	private static function secret() {
		$s = (string) get_option( self::SECRET );
		if ( strlen( $s ) < 32 ) {
			$s = wp_generate_password( 64, false, false );
			update_option( self::SECRET, $s, false );
		}
		return $s;
	}

	/**
	 * A new signed token: "timestamp.signature".
	 *
	 * @return string
	 */
	private static function token() {
		$ts = (string) time();
		return $ts . '.' . hash_hmac( 'sha256', 'trp-form-test|' . $ts . '|' . wp_generate_password( 12, false, false ), self::secret() ) . '.' . self::sign( $ts );
	}

	/**
	 * Signature of a time.
	 *
	 * @param string $ts Time.
	 * @return string
	 */
	private static function sign( $ts ) {
		return hash_hmac( 'sha256', 'trp-form-test|' . $ts, self::secret() );
	}

	/**
	 * Transient key of a test.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	private static function key( $token ) {
		return 'trp_ft_' . substr( md5( $token ), 0, 20 );
	}

	/**
	 * State of a test, read fresh from the database (the test request runs in another process).
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	private static function state( $token ) {
		$name = self::key( $token );
		wp_cache_delete( $name, 'options' );
		$state = get_option( $name );
		return is_array( $state ) && isset( $state['expires'] ) && $state['expires'] > time() ? $state : null;
	}

	/**
	 * Save the state of a test.
	 *
	 * @param string $token Token.
	 * @param array  $state State.
	 */
	private static function save_state( $token, $state ) {
		$state['expires'] = isset( $state['expires'] ) ? $state['expires'] : time() + 10 * MINUTE_IN_SECONDS;
		if ( '' === self::$test ) {
			update_option( self::key( $token ), $state, false );
			return;
		}
		// In the test request: only change the record while the runner still waits for it, never re-create it.
		global $wpdb;
		$wpdb->update( $wpdb->options, array( 'option_value' => maybe_serialize( $state ) ), array( 'option_name' => self::key( $token ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Must not re-create a record the runner already removed.
		wp_cache_delete( self::key( $token ), 'options' );
	}

	/**
	 * Whether this request is one of our signed tests; if so, set up the test hooks.
	 */
	private static function detect_test() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked with an HMAC signature below.
		$raw = isset( $_SERVER['HTTP_X_TRANSARA_FORM_TEST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_TRANSARA_FORM_TEST'] ) ) : '';
		if ( '' === $raw && isset( $_POST['_trp_form_test'] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_POST['_trp_form_test'] ) );
		}
		// phpcs:enable
		if ( '' === $raw || ! preg_match( '/^(\d{10})\.([a-f0-9]{64})\.([a-f0-9]{64})$/', $raw, $m ) ) {
			return;
		}
		if ( abs( time() - (int) $m[1] ) > self::MAX_AGE || ! hash_equals( self::sign( $m[1] ), $m[3] ) ) {
			return;
		}
		// The runner creates the record just before it sends the request. A signed request that arrives
		// late (after the runner gave up) is still a test: its emails are held and its entry removed.
		self::$test = $raw;
		$state      = self::state( $raw );
		if ( $state && 'sent' === $state['state'] ) {
			$state['state'] = 'received';
			self::save_state( $raw, $state );
		}

		// Real emails are not sent: record who would have got them.
		add_filter( 'pre_wp_mail', array( __CLASS__, 'hold_mail' ), PHP_INT_MAX - 2, 2 );
		// Aarye: a test from the team (not a lead), never sent on to Sheets or connections, and removed afterwards.
		add_filter( 'aarye_is_team', '__return_true', 99 );
		add_filter( 'aarye_entry_before_save', array( __CLASS__, 'aarye_before_save' ), 99 );
		add_filter( 'aaryepro_send_entry', '__return_false', 99 );
		add_action( 'aarye_entry_saved', array( __CLASS__, 'aarye_saved' ), 1 );
		// Spam checks the test can't pass (Aarye's security question, captcha add-ons, Contact Form 7's
		// spam filters). The request is signed, so it is ours.
		add_filter( 'aarye_question_for_user', '__return_false', 99 );
		add_filter( 'aarye_refuse_submission', '__return_empty_string', 999 );
		add_filter( 'wpcf7_skip_spam_check', '__return_true', 99 );
		add_action( 'shutdown', array( __CLASS__, 'cleanup' ), 1 );
	}

	/**
	 * Whether this request is a signed form test.
	 *
	 * @return bool
	 */
	public static function is_test() {
		return '' !== self::$test;
	}

	/**
	 * Stop a test email and record it.
	 *
	 * @param null|bool $short Short-circuit value.
	 * @param array     $atts   Email.
	 * @return bool
	 */
	public static function hold_mail( $short, $atts ) {
		$state = self::state( self::$test );
		if ( $state ) {
			$to              = class_exists( 'TRP_Email' ) ? TRP_Email::mask( isset( $atts['to'] ) ? $atts['to'] : '' ) : '';
			$state['mail'][] = '' !== $to ? $to : __( '(no address)', 'transara-pro' );
			self::save_state( self::$test, $state );
		}
		if ( class_exists( 'TRP_Email' ) ) {
			TRP_Email::hold( __( 'Form test: not sent.', 'transara-pro' ) );
		}
		return true;
	}

	/**
	 * Aarye: mark the test entry so nothing sends it on.
	 *
	 * @param array $row Entry.
	 * @return array
	 */
	public static function aarye_before_save( $row ) {
		$row['is_bot']  = 1;
		$row['quality'] = 'team';
		return $row;
	}

	/**
	 * Aarye: remember the entry.
	 *
	 * @param int $id Entry.
	 */
	public static function aarye_saved( $id ) {
		self::$entries[] = (int) $id;
	}

	/**
	 * End of the test request: delete what it created.
	 */
	public static function cleanup() {
		$deleted = 0;
		if ( self::$entries && class_exists( 'AARYE_Entries' ) && method_exists( 'AARYE_Entries', 'delete' ) ) {
			foreach ( self::$entries as $id ) {
				AARYE_Entries::delete( $id );
				++$deleted;
			}
		}
		$deleted += self::delete_flamingo();
		$state    = self::state( self::$test );
		if ( $state ) {
			$state['deleted'] = $deleted;
			self::save_state( self::$test, $state );
		}
	}

	/**
	 * The address used in test messages.
	 *
	 * @return string
	 */
	public static function test_email() {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( 'www.' === substr( $host, 0, 4 ) ) {
			$host = substr( $host, 4 );
		}
		if ( '' === $host || filter_var( $host, FILTER_VALIDATE_IP ) || false === strpos( $host, '.' ) ) {
			$admin = (string) get_option( 'admin_email' );
			$host  = false !== strpos( $admin, '@' ) ? substr( strrchr( $admin, '@' ), 1 ) : 'example.com';
		}
		return 'transara-test@' . $host;
	}

	/**
	 * Delete Aarye entries left by tests (matched by the test address).
	 *
	 * @return int Deleted.
	 */
	private static function delete_aarye_leftovers() {
		if ( ! class_exists( 'AARYE_Entries' ) || ! method_exists( 'AARYE_Entries', 'table' ) || ! method_exists( 'AARYE_Entries', 'delete' ) ) {
			return 0;
		}
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE email = %s', AARYE_Entries::table(), self::test_email() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Aarye's table, live data.
		foreach ( $ids as $id ) {
			AARYE_Entries::delete( (int) $id );
		}
		return count( $ids );
	}

	/**
	 * Delete Flamingo messages from the test address.
	 *
	 * @return int Deleted.
	 */
	private static function delete_flamingo() {
		if ( ! post_type_exists( 'flamingo_inbound' ) ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'flamingo_inbound',
				'post_status'    => 'any',
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'meta_key'       => '_from_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few rows, rare.
				'meta_value'     => self::test_email(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- See above.
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		return count( $ids );
	}

	/*
	 * Forms.
	 */

	/**
	 * Forms found on the site.
	 *
	 * @return array key => [ plugin, title, ... ].
	 */
	public static function forms() {
		$out = array();
		if ( class_exists( 'WPCF7_ContactForm' ) ) {
			foreach ( get_posts(
				array(
					'post_type'      => 'wpcf7_contact_form',
					'posts_per_page' => 50,
					'post_status'    => 'publish',
				)
			) as $p ) {
				$out[ 'cf7:' . $p->ID ] = array(
					'plugin' => 'cf7',
					'label'  => 'Contact Form 7',
					'title'  => $p->post_title,
					'id'     => (int) $p->ID,
				);
			}
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			global $wpdb;
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish' AND pm.meta_value LIKE %s LIMIT 50", '_elementor_data', '%' . $wpdb->esc_like( '"widgetType":"form"' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Finding Elementor forms; admin screen and daily task only.
			foreach ( (array) $rows as $row ) {
				$data = json_decode( (string) $row->meta_value, true );
				foreach ( self::elementor_forms( is_array( $data ) ? $data : array() ) as $widget ) {
					$settings = isset( $widget['settings'] ) ? $widget['settings'] : array();
					$out[ 'elementor:' . (int) $row->post_id . ':' . $widget['id'] ] = array(
						'plugin' => 'elementor',
						'label'  => 'Elementor',
						'title'  => ( ! empty( $settings['form_name'] ) ? $settings['form_name'] : __( 'Form', 'transara-pro' ) ) . ' — ' . get_the_title( (int) $row->post_id ),
						'post'   => (int) $row->post_id,
						'widget' => (string) $widget['id'],
						'fields' => isset( $settings['form_fields'] ) && is_array( $settings['form_fields'] ) ? $settings['form_fields'] : array(),
					);
				}
			}
		}
		/**
		 * Forms that can be tested.
		 *
		 * @param array $forms key => form.
		 */
		return (array) apply_filters( 'trp_forms_detected', $out );
	}

	/**
	 * Elementor form widgets in page data.
	 *
	 * @param array $elements Elements.
	 * @return array
	 */
	private static function elementor_forms( $elements ) {
		$out = array();
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( isset( $el['widgetType'] ) && 'form' === $el['widgetType'] && ! empty( $el['id'] ) ) {
				$out[] = $el;
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$out = array_merge( $out, self::elementor_forms( $el['elements'] ) );
			}
		}
		return $out;
	}

	/**
	 * Saved selection and results.
	 *
	 * @return array selected, results.
	 */
	public static function data() {
		$d = get_option( self::OPTION );
		$d = is_array( $d ) ? $d : array();
		return array_merge(
			array(
				'selected' => array(),
				'results'  => array(),
			),
			$d
		);
	}

	/**
	 * Values for a Contact Form 7 form.
	 *
	 * @param int $id Form.
	 * @return array|WP_Error fields => value.
	 */
	private static function cf7_fields( $id ) {
		$form = WPCF7_ContactForm::get_instance( $id );
		if ( ! $form ) {
			return new WP_Error( 'missing', __( 'The form no longer exists.', 'transara-pro' ) );
		}
		$fields = array(
			'_wpcf7'                => (string) $id,
			'_wpcf7_version'        => defined( 'WPCF7_VERSION' ) ? WPCF7_VERSION : '',
			'_wpcf7_locale'         => get_locale(),
			'_wpcf7_unit_tag'       => 'wpcf7-f' . $id . '-o1',
			'_wpcf7_container_post' => '0',
		);
		foreach ( $form->scan_form_tags() as $tag ) {
			$name = (string) $tag->name;
			$base = (string) $tag->basetype;
			if ( '' === $name || in_array( $base, array( 'submit', 'file' ), true ) ) {
				if ( 'file' === $base && $tag->is_required() ) {
					return new WP_Error( 'file', __( 'This form has a required file upload, which the test can\'t fill in.', 'transara-pro' ) );
				}
				continue;
			}
			$first = isset( $tag->values[0] ) ? (string) $tag->values[0] : '';
			switch ( $base ) {
				case 'email':
					$fields[ $name ] = self::test_email();
					break;
				case 'tel':
					$fields[ $name ] = '5550100';
					break;
				case 'url':
					$fields[ $name ] = home_url( '/' );
					break;
				case 'number':
				case 'range':
					$min             = $tag->get_option( 'min', 'signed_num', true );
					$fields[ $name ] = '' !== (string) $min && false !== $min ? (string) $min : '1';
					break;
				case 'date':
					$fields[ $name ] = gmdate( 'Y-m-d' );
					break;
				case 'textarea':
					$fields[ $name ] = __( 'This is an automatic test from Transara to check that this form works. Please ignore it.', 'transara-pro' );
					break;
				case 'select':
				case 'radio':
					$fields[ $name ] = $first;
					break;
				case 'checkbox':
					$fields[ $name . '[]' ] = $first;
					break;
				case 'acceptance':
					$fields[ $name ] = '1';
					break;
				case 'quiz':
					$raw    = isset( $tag->raw_values[0] ) ? (string) $tag->raw_values[0] : '1+1=?|2';
					$answer = false !== strpos( $raw, '|' ) ? substr( $raw, strpos( $raw, '|' ) + 1 ) : '2';
					$answer = function_exists( 'wpcf7_canonicalize' ) ? wpcf7_canonicalize( $answer, array( 'strip_separators' => true ) ) : $answer;

					$fields[ $name ]                         = $answer;
					$fields[ '_wpcf7_quiz_answer_' . $name ] = wp_hash( $answer, 'wpcf7_quiz' );
					break;
				case 'captchar':
					return new WP_Error( 'captcha', __( 'This form uses a picture captcha, which the test can\'t answer.', 'transara-pro' ) );
				case 'hidden':
					$fields[ $name ] = $first;
					break;
				default:
					$fields[ $name ] = 'Transara Test';
			}
		}
		return $fields;
	}

	/**
	 * Values for an Elementor Pro form.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function elementor_fields( $form ) {
		$fields = array(
			'action'        => 'elementor_pro_forms_send_form',
			'post_id'       => (string) $form['post'],
			'form_id'       => $form['widget'],
			'queried_id'    => (string) $form['post'],
			'referer_title' => get_the_title( $form['post'] ),
		);
		foreach ( $form['fields'] as $f ) {
			$id   = isset( $f['custom_id'] ) ? (string) $f['custom_id'] : '';
			$type = isset( $f['field_type'] ) ? (string) $f['field_type'] : 'text';
			if ( '' === $id || in_array( $type, array( 'honeypot', 'recaptcha', 'recaptcha_v3', 'html', 'step', 'upload' ), true ) ) {
				continue;
			}
			$options = isset( $f['field_options'] ) ? preg_split( '/\r\n|\r|\n/', (string) $f['field_options'] ) : array();
			$first   = $options ? explode( '|', $options[0] ) : array( '' );
			$first   = end( $first );
			$key     = 'form_fields[' . $id . ']';
			switch ( $type ) {
				case 'email':
					$fields[ $key ] = self::test_email();
					break;
				case 'tel':
					$fields[ $key ] = '5550100';
					break;
				case 'url':
					$fields[ $key ] = home_url( '/' );
					break;
				case 'number':
					$fields[ $key ] = isset( $f['field_min'] ) && '' !== (string) $f['field_min'] ? (string) $f['field_min'] : '1';
					break;
				case 'date':
					$fields[ $key ] = gmdate( 'Y-m-d' );
					break;
				case 'time':
					$fields[ $key ] = '10:00';
					break;
				case 'textarea':
					$fields[ $key ] = __( 'This is an automatic test from Transara to check that this form works. Please ignore it.', 'transara-pro' );
					break;
				case 'select':
				case 'radio':
					$fields[ $key ] = (string) $first;
					break;
				case 'checkbox':
					$fields[ $key . '[]' ] = (string) $first;
					break;
				case 'acceptance':
					$fields[ $key ] = 'on';
					break;
				case 'hidden':
					$fields[ $key ] = isset( $f['field_value'] ) ? (string) $f['field_value'] : '';
					break;
				default:
					$fields[ $key ] = 'Transara Test';
			}
		}
		return $fields;
	}

	/**
	 * A multipart/form-data body.
	 *
	 * @param array  $fields   name => value.
	 * @param string $boundary Boundary.
	 * @return string
	 */
	private static function multipart( $fields, $boundary ) {
		$body = '';
		foreach ( $fields as $name => $value ) {
			$body .= '--' . $boundary . "\r\nContent-Disposition: form-data; name=\"" . str_replace( array( '"', "\r", "\n" ), '', (string) $name ) . "\"\r\n\r\n" . $value . "\r\n";
		}
		return $body . '--' . $boundary . "--\r\n";
	}

	/**
	 * Test one form.
	 *
	 * @param string $key  Form key.
	 * @param array  $form Form.
	 * @return array time, ok, message, mail, ms, deleted.
	 */
	public static function run_form( $key, $form ) {
		$token = self::token();
		self::save_state(
			$token,
			array(
				'state'   => 'sent',
				'mail'    => array(),
				'deleted' => 0,
			)
		);
		$args   = array(
			'timeout'   => 30,
			'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter for requests to the own site.
			'headers'   => array(
				self::HEADER => $token,
				'User-Agent' => 'Mozilla/5.0 (compatible; Transara-Form-Test/' . TRP_VERSION . ')',
			),
		);
		$result = array(
			'time'    => time(),
			'ok'      => false,
			'message' => '',
			'mail'    => array(),
			'ms'      => 0,
			'deleted' => 0,
		);
		if ( 'cf7' === $form['plugin'] ) {
			$fields = self::cf7_fields( $form['id'] );
			if ( is_wp_error( $fields ) ) {
				$result['message'] = $fields->get_error_message();
				return $result;
			}
			$boundary                        = 'trp' . wp_generate_password( 24, false, false );
			$args['headers']['Content-Type'] = 'multipart/form-data; boundary=' . $boundary;
			$args['body']                    = self::multipart( $fields, $boundary );
			$url                             = rest_url( 'contact-form-7/v1/contact-forms/' . (int) $form['id'] . '/feedback' );
		} elseif ( 'elementor' === $form['plugin'] ) {
			$args['body'] = array_merge( self::elementor_fields( $form ), array( '_trp_form_test' => $token ) );
			$url          = admin_url( 'admin-ajax.php' );
		} else {
			$result['message'] = __( 'This kind of form can\'t be tested.', 'transara-pro' );
			return $result;
		}
		$start        = microtime( true );
		$res          = wp_remote_post( $url, $args );
		$result['ms'] = (int) round( ( microtime( true ) - $start ) * 1000 );
		$state        = self::state( $token );
		delete_option( self::key( $token ) );
		$state             = is_array( $state ) ? $state : array();
		$result['mail']    = isset( $state['mail'] ) ? array_values( array_unique( (array) $state['mail'] ) ) : array();
		$result['deleted'] = ( isset( $state['deleted'] ) ? (int) $state['deleted'] : 0 ) + self::delete_aarye_leftovers();

		if ( is_wp_error( $res ) ) {
			/* translators: %s: error */
			$result['message'] = sprintf( __( 'The form could not be reached: %s', 'transara-pro' ), $res->get_error_message() );
			return $result;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$json = is_array( $json ) ? $json : array();
		if ( empty( $state['state'] ) || 'received' !== $state['state'] ) {
			$result['message'] = __( 'The test was not recognised by the site (a cache or firewall in front of it may have changed the request).', 'transara-pro' );
			return $result;
		}
		if ( 'cf7' === $form['plugin'] ) {
			$status  = isset( $json['status'] ) ? (string) $json['status'] : '';
			$success = 'mail_sent' === $status;
			$msg     = isset( $json['message'] ) ? wp_strip_all_tags( (string) $json['message'] ) : '';
			if ( ! $success ) {
				$why    = array(
					'validation_failed'  => __( 'The form said some fields are wrong', 'transara-pro' ),
					'mail_failed'        => __( 'The form could not send its email', 'transara-pro' ),
					'spam'               => __( 'The message was treated as spam', 'transara-pro' ),
					'acceptance_missing' => __( 'A consent box was not accepted', 'transara-pro' ),
					'aborted'            => __( 'Another plugin stopped the message', 'transara-pro' ),
				);
				$detail = isset( $why[ $status ] ) ? $why[ $status ] : sprintf( /* translators: 1: status code, 2: status */ __( 'Unexpected answer (status %1$d, %2$s)', 'transara-pro' ), $code, '' !== $status ? $status : ( isset( $json['code'] ) ? (string) $json['code'] : '?' ) );
				if ( ! empty( $json['invalid_fields'] ) ) {
					$detail .= ' (' . implode( ', ', wp_list_pluck( (array) $json['invalid_fields'], 'field' ) ) . ')';
				}
				$result['message'] = $detail . ( '' !== $msg ? ': ' . $msg : '' );
				return $result;
			}
		} else {
			$success = ! empty( $json['success'] );
			if ( ! $success ) {
				$msg               = isset( $json['data']['message'] ) ? wp_strip_all_tags( (string) $json['data']['message'] ) : '';
				$result['message'] = sprintf( /* translators: %d: status code */ __( 'The form did not accept the message (status %d)', 'transara-pro' ), $code ) . ( '' !== $msg ? ': ' . $msg : '' );
				return $result;
			}
		}
		if ( ! $result['mail'] ) {
			$result['message'] = __( 'The form said "sent", but it never tried to send an email. Check the form\'s email settings.', 'transara-pro' );
			return $result;
		}
		$result['ok'] = true;
		/* translators: %s: masked addresses */
		$result['message'] = sprintf( __( 'Works. It would have emailed: %s', 'transara-pro' ), implode( '; ', $result['mail'] ) );
		return $result;
	}

	/**
	 * Test the chosen forms, save the results and alert on failures.
	 *
	 * @param bool $alert Send alerts.
	 * @return array key => result.
	 */
	public static function run( $alert = true ) {
		$data  = self::data();
		$forms = self::forms();
		$fail  = array();
		$fixed = array();
		$out   = array();
		foreach ( $data['selected'] as $key ) {
			if ( ! isset( $forms[ $key ] ) ) {
				continue;
			}
			$before      = isset( $data['results'][ $key ] ) ? $data['results'][ $key ] : null;
			$r           = self::run_form( $key, $forms[ $key ] );
			$r['title']  = $forms[ $key ]['title'];
			$out[ $key ] = $r;
			if ( ! $r['ok'] ) {
				$fail[] = $forms[ $key ]['label'] . ' "' . $forms[ $key ]['title'] . '": ' . $r['message'];
			} elseif ( $before && empty( $before['ok'] ) ) {
				$fixed[] = $forms[ $key ]['label'] . ' "' . $forms[ $key ]['title'] . '"';
			}
		}
		$data['results'] = array_merge( array_intersect_key( $data['results'], $forms ), $out );
		update_option( self::OPTION, $data, false );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		if ( $alert && $fail ) {
			Transara_Alerts::send(
				'form_test_failed',
				/* translators: %s: site name */
				sprintf( __( 'A form is not working on %s', 'transara-pro' ), $site ),
				array_merge( array( __( 'Transara sent a test message and it did not go through. Visitors using this form may not reach you.', 'transara-pro' ) ), $fail ),
				array( 'failures' => $fail )
			);
		}
		if ( $alert && $fixed ) {
			Transara_Alerts::send(
				'form_test_ok',
				/* translators: %s: site name */
				sprintf( __( 'Form working again on %s', 'transara-pro' ), $site ),
				array_merge( array( __( 'These forms work again:', 'transara-pro' ) ), $fixed ),
				array( 'forms' => $fixed )
			);
		}
		return $out;
	}

	/*
	 * No leads lately.
	 */

	/**
	 * Lead times: last lead and the number of leads in a window.
	 *
	 * @param int $from Unix time.
	 * @param int $to   Unix time.
	 * @return array|null source, last, count (null = no lead source).
	 */
	public static function leads( $from, $to ) {
		global $wpdb;
		$f = gmdate( 'Y-m-d H:i:s', $from );
		$t = gmdate( 'Y-m-d H:i:s', $to );
		if ( class_exists( 'AARYE_Entries' ) && method_exists( 'AARYE_Entries', 'table' ) ) {
			$table = AARYE_Entries::table();
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Aarye's table, live data, once a day.
			$last  = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(created_at) FROM %i WHERE is_bot = 0 AND status <> 'spam' AND quality <> 'team'", $table ) );
			$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE is_bot = 0 AND status <> 'spam' AND quality <> 'team' AND created_at >= %s AND created_at < %s", $table, $f, $t ) );
			// phpcs:enable
			return array(
				'source' => 'Aarye',
				'last'   => $last ? (int) strtotime( $last . ' UTC' ) : 0,
				'count'  => (int) $count,
			);
		}
		if ( post_type_exists( 'flamingo_inbound' ) ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Counting Flamingo messages, once a day.
			$last  = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(post_date_gmt) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'", 'flamingo_inbound' ) );
			$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' AND post_date_gmt >= %s AND post_date_gmt < %s", 'flamingo_inbound', $f, $t ) );
			// phpcs:enable
			return array(
				'source' => 'Flamingo',
				'last'   => $last ? (int) strtotime( $last . ' UTC' ) : 0,
				'count'  => (int) $count,
			);
		}
		return null;
	}

	/**
	 * Alert when a site that usually gets leads got none for the set number of days.
	 *
	 * @return string What happened.
	 */
	public static function check_quiet() {
		$days = (int) Transara_Settings::get( 'trp_forms_quiet_days' );
		if ( $days < 1 ) {
			return 'off';
		}
		$quiet_from = time() - $days * DAY_IN_SECONDS;
		$before     = self::leads( $quiet_from - 30 * DAY_IN_SECONDS, $quiet_from );
		if ( null === $before ) {
			return 'no-source';
		}
		if ( ! $before['last'] || $before['last'] >= $quiet_from ) {
			delete_option( self::QUIET );
			return 'fine';
		}
		if ( $before['count'] < 30 ) {
			return 'too-few';
		}
		if ( (int) get_option( self::QUIET ) === $before['last'] ) {
			return 'already';
		}
		update_option( self::QUIET, $before['last'], false );
		Transara_Alerts::send(
			'no_leads',
			/* translators: %s: site name */
			sprintf( __( 'No new leads on %s', 'transara-pro' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			array(
				/* translators: 1: time, 2: source */
				sprintf( __( 'The last lead arrived %1$s ago (%2$s).', 'transara-pro' ), human_time_diff( $before['last'] ), $before['source'] ),
				/* translators: %s: number */
				sprintf( __( 'Before that you got about %s a day.', 'transara-pro' ), number_format_i18n( $before['count'] / 30, 1 ) ),
				__( 'Check that your forms work (try one yourself), and that ads or tracking are still running.', 'transara-pro' ),
			),
			array(
				'last_lead' => gmdate( 'c', $before['last'] ),
				'per_day'   => round( $before['count'] / 30, 1 ),
				'source'    => $before['source'],
			)
		);
		return 'alerted';
	}

	/**
	 * Remove records of tests that never finished.
	 */
	private static function delete_states() {
		global $wpdb;
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'trp_ft_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Finding our own leftover options.
		foreach ( $names as $name ) {
			delete_option( $name );
		}
	}

	/**
	 * Daily task.
	 */
	public static function daily() {
		self::delete_states();
		if ( Transara_Settings::on( 'trp_forms_daily' ) ) {
			self::run();
		}
		self::check_quiet();
	}

	/*
	 * Admin.
	 */

	/**
	 * Admin action: save the chosen forms.
	 */
	public static function handle_save() {
		check_admin_referer( 'trp_forms_save' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		$posted           = isset( $_POST['trp_forms'] ) && is_array( $_POST['trp_forms'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['trp_forms'] ) ) : array();
		$data             = self::data();
		$data['selected'] = array_values( array_intersect( $posted, array_keys( self::forms() ) ) );
		update_option( self::OPTION, $data, false );
		Transara_Admin::flash( __( 'Saved.', 'transara-pro' ) );
		Transara_Admin::back();
	}

	/**
	 * Admin action: test now.
	 */
	public static function handle_run() {
		check_admin_referer( 'trp_forms_run' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		$data = self::data();
		if ( ! $data['selected'] ) {
			Transara_Admin::flash( __( 'Choose at least one form first.', 'transara-pro' ), 'warning' );
			Transara_Admin::back();
		}
		$res = self::run( false );
		$bad = count(
			array_filter(
				$res,
				static function ( $r ) {
					return ! $r['ok'];
				}
			)
		);
		Transara_Admin::flash( $bad ? sprintf( /* translators: %d: number */ _n( '%d form failed the test. See below.', '%d forms failed the test. See below.', $bad, 'transara-pro' ), $bad ) : __( 'All chosen forms work.', 'transara-pro' ), $bad ? 'error' : 'success' );
		Transara_Admin::back();
	}

	/**
	 * The Forms tab.
	 *
	 * @param string $tab Tab.
	 */
	public static function render( $tab ) {
		if ( 'forms' !== $tab ) {
			return;
		}
		$forms = self::forms();
		$data  = self::data();
		echo '<section class="transara-card"><h2>' . esc_html__( 'Forms on your site', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'trp_forms_run', __( 'Test now', 'transara-pro' ), 'secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		/* translators: %s: email address */
		echo '<p class="transara-card__lead">' . esc_html( sprintf( __( 'Choose the forms to test. The test fills in every field (with the address %s), sends it like a visitor would and checks the form tried to email you. No email is actually sent, and the test is removed from Aarye\'s leads.', 'transara-pro' ), self::test_email() ) ) . '</p>';
		if ( ! $forms ) {
			echo '<p>' . esc_html__( 'No Contact Form 7 or Elementor Pro forms found.', 'transara-pro' ) . '</p></section>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_forms_save" />';
			wp_nonce_field( 'trp_forms_save' );
			echo '<table class="transara-table"><thead><tr><th style="width:30px"></th><th>' . esc_html__( 'Form', 'transara-pro' ) . '</th><th>' . esc_html__( 'Last test', 'transara-pro' ) . '</th><th>' . esc_html__( 'Result', 'transara-pro' ) . '</th></tr></thead><tbody>';
			foreach ( $forms as $key => $f ) {
				$r  = isset( $data['results'][ $key ] ) ? $data['results'][ $key ] : null;
				$id = 'trp-form-' . md5( $key );
				echo '<tr><td><input type="checkbox" id="' . esc_attr( $id ) . '" name="trp_forms[]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $data['selected'], true ), true, false ) . ' /></td>';
				echo '<td><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $f['title'] ) . '</strong></label><br /><span class="description">' . esc_html( $f['label'] ) . '</span></td>';
				if ( $r ) {
					echo '<td>' . esc_html( sprintf( /* translators: %s: time */ __( '%s ago', 'transara-pro' ), human_time_diff( (int) $r['time'] ) ) ) . '<br /><span class="description">' . esc_html( number_format_i18n( (int) $r['ms'] ) . ' ms' ) . '</span></td>';
					echo '<td>' . TRP_Email::pill( $r['ok'] ? 'ok' : 'bad' ) . ' ' . esc_html( $r['message'] ) . ( ! empty( $r['deleted'] ) ? '<br /><span class="description">' . esc_html( sprintf( /* translators: %d: number */ _n( '%d test entry removed from your leads.', '%d test entries removed from your leads.', (int) $r['deleted'], 'transara-pro' ), (int) $r['deleted'] ) ) . '</span>' : '' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
				} else {
					echo '<td>—</td><td>—</td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table><p>';
			submit_button( __( 'Save the chosen forms', 'transara-pro' ), 'primary', 'submit', false );
			echo '</p></form></section>';
		}

		$days = (int) Transara_Settings::get( 'trp_forms_quiet_days' );
		$now  = self::leads( time() - 30 * DAY_IN_SECONDS, time() );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Leads', 'transara-pro' ) . '</h2>';
		if ( null === $now ) {
			echo '<p>' . esc_html__( 'The "no leads lately" alert needs Aarye or Flamingo, which keep a copy of every form message.', 'transara-pro' ) . '</p>';
		} else {
			/* translators: 1: number, 2: source, 3: time */
			echo '<p>' . esc_html( sprintf( __( '%1$s leads in the last 30 days (%2$s). Last lead: %3$s.', 'transara-pro' ), number_format_i18n( $now['count'] ), $now['source'], $now['last'] ? sprintf( /* translators: %s: time */ __( '%s ago', 'transara-pro' ), human_time_diff( $now['last'] ) ) : __( 'none yet', 'transara-pro' ) ) ) . '</p>';
			/* translators: %d: days */
			echo '<p class="description">' . esc_html( $days ? sprintf( _n( 'You are alerted when no lead arrives for %d day.', 'You are alerted when no lead arrives for %d days.', $days, 'transara-pro' ), $days ) : __( 'The "no leads lately" alert is off. Turn it on below.', 'transara-pro' ) ) . '</p>';
		}
		echo '</section>';
		Transara_Admin::settings_form( 'trp_forms' );
	}
}
