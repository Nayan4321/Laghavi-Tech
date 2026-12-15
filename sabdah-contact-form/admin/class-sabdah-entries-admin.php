<?php
/**
 * Entries screens: list, detail, edit, notes, resend, print and protected file downloads.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Entries admin.
 */
class Sabdah_Entries_Admin {

	/**
	 * Nonce action used by all entry screens.
	 */
	const NONCE = 'sabdah_entries';

	/**
	 * User option for the number of entries per page.
	 */
	const PER_PAGE_OPTION = 'sabdah_entries_per_page';

	/**
	 * Field types that store no value.
	 *
	 * @var array
	 */
	private static $display_only = array( 'html', 'section', 'page' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'early_mark_read' ), 1 );
		add_action( 'current_screen', array( __CLASS__, 'screen_options' ) );
		add_filter( 'set_screen_option_' . self::PER_PAGE_OPTION, array( __CLASS__, 'save_screen_option' ), 10, 3 );

		add_action( 'admin_post_sabdah_entries_bulk', array( __CLASS__, 'handle_bulk' ) );
		add_action( 'admin_post_sabdah_entry_action', array( __CLASS__, 'handle_action' ) );
		add_action( 'admin_post_sabdah_entries_empty', array( __CLASS__, 'handle_empty' ) );
		add_action( 'admin_post_sabdah_entry_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_sabdah_entry_note', array( __CLASS__, 'handle_note' ) );
		add_action( 'admin_post_sabdah_entry_note_delete', array( __CLASS__, 'handle_note_delete' ) );
		add_action( 'admin_post_sabdah_entry_print', array( __CLASS__, 'handle_print' ) );
		add_action( 'admin_post_sabdah_entry_file', array( __CLASS__, 'handle_file' ) );

		add_action( 'wp_ajax_sabdah_entry_toggle', array( __CLASS__, 'ajax_toggle' ) );
		add_action( 'wp_ajax_sabdah_entry_columns', array( __CLASS__, 'ajax_columns' ) );
		add_action( 'wp_ajax_sabdah_entry_resend', array( __CLASS__, 'ajax_resend' ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * URLs and small helpers
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Entries list URL, or one entry's detail URL.
	 *
	 * @param int $form_id  Form id.
	 * @param int $entry_id Entry id (0 = list).
	 * @return string
	 */
	public static function url( $form_id, $entry_id = 0 ) {
		$args = array(
			'page' => 'sabdah_entries',
			'id'   => absint( $form_id ),
		);
		if ( $entry_id ) {
			$args['view'] = 'entry';
			$args['lid']  = absint( $entry_id );
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * URL of an admin-post action with a nonce.
	 *
	 * @param string $action Action name (without the admin_post_ prefix).
	 * @param array  $args   Extra query args.
	 * @return string
	 */
	private static function action_url( $action, $args = array() ) {
		$args = array_merge( array( 'action' => $action ), $args );
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), self::NONCE );
	}

	/**
	 * Print view URL.
	 *
	 * @param array $ids   Entry ids.
	 * @param bool  $notes Include notes.
	 * @return string
	 */
	public static function print_url( $ids, $notes = false ) {
		return self::action_url(
			'sabdah_entry_print',
			array(
				'lids'  => implode( ',', array_map( 'absint', (array) $ids ) ),
				'notes' => $notes ? 1 : 0,
			)
		);
	}

	/**
	 * Protected download link for a file of an entry.
	 *
	 * @param int    $entry_id Entry id.
	 * @param string $key      Value key.
	 * @param int    $n        File index.
	 * @param bool   $inline   Show in the browser (images).
	 * @return string
	 */
	public static function file_url( $entry_id, $key, $n = 0, $inline = false ) {
		$args = array(
			'action' => 'sabdah_entry_file',
			'lid'    => absint( $entry_id ),
			'key'    => (string) $key,
			'n'      => absint( $n ),
		);
		if ( $inline ) {
			$args['inline'] = 1;
		}
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'sabdah_file_' . absint( $entry_id ) );
	}

	/**
	 * Stop with an error when the user may not manage entries.
	 */
	private static function check_cap() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Forget the cached unread total (menu badge).
	 */
	public static function flush_unread() {
		wp_cache_delete( 'sabdah_unread_total', 'sabdah' );
	}

	/**
	 * Name of the current user.
	 *
	 * @return string
	 */
	private static function user_name() {
		$u = wp_get_current_user();
		return $u && $u->exists() ? $u->display_name : __( 'Someone', 'sabdah-contact-form' );
	}

	/**
	 * Most recently updated form (not in trash).
	 *
	 * @return array|null
	 */
	public static function latest_form() {
		$best = null;
		foreach ( Sabdah_Forms::all() as $row ) {
			if ( null === $best || strcmp( (string) $row['date_updated'], (string) $best['date_updated'] ) > 0 ) {
				$best = $row;
			}
		}
		return $best ? Sabdah_Forms::get( $best['id'] ) : null;
	}

	/**
	 * Redirect back with a message.
	 *
	 * @param string $url  URL.
	 * @param string $msg  Message code.
	 * @param int    $n    Count.
	 */
	private static function back( $url, $msg = '', $n = 0 ) {
		$url = remove_query_arg( array( 'sabdah_msg', 'n' ), $url );
		if ( '' !== $msg ) {
			$url = add_query_arg(
				array(
					'sabdah_msg' => $msg,
					'n'          => (int) $n,
				),
				$url
			);
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * A safe return URL from the request (only Sabdah entries screens).
	 *
	 * @param int $form_id Form id for the fallback.
	 * @return string
	 */
	private static function return_url( $form_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- Nonce checked by the caller.
		$url = isset( $_REQUEST['return'] ) ? esc_url_raw( wp_unslash( $_REQUEST['return'] ) ) : '';
		if ( '' === $url ) {
			$url = wp_get_referer();
		}
		$url = $url ? wp_validate_redirect( $url, '' ) : '';
		if ( ! $url || false === strpos( $url, 'page=sabdah_entries' ) ) {
			$url = self::url( $form_id );
		}
		return $url;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Field helpers (use the field classes when they are there)
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Field class object.
	 *
	 * @param array $field Field.
	 * @return object|null
	 */
	public static function field_obj( $field ) {
		if ( ! class_exists( 'Sabdah_Fields' ) || ! method_exists( 'Sabdah_Fields', 'get' ) || empty( $field['type'] ) ) {
			return null;
		}
		$obj = Sabdah_Fields::get( $field['type'] );
		return is_object( $obj ) ? $obj : null;
	}

	/**
	 * Does a field store a value.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public static function has_value( $field ) {
		$type = isset( $field['type'] ) ? $field['type'] : '';
		if ( in_array( $type, self::$display_only, true ) ) {
			return false;
		}
		$obj = self::field_obj( $field );
		if ( $obj && method_exists( $obj, 'has_input' ) ) {
			return (bool) $obj->has_input();
		}
		return true;
	}

	/**
	 * Field label for admin screens.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	public static function label( $field ) {
		if ( class_exists( 'Sabdah_Fields' ) && method_exists( 'Sabdah_Fields', 'label' ) ) {
			$l = (string) Sabdah_Fields::label( $field );
			if ( '' !== $l ) {
				return $l;
			}
		}
		if ( ! empty( $field['adminLabel'] ) ) {
			return (string) $field['adminLabel'];
		}
		if ( isset( $field['label'] ) && '' !== trim( wp_strip_all_tags( (string) $field['label'] ) ) ) {
			return wp_strip_all_tags( (string) $field['label'] );
		}
		/* translators: %d: field id. */
		return sprintf( __( 'Field %d', 'sabdah-contact-form' ), isset( $field['id'] ) ? (int) $field['id'] : 0 );
	}

	/**
	 * Sub inputs of a field: list of array( id, label ).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function sub_inputs( $field ) {
		$obj  = self::field_obj( $field );
		$list = null;
		if ( $obj && method_exists( $obj, 'inputs' ) ) {
			$list = $obj->inputs( $field );
		}
		if ( ! is_array( $list ) ) {
			$list = isset( $field['inputs'] ) && is_array( $field['inputs'] ) ? $field['inputs'] : array();
			if ( ! $list && isset( $field['type'] ) && 'checkbox' === $field['type'] && ! empty( $field['choices'] ) ) {
				$n = 0;
				foreach ( (array) $field['choices'] as $choice ) {
					++$n;
					if ( 0 === $n % 10 ) {
						++$n;
					}
					$list[] = array(
						'id'    => $field['id'] . '.' . $n,
						'label' => isset( $choice['text'] ) ? $choice['text'] : '',
					);
				}
			}
		}
		$out = array();
		foreach ( $list as $in ) {
			if ( ! is_array( $in ) || ! isset( $in['id'] ) || ! empty( $in['isHidden'] ) ) {
				continue;
			}
			$label = ! empty( $in['customLabel'] ) ? $in['customLabel'] : ( isset( $in['label'] ) ? $in['label'] : '' );
			$out[] = array(
				'id'    => (string) $in['id'],
				'label' => wp_strip_all_tags( (string) $label ),
			);
		}
		return $out;
	}

	/**
	 * Are the sub inputs of this field shown as separate columns (name, address...).
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public static function splits_columns( $field ) {
		$type = isset( $field['type'] ) ? $field['type'] : '';
		if ( in_array( $type, array( 'checkbox', 'consent', 'image_choice', 'multiselect', 'list', 'time', 'date' ), true ) ) {
			return false;
		}
		return (bool) self::sub_inputs( $field );
	}

	/**
	 * File URLs stored for a field.
	 *
	 * @param array  $entry Entry.
	 * @param string $key   Key.
	 * @return array
	 */
	public static function files( $entry, $key ) {
		if ( ! isset( $entry[ $key ] ) || '' === (string) $entry[ $key ] ) {
			return array();
		}
		$v    = $entry[ $key ];
		$list = is_array( $v ) ? $v : json_decode( (string) $v, true );
		if ( ! is_array( $list ) ) {
			$list = array( (string) $v );
		}
		return array_values( array_filter( array_map( 'strval', $list ) ) );
	}

	/**
	 * Is a field empty in an entry.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return bool
	 */
	public static function is_empty( $field, $entry ) {
		$obj = self::field_obj( $field );
		if ( $obj && method_exists( $obj, 'is_empty' ) ) {
			return (bool) $obj->is_empty( $field, $entry );
		}
		$key = (string) $field['id'];
		if ( isset( $entry[ $key ] ) && '' !== trim( (string) $entry[ $key ] ) ) {
			return false;
		}
		foreach ( $entry as $k => $v ) {
			if ( 0 === strpos( (string) $k, $key . '.' ) && '' !== trim( (string) $v ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Formatted value of a field (files go through the protected download link).
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string HTML (escaped) for html, plain text for text.
	 */
	public static function display( $field, $entry, $format = 'html' ) {
		$type = isset( $field['type'] ) ? $field['type'] : '';
		$key  = (string) $field['id'];
		if ( 'fileupload' === $type ) {
			$files = self::files( $entry, $key );
			if ( 'text' === $format ) {
				return implode( ', ', array_map( 'wp_basename', $files ) );
			}
			$out = '';
			foreach ( $files as $i => $url ) {
				$name = wp_basename( wp_parse_url( $url, PHP_URL_PATH ) );
				$out .= '<li><a class="sabdah-file-link" href="' . esc_url( self::file_url( $entry['id'], $key, $i ) ) . '"><span class="dashicons dashicons-media-default" aria-hidden="true"></span>' . esc_html( $name ) . '</a></li>';
			}
			return $out ? '<ul class="sabdah-file-list">' . $out . '</ul>' : '';
		}
		$obj = self::field_obj( $field );
		if ( $obj && method_exists( $obj, 'display' ) ) {
			$v = (string) $obj->display( $field, $entry, $format );
			return 'html' === $format ? wp_kses_post( $v ) : $v;
		}
		return self::fallback_display( $field, $entry, $format );
	}

	/**
	 * Display when field classes are not loaded.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	private static function fallback_display( $field, $entry, $format ) {
		$key  = (string) $field['id'];
		$type = isset( $field['type'] ) ? $field['type'] : '';
		if ( 'consent' === $type ) {
			if ( empty( $entry[ $key . '.1' ] ) ) {
				return '';
			}
			$text = isset( $entry[ $key . '.2' ] ) && '' !== (string) $entry[ $key . '.2' ] ? (string) $entry[ $key . '.2' ] : __( 'Checked', 'sabdah-contact-form' );
			return 'text' === $format ? $text : '&#10003; ' . esc_html( $text );
		}
		$subs = self::sub_inputs( $field );
		if ( $subs ) {
			$parts = array();
			foreach ( $subs as $in ) {
				if ( isset( $entry[ $in['id'] ] ) && '' !== (string) $entry[ $in['id'] ] ) {
					$parts[] = (string) $entry[ $in['id'] ];
				}
			}
			if ( 'checkbox' === $type ) {
				if ( 'text' === $format ) {
					return implode( ', ', $parts );
				}
				return $parts ? '<ul class="sabdah-value-list"><li>' . implode( '</li><li>', array_map( 'esc_html', $parts ) ) . '</li></ul>' : '';
			}
			$glue = 'address' === $type ? ( 'text' === $format ? ', ' : "\n" ) : ' ';
			$text = implode( $glue, $parts );
			return 'text' === $format ? $text : nl2br( esc_html( $text ) );
		}
		$raw = isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
		if ( '' === $raw ) {
			return '';
		}
		$json = ( '[' === $raw[0] || '{' === $raw[0] ) ? json_decode( $raw, true ) : null;
		if ( is_array( $json ) ) {
			$rows = array();
			foreach ( $json as $row ) {
				$rows[] = is_array( $row ) ? array_map( 'strval', array_values( $row ) ) : array( (string) $row );
			}
			if ( 'text' === $format ) {
				return implode( '; ', array_map( static function ( $r ) { return implode( ', ', $r ); }, $rows ) );
			}
			$html = '<table class="sabdah-list-table">';
			if ( ! empty( $field['enableColumns'] ) && ! empty( $field['listColumns'] ) ) {
				$html .= '<thead><tr>';
				foreach ( (array) $field['listColumns'] as $col ) {
					$html .= '<th>' . esc_html( isset( $col['text'] ) ? $col['text'] : '' ) . '</th>';
				}
				$html .= '</tr></thead>';
			}
			$html .= '<tbody>';
			foreach ( $rows as $r ) {
				$html .= '<tr><td>' . implode( '</td><td>', array_map( 'esc_html', $r ) ) . '</td></tr>';
			}
			return $html . '</tbody></table>';
		}
		if ( 'text' === $format ) {
			return $raw;
		}
		if ( 'email' === $type && is_email( $raw ) ) {
			return '<a href="mailto:' . esc_attr( $raw ) . '">' . esc_html( $raw ) . '</a>';
		}
		if ( 'website' === $type && wp_http_validate_url( $raw ) ) {
			return '<a href="' . esc_url( $raw ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $raw ) . '</a>';
		}
		return nl2br( esc_html( $raw ) );
	}

	/**
	 * CSV columns of a field: key => label.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function export_columns( $field ) {
		$obj = self::field_obj( $field );
		if ( $obj && method_exists( $obj, 'export_columns' ) ) {
			$cols = $obj->export_columns( $field );
			if ( is_array( $cols ) && $cols ) {
				return $cols;
			}
		}
		$label = self::label( $field );
		$cols  = array();
		if ( self::splits_columns( $field ) ) {
			foreach ( self::sub_inputs( $field ) as $in ) {
				$cols[ $in['id'] ] = $label . ' (' . $in['label'] . ')';
			}
		}
		$cols[ (string) $field['id'] ] = $label;
		return $cols;
	}

	/**
	 * CSV value of one column key of a field.
	 *
	 * @param array  $field Field.
	 * @param array  $entry Entry.
	 * @param string $key   Column key.
	 * @return string
	 */
	public static function export_value( $field, $entry, $key ) {
		$key = (string) $key;
		if ( $key !== (string) $field['id'] ) {
			return isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
		}
		$obj = self::field_obj( $field );
		if ( $obj && method_exists( $obj, 'export' ) ) {
			$v = $obj->export( $field, $entry );
			return is_array( $v ) ? implode( ', ', array_map( 'strval', $v ) ) : (string) $v;
		}
		if ( isset( $field['type'] ) && 'fileupload' === $field['type'] ) {
			return implode( ' , ', self::files( $entry, $key ) );
		}
		return self::fallback_display( $field, $entry, 'text' );
	}

	/**
	 * Entry property columns (not fields): key => label.
	 *
	 * @return array
	 */
	public static function meta_columns() {
		return array(
			'id'           => __( 'Entry ID', 'sabdah-contact-form' ),
			'date_created' => __( 'Entry Date', 'sabdah-contact-form' ),
			'ip'           => __( 'User IP', 'sabdah-contact-form' ),
			'source_url'   => __( 'Source URL', 'sabdah-contact-form' ),
			'user_agent'   => __( 'User Agent', 'sabdah-contact-form' ),
			'created_by'   => __( 'User', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Column choices for the entries table: key => label.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function column_options( $form ) {
		$out = array();
		foreach ( (array) $form['fields'] as $field ) {
			if ( ! isset( $field['id'] ) || ! self::has_value( $field ) ) {
				continue;
			}
			$label = self::label( $field );
			if ( self::splits_columns( $field ) ) {
				foreach ( self::sub_inputs( $field ) as $in ) {
					$out[ $in['id'] ] = $label . ' (' . $in['label'] . ')';
				}
			} else {
				$out[ (string) $field['id'] ] = $label;
			}
		}
		return $out + self::meta_columns();
	}

	/**
	 * Columns shown in the entries table for a form.
	 *
	 * @param array $form Form.
	 * @return array key => label
	 */
	public static function columns( $form ) {
		$options = self::column_options( $form );
		$saved   = isset( $form['settings']['entryColumns'] ) ? (array) $form['settings']['entryColumns'] : array();
		$cols    = array();
		foreach ( $saved as $key ) {
			$key = (string) $key;
			if ( isset( $options[ $key ] ) ) {
				$cols[ $key ] = $options[ $key ];
			}
		}
		if ( ! $cols ) {
			$meta = self::meta_columns();
			foreach ( $options as $key => $label ) {
				if ( count( $cols ) >= 5 ) {
					break;
				}
				if ( ! isset( $meta[ $key ] ) ) {
					$cols[ $key ] = $label;
				}
			}
			$cols['date_created'] = $options['date_created'];
		}
		return $cols;
	}

	/**
	 * Field that owns a value key.
	 *
	 * @param array  $form Form.
	 * @param string $key  Key.
	 * @return array|null
	 */
	private static function key_field( $form, $key ) {
		return Sabdah_Entries::is_value_key( $key ) ? Sabdah_Forms::field( $form, $key ) : null;
	}

	/**
	 * Short browser and system name from a user agent.
	 *
	 * @param string $ua User agent.
	 * @return string
	 */
	public static function short_agent( $ua ) {
		$ua = (string) $ua;
		if ( '' === $ua ) {
			return '';
		}
		$browser = '';
		foreach ( array(
			'Edg/'     => 'Edge',
			'OPR/'     => 'Opera',
			'Firefox/' => 'Firefox',
			'Chrome/'  => 'Chrome',
			'Safari/'  => 'Safari',
		) as $needle => $name ) {
			if ( false !== strpos( $ua, $needle ) ) {
				$browser = $name;
				break;
			}
		}
		$os = '';
		foreach ( array(
			'Android'   => 'Android',
			'iPhone'    => 'iOS',
			'iPad'      => 'iPadOS',
			'Windows'   => 'Windows',
			'Mac OS X'  => 'macOS',
			'Macintosh' => 'macOS',
			'Linux'     => 'Linux',
		) as $needle => $name ) {
			if ( false !== strpos( $ua, $needle ) ) {
				$os = $name;
				break;
			}
		}
		if ( '' === $browser && '' === $os ) {
			return wp_html_excerpt( $ua, 40, '…' );
		}
		/* translators: 1: browser name, 2: operating system. */
		return trim( $browser && $os ? sprintf( __( '%1$s on %2$s', 'sabdah-contact-form' ), $browser, $os ) : $browser . $os );
	}

	/**
	 * Plain text of one list cell.
	 *
	 * @param array  $form  Form.
	 * @param array  $entry Entry.
	 * @param string $key   Column key.
	 * @return string HTML.
	 */
	private static function cell( $form, $entry, $key ) {
		switch ( $key ) {
			case 'id':
				return esc_html( (string) $entry['id'] );
			case 'date_created':
				return esc_html( Sabdah_Admin::date( $entry['date_created'] ) );
			case 'ip':
				return esc_html( (string) $entry['ip'] );
			case 'source_url':
				return esc_html( wp_html_excerpt( (string) $entry['source_url'], 60, '…' ) );
			case 'user_agent':
				return '<span title="' . esc_attr( $entry['user_agent'] ) . '">' . esc_html( self::short_agent( $entry['user_agent'] ) ) . '</span>';
			case 'created_by':
				$u = $entry['created_by'] ? get_userdata( $entry['created_by'] ) : null;
				return $u ? esc_html( $u->display_name ) : '';
		}
		$field = self::key_field( $form, $key );
		if ( ! $field ) {
			return '';
		}
		if ( (string) $field['id'] !== $key ) {
			return esc_html( wp_html_excerpt( isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '', 120, '…' ) );
		}
		return esc_html( wp_html_excerpt( wp_strip_all_tags( self::display( $field, $entry, 'text' ) ), 120, '…' ) );
	}

	/**
	 * Can the list be sorted by this column.
	 *
	 * @param array  $form Form.
	 * @param string $key  Key.
	 * @return bool
	 */
	private static function sortable( $form, $key ) {
		if ( in_array( $key, array( 'id', 'date_created', 'ip', 'source_url', 'created_by' ), true ) ) {
			return true;
		}
		$field = self::key_field( $form, $key );
		if ( ! $field ) {
			return false;
		}
		return (string) $field['id'] !== $key || ! self::sub_inputs( $field );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Assets and screen options
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Is this the entries screen.
	 *
	 * @return bool
	 */
	private static function is_screen() {
		$c = Sabdah_Admin::current();
		return 'sabdah_entries' === $c['page'];
	}

	/**
	 * Scripts and styles.
	 */
	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_style( 'sabdah-entries', SABDAH_URL . 'assets/css/entries.css', array( 'sabdah-admin', 'dashicons' ), SABDAH_VERSION );
		wp_enqueue_script( 'sabdah-entries', SABDAH_URL . 'assets/js/entries.js', array(), SABDAH_VERSION, true );
		wp_localize_script(
			'sabdah-entries',
			'sabdahEntries',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( self::NONCE ),
				'printUrl' => self::action_url( 'sabdah_entry_print' ),
				'i18n'     => array(
					'noneSelected'  => __( 'Please select at least one entry.', 'sabdah-contact-form' ),
					'noneNotif'     => __( 'Please select at least one notification.', 'sabdah-contact-form' ),
					'sending'       => __( 'Sending…', 'sabdah-contact-form' ),
					'saving'        => __( 'Saving…', 'sabdah-contact-form' ),
					'error'         => __( 'Something went wrong. Please try again.', 'sabdah-contact-form' ),
					'confirmDelete' => __( 'Delete the selected entries for good? This cannot be undone.', 'sabdah-contact-form' ),
					'starOn'        => __( 'Remove star', 'sabdah-contact-form' ),
					'starOff'       => __( 'Add star', 'sabdah-contact-form' ),
					'markRead'      => __( 'Mark read', 'sabdah-contact-form' ),
					'markUnread'    => __( 'Mark unread', 'sabdah-contact-form' ),
				),
			)
		);
	}

	/**
	 * Per page screen option on the list.
	 *
	 * @param WP_Screen $screen Screen.
	 */
	public static function screen_options( $screen ) {
		$c = Sabdah_Admin::current();
		if ( 'sabdah_entries' !== $c['page'] || 'entry' === $c['view'] || ! is_object( $screen ) ) {
			return;
		}
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Entries per page', 'sabdah-contact-form' ),
				'default' => 20,
				'option'  => self::PER_PAGE_OPTION,
			)
		);
	}

	/**
	 * Save the per page screen option.
	 *
	 * @param mixed  $keep   Value to keep.
	 * @param string $option Option.
	 * @param mixed  $value  Value.
	 * @return int
	 */
	public static function save_screen_option( $keep, $option, $value ) {
		return max( 1, min( 200, absint( $value ) ) );
	}

	/**
	 * Entries per page for the current user.
	 *
	 * @return int
	 */
	private static function per_page() {
		$n = (int) get_user_option( self::PER_PAGE_OPTION );
		return $n > 0 ? min( 200, $n ) : 20;
	}

	/**
	 * Mark an entry as read when its detail opens (before the menu badge is built).
	 */
	public static function early_mark_read() {
		$c = Sabdah_Admin::current();
		if ( 'sabdah_entries' !== $c['page'] || 'entry' !== $c['view'] || ! $c['lid'] || ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opening the entry only.
		if ( isset( $_GET['edit'] ) ) {
			return;
		}
		$entry = Sabdah_Entries::get( $c['lid'] );
		if ( $entry && ! $entry['is_read'] ) {
			Sabdah_Entries::set( $entry['id'], 'is_read', 1 );
			self::flush_unread();
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Rendering
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Entries page.
	 */
	public static function render() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		$c    = Sabdah_Admin::current();
		$form = $c['id'] ? Sabdah_Forms::get( $c['id'] ) : null;
		if ( 'entry' === $c['view'] && $c['lid'] ) {
			$entry = Sabdah_Entries::get( $c['lid'] );
			if ( $entry ) {
				$form = Sabdah_Forms::get( $entry['form_id'] );
			}
			if ( $entry && $form ) {
				self::render_detail( $form, $entry );
				return;
			}
		}
		if ( ! $form ) {
			$form = self::latest_form();
		}
		if ( ! $form ) {
			Sabdah_Admin::header( null, '', __( 'Entries', 'sabdah-contact-form' ) );
			echo '<div class="sabdah-card"><div class="sabdah-empty"><span class="dashicons dashicons-feedback sabdah-empty__icon" aria-hidden="true"></span>';
			echo '<h2>' . esc_html__( 'No forms yet', 'sabdah-contact-form' ) . '</h2>';
			echo '<p>' . esc_html__( 'Make a form first. Its entries will show here.', 'sabdah-contact-form' ) . '</p>';
			echo '<p><a class="sabdah-btn" href="' . esc_url( Sabdah_Admin::url( array( 'new' => 1 ) ) ) . '">' . esc_html__( 'Create a form', 'sabdah-contact-form' ) . '</a></p>';
			echo '</div></div>';
			Sabdah_Admin::footer();
			return;
		}
		self::render_list( $form );
	}

	/**
	 * Notice from a redirect.
	 */
	private static function render_message() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( empty( $_GET['sabdah_msg'] ) ) {
			return;
		}
		$code = sanitize_key( wp_unslash( $_GET['sabdah_msg'] ) );
		$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		// phpcs:enable
		/* translators: %s: number of entries. */
		$count = sprintf( _n( '%s entry', '%s entries', $n, 'sabdah-contact-form' ), number_format_i18n( $n ) );
		$map   = array(
			/* translators: %s: "3 entries". */
			'read'      => sprintf( __( '%s marked as read.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'unread'    => sprintf( __( '%s marked as unread.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'star'      => sprintf( __( '%s starred.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'unstar'    => sprintf( __( 'Star removed from %s.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'spam'      => sprintf( __( '%s marked as spam.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'unspam'    => sprintf( __( '%s restored from spam.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'trash'     => sprintf( __( '%s moved to the trash.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'restore'   => sprintf( __( '%s restored from the trash.', 'sabdah-contact-form' ), $count ),
			/* translators: %s: "3 entries". */
			'delete'    => sprintf( __( '%s deleted for good.', 'sabdah-contact-form' ), $count ),
			'saved'     => __( 'Entry updated.', 'sabdah-contact-form' ),
			'note'      => __( 'Note added.', 'sabdah-contact-form' ),
			'notedel'   => __( 'Note deleted.', 'sabdah-contact-form' ),
			'noteempty' => __( 'Please write a note first.', 'sabdah-contact-form' ),
			'none'      => __( 'Please select at least one entry.', 'sabdah-contact-form' ),
		);
		if ( isset( $map[ $code ] ) ) {
			echo Sabdah_Admin::notice( $map[ $code ], in_array( $code, array( 'none', 'noteempty' ), true ) ? 'warning' : 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
		}
	}

	/**
	 * Read list filters from the request.
	 *
	 * @param array $form Form.
	 * @return array query args + ui state
	 */
	private static function list_state( $form ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading list filters.
		$g      = wp_unslash( $_GET );
		$filter = isset( $g['filter'] ) ? sanitize_key( $g['filter'] ) : '';
		$filter = in_array( $filter, array( 'unread', 'star', 'spam', 'trash' ), true ) ? $filter : '';
		$field  = isset( $g['field'] ) ? sanitize_text_field( $g['field'] ) : 'any';
		$op     = isset( $g['op'] ) ? sanitize_key( $g['op'] ) : 'contains';
		$s      = isset( $g['s'] ) ? sanitize_text_field( $g['s'] ) : '';
		$start  = isset( $g['start'] ) ? sanitize_text_field( $g['start'] ) : '';
		$end    = isset( $g['end'] ) ? sanitize_text_field( $g['end'] ) : '';
		$order  = isset( $g['order'] ) && 'asc' === strtolower( sanitize_key( $g['order'] ) ) ? 'asc' : 'desc';
		$by     = isset( $g['orderby'] ) ? sanitize_text_field( $g['orderby'] ) : 'date_created';
		$paged  = isset( $g['paged'] ) ? max( 1, absint( $g['paged'] ) ) : 1;
		// phpcs:enable
		if ( ! in_array( $op, array( 'is', 'isnot', 'contains', 'gt', 'lt' ), true ) ) {
			$op = 'contains';
		}
		$opmap = array(
			'gt' => '>',
			'lt' => '<',
		);
		$sqlop = isset( $opmap[ $op ] ) ? $opmap[ $op ] : $op;
		$valid_date = static function ( $d ) {
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '';
		};
		$start = $valid_date( $start );
		$end   = $valid_date( $end );
		$args  = array(
			'status'   => 'active',
			'page'     => $paged,
			'per_page' => self::per_page(),
			'order'    => strtoupper( $order ),
		);
		if ( 'unread' === $filter ) {
			$args['is_read'] = 0;
		} elseif ( 'star' === $filter ) {
			$args['is_starred'] = 1;
		} elseif ( 'spam' === $filter || 'trash' === $filter ) {
			$args['status'] = $filter;
		}
		if ( $start ) {
			$args['start_date'] = $start;
		}
		if ( $end ) {
			$args['end_date'] = $end;
		}
		$options = self::column_options( $form );
		if ( '' !== $s ) {
			if ( 'date_created' === $field ) {
				$d = $valid_date( $s );
				if ( $d ) {
					$day = date_create( $d, wp_timezone() );
					if ( 'gt' === $op ) {
						$args['start_date'] = $day->modify( '+1 day' )->format( 'Y-m-d' );
					} elseif ( 'lt' === $op ) {
						$args['end_date'] = $day->modify( '-1 day' )->format( 'Y-m-d' );
					} else {
						$args['start_date'] = $d;
						$args['end_date']   = $d;
					}
				}
			} elseif ( in_array( $field, array( 'id', 'ip', 'source_url' ), true ) ) {
				$args['field_filters'] = array(
					array(
						'key'      => $field,
						'operator' => 'id' === $field && 'contains' === $op ? 'is' : $sqlop,
						'value'    => $s,
					),
				);
			} elseif ( isset( $options[ $field ] ) && Sabdah_Entries::is_value_key( $field ) ) {
				$f = Sabdah_Forms::field( $form, $field );
				if ( $f && (string) $f['id'] === $field && self::sub_inputs( $f ) ) {
					$args['search'] = $s; // Values live in sub inputs: search all values.
				} else {
					$args['field_filters'] = array(
						array(
							'key'      => $field,
							'operator' => $sqlop,
							'value'    => $s,
						),
					);
				}
			} elseif ( 'contains' === $op ) {
				$field          = 'any';
				$args['search'] = $s;
			} else {
				$field                 = 'any';
				$args['field_filters'] = array(
					array(
						'key'      => 'any',
						'operator' => $sqlop,
						'value'    => $s,
					),
				);
			}
		}
		if ( isset( $options[ $by ] ) && self::sortable( $form, $by ) ) {
			$args['orderby'] = $by;
		} else {
			$by              = 'date_created';
			$args['orderby'] = 'date_created';
		}
		return array(
			'args'    => $args,
			'filter'  => $filter,
			'field'   => $field,
			'op'      => $op,
			's'       => $s,
			'start'   => $start,
			'end'     => $end,
			'orderby' => $by,
			'order'   => $order,
			'paged'   => $paged,
		);
	}

	/**
	 * Base URL of the list with the current filters.
	 *
	 * @param array $form  Form.
	 * @param array $state State.
	 * @param array $extra Changes.
	 * @return string
	 */
	private static function list_url( $form, $state, $extra = array() ) {
		$args = array(
			'filter'  => $state['filter'],
			'field'   => '' !== $state['s'] ? $state['field'] : '',
			'op'      => '' !== $state['s'] ? $state['op'] : '',
			's'       => $state['s'],
			'start'   => $state['start'],
			'end'     => $state['end'],
			'orderby' => 'date_created' !== $state['orderby'] ? $state['orderby'] : '',
			'order'   => 'desc' !== $state['order'] ? $state['order'] : '',
			'paged'   => $state['paged'] > 1 ? $state['paged'] : '',
		);
		$args = array_merge( $args, $extra );
		$args = array_filter(
			$args,
			static function ( $v ) {
				return '' !== $v && null !== $v;
			}
		);
		return add_query_arg( array_map( 'rawurlencode', $args ), self::url( $form['id'] ) );
	}

	/**
	 * Bulk actions for a filter.
	 *
	 * @param string $filter Filter.
	 * @return array
	 */
	private static function bulk_actions( $filter ) {
		if ( 'trash' === $filter ) {
			return array(
				'restore' => __( 'Restore', 'sabdah-contact-form' ),
				'delete'  => __( 'Delete permanently', 'sabdah-contact-form' ),
				'print'   => __( 'Print', 'sabdah-contact-form' ),
				'export'  => __( 'Export selected to CSV', 'sabdah-contact-form' ),
			);
		}
		if ( 'spam' === $filter ) {
			return array(
				'unspam' => __( 'Not spam', 'sabdah-contact-form' ),
				'delete' => __( 'Delete permanently', 'sabdah-contact-form' ),
				'print'  => __( 'Print', 'sabdah-contact-form' ),
				'export' => __( 'Export selected to CSV', 'sabdah-contact-form' ),
			);
		}
		return array(
			'read'   => __( 'Mark as read', 'sabdah-contact-form' ),
			'unread' => __( 'Mark as unread', 'sabdah-contact-form' ),
			'star'   => __( 'Add star', 'sabdah-contact-form' ),
			'unstar' => __( 'Remove star', 'sabdah-contact-form' ),
			'resend' => __( 'Resend notifications', 'sabdah-contact-form' ),
			'print'  => __( 'Print', 'sabdah-contact-form' ),
			'export' => __( 'Export selected to CSV', 'sabdah-contact-form' ),
			'spam'   => __( 'Mark as spam', 'sabdah-contact-form' ),
			'trash'  => __( 'Move to trash', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Entries list.
	 *
	 * @param array $form Form.
	 */
	private static function render_list( $form ) {
		$state   = self::list_state( $form );
		$result  = Sabdah_Entries::query( $form['id'], $state['args'] );
		$total   = (int) $result['total'];
		$per     = (int) $state['args']['per_page'];
		$pages   = max( 1, (int) ceil( $total / $per ) );
		$cols    = self::columns( $form );
		$counts  = Sabdah_Forms::counts( $form['id'] );
		$options = self::column_options( $form );
		$filter  = $state['filter'];

		Sabdah_Admin::header( $form, 'entries' );
		self::render_message();

		echo '<div class="sabdah-entries" data-form="' . esc_attr( $form['id'] ) . '">';

		// Status links.
		$links = array(
			''       => array( _x( 'All', 'entries filter', 'sabdah-contact-form' ), $counts['entries'] ),
			'unread' => array( _x( 'Unread', 'entries filter', 'sabdah-contact-form' ), $counts['unread'] ),
			'star'   => array( _x( 'Starred', 'entries filter', 'sabdah-contact-form' ), $counts['starred'] ),
			'spam'   => array( __( 'Spam', 'sabdah-contact-form' ), $counts['spam'] ),
			'trash'  => array( __( 'Trash', 'sabdah-contact-form' ), $counts['trash'] ),
		);
		echo '<div class="sabdah-entries__top"><ul class="subsubsub sabdah-status-links">';
		$i = 0;
		foreach ( $links as $key => $link ) {
			$url = add_query_arg( 'filter', $key, self::url( $form['id'] ) );
			if ( '' === $key ) {
				$url = self::url( $form['id'] );
			}
			echo '<li>' . ( $i ? '<span class="sabdah-sep" aria-hidden="true">|</span>' : '' ) . '<a href="' . esc_url( $url ) . '"' . ( $key === $filter ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $link[0] ) . ' <span class="count">(' . esc_html( number_format_i18n( $link[1] ) ) . ')</span></a></li>';
			++$i;
		}
		echo '</ul>';

		// Search.
		$search_fields = array( 'any' => __( 'Any form field', 'sabdah-contact-form' ) );
		foreach ( $options as $key => $label ) {
			if ( ! isset( self::meta_columns()[ $key ] ) ) {
				$search_fields[ $key ] = $label;
			}
		}
		$search_fields['id']           = __( 'Entry ID', 'sabdah-contact-form' );
		$search_fields['date_created'] = __( 'Entry Date', 'sabdah-contact-form' );
		$search_fields['ip']           = __( 'User IP', 'sabdah-contact-form' );
		$search_fields['source_url']   = __( 'Source URL', 'sabdah-contact-form' );
		$ops                           = array(
			'contains' => __( 'contains', 'sabdah-contact-form' ),
			'is'       => __( 'is', 'sabdah-contact-form' ),
			'isnot'    => __( 'is not', 'sabdah-contact-form' ),
			'gt'       => __( 'greater than', 'sabdah-contact-form' ),
			'lt'       => __( 'less than', 'sabdah-contact-form' ),
		);
		echo '<form class="sabdah-entries-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search">';
		echo '<input type="hidden" name="page" value="sabdah_entries" /><input type="hidden" name="id" value="' . esc_attr( $form['id'] ) . '" />';
		if ( $filter ) {
			echo '<input type="hidden" name="filter" value="' . esc_attr( $filter ) . '" />';
		}
		echo '<div class="sabdah-entries-search__row">';
		echo '<label class="screen-reader-text" for="sabdah-search-field">' . esc_html__( 'Search in', 'sabdah-contact-form' ) . '</label><select id="sabdah-search-field" name="field" data-sabdah-search-field>';
		foreach ( $search_fields as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( (string) $state['field'], (string) $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<label class="screen-reader-text" for="sabdah-search-op">' . esc_html__( 'Operator', 'sabdah-contact-form' ) . '</label><select id="sabdah-search-op" name="op">';
		foreach ( $ops as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $state['op'], $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<label class="screen-reader-text" for="sabdah-search-value">' . esc_html__( 'Search value', 'sabdah-contact-form' ) . '</label><input type="' . ( 'date_created' === $state['field'] ? 'date' : 'search' ) . '" id="sabdah-search-value" name="s" value="' . esc_attr( $state['s'] ) . '" data-sabdah-search-value />';
		echo '<button type="submit" class="sabdah-btn sabdah-btn--ghost">' . esc_html__( 'Search', 'sabdah-contact-form' ) . '</button>';
		echo '</div><div class="sabdah-entries-search__row sabdah-entries-search__dates">';
		echo '<label for="sabdah-start">' . esc_html__( 'From', 'sabdah-contact-form' ) . '</label><input type="date" id="sabdah-start" name="start" value="' . esc_attr( $state['start'] ) . '" />';
		echo '<label for="sabdah-end">' . esc_html__( 'To', 'sabdah-contact-form' ) . '</label><input type="date" id="sabdah-end" name="end" value="' . esc_attr( $state['end'] ) . '" />';
		if ( '' !== $state['s'] || $state['start'] || $state['end'] ) {
			echo '<a class="sabdah-link sabdah-entries-search__clear" href="' . esc_url( $filter ? add_query_arg( 'filter', $filter, self::url( $form['id'] ) ) : self::url( $form['id'] ) ) . '">' . esc_html__( 'Clear search', 'sabdah-contact-form' ) . '</a>';
		}
		echo '</div></form></div>';

		// Bulk form.
		$return = self::list_url( $form, $state );
		echo '<form id="sabdah-entries-form" class="sabdah-entries-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="sabdah_entries_bulk" />';
		echo '<input type="hidden" name="form_id" value="' . esc_attr( $form['id'] ) . '" />';
		echo '<input type="hidden" name="return" value="' . esc_attr( $return ) . '" />';
		echo '<input type="hidden" name="all" value="0" data-sabdah-all />';
		foreach ( array( 'filter', 'field', 'op', 's', 'start', 'end' ) as $k ) {
			echo '<input type="hidden" name="q_' . esc_attr( $k ) . '" value="' . esc_attr( $state[ $k ] ) . '" />';
		}
		wp_nonce_field( self::NONCE );

		self::render_tablenav( $form, $state, $total, $pages, 'top' );

		echo '<div class="sabdah-select-all-notice" hidden data-sabdah-select-all-notice><span data-sabdah-select-page-text>';
		/* translators: %s: number of entries on the page. */
		echo esc_html( sprintf( __( 'All %s entries on this page are selected.', 'sabdah-contact-form' ), number_format_i18n( count( $result['entries'] ) ) ) );
		echo '</span> ';
		if ( $total > count( $result['entries'] ) ) {
			/* translators: %s: total number of entries. */
			echo '<button type="button" class="button-link" data-sabdah-select-all>' . esc_html( sprintf( __( 'Select all %s entries.', 'sabdah-contact-form' ), number_format_i18n( $total ) ) ) . '</button>';
			/* translators: %s: total number of entries. */
			echo '<span data-sabdah-all-text hidden>' . esc_html( sprintf( __( 'All %s entries are selected.', 'sabdah-contact-form' ), number_format_i18n( $total ) ) ) . ' <button type="button" class="button-link" data-sabdah-clear-all>' . esc_html__( 'Clear selection', 'sabdah-contact-form' ) . '</button></span>';
		}
		echo '</div>';

		echo '<table class="widefat sabdah-entries-table"><thead>';
		self::render_head_row( $form, $state, $cols, 'head' );
		echo '</thead><tbody>';
		if ( ! $result['entries'] ) {
			$msgs = array(
				''       => __( 'This form has no entries yet.', 'sabdah-contact-form' ),
				'unread' => __( 'This form has no unread entries.', 'sabdah-contact-form' ),
				'star'   => __( 'This form has no starred entries.', 'sabdah-contact-form' ),
				'spam'   => __( 'This form has no spam.', 'sabdah-contact-form' ),
				'trash'  => __( 'The trash is empty.', 'sabdah-contact-form' ),
			);
			$msg  = ( '' !== $state['s'] || $state['start'] || $state['end'] ) ? __( 'No entries match your search.', 'sabdah-contact-form' ) : $msgs[ $filter ];
			echo '<tr class="sabdah-entries-table__empty"><td colspan="' . esc_attr( count( $cols ) + 3 ) . '">' . esc_html( $msg ) . '</td></tr>';
		}
		foreach ( $result['entries'] as $entry ) {
			self::render_row( $form, $entry, $cols, $filter, $return );
		}
		echo '</tbody><tfoot>';
		self::render_head_row( $form, $state, $cols, 'foot' );
		echo '</tfoot></table>';

		self::render_tablenav( $form, $state, $total, $pages, 'bottom' );
		echo '</form>';

		self::render_columns_modal( $form, $cols, $options );
		self::render_resend_modal( $form );

		if ( class_exists( 'Sabdah_Aarye' ) && method_exists( 'Sabdah_Aarye', 'box' ) ) {
			echo '<div class="sabdah-entries__aarye">';
			Sabdah_Aarye::box( 'entries' );
			echo '</div>';
		}
		echo '</div>';
		Sabdah_Admin::footer();
	}

	/**
	 * Bulk actions bar and pagination.
	 *
	 * @param array  $form  Form.
	 * @param array  $state State.
	 * @param int    $total Total.
	 * @param int    $pages Pages.
	 * @param string $which top|bottom.
	 */
	private static function render_tablenav( $form, $state, $total, $pages, $which ) {
		$filter = $state['filter'];
		echo '<div class="sabdah-tablenav sabdah-tablenav--' . esc_attr( $which ) . '">';
		echo '<div class="sabdah-tablenav__bulk">';
		echo '<label class="screen-reader-text" for="sabdah-bulk-' . esc_attr( $which ) . '">' . esc_html__( 'Bulk actions', 'sabdah-contact-form' ) . '</label>';
		echo '<select id="sabdah-bulk-' . esc_attr( $which ) . '" name="bulk_' . esc_attr( $which ) . '" data-sabdah-bulk><option value="">' . esc_html__( 'Bulk actions', 'sabdah-contact-form' ) . '</option>';
		foreach ( self::bulk_actions( $filter ) as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<button type="submit" class="sabdah-btn sabdah-btn--ghost" name="apply" value="' . esc_attr( $which ) . '" data-sabdah-apply="' . esc_attr( $which ) . '">' . esc_html__( 'Apply', 'sabdah-contact-form' ) . '</button>';
		if ( 'top' === $which && in_array( $filter, array( 'trash', 'spam' ), true ) && $total ) {
			$label = 'trash' === $filter ? __( 'Empty trash', 'sabdah-contact-form' ) : __( 'Delete all spam', 'sabdah-contact-form' );
			$url   = self::action_url(
				'sabdah_entries_empty',
				array(
					'form_id' => $form['id'],
					'status'  => $filter,
				)
			);
			echo '<a class="sabdah-btn sabdah-btn--danger" href="' . esc_url( $url ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete these entries for good? This cannot be undone.', 'sabdah-contact-form' ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</div>';
		echo '<div class="sabdah-tablenav__pages">';
		/* translators: %s: number of entries. */
		echo '<span class="sabdah-tablenav__count">' . esc_html( sprintf( _n( '%s item', '%s items', $total, 'sabdah-contact-form' ), number_format_i18n( $total ) ) ) . '</span>';
		if ( $pages > 1 ) {
			$cur  = min( $state['paged'], $pages );
			$nav  = array(
				'first' => array( 1, '«', __( 'First page', 'sabdah-contact-form' ) ),
				'prev'  => array( max( 1, $cur - 1 ), '‹', __( 'Previous page', 'sabdah-contact-form' ) ),
				'next'  => array( min( $pages, $cur + 1 ), '›', __( 'Next page', 'sabdah-contact-form' ) ),
				'last'  => array( $pages, '»', __( 'Last page', 'sabdah-contact-form' ) ),
			);
			$link = static function ( $key ) use ( $nav, $cur, $form, $state ) {
				list( $p, $sym, $label ) = $nav[ $key ];
				$off                     = ( in_array( $key, array( 'first', 'prev' ), true ) && 1 === $cur ) || ( in_array( $key, array( 'next', 'last' ), true ) && $p === $cur );
				if ( $off ) {
					return '<span class="sabdah-page-btn is-disabled" aria-hidden="true">' . esc_html( $sym ) . '</span>';
				}
				return '<a class="sabdah-page-btn" href="' . esc_url( self::list_url( $form, $state, array( 'paged' => $p ) ) ) . '"><span class="screen-reader-text">' . esc_html( $label ) . '</span><span aria-hidden="true">' . esc_html( $sym ) . '</span></a>';
			};
			echo '<span class="sabdah-pagination">' . $link( 'first' ) . $link( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure.
			/* translators: 1: current page, 2: total pages. */
			echo '<span class="sabdah-pagination__text">' . esc_html( sprintf( __( '%1$s of %2$s', 'sabdah-contact-form' ), number_format_i18n( $cur ), number_format_i18n( $pages ) ) ) . '</span>';
			echo $link( 'next' ) . $link( 'last' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure.
		}
		echo '</div></div>';
	}

	/**
	 * Table head or foot row.
	 *
	 * @param array  $form  Form.
	 * @param array  $state State.
	 * @param array  $cols  Columns.
	 * @param string $where head|foot.
	 */
	private static function render_head_row( $form, $state, $cols, $where ) {
		echo '<tr>';
		echo '<td class="sabdah-col-check"><label class="screen-reader-text" for="sabdah-check-all-' . esc_attr( $where ) . '">' . esc_html__( 'Select all', 'sabdah-contact-form' ) . '</label><input type="checkbox" id="sabdah-check-all-' . esc_attr( $where ) . '" data-sabdah-check-all /></td>';
		echo '<td class="sabdah-col-star"><span class="screen-reader-text">' . esc_html__( 'Star', 'sabdah-contact-form' ) . '</span></td>';
		foreach ( $cols as $key => $label ) {
			$key = (string) $key;
			if ( self::sortable( $form, $key ) ) {
				$is    = $state['orderby'] === $key;
				$next  = $is && 'desc' === $state['order'] ? 'asc' : ( $is ? 'desc' : ( 'date_created' === $key || 'id' === $key ? 'desc' : 'asc' ) );
				$url   = self::list_url(
					$form,
					$state,
					array(
						'orderby' => $key,
						'order'   => $next,
						'paged'   => '',
					)
				);
				$class = 'sabdah-sort' . ( $is ? ' is-sorted is-' . $state['order'] : '' );
				$aria  = $is ? ( 'asc' === $state['order'] ? 'ascending' : 'descending' ) : 'none';
				echo '<th scope="col" class="sabdah-col" aria-sort="' . esc_attr( $aria ) . '"><a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '<span class="sabdah-sort__icon" aria-hidden="true"></span></a></th>';
			} else {
				echo '<th scope="col" class="sabdah-col">' . esc_html( $label ) . '</th>';
			}
		}
		echo '<td class="sabdah-col-gear"><button type="button" class="sabdah-gear" data-sabdah-open="sabdah-columns-modal" title="' . esc_attr__( 'Choose columns', 'sabdah-contact-form' ) . '"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Choose columns', 'sabdah-contact-form' ) . '</span></button></td>';
		echo '</tr>';
	}

	/**
	 * One table row.
	 *
	 * @param array  $form   Form.
	 * @param array  $entry  Entry.
	 * @param array  $cols   Columns.
	 * @param string $filter Filter.
	 * @param string $return Return URL.
	 */
	private static function render_row( $form, $entry, $cols, $filter, $return ) {
		$id      = (int) $entry['id'];
		$detail  = add_query_arg( 'filter', $filter, self::url( $form['id'], $id ) );
		$detail  = $filter ? $detail : self::url( $form['id'], $id );
		$classes = 'sabdah-entry-row' . ( $entry['is_read'] ? '' : ' is-unread' ) . ( $entry['is_starred'] ? ' is-starred' : '' );
		echo '<tr class="' . esc_attr( $classes ) . '" data-entry="' . esc_attr( $id ) . '">';
		/* translators: %d: entry id. */
		echo '<th scope="row" class="sabdah-col-check"><label class="screen-reader-text" for="sabdah-cb-' . esc_attr( $id ) . '">' . esc_html( sprintf( __( 'Select entry %d', 'sabdah-contact-form' ), $id ) ) . '</label><input type="checkbox" id="sabdah-cb-' . esc_attr( $id ) . '" name="lids[]" value="' . esc_attr( $id ) . '" data-sabdah-cb /></th>';
		$star_label = $entry['is_starred'] ? __( 'Remove star', 'sabdah-contact-form' ) : __( 'Add star', 'sabdah-contact-form' );
		echo '<td class="sabdah-col-star"><button type="button" class="sabdah-star' . ( $entry['is_starred'] ? ' is-on' : '' ) . '" data-sabdah-star="' . esc_attr( $id ) . '" aria-pressed="' . ( $entry['is_starred'] ? 'true' : 'false' ) . '" title="' . esc_attr( $star_label ) . '"><span class="dashicons dashicons-star-' . ( $entry['is_starred'] ? 'filled' : 'empty' ) . '" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $star_label ) . '</span></button></td>';
		$first = true;
		foreach ( $cols as $key => $label ) {
			$value = self::cell( $form, $entry, (string) $key );
			echo '<td class="sabdah-col" data-colname="' . esc_attr( $label ) . '">';
			if ( $first ) {
				$shown = '' !== $value ? $value : esc_html( '#' . $id );
				echo '<a class="sabdah-entry-link" href="' . esc_url( $detail ) . '">' . $shown . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cell().
				self::render_row_actions( $form, $entry, $filter, $detail, $return );
				$first = false;
			} else {
				echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cell().
			}
			echo '</td>';
		}
		echo '<td class="sabdah-col-gear"></td></tr>';
	}

	/**
	 * Hover actions below the first cell.
	 *
	 * @param array  $form   Form.
	 * @param array  $entry  Entry.
	 * @param string $filter Filter.
	 * @param string $detail Detail URL.
	 * @param string $return Return URL.
	 */
	private static function render_row_actions( $form, $entry, $filter, $detail, $return ) {
		$id  = (int) $entry['id'];
		$act = static function ( $do ) use ( $id, $return ) {
			return self::action_url(
				'sabdah_entry_action',
				array(
					'lid'    => $id,
					'do'     => $do,
					'return' => rawurlencode( $return ),
				)
			);
		};
		$out = array( '<a href="' . esc_url( $detail ) . '">' . esc_html__( 'View', 'sabdah-contact-form' ) . '</a>' );
		if ( 'trash' === $filter ) {
			$out[] = '<a href="' . esc_url( $act( 'restore' ) ) . '">' . esc_html__( 'Restore', 'sabdah-contact-form' ) . '</a>';
			$out[] = '<a class="is-danger" href="' . esc_url( $act( 'delete' ) ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete this entry for good? This cannot be undone.', 'sabdah-contact-form' ) . '">' . esc_html__( 'Delete permanently', 'sabdah-contact-form' ) . '</a>';
		} elseif ( 'spam' === $filter ) {
			$out[] = '<a href="' . esc_url( $act( 'unspam' ) ) . '">' . esc_html__( 'Not spam', 'sabdah-contact-form' ) . '</a>';
			$out[] = '<a class="is-danger" href="' . esc_url( $act( 'delete' ) ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete this entry for good? This cannot be undone.', 'sabdah-contact-form' ) . '">' . esc_html__( 'Delete permanently', 'sabdah-contact-form' ) . '</a>';
		} else {
			$out[] = '<a href="' . esc_url( $act( $entry['is_read'] ? 'unread' : 'read' ) ) . '" data-sabdah-read="' . esc_attr( $id ) . '">' . ( $entry['is_read'] ? esc_html__( 'Mark unread', 'sabdah-contact-form' ) : esc_html__( 'Mark read', 'sabdah-contact-form' ) ) . '</a>';
			$out[] = '<a class="is-danger" href="' . esc_url( $act( 'spam' ) ) . '">' . esc_html__( 'Spam', 'sabdah-contact-form' ) . '</a>';
			$out[] = '<a class="is-danger" href="' . esc_url( $act( 'trash' ) ) . '">' . esc_html__( 'Trash', 'sabdah-contact-form' ) . '</a>';
		}
		echo '<div class="sabdah-row-actions">' . implode( ' <span class="sabdah-sep" aria-hidden="true">|</span> ', $out ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	}

	/**
	 * Column picker modal.
	 *
	 * @param array $form    Form.
	 * @param array $cols    Active columns.
	 * @param array $options All columns.
	 */
	private static function render_columns_modal( $form, $cols, $options ) {
		echo '<div class="sabdah-modal" id="sabdah-columns-modal" hidden role="dialog" aria-modal="true" aria-labelledby="sabdah-columns-title"><div class="sabdah-modal__box sabdah-modal__box--small">';
		echo '<div class="sabdah-modal__head"><div><h2 class="sabdah-modal__title" id="sabdah-columns-title">' . esc_html__( 'Table columns', 'sabdah-contact-form' ) . '</h2><p class="sabdah-modal__sub">' . esc_html__( 'Drag to change the order. Click a column to move it between the lists.', 'sabdah-contact-form' ) . '</p></div>';
		echo '<button type="button" class="sabdah-modal__close" data-sabdah-close><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Close', 'sabdah-contact-form' ) . '</span></button></div>';
		echo '<div class="sabdah-modal__body"><div class="sabdah-columns">';
		echo '<div class="sabdah-columns__list"><h3>' . esc_html__( 'Shown columns', 'sabdah-contact-form' ) . '</h3><ul data-sabdah-cols="active">';
		foreach ( $cols as $key => $label ) {
			self::render_col_item( $key, $label, true );
		}
		echo '</ul></div><div class="sabdah-columns__list"><h3>' . esc_html__( 'Hidden columns', 'sabdah-contact-form' ) . '</h3><ul data-sabdah-cols="inactive">';
		foreach ( $options as $key => $label ) {
			if ( ! isset( $cols[ $key ] ) ) {
				self::render_col_item( $key, $label, false );
			}
		}
		echo '</ul></div></div></div>';
		echo '<div class="sabdah-modal__foot"><button type="button" class="sabdah-btn sabdah-btn--ghost" data-sabdah-close>' . esc_html__( 'Cancel', 'sabdah-contact-form' ) . '</button><button type="button" class="sabdah-btn" data-sabdah-save-columns="' . esc_attr( $form['id'] ) . '">' . esc_html__( 'Save', 'sabdah-contact-form' ) . '</button></div>';
		echo '</div></div>';
	}

	/**
	 * One item of the column picker.
	 *
	 * @param string $key    Key.
	 * @param string $label  Label.
	 * @param bool   $active Shown.
	 */
	private static function render_col_item( $key, $label, $active ) {
		echo '<li draggable="true" data-key="' . esc_attr( $key ) . '"><span class="dashicons dashicons-menu sabdah-columns__handle" aria-hidden="true"></span><button type="button" class="sabdah-columns__item" data-sabdah-col-move>' . esc_html( $label ) . '</button>';
		echo '<button type="button" class="sabdah-columns__up" data-sabdah-col-up title="' . esc_attr__( 'Move up', 'sabdah-contact-form' ) . '"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Move up', 'sabdah-contact-form' ) . '</span></button></li>';
		unset( $active );
	}

	/**
	 * Notifications that can be resent: id => array( name, active ).
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function resend_list( $form ) {
		$out = array();
		foreach ( (array) $form['notifications'] as $id => $n ) {
			if ( ! is_array( $n ) ) {
				continue;
			}
			$event = isset( $n['event'] ) ? $n['event'] : 'form_submission';
			if ( '' !== $event && 'form_submission' !== $event ) {
				continue;
			}
			$out[ (string) ( isset( $n['id'] ) ? $n['id'] : $id ) ] = array(
				'name'   => isset( $n['name'] ) && '' !== $n['name'] ? $n['name'] : __( 'Notification', 'sabdah-contact-form' ),
				'active' => ! isset( $n['isActive'] ) || ! empty( $n['isActive'] ),
			);
		}
		return $out;
	}

	/**
	 * Resend fields (checkbox list + override email).
	 *
	 * @param array  $form   Form.
	 * @param string $prefix Id prefix.
	 */
	private static function render_resend_fields( $form, $prefix ) {
		$list = self::resend_list( $form );
		if ( ! $list ) {
			echo '<p class="sabdah-muted">' . esc_html__( 'This form has no notifications to send.', 'sabdah-contact-form' ) . '</p>';
			echo '<p><a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url(
				Sabdah_Admin::url(
					array(
						'id'      => $form['id'],
						'view'    => 'settings',
						'subview' => 'notification',
					)
				)
			) . '">' . esc_html__( 'Set up notifications', 'sabdah-contact-form' ) . '</a></p>';
			return false;
		}
		echo '<fieldset class="sabdah-resend"><legend class="screen-reader-text">' . esc_html__( 'Notifications', 'sabdah-contact-form' ) . '</legend>';
		foreach ( $list as $id => $n ) {
			echo '<label class="sabdah-check"><input type="checkbox" value="' . esc_attr( $id ) . '" data-sabdah-notif /> ' . esc_html( $n['name'] );
			if ( ! $n['active'] ) {
				echo ' <span class="sabdah-badge">' . esc_html__( 'Inactive', 'sabdah-contact-form' ) . '</span>';
			}
			echo '</label>';
		}
		echo '</fieldset>';
		echo '<p class="sabdah-resend__to"><label for="' . esc_attr( $prefix ) . '-to">' . esc_html__( 'Send to (optional)', 'sabdah-contact-form' ) . '</label>';
		echo '<input type="email" id="' . esc_attr( $prefix ) . '-to" class="sabdah-wide" data-sabdah-resend-to placeholder="' . esc_attr__( 'name@example.com', 'sabdah-contact-form' ) . '" />';
		echo '<span class="description">' . esc_html__( 'Leave empty to use the addresses set in each notification.', 'sabdah-contact-form' ) . '</span></p>';
		return true;
	}

	/**
	 * Resend modal for the list.
	 *
	 * @param array $form Form.
	 */
	private static function render_resend_modal( $form ) {
		echo '<div class="sabdah-modal" id="sabdah-resend-modal" hidden role="dialog" aria-modal="true" aria-labelledby="sabdah-resend-title"><div class="sabdah-modal__box sabdah-modal__box--small" data-sabdah-resend-box>';
		echo '<div class="sabdah-modal__head"><h2 class="sabdah-modal__title" id="sabdah-resend-title">' . esc_html__( 'Resend notifications', 'sabdah-contact-form' ) . '</h2>';
		echo '<button type="button" class="sabdah-modal__close" data-sabdah-close><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Close', 'sabdah-contact-form' ) . '</span></button></div>';
		echo '<div class="sabdah-modal__body"><p>' . esc_html__( 'Choose the notifications to send again for the selected entries.', 'sabdah-contact-form' ) . '</p>';
		$ok = self::render_resend_fields( $form, 'sabdah-bulk-resend' );
		echo '<div class="sabdah-resend__result" data-sabdah-resend-result role="status" aria-live="polite"></div></div>';
		echo '<div class="sabdah-modal__foot"><button type="button" class="sabdah-btn sabdah-btn--ghost" data-sabdah-close>' . esc_html__( 'Close', 'sabdah-contact-form' ) . '</button>';
		if ( $ok ) {
			echo '<button type="button" class="sabdah-btn" data-sabdah-resend="bulk">' . esc_html__( 'Resend', 'sabdah-contact-form' ) . '</button>';
		}
		echo '</div></div></div>';
	}

	/**
	 * Entry detail (and edit mode).
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 */
	private static function render_detail( $form, $entry ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen mode only.
		$edit   = isset( $_GET['edit'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Back link filter only.
		$filter = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : '';
		$filter = in_array( $filter, array( 'unread', 'star', 'spam', 'trash' ), true ) ? $filter : '';
		$id     = (int) $entry['id'];
		$self   = self::url( $form['id'], $id );
		$list   = $filter ? add_query_arg( 'filter', $filter, self::url( $form['id'] ) ) : self::url( $form['id'] );
		if ( 'spam' === $entry['status'] || 'trash' === $entry['status'] ) {
			$list = add_query_arg( 'filter', $entry['status'], self::url( $form['id'] ) );
		}

		Sabdah_Admin::header( $form, 'entries' );
		self::render_message();

		echo '<div class="sabdah-entry-top"><a class="sabdah-link sabdah-back" href="' . esc_url( $list ) . '"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>' . esc_html__( 'Back to entries', 'sabdah-contact-form' ) . '</a>';
		if ( 'active' !== $entry['status'] ) {
			echo ' <span class="sabdah-badge sabdah-badge--warn">' . ( 'spam' === $entry['status'] ? esc_html__( 'This entry is marked as spam', 'sabdah-contact-form' ) : esc_html__( 'This entry is in the trash', 'sabdah-contact-form' ) ) . '</span>';
		}
		echo '</div>';

		if ( $edit ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sabdah-entry-edit-form" enctype="multipart/form-data">';
			echo '<input type="hidden" name="action" value="sabdah_entry_save" /><input type="hidden" name="lid" value="' . esc_attr( $id ) . '" />';
			wp_nonce_field( self::NONCE );
		}
		echo '<div class="sabdah-entry-layout"><div class="sabdah-entry-main">';

		// Main box.
		$nb = Sabdah_Entries::neighbours( $entry );
		echo '<section class="sabdah-card sabdah-entry-box" data-sabdah-entry-box>';
		echo '<div class="sabdah-card__head"><h2 class="sabdah-card__title">';
		/* translators: 1: form title, 2: entry id. */
		echo esc_html( sprintf( __( '%1$s : Entry # %2$d', 'sabdah-contact-form' ), $form['title'], $id ) );
		echo '</h2><div class="sabdah-entry-box__tools">';
		if ( ! $edit ) {
			echo '<label class="sabdah-check sabdah-show-empty"><input type="checkbox" data-sabdah-show-empty /> ' . esc_html__( 'show empty fields', 'sabdah-contact-form' ) . '</label>';
		}
		echo '<span class="sabdah-entry-nav">';
		$nav = array(
			'prev' => array( $nb['prev'], 'dashicons-arrow-left-alt2', __( 'Newer entry', 'sabdah-contact-form' ) ),
			'next' => array( $nb['next'], 'dashicons-arrow-right-alt2', __( 'Older entry', 'sabdah-contact-form' ) ),
		);
		foreach ( $nav as $k => $n ) {
			if ( $n[0] ) {
				$u = self::url( $form['id'], $n[0] );
				$u = $filter ? add_query_arg( 'filter', $filter, $u ) : $u;
				echo '<a class="sabdah-entry-nav__btn" rel="' . esc_attr( $k ) . '" href="' . esc_url( $u ) . '" title="' . esc_attr( $n[2] ) . '"><span class="dashicons ' . esc_attr( $n[1] ) . '" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $n[2] ) . '</span></a>';
			} else {
				echo '<span class="sabdah-entry-nav__btn is-disabled" aria-hidden="true"><span class="dashicons ' . esc_attr( $n[1] ) . '"></span></span>';
			}
		}
		echo '</span></div></div>';
		if ( $edit ) {
			self::render_edit_fields( $form, $entry );
		} else {
			self::render_values( $form, $entry, true );
		}
		echo '</section>';

		if ( ! $edit ) {
			self::render_notes( $form, $entry );
		}
		echo '</div><aside class="sabdah-entry-side">';
		self::render_entry_box( $form, $entry, $edit, $self );
		if ( ! $edit ) {
			if ( 'active' === $entry['status'] ) {
				echo '<section class="sabdah-card sabdah-side-box" data-sabdah-resend-box data-entry="' . esc_attr( $id ) . '"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Notifications', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
				if ( self::render_resend_fields( $form, 'sabdah-resend' ) ) {
					echo '<p><button type="button" class="sabdah-btn sabdah-btn--ghost" data-sabdah-resend="single">' . esc_html__( 'Resend', 'sabdah-contact-form' ) . '</button></p>';
					echo '<div class="sabdah-resend__result" data-sabdah-resend-result role="status" aria-live="polite"></div>';
				}
				echo '</div></section>';
			}
			echo '<section class="sabdah-card sabdah-side-box"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Print entry', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
			echo '<p><label class="sabdah-check"><input type="checkbox" data-sabdah-print-notes checked /> ' . esc_html__( 'Include notes', 'sabdah-contact-form' ) . '</label></p>';
			echo '<p><button type="button" class="sabdah-btn sabdah-btn--ghost" data-sabdah-print="' . esc_attr( $id ) . '"><span class="dashicons dashicons-printer" aria-hidden="true"></span>' . esc_html__( 'Print', 'sabdah-contact-form' ) . '</button></p>';
			echo '</div></section>';
			if ( class_exists( 'Sabdah_Aarye' ) && method_exists( 'Sabdah_Aarye', 'box' ) ) {
				Sabdah_Aarye::box( 'entry' );
			}
		}
		echo '</aside></div>';
		if ( $edit ) {
			echo '</form>';
		}
		Sabdah_Admin::footer();
	}

	/**
	 * Field values table (used by detail and print).
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @param bool  $admin Admin screen (hide empty rows behind a toggle).
	 */
	public static function render_values( $form, $entry, $admin = true ) {
		echo '<table class="sabdah-entry-values" role="presentation"><tbody>';
		$shown = 0;
		foreach ( (array) $form['fields'] as $field ) {
			if ( ! isset( $field['id'], $field['type'] ) ) {
				continue;
			}
			if ( 'section' === $field['type'] ) {
				echo '<tr class="sabdah-entry-values__section"><th colspan="2">' . esc_html( self::label( $field ) ) . '</th></tr>';
				continue;
			}
			if ( ! self::has_value( $field ) ) {
				continue;
			}
			$empty = self::is_empty( $field, $entry );
			if ( $empty && ! $admin ) {
				continue;
			}
			$value = $empty ? '' : self::display( $field, $entry, 'html' );
			$cls   = $empty ? ' is-empty' : '';
			++$shown;
			echo '<tr class="sabdah-entry-values__label' . esc_attr( $cls ) . '"><th colspan="2">' . esc_html( self::label( $field ) ) . '</th></tr>';
			echo '<tr class="sabdah-entry-values__value' . esc_attr( $cls ) . '"><td colspan="2">' . ( '' !== $value ? wp_kses_post( $value ) : '&nbsp;' ) . '</td></tr>';
		}
		if ( ! $shown ) {
			echo '<tr><td colspan="2">' . esc_html__( 'This entry has no values.', 'sabdah-contact-form' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Sidebar box with entry info and actions.
	 *
	 * @param array  $form  Form.
	 * @param array  $entry Entry.
	 * @param bool   $edit  Edit mode.
	 * @param string $self  Detail URL.
	 */
	private static function render_entry_box( $form, $entry, $edit, $self ) {
		$id   = (int) $entry['id'];
		$back = self::url( $form['id'] );
		$act  = static function ( $do, $return ) use ( $id ) {
			return self::action_url(
				'sabdah_entry_action',
				array(
					'lid'    => $id,
					'do'     => $do,
					'return' => rawurlencode( $return ),
				)
			);
		};
		echo '<section class="sabdah-card sabdah-side-box"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Entry', 'sabdah-contact-form' ) . '</h2>';
		if ( ! $edit ) {
			$label = $entry['is_starred'] ? __( 'Remove star', 'sabdah-contact-form' ) : __( 'Add star', 'sabdah-contact-form' );
			echo '<button type="button" class="sabdah-star' . ( $entry['is_starred'] ? ' is-on' : '' ) . '" data-sabdah-star="' . esc_attr( $id ) . '" aria-pressed="' . ( $entry['is_starred'] ? 'true' : 'false' ) . '" title="' . esc_attr( $label ) . '"><span class="dashicons dashicons-star-' . ( $entry['is_starred'] ? 'filled' : 'empty' ) . '" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $label ) . '</span></button>';
		}
		echo '</div><div class="sabdah-card__body"><dl class="sabdah-meta">';
		$rows = array(
			__( 'Entry ID', 'sabdah-contact-form' )     => esc_html( (string) $id ),
			__( 'Submitted on', 'sabdah-contact-form' ) => esc_html( Sabdah_Admin::date( $entry['date_created'] ) ),
		);
		if ( $entry['date_updated'] && $entry['date_updated'] !== $entry['date_created'] ) {
			$rows[ __( 'Updated on', 'sabdah-contact-form' ) ] = esc_html( Sabdah_Admin::date( $entry['date_updated'] ) );
		}
		if ( '' !== (string) $entry['ip'] ) {
			$rows[ __( 'User IP', 'sabdah-contact-form' ) ] = esc_html( $entry['ip'] );
		}
		if ( '' !== (string) $entry['user_agent'] ) {
			$rows[ __( 'Browser', 'sabdah-contact-form' ) ] = '<span title="' . esc_attr( $entry['user_agent'] ) . '">' . esc_html( self::short_agent( $entry['user_agent'] ) ) . '</span>';
		}
		if ( '' !== (string) $entry['source_url'] ) {
			$path = wp_parse_url( $entry['source_url'], PHP_URL_PATH );
			$rows[ __( 'Source page', 'sabdah-contact-form' ) ] = '<a href="' . esc_url( $entry['source_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $path ? $path : $entry['source_url'] ) . ' <span class="dashicons dashicons-external" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( '(opens in a new tab)', 'sabdah-contact-form' ) . '</span></a>';
		}
		if ( $entry['created_by'] ) {
			$u = get_userdata( $entry['created_by'] );
			if ( $u ) {
				$rows[ __( 'User', 'sabdah-contact-form' ) ] = '<a href="' . esc_url( get_edit_user_link( $u->ID ) ) . '">' . esc_html( $u->display_name ) . '</a>';
			}
		}
		$status = array(
			'active' => __( 'Active', 'sabdah-contact-form' ),
			'spam'   => __( 'Spam', 'sabdah-contact-form' ),
			'trash'  => __( 'Trash', 'sabdah-contact-form' ),
		);
		$rows[ __( 'Status', 'sabdah-contact-form' ) ] = esc_html( isset( $status[ $entry['status'] ] ) ? $status[ $entry['status'] ] : $entry['status'] );
		foreach ( $rows as $label => $value ) {
			echo '<div class="sabdah-meta__row"><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Values escaped above.
		}
		echo '</dl></div><div class="sabdah-card__foot sabdah-entry-actions">';
		if ( $edit ) {
			echo '<a class="sabdah-btn sabdah-btn--ghost" href="' . esc_url( $self ) . '">' . esc_html__( 'Cancel', 'sabdah-contact-form' ) . '</a>';
			echo '<button type="submit" class="sabdah-btn">' . esc_html__( 'Update', 'sabdah-contact-form' ) . '</button>';
		} else {
			echo '<span class="sabdah-entry-actions__links">';
			if ( 'active' === $entry['status'] ) {
				echo '<a class="is-danger" href="' . esc_url( $act( 'trash', $back ) ) . '">' . esc_html__( 'Move to trash', 'sabdah-contact-form' ) . '</a>';
				echo '<a class="is-danger" href="' . esc_url( $act( 'spam', $back ) ) . '">' . esc_html__( 'Mark as spam', 'sabdah-contact-form' ) . '</a>';
			} else {
				$label = 'spam' === $entry['status'] ? __( 'Not spam', 'sabdah-contact-form' ) : __( 'Restore', 'sabdah-contact-form' );
				echo '<a href="' . esc_url( $act( 'spam' === $entry['status'] ? 'unspam' : 'restore', $self ) ) . '">' . esc_html( $label ) . '</a>';
				echo '<a class="is-danger" href="' . esc_url( $act( 'delete', add_query_arg( 'filter', $entry['status'], $back ) ) ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete this entry for good? This cannot be undone.', 'sabdah-contact-form' ) . '">' . esc_html__( 'Delete permanently', 'sabdah-contact-form' ) . '</a>';
			}
			echo '</span><a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url( add_query_arg( 'edit', 1, $self ) ) . '">' . esc_html__( 'Edit', 'sabdah-contact-form' ) . '</a>';
		}
		echo '</div></section>';
	}

	/**
	 * Notes box.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 */
	private static function render_notes( $form, $entry ) {
		$notes = Sabdah_Entries::notes( $entry['id'] );
		echo '<section class="sabdah-card sabdah-notes" id="sabdah-notes"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Notes', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		if ( $notes ) {
			echo '<ul class="sabdah-notes__list">';
			foreach ( $notes as $note ) {
				self::render_note( $note, $entry, true );
			}
			echo '</ul>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sabdah-notes__form">';
		echo '<input type="hidden" name="action" value="sabdah_entry_note" /><input type="hidden" name="lid" value="' . esc_attr( $entry['id'] ) . '" />';
		wp_nonce_field( self::NONCE );
		echo '<label class="screen-reader-text" for="sabdah-note">' . esc_html__( 'Add a note', 'sabdah-contact-form' ) . '</label><textarea id="sabdah-note" name="note" rows="4" class="sabdah-wide" placeholder="' . esc_attr__( 'Write a note about this entry…', 'sabdah-contact-form' ) . '"></textarea>';
		echo '<div class="sabdah-notes__actions"><button type="submit" class="sabdah-btn sabdah-btn--ghost">' . esc_html__( 'Add note', 'sabdah-contact-form' ) . '</button>';
		$emails = self::entry_emails( $form, $entry );
		if ( $emails ) {
			echo '<label class="screen-reader-text" for="sabdah-note-email">' . esc_html__( 'Also email this note to', 'sabdah-contact-form' ) . '</label><select id="sabdah-note-email" name="note_email"><option value="">' . esc_html__( 'Also email this note to…', 'sabdah-contact-form' ) . '</option>';
			foreach ( $emails as $email ) {
				echo '<option value="' . esc_attr( $email ) . '">' . esc_html( $email ) . '</option>';
			}
			echo '</select>';
		}
		echo '</div></form></div></section>';
	}

	/**
	 * One note.
	 *
	 * @param array $note    Note row.
	 * @param array $entry   Entry.
	 * @param bool  $actions Show delete link.
	 */
	public static function render_note( $note, $entry, $actions = true ) {
		$type  = in_array( $note['note_type'], array( 'user', 'notification', 'system' ), true ) ? $note['note_type'] : 'user';
		$icons = array(
			'user'         => 'dashicons-admin-users',
			'notification' => 'dashicons-email-alt',
			'system'       => 'dashicons-info-outline',
		);
		echo '<li class="sabdah-note sabdah-note--' . esc_attr( $type ) . '">';
		echo '<span class="sabdah-note__icon dashicons ' . esc_attr( $icons[ $type ] ) . '" aria-hidden="true"></span><div class="sabdah-note__body">';
		$name = '' !== (string) $note['user_name'] ? $note['user_name'] : __( 'Sabdah', 'sabdah-contact-form' );
		echo '<div class="sabdah-note__meta"><strong>' . esc_html( $name ) . '</strong> <span class="sabdah-note__date">' . esc_html( Sabdah_Admin::date( $note['date_created'] ) ) . '</span>';
		if ( $actions && 'user' === $type && (int) $note['user_id'] === get_current_user_id() ) {
			$url = self::action_url(
				'sabdah_entry_note_delete',
				array(
					'note' => (int) $note['id'],
					'lid'  => (int) $entry['id'],
				)
			);
			echo ' <a class="sabdah-note__delete" href="' . esc_url( $url ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete this note?', 'sabdah-contact-form' ) . '">' . esc_html__( 'Delete', 'sabdah-contact-form' ) . '</a>';
		}
		echo '</div><div class="sabdah-note__text">';
		if ( 'user' === $type ) {
			echo nl2br( esc_html( $note['value'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		} else {
			echo wp_kses_post( wpautop( $note['value'] ) );
		}
		echo '</div></div></li>';
	}

	/**
	 * Email addresses stored in an entry.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @return array
	 */
	private static function entry_emails( $form, $entry ) {
		$out = array();
		foreach ( (array) $form['fields'] as $field ) {
			if ( isset( $field['type'], $field['id'] ) && 'email' === $field['type'] ) {
				$v = isset( $entry[ (string) $field['id'] ] ) ? (string) $entry[ (string) $field['id'] ] : '';
				if ( is_email( $v ) ) {
					$out[] = $v;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Inputs to edit an entry.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 */
	private static function render_edit_fields( $form, $entry ) {
		echo '<div class="sabdah-entry-edit">';
		foreach ( (array) $form['fields'] as $field ) {
			if ( ! isset( $field['id'], $field['type'] ) ) {
				continue;
			}
			if ( 'section' === $field['type'] ) {
				echo '<h3 class="sabdah-entry-edit__section">' . esc_html( self::label( $field ) ) . '</h3>';
				continue;
			}
			if ( ! self::has_value( $field ) ) {
				continue;
			}
			$fid   = (int) $field['id'];
			$label = self::label( $field );
			echo '<div class="sabdah-entry-edit__field sabdah-entry-edit__field--' . esc_attr( $field['type'] ) . '">';
			if ( 'fileupload' === $field['type'] ) {
				echo '<div class="sabdah-entry-edit__label">' . esc_html( $label ) . '</div>';
				$files = self::files( $entry, (string) $fid );
				if ( $files ) {
					echo '<ul class="sabdah-file-list">';
					foreach ( $files as $i => $url ) {
						echo '<li><a class="sabdah-file-link" href="' . esc_url( self::file_url( $entry['id'], (string) $fid, $i ) ) . '"><span class="dashicons dashicons-media-default" aria-hidden="true"></span>' . esc_html( wp_basename( wp_parse_url( $url, PHP_URL_PATH ) ) ) . '</a>';
						echo ' <label class="sabdah-check sabdah-check--inline"><input type="checkbox" name="sabdah_remove_file[' . esc_attr( $fid ) . '][]" value="' . esc_attr( $i ) . '" /> ' . esc_html__( 'Remove', 'sabdah-contact-form' ) . '</label></li>';
					}
					echo '</ul>';
				} else {
					echo '<p class="sabdah-muted">' . esc_html__( 'No files.', 'sabdah-contact-form' ) . '</p>';
				}
				echo '</div>';
				continue;
			}
			$value = self::edit_value( $field, $entry );
			$obj   = self::field_obj( $field );
			$html  = '';
			if ( $obj && method_exists( $obj, 'input_html' ) ) {
				$html = (string) $obj->input_html( $field, $value, $form, 'admin' );
			}
			$subs = self::sub_inputs( $field );
			if ( '' !== $html ) {
				echo '<div class="sabdah-entry-edit__label" id="sabdah-edit-label-' . esc_attr( $fid ) . '">' . esc_html( $label ) . '</div>';
				echo '<div class="sabdah-entry-edit__input" role="group" aria-labelledby="sabdah-edit-label-' . esc_attr( $fid ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field class markup, escaped by the field class.
			} elseif ( $subs ) {
				echo '<fieldset><legend class="sabdah-entry-edit__label">' . esc_html( $label ) . '</legend><div class="sabdah-entry-edit__subs">';
				foreach ( $subs as $in ) {
					$name = 'input_' . str_replace( '.', '_', $in['id'] );
					$val  = isset( $entry[ $in['id'] ] ) ? (string) $entry[ $in['id'] ] : '';
					echo '<p><label for="sabdah-' . esc_attr( $name ) . '">' . esc_html( $in['label'] ) . '</label><input type="text" class="sabdah-wide" id="sabdah-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" /></p>';
				}
				echo '</div></fieldset>';
			} elseif ( ! is_scalar( $value ) || in_array( $field['type'], array( 'consent', 'list' ), true ) ) {
				// No editor for this value type here: show it, keep it unchanged.
				echo '<div class="sabdah-entry-edit__label">' . esc_html( $label ) . '</div>';
				echo '<div class="sabdah-entry-edit__readonly">' . wp_kses_post( self::display( $field, $entry, 'html' ) ) . '</div>';
				echo '<p class="description">' . esc_html__( 'This value cannot be changed here.', 'sabdah-contact-form' ) . '</p>';
			} else {
				$val  = (string) $value;
				$name = 'input_' . $fid;
				echo '<label class="sabdah-entry-edit__label" for="sabdah-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
				if ( in_array( $field['type'], array( 'textarea', 'list' ), true ) || false !== strpos( $val, "\n" ) ) {
					echo '<textarea class="sabdah-wide" rows="4" id="sabdah-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
				} else {
					echo '<input type="text" class="sabdah-wide" id="sabdah-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" />';
				}
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Current value of a field for the edit inputs.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string|array
	 */
	private static function edit_value( $field, $entry ) {
		$key  = (string) $field['id'];
		$subs = self::sub_inputs( $field );
		if ( $subs ) {
			$v = array();
			foreach ( $entry as $k => $val ) {
				if ( 0 === strpos( (string) $k, $key . '.' ) ) {
					$v[ (string) $k ] = $val;
				}
			}
			return $v;
		}
		$raw = isset( $entry[ $key ] ) ? $entry[ $key ] : '';
		if ( 'list' === $field['type'] && is_string( $raw ) && '' !== $raw ) {
			$json = json_decode( $raw, true );
			return is_array( $json ) ? $json : $raw;
		}
		if ( in_array( $field['type'], array( 'multiselect' ), true ) && is_string( $raw ) && '' !== $raw && '[' === $raw[0] ) {
			$json = json_decode( $raw, true );
			return is_array( $json ) ? $json : $raw;
		}
		return $raw;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Actions
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Apply one action to entries.
	 *
	 * @param array  $ids    Entry ids.
	 * @param string $action Action.
	 * @return int Count.
	 */
	public static function apply( $ids, $action ) {
		$n = 0;
		foreach ( array_unique( array_map( 'absint', (array) $ids ) ) as $id ) {
			if ( ! $id ) {
				continue;
			}
			switch ( $action ) {
				case 'read':
					Sabdah_Entries::set( $id, 'is_read', 1 );
					break;
				case 'unread':
					Sabdah_Entries::set( $id, 'is_read', 0 );
					break;
				case 'star':
					Sabdah_Entries::set( $id, 'is_starred', 1 );
					break;
				case 'unstar':
					Sabdah_Entries::set( $id, 'is_starred', 0 );
					break;
				case 'spam':
					Sabdah_Entries::set( $id, 'status', 'spam' );
					break;
				case 'trash':
					Sabdah_Entries::set( $id, 'status', 'trash' );
					break;
				case 'unspam':
				case 'restore':
					Sabdah_Entries::set( $id, 'status', 'active' );
					break;
				case 'delete':
					Sabdah_Entries::delete( $id );
					break;
				default:
					continue 2;
			}
			++$n;
		}
		self::flush_unread();
		return $n;
	}

	/**
	 * Entry ids of every entry that matches the list filters sent with the bulk form.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function all_matching_ids( $form ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked in handle_bulk().
		$keep = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Restored below.
		$q    = array();
		foreach ( array( 'filter', 'field', 'op', 's', 'start', 'end' ) as $k ) {
			$q[ $k ] = isset( $_POST[ 'q_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'q_' . $k ] ) ) : '';
		}
		// phpcs:enable
		$_GET  = $q; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reuse the list parser.
		$state = self::list_state( $form );
		$_GET  = $keep;
		$args             = $state['args'];
		$args['per_page'] = 500;
		$ids              = array();
		for ( $p = 1; $p <= 20; $p++ ) {
			$args['page'] = $p;
			$r            = Sabdah_Entries::query( $form['id'], $args );
			foreach ( $r['entries'] as $e ) {
				$ids[] = (int) $e['id'];
			}
			if ( count( $ids ) >= $r['total'] || ! $r['entries'] ) {
				break;
			}
		}
		return $ids;
	}

	/**
	 * Bulk actions from the list.
	 */
	public static function handle_bulk() {
		self::check_cap();
		check_admin_referer( self::NONCE );
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$form    = Sabdah_Forms::get( $form_id );
		$return  = self::return_url( $form_id );
		$which   = isset( $_POST['apply'] ) && 'bottom' === $_POST['apply'] ? 'bottom' : 'top';
		$action  = isset( $_POST[ 'bulk_' . $which ] ) ? sanitize_key( wp_unslash( $_POST[ 'bulk_' . $which ] ) ) : '';
		if ( '' === $action ) {
			$other  = 'top' === $which ? 'bottom' : 'top';
			$action = isset( $_POST[ 'bulk_' . $other ] ) ? sanitize_key( wp_unslash( $_POST[ 'bulk_' . $other ] ) ) : '';
		}
		$ids = isset( $_POST['lids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['lids'] ) ) : array();
		if ( $form && ! empty( $_POST['all'] ) ) {
			$ids = self::all_matching_ids( $form );
		}
		$ids = self::own_ids( $ids, $form_id );
		if ( ! $ids || '' === $action || ! $form ) {
			self::back( $return, '' === $action ? '' : 'none' );
		}
		if ( 'export' === $action ) {
			if ( class_exists( 'Sabdah_Import_Export' ) ) {
				Sabdah_Import_Export::stream_entries_csv( $form, Sabdah_Import_Export::default_keys( $form ), array( 'ids' => $ids ) );
			}
			exit;
		}
		if ( 'print' === $action ) {
			wp_safe_redirect( self::print_url( $ids, false ) );
			exit;
		}
		$n = self::apply( $ids, $action );
		self::back( $return, $action, $n );
	}

	/**
	 * Keep only ids of entries of this form.
	 *
	 * @param array $ids     Ids.
	 * @param int   $form_id Form id.
	 * @return array
	 */
	private static function own_ids( $ids, $form_id ) {
		global $wpdb;
		$ids = array_values( array_filter( array_unique( array_map( 'absint', (array) $ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$e  = Sabdah_Install::table( 'entries' );
		$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table, %d placeholders built above.
		$found = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE form_id = %d AND id IN ($in)", array_merge( array( $e, absint( $form_id ) ), $ids ) ) );
		return array_map( 'absint', (array) $found );
	}

	/**
	 * One action from a row link or the entry box.
	 */
	public static function handle_action() {
		self::check_cap();
		check_admin_referer( self::NONCE );
		$id    = isset( $_GET['lid'] ) ? absint( $_GET['lid'] ) : 0;
		$do    = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$entry = Sabdah_Entries::get( $id );
		if ( ! $entry ) {
			wp_safe_redirect( admin_url( 'admin.php?page=sabdah_entries' ) );
			exit;
		}
		$return = self::return_url( $entry['form_id'] );
		$n      = self::apply( array( $id ), $do );
		if ( $n && in_array( $do, array( 'spam', 'trash', 'unspam', 'restore' ), true ) ) {
			$labels = array(
				'spam'    => __( 'Marked as spam.', 'sabdah-contact-form' ),
				'trash'   => __( 'Moved to the trash.', 'sabdah-contact-form' ),
				'unspam'  => __( 'Marked as not spam.', 'sabdah-contact-form' ),
				'restore' => __( 'Restored from the trash.', 'sabdah-contact-form' ),
			);
			Sabdah_Entries::add_note( $id, $labels[ $do ], 'system' );
		}
		self::back( $return, $n ? $do : '', $n );
	}

	/**
	 * Empty trash or delete all spam of a form.
	 */
	public static function handle_empty() {
		self::check_cap();
		check_admin_referer( self::NONCE );
		$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
		$status  = isset( $_GET['status'] ) && 'spam' === $_GET['status'] ? 'spam' : 'trash';
		$n       = 0;
		for ( $loop = 0; $loop < 100; $loop++ ) {
			$r = Sabdah_Entries::query(
				$form_id,
				array(
					'status'   => $status,
					'per_page' => 200,
				)
			);
			if ( ! $r['entries'] ) {
				break;
			}
			foreach ( $r['entries'] as $e ) {
				Sabdah_Entries::delete( $e['id'] );
				++$n;
			}
		}
		self::flush_unread();
		self::back( add_query_arg( 'filter', $status, self::url( $form_id ) ), 'delete', $n );
	}

	/**
	 * Save an edited entry.
	 */
	public static function handle_save() {
		self::check_cap();
		check_admin_referer( self::NONCE );
		$id    = isset( $_POST['lid'] ) ? absint( $_POST['lid'] ) : 0;
		$entry = Sabdah_Entries::get( $id );
		$form  = $entry ? Sabdah_Forms::get( $entry['form_id'] ) : null;
		if ( ! $entry || ! $form ) {
			wp_die( esc_html__( 'This entry does not exist.', 'sabdah-contact-form' ) );
		}
		$changed = array();
		foreach ( (array) $form['fields'] as $field ) {
			if ( ! isset( $field['id'], $field['type'] ) || ! self::has_value( $field ) ) {
				continue;
			}
			$key = (string) $field['id'];
			if ( 'fileupload' === $field['type'] ) {
				$remove = isset( $_POST['sabdah_remove_file'][ $key ] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sabdah_remove_file'][ $key ] ) ) : array();
				if ( $remove ) {
					$files = self::files( $entry, $key );
					$gone  = array();
					foreach ( $remove as $i ) {
						if ( isset( $files[ $i ] ) ) {
							$gone[ $key ] = $files[ $i ];
							Sabdah_Entries::delete_files( $gone );
							unset( $files[ $i ] );
						}
					}
					$files = array_values( $files );
					Sabdah_Entries::update_value( $id, $key, $files ? wp_json_encode( $files ) : '' );
					$changed[] = self::label( $field );
				}
				continue;
			}
			if ( ! self::field_obj( $field ) && ! self::sub_inputs( $field ) && ! isset( $_POST[ 'input_' . (int) $field['id'] ] ) ) {
				continue; // Shown read-only: nothing posted, keep the stored value.
			}
			$new  = self::posted_value( $field, $form );
			$subs = self::sub_inputs( $field );
			if ( is_array( $new ) && ( $subs || self::is_keyed( $new, $key ) ) ) {
				$keys = array();
				foreach ( $subs as $in ) {
					$keys[] = $in['id'];
				}
				foreach ( $entry as $k => $v ) {
					if ( 0 === strpos( (string) $k, $key . '.' ) ) {
						$keys[] = (string) $k;
					}
				}
				foreach ( array_keys( $new ) as $k ) {
					$keys[] = (string) $k;
				}
				foreach ( array_unique( $keys ) as $k ) {
					if ( 0 !== strpos( $k, $key . '.' ) ) {
						continue;
					}
					$old = isset( $entry[ $k ] ) ? (string) $entry[ $k ] : '';
					$nv  = isset( $new[ $k ] ) ? ( is_array( $new[ $k ] ) ? wp_json_encode( $new[ $k ] ) : (string) $new[ $k ] ) : '';
					if ( $old !== $nv ) {
						Sabdah_Entries::update_value( $id, $k, $nv );
						$changed[ $key ] = self::label( $field );
					}
				}
				continue;
			}
			$nv  = is_array( $new ) ? wp_json_encode( $new ) : (string) $new;
			$nv  = '[]' === $nv ? '' : $nv;
			$old = isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
			if ( $old !== $nv ) {
				Sabdah_Entries::update_value( $id, $key, $nv );
				$changed[ $key ] = self::label( $field );
			}
		}
		if ( $changed ) {
			Sabdah_Entries::update( array( 'id' => $id ) );
			/* translators: 1: user name, 2: list of fields. */
			Sabdah_Entries::add_note( $id, sprintf( __( 'Entry edited by %1$s. Changed: %2$s.', 'sabdah-contact-form' ), self::user_name(), implode( ', ', array_unique( $changed ) ) ), 'system' );
			do_action( 'sabdah_entry_updated', Sabdah_Entries::get( $id ), $form, $entry );
		}
		self::back( self::url( $form['id'], $id ), 'saved' );
	}

	/**
	 * Is an array keyed by sub input ids of this field.
	 *
	 * @param array  $arr Array.
	 * @param string $key Field id.
	 * @return bool
	 */
	private static function is_keyed( $arr, $key ) {
		foreach ( array_keys( $arr ) as $k ) {
			if ( 0 === strpos( (string) $k, $key . '.' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Value posted by the edit form for a field, cleaned.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string|array
	 */
	private static function posted_value( $field, $form ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked in handle_save().
		$obj = self::field_obj( $field );
		if ( $obj && method_exists( $obj, 'get_value_submission' ) && method_exists( $obj, 'sanitize' ) ) {
			return $obj->sanitize( $field, $obj->get_value_submission( $field, $form ) );
		}
		$subs = self::sub_inputs( $field );
		if ( $subs ) {
			$out = array();
			foreach ( $subs as $in ) {
				$name = 'input_' . str_replace( '.', '_', $in['id'] );
				if ( isset( $_POST[ $name ] ) ) {
					$out[ $in['id'] ] = sanitize_text_field( wp_unslash( $_POST[ $name ] ) );
				}
			}
			return $out;
		}
		$name = 'input_' . (int) $field['id'];
		if ( ! isset( $_POST[ $name ] ) ) {
			return '';
		}
		$raw = wp_unslash( $_POST[ $name ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized just below.
		if ( is_array( $raw ) ) {
			return map_deep( $raw, 'sanitize_text_field' );
		}
		return 'textarea' === $field['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		// phpcs:enable
	}

	/**
	 * Add a note (and email it when asked).
	 */
	public static function handle_note() {
		self::check_cap();
		check_admin_referer( self::NONCE );
		$id    = isset( $_POST['lid'] ) ? absint( $_POST['lid'] ) : 0;
		$entry = Sabdah_Entries::get( $id );
		if ( ! $entry ) {
			wp_die( esc_html__( 'This entry does not exist.', 'sabdah-contact-form' ) );
		}
		$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		if ( '' === trim( $note ) ) {
			self::back( self::url( $entry['form_id'], $id ), 'noteempty' );
		}
		Sabdah_Entries::add_note( $id, $note, 'user' );
		$to   = isset( $_POST['note_email'] ) ? sanitize_email( wp_unslash( $_POST['note_email'] ) ) : '';
		$form = Sabdah_Forms::get( $entry['form_id'] );
		if ( $to && $form && in_array( $to, self::entry_emails( $form, $entry ), true ) ) {
			/* translators: 1: site name, 2: entry id. */
			$subject = sprintf( __( '[%1$s] New note on entry #%2$d', 'sabdah-contact-form' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $id );
			wp_mail( $to, $subject, $note );
		}
		self::back( self::url( $entry['form_id'], $id ), 'note' );
	}

	/**
	 * Delete one of your own notes.
	 */
	public static function handle_note_delete() {
		self::check_cap();
		check_admin_referer( self::NONCE );
		global $wpdb;
		$note_id = isset( $_GET['note'] ) ? absint( $_GET['note'] ) : 0;
		$lid     = isset( $_GET['lid'] ) ? absint( $_GET['lid'] ) : 0;
		$n       = Sabdah_Install::table( 'entry_notes' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d AND entry_id = %d', $n, $note_id, $lid ), ARRAY_A );
		$entry = Sabdah_Entries::get( $lid );
		if ( ! $row || ! $entry ) {
			wp_die( esc_html__( 'This note does not exist.', 'sabdah-contact-form' ) );
		}
		if ( 'user' !== $row['note_type'] || (int) $row['user_id'] !== get_current_user_id() ) {
			wp_die( esc_html__( 'You can delete only your own notes.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
		Sabdah_Entries::delete_note( $note_id );
		self::back( self::url( $entry['form_id'], $lid ), 'notedel' );
	}

	/**
	 * Printable page for one or more entries.
	 */
	public static function handle_print() {
		self::check_cap();
		check_admin_referer( self::NONCE );
		$ids   = isset( $_GET['lids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['lids'] ) ) ) ) ) : array();
		$notes = ! empty( $_GET['notes'] );
		$auto  = ! isset( $_GET['noprint'] );
		$ids   = array_slice( array_values( array_unique( $ids ) ), 0, 500 );

		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		wp_enqueue_style( 'sabdah-entries', SABDAH_URL . 'assets/css/entries.css', array(), SABDAH_VERSION );
		wp_enqueue_script( 'sabdah-entries', SABDAH_URL . 'assets/js/entries.js', array(), SABDAH_VERSION, true );
		?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php echo esc_attr( get_option( 'blog_charset' ) ); ?>" />
<meta name="robots" content="noindex, nofollow" />
<title><?php echo esc_html__( 'Print entries', 'sabdah-contact-form' ) . ' – ' . esc_html( get_bloginfo( 'name' ) ); ?></title>
		<?php wp_print_styles( array( 'sabdah-entries' ) ); ?>
</head>
<body class="sabdah-print<?php echo is_rtl() ? ' rtl' : ''; ?>" data-sabdah-autoprint="<?php echo $auto ? '1' : '0'; ?>">
<div class="sabdah-print__bar"><button type="button" class="sabdah-print__btn" data-sabdah-window-print><?php esc_html_e( 'Print', 'sabdah-contact-form' ); ?></button></div>
		<?php
		$shown = 0;
		foreach ( $ids as $id ) {
			$entry = Sabdah_Entries::get( $id );
			$form  = $entry ? Sabdah_Forms::get( $entry['form_id'] ) : null;
			if ( ! $entry || ! $form ) {
				continue;
			}
			++$shown;
			echo '<article class="sabdah-print-entry">';
			/* translators: 1: form title, 2: entry id. */
			echo '<h1>' . esc_html( sprintf( __( '%1$s : Entry # %2$d', 'sabdah-contact-form' ), $form['title'], $entry['id'] ) ) . '</h1>';
			/* translators: %s: date. */
			echo '<p class="sabdah-print-entry__meta">' . esc_html( sprintf( __( 'Submitted on %s', 'sabdah-contact-form' ), Sabdah_Admin::date( $entry['date_created'] ) ) ) . '</p>';
			self::render_values( $form, $entry, false );
			if ( $notes ) {
				$list = Sabdah_Entries::notes( $entry['id'] );
				if ( $list ) {
					echo '<h2>' . esc_html__( 'Notes', 'sabdah-contact-form' ) . '</h2><ul class="sabdah-notes__list">';
					foreach ( $list as $note ) {
						self::render_note( $note, $entry, false );
					}
					echo '</ul>';
				}
			}
			echo '</article>';
		}
		if ( ! $shown ) {
			echo '<p>' . esc_html__( 'No entries to print.', 'sabdah-contact-form' ) . '</p>';
		}
		wp_print_scripts( array( 'sabdah-entries' ) );
		?>
</body>
</html>
		<?php
		exit;
	}

	/**
	 * Stream an uploaded file after checking the user and nonce.
	 */
	public static function handle_file() {
		self::check_cap();
		$lid = isset( $_GET['lid'] ) ? absint( $_GET['lid'] ) : 0;
		check_admin_referer( 'sabdah_file_' . $lid );
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$n     = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		$entry = Sabdah_Entries::get( $lid );
		if ( ! $entry || ! Sabdah_Entries::is_value_key( $key ) ) {
			wp_die( esc_html__( 'File not found.', 'sabdah-contact-form' ), '', array( 'response' => 404 ) );
		}
		$files = self::files( $entry, $key );
		$path  = isset( $files[ $n ] ) ? self::url_to_path( $files[ $n ] ) : '';
		if ( ! $path ) {
			wp_die( esc_html__( 'File not found.', 'sabdah-contact-form' ), '', array( 'response' => 404 ) );
		}
		$name   = wp_basename( $path );
		$type   = wp_check_filetype( $name );
		$mime   = $type['type'] ? $type['type'] : 'application/octet-stream';
		$inline = ! empty( $_GET['inline'] ) && in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf' ), true );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . str_replace( array( '"', "\r", "\n" ), '', $name ) . '"' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streaming a private upload.
		exit;
	}

	/**
	 * Path of a file in the Sabdah upload folder from its URL ('' when outside).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function url_to_path( $url ) {
		$up   = wp_upload_dir( null, false );
		$base = trailingslashit( $up['basedir'] ) . 'sabdah/';
		$burl = trailingslashit( $up['baseurl'] ) . 'sabdah/';
		$url  = (string) $url;
		$alt  = set_url_scheme( $url, 'http' === wp_parse_url( $burl, PHP_URL_SCHEME ) ? 'http' : 'https' );
		if ( 0 !== strpos( $alt, $burl ) ) {
			return '';
		}
		$rel  = rawurldecode( substr( $alt, strlen( $burl ) ) );
		$real = realpath( $base . $rel );
		$root = realpath( $base );
		if ( ! $real || ! $root || 0 !== strpos( $real, trailingslashit( $root ) ) || ! is_file( $real ) ) {
			return '';
		}
		return $real;
	}

	/*
	 * ---------------------------------------------------------------------
	 * AJAX
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Check an AJAX request.
	 *
	 * @param bool|int $nonce_ok Result of check_ajax_referer(), called in the handler itself.
	 */
	private static function ajax_check( $nonce_ok ) {
		if ( ! $nonce_ok || ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'sabdah-contact-form' ) ), 403 );
		}
	}

	/**
	 * Toggle star or read.
	 */
	public static function ajax_toggle() {
		self::ajax_check( check_ajax_referer( self::NONCE, 'nonce', false ) );
		$id    = isset( $_POST['lid'] ) ? absint( $_POST['lid'] ) : 0;
		$prop  = isset( $_POST['prop'] ) && 'is_read' === $_POST['prop'] ? 'is_read' : 'is_starred';
		$entry = Sabdah_Entries::get( $id );
		if ( ! $entry ) {
			wp_send_json_error( array( 'message' => __( 'This entry does not exist.', 'sabdah-contact-form' ) ), 404 );
		}
		$value = isset( $_POST['value'] ) ? (int) (bool) $_POST['value'] : ( $entry[ $prop ] ? 0 : 1 );
		Sabdah_Entries::set( $id, $prop, $value );
		self::flush_unread();
		wp_send_json_success( array( 'value' => $value ) );
	}

	/**
	 * Save the list columns of a form.
	 */
	public static function ajax_columns() {
		self::ajax_check( check_ajax_referer( self::NONCE, 'nonce', false ) );
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$form    = Sabdah_Forms::get( $form_id );
		if ( ! $form ) {
			wp_send_json_error( array( 'message' => __( 'This form does not exist.', 'sabdah-contact-form' ) ), 404 );
		}
		$options = self::column_options( $form );
		$keys    = isset( $_POST['columns'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['columns'] ) ) : array();
		$cols    = array();
		foreach ( $keys as $k ) {
			if ( isset( $options[ $k ] ) && ! in_array( $k, $cols, true ) ) {
				$cols[] = $k;
			}
		}
		$form['settings']['entryColumns'] = $cols;
		Sabdah_Forms::save( $form );
		wp_send_json_success( array( 'columns' => $cols ) );
	}

	/**
	 * Resend notifications for one or more entries.
	 */
	public static function ajax_resend() {
		self::ajax_check( check_ajax_referer( self::NONCE, 'nonce', false ) );
		$ids    = isset( $_POST['lids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['lids'] ) ) : array();
		$nids   = isset( $_POST['nids'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['nids'] ) ) : array();
		$to     = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';
		$all    = ! empty( $_POST['all'] );
		$formid = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		if ( '' !== $to ) {
			$list = array_filter( array_map( 'trim', explode( ',', $to ) ) );
			foreach ( $list as $addr ) {
				if ( ! is_email( $addr ) ) {
					wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'sabdah-contact-form' ) ) );
				}
			}
			$to = implode( ',', array_map( 'sanitize_email', $list ) );
		}
		if ( ! $nids ) {
			wp_send_json_error( array( 'message' => __( 'Please select at least one notification.', 'sabdah-contact-form' ) ) );
		}
		if ( ! class_exists( 'Sabdah_Notifications' ) || ! method_exists( 'Sabdah_Notifications', 'send_one' ) ) {
			wp_send_json_error( array( 'message' => __( 'Notifications are not available.', 'sabdah-contact-form' ) ) );
		}
		if ( $all && $formid ) {
			$form = Sabdah_Forms::get( $formid );
			if ( $form ) {
				$ids = self::all_matching_ids( $form );
			}
		}
		$ids = array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, 1000 );
		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'Please select at least one entry.', 'sabdah-contact-form' ) ) );
		}
		$sent   = 0;
		$failed = 0;
		foreach ( $ids as $id ) {
			$entry = Sabdah_Entries::get( $id );
			$form  = $entry ? Sabdah_Forms::get( $entry['form_id'] ) : null;
			if ( ! $entry || ! $form ) {
				continue;
			}
			$names = array();
			foreach ( $nids as $nid ) {
				$n = null;
				foreach ( (array) $form['notifications'] as $k => $candidate ) {
					if ( is_array( $candidate ) && ( (string) $k === $nid || ( isset( $candidate['id'] ) && (string) $candidate['id'] === $nid ) ) ) {
						$n = $candidate;
						break;
					}
				}
				if ( ! $n ) {
					continue;
				}
				if ( '' !== $to ) {
					$n['toType']  = 'email';
					$n['to']      = $to;
					$n['routing'] = array();
				}
				$n['isActive']         = 1;
				$n['conditionalLogic'] = null;
				$ok                    = (bool) Sabdah_Notifications::send_one( $n, $form, $entry );
				if ( $ok ) {
					++$sent;
				} else {
					++$failed;
				}
				$names[] = isset( $n['name'] ) ? $n['name'] : '';
			}
			if ( $names ) {
				/* translators: %s: notification names. */
				Sabdah_Entries::add_note( $id, sprintf( __( 'Notifications sent again: %s.', 'sabdah-contact-form' ), implode( ', ', $names ) ), 'system' );
			}
		}
		if ( ! $sent && $failed ) {
			wp_send_json_error( array( 'message' => __( 'The notifications could not be sent. Please check your email settings.', 'sabdah-contact-form' ) ) );
		}
		wp_send_json_success(
			array(
				/* translators: %d: number of emails. */
				'message' => sprintf( _n( '%d notification sent.', '%d notifications sent.', $sent, 'sabdah-contact-form' ), $sent ),
			)
		);
	}
}
