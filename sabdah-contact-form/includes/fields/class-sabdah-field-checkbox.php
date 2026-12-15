<?php
/**
 * Checkboxes field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checkboxes. One sub input per choice: 5.1, 5.2 ... 5.9, 5.11 (ids ending in 0 are skipped).
 * Each checked sub input stores the choice value.
 */
class Sabdah_Field_Checkbox extends Sabdah_Field_Select {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'checkbox';
		$this->group       = 'standard';
		$this->title       = __( 'Checkboxes', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-yes-alt';
		$this->description = __( 'Boxes where the visitor can tick several choices.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'choices', 'select_all', 'required', 'error_message', 'choice_columns', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'visibility', 'prepopulate', 'conditional_logic', 'column_span' );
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
			'enableSelectAll'   => 0,
			'choiceColumns'     => '1',
		);
	}

	/**
	 * Multi-input.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function is_multi_input( $field ) {
		return true;
	}

	/**
	 * Fieldset.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function uses_fieldset( $field ) {
		return true;
	}

	/**
	 * Sub input number for the choice at position $index (0-based), skipping multiples of 10.
	 *
	 * @param int $index Index.
	 * @return int
	 */
	public static function sub_for_index( $index ) {
		$n = 0;
		for ( $i = 0; $i <= $index; $i++ ) {
			++$n;
			if ( 0 === $n % 10 ) {
				++$n;
			}
		}
		return $n;
	}

	/**
	 * One input per choice. Saved input ids are kept when their count matches the choices.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		$choices = $this->choices( $field );
		$saved   = isset( $field['inputs'] ) && is_array( $field['inputs'] ) ? array_values( $field['inputs'] ) : array();
		$use     = count( $saved ) === count( $choices );
		$fid     = (int) $field['id'];
		$out     = array();
		foreach ( $choices as $i => $c ) {
			$id    = $use && isset( $saved[ $i ]['id'] ) ? (string) $saved[ $i ]['id'] : $fid . '.' . self::sub_for_index( $i );
			$out[] = array(
				'id'           => $id,
				'label'        => $c['text'],
				'value'        => $c['value'],
				'choice'       => $c,
				'placeholder'  => '',
				'defaultValue' => '',
				'isHidden'     => 0,
				'autocomplete' => '',
				'name'         => '',
			);
		}
		return $out;
	}

	/**
	 * Inputs list for saving in the field (editor may call this after choices change).
	 *
	 * @param array $field Field.
	 * @return array list of id + label
	 */
	public function build_inputs( $field ) {
		$out = array();
		foreach ( $this->inputs( $field ) as $in ) {
			$out[] = array(
				'id'    => $in['id'],
				'label' => $in['label'],
			);
		}
		return $out;
	}

	/**
	 * Initial value: prepopulated list (comma separated) or null (choices marked selected).
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return array|null
	 */
	public function initial_value( $field, $form, $values = array() ) {
		$list = null;
		if ( ! empty( $field['allowsPrepopulate'] ) ) {
			$v = $this->prepop_value( $field, (string) $this->opt( $field, 'inputName', '' ), $values );
			if ( null !== $v ) {
				$list = $this->to_list( $v );
			}
		}
		if ( null === $list && '' !== (string) $this->opt( $field, 'defaultValue', '' ) ) {
			$list = $this->to_list( $this->default_value( $field, $form, (string) $field['defaultValue'] ) );
		}
		return null === $list ? null : $list;
	}

	/**
	 * Editor: use choices marked selected.
	 *
	 * @param array $field Field.
	 * @return null
	 */
	protected function editor_value( $field ) {
		return null;
	}

	/**
	 * Checked values from any value shape (keyed array, list, JSON), or null.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return array|null
	 */
	protected function checked_values( $field, $value ) {
		if ( null === $value ) {
			return null;
		}
		if ( is_array( $value ) ) {
			$keyed = false;
			foreach ( array_keys( $value ) as $k ) {
				if ( is_string( $k ) && false !== strpos( $k, '.' ) ) {
					$keyed = true;
					break;
				}
			}
			if ( $keyed ) {
				return array_values( array_filter( array_map( 'strval', array_filter( $value, 'is_scalar' ) ), 'strlen' ) );
			}
		}
		return $this->to_list( $value );
	}

	/**
	 * Checkbox list.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$checked = $this->checked_values( $field, $value );
		$items   = '';
		if ( ! empty( $field['enableSelectAll'] ) ) {
			$a      = $this->finish_attrs(
				array(
					'type'                   => 'checkbox',
					'id'                     => $this->dom_id( $field, 'all' ),
					'class'                  => 'sabdah-choice__input sabdah-select-all',
					'data-label-select'      => __( 'Select All', 'sabdah-contact-form' ),
					'data-label-deselect'    => __( 'Deselect All', 'sabdah-contact-form' ),
				)
			);
			$items .= '<div class="sabdah-choice sabdah-choice--select-all"><input' . $this->attrs( $a ) . ' /><label class="sabdah-choice__label" for="' . esc_attr( $a['id'] ) . '">' . esc_html__( 'Select All', 'sabdah-contact-form' ) . '</label></div>';
		}
		foreach ( $this->inputs( $field ) as $in ) {
			$sub    = $this->sub_number( $in['id'] );
			$on     = null === $checked ? ! empty( $in['choice']['isSelected'] ) : in_array( (string) $in['value'], $checked, true );
			$a      = $this->control_attrs(
				$field,
				$sub,
				array(
					'type'          => 'checkbox',
					'value'         => $in['value'],
					'class'         => 'sabdah-choice__input',
					'checked'       => $on,
					'aria-required' => null,
				)
			);
			$items .= '<div class="sabdah-choice"><input' . $this->attrs( $a ) . ' /><label class="sabdah-choice__label" for="' . esc_attr( $a['id'] ) . '">' . esc_html( $in['label'] ) . '</label></div>';
		}
		return '<div class="sabdah-choices sabdah-choices--checkbox ' . esc_attr( $this->columns_class( $field ) ) . '">' . $items . '</div>';
	}

	/**
	 * Every ticked value must be the value of its own choice.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$by = array();
		foreach ( $this->inputs( $field ) as $in ) {
			$by[ $in['id'] ] = (string) $in['value'];
		}
		foreach ( (array) $value as $k => $v ) {
			if ( '' === (string) $v ) {
				continue;
			}
			if ( ! isset( $by[ (string) $k ] ) || $by[ (string) $k ] !== (string) $v ) {
				return __( 'Please select a valid choice.', 'sabdah-contact-form' );
			}
		}
		return '';
	}

	/**
	 * No duplicate check.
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
	 * Checked values (stored).
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	protected function stored_checked( $field, $entry ) {
		$out = array();
		foreach ( $this->entry_value( $field, $entry ) as $v ) {
			if ( '' !== (string) $v ) {
				$out[] = (string) $v;
			}
		}
		return $out;
	}

	/**
	 * Logic values: field id => list of checked values, plus each sub input.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function entry_values( $field, $entry ) {
		$out = array( (string) (int) $field['id'] => $this->stored_checked( $field, $entry ) );
		foreach ( $this->entry_value( $field, $entry ) as $k => $v ) {
			$out[ (string) $k ] = $v;
		}
		return $out;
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
		foreach ( $this->stored_checked( $field, $entry ) as $v ) {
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
	 * CSV: values joined.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return implode( ', ', $this->stored_checked( $field, $entry ) );
	}

	/**
	 * Logic: one target with the choices (the rule checks all ticked values).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function conditional_choices( $field ) {
		return parent::conditional_choices( $field );
	}
}
