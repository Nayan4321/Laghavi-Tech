<?php
/**
 * Uninstall Parichaya. Visitor data is removed only when "Delete all Parichaya data" is switched on.
 *
 * @package Parichaya
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

wp_clear_scheduled_hook( 'parichaya_daily' );
delete_option( 'parichaya_dismissed_recommendations' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN (%s, %s)", 'parichaya_review', 'parichaya_dismissed_recommendations' ) );

$parichaya_settings = get_option( 'parichaya_settings', array() );
if ( empty( $parichaya_settings['delete_data'] ) ) {
	return;
}

foreach ( array( 'visitors', 'consents' ) as $parichaya_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'parichaya_' . $parichaya_table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall; fixed table names.
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'parichaya_' ) . '%', $wpdb->esc_like( '_transient_parichaya_' ) . '%', $wpdb->esc_like( '_transient_timeout_parichaya_' ) . '%' ) );
