<?php
/**
 * Merge tags: replace {tags} in notification, confirmation and other texts with entry data.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Merge tags.
 */
class Sabdah_Merge_Tags {

	/**
	 * Field types that never hold a value.
	 *
	 * @var array
	 */
	private static $display_only = array( 'html', 'section', 'page' );

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Replace merge tags in a text.
	 *
	 * @param string     $text  Text with tags.
	 * @param array      $form  Form.
	 * @param array|null $entry Entry (may be empty for tags that need no entry).
	 * @param array      $args  format (html|text), url_encode (bool), nl2br (bool), and optional
	 *                          save_url, save_email_input, referer for save-and-continue texts.
	 * @return string
	 */
	public static function replace( $text, $form, $entry, $args = array() ) {
		$text = (string) $text;
		if ( '' === $text || false === strpos( $text, '{' ) ) {
			return $text;
		}
		$args  = wp_parse_args(
			$args,
			array(
				'format'     => 'html',
				'url_encode' => false,
				'nl2br'      => true,
			)
		);
		$form  = is_array( $form ) ? $form : array();
		$entry = is_array( $entry ) ? $entry : array();

		/**
		 * Filter the text before Sabdah replaces its merge tags (add your own tags here).
		 *
		 * @param string $text  Text.
		 * @param array  $form  Form.
		 * @param array  $entry Entry.
		 * @param array  $args  Arguments.
		 */
		$text = (string) apply_filters( 'sabdah_pre_merge_tags', $text, $form, $entry, $args );

		// One pass, so values that contain braces are never replaced again.
		$text = preg_replace_callback(
			'/\{([^{}]+)\}/',
			static function ( $m ) use ( $form, $entry, $args ) {
				$inner = $m[1];
				if ( preg_match( '/^all_fields((?::[a-z_]+)*)$/i', $inner, $a ) ) {
					return self::all_fields( $form, $entry, $args['format'], self::modifiers( $a[1] ) );
				}
				if ( preg_match( '/^([^:]*):(\d+(?:\.\d+)?)((?::[a-z_]+)*)$/i', $inner, $f ) ) {
					return self::field_tag( $f[2], self::modifiers( $f[3] ), $form, $entry, $args );
				}
				if ( preg_match( '/^([a-z_]+)(?::([a-z_ ]+))?$/i', $inner, $o ) ) {
					$value = self::other_tag( strtolower( $o[1] ), isset( $o[2] ) ? $o[2] : '', $form, $entry, $args );
					return null === $value ? $m[0] : $value;
				}
				return $m[0];
			},
			$text
		);

		/**
		 * Filter the text after Sabdah replaced its merge tags.
		 *
		 * @param string $text  Text.
		 * @param array  $form  Form.
		 * @param array  $entry Entry.
		 * @param array  $args  Arguments.
		 */
		return (string) apply_filters( 'sabdah_merge_tags', $text, $form, $entry, $args );
	}

	/**
	 * Parse ":a:b" into array( 'a', 'b' ).
	 *
	 * @param string $str Modifiers.
	 * @return array
	 */
	private static function modifiers( $str ) {
		return array_values( array_filter( array_map( 'strtolower', explode( ':', (string) $str ) ) ) );
	}

	/**
	 * Format one plain value for the output.
	 *
	 * @param string $value  Plain text value.
	 * @param array  $args   Replace args.
	 * @param bool   $encode Force url encoding.
	 * @return string
	 */
	private static function out( $value, $args, $encode = false ) {
		$value = (string) $value;
		if ( $encode || ! empty( $args['url_encode'] ) ) {
			return rawurlencode( $value );
		}
		if ( 'html' === $args['format'] ) {
			$value = esc_html( $value );
			if ( ! empty( $args['nl2br'] ) ) {
				$value = nl2br( $value );
			}
		}
		return $value;
	}

