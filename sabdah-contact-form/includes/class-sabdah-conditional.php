<?php
/**
 * Conditional logic on the server: decides which fields, pages and buttons are shown.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Conditional logic.
 */
class Sabdah_Conditional {

	/**
	 * Hidden state cache for one evaluation run, keyed by form id and a hash of the values.
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * Fields being checked right now (stops loops when two fields depend on each other).
	 *
	 * @var array
	 */
	private static $stack = array();

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Does a logic block have rules.
	 *
	 * @param mixed $logic Logic array or null.
	 * @return bool
	 */
	public static function has_rules( $logic ) {
		return is_array( $logic ) && ! empty( $logic['rules'] ) && is_array( $logic['rules'] );
	}

	/**
	 * Is the logic met (true means "the action applies": show for show, hide for hide is NOT reversed here).
	 * Returns true when the rules match (all or any). No rules: true.
	 *
	 * @param array|null $logic  Logic: actionType, logicType, rules.
	 * @param array      $form   Form.
	 * @param array      $values Values keyed by field id ('4') or input id ('1.3').
	 * @return bool
	 */
	public static function is_met( $logic, $form, $values ) {
		if ( ! self::has_rules( $logic ) ) {
			return true;
		}
		$flat  = self::flatten( $values );
		$any   = isset( $logic['logicType'] ) && 'any' === $logic['logicType'];
		$count = 0;
		$match = 0;
		foreach ( $logic['rules'] as $rule ) {
			if ( ! is_array( $rule ) || ! isset( $rule['fieldId'] ) || '' === (string) $rule['fieldId'] ) {
				continue;
			}
			++$count;
			if ( self::rule_matches( $rule, $form, $flat, $values ) ) {
				++$match;
				if ( $any ) {
					return true;
				}
			} elseif ( ! $any ) {
				return false;
			}
		}
		if ( 0 === $count ) {
			return true;
		}
		return $any ? $match > 0 : $match === $count;
	}

	/**
	 * Should the thing with this logic be shown.
	 *
	 * @param array|null $logic  Logic.
	 * @param array      $form   Form.
	 * @param array      $values Values.
	 * @return bool
	 */
	public static function is_shown( $logic, $form, $values ) {
		if ( ! self::has_rules( $logic ) ) {
			return true;
		}
		$met  = self::is_met( $logic, $form, $values );
		$hide = isset( $logic['actionType'] ) && 'hide' === $logic['actionType'];
		return $hide ? ! $met : $met;
	}

	/**
	 * Is a field hidden: by its own logic, by its section's logic or by its page's logic.
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return bool
	 */
	public static function field_hidden( $field, $form, $values ) {
		if ( ! is_array( $field ) || ! isset( $field['id'] ) ) {
			return false;
		}
		$key = ( isset( $form['id'] ) ? (int) $form['id'] : 0 ) . ':' . md5( (string) wp_json_encode( $values ) ) . ':' . (int) $field['id'];
		if ( isset( self::$memo[ $key ] ) ) {
			return self::$memo[ $key ];
		}
		$fid = (int) $field['id'];
		if ( isset( self::$stack[ $fid ] ) ) {
			return false; // A loop: treat as shown.
		}
		self::$stack[ $fid ] = true;

		$hidden = false;
		if ( isset( $field['conditionalLogic'] ) && ! self::is_shown( $field['conditionalLogic'], $form, $values ) ) {
			$hidden = true;
		}
		if ( ! $hidden ) {
			$parents = self::parents( $field, $form );
			foreach ( $parents as $parent ) {
				if ( isset( $parent['conditionalLogic'] ) && self::field_hidden( $parent, $form, $values ) ) {
					$hidden = true;
					break;
				}
			}
		}
		unset( self::$stack[ $fid ] );
		if ( count( self::$memo ) > 2000 ) {
			self::$memo = array();
		}
		self::$memo[ $key ] = $hidden;
		return $hidden;
	}

	/**
	 * Is a page (1-based) hidden by its page field's logic. Page 1 is never hidden.
	 *
	 * @param int   $page   Page number.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return bool
	 */
	public static function page_hidden( $page, $form, $values ) {
		$page = (int) $page;
		if ( $page <= 1 ) {
			return false;
		}
		$n = 1;
		foreach ( (array) $form['fields'] as $f ) {
			if ( isset( $f['type'] ) && 'page' === $f['type'] ) {
				++$n;
				if ( $n === $page ) {
					return self::field_hidden( $f, $form, $values );
				}
			}
		}
		return false;
	}

	/**
	 * The page field and section field that hold a field (only those that come before it).
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array List of fields.
	 */
	private static function parents( $field, $form ) {
		$page    = null;
		$section = null;
		foreach ( (array) $form['fields'] as $f ) {
			if ( ! isset( $f['id'] ) ) {
				continue;
			}
			if ( (int) $f['id'] === (int) $field['id'] ) {
				break;
			}
			$type = isset( $f['type'] ) ? $f['type'] : '';
			if ( 'page' === $type ) {
				$page    = $f;
				$section = null;
			} elseif ( 'section' === $type ) {
				$section = $f;
			}
		}
		$type = isset( $field['type'] ) ? $field['type'] : '';
		$out  = array();
		if ( $page && 'page' !== $type ) {
			$out[] = $page;
		}
		if ( $section && ! in_array( $type, array( 'page', 'section' ), true ) ) {
			$out[] = $section;
		}
		return $out;
	}

