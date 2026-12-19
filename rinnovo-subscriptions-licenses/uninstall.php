<?php
/**
 * Removes plugin settings when deleted. Subscription records are kept on purpose: they are
 * financial history, and deleting the plugin by accident must not lose them. Drop the
 * {prefix}rinnovo_subscriptions table yourself if you really want them gone.
 *
 * @package RinnovoSubscriptions
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'rinnovo_hourly' );
foreach ( array( 'rinnovo_stripe_webhook_test', 'rinnovo_stripe_webhook_live' ) as $rinnovo_option ) {
	delete_option( $rinnovo_option );
}

// Payment locks left behind by an interrupted request.
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall.
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( 'rinnovo_lock_' ) . '%' ) );
delete_metadata( 'user', 0, 'rinnovo_dismissed_recommendations', '', true );
