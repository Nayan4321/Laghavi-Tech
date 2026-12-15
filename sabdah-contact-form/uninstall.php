<?php
/**
 * Uninstall Sabdah Contact Form.
 *
 * Nothing is removed unless "Delete all data when the plugin is deleted" is on in Sabdah > Settings.
 * When it is on: Sabdah tables, options, user settings, scheduled jobs and the uploads/sabdah and
 * uploads/sabdah-logs folders are removed, on every site of a network.
 *
 * @package Sabdah
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove a folder inside the uploads folder, with all its files. Refuses anything outside uploads.
 *
 * @param string $base   Uploads base folder.
 * @param string $folder Folder name directly inside uploads.
 */
if ( ! function_exists( 'sabdah_uninstall_remove_folder' ) ) :
function sabdah_uninstall_remove_folder( $base, $folder ) { // phpcs:ignore Generic.WhiteSpace.ScopeIndent -- Guarded definition.
	$base_real = realpath( $base );
	$path      = trailingslashit( $base ) . $folder;
	if ( ! $base_real || ! is_dir( $path ) || is_link( $path ) ) {
		return;
	}
	$real = realpath( $path );
	if ( ! $real || 0 !== strpos( $real, trailingslashit( $base_real ) ) || dirname( $real ) !== $base_real ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
	$fs = new WP_Filesystem_Direct( null );
	$fs->delete( $real, true, 'd' );
}
endif;

/**
 * Remove Sabdah data from the current site.
 */
if ( ! function_exists( 'sabdah_uninstall_site' ) ) :
function sabdah_uninstall_site() { // phpcs:ignore Generic.WhiteSpace.ScopeIndent -- Guarded definition.
	global $wpdb;

	$settings = get_option( 'sabdah_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
		return false;
	}

	foreach ( array( 'forms', 'form_meta', 'form_views', 'entries', 'entry_meta', 'entry_notes', 'drafts' ) as $name ) {
		$table = $wpdb->prefix . 'sabdah_' . $name;
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Fixed table names, uninstall.
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall clean-up.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( 'sabdah_' ) . '%',
			$wpdb->esc_like( '_transient_sabdah_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_sabdah_' ) . '%'
		)
	);

	$crons = function_exists( '_get_cron_array' ) ? _get_cron_array() : array();
	$hooks = array( 'sabdah_cleanup_drafts', 'sabdah_retention', 'sabdah_daily', 'sabdah_send_notifications' );
	foreach ( (array) $crons as $events ) {
		foreach ( array_keys( (array) $events ) as $hook ) {
			if ( 0 === strpos( (string) $hook, 'sabdah_' ) ) {
				$hooks[] = $hook;
			}
		}
	}
	foreach ( array_unique( $hooks ) as $hook ) {
		wp_unschedule_hook( $hook );
	}

	$uploads = wp_upload_dir( null, false );
	if ( ! empty( $uploads['basedir'] ) ) {
		sabdah_uninstall_remove_folder( $uploads['basedir'], 'sabdah' );
		sabdah_uninstall_remove_folder( $uploads['basedir'], 'sabdah-logs' );
	}

	wp_cache_flush();
	return true;
}
endif;

global $wpdb;

$sabdah_removed = false;
if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $sabdah_site ) {
		switch_to_blog( $sabdah_site );
		$sabdah_removed = sabdah_uninstall_site() || $sabdah_removed;
		restore_current_blog();
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall clean-up.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $wpdb->esc_like( 'sabdah_' ) . '%' ) );
} else {
	$sabdah_removed = sabdah_uninstall_site();
}

// User settings are shared by all sites: remove them when data was removed.
if ( $sabdah_removed ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall clean-up.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( 'sabdah_' ) . '%' ) );
}
unset( $sabdah_removed, $sabdah_site );
