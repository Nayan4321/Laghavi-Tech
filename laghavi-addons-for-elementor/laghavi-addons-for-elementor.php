<?php
/**
 * Plugin Name:       Laghavi Addons for Elementor
 * Plugin URI:        https://laghavi.site/laghavi-addons-for-elementor/
 * Description:       Ready-made Elementor widgets, extensions, a header and footer builder, and section templates you can import in one click. Turn on only what you use.
 * Version:           1.0.3
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       laghavi-addons-for-elementor
 * Elementor tested up to: 4.4
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

define( 'LGAE_VERSION', '1.0.3' );
define( 'LGAE_FILE', __FILE__ );
define( 'LGAE_DIR', plugin_dir_path( __FILE__ ) );
define( 'LGAE_URL', plugin_dir_url( __FILE__ ) );

require_once LGAE_DIR . 'includes/class-lgae-registry.php';
require_once LGAE_DIR . 'includes/class-lgae-settings.php';
require_once LGAE_DIR . 'includes/class-lgae-plugin.php';
require_once LGAE_DIR . 'includes/class-lgae-templates.php';
require_once LGAE_DIR . 'includes/class-lgae-library.php';
require_once LGAE_DIR . 'includes/class-lgae-contact-form.php';
require_once LGAE_DIR . 'includes/class-lgae-admin.php';

add_action( 'plugins_loaded', array( 'LGAE_Plugin', 'init' ) );
