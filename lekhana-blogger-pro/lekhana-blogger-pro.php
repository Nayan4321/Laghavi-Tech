<?php
/**
 * Plugin Name:       Lekhana Blogger Pro
 * Plugin URI:        https://laghavi.site/lekhana-blog-manager/
 * Description:       Pro add-on for Lekhana Blog Manager: editorial calendar and Kanban board, custom statuses, series and collections, revisions and design comparison, co-authors and editorial notes, a visual drag-and-drop blog layout builder with 9 more archive layouts and article layouts, conditional layouts, category, tag and author pages, and content intelligence (health monitor with fixes, topics, cannibalization, Search Console and Analytics insights, recovery).
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  lekhana-blog-manager
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lekhana-blogger-pro
 * Update URI:        https://laghavi.site/lekhana-blogger-pro
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

define( 'LKBP_VERSION', '1.0.0' );
define( 'LKBP_FILE', __FILE__ );
define( 'LKBP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LKBP_URL', plugin_dir_url( __FILE__ ) );
define( 'LKBP_SLUG', 'lekhana-blogger-pro' );

if ( ! defined( 'LKBP_LICENSE_SERVER' ) ) {
	// Laghavi Digital's license server (the Laghavi License Manager plugin on laghavi.site).
	define( 'LKBP_LICENSE_SERVER', 'https://laghavi.site/wp-json/laghavi-licenses/v1/' );
}

/**
 * Modules: file => class. Each class has a static init().
 * "license" always loads; the others only with a valid license and the free plugin active.
 */
function lkbp_modules() {
	return array(
		'install'       => 'LKBP_Install',
		'ai'            => 'LKBP_AI',
		// Editorial workflow.
		'statuses'      => 'LKBP_Statuses',
		'calendar'      => 'LKBP_Calendar',
		'board'         => 'LKBP_Board',
		'groups'        => 'LKBP_Groups',
		'revisions'     => 'LKBP_Revisions',
		'authors'       => 'LKBP_Authors',
		'notes'         => 'LKBP_Notes',
		'snapshots'     => 'LKBP_Snapshots',
		'recovery'      => 'LKBP_Recovery',
		// Layouts.
		'layouts'       => 'LKBP_Layouts',
		'elements'      => 'LKBP_Elements',
		'builder'       => 'LKBP_Builder',
		'builder-admin' => 'LKBP_Builder_Admin',
		'conditions'    => 'LKBP_Conditions',
		'archives'      => 'LKBP_Archives',
		'filters'       => 'LKBP_Filters',
		'views'         => 'LKBP_Views',
		// Intelligence.
		'monitor'       => 'LKBP_Monitor',
		'topics'        => 'LKBP_Topics',
		'cannibal'      => 'LKBP_Cannibal',
		'google'        => 'LKBP_Google',
		'performance'   => 'LKBP_Performance',
	);
}

require_once LKBP_DIR . 'includes/class-lkbp-license.php';

add_action(
	'plugins_loaded',
	static function () {
		LKBP_License::init();
		if ( ! defined( 'LEKHANA_VERSION' ) ) {
			return;
		}
		if ( ! LKBP_License::is_valid() ) {
			// Keep posts in editorial statuses visible in the lists while the license is inactive.
			require_once LKBP_DIR . 'includes/class-lkbp-statuses.php';
			add_action( 'init', array( 'LKBP_Statuses', 'register' ) );
			return;
		}
		foreach ( lkbp_modules() as $file => $class ) {
			if ( file_exists( LKBP_DIR . 'includes/class-lkbp-' . $file . '.php' ) ) {
				require_once LKBP_DIR . 'includes/class-lkbp-' . $file . '.php';
			}
		}
		foreach ( lkbp_modules() as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'init' ) ) {
				$class::init();
			}
		}
		do_action( 'lkbp_loaded' );
	},
	20
);

register_activation_hook( __FILE__, static function () {
	update_option( 'lkbp_needs_install', 1, false );
	lkbp_unpark_posts();
} );
register_deactivation_hook( __FILE__, static function () {
	wp_clear_scheduled_hook( 'lkbp_daily' );
	wp_clear_scheduled_hook( 'lkbp_hourly' );
	lkbp_park_posts();
	do_action( 'lkbp_deactivate' );
} );

/**
 * Before the add-on is switched off, move posts in its editorial statuses (Idea, Writing…) to
 * Draft so they stay visible, and remember the status so it comes back on reactivation.
 */
function lkbp_park_posts() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off on deactivation.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_status FROM {$wpdb->posts} WHERE post_status LIKE %s", $wpdb->esc_like( 'lkbp_' ) . '%' ) );
	foreach ( (array) $rows as $row ) {
		update_post_meta( (int) $row->ID, '_lkbp_parked_status', sanitize_key( $row->post_status ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Status change without firing save hooks.
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => (int) $row->ID ) );
		clean_post_cache( (int) $row->ID );
	}
}

/**
 * Put parked drafts back into their editorial status.
 */
function lkbp_unpark_posts() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off on activation.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, m.meta_value AS parked FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s", '_lkbp_parked_status' ) );
	foreach ( (array) $rows as $row ) {
		$id = (int) $row->ID;
		if ( 'draft' === get_post_status( $id ) && 0 === strpos( (string) $row->parked, 'lkbp_' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Status change without firing save hooks.
			$wpdb->update( $wpdb->posts, array( 'post_status' => sanitize_key( $row->parked ) ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
		delete_post_meta( $id, '_lkbp_parked_status' );
	}
}

/**
 * Version string for a CSS/JS file.
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function lkbp_asset_version( $file ) {
	$time = @filemtime( LKBP_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the plugin version.
	return $time ? LKBP_VERSION . '.' . $time : LKBP_VERSION;
}
