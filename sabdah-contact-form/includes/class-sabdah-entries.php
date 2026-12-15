<?php
/**
 * Entry model: save, read, search, count and delete entries, notes and upload folders.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Entries.
 */
class Sabdah_Entries {

	/**
	 * Columns of the entries table.
	 *
	 * @var array
	 */
	private static $props = array( 'id', 'form_id', 'status', 'is_read', 'is_starred', 'ip', 'source_url', 'user_agent', 'created_by', 'date_created', 'date_updated' );

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Entry property names (not field values).
	 *
	 * @return array
	 */
	public static function props() {
		return self::$props;
	}

	/**
	 * Is this key a field value key ("5" or "1.3").
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function is_value_key( $key ) {
		return (bool) preg_match( '/^\d+(\.\d+)?$/', (string) $key );
	}

	/**
	 * Store a value as text.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function to_text( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return (string) wp_json_encode( $value );
		}
		return (string) $value;
	}

	/**
	 * One entry with its values.
	 *
	 * @param int $id Id.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$e = Sabdah_Install::table( 'entries' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$e} WHERE id = %d", absint( $id ) ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$list = self::attach_values( array( $row ) );
		return $list[0];
	}

	/**
	 * Add values to entry rows.
	 *
	 * @param array $rows Rows.
	 * @return array
	 */
	private static function attach_values( $rows ) {
		global $wpdb;
		if ( ! $rows ) {
			return array();
		}
		$ids = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
		$m   = Sabdah_Install::table( 'entry_meta' );
		$in  = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, placeholders built above.
		$meta = $wpdb->get_results( $wpdb->prepare( "SELECT entry_id, meta_key, meta_value FROM {$m} WHERE entry_id IN ($in)", $ids ), ARRAY_A );
		$by   = array();
		foreach ( (array) $meta as $mm ) {
			$by[ (int) $mm['entry_id'] ][ $mm['meta_key'] ] = $mm['meta_value'];
		}
		$out = array();
		foreach ( $rows as $r ) {
			foreach ( array( 'id', 'form_id', 'is_read', 'is_starred', 'created_by' ) as $k ) {
				$r[ $k ] = (int) $r[ $k ];
			}
			// Union, not array_merge: field keys like "1" are numeric and array_merge would renumber them.
			$out[] = $r + ( isset( $by[ (int) $r['id'] ] ) ? $by[ (int) $r['id'] ] : array() );
		}
		return $out;
	}

