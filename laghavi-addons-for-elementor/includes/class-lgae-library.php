<?php
/**
 * Template library inside the Elementor editor: a Laghavi button in the "add section" area opens
 * the library; a template is inserted straight into the page where the button was clicked.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Editor library.
 */
class LGAE_Library {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'editor_scripts' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'editor_styles' ) );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'preview_styles' ) );
	}

	/**
	 * Library window styles (editor).
	 */
	public static function editor_styles() {
		wp_enqueue_style( 'lgae-library', LGAE_URL . 'assets/css/library.css', array(), LGAE_VERSION );
	}

	/**
	 * The Laghavi button inside the page preview.
	 */
	public static function preview_styles() {
		wp_enqueue_style( 'lgae-library-preview', LGAE_URL . 'assets/css/library-preview.css', array(), LGAE_VERSION );
	}

	/**
	 * Library script and the template list.
	 */
	public static function editor_scripts() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_script( 'lgae-library', LGAE_URL . 'assets/js/library.js', array( 'jquery', 'elementor-editor' ), LGAE_VERSION, true );
		$list = array();
		foreach ( LGAE_Templates::all() as $slug => $t ) {
			$list[] = array(
				'slug'     => $slug,
				'title'    => $t['title'],
				'category' => $t['category'],
				'thumb'    => $t['thumb'],
				'pro'      => ! empty( $t['pro'] ),
			);
		}
		$cats = array_values( array_unique( wp_list_pluck( $list, 'category' ) ) );
		sort( $cats );
		wp_localize_script(
			'lgae-library',
			'LGAE_LIBRARY',
			array(
				'ajax'       => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'lgae_library' ),
				'templates'  => $list,
				'categories' => $cats,
				'i18n'       => array(
					'button'   => __( 'Laghavi Templates', 'laghavi-addons-for-elementor' ),
					'title'    => __( 'Laghavi Templates', 'laghavi-addons-for-elementor' ),
					'all'      => __( 'All', 'laghavi-addons-for-elementor' ),
					'search'   => __( 'Search templates', 'laghavi-addons-for-elementor' ),
					'insert'   => __( 'Insert', 'laghavi-addons-for-elementor' ),
					'preview'  => __( 'Preview', 'laghavi-addons-for-elementor' ),
					'back'     => __( 'Back to library', 'laghavi-addons-for-elementor' ),
					'close'    => __( 'Close', 'laghavi-addons-for-elementor' ),
					'pro'      => __( 'Pro', 'laghavi-addons-for-elementor' ),
					'loading'  => __( 'Inserting…', 'laghavi-addons-for-elementor' ),
					'none'     => __( 'No templates match your search.', 'laghavi-addons-for-elementor' ),
					'error'    => __( 'The template could not be inserted. Please try again.', 'laghavi-addons-for-elementor' ),
					'count'    => __( 'templates', 'laghavi-addons-for-elementor' ),
				),
			)
		);
	}
}
