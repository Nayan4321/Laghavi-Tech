<?php
/**
 * Form markup shared by the Form and Mailchimp Subscribe widgets.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renderer.
 */
class LGAEP_Forms_Render {

	/**
	 * Split fields into steps. Each Step field starts a new step; fields before the first Step belong to the first step.
	 *
	 * @param array $fields Fields.
	 * @return array List of steps: title, prev, next, fields.
	 */
	public static function steps( $fields ) {
		$steps   = array();
		$current = array(
			'title'  => '',
			'prev'   => '',
			'next'   => '',
			'fields' => array(),
			'marked' => false,
		);
		foreach ( $fields as $f ) {
			if ( 'step' === $f['type'] ) {
				if ( $current['fields'] || $current['marked'] ) {
					$steps[] = $current;
				}
				$current = array(
					'title'  => $f['label'],
					'prev'   => $f['prev'],
					'next'   => $f['next'],
					'fields' => array(),
					'marked' => true,
				);
				continue;
			}
			$current['fields'][] = $f;
		}
		if ( $current['fields'] || $current['marked'] || ! $steps ) {
			$steps[] = $current;
		}
		return $steps;
	}

	/**
	 * Whole form.
	 *
	 * @param array  $config Form config (see LGAEP_Forms::form_config()).
	 * @param string $form_id Widget ID.
	 * @param array  $o       Display options: show_labels, mark, button, progress, class, prev, next.
	 */
	public static function form( $config, $form_id, $o ) {
		$o        = wp_parse_args(
			$o,
			array(
				'show_labels' => true,
				'mark'        => true,
				'button'      => __( 'Send', 'laghavi-addons-pro-for-elementor' ),
				'progress'    => 'bar',
				'class'       => '',
				'prev'        => __( 'Back', 'laghavi-addons-pro-for-elementor' ),
				'next'        => __( 'Next', 'laghavi-addons-pro-for-elementor' ),
				'button_icon' => '',
			)
		);
		$uid      = 'lgaep-' . preg_replace( '/[^a-z0-9]/', '', strtolower( $form_id ) );
		$steps    = self::steps( $config['fields'] );
		$is_multi = count( $steps ) > 1;
		$data     = LGAEP_Forms::script_data( $config, $form_id );
		LGAEP_Forms::enqueue_captcha( $config['captcha'] );

		$cls    = 'lgaep-form' . ( $is_multi ? ' lgaep-form--steps' : '' ) . ( $o['show_labels'] ? '' : ' lgaep-form--no-labels' ) . ( $o['mark'] ? ' lgaep-form--mark' : '' ) . ( '' !== $o['class'] ? ' ' . $o['class'] : '' );
		$has_up = false;
		foreach ( $config['fields'] as $f ) {
			if ( 'upload' === $f['type'] ) {
				$has_up = true;
			}
		}
		echo '<form class="' . esc_attr( $cls ) . '" id="' . esc_attr( $uid ) . '" method="post" novalidate' . ( $has_up ? ' enctype="multipart/form-data"' : '' ) . ' aria-label="' . esc_attr( $config['name'] ) . '" data-lgaep-form="' . esc_attr( wp_json_encode( $data ) ) . '">';

		if ( $is_multi && 'none' !== $o['progress'] ) {
			self::progress( $steps, $o['progress'] );
		}

		foreach ( $steps as $si => $step ) {
			if ( $is_multi ) {
				$title = '' !== $step['title'] ? $step['title'] : sprintf(
					/* translators: %d: step number. */
					__( 'Step %d', 'laghavi-addons-pro-for-elementor' ),
					$si + 1
				);
				echo '<fieldset class="lgaep-form__step" data-step="' . esc_attr( (string) $si ) . '" data-title="' . esc_attr( $title ) . '" data-prev="' . esc_attr( '' !== $step['prev'] ? $step['prev'] : $o['prev'] ) . '" data-next="' . esc_attr( '' !== $step['next'] ? $step['next'] : $o['next'] ) . '"' . ( $si > 0 ? ' hidden' : '' ) . '>';
				echo '<legend class="lgaep-form__legend">' . esc_html( $title ) . '</legend>';
			}
			echo '<div class="lgaep-form__fields">';
			foreach ( $step['fields'] as $f ) {
				self::field( $f, $uid );
			}
			echo '</div>';
			if ( $is_multi ) {
				echo '</fieldset>';
			}
		}

		// Built-in spam trap: people never see or fill it.
		echo '<div class="lgaep-form__trap" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'laghavi-addons-pro-for-elementor' ) . ' <input type="text" name="lgaep_hp" value="" tabindex="-1" autocomplete="off" /></label></div>';

		if ( 'turnstile' === $data['captcha']['type'] ) {
			echo '<div class="lgaep-form__captcha cf-turnstile" data-sitekey="' . esc_attr( $data['captcha']['key'] ) . '" data-size="flexible"></div>';
		}

		echo '<div class="lgaep-form__nav">';
		if ( $is_multi ) {
			echo '<button type="button" class="lgaep-form__btn lgaep-form__btn--ghost lgaep-form__prev" hidden>' . esc_html( '' !== $steps[0]['prev'] ? $steps[0]['prev'] : $o['prev'] ) . '</button>';
			echo '<button type="button" class="lgaep-form__btn lgaep-form__next">' . esc_html( '' !== $steps[0]['next'] ? $steps[0]['next'] : $o['next'] ) . '</button>';
		}
		echo '<button type="submit" class="lgaep-form__btn lgaep-form__submit"' . ( $is_multi ? ' hidden' : '' ) . '>';
		if ( '' !== $o['button_icon'] ) {
			echo '<span class="lgaep-form__btn-icon" aria-hidden="true">' . $o['button_icon'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup from Elementor's icon renderer.
		}
		echo '<span class="lgaep-form__btn-text">' . esc_html( $o['button'] ) . '</span></button>';
		echo '</div>';
		echo '<div class="lgaep-form__msg" role="status" aria-live="polite" tabindex="-1" hidden></div>';
		echo '</form>';
	}

	/**
	 * Progress bar and/or step list.
	 *
	 * @param array  $steps Steps.
	 * @param string $type  bar|steps|both.
	 */
	private static function progress( $steps, $type ) {
		$n = count( $steps );
		echo '<div class="lgaep-form__progress lgaep-form__progress--' . esc_attr( $type ) . '">';
		if ( 'steps' === $type || 'both' === $type ) {
			echo '<ol class="lgaep-form__dots">';
			foreach ( $steps as $i => $st ) {
				$title = '' !== $st['title'] ? $st['title'] : sprintf(
					/* translators: %d: step number. */
					__( 'Step %d', 'laghavi-addons-pro-for-elementor' ),
					$i + 1
				);
				echo '<li class="lgaep-form__dot' . ( 0 === $i ? ' is-current' : '' ) . '"' . ( 0 === $i ? ' aria-current="step"' : '' ) . '><span class="lgaep-form__dot-num">' . esc_html( (string) ( $i + 1 ) ) . '</span><span class="lgaep-form__dot-title">' . esc_html( $title ) . '</span></li>';
			}
			echo '</ol>';
		}
		if ( 'bar' === $type || 'both' === $type ) {
			$pct = (int) round( 100 / $n );
			echo '<div class="lgaep-form__bar" role="progressbar" aria-valuemin="1" aria-valuemax="' . esc_attr( (string) $n ) . '" aria-valuenow="1" aria-valuetext="' . esc_attr(
				sprintf(
					/* translators: 1: current step, 2: number of steps. */
					__( 'Step %1$d of %2$d', 'laghavi-addons-pro-for-elementor' ),
					1,
					$n
				)
			) . '"><span class="lgaep-form__bar-fill" style="width:' . esc_attr( (string) $pct ) . '%"></span></div>';
			echo '<p class="lgaep-form__bar-text" data-template="' . esc_attr(
				/* translators: %1$s: current step, %2$s: number of steps. Keep the placeholders. */
				__( 'Step %1$s of %2$s', 'laghavi-addons-pro-for-elementor' )
			) . '">' . esc_html(
				sprintf(
					/* translators: 1: current step, 2: number of steps. */
					__( 'Step %1$d of %2$d', 'laghavi-addons-pro-for-elementor' ),
					1,
					$n
				)
			) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * One field.
	 *
	 * @param array  $f   Field.
	 * @param string $uid Form element ID.
	 */
	public static function field( $f, $uid ) {
		$type   = $f['type'];
		$id     = $uid . '-' . $f['id'];
		$name   = 'form_fields[' . $f['id'] . ']';
		$err_id = $id . '-error';
		$req    = $f['required'];
		$label  = $f['label'];

		if ( 'hidden' === $type ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $f['default'] ) . '" />';
			return;
		}
		if ( 'honeypot' === $type ) {
			echo '<div class="lgaep-form__trap" aria-hidden="true"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Leave this empty', 'laghavi-addons-pro-for-elementor' ) . '</label><input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" tabindex="-1" autocomplete="off" /></div>';
			return;
		}

		$wrap  = 'lgaep-form__field lgaep-form__field--' . $type . ' elementor-repeater-item-' . $f['rid'] . ( $req ? ' is-required' : '' ) . ( '' !== $f['css'] ? ' ' . $f['css'] : '' );
		$style = ! empty( $f['width'] ) ? ' style="' . esc_attr( '--lgaep-w:' . $f['width'] . '%' ) . '"' : '';
		echo '<div class="' . esc_attr( $wrap ) . '" data-field="' . esc_attr( $f['id'] ) . '" data-type="' . esc_attr( $type ) . '"' . $style . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $style is escaped above.

		if ( 'html' === $type ) {
			echo '<div class="lgaep-form__html">' . wp_kses_post( $f['html'] ) . '</div></div>';
			return;
		}

		$described = ' aria-describedby="' . esc_attr( $err_id ) . '"';
		$req_attr  = $req ? ' required aria-required="true"' : '';
		$ph        = '' !== $f['placeholder'] ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
		$label_txt = '' !== $label ? $label : $f['placeholder'];

		if ( in_array( $type, array( 'radio', 'checkbox' ), true ) ) {
			echo '<fieldset class="lgaep-form__group' . ( $f['inline'] ? ' is-inline' : '' ) . '"' . $described . ( $req ? ' aria-required="true"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			echo '<legend class="lgaep-form__label">' . esc_html( $label_txt ) . '</legend>';
			$values = array_map( 'trim', explode( ',', $f['default'] ) );
			$i      = 0;
			foreach ( $f['options'] as $value => $opt ) {
				$oid = $id . '-' . $i;
				++$i;
				$checked = in_array( (string) $value, $values, true ) ? ' checked' : '';
				echo '<label class="lgaep-form__choice" for="' . esc_attr( $oid ) . '"><input type="' . esc_attr( $type ) . '" id="' . esc_attr( $oid ) . '" name="' . esc_attr( 'checkbox' === $type ? $name . '[]' : $name ) . '" value="' . esc_attr( (string) $value ) . '"' . $checked . ( 'radio' === $type && $req ? ' required' : '' ) . ' /><span>' . esc_html( $opt ) . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $checked is a fixed string.
			}
			echo '</fieldset>';
		} elseif ( 'acceptance' === $type ) {
			if ( '' !== $label ) {
				echo '<span class="lgaep-form__label">' . esc_html( $label ) . '</span>';
			}
			$text = '' !== $f['text'] ? $f['text'] : __( 'I agree to the terms.', 'laghavi-addons-pro-for-elementor' );
			echo '<label class="lgaep-form__choice lgaep-form__accept" for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="yes"' . ( 'yes' === $f['default'] ? ' checked' : '' ) . $req_attr . $described . ' /><span>' . wp_kses( $text, self::inline_html() ) . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		} else {
			if ( '' !== $label_txt ) {
				echo '<label class="lgaep-form__label" for="' . esc_attr( $id ) . '">' . esc_html( $label_txt ) . '</label>';
			}
			self::control( $f, $id, $name, $req_attr . $described . $ph );
		}
		echo '<p class="lgaep-form__error" id="' . esc_attr( $err_id ) . '" hidden></p>';
		echo '</div>';
	}

	/**
	 * Input, text area, list or file box.
	 *
	 * @param array  $f     Field.
	 * @param string $id    Element ID.
	 * @param string $name  Input name.
	 * @param string $attrs Escaped extra attributes.
	 */
	private static function control( $f, $id, $name, $attrs ) {
		$type = $f['type'];
		$auto = array(
			'email' => 'email',
			'tel'   => 'tel',
			'url'   => 'url',
		);
		if ( isset( $auto[ $type ] ) ) {
			$attrs .= ' autocomplete="' . esc_attr( $auto[ $type ] ) . '"';
		} elseif ( 'text' === $type && preg_match( '/^(name|full_name|first_name|last_name)$/', $f['id'] ) ) {
			$map    = array(
				'name'       => 'name',
				'full_name'  => 'name',
				'first_name' => 'given-name',
				'last_name'  => 'family-name',
			);
			$attrs .= ' autocomplete="' . esc_attr( $map[ $f['id'] ] ) . '"';
		}
		switch ( $type ) {
			case 'textarea':
				echo '<textarea class="lgaep-form__input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( (string) $f['rows'] ) . '" maxlength="5000"' . $attrs . '>' . esc_textarea( $f['default'] ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped when built.
				break;
			case 'select':
				$values = array_map( 'trim', explode( ',', $f['default'] ) );
				echo '<span class="lgaep-form__select' . ( $f['multiple'] ? ' is-multiple' : '' ) . '"><select class="lgaep-form__input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $f['multiple'] ? $name . '[]' : $name ) . '"' . ( $f['multiple'] ? ' multiple' : '' ) . preg_replace( '/ placeholder="[^"]*"/', '', $attrs ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped when built.
				if ( ! $f['multiple'] ) {
					echo '<option value="">' . esc_html( '' !== $f['placeholder'] ? $f['placeholder'] : __( 'Choose…', 'laghavi-addons-pro-for-elementor' ) ) . '</option>';
				}
				foreach ( $f['options'] as $value => $opt ) {
					echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( in_array( (string) $value, $values, true ), true, false ) . '>' . esc_html( $opt ) . '</option>';
				}
				echo '</select></span>';
				break;
			case 'upload':
				$accept = $f['file_types'] ? '.' . implode( ',.', $f['file_types'] ) : '';
				$max    = min( $f['file_size'] * MB_IN_BYTES, wp_max_upload_size() );
				echo '<input type="file" class="lgaep-form__input lgaep-form__file" id="' . esc_attr( $id ) . '" name="' . esc_attr( 'lgaep_file_' . $f['id'] . ( $f['multiple'] ? '[]' : '' ) ) . '"' . ( $f['multiple'] ? ' multiple' : '' ) . ' accept="' . esc_attr( $accept ) . '" data-max="' . esc_attr( (string) (int) $max ) . '" data-count="' . esc_attr( (string) ( $f['multiple'] ? $f['file_count'] : 1 ) ) . '" data-types="' . esc_attr( implode( ',', $f['file_types'] ) ) . '"' . preg_replace( '/ placeholder="[^"]*"/', '', $attrs ) . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped when built.
				echo '<p class="lgaep-form__hint">' . esc_html(
					sprintf(
						/* translators: 1: allowed file types, 2: size in MB. */
						__( 'Allowed: %1$s. Up to %2$s MB each.', 'laghavi-addons-pro-for-elementor' ),
						strtoupper( implode( ', ', $f['file_types'] ) ),
						number_format_i18n( $max / MB_IN_BYTES, $max < MB_IN_BYTES ? 1 : 0 )
					)
				) . '</p>';
				break;
			default:
				$extra = '';
				if ( in_array( $type, array( 'number', 'date' ), true ) ) {
					$extra .= '' !== $f['min'] ? ' min="' . esc_attr( $f['min'] ) . '"' : '';
					$extra .= '' !== $f['max'] ? ' max="' . esc_attr( $f['max'] ) . '"' : '';
					$extra .= 'number' === $type ? ' step="any"' : '';
				}
				if ( 'password' === $type ) {
					$extra .= ' autocomplete="new-password"';
				}
				if ( in_array( $type, array( 'text', 'email', 'url', 'tel', 'password' ), true ) ) {
					$extra .= ' maxlength="500"';
				}
				echo '<input type="' . esc_attr( $type ) . '" class="lgaep-form__input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( 'password' === $type ? '' : $f['default'] ) . '"' . $extra . $attrs . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
	}

	/**
	 * Inline tags allowed in acceptance text and consent text.
	 *
	 * @return array
	 */
	public static function inline_html() {
		return array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'strong' => array(),
			'em'     => array(),
			'b'      => array(),
			'i'      => array(),
		);
	}
}