	/**
	 * Value of a field tag.
	 *
	 * @param string $key   Field id or sub input id.
	 * @param array  $mods  Modifiers.
	 * @param array  $form  Form.
	 * @param array  $entry Entry.
	 * @param array  $args  Args.
	 * @return string
	 */
	private static function field_tag( $key, $mods, $form, $entry, $args ) {
		$field = class_exists( 'Sabdah_Forms' ) ? Sabdah_Forms::field( $form, $key ) : null;
		if ( ! $field ) {
			return '';
		}
		$encode = in_array( 'url', $mods, true ) || in_array( 'urlencode', $mods, true );
		if ( in_array( 'label', $mods, true ) ) {
			$label = self::field_label( $field, $key );
			return self::out( $label, $args, $encode );
		}
		if ( self::is_hidden_by_logic( $field, $form, $entry ) ) {
			return '';
		}
		$is_sub = false !== strpos( $key, '.' );
		if ( in_array( 'value', $mods, true ) ) {
			$value = self::raw_value( $field, $entry, $is_sub ? $key : '' );
		} elseif ( $is_sub ) {
			$value = self::sub_input_text( $field, $entry, $key );
		} else {
			$value = self::field_display( $field, $entry, 'text' );
		}
		/**
		 * Filter the value of one field merge tag.
		 *
		 * @param string $value Value (plain text).
		 * @param string $key   Field or input id.
		 * @param array  $mods  Modifiers.
		 * @param array  $field Field.
		 * @param array  $entry Entry.
		 */
		$value = (string) apply_filters( 'sabdah_merge_tag_field_value', $value, $key, $mods, $field, $entry );
		return self::out( $value, $args, $encode );
	}

	/**
	 * Label of a field or of one of its sub inputs.
	 *
	 * @param array  $field Field.
	 * @param string $key   Field or input id.
	 * @return string
	 */
	public static function field_label( $field, $key = '' ) {
		$label = isset( $field['label'] ) && '' !== $field['label'] ? (string) $field['label'] : (string) ( isset( $field['type'] ) ? $field['type'] : '' );
		if ( '' !== $key && false !== strpos( (string) $key, '.' ) ) {
			foreach ( self::inputs( $field ) as $input ) {
				if ( isset( $input['id'] ) && (string) $input['id'] === (string) $key ) {
					$sub = ! empty( $input['customLabel'] ) ? $input['customLabel'] : ( isset( $input['label'] ) ? $input['label'] : '' );
					if ( '' !== (string) $sub ) {
						$label .= ' (' . $sub . ')';
					}
				}
			}
		}
		return $label;
	}

	/**
	 * Sub inputs of a field (from the field class when there is one).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function inputs( $field ) {
		$obj = self::field_object( $field );
		if ( $obj && method_exists( $obj, 'inputs' ) ) {
			$inputs = $obj->inputs( $field );
			if ( is_array( $inputs ) ) {
				return $inputs;
			}
		}
		return isset( $field['inputs'] ) && is_array( $field['inputs'] ) ? $field['inputs'] : array();
	}

	/**
	 * Field class instance.
	 *
	 * @param array $field Field.
	 * @return object|null
	 */
	public static function field_object( $field ) {
		if ( class_exists( 'Sabdah_Fields' ) && method_exists( 'Sabdah_Fields', 'get' ) && isset( $field['type'] ) ) {
			$obj = Sabdah_Fields::get( $field['type'] );
			return is_object( $obj ) ? $obj : null;
		}
		return null;
	}

	/**
	 * Is the field hidden by conditional logic for this entry.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @return bool
	 */
	private static function is_hidden_by_logic( $field, $form, $entry ) {
		if ( empty( $field['conditionalLogic'] ) || ! $entry ) {
			return false;
		}
		if ( class_exists( 'Sabdah_Conditional' ) && method_exists( 'Sabdah_Conditional', 'field_hidden' ) ) {
			return (bool) Sabdah_Conditional::field_hidden( $field, $form, $entry );
		}
		return false;
	}

