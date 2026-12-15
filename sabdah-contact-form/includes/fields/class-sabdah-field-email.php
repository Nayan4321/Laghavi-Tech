<?php
/**
 * Email field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email, with an optional "confirm email" box.
 *
 * Submitted value: a string, or with confirmation array( '5' => email, '5.2' => confirm ).
 * Stored value: the email string under the field id.
 */
class Sabdah_Field_Email extends Sabdah_Field_Text {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'email';
		$this->group       = 'advanced';
		$this->title       = __( 'Email', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-email-alt';
		$this->description = __( 'An email address, checked for the right format.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'email_confirm', 'error_message', 'placeholder', 'input_placeholders', 'sub_labels', 'size', 'css_class', 'label_placement', 'description_placement', 'sub_label_placement', 'admin_label', 'default_value', 'autocomplete', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'emailConfirmEnabled' => 0,
			'noDuplicates'        => 0,
		);
	}

	/**
	 * Confirmation on.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	protected function confirm_on( $field ) {
		return ! empty( $field['emailConfirmEnabled'] );
	}

	/**
	 * Fieldset when there are two boxes.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function uses_fieldset( $field ) {
		return $this->confirm_on( $field );
	}

	/**
	 * Sub inputs when confirmation is on (for labels and placeholders only; only the email is stored).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		if ( ! $this->confirm_on( $field ) ) {
			return array();
		}
		$id = (int) $field['id'];
		return $this->merge_inputs(
			$field,
			array(
				array(
					'id'    => (string) $id,
					'label' => __( 'Enter Email', 'sabdah-contact-form' ),
				),
				array(
					'id'    => $id . '.2',
					'label' => __( 'Confirm Email', 'sabdah-contact-form' ),
				),
			)
		);
	}

	/**
	 * Input type.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function html_type( $field ) {
		return 'email';
	}

	/**
	 * No mask.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function extra_attrs( $field ) {
		return array();
	}

	/**
	 * Autocomplete.
	 *
	 * @return string
	 */
	protected function default_autocomplete() {
		return 'email';
	}

	/**
	 * Inputs.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$id   = (string) (int) $field['id'];
		$main = is_array( $value ) ? ( isset( $value[ $id ] ) ? (string) $value[ $id ] : '' ) : (string) $value;
		if ( ! $this->confirm_on( $field ) ) {
			return parent::render_input( $field, $main, $form, $context );
		}
		$conf   = is_array( $value ) && isset( $value[ $id . '.2' ] ) ? (string) $value[ $id . '.2' ] : $main;
		$inputs = $this->inputs( $field );
		$html   = '';
		foreach ( array( '' => $main, '2' => $conf ) as $sub => $v ) {
			$in   = '' === $sub ? $inputs[0] : $inputs[1];
			$ph   = '' !== (string) $in['placeholder'] ? $in['placeholder'] : (string) $this->opt( $field, 'placeholder', '' );
			$a    = $this->control_attrs(
				$field,
				$sub,
				array(
					'type'         => 'email',
					'value'        => $v,
					'class'        => 'sabdah-input',
					'placeholder'  => '' !== $ph ? $ph : null,
					'autocomplete' => '' === $sub ? 'email' : 'off',
				)
			);
			$html .= $this->sub_html( $field, '' === $sub ? 'email' : 'confirm', '<input' . $this->attrs( $a ) . ' />', $in['label'], $a['id'] );
		}
		return '<div class="sabdah-complex sabdah-email-confirm">' . $html . '</div>';
	}

	/**
	 * Submitted value.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string|array
	 */
	public function get_value_submission( $field, $form ) {
		$main = $this->post( $this->input_name( $field ) );
		$main = is_scalar( $main ) ? (string) $main : '';
		if ( ! $this->confirm_on( $field ) ) {
			return $main;
		}
		$conf = $this->post( $this->input_name( $field, '2' ) );
		$id   = (string) (int) $field['id'];
		return array(
			$id        => $main,
			$id . '.2' => is_scalar( $conf ) ? (string) $conf : '',
		);
	}

	/**
	 * The email part of a value.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	protected function main( $field, $value ) {
		if ( is_array( $value ) ) {
			$id = (string) (int) $field['id'];
			return isset( $value[ $id ] ) ? trim( (string) $value[ $id ] ) : '';
		}
		return trim( (string) $value );
	}

	/**
	 * Empty when the email box is empty.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		return '' === $this->main( $field, $value );
	}

	/**
	 * Format and match checks.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$main = $this->main( $field, $value );
		if ( ! is_email( $main ) ) {
			return $this->error_or( $field, __( 'Please enter a valid email address.', 'sabdah-contact-form' ) );
		}
		if ( $this->confirm_on( $field ) ) {
			$id   = (string) (int) $field['id'];
			$conf = is_array( $value ) && isset( $value[ $id . '.2' ] ) ? trim( (string) $value[ $id . '.2' ] ) : '';
			if ( strtolower( $conf ) !== strtolower( $main ) ) {
				return __( 'Your emails do not match.', 'sabdah-contact-form' );
			}
		}
		return '';
	}

	/**
	 * Sanitize: the email only.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		return sanitize_email( $this->main( $field, $value ) );
	}

	/**
	 * Stored value is always the single email.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function entry_value( $field, $entry ) {
		$k = (string) (int) $field['id'];
		return isset( $entry[ $k ] ) && is_scalar( $entry[ $k ] ) ? (string) $entry[ $k ] : '';
	}

	/**
	 * One CSV column.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function export_columns( $field ) {
		return array( (string) (int) $field['id'] => Sabdah_Fields::label( $field ) );
	}

	/**
	 * One logic target.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function conditional_choices( $field ) {
		return array(
			array(
				'key'     => (string) (int) $field['id'],
				'label'   => Sabdah_Fields::label( $field ),
				'choices' => array(),
			),
		);
	}

	/**
	 * Logic values.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function entry_values( $field, $entry ) {
		return array( (string) (int) $field['id'] => $this->entry_value( $field, $entry ) );
	}

	/**
	 * Display as mailto link.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		if ( 'html' !== $format || '' === $v ) {
			return $v;
		}
		return '<a href="' . esc_url( 'mailto:' . $v ) . '">' . esc_html( $v ) . '</a>';
	}

	/**
	 * Initial value: confirmation box gets the same default.
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return mixed
	 */
	public function initial_value( $field, $form, $values = array() ) {
		$saved = $field;
		unset( $saved['emailConfirmEnabled'] );
		return parent::initial_value( $saved, $form, $values );
	}

	/**
	 * Editor value.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function editor_value( $field ) {
		return (string) $this->opt( $field, 'defaultValue', '' );
	}
}
