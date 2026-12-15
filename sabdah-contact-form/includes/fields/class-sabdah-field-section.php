<?php
/**
 * Section break.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Section: a title and description that start a group of fields. Stores nothing.
 */
class Sabdah_Field_Section extends Sabdah_Field_Html {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'section';
		$this->group       = 'standard';
		$this->title       = __( 'Section', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-minus';
		$this->description = __( 'A heading with a line, to split the form into parts.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'css_class', 'conditional_logic' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array( 'label' => __( 'Section Break', 'sabdah-contact-form' ) );
	}

	/**
	 * Section block (always full width).
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context front|editor.
	 * @param string $error   Not used.
	 * @param array  $args    Not used.
	 * @return string
	 */
	public function field_html( $field, $value, $form, $context = 'front', $error = '', $args = array() ) {
		$field   = (array) $field;
		$editor  = 'editor' === $context;
		$form_id = isset( $form['id'] ) ? (int) $form['id'] : 0;
		$fid     = isset( $field['id'] ) ? (int) $field['id'] : 0;
		$classes = array( 'sabdah-field', 'sabdah-field--section', 'sabdah-section', 'sabdah-span-12' );
		if ( $editor ) {
			$classes[] = 'sabdah-field--editor';
		}
		foreach ( preg_split( '/\s+/', (string) $this->opt( $field, 'cssClass', '' ) ) as $c ) {
			if ( '' !== $c ) {
				$classes[] = sanitize_html_class( $c );
			}
		}
		$wrap  = array(
			'class'         => implode( ' ', $classes ),
			'id'            => ( $editor ? 'sabdah_ed_field_' : 'sabdah_field_' . $form_id . '_' ) . $fid,
			'data-field-id' => $fid,
			'data-type'     => 'section',
		);
		$logic = $this->opt( $field, 'conditionalLogic', null );
		if ( ! $editor && is_array( $logic ) && ! empty( $logic['rules'] ) ) {
			$wrap['data-sabdah-logic'] = wp_json_encode( $logic );
		}
		$html = '<div' . $this->attrs( $wrap ) . '><h3 class="sabdah-section__title">' . $this->label_html( $field ) . '</h3>';
		$desc = (string) $this->opt( $field, 'description', '' );
		if ( '' !== trim( $desc ) ) {
			$html .= '<div class="sabdah-field-description sabdah-section__description">' . wp_kses_post( $desc ) . '</div>';
		}
		$html .= '</div>';
		return apply_filters( 'sabdah_field_html', $html, $field, $value, $form, $context );
	}

	/**
	 * Not used (field_html is overridden).
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		return '';
	}
}