	/**
	 * Does a field hold values (not html/section/page).
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public static function has_input( $field ) {
		$obj = self::field_object( $field );
		if ( $obj && method_exists( $obj, 'has_input' ) ) {
			return (bool) $obj->has_input();
		}
		return ! in_array( isset( $field['type'] ) ? $field['type'] : '', self::$display_only, true );
	}

	/**
	 * Values stored for a field: array key => value (one item for simple fields).
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public static function stored( $field, $entry ) {
		$id  = (string) $field['id'];
		$out = array();
		if ( isset( $entry[ $id ] ) ) {
			$out[ $id ] = $entry[ $id ];
		}
		foreach ( (array) $entry as $k => $v ) {
			$k = (string) $k;
			if ( 0 === strpos( $k, $id . '.' ) ) {
				$out[ $k ] = $v;
			}
		}
		return $out;
	}

	/**
	 * Raw value(s) of a field as one string (choice values, not texts).
	 *
	 * @param array  $field Field.
	 * @param array  $entry Entry.
	 * @param string $key   Sub input id, or '' for the whole field.
	 * @return string
	 */
	public static function raw_value( $field, $entry, $key = '' ) {
		if ( '' !== $key ) {
			return isset( $entry[ $key ] ) ? self::scalar( $entry[ $key ] ) : '';
		}
		$parts = array();
		foreach ( self::stored( $field, $entry ) as $v ) {
			$v = self::scalar( $v );
			if ( '' !== $v ) {
				$parts[] = $v;
			}
		}
		$type = isset( $field['type'] ) ? $field['type'] : '';
		return implode( in_array( $type, array( 'name', 'address' ), true ) ? ' ' : ', ', $parts );
	}

	/**
	 * Make a stored value a string (JSON lists joined).
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private static function scalar( $v ) {
		if ( is_array( $v ) ) {
			return implode( ', ', array_map( array( __CLASS__, 'scalar' ), $v ) );
		}
		$v = (string) $v;
		if ( '' !== $v && '[' === $v[0] ) {
			$d = json_decode( $v, true );
			if ( is_array( $d ) ) {
				return self::scalar( $d );
			}
		}
		return $v;
	}

	/**
	 * Text of one sub input (choice text for checkbox items).
	 *
	 * @param array  $field Field.
	 * @param array  $entry Entry.
	 * @param string $key   Input id.
	 * @return string
	 */
	private static function sub_input_text( $field, $entry, $key ) {
		$v = isset( $entry[ $key ] ) ? self::scalar( $entry[ $key ] ) : '';
		if ( '' === $v ) {
			return '';
		}
		if ( in_array( isset( $field['type'] ) ? $field['type'] : '', array( 'checkbox', 'image_choice' ), true ) ) {
			return self::choice_text( $field, $v );
		}
		return $v;
	}

	/**
	 * Choice text for a stored value.
	 *
	 * @param array  $field Field.
	 * @param string $value Value.
	 * @return string
	 */
	public static function choice_text( $field, $value ) {
		foreach ( isset( $field['choices'] ) ? (array) $field['choices'] : array() as $c ) {
			$cv = isset( $c['value'] ) && '' !== (string) $c['value'] ? (string) $c['value'] : ( isset( $c['text'] ) ? (string) $c['text'] : '' );
			if ( $cv === (string) $value ) {
				return isset( $c['text'] ) ? (string) $c['text'] : $cv;
			}
		}
		return (string) $value;
	}

	/**
	 * Formatted value of a field (uses the field class when there is one).
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text. HTML output is safe markup.
	 * @return string
	 */
	public static function field_display( $field, $entry, $format = 'text' ) {
		$obj = self::field_object( $field );
		if ( $obj && method_exists( $obj, 'display' ) ) {
			$v = $obj->display( $field, $entry, $format );
			return 'html' === $format ? wp_kses_post( (string) $v ) : (string) $v;
		}
		$text = self::fallback_display( $field, $entry, $format );
		return $text;
	}

