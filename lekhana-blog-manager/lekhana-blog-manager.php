<?php
/**
 * Plugin Name:       Lekhana Blog Manager
 * Plugin URI:        https://laghavi.site/lekhana-blog-manager/
 * Description:       Manage every post from one screen: bulk and quick editing, scheduling, duplication, expiry, activity log, custom post types, article health and freshness scores, blog layouts (grid, list, masonry), layout changes for hundreds of posts at once with rollback, and moving posts to another website.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lekhana-blog-manager
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

define( 'LEKHANA_VERSION', '1.0.0' );
define( 'LEKHANA_FILE', __FILE__ );
define( 'LEKHANA_DIR', plugin_dir_path( __FILE__ ) );
define( 'LEKHANA_URL', plugin_dir_url( __FILE__ ) );

/**
 * Modules, in load order. Each file holds one class named Lekhana_<Name> with a static init().
 */
function lekhana_modules() {
	return array(
		// Core.
		'install'          => 'Lekhana_Install',
		'settings'         => 'Lekhana_Settings',
		'activity'         => 'Lekhana_Activity',
		'admin'            => 'Lekhana_Admin',
		'layouts'          => 'Lekhana_Layouts',
		'design'           => 'Lekhana_Design',
		// Posts.
		'cpt'              => 'Lekhana_CPT',
		'statuses'         => 'Lekhana_Statuses',
		'manager'          => 'Lekhana_Manager',
		'bulk'             => 'Lekhana_Bulk',
		'duplicate'        => 'Lekhana_Duplicate',
		'expire'           => 'Lekhana_Expire',
		'activity-tracker' => 'Lekhana_Activity_Tracker',
		// Layouts on the site.
		'cards'            => 'Lekhana_Cards',
		'render'           => 'Lekhana_Render',
		'layout-admin'     => 'Lekhana_Layout_Admin',
		'migrate-layouts'  => 'Lekhana_Migrate_Layouts',
		// Health.
		'links'            => 'Lekhana_Links',
		'freshness'        => 'Lekhana_Freshness',
		'health'           => 'Lekhana_Health',
		// Moving posts between sites.
		'transfer'         => 'Lekhana_Transfer',
		// Pro introduction, review request, other plugins.
		'upgrade'          => 'Lekhana_Upgrade',
		'review'           => 'Lekhana_Review',
		'recommend'        => 'Lekhana_Recommend',
	);
}

foreach ( lekhana_modules() as $lekhana_file => $lekhana_class ) {
	if ( file_exists( LEKHANA_DIR . 'includes/class-lekhana-' . $lekhana_file . '.php' ) ) {
		require_once LEKHANA_DIR . 'includes/class-lekhana-' . $lekhana_file . '.php';
	}
}
unset( $lekhana_file, $lekhana_class );

/**
 * Version string for a CSS/JS file: changes whenever the file changes.
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function lekhana_asset_version( $file ) {
	$time = @filemtime( LEKHANA_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the plugin version.
	return $time ? LEKHANA_VERSION . '.' . $time : LEKHANA_VERSION;
}

register_activation_hook( __FILE__, array( 'Lekhana_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Lekhana_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		foreach ( lekhana_modules() as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'init' ) ) {
				$class::init();
			}
		}
		/**
		 * Lekhana Blog Manager is loaded. Pro add-ons start here.
		 */
		do_action( 'lekhana_loaded' );
	}
);
