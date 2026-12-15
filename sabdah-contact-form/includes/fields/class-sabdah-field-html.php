<?php
/**
 * HTML content block.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML: shows content, stores nothing. Merge tags in the content are left as they are.
 */
class Sabdah_Field_Html extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'html';
		$this->group       = 'standard';
		$this->title       = __( 'HTML', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-editor-code';
		$this->description = __( 'Show your own text, links or HTML in the form.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'content', 'css_class', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'label'   => __( 'HTML Block', 'sabdah-contact-form' ),
			'content' => '',
		);
	}

	/**
	 * Stores nothing.
	 *
	 * @return bool
	 */
	public function has_input() {
		return false;
	}

	/**
	 * No visible label.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	protected function show_label( $field ) {
		return false;
	}

	/**
	 * The content.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$content = (string) $this->opt( $field, 'content', '' );
		if ( 'editor' === $context ) {
			if ( '' === trim( $content ) ) {
				return '<div class="sabdah-html sabdah-html--empty">' . esc_html__( 'HTML content goes here. Add it in the field settings.', 'sabdah-contact-form' ) . '</div>';
			}
			return '<div class="sabdah-html">' . wp_kses_post( $content ) . '</div>';
		}
		$html = wp_kses_post( $content );
		/**
		 * Run shortcodes in HTML fields (default yes).
		 *
		 * @param bool  $run   Run.
		 * @param array $field Field.
		 */
		if ( 'front' === $context && apply_filters( 'sabdah_html_field_shortcodes', true, $field ) ) {
			$html = do_shortcode( $html );
		}
		return '<div class="sabdah-html">' . $html . '</div>';
	}

	/**
	 * Nothing to validate.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	public function validate( $field, $value, $form ) {
		return '';
	}

	/**
	 * Nothing to store.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		return '';
	}

	/**
	 * Nothing to submit.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string
	 */
	public function get_value_submission( $field, $form ) {
		return '';
	}

	/**
	 * No CSV columns.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function export_columns( $field ) {
		return array();
	}

	/**
	 * Always empty.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return bool
	 */
	public function is_empty( $field, $entry ) {
		return true;
	}

	/**
	 * Nothing to show.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format Format.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		return '';
	}
}
