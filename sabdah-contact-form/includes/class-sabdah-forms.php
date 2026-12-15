<?php
/**
 * Form model: read, save, copy, trash and count forms.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Forms.
 */
class Sabdah_Forms {

	/**
	 * Request cache of decoded forms.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Default form settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'labelPlacement'          => 'top',
			'descriptionPlacement'    => 'below',
			'subLabelPlacement'       => 'below',
			'validationPlacement'     => 'below',
			'validationSummary'       => 0,
			'requiredIndicator'       => 'text',
			'customRequiredIndicator' => '',
			'cssClass'                => '',
			'button'                  => array(
				'type'             => 'text',
				'text'             => __( 'Submit', 'sabdah-contact-form' ),
				'imageUrl'         => '',
				'width'            => 'auto',
				'location'         => 'bottom',
				'conditionalLogic' => null,
			),
			'saveEnabled'             => 0,
			'saveButtonText'          => __( 'Save and Continue Later', 'sabdah-contact-form' ),
			'limitEntries'            => 0,
			'limitEntriesCount'       => '',
			'limitEntriesPeriod'      => '',
			'limitEntriesMessage'     => '',
			'scheduleForm'            => 0,
			'scheduleStart'           => '',
			'scheduleEnd'             => '',
			'schedulePendingMessage'  => '',
			'scheduleMessage'         => '',
			'requireLogin'            => 0,
			'requireLoginMessage'     => '',
			'honeypot'                => 1,
			'honeypotAction'          => 'spam',
			'speedCheck'              => 0,
			'speedThreshold'          => 3000,
			'linkCheck'               => 'off',
			'akismet'                 => 1,
			'spamConfirmation'        => 0,
			'animation'               => 0,
			'ajax'                    => 1,
			'scrollToConfirmation'    => 1,
			'pagination'              => array(
				'type'               => 'percentage',
				'pages'              => array(),
				'completionText'     => '',
				'showOnConfirmation' => 0,
				'color'              => '',
			),
			'lastPageButton'          => array(
				'type'     => 'text',
				'text'     => __( 'Previous', 'sabdah-contact-form' ),
				'imageUrl' => '',
			),
			'preventIP'               => 0,
			'retentionPolicy'         => 'retain',
			'retentionDays'           => 30,
			'exportPersonalData'      => 0,
			'identificationField'     => '',
			'exportFields'            => array(),
			'entryColumns'            => array(),
		);
	}

	/**
	 * Default design.
	 *
	 * @return array
	 */
	public static function default_design() {
		$global = class_exists( 'Sabdah_Settings' ) ? Sabdah_Settings::get( 'default_design' ) : array();
		return array_merge(
			array(
				'preset'    => 'default',
				'vars'      => array(),
				'customCss' => '',
			),
			is_array( $global ) ? $global : array()
		);
	}

	/**
	 * Default confirmation.
	 *
	 * @return array
	 */
	public static function default_confirmation() {
		return array(
			'id'                => self::uid(),
			'name'              => __( 'Default Confirmation', 'sabdah-contact-form' ),
			'isDefault'         => 1,
			'type'              => 'message',
			'message'           => __( 'Thanks for contacting us! We will get in touch with you shortly.', 'sabdah-contact-form' ),
			'disableAutoformat' => 0,
			'pageId'            => 0,
			'url'               => '',
			'queryString'       => '',
			'conditionalLogic'  => null,
			'event'             => '',
		);
	}

	/**
	 * Default notification.
	 *
	 * @return array
	 */
	public static function default_notification() {
		return array(
			'id'                => self::uid(),
			'name'              => __( 'Admin Notification', 'sabdah-contact-form' ),
			'isActive'          => 1,
			'event'             => 'form_submission',
			'toType'            => 'email',
			'to'                => '{admin_email}',
			'toField'           => '',
			'routing'           => array(),
			'fromName'          => '',
			'from'              => '{admin_email}',
			'replyTo'           => '',
			'cc'                => '',
			'bcc'               => '',
			/* translators: {form_title} is a merge tag, keep it as is. */
			'subject'           => __( 'New submission from {form_title}', 'sabdah-contact-form' ),
			'message'           => '{all_fields}',
			'disableAutoformat' => 0,
			'enableAttachments' => 0,
			'conditionalLogic'  => null,
		);
	}

