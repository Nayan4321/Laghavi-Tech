<?php
/**
 * Backups: the database and the site's files are saved in small steps (so big sites don't time out)
 * to a protected folder, copied to an off-site destination (S3-compatible storage, Dropbox, Google
 * Drive or FTP) and can be restored with one click.
 *
 * A backup is a database archive (backup-…-db.zip: database.sql and manifest.json) and one or more
 * file archives (backup-…-files-N.zip, paths starting with wp-content/ or core/).
 *
 * The database is restored into temporary tables first, which replace the live tables in one quick
 * step at the end, so the site keeps working while a big database is read in. A safety copy of the
 * current database is saved before anything is changed.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.WP.AlternativeFunctions -- Backups stream big files in parts; WP_Filesystem cannot append, seek or stream.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are plain text, escaped where they are shown (esc_html in notices and wp_die).
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- A database backup reads and writes whole tables directly.

/**
 * Backups.
 */
class TRP_Backups {

	const OPTION = 'trp_backups';
	const LIST   = 'trp_backups_list';
	const JOB    = 'trp_backup_job';
	const LOCK   = 'trp_backup_lock';
	const DIR    = 'trp_backups_dir';
	const PAGE   = 'transara-backups';

	/**
	 * Raw size of one files archive before a new one is started.
	 */
	const PART_BYTES = 209715200;

	/**
	 * Size of one upload or download request.
	 */
	const CHUNK = 16777216;

