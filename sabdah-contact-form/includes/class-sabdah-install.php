<?php
/**
 * Database tables, activation and upgrades.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Install.
 */
class Sabdah_Install {

	const DB_VERSION = '1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 1 );
	}

	/**
	 * Full table name.
	 *
	 * @param string $name forms|form_meta|form_views|entries|entry_meta|entry_notes|drafts.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'sabdah_' . preg_replace( '/[^a-z_]/', '', $name );
	}

	/**
	 * Activation.
	 */
	public static function activate() {
		self::create_tables();
		update_option( 'sabdah_db_version', self::DB_VERSION, false );
		if ( ! get_option( 'sabdah_installed' ) ) {
			update_option( 'sabdah_installed', time(), false );
		}
		do_action( 'sabdah_activated' );
	}

	/**
	 * Deactivation: stop scheduled jobs.
	 */
	public static function deactivate() {
		foreach ( array( 'sabdah_cleanup_drafts', 'sabdah_retention', 'sabdah_daily' ) as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
	}

	/**
	 * Create or update the tables when the version changes.
	 */
	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'sabdah_db_version' ) ) {
			self::activate();
		}
	}

	/**
	 * Tables.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$t = array(
			'forms'       => 'CREATE TABLE ' . self::table( 'forms' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				title varchar(255) NOT NULL DEFAULT '',
				is_active tinyint(1) NOT NULL DEFAULT 1,
				is_trash tinyint(1) NOT NULL DEFAULT 0,
				date_created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				date_updated datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id)
			) $c;",
			'form_meta'   => 'CREATE TABLE ' . self::table( 'form_meta' ) . " (
				form_id bigint(20) unsigned NOT NULL,
				display_meta longtext,
				confirmations longtext,
				notifications longtext,
				PRIMARY KEY  (form_id)
			) $c;",
			'form_views'  => 'CREATE TABLE ' . self::table( 'form_views' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				form_id bigint(20) unsigned NOT NULL,
				date_created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				count int(10) unsigned NOT NULL DEFAULT 1,
				PRIMARY KEY  (id),
				KEY form_date (form_id,date_created)
			) $c;",
			'entries'     => 'CREATE TABLE ' . self::table( 'entries' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				form_id bigint(20) unsigned NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'active',
				is_read tinyint(1) NOT NULL DEFAULT 0,
				is_starred tinyint(1) NOT NULL DEFAULT 0,
				ip varchar(45) NOT NULL DEFAULT '',
				source_url text,
				user_agent varchar(255) NOT NULL DEFAULT '',
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				date_created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				date_updated datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id),
				KEY form_status (form_id,status),
				KEY date_created (date_created)
			) $c;",
			'entry_meta'  => 'CREATE TABLE ' . self::table( 'entry_meta' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				form_id bigint(20) unsigned NOT NULL DEFAULT 0,
				entry_id bigint(20) unsigned NOT NULL,
				meta_key varchar(191) NOT NULL DEFAULT '',
				meta_value longtext,
				PRIMARY KEY  (id),
				KEY entry_id (entry_id),
				KEY form_key (form_id,meta_key)
			) $c;",
			'entry_notes' => 'CREATE TABLE ' . self::table( 'entry_notes' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				entry_id bigint(20) unsigned NOT NULL,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				user_name varchar(250) NOT NULL DEFAULT '',
				date_created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				value longtext,
				note_type varchar(50) NOT NULL DEFAULT 'user',
				PRIMARY KEY  (id),
				KEY entry_id (entry_id)
			) $c;",
			'drafts'      => 'CREATE TABLE ' . self::table( 'drafts' ) . " (
				uuid char(32) NOT NULL,
				form_id bigint(20) unsigned NOT NULL,
				date_created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				ip varchar(45) NOT NULL DEFAULT '',
				email varchar(255) NOT NULL DEFAULT '',
				source_url text,
				submission longtext,
				PRIMARY KEY  (uuid),
				KEY form_id (form_id)
			) $c;",
		);
		foreach ( $t as $sql ) {
			dbDelta( $sql );
		}
	}
}
