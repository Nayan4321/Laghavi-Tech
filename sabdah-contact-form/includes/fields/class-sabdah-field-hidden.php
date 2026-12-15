<?php
/**
 * Hidden field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hidden.
 */
class Sabdah_Field_Hidden extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'hidden';
		$this->group       = 'standard';
		$this->title       = __( 'Hidden', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-hidden';
		$this->description = __( 'A value saved with the entry that the visitor does not see.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'default_value', 'prepopulate', 'admin_label', 'column_span' );
	}

	/**
	 * Hidden fields are never required.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function is_required( $field ) {
		return false;
	}

	/**
	 * Hide the wrapper on the front.
	 *
	 * @return bool
	 */
	protected function hidden_wrapper() {
		return true;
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
		$a = $this->control_attrs(
			$field,
			'',
			array(
				'type'             => 'editor' === $context ? 'text' : 'hidden',
				'value'            => is_scalar( $value ) ? (string) $value : '',
				'class'            => 'sabdah-input sabdah-input--hidden',
				'aria-invalid'     => null,
				'aria-describedby' => null,
			)
		);
		return '<input' . $this->attrs( $a ) . ' />';
	}
}