	/**
	 * Settings that hold keys or passwords (never shown again on the screen).
	 *
	 * @var string[]
	 */
	private static $secrets = array( 's3_secret', 'dbx_secret', 'dbx_refresh', 'dbx_token', 'gd_secret', 'gd_refresh', 'ftp_pass' );

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_admin_pages', array( __CLASS__, 'pages' ) );
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- Monthly.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_trp_backups_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_trp_backup_now', array( __CLASS__, 'handle_now' ) );
		add_action( 'admin_post_trp_backup_cancel', array( __CLASS__, 'handle_cancel' ) );
		add_action( 'admin_post_trp_backup_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_trp_backup_restore', array( __CLASS__, 'handle_restore' ) );
		add_action( 'admin_post_trp_backup_download', array( __CLASS__, 'handle_download' ) );
		add_action( 'admin_post', array( __CLASS__, 'handle_google_return' ) );
		add_action( 'wp_ajax_trp_backup_status', array( __CLASS__, 'ajax_status' ) );
		add_action( 'wp_ajax_trp_backup_tick', array( __CLASS__, 'ajax_tick' ) );
		add_action( 'wp_ajax_nopriv_trp_backup_tick', array( __CLASS__, 'ajax_tick' ) );
		add_action( 'trp_backup_step', array( __CLASS__, 'cron_step' ) );
		add_action( 'trp_backup_cron', array( __CLASS__, 'scheduled' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maintenance' ), 0 );
		add_action( 'transara_dashboard_cards', array( __CLASS__, 'dashboard_card' ) );
	}

	/**
	 * Clear scheduled tasks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'trp_backup_cron' );
		wp_unschedule_hook( 'trp_backup_step' );
	}

	/**
	 * Remove settings and the backups kept on this server (off-site copies stay where they are).
	 */
	public static function uninstall() {
		self::deactivate();
		$name = get_option( self::DIR );
		if ( is_string( $name ) && preg_match( '/^transara-backups-[a-z0-9]+$/', $name ) && is_dir( WP_CONTENT_DIR . '/' . $name ) ) {
			self::remove_dir( WP_CONTENT_DIR . '/' . $name );
		}
		foreach ( array( self::OPTION, self::LIST, self::JOB, self::LOCK, self::DIR ) as $option ) {
			delete_option( $option );
		}
		delete_transient( 'trp_dbx_token' );
		delete_transient( 'trp_gd_token' );
	}

	/**
	 * Delete the backup folder and everything in it (only Transara's own folder).
	 *
	 * @param string $dir Folder.
	 */
	private static function remove_dir( $dir ) {
		if ( ! preg_match( '#/transara-backups-[a-z0-9]+$#', wp_normalize_path( $dir ) ) || is_link( $dir ) ) {
			return;
		}
		foreach ( (array) scandir( $dir ) as $name ) {
			if ( '.' === $name || '..' === $name ) {
				continue;
			}
			// The folder only holds files (archives, work files and guard files).
			if ( is_file( $dir . '/' . $name ) || is_link( $dir . '/' . $name ) ) {
				wp_delete_file( $dir . '/' . $name );
			}
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Left in place if not empty.
	}

	/*
	 * Settings and stored data.
	 */

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	private static function defaults() {
		return array(
			'schedule'    => 'off',
			'keep'        => 5,
			'files'       => 1,
			'core'        => 0,
			'dest'        => 'local',
			'keep_local'  => 1,
			's3_endpoint' => '',
			's3_region'   => 'us-east-1',
			's3_bucket'   => '',
			's3_key'      => '',
			's3_secret'   => '',
			's3_path'     => 'transara-backups',
			'dbx_key'     => '',
			'dbx_secret'  => '',
			'dbx_refresh' => '',
			'dbx_token'   => '',
			'dbx_path'    => '/transara-backups',
			'gd_client'   => '',
			'gd_secret'   => '',
			'gd_refresh'  => '',
			'gd_folder'   => '',
			'ftp_host'    => '',
			'ftp_port'    => 21,
			'ftp_user'    => '',
			'ftp_pass'    => '',
			'ftp_path'    => '/transara-backups',
			'ftp_ssl'     => 0,
			'ftp_passive' => 1,
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION );
		return array_merge( self::defaults(), is_array( $s ) ? $s : array() );
	}

	/**
	 * Save settings (keeps the others).
	 *
	 * @param array $values Values.
	 */
	private static function save_settings( $values ) {
		update_option( self::OPTION, array_merge( self::settings(), $values ), false );
	}

	/**
	 * Destinations.
	 *
	 * @return array
	 */
	private static function destinations() {
		return array(
			'local'   => __( 'Only on this server', 'transara-pro' ),
			's3'      => __( 'Amazon S3 or S3-compatible storage (Backblaze B2, Wasabi, Cloudflare R2, DigitalOcean Spaces…)', 'transara-pro' ),
			'dropbox' => __( 'Dropbox', 'transara-pro' ),
			'gdrive'  => __( 'Google Drive', 'transara-pro' ),
			'ftp'     => __( 'FTP or FTPS server', 'transara-pro' ),
		);
	}

	/**
	 * Short destination name.
	 *
	 * @param string $dest Destination.
	 * @return string
	 */
	private static function dest_name( $dest ) {
		$names = array(
			'local'   => __( 'This server', 'transara-pro' ),
			's3'      => __( 'S3 storage', 'transara-pro' ),
			'dropbox' => __( 'Dropbox', 'transara-pro' ),
			'gdrive'  => __( 'Google Drive', 'transara-pro' ),
			'ftp'     => __( 'FTP', 'transara-pro' ),
		);
		return isset( $names[ $dest ] ) ? $names[ $dest ] : $dest;
	}

	/**
	 * Saved backups, newest first: id => entry.
	 *
	 * @return array
	 */
	public static function entries() {
		$list = get_option( self::LIST );
		$list = is_array( $list ) ? $list : array();
		uasort(
			$list,
			static function ( $a, $b ) {
				return (int) $b['time'] - (int) $a['time'];
			}
		);
		return $list;
	}

	/**
	 * Save the list of backups.
	 *
	 * @param array $list Entries.
	 */
	private static function save_entries( $list ) {
		update_option( self::LIST, $list, false );
	}

	/**
	 * The folder backups are kept in (made on first use, closed to the web).
	 *
	 * @return string
	 * @throws Exception When the folder cannot be made.
	 */
	public static function dir() {
		$name = get_option( self::DIR );
		if ( ! is_string( $name ) || ! preg_match( '/^transara-backups-[a-z0-9]{12}$/', $name ) ) {
			$name = 'transara-backups-' . strtolower( wp_generate_password( 12, false ) );
			update_option( self::DIR, $name, false );
		}
		$dir = WP_CONTENT_DIR . '/' . $name;
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			throw new Exception( __( 'The backup folder could not be made in wp-content. Check that the folder can be written to.', 'transara-pro' ) );
		}
		$guards = array(
			'.htaccess'  => "# Transara: backups are never served to visitors.\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n",
			'index.php'  => "<?php // Silence is golden.\n",
			'index.html' => '',
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
		);
		foreach ( $guards as $file => $body ) {
			if ( ! is_file( $dir . '/' . $file ) ) {
				file_put_contents( $dir . '/' . $file, $body ); // phpcs:ignore PluginCheck.CodeAnalysis.WriteFile.PluginDirectoryWrite -- Writes the guard files of the backup folder in wp-content, not a plugin folder.
			}
		}
		return $dir;
	}

	/**
	 * The current or last job.
	 *
	 * @return array
	 */
	public static function job() {
		$job = get_option( self::JOB );
		return is_array( $job ) ? $job : array();
	}

	/**
	 * Whether a backup or restore is running.
	 *
	 * @return bool
	 */
	public static function running() {
		$job = self::job();
		return isset( $job['status'] ) && 'running' === $job['status'];
	}

	/**
	 * Save the job.
	 *
	 * @param array $job Job.
	 */
	private static function save_job( $job ) {
		$job['updated'] = time();
		update_option( self::JOB, $job, false );
	}

	/*
	 * Schedule.
	 */

	/**
	 * Monthly schedule.
	 *
	 * @param array $schedules Schedules.
	 * @return array
	 */
	public static function schedules( $schedules ) {
		$schedules['trp_monthly'] = array(
			'interval' => 30 * DAY_IN_SECONDS,
			'display'  => __( 'Once a month', 'transara-pro' ),
		);
		return $schedules;
	}

	/**
	 * Schedule the automatic backups (at 3 in the morning, site time).
	 *
	 * @param string $schedule off, daily, weekly or monthly.
	 */
	private static function reschedule( $schedule ) {
		wp_clear_scheduled_hook( 'trp_backup_cron' );
		$map = array(
			'daily'   => 'daily',
			'weekly'  => 'weekly',
			'monthly' => 'trp_monthly',
		);
		if ( ! isset( $map[ $schedule ] ) ) {
			return;
		}
		$next = new DateTime( 'tomorrow 03:00', wp_timezone() );
		wp_schedule_event( $next->getTimestamp(), $map[ $schedule ], 'trp_backup_cron' );
	}

	/**
	 * Scheduled backup.
	 */
	public static function scheduled() {
		if ( 'off' === self::settings()['schedule'] ) {
			wp_clear_scheduled_hook( 'trp_backup_cron' );
			return;
		}
		if ( ! self::running() ) {
			self::start_backup( false );
		}
	}

	/*
	 * Running jobs in steps.
	 */

	/**
	 * Start a backup.
	 *
	 * @param bool $manual Started by a person.
	 * @return bool
	 */
	public static function start_backup( $manual = true ) {
		if ( self::running() ) {
			return false;
		}
		$s  = self::settings();
		$id = 'backup-' . gmdate( 'Ymd-His' ) . '-' . strtolower( wp_generate_password( 6, false ) );
		$job = array(
			'type'    => 'backup',
			'id'      => $id,
			'token'   => wp_generate_password( 32, false ),
			'manual'  => $manual,
			'started' => time(),
			'status'  => 'running',
			'steps'   => $s['files'] ? array( 'db', 'db_zip', 'list', 'zip', 'upload', 'finish' ) : array( 'db', 'db_zip', 'upload', 'finish' ),
			'step'    => 0,
			'files'   => (int) $s['files'],
			'core'    => (int) $s['core'],
			'dest'    => $s['dest'],
			'parts'   => array(),
			'message' => '',
			'tries'   => 0,
		);
		self::save_job( $job );
		self::next( $job );
		return true;
	}

	/**
	 * Start a restore.
	 *
	 * @param string $id Backup.
	 * @return string '' when started, or the reason it cannot start.
	 */
	public static function start_restore( $id ) {
		if ( self::running() ) {
			return __( 'A backup or restore is already running.', 'transara-pro' );
		}
		$list = self::entries();
		if ( ! isset( $list[ $id ] ) ) {
			return __( 'That backup was not found.', 'transara-pro' );
		}
		$job = array(
			'type'    => 'restore',
			'id'      => $id,
			'token'   => wp_generate_password( 32, false ),
			'manual'  => true,
			'started' => time(),
			'status'  => 'running',
			'steps'   => array( 'download', 'safety', 'safety_zip', 'unzip_db', 'files', 'import', 'swap', 'finish' ),
			'step'    => 0,
			'entry'   => $list[ $id ],
			'message' => '',
			'tries'   => 0,
		);
		self::save_job( $job );
		self::next( $job );
		return '';
	}

	/**
	 * Ask for the next step: a request back to this site right away, with wp-cron as a fallback.
	 *
	 * @param array $job Job.
	 */
	private static function next( $job ) {
		wp_unschedule_hook( 'trp_backup_step' );
		wp_schedule_single_event( time() + 60, 'trp_backup_step', array( (string) microtime( true ) ) );
		wp_remote_post(
			admin_url( 'admin-ajax.php' ),
			array(
				'timeout'   => 0.01,
				'blocking'  => false,
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter for requests to this site.
				'body'      => array(
					'action' => 'trp_backup_tick',
					'key'    => $job['token'],
				),
			)
		);
	}

	/**
	 * Request back to this site.
	 */
	public static function ajax_tick() {
		$job = self::job();
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked against the job's secret key.
		if ( empty( $job['token'] ) || '' === $key || ! hash_equals( (string) $job['token'], $key ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		ignore_user_abort( true );
		self::tick();
		wp_die( '', '', array( 'response' => 200 ) );
	}

	/**
	 * Wp-cron fallback.
	 */
	public static function cron_step() {
		self::tick();
	}

	/**
	 * Seconds one request may work.
	 *
	 * @return int
	 */
	private static function budget() {
		$max = (int) ini_get( 'max_execution_time' );
		return $max > 0 ? max( 5, min( 20, (int) ( $max / 2 ) ) ) : 20;
	}

	/**
	 * Work on the running job for a while.
	 *
	 * @param int $seconds Time to work (default: half the PHP time limit, at most 20 seconds).
	 * @return array The job.
	 */
	public static function tick( $seconds = 0 ) {
		$job = self::job();
		if ( empty( $job['status'] ) || 'running' !== $job['status'] ) {
			return $job;
		}
		// One request at a time.
		if ( ! add_option( self::LOCK, time(), '', false ) ) {
			if ( (int) get_option( self::LOCK ) > time() - 180 ) {
				return $job;
			}
			delete_option( self::LOCK );
			if ( ! add_option( self::LOCK, time(), '', false ) ) {
				return $job;
			}
		}
		if ( function_exists( 'set_time_limit' ) && false === strpos( (string) ini_get( 'disable_functions' ), 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- Each step is kept short, this is a safety margin.
		}
		wp_raise_memory_limit( 'admin' );
		$deadline = time() + ( $seconds > 0 ? $seconds : self::budget() );
		// A request that died (time or memory limit) is tried again a few times, then the job stops.
		++$job['tries'];
		if ( $job['tries'] > 6 ) {
			self::fail( $job, __( 'The server stopped the work several times in a row (time or memory limit).', 'transara-pro' ) );
			delete_option( self::LOCK );
			return self::job();
		}
		self::save_job( $job );
		try {
			while ( 'running' === $job['status'] && time() < $deadline ) {
				$step = $job['steps'][ $job['step'] ];
				$done = call_user_func_array( array( __CLASS__, 'step_' . $step ), array( &$job, $deadline ) );
				if ( $done ) {
					++$job['step'];
					if ( $job['step'] >= count( $job['steps'] ) ) {
						$job['status']   = 'done';
						$job['finished'] = time();
					}
				}
				$job['tries'] = 0;
			}
		} catch ( Exception $e ) {
			self::fail( $job, $e->getMessage() );
			delete_option( self::LOCK );
			return self::job();
		}
		self::save_job( $job );
		delete_option( self::LOCK );
		if ( 'running' === $job['status'] ) {
			self::next( $job );
		} else {
			wp_unschedule_hook( 'trp_backup_step' );
		}
		return $job;
	}

	/**
	 * Stop a job with an error, clean up and send an alert.
	 *
	 * @param array  $job    Job.
	 * @param string $reason Why.
	 */
	private static function fail( $job, $reason ) {
		$job['status']   = 'failed';
		$job['message']  = $reason;
		$job['finished'] = time();
		self::cleanup( $job );
		self::save_job( $job );
		wp_unschedule_hook( 'trp_backup_step' );
		if ( 'cancelled' === $reason || ! class_exists( 'Transara_Alerts' ) ) {
			return;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		Transara_Alerts::send(
			'restore' === $job['type'] ? 'restore_failed' : 'backup_failed',
			/* translators: %s: site name. */
			sprintf( 'restore' === $job['type'] ? __( 'Restore failed on %s', 'transara-pro' ) : __( 'Backup failed on %s', 'transara-pro' ), $site ),
			array(
				'restore' === $job['type'] ? __( 'Restoring a backup did not finish.', 'transara-pro' ) : __( 'A backup of your site did not finish.', 'transara-pro' ),
				/* translators: %s: reason. */
				sprintf( __( 'Reason: %s', 'transara-pro' ), $reason ),
				admin_url( 'admin.php?page=' . self::PAGE ),
			),
			array(
				'backup' => $job['id'],
				'reason' => $reason,
			),
			'restore' === $job['type']
		);
	}

	/**
	 * Remove a job's work files (and, for a failed backup, its unfinished archives).
	 *
	 * @param array $job Job.
	 */
	private static function cleanup( $job ) {
		try {
			$dir = self::dir();
		} catch ( Exception $e ) {
			return;
		}
		$id = isset( $job['id'] ) ? (string) $job['id'] : '';
		if ( '' === $id || ! preg_match( '/^[a-z0-9\-]+$/', $id ) ) {
			return;
		}
		foreach ( (array) glob( $dir . '/' . $id . '-*' ) as $file ) {
			$base = basename( (string) $file );
			$work = (bool) preg_match( '/\.(sql|txt|json|tmp|part)$/', $base );
			if ( $work || ( 'backup' === $job['type'] && 'done' !== $job['status'] ) ) {
				wp_delete_file( $file );
			}
		}
		if ( 'restore' === $job['type'] ) {
			if ( ! empty( $job['safety']['id'] ) && 'done' !== $job['status'] && empty( $job['safety_done'] ) ) {
				foreach ( (array) glob( $dir . '/' . $job['safety']['id'] . '-*' ) as $file ) {
					wp_delete_file( $file );
				}
			}
			if ( is_file( $dir . '/.restoring' ) ) {
				wp_delete_file( $dir . '/.restoring' );
			}
			if ( empty( $job['swapped'] ) ) {
				self::drop_temp_tables();
			}
		}
	}

	/**
	 * Drop tables left by an unfinished restore.
	 */
	private static function drop_temp_tables() {
		global $wpdb;
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( 'trpr_' ) . '%' ) ) as $table ) {
			if ( preg_match( '/^trpr_[a-f0-9]{20}$/', $table ) ) {
				$wpdb->query( 'DROP TABLE IF EXISTS `' . $table . '`' ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Checked temporary table name.
			}
		}
	}

	/*
	 * Backup steps.
	 */

	/**
	 * Database: write the SQL file in parts.
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 */
	private static function step_db( &$job, $deadline ) {
		if ( empty( $job['db'] ) ) {
			$job['db'] = self::dump_init( self::dir() . '/' . $job['id'] . '-database.sql' );
		}
		return self::dump_tick( $job['db'], $deadline );
	}

	/**
	 * Database: pack the SQL file with the manifest.
	 *
	 * @param array $job Job.
	 * @return bool
	 */
	private static function step_db_zip( &$job ) {
		$job['parts'][ $job['id'] . '-db.zip' ] = self::zip_dump( $job['db'], $job['id'], self::dir() . '/' . $job['id'] . '-db.zip', $job );
		return true;
	}

	/**
	 * Files: list what goes in (folder by folder, so big sites are listed over several requests).
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 */
	private static function step_list( &$job, $deadline ) {
		$dir  = self::dir();
		$list = $dir . '/' . $job['id'] . '-files.txt';
		$todo = $dir . '/' . $job['id'] . '-dirs.json';
		if ( empty( $job['list'] ) ) {
			$roots = array();
			foreach ( array( 'uploads', 'themes', 'plugins', 'mu-plugins', 'languages' ) as $sub ) {
				if ( is_dir( WP_CONTENT_DIR . '/' . $sub ) ) {
					$roots[] = WP_CONTENT_DIR . '/' . $sub;
				}
			}
			file_put_contents( $list, '' );
			if ( $job['core'] ) {
				$abs = untrailingslashit( ABSPATH );
				foreach ( array( 'wp-admin', 'wp-includes' ) as $sub ) {
					$roots[] = $abs . '/' . $sub;
				}
				// Files in the WordPress folder itself (wp-config.php, index.php, .htaccess…).
				$fh = fopen( $list, 'ab' );
				foreach ( (array) scandir( $abs ) as $name ) {
					if ( is_file( $abs . '/' . $name ) && is_readable( $abs . '/' . $name ) && ! preg_match( '/\.(zip|gz|sql|tar|log)$/i', (string) $name ) ) {
						fwrite( $fh, 'core/' . $name . "\t" . $abs . '/' . $name . "\n" );
					}
				}
				fclose( $fh );
			}
			file_put_contents( $todo, wp_json_encode( $roots ) );
			$job['list'] = array(
				'count' => 0,
				'bytes' => 0,
				'seen'  => array(),
			);
		}
		$dirs = json_decode( (string) file_get_contents( $todo ), true );
		$dirs = is_array( $dirs ) ? $dirs : array();
		$fh   = fopen( $list, 'ab' );
		while ( $dirs && time() < $deadline ) {
			$path    = array_pop( $dirs );
			$entries = @scandir( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Unreadable folders are skipped.
			if ( ! is_array( $entries ) ) {
				continue;
			}
			foreach ( $entries as $name ) {
				if ( '.' === $name || '..' === $name ) {
					continue;
				}
				$full = $path . '/' . $name;
				if ( is_dir( $full ) ) {
					if ( self::skip_dir( $name ) ) {
						continue;
					}
					if ( is_link( $full ) ) {
						// Follow linked folders once (never in a loop).
						$real = realpath( $full );
						if ( ! $real || in_array( $real, $job['list']['seen'], true ) ) {
							continue;
						}
						$job['list']['seen'][] = $real;
					}
					$dirs[] = $full;
				} elseif ( is_file( $full ) && is_readable( $full ) && ! self::skip_file( $name ) ) {
					$zip = self::zip_name( $full );
					if ( '' !== $zip ) {
						fwrite( $fh, $zip . "\t" . $full . "\n" );
						++$job['list']['count'];
						$job['list']['bytes'] += (int) filesize( $full );
					}
				}
			}
		}
		fclose( $fh );
		file_put_contents( $todo, wp_json_encode( array_values( $dirs ) ) );
		if ( $dirs ) {
			return false;
		}
		wp_delete_file( $todo );
		$job['zip'] = array(
			'pos'   => 0,
			'part'  => 1,
			'bytes' => 0,
			'done'  => 0,
		);
		return true;
	}

	/**
	 * Folders never backed up.
	 *
	 * @param string $name Folder name.
	 * @return bool
	 */
	private static function skip_dir( $name ) {
		$skip = array( 'cache', 'node_modules', '.git', '.svn', '.hg', 'upgrade', 'et-cache', 'wpo-cache', 'updraft', 'ai1wm-backups', 'backups-dup-lite', 'backups-dup-pro', 'wpvividbackups', 'backwpup-temp', 'wflogs' );
		/**
		 * Folder names left out of backups.
		 *
		 * @param string[] $skip Folder names.
		 */
		$skip = (array) apply_filters( 'trp_backups_skip_dirs', $skip );
		return in_array( strtolower( $name ), $skip, true ) || 0 === strpos( $name, 'transara-backups' ) || 0 === strpos( $name, 'backwpup-' );
	}

	/**
	 * Files never backed up.
	 *
	 * @param string $name File name.
	 * @return bool
	 */
	private static function skip_file( $name ) {
		return '.DS_Store' === $name || 'Thumbs.db' === $name || (bool) preg_match( '/\.trp-tmp\.(jpg|png)$/', $name );
	}

	/**
	 * Path of a file inside the archive: wp-content/… or core/….
	 *
	 * @param string $full Full path.
	 * @return string
	 */
	private static function zip_name( $full ) {
		$full    = wp_normalize_path( $full );
		$content = trailingslashit( wp_normalize_path( WP_CONTENT_DIR ) );
		$abs     = trailingslashit( wp_normalize_path( ABSPATH ) );
		if ( 0 === strpos( $full, $content ) ) {
			return 'wp-content/' . substr( $full, strlen( $content ) );
		}
		if ( 0 === strpos( $full, $abs ) ) {
			return 'core/' . substr( $full, strlen( $abs ) );
		}
		return '';
	}

	/**
	 * Files: add them to the archives in batches. A new archive starts every 200 MB.
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 * @throws Exception When an archive cannot be written.
	 */
	private static function step_zip( &$job, $deadline ) {
		$dir  = self::dir();
		$list = $dir . '/' . $job['id'] . '-files.txt';
		$z    = &$job['zip'];
		$name = $job['id'] . '-files-' . $z['part'] . '.zip';
		$zip  = new ZipArchive();
		if ( true !== $zip->open( $dir . '/' . $name, ZipArchive::CREATE ) ) {
			throw new Exception( __( 'A files archive could not be written. Is the disk full?', 'transara-pro' ) );
		}
		$fh = fopen( $list, 'rb' );
		fseek( $fh, $z['pos'] );
		$batch_bytes = 0;
		$batch_files = 0;
		$store       = '/\.(jpe?g|png|gif|webp|avif|mp4|m4v|mov|webm|mp3|m4a|ogg|zip|gz|tgz|bz2|xz|7z|rar|woff2?|pdf|docx|xlsx|pptx)$/i';
		$full_part   = false;
		while ( time() < $deadline && $batch_bytes < 64 * MB_IN_BYTES && $batch_files < 2000 ) {
			$line = fgets( $fh );
			if ( false === $line ) {
				break;
			}
			$bits = explode( "\t", rtrim( $line, "\n" ), 2 );
			if ( 2 === count( $bits ) && is_file( $bits[1] ) && is_readable( $bits[1] ) ) {
				$size = (int) filesize( $bits[1] );
				// Small files are read now, so a file deleted before the archive is closed cannot break it.
				$added = $size < MB_IN_BYTES ? $zip->addFromString( $bits[0], (string) file_get_contents( $bits[1] ) ) : $zip->addFile( $bits[1], $bits[0] );
				if ( $added ) {
					if ( preg_match( $store, $bits[0] ) && method_exists( $zip, 'setCompressionName' ) ) {
						$zip->setCompressionName( $bits[0], ZipArchive::CM_STORE );
					}
					$batch_bytes += $size;
					$z['bytes']  += $size;
					++$batch_files;
					++$z['done'];
				}
			}
			$z['pos'] = ftell( $fh );
			if ( $z['bytes'] >= self::PART_BYTES ) {
				$full_part = true;
				break;
			}
		}
		$end = false === fgets( $fh );
		fclose( $fh );
		$count = $zip->numFiles;
		if ( ! $zip->close() ) {
			throw new Exception( __( 'A files archive could not be saved. Is the disk full?', 'transara-pro' ) );
		}
		clearstatcache();
		if ( $count > 0 && is_file( $dir . '/' . $name ) ) {
			$job['parts'][ $name ] = (int) filesize( $dir . '/' . $name );
		}
		if ( $full_part && ! $end ) {
			++$z['part'];
			$z['bytes'] = 0;
		}
		if ( $end ) {
			wp_delete_file( $list );
			return true;
		}
		return false;
	}

	/**
	 * Copy the archives to the destination.
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 */
	private static function step_upload( &$job, $deadline ) {
		if ( 'local' === $job['dest'] ) {
			return true;
		}
		$s     = self::settings();
		$names = array_keys( $job['parts'] );
		if ( ! isset( $job['up'] ) ) {
			$job['up'] = array(
				'i'      => 0,
				'state'  => array(),
				'remote' => array(),
			);
		}
		$dir = self::dir();
		while ( $job['up']['i'] < count( $names ) && time() < $deadline ) {
			$name = $names[ $job['up']['i'] ];
			$ref  = self::dest_upload( $job['dest'], $s, $dir . '/' . $name, $name, $job['up']['state'], $deadline );
			if ( null === $ref ) {
				return false;
			}
			$job['up']['remote'][ $name ] = $ref;
			$job['up']['state']           = array();
			++$job['up']['i'];
		}
		return $job['up']['i'] >= count( $names );
	}

	/**
	 * Done: add to the list and remove old backups.
	 *
	 * @param array $job Job.
	 * @return bool
	 */
	private static function step_finish( &$job ) {
		if ( 'restore' === $job['type'] ) {
			return self::restore_finish( $job );
		}
		$s    = self::settings();
		$list = self::entries();
		$keep = 'local' === $job['dest'] || $s['keep_local'];
		$list[ $job['id'] ] = array(
			'id'     => $job['id'],
			'type'   => 'backup',
			'time'   => (int) $job['started'],
			'parts'  => $job['parts'],
			'files'  => (int) $job['files'],
			'core'   => (int) $job['core'],
			'dest'   => $job['dest'],
			'remote' => isset( $job['up']['remote'] ) ? $job['up']['remote'] : array(),
			'local'  => $keep ? 1 : 0,
			'manual' => $job['manual'] ? 1 : 0,
		);
		if ( ! $keep ) {
			foreach ( array_keys( $job['parts'] ) as $name ) {
				wp_delete_file( self::dir() . '/' . $name );
			}
		}
		self::save_entries( $list );
		self::prune();
		/* translators: %s: size. */
		$job['message'] = sprintf( __( 'Backup finished (%s).', 'transara-pro' ), size_format( array_sum( $job['parts'] ), 1 ) );
		return true;
	}

	/**
	 * Remove backups beyond the number to keep (and old safety copies).
	 */
	private static function prune() {
		$s     = self::settings();
		$list  = self::entries();
		$count = array(
			'backup' => 0,
			'safety' => 0,
		);
		$limit = array(
			'backup' => max( 1, (int) $s['keep'] ),
			'safety' => 2,
		);
		foreach ( $list as $id => $entry ) {
			$type = isset( $limit[ $entry['type'] ] ) ? $entry['type'] : 'backup';
			++$count[ $type ];
			if ( $count[ $type ] > $limit[ $type ] ) {
				self::delete_entry( $entry );
				unset( $list[ $id ] );
			}
		}
		self::save_entries( $list );
	}

	/**
	 * Delete a backup's files here and at its destination (remote failures are ignored).
	 *
	 * @param array $entry Entry.
	 */
	private static function delete_entry( $entry ) {
		try {
			$dir = self::dir();
			foreach ( array_keys( (array) $entry['parts'] ) as $name ) {
				if ( preg_match( '/^[a-z0-9\-]+\.zip$/', $name ) && is_file( $dir . '/' . $name ) ) {
					wp_delete_file( $dir . '/' . $name );
				}
			}
		} catch ( Exception $e ) {
			unset( $e );
		}
		if ( ! empty( $entry['remote'] ) && 'local' !== $entry['dest'] ) {
			$s = self::settings();
			foreach ( $entry['remote'] as $ref ) {
				try {
					self::dest_delete( $entry['dest'], $s, $ref );
				} catch ( Exception $e ) {
					unset( $e );
				}
			}
		}
	}

	/*
	 * Database dump.
	 */

	/**
	 * Start a dump.
	 *
	 * @param string $file SQL file.
	 * @return array Dump state.
	 */
	private static function dump_init( $file ) {
		global $wpdb;
		$tables = array();
		$rows   = 0;
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $wpdb->base_prefix ) . '%' ), ARRAY_A ) as $t ) {
			if ( empty( $t['Engine'] ) || 'VIEW' === strtoupper( (string) $t['Comment'] ) ) {
				continue;
			}
			$tables[] = $t['Name'];
			$rows    += (int) $t['Rows'];
		}
		$charset = $wpdb->charset ? $wpdb->charset : 'utf8mb4';
		file_put_contents(
			$file,
			'-- Transara Pro database backup of ' . home_url() . ' made ' . gmdate( 'c' ) . "\n"
			. 'SET NAMES ' . preg_replace( '/[^a-z0-9_]/i', '', $charset ) . ";\n"
			. "SET FOREIGN_KEY_CHECKS=0;\n"
			. "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n"
		);
		return array(
			'file'    => $file,
			'tables'  => $tables,
			't'       => 0,
			'started' => false,
			'last'    => null,
			'offset'  => 0,
			'rows'    => 0,
			'total'   => $rows,
		);
	}

