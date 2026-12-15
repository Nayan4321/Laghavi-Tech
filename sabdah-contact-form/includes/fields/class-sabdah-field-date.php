<?php
/**
 * Date field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Date. Input types: picker (native date input; browsers without it show a text box that accepts
 * the chosen format), field (month / day / year boxes) and dropdown (three selects).
 * Stored as Y-m-d. Shown in the chosen format.
 */
class Sabdah_Field_Date extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'date';
		$this->group       = 'advanced';
		$this->title       = __( 'Date', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-calendar-alt';
		$this->description = __( 'A date, picked from a calendar or typed in boxes.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'date_input_type', 'date_format', 'date_range', 'required', 'error_message', 'placeholder', 'input_placeholders', 'sub_labels', 'size', 'css_class', 'label_placement', 'description_placement', 'sub_label_placement', 'admin_label', 'default_value', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'dateType'     => 'picker',
			'dateFormat'   => 'mdy',
			'dateMin'      => '',
			'dateMax'      => '',
			'noDuplicates' => 0,
		);
	}

	/**
	 * Formats: key => PHP date format, placeholder text, part order, label.
	 *
	 * @return array
	 */
	public static function formats() {
		return array(
			'mdy'       => array( 'php' => 'm/d/Y', 'order' => array( 'm', 'd', 'y' ), 'label' => 'mm/dd/yyyy' ),
			'dmy'       => array( 'php' => 'd/m/Y', 'order' => array( 'd', 'm', 'y' ), 'label' => 'dd/mm/yyyy' ),
			'dmy_dash'  => array( 'php' => 'd-m-Y', 'order' => array( 'd', 'm', 'y' ), 'label' => 'dd-mm-yyyy' ),
			'dmy_dot'   => array( 'php' => 'd.m.Y', 'order' => array( 'd', 'm', 'y' ), 'label' => 'dd.mm.yyyy' ),
			'ymd'       => array( 'php' => 'Y/m/d', 'order' => array( 'y', 'm', 'd' ), 'label' => 'yyyy/mm/dd' ),
			'ymd_slash' => array( 'php' => 'Y/m/d', 'order' => array( 'y', 'm', 'd' ), 'label' => 'yyyy/mm/dd' ),
			'ymd_dash'  => array( 'php' => 'Y-m-d', 'order' => array( 'y', 'm', 'd' ), 'label' => 'yyyy-mm-dd' ),
			'ymd_dot'   => array( 'php' => 'Y.m.d', 'order' => array( 'y', 'm', 'd' ), 'label' => 'yyyy.mm.dd' ),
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
		$key = (string) $this->opt( $field, 'dateFormat', 'mdy' );
		return ( isset( $f[ $key ] ) ? $f[ $key ] : $f['mdy'] ) + array( 'key' => isset( $f[ $key ] ) ? $key : 'mdy' );
	}

	/**
	 * Input type.
	 *
	 * @param array $field Field.
	 * @return string picker|field|dropdown
	 */
	protected function date_type( $field ) {
		$t = (string) $this->opt( $field, 'dateType', 'picker' );
		return in_array( $t, array( 'picker', 'field', 'dropdown' ), true ) ? $t : 'picker';
	}

	/**
	 * Fieldset for three-part types.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function uses_fieldset( $field ) {
		return 'picker' !== $this->date_type( $field );
	}

	/**
	 * Sub-label placement class for three-part types.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function is_multi_input( $field ) {
		return false;
	}

	/**
	 * Part labels/placeholders for field and dropdown types (ids .1 month .2 day .3 year are only
	 * used for labels and placeholders; one Y-m-d value is stored).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		if ( 'picker' === $this->date_type( $field ) ) {
			return array();
		}
		$fid = (int) $field['id'];
		$out = $this->merge_inputs(
			$field,
			array(
				array(
					'id'    => $fid . '.1',
					'label' => __( 'Month', 'sabdah-contact-form' ),
				),
				array(
					'id'    => $fid . '.2',
					'label' => __( 'Day', 'sabdah-contact-form' ),
				),
				array(
					'id'    => $fid . '.3',
					'label' => __( 'Year', 'sabdah-contact-form' ),
				),
			)
		);
		$by  = array();
		foreach ( array( 'm', 'd', 'y' ) as $i => $k ) {
			$by[ $k ] = $out[ $i ];
		}
		return $by;
	}

	/**
	 * Parse any value (Y-m-d, the chosen format, or array m/d/y) to Y-m-d. '' when empty, false when invalid.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string|false
	 */
	public function to_ymd( $field, $value ) {
		if ( is_array( $value ) ) {
			$m = isset( $value['m'] ) ? trim( (string) $value['m'] ) : '';
			$d = isset( $value['d'] ) ? trim( (string) $value['d'] ) : '';
			$y = isset( $value['y'] ) ? trim( (string) $value['y'] ) : '';
			if ( '' === $m . $d . $y ) {
				return '';
			}
			if ( ! ctype_digit( $m ) || ! ctype_digit( $d ) || ! ctype_digit( $y ) || strlen( $y ) !== 4 ) {
				return false;
			}
			return checkdate( (int) $m, (int) $d, (int) $y ) ? sprintf( '%04d-%02d-%02d', $y, $m, $d ) : false;
		}
		$v = trim( (string) $value );
		if ( '' === $v ) {
			return '';
		}
		if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $v, $p ) ) {
			return checkdate( (int) $p[2], (int) $p[3], (int) $p[1] ) ? sprintf( '%04d-%02d-%02d', $p[1], $p[2], $p[3] ) : false;
		}
		$f = $this->format( $field );
		if ( ! preg_match( '/^(\d{1,4})\D(\d{1,2})\D(\d{1,4})$/', $v, $p ) ) {
			return false;
		}
		$parts = array_combine( $f['order'], array( $p[1], $p[2], $p[3] ) );
		return $this->to_ymd( $field, $parts );
	}

	/**
	 * Y-m-d to the chosen format.
	 *
	 * @param array  $field Field.
	 * @param string $ymd   Date.
	 * @return string
	 */
	public function format_date( $field, $ymd ) {
		$d = DateTime::createFromFormat( '!Y-m-d', (string) $ymd );
		if ( ! $d ) {
			return (string) $ymd;
		}
		$f = $this->format( $field );
		return $d->format( $f['php'] );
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
		$type = $this->date_type( $field );
		$f    = $this->format( $field );
		$ymd  = $this->to_ymd( $field, $value );
		$min  = $this->to_ymd( $field, $this->opt( $field, 'dateMin', '' ) );
		$max  = $this->to_ymd( $field, $this->opt( $field, 'dateMax', '' ) );
		if ( 'picker' === $type ) {
			$ph = (string) $this->opt( $field, 'placeholder', '' );
			$a  = $this->control_attrs(
				$field,
				'',
				array(
					'type'                    => 'date',
					'value'                   => $ymd ? $ymd : ( is_scalar( $value ) ? (string) $value : '' ),
					'class'                   => 'sabdah-input sabdah-date ' . $this->size_class( $field ),
					'placeholder'             => '' !== $ph ? $ph : $f['label'],
					'min'                     => $min ? $min : null,
					'max'                     => $max ? $max : null,
					'data-sabdah-date-format' => $f['key'],
					'pattern'                 => null,
					'autocomplete'            => 'off',
				)
			);
			return '<input' . $this->attrs( $a ) . ' />';
		}
		$parts = array(
			'm' => '',
			'd' => '',
			'y' => '',
		);
		if ( $ymd ) {
			list( $parts['y'], $parts['m'], $parts['d'] ) = explode( '-', $ymd );
		} elseif ( is_array( $value ) ) {
			foreach ( $parts as $k => $x ) {
				$parts[ $k ] = isset( $value[ $k ] ) ? (string) $value[ $k ] : '';
			}
		}
		$inputs = $this->inputs( $field );
		$html   = '';
		foreach ( $f['order'] as $k ) {
			$in  = $inputs[ $k ];
			$sub = $this->sub_number( $in['id'] );
			$a   = $this->control_attrs(
				$field,
				$sub,
				array(
					'name'  => $this->input_name( $field ) . '[' . $k . ']',
					'class' => 'sabdah-input sabdah-date__' . $k,
				)
			);
			if ( 'dropdown' === $type ) {
				$control = $this->part_select( $field, $k, $a, $parts[ $k ], $in['placeholder'], $min, $max );
			} else {
				$a['type']        = 'text';
				$a['inputmode']   = 'numeric';
				$a['maxlength']   = 'y' === $k ? '4' : '2';
				$a['value']       = $parts[ $k ];
				$a['placeholder'] = '' !== (string) $in['placeholder'] ? $in['placeholder'] : ( 'y' === $k ? 'yyyy' : ( 'm' === $k ? 'mm' : 'dd' ) );
				$a['autocomplete'] = 'off';
				$control          = '<input' . $this->attrs( $a ) . ' />';
			}
			$html .= $this->sub_html( $field, 'date-' . $k, $control, $in['label'], $a['id'] );
		}
		return '<div class="sabdah-complex sabdah-date-parts sabdah-date-parts--' . esc_attr( $type ) . '">' . $html . '</div>';
	}

	/**
	 * One select for month, day or year.
	 *
	 * @param array        $field Field.
	 * @param string       $k     m|d|y.
	 * @param array        $a     Attributes.
	 * @param string       $v     Selected.
	 * @param string       $ph    Placeholder.
	 * @param string|false $min   Min date.
	 * @param string|false $max   Max date.
	 * @return string
	 */
	protected function part_select( $field, $k, $a, $v, $ph, $min, $max ) {
		if ( 'm' === $k ) {
			$range = range( 1, 12 );
		} elseif ( 'd' === $k ) {
			$range = range( 1, 31 );
		} else {
			$now   = (int) current_time( 'Y' );
			$from  = $min ? (int) substr( $min, 0, 4 ) : 1920;
			$to    = $max ? (int) substr( $max, 0, 4 ) : $now + 1;
			$range = $to >= $from ? range( $to, $from ) : array();
		}
		$labels = array(
			'm' => __( 'Month', 'sabdah-contact-form' ),
			'd' => __( 'Day', 'sabdah-contact-form' ),
			'y' => __( 'Year', 'sabdah-contact-form' ),
		);
		$opts   = '<option value="">' . esc_html( '' !== (string) $ph ? $ph : $labels[ $k ] ) . '</option>';
		foreach ( $range as $n ) {
			$val   = 'y' === $k ? (string) $n : sprintf( '%02d', $n );
			$opts .= '<option value="' . esc_attr( $val ) . '"' . ( '' !== (string) $v && (int) $v === $n ? ' selected' : '' ) . '>' . esc_html( $val ) . '</option>';
		}
		return '<select' . $this->attrs( $a ) . '>' . $opts . '</select>';
	}

	/**
	 * Label target.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function label_for( $field ) {
		return $this->dom_id( $field );
	}

	/**
	 * Submitted value: string (picker) or array m/d/y.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string|array
	 */
	public function get_value_submission( $field, $form ) {
		$v = $this->post( $this->input_name( $field ) );
		if ( 'picker' === $this->date_type( $field ) ) {
			return is_scalar( $v ) ? (string) $v : '';
		}
		$out = array();
		foreach ( array( 'm', 'd', 'y' ) as $k ) {
			$out[ $k ] = is_array( $v ) && isset( $v[ $k ] ) && is_scalar( $v[ $k ] ) ? (string) $v[ $k ] : '';
		}
		return $out;
	}

	/**
	 * Valid date in range.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$ymd = $this->to_ymd( $field, $value );
		$f   = $this->format( $field );
		if ( ! $ymd ) {
			/* translators: %s: date format like mm/dd/yyyy. */
			return $this->error_or( $field, sprintf( __( 'Please enter a valid date in the format %s.', 'sabdah-contact-form' ), $f['label'] ) );
		}
		$min = $this->to_ymd( $field, $this->opt( $field, 'dateMin', '' ) );
		$max = $this->to_ymd( $field, $this->opt( $field, 'dateMax', '' ) );
		if ( $min && $ymd < $min ) {
			/* translators: %s: date. */
			return $this->error_or( $field, sprintf( __( 'Please enter a date on or after %s.', 'sabdah-contact-form' ), $this->format_date( $field, $min ) ) );
		}
		if ( $max && $ymd > $max ) {
			/* translators: %s: date. */
			return $this->error_or( $field, sprintf( __( 'Please enter a date on or before %s.', 'sabdah-contact-form' ), $this->format_date( $field, $max ) ) );
		}
		return '';
	}

	/**
	 * Store Y-m-d.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		$ymd = $this->to_ymd( $field, $value );
		return $ymd ? $ymd : '';
	}

	/**
	 * Initial value: defaults like "today" or "+7 days" are allowed too.
	 *
	 * @param array  $field Field.
	 * @param array  $form  Form.
	 * @param string $value Default.
	 * @return string
	 */
	protected function default_value( $field, $form, $value ) {
		$value = parent::default_value( $field, $form, $value );
		if ( '' !== $value && false === $this->to_ymd( $field, $value ) && preg_match( '/^(today|tomorrow|yesterday|[+-]\s*\d+\s*(day|days|week|weeks|month|months|year|years))$/i', trim( $value ) ) ) {
			$ts = strtotime( trim( $value ), current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Site-time base for a relative date.
			return $ts ? gmdate( 'Y-m-d', $ts ) : '';
		}
		return $value;
	}

	/**
	 * Display in the chosen format.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		$s = '' === $v ? '' : $this->format_date( $field, $v );
		return 'html' === $format ? esc_html( $s ) : $s;
	}
}
