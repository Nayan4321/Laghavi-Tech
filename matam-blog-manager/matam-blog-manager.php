<?php
/**
 * Plugin Name:       Matam Blog Manager
 * Plugin URI:        https://laghavi.site/matam-blog-manager/
 * Description:       Manage every post from one screen: bulk and quick editing, scheduling, duplication, expiry, activity log, custom post types, article health and freshness scores, blog layouts (grid, list, masonry), layout changes for hundreds of posts at once with rollback, and moving posts to another website.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       matam-blog-manager
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

define( 'MATAM_VERSION', '1.0.0' );
define( 'MATAM_FILE', __FILE__ );
define( 'MATAM_DIR', plugin_dir_path( __FILE__ ) );
define( 'MATAM_URL', plugin_dir_url( __FILE__ ) );

/**
 * Modules, in load order. Each file holds one class named Matam_<Name> with a static init().
 */
function matam_modules() {
	return array(
		// Core.
		'install'          => 'Matam_Install',
		'settings'         => 'Matam_Settings',
		'activity'         => 'Matam_Activity',
		'admin'            => 'Matam_Admin',
		'layouts'          => 'Matam_Layouts',
		'design'           => 'Matam_Design',
		// Posts.
		'cpt'              => 'Matam_CPT',
		'statuses'         => 'Matam_Statuses',
		'manager'          => 'Matam_Manager',
		'bulk'             => 'Matam_Bulk',
		'duplicate'        => 'Matam_Duplicate',
		'expire'           => 'Matam_Expire',
		'activity-tracker' => 'Matam_Activity_Tracker',
		// Layouts on the site.
		'cards'            => 'Matam_Cards',
		'render'           => 'Matam_Render',
		'layout-admin'     => 'Matam_Layout_Admin',
		'migrate-layouts'  => 'Matam_Migrate_Layouts',
		// Health.
		'links'            => 'Matam_Links',
		'freshness'        => 'Matam_Freshness',
		'health'           => 'Matam_Health',
		// Moving posts between sites.
		'transfer'         => 'Matam_Transfer',
		// Pro introduction, review request, other plugins.
		'upgrade'          => 'Matam_Upgrade',
		'review'           => 'Matam_Review',
		'recommend'        => 'Matam_Recommend',
	);
}

foreach ( matam_modules() as $matam_file => $matam_class ) {
	if ( file_exists( MATAM_DIR . 'includes/class-matam-' . $matam_file . '.php' ) ) {
		require_once MATAM_DIR . 'includes/class-matam-' . $matam_file . '.php';
	}
}
unset( $matam_file, $matam_class );

/**
 * Version string for a CSS/JS file: changes whenever the file changes.
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function matam_asset_version( $file ) {
	$time = @filemtime( MATAM_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the plugin version.
	return $time ? MATAM_VERSION . '.' . $time : MATAM_VERSION;
}

register_activation_hook( __FILE__, array( 'Matam_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Matam_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		foreach ( matam_modules() as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'init' ) ) {
				$class::init();
			}
		}
		/**
		 * Matam Blog Manager is loaded. Pro add-ons start here.
		 */
		do_action( 'matam_loaded' );
	}
);
