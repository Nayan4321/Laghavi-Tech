<?php
/**
 * Clean-up when Lekhana Blog Manager is deleted. Posts are never deleted. Settings, layouts, scores, the
 * activity log, the link list and custom post type definitions are removed only if the owner asked for it.
 *
 * @package LekhanaBlogManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The review request and plugin suggestions: always removed.
delete_option( 'lekhana_installed' );
delete_metadata( 'user', 0, 'lekhana_review', '', true );
delete_metadata( 'user', 0, 'lekhana_dismissed_recommendations', '', true );

// Archived posts would disappear from every list once the "Archived" status is gone: make them drafts.
global $wpdb;
$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'post_status' => 'lekhana_archived' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.

$lekhana_settings = get_option( 'lekhana_settings' );
if ( is_array( $lekhana_settings ) && ! empty( $lekhana_settings['delete_data'] ) ) {
	foreach ( array( 'activity', 'links' ) as $lekhana_table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'lekhana_' . $lekhana_table ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own tables, fixed names.
	}
	// Every option that starts with lekhana_ (settings, designs, layout jobs, post types…).
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'lekhana\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	// Lekhana's own post, term and user meta (keys start with _lekhana_).
	$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_lekhana\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE '\\_lekhana\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE '\\_lekhana\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	foreach ( array( 'lekhana_tick', 'lekhana_daily' ) as $lekhana_hook ) {
		wp_clear_scheduled_hook( $lekhana_hook );
	}
}
unset( $lekhana_settings, $lekhana_table, $lekhana_hook );
