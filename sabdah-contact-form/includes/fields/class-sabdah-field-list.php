<?php
/**
 * List field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * List: rows of one or more text columns, with add/remove row buttons (wired by the front script).
 * POST: input_{id}[] flat, row by row. Stored: JSON array of rows; with columns each row is an
 * object column text => value, otherwise a string.
 */
class Sabdah_Field_List extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'list';
		$this->group       = 'advanced';
		$this->title       = __( 'List', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-list-view';
		$this->description = __( 'Rows the visitor can add and remove, with one or more columns.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'list_columns', 'max_rows', 'required', 'error_message', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'visibility', 'prepopulate', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'enableColumns' => 0,
			'listColumns'   => array(
				array( 'text' => __( 'Column 1', 'sabdah-contact-form' ) ),
				array( 'text' => __( 'Column 2', 'sabdah-contact-form' ) ),
			),
			'maxRows'       => '',
		);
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
	 * Column titles ('' list = one column without header).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function columns( $field ) {
		if ( empty( $field['enableColumns'] ) ) {
			return array();
		}
		$out = array();
		foreach ( isset( $field['listColumns'] ) ? (array) $field['listColumns'] : array() as $i => $c ) {
			$t     = is_array( $c ) && isset( $c['text'] ) ? (string) $c['text'] : (string) $c;
			$out[] = '' !== trim( $t ) ? $t : sprintf( 'Column %d', $i + 1 );
		}
		return $out;
	}

	/**
	 * Max rows (0 = no limit).
	 *
	 * @param array $field Field.
	 * @return int
	 */
	protected function max_rows( $field ) {
		return max( 0, (int) $this->opt( $field, 'maxRows', 0 ) );
	}

	/**
	 * Rows from any value: flat list, list of rows, or JSON.
	 * Returns list of rows, each a list of cell strings (one per column, or one cell).
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return array
	 */
	public function rows( $field, $value ) {
		$cols = $this->columns( $field );
		$n    = max( 1, count( $cols ) );
		if ( is_string( $value ) ) {
			$d     = '' !== $value && '[' === substr( trim( $value ), 0, 1 ) ? json_decode( $value, true ) : null;
			$value = is_array( $d ) ? $d : ( '' === trim( $value ) ? array() : array( $value ) );
		}
		$value = is_array( $value ) ? array_values( $value ) : array();
		$rows  = array();
		$flat  = true;
		foreach ( $value as $v ) {
			if ( is_array( $v ) ) {
				$flat = false;
				break;
			}
		}
		if ( $flat ) {
			foreach ( array_chunk( array_map( 'strval', array_filter( $value, 'is_scalar' ) ), $n ) as $chunk ) {
				$rows[] = array_pad( $chunk, $n, '' );
			}
		} else {
			foreach ( $value as $v ) {
				if ( ! is_array( $v ) ) {
					$rows[] = array_pad( array( (string) $v ), $n, '' );
					continue;
				}
				$row = array();
				if ( $cols ) {
					foreach ( $cols as $i => $c ) {
						$row[] = isset( $v[ $c ] ) ? (string) $v[ $c ] : ( isset( $v[ $i ] ) && is_scalar( $v[ $i ] ) ? (string) $v[ $i ] : '' );
					}
				} else {
					$first = reset( $v );
					$row[] = is_scalar( $first ) ? (string) $first : '';
				}
				$rows[] = $row;
			}
		}
		return $rows;
	}

	/**
	 * Rows without the empty ones.
	 *
	 * @param array $rows Rows.
	 * @return array
	 */
	protected function filled( $rows ) {
		return array_values(
			array_filter(
				$rows,
				static function ( $r ) {
					return '' !== trim( implode( '', $r ) );
				}
			)
		);
	}

	/**
	 * Table.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$cols = $this->columns( $field );
		$n    = max( 1, count( $cols ) );
		$rows = $this->rows( $field, $value );
		if ( ! $rows ) {
			$rows = array( array_fill( 0, $n, '' ) );
		}
		$max  = $this->max_rows( $field );
		$fid  = (int) $field['id'];
		$html = '<table class="sabdah-list' . ( $cols ? ' sabdah-list--columns' : '' ) . '" data-sabdah-max-rows="' . esc_attr( (string) $max ) . '" data-field-id="' . esc_attr( (string) $fid ) . '">';
		if ( $cols ) {
			$html .= '<thead><tr>';
			foreach ( $cols as $c ) {
				$html .= '<th scope="col" class="sabdah-list__heading">' . esc_html( $c ) . '</th>';
			}
			$html .= '<td class="sabdah-list__heading sabdah-list__heading--actions"></td></tr></thead>';
		}
		$html .= '<tbody>';
		$label = wp_strip_all_tags( (string) $this->opt( $field, 'label', $this->title ) );
		foreach ( $rows as $r => $row ) {
			$html .= '<tr class="sabdah-list__row">';
			foreach ( $row as $c => $cell ) {
				$a     = $this->finish_attrs(
					array(
						'type'         => 'text',
						'name'         => $this->input_name( $field ) . '[]',
						'value'        => $cell,
						'class'        => 'sabdah-input sabdah-list__input',
						/* translators: 1: column or field name, 2: row number. */
						'aria-label'   => sprintf( __( '%1$s, row %2$d', 'sabdah-contact-form' ), $cols ? $cols[ $c ] : $label, $r + 1 ),
						'aria-invalid' => ! empty( $this->state['error'] ) ? 'true' : null,
					)
				);
				$html .= '<td class="sabdah-list__cell"><input' . $this->attrs( $a ) . ' /></td>';
			}
			$btn   = $this->is_editor() ? ' disabled tabindex="-1"' : '';
			$html .= '<td class="sabdah-list__actions">'
				. '<button type="button" class="sabdah-list__add" aria-label="' . esc_attr__( 'Add a row', 'sabdah-contact-form' ) . '"' . $btn . '><span aria-hidden="true">+</span></button>'
				. '<button type="button" class="sabdah-list__remove" aria-label="' . esc_attr__( 'Remove this row', 'sabdah-contact-form' ) . '"' . $btn . ( 1 === count( $rows ) ? ' hidden' : '' ) . '><span aria-hidden="true">&minus;</span></button>'
				. '</td></tr>';
		}
		$html .= '</tbody></table>';
		return $html;
	}

	/**
	 * Label has no single target.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function label_for( $field ) {
		return '';
	}

	/**
	 * Submitted flat list.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array
	 */
	public function get_value_submission( $field, $form ) {
		$v = $this->post( $this->input_name( $field ) );
		return is_array( $v ) ? array_values( array_map( 'strval', array_filter( $v, 'is_scalar' ) ) ) : array();
	}

	/**
	 * Empty when every cell is empty.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		return ! $this->filled( $this->rows( $field, $value ) );
	}

	/**
	 * Max rows.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$max = $this->max_rows( $field );
		if ( $max && count( $this->filled( $this->rows( $field, $value ) ) ) > $max ) {
			/* translators: %d: number of rows. */
			return sprintf( _n( 'Please add no more than %d row.', 'Please add no more than %d rows.', $max, 'sabdah-contact-form' ), $max );
		}
		return '';
	}

	/**
	 * JSON array of rows (objects keyed by column with columns).
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		$cols = $this->columns( $field );
		$out  = array();
		foreach ( $this->filled( $this->rows( $field, $value ) ) as $row ) {
			if ( $cols ) {
				$r = array();
				foreach ( $cols as $i => $c ) {
					$r[ sanitize_text_field( $c ) ] = sanitize_text_field( isset( $row[ $i ] ) ? $row[ $i ] : '' );
				}
				$out[] = $r;
			} else {
				$out[] = sanitize_text_field( $row[0] );
			}
		}
		return $out ? (string) wp_json_encode( $out ) : '';
	}

	/**
	 * Logic value: rows as text lines.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function entry_values( $field, $entry ) {
		$lines = array();
		foreach ( $this->filled( $this->rows( $field, $this->entry_value( $field, $entry ) ) ) as $row ) {
			$lines[] = implode( ', ', array_filter( $row, 'strlen' ) );
		}
		return array( (string) (int) $field['id'] => $lines );
	}

	/**
	 * Display: table (with columns) or list.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$rows = $this->filled( $this->rows( $field, $this->entry_value( $field, $entry ) ) );
		if ( ! $rows ) {
			return '';
		}
		$cols = $this->columns( $field );
		if ( 'html' !== $format ) {
			$lines = array();
			foreach ( $rows as $row ) {
				if ( $cols ) {
					$parts = array();
					foreach ( $cols as $i => $c ) {
						$parts[] = $c . ': ' . $row[ $i ];
					}
					$lines[] = implode( ', ', $parts );
				} else {
					$lines[] = $row[0];
				}
			}
			return implode( "\n", $lines );
		}
		if ( ! $cols ) {
			return '<ul class="sabdah-value-list"><li>' . implode( '</li><li>', array_map( 'esc_html', wp_list_pluck( $rows, 0 ) ) ) . '</li></ul>';
		}
		$html = '<table class="sabdah-value-table"><thead><tr>';
		foreach ( $cols as $c ) {
			$html .= '<th scope="col">' . esc_html( $c ) . '</th>';
		}
		$html .= '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr><td>' . implode( '</td><td>', array_map( 'esc_html', $row ) ) . '</td></tr>';
		}
		return $html . '</tbody></table>';
	}

	/**
	 * CSV: rows separated by " | ".
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return str_replace( "\n", ' | ', $this->display( $field, $entry, 'text' ) );
	}

	/**
	 * Prepopulated value: comma separated cells.
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return mixed
	 */
	public function initial_value( $field, $form, $values = array() ) {
		$v = parent::initial_value( $field, $form, $values );
		return is_string( $v ) && '' !== $v && '[' !== substr( $v, 0, 1 ) ? array_map( 'trim', explode( ',', $v ) ) : $v;
	}
}
