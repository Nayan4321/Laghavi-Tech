<?php
/**
 * Clean up when the Pro plugin is deleted.
 *
 * Kept, because they are your content: theme templates, popups, loop items, code snippets, fonts and icon sets
 * (their posts stay in the database and come back if you install Pro again).
 * Removed: Pro settings, the license key, form submissions (table and uploaded files) and caches.
 *
 * @package LaghaviAddonsPro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'lgaep_license', 'lgaep_forms_settings', 'lgaep_forms_db_version', 'lgaep_custom_css', 'lgaep_role_manager', 'lgaep_thankyou_page', 'lgaep_loop_starters' ) as $lgaep_option ) {
	delete_option( $lgaep_option );
}

// Form submissions table.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing our own table on uninstall.
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'lgaep_submissions' );

// Rate-limit transients.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off clean-up of our own transients.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_lgaep_' ) . '%', $wpdb->esc_like( '_transient_timeout_lgaep_' ) . '%' ) );

// Files uploaded through forms.
$lgaep_upload = wp_upload_dir( null, false );
$lgaep_dir    = trailingslashit( $lgaep_upload['basedir'] ) . 'lgaep-forms';
if ( is_dir( $lgaep_dir ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( WP_Filesystem() ) {
		global $wp_filesystem;
		$wp_filesystem->delete( $lgaep_dir, true );
	}
}

// Take our post types out of Elementor's list.
$lgaep_types = get_option( 'elementor_cpt_support' );
if ( is_array( $lgaep_types ) ) {
	update_option( 'elementor_cpt_support', array_values( array_diff( $lgaep_types, array( 'lgaep_theme', 'lgaep_popup', 'lgaep_loop' ) ) ) );
}

wp_clear_scheduled_hook( 'lgaep_daily' );
