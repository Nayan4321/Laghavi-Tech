<?php
/**
 * Plugin Name:       Sarala Login Page Pro
 * Plugin URI:        https://laghavi.site/sarala-login-page/
 * Description:       Pro add-on for Sarala Login Page: a protected super admin who manages the other admins, a log of every user's activity, and per-role or per-user control over admin menus, editor blocks and panels, custom fields, and front-end blocks and widgets, login redirects per role, an AJAX login widget, custom profile pictures and control over disconnecting social accounts, login page templates, button styles and brand colours, Slack, TikTok, Twitch, VK, Patreon, Amazon and Disqus login, CAPTCHA with a security question backup, encrypted provider keys, blocked redirects, strong passwords and password expiry per role, password reset protection, active session management with session limits, and suspicious login alerts.
 * Version:           1.4.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  sarala-login-page
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sarala-login-page-pro
 * Update URI:        https://laghavi.site/sarala-login-page-pro
 *
 * @package SaralaLoginPagePro
 */

defined( 'ABSPATH' ) || exit;

define( 'SLPP_VERSION', '1.4.1' );
define( 'SLPP_FILE', __FILE__ );
define( 'SLPP_DIR', plugin_dir_path( __FILE__ ) );
define( 'SLPP_URL', plugin_dir_url( __FILE__ ) );
define( 'SLPP_SLUG', 'sarala-login-page-pro' );

if ( ! defined( 'SLPP_LICENSE_SERVER' ) ) {
	// Laghavi License Manager's API on the store (laghavi.site).
	define( 'SLPP_LICENSE_SERVER', 'https://laghavi.site/wp-json/laghavi-licenses/v1/' );
}

require_once SLPP_DIR . 'includes/class-slpp-license.php';
require_once SLPP_DIR . 'includes/class-slpp-owner.php';
require_once SLPP_DIR . 'includes/class-slpp-activity.php';
require_once SLPP_DIR . 'includes/class-slpp-restrictions.php';
require_once SLPP_DIR . 'includes/class-slpp-visibility.php';
require_once SLPP_DIR . 'includes/class-slpp-login-design.php';
require_once SLPP_DIR . 'includes/class-slpp-account-pages.php';
require_once SLPP_DIR . 'includes/class-slpp-redirects.php';
require_once SLPP_DIR . 'includes/class-slpp-login-widget.php';
require_once SLPP_DIR . 'includes/class-slpp-profiles.php';
require_once SLPP_DIR . 'includes/class-slpp-secrets.php';
require_once SLPP_DIR . 'includes/class-slpp-providers.php';
require_once SLPP_DIR . 'includes/class-slpp-button-style.php';
require_once SLPP_DIR . 'includes/class-slpp-captcha.php';
require_once SLPP_DIR . 'includes/class-slpp-fields.php';
require_once SLPP_DIR . 'includes/class-slpp-security.php';
require_once SLPP_DIR . 'includes/class-slpp-passwords.php';
require_once SLPP_DIR . 'includes/class-slpp-sessions.php';
require_once SLPP_DIR . 'includes/class-slpp-suspicious.php';

// Encrypted provider keys are always readable while Pro is active, license or not, so logins never break.
SLPP_Secrets::init_decrypt();

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'SARALOPA_Settings' ) ) {
			add_action( 'admin_notices', 'slpp_missing_free_plugin_notice' );
			return;
		}

		// The license screen and updates always work, so a key can be entered.
		SLPP_License::init();

		if ( ! SLPP_License::is_valid() ) {
			return;
		}

		SLPP_Owner::init();
		SLPP_Activity::init();
		SLPP_Restrictions::init();
		SLPP_Visibility::init();
		SLPP_Login_Design::init();
		SLPP_Account_Pages::init();
		SLPP_Redirects::init();
		SLPP_Login_Box::init();
		SLPP_Profiles::init();
		SLPP_Secrets::init_encrypt();
		SLPP_Providers::init();
		SLPP_Button_Style::init();
		SLPP_Captcha::init();
		SLPP_Fields::init();

		// Passwords, sessions and suspicious logins. define( 'SLPP_DISABLE_SECURITY', true ); in
		// wp-config.php switches them off in an emergency (the screens stay, the rules stop).
		SLPP_Security::init();
		if ( ! SLPP_Security::disabled() ) {
			SLPP_Passwords::init();
		}
		SLPP_Sessions::init();
		SLPP_Suspicious::init();
	},
	20
);

/**
 * Notice shown when the free plugin is not active.
 */
function slpp_missing_free_plugin_notice() {
	if ( current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Sarala Login Page Pro needs the free Sarala Login Page plugin. Please install and activate it.', 'sarala-login-page-pro' ) . '</p></div>';
	}
}

register_activation_hook(
	__FILE__,
	static function () {
		// Whoever activates Pro becomes the super admin, unless one is already set.
		if ( ! get_option( 'slpp_owner' ) && current_user_can( 'manage_options' ) ) {
			update_option( 'slpp_owner', get_current_user_id() );
		}
		SLPP_Activity::install();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'slpp_daily' );
		// Give the free plugin its keys back in plain form.
		SLPP_Secrets::restore_plain();
	}
);
