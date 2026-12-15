<?php
/**
 * Name field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name. Advanced format: 1.2 prefix, 1.3 first, 1.4 middle, 1.6 last, 1.8 suffix.
 * Simple format: one box stored under the field id.
 */
class Sabdah_Field_Name extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'name';
		$this->group       = 'advanced';
		$this->title       = __( 'Name', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-id';
		$this->description = __( 'A person\'s name, with first and last name boxes.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'name_format', 'sub_labels', 'max_length', 'required', 'error_message', 'input_placeholders', 'css_class', 'label_placement', 'description_placement', 'sub_label_placement', 'admin_label', 'default_input_values', 'autocomplete', 'visibility', 'prepopulate', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		$inputs = array();
		foreach ( $this->default_inputs( 0 ) as $in ) {
			$inputs[] = array(
				'id'       => $in['id'],
				'label'    => $in['label'],
				'isHidden' => $in['isHidden'],
			);
		}
		return array(
			'nameFormat' => 'advanced',
			'inputs'     => $inputs,
		);
	}

	/**
	 * Default prefixes.
	 *
	 * @return array
	 */
	public static function prefixes() {
		return array( __( 'Dr.', 'sabdah-contact-form' ), __( 'Miss', 'sabdah-contact-form' ), __( 'Mr.', 'sabdah-contact-form' ), __( 'Mrs.', 'sabdah-contact-form' ), __( 'Ms.', 'sabdah-contact-form' ), __( 'Mx.', 'sabdah-contact-form' ), __( 'Prof.', 'sabdah-contact-form' ), __( 'Rev.', 'sabdah-contact-form' ) );
	}

	/**
	 * Default sub inputs.
	 *
	 * @param int $fid Field id.
	 * @return array
	 */
	protected function default_inputs( $fid ) {
		$choices = array();
		foreach ( self::prefixes() as $p ) {
			$choices[] = array(
				'text'  => $p,
				'value' => $p,
			);
		}
		return array(
			array(
				'id'           => $fid . '.2',
				'key'          => 'prefix',
				'label'        => __( 'Prefix', 'sabdah-contact-form' ),
				'isHidden'     => 1,
				'autocomplete' => 'honorific-prefix',
				'choices'      => $choices,
			),
			array(
				'id'           => $fid . '.3',
				'key'          => 'first',
				'label'        => __( 'First', 'sabdah-contact-form' ),
				'isHidden'     => 0,
				'autocomplete' => 'given-name',
			),
			array(
				'id'           => $fid . '.4',
				'key'          => 'middle',
				'label'        => __( 'Middle', 'sabdah-contact-form' ),
				'isHidden'     => 1,
				'autocomplete' => 'additional-name',
			),
			array(
				'id'           => $fid . '.6',
				'key'          => 'last',
				'label'        => __( 'Last', 'sabdah-contact-form' ),
				'isHidden'     => 0,
				'autocomplete' => 'family-name',
			),
			array(
				'id'           => $fid . '.8',
				'key'          => 'suffix',
				'label'        => __( 'Suffix', 'sabdah-contact-form' ),
				'isHidden'     => 1,
				'autocomplete' => 'honorific-suffix',
			),
		);
	}

	/**
	 * Simple format.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	protected function simple( $field ) {
		return 'simple' === $this->opt( $field, 'nameFormat', 'advanced' );
	}

	/**
	 * Multi-input unless simple.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function is_multi_input( $field ) {
		return ! $this->simple( $field );
	}

	/**
	 * Sub inputs.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		if ( $this->simple( $field ) ) {
			return array();
		}
		$defaults = $this->default_inputs( (int) $field['id'] );
		$out      = $this->merge_inputs( $field, $defaults );
		foreach ( $out as $i => $in ) {
			$out[ $i ]['key'] = $defaults[ $i ]['key'];
			if ( '' === (string) $in['autocomplete'] ) {
				$out[ $i ]['autocomplete'] = $defaults[ $i ]['autocomplete'];
			}
			if ( 'prefix' === $defaults[ $i ]['key'] && empty( $in['choices'] ) ) {
				$out[ $i ]['choices'] = $defaults[ $i ]['choices'];
			}
		}
		return $out;
	}

	/**
	 * Label points at the box in simple format.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function label_for( $field ) {
		return $this->dom_id( $field );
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
		if ( $this->simple( $field ) ) {
			$ph = (string) $this->opt( $field, 'placeholder', '' );
			$a  = $this->control_attrs(
				$field,
				'',
				array(
					'type'         => 'text',
					'value'        => is_scalar( $value ) ? (string) $value : '',
					'class'        => 'sabdah-input ' . $this->size_class( $field ),
					'placeholder'  => '' !== $ph ? $ph : null,
					'autocomplete' => 'name',
				)
			);
			return '<input' . $this->attrs( $a ) . ' />';
		}
		$value = is_array( $value ) ? $value : array();
		$html  = '';
		foreach ( $this->inputs( $field ) as $in ) {
			if ( ! empty( $in['isHidden'] ) ) {
				continue;
			}
			$sub = $this->sub_number( $in['id'] );
			$v   = isset( $value[ $in['id'] ] ) ? (string) $value[ $in['id'] ] : '';
			$ph  = (string) $in['placeholder'];
			$req = ! empty( $this->state['required'] ) && in_array( $in['key'], array( 'first', 'last' ), true );
			if ( 'prefix' === $in['key'] ) {
				$a    = $this->control_attrs(
					$field,
					$sub,
					array(
						'class'         => 'sabdah-input sabdah-select',
						'autocomplete'  => $in['autocomplete'],
						'aria-required' => null,
					)
				);
				$opts = '<option value="">' . esc_html( '' !== $ph ? $ph : '' ) . '</option>';
				$has  = false;
				foreach ( $this->simple_choices( $in['choices'] ) as $c ) {
					$sel   = $c['value'] === $v;
					$has   = $has || $sel;
					$opts .= '<option value="' . esc_attr( $c['value'] ) . '"' . ( $sel ? ' selected' : '' ) . '>' . esc_html( $c['text'] ) . '</option>';
				}
				if ( ! $has && '' !== $v ) {
					$opts .= '<option value="' . esc_attr( $v ) . '" selected>' . esc_html( $v ) . '</option>';
				}
				$control = '<select' . $this->attrs( $a ) . '>' . $opts . '</select>';
			} else {
				$a       = $this->control_attrs(
					$field,
					$sub,
					array(
						'type'          => 'text',
						'value'         => $v,
						'placeholder'   => '' !== $ph ? $ph : null,
						'autocomplete'  => $in['autocomplete'],
						'aria-required' => $req ? 'true' : null,
						'maxlength'     => ! empty( $in['maxLength'] ) ? (int) $in['maxLength'] : null,
					)
				);
				$control = '<input' . $this->attrs( $a ) . ' />';
			}
			$html .= $this->sub_html( $field, $in['key'], $control, $in['label'], $a['id'] );
		}
		return '<div class="sabdah-complex sabdah-name">' . $html . '</div>';
	}

	/**
	 * Required: first and last (when shown) must be filled.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	public function validate( $field, $value, $form ) {
		if ( $this->simple( $field ) ) {
			return parent::validate( $field, $value, $form );
		}
		$value = is_array( $value ) ? $value : array();
		foreach ( $this->inputs( $field ) as $in ) {
			if ( empty( $in['isHidden'] ) && isset( $value[ $in['id'] ] ) ) {
				$msg = Sabdah_Fields::length_error( $in, (string) $value[ $in['id'] ] );
				if ( '' !== $msg ) {
					return $in['label'] . ': ' . $msg;
				}
			}
		}
		if ( ! $this->is_required( $field ) ) {
			return '';
		}
		if ( $this->is_value_empty( $field, $value ) ) {
			return $this->required_message( $field );
		}
		$missing = array();
		foreach ( $this->inputs( $field ) as $in ) {
			if ( empty( $in['isHidden'] ) && in_array( $in['key'], array( 'first', 'last' ), true ) && '' === trim( isset( $value[ $in['id'] ] ) ? (string) $value[ $in['id'] ] : '' ) ) {
				$missing[] = $in['label'];
			}
		}
		if ( $missing ) {
			/* translators: %s: list of box names. */
			return $this->error_or( $field, sprintf( __( 'This field is required. Please fill in: %s.', 'sabdah-contact-form' ), implode( ', ', $missing ) ) );
		}
		return '';
	}

	/**
	 * Name in one line.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		if ( is_array( $v ) ) {
			$v = implode( ' ', array_filter( array_map( 'trim', array_map( 'strval', $v ) ), 'strlen' ) );
		}
		return 'html' === $format ? esc_html( $v ) : $v;
	}
}
