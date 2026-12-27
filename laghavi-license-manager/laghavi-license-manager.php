<?php
/**
 * Plugin Name:       Laghavi License Manager
 * Plugin URI:        https://laghavi.site/
 * Description:       Sell plugins with WooCommerce: license keys on purchase, downloads in My Account, keys that follow Laghavi Subscriptions (cancel any time, key works until the paid period ends), site activations and automatic updates.
 * Version:           1.4.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * Text Domain:       laghavi-license-manager
 *
 * @package LaghaviLicenseManager
 */

defined( 'ABSPATH' ) || exit;

define( 'LLM_VERSION', '1.4.0' );
define( 'LLM_FILE', __FILE__ );
define( 'LLM_DIR', plugin_dir_path( __FILE__ ) );
define( 'LLM_URL', plugin_dir_url( __FILE__ ) );

require_once LLM_DIR . 'includes/class-llm-licenses.php';
require_once LLM_DIR . 'includes/class-llm-product.php';
require_once LLM_DIR . 'includes/class-llm-orders.php';
require_once LLM_DIR . 'includes/class-llm-api.php';
require_once LLM_DIR . 'includes/class-llm-account.php';
require_once LLM_DIR . 'includes/class-llm-admin.php';
require_once LLM_DIR . 'includes/class-llm-pdf.php';
require_once LLM_DIR . 'includes/class-llm-invoice-pdf.php';
require_once LLM_DIR . 'includes/class-llm-invoices.php';
require_once LLM_DIR . 'includes/class-llm-guides.php';
require_once LLM_DIR . 'includes/class-llm-guides-lekhana.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( get_option( 'llm_db_version' ) !== LLM_Licenses::DB_VERSION ) {
			LLM_Licenses::install();
		}
		LLM_Api::init();
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		LLM_Product::init();
		if ( '1' !== get_option( 'llm_translations_merged' ) && did_action( 'init' ) === 0 ) {
			add_action(
				'init',
				static function () {
					LLM_Product::merge_translated_licenses();
					update_option( 'llm_translations_merged', '1', false );
				},
				50
			);
		}
		LLM_Orders::init();
		LLM_Account::init();
		LLM_Invoices::init();
		LLM_Admin::init();
		LLM_Guides::init();
		LLM_Guides_Lekhana::init();
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		LLM_Licenses::install();
		LLM_Account::add_endpoint();
		LLM_Guides::register();
		flush_rewrite_rules();
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
