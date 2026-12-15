<?php
/**
 * Time field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Time: hour and minute boxes, plus AM/PM for the 12 hour format.
 * Stored as "hh:mm am" (12 hour) or "HH:mm" (24 hour).
 */
class Sabdah_Field_Time extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'time';
		$this->group       = 'advanced';
		$this->title       = __( 'Time', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-clock';
		$this->description = __( 'A time of day in hours and minutes.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'time_format', 'required', 'error_message', 'sub_labels', 'input_placeholders', 'css_class', 'label_placement', 'description_placement', 'sub_label_placement', 'admin_label', 'default_value', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'timeFormat'   => '12',
			'noDuplicates' => 0,
		);
	}

	/**
	 * 24 hour format.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	protected function is24( $field ) {
		return '24' === (string) $this->opt( $field, 'timeFormat', '12' );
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
	 * Part labels (.1 hours, .2 minutes, .3 AM/PM); one value is stored.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		$fid  = (int) $field['id'];
		$list = array(
			array(
				'id'    => $fid . '.1',
				'label' => __( 'HH', 'sabdah-contact-form' ),
			),
			array(
				'id'    => $fid . '.2',
				'label' => __( 'MM', 'sabdah-contact-form' ),
			),
		);
		if ( ! $this->is24( $field ) ) {
			$list[] = array(
				'id'    => $fid . '.3',
				'label' => __( 'AM/PM', 'sabdah-contact-form' ),
			);
		}
		return $this->merge_inputs( $field, $list );
	}

	/**
	 * Split any value into h, m, a. Accepts "9:30 pm", "21:30", arrays.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return array h, m, a (strings)
	 */
	protected function parts( $field, $value ) {
		if ( is_array( $value ) ) {
			return array(
				'h' => isset( $value['h'] ) ? trim( (string) $value['h'] ) : '',
				'm' => isset( $value['m'] ) ? trim( (string) $value['m'] ) : '',
				'a' => isset( $value['a'] ) ? strtolower( trim( (string) $value['a'] ) ) : '',
			);
		}
		$out = array(
			'h' => '',
			'm' => '',
			'a' => '',
		);
		if ( preg_match( '/^\s*(\d{1,2}):(\d{1,2})\s*([ap]\.?m\.?)?\s*$/i', (string) $value, $p ) ) {
			$out['h'] = $p[1];
			$out['m'] = $p[2];
			$out['a'] = isset( $p[3] ) ? str_replace( '.', '', strtolower( $p[3] ) ) : '';
			if ( $this->is24( $field ) && '' !== $out['a'] ) {
				$h        = (int) $out['h'] % 12 + ( 'pm' === $out['a'] ? 12 : 0 );
				$out['h'] = (string) $h;
				$out['a'] = '';
			} elseif ( ! $this->is24( $field ) && '' === $out['a'] && (int) $out['h'] <= 23 ) {
				$h        = (int) $out['h'];
				$out['a'] = $h >= 12 ? 'pm' : 'am';
				$out['h'] = (string) ( 0 === $h % 12 ? 12 : $h % 12 );
			}
		}
		return $out;
	}

	/**
	 * Normalized time string or false.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string|false
	 */
	public function to_time( $field, $value ) {
		$p = $this->parts( $field, $value );
		if ( ! ctype_digit( $p['h'] ) || ! ctype_digit( $p['m'] ) ) {
			return false;
		}
		$h = (int) $p['h'];
		$m = (int) $p['m'];
		if ( $m > 59 ) {
			return false;
		}
		if ( $this->is24( $field ) ) {
			return $h <= 23 ? sprintf( '%02d:%02d', $h, $m ) : false;
		}
		if ( $h < 1 || $h > 12 || ! in_array( $p['a'], array( 'am', 'pm' ), true ) ) {
			return false;
		}
		return sprintf( '%02d:%02d %s', $h, $m, $p['a'] );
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
		$p      = $this->parts( $field, $value );
		$inputs = $this->inputs( $field );
		$keys   = array( 'h', 'm', 'a' );
		$html   = '';
		foreach ( $inputs as $i => $in ) {
			$k   = $keys[ $i ];
			$sub = $this->sub_number( $in['id'] );
			$a   = $this->control_attrs(
				$field,
				$sub,
				array(
					'name'  => $this->input_name( $field ) . '[' . $k . ']',
					'class' => 'sabdah-input sabdah-time__' . ( 'a' === $k ? 'ampm' : ( 'h' === $k ? 'hour' : 'minute' ) ),
				)
			);
			if ( 'a' === $k ) {
				$opts = '';
				foreach ( array(
					'am' => __( 'AM', 'sabdah-contact-form' ),
					'pm' => __( 'PM', 'sabdah-contact-form' ),
				) as $val => $text ) {
					$opts .= '<option value="' . esc_attr( $val ) . '"' . ( $p['a'] === $val ? ' selected' : '' ) . '>' . esc_html( $text ) . '</option>';
				}
				$control = '<select' . $this->attrs( $a ) . '>' . $opts . '</select>';
			} else {
				$a['type']         = 'number';
				$a['min']          = 'h' === $k ? ( $this->is24( $field ) ? '0' : '1' ) : '0';
				$a['max']          = 'h' === $k ? ( $this->is24( $field ) ? '23' : '12' ) : '59';
				$a['step']         = '1';
				$a['value']        = '' === $p[ $k ] ? '' : ( 'm' === $k ? sprintf( '%02d', (int) $p[ $k ] ) : $p[ $k ] );
				$a['placeholder']  = '' !== (string) $in['placeholder'] ? $in['placeholder'] : ( 'h' === $k ? __( 'HH', 'sabdah-contact-form' ) : __( 'MM', 'sabdah-contact-form' ) );
				$a['autocomplete'] = 'off';
				$control           = '<input' . $this->attrs( $a ) . ' />';
				if ( 'h' === $k ) {
					$control .= '<span class="sabdah-time__sep" aria-hidden="true">:</span>';
				}
			}
			$html .= $this->sub_html( $field, 'time-' . $k, $control, $in['label'], $a['id'] );
		}
		return '<div class="sabdah-complex sabdah-time sabdah-time--' . ( $this->is24( $field ) ? '24' : '12' ) . '">' . $html . '</div>';
	}

	/**
	 * Submitted value: array h, m, a.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array
	 */
	public function get_value_submission( $field, $form ) {
		$v   = $this->post( $this->input_name( $field ) );
		$out = array();
		foreach ( array( 'h', 'm', 'a' ) as $k ) {
			$out[ $k ] = is_array( $v ) && isset( $v[ $k ] ) && is_scalar( $v[ $k ] ) ? (string) $v[ $k ] : '';
		}
		return $out;
	}

	/**
	 * Empty when hour and minute are empty (AM/PM alone does not count).
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		$p = $this->parts( $field, $value );
		return '' === $p['h'] . $p['m'];
	}

	/**
	 * Valid time.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		if ( false === $this->to_time( $field, $value ) ) {
			return $this->error_or( $field, __( 'Please enter a valid time.', 'sabdah-contact-form' ) );
		}
		return '';
	}

	/**
	 * Store the time string.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		$t = $this->to_time( $field, $value );
		return $t ? $t : '';
	}

	/**
	 * Stored value (the label points at the hour box).
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function label_for( $field ) {
		return $this->dom_id( $field, '1' );
	}
}
