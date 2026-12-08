<?php
/**
 * Uninstall Lekhana Comment & Discussion Manager Pro.
 *
 * Scheduled tasks are always cleared. Tables, settings and stored data are removed only when
 * "Delete all data on uninstall" is switched on in Lekhana Blog › Settings (or the free plugin's
 * settings are already gone).
 *
 * @package lekhana-discussion-pro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'lkdp_daily', 'lkdp_hourly', 'lkdp_subs_send', 'lkdp_ai_toxicity' ) as $lkdp_hook ) {
	wp_clear_scheduled_hook( $lkdp_hook );
}

$lkdp_settings = get_option( 'lekhana_settings', null );
if ( is_array( $lkdp_settings ) && empty( $lkdp_settings['delete_data'] ) ) {
	return;
}

foreach ( array( 'votes', 'subs', 'points', 'log', 'reports', 'blocks', 'queue' ) as $lkdp_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'lkdp_' . $lkdp_table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall; table names are fixed.
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'lkdp_' ) . '%', $wpdb->esc_like( '_transient_lkdp_' ) . '%', $wpdb->esc_like( '_transient_timeout_lkdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_lkdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_lkdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_lkdp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->commentmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_lkdp_' ) . '%' ) );
// phpcs:enable