	/**
	 * Search entries.
	 *
	 * @param int   $form_id Form id (0 = all forms).
	 * @param array $args    See SPEC.
	 * @return array entries, total
	 */
	public static function query( $form_id, $args = array() ) {
		global $wpdb;
		list( $where_sql, $vals ) = self::where( $form_id, $args );
		$args     = wp_parse_args(
			$args,
			array(
				'orderby'  => 'date_created',
				'order'    => 'DESC',
				'page'     => 1,
				'per_page' => 20,
			)
		);
		$e        = Sabdah_Install::table( 'entries' );
		$m        = Sabdah_Install::table( 'entry_meta' );
		$order    = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';
		$per      = max( 1, min( 500, (int) $args['per_page'] ) );
		$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per;
		$join     = '';
		$order_by = 'e.date_created';
		if ( in_array( $args['orderby'], array( 'id', 'date_created', 'ip', 'source_url', 'is_starred', 'is_read', 'created_by' ), true ) ) {
			$order_by = 'e.' . $args['orderby'];
		} elseif ( self::is_value_key( $args['orderby'] ) ) {
			$join     = $wpdb->prepare( " LEFT JOIN {$m} so ON so.entry_id = e.id AND so.meta_key = %s", (string) $args['orderby'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
			$order_by = 'so.meta_value';
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Parts are fixed or prepared.
		$count_sql = "SELECT COUNT(*) FROM %i e WHERE {$where_sql}";
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Parts are fixed or prepared.
		$list_sql = "SELECT e.* FROM %i e{$join} WHERE {$where_sql} ORDER BY {$order_by} {$order}, e.id {$order} LIMIT %d OFFSET %d";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table; WHERE is built in where() from fixed parts with placeholders, prepared here.
		$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, array_merge( array( $e ), $vals ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table; JOIN, WHERE and ORDER BY are fixed parts or prepared, prepared here.
		$rows = $wpdb->get_results( $wpdb->prepare( $list_sql, array_merge( array( $e ), $vals, array( $per, $offset ) ) ), ARRAY_A );
		return array(
			'entries' => self::attach_values( (array) $rows ),
			'total'   => $total,
		);
	}

	/**
	 * Count entries.
	 *
	 * @param int   $form_id Form id.
	 * @param array $args    Same filters as query().
	 * @return int
	 */
	public static function count( $form_id, $args = array() ) {
		global $wpdb;
		list( $where_sql, $vals ) = self::where( $form_id, $args );
		$e                        = Sabdah_Install::table( 'entries' );
		$sql                      = "SELECT COUNT(*) FROM %i e WHERE {$where_sql}";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table; WHERE is built in where() from fixed parts with placeholders, prepared here.
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, array_merge( array( $e ), $vals ) ) );
	}

	/**
	 * WHERE clause and values.
	 *
	 * @param int   $form_id Form id.
	 * @param array $args    Filters.
	 * @return array sql, values
	 */
	private static function where( $form_id, $args ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'status'        => 'active',
				'is_read'       => null,
				'is_starred'    => null,
				'search'        => '',
				'field_filters' => array(),
				'start_date'    => '',
				'end_date'      => '',
			)
		);
		$m     = Sabdah_Install::table( 'entry_meta' );
		$where = array( '1=1' );
		$vals  = array();
		if ( $form_id ) {
			$where[] = 'e.form_id = %d';
			$vals[]  = absint( $form_id );
		}
		if ( 'any' !== $args['status'] ) {
			$where[] = 'e.status = %s';
			$vals[]  = in_array( $args['status'], array( 'active', 'spam', 'trash' ), true ) ? $args['status'] : 'active';
		}
		foreach ( array( 'is_read', 'is_starred' ) as $flag ) {
			if ( null !== $args[ $flag ] && '' !== $args[ $flag ] ) {
				$where[] = "e.{$flag} = %d";
				$vals[]  = (int) (bool) $args[ $flag ];
			}
		}
		if ( '' !== (string) $args['search'] ) {
			$like    = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
			$where[] = "(e.id IN (SELECT entry_id FROM {$m} WHERE meta_value LIKE %s) OR e.ip LIKE %s OR e.source_url LIKE %s)";
			array_push( $vals, $like, $like, $like );
		}
		$tz = wp_timezone();
		if ( $args['start_date'] ) {
			$d = date_create( $args['start_date'] . ' 00:00:00', $tz );
			if ( $d ) {
				$where[] = 'e.date_created >= %s';
				$vals[]  = $d->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
			}
		}
		if ( $args['end_date'] ) {
			$d = date_create( $args['end_date'] . ' 23:59:59', $tz );
			if ( $d ) {
				$where[] = 'e.date_created <= %s';
				$vals[]  = $d->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
			}
		}
		$ops = array(
			'is'       => '=',
			'isnot'    => '<>',
			'>'        => '>',
			'<'        => '<',
			'contains' => 'LIKE',
		);
		foreach ( (array) $args['field_filters'] as $f ) {
			if ( ! isset( $f['key'], $f['value'] ) ) {
				continue;
			}
			$op    = isset( $f['operator'], $ops[ $f['operator'] ] ) ? $ops[ $f['operator'] ] : '=';
			$value = 'LIKE' === $op ? '%' . $wpdb->esc_like( (string) $f['value'] ) . '%' : (string) $f['value'];
			if ( in_array( $f['key'], array( 'id', 'ip', 'source_url', 'user_agent', 'created_by', 'date_created', 'is_read', 'is_starred' ), true ) ) {
				$where[] = "e.{$f['key']} {$op} %s";
				$vals[]  = $value;
			} elseif ( self::is_value_key( $f['key'] ) ) {
				if ( '<>' === $op ) {
					$where[] = "e.id NOT IN (SELECT entry_id FROM {$m} WHERE meta_key = %s AND meta_value = %s)";
				} else {
					$where[] = "e.id IN (SELECT entry_id FROM {$m} WHERE meta_key = %s AND meta_value {$op} %s)";
				}
				$vals[] = (string) $f['key'];
				$vals[] = $value;
			} elseif ( '0' === (string) $f['key'] || 'any' === $f['key'] ) {
				$where[] = "e.id IN (SELECT entry_id FROM {$m} WHERE meta_value {$op} %s)";
				$vals[]  = $value;
			}
		}
		return array( implode( ' AND ', $where ), $vals );
	}

