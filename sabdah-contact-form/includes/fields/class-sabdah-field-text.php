<?php
/**
 * Single Line Text field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Single Line Text.
 */
class Sabdah_Field_Text extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'text';
		$this->group       = 'standard';
		$this->title       = __( 'Single Line Text', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-editor-textcolor';
		$this->description = __( 'A one-line text box for short answers.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'max_length', 'min_length', 'link_rule', 'error_message', 'placeholder', 'size', 'css_class', 'label_placement', 'description_placement', 'input_mask', 'admin_label', 'default_value', 'autocomplete', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'maxLength'        => 255,
			'minLength'        => '',
			'linkRule'         => 'allow',
			'linkErrorMessage' => '',
			'inputMask'        => '',
			'autocomplete'     => '',
			'noDuplicates'     => 0,
		);
	}

	/**
	 * Input type attribute.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function html_type( $field ) {
		return 'text';
	}

	/**
	 * Extra attributes for the input.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function extra_attrs( $field ) {
		$mask = (string) $this->opt( $field, 'inputMask', '' );
		$max  = (int) $this->opt( $field, 'maxLength', 0 );
		$min  = (int) $this->opt( $field, 'minLength', 0 );
		return array(
			'maxlength'         => $max > 0 ? $max : null,
			'data-sabdah-max'   => $max > 0 ? $max : null,
			'data-sabdah-min'   => $min > 0 ? $min : null,
			'data-sabdah-links' => Sabdah_Fields::link_rule( $field ),
			'data-sabdah-link-error' => ( 'block' === Sabdah_Fields::link_rule( $field ) && ! empty( $field['linkErrorMessage'] ) ) ? $field['linkErrorMessage'] : null,
			'data-sabdah-mask'  => '' !== $mask ? $mask : null,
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
		$ph   = (string) $this->opt( $field, 'placeholder', '' );
		$mask = (string) $this->opt( $field, 'inputMask', '' );
		if ( '' === $ph && '' !== $mask ) {
			$ph = $mask;
		}
		$auto = (string) $this->opt( $field, 'autocomplete', '' );
		$a    = array(
			'type'         => $this->html_type( $field ),
			'value'        => is_scalar( $value ) ? (string) $value : '',
			'placeholder'  => '' !== $ph ? $ph : null,
			'autocomplete' => '' !== $auto ? $auto : $this->default_autocomplete(),
		) + $this->extra_attrs( $field );
		$a    = $this->control_attrs( $field, '', $a + array( 'class' => 'sabdah-input ' . $this->size_class( $field ) ) );
		$html = '<input' . $this->attrs( $a ) . ' />';
		if ( 'text' === $this->type && (int) $this->opt( $field, 'maxLength', 0 ) > 0 ) {
			$html .= '<span class="sabdah-counter" aria-live="polite"></span>';
		}
		return $html;
	}

	/**
	 * Autocomplete token when none is set.
	 *
	 * @return string|null
	 */
	protected function default_autocomplete() {
		return null;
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
		$msg = $this->check_max_length( $field, (string) $value );
		if ( '' === $msg ) {
			$msg = Sabdah_Fields::link_error( $field, (string) $value );
		}
		if ( '' !== $msg ) {
			return $msg;
		}
		$mask = (string) $this->opt( $field, 'inputMask', '' );
		if ( '' !== $mask && ! self::matches_mask( (string) $value, $mask ) ) {
			return $this->error_or( $field, __( 'The value does not have the right format.', 'sabdah-contact-form' ) );
		}
		return '';
	}

	/**
	 * Does a value fit an input mask (9 = digit, a = letter, * = letter or digit, ? = rest optional).
	 *
	 * @param string $value Value.
	 * @param string $mask  Mask.
	 * @return bool
	 */
	public static function matches_mask( $value, $mask ) {
		$re       = '';
		$optional = false;
		$len      = strlen( $mask );
		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $mask[ $i ];
			if ( '?' === $ch ) {
				$re      .= '(?:';
				$optional = true;
				continue;
			}
			if ( '9' === $ch ) {
				$re .= '[0-9]';
			} elseif ( 'a' === $ch ) {
				$re .= '[A-Za-z]';
			} elseif ( '*' === $ch ) {
				$re .= '[A-Za-z0-9]';
			} else {
				$re .= preg_quote( $ch, '/' );
			}
		}
		if ( $optional ) {
			$re .= ')?';
		}
		return (bool) preg_match( '/^' . $re . '$/', $value );
	}

	/**
	 * Display.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		return 'html' === $format ? esc_html( $v ) : $v;
	}
}
