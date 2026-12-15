<?php
/**
 * Consent field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Consent: one checkbox with an agreement text (simple links allowed) and an optional longer text.
 * Stored: {id}.1 = '1' when ticked, {id}.2 = agreement text, {id}.3 = longer text (both as shown
 * at submit time; only saved when ticked).
 */
class Sabdah_Field_Consent extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'consent';
		$this->group       = 'advanced';
		$this->title       = __( 'Consent', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-yes';
		$this->description = __( 'A checkbox the visitor must tick to agree, for example to your privacy policy.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'consent_text', 'consent_description', 'description', 'required', 'error_message', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'visibility', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'label'              => __( 'Consent', 'sabdah-contact-form' ),
			'isRequired'         => 1,
			'consentText'        => __( 'I agree to the privacy policy.', 'sabdah-contact-form' ),
			'consentDescription' => '',
		);
	}

	/**
	 * Multi-input (.1 .2 .3).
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
	 * Sub inputs.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		$fid = (int) $field['id'];
		return array(
			array(
				'id'           => $fid . '.1',
				'label'        => __( 'Consent', 'sabdah-contact-form' ),
				'placeholder'  => '',
				'defaultValue' => '',
				'isHidden'     => 0,
				'autocomplete' => '',
				'name'         => '',
			),
			array(
				'id'           => $fid . '.2',
				'label'        => __( 'Text', 'sabdah-contact-form' ),
				'placeholder'  => '',
				'defaultValue' => '',
				'isHidden'     => 1,
				'autocomplete' => '',
				'name'         => '',
			),
			array(
				'id'           => $fid . '.3',
				'label'        => __( 'Description', 'sabdah-contact-form' ),
				'placeholder'  => '',
				'defaultValue' => '',
				'isHidden'     => 1,
				'autocomplete' => '',
				'name'         => '',
			),
		);
	}

	/**
	 * Agreement text with simple HTML.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function consent_text( $field ) {
		$t = (string) $this->opt( $field, 'consentText', '' );
		return '' !== trim( $t ) ? $t : __( 'I agree to the privacy policy.', 'sabdah-contact-form' );
	}

	/**
	 * Checkbox.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$fid     = (int) $field['id'];
		$checked = is_array( $value ) ? ! empty( $value[ $fid . '.1' ] ) : ( '1' === (string) $value );
		$a       = $this->control_attrs(
			$field,
			'1',
			array(
				'type'    => 'checkbox',
				'value'   => '1',
				'class'   => 'sabdah-choice__input',
				'checked' => $checked,
			)
		);
		$html    = '<div class="sabdah-choices sabdah-choices--consent"><div class="sabdah-choice sabdah-consent"><input' . $this->attrs( $a ) . ' /><label class="sabdah-choice__label sabdah-consent__label" for="' . esc_attr( $a['id'] ) . '">' . wp_kses( $this->consent_text( $field ), Sabdah_Field::inline_tags() ) . ( $this->is_required( $field ) && 'hidden' === $this->label_placement( $field, $form ) ? $this->required_indicator( $form ) : '' ) . '</label></div></div>';
		$desc    = (string) $this->opt( $field, 'consentDescription', '' );
		if ( '' !== trim( $desc ) ) {
			$html .= '<div class="sabdah-consent__description">' . wp_kses_post( wpautop( $desc ) ) . '</div>';
		}
		return $html;
	}

	/**
	 * Submitted value: .1 from the box, .2 and .3 from the field settings.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array
	 */
	public function get_value_submission( $field, $form ) {
		$fid = (int) $field['id'];
		$v   = $this->post( $this->input_name( $field, '1' ) );
		$on  = is_scalar( $v ) && '1' === (string) $v;
		return array(
			$fid . '.1' => $on ? '1' : '',
			$fid . '.2' => $on ? $this->consent_text( $field ) : '',
			$fid . '.3' => $on ? (string) $this->opt( $field, 'consentDescription', '' ) : '',
		);
	}

	/**
	 * Empty when not ticked.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		$fid = (int) $field['id'];
		return ! ( is_array( $value ) ? ! empty( $value[ $fid . '.1' ] ) : '1' === (string) $value );
	}

	/**
	 * Required: must be ticked.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	public function validate( $field, $value, $form ) {
		$msg = '';
		if ( $this->is_required( $field ) && $this->is_value_empty( $field, $value ) ) {
			$msg = $this->error_or( $field, __( 'Please tick the box to agree.', 'sabdah-contact-form' ) );
		}
		return (string) apply_filters( 'sabdah_field_validation', $msg, $value, $field, $form );
	}

	/**
	 * Store .1 '1', .2 text, .3 description (texts from the field, not from the browser).
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return array
	 */
	public function sanitize( $field, $value ) {
		$fid = (int) $field['id'];
		$on  = ! $this->is_value_empty( $field, $value );
		return array(
			$fid . '.1' => $on ? '1' : '',
			$fid . '.2' => $on ? wp_kses( $this->consent_text( $field ), Sabdah_Field::inline_tags() ) : '',
			$fid . '.3' => $on ? wp_kses_post( (string) $this->opt( $field, 'consentDescription', '' ) ) : '',
		);
	}

	/**
	 * Initial value: not ticked (prepopulation with 1 ticks it).
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return array
	 */
	public function initial_value( $field, $form, $values = array() ) {
		$fid = (int) $field['id'];
		$on  = false;
		if ( ! empty( $field['allowsPrepopulate'] ) ) {
			$v  = $this->prepop_value( $field, (string) $this->opt( $field, 'inputName', '' ), $values );
			$on = null !== $v && in_array( strtolower( (string) $v ), array( '1', 'yes', 'true', 'on' ), true );
		}
		return array( $fid . '.1' => $on ? '1' : '' );
	}

	/**
	 * Editor: not ticked.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function editor_value( $field ) {
		return array();
	}

	/**
	 * Display: "Checked" + the agreed text.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$fid = (int) $field['id'];
		if ( empty( $entry[ $fid . '.1' ] ) ) {
			return 'html' === $format ? esc_html__( 'Not checked', 'sabdah-contact-form' ) : __( 'Not checked', 'sabdah-contact-form' );
		}
		$text = isset( $entry[ $fid . '.2' ] ) ? (string) $entry[ $fid . '.2' ] : '';
		if ( 'html' === $format ) {
			return '<span class="sabdah-consent-value"><span aria-hidden="true">&#10004;</span> ' . esc_html__( 'Checked', 'sabdah-contact-form' ) . ( '' !== $text ? ': ' . wp_kses( $text, Sabdah_Field::inline_tags() ) : '' ) . '</span>';
		}
		return __( 'Checked', 'sabdah-contact-form' ) . ( '' !== $text ? ': ' . wp_strip_all_tags( $text ) : '' );
	}

	/**
	 * Empty when not ticked.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return bool
	 */
	public function is_empty( $field, $entry ) {
		return empty( $entry[ (int) $field['id'] . '.1' ] );
	}

	/**
	 * CSV: "Checked" or empty.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return $this->is_empty( $field, $entry ) ? '' : __( 'Checked', 'sabdah-contact-form' );
	}

	/**
	 * CSV columns: combined and the three parts.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function export_columns( $field ) {
		$label = Sabdah_Fields::label( $field );
		$fid   = (int) $field['id'];
		return array(
			(string) $fid => $label,
			$fid . '.2'   => $label . ' (' . __( 'Text', 'sabdah-contact-form' ) . ')',
			$fid . '.3'   => $label . ' (' . __( 'Description', 'sabdah-contact-form' ) . ')',
		);
	}

	/**
	 * Logic: ticked or not ('1' / '').
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function conditional_choices( $field ) {
		return array(
			array(
				'key'     => (int) $field['id'] . '.1',
				'label'   => Sabdah_Fields::label( $field ),
				'choices' => array(
					array(
						'text'  => __( 'Checked', 'sabdah-contact-form' ),
						'value' => '1',
					),
				),
			),
		);
	}
}
