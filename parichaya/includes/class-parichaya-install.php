<?php
/**
 * Tables, activation and scheduled clean-up.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Install.
 */
class Parichaya_Install {

	const DB_VERSION = '1';

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( get_option( 'parichaya_db_version' ) !== self::DB_VERSION ) {
			self::tables();
		}
		if ( ! wp_next_scheduled( 'parichaya_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'parichaya_daily' );
		}
	}

	/**
	 * Full table name.
	 *
	 * @param string $name visitors|consents.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'parichaya_' . $name;
	}

	/**
	 * Create or update the tables.
	 */
	public static function tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c        = $wpdb->get_charset_collate();
		$visitors = self::table( 'visitors' );
		$consents = self::table( 'consents' );
		dbDelta(
			"CREATE TABLE {$visitors} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				email varchar(191) NOT NULL DEFAULT '',
				name varchar(191) NOT NULL DEFAULT '',
				source varchar(20) NOT NULL DEFAULT '',
				verified tinyint(1) NOT NULL DEFAULT 0,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				google_sub varchar(64) NOT NULL DEFAULT '',
				consent_version varchar(20) NOT NULL DEFAULT '',
				consent_page varchar(255) NOT NULL DEFAULT '',
				first_seen datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				last_seen datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				visits int(10) unsigned NOT NULL DEFAULT 1,
				PRIMARY KEY  (id),
				UNIQUE KEY email (email),
				KEY source (source),
				KEY last_seen (last_seen)
			) {$c};
			CREATE TABLE {$consents} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				visitor_id bigint(20) unsigned NOT NULL DEFAULT 0,
				choice varchar(10) NOT NULL DEFAULT '',
				source varchar(20) NOT NULL DEFAULT '',
				consent_version varchar(20) NOT NULL DEFAULT '',
				page varchar(255) NOT NULL DEFAULT '',
				created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id),
				KEY visitor_id (visitor_id),
				KEY choice (choice),
				KEY created (created)
			) {$c};"
		);
		update_option( 'parichaya_db_version', self::DB_VERSION, false );
	}

	/**
	 * Activation.
	 */
	public static function activate() {
		self::tables();
		if ( ! get_option( 'parichaya_installed' ) ) {
			update_option( 'parichaya_installed', time(), false );
		}
	}

	/**
	 * Deactivation.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'parichaya_daily' );
	}
}
