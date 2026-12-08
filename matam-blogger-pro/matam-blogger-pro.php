<?php
/**
 * Plugin Name:       Matam Blogger Pro
 * Plugin URI:        https://laghavi.site/matam-blog-manager/
 * Description:       Pro add-on for Matam Blog Manager: editorial calendar and Kanban board, custom statuses, series and collections, revisions and design comparison, co-authors and editorial notes, a visual drag-and-drop blog layout builder with 9 more archive layouts and article layouts, conditional layouts, category, tag and author pages, and content intelligence (health monitor with fixes, topics, cannibalization, Search Console and Analytics insights, recovery).
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  matam-blog-manager
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       matam-blogger-pro
 * Update URI:        https://laghavi.site/matam-blogger-pro
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

define( 'MTBP_VERSION', '1.0.0' );
define( 'MTBP_FILE', __FILE__ );
define( 'MTBP_DIR', plugin_dir_path( __FILE__ ) );
define( 'MTBP_URL', plugin_dir_url( __FILE__ ) );
define( 'MTBP_SLUG', 'matam-blogger-pro' );

if ( ! defined( 'MTBP_LICENSE_SERVER' ) ) {
	// Laghavi Digital's license server (the Laghavi License Manager plugin on laghavi.site).
	define( 'MTBP_LICENSE_SERVER', 'https://laghavi.site/wp-json/laghavi-licenses/v1/' );
}

/**
 * Modules: file => class. Each class has a static init().
 * "license" always loads; the others only with a valid license and the free plugin active.
 */
function mtbp_modules() {
	return array(
		'install'       => 'MTBP_Install',
		'ai'            => 'MTBP_AI',
		// Editorial workflow.
		'statuses'      => 'MTBP_Statuses',
		'calendar'      => 'MTBP_Calendar',
		'board'         => 'MTBP_Board',
		'groups'        => 'MTBP_Groups',
		'revisions'     => 'MTBP_Revisions',
		'authors'       => 'MTBP_Authors',
		'notes'         => 'MTBP_Notes',
		'snapshots'     => 'MTBP_Snapshots',
		'recovery'      => 'MTBP_Recovery',
		// Layouts.
		'layouts'       => 'MTBP_Layouts',
		'elements'      => 'MTBP_Elements',
		'builder'       => 'MTBP_Builder',
		'builder-admin' => 'MTBP_Builder_Admin',
		'conditions'    => 'MTBP_Conditions',
		'archives'      => 'MTBP_Archives',
		'filters'       => 'MTBP_Filters',
		'views'         => 'MTBP_Views',
		// Intelligence.
		'monitor'       => 'MTBP_Monitor',
		'topics'        => 'MTBP_Topics',
		'cannibal'      => 'MTBP_Cannibal',
		'google'        => 'MTBP_Google',
		'performance'   => 'MTBP_Performance',
	);
}

require_once MTBP_DIR . 'includes/class-mtbp-license.php';

add_action(
	'plugins_loaded',
	static function () {
		MTBP_License::init();
		if ( ! defined( 'MATAM_VERSION' ) ) {
			return;
		}
		if ( ! MTBP_License::is_valid() ) {
			// Keep posts in editorial statuses visible in the lists while the license is inactive.
			require_once MTBP_DIR . 'includes/class-mtbp-statuses.php';
			add_action( 'init', array( 'MTBP_Statuses', 'register' ) );
			return;
		}
		foreach ( mtbp_modules() as $file => $class ) {
			if ( file_exists( MTBP_DIR . 'includes/class-mtbp-' . $file . '.php' ) ) {
				require_once MTBP_DIR . 'includes/class-mtbp-' . $file . '.php';
			}
		}
		foreach ( mtbp_modules() as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'init' ) ) {
				$class::init();
			}
		}
		do_action( 'mtbp_loaded' );
	},
	20
);

register_activation_hook( __FILE__, static function () {
	update_option( 'mtbp_needs_install', 1, false );
	mtbp_unpark_posts();
} );
register_deactivation_hook( __FILE__, static function () {
	wp_clear_scheduled_hook( 'mtbp_daily' );
	wp_clear_scheduled_hook( 'mtbp_hourly' );
	mtbp_park_posts();
	do_action( 'mtbp_deactivate' );
} );

/**
 * Before the add-on is switched off, move posts in its editorial statuses (Idea, Writing…) to
 * Draft so they stay visible, and remember the status so it comes back on reactivation.
 */
function mtbp_park_posts() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off on deactivation.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_status FROM {$wpdb->posts} WHERE post_status LIKE %s", $wpdb->esc_like( 'mtbp_' ) . '%' ) );
	foreach ( (array) $rows as $row ) {
		update_post_meta( (int) $row->ID, '_mtbp_parked_status', sanitize_key( $row->post_status ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Status change without firing save hooks.
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => (int) $row->ID ) );
		clean_post_cache( (int) $row->ID );
	}
}

/**
 * Put parked drafts back into their editorial status.
 */
function mtbp_unpark_posts() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off on activation.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, m.meta_value AS parked FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s", '_mtbp_parked_status' ) );
	foreach ( (array) $rows as $row ) {
		$id = (int) $row->ID;
		if ( 'draft' === get_post_status( $id ) && 0 === strpos( (string) $row->parked, 'mtbp_' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Status change without firing save hooks.
			$wpdb->update( $wpdb->posts, array( 'post_status' => sanitize_key( $row->parked ) ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
		delete_post_meta( $id, '_mtbp_parked_status' );
	}
}

/**
 * Version string for a CSS/JS file.
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function mtbp_asset_version( $file ) {
	$time = @filemtime( MTBP_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the plugin version.
	return $time ? MTBP_VERSION . '.' . $time : MTBP_VERSION;
}
