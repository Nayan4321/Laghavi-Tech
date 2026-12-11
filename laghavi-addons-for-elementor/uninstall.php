<?php
/**
 * Clean up when the plugin is deleted.
 *
 * Header and footer layouts you built (post type lgae_layout) are your content and are kept.
 *
 * @package LaghaviAddons
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'lgae_settings' );
delete_option( 'lgae_ext_settings' );

// Take our layout type out of Elementor's post type list.
$lgae_types = get_option( 'elementor_cpt_support' );
if ( is_array( $lgae_types ) && in_array( 'lgae_layout', $lgae_types, true ) ) {
	update_option( 'elementor_cpt_support', array_values( array_diff( $lgae_types, array( 'lgae_layout' ) ) ) );
}
