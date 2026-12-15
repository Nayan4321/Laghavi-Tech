<?php
/**
 * Elementor support: the "Sabdah Form" widget. Loads only when Elementor is active.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elementor.
 */
class Sabdah_Elementor {

	/**
	 * Hooks (these actions only run when Elementor is loaded).
	 */
	public static function init() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'preview_styles' ) );
	}

	/**
	 * Register the widget.
	 *
	 * @param object $widgets_manager Elementor widgets manager.
	 */
	public static function register_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		require_once SABDAH_DIR . 'includes/elementor/class-sabdah-elementor-widget.php';
		if ( method_exists( $widgets_manager, 'register' ) ) {
			$widgets_manager->register( new Sabdah_Elementor_Widget() );
		}
	}

	/**
	 * Form list for the widget select.
	 *
	 * @return array id => title
	 */
	public static function form_options() {
		$out = array( '0' => __( 'Select a form', 'sabdah-contact-form' ) );
		if ( class_exists( 'Sabdah_Forms' ) ) {
			foreach ( Sabdah_Forms::all() as $f ) {
				$out[ (string) $f['id'] ] = $f['title'] . ( $f['is_active'] ? '' : ' (' . __( 'inactive', 'sabdah-contact-form' ) . ')' );
			}
		}
		return $out;
	}

	/**
	 * Form styles in the Elementor preview (forms are added there by AJAX, after the head).
	 */
	public static function preview_styles() {
		if ( class_exists( 'Sabdah_Settings' ) && Sabdah_Settings::get( 'disable_css' ) ) {
			return;
		}
		if ( class_exists( 'Sabdah_Render' ) && method_exists( 'Sabdah_Render', 'register_assets' ) ) {
			Sabdah_Render::register_assets();
		}
		if ( ! wp_style_is( 'sabdah-form', 'registered' ) || ! class_exists( 'Sabdah_Design' ) ) {
			return;
		}
		wp_enqueue_style( 'sabdah-form' );
		$css = '';
		foreach ( Sabdah_Forms::all() as $row ) {
			$form = Sabdah_Forms::get( $row['id'] );
			if ( $form ) {
				$css .= Sabdah_Design::css( $form );
			}
		}
		wp_add_inline_style( 'sabdah-form', $css );
	}
}
