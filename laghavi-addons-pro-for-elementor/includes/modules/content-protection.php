<?php
/**
 * Content Protection: turn off right-click, text selection, copying, image dragging and save/print/view-source
 * shortcuts on the whole site or on chosen pages. Form fields keep working. This only discourages casual copying:
 * anyone determined can still read the page source or take a screenshot.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

/**
 * Content Protection.
 */
class LGAEP_Ext_Content_Protection {

	const GROUP = 'lgaep_protect';

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		if ( ! LGAEP_Ext_Pro::load_ext_settings() ) {
			return;
		}
		LGAE_Ext_Settings::add_group(
			self::GROUP,
			__( 'Content protection', 'laghavi-addons-pro-for-elementor' ),
			array(
				'enable'  => array(
					'type'    => 'checkbox',
					'label'   => __( 'Protect content on the whole site', 'laghavi-addons-pro-for-elementor' ),
					'default' => 0,
					'help'    => __( 'Or leave this off and turn it on for single pages in Elementor (page settings › Laghavi page extras). Note: this only discourages copying. The text and images are still in the page and anyone determined can get them.', 'laghavi-addons-pro-for-elementor' ),
				),
				'block'   => array(
					'type'    => 'multi',
					'label'   => __( 'Turn off', 'laghavi-addons-pro-for-elementor' ),
					'default' => array( 'rightclick', 'select', 'copy', 'drag' ),
					'options' => array(
						'rightclick' => __( 'Right-click menu', 'laghavi-addons-pro-for-elementor' ),
						'select'     => __( 'Text selection', 'laghavi-addons-pro-for-elementor' ),
						'copy'       => __( 'Copy and cut', 'laghavi-addons-pro-for-elementor' ),
						'drag'       => __( 'Dragging images', 'laghavi-addons-pro-for-elementor' ),
						'keys'       => __( 'Save, print and view-source shortcuts', 'laghavi-addons-pro-for-elementor' ),
					),
				),
				'message' => array(
					'type'    => 'text',
					'label'   => __( 'Message on right-click or copy (optional)', 'laghavi-addons-pro-for-elementor' ),
					'default' => '',
				),
				'editors' => array(
					'type'    => 'checkbox',
					'label'   => __( 'Also protect for logged-in users who can edit posts', 'laghavi-addons-pro-for-elementor' ),
					'default' => 0,
				),
			),
			array( __CLASS__, 'document_controls' )
		);
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 21 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Per-page switch.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function document_controls( $document ) {
		LGAE_Ext_Settings::switch_control( $document, 'lgaep_protect_page', __( 'Content protection', 'laghavi-addons-pro-for-elementor' ) );
	}

	/**
	 * Settings for this request, or null when off.
	 *
	 * @return array|null
	 */
	public static function current() {
		if ( is_admin() || LGAEP_Ext_Pro::is_editor() || is_feed() ) {
			return null;
		}
		$s = LGAE_Ext_Settings::get( self::GROUP );
		if ( ! LGAE_Ext_Settings::is_on( 'lgaep_protect_page', ! empty( $s['enable'] ) ) ) {
			return null;
		}
		if ( empty( $s['editors'] ) && current_user_can( 'edit_posts' ) ) {
			return null;
		}
		$s['block'] = array_values( array_intersect( array( 'rightclick', 'select', 'copy', 'drag', 'keys' ), (array) $s['block'] ) );
		return $s['block'] ? $s : null;
	}

	/**
	 * Body classes for the CSS part.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$s = self::current();
		if ( $s ) {
			foreach ( $s['block'] as $b ) {
				$classes[] = 'lgaep-protect-' . $b;
			}
		}
		return $classes;
	}

	/**
	 * Files and settings.
	 */
	public static function assets() {
		$s = self::current();
		if ( ! $s ) {
			return;
		}
		LGAEP_Ext_Pro::enqueue( 'content-protection' );
		$cfg = array(
			'block'   => $s['block'],
			'message' => sanitize_text_field( (string) $s['message'] ),
		);
		wp_add_inline_script( 'lgaep-ext-content-protection', 'window.LGAEP_PROTECT=' . wp_json_encode( $cfg ) . ';', 'before' );
	}
}
