<?php
/**
 * Plugin Name:       Matam Comment & Discussion Manager Pro
 * Plugin URI:        https://laghavi.site/matam-blog-manager/
 * Description:       Pro add-on for Matam Blog Manager: one dashboard for every comment with bulk moderation, notes, assignment and moderation stages, trust scores and advanced spam and abuse protection, threaded discussions with votes, reactions, mentions, pins and subscriptions, six comment designs, community points, badges and leaderboards, notifications and digests, discussion analytics and discussion-to-content intelligence. Built on WordPress's own comments.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  matam-blog-manager
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       matam-discussion-pro
 * Update URI:        https://laghavi.site/matam-discussion-pro
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

define( 'MTDP_VERSION', '1.0.0' );
define( 'MTDP_FILE', __FILE__ );
define( 'MTDP_DIR', plugin_dir_path( __FILE__ ) );
define( 'MTDP_URL', plugin_dir_url( __FILE__ ) );
define( 'MTDP_SLUG', 'matam-discussion-pro' );

if ( ! defined( 'MTDP_LICENSE_SERVER' ) ) {
	// Laghavi Digital's license server (the Laghavi License Manager plugin on laghavi.site).
	define( 'MTDP_LICENSE_SERVER', 'https://laghavi.site/wp-json/laghavi-licenses/v1/' );
}

/**
 * Modules: file => class. Each class has a static init().
 * "license" always loads; the others only with a valid license and the free plugin active.
 */
function mtdp_modules() {
	return array(
		'install'       => 'MTDP_Install',
		'ai'            => 'MTDP_AI',
		// Module 1: moderation manager.
		'moderation'    => 'MTDP_Moderation',
		'stages'        => 'MTDP_Stages',
		'comment-log'   => 'MTDP_Comment_Log',
		'export'        => 'MTDP_Export',
		// Spam and abuse.
		'guard'         => 'MTDP_Guard',
		'trust'         => 'MTDP_Trust',
		// Module 2: discussion engine.
		'discussion'    => 'MTDP_Discussion',
		'votes'         => 'MTDP_Votes',
		'subscriptions' => 'MTDP_Subscriptions',
		// Module 3: community.
		'community'     => 'MTDP_Community',
		// Module 4: comment designer.
		'designer'      => 'MTDP_Designer',
		// Module 5: notifications.
		'notify'        => 'MTDP_Notify',
		// Module 6: intelligence.
		'analytics'     => 'MTDP_Analytics',
		'intelligence'  => 'MTDP_Intelligence',
	);
}

require_once MTDP_DIR . 'includes/class-mtdp-license.php';

add_action(
	'plugins_loaded',
	static function () {
		MTDP_License::init();
		if ( ! defined( 'MATAM_VERSION' ) || ! MTDP_License::is_valid() ) {
			return;
		}
		foreach ( mtdp_modules() as $file => $class ) {
			if ( file_exists( MTDP_DIR . 'includes/class-mtdp-' . $file . '.php' ) ) {
				require_once MTDP_DIR . 'includes/class-mtdp-' . $file . '.php';
			}
		}
		foreach ( mtdp_modules() as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'init' ) ) {
				$class::init();
			}
		}
		do_action( 'mtdp_loaded' );
	},
	20
);

register_activation_hook( __FILE__, static function () {
	update_option( 'mtdp_needs_install', 1, false );
} );
register_deactivation_hook( __FILE__, static function () {
	wp_clear_scheduled_hook( 'mtdp_daily' );
	wp_clear_scheduled_hook( 'mtdp_hourly' );
	do_action( 'mtdp_deactivate' );
} );

/**
 * Version string for a CSS/JS file.
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function mtdp_asset_version( $file ) {
	$time = @filemtime( MTDP_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the plugin version.
	return $time ? MTDP_VERSION . '.' . $time : MTDP_VERSION;
}
