<?php
/**
 * weForms styler: pick a form and style it.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/forms-base.php';

/**
 * weForms Styler.
 */
class LGAE_Widget_Form_WeForms extends LGAE_Form_Widget {

	const LGAE_KEY = 'form-weforms';

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	protected function plugin_name() {
		return 'weForms';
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
				'post_type'      => 'wpuf_contact_form',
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
		return do_shortcode( '[weforms id="' . absint( $id ) . '"]' );
	}

	/**
	 * Where to make a form.
	 *
	 * @return string
	 */
	protected function new_form_url() {
		return admin_url( 'admin.php?page=weforms#/' );
	}

	/**
	 * Selectors of the plugin's markup.
	 *
	 * @return array
	 */
	protected function parts() {
		return array(
			'label'       => '.wpuf-label label',
			'required'    => '.wpuf-label .required',
			'check_label' => '.wpuf-fields label',
			'submit'      => '.wpuf-submit input[type=submit]',
			'error'       => '.wpuf-error-msg',
			'invalid'     => '.has-error input, .has-error textarea, .has-error select',
			'success'     => '.wpuf-success',
			'failure'     => '.wpuf-errors',
			'title'       => '',
			'description' => '',
		);
	}
}
