<?php
/**
 * Phone field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Phone.
 */
class Sabdah_Field_Phone extends Sabdah_Field_Text {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'phone';
		$this->group       = 'advanced';
		$this->title       = __( 'Phone', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-phone';
		$this->description = __( 'A phone number, in a standard US format or any international format.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'phone_format', 'error_message', 'placeholder', 'size', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'default_value', 'autocomplete', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'phoneFormat'  => 'standard',
			'noDuplicates' => 0,
		);
	}

	/**
	 * Formats: key => label, mask, regex.
	 *
	 * @return array
	 */
	public static function formats() {
		return array(
			'standard'      => array(
				'label' => '(###) ###-####',
				'mask'  => '(999) 999-9999',
				'regex' => '/^\D?(\d{3})\D?\D?(\d{3})\D?(\d{4})$/',
			),
			'international' => array(
				'label' => __( 'International', 'sabdah-contact-form' ),
				'mask'  => '',
				'regex' => '/^\+?[0-9\s().\-\/]{4,30}$/',
			),
		);
	}

	/**
	 * Current format.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function format( $field ) {
		$f   = self::formats();
		$key = (string) $this->opt( $field, 'phoneFormat', 'standard' );
		return isset( $f[ $key ] ) ? $f[ $key ] : $f['standard'];
	}

	/**
	 * Input type.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function html_type( $field ) {
		return 'tel';
	}

	/**
	 * Mask attribute for standard format.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function extra_attrs( $field ) {
		$f = $this->format( $field );
		return array( 'data-sabdah-mask' => '' !== $f['mask'] ? $f['mask'] : null );
	}

	/**
	 * Input (placeholder = mask when none set).
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$f = $this->format( $field );
		if ( '' === (string) $this->opt( $field, 'placeholder', '' ) && '' !== $f['mask'] ) {
			$field['placeholder'] = $f['mask'];
		}
		$field['inputMask'] = '';
		return parent::render_input( $field, $value, $form, $context );
	}

	/**
	 * Autocomplete.
	 *
	 * @return string
	 */
	protected function default_autocomplete() {
		return 'tel';
	}

	/**
	 * Format check.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$f = $this->format( $field );
		if ( ! preg_match( $f['regex'], trim( (string) $value ) ) ) {
			if ( '' !== $f['mask'] ) {
				/* translators: %s: phone format like (###) ###-####. */
				return $this->error_or( $field, sprintf( __( 'Phone format: %s', 'sabdah-contact-form' ), $f['label'] ) );
			}
			return $this->error_or( $field, __( 'Please enter a valid phone number.', 'sabdah-contact-form' ) );
		}
		return '';
	}

	/**
	 * Sanitize; standard numbers are saved as (###) ###-####.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		$v = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		if ( 'standard' === $this->opt( $field, 'phoneFormat', 'standard' ) && preg_match( '/^\D?(\d{3})\D?\D?(\d{3})\D?(\d{4})$/', $v, $m ) ) {
			$v = sprintf( '(%s) %s-%s', $m[1], $m[2], $m[3] );
		}
		return $v;
	}

	/**
	 * Display (html: tel link).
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
		return '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $v ), array( 'tel' ) ) . '">' . esc_html( $v ) . '</a>';
	}
}