	/**
	 * Quote a table name.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private static function q( $name ) {
		return '`' . str_replace( '`', '``', $name ) . '`';
	}

	/**
	 * Write the next rows of the dump.
	 *
	 * @param array $st       Dump state.
	 * @param int   $deadline Time to stop.
	 * @return bool Whether the dump is complete.
	 * @throws Exception When the file cannot be written.
	 */
	private static function dump_tick( &$st, $deadline ) {
		global $wpdb;
		$fh = fopen( $st['file'], 'ab' );
		if ( ! $fh ) {
			throw new Exception( __( 'The database backup file could not be written. Is the disk full?', 'transara-pro' ) );
		}
		$n = count( $st['tables'] );
		while ( $st['t'] < $n && time() < $deadline ) {
			$table = $st['tables'][ $st['t'] ];
			$qt    = self::q( $table );
			if ( ! $st['started'] ) {
				$create = $wpdb->get_row( 'SHOW CREATE TABLE ' . $qt, ARRAY_N ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Quoted table name.
				if ( ! $create || empty( $create[1] ) ) {
					++$st['t'];
					continue;
				}
				fwrite( $fh, 'DROP TABLE IF EXISTS ' . $qt . ";\n" . str_replace( array( "\r\n", "\n", "\r" ), ' ', $create[1] ) . ";\n" );
				$st['started'] = true;
				$st['last']    = null;
				$st['offset']  = 0;
				$st['pk']      = '';
				$st['bin']     = array();
				$keys          = (array) $wpdb->get_results( 'SHOW KEYS FROM ' . $qt . " WHERE Key_name = 'PRIMARY'", ARRAY_A ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Quoted table name.
				$cols          = (array) $wpdb->get_results( 'SHOW COLUMNS FROM ' . $qt, ARRAY_A ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Quoted table name.
				foreach ( $cols as $col ) {
					if ( preg_match( '/blob|binary|^bit/i', $col['Type'] ) ) {
						$st['bin'][] = $col['Field'];
					}
					if ( 1 === count( $keys ) && $col['Field'] === $keys[0]['Column_name'] && preg_match( '/int/i', $col['Type'] ) ) {
						$st['pk'] = $col['Field'];
					}
				}
			}
			$where = array();
			if ( $table === $wpdb->options ) {
				// The backup's own progress is not part of the backup.
				$where[] = $wpdb->prepare( 'option_name NOT IN (%s, %s)', self::LOCK, self::JOB );
			}
			if ( '' !== $st['pk'] ) {
				if ( null !== $st['last'] ) {
					$where[] = $wpdb->prepare( self::q( $st['pk'] ) . ' > %d', $st['last'] ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Quoted column name.
				}
				$sql = 'SELECT * FROM ' . $qt . ( $where ? ' WHERE ' . implode( ' AND ', $where ) : '' ) . ' ORDER BY ' . self::q( $st['pk'] ) . ' LIMIT 500';
			} else {
				$sql = 'SELECT * FROM ' . $qt . ( $where ? ' WHERE ' . implode( ' AND ', $where ) : '' ) . ' LIMIT ' . (int) $st['offset'] . ', 500';
			}
			$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Built from quoted names and prepared parts.
			if ( '' !== $wpdb->last_error ) {
				/* translators: 1: table, 2: database error. */
				throw new Exception( sprintf( __( 'The table %1$s could not be read: %2$s', 'transara-pro' ), $table, $wpdb->last_error ) );
			}
			if ( ! $rows ) {
				++$st['t'];
				$st['started'] = false;
				continue;
			}
			$head = 'INSERT INTO ' . $qt . ' (' . implode( ', ', array_map( array( __CLASS__, 'q' ), array_keys( $rows[0] ) ) ) . ') VALUES ';
			$buf  = '';
			foreach ( $rows as $row ) {
				$vals = array();
				foreach ( $row as $col => $v ) {
					if ( null === $v ) {
						$vals[] = 'NULL';
					} elseif ( in_array( $col, $st['bin'], true ) ) {
						$vals[] = '' === $v ? "''" : '0x' . bin2hex( $v );
					} else {
						$vals[] = "'" . $wpdb->remove_placeholder_escape( $wpdb->_real_escape( $v ) ) . "'";
					}
				}
				$tuple = '(' . implode( ',', $vals ) . ')';
				if ( '' !== $buf && strlen( $buf ) + strlen( $tuple ) > 524288 ) {
					fwrite( $fh, $head . $buf . ";\n" );
					$buf = '';
				}
				$buf .= ( '' === $buf ? '' : ',' ) . $tuple;
			}
			if ( false === fwrite( $fh, $head . $buf . ";\n" ) ) {
				fclose( $fh );
				throw new Exception( __( 'The database backup file could not be written. Is the disk full?', 'transara-pro' ) );
			}
			$st['rows'] += count( $rows );
			if ( '' !== $st['pk'] ) {
				$last       = end( $rows );
				$st['last'] = (int) $last[ $st['pk'] ];
			} else {
				$st['offset'] += count( $rows );
			}
		}
		fclose( $fh );
		return $st['t'] >= $n;
	}

	/**
	 * Pack a finished dump with its manifest. Returns the archive size.
	 *
	 * @param array  $st  Dump state.
	 * @param string $id  Backup.
	 * @param string $out Archive.
	 * @param array  $job Job.
	 * @return int
	 * @throws Exception When the archive cannot be written.
	 */
	private static function zip_dump( $st, $id, $out, $job ) {
		global $wpdb;
		$zip = new ZipArchive();
		if ( true !== $zip->open( $out, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			throw new Exception( __( 'The database archive could not be written. Is the disk full?', 'transara-pro' ) );
		}
		$zip->addFile( $st['file'], 'database.sql' );
		$zip->addFromString(
			'manifest.json',
			(string) wp_json_encode(
				array(
					'made_by' => 'Transara Pro ' . ( defined( 'TRP_VERSION' ) ? TRP_VERSION : '' ),
					'id'      => $id,
					'time'    => gmdate( 'c' ),
					'home'    => home_url(),
					'siteurl' => site_url(),
					'prefix'  => $wpdb->base_prefix,
					'wp'      => get_bloginfo( 'version' ),
					'tables'  => $st['tables'],
					'rows'    => $st['rows'],
					'files'   => ! empty( $job['files'] ),
					'core'    => ! empty( $job['core'] ),
				)
			)
		);
		if ( ! $zip->close() ) {
			throw new Exception( __( 'The database archive could not be saved. Is the disk full?', 'transara-pro' ) );
		}
		wp_delete_file( $st['file'] );
		clearstatcache();
		return (int) filesize( $out );
	}

	/*
	 * Restore steps.
	 */

	/**
	 * Download the archives that are not on this server.
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 * @throws Exception When a part cannot be found.
	 */
	private static function step_download( &$job, $deadline ) {
		$dir   = self::dir();
		$entry = $job['entry'];
		$s     = self::settings();
		foreach ( $entry['parts'] as $name => $size ) {
			if ( ! preg_match( '/^[a-z0-9\-]+\.zip$/', $name ) ) {
				throw new Exception( __( 'This backup has a file with an unexpected name.', 'transara-pro' ) );
			}
			$file = $dir . '/' . $name;
			if ( is_file( $file ) && ( ! $size || filesize( $file ) === (int) $size ) ) {
				continue;
			}
			if ( empty( $entry['remote'][ $name ] ) || 'local' === $entry['dest'] ) {
				/* translators: %s: file name. */
				throw new Exception( sprintf( __( '%s is missing from this server and has no off-site copy.', 'transara-pro' ), $name ) );
			}
			$tmp = $file . '.part';
			if ( ! self::dest_download( $entry['dest'], $s, $entry['remote'][ $name ], $tmp, (int) $size, $deadline ) ) {
				return false;
			}
			rename( $tmp, $file );
			$job['downloaded'][] = $name;
		}
		// The archives are on this server now.
		$list = self::entries();
		if ( isset( $list[ $entry['id'] ] ) && empty( $list[ $entry['id'] ]['local'] ) ) {
			$list[ $entry['id'] ]['local'] = 1;
			self::save_entries( $list );
		}
		return true;
	}

	/**
	 * Safety copy of the current database.
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 */
	private static function step_safety( &$job, $deadline ) {
		if ( empty( $job['safety'] ) ) {
			$id                  = 'safety-' . gmdate( 'Ymd-His' ) . '-' . strtolower( wp_generate_password( 6, false ) );
			$job['safety']       = self::dump_init( self::dir() . '/' . $id . '-database.sql' );
			$job['safety']['id'] = $id;
		}
		return self::dump_tick( $job['safety'], $deadline );
	}

	/**
	 * Pack the safety copy and list it.
	 *
	 * @param array $job Job.
	 * @return bool
	 */
	private static function step_safety_zip( &$job ) {
		$id   = $job['safety']['id'];
		$name = $id . '-db.zip';
		$size = self::zip_dump( $job['safety'], $id, self::dir() . '/' . $name, array() );
		$list = self::entries();
		$list[ $id ] = array(
			'id'     => $id,
			'type'   => 'safety',
			'time'   => time(),
			'parts'  => array( $name => $size ),
			'files'  => 0,
			'core'   => 0,
			'dest'   => 'local',
			'remote' => array(),
			'local'  => 1,
			'manual' => 0,
		);
		self::save_entries( $list );
		$job['safety_done'] = 1;
		return true;
	}

	/**
	 * Take the SQL file out of the database archive and check it belongs here.
	 *
	 * @param array $job Job.
	 * @return bool
	 * @throws Exception When the archive is not usable.
	 */
	private static function step_unzip_db( &$job ) {
		global $wpdb;
		$dir = self::dir();
		$db  = '';
		foreach ( array_keys( $job['entry']['parts'] ) as $name ) {
			if ( preg_match( '/-db\.zip$/', $name ) ) {
				$db = $dir . '/' . $name;
			}
		}
		$zip = new ZipArchive();
		if ( '' === $db || true !== $zip->open( $db ) ) {
			throw new Exception( __( 'The database archive of this backup could not be opened.', 'transara-pro' ) );
		}
		$manifest = json_decode( (string) $zip->getFromName( 'manifest.json' ), true );
		if ( is_array( $manifest ) && isset( $manifest['prefix'] ) && $manifest['prefix'] !== $wpdb->base_prefix ) {
			$zip->close();
			/* translators: 1: table prefix of the backup, 2: table prefix of this site. */
			throw new Exception( sprintf( __( 'This backup uses the table prefix %1$s but this site uses %2$s, so it cannot be restored here.', 'transara-pro' ), $manifest['prefix'], $wpdb->base_prefix ) );
		}
		$in  = $zip->getStream( 'database.sql' );
		$sql = $dir . '/' . $job['id'] . '-restore.sql';
		$out = fopen( $sql, 'wb' );
		if ( ! $in || ! $out ) {
			$zip->close();
			throw new Exception( __( 'The database archive of this backup could not be read.', 'transara-pro' ) );
		}
		stream_copy_to_stream( $in, $out );
		fclose( $in );
		fclose( $out );
		$zip->close();
		clearstatcache();
		$job['import'] = array(
			'file'   => $sql,
			'size'   => (int) filesize( $sql ),
			'offset' => 0,
			'tables' => array(),
		);
		$job['fx'] = array(
			'part'  => 0,
			'index' => 0,
			'count' => 0,
		);
		return true;
	}

	/**
	 * Files: put them back over wp-content (and WordPress itself, when the backup has it). Transara's own
	 * plugin folders and wp-config.php are left as they are, so the restore can finish.
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 * @throws Exception When an archive cannot be read.
	 */
	private static function step_files( &$job, $deadline ) {
		$dir   = self::dir();
		$parts = array_values(
			array_filter(
				array_keys( $job['entry']['parts'] ),
				static function ( $name ) {
					return (bool) preg_match( '/-files-\d+\.zip$/', $name );
				}
			)
		);
		if ( ! $parts ) {
			return true;
		}
		// Visitors see a short "back soon" page from now until the end.
		file_put_contents( $dir . '/.restoring', (string) time() );
		$fx = &$job['fx'];
		while ( $fx['part'] < count( $parts ) && time() < $deadline ) {
			$zip = new ZipArchive();
			if ( true !== $zip->open( $dir . '/' . $parts[ $fx['part'] ] ) ) {
				/* translators: %s: file name. */
				throw new Exception( sprintf( __( 'The archive %s could not be opened.', 'transara-pro' ), $parts[ $fx['part'] ] ) );
			}
			$total = $zip->numFiles;
			while ( $fx['index'] < $total && time() < $deadline ) {
				$name = (string) $zip->getNameIndex( $fx['index'] );
				$dest = self::restore_path( $name );
				++$fx['index'];
				if ( '' === $dest ) {
					continue;
				}
				if ( '/' === substr( $name, -1 ) ) {
					wp_mkdir_p( $dest );
					continue;
				}
				if ( ! is_dir( dirname( $dest ) ) && ! wp_mkdir_p( dirname( $dest ) ) ) {
					continue;
				}
				$in = $zip->getStream( $name );
				if ( ! $in ) {
					continue;
				}
				$tmp = $dest . '.trp-restore';
				$out = @fopen( $tmp, 'wb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Files that cannot be written are skipped.
				if ( $out ) {
					stream_copy_to_stream( $in, $out );
					fclose( $out );
					if ( ! @rename( $tmp, $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Falls back to removing the copy.
						wp_delete_file( $tmp );
					} else {
						++$fx['count'];
					}
				}
				fclose( $in );
			}
			$zip->close();
			if ( $fx['index'] >= $total ) {
				++$fx['part'];
				$fx['index'] = 0;
			}
		}
		return $fx['part'] >= count( $parts );
	}

	/**
	 * Where an archive entry is restored to ('' = skip it).
	 *
	 * @param string $name Entry name.
	 * @return string
	 */
	private static function restore_path( $name ) {
		$dest = self::default_restore_path( $name );
		/**
		 * Where an archive entry is restored to ('' = skip it).
		 *
		 * @param string $dest Full path.
		 * @param string $name Entry name in the archive.
		 */
		return '' === $dest ? '' : (string) apply_filters( 'trp_backups_restore_path', $dest, $name );
	}

	/**
	 * Where an archive entry goes back to normally.
	 *
	 * @param string $name Entry name.
	 * @return string
	 */
	private static function default_restore_path( $name ) {
		$name = str_replace( '\\', '/', $name );
		if ( false !== strpos( $name, "\0" ) || preg_match( '#(^|/)\.\.(/|$)#', $name ) || false !== strpos( $name, ':' ) ) {
			return '';
		}
		if ( 0 === strpos( $name, 'wp-content/' ) ) {
			$rel = ltrim( substr( $name, 11 ), '/' );
			if ( '' === $rel || preg_match( '#^(plugins/(laghavi-)?transara(-pro)?(/|$)|transara-backups|cache(/|$))#', $rel ) ) {
				return '';
			}
			return WP_CONTENT_DIR . '/' . $rel;
		}
		if ( 0 === strpos( $name, 'core/' ) ) {
			$rel = ltrim( substr( $name, 5 ), '/' );
			if ( '' === $rel || 'wp-config.php' === $rel || 0 === strpos( $rel, 'wp-content/' ) ) {
				return '';
			}
			return ABSPATH . $rel;
		}
		return '';
	}

	/**
	 * Temporary name of a table during a restore.
	 *
	 * @param string $table Table.
	 * @param string $kind  r (restored) or o (old).
	 * @return string
	 */
	private static function temp_name( $table, $kind = 'r' ) {
		return 'trp' . $kind . '_' . substr( md5( $table ), 0, 20 );
	}

	/**
	 * Run one SQL statement on the database connection.
	 *
	 * @param string $sql Statement.
	 * @throws Exception When it fails.
	 */
	private static function run_sql( $sql ) {
		global $wpdb;
		$dbh = $wpdb->dbh;
		if ( $dbh instanceof mysqli ) {
			// Straight to MySQL: the statements come from Transara's own backup file, already escaped.
			if ( ! mysqli_query( $dbh, $sql ) ) { // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_query -- Restoring a backup: wpdb would scan every large statement.
				throw new Exception( mysqli_error( $dbh ) ); // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_error -- See above.
			}
			return;
		}
		if ( false === $wpdb->query( $sql ) ) { // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Statements from Transara's backup file.
			throw new Exception( $wpdb->last_error );
		}
	}

	/**
	 * Database: read the SQL into temporary tables (the live tables are not touched yet).
	 *
	 * @param array $job      Job.
	 * @param int   $deadline Time to stop.
	 * @return bool
	 * @throws Exception When a statement fails.
	 */
	private static function step_import( &$job, $deadline ) {
		global $wpdb;
		$im = &$job['import'];
		$fh = fopen( $im['file'], 'rb' );
		if ( ! $fh ) {
			throw new Exception( __( 'The database file of this backup could not be read.', 'transara-pro' ) );
		}
		fseek( $fh, $im['offset'] );
		self::run_sql( 'SET FOREIGN_KEY_CHECKS=0' );
		self::run_sql( "SET SESSION SQL_MODE='NO_AUTO_VALUE_ON_ZERO'" );
		$prefix = $wpdb->base_prefix;
		$end    = false;
		while ( time() < $deadline ) {
			$line = fgets( $fh );
			if ( false === $line ) {
				$end = true;
				break;
			}
			$im['offset'] = ftell( $fh );
			$line         = rtrim( $line, "\r\n" );
			if ( '' === $line || 0 === strpos( $line, '--' ) ) {
				continue;
			}
			if ( preg_match( '/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) `((?:[^`]|``)+)`/', $line, $m ) ) {
				$table = str_replace( '``', '`', $m[2] );
				if ( 0 !== strpos( $table, $prefix ) ) {
					continue;
				}
				if ( 'CREATE TABLE' === $m[1] ) {
					$im['tables'][ $table ] = 1;
				}
				$line = $m[1] . ' `' . self::temp_name( $table ) . '`' . substr( $line, strlen( $m[0] ) );
			} elseif ( ! preg_match( '/^SET (NAMES|FOREIGN_KEY_CHECKS|SQL_MODE|UNIQUE_CHECKS)\b/i', $line ) ) {
				continue;
			}
			try {
				self::run_sql( $line );
			} catch ( Exception $e ) {
				fclose( $fh );
				/* translators: %s: database error. */
				throw new Exception( sprintf( __( 'The database could not be restored: %s. Your site was not changed.', 'transara-pro' ), $e->getMessage() ) );
			}
		}
		fclose( $fh );
		return $end;
	}

	/**
	 * Database: swap the restored tables in, all at once. The site address, the backup settings and the
	 * list of backups of this site are kept as they are now.
	 *
	 * @param array $job Job.
	 * @return bool
	 * @throws Exception When the swap fails.
	 */
	private static function step_swap( &$job ) {
		global $wpdb;
		$tables = array_keys( $job['import']['tables'] );
		if ( ! $tables || ! in_array( $wpdb->options, $tables, true ) ) {
			throw new Exception( __( 'The backup\'s database is incomplete (no settings table). Your site was not changed.', 'transara-pro' ) );
		}
		$keep = array();
		foreach ( array( 'siteurl', 'home', self::OPTION, self::LIST, self::DIR, 'trp_license' ) as $name ) {
			$keep[ $name ] = $wpdb->get_row( $wpdb->prepare( "SELECT option_value, autoload FROM {$wpdb->options} WHERE option_name = %s", $name ), ARRAY_A );
		}
		$live  = array_flip( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->base_prefix ) . '%' ) ) );
		$temp  = array_flip( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( 'trpr_' ) . '%' ) ) );
		$pairs = array();
		$old   = array();
		foreach ( $tables as $table ) {
			if ( ! isset( $temp[ self::temp_name( $table ) ] ) ) {
				/* translators: %s: table. */
				throw new Exception( sprintf( __( 'The table %s was not restored. Your site was not changed.', 'transara-pro' ), $table ) );
			}
			if ( isset( $live[ $table ] ) ) {
				$pairs[] = self::q( $table ) . ' TO ' . self::q( self::temp_name( $table, 'o' ) );
				$old[]   = self::temp_name( $table, 'o' );
			}
			$pairs[] = self::q( self::temp_name( $table ) ) . ' TO ' . self::q( $table );
		}
		foreach ( $old as $o ) {
			self::run_sql( 'DROP TABLE IF EXISTS ' . self::q( $o ) );
		}
		// One statement: every table changes at the same moment.
		self::run_sql( 'RENAME TABLE ' . implode( ', ', $pairs ) );
		$job['swapped'] = 1;
		foreach ( $old as $o ) {
			self::run_sql( 'DROP TABLE IF EXISTS ' . self::q( $o ) );
		}
		wp_cache_flush();
		foreach ( $keep as $name => $row ) {
			if ( ! $row ) {
				continue;
			}
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s", $name ) );
			if ( $exists ) {
				$wpdb->update( $wpdb->options, array( 'option_value' => $row['option_value'] ), array( 'option_name' => $name ) );
			} else {
				$wpdb->insert(
					$wpdb->options,
					array(
						'option_name'  => $name,
						'option_value' => $row['option_value'],
						'autoload'     => $row['autoload'],
					)
				);
			}
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name IN (%s, %s)", self::LOCK, self::JOB ) );
		wp_cache_flush();
		// The lock of this request lived in the old table: take it again so the job finishes cleanly.
		add_option( self::LOCK, time(), '', false );
		return true;
	}

	/**
	 * Restore done.
	 *
	 * @param array $job Job.
	 * @return bool
	 */
	private static function restore_finish( &$job ) {
		$dir = self::dir();
		if ( ! empty( $job['import']['file'] ) && is_file( $job['import']['file'] ) ) {
			wp_delete_file( $job['import']['file'] );
		}
		if ( is_file( $dir . '/.restoring' ) ) {
			wp_delete_file( $dir . '/.restoring' );
		}
		delete_option( 'rewrite_rules' );
		wp_cache_flush();
		if ( class_exists( 'Transara_Cache' ) && method_exists( 'Transara_Cache', 'purge_all' ) ) {
			Transara_Cache::purge_all();
		}
		$job['message'] = sprintf(
			/* translators: %s: date of the backup. */
			__( 'The backup from %s was restored. If you are asked to log in, use the password you had at that time.', 'transara-pro' ),
			wp_date( get_option( 'date_format' ) . ' H:i', (int) $job['entry']['time'] )
		);
		return true;
	}

	/**
	 * Visitors get a short "back soon" page while files are being restored (admins can still look).
	 */
	public static function maintenance() {
		$name = get_option( self::DIR );
		if ( ! is_string( $name ) || '' === $name ) {
			return;
		}
		$flag = WP_CONTENT_DIR . '/' . $name . '/.restoring';
		if ( ! is_file( $flag ) || filemtime( $flag ) < time() - 3 * HOUR_IN_SECONDS || current_user_can( Transara_Admin::cap() ) ) {
			return;
		}
		header( 'Retry-After: 300' );
		wp_die(
			esc_html__( 'This site is being restored and will be back in a few minutes.', 'transara-pro' ),
			esc_html__( 'Back soon', 'transara-pro' ),
			array( 'response' => 503 )
		);
	}

	/*
	 * Destinations.
	 */

	/**
	 * Upload one archive in parts. Returns the remote reference when finished, null when more is to do.
	 *
	 * @param string $dest     Destination.
	 * @param array  $s        Settings.
	 * @param string $file     Local file.
	 * @param string $name     File name.
	 * @param array  $st       Upload state.
	 * @param int    $deadline Time to stop.
	 * @return string|null
	 * @throws Exception On errors.
	 */
	private static function dest_upload( $dest, $s, $file, $name, &$st, $deadline ) {
		switch ( $dest ) {
			case 's3':
				return self::s3_upload( $s, $file, $name, $st, $deadline );
			case 'dropbox':
				return self::dbx_upload( $s, $file, $name, $st, $deadline );
			case 'gdrive':
				return self::gd_upload( $s, $file, $name, $st, $deadline );
			case 'ftp':
				return self::ftp_upload( $s, $file, $name, $st, $deadline );
		}
		throw new Exception( __( 'Unknown destination.', 'transara-pro' ) );
	}

	/**
	 * Download one archive in parts (to $local). Returns true when complete.
	 *
	 * @param string $dest     Destination.
	 * @param array  $s        Settings.
	 * @param string $ref      Remote reference.
	 * @param string $local    Local file.
	 * @param int    $size     Expected size.
	 * @param int    $deadline Time to stop.
	 * @return bool
	 * @throws Exception On errors.
	 */
	private static function dest_download( $dest, $s, $ref, $local, $size, $deadline ) {
		if ( 'ftp' === $dest ) {
			return self::ftp_download( $s, $ref, $local, $deadline );
		}
		clearstatcache();
		$have = is_file( $local ) ? (int) filesize( $local ) : 0;
		while ( time() < $deadline ) {
			if ( $size > 0 && $have >= $size ) {
				return true;
			}
			$range = 'bytes=' . $have . '-' . ( $have + self::CHUNK - 1 );
			if ( 's3' === $dest ) {
				$res = self::s3_request( $s, 'GET', $ref, array(), '', array( 'range' => $range ) );
			} elseif ( 'dropbox' === $dest ) {
				$res = self::dbx_call( $s, 'https://content.dropboxapi.com/2/files/download', null, '', array( 'Range' => $range ), array( 'path' => $ref ) ); // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Downloads the site owner's own backup archive from their storage.
			} elseif ( 'gdrive' === $dest ) {
				$res = self::gd_call( $s, 'GET', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $ref ) . '?alt=media', '', array( 'Range' => $range ) ); // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Downloads the site owner's own backup archive from their storage.
			} else {
				throw new Exception( __( 'Unknown destination.', 'transara-pro' ) );
			}
			$code = (int) wp_remote_retrieve_response_code( $res );
			if ( 416 === $code ) {
				return true;
			}
			if ( 200 !== $code && 206 !== $code ) {
				/* translators: %d: HTTP status code. */
				throw new Exception( sprintf( __( 'The backup could not be downloaded (error %d).', 'transara-pro' ), $code ) );
			}
			$body = wp_remote_retrieve_body( $res );
			if ( 200 === $code && $have > 0 ) {
				// The server ignored the range and sent everything.
				file_put_contents( $local, $body );
				return true;
			}
			file_put_contents( $local, $body, FILE_APPEND );
			$have += strlen( $body );
			if ( strlen( $body ) < self::CHUNK || 200 === $code ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Delete a remote archive.
	 *
	 * @param string $dest Destination.
	 * @param array  $s    Settings.
	 * @param string $ref  Remote reference.
	 * @throws Exception On errors.
	 */
	private static function dest_delete( $dest, $s, $ref ) {
		switch ( $dest ) {
			case 's3':
				self::s3_request( $s, 'DELETE', $ref );
				break;
			case 'dropbox':
				self::dbx_call( $s, 'https://api.dropboxapi.com/2/files/delete_v2', array( 'path' => $ref ) );
				break;
			case 'gdrive':
				self::gd_call( $s, 'DELETE', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $ref ) );
				break;
			case 'ftp':
				$c = self::ftp_connect( $s );
				@ftp_delete( $c, $ref ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing files are fine.
				ftp_close( $c );
				break;
		}
	}

	/**
	 * Archives at the destination: name => [ ref, size ].
	 *
	 * @param string $dest Destination.
	 * @param array  $s    Settings.
	 * @return array
	 * @throws Exception On errors.
	 */
	private static function dest_list( $dest, $s ) {
		$out = array();
		if ( 's3' === $dest ) {
			$prefix = self::s3_key( $s, '' );
			$token  = '';
			for ( $page = 0; $page < 20; $page++ ) {
				$q = array(
					'list-type' => '2',
					'prefix'    => $prefix,
				);
				if ( '' !== $token ) {
					$q['continuation-token'] = $token;
				}
				$res  = self::s3_request( $s, 'GET', '', $q );
				$body = wp_remote_retrieve_body( $res );
				if ( preg_match_all( '#<Contents>.*?<Key>(.*?)</Key>.*?<Size>(\d+)</Size>.*?</Contents>#s', $body, $m, PREG_SET_ORDER ) ) {
					foreach ( $m as $item ) {
						$key                     = html_entity_decode( $item[1], ENT_QUOTES | ENT_XML1 );
						$out[ basename( $key ) ] = array( $key, (int) $item[2] );
					}
				}
				if ( ! preg_match( '#<NextContinuationToken>(.*?)</NextContinuationToken>#', $body, $t ) ) {
					break;
				}
				$token = html_entity_decode( $t[1], ENT_QUOTES | ENT_XML1 );
			}
		} elseif ( 'dropbox' === $dest ) {
			$res  = self::dbx_call(
				$s,
				'https://api.dropboxapi.com/2/files/list_folder',
				array(
					'path'  => self::dbx_path( $s, '' ),
					'limit' => 2000,
				)
			);
			$data = json_decode( wp_remote_retrieve_body( $res ), true );
			foreach ( isset( $data['entries'] ) ? (array) $data['entries'] : array() as $e ) {
				if ( isset( $e['.tag'] ) && 'file' === $e['.tag'] ) {
					$out[ $e['name'] ] = array( $e['path_lower'], (int) $e['size'] );
				}
			}
		} elseif ( 'gdrive' === $dest ) {
			$folder = self::gd_folder( $s );
			$res    = self::gd_call( $s, 'GET', 'https://www.googleapis.com/drive/v3/files?' . http_build_query( array( 'q' => "'" . $folder . "' in parents and trashed = false", 'fields' => 'files(id,name,size)', 'pageSize' => 1000 ), '', '&', PHP_QUERY_RFC3986 ) );
			$data   = json_decode( wp_remote_retrieve_body( $res ), true );
			foreach ( isset( $data['files'] ) ? (array) $data['files'] : array() as $f ) {
				$out[ $f['name'] ] = array( $f['id'], isset( $f['size'] ) ? (int) $f['size'] : 0 );
			}
		} elseif ( 'ftp' === $dest ) {
			$c     = self::ftp_connect( $s );
			$names = ftp_nlist( $c, '.' );
			foreach ( is_array( $names ) ? $names : array() as $n ) {
				$n = basename( $n );
				if ( '.' !== $n && '..' !== $n ) {
					$out[ $n ] = array( self::ftp_dir( $s ) . '/' . $n, (int) ftp_size( $c, $n ) );
				}
			}
			ftp_close( $c );
		}
		return $out;
	}

	/**
	 * Check a destination: upload a small file, find it and delete it.
	 *
	 * @param string $dest Destination.
	 * @param array  $s    Settings.
	 * @return string '' when it works, otherwise the problem.
	 */
	public static function dest_test( $dest, $s ) {
		if ( 'local' === $dest ) {
			try {
				$dir = self::dir();
				return wp_is_writable( $dir ) ? '' : __( 'The backup folder cannot be written to.', 'transara-pro' );
			} catch ( Exception $e ) {
				return $e->getMessage();
			}
		}
		$tmp = wp_tempnam( 'transara-test' );
		file_put_contents( $tmp, 'Transara Pro test file. It is deleted again right away; you can delete it if you see it.' );
		$name = 'transara-test-' . strtolower( wp_generate_password( 6, false ) ) . '.txt';
		try {
			$st  = array();
			$ref = self::dest_upload( $dest, $s, $tmp, $name, $st, time() + 60 );
			if ( null === $ref ) {
				throw new Exception( __( 'The test upload did not finish in time.', 'transara-pro' ) );
			}
			$list = self::dest_list( $dest, $s );
			self::dest_delete( $dest, $s, $ref );
			wp_delete_file( $tmp );
			if ( ! isset( $list[ $name ] ) ) {
				return __( 'The test file was uploaded but could not be listed. Check the folder or path setting and the permissions of your key.', 'transara-pro' );
			}
			return '';
		} catch ( Exception $e ) {
			wp_delete_file( $tmp );
			return $e->getMessage();
		}
	}

	/**
	 * Read part of a file.
	 *
	 * @param string $file   File.
	 * @param int    $offset Start.
	 * @param int    $length Bytes.
	 * @return string
	 */
	private static function read_chunk( $file, $offset, $length ) {
		$fh = fopen( $file, 'rb' );
		if ( ! $fh ) {
			return '';
		}
		fseek( $fh, $offset );
		$data = (string) fread( $fh, $length );
		fclose( $fh );
		return $data;
	}

	/**
	 * Explain a failed HTTP request.
	 *
	 * @param array|WP_Error $res     Response.
	 * @param string         $service Service name.
	 * @return string
	 */
	private static function http_error( $res, $service ) {
		if ( is_wp_error( $res ) ) {
			/* translators: 1: service, 2: error. */
			return sprintf( __( '%1$s could not be reached: %2$s', 'transara-pro' ), $service, $res->get_error_message() );
		}
		$body = wp_strip_all_tags( (string) wp_remote_retrieve_body( $res ) );
		/* translators: 1: service, 2: HTTP status code, 3: details. */
		return sprintf( __( '%1$s answered with error %2$d: %3$s', 'transara-pro' ), $service, (int) wp_remote_retrieve_response_code( $res ), substr( $body, 0, 300 ) );
	}

	/*
	 * S3-compatible storage (signature version 4).
	 */

	/**
	 * AWS signature version 4: the Authorization header for a request.
	 *
	 * @param string $method       HTTP method.
	 * @param string $path         Path (not encoded).
	 * @param array  $query        Query arguments.
	 * @param array  $headers      Headers to sign (lowercase name => value), host included.
	 * @param string $payload_hash SHA-256 of the body (hex) or UNSIGNED-PAYLOAD.
	 * @param string $key          Access key.
	 * @param string $secret       Secret key.
	 * @param string $region       Region.
	 * @param string $amz_date     Time as YYYYMMDDTHHMMSSZ.
	 * @param string $service      Service.
	 * @return string
	 */
	public static function sigv4( $method, $path, $query, $headers, $payload_hash, $key, $secret, $region, $amz_date, $service = 's3' ) {
		$uri = implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
		ksort( $query, SORT_STRING );
		$qs = array();
		foreach ( $query as $k => $v ) {
			$qs[] = rawurlencode( (string) $k ) . '=' . rawurlencode( (string) $v );
		}
		$h = array();
		foreach ( $headers as $k => $v ) {
			$h[ strtolower( trim( $k ) ) ] = preg_replace( '/\s+/', ' ', trim( (string) $v ) );
		}
		ksort( $h, SORT_STRING );
		$canon_headers = '';
		foreach ( $h as $k => $v ) {
			$canon_headers .= $k . ':' . $v . "\n";
		}
		$signed    = implode( ';', array_keys( $h ) );
		$canonical = $method . "\n" . $uri . "\n" . implode( '&', $qs ) . "\n" . $canon_headers . "\n" . $signed . "\n" . $payload_hash;
		$date      = substr( $amz_date, 0, 8 );
		$scope     = $date . '/' . $region . '/' . $service . '/aws4_request';
		$to_sign   = "AWS4-HMAC-SHA256\n" . $amz_date . "\n" . $scope . "\n" . hash( 'sha256', $canonical );
		$k         = hash_hmac( 'sha256', $date, 'AWS4' . $secret, true );
		$k         = hash_hmac( 'sha256', $region, $k, true );
		$k         = hash_hmac( 'sha256', $service, $k, true );
		$k         = hash_hmac( 'sha256', 'aws4_request', $k, true );
		$signature = hash_hmac( 'sha256', $to_sign, $k );
		return 'AWS4-HMAC-SHA256 Credential=' . $key . '/' . $scope . ', SignedHeaders=' . $signed . ', Signature=' . $signature;
	}

	/**
	 * Object key of a file.
	 *
	 * @param array  $s    Settings.
	 * @param string $name File name.
	 * @return string
	 */
	private static function s3_key( $s, $name ) {
		$path = trim( (string) $s['s3_path'], '/' );
		return ( '' === $path ? '' : $path . '/' ) . $name;
	}

	/**
	 * Send a signed request to the bucket.
	 *
	 * @param array  $s       Settings.
	 * @param string $method  Method.
	 * @param string $key     Object key ('' for the bucket).
	 * @param array  $query   Query arguments.
	 * @param string $body    Body.
	 * @param array  $headers More headers (lowercase names).
	 * @return array Response.
	 * @throws Exception On errors.
	 */
	private static function s3_request( $s, $method, $key, $query = array(), $body = '', $headers = array() ) {
		$bucket = trim( (string) $s['s3_bucket'] );
		$region = trim( (string) $s['s3_region'] ) ? trim( (string) $s['s3_region'] ) : 'us-east-1';
		if ( '' === $bucket || '' === $s['s3_key'] || '' === $s['s3_secret'] ) {
			throw new Exception( __( 'Fill in the bucket, access key and secret key.', 'transara-pro' ) );
		}
		$endpoint = trim( (string) $s['s3_endpoint'] );
		$scheme   = 0 === stripos( $endpoint, 'http://' ) ? 'http' : 'https';
		$host     = preg_replace( '#^https?://#i', '', rtrim( $endpoint, '/' ) );
		if ( '' === $host ) {
			$host = 'us-east-1' === $region ? 's3.amazonaws.com' : 's3.' . $region . '.amazonaws.com'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- The site owner's own storage bucket for backups, not page assets.
		}
		// Amazon prefers bucket.s3…amazonaws.com; other services work best with the bucket in the path.
		if ( preg_match( '/(^|\.)amazonaws\.com$/i', $host ) && false === strpos( $bucket, '.' ) ) {
			$host = $bucket . '.' . $host;
			$path = '/' . $key;
		} else {
			$path = '/' . $bucket . ( '' === $key ? '' : '/' . $key );
		}
		$amz_date             = gmdate( 'Ymd\THis\Z' );
		$hash                 = hash( 'sha256', $body );
		$sign                 = array_merge(
			$headers,
			array(
				'host'                 => $host,
				'x-amz-content-sha256' => $hash,
				'x-amz-date'           => $amz_date,
			)
		);
		$send                 = $sign;
		$send['authorization'] = self::sigv4( $method, $path, $query, $sign, $hash, trim( (string) $s['s3_key'] ), trim( (string) $s['s3_secret'] ), $region, $amz_date );
		unset( $send['host'] );
		$qs = array();
		ksort( $query, SORT_STRING );
		foreach ( $query as $k => $v ) {
			$qs[] = rawurlencode( (string) $k ) . ( '' === (string) $v && in_array( $k, array( 'uploads' ), true ) ? '' : '=' . rawurlencode( (string) $v ) );
		}
		$url = $scheme . '://' . $host . implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) ) . ( $qs ? '?' . implode( '&', $qs ) : '' );
		$res = wp_remote_request(
			$url,
			array(
				'method'  => $method,
				'headers' => $send,
				'body'    => $body,
				'timeout' => 120,
			)
		);
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( is_wp_error( $res ) || $code < 200 || $code >= 300 ) {
			if ( 'DELETE' === $method && 404 === $code ) {
				return $res;
			}
			throw new Exception( self::http_error( $res, __( 'The storage service', 'transara-pro' ) ) );
		}
		return $res;
	}

	/**
	 * Upload to S3 (multipart for big files).
	 *
	 * @param array  $s        Settings.
	 * @param string $file     File.
	 * @param string $name     Name.
	 * @param array  $st       State.
	 * @param int    $deadline Time to stop.
	 * @return string|null
	 * @throws Exception On errors.
	 */
	private static function s3_upload( $s, $file, $name, &$st, $deadline ) {
		$key  = self::s3_key( $s, $name );
		$size = (int) filesize( $file );
		if ( $size <= self::CHUNK ) {
			self::s3_request( $s, 'PUT', $key, array(), (string) file_get_contents( $file ), array( 'content-type' => 'application/octet-stream' ) );
			return $key;
		}
		if ( empty( $st['upload_id'] ) ) {
			$res = self::s3_request( $s, 'POST', $key, array( 'uploads' => '' ) );
			if ( ! preg_match( '#<UploadId>(.*?)</UploadId>#', wp_remote_retrieve_body( $res ), $m ) ) {
				throw new Exception( __( 'The storage service did not start the upload.', 'transara-pro' ) );
			}
			$st = array(
				'upload_id' => html_entity_decode( $m[1], ENT_QUOTES | ENT_XML1 ),
				'offset'    => 0,
				'etags'     => array(),
			);
		}
		try {
			while ( $st['offset'] < $size && time() < $deadline ) {
				$part = count( $st['etags'] ) + 1;
				$data = self::read_chunk( $file, $st['offset'], self::CHUNK );
				$res  = self::s3_request(
					$s,
					'PUT',
					$key,
					array(
						'partNumber' => (string) $part,
						'uploadId'   => $st['upload_id'],
					),
					$data
				);
				$etag = wp_remote_retrieve_header( $res, 'etag' );
				if ( '' === (string) $etag ) {
					throw new Exception( __( 'The storage service did not confirm a part of the upload.', 'transara-pro' ) );
				}
				$st['etags'][ $part ] = trim( (string) $etag, '"' );
				$st['offset']        += strlen( $data );
			}
			if ( $st['offset'] < $size ) {
				return null;
			}
			$xml = '<CompleteMultipartUpload>';
			foreach ( $st['etags'] as $n => $etag ) {
				$xml .= '<Part><PartNumber>' . (int) $n . '</PartNumber><ETag>"' . esc_html( $etag ) . '"</ETag></Part>';
			}
			$xml .= '</CompleteMultipartUpload>';
			$res  = self::s3_request( $s, 'POST', $key, array( 'uploadId' => $st['upload_id'] ), $xml, array( 'content-type' => 'application/xml' ) );
			if ( false !== strpos( wp_remote_retrieve_body( $res ), '<Error>' ) ) {
				throw new Exception( self::http_error( $res, __( 'The storage service', 'transara-pro' ) ) );
			}
		} catch ( Exception $e ) {
			try {
				self::s3_request( $s, 'DELETE', $key, array( 'uploadId' => $st['upload_id'] ) );
			} catch ( Exception $ignored ) {
				unset( $ignored );
			}
			$st = array();
			throw $e;
		}
		return $key;
	}

	/*
	 * Dropbox.
	 */

	/**
	 * Dropbox path of a file.
	 *
	 * @param array  $s    Settings.
	 * @param string $name File name.
	 * @return string
	 */
	private static function dbx_path( $s, $name ) {
		$path = '/' . trim( (string) $s['dbx_path'], '/' );
		$path = '/' === $path ? '' : $path;
		return '' === $name ? $path : $path . '/' . $name;
	}

	/**
	 * Dropbox access token (from the refresh token, or the token typed in).
	 *
	 * @param array $s Settings.
	 * @return string
	 * @throws Exception When there is none.
	 */
	private static function dbx_token( $s ) {
		if ( '' !== $s['dbx_refresh'] && '' !== $s['dbx_key'] ) {
			$cached = get_transient( 'trp_dbx_token' );
			if ( is_string( $cached ) && '' !== $cached ) {
				return $cached;
			}
			$res  = wp_remote_post(
				'https://api.dropboxapi.com/oauth2/token',
				array(
					'timeout' => 20,
					'body'    => array_filter(
						array(
							'grant_type'    => 'refresh_token',
							'refresh_token' => $s['dbx_refresh'],
							'client_id'     => $s['dbx_key'],
							'client_secret' => $s['dbx_secret'],
						)
					),
				)
			);
			$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			if ( empty( $data['access_token'] ) ) {
				throw new Exception( self::http_error( $res, 'Dropbox' ) );
			}
			set_transient( 'trp_dbx_token', $data['access_token'], max( 300, (int) ( isset( $data['expires_in'] ) ? $data['expires_in'] : 14400 ) - 300 ) );
			return $data['access_token'];
		}
		if ( '' !== $s['dbx_token'] ) {
			return $s['dbx_token'];
		}
		throw new Exception( __( 'Connect Dropbox first (or paste an access token).', 'transara-pro' ) );
	}

	/**
	 * Call the Dropbox API.
	 *
	 * @param array      $s       Settings.
	 * @param string     $url     Endpoint.
	 * @param array|null $json    JSON body (API calls).
	 * @param string     $data    Raw body (content calls).
	 * @param array      $headers More headers.
	 * @param array|null $arg     Dropbox-API-Arg (content calls).
	 * @return array
	 * @throws Exception On errors.
	 */
	private static function dbx_call( $s, $url, $json = null, $data = '', $headers = array(), $arg = null ) {
		$headers['Authorization'] = 'Bearer ' . self::dbx_token( $s );
		if ( null !== $arg ) {
			$headers['Dropbox-API-Arg'] = (string) wp_json_encode( $arg );
			$headers['Content-Type']    = 'application/octet-stream';
			$body                       = $data;
		} else {
			$headers['Content-Type'] = 'application/json';
			$body                    = null === $json ? 'null' : (string) wp_json_encode( $json );
		}
		$res  = wp_remote_post(
			$url,
			array(
				'timeout' => 120,
				'headers' => $headers,
				'body'    => $body,
			)
		);
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( is_wp_error( $res ) || ( 200 !== $code && 206 !== $code ) ) {
			if ( 409 === $code && false !== strpos( $url, 'delete_v2' ) ) {
				return $res;
			}
			if ( 401 === $code ) {
				delete_transient( 'trp_dbx_token' );
			}
			throw new Exception( self::http_error( $res, 'Dropbox' ) );
		}
		return $res;
	}

	/**
	 * Upload to Dropbox (upload sessions in 8 MB parts).
	 *
	 * @param array  $s        Settings.
	 * @param string $file     File.
	 * @param string $name     Name.
	 * @param array  $st       State.
	 * @param int    $deadline Time to stop.
	 * @return string|null
	 * @throws Exception On errors.
	 */
	private static function dbx_upload( $s, $file, $name, &$st, $deadline ) {
		$path   = self::dbx_path( $s, $name );
		$size   = (int) filesize( $file );
		$chunk  = 8 * MB_IN_BYTES;
		$commit = array(
			'path'       => $path,
			'mode'       => 'overwrite',
			'autorename' => false,
			'mute'       => true,
		);
		if ( $size <= $chunk ) {
			$res  = self::dbx_call( $s, 'https://content.dropboxapi.com/2/files/upload', null, (string) file_get_contents( $file ), array(), $commit );
			$data = json_decode( wp_remote_retrieve_body( $res ), true );
			return isset( $data['path_lower'] ) ? $data['path_lower'] : strtolower( $path );
		}
		if ( empty( $st['session'] ) ) {
			$res  = self::dbx_call( $s, 'https://content.dropboxapi.com/2/files/upload_session/start', null, self::read_chunk( $file, 0, $chunk ), array(), array( 'close' => false ) );
			$data = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( empty( $data['session_id'] ) ) {
				throw new Exception( __( 'Dropbox did not start the upload.', 'transara-pro' ) );
			}
			$st = array(
				'session' => $data['session_id'],
				'offset'  => min( $chunk, $size ),
			);
		}
		while ( time() < $deadline ) {
			$cursor = array(
				'session_id' => $st['session'],
				'offset'     => $st['offset'],
			);
			$data   = self::read_chunk( $file, $st['offset'], $chunk );
			if ( $st['offset'] + strlen( $data ) >= $size ) {
				$res  = self::dbx_call(
					$s,
					'https://content.dropboxapi.com/2/files/upload_session/finish',
					null,
					$data,
					array(),
					array(
						'cursor' => $cursor,
						'commit' => $commit,
					)
				);
				$info = json_decode( wp_remote_retrieve_body( $res ), true );
				return isset( $info['path_lower'] ) ? $info['path_lower'] : strtolower( $path );
			}
			self::dbx_call(
				$s,
				'https://content.dropboxapi.com/2/files/upload_session/append_v2',
				null,
				$data,
				array(),
				array(
					'cursor' => $cursor,
					'close'  => false,
				)
			);
			$st['offset'] += strlen( $data );
		}
		return null;
	}

	/**
	 * Dropbox page to get an authorisation code.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private static function dbx_auth_url( $s ) {
		return add_query_arg(
			array(
				'client_id'         => rawurlencode( $s['dbx_key'] ),
				'response_type'     => 'code',
				'token_access_type' => 'offline',
			),
			'https://www.dropbox.com/oauth2/authorize'
		);
	}

	/*
	 * Google Drive.
	 */

	/**
	 * Address Google sends people back to after connecting.
	 *
	 * @return string
	 */
	private static function gd_redirect() {
		return admin_url( 'admin-post.php' );
	}

	/**
	 * Google access token from the refresh token.
	 *
	 * @param array $s Settings.
	 * @return string
	 * @throws Exception When it cannot be had.
	 */
	private static function gd_token( $s ) {
		if ( '' === $s['gd_refresh'] || '' === $s['gd_client'] ) {
			throw new Exception( __( 'Connect Google Drive first.', 'transara-pro' ) );
		}
		$cached = get_transient( 'trp_gd_token' );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}
		$res  = wp_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type'    => 'refresh_token',
					'refresh_token' => $s['gd_refresh'],
					'client_id'     => $s['gd_client'],
					'client_secret' => $s['gd_secret'],
				),
			)
		);
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( empty( $data['access_token'] ) ) {
			throw new Exception( self::http_error( $res, 'Google' ) );
		}
		set_transient( 'trp_gd_token', $data['access_token'], max( 300, (int) ( isset( $data['expires_in'] ) ? $data['expires_in'] : 3600 ) - 300 ) );
		return $data['access_token'];
	}

	/**
	 * Call the Google Drive API.
	 *
	 * @param array  $s       Settings.
	 * @param string $method  Method.
	 * @param string $url     Address.
	 * @param string $body    Body.
	 * @param array  $headers More headers.
	 * @param array  $ok      More status codes that are not errors.
	 * @return array
	 * @throws Exception On errors.
	 */
	private static function gd_call( $s, $method, $url, $body = '', $headers = array(), $ok = array() ) {
		$headers['Authorization'] = 'Bearer ' . self::gd_token( $s );
		$res                      = wp_remote_request(
			$url,
			array(
				'method'  => $method,
				'timeout' => 120,
				'headers' => $headers,
				'body'    => $body,
			)
		);
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( is_wp_error( $res ) || ( ( $code < 200 || $code >= 300 ) && ! in_array( $code, $ok, true ) ) ) {
			if ( 'DELETE' === $method && 404 === $code ) {
				return $res;
			}
			if ( 401 === $code ) {
				delete_transient( 'trp_gd_token' );
			}
			throw new Exception( self::http_error( $res, 'Google Drive' ) );
		}
		return $res;
	}

	/**
	 * Drive folder for backups (the one set, or a "Transara Backups" folder made once).
	 *
	 * @param array $s Settings.
	 * @return string
	 * @throws Exception On errors.
	 */
	private static function gd_folder( $s ) {
		if ( '' !== trim( (string) $s['gd_folder'] ) ) {
			return trim( (string) $s['gd_folder'] );
		}
		$res  = self::gd_call(
			$s,
			'POST',
			'https://www.googleapis.com/drive/v3/files',
			(string) wp_json_encode(
				array(
					'name'     => 'Transara Backups',
					'mimeType' => 'application/vnd.google-apps.folder',
				)
			),
			array( 'Content-Type' => 'application/json; charset=UTF-8' )
		);
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $data['id'] ) ) {
			throw new Exception( __( 'The Google Drive folder could not be made.', 'transara-pro' ) );
		}
		self::save_settings( array( 'gd_folder' => sanitize_text_field( $data['id'] ) ) );
		return $data['id'];
	}

	/**
	 * Upload to Google Drive (resumable upload in 8 MB parts).
	 *
	 * @param array  $s        Settings.
	 * @param string $file     File.
	 * @param string $name     Name.
	 * @param array  $st       State.
	 * @param int    $deadline Time to stop.
	 * @return string|null
	 * @throws Exception On errors.
	 */
	private static function gd_upload( $s, $file, $name, &$st, $deadline ) {
		$size = (int) filesize( $file );
		if ( empty( $st['session'] ) ) {
			$res      = self::gd_call(
				$s,
				'POST',
				'https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id',
				(string) wp_json_encode(
					array(
						'name'    => $name,
						'parents' => array( self::gd_folder( $s ) ),
					)
				),
				array(
					'Content-Type'            => 'application/json; charset=UTF-8',
					'X-Upload-Content-Type'   => 'application/octet-stream',
					'X-Upload-Content-Length' => (string) $size,
				)
			);
			$location = (string) wp_remote_retrieve_header( $res, 'location' );
			if ( 0 !== strpos( $location, 'https://' ) ) {
				throw new Exception( __( 'Google Drive did not start the upload.', 'transara-pro' ) );
			}
			$st = array(
				'session' => $location,
				'offset'  => 0,
			);
		}
		$chunk = 8 * MB_IN_BYTES;
		while ( time() < $deadline ) {
			$data = self::read_chunk( $file, $st['offset'], $chunk );
			$end  = $st['offset'] + strlen( $data ) - 1;
			$res  = self::gd_call(
				$s,
				'PUT',
				$st['session'],
				$data,
				array( 'Content-Range' => 0 === $size ? 'bytes */0' : 'bytes ' . $st['offset'] . '-' . $end . '/' . $size ),
				array( 308 )
			);
			$code = (int) wp_remote_retrieve_response_code( $res );
			if ( 200 === $code || 201 === $code ) {
				$info = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( empty( $info['id'] ) ) {
					throw new Exception( __( 'Google Drive did not confirm the upload.', 'transara-pro' ) );
				}
				return $info['id'];
			}
			// 308: Google says how much it has.
			$range        = (string) wp_remote_retrieve_header( $res, 'range' );
			$st['offset'] = preg_match( '/bytes=0-(\d+)/', $range, $m ) ? (int) $m[1] + 1 : $st['offset'] + strlen( $data );
		}
		return null;
	}

	/*
	 * FTP.
	 */

	/**
	 * Remote folder.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private static function ftp_dir( $s ) {
		return '/' . trim( (string) $s['ftp_path'], '/' );
	}

	/**
	 * Connect, log in and go to the backup folder (made if needed).
	 *
	 * @param array $s Settings.
	 * @return resource|object
	 * @throws Exception On errors.
	 */
	private static function ftp_connect( $s ) {
		if ( ! function_exists( 'ftp_connect' ) ) {
			throw new Exception( __( 'This server\'s PHP has no FTP support. Ask your host to enable the FTP extension.', 'transara-pro' ) );
		}
		$host = trim( (string) $s['ftp_host'] );
		if ( '' === $host ) {
			throw new Exception( __( 'Fill in the FTP server.', 'transara-pro' ) );
		}
		$port = (int) $s['ftp_port'] ? (int) $s['ftp_port'] : 21;
		if ( $s['ftp_ssl'] ) {
			if ( ! function_exists( 'ftp_ssl_connect' ) ) {
				throw new Exception( __( 'This server\'s PHP cannot use FTPS.', 'transara-pro' ) );
			}
			$c = @ftp_ssl_connect( $host, $port, 20 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Reported below.
		} else {
			$c = @ftp_connect( $host, $port, 20 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Reported below.
		}
		if ( ! $c ) {
			/* translators: %s: server. */
			throw new Exception( sprintf( __( 'Could not connect to %s.', 'transara-pro' ), $host ) );
		}
		if ( ! @ftp_login( $c, (string) $s['ftp_user'], (string) $s['ftp_pass'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Reported below.
			ftp_close( $c );
			throw new Exception( __( 'The FTP user name or password was not accepted.', 'transara-pro' ) );
		}
		ftp_pasv( $c, (bool) $s['ftp_passive'] );
		$dir = self::ftp_dir( $s );
		if ( ! @ftp_chdir( $c, $dir ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Made below.
			$path = '';
			foreach ( array_filter( explode( '/', $dir ), 'strlen' ) as $part ) {
				$path .= '/' . $part;
				if ( ! @ftp_chdir( $c, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Made below.
					@ftp_mkdir( $c, $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Checked below.
				}
			}
			if ( ! @ftp_chdir( $c, $dir ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Reported below.
				ftp_close( $c );
				/* translators: %s: folder. */
				throw new Exception( sprintf( __( 'The folder %s could not be made on the FTP server.', 'transara-pro' ), $dir ) );
			}
		}
		return $c;
	}

	/**
	 * Upload by FTP; a transfer cut off by the time limit continues where it stopped.
	 *
	 * @param array  $s        Settings.
	 * @param string $file     File.
	 * @param string $name     Name.
	 * @param array  $st       State.
	 * @param int    $deadline Time to stop.
	 * @return string|null
	 * @throws Exception On errors.
	 */
	private static function ftp_upload( $s, $file, $name, &$st, $deadline ) {
		$c    = self::ftp_connect( $s );
		$size = (int) filesize( $file );
		$pos  = empty( $st['started'] ) ? 0 : max( 0, (int) ftp_size( $c, $name ) );
		$st   = array( 'started' => 1 );
		$fh   = fopen( $file, 'rb' );
		fseek( $fh, $pos );
		$ret = ftp_nb_fput( $c, $name, $fh, FTP_BINARY, $pos );
		while ( FTP_MOREDATA === $ret && time() < $deadline ) {
			$ret = ftp_nb_continue( $c );
		}
		fclose( $fh );
		if ( FTP_MOREDATA === $ret ) {
			ftp_close( $c );
			return null;
		}
		$remote = (int) ftp_size( $c, $name );
		ftp_close( $c );
		if ( FTP_FINISHED !== $ret || ( $remote >= 0 && $remote !== $size ) ) {
			throw new Exception( __( 'The FTP upload did not finish.', 'transara-pro' ) );
		}
		return self::ftp_dir( $s ) . '/' . $name;
	}

	/**
	 * Download by FTP (continues where it stopped).
	 *
	 * @param array  $s        Settings.
	 * @param string $ref      Remote path.
	 * @param string $local    Local file.
	 * @param int    $deadline Time to stop.
	 * @return bool
	 * @throws Exception On errors.
	 */
	private static function ftp_download( $s, $ref, $local, $deadline ) {
		$c = self::ftp_connect( $s );
		clearstatcache();
		$pos = is_file( $local ) ? (int) filesize( $local ) : 0;
		$fh  = fopen( $local, 'ab' );
		$ret = ftp_nb_fget( $c, $fh, $ref, FTP_BINARY, $pos );
		while ( FTP_MOREDATA === $ret && time() < $deadline ) {
			$ret = ftp_nb_continue( $c );
		}
		fclose( $fh );
		ftp_close( $c );
		if ( FTP_FAILED === $ret ) {
			throw new Exception( __( 'The FTP download failed.', 'transara-pro' ) );
		}
		return FTP_FINISHED === $ret;
	}

	/*
	 * Admin.
	 */

	/**
	 * Admin page.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function pages( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Backups', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/**
	 * Script on the Backups screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_script( 'trp-backups', TRP_URL . 'assets/js/backups.js', array(), TRP_VERSION, true );
		wp_localize_script(
			'trp-backups',
			'trpBackups',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'trp_backup_status' ),
				'running' => self::running() ? 1 : 0,
				'confirm' => __( 'Type RESTORE to confirm.', 'transara-pro' ),
				'loggedOut' => __( 'Finished. Please reload the page (you may need to log in again).', 'transara-pro' ),
			)
		);
	}

	/**
	 * Check the person may manage backups.
	 *
	 * @param string $nonce Nonce action.
	 */
	private static function guard( $nonce ) {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( $nonce );
	}

	/**
	 * Back to the Backups screen.
	 */
	private static function back() {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Save settings (and test the destination or look for backups there).
	 */
	public static function handle_save() {
		self::guard( 'trp_backups_save' );
		$in  = isset( $_POST['bk'] ) && is_array( $_POST['bk'] ) ? wp_unslash( $_POST['bk'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value cleaned below.
		$old = self::settings();
		$new = array();
		$txt = static function ( $key ) use ( $in, $old ) {
			return isset( $in[ $key ] ) ? trim( sanitize_text_field( (string) $in[ $key ] ) ) : $old[ $key ];
		};
		$new['schedule'] = in_array( $txt( 'schedule' ), array( 'off', 'daily', 'weekly', 'monthly' ), true ) ? $txt( 'schedule' ) : 'off';
		$new['keep']     = max( 1, min( 100, absint( $txt( 'keep' ) ) ) );
		$new['dest']     = isset( self::destinations()[ $txt( 'dest' ) ] ) ? $txt( 'dest' ) : 'local';
		foreach ( array( 'files', 'core', 'keep_local', 'ftp_ssl', 'ftp_passive' ) as $key ) {
			$new[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 's3_endpoint', 's3_region', 's3_bucket', 's3_key', 's3_path', 'dbx_key', 'dbx_path', 'gd_client', 'gd_folder', 'ftp_host', 'ftp_user', 'ftp_path' ) as $key ) {
			$new[ $key ] = $txt( $key );
		}
		$new['ftp_port'] = max( 1, min( 65535, absint( $txt( 'ftp_port' ) ) ) );
		// Keys and passwords: an empty box keeps the saved one; "forget" removes them.
		foreach ( self::$secrets as $key ) {
			$value       = isset( $in[ $key ] ) ? trim( sanitize_text_field( (string) $in[ $key ] ) ) : '';
			$new[ $key ] = '' !== $value ? $value : $old[ $key ];
			if ( ! empty( $in[ 'forget_' . $key ] ) ) {
				$new[ $key ] = '';
			}
		}
		if ( $new['gd_client'] !== $old['gd_client'] || $new['gd_refresh'] !== $old['gd_refresh'] ) {
			delete_transient( 'trp_gd_token' );
		}
		if ( $new['dbx_key'] !== $old['dbx_key'] || $new['dbx_refresh'] !== $old['dbx_refresh'] || $new['dbx_token'] !== $old['dbx_token'] ) {
			delete_transient( 'trp_dbx_token' );
		}
		// Dropbox: swap the authorisation code for a lasting refresh token.
		$code = isset( $in['dbx_code'] ) ? trim( sanitize_text_field( (string) $in['dbx_code'] ) ) : '';
		if ( '' !== $code && '' !== $new['dbx_key'] ) {
			$res  = wp_remote_post(
				'https://api.dropboxapi.com/oauth2/token',
				array(
					'timeout' => 20,
					'body'    => array_filter(
						array(
							'grant_type'    => 'authorization_code',
							'code'          => $code,
							'client_id'     => $new['dbx_key'],
							'client_secret' => $new['dbx_secret'],
						)
					),
				)
			);
			$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			if ( ! empty( $data['refresh_token'] ) ) {
				$new['dbx_refresh'] = sanitize_text_field( $data['refresh_token'] );
				delete_transient( 'trp_dbx_token' );
				Transara_Admin::flash( __( 'Dropbox is connected.', 'transara-pro' ) );
			} else {
				Transara_Admin::flash( self::http_error( $res, 'Dropbox' ), 'error' );
			}
		}
		self::save_settings( $new );
		if ( $new['schedule'] !== $old['schedule'] || ! wp_next_scheduled( 'trp_backup_cron' ) ) {
			self::reschedule( $new['schedule'] );
		}
		if ( ! empty( $_POST['test'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in guard().
			$problem = self::dest_test( $new['dest'], self::settings() );
			if ( '' === $problem ) {
				/* translators: %s: destination. */
				Transara_Admin::flash( sprintf( __( 'Saved. %s works: a test file was uploaded and deleted again.', 'transara-pro' ), self::dest_name( $new['dest'] ) ) );
			} else {
				/* translators: %s: problem. */
				Transara_Admin::flash( sprintf( __( 'Saved, but the test did not work: %s', 'transara-pro' ), $problem ), 'error' );
			}
		} elseif ( ! empty( $_POST['scan'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in guard().
			self::scan( $new['dest'] );
		} else {
			Transara_Admin::flash( __( 'Backup settings saved.', 'transara-pro' ) );
		}
		self::back();
	}

	/**
	 * Add backups found at the destination to the list (after moving to a new server, for example).
	 *
	 * @param string $dest Destination.
	 */
	private static function scan( $dest ) {
		if ( 'local' === $dest ) {
			Transara_Admin::flash( __( 'Choose an off-site destination first.', 'transara-pro' ), 'error' );
			return;
		}
		try {
			$found = self::dest_list( $dest, self::settings() );
		} catch ( Exception $e ) {
			Transara_Admin::flash( $e->getMessage(), 'error' );
			return;
		}
		$list  = self::entries();
		$added = 0;
		$new   = array();
		foreach ( $found as $name => $info ) {
			if ( ! preg_match( '/^(backup-(\d{8})-(\d{6})-[a-z0-9]{6})-(db|files-\d+)\.zip$/', $name, $m ) || isset( $list[ $m[1] ] ) ) {
				continue;
			}
			if ( ! isset( $new[ $m[1] ] ) ) {
				$time         = strtotime( $m[2] . 'T' . $m[3] . 'Z' );
				$new[ $m[1] ] = array(
					'id'     => $m[1],
					'type'   => 'backup',
					'time'   => $time ? $time : time(),
					'parts'  => array(),
					'files'  => 0,
					'core'   => 0,
					'dest'   => $dest,
					'remote' => array(),
					'local'  => 0,
					'manual' => 0,
				);
			}
			$new[ $m[1] ]['parts'][ $name ]  = (int) $info[1];
			$new[ $m[1] ]['remote'][ $name ] = $info[0];
			if ( 'db' !== $m[4] ) {
				$new[ $m[1] ]['files'] = 1;
			}
		}
		foreach ( $new as $id => $entry ) {
			// Only complete backups (with their database archive).
			if ( isset( $entry['parts'][ $id . '-db.zip' ] ) ) {
				ksort( $entry['parts'] );
				$list[ $id ] = $entry;
				++$added;
			}
		}
		self::save_entries( $list );
		/* translators: %d: number of backups. */
		Transara_Admin::flash( sprintf( _n( '%d backup found at the destination was added to the list.', '%d backups found at the destination were added to the list.', $added, 'transara-pro' ), $added ) );
	}

	/**
	 * Google sends people back here after they allow access.
	 */
	public static function handle_google_return() {
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The state carries a nonce, checked below.
		if ( 0 !== strpos( $state, 'trp_gdrive.' ) ) {
			return;
		}
		if ( ! current_user_can( Transara_Admin::cap() ) || ! wp_verify_nonce( substr( $state, 11 ), 'trp_gdrive' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The state carries a nonce, checked below.
		$s    = self::settings();
		if ( '' === $code ) {
			Transara_Admin::flash( __( 'Google Drive was not connected.', 'transara-pro' ), 'error' );
			self::back();
		}
		$res  = wp_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type'    => 'authorization_code',
					'code'          => $code,
					'client_id'     => $s['gd_client'],
					'client_secret' => $s['gd_secret'],
					'redirect_uri'  => self::gd_redirect(),
				),
			)
		);
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( empty( $data['refresh_token'] ) ) {
			Transara_Admin::flash( self::http_error( $res, 'Google' ), 'error' );
			self::back();
		}
		self::save_settings( array( 'gd_refresh' => sanitize_text_field( $data['refresh_token'] ) ) );
		delete_transient( 'trp_gd_token' );
		Transara_Admin::flash( __( 'Google Drive is connected.', 'transara-pro' ) );
		self::back();
	}

	/**
	 * Back up now.
	 */
	public static function handle_now() {
		self::guard( 'trp_backup_now' );
		if ( self::start_backup( true ) ) {
			Transara_Admin::flash( __( 'Backup started. It runs in the background; you can leave this page.', 'transara-pro' ) );
		} else {
			Transara_Admin::flash( __( 'A backup or restore is already running.', 'transara-pro' ), 'warning' );
		}
		self::back();
	}

	/**
	 * Stop the running job.
	 */
	public static function handle_cancel() {
		self::guard( 'trp_backup_cancel' );
		$job = self::job();
		if ( isset( $job['status'] ) && 'running' === $job['status'] ) {
			if ( 'restore' === $job['type'] && ! empty( $job['swapped'] ) ) {
				Transara_Admin::flash( __( 'The restore is almost done and cannot be stopped now.', 'transara-pro' ), 'warning' );
				self::back();
			}
			self::fail( $job, 'cancelled' );
			delete_option( self::LOCK );
			Transara_Admin::flash( __( 'Stopped.', 'transara-pro' ) );
		}
		self::back();
	}

	/**
	 * Delete a backup.
	 */
	public static function handle_delete() {
		self::guard( 'trp_backup_delete' );
		$id   = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in guard().
		$list = self::entries();
		if ( isset( $list[ $id ] ) ) {
			self::delete_entry( $list[ $id ] );
			unset( $list[ $id ] );
			self::save_entries( $list );
			Transara_Admin::flash( __( 'Backup deleted.', 'transara-pro' ) );
		}
		self::back();
	}

	/**
	 * Restore a backup (after typing RESTORE).
	 */
	public static function handle_restore() {
		self::guard( 'trp_backup_restore' );
		$id      = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in guard().
		$confirm = isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in guard().
		if ( 'RESTORE' !== $confirm ) {
			Transara_Admin::flash( __( 'Nothing was restored: type RESTORE in capitals to confirm.', 'transara-pro' ), 'error' );
			self::back();
		}
		$problem = self::start_restore( $id );
		if ( '' === $problem ) {
			Transara_Admin::flash( __( 'Restore started. A safety copy of your current database is saved first. Keep this page open to follow it.', 'transara-pro' ) );
		} else {
			Transara_Admin::flash( $problem, 'error' );
		}
		self::back();
	}

	/**
	 * Download an archive (admins only, through WordPress, never from the folder directly).
	 */
	public static function handle_download() {
		self::guard( 'trp_backup_download' );
		$id   = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in guard().
		$name = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in guard().
		$list = self::entries();
		if ( ! isset( $list[ $id ]['parts'][ $name ] ) || ! preg_match( '/^[a-z0-9\-]+\.zip$/', $name ) ) {
			wp_die( esc_html__( 'That backup was not found.', 'transara-pro' ), 404 );
		}
		try {
			$file = self::dir() . '/' . $name;
		} catch ( Exception $e ) {
			wp_die( esc_html( $e->getMessage() ) );
		}
		if ( ! is_file( $file ) ) {
			wp_die( esc_html__( 'This archive is not on this server (only at the off-site destination). Download it from there.', 'transara-pro' ), 404 );
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'Content-Length: ' . filesize( $file ) );
		header( 'X-Content-Type-Options: nosniff' );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		$fh = fopen( $file, 'rb' );
		while ( $fh && ! feof( $fh ) ) {
			echo fread( $fh, 1048576 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file download.
			flush();
		}
		if ( $fh ) {
			fclose( $fh );
		}
		exit;
	}

	/**
	 * Progress (and a push to the running job while someone watches).
	 */
	public static function ajax_status() {
		check_ajax_referer( 'trp_backup_status' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_send_json_error( null, 403 );
		}
		$job = self::running() ? self::tick( 8 ) : self::job();
		wp_send_json_success(
			array(
				'status'  => isset( $job['status'] ) ? $job['status'] : '',
				'text'    => self::progress( $job ),
				'message' => isset( $job['message'] ) ? $job['message'] : '',
			)
		);
	}

	/**
	 * What the job is doing, in words.
	 *
	 * @param array $job Job.
	 * @return string
	 */
	public static function progress( $job ) {
		if ( empty( $job['status'] ) || 'running' !== $job['status'] ) {
			return '';
		}
		$step   = $job['steps'][ $job['step'] ];
		$tables = static function ( $st ) {
			return sprintf(
				/* translators: 1: table number, 2: tables, 3: rows. */
				__( 'table %1$s of %2$s, %3$s rows', 'transara-pro' ),
				number_format_i18n( min( count( $st['tables'] ), $st['t'] + 1 ) ),
				number_format_i18n( count( $st['tables'] ) ),
				number_format_i18n( $st['rows'] )
			);
		};
		switch ( $step ) {
			case 'db':
				return __( 'Saving the database', 'transara-pro' ) . ( empty( $job['db'] ) ? '…' : ': ' . $tables( $job['db'] ) );
			case 'db_zip':
			case 'safety_zip':
				return __( 'Packing the database…', 'transara-pro' );
			case 'list':
				/* translators: %s: number of files. */
				return sprintf( __( 'Listing files: %s found', 'transara-pro' ), number_format_i18n( isset( $job['list']['count'] ) ? $job['list']['count'] : 0 ) );
			case 'zip':
				/* translators: 1: files done, 2: files. */
				return sprintf( __( 'Packing files: %1$s of %2$s', 'transara-pro' ), number_format_i18n( $job['zip']['done'] ), number_format_i18n( $job['list']['count'] ) );
			case 'upload':
				/* translators: 1: destination, 2: archive number, 3: archives. */
				return sprintf( __( 'Copying to %1$s: archive %2$s of %3$s', 'transara-pro' ), self::dest_name( $job['dest'] ), number_format_i18n( isset( $job['up']['i'] ) ? $job['up']['i'] + 1 : 1 ), number_format_i18n( count( $job['parts'] ) ) );
			case 'download':
				return __( 'Downloading the backup…', 'transara-pro' );
			case 'safety':
				return __( 'Saving a safety copy of your current database', 'transara-pro' ) . ( empty( $job['safety'] ) ? '…' : ': ' . $tables( $job['safety'] ) );
			case 'unzip_db':
				return __( 'Unpacking the database…', 'transara-pro' );
			case 'files':
				/* translators: %s: number of files. */
				return sprintf( __( 'Restoring files: %s done', 'transara-pro' ), number_format_i18n( isset( $job['fx']['count'] ) ? $job['fx']['count'] : 0 ) );
			case 'import':
				/* translators: %s: percentage. */
				return sprintf( __( 'Restoring the database: %s%%', 'transara-pro' ), number_format_i18n( $job['import']['size'] ? floor( 100 * $job['import']['offset'] / $job['import']['size'] ) : 100 ) );
			default:
				return __( 'Finishing…', 'transara-pro' );
		}
	}

	/**
	 * Card on the Transara dashboard.
	 */
	public static function dashboard_card() {
		$last = null;
		foreach ( self::entries() as $entry ) {
			if ( 'backup' === $entry['type'] ) {
				$last = $entry;
				break;
			}
		}
		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Backups', 'transara-pro' ) . '</h2>';
		if ( $last ) {
			echo '<p class="transara-big">' . esc_html( human_time_diff( (int) $last['time'] ) ) . '</p><p>' . esc_html__( 'since the last backup', 'transara-pro' ) . '</p>';
		} else {
			echo '<p class="transara-warn">' . esc_html__( 'No backup yet.', 'transara-pro' ) . '</p>';
		}
		echo '<p><a class="button button-secondary" href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Backups', 'transara-pro' ) . '</a></p></section>';
	}

	/**
	 * Screen.
	 */
	public static function page() {
		Transara_Admin::header( self::PAGE );
		$s    = self::settings();
		$job  = self::job();
		$list = self::entries();
		$last = null;
		foreach ( $list as $entry ) {
			if ( 'backup' === $entry['type'] ) {
				$last = $entry;
				break;
			}
		}
		$next = wp_next_scheduled( 'trp_backup_cron' );
		$fmt  = get_option( 'date_format' ) . ' H:i';

		echo '<div class="transara-grid">';
		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Last backup', 'transara-pro' ) . '</h2>';
		if ( $last ) {
			echo '<p class="transara-big">' . esc_html( human_time_diff( (int) $last['time'] ) ) . '</p><p>' . esc_html( wp_date( $fmt, (int) $last['time'] ) . ' · ' . size_format( array_sum( $last['parts'] ), 1 ) ) . '</p>';
		} else {
			echo '<p class="transara-warn">' . esc_html__( 'No backup yet.', 'transara-pro' ) . '</p>';
		}
		echo '</section><section class="transara-card transara-stat"><h2>' . esc_html__( 'Next backup', 'transara-pro' ) . '</h2>';
		if ( 'off' !== $s['schedule'] && $next ) {
			echo '<p class="transara-big">' . esc_html( wp_date( 'j M', $next ) ) . '</p><p>' . esc_html( wp_date( $fmt, $next ) ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'Automatic backups are off.', 'transara-pro' ) . '</p>';
		}
		echo '</section><section class="transara-card"><h2>' . esc_html__( 'Back up now', 'transara-pro' ) . '</h2>';
		$running = isset( $job['status'] ) && 'running' === $job['status'];
		echo '<p id="trp-backup-progress" aria-live="polite">';
		if ( $running ) {
			echo esc_html( self::progress( $job ) );
		} elseif ( ! empty( $job['status'] ) && 'failed' === $job['status'] && 'cancelled' !== $job['message'] ) {
			/* translators: %s: reason. */
			echo '<span class="transara-warn">' . esc_html( sprintf( 'restore' === $job['type'] ? __( 'The last restore failed: %s', 'transara-pro' ) : __( 'The last backup failed: %s', 'transara-pro' ), $job['message'] ) ) . '</span>';
		} elseif ( ! empty( $job['message'] ) && 'done' === $job['status'] && ! empty( $job['finished'] ) && $job['finished'] > time() - DAY_IN_SECONDS ) {
			echo esc_html( $job['message'] );
		} else {
			echo esc_html__( 'Saves your database and files now.', 'transara-pro' );
		}
		echo '</p><p>';
		if ( $running ) {
			echo Transara_Admin::action_button( 'trp_backup_cancel', __( 'Stop', 'transara-pro' ), 'secondary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		} else {
			echo Transara_Admin::action_button( 'trp_backup_now', __( 'Back up now', 'transara-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		}
		echo '</p></section></div>';

		// Backups.
		echo '<section class="transara-card"><h2>' . esc_html__( 'Your backups', 'transara-pro' ) . '</h2>';
		if ( ! $list ) {
			echo '<p>' . esc_html__( 'No backups yet. Click "Back up now" or turn on automatic backups below.', 'transara-pro' ) . '</p>';
		} else {
			echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Date', 'transara-pro' ) . '</th><th>' . esc_html__( 'Contents', 'transara-pro' ) . '</th><th>' . esc_html__( 'Size', 'transara-pro' ) . '</th><th>' . esc_html__( 'Stored', 'transara-pro' ) . '</th><th>' . esc_html__( 'Download', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
			$dir = '';
			try {
				$dir = self::dir();
			} catch ( Exception $e ) {
				unset( $e );
			}
			foreach ( $list as $id => $entry ) {
				$what = array( __( 'Database', 'transara-pro' ) );
				if ( $entry['files'] ) {
					$what[] = $entry['core'] ? __( 'all files', 'transara-pro' ) : __( 'files', 'transara-pro' );
				}
				$where = array();
				if ( ! empty( $entry['local'] ) ) {
					$where[] = self::dest_name( 'local' );
				}
				if ( 'local' !== $entry['dest'] && ! empty( $entry['remote'] ) ) {
					$where[] = self::dest_name( $entry['dest'] );
				}
				echo '<tr><td>' . esc_html( wp_date( $fmt, (int) $entry['time'] ) );
				if ( 'safety' === $entry['type'] ) {
					echo '<br><span class="transara-pill is-warn">' . esc_html__( 'Safety copy made before a restore', 'transara-pro' ) . '</span>';
				}
				echo '</td><td>' . esc_html( implode( ', ', $what ) ) . '</td><td>' . esc_html( size_format( array_sum( $entry['parts'] ), 1 ) ) . '</td><td>' . esc_html( implode( ', ', $where ) ) . '</td><td>';
				$links = array();
				foreach ( array_keys( $entry['parts'] ) as $name ) {
					if ( '' === $dir || ! is_file( $dir . '/' . $name ) ) {
						continue;
					}
					$label   = preg_match( '/-files-(\d+)\.zip$/', $name, $m ) ? sprintf( /* translators: %s: archive number. */ __( 'Files %s', 'transara-pro' ), $m[1] ) : __( 'Database', 'transara-pro' );
					$url     = wp_nonce_url(
						add_query_arg(
							array(
								'action' => 'trp_backup_download',
								'id'     => $id,
								'file'   => $name,
							),
							admin_url( 'admin-post.php' )
						),
						'trp_backup_download'
					);
					$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
				}
				echo $links ? implode( ' · ', $links ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				echo '</td><td><details><summary>' . esc_html__( 'Restore', 'transara-pro' ) . '</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="trp-restore-form"><input type="hidden" name="action" value="trp_backup_restore" /><input type="hidden" name="id" value="' . esc_attr( $id ) . '" />';
				wp_nonce_field( 'trp_backup_restore' );
				echo '<p class="description">' . esc_html__( 'Your database (and files, if this backup has them) go back to how they were at this date. Posts, orders and users added since then are lost. A safety copy of your current database is made first. The site address stays as it is now.', 'transara-pro' ) . '</p>';
				echo '<p><label>' . esc_html__( 'Type RESTORE to confirm:', 'transara-pro' ) . ' <input type="text" name="confirm" autocomplete="off" class="regular-text" style="max-width:10em" /></label> ';
				submit_button( __( 'Restore this backup', 'transara-pro' ), 'primary', 'submit', false, $running ? array( 'disabled' => 'disabled' ) : array() );
				echo '</p></form></details> ';
				$del = wp_nonce_url(
					add_query_arg(
						array(
							'action' => 'trp_backup_delete',
							'id'     => $id,
						),
						admin_url( 'admin-post.php' )
					),
					'trp_backup_delete'
				);
				echo '<a class="trp-backup-delete" href="' . esc_url( $del ) . '" onclick="return confirm(this.dataset.confirm)" data-confirm="' . esc_attr__( 'Delete this backup here and at the destination?', 'transara-pro' ) . '">' . esc_html__( 'Delete', 'transara-pro' ) . '</a></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</section>';

		self::settings_form( $s );
		echo '<p class="description">' . esc_html__( 'Backups on this server are kept in a protected folder inside wp-content that visitors cannot open; only admins can download them here. If you delete Transara Pro, the backups on this server are deleted too; copies at your off-site destination stay.', 'transara-pro' ) . '</p>';
		Transara_Admin::footer();
	}

	/**
	 * A text, password or number row.
	 *
	 * @param array  $s     Settings.
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $desc  Description.
	 * @param string $type  text, number or secret.
	 */
	private static function row( $s, $key, $label, $desc = '', $type = 'text' ) {
		$id = 'trp-bk-' . $key;
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'secret' === $type ) {
			// Saved keys are never sent back to the browser.
			$saved = '' !== (string) $s[ $key ];
			echo '<input type="password" class="regular-text" autocomplete="new-password" id="' . esc_attr( $id ) . '" name="bk[' . esc_attr( $key ) . ']" value="" placeholder="' . esc_attr( $saved ? __( 'Saved — leave empty to keep it', 'transara-pro' ) : '' ) . '" />';
			if ( $saved ) {
				echo ' <label><input type="checkbox" name="bk[forget_' . esc_attr( $key ) . ']" value="1" /> ' . esc_html__( 'Forget', 'transara-pro' ) . '</label>';
			}
		} elseif ( 'number' === $type ) {
			echo '<input type="number" class="small-text" min="1" id="' . esc_attr( $id ) . '" name="bk[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $s[ $key ] ) . '" />';
		} else {
			echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="bk[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $s[ $key ] ) . '" />';
		}
		if ( '' !== $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * A switch row.
	 *
	 * @param array  $s     Settings.
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $desc  Description.
	 */
	private static function check( $s, $key, $label, $desc = '' ) {
		echo '<tr><th scope="row"></th><td><input type="hidden" name="bk[' . esc_attr( $key ) . ']" value="0" /><label class="transara-switch"><input type="checkbox" name="bk[' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $s[ $key ] ), true, false ) . ' /><span class="transara-switch__ui" aria-hidden="true"></span> ' . esc_html( $label ) . '</label>' . ( '' !== $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>';
	}

	/**
	 * Settings form.
	 *
	 * @param array $s Settings.
	 */
	private static function settings_form( $s ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_backups_save" />';
		wp_nonce_field( 'trp_backups_save' );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Backup settings', 'transara-pro' ) . '</h2><table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="trp-bk-schedule">' . esc_html__( 'Automatic backups', 'transara-pro' ) . '</label></th><td><select id="trp-bk-schedule" name="bk[schedule]">';
		foreach (
			array(
				'off'     => __( 'Off', 'transara-pro' ),
				'daily'   => __( 'Every day', 'transara-pro' ),
				'weekly'  => __( 'Every week', 'transara-pro' ),
				'monthly' => __( 'Every month', 'transara-pro' ),
			) as $k => $l
		) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['schedule'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'Backups start at about 3 in the morning (site time), when a visit or a cron job wakes WordPress.', 'transara-pro' ) . '</p></td></tr>';
		self::row( $s, 'keep', __( 'Keep the last', 'transara-pro' ), __( 'backups. Older ones are deleted here and at the destination.', 'transara-pro' ), 'number' );
		self::check( $s, 'files', __( 'Include files (uploads, themes and plugins)', 'transara-pro' ), __( 'Cache folders and other backup plugins\' folders are left out.', 'transara-pro' ) );
		self::check( $s, 'core', __( 'Include WordPress itself (wp-admin, wp-includes and wp-config.php)', 'transara-pro' ), __( 'Not needed to restore on the same site: WordPress can be downloaded again. wp-config.php is never overwritten by a restore.', 'transara-pro' ) );
		echo '<tr><th scope="row"><label for="trp-bk-dest">' . esc_html__( 'Send backups to', 'transara-pro' ) . '</label></th><td><select id="trp-bk-dest" name="bk[dest]">';
		foreach ( self::destinations() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['dest'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'A copy away from your server survives if the server fails or is hacked.', 'transara-pro' ) . '</p></td></tr>';
		self::check( $s, 'keep_local', __( 'Also keep the backups on this server', 'transara-pro' ), __( 'Faster to restore, but uses disk space. Off-site copies are downloaded again when you restore.', 'transara-pro' ) );
		echo '</table>';

		echo '<div class="trp-dest" data-dest="s3"><h3>' . esc_html__( 'S3-compatible storage', 'transara-pro' ) . '</h3><table class="form-table" role="presentation">';
		self::row( $s, 's3_endpoint', __( 'Endpoint', 'transara-pro' ), __( 'Leave empty for Amazon S3. Examples: s3.us-west-004.backblazeb2.com, s3.eu-central-1.wasabisys.com, <account id>.r2.cloudflarestorage.com, nyc3.digitaloceanspaces.com.', 'transara-pro' ) );
		self::row( $s, 's3_region', __( 'Region', 'transara-pro' ), __( 'For example us-east-1 (Amazon), us-west-004 (Backblaze), auto (Cloudflare R2), nyc3 (DigitalOcean).', 'transara-pro' ) );
		self::row( $s, 's3_bucket', __( 'Bucket', 'transara-pro' ) );
		self::row( $s, 's3_key', __( 'Access key ID', 'transara-pro' ), __( 'Use a key that can only reach this bucket.', 'transara-pro' ) );
		self::row( $s, 's3_secret', __( 'Secret access key', 'transara-pro' ), '', 'secret' );
		self::row( $s, 's3_path', __( 'Folder in the bucket', 'transara-pro' ) );
		echo '</table></div>';

		echo '<div class="trp-dest" data-dest="dropbox"><h3>' . esc_html__( 'Dropbox', 'transara-pro' ) . '</h3><p class="description">' . esc_html__( 'Create an app at dropbox.com/developers (scoped access, App folder, with files.content.write and files.content.read), then enter its app key and secret, save, click "Get a code from Dropbox", and paste the code here. Or paste an access token instead.', 'transara-pro' ) . '</p><table class="form-table" role="presentation">';
		self::row( $s, 'dbx_key', __( 'App key', 'transara-pro' ) );
		self::row( $s, 'dbx_secret', __( 'App secret', 'transara-pro' ), '', 'secret' );
		if ( '' !== $s['dbx_key'] ) {
			echo '<tr><th scope="row"></th><td><a class="button button-secondary" target="_blank" rel="noopener noreferrer" href="' . esc_url( self::dbx_auth_url( $s ) ) . '">' . esc_html__( 'Get a code from Dropbox', 'transara-pro' ) . '</a> ' . ( '' !== $s['dbx_refresh'] ? '<span class="transara-pill is-ok">' . esc_html__( 'Connected', 'transara-pro' ) . '</span>' : '' ) . '</td></tr>';
		}
		echo '<tr><th scope="row"><label for="trp-bk-dbx_code">' . esc_html__( 'Code from Dropbox', 'transara-pro' ) . '</label></th><td><input type="text" class="regular-text" id="trp-bk-dbx_code" name="bk[dbx_code]" value="" autocomplete="off" /></td></tr>';
		self::row( $s, 'dbx_token', __( 'Or: access token', 'transara-pro' ), __( 'Short-lived tokens stop working after a few hours; the code above gives a lasting connection.', 'transara-pro' ), 'secret' );
		self::row( $s, 'dbx_path', __( 'Folder', 'transara-pro' ) );
		echo '</table></div>';

		echo '<div class="trp-dest" data-dest="gdrive"><h3>' . esc_html__( 'Google Drive', 'transara-pro' ) . '</h3><p class="description">' . esc_html__( 'In the Google Cloud console, turn on the Google Drive API and create an OAuth client of the type "Web application" with this authorised redirect URI:', 'transara-pro' ) . ' <code>' . esc_html( self::gd_redirect() ) . '</code>. ' . esc_html__( 'Enter its client ID and secret, save, then click "Connect Google Drive". Transara can only see the files it makes.', 'transara-pro' ) . '</p><table class="form-table" role="presentation">';
		self::row( $s, 'gd_client', __( 'Client ID', 'transara-pro' ) );
		self::row( $s, 'gd_secret', __( 'Client secret', 'transara-pro' ), '', 'secret' );
		if ( '' !== $s['gd_client'] ) {
			$auth = add_query_arg(
				array(
					'client_id'     => rawurlencode( $s['gd_client'] ),
					'redirect_uri'  => rawurlencode( self::gd_redirect() ),
					'response_type' => 'code',
					'scope'         => rawurlencode( 'https://www.googleapis.com/auth/drive.file' ),
					'access_type'   => 'offline',
					'prompt'        => 'consent',
					'state'         => rawurlencode( 'trp_gdrive.' . wp_create_nonce( 'trp_gdrive' ) ),
				),
				'https://accounts.google.com/o/oauth2/v2/auth'
			);
			echo '<tr><th scope="row"></th><td><a class="button button-secondary" href="' . esc_url( $auth ) . '">' . esc_html__( 'Connect Google Drive', 'transara-pro' ) . '</a> ' . ( '' !== $s['gd_refresh'] ? '<span class="transara-pill is-ok">' . esc_html__( 'Connected', 'transara-pro' ) . '</span>' : '' ) . '</td></tr>';
		}
		self::row( $s, 'gd_refresh', __( 'Or: refresh token', 'transara-pro' ), '', 'secret' );
		self::row( $s, 'gd_folder', __( 'Folder ID', 'transara-pro' ), __( 'Leave empty: a "Transara Backups" folder is made for you.', 'transara-pro' ) );
		echo '</table></div>';

		echo '<div class="trp-dest" data-dest="ftp"><h3>' . esc_html__( 'FTP or FTPS server', 'transara-pro' ) . '</h3><table class="form-table" role="presentation">';
		self::row( $s, 'ftp_host', __( 'Server', 'transara-pro' ) );
		self::row( $s, 'ftp_port', __( 'Port', 'transara-pro' ), '', 'number' );
		self::row( $s, 'ftp_user', __( 'User name', 'transara-pro' ) );
		self::row( $s, 'ftp_pass', __( 'Password', 'transara-pro' ), '', 'secret' );
		self::row( $s, 'ftp_path', __( 'Folder', 'transara-pro' ) );
		self::check( $s, 'ftp_ssl', __( 'Use FTPS (encrypted)', 'transara-pro' ), __( 'Plain FTP sends your password unencrypted. Use FTPS whenever the server supports it.', 'transara-pro' ) );
		self::check( $s, 'ftp_passive', __( 'Passive mode', 'transara-pro' ), __( 'Leave on unless your FTP host says otherwise.', 'transara-pro' ) );
		echo '</table></div>';

		echo '<div class="transara-savebar">';
		submit_button( __( 'Save changes', 'transara-pro' ), 'primary', 'submit', false );
		echo ' ';
		submit_button( __( 'Save and test the destination', 'transara-pro' ), 'secondary', 'test', false );
		echo ' ';
		submit_button( __( 'Find backups at the destination', 'transara-pro' ), 'secondary', 'scan', false );
		echo '</div></section></form>';
	}
}
