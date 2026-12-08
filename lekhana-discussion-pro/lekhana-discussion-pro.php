<?php
/**
 * Plugin Name:       Lekhana Comment & Discussion Manager Pro
 * Plugin URI:        https://laghavi.site/lekhana-blog-manager/
 * Description:       Pro add-on for Lekhana Blog Manager: one dashboard for every comment with bulk moderation, notes, assignment and moderation stages, trust scores and advanced spam and abuse protection, threaded discussions with votes, reactions, mentions, pins and subscriptions, six comment designs, community points, badges and leaderboards, notifications and digests, discussion analytics and discussion-to-content intelligence. Built on WordPress's own comments.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  lekhana-blog-manager
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lekhana-discussion-pro
 * Update URI:        https://laghavi.site/lekhana-discussion-pro
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

define( 'LKDP_VERSION', '1.0.0' );
define( 'LKDP_FILE', __FILE__ );
define( 'LKDP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LKDP_URL', plugin_dir_url( __FILE__ ) );
define( 'LKDP_SLUG', 'lekhana-discussion-pro' );

if ( ! defined( 'LKDP_LICENSE_SERVER' ) ) {
	// Laghavi Digital's license server (the Laghavi License Manager plugin on laghavi.site).
	define( 'LKDP_LICENSE_SERVER', 'https://laghavi.site/wp-json/laghavi-licenses/v1/' );
}

/**
 * Modules: file => class. Each class has a static init().
 * "license" always loads; the others only with a valid license and the free plugin active.
 */
function lkdp_modules() {
	return array(
		'install'       => 'LKDP_Install',
		'ai'            => 'LKDP_AI',
		// Module 1: moderation manager.
		'moderation'    => 'LKDP_Moderation',
		'stages'        => 'LKDP_Stages',
		'comment-log'   => 'LKDP_Comment_Log',
		'export'        => 'LKDP_Export',
		// Spam and abuse.
		'guard'         => 'LKDP_Guard',
		'trust'         => 'LKDP_Trust',
		// Module 2: discussion engine.
		'discussion'    => 'LKDP_Discussion',
		'votes'         => 'LKDP_Votes',
		'subscriptions' => 'LKDP_Subscriptions',
		// Module 3: community.
		'community'     => 'LKDP_Community',
		// Module 4: comment designer.
		'designer'      => 'LKDP_Designer',
		// Module 5: notifications.
		'notify'        => 'LKDP_Notify',
		// Module 6: intelligence.
		'analytics'     => 'LKDP_Analytics',
		'intelligence'  => 'LKDP_Intelligence',
	);
}

require_once LKDP_DIR . 'includes/class-lkdp-license.php';

add_action(
	'plugins_loaded',
	static function () {
		LKDP_License::init();
		if ( ! defined( 'LEKHANA_VERSION' ) || ! LKDP_License::is_valid() ) {
			return;
		}
		foreach ( lkdp_modules() as $file => $class ) {
			if ( file_exists( LKDP_DIR . 'includes/class-lkdp-' . $file . '.php' ) ) {
				require_once LKDP_DIR . 'includes/class-lkdp-' . $file . '.php';
			}
		}
		foreach ( lkdp_modules() as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'init' ) ) {
				$class::init();
			}
		}
		do_action( 'lkdp_loaded' );
	},
	20
);

register_activation_hook( __FILE__, static function () {
	update_option( 'lkdp_needs_install', 1, false );
} );
register_deactivation_hook( __FILE__, static function () {
	wp_clear_scheduled_hook( 'lkdp_daily' );
	wp_clear_scheduled_hook( 'lkdp_hourly' );
	do_action( 'lkdp_deactivate' );
} );

/**
 * Version string for a CSS/JS file.
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function lkdp_asset_version( $file ) {
	$time = @filemtime( LKDP_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the plugin version.
	return $time ? LKDP_VERSION . '.' . $time : LKDP_VERSION;
}
