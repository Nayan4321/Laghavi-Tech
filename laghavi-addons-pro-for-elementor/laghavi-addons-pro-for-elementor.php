<?php
/**
 * Plugin Name:       Laghavi Addons Pro for Elementor
 * Plugin URI:        https://laghavi.site/laghavi-addons-for-elementor/
 * Description:       Pro add-on for Laghavi Addons for Elementor: theme builder, popup builder, form builder with saved entries, loop builder, more widgets, motion effects, sticky elements, custom CSS and dynamic content.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor, laghavi-addons-for-elementor
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       laghavi-addons-pro-for-elementor
 * Update URI:        https://laghavi.site/laghavi-addons-pro-for-elementor
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

define( 'LGAEP_VERSION', '1.0.1' );
define( 'LGAEP_FILE', __FILE__ );
define( 'LGAEP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LGAEP_URL', plugin_dir_url( __FILE__ ) );
define( 'LGAEP_SLUG', 'laghavi-addons-pro-for-elementor' );

if ( ! defined( 'LGAEP_LICENSE_SERVER' ) ) {
	// Laghavi License Manager's API on the store (laghavi.site).
	define( 'LGAEP_LICENSE_SERVER', 'https://laghavi.site/wp-json/laghavi-licenses/v1/' );
}

require_once LGAEP_DIR . 'includes/class-lgaep-license.php';

/**
 * Whether Pro features run: the free plugin is active and the license is valid.
 *
 * @return bool
 */
function lgaep_active() {
	return defined( 'LGAE_VERSION' ) && LGAEP_License::is_valid();
}

/**
 * Pro widgets, extensions (modules) and libraries, added to the free plugin's list.
 * Each includes/registry/*.php returns the same shape as the free plugin's registry files.
 *
 * @param array $all widgets, extensions, vendor.
 * @return array
 */
function lgaep_registry( $all ) {
	if ( ! lgaep_active() ) {
		return $all;
	}
	$files = glob( LGAEP_DIR . 'includes/registry/*.php' );
	sort( $files );
	foreach ( (array) $files as $file ) {
		$part = include $file;
		if ( ! is_array( $part ) ) {
			continue;
		}
		foreach ( array( 'widgets', 'extensions' ) as $k ) {
			if ( empty( $part[ $k ] ) || ! is_array( $part[ $k ] ) ) {
				continue;
			}
			foreach ( $part[ $k ] as $key => $spec ) {
				$spec['dir']        = LGAEP_DIR;
				$spec['url']        = LGAEP_URL;
				$spec['pro']        = true;
				$spec['version']    = LGAEP_VERSION;
				$all[ $k ][ $key ]  = $spec;
			}
		}
		if ( ! empty( $part['vendor'] ) && is_array( $part['vendor'] ) ) {
			foreach ( $part['vendor'] as $handle => $file_name ) {
				$all['vendor'][ $handle ] = LGAEP_URL . 'assets/vendor/' . $file_name;
			}
		}
	}
	return $all;
}
add_filter( 'lgae_registry', 'lgaep_registry' );

/**
 * Pro widget groups on the free plugin's Widgets screen.
 *
 * @param array $groups key => label.
 * @return array
 */
function lgaep_groups( $groups ) {
	if ( lgaep_active() ) {
		$groups['theme']     = __( 'Theme builder', 'laghavi-addons-pro-for-elementor' );
		$groups['marketing'] = __( 'Popups and marketing', 'laghavi-addons-pro-for-elementor' );
		$groups['creative']  = __( 'Creative', 'laghavi-addons-pro-for-elementor' );
	}
	return $groups;
}
add_filter( 'lgae_groups', 'lgaep_groups' );

/**
 * Pro section templates.
 *
 * @param array $sources Template folders.
 * @return array
 */
function lgaep_templates( $sources ) {
	if ( lgaep_active() ) {
		$sources[] = array(
			'dir'   => LGAEP_DIR . 'templates/',
			'url'   => LGAEP_URL,
			'token' => '{{LGAEP_URL}}',
			'pro'   => true,
		);
	}
	return $sources;
}
add_filter( 'lgae_template_sources', 'lgaep_templates' );

add_action(
	'plugins_loaded',
	static function () {
		if ( ! defined( 'LGAE_VERSION' ) ) {
			add_action( 'admin_notices', 'lgaep_missing_free_plugin_notice' );
			return;
		}
		if ( version_compare( LGAE_VERSION, '1.0.2', '<' ) ) {
			add_action( 'admin_notices', 'lgaep_old_free_plugin_notice' );
		}
		// The license screen and updates always work, so a key can be entered.
		LGAEP_License::init();
	},
	5
);

/**
 * Notice shown when the free plugin is not active.
 */
function lgaep_missing_free_plugin_notice() {
	if ( current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Laghavi Addons Pro needs the free Laghavi Addons for Elementor plugin. Please install and activate it.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
	}
}

/**
 * Notice shown when the free plugin is older than Pro needs.
 */
function lgaep_old_free_plugin_notice() {
	if ( current_user_can( 'update_plugins' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Laghavi Addons Pro works best with Laghavi Addons for Elementor 1.0.2 or newer. Please update the free plugin.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'lgaep_daily' );
	}
);
