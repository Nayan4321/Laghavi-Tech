<?php
/**
 * Uninstall Parichaya. Visitor data is removed only when "Delete all Parichaya data" is switched on.
 *
 * @package Parichaya
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

wp_clear_scheduled_hook( 'parichaya_daily' );
wp_clear_scheduled_hook( 'parichaya_geo_update' );

// The downloaded location database (not visitor data, but large).
$parichaya_up  = wp_upload_dir( null, false );
$parichaya_dir = trailingslashit( $parichaya_up['basedir'] ) . 'parichaya';
foreach ( array( 'GeoLite2-City.mmdb', 'GeoLite2-City.mmdb.new', 'index.php', '.htaccess' ) as $parichaya_file ) {
	if ( file_exists( $parichaya_dir . '/' . $parichaya_file ) ) {
		wp_delete_file( $parichaya_dir . '/' . $parichaya_file );
	}
}
if ( is_dir( $parichaya_dir ) ) {
	@rmdir( $parichaya_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove our empty folder.
}
delete_option( 'parichaya_dismissed_recommendations' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN (%s, %s)", 'parichaya_review', 'parichaya_dismissed_recommendations' ) );

$parichaya_settings = get_option( 'parichaya_settings', array() );
if ( empty( $parichaya_settings['delete_data'] ) ) {
	return;
}

foreach ( array( 'visitors', 'consents', 'counts' ) as $parichaya_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'parichaya_' . $parichaya_table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall; fixed table names.
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'parichaya_' ) . '%', $wpdb->esc_like( '_transient_parichaya_' ) . '%', $wpdb->esc_like( '_transient_timeout_parichaya_' ) . '%' ) );
