<?php
/**
 * Fluent Forms styler: pick a form and style it.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/forms-base.php';

/**
 * Fluent Forms Styler.
 */
class LGAE_Widget_Form_Fluent extends LGAE_Form_Widget {

	const LGAE_KEY = 'form-fluent';

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	protected function plugin_name() {
		return 'Fluent Forms';
	}

	/**
	 * Forms to choose from.
	 *
	 * @return array id => title
	 */
	protected function forms() {
		$out  = array();
		$list = array();
		if ( class_exists( '\FluentForm\App\Models\Form' ) ) {
			$list = \FluentForm\App\Models\Form::select( array( 'id', 'title' ) )->orderBy( 'id', 'DESC' )->get();
		} elseif ( function_exists( 'wpFluent' ) ) {
			$list = wpFluent()->table( 'fluentform_forms' )->select( array( 'id', 'title' ) )->orderBy( 'id', 'DESC' )->get();
		}
		foreach ( $list as $f ) {
			$out[ (int) $f->id ] = '' !== (string) $f->title ? (string) $f->title : '#' . (int) $f->id;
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
		return do_shortcode( '[fluentform id="' . absint( $id ) . '"]' );
	}

	/**
	 * Where to make a form.
	 *
	 * @return string
	 */
	protected function new_form_url() {
		return admin_url( 'admin.php?page=fluent_forms' );
	}

	/**
	 * Selectors of the plugin's markup.
	 *
	 * @return array
	 */
	protected function parts() {
		return array(
			'label'       => '.ff-el-input--label label',
			'required'    => '',
			'check_label' => '.ff-el-form-check-label',
			'submit'      => '.ff-btn-submit',
			'error'       => '.ff-el-is-error .text-danger, .error.text-danger',
			'invalid'     => '.ff-el-is-error .ff-el-form-control',
			'success'     => '.ff-message-success',
			'failure'     => '.ff-errors-in-stack',
			'title'       => '',
			'description' => '',
		);
	}
}
