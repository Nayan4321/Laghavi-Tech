<?php
/**
 * Uninstall Matam Blogger Pro.
 *
 * Scheduled tasks are always cleared. Tables, settings and stored data are removed only when
 * "Delete all data on uninstall" is switched on in Matam Blog › Settings (or the free plugin's
 * settings are already gone).
 *
 * @package matam-blogger-pro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'mtbp_daily', 'mtbp_hourly' ) as $mtbp_hook ) {
	wp_clear_scheduled_hook( $mtbp_hook );
}

$mtbp_settings = get_option( 'matam_settings', null );
if ( is_array( $mtbp_settings ) && empty( $mtbp_settings['delete_data'] ) ) {
	return;
}

foreach ( array( 'snapshots', 'topics', 'topic_names', 'gsc', 'views', 'cannibal' ) as $mtbp_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'mtbp_' . $mtbp_table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall; table names are fixed.
}

// Builder templates and their CSS files.
$mtbp_ids = get_posts(
	array(
		'post_type'      => 'matam_template',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $mtbp_ids as $mtbp_id ) {
	wp_delete_post( $mtbp_id, true );
}
$mtbp_up = wp_upload_dir( null, false );
foreach ( (array) glob( trailingslashit( $mtbp_up['basedir'] ) . 'matam/builder-*.css' ) as $mtbp_file ) {
	if ( $mtbp_file && is_file( $mtbp_file ) ) {
		wp_delete_file( $mtbp_file );
	}
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'mtbp_' ) . '%', $wpdb->esc_like( '_transient_mtbp_' ) . '%', $wpdb->esc_like( '_transient_timeout_mtbp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_mtbp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_mtbp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_mtbp_' ) . '%' ) );
// phpcs:enable