	/**
	 * Short unique id for confirmations and notifications.
	 *
	 * @return string
	 */
	public static function uid() {
		return substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 13 );
	}

	/**
	 * Decode JSON safely.
	 *
	 * @param string|null $json JSON.
	 * @return array
	 */
	private static function decode( $json ) {
		if ( ! is_string( $json ) || '' === $json ) {
			return array();
		}
		$v = json_decode( $json, true );
		return is_array( $v ) ? $v : array();
	}

	/**
	 * One form, fully decoded.
	 *
	 * @param int $id Form id.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id ) {
			return null;
		}
		if ( isset( self::$cache[ $id ] ) ) {
			return self::$cache[ $id ];
		}
		$f = Sabdah_Install::table( 'forms' );
		$m = Sabdah_Install::table( 'form_meta' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own tables.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT f.*, m.display_meta, m.confirmations, m.notifications FROM {$f} f LEFT JOIN {$m} m ON m.form_id = f.id WHERE f.id = %d", $id ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$meta = self::decode( $row['display_meta'] );
		$form = array(
			'id'            => (int) $row['id'],
			'title'         => (string) $row['title'],
			'description'   => isset( $meta['description'] ) ? (string) $meta['description'] : '',
			'is_active'     => (int) $row['is_active'],
			'is_trash'      => (int) $row['is_trash'],
			'date_created'  => $row['date_created'],
			'date_updated'  => $row['date_updated'],
			'fields'        => isset( $meta['fields'] ) && is_array( $meta['fields'] ) ? array_values( $meta['fields'] ) : array(),
			'settings'      => self::merge_settings( isset( $meta['settings'] ) ? $meta['settings'] : array() ),
			'design'        => array_merge( self::default_design(), isset( $meta['design'] ) && is_array( $meta['design'] ) ? $meta['design'] : array() ),
			'confirmations' => self::decode( $row['confirmations'] ),
			'notifications' => self::decode( $row['notifications'] ),
		);
		if ( ! $form['confirmations'] ) {
			$c                         = self::default_confirmation();
			$form['confirmations'][ $c['id'] ] = $c;
		}
		/**
		 * Filter a form after it is read from the database.
		 *
		 * @param array $form Form.
		 */
		$form                = apply_filters( 'sabdah_form', $form );
		self::$cache[ $id ]  = $form;
		return $form;
	}

	/**
	 * Settings merged with defaults (one level deep for the nested arrays).
	 *
	 * @param array $settings Saved settings.
	 * @return array
	 */
	public static function merge_settings( $settings ) {
		$d = self::default_settings();
		$s = is_array( $settings ) ? $settings : array();
		foreach ( array( 'button', 'pagination', 'lastPageButton' ) as $k ) {
			$s[ $k ] = array_merge( $d[ $k ], isset( $s[ $k ] ) && is_array( $s[ $k ] ) ? $s[ $k ] : array() );
		}
		return array_merge( $d, $s );
	}

	/**
	 * Insert or update a form. Returns the id.
	 *
	 * @param array $form Form array (see SPEC).
	 * @return int
	 */
	public static function save( $form ) {
		global $wpdb;
		$now   = current_time( 'mysql', true );
		$id    = isset( $form['id'] ) ? absint( $form['id'] ) : 0;
		$title = isset( $form['title'] ) ? sanitize_text_field( $form['title'] ) : '';
		if ( '' === $title ) {
			$title = __( 'Untitled form', 'sabdah-contact-form' );
		}
		$f = Sabdah_Install::table( 'forms' );
		$m = Sabdah_Install::table( 'form_meta' );
		if ( $id && ! self::exists( $id ) ) {
			$id = 0;
		}
		if ( $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update(
				$f,
				array(
					'title'        => $title,
					'is_active'    => isset( $form['is_active'] ) ? (int) (bool) $form['is_active'] : 1,
					'date_updated' => $now,
				),
				array( 'id' => $id )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->insert(
				$f,
				array(
					'title'        => $title,
					'is_active'    => isset( $form['is_active'] ) ? (int) (bool) $form['is_active'] : 1,
					'is_trash'     => 0,
					'date_created' => $now,
					'date_updated' => $now,
				)
			);
			$id = (int) $wpdb->insert_id;
		}
		$meta = array(
			'description' => isset( $form['description'] ) ? (string) $form['description'] : '',
			'fields'      => isset( $form['fields'] ) && is_array( $form['fields'] ) ? array_values( $form['fields'] ) : array(),
			'settings'    => self::merge_settings( isset( $form['settings'] ) ? $form['settings'] : array() ),
			'design'      => array_merge( self::default_design(), isset( $form['design'] ) && is_array( $form['design'] ) ? $form['design'] : array() ),
		);
		$conf  = isset( $form['confirmations'] ) && is_array( $form['confirmations'] ) ? $form['confirmations'] : array();
		$notif = isset( $form['notifications'] ) && is_array( $form['notifications'] ) ? $form['notifications'] : array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->replace(
			$m,
			array(
				'form_id'       => $id,
				'display_meta'  => wp_json_encode( $meta ),
				'confirmations' => wp_json_encode( (object) $conf ),
				'notifications' => wp_json_encode( (object) $notif ),
			)
		);
		unset( self::$cache[ $id ] );
		/**
		 * A form was saved.
		 *
		 * @param int   $id   Form id.
		 * @param array $form The form as given.
		 */
		do_action( 'sabdah_form_saved', $id, $form );
		return $id;
	}

	/**
	 * Does a form row exist.
	 *
	 * @param int $id Id.
	 * @return bool
	 */
	public static function exists( $id ) {
		global $wpdb;
		$f = Sabdah_Install::table( 'forms' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$f} WHERE id = %d", $id ) );
	}

	/**
	 * Create a form with the default confirmation and notification.
	 *
	 * @param string $title       Title.
	 * @param string $description Description.
	 * @param array  $fields      Fields.
	 * @param array  $extra       Other keys (settings, design, confirmations, notifications).
	 * @return int
	 */
	public static function create( $title, $description = '', $fields = array(), $extra = array() ) {
		$c    = self::default_confirmation();
		$n    = self::default_notification();
		$form = array_merge(
			array(
				'title'         => $title,
				'description'   => $description,
				'fields'        => $fields,
				'settings'      => array(),
				'confirmations' => array( $c['id'] => $c ),
				'notifications' => array( $n['id'] => $n ),
			),
			(array) $extra
		);
		unset( $form['id'] );
		return self::save( $form );
	}

	/**
	 * Copy a form (without entries).
	 *
	 * @param int $id Id.
	 * @return int New id, 0 on failure.
	 */
	public static function duplicate( $id ) {
		$form = self::get( $id );
		if ( ! $form ) {
			return 0;
		}
		unset( $form['id'] );
		/* translators: %s: form title. */
		$form['title']     = sprintf( __( '%s (copy)', 'sabdah-contact-form' ), $form['title'] );
		$form['is_active'] = 1;
		return self::save( $form );
	}

	/**
	 * Move to trash.
	 *
	 * @param int $id Id.
	 */
	public static function trash( $id ) {
		self::set_column( $id, 'is_trash', 1 );
	}

	/**
	 * Restore from trash.
	 *
	 * @param int $id Id.
	 */
	public static function restore( $id ) {
		self::set_column( $id, 'is_trash', 0 );
	}

	/**
	 * Active or inactive.
	 *
	 * @param int  $id     Id.
	 * @param bool $active Active.
	 */
	public static function set_active( $id, $active ) {
		self::set_column( $id, 'is_active', $active ? 1 : 0 );
	}

	/**
	 * Set a flag column.
	 *
	 * @param int    $id    Id.
	 * @param string $col   is_trash|is_active.
	 * @param int    $value Value.
	 */
	private static function set_column( $id, $col, $value ) {
		global $wpdb;
		if ( ! in_array( $col, array( 'is_trash', 'is_active' ), true ) ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			Sabdah_Install::table( 'forms' ),
			array(
				$col           => (int) $value,
				'date_updated' => current_time( 'mysql', true ),
			),
			array( 'id' => absint( $id ) )
		);
		unset( self::$cache[ absint( $id ) ] );
		do_action( 'sabdah_form_' . $col, absint( $id ), (int) $value );
	}

	/**
	 * Delete a form for good, with its entries, notes, views, drafts and files.
	 *
	 * @param int $id Id.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id ) {
			return;
		}
		do_action( 'sabdah_before_delete_form', $id );
		$e = Sabdah_Install::table( 'entries' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$e} WHERE form_id = %d", $id ) );
		foreach ( $ids as $entry_id ) {
			Sabdah_Entries::delete( (int) $entry_id );
		}
		foreach ( array( 'form_views', 'drafts', 'entry_meta' ) as $t ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->delete( Sabdah_Install::table( $t ), array( 'form_id' => $id ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'form_meta' ), array( 'form_id' => $id ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'forms' ), array( 'id' => $id ) );
		Sabdah_Entries::delete_form_folder( $id );
		unset( self::$cache[ $id ] );
	}

	/**
	 * List forms with counts.
	 *
	 * @param array $args status (all|active|inactive|trash), search, orderby, order.
	 * @return array
	 */
	public static function all( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'status'  => 'all',
				'search'  => '',
				'orderby' => 'title',
				'order'   => 'ASC',
			)
		);
		$f     = Sabdah_Install::table( 'forms' );
		$e     = Sabdah_Install::table( 'entries' );
		$v     = Sabdah_Install::table( 'form_views' );
		$where = array( '1=1' );
		$vals  = array();
		switch ( $args['status'] ) {
			case 'trash':
				$where[] = 'f.is_trash = 1';
				break;
			case 'active':
				$where[] = 'f.is_trash = 0 AND f.is_active = 1';
				break;
			case 'inactive':
				$where[] = 'f.is_trash = 0 AND f.is_active = 0';
				break;
			default:
				$where[] = 'f.is_trash = 0';
		}
		if ( '' !== (string) $args['search'] ) {
			$where[] = 'f.title LIKE %s';
			$vals[]  = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}
		$orders  = array(
			'title'        => 'f.title',
			'id'           => 'f.id',
			'date_created' => 'f.date_created',
			'entries'      => 'entries',
			'views'        => 'views',
		);
		$orderby = isset( $orders[ $args['orderby'] ] ) ? $orders[ $args['orderby'] ] : 'f.title';
		$order   = 'DESC' === strtoupper( (string) $args['order'] ) ? 'DESC' : 'ASC';
		$sql     = "SELECT f.id, f.title, f.is_active, f.is_trash, f.date_created, f.date_updated,
			(SELECT COUNT(*) FROM {$e} e WHERE e.form_id = f.id AND e.status = 'active') AS entries,
			(SELECT COUNT(*) FROM {$e} e WHERE e.form_id = f.id AND e.status = 'active' AND e.is_read = 0) AS unread,
			(SELECT COALESCE(SUM(v.count),0) FROM {$v} v WHERE v.form_id = f.id) AS views
			FROM {$f} f WHERE " . implode( ' AND ', $where ) . " ORDER BY {$orderby} {$order}, f.id ASC";
		if ( $vals ) {
			$sql = $wpdb->prepare( $sql, $vals ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Built from fixed parts above.
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Prepared above when there are values; otherwise fixed SQL.
		$rows = (array) $wpdb->get_results( $sql, ARRAY_A );
		foreach ( $rows as &$r ) {
			$r['id']         = (int) $r['id'];
			$r['is_active']  = (int) $r['is_active'];
			$r['is_trash']   = (int) $r['is_trash'];
			$r['entries']    = (int) $r['entries'];
			$r['unread']     = (int) $r['unread'];
			$r['views']      = (int) $r['views'];
			$r['conversion'] = $r['views'] ? round( $r['entries'] / $r['views'] * 100, 1 ) : 0;
		}
		return $rows;
	}

	/**
	 * Counts per status for the forms list filter links.
	 *
	 * @return array all, active, inactive, trash
	 */
	public static function status_counts() {
		global $wpdb;
		$f = Sabdah_Install::table( 'forms' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, no input.
		$r = $wpdb->get_row( "SELECT SUM(is_trash = 0) AS all_forms, SUM(is_trash = 0 AND is_active = 1) AS active, SUM(is_trash = 0 AND is_active = 0) AS inactive, SUM(is_trash = 1) AS trash FROM {$f}", ARRAY_A );
		return array(
			'all'      => isset( $r['all_forms'] ) ? (int) $r['all_forms'] : 0,
			'active'   => isset( $r['active'] ) ? (int) $r['active'] : 0,
			'inactive' => isset( $r['inactive'] ) ? (int) $r['inactive'] : 0,
			'trash'    => isset( $r['trash'] ) ? (int) $r['trash'] : 0,
		);
	}

	/**
	 * Entry and view counts for one form.
	 *
	 * @param int $id Id.
	 * @return array
	 */
	public static function counts( $id ) {
		global $wpdb;
		$e = Sabdah_Install::table( 'entries' );
		$v = Sabdah_Install::table( 'form_views' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own tables.
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(status = 'active') AS entries, SUM(status = 'active' AND is_read = 0) AS unread, SUM(status = 'active' AND is_starred = 1) AS starred, SUM(status = 'spam') AS spam, SUM(status = 'trash') AS trash FROM {$e} WHERE form_id = %d", $id ), ARRAY_A );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$views = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(count),0) FROM {$v} WHERE form_id = %d", $id ) );
		$out   = array( 'views' => $views );
		foreach ( array( 'entries', 'unread', 'starred', 'spam', 'trash' ) as $k ) {
			$out[ $k ] = isset( $r[ $k ] ) ? (int) $r[ $k ] : 0;
		}
		return $out;
	}

	/**
	 * Count a view (one row per form per hour).
	 *
	 * @param int $id Form id.
	 */
	public static function add_view( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id || ! apply_filters( 'sabdah_count_view', true, $id ) ) {
			return;
		}
		$v    = Sabdah_Install::table( 'form_views' );
		$hour = gmdate( 'Y-m-d H:00:00' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$done = $wpdb->query( $wpdb->prepare( "UPDATE {$v} SET count = count + 1 WHERE form_id = %d AND date_created = %s", $id, $hour ) );
		if ( ! $done ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->insert(
				$v,
				array(
					'form_id'      => $id,
					'date_created' => $hour,
					'count'        => 1,
				)
			);
		}
	}

	/**
	 * Reset the view counter.
	 *
	 * @param int $id Form id.
	 */
	public static function reset_views( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'form_views' ), array( 'form_id' => absint( $id ) ) );
	}

	/**
	 * One field of a form.
	 *
	 * @param array      $form     Form.
	 * @param int|string $field_id Field id (sub-input ids like 1.3 give the parent field).
	 * @return array|null
	 */
	public static function field( $form, $field_id ) {
		$fid = (int) $field_id;
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			if ( isset( $field['id'] ) && (int) $field['id'] === $fid ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * Next free field id.
	 *
	 * @param array $form Form.
	 * @return int
	 */
	public static function next_field_id( $form ) {
		$max = 0;
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			$max = max( $max, isset( $field['id'] ) ? (int) $field['id'] : 0 );
		}
		return $max + 1;
	}

	/**
	 * Forget cached forms (after direct changes).
	 *
	 * @param int $id Id, or 0 for all.
	 */
	public static function flush( $id = 0 ) {
		if ( $id ) {
			unset( self::$cache[ absint( $id ) ] );
		} else {
			self::$cache = array();
		}
	}
}
