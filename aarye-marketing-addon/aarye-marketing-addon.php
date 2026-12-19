<?php
/**
 * Plugin Name:       Aarye Marketing Addon – UTM & Lead Source Tracking for Forms
 * Description:       A helper for your marketing team: see which ad, campaign, keyword or website brought every lead, check whether each lead is real, keep every lead in one dashboard, and send them to Google Sheets.
 * Version:           1.3.3
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aarye-marketing-addon
 *
 * @package AaryeMarketingAddon
 */

defined( 'ABSPATH' ) || exit;

define( 'AARYE_VERSION', '1.3.3' );
define( 'AARYE_FILE', __FILE__ );
define( 'AARYE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AARYE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Version string for a CSS/JS file: changes whenever the file changes, so caches pick up updates.
 *
 * @param string $file Path inside the plugin.
 * @return string
 */
function aarye_asset_version( $file ) {
	$time = @filemtime( AARYE_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file falls back to the plugin version.
	return $time ? AARYE_VERSION . '.' . $time : AARYE_VERSION;
}

require_once AARYE_DIR . 'includes/class-aarye-settings.php';
require_once AARYE_DIR . 'includes/class-aarye-sources.php';
require_once AARYE_DIR . 'includes/class-aarye-tracker.php';
require_once AARYE_DIR . 'includes/class-aarye-entries.php';
require_once AARYE_DIR . 'includes/class-aarye-evidence.php';
require_once AARYE_DIR . 'includes/class-aarye-protect.php';
require_once AARYE_DIR . 'includes/class-aarye-protect-admin.php';
require_once AARYE_DIR . 'includes/class-aarye-integrations.php';
require_once AARYE_DIR . 'includes/class-aarye-placements.php';
require_once AARYE_DIR . 'includes/class-aarye-import.php';
require_once AARYE_DIR . 'includes/class-aarye-other-forms.php';
require_once AARYE_DIR . 'includes/class-aarye-async.php';
require_once AARYE_DIR . 'includes/class-aarye-sheets.php';
require_once AARYE_DIR . 'includes/class-aarye-guide.php';
require_once AARYE_DIR . 'includes/class-aarye-admin.php';
require_once AARYE_DIR . 'includes/class-aarye-upgrade.php';
require_once AARYE_DIR . 'includes/class-aarye-review.php';
require_once AARYE_DIR . 'includes/class-aarye-recommend.php';
require_once AARYE_DIR . 'includes/class-aarye-privacy.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( get_option( 'aarye_db_version' ) !== AARYE_Entries::DB_VERSION ) {
			AARYE_Entries::install();
		}
		AARYE_Tracker::init();
		AARYE_Protect::init();
		AARYE_Integrations::init();
		AARYE_Placements::init();
		AARYE_Import::init();
		AARYE_Other_Forms::init();
		AARYE_Async::init();
		AARYE_Sheets::init();
		AARYE_Privacy::init();
		if ( is_admin() ) {
			AARYE_Admin::init();
			AARYE_Protect_Admin::init();
			add_action( 'admin_init', array( 'AARYE_Protect', 'upgrade' ) );
			AARYE_Upgrade::init();
			AARYE_Review::init();
			AARYE_Recommend::init();
			if ( get_option( 'aarye_rescore' ) ) {
				add_action( 'admin_init', array( 'AARYE_Entries', 'score_unchecked' ) );
			}
		}
		/**
		 * Aarye is loaded: add-ons start here.
		 */
		do_action( 'aarye_loaded' );
	}
);

// Scheduled on init: earlier, other plugins (WooCommerce) would load their translations too soon.
add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( 'aarye_hourly' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'aarye_hourly' );
		}
	}
);

register_activation_hook( __FILE__, array( 'AARYE_Entries', 'install' ) );

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'aarye_hourly' );
	}
);
