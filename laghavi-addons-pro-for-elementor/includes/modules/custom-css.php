<?php
/**
 * Custom CSS: a CSS box on every element (Advanced tab) and in the page settings, plus a site-wide CSS screen.
 * In the boxes the word "selector" (or {{WRAPPER}}) stands for the element or the page, so rules stay scoped.
 *
 * Safety: only users who may post unfiltered HTML see the boxes and can change them. When anyone else saves,
 * the stored CSS is put back as it was. "</style>" and script tags are always removed before printing.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Custom CSS.
 */
class LGAEP_Ext_Custom_CSS {

	const KEY      = 'lgaep_custom_css';
	const PAGE_KEY = 'lgaep_page_custom_css';
	const OPTION   = 'lgaep_custom_css';
	const SLUG     = 'lgaep-custom-css';

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		LGAEP_Ext_Pro::drop_teaser( 'section_custom_css_pro', array( 'custom_css_pro', 'section_custom_css_pro' ) );
		LGAEP_Ext_Pro::section( 'lgaep_section_custom_css', __( 'Custom CSS', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'controls' ) );
		add_action( 'elementor/documents/register_controls', array( __CLASS__, 'document_controls' ) );
		add_action( 'elementor/element/parse_css', array( __CLASS__, 'element_css' ), 10, 2 );
		add_action( 'elementor/css-file/post/parse', array( __CLASS__, 'page_css' ) );
		add_filter( 'elementor/document/save/data', array( __CLASS__, 'guard_save' ), 20, 2 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'editor_script' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_post_lgaep_save_css', array( __CLASS__, 'save_screen' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'site_css' ), 99 );
	}

