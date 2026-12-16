<?php
/**
 * Plugin Name:       Laghavi Transara – Speed, Uptime & Security
 * Plugin URI:        https://laghavi.site/transara-speed-monitor/
 * Description:       Make your site fast and keep it that way: page cache, CSS and JavaScript optimisation, lazy loading, database cleanup and CDN support, plus uptime and SSL monitoring, a status page, Core Web Vitals reports and security hardening with file scans and an activity log.
 * Version:           1.2.3
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       laghavi-transara
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

define( 'TRANSARA_VERSION', '1.2.3' );
define( 'TRANSARA_FILE', __FILE__ );
define( 'TRANSARA_DIR', plugin_dir_path( __FILE__ ) );
define( 'TRANSARA_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'paths', 'settings', 'html', 'admin', 'cache', 'preload', 'server-rules', 'files', 'media', 'fonts', 'housekeeping', 'cdn', 'ucss', 'monitors', 'alerts', 'health', 'pagespeed', 'monitoring-admin', 'status-page', 'hardening', 'activity', 'scanner', 'security-admin' ) as $transara_file ) {
	require_once TRANSARA_DIR . 'includes/class-transara-' . $transara_file . '.php';
}
unset( $transara_file );

/**
 * Start every module once. Runs on plugins_loaded, and also on activation: WordPress has already
 * run plugins_loaded then, and the drop-in and server rules must be written with every module's
 * settings and filters (security headers included) in place.
 */
function transara_boot() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	Transara_Settings::init();
	Transara_Admin::init();
	Transara_Cache::init();
	Transara_Preload::init();
	Transara_Server_Rules::init();
	Transara_Files::init();
	Transara_Media::init();
	Transara_Fonts::init();
	Transara_Housekeeping::init();
	Transara_Cdn::init();
	Transara_Ucss::init();
	Transara_Monitors::init();
	Transara_Alerts::init();
	Transara_Health::init();
	Transara_Pagespeed::init();
	Transara_Monitoring_Admin::init();
	Transara_Status_Page::init();
	Transara_Hardening::init();
	Transara_Activity::init();
	Transara_Scanner::init();
	Transara_Security_Admin::init();
	/**
	 * Transara is loaded: add-ons start here.
	 */
	do_action( 'transara_loaded' );
}
add_action( 'plugins_loaded', 'transara_boot' );

/**
 * Activation: start the modules, then install the cache, server rules and preload.
 */
function transara_activate() {
	transara_boot();
	Transara_Cache::activate();
}

register_activation_hook( __FILE__, 'transara_activate' );
register_deactivation_hook( __FILE__, array( 'Transara_Cache', 'deactivate' ) );
