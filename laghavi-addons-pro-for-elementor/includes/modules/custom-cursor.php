<?php
/**
 * Custom Cursor: a dot, ring, dot with ring, image or text cursor for the whole site (Laghavi Addons › Extensions
 * settings, with a per-page switch) or only over chosen elements. Touch screens keep their normal behaviour,
 * form fields keep the normal text cursor, and nothing trails behind for visitors who ask for less motion.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Custom Cursor.
 */
class LGAEP_Ext_Custom_Cursor {

	const GROUP = 'lgaep_cursor';

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		LGAEP_Ext_Pro::section( 'lgaep_section_cursor', __( 'Custom Cursor', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'controls' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAEP_Ext_Pro::want( 'custom-cursor', '"lgaep_cursor":"' );
		if ( LGAEP_Ext_Pro::load_ext_settings() ) {
			LGAE_Ext_Settings::add_group(
				self::GROUP,
				__( 'Custom cursor', 'laghavi-addons-pro-for-elementor' ),
				array(
					'enable' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Use a custom cursor on the whole site', 'laghavi-addons-pro-for-elementor' ),
						'default' => 0,
						'help'    => __( 'Elements can also get their own cursor in Elementor: Advanced › Custom Cursor.', 'laghavi-addons-pro-for-elementor' ),
					),
					'type'   => array(
						'type'    => 'select',
						'label'   => __( 'Cursor', 'laghavi-addons-pro-for-elementor' ),
						'default' => 'dot-ring',
						'options' => self::types( false ),
					),
					'color'  => array(
						'type'    => 'color',
						'label'   => __( 'Colour', 'laghavi-addons-pro-for-elementor' ),
						'default' => '#7c3aed',
					),
					'size'   => array(
						'type'    => 'number',
						'label'   => __( 'Size (px)', 'laghavi-addons-pro-for-elementor' ),
						'default' => 36,
						'min'     => 6,
						'max'     => 160,
					),
					'text'   => array(
						'type'    => 'text',
						'label'   => __( 'Text (for the text cursor)', 'laghavi-addons-pro-for-elementor' ),
						'default' => '',
					),
					'image'  => array(
						'type'    => 'text',
						'label'   => __( 'Image URL (for the image cursor)', 'laghavi-addons-pro-for-elementor' ),
						'default' => '',
					),
					'grow'   => array(
						'type'    => 'checkbox',
						'label'   => __( 'Grow over links and buttons', 'laghavi-addons-pro-for-elementor' ),
						'default' => 1,
					),
					'blend'  => array(
						'type'    => 'checkbox',
						'label'   => __( 'Invert colours under the cursor (difference blend)', 'laghavi-addons-pro-for-elementor' ),
						'default' => 0,
					),
				),
				array( __CLASS__, 'document_controls' )
			);
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 21 );
	}

	/**
	 * Cursor types.
	 *
	 * @param bool $element For an element (adds "site cursor" and "normal cursor").
	 * @return array
	 */
	public static function types( $element ) {
		$out = array(
			'dot'      => __( 'Dot', 'laghavi-addons-pro-for-elementor' ),
			'ring'     => __( 'Ring', 'laghavi-addons-pro-for-elementor' ),
			'dot-ring' => __( 'Dot with a trailing ring', 'laghavi-addons-pro-for-elementor' ),
			'image'    => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
			'text'     => __( 'Text in a circle', 'laghavi-addons-pro-for-elementor' ),
		);
		if ( $element ) {
			$out = array( '' => __( 'Off', 'laghavi-addons-pro-for-elementor' ) ) + $out + array( 'native' => __( 'Normal system cursor', 'laghavi-addons-pro-for-elementor' ) );
		}
		return $out;
	}

	/**
	 * Per-page switch.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function document_controls( $document ) {
		LGAE_Ext_Settings::switch_control( $document, 'lgaep_cursor_page', __( 'Custom cursor', 'laghavi-addons-pro-for-elementor' ) );
	}

	/**
	 * Element controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$el->add_control(
			'lgaep_cursor',
			array(
				'label'              => __( 'Cursor over this element', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => self::types( true ),
				'prefix_class'       => 'lgaep-cursor-el-',
				'frontend_available' => true,
				'render_type'        => 'template',
			)
		);
		$el->add_control(
			'lgaep_cursor_text',
			array(
				'label'              => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::TEXT,
				'default'            => __( 'View', 'laghavi-addons-pro-for-elementor' ),
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => array( 'lgaep_cursor' => 'text' ),
			)
		);
		$el->add_control(
			'lgaep_cursor_image',
			array(
				'label'              => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::MEDIA,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => array( 'lgaep_cursor' => 'image' ),
			)
		);
		$el->add_control(
			'lgaep_cursor_color',
			array(
				'label'              => __( 'Colour', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::COLOR,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => array( 'lgaep_cursor' => array( 'dot', 'ring', 'dot-ring', 'text' ) ),
			)
		);
		$el->add_control(
			'lgaep_cursor_size',
			array(
				'label'              => __( 'Size (px)', 'laghavi-addons-pro-for-elementor' ),
				'type'               => Controls_Manager::NUMBER,
				'min'                => 6,
				'max'                => 200,
				'frontend_available' => true,
				'render_type'        => 'none',
				'condition'          => array( 'lgaep_cursor' => array( 'dot', 'ring', 'dot-ring', 'image', 'text' ) ),
			)
		);
	}

	/**
	 * Site-wide settings for this request, or null.
	 *
	 * @return array|null
	 */
	public static function site() {
		if ( ! class_exists( 'LGAE_Ext_Settings' ) || is_admin() || LGAEP_Ext_Pro::is_editor() ) {
			return null;
		}
		$s = LGAE_Ext_Settings::get( self::GROUP );
		return LGAE_Ext_Settings::is_on( 'lgaep_cursor_page', ! empty( $s['enable'] ) ) ? $s : null;
	}

	/**
	 * Files and site settings.
	 */
	public static function assets() {
		$s = self::site();
		if ( ! $s ) {
			return;
		}
		LGAEP_Ext_Pro::enqueue( 'custom-cursor' );
		$color = sanitize_hex_color( $s['color'] );
		$cfg   = array(
			'type'  => isset( self::types( false )[ $s['type'] ] ) ? $s['type'] : 'dot-ring',
			'color' => $color ? $color : '#7c3aed',
			'size'  => max( 6, min( 160, (int) $s['size'] ) ),
			'text'  => sanitize_text_field( (string) $s['text'] ),
			'image' => esc_url_raw( (string) $s['image'] ),
			'grow'  => ! empty( $s['grow'] ),
			'blend' => ! empty( $s['blend'] ),
		);
		wp_add_inline_script( 'lgaep-ext-custom-cursor', 'window.LGAEP_CURSOR=' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	/**
	 * Load the files where an element cursor is used.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		$s = $el->get_settings();
		if ( ! empty( $s['lgaep_cursor'] ) ) {
			LGAEP_Ext_Pro::enqueue( 'custom-cursor' );
		}
	}
}
