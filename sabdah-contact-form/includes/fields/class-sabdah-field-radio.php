<?php
/**
 * Radio Buttons field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Radio Buttons, with an optional "Other" choice.
 */
class Sabdah_Field_Radio extends Sabdah_Field_Select {

	/**
	 * Value sent by the "Other" radio.
	 */
	const OTHER = 'sabdah_other';

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'radio';
		$this->group       = 'standard';
		$this->title       = __( 'Radio Buttons', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-marker';
		$this->description = __( 'Round buttons where the visitor picks one choice.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'choices', 'other_choice', 'required', 'error_message', 'choice_columns', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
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
			'enableOtherChoice' => 0,
			'choiceColumns'     => '1',
			'noDuplicates'      => 0,
		);
	}

	/**
	 * Fieldset + legend.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function uses_fieldset( $field ) {
		return true;
	}

	/**
	 * "Other" allowed.
	 *
	 * @param array  $field Field.
	 * @param string $v     Value.
	 * @return bool
	 */
	protected function other_allowed( $field, $v ) {
		return ! empty( $field['enableOtherChoice'] );
	}

	/**
	 * Radio list.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$selected = $this->selected_list( $value );
		$choices  = $this->choices( $field );
		$values   = wp_list_pluck( $choices, 'value' );
		$other    = ! empty( $field['enableOtherChoice'] );
		$other_v  = '';
		if ( $other && $selected && ! in_array( $selected[0], $values, true ) ) {
			$other_v = $selected[0];
		}
		$items = '';
		$i     = 0;
		foreach ( $choices as $c ) {
			++$i;
			$items .= $this->choice_html( $field, $c, $i, $this->is_selected( $c, $selected ) );
		}
		if ( $other ) {
			++$i;
			$c      = array(
				'text'  => __( 'Other', 'sabdah-contact-form' ),
				'value' => self::OTHER,
			);
			$text   = $this->control_attrs(
				$field,
				'other',
				array(
					'type'             => 'text',
					'name'             => $this->input_name( $field ) . '_other',
					'value'            => $other_v,
					'class'            => 'sabdah-input sabdah-choice__other-text',
					'aria-label'       => __( 'Other', 'sabdah-contact-form' ),
					'placeholder'      => __( 'Other', 'sabdah-contact-form' ),
					'aria-describedby' => null,
					'aria-required'    => null,
				)
			);
			$items .= $this->choice_html( $field, $c, $i, '' !== $other_v || ( $selected && self::OTHER === $selected[0] ), '<input' . $this->attrs( $text ) . ' />' );
		}
		return '<div class="sabdah-choices sabdah-choices--radio ' . esc_attr( $this->columns_class( $field ) ) . '">' . $items . '</div>';
	}

	/**
	 * One radio choice.
	 *
	 * @param array  $field   Field.
	 * @param array  $c       Choice.
	 * @param int    $i       Position (1-based).
	 * @param bool   $checked Checked.
	 * @param string $after   Extra HTML after the label.
	 * @return string
	 */
	protected function choice_html( $field, $c, $i, $checked, $after = '' ) {
		$a = $this->control_attrs(
			$field,
			(string) $i,
			array(
				'name'          => $this->input_name( $field ),
				'type'          => 'radio',
				'value'         => $c['value'],
				'class'         => 'sabdah-choice__input',
				'checked'       => (bool) $checked,
				'aria-required' => null,
			)
		);
		$cls = 'sabdah-choice' . ( self::OTHER === $c['value'] ? ' sabdah-choice--other' : '' );
		return '<div class="' . esc_attr( $cls ) . '"><input' . $this->attrs( $a ) . ' /><label class="sabdah-choice__label" for="' . esc_attr( $a['id'] ) . '">' . esc_html( $c['text'] ) . '</label>' . $after . '</div>';
	}

	/**
	 * Submitted value ("Other" gives the typed text).
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string
	 */
	public function get_value_submission( $field, $form ) {
		$v = $this->post( $this->input_name( $field ) );
		$v = is_scalar( $v ) ? (string) $v : '';
		if ( self::OTHER === $v ) {
			$o = $this->post( $this->input_name( $field ) . '_other' );
			$v = is_scalar( $o ) ? trim( (string) $o ) : '';
		}
		return $v;
	}
}
