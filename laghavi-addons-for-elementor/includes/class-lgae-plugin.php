<?php
/**
 * Start-up: Elementor check, widget category, widgets, extensions and assets.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin.
 */
class LGAE_Plugin {

	const CATEGORY = 'laghavi-addons';

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Admin::init();
		LGAE_Templates::init();
		LGAE_Library::init();
		LGAE_Contact_Form::init();
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'need_elementor' ) );
			return;
		}
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'elementor/frontend/after_register_styles', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'editor_styles' ) );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'preview_assets' ) );
		// Extensions load on init (not earlier), so translations are ready when their labels are read.
		add_action( 'init', array( __CLASS__, 'extensions' ), 0 );
	}

	/**
	 * Elementor is missing.
	 */
	public static function need_elementor() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Laghavi Addons for Elementor needs the free Elementor plugin. Please install and activate Elementor.', 'laghavi-addons-for-elementor' ) . '</p></div>';
	}

	/**
	 * Our own group in the Elementor panel.
	 *
	 * @param \Elementor\Elements_Manager $manager Elements manager.
	 */
	public static function category( $manager ) {
		$manager->add_category(
			self::CATEGORY,
			array(
				'title' => __( 'Laghavi Addons', 'laghavi-addons-for-elementor' ),
				'icon'  => 'eicon-apps',
			)
		);
	}

	/**
	 * Register the widgets that are on and whose plugin is active.
	 *
	 * @param \Elementor\Widgets_Manager $manager Widgets manager.
	 */
	public static function widgets( $manager ) {
		require_once LGAE_DIR . 'includes/class-lgae-widget.php';
		foreach ( LGAE_Registry::widgets() as $key => $w ) {
			if ( ! LGAE_Settings::widget_on( $key ) || ! LGAE_Registry::available( isset( $w['requires'] ) ? $w['requires'] : '' ) ) {
				continue;
			}
			$base = LGAE_Registry::base( $w );
			$file = $base['dir'] . $w['file'];
			if ( ! is_readable( $file ) ) {
				continue;
			}
			require_once $file;
			if ( class_exists( $w['class'] ) ) {
				$manager->register( new $w['class']() );
			}
		}
	}

	/**
	 * Load the extensions that are on.
	 */
	public static function extensions() {
		foreach ( LGAE_Registry::extensions() as $key => $e ) {
			if ( ! LGAE_Settings::extension_on( $key ) ) {
				continue;
			}
			$base = LGAE_Registry::base( $e );
			$file = $base['dir'] . $e['file'];
			if ( ! is_readable( $file ) ) {
				continue;
			}
			require_once $file;
			if ( class_exists( $e['class'] ) && method_exists( $e['class'], 'init' ) ) {
				call_user_func( array( $e['class'], 'init' ) );
			}
		}
	}

	/**
	 * Register one stylesheet and one script per widget (only loaded on pages that use the widget),
	 * plus the shared files and bundled libraries.
	 */
	public static function register_assets() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		$v    = LGAE_VERSION;
		wp_register_style( 'lgae-common', LGAE_URL . 'assets/css/common.css', array(), $v );
		wp_register_script( 'lgae-common', LGAE_URL . 'assets/js/common.js', array(), $v, true );
		foreach ( self::vendor() as $handle => $src ) {
			// A full URL comes from an add-on; a file name lives in this plugin's assets/vendor/.
			$url = preg_match( '#^https?://#', $src ) ? $src : LGAE_URL . 'assets/vendor/' . $src;
			wp_register_script( $handle, $url, array(), $v, true );
		}
		foreach ( LGAE_Registry::widgets() as $key => $w ) {
			$base = LGAE_Registry::base( $w );
			$wv   = isset( $w['version'] ) ? $w['version'] : $v;
			if ( is_readable( $base['dir'] . 'assets/css/' . $key . '.css' ) ) {
				wp_register_style( 'lgae-' . $key, $base['url'] . 'assets/css/' . $key . '.css', array( 'lgae-common' ), $wv );
			}
			if ( is_readable( $base['dir'] . 'assets/js/' . $key . '.js' ) ) {
				$deps = array_merge( array( 'lgae-common' ), isset( $w['libs'] ) ? (array) $w['libs'] : array() );
				wp_register_script( 'lgae-' . $key, $base['url'] . 'assets/js/' . $key . '.js', $deps, $wv, true );
			}
		}
	}

	/**
	 * Bundled third-party libraries: handle => file in assets/vendor/.
	 *
	 * @return array
	 */
	public static function vendor() {
		$all = LGAE_Registry::all();
		return apply_filters( 'lgae_vendor_scripts', $all['vendor'] );
	}

	/**
	 * Icons for our widgets in the editor panel.
	 */
	public static function editor_styles() {
		wp_enqueue_style( 'lgae-editor', LGAE_URL . 'assets/css/editor.css', array(), LGAE_VERSION );
	}

	/**
	 * In the editor preview every widget can be dropped in, so load all files.
	 */
	public static function preview_assets() {
		self::register_assets();
		wp_enqueue_style( 'lgae-common' );
		foreach ( array_keys( LGAE_Registry::widgets() ) as $key ) {
			if ( wp_style_is( 'lgae-' . $key, 'registered' ) ) {
				wp_enqueue_style( 'lgae-' . $key );
			}
		}
	}
}
