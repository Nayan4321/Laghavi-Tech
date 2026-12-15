<?php
/**
 * Submission pipeline: restrictions, spam checks, validation, files, entry, notifications,
 * confirmations, multi-page steps and Save and Continue.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Submit.
 */
class Sabdah_Submit {

	/**
	 * Results of non-AJAX posts for this request, keyed "formId:instance".
	 *
	 * @var array
	 */
	private static $results = array();

	/**
	 * Days a draft is kept.
	 */
	const DRAFT_DAYS = 30;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'handle_post' ), 1 );
		foreach ( array( 'sabdah_submit', 'sabdah_validate_page', 'sabdah_save_draft', 'sabdah_send_draft_link' ) as $action ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, 'ajax_' . substr( $action, 7 ) ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, 'ajax_' . substr( $action, 7 ) ) );
		}
		add_action( 'sabdah_cleanup_drafts', array( __CLASS__, 'cleanup_drafts' ) );
		add_action( 'sabdah_send_notifications', array( __CLASS__, 'send_notifications_cron' ), 10, 1 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * Daily draft cleanup job.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'sabdah_cleanup_drafts' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'sabdah_cleanup_drafts' );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Restrictions
	 * ------------------------------------------------------------------ */

	/**
	 * Why a form can not be used now, or null when it can.
	 *
	 * @param array $form Form.
	 * @return array|null code (inactive|login|pending|expired|limit), message
	 */
	public static function restriction( $form ) {
		$s = $form['settings'];
		if ( empty( $form['is_active'] ) || ! empty( $form['is_trash'] ) ) {
			return array(
				'code'    => 'inactive',
				'message' => ! empty( $form['is_trash'] ) ? __( 'Sabdah: this form is in the trash. Only admins see this note.', 'sabdah-contact-form' ) : __( 'Sabdah: this form is not active. Only admins see this note.', 'sabdah-contact-form' ),
			);
		}
		if ( ! empty( $s['requireLogin'] ) && ! is_user_logged_in() ) {
			return array(
				'code'    => 'login',
				'message' => '' !== trim( (string) $s['requireLoginMessage'] ) ? (string) $s['requireLoginMessage'] : __( 'Please log in to see this form.', 'sabdah-contact-form' ),
			);
		}
		if ( ! empty( $s['scheduleForm'] ) ) {
			$now   = time();
			$start = self::site_time( $s['scheduleStart'] );
			$end   = self::site_time( $s['scheduleEnd'] );
			if ( $start && $now < $start ) {
				return array(
					'code'    => 'pending',
					'message' => '' !== trim( (string) $s['schedulePendingMessage'] ) ? (string) $s['schedulePendingMessage'] : __( 'This form is not open yet. Please come back later.', 'sabdah-contact-form' ),
				);
			}
			if ( $end && $now > $end ) {
				return array(
					'code'    => 'expired',
					'message' => '' !== trim( (string) $s['scheduleMessage'] ) ? (string) $s['scheduleMessage'] : __( 'This form is closed.', 'sabdah-contact-form' ),
				);
			}
		}
		if ( ! empty( $s['limitEntries'] ) && (int) $s['limitEntriesCount'] > 0 ) {
			if ( self::entries_in_period( $form['id'], (string) $s['limitEntriesPeriod'] ) >= (int) $s['limitEntriesCount'] ) {
				return array(
					'code'    => 'limit',
					'message' => '' !== trim( (string) $s['limitEntriesMessage'] ) ? (string) $s['limitEntriesMessage'] : __( 'Sorry, this form does not take more entries.', 'sabdah-contact-form' ),
				);
			}
		}
		return null;
	}

	/**
	 * Site time text ('Y-m-d H:i') to a timestamp.
	 *
	 * @param string $text Text.
	 * @return int 0 when empty or bad.
	 */
	private static function site_time( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return 0;
		}
		try {
			$d = new DateTime( $text, wp_timezone() );
			return $d->getTimestamp();
		} catch ( Exception $e ) {
			return 0;
		}
	}

	/**
	 * Active and spam-free entries in the current period.
	 *
	 * @param int    $form_id Form id.
	 * @param string $period  ''|day|week|month|year.
	 * @return int
	 */
	public static function entries_in_period( $form_id, $period ) {
		$args = array( 'status' => 'active' );
		$now  = new DateTime( 'now', wp_timezone() );
		switch ( $period ) {
			case 'day':
				$args['start_date'] = $now->format( 'Y-m-d' );
				break;
			case 'week':
				$start = (int) get_option( 'start_of_week', 1 );
				$diff  = ( (int) $now->format( 'w' ) - $start + 7 ) % 7;
				$now->modify( '-' . $diff . ' days' );
				$args['start_date'] = $now->format( 'Y-m-d' );
				break;
			case 'month':
				$args['start_date'] = $now->format( 'Y-m-01' );
				break;
			case 'year':
				$args['start_date'] = $now->format( 'Y-01-01' );
				break;
		}
		return Sabdah_Entries::count( $form_id, $args );
	}

	/* ------------------------------------------------------------------ *
	 * Entry points
	 * ------------------------------------------------------------------ */

	/**
	 * Result of a non-AJAX post for a form copy on this page.
	 *
	 * @param int $form_id  Form id.
	 * @param int $instance Instance.
	 * @return array|null
	 */
	public static function result( $form_id, $instance = 1 ) {
		$key = (int) $form_id . ':' . (int) $instance;
		return isset( self::$results[ $key ] ) ? self::$results[ $key ] : null;
	}

	/**
	 * Posted form id ($_POST), 0 when none.
	 *
	 * @return int
	 */
	private static function posted_form_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public form: protected by time token and honeypot (page cache safe).
		return isset( $_POST['sabdah_form_id'] ) ? absint( wp_unslash( $_POST['sabdah_form_id'] ) ) : 0;
	}

	/**
	 * A posted text value.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function post( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public form, see posted_form_id().
		if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public form.
		return sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
	}

	/**
	 * Normal (no JS) post: handled on 'wp' before the page prints.
	 */
	public static function handle_post() {
		if ( wp_doing_ajax() || ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}
		$form_id = self::posted_form_id();
		if ( ! $form_id ) {
			return;
		}
		$instance = max( 1, absint( self::post( 'sabdah_instance' ) ) );
		$action   = self::post( 'sabdah_action' );
		if ( 'send_link' === $action ) {
			$res = self::send_draft_link( $form_id, self::post( 'sabdah_draft_uuid' ), self::post( 'sabdah_email' ) );
			$form = Sabdah_Forms::get( $form_id );
			if ( $form ) {
				self::$results[ $form_id . ':' . $instance ] = array(
					'values'   => array(),
					'errors'   => array(),
					'message'  => '',
					'page'     => 1,
					'save_box' => self::save_box( $form, self::post( 'sabdah_draft_uuid' ), $res ),
				);
			}
			return;
		}
		$result = self::process( $form_id, $action ? $action : 'submit', false );
		if ( ! empty( $result['confirmation'] ) && 'redirect' === $result['confirmation']['type'] && '' !== $result['confirmation']['url'] ) {
			self::redirect( $result['confirmation']['url'] );
		}
		self::$results[ $form_id . ':' . $instance ] = $result;
	}

	/**
	 * Redirect (own site safely; external sites the admin set in a confirmation are allowed, like Gravity).
	 *
	 * @param string $url URL.
	 */
	private static function redirect( $url ) {
		$url  = esc_url_raw( $url );
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host || wp_parse_url( home_url(), PHP_URL_HOST ) === $host ) {
			wp_safe_redirect( $url, 303 );
		} else {
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The admin chose this external URL in the confirmation settings.
			wp_redirect( $url, 303 );
		}
		exit;
	}

	/**
	 * AJAX: submit.
	 */
	public static function ajax_submit() {
		$result = self::process( self::posted_form_id(), 'submit', true );
		self::send_json( $result );
	}

	/**
	 * AJAX: validate one page (Next).
	 */
	public static function ajax_validate_page() {
		$result = self::process( self::posted_form_id(), 'next', true );
		self::send_json( $result );
	}

	/**
	 * AJAX: save a draft.
	 */
	public static function ajax_save_draft() {
		$result = self::process( self::posted_form_id(), 'save', true );
		self::send_json( $result );
	}

	/**
	 * AJAX: email the resume link.
	 */
	public static function ajax_send_draft_link() {
		$form_id = self::posted_form_id();
		$form    = Sabdah_Forms::get( $form_id );
		if ( ! $form ) {
			wp_send_json( array( 'sent' => false, 'message' => __( 'This form does not exist.', 'sabdah-contact-form' ) ), 404 );
		}
		$uuid = sanitize_key( self::post( 'sabdah_draft_uuid' ) );
		$res  = self::send_draft_link( $form_id, $uuid, self::post( 'sabdah_email' ) );
		wp_send_json(
			array(
				'sent'    => $res['sent'],
				'message' => $res['message'],
				'html'    => self::save_box( $form, $uuid, $res ),
			)
		);
	}

	/**
	 * Send the public JSON reply.
	 *
	 * @param array $result Result of process().
	 */
	private static function send_json( $result ) {
		$out = array(
			'is_valid' => ! empty( $result['is_valid'] ),
			'errors'   => isset( $result['errors'] ) ? (object) $result['errors'] : new stdClass(),
			'message'  => isset( $result['message'] ) ? (string) $result['message'] : '',
			'page'     => isset( $result['page'] ) ? (int) $result['page'] : 1,
		);
		if ( ! empty( $result['confirmation'] ) ) {
			$out['confirmation'] = array(
				'type'    => $result['confirmation']['type'],
				'message' => isset( $result['confirmation']['message'] ) ? $result['confirmation']['message'] : '',
				'url'     => isset( $result['confirmation']['url'] ) ? $result['confirmation']['url'] : '',
			);
			if ( 'message' === $result['confirmation']['type'] && ! empty( $result['form'] ) ) {
				$out['confirmation']['html'] = Sabdah_Render::confirmation_inner( $result['form'], $result['confirmation'] );
			}
		}
		if ( isset( $result['save_box'] ) ) {
			$out['save'] = array(
				'uuid' => isset( $result['draft_uuid'] ) ? $result['draft_uuid'] : '',
				'url'  => isset( $result['resume_url'] ) ? $result['resume_url'] : '',
				'html' => $result['save_box'],
			);
		}
		nocache_headers();
		wp_send_json( $out );
	}

	/* ------------------------------------------------------------------ *
	 * Pipeline
	 * ------------------------------------------------------------------ */

	/**
	 * Run a posted form.
	 *
	 * @param int    $form_id Form id.
	 * @param string $action  submit|next|prev|save.
	 * @param bool   $ajax    Called from AJAX.
	 * @return array is_valid, errors, message, page, values, confirmation?, save_box?
	 */
	public static function process( $form_id, $action = 'submit', $ajax = false ) {
		$form = Sabdah_Forms::get( $form_id );
		$out  = array(
			'is_valid' => false,
			'errors'   => array(),
			'message'  => '',
			'page'     => 1,
			'values'   => array(),
		);
		if ( ! $form ) {
			$out['message'] = __( 'This form does not exist.', 'sabdah-contact-form' );
			return $out;
		}
		$out['form'] = $form;
		$block       = self::restriction( $form );
		if ( $block ) {
			$out['message'] = 'inactive' === $block['code'] ? __( 'This form is not available.', 'sabdah-contact-form' ) : wp_strip_all_tags( $block['message'] );
			return $out;
		}

		$pages   = Sabdah_Render::pages( $form );
		$count   = count( $pages );
		$current = max( 1, min( $count, absint( self::post( 'sabdah_page' ) ) ) );
		$values  = self::collect( $form );

		$out['values']     = $values;
		$out['page']       = $current;
		$out['draft_uuid'] = sanitize_key( self::post( 'sabdah_draft' ) );

		if ( 'save' === $action ) {
			return self::save_draft( $form, $values, $current, $out );
		}
		if ( 'prev' === $action ) {
			$out['is_valid'] = true;
			$out['page']     = self::step( $form, $values, $current, -1 );
			return $out;
		}
		if ( 'next' === $action ) {
			$target = self::step( $form, $values, $current, 1 );
			if ( $target <= $count && $target !== $current ) {
				$v               = self::validate( $form, $values, array( $current ) );
				$out['is_valid'] = $v['is_valid'];
				$out['errors']   = $v['errors'];
				$out['message']  = $v['message'];
				$out['page']     = $v['is_valid'] ? $target : $current;
				return $out;
			}
			if ( $ajax ) {
				// Next from the last page via AJAX: only validate.
				$v               = self::validate( $form, $values, array( $current ) );
				$out['is_valid'] = $v['is_valid'];
				$out['errors']   = $v['errors'];
				$out['message']  = $v['message'];
				return $out;
			}
			// Enter key on the last page without JS: submit.
		}

		// Full submission.
		$spam_reasons = array();
		$check        = self::honeypot_and_speed( $form );
		if ( 'abort' === $check ) {
			// Act like it worked, save nothing.
			$out['is_valid']     = true;
			$out['confirmation'] = self::confirmation( $form, array( 'id' => 0, 'form_id' => (int) $form['id'] ) + self::flat_values( $values ), true );
			return $out;
		}
		if ( $check ) {
			$spam_reasons[] = $check;
		}

		$all = array_keys( $pages );
		$v   = self::validate( $form, $values, $all );
		if ( ! $v['is_valid'] ) {
			$out['errors']  = $v['errors'];
			$out['message'] = $v['message'];
			$out['page']    = $v['errors'] ? self::first_error_page( $form, $v['errors'], $current ) : $current;
			return $out;
		}
		if ( ! empty( $v['link_spam'] ) ) {
			$spam_reasons[] = 'links';
		}

		$entry = self::build_entry( $form, $values );
		if ( ! $entry ) {
			$out['message'] = __( 'The form could not be saved. Please try again.', 'sabdah-contact-form' );
			return $out;
		}

		$is_spam = ! empty( $spam_reasons );
		if ( ! $is_spam && ! empty( $form['settings']['akismet'] ) && class_exists( 'Sabdah_Akismet' ) && method_exists( 'Sabdah_Akismet', 'is_spam' )
			&& ( ! class_exists( 'Sabdah_Settings' ) || Sabdah_Settings::get( 'akismet' ) ) ) {
			$is_spam = (bool) Sabdah_Akismet::is_spam( $form, $entry );
			if ( $is_spam ) {
				$spam_reasons[] = 'akismet';
			}
		}
		/**
		 * Filter: is this entry spam.
		 *
		 * @param bool  $is_spam Spam.
		 * @param array $form    Form.
		 * @param array $entry   Entry (not saved yet).
		 */
		$is_spam         = (bool) apply_filters( 'sabdah_entry_is_spam', $is_spam, $form, $entry );
		$entry['status'] = $is_spam ? 'spam' : 'active';

		$entry_id = Sabdah_Entries::add( $entry );
		if ( ! $entry_id ) {
			$out['message'] = __( 'The form could not be saved. Please try again.', 'sabdah-contact-form' );
			return $out;
		}
		$saved = Sabdah_Entries::get( $entry_id );
		$entry = $saved ? $saved : array( 'id' => $entry_id ) + $entry;
		if ( $is_spam && $spam_reasons && class_exists( 'Sabdah_Entries' ) ) {
			/* translators: %s: list of reasons. */
			Sabdah_Entries::add_note( $entry_id, sprintf( __( 'Marked as spam: %s.', 'sabdah-contact-form' ), implode( ', ', array_map( array( __CLASS__, 'reason_label' ), $spam_reasons ) ) ), 'system', 0 );
		}
		self::log( 'Entry ' . $entry_id . ' saved for form ' . $form['id'] . ( $is_spam ? ' (spam)' : '' ) );

		/**
		 * An entry was saved (spam or not).
		 *
		 * @param array $entry Entry.
		 * @param array $form  Form.
		 */
		do_action( 'sabdah_entry_created', $entry, $form );

		$draft = sanitize_key( self::post( 'sabdah_draft' ) );
		if ( $draft ) {
			self::delete_draft( $draft );
		}

		if ( ! $is_spam ) {
			self::notify( $form, $entry );
			/**
			 * After a good (not spam) submission: entry saved and notifications sent.
			 *
			 * @param array $entry Entry.
			 * @param array $form  Form.
			 */
			do_action( 'sabdah_after_submission', $entry, $form );
		} else {
			/**
			 * A spam entry was saved.
			 *
			 * @param array $entry Entry.
			 * @param array $form  Form.
			 */
			do_action( 'sabdah_spam_entry', $entry, $form );
		}

		$out['is_valid']     = true;
		$out['entry_id']     = $entry_id;
		$out['confirmation'] = self::confirmation( $form, $entry, $is_spam );
		return $out;
	}

	/**
	 * Readable spam reason.
	 *
	 * @param string $r Reason key.
	 * @return string
	 */
	public static function reason_label( $r ) {
		$labels = array(
			'honeypot' => __( 'honeypot field was filled', 'sabdah-contact-form' ),
			'speed'    => __( 'sent too fast', 'sabdah-contact-form' ),
			'links'    => __( 'links in text', 'sabdah-contact-form' ),
			'akismet'  => __( 'Akismet', 'sabdah-contact-form' ),
		);
		return isset( $labels[ $r ] ) ? $labels[ $r ] : $r;
	}

	/**
	 * Log through B4's logger when present.
	 *
	 * @param string $msg Message.
	 */
	private static function log( $msg ) {
		if ( class_exists( 'Sabdah_Logger' ) && method_exists( 'Sabdah_Logger', 'log' ) ) {
			Sabdah_Logger::log( $msg );
		}
	}

	/**
	 * Honeypot and speed check.
	 *
	 * @param array $form Form.
	 * @return string '' ok, 'abort', 'honeypot' or 'speed'
	 */
	private static function honeypot_and_speed( $form ) {
		$s = $form['settings'];
		if ( ! empty( $s['honeypot'] ) ) {
			$hp = self::post( Sabdah_Render::honeypot_name( $form['id'] ) );
			if ( '' !== $hp ) {
				return 'abort' === $s['honeypotAction'] ? 'abort' : 'honeypot';
			}
		}
		if ( ! empty( $s['speedCheck'] ) ) {
			$start = Sabdah_Render::read_time_token( $form['id'], self::post( 'sabdah_token' ) );
			$now   = (int) floor( microtime( true ) * 1000 );
			$min   = max( 0, (int) $s['speedThreshold'] );
			if ( ! $start || $start > $now || ( $now - $start ) < $min ) {
				return 'speed';
			}
		}
		return '';
	}

	/**
	 * Read the posted values of every field that holds a value.
	 *
	 * @param array $form Form.
	 * @param bool  $files Include file fields.
	 * @return array field id => raw value
	 */
	public static function collect( $form, $files = true ) {
		$values = array();
		foreach ( (array) $form['fields'] as $field ) {
			$obj = self::field_object( $field );
			if ( ! $obj || ( method_exists( $obj, 'has_input' ) && ! $obj->has_input() ) ) {
				continue;
			}
			if ( ! $files && 'fileupload' === $field['type'] ) {
				continue;
			}
			if ( isset( $field['visibility'] ) && 'administrative' === $field['visibility'] ) {
				continue;
			}
			$values[ (string) $field['id'] ] = $obj->get_value_submission( $field, $form );
		}
		return $values;
	}

	/**
	 * Field type object.
	 *
	 * @param array $field Field.
	 * @return Sabdah_Field|null
	 */
	private static function field_object( $field ) {
		if ( ! is_array( $field ) || empty( $field['type'] ) || ! isset( $field['id'] ) || ! class_exists( 'Sabdah_Fields' ) ) {
			return null;
		}
		if ( in_array( $field['type'], array( 'page', 'section', 'html' ), true ) ) {
			return null;
		}
		return Sabdah_Fields::get( $field['type'] );
	}

	/**
	 * Is a field hidden for this submission (logic, page logic, section logic).
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return bool
	 */
	public static function is_hidden( $field, $form, $values ) {
		return Sabdah_Conditional::field_hidden( $field, $form, $values );
	}

	/**
	 * Next or previous page that is not hidden by logic.
	 *
	 * @param array $form    Form.
	 * @param array $values  Values.
	 * @param int   $current Current page.
	 * @param int   $dir     1 or -1.
	 * @return int Page (count + 1 means "past the last page").
	 */
	public static function step( $form, $values, $current, $dir ) {
		$count = count( Sabdah_Render::pages( $form ) );
		$p     = $current + $dir;
		while ( $p > 1 && $p <= $count && Sabdah_Conditional::page_hidden( $p, $form, $values ) ) {
			$p += $dir;
		}
		return max( 1, min( $count + 1, $p ) );
	}

	/**
	 * First page that has an error.
	 *
	 * @param array $form    Form.
	 * @param array $errors  Errors.
	 * @param int   $current Fallback.
	 * @return int
	 */
	private static function first_error_page( $form, $errors, $current ) {
		$map  = Sabdah_Render::field_pages( $form );
		$page = 0;
		foreach ( array_keys( $errors ) as $fid ) {
			if ( isset( $map[ (int) $fid ] ) && ( ! $page || $map[ (int) $fid ] < $page ) ) {
				$page = $map[ (int) $fid ];
			}
		}
		return $page ? $page : $current;
	}

	/**
	 * Validate visible fields on some pages.
	 *
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @param array $pages  Page numbers to check.
	 * @return array is_valid, errors, message, link_spam
	 */
	public static function validate( $form, $values, $pages ) {
		$errors    = array();
		$link_spam = false;
		$link_mode = isset( $form['settings']['linkCheck'] ) ? $form['settings']['linkCheck'] : 'off';
		$map       = Sabdah_Render::field_pages( $form );
		foreach ( (array) $form['fields'] as $field ) {
			$obj = self::field_object( $field );
			if ( ! $obj ) {
				continue;
			}
			$key = (string) $field['id'];
			if ( ! isset( $map[ (int) $field['id'] ] ) || ! in_array( $map[ (int) $field['id'] ], $pages, true ) ) {
				continue;
			}
			if ( isset( $field['visibility'] ) && 'administrative' === $field['visibility'] ) {
				continue;
			}
			if ( self::is_hidden( $field, $form, $values ) ) {
				continue;
			}
			$value = isset( $values[ $key ] ) ? $values[ $key ] : '';
			$msg   = (string) $obj->validate( $field, $value, $form );
			if ( '' === $msg && ! empty( $field['isRequired'] ) && 'fileupload' !== $field['type'] && self::looks_empty( $value ) ) {
				$msg = isset( $field['errorMessage'] ) && '' !== trim( (string) $field['errorMessage'] ) ? (string) $field['errorMessage'] : __( 'This field is required.', 'sabdah-contact-form' );
			}
			$rule = isset( $field['linkRule'] ) ? (string) $field['linkRule'] : 'allow';
			if ( '' === $msg && 'spam' === $rule && class_exists( 'Sabdah_Fields' ) && method_exists( 'Sabdah_Fields', 'link_spam' ) && Sabdah_Fields::link_spam( $field, $value ) ) {
				$link_spam = true;
			}
			// The form-wide link check only covers fields whose own rule is "allow".
			if ( '' === $msg && in_array( $rule, array( '', 'allow' ), true ) && 'off' !== $link_mode && in_array( $field['type'], array( 'text', 'textarea', 'name', 'address' ), true ) && self::has_link( $value ) ) {
				if ( 'invalid' === $link_mode ) {
					$msg = __( 'Links are not allowed in this field.', 'sabdah-contact-form' );
				} elseif ( 'spam' === $link_mode ) {
					$link_spam = true;
				}
			}
			if ( '' !== $msg ) {
				$errors[ $key ] = $msg;
			}
		}
		$result = array(
			'is_valid' => empty( $errors ),
			'errors'   => $errors,
			'message'  => '',
		);
		/**
		 * Filter the validation result.
		 *
		 * @param array $result is_valid, errors (field id => message), message (form-level text).
		 * @param array $form   Form.
		 * @param array $values Posted values.
		 * @param array $pages  Pages being checked.
		 */
		$result = apply_filters( 'sabdah_validation', $result, $form, $values, $pages );
		$result = is_array( $result ) ? $result : array();
		$errors = isset( $result['errors'] ) && is_array( $result['errors'] ) ? $result['errors'] : array();
		$valid  = isset( $result['is_valid'] ) ? (bool) $result['is_valid'] && empty( $errors ) : empty( $errors );
		$msg    = isset( $result['message'] ) ? (string) $result['message'] : '';
		return array(
			'is_valid'  => $valid,
			'errors'    => $errors,
			'message'   => $valid ? '' : $msg,
			'link_spam' => $link_spam,
		);
	}

	/**
	 * Empty value (string or nested array).
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function looks_empty( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $v ) {
				if ( ! self::looks_empty( $v ) ) {
					return false;
				}
			}
			return true;
		}
		return '' === trim( (string) $value );
	}

	/**
	 * Has a link in it.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function has_link( $value ) {
		$text = is_array( $value ) ? implode( ' ', array_filter( array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) ) : (string) $value;
		if ( class_exists( 'Sabdah_Fields' ) && method_exists( 'Sabdah_Fields', 'has_link' ) ) {
			return (bool) Sabdah_Fields::has_link( $text );
		}
		return (bool) preg_match( '#(https?://|www\.[a-z0-9-]+\.|\[url|<a\s)#i', $text );
	}

	/**
	 * Build the entry array (values sanitized, files saved). Hidden fields are left out.
	 *
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return array|null
	 */
	private static function build_entry( $form, $values ) {
		$s     = $form['settings'];
		$entry = array(
			'form_id'    => (int) $form['id'],
			'status'     => 'active',
			'ip'         => '',
			'user_agent' => '',
			'source_url' => self::source_url(),
			'created_by' => get_current_user_id(),
		);
		if ( empty( $s['preventIP'] ) ) {
			$entry['ip']         = self::ip();
			$entry['user_agent'] = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';
		}
		foreach ( (array) $form['fields'] as $field ) {
			$obj = self::field_object( $field );
			if ( ! $obj ) {
				continue;
			}
			if ( isset( $field['visibility'] ) && 'administrative' === $field['visibility'] ) {
				continue;
			}
			if ( self::is_hidden( $field, $form, $values ) ) {
				continue;
			}
			$key = (string) $field['id'];
			if ( 'fileupload' === $field['type'] ) {
				$value = self::save_files( $field, $form, isset( $values[ $key ] ) ? $values[ $key ] : array() );
				$value = '' === $value ? '' : $obj->sanitize( $field, $value );
			} else {
				$value = $obj->sanitize( $field, isset( $values[ $key ] ) ? $values[ $key ] : '' );
			}
			self::put_value( $entry, $key, $value );
		}
		return $entry;
	}

	/**
	 * Put a sanitized value into the entry (multi-input arrays become '1.3' keys).
	 *
	 * @param array  $entry Entry (by reference).
	 * @param string $key   Field id.
	 * @param mixed  $value Value.
	 */
	private static function put_value( &$entry, $key, $value ) {
		if ( is_array( $value ) ) {
			$keyed = false;
			foreach ( $value as $k => $v ) {
				if ( preg_match( '/^' . preg_quote( $key, '/' ) . '\.\d+$/', (string) $k ) ) {
					$entry[ (string) $k ] = is_array( $v ) ? wp_json_encode( $v ) : (string) $v;
					$keyed                = true;
				}
			}
			if ( ! $keyed && $value ) {
				$entry[ $key ] = wp_json_encode( array_values( $value ) );
			}
			return;
		}
		if ( null !== $value ) {
			$entry[ $key ] = (string) $value;
		}
	}

	/**
	 * Save uploaded files of a field (B2 moves them into the form's upload folder).
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @param mixed $files File list from the field's get_value_submission().
	 * @return array|string URLs, or '' when none.
	 */
	private static function save_files( $field, $form, $files ) {
		if ( ! class_exists( 'Sabdah_Field_Fileupload' ) || ! method_exists( 'Sabdah_Field_Fileupload', 'save_files' ) || ! is_array( $files ) || ! $files ) {
			return '';
		}
		$urls = array_values( array_filter( array_map( 'strval', (array) Sabdah_Field_Fileupload::save_files( $field, $form, $files ) ) ) );
		return $urls ? $urls : '';
	}

	/**
	 * Visitor IP (REMOTE_ADDR; proxies can change it with the 'sabdah_ip' filter).
	 *
	 * @return string
	 */
	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
		/**
		 * Filter the visitor IP saved with entries.
		 *
		 * @param string $ip IP.
		 */
		return (string) apply_filters( 'sabdah_ip', $ip );
	}

	/**
	 * The page the form was sent from (same site only).
	 *
	 * @return string
	 */
	private static function source_url() {
		$url  = esc_url_raw( self::post( 'sabdah_source_url' ) );
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( $url && wp_parse_url( $url, PHP_URL_HOST ) === $home ) {
			return remove_query_arg( 'sabdah_continue', $url );
		}
		$ref = wp_get_referer();
		if ( $ref && wp_parse_url( $ref, PHP_URL_HOST ) === $home ) {
			return remove_query_arg( 'sabdah_continue', $ref );
		}
		return '';
	}

	/**
	 * Flatten values for a pretend entry.
	 *
	 * @param array $values Values.
	 * @return array
	 */
	private static function flat_values( $values ) {
		$out = array();
		foreach ( Sabdah_Conditional::flatten( $values ) as $k => $v ) {
			$out[ (string) $k ] = is_array( $v ) ? wp_json_encode( $v ) : (string) $v;
		}
		return $out;
	}

	/**
	 * Send notifications now or in the background.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 */
	private static function notify( $form, $entry ) {
		if ( ! class_exists( 'Sabdah_Notifications' ) || ! method_exists( 'Sabdah_Notifications', 'send' ) ) {
			return;
		}
		if ( class_exists( 'Sabdah_Settings' ) && Sabdah_Settings::get( 'background_notifications' ) ) {
			wp_schedule_single_event( time(), 'sabdah_send_notifications', array( (int) $entry['id'] ) );
			if ( function_exists( 'spawn_cron' ) ) {
				spawn_cron();
			}
			return;
		}
		Sabdah_Notifications::send( $form, $entry, 'form_submission' );
	}

	/**
	 * Background job: send notifications for an entry.
	 *
	 * @param int $entry_id Entry id.
	 */
	public static function send_notifications_cron( $entry_id ) {
		$entry = Sabdah_Entries::get( $entry_id );
		if ( ! $entry || 'active' !== $entry['status'] || ! class_exists( 'Sabdah_Notifications' ) ) {
			return;
		}
		$form = Sabdah_Forms::get( $entry['form_id'] );
		if ( $form ) {
			Sabdah_Notifications::send( $form, $entry, 'form_submission' );
		}
	}

	/**
	 * Pick the confirmation.
	 *
	 * @param array $form    Form.
	 * @param array $entry   Entry.
	 * @param bool  $is_spam Spam.
	 * @return array type (message|redirect), message, url
	 */
	public static function confirmation( $form, $entry, $is_spam ) {
		$c = null;
		if ( class_exists( 'Sabdah_Confirmations' ) && method_exists( 'Sabdah_Confirmations', 'get' ) ) {
			$c = Sabdah_Confirmations::get( $form, $entry, $is_spam );
		}
		if ( ! is_array( $c ) || empty( $c['type'] ) ) {
			$c = self::fallback_confirmation( $form );
		}
		$type = 'redirect' === $c['type'] || 'page' === $c['type'] ? 'redirect' : 'message';
		$url  = isset( $c['url'] ) ? (string) $c['url'] : '';
		if ( 'page' === $c['type'] && '' === $url && ! empty( $c['pageId'] ) ) {
			$url = (string) get_permalink( (int) $c['pageId'] );
		}
		if ( 'redirect' === $type && '' === $url ) {
			$type = 'message';
		}
		return array(
			'type'    => $type,
			'message' => 'message' === $type ? wp_kses_post( isset( $c['message'] ) ? (string) $c['message'] : '' ) : '',
			'url'     => 'redirect' === $type ? esc_url_raw( $url ) : '',
		);
	}

	/**
	 * Default confirmation when the confirmations module is not there.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function fallback_confirmation( $form ) {
		$pick = null;
		foreach ( (array) $form['confirmations'] as $c ) {
			if ( ! empty( $c['isDefault'] ) ) {
				$pick = $c;
				break;
			}
		}
		if ( ! $pick ) {
			$pick = Sabdah_Forms::default_confirmation();
		}
		$msg = isset( $pick['message'] ) ? (string) $pick['message'] : '';
		if ( empty( $pick['disableAutoformat'] ) ) {
			$msg = wpautop( $msg );
		}
		return array(
			'type'    => isset( $pick['type'] ) ? $pick['type'] : 'message',
			'message' => $msg,
			'url'     => isset( $pick['url'] ) ? $pick['url'] : '',
			'pageId'  => isset( $pick['pageId'] ) ? $pick['pageId'] : 0,
		);
	}

	/* ------------------------------------------------------------------ *
	 * Save and Continue
	 * ------------------------------------------------------------------ */

	/**
	 * Save a draft and return the result with the "link to continue" box.
	 *
	 * @param array $form    Form.
	 * @param array $values  Values (raw).
	 * @param int   $page    Page.
	 * @param array $out     Result so far.
	 * @return array
	 */
	private static function save_draft( $form, $values, $page, $out ) {
		global $wpdb;
		if ( empty( $form['settings']['saveEnabled'] ) ) {
			$out['message'] = __( 'Saving is not turned on for this form.', 'sabdah-contact-form' );
			return $out;
		}
		$s = $form['settings'];
		if ( ! empty( $s['honeypot'] ) && '' !== self::post( Sabdah_Render::honeypot_name( $form['id'] ) ) ) {
			$out['message'] = __( 'The form could not be saved.', 'sabdah-contact-form' );
			return $out;
		}
		foreach ( (array) $form['fields'] as $f ) {
			if ( isset( $f['type'] ) && 'fileupload' === $f['type'] ) {
				unset( $values[ (string) $f['id'] ] );
			}
		}
		$uuid = sanitize_key( self::post( 'sabdah_draft' ) );
		$old  = $uuid ? self::get_draft( $uuid ) : null;
		if ( ! $old || (int) $old['form_id'] !== (int) $form['id'] ) {
			$uuid = str_replace( '-', '', wp_generate_uuid4() );
		}
		$source = self::source_url();
		$data   = array(
			'uuid'         => $uuid,
			'form_id'      => (int) $form['id'],
			'date_created' => current_time( 'mysql', true ),
			'ip'           => empty( $s['preventIP'] ) ? self::ip() : '',
			'email'        => $old ? (string) $old['email'] : '',
			'source_url'   => $source,
			'submission'   => wp_json_encode(
				array(
					'values' => $values,
					'page'   => (int) $page,
				)
			),
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->replace( Sabdah_Install::table( 'drafts' ), $data );

		$url = self::resume_url( $source, $uuid );
		if ( class_exists( 'Sabdah_Notifications' ) && method_exists( 'Sabdah_Notifications', 'send' ) ) {
			Sabdah_Notifications::send( $form, self::draft_entry( $form, $values, $uuid, $url, '' ), 'form_saved' );
		}
		/**
		 * A draft was saved.
		 *
		 * @param string $uuid Draft id.
		 * @param array  $form Form.
		 * @param string $url  Resume link.
		 */
		do_action( 'sabdah_draft_saved', $uuid, $form, $url );

		$out['is_valid']   = true;
		$out['draft_uuid'] = $uuid;
		$out['resume_url'] = $url;
		$out['save_box']   = self::save_box( $form, $uuid, null );
		return $out;
	}

	/**
	 * Resume link.
	 *
	 * @param string $source Page URL.
	 * @param string $uuid   Draft id.
	 * @return string
	 */
	public static function resume_url( $source, $uuid ) {
		$base = $source ? $source : home_url( '/' );
		return add_query_arg( 'sabdah_continue', rawurlencode( $uuid ), remove_query_arg( 'sabdah_continue', $base ) );
	}

	/**
	 * A pretend entry for draft emails (merge tags can read resume_url, resume_token, resume_email).
	 *
	 * @param array  $form   Form.
	 * @param array  $values Values.
	 * @param string $uuid   Draft id.
	 * @param string $url    Resume URL.
	 * @param string $email  Email.
	 * @return array
	 */
	private static function draft_entry( $form, $values, $uuid, $url, $email ) {
		return array(
			'id'           => 0,
			'form_id'      => (int) $form['id'],
			'status'       => 'draft',
			'date_created' => current_time( 'mysql', true ),
			'source_url'   => self::source_url(),
			'ip'           => self::ip(),
			'resume_token' => $uuid,
			'resume_url'   => $url,
			'resume_email' => $email,
		) + self::flat_values( $values );
	}

	/**
	 * Get a draft.
	 *
	 * @param string $uuid Draft id.
	 * @return array|null form_id, values, page, email, source_url, date_created
	 */
	public static function get_draft( $uuid ) {
		global $wpdb;
		$uuid = sanitize_key( $uuid );
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $uuid ) ) {
			return null;
		}
		$t = Sabdah_Install::table( 'drafts' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE uuid = %s", $uuid ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		if ( strtotime( $row['date_created'] . ' UTC' ) < time() - self::DRAFT_DAYS * DAY_IN_SECONDS ) {
			return null;
		}
		$sub = json_decode( (string) $row['submission'], true );
		return array(
			'uuid'         => $uuid,
			'form_id'      => (int) $row['form_id'],
			'values'       => isset( $sub['values'] ) && is_array( $sub['values'] ) ? $sub['values'] : array(),
			'page'         => isset( $sub['page'] ) ? (int) $sub['page'] : 1,
			'email'        => (string) $row['email'],
			'source_url'   => (string) $row['source_url'],
			'date_created' => $row['date_created'],
		);
	}

	/**
	 * Delete a draft.
	 *
	 * @param string $uuid Draft id.
	 */
	public static function delete_draft( $uuid ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'drafts' ), array( 'uuid' => sanitize_key( $uuid ) ) );
	}

	/**
	 * Daily: remove old drafts.
	 */
	public static function cleanup_drafts() {
		global $wpdb;
		$t   = Sabdah_Install::table( 'drafts' );
		$old = gmdate( 'Y-m-d H:i:s', time() - self::DRAFT_DAYS * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE date_created < %s", $old ) );
	}

	/**
	 * Email the resume link.
	 *
	 * @param int    $form_id Form id.
	 * @param string $uuid    Draft id.
	 * @param string $email   Email.
	 * @return array sent (bool), message
	 */
	public static function send_draft_link( $form_id, $uuid, $email ) {
		global $wpdb;
		$form  = Sabdah_Forms::get( $form_id );
		$draft = self::get_draft( $uuid );
		$email = sanitize_email( $email );
		if ( ! $form || ! $draft || (int) $draft['form_id'] !== (int) $form['id'] ) {
			return array(
				'sent'    => false,
				'message' => __( 'This saved form was not found. It may have expired.', 'sabdah-contact-form' ),
			);
		}
		if ( ! is_email( $email ) ) {
			return array(
				'sent'    => false,
				'message' => __( 'Please enter a valid email address.', 'sabdah-contact-form' ),
			);
		}
		$limit_key = 'sabdah_dl_' . md5( $draft['uuid'] );
		$sent      = (int) get_transient( $limit_key );
		if ( $sent >= 3 ) {
			return array(
				'sent'    => false,
				'message' => __( 'The link was already sent several times. Please try again later.', 'sabdah-contact-form' ),
			);
		}
		set_transient( $limit_key, $sent + 1, HOUR_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( Sabdah_Install::table( 'drafts' ), array( 'email' => $email ), array( 'uuid' => $draft['uuid'] ) );

		$url  = self::resume_url( $draft['source_url'], $draft['uuid'] );
		$done = false;
		if ( class_exists( 'Sabdah_Notifications' ) && method_exists( 'Sabdah_Notifications', 'send' ) && self::has_notification( $form, 'form_save_email_requested' ) ) {
			Sabdah_Notifications::send( $form, self::draft_entry( $form, $draft['values'], $draft['uuid'], $url, $email ), 'form_save_email_requested' );
			$done = true;
		}
		if ( ! $done ) {
			/* translators: %s: form title. */
			$subject = sprintf( __( 'Your link to finish "%s"', 'sabdah-contact-form' ), $form['title'] );
			$body    = __( 'Hello,', 'sabdah-contact-form' ) . "\n\n" .
				/* translators: %s: form title. */
				sprintf( __( 'Use this link to come back and finish the form "%s":', 'sabdah-contact-form' ), $form['title'] ) . "\n\n" .
				$url . "\n\n" .
				/* translators: %d: number of days. */
				sprintf( __( 'The link works for %d days.', 'sabdah-contact-form' ), self::DRAFT_DAYS ) . "\n\n" .
				get_bloginfo( 'name' );
			wp_mail( $email, $subject, $body );
		}
		return array(
			'sent'    => true,
			/* translators: %s: email address. */
			'message' => sprintf( __( 'The link was sent to %s.', 'sabdah-contact-form' ), $email ),
		);
	}

	/**
	 * Does the form have an active notification for an event.
	 *
	 * @param array  $form  Form.
	 * @param string $event Event.
	 * @return bool
	 */
	private static function has_notification( $form, $event ) {
		foreach ( (array) $form['notifications'] as $n ) {
			if ( isset( $n['event'] ) && $event === $n['event'] && ! empty( $n['isActive'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * "Link to continue" box with the email form.
	 *
	 * @param array      $form Form.
	 * @param string     $uuid Draft id.
	 * @param array|null $sent Result of send_draft_link() or null.
	 * @return string
	 */
	public static function save_box( $form, $uuid, $sent ) {
		$draft = self::get_draft( $uuid );
		$fid   = (int) $form['id'];
		if ( ! $draft ) {
			return '<div class="sabdah-message sabdah-message--error" role="alert"><p>' . esc_html__( 'This saved form was not found. It may have expired.', 'sabdah-contact-form' ) . '</p></div>';
		}
		$url  = self::resume_url( $draft['source_url'], $draft['uuid'] );
		$out  = '<div class="sabdah-save-box" role="status" tabindex="-1">';
		$out .= '<h3 class="sabdah-save-box__title">' . esc_html__( 'Your progress is saved', 'sabdah-contact-form' ) . '</h3>';
		/* translators: %d: number of days. */
		$out .= '<p>' . esc_html( sprintf( __( 'Use this link to come back and finish the form on any device. The link works for %d days.', 'sabdah-contact-form' ), self::DRAFT_DAYS ) ) . '</p>';
		$out .= '<div class="sabdah-save-box__link"><label class="sabdah-label" for="sabdah-resume-' . $fid . '">' . esc_html__( 'Link to continue', 'sabdah-contact-form' ) . '</label>';
		$out .= '<div class="sabdah-save-box__row"><input type="text" readonly class="sabdah-input sabdah-resume-url" id="sabdah-resume-' . $fid . '" value="' . esc_url( $url ) . '">';
		$out .= '<button type="button" class="sabdah-button sabdah-button--secondary sabdah-copy-link" hidden>' . esc_html__( 'Copy link', 'sabdah-contact-form' ) . '</button></div></div>';
		$text = '';
		if ( is_array( $sent ) ) {
			$text = '<p class="sabdah-save-box__note ' . ( $sent['sent'] ? 'sabdah-save-box__note--ok' : 'sabdah-save-box__note--error' ) . '" role="alert">' . esc_html( $sent['message'] ) . '</p>';
		}
		$out .= '<form class="sabdah-save-email" method="post" action="' . esc_url( remove_query_arg( 'sabdah_continue', Sabdah_Render::current_url() ) . '#sabdah-wrap-' . $fid ) . '">';
		$out .= '<label class="sabdah-label" for="sabdah-save-email-' . $fid . '">' . esc_html__( 'Email me this link', 'sabdah-contact-form' ) . '</label>';
		$out .= '<div class="sabdah-save-box__row"><input type="email" class="sabdah-input" id="sabdah-save-email-' . $fid . '" name="sabdah_email" autocomplete="email" required value="' . esc_attr( $draft['email'] ) . '">';
		$out .= '<button type="submit" class="sabdah-button" name="sabdah_action" value="send_link">' . esc_html__( 'Send link', 'sabdah-contact-form' ) . '</button></div>';
		$out .= '<input type="hidden" name="sabdah_form_id" value="' . $fid . '"><input type="hidden" name="sabdah_draft_uuid" value="' . esc_attr( $draft['uuid'] ) . '">';
		$out .= $text . '</form>';
		/**
		 * Filter the "progress saved" box.
		 *
		 * @param string $out  HTML.
		 * @param array  $form Form.
		 * @param string $url  Resume link.
		 */
		return apply_filters( 'sabdah_save_box', $out . '</div>', $form, $url );
	}
}