	/**
	 * Clean CSS before it is stored or printed: no closing style tag, no other HTML tags.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public static function clean( $css ) {
		$css = (string) $css;
		$css = (string) preg_replace( '#<\s*script\b[^>]*>.*?<\s*/\s*script\s*>#is', '', $css );
		$css = preg_replace( '#<\s*/?\s*(style|script)\b[^>]*>?#i', '', $css );
		$css = str_ireplace( array( '</style', '<script', '<!--', '-->' ), '', $css );
		return trim( $css );
	}

	/**
	 * Replace the "selector" keyword (and {{WRAPPER}}) with the real selector.
	 *
	 * @param string $css      CSS.
	 * @param string $selector Selector.
	 * @return string
	 */
	public static function scope( $css, $selector ) {
		$css = str_replace( '{{WRAPPER}}', $selector, $css );
		return (string) preg_replace( '/(?<![\w-])selector(?![\w-])/', $selector, $css );
	}

	/**
	 * The CSS box on every element.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$el->add_control(
				'lgaep_custom_css_locked',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'Only administrators can add custom CSS.', 'laghavi-addons-pro-for-elementor' ),
					'content_classes' => 'elementor-descriptor',
				)
			);
			return;
		}
		$el->add_control(
			self::KEY,
			array(
				'label'       => __( 'CSS for this element', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::CODE,
				'language'    => 'css',
				'rows'        => 14,
				'render_type' => 'ui',
				'show_label'  => false,
				'separator'   => 'none',
			)
		);
		$el->add_control(
			'lgaep_custom_css_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Use "selector" for this element, for example: selector { border-radius: 12px; } or selector a:hover { color: red; }', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
	}

	/**
	 * The CSS box in the page settings (Advanced tab).
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function document_controls( $document ) {
		if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase || ! current_user_can( 'unfiltered_html' ) ) {
			return;
		}
		$document->start_controls_section(
			'lgaep_section_page_css',
			array(
				'label' => __( 'Custom CSS', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);
		$document->add_control(
			self::PAGE_KEY,
			array(
				'label'       => __( 'CSS for this page', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::CODE,
				'language'    => 'css',
				'rows'        => 14,
				'render_type' => 'none',
				'description' => __( 'Use "selector" for the page body, for example: selector h2 { letter-spacing: 1px; }. Shown on the live page after saving.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$document->end_controls_section();
	}

	/**
	 * Add an element's CSS to the page's Elementor stylesheet.
	 *
	 * @param \Elementor\Core\Files\CSS\Post $post_css Stylesheet.
	 * @param \Elementor\Element_Base        $element  Element.
	 */
	public static function element_css( $post_css, $element ) {
		if ( ! method_exists( $post_css, 'get_element_unique_selector' ) ) {
			return;
		}
		// Raw data: the control is only registered for users who may edit it, but the CSS must print for everyone.
		$s   = (array) $element->get_data( 'settings' );
		$css = isset( $s[ self::KEY ] ) && is_string( $s[ self::KEY ] ) ? self::clean( $s[ self::KEY ] ) : '';
		if ( '' === $css ) {
			return;
		}
		$post_css->get_stylesheet()->add_raw_css( self::scope( $css, $post_css->get_element_unique_selector( $element ) ) );
	}

	/**
	 * Add the page's CSS to its Elementor stylesheet.
	 *
	 * @param \Elementor\Core\Files\CSS\Post $post_css Stylesheet.
	 */
	public static function page_css( $post_css ) {
		if ( ! method_exists( $post_css, 'get_post_id' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		$document = \Elementor\Plugin::$instance->documents->get( $post_css->get_post_id() );
		if ( ! $document ) {
			return;
		}
		$stored = get_post_meta( $post_css->get_post_id(), '_elementor_page_settings', true );
		$css    = is_array( $stored ) && isset( $stored[ self::PAGE_KEY ] ) && is_string( $stored[ self::PAGE_KEY ] ) ? self::clean( $stored[ self::PAGE_KEY ] ) : '';
		if ( '' === $css ) {
			return;
		}
		$post_css->get_stylesheet()->add_raw_css( self::scope( $css, $document->get_css_wrapper_selector() ) );
	}

	/**
	 * Users without unfiltered_html cannot add or change CSS: put the stored values back.
	 *
	 * @param array                         $data     Data being saved.
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return array
	 */
	public static function guard_save( $data, $document ) {
		if ( current_user_can( 'unfiltered_html' ) || ! is_array( $data ) ) {
			return $data;
		}
		if ( isset( $data['elements'] ) && is_array( $data['elements'] ) ) {
			$old = LGAEP_Ext_Pro::settings_by_id( (array) $document->get_json_meta( '_elementor_data' ) );
			LGAEP_Ext_Pro::walk(
				$data['elements'],
				function ( &$el ) use ( $old ) {
					if ( ! isset( $el['settings'] ) || ! is_array( $el['settings'] ) ) {
						return;
					}
					$id = isset( $el['id'] ) ? $el['id'] : '';
					if ( isset( $old[ $id ][ self::KEY ] ) ) {
						$el['settings'][ self::KEY ] = $old[ $id ][ self::KEY ];
					} else {
						unset( $el['settings'][ self::KEY ] );
					}
				}
			);
		}
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$stored = get_post_meta( $document->get_main_id(), '_elementor_page_settings', true );
			if ( is_array( $stored ) && isset( $stored[ self::PAGE_KEY ] ) ) {
				$data['settings'][ self::PAGE_KEY ] = $stored[ self::PAGE_KEY ];
			} else {
				unset( $data['settings'][ self::PAGE_KEY ] );
			}
		}
		return $data;
	}

	/**
	 * Live preview of element CSS in the editor.
	 */
	public static function editor_script() {
		if ( current_user_can( 'unfiltered_html' ) ) {
			wp_enqueue_script( 'lgaep-ext-custom-css-editor', LGAEP_URL . 'assets/js/ext-custom-css-editor.js', array(), LGAEP_VERSION, true );
		}
	}

	/**
	 * Menu item under Laghavi Addons.
	 */
	public static function menu() {
		add_submenu_page( 'lgae', __( 'Custom CSS', 'laghavi-addons-pro-for-elementor' ), __( 'Custom CSS', 'laghavi-addons-pro-for-elementor' ), 'manage_options', self::SLUG, array( __CLASS__, 'screen' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'screen_assets' ) );
	}

	/**
	 * Code editor on the screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function screen_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		$settings = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
		if ( false !== $settings ) {
			wp_add_inline_script( 'code-editor', 'jQuery(function(){var t=document.getElementById("lgaep-site-css");if(t){wp.codeEditor.initialize(t,' . wp_json_encode( $settings ) . ');}});' );
		}
	}

	/**
	 * The site-wide CSS screen.
	 */
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$can = current_user_can( 'unfiltered_html' );
		echo '<div class="wrap lgae-wrap"><h1>' . esc_html__( 'Custom CSS', 'laghavi-addons-pro-for-elementor' ) . '</h1>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.
		if ( isset( $_GET['lgaep_saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'CSS saved.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'CSS added here loads on every page of the site, after the theme and Elementor styles. For one element or one page, use the Custom CSS box in the Advanced tab in Elementor.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		if ( ! $can ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your account may not add unfiltered HTML, so you can see but not change this CSS.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'lgaep_save_css' );
		echo '<input type="hidden" name="action" value="lgaep_save_css" />';
		echo '<label class="screen-reader-text" for="lgaep-site-css">' . esc_html__( 'Site-wide CSS', 'laghavi-addons-pro-for-elementor' ) . '</label>';
		echo '<textarea id="lgaep-site-css" name="lgaep_css" rows="24" class="large-text code"' . ( $can ? '' : ' readonly' ) . '>' . esc_textarea( (string) get_option( self::OPTION, '' ) ) . '</textarea>';
		if ( $can ) {
			submit_button( __( 'Save CSS', 'laghavi-addons-pro-for-elementor' ) );
		}
		echo '</form></div>';
	}

	/**
	 * Save the site-wide CSS.
	 */
	public static function save_screen() {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'unfiltered_html' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-addons-pro-for-elementor' ), 403 );
		}
		check_admin_referer( 'lgaep_save_css' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CSS is cleaned by self::clean() (tags removed); only trusted users reach this.
		$css = isset( $_POST['lgaep_css'] ) ? self::clean( wp_unslash( $_POST['lgaep_css'] ) ) : '';
		update_option( self::OPTION, $css );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => self::SLUG,
					'lgaep_saved' => 1,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Print the site-wide CSS in a style tag.
	 */
	public static function site_css() {
		$css = self::clean( (string) get_option( self::OPTION, '' ) );
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'lgaep-custom-css', false, array(), LGAEP_VERSION );
		wp_enqueue_style( 'lgaep-custom-css' );
		wp_add_inline_style( 'lgaep-custom-css', $css );
	}
}
