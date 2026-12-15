<?php
/**
 * Page break.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page: starts a new page of the form. The front end (form renderer) draws the page navigation;
 * this type only gives defaults, settings and an editor marker. Stores nothing.
 */
class Sabdah_Field_Page extends Sabdah_Field_Html {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'page';
		$this->group       = 'standard';
		$this->title       = __( 'Page', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-media-default';
		$this->description = __( 'Split the form into pages with Next and Previous buttons.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'next_button', 'previous_button', 'css_class', 'conditional_logic' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'label'          => '',
			'nextButton'     => array(
				'type'             => 'text',
				'text'             => __( 'Next', 'sabdah-contact-form' ),
				'imageUrl'         => '',
				'conditionalLogic' => null,
			),
			'previousButton' => array(
				'type'     => 'text',
				'text'     => __( 'Previous', 'sabdah-contact-form' ),
				'imageUrl' => '',
			),
		);
	}

	/**
	 * Button settings with defaults.
	 *
	 * @param array  $field Page field.
	 * @param string $which next|previous.
	 * @return array type, text, imageUrl, conditionalLogic
	 */
	public static function button( $field, $which = 'next' ) {
		$key = 'next' === $which ? 'nextButton' : 'previousButton';
		$d   = array(
			'type'             => 'text',
			'text'             => 'next' === $which ? __( 'Next', 'sabdah-contact-form' ) : __( 'Previous', 'sabdah-contact-form' ),
			'imageUrl'         => '',
			'conditionalLogic' => null,
		);
		$b   = isset( $field[ $key ] ) && is_array( $field[ $key ] ) ? $field[ $key ] + $d : $d;
		if ( '' === trim( (string) $b['text'] ) ) {
			$b['text'] = $d['text'];
		}
		return $b;
	}

	/**
	 * Front: nothing (the renderer makes the page). Editor: a page break marker.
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
		if ( 'editor' !== $context ) {
			return '';
		}
		$fid  = isset( $field['id'] ) ? (int) $field['id'] : 0;
		$next = self::button( $field, 'next' );
		$prev = self::button( $field, 'previous' );
		$html = '<div class="sabdah-field sabdah-field--page sabdah-page-break sabdah-span-12 sabdah-field--editor" id="sabdah_ed_field_' . $fid . '" data-field-id="' . $fid . '" data-type="page">'
			. '<span class="sabdah-page-break__button sabdah-page-break__button--prev">' . esc_html( $prev['text'] ) . '</span>'
			. '<span class="sabdah-page-break__label">' . esc_html__( 'Page Break', 'sabdah-contact-form' ) . '</span>'
			. '<span class="sabdah-page-break__button sabdah-page-break__button--next">' . esc_html( $next['text'] ) . '</span>'
			. '</div>';
		return apply_filters( 'sabdah_field_html', $html, $field, $value, $form, $context );
	}

	/**
	 * No inputs.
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
