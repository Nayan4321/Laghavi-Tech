<?php
/**
 * Paragraph Text field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Paragraph Text.
 */
class Sabdah_Field_Textarea extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'textarea';
		$this->group       = 'standard';
		$this->title       = __( 'Paragraph Text', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-editor-paragraph';
		$this->description = __( 'A large text box for long answers.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'max_length', 'min_length', 'link_rule', 'error_message', 'placeholder', 'size', 'textarea_height', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'default_value', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'maxLength'        => 1000,
			'minLength'        => '',
			'linkRule'         => 'block',
			'linkErrorMessage' => '',
			'textareaHeight'   => '',
			'useRichText'    => 0,
			'noDuplicates'   => 0,
		);
	}

	/**
	 * Input.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$ph     = (string) $this->opt( $field, 'placeholder', '' );
		$max    = (int) $this->opt( $field, 'maxLength', 0 );
		$height = (int) $this->opt( $field, 'textareaHeight', 0 );
		$a      = $this->control_attrs(
			$field,
			'',
			array(
				'class'       => 'sabdah-input sabdah-textarea ' . $this->size_class( $field ),
				'rows'        => '10',
				'cols'        => '50',
				'placeholder' => '' !== $ph ? $ph : null,
				'maxlength'   => $max > 0 ? $max : null,
				'data-sabdah-max'   => $max > 0 ? $max : null,
				'data-sabdah-min'   => (int) $this->opt( $field, 'minLength', 0 ) > 0 ? (int) $field['minLength'] : null,
				'data-sabdah-links' => Sabdah_Fields::link_rule( $field ),
				'data-sabdah-link-error' => ( 'block' === Sabdah_Fields::link_rule( $field ) && ! empty( $field['linkErrorMessage'] ) ) ? $field['linkErrorMessage'] : null,
				'style'       => $height > 0 ? 'height:' . $height . 'px' : null,
			)
		);
		$html = '<textarea' . $this->attrs( $a ) . '>' . esc_textarea( is_scalar( $value ) ? (string) $value : '' ) . '</textarea>';
		if ( $max > 0 ) {
			$html .= '<span class="sabdah-counter" aria-live="polite"></span>';
		}
		return $html;
	}

	/**
	 * Type checks.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		// Line breaks count as one character, like the browser does.
		$msg = $this->check_max_length( $field, (string) $value );
		return '' !== $msg ? $msg : Sabdah_Fields::link_error( $field, (string) $value );
	}

	/**
	 * Sanitize (keeps line breaks).
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
	}

	/**
	 * Display with line breaks.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		return 'html' === $format ? nl2br( esc_html( $v ) ) : $v;
	}
}
