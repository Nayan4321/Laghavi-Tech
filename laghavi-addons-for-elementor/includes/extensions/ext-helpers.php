<?php
/**
 * Shared helpers for the extensions: add a controls section to many element types, load the
 * extension files only where they are used, and put extra HTML inside a container, section or column.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Extension helpers.
 */
class LGAE_Ext {

	/**
	 * Hooks added.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Extension keys whose files are wanted on this page.
	 *
	 * @var array
	 */
	private static $wanted = array();

	/**
	 * HTML to put inside an element, by element id.
	 *
	 * @var array
	 */
	private static $inject = array();

	/**
	 * Open output buffers, by element id.
	 *
	 * @var array
	 */
	private static $stack = array();

	/**
	 * Hooks shared by all extensions (once).
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 6 );
		add_action( 'elementor/frontend/after_register_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_wanted' ), 20 );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'preview_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'preview_assets' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'inject_start' ), 999 );
		add_action( 'elementor/frontend/after_render', array( __CLASS__, 'inject_end' ), 1 );
	}

	/**
	 * Register assets/css/ext-<key>.css and assets/js/ext-<key>.js for every extension (handle lgae-ext-<key>).
	 */
	public static function register_assets() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		if ( class_exists( 'LGAE_Plugin' ) ) {
			LGAE_Plugin::register_assets();
		}
		$v = LGAE_VERSION;
		wp_register_script( 'lgae-ext-common', LGAE_URL . 'assets/js/ext-common.js', array( 'lgae-common' ), $v, true );
		foreach ( array_keys( LGAE_Registry::extensions() ) as $key ) {
			if ( is_readable( LGAE_DIR . 'assets/css/ext-' . $key . '.css' ) ) {
				wp_register_style( 'lgae-ext-' . $key, LGAE_URL . 'assets/css/ext-' . $key . '.css', array( 'lgae-common' ), $v );
			}
			if ( is_readable( LGAE_DIR . 'assets/js/ext-' . $key . '.js' ) ) {
				wp_register_script( 'lgae-ext-' . $key, LGAE_URL . 'assets/js/ext-' . $key . '.js', array( 'lgae-ext-common' ), $v, true );
			}
		}
	}

	/**
	 * Load an extension's files now (late calls print the style in the footer).
	 *
	 * @param string $key Extension key.
	 */
	public static function enqueue( $key ) {
		self::register_assets();
		if ( wp_style_is( 'lgae-ext-' . $key, 'registered' ) ) {
			wp_enqueue_style( 'lgae-ext-' . $key );
		}
		if ( wp_script_is( 'lgae-ext-' . $key, 'registered' ) ) {
			wp_enqueue_script( 'lgae-ext-' . $key );
		}
	}

	/**
	 * Load an extension's files in the page head when the page's Elementor data contains $needle.
	 * Elements in templates the check cannot see still get the files from enqueue() while they render.
	 *
	 * @param string $key    Extension key.
	 * @param string $needle Text to look for, e.g. '"lgae_glass":"yes"'.
	 */
	public static function want( $key, $needle ) {
		self::$wanted[ $key ] = $needle;
	}

	/**
	 * Enqueue the files of wanted extensions used on the current page.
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
	 * In the editor preview every element can get any option, so load all extension files.
	 */
	public static function preview_assets() {
		foreach ( array_keys( LGAE_Registry::extensions() ) as $key ) {
			if ( LGAE_Settings::extension_on( $key ) ) {
				self::enqueue( $key );
			}
		}
	}

	/**
	 * Is this the Elementor editor or its preview?
	 *
	 * @return bool
	 */
	public static function is_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/**
	 * Add one controls section to the Advanced tab of the chosen element types.
	 *
	 * @param string   $id       Section id.
	 * @param string   $label    Section label.
	 * @param callable $callback Receives ( $element, $type ) and adds the controls.
	 * @param array    $targets  widget, container, section, column.
	 */
	public static function section( $id, $label, $callback, $targets = array( 'widget', 'container', 'section', 'column' ) ) {
		$hooks = array(
			'widget'    => 'elementor/element/common/_section_style/after_section_end',
			'container' => 'elementor/element/container/section_layout/after_section_end',
			'section'   => 'elementor/element/section/section_advanced/after_section_end',
			'column'    => 'elementor/element/column/section_advanced/after_section_end',
		);
		foreach ( $targets as $type ) {
			if ( ! isset( $hooks[ $type ] ) ) {
				continue;
			}
			add_action(
				$hooks[ $type ],
				function ( $element ) use ( $id, $label, $callback, $type ) {
					$element->start_controls_section(
						$id,
						array(
							'label' => $label,
							'tab'   => Controls_Manager::TAB_ADVANCED,
						)
					);
					call_user_func( $callback, $element, $type );
					$element->end_controls_section();
				}
			);
		}
	}

	/**
	 * Put HTML right inside an element's outer tag while it renders (call from elementor/frontend/before_render).
	 *
	 * @param \Elementor\Element_Base $element Element.
	 * @param string                  $html    Escaped HTML.
	 */
	public static function add_html( $element, $html ) {
		self::$inject[ $element->get_id() ][] = $html;
	}

	/**
	 * Start buffering an element that gets extra HTML.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 */
	public static function inject_start( $element ) {
		$id = $element->get_id();
		if ( empty( self::$inject[ $id ] ) ) {
			return;
		}
		self::$stack[] = $id;
		ob_start();
	}

	/**
	 * Put the HTML after the element's opening tag.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 */
	public static function inject_end( $element ) {
		$id = $element->get_id();
		if ( ! self::$stack || end( self::$stack ) !== $id ) {
			return;
		}
		array_pop( self::$stack );
		$out  = (string) ob_get_clean();
		$add  = implode( '', self::$inject[ $id ] );
		$pos  = strpos( $out, '>' );
		$out  = false === $pos ? $out : substr_replace( $out, $add, $pos + 1, 0 );
		unset( self::$inject[ $id ] );
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's own escaped output plus our escaped HTML.
	}

	/**
	 * Slider value with a unit, e.g. array( 'size' => 10, 'unit' => 'px' ).
	 *
	 * @param int|float $size Size.
	 * @param string    $unit Unit.
	 * @return array
	 */
	public static function size( $size, $unit = 'px' ) {
		return array(
			'size' => $size,
			'unit' => $unit,
		);
	}
}
