<?php
/**
 * Field types: the registry (Sabdah_Fields) and the base class every type extends (Sabdah_Field).
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field type registry and small field helpers.
 */
class Sabdah_Fields {

	/**
	 * Type => instance, built on first use.
	 *
	 * @var array|null
	 */
	private static $types = null;

	/**
	 * Free types in palette order: type => class.
	 *
	 * @var array
	 */
	private static $classes = array(
		'text'         => 'Sabdah_Field_Text',
		'textarea'     => 'Sabdah_Field_Textarea',
		'select'       => 'Sabdah_Field_Select',
		'multiselect'  => 'Sabdah_Field_Multiselect',
		'number'       => 'Sabdah_Field_Number',
		'checkbox'     => 'Sabdah_Field_Checkbox',
		'radio'        => 'Sabdah_Field_Radio',
		'hidden'       => 'Sabdah_Field_Hidden',
		'html'         => 'Sabdah_Field_Html',
		'section'      => 'Sabdah_Field_Section',
		'page'         => 'Sabdah_Field_Page',
		'name'         => 'Sabdah_Field_Name',
		'date'         => 'Sabdah_Field_Date',
		'time'         => 'Sabdah_Field_Time',
		'phone'        => 'Sabdah_Field_Phone',
		'address'      => 'Sabdah_Field_Address',
		'website'      => 'Sabdah_Field_Website',
		'email'        => 'Sabdah_Field_Email',
		'fileupload'   => 'Sabdah_Field_Fileupload',
		'list'         => 'Sabdah_Field_List',
		'consent'      => 'Sabdah_Field_Consent',
		'image_choice' => 'Sabdah_Field_Image_Choice',
	);

	/**
	 * Hooks. Field classes are loaded when this file is read (see load()).
	 */
	public static function init() {}

	/**
	 * Load every field class file in includes/fields/.
	 */
	public static function load() {
		// Parent types first (other types extend them), then every file in the folder.
		foreach ( array( 'text', 'select', 'radio', 'checkbox', 'html' ) as $type ) {
			$file = __DIR__ . '/fields/class-sabdah-field-' . $type . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
		$files = glob( __DIR__ . '/fields/class-sabdah-field-*.php' );
		foreach ( (array) $files as $file ) {
			require_once $file;
		}
	}

	/**
	 * All field types: type => Sabdah_Field instance (palette order).
	 *
	 * @return Sabdah_Field[]
	 */
	public static function types() {
		if ( null === self::$types ) {
			$types = array();
			foreach ( self::$classes as $type => $class ) {
				if ( class_exists( $class ) ) {
					$types[ $type ] = new $class();
				}
			}
			/**
			 * Add or replace field types. Values must be Sabdah_Field instances.
			 *
			 * @param Sabdah_Field[] $types Type => instance.
			 */
			$types       = apply_filters( 'sabdah_field_types', $types );
			self::$types = array();
			foreach ( (array) $types as $type => $obj ) {
				if ( $obj instanceof Sabdah_Field ) {
					self::$types[ (string) $type ] = $obj;
				}
			}
		}
		return self::$types;
	}

	/**
	 * One field type.
	 *
	 * @param string $type Type.
	 * @return Sabdah_Field|null
	 */
	public static function get( $type ) {
		$types = self::types();
		return isset( $types[ (string) $type ] ) ? $types[ (string) $type ] : null;
	}

	/**
	 * Type object for a field array.
	 *
	 * @param array $field Field.
	 * @return Sabdah_Field|null
	 */
	public static function of( $field ) {
		return is_array( $field ) && isset( $field['type'] ) ? self::get( $field['type'] ) : null;
	}

	/**
	 * Types grouped for the editor palette.
	 *
	 * @return array group => array( type => title )
	 */
	public static function groups() {
		$out = array(
			'standard' => array(),
			'advanced' => array(),
		);
		foreach ( self::types() as $type => $obj ) {
			$out[ $obj->group ][ $type ] = $obj->title;
		}
		return $out;
	}

	/**
	 * Field label for lists and exports: admin label, then label, then type title.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	public static function label( $field ) {
		if ( ! empty( $field['adminLabel'] ) ) {
			return (string) $field['adminLabel'];
		}
		if ( isset( $field['label'] ) && '' !== trim( wp_strip_all_tags( (string) $field['label'] ) ) ) {
			return trim( wp_strip_all_tags( (string) $field['label'] ) );
		}
		$obj = self::of( $field );
		if ( $obj ) {
			return $obj->title;
		}
		return isset( $field['id'] ) ? sprintf( 'Field %d', (int) $field['id'] ) : '';
	}

	/**
	 * Values of an entry for conditional logic and calculations.
	 *
	 * Keys are field ids as strings. Simple fields give a string. Multi-input fields give the
	 * combined text under the field id and each part under its own key ('1.3'). Checkbox,
	 * multiselect, image choice (multiple), list and file upload (multiple) give an array.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry (or any array with value keys).
	 * @return array
	 */
	public static function values_from_entry( $form, $entry ) {
		$out = array();
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			$obj = self::of( $field );
			if ( ! $obj || ! $obj->has_input() || ! isset( $field['id'] ) ) {
				continue;
			}
			foreach ( $obj->entry_values( $field, (array) $entry ) as $k => $v ) {
				$out[ (string) $k ] = $v;
			}
		}
		return $out;
	}

