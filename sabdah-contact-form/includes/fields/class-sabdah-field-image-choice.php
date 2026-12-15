<?php
/**
 * Image Choice field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Image Choice: radio cards ('multiple' => 0) or checkbox cards ('multiple' => 1) with images.
 * One choice: stored as a string. Several: stored as a JSON array of values under the field id.
 */
class Sabdah_Field_Image_Choice extends Sabdah_Field_Radio {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'image_choice';
		$this->group       = 'advanced';
		$this->title       = __( 'Image Choice', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-format-image';
		$this->description = __( 'Choices shown as pictures. The visitor picks one or several.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'choices', 'image_choices', 'multiple', 'required', 'error_message', 'choice_columns', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'visibility', 'prepopulate', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'choices'              => self::default_choices(),
			'enableChoiceValue'    => 0,
			'multiple'             => 0,
			'imageChoiceStyle'     => 'square',
			'imageChoiceShowLabel' => 1,
			'choiceColumns'        => 'inline',
		);
	}

	/**
	 * Several choices allowed.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	protected function multiple( $field ) {
		return ! empty( $field['multiple'] );
	}

	/**
	 * No "Other".
	 *
	 * @param array  $field Field.
	 * @param string $v     Value.
	 * @return bool
	 */
	protected function other_allowed( $field, $v ) {
		return false;
	}

	/**
	 * Every picked value must be a choice.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		$list    = $this->multiple( $field ) ? $this->to_list( $value ) : array( is_scalar( $value ) ? (string) $value : '' );
		$allowed = $this->choice_values( $field );
		foreach ( $list as $v ) {
			if ( ! in_array( (string) $v, $allowed, true ) ) {
				return __( 'Please select a valid choice.', 'sabdah-contact-form' );
			}
		}
		return '';
	}

	/**
	 * Cards.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$multi    = $this->multiple( $field );
		$selected = null === $value ? null : ( $multi ? $this->to_list( $value ) : ( is_scalar( $value ) && '' !== (string) $value ? array( (string) $value ) : array() ) );
		$style    = (string) $this->opt( $field, 'imageChoiceStyle', 'square' );
		$style    = in_array( $style, array( 'square', 'circle', 'natural' ), true ) ? $style : 'square';
		$show     = (bool) $this->opt( $field, 'imageChoiceShowLabel', 1 );
		$items    = '';
		$i        = 0;
		foreach ( $this->choices( $field ) as $c ) {
			++$i;
			$a = $this->control_attrs(
				$field,
				(string) $i,
				array(
					'name'          => $this->input_name( $field ),
					'type'          => $multi ? 'checkbox' : 'radio',
					'value'         => $c['value'],
					'class'         => 'sabdah-choice__input sabdah-image-choice__input',
					'checked'       => $this->is_selected( $c, $selected ),
					'aria-required' => null,
				)
			);
			if ( $multi && isset( $a['name'] ) ) {
				$a['name'] .= '[]';
			}
			$img    = '' !== $c['imageUrl'] ? '<img src="' . esc_url( $c['imageUrl'] ) . '" alt="" loading="lazy" decoding="async" />' : '';
			$items .= '<div class="sabdah-choice sabdah-image-choice"><input' . $this->attrs( $a ) . ' /><label class="sabdah-choice__label sabdah-image-choice__label" for="' . esc_attr( $a['id'] ) . '">'
				. '<span class="sabdah-image-choice__image' . ( '' === $img ? ' sabdah-image-choice__image--empty' : '' ) . '">' . $img . '</span>'
				. '<span class="sabdah-image-choice__text' . ( $show ? '' : ' screen-reader-text' ) . '">' . esc_html( $c['text'] ) . '</span></label></div>';
		}
		$cls = 'sabdah-choices sabdah-image-choices sabdah-image-choices--' . $style . ' sabdah-choices--' . ( $multi ? 'checkbox' : 'radio' ) . ' ' . $this->columns_class( $field ) . ( $show ? '' : ' sabdah-image-choices--no-label' );
		return '<div class="' . esc_attr( $cls ) . '">' . $items . '</div>';
	}

	/**
	 * Submitted value: string, or list when multiple.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string|array
	 */
	public function get_value_submission( $field, $form ) {
		$v = $this->post( $this->input_name( $field ) );
		if ( $this->multiple( $field ) ) {
			return is_array( $v ) ? array_values( array_map( 'strval', array_filter( $v, 'is_scalar' ) ) ) : ( '' === (string) $v ? array() : array( (string) $v ) );
		}
		return is_scalar( $v ) ? (string) $v : '';
	}

	/**
	 * Sanitize: string, or JSON list when multiple.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		if ( $this->multiple( $field ) ) {
			$list = array_values( array_filter( array_map( 'sanitize_text_field', $this->to_list( $value ) ), 'strlen' ) );
			return $list ? (string) wp_json_encode( $list ) : '';
		}
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	/**
	 * No duplicate check when multiple.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return bool
	 */
	protected function is_duplicate( $field, $value, $form ) {
		return $this->multiple( $field ) ? false : parent::is_duplicate( $field, $value, $form );
	}

	/**
	 * Logic value: list when multiple.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function entry_values( $field, $entry ) {
		$v = $this->entry_value( $field, $entry );
		return array( (string) (int) $field['id'] => $this->multiple( $field ) ? $this->to_list( $v ) : $v );
	}

	/**
	 * Display choice texts.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		if ( ! $this->multiple( $field ) ) {
			return parent::display( $field, $entry, $format );
		}
		$texts = array();
		foreach ( $this->to_list( $v ) as $x ) {
			$texts[] = $this->choice_text( $field, $x );
		}
		if ( ! $texts ) {
			return '';
		}
		return 'html' === $format ? '<ul class="sabdah-value-list"><li>' . implode( '</li><li>', array_map( 'esc_html', $texts ) ) . '</li></ul>' : implode( ', ', $texts );
	}

	/**
	 * CSV.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		$v = $this->entry_value( $field, $entry );
		return $this->multiple( $field ) ? implode( ', ', $this->to_list( $v ) ) : $v;
	}
}
