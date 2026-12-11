<?php
/**
 * Custom JavaScript: a code box in Elementor's page settings (Advanced tab) whose code is printed in the page footer.
 *
 * Safety: only users who may post unfiltered HTML (administrators; super admins on multisite) see the box,
 * can change it, and only code saved by such a user is printed. Saves by anyone else keep the stored code as it was.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Custom JavaScript.
 */
class LGAE_Ext_Custom_JS {

	const KEY  = 'lgae_custom_js';
	const META = '_lgae_custom_js_hash';

	/**
	 * Code stored before a save, by post ID.
	 *
	 * @var array
	 */
	private static $before = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'elementor/documents/register_controls', array( __CLASS__, 'controls' ) );
		add_action( 'elementor/document/before_save', array( __CLASS__, 'before_save' ) );
		add_action( 'elementor/document/after_save', array( __CLASS__, 'after_save' ) );
		add_action( 'wp_footer', array( __CLASS__, 'output' ), 99 );
	}

	/**
	 * The code box.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function controls( $document ) {
		if ( ! current_user_can( 'unfiltered_html' ) || ! $document instanceof \Elementor\Core\DocumentTypes\PageBase ) {
			return;
		}
		$document->start_controls_section(
			'lgae_section_custom_js',
			array(
				'label' => __( 'Custom JavaScript', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);
		$document->add_control(
			self::KEY,
			array(
				'label'       => __( 'JavaScript for this page', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::CODE,
				'language'    => 'javascript',
				'rows'        => 14,
				'render_type' => 'none',
				'description' => __( 'Plain JavaScript without <script> tags. It runs at the end of the page on the live site, not in the editor. Only administrators can see and change this.', 'laghavi-addons-for-elementor' ),
			)
		);
		$document->end_controls_section();
	}

	/**
	 * Stored page settings.
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	private static function stored( $post_id ) {
		$s = get_post_meta( $post_id, '_elementor_page_settings', true );
		return is_array( $s ) ? $s : array();
	}

	/**
	 * Remember the stored code.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function before_save( $document ) {
		$id                  = $document->get_main_id();
		$s                   = self::stored( $id );
		self::$before[ $id ] = isset( $s[ self::KEY ] ) ? $s[ self::KEY ] : null;
	}

	/**
	 * Keep the code only when the saving user may add scripts; mark trusted code.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function after_save( $document ) {
		$id = $document->get_main_id();
		if ( ! array_key_exists( $id, self::$before ) ) {
			return;
		}
		$old = self::$before[ $id ];
		unset( self::$before[ $id ] );
		$s   = self::stored( $id );
		$new = isset( $s[ self::KEY ] ) ? $s[ self::KEY ] : null;
		if ( current_user_can( 'unfiltered_html' ) ) {
			if ( null === $new || '' === trim( (string) $new ) ) {
				delete_post_meta( $id, self::META );
			} else {
				update_post_meta( $id, self::META, wp_hash( trim( (string) $new ) ) );
			}
			return;
		}
		if ( $new === $old ) {
			return;
		}
		// Not allowed: put the stored code back exactly as it was.
		if ( null === $old ) {
			unset( $s[ self::KEY ] );
		} else {
			$s[ self::KEY ] = $old;
		}
		update_post_meta( $id, '_elementor_page_settings', wp_slash( $s ) );
	}

	/**
	 * Print the code on its page.
	 */
	public static function output() {
		if ( ! is_singular() || LGAE_Ext::is_editor() ) {
			return;
		}
		$id   = get_queried_object_id();
		$s    = self::stored( $id );
		$code = isset( $s[ self::KEY ] ) ? trim( (string) $s[ self::KEY ] ) : '';
		if ( '' === $code || ! hash_equals( (string) get_post_meta( $id, self::META, true ), wp_hash( $code ) ) ) {
			return;
		}
		// Saved by a user allowed to add unfiltered HTML; printed as written, like a theme's custom code box.
		wp_print_inline_script_tag( $code, array( 'id' => 'lgae-custom-js-' . $id ) );
	}
}
