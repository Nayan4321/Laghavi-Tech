<?php
/**
 * Form settings screens: left nav + Form Settings, Confirmations, Notifications and Personal Data.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Form settings.
 */
class Sabdah_Form_Settings {

	const NONCE = 'sabdah_form_settings';

	/**
	 * Notices for this request.
	 *
	 * @var array
	 */
	private static $notices = array();

	/**
	 * Field errors for this request: key => message.
	 *
	 * @var array
	 */
	private static $errors = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_sabdah_toggle_notification', array( __CLASS__, 'ajax_toggle_notification' ) );
	}

	/* ---------------------------------------------------------------------
	 * Navigation
	 * ------------------------------------------------------------------- */

	/**
	 * URL of a settings subview.
	 *
	 * @param int    $form_id Form id.
	 * @param string $subview Subview.
	 * @param array  $extra   More args.
	 * @return string
	 */
	public static function url( $form_id, $subview = 'settings', $extra = array() ) {
		return Sabdah_Admin::url(
			array_merge(
				array(
					'id'      => (int) $form_id,
					'view'    => 'settings',
					'subview' => $subview,
				),
				$extra
			)
		);
	}

	/**
	 * Left nav items. Filter 'sabdah_form_settings_tabs' lets add-ons add items.
	 *
	 * @param array $form Form.
	 * @return array key => array( label, icon, url )
	 */
	public static function tabs( $form ) {
		$id   = (int) $form['id'];
		$tabs = array(
			'settings'      => array(
				'label' => __( 'Form Settings', 'sabdah-contact-form' ),
				'icon'  => 'dashicons-admin-generic',
				'url'   => self::url( $id, 'settings' ),
			),
			'confirmation'  => array(
				'label' => __( 'Confirmations', 'sabdah-contact-form' ),
				'icon'  => 'dashicons-yes-alt',
				'url'   => self::url( $id, 'confirmation' ),
			),
			'notification'  => array(
				'label' => __( 'Notifications', 'sabdah-contact-form' ),
				'icon'  => 'dashicons-flag',
				'url'   => self::url( $id, 'notification' ),
			),
			'personal-data' => array(
				'label' => __( 'Personal Data', 'sabdah-contact-form' ),
				'icon'  => 'dashicons-groups',
				'url'   => self::url( $id, 'personal-data' ),
			),
		);
		/**
		 * Filter the form settings nav. Items: key => array( 'label', 'icon' (dashicons class), 'url' ).
		 *
		 * @param array $tabs Tabs.
		 * @param array $form Form.
		 */
		$tabs = (array) apply_filters( 'sabdah_form_settings_tabs', $tabs, $form );
		$has_design = isset( $tabs['design'] );
		foreach ( $tabs as $t ) {
			if ( is_array( $t ) && isset( $t['key'] ) && 'design' === $t['key'] ) {
				$has_design = true;
			}
		}
		if ( ! $has_design && class_exists( 'Sabdah_Design_Admin' ) ) {
			$tabs['design'] = array(
				'label' => __( 'Design', 'sabdah-contact-form' ),
				'icon'  => 'dashicons-art',
				'url'   => self::url( $id, 'design' ),
			);
		}
		// Normalise items and keep Design right after Notifications and Personal Data last.
		$out = array();
		foreach ( $tabs as $key => $tab ) {
			if ( ! is_array( $tab ) ) {
				continue;
			}
			$key         = isset( $tab['key'] ) ? sanitize_key( $tab['key'] ) : (string) $key;
			$out[ $key ] = array(
				'key'   => $key,
				'label' => isset( $tab['label'] ) ? $tab['label'] : ( isset( $tab[0] ) ? $tab[0] : $key ),
				'url'   => isset( $tab['url'] ) ? $tab['url'] : ( isset( $tab[1] ) ? $tab[1] : self::url( $id, $key ) ),
				'icon'  => isset( $tab['icon'] ) ? $tab['icon'] : ( isset( $tab[2] ) ? $tab[2] : 'dashicons-admin-generic' ),
			);
		}
		$order = array( 'settings', 'confirmation', 'notification', 'design' );
		$final = array();
		foreach ( $order as $key ) {
			if ( isset( $out[ $key ] ) ) {
				$final[ $key ] = $out[ $key ];
			}
		}
		foreach ( $out as $key => $tab ) {
			if ( ! isset( $final[ $key ] ) && 'personal-data' !== $key ) {
				$final[ $key ] = $tab;
			}
		}
		if ( isset( $out['personal-data'] ) ) {
			$final['personal-data'] = $out['personal-data'];
		}
		return $final;
	}

	/**
	 * Print the page chrome, the left nav and open the content column.
	 * Other screens in the settings area (Design) can use it too: open() ... close().
	 *
	 * @param array  $form   Form.
	 * @param string $active Active nav key.
	 */
	public static function open( $form, $active ) {
		Sabdah_Admin::header( $form, 'settings' );
		echo '<div class="sabdah-split sabdah-fs">';
		echo '<nav class="sabdah-fs__nav" aria-label="' . esc_attr__( 'Form settings menu', 'sabdah-contact-form' ) . '"><ul class="sabdah-subnav">';
		foreach ( self::tabs( $form ) as $key => $tab ) {
			$is = $key === $active;
			echo '<li><a href="' . esc_url( $tab['url'] ) . '" class="' . ( $is ? 'is-active' : '' ) . '"' . ( $is ? ' aria-current="page"' : '' ) . '><span class="dashicons ' . esc_attr( $tab['icon'] ) . '" aria-hidden="true"></span> ' . esc_html( $tab['label'] ) . '</a></li>';
		}
		echo '</ul></nav><div class="sabdah-fs__main">';
		foreach ( self::$notices as $n ) {
			echo Sabdah_Admin::notice( $n[0], $n[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
		}
		self::$notices = array();
	}

	/**
	 * Close what open() started.
	 */
	public static function close() {
		echo '</div></div>';
		Sabdah_Admin::footer();
	}

	/**
	 * Render a subview.
	 *
	 * @param array  $form    Form.
	 * @param string $subview settings|confirmation|notification|personal-data.
	 */
	public static function render( $form, $subview = 'settings' ) {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		$c = Sabdah_Admin::current();
		self::flash_notice();
		switch ( $subview ) {
			case 'confirmation':
				if ( '' !== $c['cid'] ) {
					self::confirmation_edit( $form, $c['cid'] );
				} else {
					self::confirmations_list( $form );
				}
				break;
			case 'notification':
				if ( '' !== $c['nid'] ) {
					self::notification_edit( $form, $c['nid'] );
				} else {
					self::notifications_list( $form );
				}
				break;
			case 'personal-data':
				self::personal_data( $form );
				break;
			default:
				self::form_settings( $form );
		}
	}

	/**
	 * Notice from a redirect (?sabdah_msg=...).
	 */
	private static function flash_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a fixed message.
		$msg  = isset( $_GET['sabdah_msg'] ) ? sanitize_key( wp_unslash( $_GET['sabdah_msg'] ) ) : '';
		$list = array(
			'conf_deleted'     => __( 'Confirmation deleted.', 'sabdah-contact-form' ),
			'conf_duplicated'  => __( 'Confirmation copied.', 'sabdah-contact-form' ),
			'notif_deleted'    => __( 'Notification deleted.', 'sabdah-contact-form' ),
			'notif_duplicated' => __( 'Notification copied.', 'sabdah-contact-form' ),
		);
		if ( isset( $list[ $msg ] ) ) {
			self::$notices[] = array( $list[ $msg ], 'success' );
		}
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------- */

	/**
	 * Is the current screen one of ours.
	 *
	 * @return bool
	 */
	private static function is_screen() {
		$c = Sabdah_Admin::current();
		return 'sabdah' === $c['page'] && $c['id'] && 'settings' === $c['view'];
	}

	/**
	 * Enqueue CSS and JS.
	 */
	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		$c    = Sabdah_Admin::current();
		$form = Sabdah_Forms::get( $c['id'] );
		if ( ! $form ) {
			return;
		}
		wp_enqueue_style( 'sabdah-form-settings', SABDAH_URL . 'assets/css/form-settings.css', array( 'sabdah-admin' ), SABDAH_VERSION );
		$sub = '' !== $c['subview'] ? $c['subview'] : 'settings';
		if ( ( 'confirmation' === $sub && '' !== $c['cid'] ) || ( 'notification' === $sub && '' !== $c['nid'] ) ) {
			wp_enqueue_editor();
			wp_enqueue_media();
		}
		if ( 'settings' === $sub ) {
			wp_enqueue_media();
		}
		wp_enqueue_script( 'sabdah-form-settings', SABDAH_URL . 'assets/js/form-settings.js', array( 'jquery' ), SABDAH_VERSION, true );
		wp_localize_script( 'sabdah-form-settings', 'SabdahFormSettings', self::script_data( $form ) );
	}

	/**
	 * Data for the script.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function script_data( $form ) {
		$tags = array();
		foreach ( Sabdah_Merge_Tags::groups( $form ) as $label => $items ) {
			$list = array();
			foreach ( $items as $tag => $text ) {
				$list[] = array(
					'tag'   => (string) $tag,
					'label' => (string) $text,
				);
			}
			$tags[] = array(
				'label' => (string) $label,
				'tags'  => $list,
			);
		}
		return array(
			'formId'     => (int) $form['id'],
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( self::NONCE ),
			'fields'     => self::logic_fields( $form ),
			'tags'       => $tags,
			'siteDomain' => self::site_domain(),
			'operators'  => self::operators(),
			'i18n'       => array(
				'show'         => __( 'Show', 'sabdah-contact-form' ),
				'hide'         => __( 'Hide', 'sabdah-contact-form' ),
				'all'          => __( 'All', 'sabdah-contact-form' ),
				'any'          => __( 'Any', 'sabdah-contact-form' ),
				'ifMatch'      => __( 'if %s of the following match:', 'sabdah-contact-form' ),
				'sendIf'       => __( 'Use this %1$s if %2$s of the following match:', 'sabdah-contact-form' ),
				'enterValue'   => __( 'Enter a value', 'sabdah-contact-form' ),
				'addRule'      => __( 'Add a rule', 'sabdah-contact-form' ),
				'removeRule'   => __( 'Remove this rule', 'sabdah-contact-form' ),
				'noFields'     => __( 'Add fields to the form first. Conditional logic needs at least one field.', 'sabdah-contact-form' ),
				'sendTo'       => __( 'Send to', 'sabdah-contact-form' ),
				'if'           => __( 'if', 'sabdah-contact-form' ),
				'email'        => __( 'Email address', 'sabdah-contact-form' ),
				'mergeTags'    => __( 'Insert merge tag', 'sabdah-contact-form' ),
				'search'       => __( 'Search merge tags', 'sabdah-contact-form' ),
				'noTags'       => __( 'No merge tags found.', 'sabdah-contact-form' ),
				'fromWarning'  => __( 'This From Email is not on your site\'s domain (%s). Many mail servers mark such email as spam or block it. Use an address like wordpress@%s and put the visitor\'s email in Reply To.', 'sabdah-contact-form' ),
				'toggleFailed' => __( 'Could not change the notification. Please reload the page and try again.', 'sabdah-contact-form' ),
				'active'       => __( 'Active', 'sabdah-contact-form' ),
				'inactive'     => __( 'Inactive', 'sabdah-contact-form' ),
				'chooseImage'  => __( 'Choose an image', 'sabdah-contact-form' ),
				'useImage'     => __( 'Use this image', 'sabdah-contact-form' ),
			),
		);
	}

	/**
	 * Rule operators.
	 *
	 * @return array
	 */
	public static function operators() {
		return array(
			'is'          => __( 'is', 'sabdah-contact-form' ),
			'isnot'       => __( 'is not', 'sabdah-contact-form' ),
			'>'           => __( 'greater than', 'sabdah-contact-form' ),
			'<'           => __( 'less than', 'sabdah-contact-form' ),
			'contains'    => __( 'contains', 'sabdah-contact-form' ),
			'starts_with' => __( 'starts with', 'sabdah-contact-form' ),
			'ends_with'   => __( 'ends with', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Site domain without www.
	 *
	 * @return string
	 */
	public static function site_domain() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return preg_replace( '/^www\./i', '', strtolower( $host ) );
	}

	/**
	 * Fields usable in rule builders: list of array( id, label, choices[ text, value ] ).
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function logic_fields( $form ) {
		$out = array();
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			if ( ! Sabdah_Merge_Tags::has_input( $field ) ) {
				continue;
			}
			$obj = Sabdah_Merge_Tags::field_object( $field );
			if ( $obj && method_exists( $obj, 'conditional_choices' ) ) {
				$items = $obj->conditional_choices( $field );
				if ( is_array( $items ) ) {
					foreach ( $items as $item ) {
						$norm = self::normalise_logic_item( $item, $field );
						if ( $norm ) {
							$out[] = $norm;
						}
					}
					continue;
				}
			}
			$type  = isset( $field['type'] ) ? $field['type'] : '';
			$label = Sabdah_Merge_Tags::field_label( $field );
			if ( in_array( $type, array( 'name', 'address' ), true ) ) {
				foreach ( Sabdah_Merge_Tags::inputs( $field ) as $input ) {
					if ( empty( $input['id'] ) || ! empty( $input['isHidden'] ) ) {
						continue;
					}
					$out[] = array(
						'id'      => (string) $input['id'],
						'label'   => Sabdah_Merge_Tags::field_label( $field, (string) $input['id'] ),
						'choices' => array(),
					);
				}
				continue;
			}
			if ( 'consent' === $type ) {
				$out[] = array(
					'id'      => $field['id'] . '.1',
					'label'   => $label,
					'choices' => array(
						array(
							'text'  => __( 'Checked', 'sabdah-contact-form' ),
							'value' => '1',
						),
					),
				);
				continue;
			}
			$out[] = array(
				'id'      => (string) $field['id'],
				'label'   => $label,
				'choices' => self::normalise_choices( isset( $field['choices'] ) ? $field['choices'] : array() ),
			);
		}
		return $out;
	}

	/**
	 * Normalise an item returned by a field class conditional_choices().
	 *
	 * @param mixed $item  Item: array( key, label, choices ) or keyed array.
	 * @param array $field Field.
	 * @return array|null
	 */
	private static function normalise_logic_item( $item, $field ) {
		if ( ! is_array( $item ) ) {
			return null;
		}
		$key     = isset( $item['key'] ) ? $item['key'] : ( isset( $item['id'] ) ? $item['id'] : ( isset( $item[0] ) ? $item[0] : $field['id'] ) );
		$label   = isset( $item['label'] ) ? $item['label'] : ( isset( $item[1] ) ? $item[1] : Sabdah_Merge_Tags::field_label( $field ) );
		$choices = isset( $item['choices'] ) ? $item['choices'] : ( isset( $item[2] ) ? $item[2] : array() );
		return array(
			'id'      => (string) $key,
			'label'   => wp_strip_all_tags( (string) $label ),
			'choices' => self::normalise_choices( $choices ),
		);
	}

	/**
	 * Choices to a list of array( text, value ).
	 *
	 * @param mixed $choices Choices.
	 * @return array
	 */
	private static function normalise_choices( $choices ) {
		$out = array();
		foreach ( (array) $choices as $k => $c ) {
			if ( is_array( $c ) ) {
				$text  = isset( $c['text'] ) ? (string) $c['text'] : ( isset( $c['label'] ) ? (string) $c['label'] : '' );
				$value = isset( $c['value'] ) && '' !== (string) $c['value'] ? (string) $c['value'] : $text;
			} else {
				$text  = (string) $c;
				$value = is_string( $k ) ? $k : $text;
			}
			$out[] = array(
				'text'  => wp_strip_all_tags( $text ),
				'value' => $value,
			);
		}
		return $out;
	}

	/**
	 * Fields of some types.
	 *
	 * @param array $form  Form.
	 * @param array $types Types.
	 * @return array id => label
	 */
	public static function fields_of_type( $form, $types ) {
		$out = array();
		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			if ( in_array( isset( $field['type'] ) ? $field['type'] : '', (array) $types, true ) ) {
				$out[ (string) $field['id'] ] = Sabdah_Merge_Tags::field_label( $field );
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Small markup helpers
	 * ------------------------------------------------------------------- */

	/**
	 * Help tip.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function tip( $text ) {
		return '<span class="sabdah-tip" tabindex="0" aria-label="' . esc_attr( $text ) . '">?<span class="sabdah-tip__text" aria-hidden="true">' . esc_html( $text ) . '</span></span>';
	}

	/**
	 * Open a card.
	 *
	 * @param string $title Title.
	 * @param string $id    Anchor id.
	 */
	private static function card_open( $title, $id = '' ) {
		echo '<section class="sabdah-card"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html( $title ) . '</h2></div><div class="sabdah-card__body">';
	}

	/**
	 * Close a card.
	 */
	private static function card_close() {
		echo '</div></section>';
	}

	/**
	 * Row label.
	 *
	 * @param string $for      Input id.
	 * @param string $label    Label.
	 * @param string $tip      Tip text.
	 * @param bool   $required Required mark.
	 */
	private static function label( $for, $label, $tip = '', $required = false ) {
		echo '<label class="sabdah-label" for="' . esc_attr( $for ) . '">' . esc_html( $label );
		if ( $required ) {
			echo ' <span class="sabdah-req">' . esc_html__( '(Required)', 'sabdah-contact-form' ) . '</span>';
		}
		if ( $tip ) {
			echo self::tip( $tip ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		}
		echo '</label>';
	}

	/**
	 * Field error text.
	 *
	 * @param string $key Error key.
	 */
	private static function error( $key ) {
		if ( isset( self::$errors[ $key ] ) ) {
			echo '<p class="sabdah-field-error" role="alert">' . esc_html( self::$errors[ $key ] ) . '</p>';
		}
	}

	/**
	 * Toggle switch.
	 *
	 * @param string $name    Input name.
	 * @param bool   $checked Checked.
	 * @param string $text    Label text.
	 * @param string $id      Id.
	 * @param string $extra   Extra attributes (already escaped).
	 */
	public static function toggle( $name, $checked, $text, $id = '', $extra = '' ) {
		$id = $id ? $id : 'sabdah-' . sanitize_html_class( str_replace( array( '[', ']' ), '-', $name ) );
		echo '<label class="sabdah-toggle" for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $checked, true, false ) . ' ' . $extra . ' /><span class="sabdah-toggle__ui" aria-hidden="true"></span><span class="sabdah-toggle__text">' . esc_html( $text ) . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is built from escaped parts by callers.
	}

	/**
	 * Select.
	 *
	 * @param string $name    Name.
	 * @param string $id      Id.
	 * @param array  $options value => label.
	 * @param string $value   Current.
	 * @param string $class   Class.
	 */
	private static function select( $name, $id, $options, $value, $class = 'sabdah-wide' ) {
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '">';
		foreach ( $options as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Radio group.
	 *
	 * @param string $name    Name.
	 * @param array  $options value => label.
	 * @param string $value   Current.
	 * @param string $class   Extra class.
	 */
	private static function radios( $name, $options, $value, $class = '' ) {
		echo '<div class="sabdah-radios ' . esc_attr( $class ) . '">';
		foreach ( $options as $k => $label ) {
			$id = 'sabdah-' . sanitize_html_class( str_replace( array( '[', ']' ), '-', $name ) ) . '-' . sanitize_html_class( $k );
			echo '<label class="sabdah-radio" for="' . esc_attr( $id ) . '"><input type="radio" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( (string) $value, (string) $k, false ) . ' /> <span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div>';
	}

	/**
	 * Merge tag button for an input.
	 *
	 * @param string $target Target input id.
	 * @param bool   $editor Target is a wp_editor.
	 * @return string
	 */
	public static function merge_tag_button( $target, $editor = false ) {
		return '<button type="button" class="sabdah-mt-btn" data-sabdah-mt="' . esc_attr( $target ) . '"' . ( $editor ? ' data-sabdah-mt-editor="1"' : '' ) . ' aria-haspopup="listbox" aria-expanded="false" title="' . esc_attr__( 'Insert merge tag', 'sabdah-contact-form' ) . '"><span class="sabdah-mt-btn__icon" aria-hidden="true">{..}</span><span class="screen-reader-text">' . esc_html__( 'Insert merge tag', 'sabdah-contact-form' ) . '</span></button>';
	}

	/**
	 * Text input with optional merge tag button.
	 *
	 * @param string $name  Name.
	 * @param string $id    Id.
	 * @param string $value Value.
	 * @param bool   $tags  Show merge tags.
	 * @param string $type  Input type.
	 * @param string $extra Extra attributes (escaped).
	 */
	private static function text( $name, $id, $value, $tags = false, $type = 'text', $extra = '' ) {
		echo '<div class="sabdah-input-row' . ( $tags ? ' sabdah-input-row--tags' : '' ) . '"><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $value ) . '" class="sabdah-wide" ' . $extra . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is escaped by callers.
		if ( $tags ) {
			echo self::merge_tag_button( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in merge_tag_button().
		}
		echo '</div>';
	}

	/**
	 * Conditional logic builder markup.
	 *
	 * @param string     $name   Hidden input name.
	 * @param array|null $logic  Current logic.
	 * @param string     $object Object word ("button", "confirmation", "notification").
	 * @param bool       $action Show the Show/Hide select.
	 * @param string     $id     Id base.
	 */
	private static function logic_box( $name, $logic, $object, $action, $id ) {
		$enabled = is_array( $logic ) && ! empty( $logic['rules'] );
		echo '<div class="sabdah-logic" data-object="' . esc_attr( $object ) . '" data-action="' . ( $action ? '1' : '0' ) . '">';
		echo '<label class="sabdah-check" for="' . esc_attr( $id ) . '-on"><input type="checkbox" id="' . esc_attr( $id ) . '-on" class="sabdah-logic__enable"' . checked( $enabled, true, false ) . ' /> ' . esc_html__( 'Enable conditional logic', 'sabdah-contact-form' ) . '</label>';
		echo '<input type="hidden" class="sabdah-logic__value" name="' . esc_attr( $name ) . '" value="' . esc_attr( $enabled ? wp_json_encode( $logic ) : '' ) . '" />';
		echo '<div class="sabdah-logic__box"' . ( $enabled ? '' : ' hidden' ) . '></div>';
		echo '</div>';
	}

	/**
	 * Clean logic posted as JSON.
	 *
	 * @param string $json   JSON.
	 * @param bool   $action Keep actionType.
	 * @return array|null
	 */
	public static function sanitize_logic( $json, $action = false ) {
		$data = is_array( $json ) ? $json : json_decode( (string) $json, true );
		if ( ! is_array( $data ) || empty( $data['rules'] ) || ! is_array( $data['rules'] ) ) {
			return null;
		}
		$ops   = array_keys( self::operators() );
		$rules = array();
		foreach ( $data['rules'] as $r ) {
			if ( ! is_array( $r ) || ! isset( $r['fieldId'] ) || ! preg_match( '/^\d+(\.\d+)?$/', (string) $r['fieldId'] ) ) {
				continue;
			}
			$rules[] = array(
				'fieldId'  => (string) $r['fieldId'],
				'operator' => isset( $r['operator'] ) && in_array( $r['operator'], $ops, true ) ? $r['operator'] : 'is',
				'value'    => isset( $r['value'] ) ? sanitize_text_field( (string) $r['value'] ) : '',
			);
		}
		if ( ! $rules ) {
			return null;
		}
		$out = array(
			'logicType' => isset( $data['logicType'] ) && 'any' === $data['logicType'] ? 'any' : 'all',
			'rules'     => $rules,
		);
		if ( $action ) {
			$out = array( 'actionType' => isset( $data['actionType'] ) && 'hide' === $data['actionType'] ? 'hide' : 'show' ) + $out;
		}
		return $out;
	}

	/**
	 * Clean routing rules posted as JSON.
	 *
	 * @param string $json JSON.
	 * @return array
	 */
	public static function sanitize_routing( $json ) {
		$data = json_decode( (string) $json, true );
		$ops  = array_keys( self::operators() );
		$out  = array();
		foreach ( is_array( $data ) ? $data : array() as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$email = isset( $r['email'] ) ? self::sanitize_email_list( $r['email'] ) : '';
			if ( '' === $email ) {
				continue;
			}
			$out[] = array(
				'email'    => $email,
				'fieldId'  => isset( $r['fieldId'] ) && preg_match( '/^\d+(\.\d+)?$/', (string) $r['fieldId'] ) ? (string) $r['fieldId'] : '',
				'operator' => isset( $r['operator'] ) && in_array( $r['operator'], $ops, true ) ? $r['operator'] : 'is',
				'value'    => isset( $r['value'] ) ? sanitize_text_field( (string) $r['value'] ) : '',
			);
		}
		return $out;
	}

	/**
	 * Clean a list of emails and merge tags.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function sanitize_email_list( $value ) {
		$parts = array();
		foreach ( preg_split( '/[,;]+/', (string) $value ) as $p ) {
			$p = trim( sanitize_text_field( $p ) );
			if ( '' === $p ) {
				continue;
			}
			if ( preg_match( '/^\{[^{}]+\}$/', $p ) ) {
				$parts[] = $p;
			} elseif ( is_email( $p ) ) {
				$parts[] = sanitize_email( $p );
			} else {
				$parts[] = $p; // Kept so the person can fix it; validation reports it.
			}
		}
		return implode( ', ', $parts );
	}

	/**
	 * Is a list of emails / merge tags valid.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	private static function valid_email_list( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return false;
		}
		foreach ( preg_split( '/[,;]+/', $value ) as $p ) {
			$p = trim( $p );
			if ( '' !== $p && ! is_email( $p ) && ! preg_match( '/^\{[^{}]+\}$/', $p ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Posted value.
	 *
	 * @param array  $src Source.
	 * @param string $key Key.
	 * @param mixed  $def Default.
	 * @return mixed
	 */
	private static function p( $src, $key, $def = '' ) {
		return isset( $src[ $key ] ) ? $src[ $key ] : $def;
	}

	/**
	 * Check the nonce of a POST.
	 *
	 * @param string $action Action.
	 * @return bool
	 */
	private static function posted( $action ) {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST['sabdah_fs_action'] ) || $action !== $_POST['sabdah_fs_action'] ) {
			return false;
		}
		check_admin_referer( self::NONCE . '_' . $action, '_sabdah_nonce' );
		return current_user_can( Sabdah_Admin::CAP );
	}

	/**
	 * Hidden nonce + action.
	 *
	 * @param string $action Action.
	 */
	private static function form_fields( $action ) {
		echo '<input type="hidden" name="sabdah_fs_action" value="' . esc_attr( $action ) . '" />';
		wp_nonce_field( self::NONCE . '_' . $action, '_sabdah_nonce' );
	}

	/**
	 * Save button.
	 *
	 * @param string $text Text.
	 */
	private static function save_button( $text ) {
		echo '<p class="sabdah-fs__submit"><button type="submit" class="sabdah-btn sabdah-btn--save">' . esc_html( $text ) . ' <span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span></button></p>';
	}

	/* ---------------------------------------------------------------------
	 * Form Settings
	 * ------------------------------------------------------------------- */

	/**
	 * Save Form Settings.
	 *
	 * @param array $form Form.
	 * @return array Form (saved or with posted values on error).
	 */
	private static function save_form_settings( $form ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in posted(); each value is sanitized below.
		$in = isset( $_POST['sabdah'] ) && is_array( $_POST['sabdah'] ) ? wp_unslash( $_POST['sabdah'] ) : array();
		$s  = $form['settings'];
		$b  = isset( $in['button'] ) && is_array( $in['button'] ) ? $in['button'] : array();

		$title = sanitize_text_field( self::p( $in, 'title' ) );
		$form['description'] = wp_kses_post( self::p( $in, 'description' ) );

		$pick = static function ( $value, $allowed, $default ) {
			return in_array( (string) $value, $allowed, true ) ? (string) $value : $default;
		};

		$s['labelPlacement']          = $pick( self::p( $in, 'labelPlacement' ), array( 'top', 'left', 'right' ), 'top' );
		$s['descriptionPlacement']    = $pick( self::p( $in, 'descriptionPlacement' ), array( 'below', 'above' ), 'below' );
		$s['validationPlacement']     = $pick( self::p( $in, 'validationPlacement' ), array( 'below', 'above' ), 'below' );
		$s['subLabelPlacement']       = $pick( self::p( $in, 'subLabelPlacement' ), array( 'below', 'above' ), 'below' );
		$s['validationSummary']       = empty( $in['validationSummary'] ) ? 0 : 1;
		$s['requiredIndicator']       = $pick( self::p( $in, 'requiredIndicator' ), array( 'text', 'asterisk', 'custom' ), 'text' );
		$s['customRequiredIndicator'] = sanitize_text_field( self::p( $in, 'customRequiredIndicator' ) );
		$s['cssClass']                = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) self::p( $in, 'cssClass' ) ) ) ) );

		$s['button'] = array(
			'type'             => $pick( self::p( $b, 'type' ), array( 'text', 'image' ), 'text' ),
			'text'             => sanitize_text_field( self::p( $b, 'text' ) ),
			'imageUrl'         => esc_url_raw( self::p( $b, 'imageUrl' ) ),
			'width'            => $pick( self::p( $b, 'width' ), array( 'auto', 'full' ), 'auto' ),
			'location'         => $pick( self::p( $b, 'location' ), array( 'bottom', 'inline' ), 'bottom' ),
			'conditionalLogic' => self::sanitize_logic( self::p( $b, 'conditionalLogic' ), true ),
		);
		if ( '' === $s['button']['text'] ) {
			$s['button']['text'] = __( 'Submit', 'sabdah-contact-form' );
		}

		$s['saveEnabled']    = empty( $in['saveEnabled'] ) ? 0 : 1;
		$s['saveButtonText'] = sanitize_text_field( self::p( $in, 'saveButtonText' ) );
		if ( '' === $s['saveButtonText'] ) {
			$s['saveButtonText'] = __( 'Save and Continue Later', 'sabdah-contact-form' );
		}

		$s['limitEntries']        = empty( $in['limitEntries'] ) ? 0 : 1;
		$count                    = self::p( $in, 'limitEntriesCount' );
		$s['limitEntriesCount']   = '' === trim( (string) $count ) ? '' : absint( $count );
		$s['limitEntriesPeriod']  = $pick( self::p( $in, 'limitEntriesPeriod' ), array( '', 'day', 'week', 'month', 'year' ), '' );
		$s['limitEntriesMessage'] = wp_kses_post( self::p( $in, 'limitEntriesMessage' ) );

		$s['scheduleForm']           = empty( $in['scheduleForm'] ) ? 0 : 1;
		$s['scheduleStart']          = self::sanitize_datetime( self::p( $in, 'scheduleStart' ) );
		$s['scheduleEnd']            = self::sanitize_datetime( self::p( $in, 'scheduleEnd' ) );
		$s['schedulePendingMessage'] = wp_kses_post( self::p( $in, 'schedulePendingMessage' ) );
		$s['scheduleMessage']        = wp_kses_post( self::p( $in, 'scheduleMessage' ) );

		$s['requireLogin']        = empty( $in['requireLogin'] ) ? 0 : 1;
		$s['requireLoginMessage'] = wp_kses_post( self::p( $in, 'requireLoginMessage' ) );

		$s['honeypot']         = empty( $in['honeypot'] ) ? 0 : 1;
		$s['honeypotAction']   = $pick( self::p( $in, 'honeypotAction' ), array( 'spam', 'abort' ), 'spam' );
		$s['speedCheck']       = empty( $in['speedCheck'] ) ? 0 : 1;
		$seconds               = (float) str_replace( ',', '.', (string) self::p( $in, 'speedThreshold', '3' ) );
		$s['speedThreshold']   = max( 500, min( 120000, (int) round( $seconds * 1000 ) ) );
		$s['linkCheck']        = $pick( self::p( $in, 'linkCheck' ), array( 'off', 'invalid', 'spam' ), 'off' );
		$s['akismet']          = isset( $in['akismet_shown'] ) ? ( empty( $in['akismet'] ) ? 0 : 1 ) : $s['akismet'];
		$s['spamConfirmation'] = empty( $in['spamConfirmation'] ) ? 0 : 1;

		$s['animation']            = empty( $in['animation'] ) ? 0 : 1;
		$s['ajax']                 = empty( $in['ajax'] ) ? 0 : 1;
		$s['scrollToConfirmation'] = empty( $in['scrollToConfirmation'] ) ? 0 : 1;

		$form['settings'] = $s;

		if ( '' === $title ) {
			self::$errors['title'] = __( 'Please enter a form title.', 'sabdah-contact-form' );
		} else {
			$form['title'] = $title;
		}
		if ( $s['limitEntries'] && ! $s['limitEntriesCount'] ) {
			self::$errors['limitEntriesCount'] = __( 'Enter how many entries the form may take.', 'sabdah-contact-form' );
		}
		if ( $s['scheduleForm'] && $s['scheduleStart'] && $s['scheduleEnd'] && strtotime( $s['scheduleEnd'] ) <= strtotime( $s['scheduleStart'] ) ) {
			self::$errors['scheduleEnd'] = __( 'The end date must be after the start date.', 'sabdah-contact-form' );
		}
		if ( 'custom' === $s['requiredIndicator'] && '' === $s['customRequiredIndicator'] ) {
			self::$errors['customRequiredIndicator'] = __( 'Enter the text for the custom required indicator.', 'sabdah-contact-form' );
		}
		if ( 'image' === $s['button']['type'] && '' === $s['button']['imageUrl'] ) {
			self::$errors['buttonImage'] = __( 'Choose an image for the button, or use a text button.', 'sabdah-contact-form' );
		}
		if ( self::$errors ) {
			self::$notices[] = array( __( 'The settings were not saved. Please fix the errors below.', 'sabdah-contact-form' ), 'error' );
			return $form;
		}
		// A spam confirmation is created the first time the setting is turned on.
		if ( $s['spamConfirmation'] ) {
			$has = false;
			foreach ( $form['confirmations'] as $c ) {
				if ( isset( $c['event'] ) && 'spam' === $c['event'] ) {
					$has = true;
				}
			}
			if ( ! $has ) {
				$c                                 = Sabdah_Confirmations::spam_confirmation();
				$form['confirmations'][ $c['id'] ] = $c;
			}
		}
		Sabdah_Forms::save( $form );
		self::$notices[] = array( __( 'Form settings saved.', 'sabdah-contact-form' ), 'success' );
		return Sabdah_Forms::get( $form['id'] );
	}

	/**
	 * Date-time from a datetime-local input to 'Y-m-d H:i'.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function sanitize_datetime( $value ) {
		$value = trim( str_replace( 'T', ' ', sanitize_text_field( (string) $value ) ) );
		if ( preg_match( '/^(\d{4}-\d{2}-\d{2})(?: (\d{2}:\d{2}))?/', $value, $m ) ) {
			return $m[1] . ' ' . ( isset( $m[2] ) ? $m[2] : '00:00' );
		}
		return '';
	}

	/**
	 * Link for the Aarye line: open, activate, install or details, by plugin status.
	 *
	 * @return array url, text
	 */
	private static function aarye_link() {
		$fallback = array( admin_url( 'plugin-install.php?s=aarye-marketing-addon&tab=search&type=term' ), __( 'Get Aarye Marketing Addon', 'sabdah-contact-form' ) );
		if ( ! class_exists( 'Sabdah_Aarye' ) ) {
			return $fallback;
		}
		$status = method_exists( 'Sabdah_Aarye', 'status' ) ? Sabdah_Aarye::status() : 'not_installed';
		if ( 'active' === $status && method_exists( 'Sabdah_Aarye', 'admin_url' ) ) {
			return array( Sabdah_Aarye::admin_url(), __( 'Open Aarye Marketing Addon', 'sabdah-contact-form' ) );
		}
		if ( 'inactive' === $status && method_exists( 'Sabdah_Aarye', 'activate_url' ) && Sabdah_Aarye::activate_url() ) {
			return array( Sabdah_Aarye::activate_url(), __( 'Activate Aarye Marketing Addon', 'sabdah-contact-form' ) );
		}
		$install = method_exists( 'Sabdah_Aarye', 'install_url' ) ? Sabdah_Aarye::install_url() : '';
		if ( '' !== $install ) {
			return array( $install, __( 'Install Aarye Marketing Addon (free)', 'sabdah-contact-form' ) );
		}
		if ( method_exists( 'Sabdah_Aarye', 'details_url' ) ) {
			return array( Sabdah_Aarye::details_url(), __( 'About Aarye Marketing Addon', 'sabdah-contact-form' ) );
		}
		return $fallback;
	}

	/**
	 * Form Settings subview.
	 *
	 * @param array $form Form.
	 */
	private static function form_settings( $form ) {
		if ( self::posted( 'form_settings' ) ) {
			$form = self::save_form_settings( $form );
		}
		$s = $form['settings'];
		$b = $s['button'];
		self::open( $form, 'settings' );
		echo '<form method="post" class="sabdah-fs-form" novalidate>';
		self::form_fields( 'form_settings' );

		// Form Basics.
		self::card_open( __( 'Form Basics', 'sabdah-contact-form' ), 'sabdah-basics' );
		echo '<div class="sabdah-row">';
		self::label( 'sabdah-title', __( 'Form Title', 'sabdah-contact-form' ), __( 'The name of the form. It shows above the form if you choose to show the title.', 'sabdah-contact-form' ), true );
		echo '<input type="text" id="sabdah-title" name="sabdah[title]" class="sabdah-wide" required value="' . esc_attr( $form['title'] ) . '" />';
		self::error( 'title' );
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-description', __( 'Form Description', 'sabdah-contact-form' ), __( 'Short text shown under the title. You can leave it empty.', 'sabdah-contact-form' ) );
		echo '<textarea id="sabdah-description" name="sabdah[description]" rows="4" class="sabdah-wide">' . esc_textarea( $form['description'] ) . '</textarea>';
		echo '</div>';
		self::card_close();

		// Form Layout.
		$placements = array(
			'above' => __( 'Above inputs', 'sabdah-contact-form' ),
			'below' => __( 'Below inputs', 'sabdah-contact-form' ),
		);
		self::card_open( __( 'Form Layout', 'sabdah-contact-form' ), 'sabdah-layout' );
		echo '<div class="sabdah-row">';
		self::label( 'sabdah-labelPlacement', __( 'Label Placement', 'sabdah-contact-form' ), __( 'Where field labels show: above the fields, or beside them on the left or right.', 'sabdah-contact-form' ) );
		self::select(
			'sabdah[labelPlacement]',
			'sabdah-labelPlacement',
			array(
				'top'   => __( 'Top aligned', 'sabdah-contact-form' ),
				'left'  => __( 'Left aligned', 'sabdah-contact-form' ),
				'right' => __( 'Right aligned', 'sabdah-contact-form' ),
			),
			$s['labelPlacement']
		);
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-descriptionPlacement', __( 'Description Placement', 'sabdah-contact-form' ), __( 'Where field descriptions show. Each field can change this in the editor.', 'sabdah-contact-form' ) );
		self::select( 'sabdah[descriptionPlacement]', 'sabdah-descriptionPlacement', $placements, $s['descriptionPlacement'] );
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-validationPlacement', __( 'Validation Message Placement', 'sabdah-contact-form' ), __( 'Where error messages show for a field with a problem.', 'sabdah-contact-form' ) );
		self::select( 'sabdah[validationPlacement]', 'sabdah-validationPlacement', $placements, $s['validationPlacement'] );
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-subLabelPlacement', __( 'Sub-Label Placement', 'sabdah-contact-form' ), __( 'Where the small labels of multi-part fields (like First and Last name) show.', 'sabdah-contact-form' ) );
		self::select( 'sabdah[subLabelPlacement]', 'sabdah-subLabelPlacement', $placements, $s['subLabelPlacement'] );
		echo '</div><div class="sabdah-row">';
		echo '<span class="sabdah-label">' . esc_html__( 'Validation Summary', 'sabdah-contact-form' ) . self::tip( __( 'Show a list of all errors at the top of the form, with links to each field.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[validationSummary]', $s['validationSummary'], __( 'Show a list of errors at the top of the form', 'sabdah-contact-form' ) );
		echo '</div><div class="sabdah-row">';
		echo '<span class="sabdah-label">' . esc_html__( 'Required Field Indicator', 'sabdah-contact-form' ) . self::tip( __( 'How required fields are marked next to their label.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<div class="sabdah-radios sabdah-radios--inline">';
		foreach (
			array(
				'text'     => __( 'Text: (Required)', 'sabdah-contact-form' ),
				'asterisk' => __( 'Asterisk: *', 'sabdah-contact-form' ),
				'custom'   => __( 'Custom:', 'sabdah-contact-form' ),
			) as $k => $label
		) {
			echo '<label class="sabdah-radio" for="sabdah-ri-' . esc_attr( $k ) . '"><input type="radio" id="sabdah-ri-' . esc_attr( $k ) . '" name="sabdah[requiredIndicator]" value="' . esc_attr( $k ) . '"' . checked( $s['requiredIndicator'], $k, false ) . ' /> <span>' . esc_html( $label ) . '</span></label>';
		}
		echo '<input type="text" name="sabdah[customRequiredIndicator]" id="sabdah-customRequiredIndicator" class="sabdah-inline-input" aria-label="' . esc_attr__( 'Custom required indicator', 'sabdah-contact-form' ) . '" value="' . esc_attr( $s['customRequiredIndicator'] ) . '" data-sabdah-if="sabdah[requiredIndicator]=custom" data-sabdah-if-mode="enable" />';
		echo '</div>';
		self::error( 'customRequiredIndicator' );
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-cssClass', __( 'CSS Class Name', 'sabdah-contact-form' ), __( 'Add your own CSS class names to the form wrapper. Separate many names with spaces.', 'sabdah-contact-form' ) );
		echo '<input type="text" id="sabdah-cssClass" name="sabdah[cssClass]" class="sabdah-wide" value="' . esc_attr( $s['cssClass'] ) . '" />';
		echo '</div>';
		self::card_close();

		// Form Button.
		self::card_open( __( 'Form Button', 'sabdah-contact-form' ), 'sabdah-button' );
		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Input type', 'sabdah-contact-form' ) . '</span>';
		self::radios(
			'sabdah[button][type]',
			array(
				'text'  => __( 'Text', 'sabdah-contact-form' ),
				'image' => __( 'Image', 'sabdah-contact-form' ),
			),
			$b['type'],
			'sabdah-radios--inline'
		);
		echo '</div><div class="sabdah-row" data-sabdah-if="sabdah[button][type]=text">';
		self::label( 'sabdah-button-text', __( 'Button text', 'sabdah-contact-form' ) );
		echo '<input type="text" id="sabdah-button-text" name="sabdah[button][text]" class="sabdah-wide" value="' . esc_attr( $b['text'] ) . '" />';
		echo '</div><div class="sabdah-row" data-sabdah-if="sabdah[button][type]=image">';
		self::label( 'sabdah-button-image', __( 'Button image URL', 'sabdah-contact-form' ), __( 'Pick an image from the Media Library or paste its link.', 'sabdah-contact-form' ) );
		echo '<div class="sabdah-input-row"><input type="url" id="sabdah-button-image" name="sabdah[button][imageUrl]" class="sabdah-wide" value="' . esc_attr( $b['imageUrl'] ) . '" /> <button type="button" class="sabdah-btn sabdah-btn--ghost" data-sabdah-media="sabdah-button-image">' . esc_html__( 'Choose image', 'sabdah-contact-form' ) . '</button></div>';
		self::error( 'buttonImage' );
		echo '</div><div class="sabdah-row sabdah-row--half"><div>';
		self::label( 'sabdah-button-width', __( 'Button width', 'sabdah-contact-form' ) );
		self::select(
			'sabdah[button][width]',
			'sabdah-button-width',
			array(
				'auto' => __( 'Auto (fits the text)', 'sabdah-contact-form' ),
				'full' => __( 'Full width', 'sabdah-contact-form' ),
			),
			$b['width']
		);
		echo '</div><div>';
		self::label( 'sabdah-button-location', __( 'Button location', 'sabdah-contact-form' ), __( 'Inline puts the button on the same line as the last field, when there is space.', 'sabdah-contact-form' ) );
		self::select(
			'sabdah[button][location]',
			'sabdah-button-location',
			array(
				'bottom' => __( 'Bottom of the form', 'sabdah-contact-form' ),
				'inline' => __( 'Inline with the last field', 'sabdah-contact-form' ),
			),
			$b['location']
		);
		echo '</div></div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Conditional Logic', 'sabdah-contact-form' ) . self::tip( __( 'Show or hide the submit button based on the answers in the form.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::logic_box( 'sabdah[button][conditionalLogic]', $b['conditionalLogic'], __( 'button', 'sabdah-contact-form' ), true, 'sabdah-button-logic' );
		echo '</div>';
		self::card_close();

		// Save and Continue.
		self::card_open( __( 'Save and Continue', 'sabdah-contact-form' ), 'sabdah-save' );
		echo '<div class="sabdah-row">';
		self::toggle( 'sabdah[saveEnabled]', $s['saveEnabled'], __( 'Enable Save and Continue', 'sabdah-contact-form' ) );
		echo '</div><div class="sabdah-row" data-sabdah-if="sabdah[saveEnabled]">';
		echo '<div class="sabdah-notice sabdah-notice--warning"><p>' . esc_html__( 'Visitors get a private link to finish the form later. Anyone who has this link can see and change the saved answers, so tell visitors to keep it safe. Saved data is deleted after 30 days.', 'sabdah-contact-form' ) . '</p></div>';
		self::label( 'sabdah-saveButtonText', __( 'Link text', 'sabdah-contact-form' ) );
		echo '<input type="text" id="sabdah-saveButtonText" name="sabdah[saveButtonText]" class="sabdah-wide" value="' . esc_attr( $s['saveButtonText'] ) . '" />';
		echo '</div>';
		self::card_close();

		// Restrictions.
		self::card_open( __( 'Restrictions', 'sabdah-contact-form' ), 'sabdah-restrictions' );
		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Limit number of entries', 'sabdah-contact-form' ) . self::tip( __( 'Stop taking entries after a number is reached, in total or per day, week, month or year.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<label class="sabdah-check" for="sabdah-limitEntries"><input type="checkbox" id="sabdah-limitEntries" name="sabdah[limitEntries]" value="1"' . checked( $s['limitEntries'], 1, false ) . ' /> ' . esc_html__( 'Enable entry limit', 'sabdah-contact-form' ) . '</label>';
		echo '<div class="sabdah-sub" data-sabdah-if="sabdah[limitEntries]"><div class="sabdah-row sabdah-row--half"><div>';
		self::label( 'sabdah-limitEntriesCount', __( 'Number of entries', 'sabdah-contact-form' ) );
		echo '<input type="number" min="1" step="1" id="sabdah-limitEntriesCount" name="sabdah[limitEntriesCount]" class="sabdah-wide" value="' . esc_attr( $s['limitEntriesCount'] ) . '" />';
		self::error( 'limitEntriesCount' );
		echo '</div><div>';
		self::label( 'sabdah-limitEntriesPeriod', __( 'Period', 'sabdah-contact-form' ) );
		self::select(
			'sabdah[limitEntriesPeriod]',
			'sabdah-limitEntriesPeriod',
			array(
				''      => __( 'Total entries', 'sabdah-contact-form' ),
				'day'   => __( 'Per day', 'sabdah-contact-form' ),
				'week'  => __( 'Per week', 'sabdah-contact-form' ),
				'month' => __( 'Per month', 'sabdah-contact-form' ),
				'year'  => __( 'Per year', 'sabdah-contact-form' ),
			),
			$s['limitEntriesPeriod']
		);
		echo '</div></div><div class="sabdah-row">';
		self::label( 'sabdah-limitEntriesMessage', __( 'Entry limit reached message', 'sabdah-contact-form' ) );
		echo '<textarea id="sabdah-limitEntriesMessage" name="sabdah[limitEntriesMessage]" rows="3" class="sabdah-wide">' . esc_textarea( $s['limitEntriesMessage'] ) . '</textarea>';
		echo '</div></div></div>';

		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Schedule form', 'sabdah-contact-form' ) . self::tip( __( 'Open and close the form on set dates and times (site time zone).', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<label class="sabdah-check" for="sabdah-scheduleForm"><input type="checkbox" id="sabdah-scheduleForm" name="sabdah[scheduleForm]" value="1"' . checked( $s['scheduleForm'], 1, false ) . ' /> ' . esc_html__( 'Schedule form', 'sabdah-contact-form' ) . '</label>';
		echo '<div class="sabdah-sub" data-sabdah-if="sabdah[scheduleForm]"><div class="sabdah-row sabdah-row--half"><div>';
		self::label( 'sabdah-scheduleStart', __( 'Opens on', 'sabdah-contact-form' ) );
		echo '<input type="datetime-local" id="sabdah-scheduleStart" name="sabdah[scheduleStart]" class="sabdah-wide" value="' . esc_attr( str_replace( ' ', 'T', $s['scheduleStart'] ) ) . '" />';
		echo '</div><div>';
		self::label( 'sabdah-scheduleEnd', __( 'Closes on', 'sabdah-contact-form' ) );
		echo '<input type="datetime-local" id="sabdah-scheduleEnd" name="sabdah[scheduleEnd]" class="sabdah-wide" value="' . esc_attr( str_replace( ' ', 'T', $s['scheduleEnd'] ) ) . '" />';
		self::error( 'scheduleEnd' );
		echo '</div></div><p class="description">' . esc_html(
			sprintf(
				/* translators: %s: time zone name. */
				__( 'Times use the site time zone: %s.', 'sabdah-contact-form' ),
				wp_timezone_string()
			)
		) . '</p><div class="sabdah-row">';
		self::label( 'sabdah-schedulePendingMessage', __( 'Form pending message', 'sabdah-contact-form' ), __( 'Shown before the form opens.', 'sabdah-contact-form' ) );
		echo '<textarea id="sabdah-schedulePendingMessage" name="sabdah[schedulePendingMessage]" rows="3" class="sabdah-wide">' . esc_textarea( $s['schedulePendingMessage'] ) . '</textarea>';
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-scheduleMessage', __( 'Form expired message', 'sabdah-contact-form' ), __( 'Shown after the form closes.', 'sabdah-contact-form' ) );
		echo '<textarea id="sabdah-scheduleMessage" name="sabdah[scheduleMessage]" rows="3" class="sabdah-wide">' . esc_textarea( $s['scheduleMessage'] ) . '</textarea>';
		echo '</div></div></div>';

		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Require user to be logged in', 'sabdah-contact-form' ) . self::tip( __( 'Only logged-in users see the form. Others see your message.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<label class="sabdah-check" for="sabdah-requireLogin"><input type="checkbox" id="sabdah-requireLogin" name="sabdah[requireLogin]" value="1"' . checked( $s['requireLogin'], 1, false ) . ' /> ' . esc_html__( 'Require user to be logged in', 'sabdah-contact-form' ) . '</label>';
		echo '<div class="sabdah-sub" data-sabdah-if="sabdah[requireLogin]"><div class="sabdah-row">';
		self::label( 'sabdah-requireLoginMessage', __( 'Require login message', 'sabdah-contact-form' ) );
		echo '<textarea id="sabdah-requireLoginMessage" name="sabdah[requireLoginMessage]" rows="3" class="sabdah-wide">' . esc_textarea( $s['requireLoginMessage'] ) . '</textarea>';
		echo '</div></div></div>';
		self::card_close();

		// Spam Detection.
		self::card_open( __( 'Spam Detection', 'sabdah-contact-form' ), 'sabdah-spam' );
		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Honeypot', 'sabdah-contact-form' ) . self::tip( __( 'Adds a hidden field that people do not see. Spam robots fill it in, so their entries are caught.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[honeypot]', $s['honeypot'], __( 'Detect spam with a hidden honeypot field', 'sabdah-contact-form' ) );
		echo '<div class="sabdah-sub" data-sabdah-if="sabdah[honeypot]"><span class="sabdah-label">' . esc_html__( 'If the honeypot catches a robot', 'sabdah-contact-form' ) . '</span>';
		self::radios(
			'sabdah[honeypotAction]',
			array(
				'spam'  => __( 'Save the entry and mark it as spam', 'sabdah-contact-form' ),
				'abort' => __( 'Do not save the entry', 'sabdah-contact-form' ),
			),
			$s['honeypotAction']
		);
		echo '</div></div>';

		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Speed check', 'sabdah-contact-form' ) . self::tip( __( 'People need some seconds to fill a form. Entries sent faster than this are marked as spam.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[speedCheck]', $s['speedCheck'], __( 'Mark entries sent too fast as spam', 'sabdah-contact-form' ) );
		echo '<div class="sabdah-sub" data-sabdah-if="sabdah[speedCheck]">';
		self::label( 'sabdah-speedThreshold', __( 'Minimum time to fill the form (seconds)', 'sabdah-contact-form' ) );
		echo '<input type="number" min="0.5" max="120" step="0.5" id="sabdah-speedThreshold" name="sabdah[speedThreshold]" class="sabdah-small-input" value="' . esc_attr( (string) ( (int) $s['speedThreshold'] / 1000 ) ) . '" />';
		echo '</div></div>';

		echo '<div class="sabdah-row">';
		self::label( 'sabdah-linkCheck', __( 'Links in text fields', 'sabdah-contact-form' ), __( 'Spam often has links. Choose what happens when a text field has a link.', 'sabdah-contact-form' ) );
		self::select(
			'sabdah[linkCheck]',
			'sabdah-linkCheck',
			array(
				'off'     => __( 'Allow links', 'sabdah-contact-form' ),
				'invalid' => __( 'Show an error and ask to remove the link', 'sabdah-contact-form' ),
				'spam'    => __( 'Mark the entry as spam', 'sabdah-contact-form' ),
			),
			$s['linkCheck']
		);
		echo '</div>';

		if ( Sabdah_Akismet::plugin_active() && Sabdah_Settings::get( 'akismet' ) ) {
			echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Akismet', 'sabdah-contact-form' ) . self::tip( __( 'Check each entry with the Akismet plugin. Akismet sends the entry data to its service to decide if it is spam.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
			echo '<input type="hidden" name="sabdah[akismet_shown]" value="1" />';
			self::toggle( 'sabdah[akismet]', $s['akismet'], __( 'Check entries with Akismet', 'sabdah-contact-form' ) );
			if ( ! Sabdah_Akismet::plugin_ready() ) {
				echo '<p class="description">' . esc_html__( 'Akismet is active but has no API key yet. Set it up in Settings > Akismet Anti-spam.', 'sabdah-contact-form' ) . '</p>';
			}
			echo '</div>';
		}

		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Custom Spam Confirmation', 'sabdah-contact-form' ) . '</span>';
		echo '<p class="description sabdah-desc-top">' . esc_html__( 'Show a different confirmation to entries marked as spam. You can edit it under Confirmations.', 'sabdah-contact-form' ) . '</p>';
		self::toggle( 'sabdah[spamConfirmation]', $s['spamConfirmation'], __( 'Use a custom confirmation for spam', 'sabdah-contact-form' ) );
		echo '</div>';

		list( $aarye_url, $aarye_text ) = self::aarye_link();
		echo '<p class="sabdah-fs__aarye"><span class="dashicons dashicons-shield" aria-hidden="true"></span> ' . esc_html__( 'For a security question, CAPTCHA and IP blocking, use the free Aarye Marketing Addon.', 'sabdah-contact-form' ) . ' <a class="sabdah-link" href="' . esc_url( $aarye_url ) . '">' . esc_html( $aarye_text ) . '</a></p>';
		self::card_close();

		// Form Options.
		self::card_open( __( 'Form Options', 'sabdah-contact-form' ), 'sabdah-options' );
		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Animated transitions', 'sabdah-contact-form' ) . self::tip( __( 'Fields and pages slide in and out when conditional logic shows or hides them.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[animation]', $s['animation'], __( 'Animate fields that show or hide', 'sabdah-contact-form' ) );
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'AJAX submit', 'sabdah-contact-form' ) . self::tip( __( 'Send the form without reloading the page. The shortcode can change this per page with ajax="false".', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[ajax]', $s['ajax'], __( 'Submit without reloading the page', 'sabdah-contact-form' ) );
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Scroll to confirmation', 'sabdah-contact-form' ) . self::tip( __( 'After sending, scroll the page to the confirmation message or the first error.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[scrollToConfirmation]', $s['scrollToConfirmation'], __( 'Scroll to the message after sending', 'sabdah-contact-form' ) );
		echo '</div>';
		self::card_close();

		self::save_button( __( 'Save Settings', 'sabdah-contact-form' ) );
		echo '</form>';
		self::close();
	}

	/* ---------------------------------------------------------------------
	 * Confirmations
	 * ------------------------------------------------------------------- */

	/**
	 * GET actions (duplicate / delete) with nonce, then redirect.
	 */
	public static function handle_actions() {
		$c = Sabdah_Admin::current();
		if ( 'sabdah' !== $c['page'] || ! $c['id'] || 'settings' !== $c['view'] || empty( $_GET['sabdah_do'] ) ) {
			return;
		}
		$do = sanitize_key( wp_unslash( $_GET['sabdah_do'] ) );
		check_admin_referer( 'sabdah_fs_' . $do );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ) );
		}
		$form = Sabdah_Forms::get( $c['id'] );
		if ( ! $form ) {
			return;
		}
		$msg = '';
		$sub = 'settings';
		switch ( $do ) {
			case 'conf_delete':
				$sub = 'confirmation';
				if ( isset( $form['confirmations'][ $c['cid'] ] ) && empty( $form['confirmations'][ $c['cid'] ]['isDefault'] ) ) {
					unset( $form['confirmations'][ $c['cid'] ] );
					Sabdah_Forms::save( $form );
					$msg = 'conf_deleted';
				}
				break;
			case 'conf_duplicate':
				$sub = 'confirmation';
				if ( isset( $form['confirmations'][ $c['cid'] ] ) ) {
					$form['confirmations'] = self::insert_copy( $form['confirmations'], $c['cid'], 'conf' );
					Sabdah_Forms::save( $form );
					$msg = 'conf_duplicated';
				}
				break;
			case 'notif_delete':
				$sub = 'notification';
				if ( isset( $form['notifications'][ $c['nid'] ] ) ) {
					unset( $form['notifications'][ $c['nid'] ] );
					Sabdah_Forms::save( $form );
					$msg = 'notif_deleted';
				}
				break;
			case 'notif_duplicate':
				$sub = 'notification';
				if ( isset( $form['notifications'][ $c['nid'] ] ) ) {
					$form['notifications'] = self::insert_copy( $form['notifications'], $c['nid'], 'notif' );
					Sabdah_Forms::save( $form );
					$msg = 'notif_duplicated';
				}
				break;
		}
		wp_safe_redirect( self::url( $form['id'], $sub, array( 'sabdah_msg' => $msg ) ) );
		exit;
	}

	/**
	 * Copy an item and put the copy right after it.
	 *
	 * @param array  $list List keyed by id.
	 * @param string $id   Item id.
	 * @param string $kind conf|notif.
	 * @return array
	 */
	private static function insert_copy( $list, $id, $kind ) {
		$copy         = $list[ $id ];
		$copy['id']   = Sabdah_Forms::uid();
		$copy['name'] = sprintf(
			/* translators: %s: name. */
			__( '%s (copy)', 'sabdah-contact-form' ),
			isset( $copy['name'] ) ? $copy['name'] : ''
		);
		if ( 'conf' === $kind ) {
			$copy['isDefault'] = 0;
			if ( isset( $copy['event'] ) && 'spam' === $copy['event'] ) {
				$copy['event'] = '';
			}
		}
		$out = array();
		foreach ( $list as $k => $v ) {
			$out[ $k ] = $v;
			if ( (string) $k === (string) $id ) {
				$out[ $copy['id'] ] = $copy;
			}
		}
		return $out;
	}

	/**
	 * Action link with nonce.
	 *
	 * @param array  $form Form.
	 * @param string $sub  Subview.
	 * @param string $do   Action.
	 * @param array  $args Args.
	 * @return string
	 */
	private static function action_url( $form, $sub, $do, $args ) {
		return wp_nonce_url( self::url( $form['id'], $sub, array_merge( $args, array( 'sabdah_do' => $do ) ) ), 'sabdah_fs_' . $do );
	}

	/**
	 * Confirmations list.
	 *
	 * @param array $form Form.
	 */
	private static function confirmations_list( $form ) {
		self::open( $form, 'confirmation' );
		$types = Sabdah_Confirmations::types();
		$spam  = ! empty( $form['settings']['spamConfirmation'] );
		echo '<section class="sabdah-card"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Confirmations', 'sabdah-contact-form' ) . '</h2>';
		echo '<a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url( self::url( $form['id'], 'confirmation', array( 'cid' => 'new' ) ) ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add New', 'sabdah-contact-form' ) . '</a></div>';
		echo '<div class="sabdah-card__body sabdah-card__body--table"><table class="widefat sabdah-fs-table"><thead><tr><th scope="col" class="column-primary">' . esc_html__( 'Name', 'sabdah-contact-form' ) . '</th><th scope="col">' . esc_html__( 'Type', 'sabdah-contact-form' ) . '</th><th scope="col">' . esc_html__( 'Content', 'sabdah-contact-form' ) . '</th></tr></thead><tbody>';
		$rows = 0;
		foreach ( $form['confirmations'] as $id => $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$is_spam = isset( $c['event'] ) && 'spam' === $c['event'];
			if ( $is_spam && ! $spam ) {
				continue;
			}
			++$rows;
			$edit = self::url( $form['id'], 'confirmation', array( 'cid' => $id ) );
			$type = isset( $c['type'] ) ? $c['type'] : 'message';
			echo '<tr><td class="column-primary"><strong><a class="sabdah-row-title" href="' . esc_url( $edit ) . '">' . esc_html( isset( $c['name'] ) ? $c['name'] : '' ) . '</a></strong>';
			if ( ! empty( $c['isDefault'] ) ) {
				echo ' <span class="sabdah-badge sabdah-badge--primary">' . esc_html__( 'Default', 'sabdah-contact-form' ) . '</span>';
			} elseif ( $is_spam ) {
				echo ' <span class="sabdah-badge">' . esc_html__( 'Spam', 'sabdah-contact-form' ) . '</span>';
			} elseif ( ! empty( $c['conditionalLogic'] ) ) {
				echo ' <span class="sabdah-badge">' . esc_html__( 'Conditional', 'sabdah-contact-form' ) . '</span>';
			}
			echo '<div class="sabdah-row-actions"><a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'sabdah-contact-form' ) . '</a>';
			if ( ! $is_spam ) {
				echo ' | <a href="' . esc_url( self::action_url( $form, 'confirmation', 'conf_duplicate', array( 'cid' => $id ) ) ) . '">' . esc_html__( 'Duplicate', 'sabdah-contact-form' ) . '</a>';
			}
			if ( empty( $c['isDefault'] ) && ! $is_spam ) {
				echo ' | <a class="sabdah-delete" href="' . esc_url( self::action_url( $form, 'confirmation', 'conf_delete', array( 'cid' => $id ) ) ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete this confirmation? This cannot be undone.', 'sabdah-contact-form' ) . '">' . esc_html__( 'Delete', 'sabdah-contact-form' ) . '</a>';
			}
			echo '</div></td><td>' . esc_html( isset( $types[ $type ] ) ? $types[ $type ] : $type ) . '</td><td>' . esc_html( self::confirmation_summary( $c ) ) . '</td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="3">' . esc_html__( 'No confirmations yet.', 'sabdah-contact-form' ) . '</td></tr>';
		}
		echo '</tbody></table></div></section>';
		self::close();
	}

	/**
	 * Short text for the Content column.
	 *
	 * @param array $c Confirmation.
	 * @return string
	 */
	private static function confirmation_summary( $c ) {
		$type = isset( $c['type'] ) ? $c['type'] : 'message';
		if ( 'page' === $type ) {
			$title = ! empty( $c['pageId'] ) ? get_the_title( (int) $c['pageId'] ) : '';
			/* translators: %s: page title. */
			return '' !== $title ? sprintf( __( 'Page: %s', 'sabdah-contact-form' ), $title ) : __( 'No page selected', 'sabdah-contact-form' );
		}
		if ( 'redirect' === $type ) {
			return isset( $c['url'] ) ? (string) $c['url'] : '';
		}
		return wp_trim_words( wp_strip_all_tags( isset( $c['message'] ) ? (string) $c['message'] : '' ), 14, '...' );
	}

	/**
	 * Confirmation edit screen.
	 *
	 * @param array  $form Form.
	 * @param string $cid  Confirmation id or 'new'.
	 */
	private static function confirmation_edit( $form, $cid ) {
		$is_new = 'new' === $cid || ! isset( $form['confirmations'][ $cid ] );
		if ( $is_new ) {
			$c              = Sabdah_Forms::default_confirmation();
			$c['name']      = '';
			$c['isDefault'] = 0;
			$c['message']   = '';
		} else {
			$c = wp_parse_args( $form['confirmations'][ $cid ], Sabdah_Forms::default_confirmation() );
		}
		if ( self::posted( 'confirmation' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in posted(); sanitized below.
			$in   = isset( $_POST['conf'] ) && is_array( $_POST['conf'] ) ? wp_unslash( $_POST['conf'] ) : array();
			$type = in_array( self::p( $in, 'type' ), array( 'message', 'page', 'redirect' ), true ) ? $in['type'] : 'message';
			$c    = array_merge(
				$c,
				array(
					'name'              => sanitize_text_field( self::p( $in, 'name' ) ),
					'type'              => $type,
					'message'           => wp_kses_post( self::p( $in, 'message' ) ),
					'disableAutoformat' => empty( $in['disableAutoformat'] ) ? 0 : 1,
					'pageId'            => absint( self::p( $in, 'pageId', 0 ) ),
					'url'               => self::sanitize_url_with_tags( self::p( $in, 'url' ) ),
					'queryString'       => sanitize_textarea_field( self::p( $in, 'queryString' ) ),
				)
			);
			$is_spam = isset( $c['event'] ) && 'spam' === $c['event'];
			$c['conditionalLogic'] = ! empty( $c['isDefault'] ) || $is_spam ? null : self::sanitize_logic( self::p( $in, 'conditionalLogic' ) );
			if ( '' === $c['name'] ) {
				self::$errors['name'] = __( 'Please enter a name.', 'sabdah-contact-form' );
			}
			if ( 'page' === $type && ! $c['pageId'] ) {
				self::$errors['pageId'] = __( 'Please choose a page.', 'sabdah-contact-form' );
			}
			if ( 'redirect' === $type && '' === trim( $c['url'] ) ) {
				self::$errors['url'] = __( 'Please enter a redirect URL.', 'sabdah-contact-form' );
			}
			if ( 'message' === $type && '' === trim( wp_strip_all_tags( $c['message'] ) ) && false === strpos( $c['message'], '<img' ) ) {
				self::$errors['message'] = __( 'Please enter a message.', 'sabdah-contact-form' );
			}
			if ( self::$errors ) {
				self::$notices[] = array( __( 'The confirmation was not saved. Please fix the errors below.', 'sabdah-contact-form' ), 'error' );
			} else {
				if ( $is_new ) {
					$c['id'] = Sabdah_Forms::uid();
				}
				$form['confirmations'][ $c['id'] ] = $c;
				Sabdah_Forms::save( $form );
				$form   = Sabdah_Forms::get( $form['id'] );
				$is_new = false;
				self::$notices[] = array( __( 'Confirmation saved.', 'sabdah-contact-form' ), 'success' );
			}
		}
		self::open( $form, 'confirmation' );
		$is_spam = isset( $c['event'] ) && 'spam' === $c['event'];
		echo '<p class="sabdah-back"><a class="sabdah-link" href="' . esc_url( self::url( $form['id'], 'confirmation' ) ) . '"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span> ' . esc_html__( 'Back to confirmations', 'sabdah-contact-form' ) . '</a></p>';
		echo '<form method="post" class="sabdah-fs-form" novalidate action="' . esc_url( self::url( $form['id'], 'confirmation', array( 'cid' => $is_new ? 'new' : $c['id'] ) ) ) . '">';
		self::form_fields( 'confirmation' );
		self::card_open( $is_new ? __( 'New Confirmation', 'sabdah-contact-form' ) : __( 'Confirmation', 'sabdah-contact-form' ) );

		echo '<div class="sabdah-row">';
		self::label( 'sabdah-conf-name', __( 'Confirmation Name', 'sabdah-contact-form' ), '', true );
		echo '<input type="text" id="sabdah-conf-name" name="conf[name]" class="sabdah-wide" value="' . esc_attr( $c['name'] ) . '" />';
		self::error( 'name' );
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Confirmation Type', 'sabdah-contact-form' ) . self::tip( __( 'Text shows a message in place of the form. Page and Redirect send the visitor to another page.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::radios( 'conf[type]', Sabdah_Confirmations::types(), $c['type'], 'sabdah-radios--inline' );
		echo '</div>';

		// Message.
		echo '<div class="sabdah-row" data-sabdah-if="conf[type]=message"><div class="sabdah-label-row">';
		self::label( 'sabdah_conf_message', __( 'Message', 'sabdah-contact-form' ), '', true );
		echo self::merge_tag_button( 'sabdah_conf_message', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in merge_tag_button().
		echo '</div>';
		wp_editor(
			$c['message'],
			'sabdah_conf_message',
			array(
				'textarea_name' => 'conf[message]',
				'textarea_rows' => 10,
				'media_buttons' => true,
				'editor_class'  => 'sabdah-editor',
			)
		);
		self::error( 'message' );
		echo '<div class="sabdah-row sabdah-row--tight"><span class="sabdah-label">' . esc_html__( 'Auto-formatting', 'sabdah-contact-form' ) . self::tip( __( 'Line breaks become paragraphs. Turn this off if you write your own HTML.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<label class="sabdah-check" for="sabdah-conf-daf"><input type="checkbox" id="sabdah-conf-daf" name="conf[disableAutoformat]" value="1"' . checked( $c['disableAutoformat'], 1, false ) . ' /> ' . esc_html__( 'Disable auto-formatting', 'sabdah-contact-form' ) . '</label></div>';
		echo '</div>';

		// Page.
		echo '<div class="sabdah-row" data-sabdah-if="conf[type]=page">';
		self::label( 'sabdah-conf-page', __( 'Page', 'sabdah-contact-form' ), '', true );
		wp_dropdown_pages(
			array(
				'name'              => 'conf[pageId]',
				'id'                => 'sabdah-conf-page',
				'selected'          => (int) $c['pageId'],
				'show_option_none'  => __( 'Select a page', 'sabdah-contact-form' ),
				'option_none_value' => '0',
				'class'             => 'sabdah-wide',
			)
		);
		self::error( 'pageId' );
		echo '</div>';

		// Redirect.
		echo '<div class="sabdah-row" data-sabdah-if="conf[type]=redirect">';
		self::label( 'sabdah-conf-url', __( 'Redirect URL', 'sabdah-contact-form' ), __( 'The full web address to send visitors to. Merge tags are allowed and are URL encoded.', 'sabdah-contact-form' ), true );
		self::text( 'conf[url]', 'sabdah-conf-url', $c['url'], true, 'text', 'placeholder="https://"' );
		self::error( 'url' );
		echo '</div>';

		// Query string.
		echo '<div class="sabdah-row" data-sabdah-if="conf[type]=page|redirect"><div class="sabdah-label-row">';
		self::label( 'sabdah-conf-qs', __( 'Pass Field Data via Query String', 'sabdah-contact-form' ), __( 'Add form answers to the URL, for example name={Name:1}&email={Email:2}. Values are URL encoded.', 'sabdah-contact-form' ) );
		echo self::merge_tag_button( 'sabdah-conf-qs' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in merge_tag_button().
		echo '</div><textarea id="sabdah-conf-qs" name="conf[queryString]" rows="3" class="sabdah-wide" placeholder="name={Name:1}&amp;email={Email:2}">' . esc_textarea( $c['queryString'] ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'Sample: phone={Phone:1}&email={Email:2}', 'sabdah-contact-form' ) . '</p></div>';

		if ( empty( $c['isDefault'] ) && ! $is_spam ) {
			echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Conditional Logic', 'sabdah-contact-form' ) . self::tip( __( 'Use this confirmation only when the answers match. Otherwise the next one, or the default, is used.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
			self::logic_box( 'conf[conditionalLogic]', $c['conditionalLogic'], __( 'confirmation', 'sabdah-contact-form' ), false, 'sabdah-conf-logic' );
			echo '</div>';
		} elseif ( $is_spam ) {
			echo '<p class="description">' . esc_html__( 'This confirmation shows only for entries marked as spam.', 'sabdah-contact-form' ) . '</p>';
		}
		self::card_close();
		self::save_button( $is_new ? __( 'Save Confirmation', 'sabdah-contact-form' ) : __( 'Update Confirmation', 'sabdah-contact-form' ) );
		echo '</form>';
		self::close();
	}

	/**
	 * A URL that may hold merge tags.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function sanitize_url_with_tags( $url ) {
		$url = trim( sanitize_text_field( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}
		if ( 0 === strpos( $url, '{' ) ) {
			return $url; // Whole URL from a merge tag.
		}
		if ( ! preg_match( '#^(https?:)?//#i', $url ) && 0 !== strpos( $url, '/' ) ) {
			$url = 'https://' . $url;
		}
		$scheme = wp_parse_url( preg_replace( '/\{[^{}]*\}/', 'x', $url ), PHP_URL_SCHEME );
		if ( $scheme && ! in_array( strtolower( $scheme ), array( 'http', 'https' ), true ) ) {
			return '';
		}
		return $url;
	}

	/* ---------------------------------------------------------------------
	 * Notifications
	 * ------------------------------------------------------------------- */

	/**
	 * AJAX: turn a notification on or off.
	 */
	public static function ajax_toggle_notification() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$nid     = isset( $_POST['nid'] ) ? sanitize_key( wp_unslash( $_POST['nid'] ) ) : '';
		$active  = ! empty( $_POST['active'] ) && '0' !== $_POST['active'] ? 1 : 0;
		$form    = Sabdah_Forms::get( $form_id );
		if ( ! $form || ! isset( $form['notifications'][ $nid ] ) ) {
			wp_send_json_error( null, 404 );
		}
		$form['notifications'][ $nid ]['isActive'] = $active;
		Sabdah_Forms::save( $form );
		wp_send_json_success( array( 'active' => $active ) );
	}

	/**
	 * Notifications list.
	 *
	 * @param array $form Form.
	 */
	private static function notifications_list( $form ) {
		self::open( $form, 'notification' );
		$events = Sabdah_Notifications::events();
		echo '<section class="sabdah-card"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Notifications', 'sabdah-contact-form' ) . '</h2>';
		echo '<a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url( self::url( $form['id'], 'notification', array( 'nid' => 'new' ) ) ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add New', 'sabdah-contact-form' ) . '</a></div>';
		echo '<div class="sabdah-card__body sabdah-card__body--table"><table class="widefat sabdah-fs-table"><thead><tr><th scope="col" class="sabdah-col-active"><span class="screen-reader-text">' . esc_html__( 'Active', 'sabdah-contact-form' ) . '</span></th><th scope="col" class="column-primary">' . esc_html__( 'Name', 'sabdah-contact-form' ) . '</th><th scope="col">' . esc_html__( 'Subject', 'sabdah-contact-form' ) . '</th><th scope="col">' . esc_html__( 'Event', 'sabdah-contact-form' ) . '</th></tr></thead><tbody>';
		if ( ! $form['notifications'] ) {
			echo '<tr><td colspan="4">' . esc_html__( 'This form has no notifications. Add one to get an email for each entry.', 'sabdah-contact-form' ) . '</td></tr>';
		}
		foreach ( $form['notifications'] as $id => $n ) {
			if ( ! is_array( $n ) ) {
				continue;
			}
			$active = ! isset( $n['isActive'] ) || ! empty( $n['isActive'] );
			$edit   = self::url( $form['id'], 'notification', array( 'nid' => $id ) );
			$event  = isset( $n['event'] ) && isset( $events[ $n['event'] ] ) ? $events[ $n['event'] ] : $events['form_submission'];
			echo '<tr class="' . ( $active ? '' : 'is-inactive' ) . '"><td class="sabdah-col-active">';
			echo '<label class="sabdah-toggle sabdah-toggle--small" title="' . esc_attr( $active ? __( 'Active', 'sabdah-contact-form' ) : __( 'Inactive', 'sabdah-contact-form' ) ) . '"><input type="checkbox" class="sabdah-notif-toggle" data-nid="' . esc_attr( $id ) . '"' . checked( $active, true, false ) . ' /><span class="sabdah-toggle__ui" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html(
				sprintf(
					/* translators: %s: notification name. */
					__( 'Turn on or off: %s', 'sabdah-contact-form' ),
					isset( $n['name'] ) ? $n['name'] : ''
				)
			) . '</span></label></td>';
			echo '<td class="column-primary"><strong><a class="sabdah-row-title" href="' . esc_url( $edit ) . '">' . esc_html( isset( $n['name'] ) ? $n['name'] : '' ) . '</a></strong>';
			if ( ! empty( $n['conditionalLogic'] ) ) {
				echo ' <span class="sabdah-badge">' . esc_html__( 'Conditional', 'sabdah-contact-form' ) . '</span>';
			}
			echo '<div class="sabdah-row-actions"><a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'sabdah-contact-form' ) . '</a> | <a href="' . esc_url( self::action_url( $form, 'notification', 'notif_duplicate', array( 'nid' => $id ) ) ) . '">' . esc_html__( 'Duplicate', 'sabdah-contact-form' ) . '</a> | <a class="sabdah-delete" href="' . esc_url( self::action_url( $form, 'notification', 'notif_delete', array( 'nid' => $id ) ) ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete this notification? This cannot be undone.', 'sabdah-contact-form' ) . '">' . esc_html__( 'Delete', 'sabdah-contact-form' ) . '</a></div></td>';
			echo '<td>' . esc_html( isset( $n['subject'] ) ? $n['subject'] : '' ) . '</td><td>' . esc_html( $event ) . '</td></tr>';
		}
		echo '</tbody></table></div></section>';
		self::close();
	}

	/**
	 * Notification edit screen.
	 *
	 * @param array  $form Form.
	 * @param string $nid  Notification id or 'new'.
	 */
	private static function notification_edit( $form, $nid ) {
		$is_new = 'new' === $nid || ! isset( $form['notifications'][ $nid ] );
		$def    = Sabdah_Forms::default_notification();
		if ( $is_new ) {
			$n            = $def;
			$n['name']    = '';
			$n['to']      = '';
			$n['subject'] = '';
			$n['message'] = '';
		} else {
			$n = wp_parse_args( $form['notifications'][ $nid ], $def );
		}
		$email_fields = self::fields_of_type( $form, array( 'email' ) );
		if ( self::posted( 'notification' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in posted(); sanitized below.
			$in     = isset( $_POST['notif'] ) && is_array( $_POST['notif'] ) ? wp_unslash( $_POST['notif'] ) : array();
			$events = Sabdah_Notifications::events();
			$n      = array_merge(
				$n,
				array(
					'name'              => sanitize_text_field( self::p( $in, 'name' ) ),
					'event'             => isset( $events[ self::p( $in, 'event' ) ] ) ? $in['event'] : 'form_submission',
					'toType'            => in_array( self::p( $in, 'toType' ), array( 'email', 'field', 'routing' ), true ) ? $in['toType'] : 'email',
					'to'                => self::sanitize_email_list( self::p( $in, 'to' ) ),
					'toField'           => preg_match( '/^\d+(\.\d+)?$/', (string) self::p( $in, 'toField' ) ) ? (string) $in['toField'] : '',
					'routing'           => self::sanitize_routing( self::p( $in, 'routing' ) ),
					'fromName'          => sanitize_text_field( self::p( $in, 'fromName' ) ),
					'from'              => self::sanitize_email_list( self::p( $in, 'from' ) ),
					'replyTo'           => self::sanitize_email_list( self::p( $in, 'replyTo' ) ),
					'cc'                => self::sanitize_email_list( self::p( $in, 'cc' ) ),
					'bcc'               => self::sanitize_email_list( self::p( $in, 'bcc' ) ),
					'subject'           => sanitize_text_field( self::p( $in, 'subject' ) ),
					'message'           => self::sanitize_message( self::p( $in, 'message' ) ),
					'disableAutoformat' => empty( $in['disableAutoformat'] ) ? 0 : 1,
					'enableAttachments' => empty( $in['enableAttachments'] ) ? 0 : 1,
					'conditionalLogic'  => self::sanitize_logic( self::p( $in, 'conditionalLogic' ) ),
				)
			);
			if ( $is_new ) {
				$n['isActive'] = 1;
			}
			if ( '' === $n['name'] ) {
				self::$errors['name'] = __( 'Please enter a name.', 'sabdah-contact-form' );
			}
			if ( 'email' === $n['toType'] && ! self::valid_email_list( $n['to'] ) ) {
				self::$errors['to'] = __( 'Enter one or more valid email addresses or merge tags, separated by commas.', 'sabdah-contact-form' );
			}
			if ( 'field' === $n['toType'] && '' === $n['toField'] ) {
				self::$errors['toField'] = __( 'Please choose an email field.', 'sabdah-contact-form' );
			}
			if ( 'routing' === $n['toType'] ) {
				if ( ! $n['routing'] ) {
					self::$errors['routing'] = __( 'Add at least one routing rule with an email address.', 'sabdah-contact-form' );
				} else {
					foreach ( $n['routing'] as $r ) {
						if ( ! self::valid_email_list( $r['email'] ) || '' === $r['fieldId'] ) {
							self::$errors['routing'] = __( 'Each routing rule needs a valid email address and a field.', 'sabdah-contact-form' );
							break;
						}
					}
				}
			}
			if ( '' !== $n['from'] && ! self::valid_email_list( $n['from'] ) ) {
				self::$errors['from'] = __( 'Enter a valid email address or merge tag.', 'sabdah-contact-form' );
			}
			foreach ( array( 'replyTo', 'cc', 'bcc' ) as $k ) {
				if ( '' !== $n[ $k ] && ! self::valid_email_list( $n[ $k ] ) ) {
					self::$errors[ $k ] = __( 'Enter valid email addresses or merge tags, separated by commas.', 'sabdah-contact-form' );
				}
			}
			if ( '' === $n['subject'] ) {
				self::$errors['subject'] = __( 'Please enter a subject.', 'sabdah-contact-form' );
			}
			if ( '' === trim( $n['message'] ) ) {
				self::$errors['message'] = __( 'Please enter a message.', 'sabdah-contact-form' );
			}
			if ( self::$errors ) {
				self::$notices[] = array( __( 'The notification was not saved. Please fix the errors below.', 'sabdah-contact-form' ), 'error' );
			} else {
				if ( $is_new ) {
					$n['id'] = Sabdah_Forms::uid();
				}
				$form['notifications'][ $n['id'] ] = $n;
				Sabdah_Forms::save( $form );
				$form            = Sabdah_Forms::get( $form['id'] );
				$is_new          = false;
				self::$notices[] = array( __( 'Notification saved.', 'sabdah-contact-form' ), 'success' );
			}
		}
		self::open( $form, 'notification' );
		echo '<p class="sabdah-back"><a class="sabdah-link" href="' . esc_url( self::url( $form['id'], 'notification' ) ) . '"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span> ' . esc_html__( 'Back to notifications', 'sabdah-contact-form' ) . '</a></p>';
		echo '<form method="post" class="sabdah-fs-form" novalidate action="' . esc_url( self::url( $form['id'], 'notification', array( 'nid' => $is_new ? 'new' : $n['id'] ) ) ) . '">';
		self::form_fields( 'notification' );
		self::card_open( $is_new ? __( 'New Notification', 'sabdah-contact-form' ) : __( 'Notification', 'sabdah-contact-form' ) );

		echo '<div class="sabdah-row">';
		self::label( 'sabdah-n-name', __( 'Name', 'sabdah-contact-form' ), '', true );
		echo '<input type="text" id="sabdah-n-name" name="notif[name]" class="sabdah-wide" value="' . esc_attr( $n['name'] ) . '" />';
		self::error( 'name' );
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-n-event', __( 'Event', 'sabdah-contact-form' ), __( 'When this email is sent.', 'sabdah-contact-form' ), true );
		self::select( 'notif[event]', 'sabdah-n-event', Sabdah_Notifications::events(), $n['event'] );
		echo '</div>';

		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Send To', 'sabdah-contact-form' ) . self::tip( __( 'Enter email addresses, send to the address typed in an email field, or use routing to choose the address from the answers.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::radios(
			'notif[toType]',
			array(
				'email'   => __( 'Enter Email', 'sabdah-contact-form' ),
				'field'   => __( 'Select a Field', 'sabdah-contact-form' ),
				'routing' => __( 'Configure Routing', 'sabdah-contact-form' ),
			),
			$n['toType'],
			'sabdah-radios--inline'
		);
		echo '</div><div class="sabdah-row" data-sabdah-if="notif[toType]=email">';
		self::label( 'sabdah-n-to', __( 'Send To Email', 'sabdah-contact-form' ), __( 'Separate many addresses with commas.', 'sabdah-contact-form' ), true );
		self::text( 'notif[to]', 'sabdah-n-to', $n['to'], true );
		self::error( 'to' );
		echo '</div><div class="sabdah-row" data-sabdah-if="notif[toType]=field">';
		self::label( 'sabdah-n-tofield', __( 'Send To Field', 'sabdah-contact-form' ), '', true );
		if ( $email_fields ) {
			self::select( 'notif[toField]', 'sabdah-n-tofield', array( '' => __( 'Select an email field', 'sabdah-contact-form' ) ) + $email_fields, $n['toField'] );
		} else {
			echo '<p class="sabdah-notice sabdah-notice--warning">' . esc_html__( 'This form has no Email field. Add one in the editor to use this option.', 'sabdah-contact-form' ) . '</p><input type="hidden" name="notif[toField]" value="" />';
		}
		self::error( 'toField' );
		echo '</div><div class="sabdah-row" data-sabdah-if="notif[toType]=routing">';
		echo '<span class="sabdah-label">' . esc_html__( 'Routing', 'sabdah-contact-form' ) . ' <span class="sabdah-req">' . esc_html__( '(Required)', 'sabdah-contact-form' ) . '</span>' . self::tip( __( 'Each rule sends the email to its address when its condition is true. Many rules can match.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<div class="sabdah-routing"><input type="hidden" class="sabdah-routing__value" name="notif[routing]" value="' . esc_attr( wp_json_encode( array_values( (array) $n['routing'] ) ) ) . '" /><div class="sabdah-routing__rows"></div></div>';
		self::error( 'routing' );
		echo '</div>';

		echo '<div class="sabdah-row">';
		self::label( 'sabdah-n-fromname', __( 'From Name', 'sabdah-contact-form' ), __( 'The sender name people see. Leave empty to use the site title.', 'sabdah-contact-form' ) );
		self::text( 'notif[fromName]', 'sabdah-n-fromname', $n['fromName'], true );
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-n-from', __( 'From Email', 'sabdah-contact-form' ), __( 'Use an address on your site domain so the email is not marked as spam.', 'sabdah-contact-form' ) );
		self::text( 'notif[from]', 'sabdah-n-from', $n['from'], true, 'text', 'data-sabdah-from="1"' );
		$domain = self::site_domain();
		$from   = trim( $n['from'] );
		$show   = '' !== $from && is_email( $from ) && strtolower( substr( strrchr( $from, '@' ), 1 ) ) !== $domain && substr( strtolower( substr( strrchr( $from, '@' ), 1 ) ), -strlen( '.' . $domain ) ) !== '.' . $domain;
		echo '<div class="sabdah-notice sabdah-notice--warning sabdah-from-warning"' . ( $show ? '' : ' hidden' ) . '><p>' . esc_html(
			sprintf(
				/* translators: 1: site domain, 2: site domain. */
				__( 'This From Email is not on your site\'s domain (%1$s). Many mail servers mark such email as spam or block it. Use an address like wordpress@%2$s and put the visitor\'s email in Reply To.', 'sabdah-contact-form' ),
				$domain,
				$domain
			)
		) . '</p></div>';
		self::error( 'from' );
		echo '</div><div class="sabdah-row">';
		self::label( 'sabdah-n-replyto', __( 'Reply To', 'sabdah-contact-form' ), __( 'When you press Reply, the email goes here. A good choice is the visitor\'s Email field.', 'sabdah-contact-form' ) );
		self::text( 'notif[replyTo]', 'sabdah-n-replyto', $n['replyTo'], true );
		self::error( 'replyTo' );
		echo '</div><div class="sabdah-row sabdah-row--half"><div>';
		self::label( 'sabdah-n-cc', __( 'CC', 'sabdah-contact-form' ), __( 'Copy to these addresses. Everyone can see them.', 'sabdah-contact-form' ) );
		self::text( 'notif[cc]', 'sabdah-n-cc', $n['cc'], true );
		self::error( 'cc' );
		echo '</div><div>';
		self::label( 'sabdah-n-bcc', __( 'BCC', 'sabdah-contact-form' ), __( 'Hidden copy to these addresses.', 'sabdah-contact-form' ) );
		self::text( 'notif[bcc]', 'sabdah-n-bcc', $n['bcc'], true );
		self::error( 'bcc' );
		echo '</div></div><div class="sabdah-row">';
		self::label( 'sabdah-n-subject', __( 'Subject', 'sabdah-contact-form' ), '', true );
		self::text( 'notif[subject]', 'sabdah-n-subject', $n['subject'], true );
		self::error( 'subject' );
		echo '</div><div class="sabdah-row"><div class="sabdah-label-row">';
		self::label( 'sabdah_notif_message', __( 'Message', 'sabdah-contact-form' ), '', true );
		echo self::merge_tag_button( 'sabdah_notif_message', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in merge_tag_button().
		echo '</div>';
		wp_editor(
			$n['message'],
			'sabdah_notif_message',
			array(
				'textarea_name' => 'notif[message]',
				'textarea_rows' => 12,
				'media_buttons' => true,
				'editor_class'  => 'sabdah-editor',
			)
		);
		self::error( 'message' );
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Auto-formatting', 'sabdah-contact-form' ) . self::tip( __( 'Line breaks become paragraphs. Turn this off if you write your own HTML email.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<label class="sabdah-check" for="sabdah-n-daf"><input type="checkbox" id="sabdah-n-daf" name="notif[disableAutoformat]" value="1"' . checked( $n['disableAutoformat'], 1, false ) . ' /> ' . esc_html__( 'Disable auto-formatting', 'sabdah-contact-form' ) . '</label>';
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Attachments', 'sabdah-contact-form' ) . self::tip( __( 'Attach files uploaded in File Upload fields to this email. Large files may stop the email.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		echo '<label class="sabdah-check" for="sabdah-n-att"><input type="checkbox" id="sabdah-n-att" name="notif[enableAttachments]" value="1"' . checked( $n['enableAttachments'], 1, false ) . ' /> ' . esc_html__( 'Attach uploaded files to the email', 'sabdah-contact-form' ) . '</label>';
		if ( ! self::fields_of_type( $form, array( 'fileupload' ) ) ) {
			echo '<p class="description">' . esc_html__( 'This form has no File Upload field yet.', 'sabdah-contact-form' ) . '</p>';
		}
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Conditional Logic', 'sabdah-contact-form' ) . self::tip( __( 'Send this email only when the answers match.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::logic_box( 'notif[conditionalLogic]', $n['conditionalLogic'], __( 'notification', 'sabdah-contact-form' ), false, 'sabdah-n-logic' );
		echo '</div>';
		self::card_close();
		self::save_button( $is_new ? __( 'Save Notification', 'sabdah-contact-form' ) : __( 'Update Notification', 'sabdah-contact-form' ) );
		echo '</form>';
		self::close();
	}

	/**
	 * Email message HTML: post HTML plus simple email layout tags.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function sanitize_message( $html ) {
		$allowed = wp_kses_allowed_html( 'post' );
		foreach ( array( 'table', 'tr', 'td', 'th', 'tbody', 'thead', 'div', 'span', 'p', 'img', 'a' ) as $tag ) {
			if ( ! isset( $allowed[ $tag ] ) ) {
				$allowed[ $tag ] = array();
			}
			$allowed[ $tag ] = array_merge(
				$allowed[ $tag ],
				array(
					'style'       => true,
					'width'       => true,
					'align'       => true,
					'bgcolor'     => true,
					'cellpadding' => true,
					'cellspacing' => true,
					'border'      => true,
				)
			);
		}
		return wp_kses( (string) $html, $allowed );
	}

	/* ---------------------------------------------------------------------
	 * Personal Data
	 * ------------------------------------------------------------------- */

	/**
	 * Personal Data subview.
	 *
	 * @param array $form Form.
	 */
	private static function personal_data( $form ) {
		$meta_columns = array(
			'ip'           => __( 'User IP', 'sabdah-contact-form' ),
			'user_agent'   => __( 'Browser (user agent)', 'sabdah-contact-form' ),
			'source_url'   => __( 'Page URL', 'sabdah-contact-form' ),
			'date_created' => __( 'Entry date', 'sabdah-contact-form' ),
		);
		$data_fields  = array();
		foreach ( $form['fields'] as $field ) {
			if ( Sabdah_Merge_Tags::has_input( $field ) ) {
				$data_fields[ (string) $field['id'] ] = Sabdah_Merge_Tags::field_label( $field );
			}
		}
		if ( self::posted( 'personal_data' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in posted(); sanitized below.
			$in = isset( $_POST['sabdah'] ) && is_array( $_POST['sabdah'] ) ? wp_unslash( $_POST['sabdah'] ) : array();
			$s  = $form['settings'];

			$s['preventIP']          = empty( $in['preventIP'] ) ? 0 : 1;
			$s['retentionPolicy']    = in_array( self::p( $in, 'retentionPolicy' ), array( 'retain', 'trash', 'delete' ), true ) ? $in['retentionPolicy'] : 'retain';
			$s['retentionDays']      = max( 1, min( 36500, absint( self::p( $in, 'retentionDays', 30 ) ) ) );
			$s['exportPersonalData'] = empty( $in['exportPersonalData'] ) ? 0 : 1;
			$ident                   = (string) self::p( $in, 'identificationField' );
			$s['identificationField'] = ( 'created_by' === $ident || preg_match( '/^\d+$/', $ident ) ) ? $ident : '';
			$export                  = array();
			foreach ( (array) self::p( $in, 'exportFields', array() ) as $k ) {
				$k = (string) $k;
				if ( isset( $data_fields[ $k ] ) || isset( $meta_columns[ $k ] ) ) {
					$export[] = $k;
				}
			}
			$s['exportFields'] = $export;
			$form['settings']  = $s;
			if ( $s['exportPersonalData'] && '' === $s['identificationField'] ) {
				self::$errors['identificationField'] = __( 'Choose the field that finds a person\'s entries.', 'sabdah-contact-form' );
				self::$notices[]                     = array( __( 'The settings were not saved. Please fix the errors below.', 'sabdah-contact-form' ), 'error' );
			} else {
				Sabdah_Forms::save( $form );
				$form            = Sabdah_Forms::get( $form['id'] );
				self::$notices[] = array( __( 'Personal data settings saved.', 'sabdah-contact-form' ), 'success' );
			}
		}
		$s = $form['settings'];
		self::open( $form, 'personal-data' );
		echo '<form method="post" class="sabdah-fs-form" novalidate>';
		self::form_fields( 'personal_data' );

		self::card_open( __( 'General Settings', 'sabdah-contact-form' ) );
		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Prevent the storage of IP addresses and browser details', 'sabdah-contact-form' ) . self::tip( __( 'Turn on to not save the visitor IP address and user agent with new entries.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[preventIP]', $s['preventIP'], __( 'Do not save IP address and user agent', 'sabdah-contact-form' ) );
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Retention Policy', 'sabdah-contact-form' ) . self::tip( __( 'Keep entries forever, or move them to the trash or delete them after some days. This runs once a day.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::radios(
			'sabdah[retentionPolicy]',
			array(
				'retain' => __( 'Keep entries forever', 'sabdah-contact-form' ),
				'trash'  => __( 'Move entries to the trash automatically', 'sabdah-contact-form' ),
				'delete' => __( 'Delete entries for good automatically', 'sabdah-contact-form' ),
			),
			$s['retentionPolicy']
		);
		echo '<div class="sabdah-sub" data-sabdah-if="sabdah[retentionPolicy]=trash|delete">';
		self::label( 'sabdah-retentionDays', __( 'Number of days to keep entries', 'sabdah-contact-form' ) );
		echo '<input type="number" min="1" step="1" id="sabdah-retentionDays" name="sabdah[retentionDays]" class="sabdah-small-input" value="' . esc_attr( (string) $s['retentionDays'] ) . '" />';
		echo '<div class="sabdah-notice sabdah-notice--warning"><p>' . esc_html__( 'Entries older than this, and their uploaded files, are removed every day. This cannot be undone.', 'sabdah-contact-form' ) . '</p></div>';
		echo '</div></div>';
		self::card_close();

		self::card_open( __( 'Exporting and Erasing Data', 'sabdah-contact-form' ) );
		echo '<div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Enable integration with the WordPress tools for exporting and erasing personal data', 'sabdah-contact-form' ) . self::tip( __( 'Lets Tools > Export Personal Data and Erase Personal Data find this form\'s entries by email address.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		self::toggle( 'sabdah[exportPersonalData]', $s['exportPersonalData'], __( 'Use the WordPress privacy tools for this form', 'sabdah-contact-form' ) );
		echo '</div><div class="sabdah-sub" data-sabdah-if="sabdah[exportPersonalData]"><div class="sabdah-row">';
		self::label( 'sabdah-identificationField', __( 'Identification Field', 'sabdah-contact-form' ), __( 'The field that holds the person\'s email address. Entries are found by this value.', 'sabdah-contact-form' ) );
		$ident = array( '' => __( 'Select a field', 'sabdah-contact-form' ) ) + self::fields_of_type( $form, array( 'email' ) ) + array( 'created_by' => __( 'Created by (logged-in user)', 'sabdah-contact-form' ) );
		self::select( 'sabdah[identificationField]', 'sabdah-identificationField', $ident, $s['identificationField'] );
		self::error( 'identificationField' );
		echo '</div><div class="sabdah-row"><span class="sabdah-label">' . esc_html__( 'Fields to export and erase', 'sabdah-contact-form' ) . self::tip( __( 'Checked fields are included in the export and are cleared when a person asks to erase their data.', 'sabdah-contact-form' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tip().
		$checked = array_map( 'strval', (array) $s['exportFields'] );
		echo '<div class="sabdah-checklist"><p class="sabdah-checklist__tools"><button type="button" class="button-link" data-sabdah-check-all="1">' . esc_html__( 'Select all', 'sabdah-contact-form' ) . '</button> | <button type="button" class="button-link" data-sabdah-check-all="0">' . esc_html__( 'Select none', 'sabdah-contact-form' ) . '</button></p>';
		foreach ( $data_fields + $meta_columns as $k => $label ) {
			$cid = 'sabdah-export-' . sanitize_html_class( str_replace( '.', '-', $k ) );
			echo '<label class="sabdah-check" for="' . esc_attr( $cid ) . '"><input type="checkbox" id="' . esc_attr( $cid ) . '" name="sabdah[exportFields][]" value="' . esc_attr( $k ) . '"' . checked( in_array( (string) $k, $checked, true ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}
		echo '</div></div></div>';
		self::card_close();

		self::save_button( __( 'Save Settings', 'sabdah-contact-form' ) );
		echo '</form>';
		self::close();
	}
}
