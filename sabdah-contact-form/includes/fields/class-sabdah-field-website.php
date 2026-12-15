<?php
/**
 * Website field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Website (URL).
 */
class Sabdah_Field_Website extends Sabdah_Field_Text {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'website';
		$this->group       = 'advanced';
		$this->title       = __( 'Website', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-admin-links';
		$this->description = __( 'A web address, checked for the right format.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'error_message', 'placeholder', 'size', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'default_value', 'autocomplete', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'placeholder'  => 'https://',
			'noDuplicates' => 0,
		);
	}

	/**
	 * Input type.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function html_type( $field ) {
		return 'url';
	}

	/**
	 * No mask or length here.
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
		return 'url';
	}

	/**
	 * "https://" alone counts as empty.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		$v = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
		return '' === $v || 'http://' === $v || 'https://' === $v;
	}

	/**
	 * URL check.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		if ( ! self::is_valid_url( trim( (string) $value ) ) ) {
			return $this->error_or( $field, __( 'Please enter a valid web address (for example https://example.com).', 'sabdah-contact-form' ) );
		}
		return '';
	}

	/**
	 * Valid http(s) URL with a host that has a dot (or localhost).
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_valid_url( $url ) {
		if ( ! preg_match( '#^https?://#i', $url ) || preg_match( '/\s/', $url ) ) {
			return false;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}
		return 'localhost' === strtolower( $host ) || (bool) preg_match( '/^([a-z0-9\-\p{L}]+\.)+[a-z\p{L}0-9\-]{2,}$/iu', $host ) || false !== filter_var( $host, FILTER_VALIDATE_IP );
	}

	/**
	 * Sanitize.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		if ( $this->is_value_empty( $field, $value ) ) {
			return '';
		}
		return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
	}

	/**
	 * Display as a link.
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
		return '<a href="' . esc_url( $v ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $v ) . '</a>';
	}
}