	/**
	 * Display when the field class is not loaded.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	private static function fallback_display( $field, $entry, $format ) {
		$type   = isset( $field['type'] ) ? $field['type'] : '';
		$html   = 'html' === $format;
		$stored = self::stored( $field, $entry );
		$id     = (string) $field['id'];
		switch ( $type ) {
			case 'checkbox':
			case 'image_choice':
			case 'multiselect':
				$vals = array();
				foreach ( $stored as $v ) {
					$d = is_string( $v ) && '' !== $v && '[' === $v[0] ? json_decode( $v, true ) : null;
					foreach ( is_array( $d ) ? $d : array( $v ) as $one ) {
						if ( '' !== (string) $one ) {
							$vals[] = self::choice_text( $field, $one );
						}
					}
				}
				if ( ! $vals ) {
					return '';
				}
				return $html ? '<ul class="sabdah-list"><li>' . implode( '</li><li>', array_map( 'esc_html', $vals ) ) . '</li></ul>' : implode( ', ', $vals );
			case 'select':
			case 'radio':
				$v = isset( $stored[ $id ] ) ? self::choice_text( $field, $stored[ $id ] ) : '';
				return $html ? esc_html( $v ) : $v;
			case 'consent':
				if ( empty( $stored[ $id . '.1' ] ) ) {
					return '';
				}
				$t = __( 'Checked', 'sabdah-contact-form' );
				return $html ? esc_html( $t ) : $t;
			case 'fileupload':
				$urls = array();
				foreach ( $stored as $v ) {
					$d    = is_string( $v ) && '' !== $v && '[' === $v[0] ? json_decode( $v, true ) : null;
					$urls = array_merge( $urls, is_array( $d ) ? $d : array( $v ) );
				}
				$urls = array_filter( array_map( 'strval', $urls ) );
				if ( ! $html ) {
					return implode( "\n", $urls );
				}
				$links = array();
				foreach ( $urls as $u ) {
					$links[] = '<a href="' . esc_url( $u ) . '">' . esc_html( wp_basename( $u ) ) . '</a>';
				}
				return implode( '<br />', $links );
			case 'address':
				$parts = array();
				foreach ( array( '.1', '.2', '.3', '.4', '.5', '.6' ) as $s ) {
					if ( isset( $stored[ $id . $s ] ) && '' !== (string) $stored[ $id . $s ] ) {
						$parts[] = (string) $stored[ $id . $s ];
					}
				}
				return $html ? implode( '<br />', array_map( 'esc_html', $parts ) ) : implode( ', ', $parts );
			case 'list':
				$v = isset( $stored[ $id ] ) ? json_decode( (string) $stored[ $id ], true ) : null;
				if ( ! is_array( $v ) ) {
					$t = isset( $stored[ $id ] ) ? (string) $stored[ $id ] : '';
					return $html ? esc_html( $t ) : $t;
				}
				$rows = array();
				foreach ( $v as $row ) {
					$rows[] = is_array( $row ) ? implode( ' | ', array_map( 'strval', $row ) ) : (string) $row;
				}
				return $html ? implode( '<br />', array_map( 'esc_html', $rows ) ) : implode( "\n", $rows );
			default:
				$t = self::raw_value( $field, $entry );
				return $html ? nl2br( esc_html( $t ) ) : $t;
		}
	}

	/**
	 * Is a field value empty.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return bool
	 */
	public static function is_empty( $field, $entry ) {
		$obj = self::field_object( $field );
		if ( $obj && method_exists( $obj, 'is_empty' ) ) {
			return (bool) $obj->is_empty( $field, $entry );
		}
		foreach ( self::stored( $field, $entry ) as $v ) {
			if ( '' !== trim( self::scalar( $v ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The {all_fields} table.
	 *
	 * @param array  $form   Form.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @param array  $mods   Modifiers: noadmin, admin, empty, nohidden.
	 * @return string
	 */
	public static function all_fields( $form, $entry, $format = 'html', $mods = array() ) {
		$html       = 'html' === $format;
		$show_empty = in_array( 'empty', $mods, true );
		$no_admin   = in_array( 'noadmin', $mods, true );
		$use_admin  = in_array( 'admin', $mods, true );
		$rows       = array();
		$pending    = null; // A section heading waits until a field below it has a value.
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( 'page' === $type || 'html' === $type ) {
				continue;
			}
			if ( self::is_hidden_by_logic( $field, $form, $entry ) ) {
				continue;
			}
			$visibility = isset( $field['visibility'] ) ? $field['visibility'] : 'visible';
			if ( $no_admin && 'administrative' === $visibility ) {
				continue;
			}
			$label = $use_admin && ! empty( $field['adminLabel'] ) ? (string) $field['adminLabel'] : self::field_label( $field );
			if ( 'section' === $type ) {
				$pending = $label;
				if ( $show_empty ) {
					$rows[]  = array( 'section', $label, '' );
					$pending = null;
				}
				continue;
			}
			if ( ! self::has_input( $field ) ) {
				continue;
			}
			$empty = self::is_empty( $field, $entry );
			if ( $empty && ! $show_empty ) {
				continue;
			}
			if ( null !== $pending ) {
				$rows[]  = array( 'section', $pending, '' );
				$pending = null;
			}
			$rows[] = array( 'field', $label, $empty ? '' : self::field_display( $field, $entry, $html ? 'html' : 'text' ) );
		}
		/**
		 * Filter the {all_fields} rows: array of array( kind section|field, label, value ).
		 *
		 * @param array  $rows   Rows.
		 * @param array  $form   Form.
		 * @param array  $entry  Entry.
		 * @param string $format Format.
		 */
		$rows = (array) apply_filters( 'sabdah_all_fields_rows', $rows, $form, $entry, $format );
		if ( ! $rows ) {
			return '';
		}
		if ( ! $html ) {
			$out = '';
			foreach ( $rows as $r ) {
				if ( 'section' === $r[0] ) {
					$out .= "\n--------------------------------\n" . $r[1] . "\n--------------------------------\n";
				} else {
					$out .= $r[1] . ': ' . wp_strip_all_tags( (string) $r[2] ) . "\n";
				}
			}
			return trim( $out );
		}
		$out = '<table class="sabdah-all-fields" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;border:1px solid #d8dbe5;font-family:sans-serif;font-size:14px;color:#2b2f3a;">';
		foreach ( $rows as $r ) {
			if ( 'section' === $r[0] ) {
				$out .= '<tr><td style="padding:12px 14px;background:#efeaff;border-bottom:1px solid #d8dbe5;font-size:15px;font-weight:bold;color:#1c1640;">' . esc_html( $r[1] ) . '</td></tr>';
				continue;
			}
			$out .= '<tr><td style="padding:8px 14px;background:#f6f7fb;font-weight:bold;color:#1c1640;">' . esc_html( $r[1] ) . '</td></tr>';
			$out .= '<tr><td style="padding:8px 14px 14px 24px;border-bottom:1px solid #e9ebf2;">' . ( '' === (string) $r[2] ? '&nbsp;' : $r[2] ) . '</td></tr>';
		}
		$out .= '</table>';
		return $out;
	}

	/**
	 * Non-field tags. Returns null when the tag is not known (it is then left as is).
	 *
	 * @param string $tag   Tag name.
	 * @param string $prop  Part after the colon.
	 * @param array  $form  Form.
	 * @param array  $entry Entry.
	 * @param array  $args  Args.
	 * @return string|null
	 */
	private static function other_tag( $tag, $prop, $form, $entry, $args ) {
		$value = null;
		$raw   = false; // True when the value is already HTML.
		switch ( $tag ) {
			case 'form_title':
				$value = isset( $form['title'] ) ? $form['title'] : '';
				break;
			case 'form_id':
				$value = isset( $form['id'] ) ? (string) $form['id'] : '';
				break;
			case 'entry_id':
				$value = isset( $entry['id'] ) ? (string) $entry['id'] : '';
				break;
			case 'entry_url':
				$value = self::entry_url( $form, $entry );
				break;
			case 'date_mdy':
			case 'date_dmy':
				$ts    = ! empty( $entry['date_created'] ) ? strtotime( $entry['date_created'] . ' UTC' ) : time();
				$value = wp_date( 'date_mdy' === $tag ? 'm/d/Y' : 'd/m/Y', $ts );
				break;
			case 'ip':
				$value = isset( $entry['ip'] ) ? $entry['ip'] : '';
				break;
			case 'user_agent':
				$value = isset( $entry['user_agent'] ) ? $entry['user_agent'] : '';
				break;
			case 'embed_url':
				$value = isset( $entry['source_url'] ) ? $entry['source_url'] : '';
				break;
			case 'embed_post':
			case 'page_title':
				$post  = self::embed_post( $entry );
				$key   = 'embed_post' === $tag && '' !== $prop ? $prop : 'post_title';
				$value = '';
				if ( $post && in_array( $key, array( 'ID', 'id', 'post_title', 'post_name', 'post_date', 'post_type', 'post_excerpt', 'post_author' ), true ) ) {
					$value = 'id' === $key ? (string) $post->ID : (string) $post->{$key};
				}
				break;
			case 'admin_email':
				$value = get_option( 'admin_email' );
				break;
			case 'site_title':
				$value = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
				break;
			case 'site_url':
				$value = home_url( '/' );
				break;
			case 'user':
				$user  = ! empty( $entry['created_by'] ) ? get_userdata( (int) $entry['created_by'] ) : ( $entry ? null : wp_get_current_user() );
				$value = '';
				if ( $user && $user->ID && in_array( $prop, array( 'display_name', 'user_email', 'user_login', 'first_name', 'last_name', 'ID', 'id' ), true ) ) {
					$value = in_array( $prop, array( 'ID', 'id' ), true ) ? (string) $user->ID : (string) $user->get( $prop );
				}
				break;
			case 'referer':
			case 'referrer':
				$value = isset( $args['referer'] ) ? (string) $args['referer'] : '';
				if ( '' === $value && isset( $_SERVER['HTTP_REFERER'] ) ) {
					$value = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
				}
				break;
			case 'save_url':
				$value = self::save_url( $entry, $args );
				break;
			case 'save_link':
				$url   = self::save_url( $entry, $args );
				$value = '';
				if ( '' !== $url ) {
					if ( 'html' === $args['format'] && empty( $args['url_encode'] ) ) {
						$text  = '' !== $prop ? $prop : $url;
						$value = '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
						$raw   = true;
					} else {
						$value = $url;
					}
				}
				break;
			case 'save_email':
				$value = ! empty( $entry['resume_email'] ) ? (string) $entry['resume_email'] : ( isset( $args['to'] ) ? (string) $args['to'] : '' );
				break;
			case 'save_email_input':
				$value = isset( $args['save_email_input'] ) ? (string) $args['save_email_input'] : '';
				$raw   = true;
				break;
		}
		/**
		 * Filter the value of a non-field merge tag. Return null to leave the tag as is.
		 *
		 * @param string|null $value Value.
		 * @param string      $tag   Tag name.
		 * @param string      $prop  Part after the colon.
		 * @param array       $form  Form.
		 * @param array       $entry Entry.
		 */
		$value = apply_filters( 'sabdah_merge_tag', $value, $tag, $prop, $form, $entry );
		if ( null === $value ) {
			return null;
		}
		if ( $raw ) {
			return 'html' === $args['format'] && empty( $args['url_encode'] ) ? (string) $value : wp_strip_all_tags( (string) $value );
		}
		return self::out( (string) $value, $args );
	}

	/**
	 * Admin URL of an entry.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @return string
	 */
	public static function entry_url( $form, $entry ) {
		if ( empty( $entry['id'] ) ) {
			return '';
		}
		$form_id = isset( $entry['form_id'] ) ? (int) $entry['form_id'] : ( isset( $form['id'] ) ? (int) $form['id'] : 0 );
		if ( class_exists( 'Sabdah_Entries_Admin' ) && method_exists( 'Sabdah_Entries_Admin', 'url' ) ) {
			return (string) Sabdah_Entries_Admin::url( $form_id, (int) $entry['id'] );
		}
		return add_query_arg(
			array(
				'page' => 'sabdah_entries',
				'id'   => $form_id,
				'view' => 'entry',
				'lid'  => (int) $entry['id'],
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Post where the form was sent from.
	 *
	 * @param array $entry Entry.
	 * @return WP_Post|null
	 */
	private static function embed_post( $entry ) {
		if ( empty( $entry['source_url'] ) ) {
			return null;
		}
		$id = url_to_postid( $entry['source_url'] );
		return $id ? get_post( $id ) : null;
	}

	/**
	 * Resume URL for save and continue.
	 *
	 * @param array $entry Entry or draft data.
	 * @param array $args  Args (save_url, or resume_token + source_url).
	 * @return string
	 */
	private static function save_url( $entry, $args ) {
		if ( ! empty( $args['save_url'] ) ) {
			return (string) $args['save_url'];
		}
		if ( ! empty( $entry['resume_url'] ) ) {
			return (string) $entry['resume_url'];
		}
		$token = ! empty( $args['resume_token'] ) ? $args['resume_token'] : ( ! empty( $entry['resume_token'] ) ? $entry['resume_token'] : '' );
		if ( '' === $token ) {
			return '';
		}
		$base = ! empty( $entry['source_url'] ) ? $entry['source_url'] : home_url( '/' );
		return add_query_arg( 'sabdah_continue', rawurlencode( sanitize_key( $token ) ), $base );
	}

	/**
	 * Merge tags for the pickers, grouped.
	 *
	 * @param array $form Form.
	 * @return array group label => array( tag => label )
	 */
	public static function groups( $form ) {
		$fields   = array(
			'{all_fields}' => __( 'All submitted fields', 'sabdah-contact-form' ),
		);
		$required = array();
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			if ( ! self::has_input( $field ) ) {
				continue;
			}
			$label = self::field_label( $field );
			$short = self::tag_label( $label );
			$tag   = '{' . $short . ':' . $field['id'] . '}';
			$fields[ $tag ] = $label;
			if ( ! empty( $field['isRequired'] ) ) {
				$required[ $tag ] = $label;
			}
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( in_array( $type, array( 'checkbox', 'consent' ), true ) ) {
				continue;
			}
			foreach ( self::inputs( $field ) as $input ) {
				if ( ! empty( $input['isHidden'] ) || empty( $input['id'] ) ) {
					continue;
				}
				$sub_label                                      = self::field_label( $field, (string) $input['id'] );
				$fields[ '{' . self::tag_label( $sub_label ) . ':' . $input['id'] . '}' ] = $sub_label;
			}
		}
		$groups = array(
			__( 'Fields', 'sabdah-contact-form' ) => $fields,
		);
		if ( $required ) {
			$groups[ __( 'Required fields', 'sabdah-contact-form' ) ] = $required;
		}
		$groups[ __( 'Form and entry', 'sabdah-contact-form' ) ] = array(
			'{form_title}'            => __( 'Form title', 'sabdah-contact-form' ),
			'{form_id}'               => __( 'Form ID', 'sabdah-contact-form' ),
			'{entry_id}'              => __( 'Entry ID', 'sabdah-contact-form' ),
			'{entry_url}'             => __( 'Entry URL', 'sabdah-contact-form' ),
			'{date_mdy}'              => __( 'Date (mm/dd/yyyy)', 'sabdah-contact-form' ),
			'{date_dmy}'              => __( 'Date (dd/mm/yyyy)', 'sabdah-contact-form' ),
			'{embed_url}'             => __( 'Page URL', 'sabdah-contact-form' ),
			'{embed_post:post_title}' => __( 'Page title', 'sabdah-contact-form' ),
			'{embed_post:ID}'         => __( 'Page ID', 'sabdah-contact-form' ),
			'{ip}'                    => __( 'User IP address', 'sabdah-contact-form' ),
			'{user_agent}'            => __( 'Browser (user agent)', 'sabdah-contact-form' ),
			'{referer}'               => __( 'Referer URL', 'sabdah-contact-form' ),
		);
		$groups[ __( 'User', 'sabdah-contact-form' ) ]           = array(
			'{user:display_name}' => __( 'User display name', 'sabdah-contact-form' ),
			'{user:user_email}'   => __( 'User email', 'sabdah-contact-form' ),
			'{user:user_login}'   => __( 'User login', 'sabdah-contact-form' ),
		);
		$groups[ __( 'Site', 'sabdah-contact-form' ) ]           = array(
			'{admin_email}' => __( 'Admin email', 'sabdah-contact-form' ),
			'{site_title}'  => __( 'Site title', 'sabdah-contact-form' ),
		);
		if ( ! empty( $form['settings']['saveEnabled'] ) ) {
			$groups[ __( 'Save and Continue', 'sabdah-contact-form' ) ] = array(
				'{save_link}'        => __( 'Resume link', 'sabdah-contact-form' ),
				'{save_url}'         => __( 'Resume URL', 'sabdah-contact-form' ),
				'{save_email}'       => __( 'Email typed to get the link', 'sabdah-contact-form' ),
				'{save_email_input}' => __( 'Email input (confirmation only)', 'sabdah-contact-form' ),
			);
		}
		/**
		 * Filter the merge tag groups shown in the pickers.
		 *
		 * @param array $groups Groups.
		 * @param array $form   Form.
		 */
		return (array) apply_filters( 'sabdah_merge_tag_groups', $groups, $form );
	}

	/**
	 * Make a label safe inside a tag (no braces or colons, short).
	 *
	 * @param string $label Label.
	 * @return string
	 */
	private static function tag_label( $label ) {
		$label = trim( preg_replace( '/[{}:\s]+/', ' ', wp_strip_all_tags( (string) $label ) ) );
		if ( function_exists( 'mb_substr' ) && mb_strlen( $label ) > 40 ) {
			$label = mb_substr( $label, 0, 40 );
		}
		return $label;
	}
}
