<?php
/**
 * Database tables, background tasks and upgrades.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Install.
 */
class Matam_Install {

	const DB_VERSION = '1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- Five minutes, for post expiry and scheduled layout changes.
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 5 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * A five-minute schedule.
	 *
	 * @param array $s Schedules.
	 * @return array
	 */
	public static function schedules( $s ) {
		$s['matam_five_minutes'] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every five minutes (Matam)', 'matam-blog-manager' ),
		);
		return $s;
	}

	/**
	 * Background tasks: "matam_tick" every five minutes (expiry, scheduled layout changes),
	 * "matam_daily" once a day (freshness scores, link checks, log clean-up).
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'matam_tick' ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'matam_five_minutes', 'matam_tick' );
		}
		if ( ! wp_next_scheduled( 'matam_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'matam_daily' );
		}
	}

	/**
	 * Activation.
	 */
	public static function activate() {
		self::tables();
		if ( ! get_option( 'matam_installed' ) ) {
			update_option( 'matam_installed', time(), false );
		}
		// Custom post types may add addresses.
		update_option( 'matam_flush_rewrite', 1, false );
	}

	/**
	 * Deactivation: stop background tasks.
	 */
	public static function deactivate() {
		foreach ( array( 'matam_tick', 'matam_daily' ) as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
		/**
		 * Matam Blog Manager is being deactivated: add-ons stop their own tasks here.
		 */
		do_action( 'matam_deactivate' );
	}

	/**
	 * Create or update tables when the plugin was updated.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'matam_db_version' ) !== self::DB_VERSION ) {
			self::tables();
		}
		if ( get_option( 'matam_flush_rewrite' ) ) {
			delete_option( 'matam_flush_rewrite' );
			add_action( 'wp_loaded', 'flush_rewrite_rules' );
		}
	}

	/**
	 * Table name.
	 *
	 * @param string $name activity or links.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'matam_' . $name;
	}

	/**
	 * Tables.
	 *
	 * activity: who did what to which post (or comment, layout, term…).
	 * links:    every link found in posts, with its last check result.
	 */
	public static function tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c        = $wpdb->get_charset_collate();
		$activity = self::table( 'activity' );
		$links    = self::table( 'links' );
		dbDelta(
			"CREATE TABLE {$activity} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  object_type varchar(20) NOT NULL DEFAULT 'post',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(40) NOT NULL,
  details text NULL,
  created datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY object (object_type,object_id),
  KEY user_id (user_id),
  KEY created (created)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$links} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  post_id bigint(20) unsigned NOT NULL,
  url varchar(2000) NOT NULL,
  url_hash char(32) NOT NULL,
  internal tinyint(1) NOT NULL DEFAULT 0,
  status smallint NOT NULL DEFAULT 0,
  checked datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY post_url (post_id,url_hash),
  KEY url_hash (url_hash),
  KEY status (status)
) {$c};"
		);
		update_option( 'matam_db_version', self::DB_VERSION, false );
	}
}
