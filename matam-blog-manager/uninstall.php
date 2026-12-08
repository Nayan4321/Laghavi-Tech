<?php
/**
 * Clean-up when Matam Blog Manager is deleted. Posts are never deleted. Settings, layouts, scores, the
 * activity log, the link list and custom post type definitions are removed only if the owner asked for it.
 *
 * @package MatamBlogManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The review request and plugin suggestions: always removed.
delete_option( 'matam_installed' );
delete_metadata( 'user', 0, 'matam_review', '', true );
delete_metadata( 'user', 0, 'matam_dismissed_recommendations', '', true );

// Archived posts would disappear from every list once the "Archived" status is gone: make them drafts.
global $wpdb;
$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'post_status' => 'matam_archived' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.

$matam_settings = get_option( 'matam_settings' );
if ( is_array( $matam_settings ) && ! empty( $matam_settings['delete_data'] ) ) {
	foreach ( array( 'activity', 'links' ) as $matam_table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'matam_' . $matam_table ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own tables, fixed names.
	}
	// Every option that starts with matam_ (settings, designs, layout jobs, post types…).
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'matam\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	// Matam's own post, term and user meta (keys start with _matam_).
	$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_matam\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE '\\_matam\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE '\\_matam\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time clean-up.
	foreach ( array( 'matam_tick', 'matam_daily' ) as $matam_hook ) {
		wp_clear_scheduled_hook( $matam_hook );
	}
}
unset( $matam_settings, $matam_table, $matam_hook );