	/**
	 * Save a new entry.
	 *
	 * @param array $entry Entry (props + value keys).
	 * @return int Id, 0 on failure.
	 */
	public static function add( $entry ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$row = array(
			'form_id'      => isset( $entry['form_id'] ) ? absint( $entry['form_id'] ) : 0,
			'status'       => isset( $entry['status'] ) && in_array( $entry['status'], array( 'active', 'spam', 'trash' ), true ) ? $entry['status'] : 'active',
			'is_read'      => ! empty( $entry['is_read'] ) ? 1 : 0,
			'is_starred'   => ! empty( $entry['is_starred'] ) ? 1 : 0,
			'ip'           => isset( $entry['ip'] ) ? substr( (string) $entry['ip'], 0, 45 ) : '',
			'source_url'   => isset( $entry['source_url'] ) ? esc_url_raw( (string) $entry['source_url'] ) : '',
			'user_agent'   => isset( $entry['user_agent'] ) ? substr( (string) $entry['user_agent'], 0, 255 ) : '',
			'created_by'   => isset( $entry['created_by'] ) ? absint( $entry['created_by'] ) : get_current_user_id(),
			'date_created' => ! empty( $entry['date_created'] ) ? $entry['date_created'] : $now,
			'date_updated' => $now,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $wpdb->insert( Sabdah_Install::table( 'entries' ), $row ) ) {
			return 0;
		}
		$id = (int) $wpdb->insert_id;
		foreach ( $entry as $k => $v ) {
			if ( self::is_value_key( $k ) && '' !== self::to_text( $v ) ) {
				self::insert_value( $id, $row['form_id'], (string) $k, $v );
			}
		}
		return $id;
	}

	/**
	 * Insert one value row.
	 *
	 * @param int    $entry_id Entry id.
	 * @param int    $form_id  Form id.
	 * @param string $key      Key.
	 * @param mixed  $value    Value.
	 */
	private static function insert_value( $entry_id, $form_id, $key, $value ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			Sabdah_Install::table( 'entry_meta' ),
			array(
				'entry_id'   => (int) $entry_id,
				'form_id'    => (int) $form_id,
				'meta_key'   => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Own table.
				'meta_value' => self::to_text( $value ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Own table.
			)
		);
	}

