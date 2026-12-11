<?php
/**
 * Admin: Form submissions (list, view, delete, export) and Form settings (service keys, rate limit).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class LGAEP_Forms_Admin {

	const PAGE     = 'lgaep-submissions';
	const SETTINGS = 'lgaep-form-settings';

	/**
	 * Screen hook of the submissions page.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_lgaep_forms_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_lgaep_forms_file', array( __CLASS__, 'download' ) );
		add_action( 'admin_post_lgaep_forms_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Menu items under the free plugin's menu.
	 */
	public static function menu() {
		$unread = self::count( 'unread' );
		$label  = __( 'Form submissions', 'laghavi-addons-pro-for-elementor' );
		if ( $unread ) {
			$label .= ' <span class="awaiting-mod count-' . absint( $unread ) . '"><span class="pending-count">' . esc_html( number_format_i18n( $unread ) ) . '</span></span>';
		}
		self::$hook = (string) add_submenu_page( 'lgae', __( 'Form submissions', 'laghavi-addons-pro-for-elementor' ), $label, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		add_submenu_page( 'lgae', __( 'Form settings', 'laghavi-addons-pro-for-elementor' ), __( 'Form settings', 'laghavi-addons-pro-for-elementor' ), 'manage_options', self::SETTINGS, array( __CLASS__, 'settings_page' ) );
		if ( self::$hook ) {
			add_action( 'load-' . self::$hook, array( __CLASS__, 'load' ) );
		}
	}

	/**
	 * Admin styles.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE ) && false === strpos( (string) $hook, self::SETTINGS ) ) {
			return;
		}
		wp_enqueue_style( 'lgaep-forms-admin', LGAEP_URL . 'assets/css/lgaep-forms-admin.css', array(), LGAEP_VERSION );
	}

	/*
	---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------- */

	/**
	 * Number of entries, all or by status.
	 *
	 * @param string $status '', read or unread.
	 * @return int
	 */
	public static function count( $status = '' ) {
		global $wpdb;
		if ( get_option( LGAEP_Forms::DB_OPTION ) !== LGAEP_Forms::DB_VERSION ) {
			return 0;
		}
		$key   = '' === $status ? 'all' : $status;
		$found = wp_cache_get( $key, 'lgaep_forms' );
		if ( false !== $found ) {
			return (int) $found;
		}
		if ( '' === $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table; cached above.
			$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', LGAEP_Forms::table() ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table; cached above.
			$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', LGAEP_Forms::table(), $status ) );
		}
		wp_cache_set( $key, $n, 'lgaep_forms', MINUTE_IN_SECONDS );
		return $n;
	}

	/**
	 * Forget cached counts.
	 */
	private static function flush() {
		foreach ( array( 'all', 'read', 'unread', 'forms' ) as $k ) {
			wp_cache_delete( $k, 'lgaep_forms' );
		}
	}

	/**
	 * WHERE clause and its values for a filter.
	 *
	 * @param array $args status, form, search.
	 * @return array sql, values.
	 */
	private static function where( $args ) {
		global $wpdb;
		$sql    = array( '1=1' );
		$values = array();
		if ( ! empty( $args['status'] ) && in_array( $args['status'], array( 'read', 'unread' ), true ) ) {
			$sql[]    = 'status = %s';
			$values[] = $args['status'];
		}
		if ( ! empty( $args['form'] ) ) {
			$sql[]    = 'form_id = %s';
			$values[] = $args['form'];
		}
		if ( isset( $args['search'] ) && '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$sql[]    = '(fields LIKE %s OR form_name LIKE %s)';
			$values[] = $like;
			$values[] = $like;
		}
		return array(
			'sql'    => implode( ' AND ', $sql ),
			'values' => $values,
		);
	}

	/**
	 * Entries for a filter.
	 *
	 * @param array $args   status, form, search, orderby, order.
	 * @param int   $limit  Rows.
	 * @param int   $offset Offset.
	 * @return array rows, total.
	 */
	public static function query( $args, $limit = 20, $offset = 0 ) {
		global $wpdb;
		$w     = self::where( $args );
		$order = isset( $args['order'] ) && 'asc' === strtolower( $args['order'] ) ? 'ASC' : 'DESC';
		$by    = isset( $args['orderby'] ) && in_array( $args['orderby'], array( 'id', 'form_name', 'status' ), true ) ? $args['orderby'] : 'id';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; the WHERE part only holds placeholders (values passed as an array), ORDER BY is from a fixed list.
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$w['sql']} ORDER BY {$by} {$order}, id {$order} LIMIT %d OFFSET %d", array_merge( array( LGAEP_Forms::table() ), $w['values'], array( (int) $limit, (int) $offset ) ) ), ARRAY_A );
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$w['sql']}", array_merge( array( LGAEP_Forms::table() ), $w['values'] ) ) );
		// phpcs:enable
		return array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * One entry.
	 *
	 * @param int $id ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', LGAEP_Forms::table(), (int) $id ), ARRAY_A );
		return $row ? $row : null;
	}

	/**
	 * Forms that have entries.
	 *
	 * @return array form_id => label
	 */
	public static function forms() {
		global $wpdb;
		$rows = wp_cache_get( 'forms', 'lgaep_forms' );
		if ( false === $rows ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table; cached.
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT form_id, MAX(form_name) AS form_name, MAX(post_id) AS post_id, COUNT(*) AS n FROM %i GROUP BY form_id ORDER BY form_name', LGAEP_Forms::table() ), ARRAY_A );
			wp_cache_set( 'forms', $rows, 'lgaep_forms', MINUTE_IN_SECONDS );
		}
		$out = array();
		foreach ( (array) $rows as $r ) {
			$title                = get_the_title( (int) $r['post_id'] );
			$out[ $r['form_id'] ] = $r['form_name'] . ( '' !== $title ? ' – ' . $title : '' ) . ' (' . (int) $r['n'] . ')';
		}
		return $out;
	}

	/**
	 * Delete entries and their files.
	 *
	 * @param array $ids IDs.
	 * @return int Deleted.
	 */
	public static function delete( $ids ) {
		global $wpdb;
		$n = 0;
		foreach ( array_map( 'absint', (array) $ids ) as $id ) {
			$row = self::get( $id );
			if ( ! $row ) {
				continue;
			}
			LGAEP_Forms::delete_files( LGAEP_Forms::entry_files( json_decode( $row['fields'], true ) ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			$n += (int) $wpdb->delete( LGAEP_Forms::table(), array( 'id' => $id ), array( '%d' ) );
		}
		self::flush();
		return $n;
	}

	/**
	 * Mark entries read or unread.
	 *
	 * @param array  $ids    IDs.
	 * @param string $status read|unread.
	 */
	public static function set_status( $ids, $status ) {
		global $wpdb;
		$status = 'read' === $status ? 'read' : 'unread';
		foreach ( array_map( 'absint', (array) $ids ) as $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			$wpdb->update( LGAEP_Forms::table(), array( 'status' => $status ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
		}
		self::flush();
	}

	/*
	---------------------------------------------------------------------
	 * Submissions screen
	 * ------------------------------------------------------------------- */

	/**
	 * Before output: run single and bulk actions, then redirect.
	 */
	public static function load() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		LGAEP_Forms::maybe_install();
		$base = admin_url( 'admin.php?page=' . self::PAGE );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonces are checked below for each action.
		$entry  = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0;
		$action = isset( $_GET['lgaep_do'] ) ? sanitize_key( wp_unslash( $_GET['lgaep_do'] ) ) : '';
		// phpcs:enable
		if ( $entry && '' !== $action ) {
			check_admin_referer( 'lgaep_entry_' . $entry );
			if ( 'delete' === $action ) {
				self::delete( array( $entry ) );
				wp_safe_redirect( add_query_arg( 'lgaep_msg', 'deleted', $base ) );
				exit;
			}
			if ( in_array( $action, array( 'read', 'unread' ), true ) ) {
				self::set_status( array( $entry ), $action );
				wp_safe_redirect( add_query_arg( 'lgaep_msg', $action, $base ) );
				exit;
			}
		}

		require_once __DIR__ . '/class-lgaep-forms-list-table.php';
		$table = new LGAEP_Forms_List_Table();
		$bulk  = $table->current_action();
		if ( $bulk && in_array( $bulk, array( 'delete', 'read', 'unread' ), true ) ) {
			check_admin_referer( 'bulk-lgaep_submissions' );
			$ids = isset( $_REQUEST['entries'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['entries'] ) ) : array();
			if ( $ids ) {
				if ( 'delete' === $bulk ) {
					self::delete( $ids );
				} else {
					self::set_status( $ids, $bulk );
				}
			}
			wp_safe_redirect( add_query_arg( 'lgaep_msg', 'delete' === $bulk ? 'deleted' : $bulk, $base ) );
			exit;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Viewing an entry only marks it read.
		$view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
		if ( $view ) {
			$row = self::get( $view );
			if ( $row && 'unread' === $row['status'] ) {
				self::set_status( array( $view ), 'read' );
			}
		}
	}

	/**
	 * Submissions screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.
		$view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
		if ( $view ) {
			self::single( $view );
			return;
		}
		require_once __DIR__ . '/class-lgaep-forms-list-table.php';
		$table = new LGAEP_Forms_List_Table();
		$table->prepare_items();

		echo '<div class="wrap lgaep-subs">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Form submissions', 'laghavi-addons-pro-for-elementor' ) . '</h1>';
		$export = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'lgaep_forms_export',
					'form'   => $table->filter['form'],
					'status' => $table->filter['status'],
					's'      => $table->filter['search'],
				),
				admin_url( 'admin-post.php' )
			),
			'lgaep_forms_export'
		);
		echo ' <a class="page-title-action" href="' . esc_url( $export ) . '">' . esc_html__( 'Export CSV', 'laghavi-addons-pro-for-elementor' ) . '</a>';
		echo '<hr class="wp-header-end" />';
		self::notice();
		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '" />';
		if ( '' !== $table->filter['status'] ) {
			echo '<input type="hidden" name="status" value="' . esc_attr( $table->filter['status'] ) . '" />';
		}
		$table->views();
		$table->search_box( __( 'Search entries', 'laghavi-addons-pro-for-elementor' ), 'lgaep-search' );
		$table->display();
		echo '</form></div>';
	}

	/**
	 * Notice after an action.
	 */
	private static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.
		$msg   = isset( $_GET['lgaep_msg'] ) ? sanitize_key( wp_unslash( $_GET['lgaep_msg'] ) ) : '';
		$texts = array(
			'deleted' => __( 'Deleted.', 'laghavi-addons-pro-for-elementor' ),
			'read'    => __( 'Marked as read.', 'laghavi-addons-pro-for-elementor' ),
			'unread'  => __( 'Marked as unread.', 'laghavi-addons-pro-for-elementor' ),
			'saved'   => __( 'Settings saved.', 'laghavi-addons-pro-for-elementor' ),
		);
		if ( isset( $texts[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $msg ] ) . '</p></div>';
		}
	}

	/**
	 * Link to a stored file.
	 *
	 * @param int    $entry Entry ID.
	 * @param string $file  Stored name.
	 * @return string
	 */
	public static function file_url( $entry, $file ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'lgaep_forms_file',
					'entry'  => (int) $entry,
					'file'   => $file,
				),
				admin_url( 'admin-post.php' )
			),
			'lgaep_file_' . (int) $entry
		);
	}

	/**
	 * One entry.
	 *
	 * @param int $id ID.
	 */
	private static function single( $id ) {
		$row  = self::get( $id );
		$back = admin_url( 'admin.php?page=' . self::PAGE );
		echo '<div class="wrap lgaep-subs lgaep-subs--single">';
		if ( ! $row ) {
			echo '<h1>' . esc_html__( 'Entry not found', 'laghavi-addons-pro-for-elementor' ) . '</h1><p><a href="' . esc_url( $back ) . '">' . esc_html__( 'Back to all entries', 'laghavi-addons-pro-for-elementor' ) . '</a></p></div>';
			return;
		}
		$fields = json_decode( $row['fields'], true );
		$meta   = json_decode( $row['meta'], true );
		$fields = is_array( $fields ) ? $fields : array();
		$meta   = is_array( $meta ) ? $meta : array();
		/* translators: %d: entry number. */
		echo '<h1>' . esc_html( sprintf( __( 'Entry #%d', 'laghavi-addons-pro-for-elementor' ), (int) $row['id'] ) ) . '</h1>';
		echo '<p><a href="' . esc_url( $back ) . '">&larr; ' . esc_html__( 'Back to all entries', 'laghavi-addons-pro-for-elementor' ) . '</a></p>';
		echo '<div class="lgaep-subs__grid"><div class="lgaep-subs__main">';
		echo '<table class="widefat striped lgaep-subs__fields"><tbody>';
		foreach ( $fields as $f ) {
			if ( ! is_array( $f ) || ! isset( $f['label'], $f['value'] ) ) {
				continue;
			}
			echo '<tr><th scope="row">' . esc_html( $f['label'] ) . '</th><td>';
			if ( isset( $f['type'] ) && 'upload' === $f['type'] && ! empty( $f['files'] ) ) {
				echo '<ul class="lgaep-subs__files">';
				foreach ( (array) $f['files'] as $file ) {
					echo '<li><a href="' . esc_url( self::file_url( (int) $row['id'], (string) $file['file'] ) ) . '">' . esc_html( (string) $file['name'] ) . '</a> <span class="description">(' . esc_html( size_format( (int) $file['size'] ) ) . ')</span></li>';
				}
				echo '</ul>';
			} elseif ( '' === (string) $f['value'] ) {
				echo '<span class="description">&mdash;</span>';
			} elseif ( isset( $f['type'] ) && 'email' === $f['type'] && is_email( $f['value'] ) ) {
				echo '<a href="' . esc_url( 'mailto:' . $f['value'] ) . '">' . esc_html( $f['value'] ) . '</a>';
			} else {
				echo nl2br( esc_html( (string) $f['value'] ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';

		echo '<div class="lgaep-subs__side"><div class="postbox"><div class="inside"><dl class="lgaep-subs__meta">';
		$items = array(
			__( 'Form', 'laghavi-addons-pro-for-elementor' ) => esc_html( $row['form_name'] ),
			__( 'Sent', 'laghavi-addons-pro-for-elementor' ) => esc_html( get_date_from_gmt( $row['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ),
		);
		if ( ! empty( $meta['page_url'] ) ) {
			$items[ __( 'Page', 'laghavi-addons-pro-for-elementor' ) ] = '<a href="' . esc_url( $meta['page_url'] ) . '">' . esc_html( ! empty( $meta['page_title'] ) ? $meta['page_title'] : $meta['page_url'] ) . '</a>';
		}
		if ( (int) $row['user_id'] ) {
			$u = get_userdata( (int) $row['user_id'] );
			if ( $u ) {
				$items[ __( 'User', 'laghavi-addons-pro-for-elementor' ) ] = esc_html( $u->display_name );
			}
		}
		if ( '' !== $row['ip'] ) {
			$items[ __( 'IP address', 'laghavi-addons-pro-for-elementor' ) ] = esc_html( $row['ip'] );
		}
		if ( ! empty( $meta['user_agent'] ) ) {
			$items[ __( 'Browser', 'laghavi-addons-pro-for-elementor' ) ] = esc_html( $meta['user_agent'] );
		}
		if ( ! empty( $meta['actions'] ) && is_array( $meta['actions'] ) ) {
			$names = LGAEP_Forms::action_types();
			$list  = '<ul>';
			foreach ( $meta['actions'] as $k => $v ) {
				$list .= '<li>' . esc_html( isset( $names[ $k ] ) ? $names[ $k ] : $k ) . ': ' . esc_html( is_scalar( $v ) ? (string) $v : '' ) . '</li>';
			}
			$items[ __( 'Actions', 'laghavi-addons-pro-for-elementor' ) ] = $list . '</ul>';
		}
		foreach ( $items as $k => $v ) {
			echo '<dt>' . esc_html( $k ) . '</dt><dd>' . $v . '</dd>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value is escaped above.
		}
		echo '</dl>';
		$nonce = wp_create_nonce( 'lgaep_entry_' . (int) $row['id'] );
		$link  = static function ( $do ) use ( $row, $nonce ) {
			return add_query_arg(
				array(
					'page'     => self::PAGE,
					'entry'    => (int) $row['id'],
					'lgaep_do' => $do,
					'_wpnonce' => $nonce,
				),
				admin_url( 'admin.php' )
			);
		};
		echo '<p class="lgaep-subs__buttons"><a class="button" href="' . esc_url( $link( 'unread' ) ) . '">' . esc_html__( 'Mark as unread', 'laghavi-addons-pro-for-elementor' ) . '</a> ';
		echo '<a class="button button-link-delete" href="' . esc_url( $link( 'delete' ) ) . '" onclick="return confirm(this.getAttribute(\'data-confirm\'));" data-confirm="' . esc_attr__( 'Delete this entry and its files?', 'laghavi-addons-pro-for-elementor' ) . '">' . esc_html__( 'Delete', 'laghavi-addons-pro-for-elementor' ) . '</a></p>';
		echo '</div></div></div></div></div>';
	}

	/**
	 * Send a stored file to an administrator.
	 */
	public static function download() {
		$entry = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0;
		check_admin_referer( 'lgaep_file_' . $entry );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'laghavi-addons-pro-for-elementor' ), 403 );
		}
		$file = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		$row  = self::get( $entry );
		if ( ! $row || '' === $file ) {
			wp_die( esc_html__( 'File not found.', 'laghavi-addons-pro-for-elementor' ), 404 );
		}
		$name = '';
		foreach ( (array) json_decode( $row['fields'], true ) as $f ) {
			foreach ( isset( $f['files'] ) ? (array) $f['files'] : array() as $one ) {
				if ( isset( $one['file'] ) && $one['file'] === $file ) {
					$name = (string) $one['name'];
				}
			}
		}
		$dir  = LGAEP_Forms::upload_dir();
		$path = $dir['path'] . '/' . $file;
		if ( '' === $name || '' === $dir['path'] || ! is_file( $path ) ) {
			wp_die( esc_html__( 'File not found.', 'laghavi-addons-pro-for-elementor' ), 404 );
		}
		global $wp_filesystem;
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		$type = wp_check_filetype( $name );
		nocache_headers();
		header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
		header( 'Content-Disposition: attachment; filename="' . str_replace( array( '"', "\r", "\n" ), '', $name ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $wp_filesystem ? $wp_filesystem->get_contents( $path ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- File download.
		exit;
	}

	/**
	 * Make a CSV cell safe: spreadsheet formulas are turned into plain text.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function csv_cell( $v ) {
		$v = (string) $v;
		if ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$v = "'" . $v;
		}
		return '"' . str_replace( '"', '""', $v ) . '"';
	}

	/**
	 * Build the CSV for a filter.
	 *
	 * @param array $args status, form, search.
	 * @return string
	 */
	public static function csv( $args ) {
		$rows    = array();
		$columns = array();
		$offset  = 0;
		do {
			$batch = self::query( $args, 500, $offset );
			foreach ( $batch['rows'] as $r ) {
				$fields = json_decode( $r['fields'], true );
				$vals   = array();
				foreach ( is_array( $fields ) ? $fields : array() as $f ) {
					if ( ! isset( $f['id'] ) ) {
						continue;
					}
					if ( ! isset( $columns[ $f['id'] ] ) ) {
						$columns[ $f['id'] ] = isset( $f['label'] ) ? $f['label'] : $f['id'];
					}
					$vals[ $f['id'] ] = isset( $f['value'] ) ? $f['value'] : '';
				}
				$meta   = json_decode( $r['meta'], true );
				$rows[] = array(
					'row'  => $r,
					'vals' => $vals,
					'page' => is_array( $meta ) && isset( $meta['page_url'] ) ? $meta['page_url'] : '',
				);
			}
			$offset += 500;
		} while ( count( $batch['rows'] ) === 500 );

		$head = array_merge( array( 'ID', __( 'Date', 'laghavi-addons-pro-for-elementor' ), __( 'Form', 'laghavi-addons-pro-for-elementor' ) ), array_values( $columns ), array( __( 'Page', 'laghavi-addons-pro-for-elementor' ), __( 'IP address', 'laghavi-addons-pro-for-elementor' ), __( 'Status', 'laghavi-addons-pro-for-elementor' ) ) );
		$out  = implode( ',', array_map( array( __CLASS__, 'csv_cell' ), $head ) ) . "\r\n";
		foreach ( $rows as $x ) {
			$line = array( $x['row']['id'], get_date_from_gmt( $x['row']['created_at'], 'Y-m-d H:i:s' ), $x['row']['form_name'] );
			foreach ( array_keys( $columns ) as $cid ) {
				$line[] = isset( $x['vals'][ $cid ] ) ? $x['vals'][ $cid ] : '';
			}
			$line[] = $x['page'];
			$line[] = $x['row']['ip'];
			$line[] = $x['row']['status'];
			$out   .= implode( ',', array_map( array( __CLASS__, 'csv_cell' ), $line ) ) . "\r\n";
		}
		return "\xEF\xBB\xBF" . $out;
	}

	/**
	 * CSV download.
	 */
	public static function export() {
		check_admin_referer( 'lgaep_forms_export' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'laghavi-addons-pro-for-elementor' ), 403 );
		}
		$args = array(
			'form'   => isset( $_GET['form'] ) ? sanitize_text_field( wp_unslash( $_GET['form'] ) ) : '',
			'status' => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
			'search' => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
		);
		$csv  = self::csv( $args );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="form-submissions-' . gmdate( 'Y-m-d' ) . '.csv"' );
		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV file; every cell is quoted and made formula-safe.
		exit;
	}

	/*
	---------------------------------------------------------------------
	 * Settings screen
	 * ------------------------------------------------------------------- */

	/**
	 * Masked view of a saved secret.
	 *
	 * @param string $v Secret.
	 * @return string
	 */
	public static function mask( $v ) {
		$v = (string) $v;
		if ( '' === $v ) {
			return '';
		}
		return str_repeat( '•', 8 ) . ( strlen( $v ) > 8 ? substr( $v, -4 ) : '' );
	}

	/**
	 * Secret keys: never printed, only masked.
	 *
	 * @return array
	 */
	private static function secrets() {
		return array( 'mc_key', 'rc_secret', 'ts_secret' );
	}

	/**
	 * Settings screen.
	 */
	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = LGAEP_Forms::setting();
		echo '<div class="wrap lgaep-subs lgaep-form-settings"><h1>' . esc_html__( 'Form settings', 'laghavi-addons-pro-for-elementor' ) . '</h1>';
		self::notice();
		echo '<p>' . esc_html__( 'Keys for the services your forms can use. Each service is only contacted when you add its keys here and turn it on in a form.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'lgaep_forms_settings' );
		echo '<input type="hidden" name="action" value="lgaep_forms_settings" />';

		$sections = array(
			array(
				__( 'Mailchimp', 'laghavi-addons-pro-for-elementor' ),
				__( 'Find your API key in Mailchimp under Profile, Extras, API keys. The audience ID is under Audience, Settings, Audience name and defaults.', 'laghavi-addons-pro-for-elementor' ),
				array(
					'mc_key'  => __( 'API key', 'laghavi-addons-pro-for-elementor' ),
					'mc_list' => __( 'Default audience ID', 'laghavi-addons-pro-for-elementor' ),
				),
			),
			array(
				__( 'Google reCAPTCHA v3', 'laghavi-addons-pro-for-elementor' ),
				__( 'Create v3 keys for your domain in the Google reCAPTCHA admin console. Then pick reCAPTCHA as the spam check in a form.', 'laghavi-addons-pro-for-elementor' ),
				array(
					'rc_site'   => __( 'Site key', 'laghavi-addons-pro-for-elementor' ),
					'rc_secret' => __( 'Secret key', 'laghavi-addons-pro-for-elementor' ),
					'rc_score'  => __( 'Lowest score to accept (0.1–0.9)', 'laghavi-addons-pro-for-elementor' ),
				),
			),
			array(
				__( 'Cloudflare Turnstile', 'laghavi-addons-pro-for-elementor' ),
				__( 'Add a Turnstile widget for your domain in the Cloudflare dashboard. Then pick Turnstile as the spam check in a form.', 'laghavi-addons-pro-for-elementor' ),
				array(
					'ts_site'   => __( 'Site key', 'laghavi-addons-pro-for-elementor' ),
					'ts_secret' => __( 'Secret key', 'laghavi-addons-pro-for-elementor' ),
				),
			),
			array(
				__( 'Spam and privacy', 'laghavi-addons-pro-for-elementor' ),
				__( 'Limit how often one visitor can send forms, and choose whether entries keep the IP address and browser.', 'laghavi-addons-pro-for-elementor' ),
				array(
					'rate_limit'  => __( 'Most forms one IP address may send', 'laghavi-addons-pro-for-elementor' ),
					'rate_window' => __( '… within this many minutes', 'laghavi-addons-pro-for-elementor' ),
					'store_ip'    => __( 'Save IP address and browser with entries', 'laghavi-addons-pro-for-elementor' ),
				),
			),
		);
		foreach ( $sections as $sec ) {
			echo '<h2>' . esc_html( $sec[0] ) . '</h2><p class="description">' . esc_html( $sec[1] ) . '</p><table class="form-table" role="presentation"><tbody>';
			foreach ( $sec[2] as $key => $label ) {
				$id = 'lgaep-' . $key;
				echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
				if ( in_array( $key, self::secrets(), true ) ) {
					$saved = '' !== (string) $s[ $key ];
					echo '<input type="password" class="regular-text" id="' . esc_attr( $id ) . '" name="lgaep[' . esc_attr( $key ) . ']" value="" autocomplete="new-password" placeholder="' . esc_attr( $saved ? self::mask( $s[ $key ] ) : '' ) . '" />';
					if ( $saved ) {
						echo '<p class="description">' . esc_html__( 'Saved. Leave empty to keep it, or type a new one.', 'laghavi-addons-pro-for-elementor' ) . ' <label><input type="checkbox" name="lgaep_clear[]" value="' . esc_attr( $key ) . '" /> ' . esc_html__( 'Remove', 'laghavi-addons-pro-for-elementor' ) . '</label></p>';
					}
				} elseif ( 'store_ip' === $key ) {
					echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="lgaep[store_ip]" value="1"' . checked( (int) $s['store_ip'], 1, false ) . ' />';
				} elseif ( in_array( $key, array( 'rate_limit', 'rate_window' ), true ) ) {
					echo '<input type="number" class="small-text" min="0" max="10000" id="' . esc_attr( $id ) . '" name="lgaep[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $s[ $key ] ) . '" />';
					if ( 'rate_limit' === $key ) {
						echo '<p class="description">' . esc_html__( '0 turns the limit off.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
					}
				} elseif ( 'rc_score' === $key ) {
					echo '<input type="number" class="small-text" min="0.1" max="0.9" step="0.1" id="' . esc_attr( $id ) . '" name="lgaep[rc_score]" value="' . esc_attr( (string) $s['rc_score'] ) . '" />';
				} else {
					echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="lgaep[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $s[ $key ] ) . '" />';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Save settings.
	 */
	public static function save_settings() {
		check_admin_referer( 'lgaep_forms_settings' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'laghavi-addons-pro-for-elementor' ), 403 );
		}
		$old   = LGAEP_Forms::setting();
		$in    = isset( $_POST['lgaep'] ) && is_array( $_POST['lgaep'] ) ? map_deep( wp_unslash( $_POST['lgaep'] ), 'sanitize_text_field' ) : array();
		$clear = isset( $_POST['lgaep_clear'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['lgaep_clear'] ) ) : array();
		$new   = $old;
		foreach ( array( 'mc_list', 'rc_site', 'ts_site' ) as $k ) {
			$new[ $k ] = isset( $in[ $k ] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', trim( (string) $in[ $k ] ) ) : '';
		}
		foreach ( self::secrets() as $k ) {
			$v = isset( $in[ $k ] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', trim( (string) $in[ $k ] ) ) : '';
			if ( '' !== $v ) {
				$new[ $k ] = $v;
			} elseif ( in_array( $k, $clear, true ) ) {
				$new[ $k ] = '';
			}
		}
		$score              = isset( $in['rc_score'] ) ? (float) $in['rc_score'] : 0.5;
		$new['rc_score']    = (string) max( 0.1, min( 0.9, $score ) );
		$new['rate_limit']  = isset( $in['rate_limit'] ) ? max( 0, min( 10000, (int) $in['rate_limit'] ) ) : 10;
		$new['rate_window'] = isset( $in['rate_window'] ) ? max( 1, min( 10000, (int) $in['rate_window'] ) ) : 60;
		$new['store_ip']    = empty( $in['store_ip'] ) ? 0 : 1;
		update_option( LGAEP_Forms::OPTION, $new, false );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SETTINGS . '&lgaep_msg=saved' ) );
		exit;
	}
}
