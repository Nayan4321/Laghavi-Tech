<?php
/**
 * Removes the designs and settings when the plugin is deleted, if the site owner asked for it.
 *
 * @package ManoharaMenuDesign
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$manohara_settings = get_option( 'manohara_settings' );
if ( is_array( $manohara_settings ) && ! empty( $manohara_settings['delete_data'] ) ) {
	delete_option( 'manohara_designs' );
	delete_option( 'manohara_settings' );
}
unset( $manohara_settings );

// The review request and plugin suggestions: always removed.
delete_option( 'manohara_installed' );
delete_metadata( 'user', 0, 'manohara_review', '', true );
delete_metadata( 'user', 0, 'manohara_dismissed_recommendations', '', true );
