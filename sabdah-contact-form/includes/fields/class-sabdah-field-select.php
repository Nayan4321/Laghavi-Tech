<?php
/**
 * Drop Down field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Drop Down (select). Also the parent of the other one-value choice types.
 */
class Sabdah_Field_Select extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'select';
		$this->group       = 'standard';
		$this->title       = __( 'Drop Down', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-arrow-down-alt2';
		$this->description = __( 'A list where the visitor picks one choice.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'choices', 'required', 'error_message', 'placeholder', 'size', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'autocomplete', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Choice type.
	 *
	 * @return bool
	 */
	public function is_choice() {
		return true;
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
			'noDuplicates'      => 0,
		);
	}

	/**
	 * First / Second / Third Choice.
	 *
	 * @return array
	 */
	public static function default_choices() {
		$out = array();
		foreach ( array( __( 'First Choice', 'sabdah-contact-form' ), __( 'Second Choice', 'sabdah-contact-form' ), __( 'Third Choice', 'sabdah-contact-form' ) ) as $t ) {
			$out[] = array(
				'text'       => $t,
				'value'      => $t,
				'isSelected' => 0,
				'imageUrl'   => '',
			);
		}
		return $out;
	}

	/**
	 * Selected values for rendering: list of strings, or null to use isSelected.
	 *
	 * @param mixed $value Value.
	 * @return array|null
	 */
	protected function selected_list( $value ) {
		if ( null === $value ) {
			return null;
		}
		return $this->to_list_value( $value );
	}

	/**
	 * Value as list (one-value types: a list with one item).
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	protected function to_list_value( $value ) {
		if ( is_array( $value ) ) {
			return $this->to_list( $value );
		}
		return '' === (string) $value ? array() : array( (string) $value );
	}

	/**
	 * Is a choice selected.
	 *
	 * @param array      $choice   Choice.
	 * @param array|null $selected Selected values or null.
	 * @return bool
	 */
	protected function is_selected( $choice, $selected ) {
		if ( null === $selected ) {
			return ! empty( $choice['isSelected'] );
		}
		return in_array( (string) $choice['value'], $selected, true );
	}

	/**
	 * Select box.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$multiple = 'multiselect' === $this->type;
		$selected = $this->selected_list( $value );
		$ph       = (string) $this->opt( $field, 'placeholder', '' );
		$auto     = (string) $this->opt( $field, 'autocomplete', '' );
		$a        = $this->control_attrs(
			$field,
			'',
			array(
				'class'        => 'sabdah-input sabdah-select ' . $this->size_class( $field ),
				'multiple'     => $multiple,
				'size'         => $multiple ? '7' : null,
				'autocomplete' => '' !== $auto ? $auto : null,
			)
		);
		if ( $multiple && isset( $a['name'] ) ) {
			$a['name'] .= '[]';
		}
		$opts = '';
		if ( ! $multiple && '' !== $ph ) {
			$opts .= '<option value="">' . esc_html( $ph ) . '</option>';
		}
		foreach ( $this->choices( $field ) as $c ) {
			$opts .= '<option value="' . esc_attr( $c['value'] ) . '"' . ( $this->is_selected( $c, $selected ) ? ' selected' : '' ) . '>' . esc_html( $c['text'] ) . '</option>';
		}
		return '<select' . $this->attrs( $a ) . '>' . $opts . '</select>';
	}

	/**
	 * Value must be one of the choices.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$allowed = $this->choice_values( $field );
		foreach ( $this->to_list_value( $value ) as $v ) {
			if ( ! in_array( (string) $v, $allowed, true ) && ! $this->other_allowed( $field, $v ) ) {
				return __( 'Please select a valid choice.', 'sabdah-contact-form' );
			}
		}
		return '';
	}

	/**
	 * Free text allowed ("other" choice).
	 *
	 * @param array  $field Field.
	 * @param string $v     Value.
	 * @return bool
	 */
	protected function other_allowed( $field, $v ) {
		return false;
	}

	/**
	 * Display the choice text.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		if ( '' === $v ) {
			return '';
		}
		$t = $this->choice_text( $field, $v );
		return 'html' === $format ? esc_html( $t ) : $t;
	}

	/**
	 * CSV: the stored value.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return $this->entry_value( $field, $entry );
	}

	/**
	 * Logic target with choices.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function conditional_choices( $field ) {
		$choices = array();
		foreach ( $this->choices( $field ) as $c ) {
			$choices[] = array(
				'text'  => $c['text'],
				'value' => $c['value'],
			);
		}
		return array(
			array(
				'key'     => (string) (int) $field['id'],
				'label'   => Sabdah_Fields::label( $field ),
				'choices' => $choices,
			),
		);
	}
}