	/**
	 * Values of the current POST, same shape as values_from_entry().
	 * File upload fields give the list of chosen file names.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function values_from_submission( $form ) {
		$entry = array();
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			$obj = self::of( $field );
			if ( ! $obj || ! $obj->has_input() || ! isset( $field['id'] ) ) {
				continue;
			}
			$raw = $obj->get_value_submission( $field, $form );
			if ( 'fileupload' === $field['type'] ) {
				$names = array();
				foreach ( (array) $raw as $f ) {
					if ( is_array( $f ) && ! empty( $f['name'] ) ) {
						$names[] = sanitize_file_name( $f['name'] );
					}
				}
				$entry[ (string) $field['id'] ] = $names ? wp_json_encode( $names ) : '';
				continue;
			}
			$clean = $obj->sanitize( $field, $raw );
			if ( is_array( $clean ) ) {
				foreach ( $clean as $k => $v ) {
					$entry[ (string) $k ] = $v;
				}
			} else {
				$entry[ (string) $field['id'] ] = $clean;
			}
		}
		return self::values_from_entry( $form, $entry );
	}

	/**
	 * Replace the simple dynamic default tags in a default value:
	 * {user:display_name|user_email|user_login|first_name|last_name|ID}, {date_mdy}, {date_dmy},
	 * {date_ymd}, {embed_url}, {embed_post:ID|post_title}, {site_title}, {admin_email}.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function replace_default_tags( $text ) {
		$text = (string) $text;
		if ( false === strpos( $text, '{' ) ) {
			return $text;
		}
		$text = preg_replace_callback(
			'/\{user:([a-zA-Z_]+)\}/',
			static function ( $m ) {
				$user = wp_get_current_user();
				if ( ! $user || ! $user->exists() ) {
					return '';
				}
				$allowed = array( 'display_name', 'user_email', 'user_login', 'first_name', 'last_name', 'ID', 'user_url', 'nickname' );
				return in_array( $m[1], $allowed, true ) ? (string) $user->get( $m[1] ) : '';
			},
			$text
		);
		$now  = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Site-time date for display only.
		$post = get_post();
		$map  = array(
			'{date_mdy}'               => gmdate( 'm/d/Y', $now ),
			'{date_dmy}'               => gmdate( 'd/m/Y', $now ),
			'{date_ymd}'               => gmdate( 'Y-m-d', $now ),
			'{site_title}'             => get_bloginfo( 'name' ),
			'{admin_email}'            => get_bloginfo( 'admin_email' ),
			'{embed_post:ID}'          => $post ? (string) $post->ID : '',
			'{embed_post:post_title}'  => $post ? $post->post_title : '',
			'{embed_url}'              => self::current_url(),
		);
		return strtr( $text, $map );
	}

	/**
	 * Current front URL (for {embed_url}).
	 *
	 * @return string
	 */
	private static function current_url() {
		if ( empty( $_SERVER['HTTP_HOST'] ) || empty( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}
		$host = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
		$uri  = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		return esc_url_raw( ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri );
	}

	/**
	 * Ready lists for "bulk add" of choices in the editor.
	 *
	 * @return array name => array of choice texts
	 */
	public static function bulk_lists() {
		$months = array();
		for ( $i = 1; $i <= 12; $i++ ) {
			$months[] = date_i18n( 'F', mktime( 0, 0, 0, $i, 1, 2024 ) );
		}
		$days = array();
		for ( $i = 1; $i <= 7; $i++ ) {
			$days[] = date_i18n( 'l', mktime( 0, 0, 0, 1, $i, 2024 ) );
		}
		$lists = array(
			__( 'Countries', 'sabdah-contact-form' )    => class_exists( 'Sabdah_Field_Address' ) ? array_values( Sabdah_Field_Address::countries() ) : array(),
			__( 'U.S. States', 'sabdah-contact-form' )  => class_exists( 'Sabdah_Field_Address' ) ? array_values( Sabdah_Field_Address::us_states() ) : array(),
			__( 'Canadian Provinces', 'sabdah-contact-form' ) => class_exists( 'Sabdah_Field_Address' ) ? array_values( Sabdah_Field_Address::canadian_provinces() ) : array(),
			__( 'Days of the Week', 'sabdah-contact-form' ) => $days,
			__( 'Months', 'sabdah-contact-form' )       => $months,
			__( 'Age', 'sabdah-contact-form' )          => array( __( 'Under 18', 'sabdah-contact-form' ), '18-24', '25-34', '35-44', '45-54', '55-64', __( '65 or Above', 'sabdah-contact-form' ), __( 'Prefer Not to Answer', 'sabdah-contact-form' ) ),
			__( 'Satisfaction', 'sabdah-contact-form' ) => array( __( 'Very Satisfied', 'sabdah-contact-form' ), __( 'Satisfied', 'sabdah-contact-form' ), __( 'Neutral', 'sabdah-contact-form' ), __( 'Unsatisfied', 'sabdah-contact-form' ), __( 'Very Unsatisfied', 'sabdah-contact-form' ) ),
			__( 'Importance', 'sabdah-contact-form' )   => array( __( 'Very Important', 'sabdah-contact-form' ), __( 'Important', 'sabdah-contact-form' ), __( 'Somewhat Important', 'sabdah-contact-form' ), __( 'Not Important', 'sabdah-contact-form' ) ),
			__( 'Agreement', 'sabdah-contact-form' )    => array( __( 'Strongly Agree', 'sabdah-contact-form' ), __( 'Agree', 'sabdah-contact-form' ), __( 'Disagree', 'sabdah-contact-form' ), __( 'Strongly Disagree', 'sabdah-contact-form' ) ),
		);
		/**
		 * Filter the bulk add lists.
		 *
		 * @param array $lists Name => choices.
		 */
		return apply_filters( 'sabdah_bulk_choice_lists', $lists );
	}

	/**
	 * Length check message for a value: '' when fine. Uses $field['maxLength'] and $field['minLength'].
	 *
	 * @param array  $field Field or sub input with maxLength / minLength.
	 * @param string $value Value.
	 * @return string
	 */
	public static function length_error( $field, $value ) {
		$value = trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $value ) );
		$len   = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
		$max   = isset( $field['maxLength'] ) ? (int) $field['maxLength'] : 0;
		$min   = isset( $field['minLength'] ) ? (int) $field['minLength'] : 0;
		if ( $max > 0 && $len > $max ) {
			/* translators: 1: maximum number of characters, 2: number used. */
			return sprintf( __( 'Please use %1$d characters or fewer. You used %2$d.', 'sabdah-contact-form' ), $max, $len );
		}
		if ( $min > 0 && $len > 0 && $len < $min ) {
			/* translators: 1: minimum number of characters, 2: number used. */
			return sprintf( __( 'Please use at least %1$d characters. You used %2$d.', 'sabdah-contact-form' ), $min, $len );
		}
		return '';
	}

	/**
	 * Does a text contain a link: http(s)://, www., [url=, <a, or a bare domain like example.com
	 * or name.ru. Emails and numbers like 3.5 are not links.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_link( $text ) {
		$text = (string) $text;
		if ( '' === trim( $text ) ) {
			return false;
		}
		if ( preg_match( '~(https?:/{1,}|\bwww\.|\[url[=\]]|<a[\s>]|\bhxxps?://)~i', $text ) ) {
			return true;
		}
		// Remove email addresses, then look for word.tld (lowercase ending of 2 to 24 letters).
		$text = preg_replace( '/[^\s@<>()\[\]]+@[^\s@<>()\[\]]+/u', ' ', $text );
		if ( ! preg_match_all( '~(?<![\w.@-])(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,24}|xn--[a-z0-9-]{2,20})(?=$|[\s/:?#,;!)\]>"\'.]|\.\s|\.$)~iu', $text, $m ) ) {
			return false;
		}
		foreach ( $m[0] as $match ) {
			if ( self::looks_like_domain( $match ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is a word.tld match a real-looking domain (lowercase ending, not a plain abbreviation).
	 *
	 * @param string $match Match.
	 * @return bool
	 */
	private static function looks_like_domain( $match ) {
		$match = rtrim( $match, '.' );
		$parts = explode( '.', $match );
		$tld   = end( $parts );
		if ( strtolower( $tld ) !== $tld ) {
			return false; // "end.Next" is a missing space, not a link.
		}
		$common = array( 'com', 'net', 'org', 'info', 'biz', 'io', 'co', 'ru', 'xyz', 'top', 'online', 'site', 'shop', 'store', 'app', 'dev', 'club', 'live', 'link', 'click', 'pro', 'me', 'tv', 'cc', 'us', 'uk', 'de', 'cn', 'in', 'fr', 'nl', 'pl', 'br', 'au', 'ca', 'es', 'it', 'eu', 'ly', 'su', 'ua', 'tk', 'ml', 'ga', 'cf', 'gq', 'buzz', 'win', 'bid', 'loan', 'work', 'icu', 'vip', 'fun', 'space', 'website', 'tech', 'blog', 'news', 'today', 'agency', 'media', 'email', 'cloud', 'host', 'ai', 'gg', 'to', 'ws', 'cam', 'rest', 'porn', 'sex', 'xxx', 'casino', 'bet', 'mobi', 'name', 'asia', 'ae', 'sa', 'pk', 'bd', 'ng', 'za', 'ke', 'id', 'vn', 'th', 'ph', 'my', 'sg', 'jp', 'kr', 'tw', 'hk', 'mx', 'ar', 'cl', 'pe', 'tr', 'ir', 'kz', 'by', 'gov', 'edu' );
		if ( 0 === strpos( $tld, 'xn--' ) || in_array( $tld, $common, true ) ) {
			return true;
		}
		// Other two-letter (country) endings count when the name part looks like a site name.
		$name = $parts[ count( $parts ) - 2 ];
		return 2 === strlen( $tld ) && strlen( $name ) >= 3 && (bool) preg_match( '/[a-z]/i', $name ) && ! in_array( $tld, array( 'eg', 'ie', 'am', 'pm', 'vs', 'js', 'mr', 'ms', 'dr', 'st', 'jr', 'sr', 'no' ), true );
	}

	/**
	 * Link rule of a field: allow|block|spam. The website field is never checked.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	public static function link_rule( $field ) {
		if ( ! isset( $field['type'] ) || ! in_array( $field['type'], array( 'text', 'textarea' ), true ) ) {
			return 'allow';
		}
		$r = isset( $field['linkRule'] ) ? (string) $field['linkRule'] : 'allow';
		return in_array( $r, array( 'allow', 'block', 'spam' ), true ) ? $r : 'allow';
	}

	/**
	 * Should this value mark the entry as spam (field rule 'spam' and the value has a link).
	 *
	 * @param array $field Field.
	 * @param mixed $value Value (string, or array of strings).
	 * @return bool
	 */
	public static function link_spam( $field, $value ) {
		if ( 'spam' !== self::link_rule( $field ) ) {
			return false;
		}
		foreach ( (array) $value as $v ) {
			if ( is_scalar( $v ) && self::has_link( (string) $v ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Link block message for a field ('' when fine).
	 *
	 * @param array  $field Field.
	 * @param string $value Value.
	 * @return string
	 */
	public static function link_error( $field, $value ) {
		if ( 'block' !== self::link_rule( $field ) || ! self::has_link( (string) $value ) ) {
			return '';
		}
		$m = isset( $field['linkErrorMessage'] ) ? trim( (string) $field['linkErrorMessage'] ) : '';
		return '' !== $m ? $m : __( 'Links are not allowed in this field.', 'sabdah-contact-form' );
	}

	/**
	 * Free-text field types (used by link checks and merge tag pickers).
	 *
	 * @return array
	 */
	public static function text_types() {
		return array( 'text', 'textarea', 'name', 'address', 'website', 'email', 'phone', 'list' );
	}
}

/**
 * Base class for a field type.
 *
 * Subclasses set $type, $group, $title, $icon, $description in setup() and implement
 * render_input(). Most behaviour (wrapper, label, description, error, accessibility,
 * default values, prepopulation, validation basics, display, export) lives here.
 */
abstract class Sabdah_Field {

	/**
	 * Type slug.
	 *
	 * @var string
	 */
	public $type = '';

	/**
	 * Palette group: standard|advanced.
	 *
	 * @var string
	 */
	public $group = 'standard';

	/**
	 * Title shown in the palette.
	 *
	 * @var string
	 */
	public $title = '';

	/**
	 * Dashicons class.
	 *
	 * @var string
	 */
	public $icon = 'dashicons-editor-textcolor';

	/**
	 * Short description for the palette tooltip.
	 *
	 * @var string
	 */
	public $description = '';

	/**
	 * Render state for the field being drawn (form id, context, aria ids).
	 *
	 * @var array
	 */
	protected $state = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->setup();
	}

	/**
	 * Set type, group, title, icon, description.
	 */
	abstract protected function setup();

	/**
	 * Inputs only (no wrapper). $this->state is ready when this runs.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value (null = none; may be a submitted value or a stored value).
	 * @param array  $form    Form.
	 * @param string $context front|editor.
	 * @return string
	 */
	abstract protected function render_input( $field, $value, $form, $context );

	/*
	 * ------------------------------------------------------------------
	 * Description of the type.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Editor setting keys for this type (SPEC "EDITOR SETTING KEYS").
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'required', 'placeholder', 'error_message', 'css_class', 'size', 'label_placement', 'description_placement', 'admin_label', 'default_value', 'autocomplete', 'visibility', 'prepopulate', 'no_duplicates', 'conditional_logic', 'column_span' );
	}

	/**
	 * Default field array for a new field of this type (no id).
	 *
	 * @return array
	 */
	public function defaults() {
		return array(
			'type'                 => $this->type,
			'label'                => $this->title,
			'adminLabel'           => '',
			'description'          => '',
			'isRequired'           => 0,
			'errorMessage'         => '',
			'placeholder'          => '',
			'defaultValue'         => '',
			'cssClass'             => '',
			'size'                 => 'large',
			'columnSpan'           => 12,
			'visibility'           => 'visible',
			'labelPlacement'       => '',
			'descriptionPlacement' => '',
			'allowsPrepopulate'    => 0,
			'inputName'            => '',
			'conditionalLogic'     => null,
		) + $this->type_defaults();
	}

	/**
	 * Extra defaults of this type.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array();
	}

	/**
	 * Does this type collect a value (html, section, page do not).
	 *
	 * @return bool
	 */
	public function has_input() {
		return true;
	}

	/**
	 * Is this a choice type (choices list in the editor).
	 *
	 * @return bool
	 */
	public function is_choice() {
		return false;
	}

	/**
	 * Does the field store several keys ('1.3', '1.6').
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function is_multi_input( $field ) {
		return false;
	}

	/**
	 * Wrap the field in fieldset + legend (choice groups and multi-input fields).
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function uses_fieldset( $field ) {
		return $this->is_multi_input( $field );
	}

	/**
	 * Sub inputs: list of array( id '1.3', label, customLabel, placeholder, defaultValue, isHidden,
	 * autocomplete, name ). Empty for single-input types.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function inputs( $field ) {
		return array();
	}

	/*
	 * ------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Inputs only (no label wrapper).
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value or null.
	 * @param array  $form    Form.
	 * @param string $context front|editor.
	 * @return string
	 */
	public function input_html( $field, $value, $form, $context = 'front' ) {
		$this->begin( $field, $form, $context, '' );
		if ( null === $value ) {
			$value = 'editor' === $context ? $this->editor_value( $field ) : $this->initial_value( $field, $form );
		}
		return $this->render_input( $field, $value, $form, $context );
	}

	/**
	 * Full field block: wrapper, label, description, inputs, error.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value; null = not submitted (default value / prepopulation is used).
	 * @param array  $form    Form.
	 * @param string $context front|editor|admin (admin = entry edit screen: real named inputs, no logic data).
	 * @param string $error   Validation message.
	 * @param array  $args    'values' => array( inputName => value ) for dynamic population.
	 * @return string
	 */
	public function field_html( $field, $value, $form, $context = 'front', $error = '', $args = array() ) {
		$field   = (array) $field;
		$form    = (array) $form;
		$editor  = 'editor' === $context;
		$vis     = $this->opt( $field, 'visibility', 'visible' );
		$form_id = isset( $form['id'] ) ? (int) $form['id'] : 0;
		$fid     = isset( $field['id'] ) ? (int) $field['id'] : 0;
		$front   = ! $editor && 'admin' !== $context;
		if ( $front && 'administrative' === $vis ) {
			return '';
		}
		if ( null === $value ) {
			$value = $editor ? $this->editor_value( $field ) : $this->initial_value( $field, $form, isset( $args['values'] ) ? (array) $args['values'] : array() );
		}
		$this->begin( $field, $form, $context, (string) $error );

		$settings    = isset( $form['settings'] ) ? (array) $form['settings'] : array();
		$placement   = $this->label_placement( $field, $form );
		$desc_place  = $this->opt( $field, 'descriptionPlacement', '' );
		$desc_place  = in_array( $desc_place, array( 'above', 'below' ), true ) ? $desc_place : ( isset( $settings['descriptionPlacement'] ) && 'above' === $settings['descriptionPlacement'] ? 'above' : 'below' );
		$err_place   = isset( $settings['validationPlacement'] ) && 'above' === $settings['validationPlacement'] ? 'above' : 'below';
		$span        = max( 1, min( 12, (int) $this->opt( $field, 'columnSpan', 12 ) ) );
		$fieldset    = $this->uses_fieldset( $field );
		$is_required = $this->is_required( $field );

		$classes = array( 'sabdah-field', 'sabdah-field--' . sanitize_html_class( $this->type ), 'sabdah-span-' . $span, 'sabdah-field--label-' . $placement, 'sabdah-field--desc-' . $desc_place );
		if ( $this->is_multi_input( $field ) || $this->inputs( $field ) ) {
			$classes[] = 'sabdah-field--sublabel-' . $this->sub_label_placement( $field, $form );
		}
		if ( $is_required ) {
			$classes[] = 'sabdah-field--required';
		}
		if ( '' !== (string) $error ) {
			$classes[] = 'sabdah-field--error';
		}
		if ( 'hidden' === $vis ) {
			$classes[] = 'sabdah-field--hidden-visibility';
		}
		if ( 'administrative' === $vis ) {
			$classes[] = 'sabdah-field--administrative';
		}
		if ( $editor ) {
			$classes[] = 'sabdah-field--editor';
		}
		foreach ( $this->extra_wrapper_classes( $field ) as $c ) {
			$classes[] = $c;
		}
		foreach ( preg_split( '/\s+/', (string) $this->opt( $field, 'cssClass', '' ) ) as $c ) {
			if ( '' !== $c ) {
				$classes[] = sanitize_html_class( $c );
			}
		}

		$wrap = array(
			'class'         => implode( ' ', array_unique( array_filter( $classes ) ) ),
			'id'            => ( $editor ? 'sabdah_ed_field_' : 'sabdah_field_' . $form_id . '_' ) . $fid,
			'data-field-id' => $fid,
			'data-type'     => $this->type,
		);
		$logic = $this->opt( $field, 'conditionalLogic', null );
		if ( $front && is_array( $logic ) && ! empty( $logic['rules'] ) ) {
			$wrap['data-sabdah-logic'] = wp_json_encode( $logic );
		}
		if ( $front && ( 'hidden' === $vis || $this->hidden_wrapper() ) ) {
			$wrap['style'] = 'display:none';
		}
		if ( $fieldset && $this->state['describedby'] ) {
			$wrap['aria-describedby'] = $this->state['describedby'];
		}

		$label_text = $this->label_html( $field );
		$label      = '';
		if ( $this->show_label( $field ) ) {
			$lclass = 'sabdah-label' . ( 'hidden' === $placement ? ' screen-reader-text sabdah-label--hidden' : '' );
			$req    = $is_required ? $this->required_indicator( $form ) : '';
			if ( $fieldset ) {
				$label = '<legend class="' . esc_attr( $lclass ) . '">' . $label_text . $req . '</legend>';
			} else {
				$label = '<label class="' . esc_attr( $lclass ) . '" for="' . esc_attr( $this->label_for( $field ) ) . '">' . $label_text . $req . '</label>';
			}
		}
		$desc = '';
		if ( '' !== trim( (string) $this->opt( $field, 'description', '' ) ) ) {
			$desc = '<div class="sabdah-field-description" id="' . esc_attr( $this->state['desc_id'] ) . '">' . wp_kses_post( $this->opt( $field, 'description', '' ) ) . '</div>';
		}
		$err = '';
		if ( '' !== (string) $error ) {
			$err = '<div class="sabdah-field-error" id="' . esc_attr( $this->state['error_id'] ) . '" aria-live="polite">' . esc_html( $error ) . '</div>';
		}

		$input = $this->render_input( $field, $value, $form, $context );
		$tag   = $fieldset ? 'fieldset' : 'div';
		$html  = '<' . $tag . $this->attrs( $wrap ) . '>' . $label;
		if ( 'above' === $desc_place ) {
			$html .= $desc;
		}
		if ( 'above' === $err_place ) {
			$html .= $err;
		}
		$html .= '<div class="sabdah-input-wrap sabdah-input-wrap--' . esc_attr( sanitize_html_class( $this->type ) ) . '">' . $input . '</div>';
		if ( 'below' === $desc_place ) {
			$html .= $desc;
		}
		if ( 'below' === $err_place ) {
			$html .= $err;
		}
		$html .= '</' . $tag . '>';

		/**
		 * Filter the HTML of one field.
		 *
		 * @param string $html    HTML.
		 * @param array  $field   Field.
		 * @param mixed  $value   Value.
		 * @param array  $form    Form.
		 * @param string $context front|editor.
		 */
		return apply_filters( 'sabdah_field_html', $html, $field, $value, $form, $context );
	}

	/**
	 * Hide the wrapper on the front (hidden field type).
	 *
	 * @return bool
	 */
	protected function hidden_wrapper() {
		return false;
	}

	/**
	 * Show a label/legend at all (html field does not).
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	protected function show_label( $field ) {
		return true;
	}

	/**
	 * Extra classes for the wrapper.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function extra_wrapper_classes( $field ) {
		return array();
	}

	/**
	 * Set the render state.
	 *
	 * @param array  $field   Field.
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @param string $error   Error.
	 */
	protected function begin( $field, $form, $context, $error ) {
		$form_id = isset( $form['id'] ) ? (int) $form['id'] : 0;
		$fid     = isset( $field['id'] ) ? (int) $field['id'] : 0;
		$base    = 'editor' === $context ? 'sabdah_ed_' : 'sabdah_' . $form_id . '_';
		$desc_id = $base . 'desc_' . $fid;
		$err_id  = $base . 'error_' . $fid;
		$by      = array();
		if ( '' !== trim( (string) $this->opt( $field, 'description', '' ) ) ) {
			$by[] = $desc_id;
		}
		if ( '' !== $error ) {
			$by[] = $err_id;
		}
		$this->state = array(
			'form_id'     => $form_id,
			'context'     => in_array( $context, array( 'editor', 'admin' ), true ) ? $context : 'front',
			'error'       => $error,
			'desc_id'     => $desc_id,
			'error_id'    => $err_id,
			'describedby' => implode( ' ', $by ),
			'required'    => $this->is_required( $field ),
			'sub_place'   => $this->sub_label_placement( $field, $form ),
		);
	}

	/**
	 * Label text with allowed simple HTML.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function label_html( $field ) {
		$label = (string) $this->opt( $field, 'label', '' );
		if ( '' === trim( $label ) ) {
			$label = $this->title;
		}
		return wp_kses( $label, self::inline_tags() );
	}

	/**
	 * Inline tags allowed in labels and consent text.
	 *
	 * @return array
	 */
	public static function inline_tags() {
		return array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
				'title'  => true,
			),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'span'   => array( 'class' => true ),
			'br'     => array(),
		);
	}

	/**
	 * The "for" target of the label.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function label_for( $field ) {
		return $this->dom_id( $field );
	}

	/**
	 * Required indicator markup from the form setting.
	 *
	 * @param array $form Form.
	 * @return string
	 */
	public function required_indicator( $form ) {
		$s    = isset( $form['settings'] ) ? (array) $form['settings'] : array();
		$kind = isset( $s['requiredIndicator'] ) ? $s['requiredIndicator'] : 'text';
		if ( 'asterisk' === $kind ) {
			return ' <span class="sabdah-required sabdah-required--asterisk" aria-hidden="true">*</span>';
		}
		if ( 'custom' === $kind && ! empty( $s['customRequiredIndicator'] ) ) {
			return ' <span class="sabdah-required sabdah-required--custom">' . wp_kses( (string) $s['customRequiredIndicator'], self::inline_tags() ) . '</span>';
		}
		return ' <span class="sabdah-required">' . esc_html__( '(Required)', 'sabdah-contact-form' ) . '</span>';
	}

	/**
	 * Label placement: top|left|right|hidden.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string
	 */
	public function label_placement( $field, $form ) {
		$p = (string) $this->opt( $field, 'labelPlacement', '' );
		if ( in_array( $p, array( 'top', 'left', 'right', 'hidden' ), true ) ) {
			return $p;
		}
		$s = isset( $form['settings']['labelPlacement'] ) ? (string) $form['settings']['labelPlacement'] : 'top';
		return in_array( $s, array( 'top', 'left', 'right' ), true ) ? $s : 'top';
	}

	/**
	 * Sub-label placement: below|above|hidden.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string
	 */
	public function sub_label_placement( $field, $form ) {
		$p = (string) $this->opt( $field, 'subLabelPlacement', '' );
		if ( in_array( $p, array( 'below', 'above', 'hidden' ), true ) ) {
			return $p;
		}
		$s = isset( $form['settings']['subLabelPlacement'] ) ? (string) $form['settings']['subLabelPlacement'] : 'below';
		return 'above' === $s ? 'above' : 'below';
	}

	/**
	 * Field option with a default.
	 *
	 * @param array  $field   Field.
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	protected function opt( $field, $key, $default = '' ) {
		return isset( $field[ $key ] ) && null !== $field[ $key ] ? $field[ $key ] : $default;
	}

	/**
	 * Is the field required.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public function is_required( $field ) {
		return ! empty( $field['isRequired'] ) && $this->has_input();
	}

	/**
	 * Is the current render the editor.
	 *
	 * @return bool
	 */
	protected function is_editor() {
		return isset( $this->state['context'] ) && 'editor' === $this->state['context'];
	}

	/**
	 * DOM id of the input (or of sub input $sub).
	 *
	 * @param array      $field Field.
	 * @param string|int $sub   Sub input number ('3' for 1.3) or ''.
	 * @return string
	 */
	protected function dom_id( $field, $sub = '' ) {
		$fid  = isset( $field['id'] ) ? (int) $field['id'] : 0;
		$base = $this->is_editor() ? 'sabdah_ed_input_' . $fid : 'sabdah_input_' . ( isset( $this->state['form_id'] ) ? (int) $this->state['form_id'] : 0 ) . '_' . $fid;
		return '' === (string) $sub ? $base : $base . '_' . preg_replace( '/[^a-z0-9_]/i', '', (string) $sub );
	}

	/**
	 * POST name of the input: input_{id} or input_{id}_{sub}.
	 *
	 * @param array      $field Field.
	 * @param string|int $sub   Sub number or ''.
	 * @return string
	 */
	public function input_name( $field, $sub = '' ) {
		$fid = isset( $field['id'] ) ? (int) $field['id'] : 0;
		return '' === (string) $sub ? 'input_' . $fid : 'input_' . $fid . '_' . $sub;
	}

	/**
	 * Sub number of a sub input id ('1.3' => '3').
	 *
	 * @param string $input_id Input id.
	 * @return string
	 */
	protected function sub_number( $input_id ) {
		$p = explode( '.', (string) $input_id );
		return isset( $p[1] ) ? $p[1] : '';
	}

	/**
	 * Attribute string from an array (null/false skipped, true = bare attribute).
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	protected function attrs( $a ) {
		$out = '';
		foreach ( $a as $k => $v ) {
			if ( null === $v || false === $v ) {
				continue;
			}
			if ( true === $v ) {
				$out .= ' ' . $k;
				continue;
			}
			$out .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
		}
		return $out;
	}

	/**
	 * Common attributes for a control: id, name, class, aria-*. In the editor the control has no
	 * name, is disabled and cannot be focused.
	 *
	 * @param array      $field Field.
	 * @param string|int $sub   Sub number or ''.
	 * @param array      $extra More attributes (override).
	 * @return array
	 */
	protected function control_attrs( $field, $sub = '', $extra = array() ) {
		$a = array(
			'id'               => $this->dom_id( $field, $sub ),
			'name'             => $this->input_name( $field, $sub ),
			'class'            => 'sabdah-input',
			'aria-required'    => ! empty( $this->state['required'] ) ? 'true' : null,
			'aria-invalid'     => ! empty( $this->state['error'] ) ? 'true' : 'false',
			'aria-describedby' => ! empty( $this->state['describedby'] ) ? $this->state['describedby'] : null,
		);
		foreach ( $extra as $k => $v ) {
			$a[ $k ] = $v;
		}
		return $this->finish_attrs( $a );
	}

	/**
	 * Apply editor rules to attributes.
	 *
	 * @param array $a Attributes.
	 * @return array
	 */
	protected function finish_attrs( $a ) {
		if ( $this->is_editor() ) {
			unset( $a['name'], $a['required'] );
			$a['disabled'] = true;
			$a['tabindex'] = '-1';
		}
		return $a;
	}

	/**
	 * Size class for single inputs.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function size_class( $field ) {
		$size = $this->opt( $field, 'size', 'large' );
		return 'sabdah-size--' . ( in_array( $size, array( 'small', 'medium', 'large' ), true ) ? $size : 'large' );
	}

	/**
	 * One sub input with its sub-label (name, address, time ...).
	 *
	 * @param array  $field   Field.
	 * @param string $key     Short key for the class (first, last, street ...).
	 * @param string $control Control HTML.
	 * @param string $label   Sub label (plain text).
	 * @param string $for     Control id.
	 * @return string
	 */
	protected function sub_html( $field, $key, $control, $label, $for ) {
		$place = isset( $this->state['sub_place'] ) ? $this->state['sub_place'] : 'below';
		$cls   = 'sabdah-sublabel' . ( 'hidden' === $place ? ' screen-reader-text' : '' );
		$lab   = '<label class="' . esc_attr( $cls ) . '" for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>';
		$inner = 'above' === $place ? $lab . $control : $control . $lab;
		return '<span class="sabdah-sub sabdah-sub--' . esc_attr( sanitize_html_class( $key ) ) . '">' . $inner . '</span>';
	}

	/*
	 * ------------------------------------------------------------------
	 * Default values and dynamic population.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Value shown in the editor preview (defaults as typed, no tags replaced).
	 *
	 * @param array $field Field.
	 * @return mixed
	 */
	protected function editor_value( $field ) {
		if ( $this->is_multi_input( $field ) ) {
			$out = array();
			foreach ( $this->inputs( $field ) as $in ) {
				$out[ $in['id'] ] = isset( $in['defaultValue'] ) ? (string) $in['defaultValue'] : '';
			}
			return $out;
		}
		return (string) $this->opt( $field, 'defaultValue', '' );
	}

	/**
	 * First value on the front: dynamic population, else the default value (tags replaced).
	 * Choice fields return null when nothing is prepopulated (choices marked selected are used).
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values inputName => value (from sabdah_get_form args).
	 * @return mixed
	 */
	public function initial_value( $field, $form, $values = array() ) {
		$prepop = ! empty( $field['allowsPrepopulate'] );
		if ( $this->is_multi_input( $field ) ) {
			$out = array();
			foreach ( $this->inputs( $field ) as $in ) {
				$v = $prepop && ! empty( $in['name'] ) ? $this->prepop_value( $field, (string) $in['name'], $values ) : null;
				if ( null === $v ) {
					$v = $this->default_value( $field, $form, isset( $in['defaultValue'] ) ? (string) $in['defaultValue'] : '' );
				}
				$out[ $in['id'] ] = is_array( $v ) ? implode( ',', $v ) : (string) $v;
			}
			return $this->initial_multi( $field, $out );
		}
		if ( $prepop ) {
			$v = $this->prepop_value( $field, (string) $this->opt( $field, 'inputName', '' ), $values );
			if ( null !== $v ) {
				return $v;
			}
		}
		if ( $this->is_choice() ) {
			$d = (string) $this->opt( $field, 'defaultValue', '' );
			return '' === $d ? null : $this->default_value( $field, $form, $d );
		}
		return $this->default_value( $field, $form, (string) $this->opt( $field, 'defaultValue', '' ) );
	}

	/**
	 * Hook for multi-input types to adjust the initial value.
	 *
	 * @param array $field Field.
	 * @param array $value Value keyed by input id.
	 * @return array
	 */
	protected function initial_multi( $field, $value ) {
		return $value;
	}

	/**
	 * Default value with dynamic tags replaced and the 'sabdah_default_value' filter.
	 *
	 * @param array  $field Field.
	 * @param array  $form  Form.
	 * @param string $value Default as typed.
	 * @return string
	 */
	protected function default_value( $field, $form, $value ) {
		$value = Sabdah_Fields::replace_default_tags( (string) $value );
		/**
		 * Filter a field's default value on the front.
		 *
		 * @param string $value Value.
		 * @param array  $field Field.
		 * @param array  $form  Form.
		 */
		return apply_filters( 'sabdah_default_value', $value, $field, $form );
	}

	/**
	 * Value for dynamic population from args, then the query string, then the
	 * 'sabdah_field_value_{name}' filter. Null when there is none.
	 *
	 * @param array  $field  Field.
	 * @param string $name   Parameter name.
	 * @param array  $values Args values.
	 * @return mixed
	 */
	protected function prepop_value( $field, $name, $values ) {
		if ( '' === $name ) {
			return null;
		}
		$v = null;
		if ( isset( $values[ $name ] ) ) {
			$v = $values[ $name ];
		} elseif ( isset( $_GET[ $name ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading a public query string to fill a form.
			$v = wp_unslash( $_GET[ $name ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
		}
		if ( is_array( $v ) ) {
			$v = array_map( 'sanitize_text_field', array_map( 'strval', array_filter( $v, 'is_scalar' ) ) );
		} elseif ( null !== $v ) {
			$v = sanitize_text_field( (string) $v );
		}
		/**
		 * Filter a dynamically populated value. Return null for none.
		 *
		 * @param mixed $v     Value or null.
		 * @param array $field Field.
		 */
		return apply_filters( 'sabdah_field_value_' . sanitize_key( $name ), $v, $field );
	}

	/*
	 * ------------------------------------------------------------------
	 * Submission, validation, sanitizing.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Raw POST value by name (unslashed, not sanitized).
	 *
	 * @param string $name Name.
	 * @return mixed
	 */
	protected function post( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Front forms use a time token (B3); values are validated then sanitized by the field.
		return isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';
	}

	/**
	 * Raw submitted value: string, or for multi-input types an array keyed by input id ('1.3').
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return mixed
	 */
	public function get_value_submission( $field, $form ) {
		if ( $this->is_multi_input( $field ) ) {
			$out = array();
			foreach ( $this->inputs( $field ) as $in ) {
				$v                = $this->post( $this->input_name( $field, $this->sub_number( $in['id'] ) ) );
				$out[ $in['id'] ] = is_scalar( $v ) ? (string) $v : '';
			}
			return $out;
		}
		$v = $this->post( $this->input_name( $field ) );
		return is_scalar( $v ) ? (string) $v : '';
	}

	/**
	 * Is a submitted value empty.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $v ) {
				if ( ! $this->is_value_empty( $field, $v ) ) {
					return false;
				}
			}
			return true;
		}
		return '' === trim( (string) $value );
	}

	/**
	 * Message for a required field left empty.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function required_message( $field ) {
		$m = trim( (string) $this->opt( $field, 'errorMessage', '' ) );
		return '' !== $m ? $m : __( 'This field is required.', 'sabdah-contact-form' );
	}

	/**
	 * Custom error message or the given one.
	 *
	 * @param array  $field Field.
	 * @param string $msg   Message.
	 * @return string
	 */
	protected function error_or( $field, $msg ) {
		$m = trim( (string) $this->opt( $field, 'errorMessage', '' ) );
		return '' !== $m ? $m : $msg;
	}

	/**
	 * Validate a submitted value. Returns '' when valid, else the message.
	 *
	 * @param array $field Field.
	 * @param mixed $value Raw value from get_value_submission().
	 * @param array $form  Form.
	 * @return string
	 */
	public function validate( $field, $value, $form ) {
		if ( ! $this->has_input() ) {
			return '';
		}
		if ( $this->is_value_empty( $field, $value ) ) {
			return $this->is_required( $field ) ? $this->required_message( $field ) : '';
		}
		$msg = $this->validate_value( $field, $value, $form );
		if ( '' === $msg && ! empty( $field['noDuplicates'] ) && $this->is_duplicate( $field, $value, $form ) ) {
			$msg = $this->error_or( $field, __( 'This value is already used. Please enter a different one.', 'sabdah-contact-form' ) );
		}
		/**
		 * Filter one field's validation message ('' = valid).
		 *
		 * @param string $msg   Message.
		 * @param mixed  $value Value.
		 * @param array  $field Field.
		 * @param array  $form  Form.
		 */
		return (string) apply_filters( 'sabdah_field_validation', $msg, $value, $field, $form );
	}

	/**
	 * Type checks on a non-empty value.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		return '';
	}

	/**
	 * Check max and min length (characters, after trim; a line break counts as one).
	 *
	 * @param array  $field Field (maxLength, minLength).
	 * @param string $value Value.
	 * @return string
	 */
	protected function check_max_length( $field, $value ) {
		return Sabdah_Fields::length_error( $field, $value );
	}

	/**
	 * Multibyte safe length.
	 *
	 * @param string $s String.
	 * @return int
	 */
	protected function strlen( $s ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
	}

	/**
	 * Has another active entry of this form the same value. When $form['sabdah_entry_id'] is set
	 * (editing an entry), that entry is ignored.
	 *
	 * @param array $field Field.
	 * @param mixed $value Raw value.
	 * @param array $form  Form.
	 * @return bool
	 */
	protected function is_duplicate( $field, $value, $form ) {
		if ( ! class_exists( 'Sabdah_Entries' ) || empty( $form['id'] ) ) {
			return false;
		}
		$clean = $this->sanitize( $field, $value );
		if ( ! is_scalar( $clean ) || '' === (string) $clean ) {
			return false;
		}
		$res  = Sabdah_Entries::query(
			(int) $form['id'],
			array(
				'status'        => 'active',
				'per_page'      => 2,
				'field_filters' => array(
					array(
						'key'      => (string) (int) $field['id'],
						'operator' => 'is',
						'value'    => (string) $clean,
					),
				),
			)
		);
		$skip = isset( $form['sabdah_entry_id'] ) ? (int) $form['sabdah_entry_id'] : 0;
		foreach ( $res['entries'] as $e ) {
			if ( (int) $e['id'] !== $skip ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Value to store: a string (saved under the field id) or, for multi-input types, an array
	 * keyed by input id. Lists (multiselect, list, multiple files, image choice multiple) are
	 * returned as a JSON string.
	 *
	 * @param array $field Field.
	 * @param mixed $value Raw value.
	 * @return string|array
	 */
	public function sanitize( $field, $value ) {
		if ( $this->is_multi_input( $field ) ) {
			$out = array();
			foreach ( $this->inputs( $field ) as $in ) {
				$out[ $in['id'] ] = isset( $value[ $in['id'] ] ) && is_scalar( $value[ $in['id'] ] ) ? sanitize_text_field( (string) $value[ $in['id'] ] ) : '';
			}
			return $out;
		}
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	/*
	 * ------------------------------------------------------------------
	 * Reading stored values.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Stored value: string, or array keyed by input id for multi-input types.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string|array
	 */
	public function entry_value( $field, $entry ) {
		if ( $this->is_multi_input( $field ) ) {
			$out = array();
			foreach ( $this->inputs( $field ) as $in ) {
				$out[ $in['id'] ] = isset( $entry[ $in['id'] ] ) ? (string) $entry[ $in['id'] ] : '';
			}
			return $out;
		}
		$k = (string) (int) $field['id'];
		return isset( $entry[ $k ] ) && is_scalar( $entry[ $k ] ) ? (string) $entry[ $k ] : '';
	}

	/**
	 * Values for logic: key => value (see Sabdah_Fields::values_from_entry()).
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function entry_values( $field, $entry ) {
		$v = $this->entry_value( $field, $entry );
		if ( is_array( $v ) ) {
			$out = array( (string) (int) $field['id'] => $this->display( $field, $entry, 'text' ) );
			foreach ( $v as $k => $x ) {
				$out[ (string) $k ] = $x;
			}
			return $out;
		}
		return array( (string) (int) $field['id'] => $v );
	}

	/**
	 * Is the stored value empty.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return bool
	 */
	public function is_empty( $field, $entry ) {
		return $this->is_value_empty( $field, $this->entry_value( $field, $entry ) );
	}

	/**
	 * Formatted value for entry detail, lists and emails.
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$v = $this->entry_value( $field, $entry );
		if ( is_array( $v ) ) {
			$v = implode( ' ', array_filter( array_map( 'trim', $v ), 'strlen' ) );
		}
		return 'html' === $format ? esc_html( $v ) : (string) $v;
	}

	/**
	 * Plain value for CSV (multi-input: combined).
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return $this->display( $field, $entry, 'text' );
	}

	/**
	 * CSV columns: key => label. Multi-input: the combined column (field id) and one per visible
	 * sub input.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function export_columns( $field ) {
		$label = Sabdah_Fields::label( $field );
		$cols  = array( (string) (int) $field['id'] => $label );
		if ( $this->is_multi_input( $field ) ) {
			foreach ( $this->inputs( $field ) as $in ) {
				if ( empty( $in['isHidden'] ) ) {
					$cols[ (string) $in['id'] ] = $label . ' (' . $in['label'] . ')';
				}
			}
		}
		return $cols;
	}

	/**
	 * Value for one export column key from export_columns().
	 *
	 * @param array  $field Field.
	 * @param array  $entry Entry.
	 * @param string $key   Column key.
	 * @return string
	 */
	public function export_value( $field, $entry, $key ) {
		if ( (string) $key === (string) (int) $field['id'] ) {
			return $this->export( $field, $entry );
		}
		return isset( $entry[ (string) $key ] ) && is_scalar( $entry[ (string) $key ] ) ? (string) $entry[ (string) $key ] : '';
	}

	/**
	 * Targets for conditional logic rule builders: list of array( key, label, choices ), where
	 * choices is a list of array( text, value ) (empty = free text).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function conditional_choices( $field ) {
		if ( ! $this->has_input() ) {
			return array();
		}
		$label = Sabdah_Fields::label( $field );
		$out   = array(
			array(
				'key'     => (string) (int) $field['id'],
				'label'   => $label,
				'choices' => array(),
			),
		);
		if ( $this->is_multi_input( $field ) ) {
			foreach ( $this->inputs( $field ) as $in ) {
				if ( empty( $in['isHidden'] ) ) {
					$out[] = array(
						'key'     => (string) $in['id'],
						'label'   => $label . ' (' . $in['label'] . ')',
						'choices' => isset( $in['choices'] ) ? $this->simple_choices( $in['choices'] ) : array(),
					);
				}
			}
		}
		return $out;
	}

	/**
	 * Choices as list of text/value.
	 *
	 * @param array $choices Choices.
	 * @return array
	 */
	protected function simple_choices( $choices ) {
		$out = array();
		foreach ( (array) $choices as $c ) {
			if ( is_array( $c ) ) {
				$text  = isset( $c['text'] ) ? (string) $c['text'] : '';
				$out[] = array(
					'text'  => $text,
					'value' => isset( $c['value'] ) && '' !== (string) $c['value'] ? (string) $c['value'] : $text,
				);
			} else {
				$out[] = array(
					'text'  => (string) $c,
					'value' => (string) $c,
				);
			}
		}
		return $out;
	}

	/**
	 * Choices with value filled (value = text when "show values" is off or value is empty).
	 *
	 * @param array $field Field.
	 * @return array list of array( text, value, isSelected, imageUrl )
	 */
	public function choices( $field ) {
		$out  = array();
		$vals = ! empty( $field['enableChoiceValue'] );
		foreach ( isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array() as $c ) {
			if ( ! is_array( $c ) ) {
				$c = array( 'text' => (string) $c );
			}
			$text  = isset( $c['text'] ) ? (string) $c['text'] : '';
			$value = isset( $c['value'] ) ? (string) $c['value'] : '';
			$out[] = array(
				'text'       => $text,
				'value'      => $vals && '' !== $value ? $value : ( '' !== $value && $value !== $text && ! isset( $field['enableChoiceValue'] ) ? $value : $text ),
				'isSelected' => ! empty( $c['isSelected'] ),
				'imageUrl'   => isset( $c['imageUrl'] ) ? (string) $c['imageUrl'] : '',
			);
		}
		return $out;
	}

	/**
	 * Values of all choices.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	protected function choice_values( $field ) {
		return wp_list_pluck( $this->choices( $field ), 'value' );
	}

	/**
	 * Text of the choice with this value (the value itself when none matches).
	 *
	 * @param array  $field Field.
	 * @param string $value Value.
	 * @return string
	 */
	public function choice_text( $field, $value ) {
		foreach ( $this->choices( $field ) as $c ) {
			if ( (string) $c['value'] === (string) $value ) {
				return $c['text'];
			}
		}
		return (string) $value;
	}

	/**
	 * Class for choice columns: sabdah-choices--cols-1|2|3|inline.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function columns_class( $field ) {
		$c = (string) $this->opt( $field, 'choiceColumns', '1' );
		return 'sabdah-choices--' . ( 'inline' === $c ? 'inline' : 'cols-' . max( 1, min( 3, (int) $c ) ) );
	}

	/**
	 * Decode a stored list value (JSON array string, comma list or array) to a list of strings.
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	protected function to_list( $value ) {
		if ( is_array( $value ) ) {
			return array_values( array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
		}
		$value = (string) $value;
		if ( '' === $value ) {
			return array();
		}
		if ( '[' === substr( $value, 0, 1 ) ) {
			$d = json_decode( $value, true );
			if ( is_array( $d ) ) {
				return array_values( array_map( 'strval', array_filter( $d, 'is_scalar' ) ) );
			}
		}
		return array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) );
	}

	/**
	 * Merge saved sub inputs over default sub inputs (by id).
	 *
	 * @param array $field    Field.
	 * @param array $defaults List of default inputs (id, label, ...).
	 * @return array
	 */
	protected function merge_inputs( $field, $defaults ) {
		$saved = array();
		foreach ( isset( $field['inputs'] ) && is_array( $field['inputs'] ) ? $field['inputs'] : array() as $in ) {
			if ( is_array( $in ) && isset( $in['id'] ) ) {
				$saved[ (string) $in['id'] ] = $in;
			}
		}
		$out = array();
		foreach ( $defaults as $d ) {
			$in = isset( $saved[ $d['id'] ] ) ? $saved[ $d['id'] ] + $d : $d;
			if ( ! empty( $in['customLabel'] ) ) {
				$in['label'] = (string) $in['customLabel'];
			} else {
				$in['label'] = $d['label'];
			}
			$in += array(
				'placeholder'  => '',
				'defaultValue' => '',
				'isHidden'     => 0,
				'autocomplete' => '',
				'name'         => '',
			);
			$out[] = $in;
		}
		return $out;
	}
}

Sabdah_Fields::load();
