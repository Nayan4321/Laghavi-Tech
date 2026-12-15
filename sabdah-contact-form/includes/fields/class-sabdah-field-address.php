<?php
/**
 * Address field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Address: 1.1 street, 1.2 line 2, 1.3 city, 1.4 state / province, 1.5 ZIP / postal code, 1.6 country.
 * Types: international (country list), us (state list, country fixed), canadian (province list, country fixed).
 */
class Sabdah_Field_Address extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'address';
		$this->group       = 'advanced';
		$this->title       = __( 'Address', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-location';
		$this->description = __( 'A postal address with street, city, state, ZIP code and country.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'address_type', 'sub_labels', 'max_length', 'default_country', 'required', 'error_message', 'input_placeholders', 'css_class', 'label_placement', 'description_placement', 'sub_label_placement', 'admin_label', 'default_input_values', 'autocomplete', 'visibility', 'prepopulate', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		$inputs = array();
		foreach ( $this->default_inputs( 0, 'international' ) as $in ) {
			$inputs[] = array(
				'id'       => $in['id'],
				'label'    => $in['label'],
				'isHidden' => 0,
			);
		}
		return array(
			'addressType'    => 'international',
			'defaultCountry' => '',
			'defaultState'   => '',
			'inputs'         => $inputs,
		);
	}

	/**
	 * Address types: key => label, state label, zip label, states list, fixed country.
	 *
	 * @return array
	 */
	public static function address_types() {
		return array(
			'international' => array(
				'label'   => __( 'International', 'sabdah-contact-form' ),
				'state'   => __( 'State / Province / Region', 'sabdah-contact-form' ),
				'zip'     => __( 'ZIP / Postal Code', 'sabdah-contact-form' ),
				'states'  => array(),
				'country' => '',
			),
			'us'            => array(
				'label'   => __( 'United States', 'sabdah-contact-form' ),
				'state'   => __( 'State', 'sabdah-contact-form' ),
				'zip'     => __( 'ZIP Code', 'sabdah-contact-form' ),
				'states'  => self::us_states(),
				'country' => self::country_name( 'US' ),
			),
			'canadian'      => array(
				'label'   => __( 'Canadian', 'sabdah-contact-form' ),
				'state'   => __( 'Province', 'sabdah-contact-form' ),
				'zip'     => __( 'Postal Code', 'sabdah-contact-form' ),
				'states'  => self::canadian_provinces(),
				'country' => self::country_name( 'CA' ),
			),
		);
	}

	/**
	 * Current address type.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function address_type( $field ) {
		$t   = self::address_types();
		$key = (string) $this->opt( $field, 'addressType', 'international' );
		$key = isset( $t[ $key ] ) ? $key : 'international';
		return $t[ $key ] + array( 'key' => $key );
	}

	/**
	 * Default sub inputs.
	 *
	 * @param int    $fid  Field id.
	 * @param string $type Address type key.
	 * @return array
	 */
	protected function default_inputs( $fid, $type ) {
		$t = self::address_types();
		$t = isset( $t[ $type ] ) ? $t[ $type ] : $t['international'];
		return array(
			array(
				'id'           => $fid . '.1',
				'key'          => 'street',
				'label'        => __( 'Street Address', 'sabdah-contact-form' ),
				'autocomplete' => 'address-line1',
			),
			array(
				'id'           => $fid . '.2',
				'key'          => 'street2',
				'label'        => __( 'Address Line 2', 'sabdah-contact-form' ),
				'autocomplete' => 'address-line2',
			),
			array(
				'id'           => $fid . '.3',
				'key'          => 'city',
				'label'        => __( 'City', 'sabdah-contact-form' ),
				'autocomplete' => 'address-level2',
			),
			array(
				'id'           => $fid . '.4',
				'key'          => 'state',
				'label'        => $t['state'],
				'autocomplete' => 'address-level1',
			),
			array(
				'id'           => $fid . '.5',
				'key'          => 'zip',
				'label'        => $t['zip'],
				'autocomplete' => 'postal-code',
			),
			array(
				'id'           => $fid . '.6',
				'key'          => 'country',
				'label'        => __( 'Country', 'sabdah-contact-form' ),
				'autocomplete' => 'country-name',
			),
		);
	}

	/**
	 * Multi-input.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function is_multi_input( $field ) {
		return true;
	}

	/**
	 * Sub inputs (country is hidden and fixed for us / canadian types).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		$type     = $this->address_type( $field );
		$defaults = $this->default_inputs( (int) $field['id'], $type['key'] );
		$out      = $this->merge_inputs( $field, $defaults );
		foreach ( $out as $i => $in ) {
			$out[ $i ]['key'] = $defaults[ $i ]['key'];
			if ( '' === (string) $in['autocomplete'] ) {
				$out[ $i ]['autocomplete'] = $defaults[ $i ]['autocomplete'];
			}
			if ( 'country' === $defaults[ $i ]['key'] && '' !== $type['country'] ) {
				$out[ $i ]['isHidden'] = 1;
				$out[ $i ]['fixed']    = $type['country'];
			}
		}
		return $out;
	}

	/**
	 * Default country and state.
	 *
	 * @param array $field Field.
	 * @param array $value Value keyed by input id.
	 * @return array
	 */
	protected function initial_multi( $field, $value ) {
		$fid  = (int) $field['id'];
		$type = $this->address_type( $field );
		if ( empty( $value[ $fid . '.6' ] ) ) {
			$value[ $fid . '.6' ] = '' !== $type['country'] ? $type['country'] : self::country_name( (string) $this->opt( $field, 'defaultCountry', '' ) );
		}
		if ( empty( $value[ $fid . '.4' ] ) && '' !== (string) $this->opt( $field, 'defaultState', '' ) ) {
			$value[ $fid . '.4' ] = self::state_name( (string) $field['defaultState'], $type['states'] );
		}
		return $value;
	}

	/**
	 * Editor preview gets the defaults too.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function editor_value( $field ) {
		return $this->initial_multi( $field, parent::editor_value( $field ) );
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
		$value = is_array( $value ) ? $value : array();
		$type  = $this->address_type( $field );
		$html  = '';
		foreach ( $this->inputs( $field ) as $in ) {
			if ( ! empty( $in['isHidden'] ) ) {
				continue;
			}
			$sub  = $this->sub_number( $in['id'] );
			$v    = isset( $value[ $in['id'] ] ) ? (string) $value[ $in['id'] ] : '';
			$ph   = (string) $in['placeholder'];
			$req  = ! empty( $this->state['required'] ) && 'street2' !== $in['key'];
			$base = array(
				'autocomplete'  => $in['autocomplete'],
				'aria-required' => $req ? 'true' : null,
			);
			if ( 'country' === $in['key'] ) {
				$control = $this->select_html( $field, $sub, $base, self::countries(), $v, $ph );
			} elseif ( 'state' === $in['key'] && $type['states'] ) {
				$control = $this->select_html( $field, $sub, $base, $type['states'], $v, $ph );
			} else {
				$a       = $this->control_attrs(
					$field,
					$sub,
					$base + array(
						'type'        => 'text',
						'value'       => $v,
						'placeholder' => '' !== $ph ? $ph : null,
						'maxlength'   => ! empty( $in['maxLength'] ) ? (int) $in['maxLength'] : null,
					)
				);
				$control = '<input' . $this->attrs( $a ) . ' />';
			}
			$html .= $this->sub_html( $field, $in['key'], $control, $in['label'], $this->dom_id( $field, $sub ) );
		}
		return '<div class="sabdah-complex sabdah-address sabdah-address--' . esc_attr( $type['key'] ) . '">' . $html . '</div>';
	}

	/**
	 * A select of names.
	 *
	 * @param array  $field Field.
	 * @param string $sub   Sub number.
	 * @param array  $base  Attributes.
	 * @param array  $list  Code => name.
	 * @param string $value Selected name.
	 * @param string $ph    Placeholder.
	 * @return string
	 */
	protected function select_html( $field, $sub, $base, $list, $value, $ph ) {
		$a    = $this->control_attrs( $field, $sub, $base + array( 'class' => 'sabdah-input sabdah-select' ) );
		$opts = '<option value="">' . esc_html( $ph ) . '</option>';
		$has  = false;
		foreach ( $list as $name ) {
			$sel   = (string) $name === $value;
			$has   = $has || $sel;
			$opts .= '<option value="' . esc_attr( $name ) . '"' . ( $sel ? ' selected' : '' ) . '>' . esc_html( $name ) . '</option>';
		}
		if ( ! $has && '' !== $value ) {
			$opts .= '<option value="' . esc_attr( $value ) . '" selected>' . esc_html( $value ) . '</option>';
		}
		return '<select' . $this->attrs( $a ) . '>' . $opts . '</select>';
	}

	/**
	 * Submitted value; the fixed country is added for us / canadian types.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array
	 */
	public function get_value_submission( $field, $form ) {
		$v = parent::get_value_submission( $field, $form );
		foreach ( $this->inputs( $field ) as $in ) {
			if ( ! empty( $in['fixed'] ) ) {
				$v[ $in['id'] ] = $in['fixed'];
			}
		}
		return $v;
	}

	/**
	 * Empty when all boxes except the country are empty.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		if ( ! is_array( $value ) ) {
			return '' === trim( (string) $value );
		}
		foreach ( $this->inputs( $field ) as $in ) {
			if ( 'country' !== $in['key'] && isset( $value[ $in['id'] ] ) && '' !== trim( (string) $value[ $in['id'] ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Required parts; country and state must come from the lists.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	public function validate( $field, $value, $form ) {
		$value = is_array( $value ) ? $value : array();
		if ( $this->is_value_empty( $field, $value ) ) {
			return $this->is_required( $field ) ? $this->required_message( $field ) : '';
		}
		$type    = $this->address_type( $field );
		$missing = array();
		$msg     = '';
		foreach ( $this->inputs( $field ) as $in ) {
			$v = isset( $value[ $in['id'] ] ) ? trim( (string) $value[ $in['id'] ] ) : '';
			if ( ! empty( $in['isHidden'] ) ) {
				continue;
			}
			if ( $this->is_required( $field ) && 'street2' !== $in['key'] && '' === $v ) {
				$missing[] = $in['label'];
			}
			if ( '' !== $v && '' === $msg && '' !== Sabdah_Fields::length_error( $in, $v ) ) {
				$msg = $in['label'] . ': ' . Sabdah_Fields::length_error( $in, $v );
			}
			if ( '' !== $v && 'country' === $in['key'] && ! in_array( $v, self::countries(), true ) ) {
				$msg = __( 'Please select a valid country.', 'sabdah-contact-form' );
			}
			if ( '' !== $v && 'state' === $in['key'] && $type['states'] && ! in_array( $v, $type['states'], true ) ) {
				$msg = __( 'Please select a valid choice.', 'sabdah-contact-form' );
			}
		}
		if ( $missing ) {
			/* translators: %s: list of box names. */
			$msg = $this->error_or( $field, sprintf( __( 'This field is required. Please fill in: %s.', 'sabdah-contact-form' ), implode( ', ', $missing ) ) );
		}
		return (string) apply_filters( 'sabdah_field_validation', $msg, $value, $field, $form );
	}

	/**
	 * Address lines.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	protected function lines( $field, $entry ) {
		$v    = $this->entry_value( $field, $entry );
		$fid  = (int) $field['id'];
		$get  = static function ( $n ) use ( $v, $fid ) {
			return isset( $v[ $fid . '.' . $n ] ) ? trim( (string) $v[ $fid . '.' . $n ] ) : '';
		};
		$city = trim( implode( ', ', array_filter( array( $get( 3 ), $get( 4 ) ), 'strlen' ) ) . ' ' . $get( 5 ) );
		$has  = '' !== $get( 1 ) . $get( 2 ) . $city;
		return $has ? array_values( array_filter( array( $get( 1 ), $get( 2 ), $city, $get( 6 ) ), 'strlen' ) ) : array();
	}

	/**
	 * Display: lines (html adds a map link).
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$lines = $this->lines( $field, $entry );
		if ( ! $lines ) {
			return '';
		}
		if ( 'html' !== $format ) {
			return implode( "\n", $lines );
		}
		$html = implode( '<br />', array_map( 'esc_html', $lines ) );
		/**
		 * Show a "Map" link under addresses in entry detail and emails.
		 *
		 * @param bool  $show  Show.
		 * @param array $field Field.
		 */
		if ( apply_filters( 'sabdah_address_map_link', true, $field ) ) {
			$url   = 'https://maps.google.com/maps?q=' . rawurlencode( implode( ', ', $lines ) );
			$html .= '<br /><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" class="sabdah-map-link">' . esc_html__( 'Map', 'sabdah-contact-form' ) . '</a>';
		}
		return $html;
	}

	/**
	 * CSV: one line.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return implode( ', ', $this->lines( $field, $entry ) );
	}

	/**
	 * Is the stored address empty.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return bool
	 */
	public function is_empty( $field, $entry ) {
		return ! $this->lines( $field, $entry );
	}

	/**
	 * CSV columns: combined plus each shown part (and the fixed country).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function export_columns( $field ) {
		$label = Sabdah_Fields::label( $field );
		$cols  = array( (string) (int) $field['id'] => $label );
		foreach ( $this->inputs( $field ) as $in ) {
			if ( empty( $in['isHidden'] ) || ! empty( $in['fixed'] ) ) {
				$cols[ (string) $in['id'] ] = $label . ' (' . $in['label'] . ')';
			}
		}
		return $cols;
	}

	/**
	 * Logic targets (country and state with their lists).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function conditional_choices( $field ) {
		$type  = $this->address_type( $field );
		$label = Sabdah_Fields::label( $field );
		$out   = array();
		foreach ( $this->inputs( $field ) as $in ) {
			if ( ! empty( $in['isHidden'] ) ) {
				continue;
			}
			$list = array();
			if ( 'country' === $in['key'] ) {
				$list = self::countries();
			} elseif ( 'state' === $in['key'] ) {
				$list = $type['states'];
			}
			$out[] = array(
				'key'     => (string) $in['id'],
				'label'   => $label . ' (' . $in['label'] . ')',
				'choices' => $this->simple_choices( array_values( $list ) ),
			);
		}
		return $out;
	}

	/**
	 * Name of a country from its ISO code or name ('' when unknown).
	 *
	 * @param string $code Code or name.
	 * @return string
	 */
	public static function country_name( $code ) {
		$list = self::countries();
		$up   = strtoupper( (string) $code );
		if ( isset( $list[ $up ] ) ) {
			return $list[ $up ];
		}
		return in_array( (string) $code, $list, true ) ? (string) $code : '';
	}

	/**
	 * Name of a state from its code or name.
	 *
	 * @param string $code Code or name.
	 * @param array  $list Code => name (empty = free text).
	 * @return string
	 */
	public static function state_name( $code, $list ) {
		if ( ! $list ) {
			return (string) $code;
		}
		$up = strtoupper( (string) $code );
		if ( isset( $list[ $up ] ) ) {
			return $list[ $up ];
		}
		return in_array( (string) $code, $list, true ) ? (string) $code : '';
	}

	/**
	 * All countries: ISO 3166-1 alpha-2 code => translated name, sorted by name.
	 *
	 * @return array
	 */
	public static function countries() {
		static $cache = array();
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : '';
		if ( isset( $cache[ $locale ] ) ) {
			return $cache[ $locale ];
		}
		$list = array(
			'AF' => __( 'Afghanistan', 'sabdah-contact-form' ),
			'AX' => __( 'Åland Islands', 'sabdah-contact-form' ),
			'AL' => __( 'Albania', 'sabdah-contact-form' ),
			'DZ' => __( 'Algeria', 'sabdah-contact-form' ),
			'AS' => __( 'American Samoa', 'sabdah-contact-form' ),
			'AD' => __( 'Andorra', 'sabdah-contact-form' ),
			'AO' => __( 'Angola', 'sabdah-contact-form' ),
			'AI' => __( 'Anguilla', 'sabdah-contact-form' ),
			'AQ' => __( 'Antarctica', 'sabdah-contact-form' ),
			'AG' => __( 'Antigua and Barbuda', 'sabdah-contact-form' ),
			'AR' => __( 'Argentina', 'sabdah-contact-form' ),
			'AM' => __( 'Armenia', 'sabdah-contact-form' ),
			'AW' => __( 'Aruba', 'sabdah-contact-form' ),
			'AU' => __( 'Australia', 'sabdah-contact-form' ),
			'AT' => __( 'Austria', 'sabdah-contact-form' ),
			'AZ' => __( 'Azerbaijan', 'sabdah-contact-form' ),
			'BS' => __( 'Bahamas', 'sabdah-contact-form' ),
			'BH' => __( 'Bahrain', 'sabdah-contact-form' ),
			'BD' => __( 'Bangladesh', 'sabdah-contact-form' ),
			'BB' => __( 'Barbados', 'sabdah-contact-form' ),
			'BY' => __( 'Belarus', 'sabdah-contact-form' ),
			'BE' => __( 'Belgium', 'sabdah-contact-form' ),
			'BZ' => __( 'Belize', 'sabdah-contact-form' ),
			'BJ' => __( 'Benin', 'sabdah-contact-form' ),
			'BM' => __( 'Bermuda', 'sabdah-contact-form' ),
			'BT' => __( 'Bhutan', 'sabdah-contact-form' ),
			'BO' => __( 'Bolivia', 'sabdah-contact-form' ),
			'BQ' => __( 'Bonaire, Sint Eustatius and Saba', 'sabdah-contact-form' ),
			'BA' => __( 'Bosnia and Herzegovina', 'sabdah-contact-form' ),
			'BW' => __( 'Botswana', 'sabdah-contact-form' ),
			'BV' => __( 'Bouvet Island', 'sabdah-contact-form' ),
			'BR' => __( 'Brazil', 'sabdah-contact-form' ),
			'IO' => __( 'British Indian Ocean Territory', 'sabdah-contact-form' ),
			'BN' => __( 'Brunei Darussalam', 'sabdah-contact-form' ),
			'BG' => __( 'Bulgaria', 'sabdah-contact-form' ),
			'BF' => __( 'Burkina Faso', 'sabdah-contact-form' ),
			'BI' => __( 'Burundi', 'sabdah-contact-form' ),
			'CV' => __( 'Cabo Verde', 'sabdah-contact-form' ),
			'KH' => __( 'Cambodia', 'sabdah-contact-form' ),
			'CM' => __( 'Cameroon', 'sabdah-contact-form' ),
			'CA' => __( 'Canada', 'sabdah-contact-form' ),
			'KY' => __( 'Cayman Islands', 'sabdah-contact-form' ),
			'CF' => __( 'Central African Republic', 'sabdah-contact-form' ),
			'TD' => __( 'Chad', 'sabdah-contact-form' ),
			'CL' => __( 'Chile', 'sabdah-contact-form' ),
			'CN' => __( 'China', 'sabdah-contact-form' ),
			'CX' => __( 'Christmas Island', 'sabdah-contact-form' ),
			'CC' => __( 'Cocos Islands', 'sabdah-contact-form' ),
			'CO' => __( 'Colombia', 'sabdah-contact-form' ),
			'KM' => __( 'Comoros', 'sabdah-contact-form' ),
			'CG' => __( 'Congo', 'sabdah-contact-form' ),
			'CD' => __( 'Congo, Democratic Republic of the', 'sabdah-contact-form' ),
			'CK' => __( 'Cook Islands', 'sabdah-contact-form' ),
			'CR' => __( 'Costa Rica', 'sabdah-contact-form' ),
			'CI' => __( 'Côte d\'Ivoire', 'sabdah-contact-form' ),
			'HR' => __( 'Croatia', 'sabdah-contact-form' ),
			'CU' => __( 'Cuba', 'sabdah-contact-form' ),
			'CW' => __( 'Curaçao', 'sabdah-contact-form' ),
			'CY' => __( 'Cyprus', 'sabdah-contact-form' ),
			'CZ' => __( 'Czechia', 'sabdah-contact-form' ),
			'DK' => __( 'Denmark', 'sabdah-contact-form' ),
			'DJ' => __( 'Djibouti', 'sabdah-contact-form' ),
			'DM' => __( 'Dominica', 'sabdah-contact-form' ),
			'DO' => __( 'Dominican Republic', 'sabdah-contact-form' ),
			'EC' => __( 'Ecuador', 'sabdah-contact-form' ),
			'EG' => __( 'Egypt', 'sabdah-contact-form' ),
			'SV' => __( 'El Salvador', 'sabdah-contact-form' ),
			'GQ' => __( 'Equatorial Guinea', 'sabdah-contact-form' ),
			'ER' => __( 'Eritrea', 'sabdah-contact-form' ),
			'EE' => __( 'Estonia', 'sabdah-contact-form' ),
			'SZ' => __( 'Eswatini', 'sabdah-contact-form' ),
			'ET' => __( 'Ethiopia', 'sabdah-contact-form' ),
			'FK' => __( 'Falkland Islands', 'sabdah-contact-form' ),
			'FO' => __( 'Faroe Islands', 'sabdah-contact-form' ),
			'FJ' => __( 'Fiji', 'sabdah-contact-form' ),
			'FI' => __( 'Finland', 'sabdah-contact-form' ),
			'FR' => __( 'France', 'sabdah-contact-form' ),
			'GF' => __( 'French Guiana', 'sabdah-contact-form' ),
			'PF' => __( 'French Polynesia', 'sabdah-contact-form' ),
			'TF' => __( 'French Southern Territories', 'sabdah-contact-form' ),
			'GA' => __( 'Gabon', 'sabdah-contact-form' ),
			'GM' => __( 'Gambia', 'sabdah-contact-form' ),
			'GE' => __( 'Georgia', 'sabdah-contact-form' ),
			'DE' => __( 'Germany', 'sabdah-contact-form' ),
			'GH' => __( 'Ghana', 'sabdah-contact-form' ),
			'GI' => __( 'Gibraltar', 'sabdah-contact-form' ),
			'GR' => __( 'Greece', 'sabdah-contact-form' ),
			'GL' => __( 'Greenland', 'sabdah-contact-form' ),
			'GD' => __( 'Grenada', 'sabdah-contact-form' ),
			'GP' => __( 'Guadeloupe', 'sabdah-contact-form' ),
			'GU' => __( 'Guam', 'sabdah-contact-form' ),
			'GT' => __( 'Guatemala', 'sabdah-contact-form' ),
			'GG' => __( 'Guernsey', 'sabdah-contact-form' ),
			'GN' => __( 'Guinea', 'sabdah-contact-form' ),
			'GW' => __( 'Guinea-Bissau', 'sabdah-contact-form' ),
			'GY' => __( 'Guyana', 'sabdah-contact-form' ),
			'HT' => __( 'Haiti', 'sabdah-contact-form' ),
			'HM' => __( 'Heard Island and McDonald Islands', 'sabdah-contact-form' ),
			'VA' => __( 'Holy See', 'sabdah-contact-form' ),
			'HN' => __( 'Honduras', 'sabdah-contact-form' ),
			'HK' => __( 'Hong Kong', 'sabdah-contact-form' ),
			'HU' => __( 'Hungary', 'sabdah-contact-form' ),
			'IS' => __( 'Iceland', 'sabdah-contact-form' ),
			'IN' => __( 'India', 'sabdah-contact-form' ),
			'ID' => __( 'Indonesia', 'sabdah-contact-form' ),
			'IR' => __( 'Iran', 'sabdah-contact-form' ),
			'IQ' => __( 'Iraq', 'sabdah-contact-form' ),
			'IE' => __( 'Ireland', 'sabdah-contact-form' ),
			'IM' => __( 'Isle of Man', 'sabdah-contact-form' ),
			'IL' => __( 'Israel', 'sabdah-contact-form' ),
			'IT' => __( 'Italy', 'sabdah-contact-form' ),
			'JM' => __( 'Jamaica', 'sabdah-contact-form' ),
			'JP' => __( 'Japan', 'sabdah-contact-form' ),
			'JE' => __( 'Jersey', 'sabdah-contact-form' ),
			'JO' => __( 'Jordan', 'sabdah-contact-form' ),
			'KZ' => __( 'Kazakhstan', 'sabdah-contact-form' ),
			'KE' => __( 'Kenya', 'sabdah-contact-form' ),
			'KI' => __( 'Kiribati', 'sabdah-contact-form' ),
			'KP' => __( 'Korea, North', 'sabdah-contact-form' ),
			'KR' => __( 'Korea, South', 'sabdah-contact-form' ),
			'XK' => __( 'Kosovo', 'sabdah-contact-form' ),
			'KW' => __( 'Kuwait', 'sabdah-contact-form' ),
			'KG' => __( 'Kyrgyzstan', 'sabdah-contact-form' ),
			'LA' => __( 'Laos', 'sabdah-contact-form' ),
			'LV' => __( 'Latvia', 'sabdah-contact-form' ),
			'LB' => __( 'Lebanon', 'sabdah-contact-form' ),
			'LS' => __( 'Lesotho', 'sabdah-contact-form' ),
			'LR' => __( 'Liberia', 'sabdah-contact-form' ),
			'LY' => __( 'Libya', 'sabdah-contact-form' ),
			'LI' => __( 'Liechtenstein', 'sabdah-contact-form' ),
			'LT' => __( 'Lithuania', 'sabdah-contact-form' ),
			'LU' => __( 'Luxembourg', 'sabdah-contact-form' ),
			'MO' => __( 'Macao', 'sabdah-contact-form' ),
			'MG' => __( 'Madagascar', 'sabdah-contact-form' ),
			'MW' => __( 'Malawi', 'sabdah-contact-form' ),
			'MY' => __( 'Malaysia', 'sabdah-contact-form' ),
			'MV' => __( 'Maldives', 'sabdah-contact-form' ),
			'ML' => __( 'Mali', 'sabdah-contact-form' ),
			'MT' => __( 'Malta', 'sabdah-contact-form' ),
			'MH' => __( 'Marshall Islands', 'sabdah-contact-form' ),
			'MQ' => __( 'Martinique', 'sabdah-contact-form' ),
			'MR' => __( 'Mauritania', 'sabdah-contact-form' ),
			'MU' => __( 'Mauritius', 'sabdah-contact-form' ),
			'YT' => __( 'Mayotte', 'sabdah-contact-form' ),
			'MX' => __( 'Mexico', 'sabdah-contact-form' ),
			'FM' => __( 'Micronesia', 'sabdah-contact-form' ),
			'MD' => __( 'Moldova', 'sabdah-contact-form' ),
			'MC' => __( 'Monaco', 'sabdah-contact-form' ),
			'MN' => __( 'Mongolia', 'sabdah-contact-form' ),
			'ME' => __( 'Montenegro', 'sabdah-contact-form' ),
			'MS' => __( 'Montserrat', 'sabdah-contact-form' ),
			'MA' => __( 'Morocco', 'sabdah-contact-form' ),
			'MZ' => __( 'Mozambique', 'sabdah-contact-form' ),
			'MM' => __( 'Myanmar', 'sabdah-contact-form' ),
			'NA' => __( 'Namibia', 'sabdah-contact-form' ),
			'NR' => __( 'Nauru', 'sabdah-contact-form' ),
			'NP' => __( 'Nepal', 'sabdah-contact-form' ),
			'NL' => __( 'Netherlands', 'sabdah-contact-form' ),
			'NC' => __( 'New Caledonia', 'sabdah-contact-form' ),
			'NZ' => __( 'New Zealand', 'sabdah-contact-form' ),
			'NI' => __( 'Nicaragua', 'sabdah-contact-form' ),
			'NE' => __( 'Niger', 'sabdah-contact-form' ),
			'NG' => __( 'Nigeria', 'sabdah-contact-form' ),
			'NU' => __( 'Niue', 'sabdah-contact-form' ),
			'NF' => __( 'Norfolk Island', 'sabdah-contact-form' ),
			'MK' => __( 'North Macedonia', 'sabdah-contact-form' ),
			'MP' => __( 'Northern Mariana Islands', 'sabdah-contact-form' ),
			'NO' => __( 'Norway', 'sabdah-contact-form' ),
			'OM' => __( 'Oman', 'sabdah-contact-form' ),
			'PK' => __( 'Pakistan', 'sabdah-contact-form' ),
			'PW' => __( 'Palau', 'sabdah-contact-form' ),
			'PS' => __( 'Palestine, State of', 'sabdah-contact-form' ),
			'PA' => __( 'Panama', 'sabdah-contact-form' ),
			'PG' => __( 'Papua New Guinea', 'sabdah-contact-form' ),
			'PY' => __( 'Paraguay', 'sabdah-contact-form' ),
			'PE' => __( 'Peru', 'sabdah-contact-form' ),
			'PH' => __( 'Philippines', 'sabdah-contact-form' ),
			'PN' => __( 'Pitcairn', 'sabdah-contact-form' ),
			'PL' => __( 'Poland', 'sabdah-contact-form' ),
			'PT' => __( 'Portugal', 'sabdah-contact-form' ),
			'PR' => __( 'Puerto Rico', 'sabdah-contact-form' ),
			'QA' => __( 'Qatar', 'sabdah-contact-form' ),
			'RE' => __( 'Réunion', 'sabdah-contact-form' ),
			'RO' => __( 'Romania', 'sabdah-contact-form' ),
			'RU' => __( 'Russian Federation', 'sabdah-contact-form' ),
			'RW' => __( 'Rwanda', 'sabdah-contact-form' ),
			'BL' => __( 'Saint Barthélemy', 'sabdah-contact-form' ),
			'SH' => __( 'Saint Helena, Ascension and Tristan da Cunha', 'sabdah-contact-form' ),
			'KN' => __( 'Saint Kitts and Nevis', 'sabdah-contact-form' ),
			'LC' => __( 'Saint Lucia', 'sabdah-contact-form' ),
			'MF' => __( 'Saint Martin', 'sabdah-contact-form' ),
			'PM' => __( 'Saint Pierre and Miquelon', 'sabdah-contact-form' ),
			'VC' => __( 'Saint Vincent and the Grenadines', 'sabdah-contact-form' ),
			'WS' => __( 'Samoa', 'sabdah-contact-form' ),
			'SM' => __( 'San Marino', 'sabdah-contact-form' ),
			'ST' => __( 'Sao Tome and Principe', 'sabdah-contact-form' ),
			'SA' => __( 'Saudi Arabia', 'sabdah-contact-form' ),
			'SN' => __( 'Senegal', 'sabdah-contact-form' ),
			'RS' => __( 'Serbia', 'sabdah-contact-form' ),
			'SC' => __( 'Seychelles', 'sabdah-contact-form' ),
			'SL' => __( 'Sierra Leone', 'sabdah-contact-form' ),
			'SG' => __( 'Singapore', 'sabdah-contact-form' ),
			'SX' => __( 'Sint Maarten', 'sabdah-contact-form' ),
			'SK' => __( 'Slovakia', 'sabdah-contact-form' ),
			'SI' => __( 'Slovenia', 'sabdah-contact-form' ),
			'SB' => __( 'Solomon Islands', 'sabdah-contact-form' ),
			'SO' => __( 'Somalia', 'sabdah-contact-form' ),
			'ZA' => __( 'South Africa', 'sabdah-contact-form' ),
			'GS' => __( 'South Georgia and the South Sandwich Islands', 'sabdah-contact-form' ),
			'SS' => __( 'South Sudan', 'sabdah-contact-form' ),
			'ES' => __( 'Spain', 'sabdah-contact-form' ),
			'LK' => __( 'Sri Lanka', 'sabdah-contact-form' ),
			'SD' => __( 'Sudan', 'sabdah-contact-form' ),
			'SR' => __( 'Suriname', 'sabdah-contact-form' ),
			'SJ' => __( 'Svalbard and Jan Mayen', 'sabdah-contact-form' ),
			'SE' => __( 'Sweden', 'sabdah-contact-form' ),
			'CH' => __( 'Switzerland', 'sabdah-contact-form' ),
			'SY' => __( 'Syria', 'sabdah-contact-form' ),
			'TW' => __( 'Taiwan', 'sabdah-contact-form' ),
			'TJ' => __( 'Tajikistan', 'sabdah-contact-form' ),
			'TZ' => __( 'Tanzania', 'sabdah-contact-form' ),
			'TH' => __( 'Thailand', 'sabdah-contact-form' ),
			'TL' => __( 'Timor-Leste', 'sabdah-contact-form' ),
			'TG' => __( 'Togo', 'sabdah-contact-form' ),
			'TK' => __( 'Tokelau', 'sabdah-contact-form' ),
			'TO' => __( 'Tonga', 'sabdah-contact-form' ),
			'TT' => __( 'Trinidad and Tobago', 'sabdah-contact-form' ),
			'TN' => __( 'Tunisia', 'sabdah-contact-form' ),
			'TR' => __( 'Türkiye', 'sabdah-contact-form' ),
			'TM' => __( 'Turkmenistan', 'sabdah-contact-form' ),
			'TC' => __( 'Turks and Caicos Islands', 'sabdah-contact-form' ),
			'TV' => __( 'Tuvalu', 'sabdah-contact-form' ),
			'UG' => __( 'Uganda', 'sabdah-contact-form' ),
			'UA' => __( 'Ukraine', 'sabdah-contact-form' ),
			'AE' => __( 'United Arab Emirates', 'sabdah-contact-form' ),
			'GB' => __( 'United Kingdom', 'sabdah-contact-form' ),
			'US' => __( 'United States', 'sabdah-contact-form' ),
			'UM' => __( 'United States Minor Outlying Islands', 'sabdah-contact-form' ),
			'UY' => __( 'Uruguay', 'sabdah-contact-form' ),
			'UZ' => __( 'Uzbekistan', 'sabdah-contact-form' ),
			'VU' => __( 'Vanuatu', 'sabdah-contact-form' ),
			'VE' => __( 'Venezuela', 'sabdah-contact-form' ),
			'VN' => __( 'Viet Nam', 'sabdah-contact-form' ),
			'VG' => __( 'Virgin Islands, British', 'sabdah-contact-form' ),
			'VI' => __( 'Virgin Islands, U.S.', 'sabdah-contact-form' ),
			'WF' => __( 'Wallis and Futuna', 'sabdah-contact-form' ),
			'EH' => __( 'Western Sahara', 'sabdah-contact-form' ),
			'YE' => __( 'Yemen', 'sabdah-contact-form' ),
			'ZM' => __( 'Zambia', 'sabdah-contact-form' ),
			'ZW' => __( 'Zimbabwe', 'sabdah-contact-form' ),
		);
		uasort(
			$list,
			static function ( $a, $b ) {
				return strcasecmp( remove_accents( $a ), remove_accents( $b ) );
			}
		);
		/**
		 * Filter the country list (code => name).
		 *
		 * @param array $list Countries.
		 */
		$cache[ $locale ] = (array) apply_filters( 'sabdah_countries', $list );
		return $cache[ $locale ];
	}

	/**
	 * US states and territories: code => name.
	 *
	 * @return array
	 */
	public static function us_states() {
		return (array) apply_filters(
			'sabdah_us_states',
			array(
				'AL' => __( 'Alabama', 'sabdah-contact-form' ),
				'AK' => __( 'Alaska', 'sabdah-contact-form' ),
				'AZ' => __( 'Arizona', 'sabdah-contact-form' ),
				'AR' => __( 'Arkansas', 'sabdah-contact-form' ),
				'CA' => __( 'California', 'sabdah-contact-form' ),
				'CO' => __( 'Colorado', 'sabdah-contact-form' ),
				'CT' => __( 'Connecticut', 'sabdah-contact-form' ),
				'DE' => __( 'Delaware', 'sabdah-contact-form' ),
				'DC' => __( 'District of Columbia', 'sabdah-contact-form' ),
				'FL' => __( 'Florida', 'sabdah-contact-form' ),
				'GA' => __( 'Georgia', 'sabdah-contact-form' ),
				'HI' => __( 'Hawaii', 'sabdah-contact-form' ),
				'ID' => __( 'Idaho', 'sabdah-contact-form' ),
				'IL' => __( 'Illinois', 'sabdah-contact-form' ),
				'IN' => __( 'Indiana', 'sabdah-contact-form' ),
				'IA' => __( 'Iowa', 'sabdah-contact-form' ),
				'KS' => __( 'Kansas', 'sabdah-contact-form' ),
				'KY' => __( 'Kentucky', 'sabdah-contact-form' ),
				'LA' => __( 'Louisiana', 'sabdah-contact-form' ),
				'ME' => __( 'Maine', 'sabdah-contact-form' ),
				'MD' => __( 'Maryland', 'sabdah-contact-form' ),
				'MA' => __( 'Massachusetts', 'sabdah-contact-form' ),
				'MI' => __( 'Michigan', 'sabdah-contact-form' ),
				'MN' => __( 'Minnesota', 'sabdah-contact-form' ),
				'MS' => __( 'Mississippi', 'sabdah-contact-form' ),
				'MO' => __( 'Missouri', 'sabdah-contact-form' ),
				'MT' => __( 'Montana', 'sabdah-contact-form' ),
				'NE' => __( 'Nebraska', 'sabdah-contact-form' ),
				'NV' => __( 'Nevada', 'sabdah-contact-form' ),
				'NH' => __( 'New Hampshire', 'sabdah-contact-form' ),
				'NJ' => __( 'New Jersey', 'sabdah-contact-form' ),
				'NM' => __( 'New Mexico', 'sabdah-contact-form' ),
				'NY' => __( 'New York', 'sabdah-contact-form' ),
				'NC' => __( 'North Carolina', 'sabdah-contact-form' ),
				'ND' => __( 'North Dakota', 'sabdah-contact-form' ),
				'OH' => __( 'Ohio', 'sabdah-contact-form' ),
				'OK' => __( 'Oklahoma', 'sabdah-contact-form' ),
				'OR' => __( 'Oregon', 'sabdah-contact-form' ),
				'PA' => __( 'Pennsylvania', 'sabdah-contact-form' ),
				'RI' => __( 'Rhode Island', 'sabdah-contact-form' ),
				'SC' => __( 'South Carolina', 'sabdah-contact-form' ),
				'SD' => __( 'South Dakota', 'sabdah-contact-form' ),
				'TN' => __( 'Tennessee', 'sabdah-contact-form' ),
				'TX' => __( 'Texas', 'sabdah-contact-form' ),
				'UT' => __( 'Utah', 'sabdah-contact-form' ),
				'VT' => __( 'Vermont', 'sabdah-contact-form' ),
				'VA' => __( 'Virginia', 'sabdah-contact-form' ),
				'WA' => __( 'Washington', 'sabdah-contact-form' ),
				'WV' => __( 'West Virginia', 'sabdah-contact-form' ),
				'WI' => __( 'Wisconsin', 'sabdah-contact-form' ),
				'WY' => __( 'Wyoming', 'sabdah-contact-form' ),
				'AS' => __( 'American Samoa', 'sabdah-contact-form' ),
				'GU' => __( 'Guam', 'sabdah-contact-form' ),
				'MP' => __( 'Northern Mariana Islands', 'sabdah-contact-form' ),
				'PR' => __( 'Puerto Rico', 'sabdah-contact-form' ),
				'UM' => __( 'United States Minor Outlying Islands', 'sabdah-contact-form' ),
				'VI' => __( 'U.S. Virgin Islands', 'sabdah-contact-form' ),
				'AA' => __( 'Armed Forces Americas', 'sabdah-contact-form' ),
				'AE' => __( 'Armed Forces Europe', 'sabdah-contact-form' ),
				'AP' => __( 'Armed Forces Pacific', 'sabdah-contact-form' ),
			)
		);
	}

	/**
	 * Canadian provinces and territories: code => name.
	 *
	 * @return array
	 */
	public static function canadian_provinces() {
		return (array) apply_filters(
			'sabdah_canadian_provinces',
			array(
				'AB' => __( 'Alberta', 'sabdah-contact-form' ),
				'BC' => __( 'British Columbia', 'sabdah-contact-form' ),
				'MB' => __( 'Manitoba', 'sabdah-contact-form' ),
				'NB' => __( 'New Brunswick', 'sabdah-contact-form' ),
				'NL' => __( 'Newfoundland and Labrador', 'sabdah-contact-form' ),
				'NT' => __( 'Northwest Territories', 'sabdah-contact-form' ),
				'NS' => __( 'Nova Scotia', 'sabdah-contact-form' ),
				'NU' => __( 'Nunavut', 'sabdah-contact-form' ),
				'ON' => __( 'Ontario', 'sabdah-contact-form' ),
				'PE' => __( 'Prince Edward Island', 'sabdah-contact-form' ),
				'QC' => __( 'Quebec', 'sabdah-contact-form' ),
				'SK' => __( 'Saskatchewan', 'sabdah-contact-form' ),
				'YT' => __( 'Yukon', 'sabdah-contact-form' ),
			)
		);
	}
}
