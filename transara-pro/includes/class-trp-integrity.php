<?php
/**
 * File change alerts: a fingerprint of every code file (WordPress, plugins, themes, must-use plugins,
 * wp-config.php, the root .htaccess and code files in uploads) is kept, and a background check lists the
 * files that were added, changed or deleted since. Updates are trusted automatically. A compressed copy
 * of small PHP files is kept so a change can be shown line by line.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Integrity.
 */
class TRP_Integrity {

	const DB_VERSION = '1';
	const STATE      = 'trp_integrity_state';
	const TRUSTED    = 'trp_integrity_trusted';
	const DIR_OPT    = 'trp_integrity_dir';
	const BATCH      = 400;
	const COPY_MAX   = 204800;

	const OK      = 0;
	const ADDED   = 1;
	const CHANGED = 2;
	const DELETED = 3;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ), 30 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'trp_integrity_check', array( __CLASS__, 'start_check' ) );
		add_action( 'trp_integrity_continue', array( __CLASS__, 'work' ) );
		add_action( 'trp_integrity_accept', array( __CLASS__, 'start_accept' ) );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'after_update' ), 20, 2 );
		add_action( 'deleted_plugin', array( __CLASS__, 'after_plugin_delete' ), 10, 2 );
		add_action( 'deleted_theme', array( __CLASS__, 'after_theme_delete' ), 10, 2 );
		add_filter( 'transara_alert', array( __CLASS__, 'dedupe_scan_alert' ) );
		add_action( 'trp_repair_cards', array( __CLASS__, 'card' ), 15 );
		add_action( 'trp_repair_view_diff', array( __CLASS__, 'diff_view' ) );
		add_action( 'admin_post_trp_integrity_check', array( __CLASS__, 'handle_check' ) );
		add_action( 'admin_post_trp_integrity_accept', array( __CLASS__, 'handle_accept' ) );
		add_action( 'admin_post_trp_integrity_accept_all', array( __CLASS__, 'handle_accept_all' ) );
	}

	/**
	 * Clear the scheduled tasks.
	 */
	public static function deactivate() {
		foreach ( array( 'trp_integrity_check', 'trp_integrity_continue', 'trp_integrity_accept' ) as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
	}

	/**
	 * Remove the table, the copies and the settings.
	 */
	public static function uninstall() {
		global $wpdb;
		self::deactivate();
		$wpdb->query( 'DROP TABLE IF EXISTS ' . self::table() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table on uninstall.
		$dir = self::dir( false );
		if ( '' !== $dir && is_dir( $dir ) ) {
			Transara_Cache::fs()->delete( $dir, true );
		}
		foreach ( array( self::STATE, self::TRUSTED, self::DIR_OPT, 'trp_integrity_db' ) as $o ) {
			delete_option( $o );
		}
	}

	/**
	 * Settings in Transara › Security.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'security',
			array(
				'trp_integrity' => array(
					'title'       => __( 'File change alerts (Pro)', 'transara-pro' ),
					'description' => __( 'Keeps a fingerprint of your WordPress, plugin and theme files, wp-config.php and code files in uploads, and tells you when a file is added, changed or deleted. Updates are trusted automatically.', 'transara-pro' ),
					'fields'      => array(
						'trp_integrity_schedule' => array(
							'type'    => 'select',
							'label'   => __( 'Check files', 'transara-pro' ),
							'options' => array(
								'off'        => __( 'No', 'transara-pro' ),
								'daily'      => __( 'Every day', 'transara-pro' ),
								'twicedaily' => __( 'Twice a day', 'transara-pro' ),
							),
							'default' => 'daily',
						),
						'trp_integrity_copies'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Keep copies of PHP files to show what changed', 'transara-pro' ),
							'description' => __( 'Compressed copies of PHP files under 200 KB are kept in a private folder in wp-content, so you can see each changed line. Uses some disk space.', 'transara-pro' ),
							'default'     => 1,
						),
					),
				),
			),
			'activity'
		);
	}

	/*
	 * Storage.
	 */

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'trp_files';
	}

	/**
	 * Create the table when needed.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === get_option( 'trp_integrity_db' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::table();
		dbDelta(
			"CREATE TABLE {$table} (
			id char(32) NOT NULL,
			path text NOT NULL,
			size bigint(20) unsigned NOT NULL DEFAULT 0,
			mtime int(10) unsigned NOT NULL DEFAULT 0,
			hash char(32) NOT NULL DEFAULT '',
			cur_size bigint(20) unsigned NOT NULL DEFAULT 0,
			cur_mtime int(10) unsigned NOT NULL DEFAULT 0,
			cur_hash char(32) NOT NULL DEFAULT '',
			status tinyint(3) unsigned NOT NULL DEFAULT 0,
			seen int(10) unsigned NOT NULL DEFAULT 0,
			changed int(10) unsigned NOT NULL DEFAULT 0,
			notified tinyint(3) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY seen (seen)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'trp_integrity_db', self::DB_VERSION, false );
	}

	/**
	 * Private folder for the copies and the file list (wp-content/transara-files-<random>).
	 *
	 * @param bool $create Create it when missing.
	 * @return string
	 */
	public static function dir( $create = true ) {
		$name = (string) get_option( self::DIR_OPT, '' );
		if ( ! preg_match( '/^transara-files-[a-z0-9]{12}$/', $name ) ) {
			if ( ! $create ) {
				return '';
			}
			$name = 'transara-files-' . strtolower( wp_generate_password( 12, false, false ) );
			update_option( self::DIR_OPT, $name, false );
		}
		$dir = wp_normalize_path( WP_CONTENT_DIR ) . '/' . $name;
		if ( $create && ! is_dir( $dir . '/copies' ) ) {
			wp_mkdir_p( $dir . '/copies' );
			$fs = Transara_Cache::fs();
			$fs->put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n" );
			$fs->put_contents( $dir . '/web.config', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n" );
			foreach ( array( $dir, $dir . '/copies' ) as $d ) {
				$fs->put_contents( $d . '/index.html', '' );
			}
		}
		return $dir;
	}

	/**
	 * Current state.
	 *
	 * @return array
	 */
	public static function state() {
		$s = get_option( self::STATE, array() );
		return array_merge(
			array(
				'status'   => 'idle',
				'mode'     => 'check',
				'run'      => 0,
				'roots'    => array(),
				'offset'   => 0,
				'total'    => 0,
				'started'  => 0,
				'finished' => 0,
				'baseline' => 0,
				'capped'   => 0,
				'counts'   => array(),
			),
			is_array( $s ) ? $s : array()
		);
	}

	/**
	 * Save the state.
	 *
	 * @param array $s State.
	 */
	private static function save( $s ) {
		update_option( self::STATE, $s, false );
	}

	/*
	 * Schedule.
	 */

	/**
	 * Keep the check on the chosen schedule.
	 */
	public static function schedule() {
		$want = (string) Transara_Settings::get( 'trp_integrity_schedule' );
		$have = wp_get_schedule( 'trp_integrity_check' );
		if ( 'off' === $want || ! in_array( $want, array( 'daily', 'twicedaily' ), true ) ) {
			if ( $have ) {
				wp_clear_scheduled_hook( 'trp_integrity_check' );
			}
			return;
		}
		if ( $have !== $want ) {
			wp_clear_scheduled_hook( 'trp_integrity_check' );
			// The first check (which records the fingerprints) starts soon after the feature is turned on.
			$first = self::state()['baseline'] ? time() + HOUR_IN_SECONDS : time() + 5 * MINUTE_IN_SECONDS;
			wp_schedule_event( $first, $want, 'trp_integrity_check' );
		}
	}

	/**
	 * Whether checks are on.
	 *
	 * @return bool
	 */
	public static function active() {
		return in_array( (string) Transara_Settings::get( 'trp_integrity_schedule' ), array( 'daily', 'twicedaily' ), true );
	}

	/*
	 * Which files.
	 */

	/**
	 * Path relative to the WordPress folder.
	 *
	 * @param string $abs Path.
	 * @return string
	 */
	public static function rel( $abs ) {
		$abs  = wp_normalize_path( $abs );
		$root = wp_normalize_path( ABSPATH );
		return 0 === strpos( $abs, $root ) ? substr( $abs, strlen( $root ) ) : $abs;
	}

	/**
	 * Absolute path from a stored path.
	 *
	 * @param string $rel Stored path.
	 * @return string
	 */
	public static function abs( $rel ) {
		return 0 === strpos( $rel, '/' ) || preg_match( '#^[A-Za-z]:/#', $rel ) ? $rel : wp_normalize_path( ABSPATH ) . $rel;
	}

	/**
	 * Folders never checked.
	 *
	 * @param string $path Normalised path.
	 * @return bool
	 */
	private static function skipped( $path ) {
		return (bool) preg_match( '#/(cache|node_modules|\.git|\.svn|upgrade|upgrade-temp-backup|backups?|updraft|ai1wm-backups|backwpup[^/]*|wpvividbackups|backup-guard|transara-local[^/]*|transara-backups?[^/]*|transara-quarantine-[a-z0-9]+|transara-files-[a-z0-9]+)/#i', $path . '/' );
	}

	/**
	 * Every file to check: relative paths.
	 *
	 * @param array $roots Only these prefixes (accept runs), or all.
	 * @return array [ paths, capped ].
	 */
	public static function collect( $roots = array() ) {
		$root    = wp_normalize_path( untrailingslashit( ABSPATH ) );
		$content = wp_normalize_path( WP_CONTENT_DIR );
		$uploads = wp_normalize_path( wp_upload_dir( null, false )['basedir'] );
		$work    = wp_normalize_path( Transara_Scanner::work_dir() );
		$code    = '/\.(php\d?|phtml|phar|inc|js|mjs|html?|htaccess|svg)$|(^|\/)(\.htaccess|\.user\.ini|php\.ini)$/i';
		$upcode  = '/\.(php\d?|phtml|phar|pht|js|htaccess)$|(^|\/)(\.htaccess|\.user\.ini|php\.ini)$/i';
		$out     = array();
		$capped  = 0;
		$add     = static function ( $abs ) use ( &$out ) {
			$out[ self::rel( $abs ) ] = true;
		};
		// Single files: the root, wp-config.php (also one folder up) and wp-content's own files.
		$singles = array_merge(
			(array) glob( $root . '/*.php' ),
			(array) glob( $content . '/*.php' ),
			array( $root . '/.htaccess', $root . '/.user.ini', $root . '/php.ini', dirname( $root ) . '/wp-config.php', $content . '/.htaccess' )
		);
		foreach ( $singles as $f ) {
			if ( is_file( $f ) && ( dirname( $f ) !== dirname( $root ) || ! is_file( $root . '/wp-config.php' ) ) ) {
				$add( wp_normalize_path( $f ) );
			}
		}
		$trees = array(
			array( $root . '/wp-admin', $code ),
			array( $root . '/' . WPINC, $code ),
			array( wp_normalize_path( WP_PLUGIN_DIR ), $code ),
			array( wp_normalize_path( WPMU_PLUGIN_DIR ), $code ),
			array( wp_normalize_path( get_theme_root() ), $code ),
			array( $uploads, $upcode ),
		);
		foreach ( $trees as $tree ) {
			if ( ! is_dir( $tree[0] ) ) {
				continue;
			}
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tree[0], FilesystemIterator::SKIP_DOTS ) );
			foreach ( $it as $f ) {
				$path = wp_normalize_path( $f->getPathname() );
				if ( ! $f->isFile() || $f->getSize() > 5 * MB_IN_BYTES || ! preg_match( $tree[1], $path ) || self::skipped( dirname( $path ) ) || 0 === strpos( $path, $work . '/' ) ) {
					continue;
				}
				$add( $path );
				if ( count( $out ) >= 150000 ) {
					$capped = 1;
					break 2;
				}
			}
		}
		$paths = array_keys( $out );
		if ( $roots ) {
			$paths = array_values(
				array_filter(
					$paths,
					static function ( $p ) use ( $roots ) {
						return self::under( $p, $roots );
					}
				)
			);
		}
		return array( $paths, $capped );
	}

	/**
	 * Whether a path is under one of the given prefixes ('@root' means the files in the WordPress folder).
	 *
	 * @param string $rel   Relative path.
	 * @param array  $roots Prefixes.
	 * @return bool
	 */
	private static function under( $rel, $roots ) {
		foreach ( $roots as $r ) {
			if ( '@root' === $r ? ( false === strpos( $rel, '/' ) && 'wp-config.php' !== $rel && '.htaccess' !== $rel && '.user.ini' !== $rel ) : 0 === strpos( $rel, $r ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The file holding the list of the current run.
	 *
	 * @return string
	 */
	private static function list_file() {
		return self::dir() . '/' . substr( wp_hash( 'trp-integrity-list' ), 0, 32 ) . '.list';
	}

	/*
	 * Runs.
	 */

	/**
	 * Start a check of every file.
	 */
	public static function start_check() {
		if ( ! self::active() ) {
			return;
		}
		$s = self::state();
		if ( 'running' === $s['status'] && time() - (int) $s['started'] < 6 * HOUR_IN_SECONDS ) {
			return;
		}
		self::begin( 'check', array() );
	}

	/**
	 * Start trusting updated folders.
	 */
	public static function start_accept() {
		$s = self::state();
		if ( 'running' === $s['status'] ) {
			// A check is running: it accepts the trusted folders itself; try again afterwards.
			wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS, 'trp_integrity_accept' );
			return;
		}
		$trusted = get_option( self::TRUSTED, array() );
		if ( ! is_array( $trusted ) || ! $trusted || ! $s['baseline'] ) {
			delete_option( self::TRUSTED );
			return;
		}
		delete_option( self::TRUSTED );
		self::begin( 'accept', array_keys( $trusted ) );
	}

	/**
	 * Begin a run.
	 *
	 * @param string $mode  check or accept.
	 * @param array  $roots Prefixes for accept runs.
	 */
	private static function begin( $mode, $roots ) {
		self::maybe_install();
		$list = self::collect( $roots );
		Transara_Cache::fs()->put_contents( self::list_file(), implode( "\n", $list[0] ) );
		$s           = self::state();
		$s['status'] = 'running';
		$s['mode']   = $mode;
		$s['roots']  = $roots;
		$s['run']    = max( time(), (int) $s['run'] + 1 );
		$s['offset'] = 0;
		$s['total']  = count( $list[0] );
		$s['capped'] = $list[1];
		$s['started'] = time();
		self::save( $s );
		self::work();
	}

	/**
	 * Trusted prefixes right now (after updates).
	 *
	 * @return array
	 */
	private static function trusted() {
		$t = get_option( self::TRUSTED, array() );
		return is_array( $t ) ? array_keys( $t ) : array();
	}

	/**
	 * Work through the list for about 20 seconds, then continue in the background.
	 */
	public static function work() {
		global $wpdb;
		$s = self::state();
		if ( 'running' !== $s['status'] ) {
			return;
		}
		$raw    = is_file( self::list_file() ) ? (string) Transara_Cache::fs()->get_contents( self::list_file() ) : '';
		$files  = '' === $raw ? array() : explode( "\n", $raw );
		$until  = microtime( true ) + 20;
		$table  = self::table();
		$accept = 'accept' === $s['mode'] || ! $s['baseline'];
		$trust  = self::trusted();
		$copies = Transara_Settings::on( 'trp_integrity_copies' );
		while ( $s['offset'] < count( $files ) && microtime( true ) < $until ) {
			$chunk = array_slice( $files, $s['offset'], self::BATCH );
			$ids   = array_map( 'md5', $chunk );
			$rows  = array();
			$found = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%s' ) ) . ')', $ids ), OBJECT_K ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table; placeholders built for each id.
			foreach ( (array) $found as $id => $row ) {
				$rows[ $id ] = $row;
			}
			foreach ( $chunk as $rel ) {
				$abs = self::abs( $rel );
				$id  = md5( $rel );
				$row = isset( $rows[ $id ] ) ? $rows[ $id ] : null;
				clearstatcache( true, $abs );
				if ( ! is_file( $abs ) ) {
					continue;
				}
				$size  = (int) filesize( $abs );
				$mtime = (int) filemtime( $abs );
				// Same size and date as last time: the fingerprint is not computed again.
				$hash = $row && (int) $row->cur_size === $size && (int) $row->cur_mtime === $mtime && '' !== $row->cur_hash ? $row->cur_hash : (string) md5_file( $abs );
				$cur  = array(
					'cur_size'  => $size,
					'cur_mtime' => $mtime,
					'cur_hash'  => $hash,
					'seen'      => (int) $s['run'],
				);
				if ( $accept || ( $trust && self::under( $rel, $trust ) ) ) {
					self::set_baseline( $rel, $row, $cur, $copies );
					continue;
				}
				if ( ! $row ) {
					$wpdb->insert( $table, array_merge( $cur, array( 'id' => $id, 'path' => $rel, 'status' => self::ADDED, 'changed' => time(), 'notified' => 0 ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
					continue;
				}
				if ( self::ADDED === (int) $row->status ) {
					$wpdb->update( $table, $cur, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
					continue;
				}
				$status = $hash === $row->hash ? self::OK : self::CHANGED;
				$upd    = array_merge( $cur, array( 'status' => $status ) );
				if ( self::CHANGED === $status && ( self::CHANGED !== (int) $row->status || $row->cur_hash !== $hash ) ) {
					$upd['changed']  = time();
					$upd['notified'] = 0;
				}
				$wpdb->update( $table, $upd, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			}
			$s['offset'] += count( $chunk );
			self::save( $s );
		}
		if ( $s['offset'] < count( $files ) ) {
			wp_schedule_single_event( time() + 5, 'trp_integrity_continue' );
			return;
		}
		self::finish( $s );
	}

	/**
	 * Record a file as the trusted version.
	 *
	 * @param string      $rel    Path.
	 * @param object|null $row    Stored row.
	 * @param array       $cur    Current values.
	 * @param bool        $copies Keep a copy.
	 */
	private static function set_baseline( $rel, $row, $cur, $copies ) {
		global $wpdb;
		$data = array_merge(
			$cur,
			array(
				'id'       => md5( $rel ),
				'path'     => $rel,
				'size'     => $cur['cur_size'],
				'mtime'    => $cur['cur_mtime'],
				'hash'     => $cur['cur_hash'],
				'status'   => self::OK,
				'notified' => 1,
			)
		);
		$wpdb->replace( self::table(), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		if ( $copies ) {
			self::keep_copy( self::abs( $rel ), $cur['cur_hash'] );
		}
	}

	/**
	 * Keep a compressed copy of a small PHP file.
	 *
	 * @param string $abs  File.
	 * @param string $hash Its md5.
	 */
	private static function keep_copy( $abs, $hash ) {
		if ( ! preg_match( '/\.(php\d?|phtml|inc)$|(^|\/)(\.htaccess|\.user\.ini)$/i', $abs ) || filesize( $abs ) > self::COPY_MAX || ! function_exists( 'gzencode' ) ) {
			return;
		}
		$file = self::dir() . '/copies/' . $hash . '.gz';
		if ( ! is_file( $file ) ) {
			$code = Transara_Cache::fs()->get_contents( $abs );
			if ( false !== $code && md5( $code ) === $hash ) {
				Transara_Cache::fs()->put_contents( $file, (string) gzencode( $code, 6 ) );
			}
		}
	}

	/**
	 * The kept copy of a version.
	 *
	 * @param string $hash md5.
	 * @return string|null
	 */
	public static function copy( $hash ) {
		$file = self::dir( false ) . '/copies/' . preg_replace( '/[^a-f0-9]/', '', $hash ) . '.gz';
		if ( '' === $hash || ! is_file( $file ) || ! function_exists( 'gzdecode' ) ) {
			return null;
		}
		$code = gzdecode( (string) Transara_Cache::fs()->get_contents( $file ) );
		return false === $code ? null : $code;
	}

	/**
	 * End of a run: deleted files, clean-up and the alert.
	 *
	 * @param array $s State.
	 */
	private static function finish( $s ) {
		global $wpdb;
		$table = self::table();
		$run   = (int) $s['run'];
		if ( 'accept' === $s['mode'] ) {
			// Files the update removed.
			foreach ( $s['roots'] as $r ) {
				if ( '@root' === $r ) {
					continue;
				}
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE seen < %d AND path LIKE %s", $run, $wpdb->esc_like( $r ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
			}
		} elseif ( ! $s['capped'] ) {
			$trust = self::trusted();
			if ( ! $s['baseline'] ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE seen < %d", $run ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
			} else {
				$gone = $wpdb->get_results( $wpdb->prepare( "SELECT id, path, status FROM {$table} WHERE seen < %d", $run ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
				foreach ( (array) $gone as $g ) {
					if ( self::ADDED === (int) $g->status || ( $trust && self::under( $g->path, $trust ) ) ) {
						$wpdb->delete( $table, array( 'id' => $g->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
					} elseif ( self::DELETED !== (int) $g->status ) {
						$wpdb->update( $table, array( 'status' => self::DELETED, 'changed' => time(), 'notified' => 0 ), array( 'id' => $g->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
					}
				}
			}
		}
		$first         = ! $s['baseline'];
		$s['status']   = 'idle';
		$s['finished'] = time();
		$s['baseline'] = 1;
		$s['counts']   = self::counts();
		self::save( $s );
		wp_delete_file( self::list_file() );
		self::collect_garbage();
		if ( 'check' === $s['mode'] ) {
			Transara_Activity::log( 'scan', __( 'File check', 'transara-pro' ), $first ? __( 'Fingerprints recorded', 'transara-pro' ) : sprintf( /* translators: 1: added, 2: changed, 3: deleted */ __( '%1$d added, %2$d changed, %3$d deleted', 'transara-pro' ), $s['counts'][ self::ADDED ], $s['counts'][ self::CHANGED ], $s['counts'][ self::DELETED ] ) );
			if ( ! $first ) {
				self::alert();
			}
		}
	}

	/**
	 * Number of files per status.
	 *
	 * @return array
	 */
	public static function counts() {
		global $wpdb;
		$table = self::table();
		$out   = array(
			self::OK      => 0,
			self::ADDED   => 0,
			self::CHANGED => 0,
			self::DELETED => 0,
		);
		foreach ( (array) $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status" ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, no input.
			$out[ (int) $r->status ] = (int) $r->n;
		}
		return $out;
	}

	/**
	 * Delete copies no fingerprint uses any more.
	 */
	private static function collect_garbage() {
		global $wpdb;
		$dir = self::dir( false );
		if ( '' === $dir || ! is_dir( $dir . '/copies' ) ) {
			return;
		}
		$table = self::table();
		$used  = array_flip( array_filter( array_map( 'strval', (array) $wpdb->get_col( "SELECT DISTINCT hash FROM {$table}" ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, no input.
		foreach ( (array) glob( $dir . '/copies/*.gz' ) as $file ) {
			if ( ! isset( $used[ basename( $file, '.gz' ) ] ) ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Send the list of changes not reported yet.
	 */
	private static function alert() {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT id, path, status FROM {$table} WHERE status > 0 AND notified = 0 ORDER BY status, path LIMIT 500" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, no input.
		if ( ! $rows ) {
			return;
		}
		$names = self::labels();
		$lines = array( __( 'These files changed on your site and no update explains it. If you did not change them, check them now.', 'transara-pro' ) );
		foreach ( array_slice( $rows, 0, 40 ) as $r ) {
			$lines[] = '- ' . $names[ (int) $r->status ] . ': ' . $r->path;
		}
		if ( count( $rows ) > 40 ) {
			/* translators: %d: number */
			$lines[] = sprintf( __( '…and %d more.', 'transara-pro' ), count( $rows ) - 40 );
		}
		$lines[] = __( 'Review and accept them in Transara › Repair:', 'transara-pro' ) . ' ' . admin_url( 'admin.php?page=transara-repair#trp-file-changes' );
		Transara_Alerts::send(
			'file_changes',
			/* translators: %d: number */
			sprintf( _n( '%d file changed', '%d files changed', count( $rows ), 'transara-pro' ), count( $rows ) ),
			$lines,
			array(
				'files' => array_map(
					static function ( $r ) {
						return array(
							'path'   => $r->path,
							'status' => (int) $r->status,
						);
					},
					$rows
				),
			)
		);
		$wpdb->query( "UPDATE {$table} SET notified = 1 WHERE status > 0 AND notified = 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, no input.
	}

	/**
	 * Status names.
	 *
	 * @return array
	 */
	public static function labels() {
		return array(
			self::OK      => __( 'Unchanged', 'transara-pro' ),
			self::ADDED   => __( 'Added', 'transara-pro' ),
			self::CHANGED => __( 'Changed', 'transara-pro' ),
			self::DELETED => __( 'Deleted', 'transara-pro' ),
		);
	}

	/**
	 * The free scan also reports changed and new files; while file change alerts are on, those lines are
	 * left out of its alert so the same change is not reported twice.
	 *
	 * @param array $alert Alert.
	 * @return array|false
	 */
	public static function dedupe_scan_alert( $alert ) {
		if ( ! is_array( $alert ) || 'scan' !== $alert['event'] || empty( $alert['data']['findings'] ) || ! self::active() || ! self::state()['baseline'] ) {
			return $alert;
		}
		$keep = array();
		foreach ( (array) $alert['data']['findings'] as $f ) {
			if ( ! in_array( isset( $f['type'] ) ? $f['type'] : '', array( 'file_changed', 'file_added' ), true ) ) {
				$keep[] = $f;
			}
		}
		if ( count( $keep ) === count( $alert['data']['findings'] ) ) {
			return $alert;
		}
		if ( ! $keep ) {
			return false;
		}
		$lines = array( $alert['lines'][0] );
		foreach ( array_slice( $keep, 0, 15 ) as $f ) {
			$lines[] = '- ' . $f['item'] . ': ' . $f['message'];
		}
		$alert['lines']            = $lines;
		$alert['data']['findings'] = $keep;
		/* translators: %d: number */
		$alert['subject'] = sprintf( _n( 'Security scan: %d new finding', 'Security scan: %d new findings', count( $keep ), 'transara-pro' ), count( $keep ) );
		return $alert;
	}

	/*
	 * Updates.
	 */

	/**
	 * Trust folders changed by an update or install.
	 *
	 * @param array $roots Prefixes.
	 */
	public static function trust( $roots ) {
		$t = get_option( self::TRUSTED, array() );
		$t = is_array( $t ) ? $t : array();
		foreach ( $roots as $r ) {
			$t[ $r ] = time();
		}
		update_option( self::TRUSTED, $t, false );
		if ( ! wp_next_scheduled( 'trp_integrity_accept' ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'trp_integrity_accept' );
		}
	}

	/**
	 * After a WordPress, plugin or theme update.
	 *
	 * @param WP_Upgrader $upgrader Upgrader.
	 * @param array       $extra    Details.
	 */
	public static function after_update( $upgrader, $extra ) {
		$type  = isset( $extra['type'] ) ? $extra['type'] : '';
		$roots = array();
		if ( 'core' === $type ) {
			$roots = array( 'wp-admin/', WPINC . '/', '@root' );
		} elseif ( 'plugin' === $type ) {
			$list = isset( $extra['plugins'] ) ? (array) $extra['plugins'] : ( isset( $extra['plugin'] ) ? array( $extra['plugin'] ) : array() );
			foreach ( $list as $file ) {
				$roots[] = false === strpos( $file, '/' ) ? self::rel( WP_PLUGIN_DIR . '/' . $file ) : self::rel( WP_PLUGIN_DIR . '/' . dirname( $file ) ) . '/';
			}
		} elseif ( 'theme' === $type ) {
			$list = isset( $extra['themes'] ) ? (array) $extra['themes'] : ( isset( $extra['theme'] ) ? array( $extra['theme'] ) : array() );
			foreach ( $list as $slug ) {
				$roots[] = self::rel( get_theme_root( $slug ) . '/' . $slug ) . '/';
			}
		}
		// New installs: the folder the files went to.
		if ( is_object( $upgrader ) && isset( $upgrader->result ) && is_array( $upgrader->result ) && ! empty( $upgrader->result['destination'] ) && in_array( $type, array( 'plugin', 'theme' ), true ) ) {
			$roots[] = trailingslashit( self::rel( $upgrader->result['destination'] ) );
		}
		$roots = array_unique( array_filter( $roots ) );
		if ( $roots ) {
			self::trust( $roots );
		}
	}

	/**
	 * A plugin was deleted.
	 *
	 * @param string $file    Plugin file.
	 * @param bool   $deleted Whether it worked.
	 */
	public static function after_plugin_delete( $file, $deleted ) {
		if ( $deleted ) {
			self::trust( array( false === strpos( $file, '/' ) ? self::rel( WP_PLUGIN_DIR . '/' . $file ) : self::rel( WP_PLUGIN_DIR . '/' . dirname( $file ) ) . '/' ) );
		}
	}

	/**
	 * A theme was deleted.
	 *
	 * @param string $slug    Theme.
	 * @param bool   $deleted Whether it worked.
	 */
	public static function after_theme_delete( $slug, $deleted ) {
		if ( $deleted ) {
			self::trust( array( self::rel( get_theme_root() . '/' . $slug ) . '/' ) );
		}
	}

	/*
	 * Admin.
	 */

	/**
	 * Stop unless allowed.
	 *
	 * @param string $action Nonce action.
	 */
	private static function check( $action ) {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Check now.
	 */
	public static function handle_check() {
		self::check( 'trp_integrity_check' );
		self::begin( 'check', array() );
		$s = self::state();
		Transara_Admin::flash( 'idle' === $s['status'] ? __( 'Files checked.', 'transara-pro' ) : __( 'The check continues in the background. Reload this screen in a minute.', 'transara-pro' ) );
		Transara_Admin::back( 'transara-repair' );
	}

	/**
	 * Accept one file as it is now.
	 *
	 * @param string $id Row id.
	 * @return bool
	 */
	public static function accept( $id ) {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %s", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		if ( ! $row ) {
			return false;
		}
		$abs = self::abs( $row->path );
		if ( self::DELETED === (int) $row->status || ! is_file( $abs ) ) {
			$wpdb->delete( $table, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		} else {
			clearstatcache( true, $abs );
			self::set_baseline(
				$row->path,
				$row,
				array(
					'cur_size'  => (int) filesize( $abs ),
					'cur_mtime' => (int) filemtime( $abs ),
					'cur_hash'  => (string) md5_file( $abs ),
					'seen'      => (int) $row->seen,
				),
				Transara_Settings::on( 'trp_integrity_copies' )
			);
		}
		Transara_Activity::log( 'scan', $row->path, __( 'File change accepted', 'transara-pro' ) );
		return true;
	}

	/**
	 * Accept one file.
	 */
	public static function handle_accept() {
		self::check( 'trp_integrity_accept' );
		$id = isset( $_GET['id'] ) ? preg_replace( '/[^a-f0-9]/', '', sanitize_key( wp_unslash( $_GET['id'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in check().
		Transara_Admin::flash( self::accept( (string) $id ) ? __( 'Accepted. This version of the file is now trusted.', 'transara-pro' ) : __( 'This file is no longer in the list.', 'transara-pro' ) );
		Transara_Admin::back( 'transara-repair' );
	}

	/**
	 * Accept every change.
	 */
	public static function handle_accept_all() {
		global $wpdb;
		self::check( 'trp_integrity_accept_all' );
		$table = self::table();
		$ids   = (array) $wpdb->get_col( "SELECT id FROM {$table} WHERE status > 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, no input.
		foreach ( $ids as $id ) {
			self::accept( $id );
		}
		$s           = self::state();
		$s['counts'] = self::counts();
		self::save( $s );
		/* translators: %d: number */
		Transara_Admin::flash( sprintf( _n( '%d change accepted.', '%d changes accepted.', count( $ids ), 'transara-pro' ), count( $ids ) ) );
		Transara_Admin::back( 'transara-repair' );
	}

	/**
	 * Card on the Repair screen.
	 */
	public static function card() {
		global $wpdb;
		$s = self::state();
		echo '<section class="transara-card" id="trp-file-changes"><h2>' . esc_html__( 'File changes', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'trp_integrity_check', __( 'Check now', 'transara-pro' ), 'secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		if ( ! self::active() ) {
			echo '<p>' . esc_html__( 'File change alerts are off. Turn them on in Transara › Security.', 'transara-pro' ) . '</p>';
		}
		if ( 'running' === $s['status'] ) {
			/* translators: 1: done, 2: total */
			echo '<p class="transara-warn">' . esc_html( sprintf( __( 'Checking files: %1$d of %2$d… Reload in a minute.', 'transara-pro' ), (int) $s['offset'], (int) $s['total'] ) ) . '</p>';
		}
		if ( ! $s['baseline'] ) {
			echo '<p>' . esc_html__( 'No fingerprints yet. The first check records how your files look now; later checks report what changed.', 'transara-pro' ) . '</p></section>';
			return;
		}
		$c = self::counts();
		/* translators: 1: time ago, 2: files */
		echo '<p class="transara-card__lead">' . esc_html( sprintf( __( 'Last check %1$s ago. %2$s files are watched.', 'transara-pro' ), human_time_diff( (int) $s['finished'] ), number_format_i18n( array_sum( $c ) ) ) ) . ( $s['capped'] ? ' ' . esc_html__( 'Your site has very many files, so some were left out.', 'transara-pro' ) : '' ) . '</p>';
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT id, path, status, changed, hash, cur_size FROM {$table} WHERE status > 0 ORDER BY changed DESC, path LIMIT 300" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, no input.
		if ( ! $rows ) {
			echo '<p><span class="transara-pill is-ok">' . esc_html__( 'No unexpected changes', 'transara-pro' ) . '</span></p></section>';
			return;
		}
		$names = self::labels();
		echo '<p>' . Transara_Admin::action_button( 'trp_integrity_accept_all', __( 'Accept all', 'transara-pro' ), 'secondary' ) . ' <span class="description">' . esc_html__( 'Accept only changes you or someone you trust made.', 'transara-pro' ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Change', 'transara-pro' ) . '</th><th>' . esc_html__( 'File', 'transara-pro' ) . '</th><th>' . esc_html__( 'Noticed', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$st  = (int) $r->status;
			$cls = self::CHANGED === $st ? 'is-warn' : ( self::ADDED === $st ? 'is-bad' : '' );
			echo '<tr><td><span class="transara-pill ' . esc_attr( $cls ) . '">' . esc_html( $names[ $st ] ) . '</span></td><td><code>' . esc_html( $r->path ) . '</code></td><td>' . esc_html( $r->changed ? human_time_diff( (int) $r->changed ) : '' ) . '</td><td>';
			echo TRP_Cleanup::link( 'trp_integrity_accept', __( 'Accept', 'transara-pro' ), array( 'id' => $r->id ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link().
			if ( self::can_diff( $r ) ) {
				echo '<a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=transara-repair&view=diff&id=' . $r->id ) ) . '">' . esc_html__( 'View changes', 'transara-pro' ) . '</a>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	/**
	 * Whether the change can be shown line by line.
	 *
	 * @param object $r Row.
	 * @return bool
	 */
	private static function can_diff( $r ) {
		$text = preg_match( '/\.(php\d?|phtml|inc|js|html?|htaccess|ini|svg)$/i', $r->path );
		if ( ! $text || (int) $r->cur_size > self::COPY_MAX ) {
			return false;
		}
		if ( self::ADDED === (int) $r->status ) {
			return true;
		}
		$dir = self::dir( false );
		return '' !== $dir && is_file( $dir . '/copies/' . $r->hash . '.gz' );
	}

	/**
	 * Line-by-line view of a change.
	 */
	public static function diff_view() {
		global $wpdb;
		$id    = isset( $_GET['id'] ) ? preg_replace( '/[^a-f0-9]/', '', sanitize_key( wp_unslash( $_GET['id'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view, the screen checks the capability.
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %s", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		echo '<section class="transara-card">';
		if ( ! $row || ! self::can_diff( $row ) ) {
			echo '<p>' . esc_html__( 'No comparison is available for this file.', 'transara-pro' ) . '</p></section>';
			return;
		}
		$abs    = self::abs( $row->path );
		$before = self::ADDED === (int) $row->status ? '' : (string) self::copy( $row->hash );
		$now    = is_file( $abs ) && filesize( $abs ) <= self::COPY_MAX ? (string) Transara_Cache::fs()->get_contents( $abs ) : '';
		echo '<h2><code>' . esc_html( $row->path ) . '</code></h2>';
		$diff = wp_text_diff(
			$before,
			$now,
			array(
				'title_left'  => __( 'Trusted version', 'transara-pro' ),
				'title_right' => __( 'Now', 'transara-pro' ),
			)
		);
		echo $diff ? wp_kses_post( $diff ) : '<p>' . esc_html__( 'The content is the same.', 'transara-pro' ) . '</p>';
		echo '<p>' . TRP_Cleanup::link( 'trp_integrity_accept', __( 'Accept this version', 'transara-pro' ), array( 'id' => $row->id ), '', 'button button-primary' ) . '</p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link().
	}
}
