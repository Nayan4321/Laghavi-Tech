<?php
/**
 * Uninstall Matam Comment & Discussion Manager Pro.
 *
 * Scheduled tasks are always cleared. Tables, settings and stored data are removed only when
 * "Delete all data on uninstall" is switched on in Matam Blog › Settings (or the free plugin's
 * settings are already gone).
 *
 * @package matam-discussion-pro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'mtdp_daily', 'mtdp_hourly', 'mtdp_subs_send', 'mtdp_ai_toxicity' ) as $mtdp_hook ) {
	wp_clear_scheduled_hook( $mtdp_hook );
}

$mtdp_settings = get_option( 'matam_settings', null );
if ( is_array( $mtdp_settings ) && empty( $mtdp_settings['delete_data'] ) ) {
	return;
}

foreach ( array( 'votes', 'subs', 'points', 'log', 'reports', 'blocks', 'queue' ) as $mtdp_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'mtdp_' . $mtdp_table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall; table names are fixed.
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'mtdp_' ) . '%', $wpdb->esc_like( '_transient_mtdp_' ) . '%', $wpdb->esc_like( '_transient_timeout_mtdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_mtdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_mtdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_mtdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->commentmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_mtdp_' ) . '%' ) );
// phpcs:enable
