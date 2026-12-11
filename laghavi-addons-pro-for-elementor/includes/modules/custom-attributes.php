<?php
/**
 * Custom Attributes: add HTML attributes to any element, one "key|value" per line.
 *
 * Safety: attribute names are checked and values escaped. For users who may not post unfiltered HTML,
 * event attributes (onclick, onload ...) and javascript:, vbscript: and data: URLs are removed when they save,
 * and again when the page is shown if the last person to save the page may not post unfiltered HTML.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Custom Attributes.
 */
class LGAEP_Ext_Custom_Attributes {

	const KEY = 'lgaep_attributes';

	/**
	 * Attributes never set from here (Elementor manages them).
	 *
	 * @var string[]
	 */
	private static $reserved = array( 'class', 'id', 'data-id', 'data-element_type', 'data-settings', 'data-widget_type', 'data-model-cid' );

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		LGAEP_Ext_Pro::drop_teaser( 'section_custom_attributes_pro', array( 'custom_attributes_pro', 'section_custom_attributes_pro' ) );
		LGAEP_Ext_Pro::section( 'lgaep_section_attributes', __( 'Attributes', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'controls' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		add_filter( 'elementor/document/save/data', array( __CLASS__, 'clean_save' ), 20, 2 );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$el->add_control(
			self::KEY,
			array(
				'label'       => __( 'Attributes', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'placeholder' => "data-track|hero\naria-label|Main banner",
				'description' => __( 'One attribute per line as name|value, for example: data-track|hero. Use a name on its own for an attribute without a value.', 'laghavi-addons-pro-for-elementor' ),
				'render_type' => 'none',
				'dynamic'     => array( 'active' => true ),
			)
		);
	}

	/**
	 * Turn the text into name => value pairs.
	 *
	 * @param string $text   Raw text.
	 * @param bool   $strict Remove event attributes and script URLs.
	 * @return array
	 */
	public static function parse( $text, $strict ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = explode( '|', $line, 2 );
			$name  = strtolower( trim( $parts[0] ) );
			$value = isset( $parts[1] ) ? trim( $parts[1] ) : '';
			if ( ! preg_match( '/^[a-z_:][a-z0-9_.:-]*$/', $name ) || in_array( $name, self::$reserved, true ) ) {
				continue;
			}
			if ( $strict && ! self::safe( $name, $value ) ) {
				continue;
			}
			$out[ $name ] = $value;
		}
		return $out;
	}

	/**
	 * Is one attribute safe for users without unfiltered_html?
	 *
	 * @param string $name  Lower-case name.
	 * @param string $value Value.
	 * @return bool
	 */
	public static function safe( $name, $value ) {
		if ( 0 === strpos( $name, 'on' ) || in_array( $name, array( 'style', 'srcdoc', 'formaction', 'action' ), true ) ) {
			return false;
		}
		// Remove spaces, control characters and HTML entities that could hide a scheme.
		$plain = strtolower( (string) preg_replace( '/[\s\x00-\x1f]+/', '', html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		return ! preg_match( '/(^|[^a-z])(javascript|vbscript|data|livescript):/', $plain );
	}

	/**
	 * Rebuild the text from pairs.
	 *
	 * @param array $pairs name => value.
	 * @return string
	 */
	private static function join( $pairs ) {
		$lines = array();
		foreach ( $pairs as $k => $v ) {
			$lines[] = '' === $v ? $k : $k . '|' . $v;
		}
		return implode( "\n", $lines );
	}

	/**
	 * Clean the attributes when a user without unfiltered_html saves.
	 *
	 * @param array                         $data     Data being saved.
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return array
	 */
	public static function clean_save( $data, $document ) {
		if ( current_user_can( 'unfiltered_html' ) || ! is_array( $data ) || empty( $data['elements'] ) || ! is_array( $data['elements'] ) ) {
			return $data;
		}
		unset( $document );
		LGAEP_Ext_Pro::walk(
			$data['elements'],
			function ( &$el ) {
				if ( isset( $el['settings'][ self::KEY ] ) && is_string( $el['settings'][ self::KEY ] ) ) {
					$el['settings'][ self::KEY ] = self::join( self::parse( $el['settings'][ self::KEY ], true ) );
				}
			}
		);
		return $data;
	}

	/**
	 * Was the page being shown last saved by someone who may post unfiltered HTML?
	 *
	 * @return bool
	 */
	private static function trusted() {
		static $cache = array();
		$doc = null;
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
			$doc = \Elementor\Plugin::$instance->documents->get_current();
		}
		$id = $doc ? (int) $doc->get_main_id() : (int) get_the_ID();
		if ( ! $id ) {
			return false;
		}
		if ( ! isset( $cache[ $id ] ) ) {
			$user          = (int) get_post_meta( $id, '_edit_last', true );
			$user          = $user ? $user : (int) get_post_field( 'post_author', $id );
			$cache[ $id ] = $user && user_can( $user, 'unfiltered_html' );
		}
		return $cache[ $id ];
	}

	/**
	 * Add the attributes to the element's wrapper.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s    = $el->get_settings_for_display();
		$text = isset( $s[ self::KEY ] ) && is_string( $s[ self::KEY ] ) ? $s[ self::KEY ] : '';
		if ( '' === trim( $text ) ) {
			return;
		}
		foreach ( self::parse( $text, ! self::trusted() ) as $name => $value ) {
			$el->add_render_attribute( '_wrapper', $name, $value );
		}
	}
}