	/**
	 * Update an entry: its props and every value key given.
	 *
	 * @param array $entry Entry with id.
	 * @return bool
	 */
	public static function update( $entry ) {
		global $wpdb;
		$id = isset( $entry['id'] ) ? absint( $entry['id'] ) : 0;
		$old = $id ? self::get( $id ) : null;
		if ( ! $old ) {
			return false;
		}
		$row = array( 'date_updated' => current_time( 'mysql', true ) );
		foreach ( array( 'status', 'is_read', 'is_starred', 'ip', 'source_url', 'user_agent', 'created_by', 'date_created' ) as $p ) {
			if ( array_key_exists( $p, $entry ) ) {
				$row[ $p ] = $entry[ $p ];
			}
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( Sabdah_Install::table( 'entries' ), $row, array( 'id' => $id ) );
		foreach ( $entry as $k => $v ) {
			if ( self::is_value_key( $k ) ) {
				self::update_value( $id, (string) $k, $v );
			}
		}
		return true;
	}

	/**
	 * Set one value (empty removes it).
	 *
	 * @param int    $entry_id Entry id.
	 * @param string $key      Key.
	 * @param mixed  $value    Value.
	 */
	public static function update_value( $entry_id, $key, $value ) {
		global $wpdb;
		$m = Sabdah_Install::table( 'entry_meta' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete(
			$m,
			array(
				'entry_id' => absint( $entry_id ),
				'meta_key' => (string) $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Own table.
			)
		);
		if ( '' === self::to_text( $value ) ) {
			return;
		}
		$e = Sabdah_Install::table( 'entries' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$form_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT form_id FROM {$e} WHERE id = %d", absint( $entry_id ) ) );
		self::insert_value( absint( $entry_id ), $form_id, (string) $key, $value );
	}

	/**
	 * Set status, read or starred.
	 *
	 * @param int    $entry_id Entry id.
	 * @param string $prop     status|is_read|is_starred.
	 * @param mixed  $value    Value.
	 */
	public static function set( $entry_id, $prop, $value ) {
		global $wpdb;
		if ( 'status' === $prop ) {
			$value = in_array( $value, array( 'active', 'spam', 'trash' ), true ) ? $value : 'active';
		} elseif ( in_array( $prop, array( 'is_read', 'is_starred' ), true ) ) {
			$value = $value ? 1 : 0;
		} else {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( Sabdah_Install::table( 'entries' ), array( $prop => $value ), array( 'id' => absint( $entry_id ) ) );
		do_action( 'sabdah_entry_set_' . $prop, absint( $entry_id ), $value );
	}

	/**
	 * Delete an entry, its values, notes and files.
	 *
	 * @param int $id Id.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id    = absint( $id );
		$entry = self::get( $id );
		if ( ! $entry ) {
			return;
		}
		do_action( 'sabdah_before_delete_entry', $entry );
		self::delete_files( $entry );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'entry_meta' ), array( 'entry_id' => $id ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'entry_notes' ), array( 'entry_id' => $id ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'entries' ), array( 'id' => $id ) );
	}

	/**
	 * Delete files uploaded with an entry (only files inside the Sabdah upload folder).
	 *
	 * @param array $entry Entry.
	 */
	public static function delete_files( $entry ) {
		$up   = wp_upload_dir( null, false );
		$base = trailingslashit( $up['basedir'] ) . 'sabdah/';
		$burl = trailingslashit( $up['baseurl'] ) . 'sabdah/';
		foreach ( $entry as $k => $v ) {
			if ( ! self::is_value_key( $k ) || ! is_string( $v ) || false === strpos( $v, $burl ) ) {
				continue;
			}
			$urls = json_decode( $v, true );
			$urls = is_array( $urls ) ? $urls : array( $v );
			foreach ( $urls as $url ) {
				if ( ! is_string( $url ) || 0 !== strpos( $url, $burl ) ) {
					continue;
				}
				$path = $base . substr( $url, strlen( $burl ) );
				$real = realpath( $path );
				if ( $real && 0 === strpos( $real, realpath( $base ) ) && is_file( $real ) ) {
					wp_delete_file( $real );
				}
			}
		}
	}

	/**
	 * Remove a form's upload folder.
	 *
	 * @param int $form_id Form id.
	 */
	public static function delete_form_folder( $form_id ) {
		$up   = wp_upload_dir( null, false );
		$base = trailingslashit( $up['basedir'] ) . 'sabdah/';
		foreach ( (array) glob( $base . absint( $form_id ) . '-*', GLOB_ONLYDIR ) as $dir ) {
			self::rmdir( $dir );
		}
	}

	/**
	 * Remove a folder tree.
	 *
	 * @param string $dir Folder.
	 */
	private static function rmdir( $dir ) {
		if ( ! is_dir( $dir ) || is_link( $dir ) ) {
			return;
		}
		foreach ( (array) scandir( $dir ) as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$p = $dir . '/' . $item;
			if ( is_dir( $p ) && ! is_link( $p ) ) {
				self::rmdir( $p );
			} else {
				wp_delete_file( $p );
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Removing our own empty folder.
		@rmdir( $dir );
	}

	/**
	 * Upload folder for a form, created with an index.php and (on Apache) no script running.
	 *
	 * @param int $form_id Form id.
	 * @return array path, url (trailing slash)
	 */
	public static function upload_dir( $form_id ) {
		$up   = wp_upload_dir();
		$root = trailingslashit( $up['basedir'] ) . 'sabdah/';
		$hash = substr( wp_hash( 'sabdah-uploads-' . absint( $form_id ) ), 0, 12 );
		$sub  = absint( $form_id ) . '-' . $hash . '/' . gmdate( 'Y/m' ) . '/';
		$path = $root . $sub;
		if ( ! is_dir( $path ) ) {
			wp_mkdir_p( $path );
		}
		foreach ( array( $root, $root . absint( $form_id ) . '-' . $hash . '/', $path ) as $d ) {
			if ( is_dir( $d ) && ! file_exists( $d . 'index.php' ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small guard file in our own folder.
				file_put_contents( $d . 'index.php', "<?php\n// Silence is golden.\n" );
			}
		}
		if ( ! file_exists( $root . '.htaccess' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Stops scripts from running in the upload folder on Apache.
			file_put_contents( $root . '.htaccess', "<FilesMatch \"\\.(php|phtml|phar|php\\d|pl|py|cgi|sh|shtml)$\">\n\tRequire all denied\n</FilesMatch>\nOptions -Indexes\n" );
		}
		return array(
			'path' => $path,
			'url'  => trailingslashit( $up['baseurl'] ) . 'sabdah/' . $sub,
		);
	}

	/**
	 * Notes of an entry, newest last.
	 *
	 * @param int $entry_id Entry id.
	 * @return array
	 */
	public static function notes( $entry_id ) {
		global $wpdb;
		$n = Sabdah_Install::table( 'entry_notes' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$n} WHERE entry_id = %d ORDER BY id ASC", absint( $entry_id ) ), ARRAY_A );
	}

	/**
	 * Add a note.
	 *
	 * @param int      $entry_id Entry id.
	 * @param string   $value    Text.
	 * @param string   $type     user|notification|system.
	 * @param int|null $user_id  User (current user when null).
	 * @return int Note id.
	 */
	public static function add_note( $entry_id, $value, $type = 'user', $user_id = null ) {
		global $wpdb;
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		$user    = $user_id ? get_userdata( $user_id ) : null;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			Sabdah_Install::table( 'entry_notes' ),
			array(
				'entry_id'     => absint( $entry_id ),
				'user_id'      => $user_id,
				'user_name'    => $user ? $user->display_name : ( 'user' === $type ? '' : 'Sabdah' ),
				'date_created' => current_time( 'mysql', true ),
				'value'        => (string) $value,
				'note_type'    => sanitize_key( $type ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete a note.
	 *
	 * @param int $note_id Note id.
	 */
	public static function delete_note( $note_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Sabdah_Install::table( 'entry_notes' ), array( 'id' => absint( $note_id ) ) );
	}

	/**
	 * Previous and next entry ids around one entry in a list (same form and status, newest first).
	 *
	 * @param array $entry Entry.
	 * @return array prev, next (0 when none)
	 */
	public static function neighbours( $entry ) {
		global $wpdb;
		$e = Sabdah_Install::table( 'entries' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$newer = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$e} WHERE form_id = %d AND status = %s AND id > %d ORDER BY id ASC LIMIT 1", $entry['form_id'], $entry['status'], $entry['id'] ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$older = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$e} WHERE form_id = %d AND status = %s AND id < %d ORDER BY id DESC LIMIT 1", $entry['form_id'], $entry['status'], $entry['id'] ) );
		return array(
			'prev' => $newer,
			'next' => $older,
		);
	}
}
