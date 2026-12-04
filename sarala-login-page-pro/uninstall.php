<?php
/**
 * Removes Sarala Login Page Pro's data when the plugin is deleted.
 *
 * @package SaralaLoginPagePro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'slpp_license', 'slpp_owner', 'slpp_owner_settings', 'slpp_rules', 'slpp_activity_settings', 'slpp_activity_db_version', 'slpp_snapshot_menu', 'slpp_snapshot_adminbar', 'slpp_snapshot_dashboard', 'slpp_snapshot_metaboxes', 'slpp_redirects', 'slpp_profiles', 'slpp_fields', 'widget_slpp_login_widget', 'slpp_security', 'slpp_suspicious_log' ) as $slpp_option ) {
	delete_option( $slpp_option );
}
delete_transient( 'slpp_update_info' );
wp_clear_scheduled_hook( 'slpp_daily' );

delete_metadata( 'user', 0, '_slpp_last_activity', '', true );
delete_metadata( 'user', 0, '_slpp_last_seen', '', true );
delete_metadata( 'user', 0, '_slpp_fields_incomplete', '', true );
// Answers to registration fields stay on each user: they are the customers' own account details.
// Uploaded profile pictures stay in the media library; only the link to them is removed.
delete_metadata( 'user', 0, '_slpp_avatar_id', '', true );
foreach ( array( '_slpp_pw_changed', '_slpp_pw_history', '_slpp_pw_reminded', '_slpp_force_reset', '_slpp_sessions_trimmed', '_slpp_known_logins', '_slpp_notme' ) as $slpp_meta ) {
	delete_metadata( 'user', 0, $slpp_meta, '', true );
}
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, '\\_transient\\_%slpp\\_geo\\_%', '\\_transient\\_%slpp\\_rl\\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing the plugin's own cached lookups.

$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'slpp_activity' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own table.
