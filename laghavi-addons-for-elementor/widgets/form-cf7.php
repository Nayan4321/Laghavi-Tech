<?php
/**
 * Contact Form 7 styler: pick a form and style it.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/forms-base.php';

/**
 * Contact Form 7 Styler.
 */
class LGAE_Widget_Form_CF7 extends LGAE_Form_Widget {

	const LGAE_KEY = 'form-cf7';

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	protected function plugin_name() {
		return 'Contact Form 7';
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
				'post_type'      => 'wpcf7_contact_form',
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
		return do_shortcode( '[contact-form-7 id="' . absint( $id ) . '"]' );
	}

	/**
	 * Where to make a form.
	 *
	 * @return string
	 */
	protected function new_form_url() {
		return admin_url( 'admin.php?page=wpcf7-new' );
	}

	/**
	 * Selectors of the plugin's markup.
	 *
	 * @return array
	 */
	protected function parts() {
		return array(
			'label'       => 'label',
			'required'    => '',
			'check_label' => '.wpcf7-list-item-label',
			'submit'      => '.wpcf7-submit',
			'error'       => '.wpcf7-not-valid-tip',
			'invalid'     => '.wpcf7-not-valid',
			'success'     => '.wpcf7-form.sent .wpcf7-response-output',
			'failure'     => '.wpcf7-form.invalid .wpcf7-response-output, .wpcf7-form.unaccepted .wpcf7-response-output, .wpcf7-form.failed .wpcf7-response-output, .wpcf7-form.spam .wpcf7-response-output, .wpcf7-form.aborted .wpcf7-response-output',
			'title'       => '',
			'description' => '',
		);
	}
}
