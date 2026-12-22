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
		add_action( 'wp_ajax_lgae_library_features', array( __CLASS__, 'ajax_features' ) );
	}

	/**
	 * Elementor features the templates are built with. Sites first set up with Elementor older
	 * than 3.16 have them off, and Elementor then cannot insert the templates.
	 *
	 * @return string[] Feature names that are off.
	 */
	public static function missing_features() {
		$missing = array();
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->experiments ) ) {
			return $missing;
		}
		foreach ( array( 'container', 'nested-elements' ) as $feature ) {
			if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( $feature ) ) {
				$missing[] = $feature;
			}
		}
		return $missing;
	}

	/**
	 * Turns on Elementor's Container and Nested Elements features (administrators only).
	 */
	public static function ajax_features() {
		check_ajax_referer( 'lgae_library', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Only an administrator can turn this on.', 'laghavi-addons-for-elementor' ) ), 403 );
		}
		foreach ( self::missing_features() as $feature ) {
			update_option( 'elementor_experiment-' . $feature, 'active' );
		}
		wp_send_json_success();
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
		wp_enqueue_script( 'lgae-library', LGAE_URL . 'assets/js/library.js', array( 'jquery', 'elementor-editor' ), LGAE_VERSION . '.' . filemtime( LGAE_DIR . 'assets/js/library.js' ), true );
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
				'missing'    => self::missing_features(),
				'canEnable'  => current_user_can( 'manage_options' ),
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
					'skipped'  => __( 'Inserted. Left out because they are not available on this site (a needed plugin is missing or the widget is turned off):', 'laghavi-addons-for-elementor' ),
					'features' => __( 'Laghavi templates are built with Elementor containers, but the Container feature is turned off on this site (Elementor → Settings → Features). Turn on Container and Nested Elements now? Your existing sections keep working. The editor will reload, so save your changes first.', 'laghavi-addons-for-elementor' ),
					'featAsk'  => __( 'Laghavi templates need Elementor\'s Container and Nested Elements features. Please ask an administrator to turn them on in Elementor → Settings → Features.', 'laghavi-addons-for-elementor' ),
				),
			)
		);
	}
}
