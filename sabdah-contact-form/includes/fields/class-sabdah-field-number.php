<?php
/**
 * Number field, with range, number format and calculations.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Number.
 *
 * Stored value: a plain number with a dot for decimals ("1234.5").
 */
class Sabdah_Field_Number extends Sabdah_Field_Text {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'number';
		$this->group       = 'standard';
		$this->title       = __( 'Number', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-calculator';
		$this->description = __( 'A number, with an optional range or a calculation.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'number_format', 'range', 'calculation', 'error_message', 'placeholder', 'size', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'default_value', 'autocomplete', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'numberFormat'        => 'decimal_dot',
			'rangeMin'            => '',
			'rangeMax'            => '',
			'enableCalculation'   => 0,
			'calculationFormula'  => '',
			'calculationRounding' => '',
			'noDuplicates'        => 0,
		);
	}

	/**
	 * Is this a calculation.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	protected function is_calc( $field ) {
		return ! empty( $field['enableCalculation'] ) && '' !== trim( (string) $this->opt( $field, 'calculationFormula', '' ) );
	}

	/**
	 * Input type: number for dot decimals, text otherwise (commas cannot be typed in type=number).
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function html_type( $field ) {
		return 'decimal_dot' === $this->opt( $field, 'numberFormat', 'decimal_dot' ) && ! $this->is_calc( $field ) ? 'number' : 'text';
	}

	/**
	 * Range, format and calculation attributes.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function extra_attrs( $field ) {
		$fmt  = (string) $this->opt( $field, 'numberFormat', 'decimal_dot' );
		$min  = self::clean_number( $this->opt( $field, 'rangeMin', '' ), 'decimal_dot' );
		$max  = self::clean_number( $this->opt( $field, 'rangeMax', '' ), 'decimal_dot' );
		$num  = 'number' === $this->html_type( $field );
		$calc = $this->is_calc( $field );
		$a    = array(
			'inputmode'                 => $num ? null : 'decimal',
			'step'                      => $num ? 'any' : null,
			'min'                       => $num && false !== $min ? $min : null,
			'max'                       => $num && false !== $max ? $max : null,
			'data-sabdah-number-format' => $fmt,
			'data-sabdah-min'           => false !== $min ? $min : null,
			'data-sabdah-max'           => false !== $max ? $max : null,
		);
		if ( $calc ) {
			$a['readonly']                    = true;
			$a['data-sabdah-calc']            = (string) $field['calculationFormula'];
			$a['data-sabdah-calc-rounding']   = (string) $this->opt( $field, 'calculationRounding', '' );
			$a['aria-live']                   = 'polite';
		}
		return $a;
	}

	/**
	 * Input plus the range hint.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$field['inputMask'] = '';
		$field['maxLength'] = '';
		if ( is_scalar( $value ) && '' !== (string) $value && 'number' !== $this->html_type( $field ) ) {
			$clean = self::clean_number( $value, 'decimal_dot' );
			if ( false !== $clean && ! $this->is_calc( $field ) && preg_match( '/^-?\d+(\.\d+)?$/', (string) $value ) ) {
				$value = self::format_number( $clean, $this->opt( $field, 'numberFormat', 'decimal_dot' ), false );
			}
		}
		$html = parent::render_input( $field, $value, $form, $context );
		$hint = $this->range_message( $field );
		if ( '' !== $hint && ! $this->is_calc( $field ) ) {
			$html .= '<div class="sabdah-instruction">' . esc_html( $hint ) . '</div>';
		}
		return $html;
	}

	/**
	 * Range text, '' when there is no range.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function range_message( $field ) {
		$fmt = (string) $this->opt( $field, 'numberFormat', 'decimal_dot' );
		$min = self::clean_number( $this->opt( $field, 'rangeMin', '' ), 'decimal_dot' );
		$max = self::clean_number( $this->opt( $field, 'rangeMax', '' ), 'decimal_dot' );
		$fm  = false !== $min ? self::format_number( $min, $fmt, false ) : '';
		$fx  = false !== $max ? self::format_number( $max, $fmt, false ) : '';
		if ( false !== $min && false !== $max ) {
			/* translators: 1: smallest number, 2: biggest number. */
			return sprintf( __( 'Please enter a number from %1$s to %2$s.', 'sabdah-contact-form' ), $fm, $fx );
		}
		if ( false !== $min ) {
			/* translators: %s: smallest number. */
			return sprintf( __( 'Please enter a number greater than or equal to %s.', 'sabdah-contact-form' ), $fm );
		}
		if ( false !== $max ) {
			/* translators: %s: biggest number. */
			return sprintf( __( 'Please enter a number less than or equal to %s.', 'sabdah-contact-form' ), $fx );
		}
		return '';
	}

	/**
	 * Calculated fields compute their value from the other submitted values (never trust the browser).
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string
	 */
	public function get_value_submission( $field, $form ) {
		if ( $this->is_calc( $field ) ) {
			$values = array();
			foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $f ) {
				if ( isset( $f['id'] ) && (int) $f['id'] !== (int) $field['id'] && false !== strpos( (string) $field['calculationFormula'], ':' . (int) $f['id'] ) ) {
					$obj = Sabdah_Fields::of( $f );
					if ( $obj && $obj->has_input() ) {
						$raw = self::$depth < 5 ? self::nested( $obj, $f, $form ) : '';
						if ( is_array( $raw ) ) {
							foreach ( $raw as $k => $v ) {
								$values[ (string) $k ] = $v;
							}
							$values[ (string) (int) $f['id'] ] = implode( ',', array_filter( array_map( 'strval', array_filter( $raw, 'is_scalar' ) ), 'strlen' ) );
						} else {
							$values[ (string) (int) $f['id'] ] = $raw;
						}
					}
				}
			}
			$r = self::calculate( $field, $form, $values );
			return false === $r ? '' : (string) $r;
		}
		return parent::get_value_submission( $field, $form );
	}

	/**
	 * Nesting depth guard for calculations that use other calculations.
	 *
	 * @var int
	 */
	private static $depth = 0;

	/**
	 * Read another field's submitted value with a depth guard.
	 *
	 * @param Sabdah_Field $obj  Type.
	 * @param array        $f    Field.
	 * @param array        $form Form.
	 * @return mixed
	 */
	private static function nested( $obj, $f, $form ) {
		++self::$depth;
		$v = $obj->get_value_submission( $f, $form );
		--self::$depth;
		return $v;
	}

	/**
	 * Number and range checks.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$fmt = $this->is_calc( $field ) ? 'decimal_dot' : (string) $this->opt( $field, 'numberFormat', 'decimal_dot' );
		$n   = self::clean_number( $value, $fmt );
		if ( false === $n ) {
			return $this->error_or( $field, __( 'Please enter a valid number.', 'sabdah-contact-form' ) );
		}
		$min = self::clean_number( $this->opt( $field, 'rangeMin', '' ), 'decimal_dot' );
		$max = self::clean_number( $this->opt( $field, 'rangeMax', '' ), 'decimal_dot' );
		if ( ( false !== $min && (float) $n < (float) $min ) || ( false !== $max && (float) $n > (float) $max ) ) {
			return $this->error_or( $field, $this->range_message( $field ) );
		}
		return '';
	}

	/**
	 * Sanitize to a plain number string.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		$fmt = $this->is_calc( $field ) ? 'decimal_dot' : (string) $this->opt( $field, 'numberFormat', 'decimal_dot' );
		$n   = self::clean_number( $value, $fmt );
		return false === $n ? '' : $n;
	}

	/**
	 * Display in the field's number format.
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
		$n = self::clean_number( $v, 'decimal_dot' );
		$s = false === $n ? $v : self::format_number( $n, (string) $this->opt( $field, 'numberFormat', 'decimal_dot' ), true );
		return 'html' === $format ? esc_html( $s ) : $s;
	}

	/**
	 * CSV: the plain number.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return $this->entry_value( $field, $entry );
	}

	/**
	 * Turn typed text into a plain number string ("1234.5"), or false.
	 *
	 * @param mixed  $value  Value.
	 * @param string $format decimal_dot|decimal_comma|currency.
	 * @return string|false
	 */
	public static function clean_number( $value, $format = 'decimal_dot' ) {
		if ( ! is_scalar( $value ) ) {
			return false;
		}
		$v = trim( (string) $value );
		if ( '' === $v ) {
			return false;
		}
		$v = preg_replace( '/[\s\x{00A0}\x{202F}\']/u', '', $v );
		$v = preg_replace( '/\p{Sc}/u', '', $v ); // Currency symbols.
		if ( 'decimal_comma' === $format ) {
			$v = str_replace( '.', '', $v );
			$v = str_replace( ',', '.', $v );
		} else {
			$v = str_replace( ',', '', $v );
		}
		if ( ! preg_match( '/^[+-]?(\d+\.?\d*|\.\d+)$/', $v ) ) {
			return false;
		}
		$v = ltrim( $v, '+' );
		if ( false !== strpos( $v, '.' ) ) {
			$v = rtrim( rtrim( $v, '0' ), '.' );
		}
		if ( '' === $v || '-' === $v ) {
			$v = '0';
		}
		if ( '.' === substr( $v, 0, 1 ) ) {
			$v = '0' . $v;
		}
		if ( '-.' === substr( $v, 0, 2 ) ) {
			$v = '-0' . substr( $v, 1 );
		}
		return '-0' === $v ? '0' : $v;
	}

	/**
	 * Format a plain number for display.
	 *
	 * @param string $number   Plain number.
	 * @param string $format   decimal_dot|decimal_comma|currency.
	 * @param bool   $grouping Add thousands separators.
	 * @return string
	 */
	public static function format_number( $number, $format, $grouping = true ) {
		$number = (string) $number;
		$dec    = false !== strpos( $number, '.' ) ? strlen( substr( strrchr( $number, '.' ), 1 ) ) : 0;
		if ( 'currency' === $format ) {
			/**
			 * Currency symbol for number fields with the currency format.
			 *
			 * @param string $symbol Symbol.
			 */
			$symbol = apply_filters( 'sabdah_currency_symbol', '$' );
			$neg    = (float) $number < 0 ? '-' : '';
			return $neg . $symbol . number_format( abs( (float) $number ), 2, '.', $grouping ? ',' : '' );
		}
		if ( 'decimal_comma' === $format ) {
			return number_format( (float) $number, $dec, ',', $grouping ? '.' : '' );
		}
		return number_format( (float) $number, $dec, '.', $grouping ? ',' : '' );
	}

	/*
	 * ------------------------------------------------------------------
	 * Calculations: a tiny safe parser (no eval).
	 * ------------------------------------------------------------------
	 */

	/**
	 * Work out a calculation field's value.
	 *
	 * Tags like {Quantity:3} or {Price:4.2} in the formula are replaced with the numbers in
	 * $values (keyed by field id / input id, raw or stored values). Allowed: numbers, + - * / ( ).
	 *
	 * @param array $field  Number field with calculationFormula (and calculationRounding).
	 * @param array $form   Form (number formats of the fields used).
	 * @param array $values Key => value.
	 * @return float|false Result (rounded per calculationRounding), false when the formula is broken.
	 */
	public static function calculate( $field, $form, $values ) {
		$formula = isset( $field['calculationFormula'] ) ? (string) $field['calculationFormula'] : '';
		$formats = array();
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $f ) {
			if ( isset( $f['id'] ) ) {
				$formats[ (string) (int) $f['id'] ] = isset( $f['numberFormat'] ) ? (string) $f['numberFormat'] : 'decimal_dot';
			}
		}
		$expr = preg_replace_callback(
			'/\{[^{}]*?:(\d+(?:\.\d+)?)(?::[^{}]*)?\}/',
			static function ( $m ) use ( $values, $formats ) {
				$key = $m[1];
				$v   = isset( $values[ $key ] ) ? $values[ $key ] : '';
				if ( is_array( $v ) ) {
					$sum = 0.0;
					foreach ( $v as $x ) {
						$n    = self::clean_number( $x, 'decimal_dot' );
						$sum += false === $n ? 0 : (float) $n;
					}
					return '(' . self::plain( $sum ) . ')';
				}
				$fid = (string) (int) $key;
				$n   = self::clean_number( $v, isset( $formats[ $fid ] ) ? $formats[ $fid ] : 'decimal_dot' );
				if ( false === $n ) {
					$n = self::clean_number( $v, 'decimal_dot' );
				}
				return '(' . ( false === $n ? '0' : $n ) . ')';
			},
			$formula
		);
		$result = self::evaluate( $expr );
		if ( false === $result ) {
			return false;
		}
		$round = isset( $field['calculationRounding'] ) ? (string) $field['calculationRounding'] : '';
		if ( '' !== $round && is_numeric( $round ) ) {
			return round( $result, max( 0, min( 4, (int) $round ) ) );
		}
		return round( $result, 10 );
	}

	/**
	 * Float to plain string.
	 *
	 * @param float $n Number.
	 * @return string
	 */
	private static function plain( $n ) {
		$s = rtrim( rtrim( sprintf( '%.10F', $n ), '0' ), '.' );
		return '' === $s || '-0' === $s ? '0' : $s;
	}

	/**
	 * Evaluate an arithmetic expression: numbers, + - * / ( ), unary minus/plus.
	 * Division by zero gives 0. Returns false on anything else.
	 *
	 * @param string $expr Expression.
	 * @return float|false
	 */
	public static function evaluate( $expr ) {
		$tokens = self::tokenize( (string) $expr );
		if ( false === $tokens || ! $tokens ) {
			return false;
		}
		// Shunting-yard to postfix.
		$prec   = array(
			'+' => 1,
			'-' => 1,
			'*' => 2,
			'/' => 2,
			'u' => 3,
		);
		$out    = array();
		$ops    = array();
		$prev   = null;
		foreach ( $tokens as $t ) {
			if ( is_float( $t ) ) {
				$out[] = $t;
			} elseif ( '(' === $t ) {
				$ops[] = $t;
			} elseif ( ')' === $t ) {
				while ( $ops && '(' !== end( $ops ) ) {
					$out[] = array_pop( $ops );
				}
				if ( ! $ops ) {
					return false;
				}
				array_pop( $ops );
			} else {
				$unary = ( null === $prev || ( is_string( $prev ) && ')' !== $prev ) );
				if ( $unary ) {
					if ( '+' === $t ) {
						$prev = $t;
						continue;
					}
					if ( '-' !== $t ) {
						return false;
					}
					$t = 'u';
				}
				while ( $ops ) {
					$top = end( $ops );
					if ( '(' === $top ) {
						break;
					}
					// Left-associative binary ops; unary minus is right-associative.
					if ( ( 'u' !== $t && $prec[ $top ] >= $prec[ $t ] ) || ( 'u' === $t && $prec[ $top ] > $prec[ $t ] ) ) {
						$out[] = array_pop( $ops );
					} else {
						break;
					}
				}
				$ops[] = $t;
			}
			$prev = $t;
		}
		while ( $ops ) {
			$op = array_pop( $ops );
			if ( '(' === $op ) {
				return false;
			}
			$out[] = $op;
		}
		// Run the postfix.
		$stack = array();
		foreach ( $out as $t ) {
			if ( is_float( $t ) ) {
				$stack[] = $t;
				continue;
			}
			if ( 'u' === $t ) {
				if ( ! $stack ) {
					return false;
				}
				$stack[] = - array_pop( $stack );
				continue;
			}
			if ( count( $stack ) < 2 ) {
				return false;
			}
			$b = array_pop( $stack );
			$a = array_pop( $stack );
			switch ( $t ) {
				case '+':
					$stack[] = $a + $b;
					break;
				case '-':
					$stack[] = $a - $b;
					break;
				case '*':
					$stack[] = $a * $b;
					break;
				default:
					$stack[] = 0.0 === (float) $b ? 0.0 : $a / $b;
			}
		}
		if ( 1 !== count( $stack ) || ! is_finite( $stack[0] ) ) {
			return false;
		}
		return (float) $stack[0];
	}

	/**
	 * Split into tokens: floats and the strings + - * / ( ).
	 *
	 * @param string $expr Expression.
	 * @return array|false
	 */
	private static function tokenize( $expr ) {
		$tokens = array();
		$len    = strlen( $expr );
		$i      = 0;
		while ( $i < $len ) {
			$c = $expr[ $i ];
			if ( ctype_space( $c ) ) {
				++$i;
				continue;
			}
			if ( ctype_digit( $c ) || '.' === $c ) {
				$j = $i;
				while ( $j < $len && ( ctype_digit( $expr[ $j ] ) || '.' === $expr[ $j ] ) ) {
					++$j;
				}
				$num = substr( $expr, $i, $j - $i );
				if ( substr_count( $num, '.' ) > 1 || '.' === $num ) {
					return false;
				}
				$tokens[] = (float) $num;
				$i        = $j;
				continue;
			}
			if ( false !== strpos( '+-*/()', $c ) ) {
				$tokens[] = $c;
				++$i;
				continue;
			}
			return false;
		}
		return $tokens;
	}
}
