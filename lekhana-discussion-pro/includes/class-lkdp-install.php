<?php
/**
 * Database tables and background tasks for every Discussion Pro module.
 *
 * Tables ({prefix}lkdp_…):
 *   votes    – one vote or reaction per visitor per comment.
 *   subs     – follow a discussion / subscribe to an article (double opt-in).
 *   points   – community points.
 *   log      – moderation and reply history (also blocked attempts, comment_id 0).
 *   reports  – reader reports about comments.
 *   blocks   – "hide this person's comments for me".
 *   queue    – emails and digests waiting to be sent.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Install.
 */
class LKDP_Install {

	const DB_VERSION = '1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 5 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'lkdp_deactivate', array( __CLASS__, 'unschedule' ) );
	}

	/**
	 * Create or update the tables after activation or an update.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'lkdp_db_version' ) !== self::DB_VERSION || get_option( 'lkdp_needs_install' ) ) {
			self::tables();
			delete_option( 'lkdp_needs_install' );
			if ( ! get_option( 'lkdp_installed' ) ) {
				update_option( 'lkdp_installed', time(), false );
			}
		}
	}

	/**
	 * Background tasks: "lkdp_hourly" (reviews due, queue, trust scores) and "lkdp_daily" (clean-up, digests).
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'lkdp_hourly' ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', 'lkdp_hourly' );
		}
		if ( ! wp_next_scheduled( 'lkdp_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lkdp_daily' );
		}
	}

	/**
	 * Stop background tasks (also done by the main file on deactivation).
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( 'lkdp_hourly' );
		wp_clear_scheduled_hook( 'lkdp_daily' );
	}

	/**
	 * Table name.
	 *
	 * @param string $name votes, subs, points, log, reports, blocks or queue.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'lkdp_' . $name;
	}

	/**
	 * Create or update all tables.
	 */
	public static function tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c       = $wpdb->get_charset_collate();
		$votes   = self::table( 'votes' );
		$subs    = self::table( 'subs' );
		$points  = self::table( 'points' );
		$log     = self::table( 'log' );
		$reports = self::table( 'reports' );
		$blocks  = self::table( 'blocks' );
		$queue   = self::table( 'queue' );

		dbDelta(
			"CREATE TABLE {$votes} (
  comment_id bigint(20) unsigned NOT NULL,
  user_key varchar(64) NOT NULL,
  value tinyint(4) NOT NULL DEFAULT 0,
  reaction varchar(20) NOT NULL DEFAULT '',
  created datetime NOT NULL,
  PRIMARY KEY  (comment_id,user_key,reaction),
  KEY user_key (user_key)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$subs} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  email varchar(100) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  post_id bigint(20) unsigned NOT NULL DEFAULT 0,
  root_id bigint(20) unsigned NOT NULL DEFAULT 0,
  token char(32) NOT NULL,
  confirmed tinyint(1) NOT NULL DEFAULT 0,
  created datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY post_root (post_id,root_id),
  KEY email (email),
  KEY token (token)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$points} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_key varchar(64) NOT NULL,
  email varchar(100) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  points int(11) NOT NULL DEFAULT 0,
  reason varchar(40) NOT NULL DEFAULT '',
  comment_id bigint(20) unsigned NOT NULL DEFAULT 0,
  created datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_key (user_key),
  KEY created (created),
  KEY comment_id (comment_id)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$log} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  comment_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(40) NOT NULL,
  details text NULL,
  created datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY comment_id (comment_id),
  KEY action_created (action,created),
  KEY created (created)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$reports} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  comment_id bigint(20) unsigned NOT NULL,
  reporter_key varchar(64) NOT NULL DEFAULT '',
  reason varchar(40) NOT NULL DEFAULT '',
  note text NULL,
  status varchar(20) NOT NULL DEFAULT 'open',
  created datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY comment_id (comment_id),
  KEY status (status)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$blocks} (
  blocker_key varchar(64) NOT NULL,
  blocked_key varchar(64) NOT NULL,
  created datetime NOT NULL,
  PRIMARY KEY  (blocker_key,blocked_key),
  KEY blocked_key (blocked_key)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$queue} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kind varchar(20) NOT NULL DEFAULT 'email',
  payload longtext NULL,
  send_after datetime NOT NULL,
  sent tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY due (sent,send_after)
) {$c};"
		);
		update_option( 'lkdp_db_version', self::DB_VERSION, false );
	}
}