	/**
	 * Flatten values: arrays keyed by input id ('1.3') become top keys.
	 *
	 * @param array $values Values.
	 * @return array
	 */
	public static function flatten( $values ) {
		$flat = array();
		foreach ( (array) $values as $k => $v ) {
			$k = (string) $k;
			if ( is_array( $v ) ) {
				$keyed = false;
				foreach ( $v as $sk => $sv ) {
					if ( preg_match( '/^\d+\.\d+$/', (string) $sk ) ) {
						$flat[ (string) $sk ] = $sv;
						$keyed                = true;
					}
				}
				if ( ! $keyed ) {
					$flat[ $k ] = $v;
				}
			} else {
				$flat[ $k ] = $v;
			}
		}
		return $flat;
	}

	/**
	 * The value a rule looks at. A hidden field counts as empty.
	 *
	 * @param string $field_id Rule field id ('4' or '1.3').
	 * @param array  $form     Form.
	 * @param array  $flat     Flat values.
	 * @param array  $values   Values as given (for hidden checks).
	 * @return string|array
	 */
	private static function rule_value( $field_id, $form, $flat, $values ) {
		$field_id = (string) $field_id;
		$field    = Sabdah_Forms::field( $form, $field_id );
		if ( $field && self::field_hidden( $field, $form, $values ) ) {
			return '';
		}
		if ( array_key_exists( $field_id, $flat ) ) {
			$v = $flat[ $field_id ];
			if ( is_string( $v ) && '' !== $v && '[' === $v[0] ) {
				$d = json_decode( $v, true );
				if ( is_array( $d ) ) {
					return $d;
				}
			}
			return $v;
		}
		if ( false === strpos( $field_id, '.' ) ) {
			// Checkbox style: collect the sub inputs.
			$list = array();
			foreach ( $flat as $k => $v ) {
				if ( 0 === strpos( (string) $k, $field_id . '.' ) && '' !== (string) ( is_array( $v ) ? implode( '', $v ) : $v ) ) {
					$list[] = $v;
				}
			}
			if ( $list ) {
				return $list;
			}
		}
		return '';
	}

	/**
	 * Does one rule match.
	 *
	 * @param array $rule   Rule.
	 * @param array $form   Form.
	 * @param array $flat   Flat values.
	 * @param array $values Values.
	 * @return bool
	 */
	private static function rule_matches( $rule, $form, $flat, $values ) {
		$op     = isset( $rule['operator'] ) ? (string) $rule['operator'] : 'is';
		$target = isset( $rule['value'] ) ? (string) $rule['value'] : '';
		$value  = self::rule_value( $rule['fieldId'], $form, $flat, $values );
		if ( is_array( $value ) ) {
			$list = array();
			array_walk_recursive(
				$value,
				static function ( $v ) use ( &$list ) {
					if ( '' !== (string) $v ) {
						$list[] = (string) $v;
					}
				}
			);
			if ( ! $list ) {
				return self::compare( '', $op, $target );
			}
			if ( 'isnot' === $op ) {
				foreach ( $list as $v ) {
					if ( ! self::compare( $v, 'isnot', $target ) ) {
						return false;
					}
				}
				return true;
			}
			foreach ( $list as $v ) {
				if ( self::compare( $v, $op, $target ) ) {
					return true;
				}
			}
			return false;
		}
		return self::compare( (string) $value, $op, $target );
	}

	/**
	 * Compare two values (text compares ignore case).
	 *
	 * @param string $value  Field value.
	 * @param string $op     Operator.
	 * @param string $target Rule value.
	 * @return bool
	 */
	public static function compare( $value, $op, $target ) {
		$a = self::lower( trim( (string) $value ) );
		$b = self::lower( trim( (string) $target ) );
		switch ( $op ) {
			case 'isnot':
				return $a !== $b;
			case '>':
			case '<':
				$x = self::number( $a );
				$y = self::number( $b );
				if ( null === $x || null === $y ) {
					return false;
				}
				return '>' === $op ? $x > $y : $x < $y;
			case 'contains':
				return '' !== $b && false !== strpos( $a, $b );
			case 'starts_with':
				return '' !== $b && 0 === strpos( $a, $b );
			case 'ends_with':
				return '' !== $b && strlen( $a ) >= strlen( $b ) && substr( $a, -strlen( $b ) ) === $b;
			case 'is':
			default:
				if ( $a === $b ) {
					return true;
				}
				$x = self::number( $a );
				$y = self::number( $b );
				return null !== $x && null !== $y && '' !== $a && '' !== $b && abs( $x - $y ) < 0.0000001;
		}
	}

	/**
	 * Lower case (multibyte safe).
	 *
	 * @param string $s Text.
	 * @return string
	 */
	private static function lower( $s ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
	}

	/**
	 * Read a number from text ("1,234.5", "1.234,5", "$12"). Null when not a number.
	 *
	 * @param string $s Text.
	 * @return float|null
	 */
	public static function number( $s ) {
		$s = preg_replace( '/[^0-9,.\-]/', '', (string) $s );
		if ( '' === $s || '-' === $s ) {
			return null;
		}
		$dot   = strrpos( $s, '.' );
		$comma = strrpos( $s, ',' );
		if ( false !== $dot && false !== $comma ) {
			if ( $comma > $dot ) {
				$s = str_replace( array( '.', ',' ), array( '', '.' ), $s );
			} else {
				$s = str_replace( ',', '', $s );
			}
		} elseif ( false !== $comma ) {
			// "1,5" is a decimal comma; "1,500" is a thousands comma.
			$s = preg_match( '/,\d{3}$/', $s ) && substr_count( $s, ',' ) >= 1 && strlen( $s ) > 4 ? str_replace( ',', '', $s ) : str_replace( ',', '.', $s );
		}
		return is_numeric( $s ) ? (float) $s : null;
	}
}
