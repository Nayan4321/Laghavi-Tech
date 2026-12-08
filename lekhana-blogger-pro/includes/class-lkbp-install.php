<?php
/**
 * Database tables for every Blogger Pro module, and the hourly background task.
 *
 * Tables (use LKBP_Install::table( 'name' ) for the full name):
 *   snapshots   – saved states of a post (content, SEO, layout, design, links) for comparing and restoring.
 *   topics      – which topic each post belongs to, with a score.
 *   topic_names – topic labels, keywords and pillar post.
 *   gsc         – daily Search Console and Analytics numbers per post.
 *   views       – daily view counts per post.
 *   cannibal    – pairs of posts that compete with each other.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Install.
 */
class LKBP_Install {

	const DB_VERSION = '1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 5 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * Table name.
	 *
	 * @param string $name snapshots, topics, topic_names, gsc, views or cannibal.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'lkbp_' . $name;
	}

	/**
	 * Background tasks: "lkbp_hourly" (the license class schedules "lkbp_daily").
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'lkbp_hourly' ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', 'lkbp_hourly' );
		}
		if ( ! wp_next_scheduled( 'lkbp_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lkbp_daily' );
		}
	}

	/**
	 * Create or update the tables after activation or an update.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'lkbp_db_version' ) !== self::DB_VERSION || get_option( 'lkbp_needs_install' ) ) {
			self::tables();
			delete_option( 'lkbp_needs_install' );
			if ( ! get_option( 'lkbp_installed' ) ) {
				update_option( 'lkbp_installed', time(), false );
			}
		}
	}

	/**
	 * Create the tables (dbDelta keeps existing data and adds what is missing).
	 */
	public static function tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c           = $wpdb->get_charset_collate();
		$snapshots   = self::table( 'snapshots' );
		$topics      = self::table( 'topics' );
		$topic_names = self::table( 'topic_names' );
		$gsc         = self::table( 'gsc' );
		$views       = self::table( 'views' );
		$cannibal    = self::table( 'cannibal' );

		dbDelta(
			"CREATE TABLE {$snapshots} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  post_id bigint(20) unsigned NOT NULL,
  created datetime NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  kind varchar(20) NOT NULL DEFAULT 'content',
  data longtext NOT NULL,
  PRIMARY KEY  (id),
  KEY post_created (post_id,created),
  KEY created (created)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$topics} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  post_id bigint(20) unsigned NOT NULL,
  topic_id bigint(20) unsigned NOT NULL,
  score float NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY post_topic (post_id,topic_id),
  KEY topic_id (topic_id)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$topic_names} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  label varchar(200) NOT NULL DEFAULT '',
  keywords text NULL,
  pillar_id bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$gsc} (
  day date NOT NULL,
  post_id bigint(20) unsigned NOT NULL,
  clicks int(11) unsigned NOT NULL DEFAULT 0,
  impressions int(11) unsigned NOT NULL DEFAULT 0,
  ctr float NOT NULL DEFAULT 0,
  position float NOT NULL DEFAULT 0,
  sessions int(11) unsigned NOT NULL DEFAULT 0,
  engaged int(11) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,post_id),
  KEY post_id (post_id)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$views} (
  post_id bigint(20) unsigned NOT NULL,
  day date NOT NULL,
  views int(11) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (post_id,day),
  KEY day (day)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$cannibal} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  post_a bigint(20) unsigned NOT NULL,
  post_b bigint(20) unsigned NOT NULL,
  score float NOT NULL DEFAULT 0,
  reasons text NULL,
  status varchar(20) NOT NULL DEFAULT 'open',
  updated datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY pair (post_a,post_b),
  KEY status (status)
) {$c};"
		);
		update_option( 'lkbp_db_version', self::DB_VERSION, false );
	}
}
