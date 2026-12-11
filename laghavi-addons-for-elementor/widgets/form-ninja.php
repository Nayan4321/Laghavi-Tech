<?php
/**
 * Ninja Forms styler: pick a form and style it.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/forms-base.php';

/**
 * Ninja Forms Styler.
 */
class LGAE_Widget_Form_Ninja extends LGAE_Form_Widget {

	const LGAE_KEY = 'form-ninja';

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	protected function plugin_name() {
		return 'Ninja Forms';
	}

	/**
	 * Forms to choose from.
	 *
	 * @return array id => title
	 */
	protected function forms() {
		$out = array();
		if ( function_exists( 'Ninja_Forms' ) ) {
			foreach ( (array) Ninja_Forms()->form()->get_forms() as $f ) {
				$out[ (int) $f->get_id() ] = (string) $f->get_setting( 'title' );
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
		return do_shortcode( '[ninja_form id="' . absint( $id ) . '"]' );
	}

	/**
	 * Where to make a form.
	 *
	 * @return string
	 */
	protected function new_form_url() {
		return admin_url( 'admin.php?page=ninja-forms&form_id=new' );
	}

	/**
	 * Selectors of the plugin's markup.
	 *
	 * @return array
	 */
	protected function parts() {
		return array(
			'label'       => '.nf-field-label label',
			'required'    => '.ninja-forms-req-symbol',
			'check_label' => '.list-checkbox-wrap li label, .list-radio-wrap li label, .checkbox-wrap .nf-field-label label',
			'submit'      => '.submit-wrap input[type=button], .submit-wrap input[type=submit]',
			'error'       => '.nf-error-msg',
			'invalid'     => '.nf-error .ninja-forms-field',
			'success'     => '.nf-response-msg',
			'failure'     => '.nf-form-errors .nf-error-msg',
			'title'       => '.nf-form-title h3, .nf-form-title',
			'description' => '',
		);
	}
}
