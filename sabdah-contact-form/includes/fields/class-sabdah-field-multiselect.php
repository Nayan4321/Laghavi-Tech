<?php
/**
 * Multi Select field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Multi Select. Stored as a JSON array of values.
 */
class Sabdah_Field_Multiselect extends Sabdah_Field_Select {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'multiselect';
		$this->group       = 'standard';
		$this->title       = __( 'Multi Select', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-editor-ul';
		$this->description = __( 'A list where the visitor can pick several choices.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'choices', 'required', 'error_message', 'size', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'visibility', 'prepopulate', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'choices'           => self::default_choices(),
			'enableChoiceValue' => 0,
		);
	}

	/**
	 * Value as list.
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	protected function to_list_value( $value ) {
		return $this->to_list( $value );
	}

	/**
	 * Submitted list.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array
	 */
	public function get_value_submission( $field, $form ) {
		$v = $this->post( $this->input_name( $field ) );
		return is_array( $v ) ? array_values( array_map( 'strval', array_filter( $v, 'is_scalar' ) ) ) : ( '' === (string) $v ? array() : array( (string) $v ) );
	}

	/**
	 * No duplicate check for lists.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return bool
	 */
	protected function is_duplicate( $field, $value, $form ) {
		return false;
	}

	/**
	 * JSON array string.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		$list = array_values( array_filter( array_map( 'sanitize_text_field', $this->to_list( $value ) ), 'strlen' ) );
		return $list ? (string) wp_json_encode( $list ) : '';
	}

	/**
	 * Logic value: list.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function entry_values( $field, $entry ) {
		return array( (string) (int) $field['id'] => $this->to_list( $this->entry_value( $field, $entry ) ) );
	}

	/**
	 * Display: choice texts (html: list).
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$texts = array();
		foreach ( $this->to_list( $this->entry_value( $field, $entry ) ) as $v ) {
			$texts[] = $this->choice_text( $field, $v );
		}
		if ( ! $texts ) {
			return '';
		}
		if ( 'html' === $format ) {
			return '<ul class="sabdah-value-list"><li>' . implode( '</li><li>', array_map( 'esc_html', $texts ) ) . '</li></ul>';
		}
		return implode( ', ', $texts );
	}

	/**
	 * CSV: values joined by commas.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return implode( ', ', $this->to_list( $this->entry_value( $field, $entry ) ) );
	}
}
