<?php
/**
 * Plugin Name:       Parichaya Visitor Consent
 * Plugin URI:        https://laghavi.site/parichaya/
 * Description:       Ask visitors, with a clear Allow / Deny popup, whether they will share their name and email. With permission, Parichaya uses details they already gave your site (account, WooCommerce, saved comment details, newsletter links) or asks Google to share them, with no form to fill in and no account created. Consent log, CSV export and WordPress privacy tools included.
 * Version:           1.3.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       parichaya
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

define( 'PARICHAYA_VERSION', '1.3.0' );
define( 'PARICHAYA_FILE', __FILE__ );
define( 'PARICHAYA_DIR', plugin_dir_path( __FILE__ ) );
define( 'PARICHAYA_URL', plugin_dir_url( __FILE__ ) );

/**
 * Modules: file => class. Each class has a static init().
 *
 * @return array
 */
function parichaya_modules() {
	return array(
		'install'   => 'Parichaya_Install',
		'settings'  => 'Parichaya_Settings',
		'store'     => 'Parichaya_Store',
		'geo'       => 'Parichaya_Geo',
		'google'    => 'Parichaya_Google',
		'oauth'     => 'Parichaya_Oauth',
		'rest'      => 'Parichaya_Rest',
		'front'     => 'Parichaya_Front',
		'admin'     => 'Parichaya_Admin',
		'privacy'   => 'Parichaya_Privacy',
		'review'    => 'Parichaya_Review',
		'recommend' => 'Parichaya_Recommend',
	);
}

require_once PARICHAYA_DIR . 'includes/class-parichaya-mmdb.php';
foreach ( parichaya_modules() as $parichaya_file => $parichaya_class ) {
	require_once PARICHAYA_DIR . 'includes/class-parichaya-' . $parichaya_file . '.php';
}

add_action(
	'plugins_loaded',
	static function () {
		foreach ( parichaya_modules() as $class ) {
			$class::init();
		}
	}
);

register_activation_hook( __FILE__, array( 'Parichaya_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Parichaya_Install', 'deactivate' ) );

/**
 * Version string for an asset (file time while developing).
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function parichaya_asset_version( $file ) {
	$time = @filemtime( PARICHAYA_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the version.
	return $time ? PARICHAYA_VERSION . '.' . $time : PARICHAYA_VERSION;
}
