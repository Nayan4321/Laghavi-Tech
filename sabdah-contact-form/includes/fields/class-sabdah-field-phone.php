<?php
/**
 * Phone field: country code dropdown + national number.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Phone.
 *
 * Markup: .sabdah-phone > .sabdah-phone__cc (select input_{id}_cc, option value = ISO code)
 *         + .sabdah-phone__number (input type=tel input_{id}).
 * Submitted value: array( 'cc' => 'AE', 'number' => '050 123 4567' ).
 * Stored value: '+971 501234567' (dial code, space, digits; pasted codes and the trunk 0 removed).
 */
class Sabdah_Field_Phone extends Sabdah_Field {

	/**
	 * Dial codes cache.
	 *
	 * @var array|null
	 */
	private static $dial = null;

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'phone';
		$this->group       = 'advanced';
		$this->title       = __( 'Phone', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-phone';
		$this->description = __( 'A phone number with a country code list.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'phone_country', 'phone_preferred', 'phone_only', 'error_message', 'placeholder', 'size', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'default_value', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'phoneCountry'   => 'AE',
			'phonePreferred' => array( 'AE', 'IN', 'US', 'GB', 'SA' ),
			'phoneOnly'      => array(),
			'noDuplicates'   => 0,
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Country data.
	 * ------------------------------------------------------------------
	 */

	/**
	 * ISO code => dial code (digits).
	 *
	 * @return array
	 */
	public static function dial_codes() {
		if ( null === self::$dial ) {
			$list       = include __DIR__ . '/phone-countries.php';
			self::$dial = (array) apply_filters( 'sabdah_phone_dial_codes', is_array( $list ) ? $list : array() );
		}
		return self::$dial;
	}

	/**
	 * All phone countries sorted by name: list of array( iso, name, dial, flag ).
	 *
	 * @return array
	 */
	public static function countries() {
		$names = class_exists( 'Sabdah_Field_Address' ) ? Sabdah_Field_Address::countries() : array();
		$dial  = self::dial_codes();
		$out   = array();
		foreach ( $names as $iso => $name ) {
			if ( isset( $dial[ $iso ] ) ) {
				$out[] = array(
					'iso'  => $iso,
					'name' => $name,
					'dial' => $dial[ $iso ],
					'flag' => self::flag( $iso ),
				);
			}
		}
		foreach ( $dial as $iso => $code ) {
			if ( ! isset( $names[ $iso ] ) ) {
				$out[] = array(
					'iso'  => $iso,
					'name' => $iso,
					'dial' => $code,
					'flag' => self::flag( $iso ),
				);
			}
		}
		return $out;
	}

	/**
	 * Flag emoji from an ISO code (regional indicator letters).
	 *
	 * @param string $iso ISO 3166-1 alpha-2.
	 * @return string
	 */
	public static function flag( $iso ) {
		$iso = strtoupper( (string) $iso );
		if ( ! preg_match( '/^[A-Z]{2}$/', $iso ) ) {
			return '';
		}
		$out = '';
		foreach ( str_split( $iso ) as $c ) {
			$cp   = 0x1F1E6 + ord( $c ) - 65;
			$out .= chr( 0xF0 | ( $cp >> 18 ) ) . chr( 0x80 | ( ( $cp >> 12 ) & 0x3F ) ) . chr( 0x80 | ( ( $cp >> 6 ) & 0x3F ) ) . chr( 0x80 | ( $cp & 0x3F ) );
		}
		return $out;
	}

	/**
	 * Countries this field offers (phoneOnly, else all), as iso => dial.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function allowed( $field ) {
		$dial = self::dial_codes();
		$only = self::iso_list( isset( $field['phoneOnly'] ) ? $field['phoneOnly'] : array() );
		if ( ! $only ) {
			return $dial;
		}
		$out = array();
		foreach ( $only as $iso ) {
			if ( isset( $dial[ $iso ] ) ) {
				$out[ $iso ] = $dial[ $iso ];
			}
		}
		return $out ? $out : $dial;
	}

	/**
	 * Clean list of ISO codes (array or comma string).
	 *
	 * @param mixed $list List.
	 * @return array
	 */
	protected static function iso_list( $list ) {
		if ( is_string( $list ) ) {
			$list = explode( ',', $list );
		}
		$out = array();
		foreach ( (array) $list as $iso ) {
			$iso = strtoupper( trim( (string) $iso ) );
			if ( preg_match( '/^[A-Z]{2}$/', $iso ) ) {
				$out[] = $iso;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Default country of the field (AE, or the first allowed one). 'auto' gives the same server
	 * default; the browser script picks from navigator.language.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	public static function default_country( $field ) {
		$allowed = self::allowed( $field );
		$want    = strtoupper( isset( $field['phoneCountry'] ) ? (string) $field['phoneCountry'] : 'AE' );
		if ( isset( $allowed[ $want ] ) ) {
			return $want;
		}
		if ( isset( $allowed['AE'] ) ) {
			return 'AE';
		}
		$keys = array_keys( $allowed );
		return $keys ? $keys[0] : 'AE';
	}

	/**
	 * Best country for a dial code (default country first, then preferred, then the first match).
	 *
	 * @param array  $field Field.
	 * @param string $code  Dial code digits.
	 * @return string ISO or ''.
	 */
	protected static function country_for_code( $field, $code ) {
		$allowed = self::allowed( $field );
		$order   = array_merge( array( self::default_country( $field ) ), self::iso_list( isset( $field['phonePreferred'] ) ? $field['phonePreferred'] : array() ), array( 'US', 'GB', 'RU' ), array_keys( $allowed ) );
		foreach ( $order as $iso ) {
			if ( isset( $allowed[ $iso ] ) && $allowed[ $iso ] === $code ) {
				return $iso;
			}
		}
		return '';
	}

	/**
	 * Split a typed or pasted number into country and national digits.
	 * "+971 50..." or "00971 50..." sets the country; one leading 0 (trunk prefix) is removed.
	 *
	 * @param array  $field  Field.
	 * @param string $cc     Chosen ISO code.
	 * @param string $number Typed number.
	 * @return array iso, digits, bad (true when characters other than digits and + ( ) - . / space were typed)
	 */
	public static function split( $field, $cc, $number ) {
		$number = trim( (string) $number );
		$iso    = strtoupper( trim( (string) $cc ) );
		$bad    = '' !== $number && ! preg_match( '/^\+?[0-9\s().\-\/]+$/', $number );
		$digits = preg_replace( '/\D/', '', $number );
		$intl   = '+' === substr( $number, 0, 1 ) || ( '00' === substr( $digits, 0, 2 ) && strlen( $digits ) > 6 );
		if ( $intl ) {
			if ( '+' !== substr( $number, 0, 1 ) ) {
				$digits = substr( $digits, 2 );
			}
			$found = '';
			for ( $len = 4; $len >= 1; $len-- ) {
				$code = substr( $digits, 0, $len );
				$c    = self::country_for_code( $field, $code );
				if ( '' !== $c ) {
					// A shared code like +1 keeps the chosen country when it uses the same code.
					$dial  = self::dial_codes();
					$found = isset( $dial[ $iso ] ) && $dial[ $iso ] === $code ? $iso : $c;
					break;
				}
			}
			if ( '' !== $found ) {
				$dial   = self::dial_codes();
				$iso    = $found;
				$digits = (string) substr( $digits, strlen( $dial[ $found ] ) );
			}
		}
		$digits = preg_replace( '/^0+/', '', $digits );
		return array(
			'iso'    => $iso,
			'digits' => (string) $digits,
			'bad'    => $bad,
		);
	}

	/**
	 * Parse a stored or default value ("+971 501234567", "0501234567") into iso + digits.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return array iso, number
	 */
	protected function parse( $field, $value ) {
		if ( is_array( $value ) ) {
			return array(
				'iso'    => isset( $value['cc'] ) ? strtoupper( (string) $value['cc'] ) : self::default_country( $field ),
				'number' => isset( $value['number'] ) ? (string) $value['number'] : '',
			);
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return array(
				'iso'    => self::default_country( $field ),
				'number' => '',
			);
		}
		$s = self::split( $field, self::default_country( $field ), $value );
		return array(
			'iso'    => '' !== $s['iso'] ? $s['iso'] : self::default_country( $field ),
			'number' => $s['digits'],
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Label points at the number box.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function label_for( $field ) {
		return $this->dom_id( $field );
	}

	/**
	 * Dropdown + number.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$p         = $this->parse( $field, $value );
		$allowed   = self::allowed( $field );
		$preferred = array_values( array_filter( self::iso_list( $this->opt( $field, 'phonePreferred', array() ) ), static function ( $iso ) use ( $allowed ) {
			return isset( $allowed[ $iso ] );
		} ) );
		$selected  = isset( $allowed[ $p['iso'] ] ) ? $p['iso'] : self::default_country( $field );
		$names     = array();
		foreach ( self::countries() as $c ) {
			$names[ $c['iso'] ] = $c;
		}
		$option = static function ( $iso, $sel ) use ( $names, $allowed ) {
			$c = isset( $names[ $iso ] ) ? $names[ $iso ] : array(
				'name' => $iso,
				'flag' => '',
			);
			return '<option value="' . esc_attr( $iso ) . '" data-dial="' . esc_attr( $allowed[ $iso ] ) . '" data-name="' . esc_attr( $c['name'] ) . '" title="' . esc_attr( $c['name'] ) . '"' . ( $sel ? ' selected' : '' ) . '>' . esc_html( trim( $c['flag'] . ' +' . $allowed[ $iso ] ) ) . '</option>';
		};
		$opts = '';
		$done = false;
		if ( $preferred && count( $allowed ) > count( $preferred ) ) {
			$opts .= '<optgroup label="' . esc_attr__( 'Preferred', 'sabdah-contact-form' ) . '">';
			foreach ( $preferred as $iso ) {
				$sel   = ! $done && $iso === $selected;
				$done  = $done || $sel;
				$opts .= $option( $iso, $sel );
			}
			$opts .= '</optgroup><optgroup label="' . esc_attr__( 'All countries', 'sabdah-contact-form' ) . '">';
		}
		foreach ( self::countries() as $c ) {
			if ( isset( $allowed[ $c['iso'] ] ) ) {
				$sel   = ! $done && $c['iso'] === $selected;
				$done  = $done || $sel;
				$opts .= $option( $c['iso'], $sel );
			}
		}
		if ( $preferred && count( $allowed ) > count( $preferred ) ) {
			$opts .= '</optgroup>';
		}
		$cc = $this->control_attrs(
			$field,
			'cc',
			array(
				'name'             => $this->input_name( $field ) . '_cc',
				'class'            => 'sabdah-input sabdah-phone__select',
				'aria-label'       => __( 'Country code', 'sabdah-contact-form' ),
				'autocomplete'     => 'tel-country-code',
				'aria-required'    => null,
				'aria-describedby' => null,
			)
		);
		$ph = (string) $this->opt( $field, 'placeholder', '' );
		$a  = $this->control_attrs(
			$field,
			'',
			array(
				'type'         => 'tel',
				'inputmode'    => 'tel',
				'autocomplete' => 'tel-national',
				'value'        => $p['number'],
				'class'        => 'sabdah-input sabdah-phone__input',
				'placeholder'  => '' !== $ph ? $ph : __( 'Phone number', 'sabdah-contact-form' ),
				'maxlength'    => '24',
			)
		);
		$auto = 'auto' === strtolower( (string) $this->opt( $field, 'phoneCountry', 'AE' ) );
		$data = array(
			'default'   => self::default_country( $field ),
			'auto'      => $auto,
			'preferred' => $preferred,
			'only'      => self::iso_list( $this->opt( $field, 'phoneOnly', array() ) ),
		);
		return '<div class="sabdah-phone ' . esc_attr( $this->size_class( $field ) ) . '" data-sabdah-phone="' . esc_attr( wp_json_encode( $data ) ) . '">'
			. '<div class="sabdah-phone__cc"><select' . $this->attrs( $cc ) . '>' . $opts . '</select></div>'
			. '<div class="sabdah-phone__number"><input' . $this->attrs( $a ) . ' /></div></div>';
	}

	/*
	 * ------------------------------------------------------------------
	 * Values.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Submitted value: array( cc, number ).
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array
	 */
	public function get_value_submission( $field, $form ) {
		$n  = $this->post( $this->input_name( $field ) );
		$cc = $this->post( $this->input_name( $field ) . '_cc' );
		return array(
			'cc'     => is_scalar( $cc ) && '' !== (string) $cc ? strtoupper( (string) $cc ) : self::default_country( $field ),
			'number' => is_scalar( $n ) ? (string) $n : '',
		);
	}

	/**
	 * Empty when the number is empty.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		$p = $this->parse( $field, $value );
		return '' === trim( $p['number'] );
	}

	/**
	 * Number rules.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$p       = $this->parse( $field, $value );
		$s       = is_array( $value ) ? self::split( $field, $p['iso'], $p['number'] ) : array(
			'iso'    => $p['iso'],
			'digits' => $p['number'],
			'bad'    => false,
		);
		$allowed = self::allowed( $field );
		if ( ! isset( $allowed[ $s['iso'] ] ) ) {
			return __( 'Please choose a valid country code.', 'sabdah-contact-form' );
		}
		$len = strlen( $s['digits'] );
		if ( $s['bad'] || $len < 4 || $len > 14 || $len + strlen( $allowed[ $s['iso'] ] ) > 15 ) {
			return $this->error_or( $field, __( 'Please enter a valid phone number.', 'sabdah-contact-form' ) );
		}
		return '';
	}

	/**
	 * Store '+971 501234567'.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		if ( $this->is_value_empty( $field, $value ) ) {
			return '';
		}
		$p    = $this->parse( $field, $value );
		$s    = is_array( $value ) ? self::split( $field, $p['iso'], $p['number'] ) : array(
			'iso'    => $p['iso'],
			'digits' => $p['number'],
		);
		$dial = self::dial_codes();
		if ( '' === $s['digits'] || ! isset( $dial[ $s['iso'] ] ) ) {
			return '';
		}
		return '+' . $dial[ $s['iso'] ] . ' ' . $s['digits'];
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
