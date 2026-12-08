<?php
/**
 * Uninstall Lekhana Blogger Pro.
 *
 * Scheduled tasks are always cleared. Tables, settings and stored data are removed only when
 * "Delete all data on uninstall" is switched on in Lekhana Blog › Settings (or the free plugin's
 * settings are already gone).
 *
 * @package lekhana-blogger-pro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'lkbp_daily', 'lkbp_hourly' ) as $lkbp_hook ) {
	wp_clear_scheduled_hook( $lkbp_hook );
}

$lkbp_settings = get_option( 'lekhana_settings', null );
if ( is_array( $lkbp_settings ) && empty( $lkbp_settings['delete_data'] ) ) {
	return;
}

foreach ( array( 'snapshots', 'topics', 'topic_names', 'gsc', 'views', 'cannibal' ) as $lkbp_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'lkbp_' . $lkbp_table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall; table names are fixed.
}

// Builder templates and their CSS files.
$lkbp_ids = get_posts(
	array(
		'post_type'      => 'lekhana_template',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $lkbp_ids as $lkbp_id ) {
	wp_delete_post( $lkbp_id, true );
}
$lkbp_up = wp_upload_dir( null, false );
foreach ( (array) glob( trailingslashit( $lkbp_up['basedir'] ) . 'lekhana/builder-*.css' ) as $lkbp_file ) {
	if ( $lkbp_file && is_file( $lkbp_file ) ) {
		wp_delete_file( $lkbp_file );
	}
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'lkbp_' ) . '%', $wpdb->esc_like( '_transient_lkbp_' ) . '%', $wpdb->esc_like( '_transient_timeout_lkbp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_lkbp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_lkbp_' ) . '%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_lkbp_' ) . '%' ) );
// phpcs:enable
