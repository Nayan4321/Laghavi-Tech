<?php
/**
 * Form sending and saved entries: settings, the submissions table, the REST route and shared helpers
 * for the Form and Mailchimp Subscribe widgets.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-lgaep-forms-render.php';
require_once __DIR__ . '/class-lgaep-forms-submit.php';
require_once __DIR__ . '/class-lgaep-forms-actions.php';

/**
 * Forms module.
 */
class LGAEP_Forms {

	const DB_VERSION   = '1.0';
	const DB_OPTION    = 'lgaep_forms_db_version';
	const OPTION       = 'lgaep_forms_settings';
	const REST_NS      = 'lgaep/v1';
	const REST_ROUTE   = '/forms/submit';
	const UPLOAD_DIR   = 'lgaep-forms';
	const WIDGET_TYPES = array( 'lgae-form', 'lgae-mailchimp' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		if ( is_admin() ) {
			require_once __DIR__ . '/class-lgaep-forms-admin.php';
			LGAEP_Forms_Admin::init();
		}
	}

	/*
	---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------- */

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'mc_key'      => '',
			'mc_list'     => '',
			'rc_site'     => '',
			'rc_secret'   => '',
			'rc_score'    => '0.5',
			'ts_site'     => '',
			'ts_secret'   => '',
			'rate_limit'  => 10,
			'rate_window' => 60,
			'store_ip'    => 1,
		);
	}

	/**
	 * One setting, or all of them.
	 *
	 * @param string $key Key, or '' for all.
	 * @return mixed
	 */
	public static function setting( $key = '' ) {
		$s = get_option( self::OPTION, array() );
		$s = wp_parse_args( is_array( $s ) ? $s : array(), self::defaults() );
		if ( '' === $key ) {
			return $s;
		}
		return isset( $s[ $key ] ) ? $s[ $key ] : '';
	}

	/**
	 * Whether a spam check has both its keys.
	 *
	 * @param string $type recaptcha|turnstile.
	 * @return bool
	 */
	public static function captcha_ready( $type ) {
		if ( 'recaptcha' === $type ) {
			return '' !== self::setting( 'rc_site' ) && '' !== self::setting( 'rc_secret' );
		}
		if ( 'turnstile' === $type ) {
			return '' !== self::setting( 'ts_site' ) && '' !== self::setting( 'ts_secret' );
		}
		return false;
	}

	/*
	---------------------------------------------------------------------
	 * Database
	 * ------------------------------------------------------------------- */

	/**
	 * Submissions table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'lgaep_submissions';
	}

	/**
	 * Create or update the submissions table when the stored version is older.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			form_id varchar(64) NOT NULL default '',
			form_name varchar(191) NOT NULL default '',
			post_id bigint(20) unsigned NOT NULL default 0,
			user_id bigint(20) unsigned NOT NULL default 0,
			status varchar(20) NOT NULL default 'unread',
			fields longtext NOT NULL,
			meta longtext NOT NULL,
			ip varchar(100) NOT NULL default '',
			created_at datetime NOT NULL default '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY form_id (form_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset};";
		dbDelta( $sql );
		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Save one submission.
	 *
	 * @param array $config  Form config.
	 * @param array $entries Entries (see LGAEP_Forms_Submit::entries()).
	 * @param array $meta    Extra details.
	 * @return int Row ID or 0.
	 */
	public static function insert( $config, $entries, $meta ) {
		global $wpdb;
		self::maybe_install();
		$ip = self::setting( 'store_ip' ) ? self::client_ip() : '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table, a plain insert.
		$ok = $wpdb->insert(
			self::table(),
			array(
				'form_id'    => substr( (string) $config['form_id'], 0, 64 ),
				'form_name'  => substr( (string) $config['name'], 0, 191 ),
				'post_id'    => (int) $config['post_id'],
				'user_id'    => get_current_user_id(),
				'status'     => 'unread',
				'fields'     => wp_json_encode( $entries ),
				'meta'       => wp_json_encode( $meta ),
				'ip'         => $ip,
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
		);
		foreach ( array( 'all', 'read', 'unread', 'forms' ) as $k ) {
			wp_cache_delete( $k, 'lgaep_forms' );
		}
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Update the details column of a saved submission.
	 *
	 * @param int   $id   Row ID.
	 * @param array $meta Details.
	 */
	public static function update_meta( $id, $meta ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$wpdb->update( self::table(), array( 'meta' => wp_json_encode( $meta ) ), array( 'id' => (int) $id ), array( '%s' ), array( '%d' ) );
	}

	/*
	---------------------------------------------------------------------
	 * Uploads
	 * ------------------------------------------------------------------- */

	/**
	 * Private upload folder (created with a deny-all .htaccess and an empty index.php).
	 *
	 * @return array path, url. Empty path when it cannot be created.
	 */
	public static function upload_dir() {
		$up   = wp_upload_dir( null, false );
		$path = trailingslashit( $up['basedir'] ) . self::UPLOAD_DIR;
		if ( ! is_dir( $path ) && ! wp_mkdir_p( $path ) ) {
			return array(
				'path' => '',
				'url'  => '',
			);
		}
		if ( ! file_exists( $path . '/.htaccess' ) || ! file_exists( $path . '/index.php' ) ) {
			global $wp_filesystem;
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if ( WP_Filesystem( false, $path, true ) && $wp_filesystem ) {
				$wp_filesystem->put_contents( $path . '/.htaccess', "# Files sent with Laghavi forms are private.\nRequire all denied\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n", FS_CHMOD_FILE );
				$wp_filesystem->put_contents( $path . '/index.php', "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
			}
		}
		return array(
			'path' => $path,
			'url'  => trailingslashit( $up['baseurl'] ) . self::UPLOAD_DIR,
		);
	}

	/**
	 * Delete stored upload files.
	 *
	 * @param array $names Stored file names.
	 */
	public static function delete_files( $names ) {
		$dir = self::upload_dir();
		if ( '' === $dir['path'] ) {
			return;
		}
		foreach ( (array) $names as $name ) {
			$name = sanitize_file_name( (string) $name );
			$file = $dir['path'] . '/' . $name;
			if ( '' !== $name && '.htaccess' !== $name && 'index.php' !== $name && is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Stored file names in a list of entries.
	 *
	 * @param array $entries Entries.
	 * @return array
	 */
	public static function entry_files( $entries ) {
		$out = array();
		foreach ( (array) $entries as $e ) {
			if ( isset( $e['type'], $e['files'] ) && 'upload' === $e['type'] && is_array( $e['files'] ) ) {
				foreach ( $e['files'] as $f ) {
					if ( ! empty( $f['file'] ) ) {
						$out[] = $f['file'];
					}
				}
			}
		}
		return $out;
	}

	/*
	---------------------------------------------------------------------
	 * Requests
	 * ------------------------------------------------------------------- */

	/**
	 * REST route.
	 */
	public static function routes() {
		register_rest_route(
			self::REST_NS,
			self::REST_ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( 'LGAEP_Forms_Submit', 'handle' ),
				'permission_callback' => array( __CLASS__, 'check_nonce' ),
				'args'                => array(
					'lgaep_post' => array(
						'type'     => 'integer',
						'required' => true,
					),
					'lgaep_form' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Every request must carry the page's nonce (logged-out visitors included).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function check_nonce( $request ) {
		$nonce = (string) $request->get_header( 'X-WP-Nonce' );
		if ( '' !== $nonce && wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return true;
		}
		return new WP_Error( 'lgaep_nonce', __( 'This page has expired. Please reload it and send the form again.', 'laghavi-addons-pro-for-elementor' ), array( 'status' => 403 ) );
	}

	/**
	 * Visitor IP address (REMOTE_ADDR; sites behind a proxy can use the lgaep_forms_client_ip filter).
	 *
	 * @return string
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * Filters the visitor IP used for the rate limit and saved entries.
		 *
		 * @param string $ip IP from REMOTE_ADDR.
		 */
		$ip = (string) apply_filters( 'lgaep_forms_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * Count one attempt for this IP; false when the limit is reached.
	 *
	 * @return bool
	 */
	public static function rate_ok() {
		$limit  = (int) self::setting( 'rate_limit' );
		$window = max( 1, (int) self::setting( 'rate_window' ) ) * MINUTE_IN_SECONDS;
		if ( $limit < 1 ) {
			return true;
		}
		$key = 'lgaep_rl_' . md5( self::client_ip() . wp_salt( 'nonce' ) );
		$hit = get_transient( $key );
		$now = time();
		if ( ! is_array( $hit ) || ! isset( $hit['n'], $hit['t'] ) || $now - (int) $hit['t'] >= $window ) {
			$hit = array(
				'n' => 0,
				't' => $now,
			);
		}
		if ( (int) $hit['n'] >= $limit ) {
			return false;
		}
		++$hit['n'];
		set_transient( $key, $hit, $window - ( $now - (int) $hit['t'] ) + 1 );
		return true;
	}

	/**
	 * Find an element by ID in Elementor data.
	 *
	 * @param array  $elements Elements.
	 * @param string $id       Element ID.
	 * @return array|null
	 */
	public static function find_in( $elements, $id ) {
		foreach ( (array) $elements as $el ) {
			if ( isset( $el['id'] ) && (string) $el['id'] === $id ) {
				return $el;
			}
			if ( ! empty( $el['elements'] ) ) {
				$found = self::find_in( $el['elements'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Load a form's saved settings from the page (never from the request) and build its config.
	 *
	 * @param int    $post_id    Document ID.
	 * @param string $element_id Widget ID.
	 * @return array|WP_Error
	 */
	public static function load_form( $post_id, $element_id ) {
		$fail = new WP_Error( 'lgaep_form_missing', __( 'This form could not be found. Please reload the page.', 'laghavi-addons-pro-for-elementor' ), array( 'status' => 404 ) );
		$post = get_post( $post_id );
		if ( ! $post || ! class_exists( '\Elementor\Plugin' ) || ! preg_match( '/^[a-z0-9]{1,20}$/', $element_id ) ) {
			return $fail;
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) {
			return $fail;
		}
		if ( post_password_required( $post ) ) {
			return $fail;
		}
		$elementor = \Elementor\Plugin::$instance;
		$doc       = $elementor->documents->get( $post->ID );
		if ( ! $doc ) {
			return $fail;
		}
		$el = self::find_in( $doc->get_json_meta( '_elementor_data' ), $element_id );
		if ( ! $el || ! isset( $el['widgetType'] ) || ! in_array( $el['widgetType'], self::WIDGET_TYPES, true ) ) {
			return $fail;
		}
		$elementor->db->switch_to_post( $post->ID );
		$widget = $elementor->elements_manager->create_element_instance( $el );
		$s      = $widget ? $widget->get_settings_for_display() : null;
		$elementor->db->restore_current_post();
		if ( ! is_array( $s ) ) {
			return $fail;
		}
		$config            = 'lgae-mailchimp' === $el['widgetType'] ? self::mailchimp_config( $s ) : self::form_config( $s );
		$config['form_id'] = $element_id;
		$config['post_id'] = (int) $post->ID;
		return $config;
	}

	/**
	 * Clean a field ID for names and shortcodes.
	 *
	 * @param string $id ID.
	 * @return string
	 */
	public static function clean_id( $id ) {
		$id = strtolower( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $id ) );
		return substr( $id, 0, 40 );
	}

	/**
	 * Parse "Label" or "Label|value" lines.
	 *
	 * @param string $text Lines.
	 * @return array value => label
	 */
	public static function parse_options( $text ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = explode( '|', $line, 2 );
			$label = trim( $parts[0] );
			$value = isset( $parts[1] ) ? trim( $parts[1] ) : $label;
			if ( '' === $value ) {
				$value = $label;
			}
			$out[ $value ] = $label;
		}
		return $out;
	}

	/**
	 * Field types offered.
	 *
	 * @return array type => label
	 */
	public static function field_types() {
		return array(
			'text'       => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
			'email'      => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
			'textarea'   => __( 'Long text', 'laghavi-addons-pro-for-elementor' ),
			'url'        => __( 'Web address', 'laghavi-addons-pro-for-elementor' ),
			'tel'        => __( 'Phone', 'laghavi-addons-pro-for-elementor' ),
			'number'     => __( 'Number', 'laghavi-addons-pro-for-elementor' ),
			'date'       => __( 'Date', 'laghavi-addons-pro-for-elementor' ),
			'time'       => __( 'Time', 'laghavi-addons-pro-for-elementor' ),
			'select'     => __( 'Drop-down list', 'laghavi-addons-pro-for-elementor' ),
			'radio'      => __( 'Radio buttons', 'laghavi-addons-pro-for-elementor' ),
			'checkbox'   => __( 'Tick boxes', 'laghavi-addons-pro-for-elementor' ),
			'acceptance' => __( 'Acceptance (terms)', 'laghavi-addons-pro-for-elementor' ),
			'upload'     => __( 'File upload', 'laghavi-addons-pro-for-elementor' ),
			'password'   => __( 'Password', 'laghavi-addons-pro-for-elementor' ),
			'hidden'     => __( 'Hidden', 'laghavi-addons-pro-for-elementor' ),
			'html'       => __( 'HTML (text only, not sent)', 'laghavi-addons-pro-for-elementor' ),
			'step'       => __( 'Step (starts a new step)', 'laghavi-addons-pro-for-elementor' ),
			'honeypot'   => __( 'Honeypot (spam trap)', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Normalised fields of the Form widget.
	 *
	 * @param array $s Widget settings.
	 * @return array List of fields.
	 */
	public static function fields_from_settings( $s ) {
		$types  = self::field_types();
		$fields = array();
		$used   = array();
		$items  = isset( $s['form_fields'] ) && is_array( $s['form_fields'] ) ? $s['form_fields'] : array();
		foreach ( $items as $i => $f ) {
			$type   = isset( $f['field_type'] ) && isset( $types[ $f['field_type'] ] ) ? $f['field_type'] : 'text';
			$rid    = isset( $f['_id'] ) ? self::clean_id( $f['_id'] ) : '';
			$has_id = '' !== $rid;
			$rid    = $has_id ? $rid : 'f' . $i;
			$id     = self::clean_id( isset( $f['custom_id'] ) ? $f['custom_id'] : '' );
			if ( '' === $id ) {
				$id = 'field_' . $rid;
			}
			$base = $id;
			$n    = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '-' . $n;
				++$n;
			}
			$used[ $id ] = true;
			$get         = static function ( $k, $d = '' ) use ( $f ) {
				return isset( $f[ $k ] ) && ! is_array( $f[ $k ] ) && '' !== (string) $f[ $k ] ? (string) $f[ $k ] : $d;
			};
			$exts        = array();
			foreach ( explode( ',', strtolower( $get( 'file_types', 'jpg,jpeg,png,gif,webp,pdf,doc,docx,txt' ) ) ) as $ext ) {
				$ext = preg_replace( '/[^a-z0-9]/', '', $ext );
				if ( '' !== $ext && ! in_array( $ext, array( 'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'pht', 'exe', 'js', 'html', 'htm', 'svg', 'shtml', 'cgi', 'pl', 'py', 'sh', 'htaccess' ), true ) ) {
					$exts[] = $ext;
				}
			}
			$fields[] = array(
				'id'          => $id,
				'rid'         => $rid,
				'type'        => $type,
				'label'       => $get( 'field_label' ),
				'placeholder' => $get( 'placeholder' ),
				'required'    => 'yes' === $get( 'required' ) && ! in_array( $type, array( 'html', 'step', 'honeypot', 'hidden' ), true ),
				'default'     => $get( 'field_value' ),
				'options'     => in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ? self::parse_options( $get( 'field_options' ) ) : array(),
				'multiple'    => 'yes' === $get( 'multiple' ),
				'inline'      => 'yes' === $get( 'inline_list' ),
				'rows'        => max( 2, min( 20, (int) $get( 'rows', '4' ) ) ),
				'min'         => $get( 'field_min' ),
				'max'         => $get( 'field_max' ),
				'file_types'  => array_values( array_unique( $exts ) ),
				'file_size'   => max( 0.1, (float) $get( 'file_size', '5' ) ),
				'file_count'  => max( 1, min( 10, (int) $get( 'file_count', '3' ) ) ),
				'html'        => $get( 'field_html' ),
				'text'        => $get( 'acceptance_text' ),
				'prev'        => $get( 'previous_label' ),
				'next'        => $get( 'next_label' ),
				'css'         => sanitize_html_class( $get( 'css_class' ) ),
				// Default rows (not saved by the editor yet) have no ID, so Elementor writes no width CSS for them.
				'width'       => $has_id ? '' : preg_replace( '/[^0-9.]/', '', $get( 'width' ) ),
			);
		}
		return $fields;
	}

	/**
	 * Messages with defaults.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public static function messages( $s ) {
		$d   = array(
			'success'  => __( 'Thank you! Your message has been sent.', 'laghavi-addons-pro-for-elementor' ),
			'error'    => __( 'Something went wrong. Please try again.', 'laghavi-addons-pro-for-elementor' ),
			'required' => __( 'Please fill in this field.', 'laghavi-addons-pro-for-elementor' ),
			'invalid'  => __( 'Please check this field.', 'laghavi-addons-pro-for-elementor' ),
			'busy'     => __( 'Too many attempts. Please wait a while and try again.', 'laghavi-addons-pro-for-elementor' ),
		);
		$out = array();
		foreach ( $d as $k => $v ) {
			$val       = isset( $s[ 'msg_' . $k ] ) && is_string( $s[ 'msg_' . $k ] ) ? trim( $s[ 'msg_' . $k ] ) : '';
			$out[ $k ] = '' !== $val ? $val : $v;
		}
		return $out;
	}

	/**
	 * Config of a Form widget.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public static function form_config( $s ) {
		$actions = isset( $s['submit_actions'] ) ? (array) $s['submit_actions'] : array();
		$allowed = array_keys( self::action_types() );
		return array(
			'widget'   => 'form',
			'name'     => isset( $s['form_name'] ) && '' !== trim( (string) $s['form_name'] ) ? sanitize_text_field( $s['form_name'] ) : __( 'Form', 'laghavi-addons-pro-for-elementor' ),
			'fields'   => self::fields_from_settings( $s ),
			'actions'  => array_values( array_intersect( $allowed, $actions ) ),
			'captcha'  => isset( $s['captcha'] ) && in_array( $s['captcha'], array( 'recaptcha', 'turnstile' ), true ) ? $s['captcha'] : 'none',
			'messages' => self::messages( $s ),
			'settings' => $s,
		);
	}

	/**
	 * Config of a Mailchimp Subscribe widget, in the same shape as a Form.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public static function mailchimp_config( $s ) {
		$fields = array();
		$base   = array(
			'placeholder' => '',
			'required'    => false,
			'default'     => '',
			'options'     => array(),
			'multiple'    => false,
			'inline'      => false,
			'rows'        => 4,
			'min'         => '',
			'max'         => '',
			'file_types'  => array(),
			'file_size'   => 1,
			'file_count'  => 1,
			'html'        => '',
			'text'        => '',
			'prev'        => '',
			'next'        => '',
			'css'         => '',
			'width'       => '',
		);
		if ( isset( $s['show_name'] ) && 'yes' === $s['show_name'] ) {
			$fields[] = array_merge(
				$base,
				array(
					'id'          => 'first_name',
					'rid'         => 'fname',
					'type'        => 'text',
					'label'       => isset( $s['name_label'] ) ? (string) $s['name_label'] : '',
					'placeholder' => isset( $s['name_placeholder'] ) ? (string) $s['name_placeholder'] : '',
					'required'    => isset( $s['name_required'] ) && 'yes' === $s['name_required'],
				)
			);
		}
		$fields[] = array_merge(
			$base,
			array(
				'id'          => 'email',
				'rid'         => 'email',
				'type'        => 'email',
				'label'       => isset( $s['email_label'] ) ? (string) $s['email_label'] : '',
				'placeholder' => isset( $s['email_placeholder'] ) ? (string) $s['email_placeholder'] : '',
				'required'    => true,
			)
		);
		if ( isset( $s['show_consent'] ) && 'yes' === $s['show_consent'] ) {
			$fields[] = array_merge(
				$base,
				array(
					'id'       => 'consent',
					'rid'      => 'consent',
					'type'     => 'acceptance',
					'label'    => '',
					'text'     => isset( $s['consent_text'] ) ? (string) $s['consent_text'] : '',
					'required' => true,
				)
			);
		}
		$actions = array( 'mailchimp' );
		if ( isset( $s['save_entry'] ) && 'yes' === $s['save_entry'] ) {
			array_unshift( $actions, 'save' );
		}
		$s['mc_email_field'] = 'email';
		$s['mc_fname_field'] = 'first_name';
		$s['mc_lname_field'] = '';
		$s['mc_phone_field'] = '';
		$s['mc_map']         = '';
		$s['mc_consent']     = '';
		return array(
			'widget'   => 'mailchimp',
			'name'     => isset( $s['form_name'] ) && '' !== trim( (string) $s['form_name'] ) ? sanitize_text_field( $s['form_name'] ) : __( 'Newsletter', 'laghavi-addons-pro-for-elementor' ),
			'fields'   => $fields,
			'actions'  => $actions,
			'captcha'  => isset( $s['captcha'] ) && in_array( $s['captcha'], array( 'recaptcha', 'turnstile' ), true ) ? $s['captcha'] : 'none',
			'messages' => self::messages( $s ),
			'settings' => $s,
		);
	}

	/**
	 * Actions after sending.
	 *
	 * @return array key => label
	 */
	public static function action_types() {
		return array(
			'save'      => __( 'Save the entry', 'laghavi-addons-pro-for-elementor' ),
			'email'     => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
			'email2'    => __( 'Email 2 (confirmation to the visitor)', 'laghavi-addons-pro-for-elementor' ),
			'mailchimp' => __( 'Mailchimp', 'laghavi-addons-pro-for-elementor' ),
			'webhook'   => __( 'Webhook', 'laghavi-addons-pro-for-elementor' ),
			'redirect'  => __( 'Redirect', 'laghavi-addons-pro-for-elementor' ),
			'popup'     => __( 'Popup (open or close)', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Settings for the front-end script of one form (put in a data attribute).
	 *
	 * @param array  $config  Form config.
	 * @param string $form_id Widget ID.
	 * @return array
	 */
	public static function script_data( $config, $form_id ) {
		$doc     = class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::$instance->documents->get_current() : null;
		$post_id = $doc ? $doc->get_main_id() : get_the_ID();
		$captcha = array( 'type' => 'none' );
		if ( 'none' !== $config['captcha'] && self::captcha_ready( $config['captcha'] ) ) {
			$captcha = array(
				'type' => $config['captcha'],
				'key'  => 'recaptcha' === $config['captcha'] ? self::setting( 'rc_site' ) : self::setting( 'ts_site' ),
			);
		}
		$m = $config['messages'];
		return array(
			'url'     => esc_url_raw( rest_url( self::REST_NS . self::REST_ROUTE ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'post'    => (int) $post_id,
			'form'    => (string) $form_id,
			'captcha' => $captcha,
			'msgs'    => array(
				'success'  => $m['success'],
				'error'    => $m['error'],
				'required' => $m['required'],
				'invalid'  => $m['invalid'],
				'email'    => __( 'Please enter a valid email address.', 'laghavi-addons-pro-for-elementor' ),
				'url'      => __( 'Please enter a full web address, starting with https://', 'laghavi-addons-pro-for-elementor' ),
				'tel'      => __( 'Please enter a valid phone number.', 'laghavi-addons-pro-for-elementor' ),
				'number'   => __( 'Please enter a number in the allowed range.', 'laghavi-addons-pro-for-elementor' ),
				'fileType' => __( 'This file type is not allowed.', 'laghavi-addons-pro-for-elementor' ),
				'fileSize' => __( 'This file is too large.', 'laghavi-addons-pro-for-elementor' ),
				'fileMany' => __( 'Too many files.', 'laghavi-addons-pro-for-elementor' ),
				'sending'  => __( 'Sending…', 'laghavi-addons-pro-for-elementor' ),
				'fix'      => __( 'Please correct the marked fields.', 'laghavi-addons-pro-for-elementor' ),
			),
		);
	}

	/**
	 * Load the spam-check script a form needs (only on the front end, only with keys).
	 *
	 * @param string $type recaptcha|turnstile|none.
	 */
	public static function enqueue_captcha( $type ) {
		if ( ! self::captcha_ready( $type ) ) {
			return;
		}
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		if ( 'recaptcha' === $type ) {
			// Google reCAPTCHA v3, with the site owner's own site key.
			wp_enqueue_script( 'lgaep-captcha-recaptcha', add_query_arg( 'render', rawurlencode( self::setting( 'rc_site' ) ), 'https://www.google.com/recaptcha/api.js' ), array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Remote service script; a version would break its cache.
		} else {
			// Cloudflare Turnstile, with the site owner's own site key.
			wp_enqueue_script( 'lgaep-captcha-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Remote service script; a version would break its cache.
		}
	}
}
