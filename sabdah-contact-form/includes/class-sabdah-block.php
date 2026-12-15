<?php
/**
 * Block editor block "Sabdah Form" (sabdah/form), rendered on the server.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block.
 */
class Sabdah_Block {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'editor_styles' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	/**
	 * Register the block and its editor script.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		$file = 'assets/js/block.js';
		wp_register_script(
			'sabdah-block',
			SABDAH_URL . $file,
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			SABDAH_VERSION . ( is_readable( SABDAH_DIR . $file ) ? '.' . filemtime( SABDAH_DIR . $file ) : '' ),
			true
		);
		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'sabdah-block', 'sabdah-contact-form' );
		}
		register_block_type(
			'sabdah/form',
			array(
				'api_version'     => 3,
				'title'           => __( 'Sabdah Form', 'sabdah-contact-form' ),
				'description'     => __( 'Show one of your Sabdah forms.', 'sabdah-contact-form' ),
				'category'        => 'widgets',
				'icon'            => 'feedback',
				'keywords'        => array( 'form', 'contact', 'sabdah' ),
				'editor_script'   => 'sabdah-block',
				'attributes'      => array(
					'formId'      => array(
						'type'    => 'number',
						'default' => 0,
					),
					'title'       => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'description' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'ajax'        => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'className'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'align'       => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'     => false,
					'align'    => array( 'wide', 'full' ),
					'multiple' => true,
				),
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Data for the editor script.
	 *
	 * @return array
	 */
	private static function script_data() {
		$forms = array();
		if ( class_exists( 'Sabdah_Forms' ) ) {
			foreach ( Sabdah_Forms::all( array( 'status' => 'all' ) ) as $f ) {
				$forms[] = array(
					'id'     => (int) $f['id'],
					'title'  => $f['title'],
					'active' => (int) $f['is_active'],
				);
			}
		}
		$can = class_exists( 'Sabdah_Admin' ) && current_user_can( Sabdah_Admin::CAP );
		return array(
			'forms'     => $forms,
			'canManage' => $can,
			'newUrl'    => $can ? admin_url( 'admin.php?page=sabdah&new=1' ) : '',
			'editUrl'   => $can ? admin_url( 'admin.php?page=sabdah&id=' ) : '',
			'designUrl' => $can ? admin_url( 'admin.php?page=sabdah&view=settings&subview=design&id=' ) : '',
		);
	}

	/**
	 * Data for the block's editor script.
	 */
	public static function editor_data() {
		static $done = false;
		if ( ! $done && wp_script_is( 'sabdah-block', 'registered' ) ) {
			$done = true;
			wp_localize_script( 'sabdah-block', 'sabdahBlock', self::script_data() );
		}
	}

	/**
	 * Form styles inside the block editor (with each form's design).
	 */
	public static function editor_styles() {
		if ( ! is_admin() ) {
			return;
		}
		if ( class_exists( 'Sabdah_Settings' ) && Sabdah_Settings::get( 'disable_css' ) ) {
			return;
		}
		if ( class_exists( 'Sabdah_Render' ) && method_exists( 'Sabdah_Render', 'register_assets' ) ) {
			Sabdah_Render::register_assets();
		}
		if ( ! wp_style_is( 'sabdah-form', 'registered' ) ) {
			return;
		}
		wp_enqueue_style( 'sabdah-form' );
		static $done = false;
		if ( $done || ! class_exists( 'Sabdah_Design' ) || ! class_exists( 'Sabdah_Forms' ) ) {
			return;
		}
		$done = true;
		$css  = '';
		foreach ( Sabdah_Forms::all() as $row ) {
			$form = Sabdah_Forms::get( $row['id'] );
			if ( $form ) {
				$css .= Sabdah_Design::css( $form );
			}
		}
		// The editor shows the form only as a picture: no clicks inside it.
		$css .= '.wp-block-sabdah-form .sabdah-wrap { pointer-events: none; }';
		wp_add_inline_style( 'sabdah-form', $css );
	}

	/**
	 * Render the block.
	 *
	 * @param array $attrs Attributes.
	 * @return string
	 */
	public static function render( $attrs ) {
		$id = isset( $attrs['formId'] ) ? absint( $attrs['formId'] ) : 0;
		if ( ! $id || ! function_exists( 'sabdah_get_form' ) ) {
			return '';
		}
		$rest = defined( 'REST_REQUEST' ) && REST_REQUEST;
		if ( $rest ) {
			// Editor preview: do not count a form view.
			add_filter( 'sabdah_count_view', '__return_false' );
		}
		$html = sabdah_get_form(
			$id,
			array(
				'title'       => ! isset( $attrs['title'] ) || (bool) $attrs['title'],
				'description' => ! isset( $attrs['description'] ) || (bool) $attrs['description'],
				'ajax'        => isset( $attrs['ajax'] ) ? (bool) $attrs['ajax'] : null,
			)
		);
		if ( $rest ) {
			remove_filter( 'sabdah_count_view', '__return_false' );
		}
		$extra = array( 'class' => 'wp-block-sabdah-form' );
		if ( function_exists( 'get_block_wrapper_attributes' ) && class_exists( 'WP_Block_Supports' ) && ! empty( WP_Block_Supports::$block_to_render ) ) {
			$wrapper = get_block_wrapper_attributes( $extra );
		} else {
			$classes = 'wp-block-sabdah-form';
			if ( ! empty( $attrs['align'] ) ) {
				$classes .= ' align' . sanitize_html_class( $attrs['align'] );
			}
			if ( ! empty( $attrs['className'] ) ) {
				$classes .= ' ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $attrs['className'] ) ) );
			}
			$wrapper = 'class="' . esc_attr( $classes ) . '"';
		}
		return '<div ' . $wrapper . '>' . $html . '</div>';
	}

	/**
	 * Serialized block markup for a form (used by the embed tools).
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public static function markup( $form_id ) {
		return '<!-- wp:sabdah/form {"formId":' . absint( $form_id ) . '} /-->';
	}
}
