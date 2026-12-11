<?php
/**
 * The list of widgets and extensions. Each group file in includes/registry/ returns its own part.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registry.
 */
class LGAE_Registry {

	/**
	 * Cache.
	 *
	 * @var array|null
	 */
	private static $all = null;

	/**
	 * Widget groups shown on the settings screen.
	 *
	 * @return array key => label
	 */
	public static function groups() {
		$groups = array(
			'content'     => __( 'Text and content', 'laghavi-addons-for-elementor' ),
			'interactive' => __( 'Interactive', 'laghavi-addons-for-elementor' ),
			'media'       => __( 'Images, video and maps', 'laghavi-addons-for-elementor' ),
			'posts'       => __( 'Posts and listings', 'laghavi-addons-for-elementor' ),
			'site'        => __( 'Header, footer and site', 'laghavi-addons-for-elementor' ),
			'forms'       => __( 'Forms', 'laghavi-addons-for-elementor' ),
			'woo'         => __( 'WooCommerce', 'laghavi-addons-for-elementor' ),
		);
		/**
		 * Filters the widget groups (add-ons may add their own).
		 *
		 * @param array $groups key => label.
		 */
		return (array) apply_filters( 'lgae_groups', $groups );
	}

	/**
	 * Everything from includes/registry/*.php.
	 *
	 * Each file returns array( 'widgets' => array( key => spec ), 'extensions' => array( key => spec ) ).
	 * Widget spec: title, group, class, file (relative to the plugin), requires (optional: woocommerce|cf7|wpforms|fluentform|gravityforms|ninjaforms|weforms), libs (optional vendor handles).
	 * Extension spec: title, description, class, file.
 * Vendor: handle => file name in assets/vendor/ (bundled libraries; list the handle in a widget's 'libs').
	 *
	 * @return array widgets, extensions.
	 */
	public static function all() {
		if ( null !== self::$all ) {
			return self::$all;
		}
		$out   = array(
			'widgets'    => array(),
			'extensions' => array(),
			'vendor'     => array(),
		);
		$files = glob( LGAE_DIR . 'includes/registry/*.php' );
		sort( $files );
		foreach ( (array) $files as $file ) {
			$part = include $file;
			if ( ! is_array( $part ) ) {
				continue;
			}
			foreach ( array( 'widgets', 'extensions', 'vendor' ) as $k ) {
				if ( ! empty( $part[ $k ] ) && is_array( $part[ $k ] ) ) {
					$out[ $k ] = array_merge( $out[ $k ], $part[ $k ] );
				}
			}
		}
		/**
		 * Add-ons (such as the Pro plugin) add their own widgets, extensions and libraries here.
		 * Their specs carry 'dir' and 'url' (their plugin folder) so files and assets load from there.
		 */
		$out = apply_filters( 'lgae_registry', $out );
		uasort(
			$out['widgets'],
			function ( $a, $b ) {
				return strcasecmp( $a['title'], $b['title'] );
			}
		);
		self::$all = $out;
		return $out;
	}

	/**
	 * Folder and URL a spec's files live in (this plugin, or an add-on).
	 *
	 * @param array $spec Widget or extension spec.
	 * @return array dir, url (both with a trailing slash).
	 */
	public static function base( $spec ) {
		return array(
			'dir' => ! empty( $spec['dir'] ) ? trailingslashit( $spec['dir'] ) : LGAE_DIR,
			'url' => ! empty( $spec['url'] ) ? trailingslashit( $spec['url'] ) : LGAE_URL,
		);
	}

	/**
	 * Widgets.
	 *
	 * @return array
	 */
	public static function widgets() {
		$all = self::all();
		return $all['widgets'];
	}

	/**
	 * Extensions.
	 *
	 * @return array
	 */
	public static function extensions() {
		$all = self::all();
		return $all['extensions'];
	}

	/**
	 * Whether the plugin a widget needs is active.
	 *
	 * @param string $requires Requirement key.
	 * @return bool
	 */
	public static function available( $requires ) {
		switch ( $requires ) {
			case 'woocommerce':
				return class_exists( 'WooCommerce' );
			case 'cf7':
				return defined( 'WPCF7_VERSION' );
			case 'wpforms':
				return function_exists( 'wpforms' );
			case 'fluentform':
				return defined( 'FLUENTFORM' );
			case 'gravityforms':
				return class_exists( 'GFForms' );
			case 'ninjaforms':
				return class_exists( 'Ninja_Forms' );
			case 'weforms':
				return class_exists( 'WeForms' );
			default:
				return true;
		}
	}

	/**
	 * Names of the plugins a requirement key stands for.
	 *
	 * @param string $requires Key.
	 * @return string
	 */
	public static function requirement_label( $requires ) {
		$map = array(
			'woocommerce'  => 'WooCommerce',
			'cf7'          => 'Contact Form 7',
			'wpforms'      => 'WPForms',
			'fluentform'   => 'Fluent Forms',
			'gravityforms' => 'Gravity Forms',
			'ninjaforms'   => 'Ninja Forms',
			'weforms'      => 'weForms',
		);
		return isset( $map[ $requires ] ) ? $map[ $requires ] : '';
	}
}
