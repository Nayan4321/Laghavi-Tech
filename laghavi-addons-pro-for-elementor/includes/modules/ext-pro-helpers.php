<?php
/**
 * Shared helpers for the Pro extensions: register and load their files (assets/css|js/ext-<key>.*)
 * only on pages that use them, add control sections to elements and remove Elementor's upgrade teasers.
 *
 * Builds on the free plugin's LGAE_Ext helpers.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'LGAE_DIR' ) && ! class_exists( 'LGAE_Ext' ) && is_readable( LGAE_DIR . 'includes/extensions/ext-helpers.php' ) ) {
	require_once LGAE_DIR . 'includes/extensions/ext-helpers.php';
}

/**
 * Pro extension helpers.
 */
class LGAEP_Ext_Pro {

	/**
	 * Hooks added.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Extension keys wanted on this page: key => needle.
	 *
	 * @var array
	 */
	private static $wanted = array();

	/**
	 * Elementor teaser controls to remove: section id => control ids.
	 *
	 * @var array
	 */
	private static $teasers = array();

	/**
	 * Hooks shared by all Pro extensions (once).
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		if ( class_exists( 'LGAE_Ext' ) ) {
			LGAE_Ext::boot();
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 6 );
		add_action( 'elementor/frontend/after_register_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_wanted' ), 20 );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'preview_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'preview_assets' ) );
		add_action( 'elementor/element/after_section_end', array( __CLASS__, 'drop_teasers' ), 5, 2 );
	}

	/**
	 * Pro extension keys from the registry.
	 *
	 * @return string[]
	 */
	private static function keys() {
		$out = array();
		foreach ( LGAE_Registry::extensions() as $key => $spec ) {
			if ( ! empty( $spec['pro'] ) ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	/**
	 * Register assets/css/ext-<key>.css and assets/js/ext-<key>.js (handle lgaep-ext-<key>).
	 */
	public static function register_assets() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		if ( class_exists( 'LGAE_Ext' ) ) {
			LGAE_Ext::register_assets();
		}
		foreach ( self::keys() as $key ) {
			if ( is_readable( LGAEP_DIR . 'assets/css/ext-' . $key . '.css' ) ) {
				wp_register_style( 'lgaep-ext-' . $key, LGAEP_URL . 'assets/css/ext-' . $key . '.css', array(), LGAEP_VERSION );
			}
			if ( is_readable( LGAEP_DIR . 'assets/js/ext-' . $key . '.js' ) ) {
				wp_register_script( 'lgaep-ext-' . $key, LGAEP_URL . 'assets/js/ext-' . $key . '.js', array( 'lgae-ext-common' ), LGAEP_VERSION, true );
			}
		}
	}

	/**
	 * Load an extension's files now.
	 *
	 * @param string $key Extension key.
	 */
	public static function enqueue( $key ) {
		self::register_assets();
		if ( wp_style_is( 'lgaep-ext-' . $key, 'registered' ) ) {
			wp_enqueue_style( 'lgaep-ext-' . $key );
		}
		if ( wp_script_is( 'lgaep-ext-' . $key, 'registered' ) ) {
			wp_enqueue_script( 'lgaep-ext-' . $key );
		}
	}

	/**
	 * Load an extension's files in the head when the page's Elementor data contains $needle.
	 *
	 * @param string $key    Extension key.
	 * @param string $needle Text to look for.
	 */
	public static function want( $key, $needle ) {
		self::$wanted[ $key ] = $needle;
	}

	/**
	 * Enqueue wanted extensions used on the current page.
	 */
	public static function enqueue_wanted() {
		if ( ! self::$wanted || ! is_singular() ) {
			return;
		}
		$data = (string) get_post_meta( get_queried_object_id(), '_elementor_data', true );
		if ( '' === $data ) {
			return;
		}
		foreach ( self::$wanted as $key => $needle ) {
			if ( false !== strpos( $data, $needle ) ) {
				self::enqueue( $key );
			}
		}
	}

	/**
	 * Editor preview: any element can get any option, so load every Pro extension file.
	 */
	public static function preview_assets() {
		foreach ( self::keys() as $key ) {
			if ( LGAE_Settings::extension_on( $key ) ) {
				self::enqueue( $key );
			}
		}
	}

	/**
	 * Add one controls section to the Advanced tab of the chosen element types.
	 *
	 * @param string   $id       Section id.
	 * @param string   $label    Label.
	 * @param callable $callback Receives ( $element, $type ).
	 * @param array    $targets  widget, container, section, column.
	 */
	public static function section( $id, $label, $callback, $targets = array( 'widget', 'container', 'section', 'column' ) ) {
		LGAE_Ext::section( $id, $label, $callback, $targets );
	}

	/**
	 * Remove one of Elementor's "upgrade" teasers when the matching feature is on.
	 *
	 * @param string $section_id Section that holds it.
	 * @param array  $control_ids Controls to remove (the section id itself removes the whole section).
	 */
	public static function drop_teaser( $section_id, $control_ids ) {
		self::$teasers[ $section_id ] = array_merge( isset( self::$teasers[ $section_id ] ) ? self::$teasers[ $section_id ] : array(), (array) $control_ids );
	}

	/**
	 * Remove teasers after their section ends.
	 *
	 * @param \Elementor\Controls_Stack $element    Element.
	 * @param string                    $section_id Section.
	 */
	public static function drop_teasers( $element, $section_id ) {
		if ( empty( self::$teasers[ $section_id ] ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		$manager = \Elementor\Plugin::$instance->controls_manager;
		$stack   = $element->get_unique_name();
		foreach ( self::$teasers[ $section_id ] as $control_id ) {
			if ( $manager->get_control_from_stack( $stack, $control_id ) ) {
				$manager->remove_control_from_stack( $stack, $control_id );
			}
		}
	}

	/**
	 * Is this the Elementor editor or its preview?
	 *
	 * @return bool
	 */
	public static function is_editor() {
		return class_exists( 'LGAE_Ext' ) && LGAE_Ext::is_editor();
	}

	/**
	 * Elementor device keys and labels for "on these devices" controls.
	 *
	 * @return array
	 */
	public static function devices() {
		return array(
			'desktop' => __( 'Desktop', 'laghavi-addons-pro-for-elementor' ),
			'tablet'  => __( 'Tablet', 'laghavi-addons-pro-for-elementor' ),
			'mobile'  => __( 'Mobile', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Site-wide extension settings from the free plugin (Laghavi Addons › Extensions settings), if loaded.
	 *
	 * @return bool
	 */
	public static function load_ext_settings() {
		if ( ! class_exists( 'LGAE_Ext_Settings' ) && defined( 'LGAE_DIR' ) && is_readable( LGAE_DIR . 'includes/extensions/ext-settings.php' ) ) {
			require_once LGAE_DIR . 'includes/extensions/ext-settings.php';
		}
		return class_exists( 'LGAE_Ext_Settings' );
	}

	/**
	 * Elementor page settings of the queried page.
	 *
	 * @return array
	 */
	public static function page_settings() {
		if ( ! is_singular() ) {
			return array();
		}
		$s = get_post_meta( get_queried_object_id(), '_elementor_page_settings', true );
		return is_array( $s ) ? $s : array();
	}

	/**
	 * Walk an Elementor elements tree and call $fn( &$element ) on each element.
	 *
	 * @param array    $elements Elements (by reference).
	 * @param callable $fn       Callback receiving the element by reference.
	 */
	public static function walk( &$elements, $fn ) {
		if ( ! is_array( $elements ) ) {
			return;
		}
		foreach ( $elements as &$el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$fn( $el );
			if ( ! empty( $el['elements'] ) ) {
				self::walk( $el['elements'], $fn );
			}
		}
		unset( $el );
	}

	/**
	 * Map of element id => settings for an elements tree.
	 *
	 * @param array $elements Elements.
	 * @return array
	 */
	public static function settings_by_id( $elements ) {
		$map = array();
		self::walk(
			$elements,
			function ( &$el ) use ( &$map ) {
				if ( ! empty( $el['id'] ) ) {
					$map[ $el['id'] ] = isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array();
				}
			}
		);
		return $map;
	}
}
