<?php
/**
 * Plugin Name:       Sabdah Contact Form
 * Plugin URI:        https://laghavi.site/sabdah-contact-form/
 * Description:       Drag-and-drop form builder with entries, notifications, confirmations, conditional logic, multi-page forms and a full design panel for colours, fonts and sizes.
 * Version:           1.0.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Laghavi Digital
 * Author URI:        https://laghavi.site/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sabdah-contact-form
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

define( 'SABDAH_VERSION', '1.0.1' );
define( 'SABDAH_FILE', __FILE__ );
define( 'SABDAH_DIR', plugin_dir_path( __FILE__ ) );
define( 'SABDAH_URL', plugin_dir_url( __FILE__ ) );

/**
 * Modules: file => class. Each class has a static init(). Files that are missing are skipped.
 *
 * @return array
 */
function sabdah_modules() {
	return array(
		'includes/class-sabdah-install.php'                       => 'Sabdah_Install',
		'includes/class-sabdah-settings.php'                      => 'Sabdah_Settings',
		'includes/class-sabdah-forms.php'                         => 'Sabdah_Forms',
		'includes/class-sabdah-entries.php'                       => 'Sabdah_Entries',
		'includes/class-sabdah-fields.php'                        => 'Sabdah_Fields',
		'includes/class-sabdah-conditional.php'                   => 'Sabdah_Conditional',
		'includes/class-sabdah-merge-tags.php'                    => 'Sabdah_Merge_Tags',
		'includes/class-sabdah-logger.php'                        => 'Sabdah_Logger',
		'includes/class-sabdah-akismet.php'                       => 'Sabdah_Akismet',
		'includes/class-sabdah-notifications.php'                 => 'Sabdah_Notifications',
		'includes/class-sabdah-confirmations.php'                 => 'Sabdah_Confirmations',
		'includes/class-sabdah-render.php'                        => 'Sabdah_Render',
		'includes/class-sabdah-submit.php'                        => 'Sabdah_Submit',
		'includes/class-sabdah-design.php'                        => 'Sabdah_Design',
		'includes/class-sabdah-preview.php'                       => 'Sabdah_Preview',
		'includes/class-sabdah-frame.php'                         => 'Sabdah_Frame',
		'includes/class-sabdah-block.php'                         => 'Sabdah_Block',
		'includes/class-sabdah-elementor.php'                     => 'Sabdah_Elementor',
		'includes/class-sabdah-privacy.php'                       => 'Sabdah_Privacy',
		'includes/class-sabdah-aarye.php'                         => 'Sabdah_Aarye',
		'includes/class-sabdah-recommend.php'                     => 'Sabdah_Recommend',
		'includes/class-sabdah-review.php'                        => 'Sabdah_Review',
		'admin/class-sabdah-admin.php'                            => 'Sabdah_Admin',
		'admin/class-sabdah-forms-list.php'                       => 'Sabdah_Forms_List',
		'admin/class-sabdah-new-form.php'                         => 'Sabdah_New_Form',
		'admin/class-sabdah-editor.php'                           => 'Sabdah_Editor',
		'admin/class-sabdah-embed.php'                            => 'Sabdah_Embed',
		'admin/class-sabdah-form-settings.php'                    => 'Sabdah_Form_Settings',
		'admin/class-sabdah-design-admin.php'                     => 'Sabdah_Design_Admin',
		'admin/class-sabdah-entries-admin.php'                    => 'Sabdah_Entries_Admin',
		'admin/class-sabdah-import-export.php'                    => 'Sabdah_Import_Export',
		'admin/class-sabdah-settings-page.php'                    => 'Sabdah_Settings_Page',
		'admin/class-sabdah-addons.php'                           => 'Sabdah_Addons',
		'admin/class-sabdah-dashboard-widget.php'                 => 'Sabdah_Dashboard_Widget',
		'admin/class-sabdah-toolbar.php'                          => 'Sabdah_Toolbar',
	);
}

foreach ( sabdah_modules() as $sabdah_file => $sabdah_class ) {
	if ( is_readable( SABDAH_DIR . $sabdah_file ) ) {
		require_once SABDAH_DIR . $sabdah_file;
	}
}
unset( $sabdah_file, $sabdah_class );

register_activation_hook( __FILE__, array( 'Sabdah_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Sabdah_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		foreach ( sabdah_modules() as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'init' ) ) {
				call_user_func( array( $class, 'init' ) );
			}
		}
		/**
		 * Sabdah is loaded: add-ons can hook in here.
		 */
		do_action( 'sabdah_loaded' );
	}
);
