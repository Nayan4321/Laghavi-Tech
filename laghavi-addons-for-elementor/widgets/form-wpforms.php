<?php
/**
 * WPForms styler: pick a form and style it.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/forms-base.php';

/**
 * WPForms Styler.
 */
class LGAE_Widget_Form_WPForms extends LGAE_Form_Widget {

	const LGAE_KEY = 'form-wpforms';

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	protected function plugin_name() {
		return 'WPForms';
	}

	/**
	 * Forms to choose from.
	 *
	 * @return array id => title
	 */
	protected function forms() {
		$out  = array();
		$list = get_posts(
			array(
				'post_type'      => 'wpforms',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $list as $p ) {
			$out[ $p->ID ] = '' !== $p->post_title ? $p->post_title : '#' . $p->ID;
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
		return do_shortcode( '[wpforms id="' . absint( $id ) . '" title="' . ( 'yes' === $s['show_title'] ? 'true' : 'false' ) . '" description="' . ( 'yes' === $s['show_description'] ? 'true' : 'false' ) . '"]' );
	}

	/**
	 * Where to make a form.
	 *
	 * @return string
	 */
	protected function new_form_url() {
		return admin_url( 'admin.php?page=wpforms-builder' );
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
			'label'       => '.wpforms-field-label',
			'required'    => '.wpforms-required-label',
			'check_label' => '.wpforms-field-label-inline',
			'submit'      => '.wpforms-submit',
			'error'       => 'label.wpforms-error, em.wpforms-error',
			'invalid'     => 'input.wpforms-error, textarea.wpforms-error, select.wpforms-error',
			'success'     => '.wpforms-confirmation-container-full, .wpforms-confirmation-container',
			'failure'     => '.wpforms-error-container',
			'title'       => '.wpforms-title',
			'description' => '.wpforms-description',
		);
	}
}
