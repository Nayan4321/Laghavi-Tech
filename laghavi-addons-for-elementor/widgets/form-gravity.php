<?php
/**
 * Gravity Forms styler: pick a form and style it.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/forms-base.php';

/**
 * Gravity Forms Styler.
 */
class LGAE_Widget_Form_Gravity extends LGAE_Form_Widget {

	const LGAE_KEY = 'form-gravity';

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	protected function plugin_name() {
		return 'Gravity Forms';
	}

	/**
	 * Forms to choose from.
	 *
	 * @return array id => title
	 */
	protected function forms() {
		$out = array();
		if ( class_exists( 'GFAPI' ) ) {
			foreach ( (array) GFAPI::get_forms() as $f ) {
				$out[ (int) $f['id'] ] = '' !== (string) $f['title'] ? (string) $f['title'] : '#' . (int) $f['id'];
			}
		}
		return $out;
	}

	/**
	 * Form HTML.
	 *
	 * @param int   $id Form ID.
	 * @param array $s  Settings.
	 * @return string
	 */
	protected function form_html( $id, $s ) {
		return do_shortcode( '[gravityform id="' . absint( $id ) . '" title="' . ( 'yes' === $s['show_title'] ? 'true' : 'false' ) . '" description="' . ( 'yes' === $s['show_description'] ? 'true' : 'false' ) . '" ajax="true"]' );
	}

	/**
	 * Where to make a form.
	 *
	 * @return string
	 */
	protected function new_form_url() {
		return admin_url( 'admin.php?page=gf_new_form' );
	}

	/**
	 * The form plugin can hide its title and description.
	 *
	 * @return bool
	 */
	protected function has_title_option() {
		return true;
	}

	/**
	 * Selectors of the plugin's markup.
	 *
	 * @return array
	 */
	protected function parts() {
		return array(
			'label'       => '.gfield_label, .gform-field-label--type-sub',
			'required'    => '.gfield_required',
			'check_label' => '.gchoice label, .gform-field-label--type-inline',
			'submit'      => '.gform_button, .gform_footer input[type=submit], .gform_page_footer input[type=submit], .gform_page_footer input[type=button]',
			'error'       => '.validation_message, .gfield_validation_message',
			'invalid'     => '.gfield_error input, .gfield_error textarea, .gfield_error select',
			'success'     => '.gform_confirmation_message',
			'failure'     => '.gform_validation_errors',
			'title'       => '.gform_title',
			'description' => '.gform_description',
		);
	}
}
