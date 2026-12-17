<?php
/**
 * Drag-and-drop form editor screen, its save and preview AJAX actions.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/editor-settings.php';

/**
 * Form editor.
 */
class Sabdah_Editor {

	/**
	 * Display-only field types (store no value).
	 *
	 * @var array
	 */
	const DISPLAY_TYPES = array( 'html', 'section', 'page' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'in_admin_header', array( __CLASS__, 'hide_notices' ), 1000 );
		add_action( 'wp_ajax_sabdah_save_form', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_sabdah_editor_render_field', array( __CLASS__, 'ajax_render_field' ) );
	}

	/**
	 * Is the current admin screen the form editor.
	 *
	 * @return bool
	 */
	public static function is_editor_screen() {
		if ( ! class_exists( 'Sabdah_Admin' ) ) {
			return false;
		}
		$c = Sabdah_Admin::current();
		return 'sabdah' === $c['page'] && $c['id'] > 0 && '' === $c['view'];
	}

	/**
	 * Remove admin notices from other plugins on the editor to keep the screen clean.
	 */
	public static function hide_notices() {
		if ( ! self::is_editor_screen() ) {
			return;
		}
		/**
		 * Keep other admin notices on the form editor.
		 *
		 * @param bool $hide True hides them (default).
		 */
		if ( ! apply_filters( 'sabdah_editor_hide_notices', true ) ) {
			return;
		}
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'user_admin_notices' );
		remove_all_actions( 'network_admin_notices' );
	}

	/**
	 * Register the editor assets on Sabdah screens (so other screens can reuse the logic UI)
	 * and enqueue them on the editor.
	 */
	public static function assets() {
		if ( ! class_exists( 'Sabdah_Admin' ) || ! Sabdah_Admin::is_sabdah_screen() ) {
			return;
		}
		wp_register_style( 'sabdah-editor', SABDAH_URL . 'assets/css/editor.css', array( 'sabdah-admin', 'dashicons' ), SABDAH_VERSION );
		wp_register_script( 'sabdah-editor', SABDAH_URL . 'assets/js/editor.js', array(), SABDAH_VERSION, true );
		wp_localize_script( 'sabdah-editor', 'sabdahLogicL10n', self::logic_strings() );

		if ( ! self::is_editor_screen() ) {
			return;
		}
		$c    = Sabdah_Admin::current();
		$form = Sabdah_Forms::get( $c['id'] );
		if ( ! $form || ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}

		if ( ! wp_style_is( 'sabdah-form', 'registered' ) && is_readable( SABDAH_DIR . 'assets/css/form.css' ) ) {
			wp_register_style( 'sabdah-form', SABDAH_URL . 'assets/css/form.css', array(), SABDAH_VERSION );
		}
		if ( wp_style_is( 'sabdah-form', 'registered' ) ) {
			wp_enqueue_style( 'sabdah-form' );
		}
		wp_enqueue_media();
		wp_enqueue_style( 'sabdah-editor' );
		wp_enqueue_script( 'sabdah-editor' );
		wp_add_inline_script( 'sabdah-editor', 'window.sabdahEditorData = ' . wp_json_encode( self::script_data( $form ) ) . ';', 'before' );
	}

	/**
	 * Strings for the conditional logic UI.
	 *
	 * @return array
	 */
	public static function logic_strings() {
		return array(
			'enable'      => __( 'Enable Conditional Logic', 'sabdah-contact-form' ),
			'show'        => __( 'Show', 'sabdah-contact-form' ),
			'hide'        => __( 'Hide', 'sabdah-contact-form' ),
			'all'         => __( 'All', 'sabdah-contact-form' ),
			'any'         => __( 'Any', 'sabdah-contact-form' ),
			'subject'     => __( 'this field if', 'sabdah-contact-form' ),
			'match'       => __( 'of the following match:', 'sabdah-contact-form' ),
			'addRule'     => __( 'Add a rule', 'sabdah-contact-form' ),
			'removeRule'  => __( 'Remove this rule', 'sabdah-contact-form' ),
			'enterValue'  => __( 'Enter a value', 'sabdah-contact-form' ),
			'noFields'    => __( 'Add a field with choices or a text value first. Then you can use it in a rule.', 'sabdah-contact-form' ),
			'field'       => __( 'Field', 'sabdah-contact-form' ),
			'operator'    => __( 'Operator', 'sabdah-contact-form' ),
			'value'       => __( 'Value', 'sabdah-contact-form' ),
			'action'      => __( 'Action', 'sabdah-contact-form' ),
			'logicType'   => __( 'Match type', 'sabdah-contact-form' ),
			'empty'       => __( '(empty)', 'sabdah-contact-form' ),
			'operators'   => array(
				'is'          => __( 'is', 'sabdah-contact-form' ),
				'isnot'       => __( 'is not', 'sabdah-contact-form' ),
				'>'           => __( 'greater than', 'sabdah-contact-form' ),
				'<'           => __( 'less than', 'sabdah-contact-form' ),
				'contains'    => __( 'contains', 'sabdah-contact-form' ),
				'starts_with' => __( 'starts with', 'sabdah-contact-form' ),
				'ends_with'   => __( 'ends with', 'sabdah-contact-form' ),
			),
		);
	}

	/**
	 * Field types: from Sabdah_Fields when it is loaded, else a small built-in list so the editor still works.
	 *
	 * @return array type => array( title, icon, group, description, settings, defaults )
	 */
	public static function types() {
		$out = array();
		if ( class_exists( 'Sabdah_Fields' ) && method_exists( 'Sabdah_Fields', 'types' ) ) {
			foreach ( (array) Sabdah_Fields::types() as $type => $obj ) {
				if ( ! is_object( $obj ) ) {
					continue;
				}
				$out[ $type ] = array(
					'type'        => (string) $type,
					'title'       => isset( $obj->title ) ? (string) $obj->title : ucfirst( $type ),
					'icon'        => isset( $obj->icon ) && $obj->icon ? (string) $obj->icon : 'dashicons-editor-textcolor',
					'group'       => isset( $obj->group ) && 'advanced' === $obj->group ? 'advanced' : 'standard',
					'description' => isset( $obj->description ) ? (string) $obj->description : '',
					'settings'    => method_exists( $obj, 'settings' ) ? array_values( (array) $obj->settings() ) : array(),
					'defaults'    => method_exists( $obj, 'defaults' ) ? (array) $obj->defaults() : array(),
				);
			}
		}
		if ( ! $out ) {
			$out = self::fallback_types();
		}
		foreach ( $out as $type => $t ) {
			if ( 'text' === $type || 'textarea' === $type ) {
				foreach ( array( 'max_length', 'min_length', 'link_rule' ) as $k ) {
					if ( ! in_array( $k, $t['settings'], true ) ) {
						$out[ $type ]['settings'][] = $k;
					}
				}
				$t = $out[ $type ];
			}
			if ( 'phone' === $type ) {
				$keys = array_values( array_diff( $out[ $type ]['settings'], array( 'phone_format' ) ) );
				$pos  = array_search( 'required', $keys, true );
				$pos  = false === $pos ? 1 : $pos;
				foreach ( array( 'phone_only', 'phone_preferred', 'phone_country' ) as $k ) {
					if ( ! in_array( $k, $keys, true ) ) {
						array_splice( $keys, $pos, 0, array( $k ) );
					}
				}
				$out[ $type ]['settings'] = $keys;
				if ( ! isset( $out[ $type ]['defaults']['phonePreferred'] ) ) {
					$out[ $type ]['defaults']['phonePreferred'] = array( 'AE', 'IN', 'US', 'GB', 'SA' );
				}
				$t = $out[ $type ];
			}
			if ( ! in_array( 'column_span', $t['settings'], true ) && 'page' !== $type ) {
				$out[ $type ]['settings'][] = 'column_span';
			}
		}
		return $out;
	}

	/**
	 * Built-in type list used only while the field registry is not loaded.
	 *
	 * @return array
	 */
	private static function fallback_types() {
		$basic  = array( 'label', 'description', 'required', 'no_duplicates', 'placeholder', 'label_placement', 'description_placement', 'error_message', 'size', 'css_class', 'admin_label', 'default_value', 'visibility', 'autocomplete', 'prepopulate', 'conditional_logic' );
		$choice = array( 'label', 'description', 'choices', 'required', 'label_placement', 'description_placement', 'error_message', 'css_class', 'admin_label', 'visibility', 'prepopulate', 'conditional_logic' );
		$list   = array(
			'text'         => array( __( 'Single Line Text', 'sabdah-contact-form' ), 'dashicons-editor-textcolor', 'standard', array_merge( $basic, array( 'max_length', 'input_mask' ) ) ),
			'textarea'     => array( __( 'Paragraph Text', 'sabdah-contact-form' ), 'dashicons-editor-paragraph', 'standard', array_merge( $basic, array( 'max_length', 'textarea_height' ) ) ),
			'select'       => array( __( 'Drop Down', 'sabdah-contact-form' ), 'dashicons-arrow-down-alt2', 'standard', array_merge( $choice, array( 'placeholder', 'size', 'autocomplete' ) ) ),
			'multiselect'  => array( __( 'Multi Select', 'sabdah-contact-form' ), 'dashicons-list-view', 'standard', array_merge( $choice, array( 'size' ) ) ),
			'number'       => array( __( 'Number', 'sabdah-contact-form' ), 'dashicons-editor-ol', 'standard', array_merge( $basic, array( 'number_format', 'range', 'calculation' ) ) ),
			'checkbox'     => array( __( 'Checkboxes', 'sabdah-contact-form' ), 'dashicons-yes-alt', 'standard', array_merge( $choice, array( 'select_all', 'other_choice', 'choice_columns' ) ) ),
			'radio'        => array( __( 'Radio Buttons', 'sabdah-contact-form' ), 'dashicons-marker', 'standard', array_merge( $choice, array( 'other_choice', 'choice_columns', 'no_duplicates' ) ) ),
			'hidden'       => array( __( 'Hidden', 'sabdah-contact-form' ), 'dashicons-hidden', 'standard', array( 'label', 'default_value', 'prepopulate' ) ),
			'html'         => array( __( 'HTML', 'sabdah-contact-form' ), 'dashicons-editor-code', 'standard', array( 'label', 'content', 'css_class', 'conditional_logic' ) ),
			'section'      => array( __( 'Section', 'sabdah-contact-form' ), 'dashicons-minus', 'standard', array( 'label', 'description', 'css_class', 'conditional_logic' ) ),
			'page'         => array( __( 'Page', 'sabdah-contact-form' ), 'dashicons-media-default', 'standard', array( 'next_button', 'previous_button', 'css_class', 'conditional_logic' ) ),
			'name'         => array( __( 'Name', 'sabdah-contact-form' ), 'dashicons-id', 'advanced', array( 'label', 'description', 'required', 'name_format', 'sub_labels', 'input_placeholders', 'default_input_values', 'label_placement', 'description_placement', 'sub_label_placement', 'error_message', 'css_class', 'admin_label', 'visibility', 'autocomplete', 'prepopulate', 'conditional_logic' ) ),
			'date'         => array( __( 'Date', 'sabdah-contact-form' ), 'dashicons-calendar-alt', 'advanced', array_merge( $basic, array( 'date_input_type', 'date_format', 'date_range' ) ) ),
			'time'         => array( __( 'Time', 'sabdah-contact-form' ), 'dashicons-clock', 'advanced', array_merge( $basic, array( 'time_format' ) ) ),
			'phone'        => array( __( 'Phone', 'sabdah-contact-form' ), 'dashicons-phone', 'advanced', array_merge( $basic, array( 'phone_format' ) ) ),
			'address'      => array( __( 'Address', 'sabdah-contact-form' ), 'dashicons-location', 'advanced', array( 'label', 'description', 'required', 'address_type', 'default_country', 'sub_labels', 'input_placeholders', 'default_input_values', 'label_placement', 'description_placement', 'sub_label_placement', 'error_message', 'css_class', 'admin_label', 'visibility', 'prepopulate', 'conditional_logic' ) ),
			'website'      => array( __( 'Website', 'sabdah-contact-form' ), 'dashicons-admin-links', 'advanced', $basic ),
			'email'        => array( __( 'Email', 'sabdah-contact-form' ), 'dashicons-email', 'advanced', array_merge( $basic, array( 'email_confirm' ) ) ),
			'fileupload'   => array( __( 'File Upload', 'sabdah-contact-form' ), 'dashicons-upload', 'advanced', array( 'label', 'description', 'required', 'file_extensions', 'file_size', 'multiple_files', 'label_placement', 'description_placement', 'error_message', 'css_class', 'admin_label', 'visibility', 'conditional_logic' ) ),
			'list'         => array( __( 'List', 'sabdah-contact-form' ), 'dashicons-editor-table', 'advanced', array( 'label', 'description', 'required', 'list_columns', 'max_rows', 'label_placement', 'description_placement', 'error_message', 'css_class', 'admin_label', 'visibility', 'prepopulate', 'conditional_logic' ) ),
			'consent'      => array( __( 'Consent', 'sabdah-contact-form' ), 'dashicons-saved', 'advanced', array( 'label', 'description', 'required', 'consent_text', 'consent_description', 'label_placement', 'description_placement', 'error_message', 'css_class', 'admin_label', 'visibility', 'conditional_logic' ) ),
			'image_choice' => array( __( 'Image Choice', 'sabdah-contact-form' ), 'dashicons-format-gallery', 'advanced', array_merge( $choice, array( 'image_choices', 'multiple', 'choice_columns' ) ) ),
		);
		$out = array();
		foreach ( $list as $type => $l ) {
			$defaults = array( 'label' => $l[0] );
			if ( in_array( 'choices', $l[3], true ) ) {
				$defaults['choices'] = array(
					array(
						'text'  => __( 'First Choice', 'sabdah-contact-form' ),
						'value' => __( 'First Choice', 'sabdah-contact-form' ),
					),
					array(
						'text'  => __( 'Second Choice', 'sabdah-contact-form' ),
						'value' => __( 'Second Choice', 'sabdah-contact-form' ),
					),
					array(
						'text'  => __( 'Third Choice', 'sabdah-contact-form' ),
						'value' => __( 'Third Choice', 'sabdah-contact-form' ),
					),
				);
			}
			if ( 'name' === $type ) {
				$defaults['nameFormat'] = 'advanced';
				$defaults['inputs']     = array(
					array( 'id' => '0.2', 'label' => __( 'Prefix', 'sabdah-contact-form' ), 'isHidden' => 1 ),
					array( 'id' => '0.3', 'label' => __( 'First', 'sabdah-contact-form' ) ),
					array( 'id' => '0.4', 'label' => __( 'Middle', 'sabdah-contact-form' ), 'isHidden' => 1 ),
					array( 'id' => '0.6', 'label' => __( 'Last', 'sabdah-contact-form' ) ),
					array( 'id' => '0.8', 'label' => __( 'Suffix', 'sabdah-contact-form' ), 'isHidden' => 1 ),
				);
			}
			if ( 'address' === $type ) {
				$defaults['addressType'] = 'international';
				$defaults['inputs']      = array(
					array( 'id' => '0.1', 'label' => __( 'Street Address', 'sabdah-contact-form' ) ),
					array( 'id' => '0.2', 'label' => __( 'Address Line 2', 'sabdah-contact-form' ) ),
					array( 'id' => '0.3', 'label' => __( 'City', 'sabdah-contact-form' ) ),
					array( 'id' => '0.4', 'label' => __( 'State / Province / Region', 'sabdah-contact-form' ) ),
					array( 'id' => '0.5', 'label' => __( 'ZIP / Postal Code', 'sabdah-contact-form' ) ),
					array( 'id' => '0.6', 'label' => __( 'Country', 'sabdah-contact-form' ) ),
				);
			}
			if ( 'page' === $type ) {
				$defaults = array(
					'label'          => '',
					'nextButton'     => array( 'type' => 'text', 'text' => __( 'Next', 'sabdah-contact-form' ), 'imageUrl' => '', 'conditionalLogic' => null ),
					'previousButton' => array( 'type' => 'text', 'text' => __( 'Previous', 'sabdah-contact-form' ), 'imageUrl' => '' ),
				);
			}
			if ( 'section' === $type ) {
				$defaults['label'] = __( 'Section Break', 'sabdah-contact-form' );
			}
			if ( 'consent' === $type ) {
				$defaults['consentText'] = __( 'I agree to the privacy policy.', 'sabdah-contact-form' );
			}
			if ( 'html' === $type ) {
				$defaults['label']   = __( 'HTML Block', 'sabdah-contact-form' );
				$defaults['content'] = '';
			}
			$out[ $type ] = array(
				'type'        => $type,
				'title'       => $l[0],
				'icon'        => $l[1],
				'group'       => $l[2],
				'description' => '',
				'settings'    => $l[3],
				'defaults'    => $defaults,
			);
		}
		return $out;
	}

	/**
	 * Preview markup of one field as it looks on the form.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return string HTML.
	 */
	public static function field_preview( $field, $form ) {
		$type = isset( $field['type'] ) ? $field['type'] : '';
		if ( class_exists( 'Sabdah_Fields' ) && method_exists( 'Sabdah_Fields', 'get' ) ) {
			$obj = Sabdah_Fields::get( $type );
			if ( $obj && method_exists( $obj, 'field_html' ) ) {
				try {
					return (string) $obj->field_html( $field, '', $form, 'editor' );
				} catch ( Throwable $e ) {
					unset( $e );
				}
			}
		}
		$label = isset( $field['label'] ) && '' !== $field['label'] ? $field['label'] : $type;
		return '<div class="sabdah-ed-placeholder"><span class="sabdah-ed-placeholder__label">' . esc_html( $label ) . '</span><span class="sabdah-ed-placeholder__box"></span></div>';
	}

	/**
	 * Countries for the phone field settings: code, name, dial code.
	 *
	 * @return array
	 */
	public static function phone_countries() {
		$file  = SABDAH_DIR . 'includes/fields/phone-countries.php';
		$dials = is_readable( $file ) ? include $file : array();
		$names = class_exists( 'Sabdah_Field_Address' ) && method_exists( 'Sabdah_Field_Address', 'countries' ) ? (array) Sabdah_Field_Address::countries() : array();
		$out   = array();
		foreach ( (array) $dials as $code => $dial ) {
			$out[] = array(
				'code' => (string) $code,
				'name' => isset( $names[ $code ] ) ? (string) $names[ $code ] : (string) $code,
				'dial' => (string) $dial,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		return $out;
	}

	/**
	 * Field ids that have saved values in entries.
	 *
	 * @param int $form_id Form id.
	 * @return int[]
	 */
	public static function fields_with_entries( $form_id ) {
		global $wpdb;
		$t = Sabdah_Install::table( 'entry_meta' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		$keys = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT meta_key FROM %i WHERE form_id = %d', $t, $form_id ) );
		$ids  = array();
		foreach ( (array) $keys as $k ) {
			if ( preg_match( '/^(\d+)(\.\d+)?$/', (string) $k, $m ) ) {
				$ids[ (int) $m[1] ] = (int) $m[1];
			}
		}
		return array_values( $ids );
	}

	/**
	 * Data for editor.js.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function script_data( $form ) {
		$types    = self::types();
		$previews = array();
		foreach ( $form['fields'] as $field ) {
			if ( isset( $field['id'] ) ) {
				$previews[ (string) $field['id'] ] = self::field_preview( $field, $form );
			}
		}
		$with_entries = self::fields_with_entries( $form['id'] );
		$next         = class_exists( 'Sabdah_Forms' ) ? Sabdah_Forms::next_field_id( $form ) : 1;
		if ( $with_entries ) {
			$next = max( $next, max( $with_entries ) + 1 );
		}
		$masks = array();
		foreach ( sabdah_editor_input_masks() as $label => $mask ) {
			$masks[] = array(
				'label' => $label,
				'mask'  => $mask,
			);
		}
		$bulk = array();
		foreach ( sabdah_editor_bulk_lists() as $label => $items ) {
			$bulk[] = array(
				'label' => $label,
				'items' => array_values( $items ),
			);
		}
		return array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'sabdah_editor' ),
			'form'         => array(
				'id'             => (int) $form['id'],
				'title'          => $form['title'],
				'description'    => $form['description'],
				'fields'         => array_values( $form['fields'] ),
				'button'         => $form['settings']['button'],
				'pagination'     => $form['settings']['pagination'],
				'lastPageButton' => $form['settings']['lastPageButton'],
				'labelPlacement' => $form['settings']['labelPlacement'],
			),
			'previews'     => (object) $previews,
			'nextId'       => (int) $next,
			'withEntries'  => $with_entries,
			'types'        => (object) $types,
			'controls'     => sabdah_editor_controls(),
			'panels'       => sabdah_editor_panels(),
			'masks'        => $masks,
			'bulk'         => $bulk,
			'countries'    => sabdah_editor_countries(),
			'phoneCountries' => self::phone_countries(),
			'autocomplete' => sabdah_editor_autocomplete_tokens(),
			'displayTypes' => self::DISPLAY_TYPES,
			'logic'        => self::logic_strings(),
			'i18n'         => self::strings(),
		);
	}

	/**
	 * Editor UI strings.
	 *
	 * @return array
	 */
	private static function strings() {
		return array(
			'saved'            => __( 'Form saved.', 'sabdah-contact-form' ),
			'saving'           => __( 'Saving...', 'sabdah-contact-form' ),
			'saveForm'         => __( 'Save Form', 'sabdah-contact-form' ),
			'saveError'        => __( 'The form could not be saved. Please try again.', 'sabdah-contact-form' ),
			'unsaved'          => __( 'You have unsaved changes.', 'sabdah-contact-form' ),
			'leave'            => __( 'You have unsaved changes. Leave this page?', 'sabdah-contact-form' ),
			'fieldAdded'       => __( 'Field added.', 'sabdah-contact-form' ),
			'fieldDeleted'     => __( 'Field deleted.', 'sabdah-contact-form' ),
			'fieldRestored'    => __( 'Field restored.', 'sabdah-contact-form' ),
			'fieldCopied'      => __( 'Field copied.', 'sabdah-contact-form' ),
			'fieldMoved'       => __( 'Field moved.', 'sabdah-contact-form' ),
			'fieldResized'     => __( 'Field width changed.', 'sabdah-contact-form' ),
			'undo'             => __( 'Undo', 'sabdah-contact-form' ),
			'confirmDelete'    => __( 'Delete this field?', 'sabdah-contact-form' ),
			'confirmDeleteEntries' => __( 'This field has entries. If you delete it, its saved values will no longer show. Delete this field?', 'sabdah-contact-form' ),
			'dragField'        => __( 'Drag to move', 'sabdah-contact-form' ),
			'moveUp'           => __( 'Move up', 'sabdah-contact-form' ),
			'moveDown'         => __( 'Move down', 'sabdah-contact-form' ),
			'duplicate'        => __( 'Duplicate', 'sabdah-contact-form' ),
			'settings'         => __( 'Field settings', 'sabdah-contact-form' ),
			'delete'           => __( 'Delete', 'sabdah-contact-form' ),
			'resize'           => __( 'Change width', 'sabdah-contact-form' ),
			'selectField'      => __( 'Select a field in the form to see its settings.', 'sabdah-contact-form' ),
			'noMatch'          => __( 'No fields match your search.', 'sabdah-contact-form' ),
			'id'               => __( 'ID', 'sabdah-contact-form' ),
			'formSettings'     => __( 'Form', 'sabdah-contact-form' ),
			'formSettingsDesc' => __( 'The title and description at the top of the form.', 'sabdah-contact-form' ),
			'formTitle'        => __( 'Form Title', 'sabdah-contact-form' ),
			'formDescription'  => __( 'Form Description', 'sabdah-contact-form' ),
			'untitled'         => __( 'Untitled form', 'sabdah-contact-form' ),
			'addDescription'   => __( 'Click to add a description', 'sabdah-contact-form' ),
			'editHeading'      => __( 'Edit form title and description', 'sabdah-contact-form' ),
			'submitButton'     => __( 'Submit Button', 'sabdah-contact-form' ),
			'submitButtonDesc' => __( 'The button that sends the form.', 'sabdah-contact-form' ),
			'editSubmit'       => __( 'Edit the submit button', 'sabdah-contact-form' ),
			'buttonType'       => __( 'Button Type', 'sabdah-contact-form' ),
			'text'             => __( 'Text', 'sabdah-contact-form' ),
			'image'            => __( 'Image', 'sabdah-contact-form' ),
			'buttonText'       => __( 'Button Text', 'sabdah-contact-form' ),
			'imageUrl'         => __( 'Image URL', 'sabdah-contact-form' ),
			'chooseImage'      => __( 'Choose image', 'sabdah-contact-form' ),
			'removeImage'      => __( 'Remove image', 'sabdah-contact-form' ),
			'useImage'         => __( 'Use this image', 'sabdah-contact-form' ),
			'buttonWidth'      => __( 'Button Width', 'sabdah-contact-form' ),
			'widthAuto'        => __( 'Auto', 'sabdah-contact-form' ),
			'widthFull'        => __( 'Fill the row', 'sabdah-contact-form' ),
			'buttonLocation'   => __( 'Button Location', 'sabdah-contact-form' ),
			'locBottom'        => __( 'End of the form', 'sabdah-contact-form' ),
			'locInline'        => __( 'Next to the last field', 'sabdah-contact-form' ),
			'logicNextSubject' => __( 'the Next button if', 'sabdah-contact-form' ),
			'logicSubmitSubject' => __( 'the submit button if', 'sabdah-contact-form' ),
			'buttonLogicHelp'  => __( 'Show or hide the submit button based on answers in the form.', 'sabdah-contact-form' ),
			'pagination'       => __( 'Pagination', 'sabdah-contact-form' ),
			'paginationDesc'   => __( 'Settings for multi-page forms.', 'sabdah-contact-form' ),
			'startPaging'      => __( 'Start Paging', 'sabdah-contact-form' ),
			'endPaging'        => __( 'End Paging', 'sabdah-contact-form' ),
			'editPaging'       => __( 'Edit pagination settings', 'sabdah-contact-form' ),
			'progressType'     => __( 'Progress Indicator', 'sabdah-contact-form' ),
			'progressHelp'     => __( 'How people see their progress through the pages.', 'sabdah-contact-form' ),
			'progressBar'      => __( 'Progress Bar', 'sabdah-contact-form' ),
			'steps'            => __( 'Steps', 'sabdah-contact-form' ),
			'none'             => __( 'None', 'sabdah-contact-form' ),
			'pageNames'        => __( 'Page Names', 'sabdah-contact-form' ),
			'pageNamesHelp'    => __( 'Names shown in the progress bar or steps.', 'sabdah-contact-form' ),
			/* translators: %d: page or column number. */
			'pageN'            => __( 'Page %d', 'sabdah-contact-form' ),
			'progressColor'    => __( 'Progress Bar Colour', 'sabdah-contact-form' ),
			'progressColorHelp' => __( 'Leave empty to use the form design colour.', 'sabdah-contact-form' ),
			'completionText'   => __( 'Text When Complete', 'sabdah-contact-form' ),
			'completionHelp'   => __( 'Shown in the progress bar when the form is sent.', 'sabdah-contact-form' ),
			'showOnConfirm'    => __( 'Show the full progress bar on the confirmation', 'sabdah-contact-form' ),
			'lastPageButton'   => __( 'Previous Button on the Last Page', 'sabdah-contact-form' ),
			'lastPageHelp'     => __( 'The button that goes back from the last page.', 'sabdah-contact-form' ),
			'pageBreak'        => __( 'Page Break', 'sabdah-contact-form' ),
			/* translators: %d: page or column number. */
			'endOfPage'        => __( 'End of page %d', 'sabdah-contact-form' ),
			/* translators: %d: page or column number. */
			'startOfPage'      => __( 'Start of page %d', 'sabdah-contact-form' ),
			'next'             => __( 'Next', 'sabdah-contact-form' ),
			'previous'         => __( 'Previous', 'sabdah-contact-form' ),
			'emptyTitle'       => __( 'Drag a field here or click a field on the right', 'sabdah-contact-form' ),
			'emptyText'        => __( 'Your form has no fields yet.', 'sabdah-contact-form' ),
			'addChoice'        => __( 'Add a choice', 'sabdah-contact-form' ),
			'removeChoice'     => __( 'Remove this choice', 'sabdah-contact-form' ),
			'choiceText'       => __( 'Choice text', 'sabdah-contact-form' ),
			'choiceValue'      => __( 'Value', 'sabdah-contact-form' ),
			'showValues'       => __( 'Show values', 'sabdah-contact-form' ),
			'showValuesHelp'   => __( 'Save a different value than the text people see.', 'sabdah-contact-form' ),
			'defaultChoice'    => __( 'Selected by default', 'sabdah-contact-form' ),
			'bulkAdd'          => __( 'Bulk Add / Ready Lists', 'sabdah-contact-form' ),
			'bulkHelp'         => __( 'Pick a ready list or type one choice per line. Use "text|value" to set a different value.', 'sabdah-contact-form' ),
			'bulkInsert'       => __( 'Insert Choices', 'sabdah-contact-form' ),
			'bulkReplace'      => __( 'Replace current choices', 'sabdah-contact-form' ),
			'cancel'           => __( 'Cancel', 'sabdah-contact-form' ),
			'close'            => __( 'Close', 'sabdah-contact-form' ),
			'dragChoice'       => __( 'Drag to sort', 'sabdah-contact-form' ),
			'newChoice'        => __( 'New Choice', 'sabdah-contact-form' ),
			'choiceImage'      => __( 'Choice image', 'sabdah-contact-form' ),
			'showLabel'        => __( 'Show the choice text', 'sabdah-contact-form' ),
			'subInput'         => __( 'Part', 'sabdah-contact-form' ),
			'subLabel'         => __( 'Custom sub-label', 'sabdah-contact-form' ),
			'show'             => __( 'Show', 'sabdah-contact-form' ),
			'placeholder'      => __( 'Placeholder', 'sabdah-contact-form' ),
			'defaultValue'     => __( 'Default value', 'sabdah-contact-form' ),
			'noParts'          => __( 'This field has no parts in the current format.', 'sabdah-contact-form' ),
			'maskOn'           => __( 'Use an input mask', 'sabdah-contact-form' ),
			'maskCustom'       => __( 'Custom mask', 'sabdah-contact-form' ),
			'maskPick'         => __( 'Ready masks', 'sabdah-contact-form' ),
			'min'              => __( 'Min', 'sabdah-contact-form' ),
			'max'              => __( 'Max', 'sabdah-contact-form' ),
			'formula'          => __( 'Formula', 'sabdah-contact-form' ),
			'insertMergeTag'   => __( 'Insert merge tag', 'sabdah-contact-form' ),
			'noNumberFields'   => __( 'Add a Number field first.', 'sabdah-contact-form' ),
			'validateFormula'  => __( 'Check formula', 'sabdah-contact-form' ),
			'formulaOk'        => __( 'The formula looks good.', 'sabdah-contact-form' ),
			'formulaBad'       => __( 'The formula has a problem. Use numbers, number field tags and + - * / ( ) only.', 'sabdah-contact-form' ),
			'formulaUnknown'   => __( 'This tag is not a number field in this form:', 'sabdah-contact-form' ),
			'rounding'         => __( 'Rounding', 'sabdah-contact-form' ),
			'noRounding'       => __( 'Do not round', 'sabdah-contact-form' ),
			/* translators: %d: number of decimal places. */
			'decimals'         => __( '%d decimal places', 'sabdah-contact-form' ),
			'firstDate'        => __( 'First date', 'sabdah-contact-form' ),
			'lastDate'         => __( 'Last date', 'sabdah-contact-form' ),
			'maxFiles'         => __( 'Maximum number of files', 'sabdah-contact-form' ),
			'column'           => __( 'Column name', 'sabdah-contact-form' ),
			'addColumn'        => __( 'Add a column', 'sabdah-contact-form' ),
			'removeColumn'     => __( 'Remove this column', 'sabdah-contact-form' ),
			/* translators: %d: page or column number. */
			'columnN'          => __( 'Column %d', 'sabdah-contact-form' ),
			'paramName'        => __( 'Parameter name', 'sabdah-contact-form' ),
			'paramHelp'        => __( 'Example: with "city", the link ?city=Pune fills this field.', 'sabdah-contact-form' ),
			'state'            => __( 'Default state / province', 'sabdah-contact-form' ),
			'noCountry'        => __( '(none)', 'sabdah-contact-form' ),
			'imageStyle'       => __( 'Image shape', 'sabdah-contact-form' ),
			'searchField'      => __( 'Search for a field', 'sabdah-contact-form' ),
			'notFound'         => __( 'This field type is not available.', 'sabdah-contact-form' ),
			'showSidebar'      => __( 'Show fields panel', 'sabdah-contact-form' ),
			'collapseSidebar'  => __( 'Hide fields panel', 'sabdah-contact-form' ),
			'tooWide'          => __( 'A row can hold up to 4 fields.', 'sabdah-contact-form' ),
			'unnamed'          => __( 'Untitled', 'sabdah-contact-form' ),
			'linkError'        => __( 'Error message', 'sabdah-contact-form' ),
			'linkErrorDefault' => __( 'Links are not allowed in this field.', 'sabdah-contact-form' ),
			/* translators: 1: characters typed, 2: limit. */
			'counter'          => __( '%1$s / %2$s', 'sabdah-contact-form' ),
			'detectCountry'    => __( 'Detect from the visitor\'s browser language', 'sabdah-contact-form' ),
			'searchCountry'    => __( 'Search countries', 'sabdah-contact-form' ),
			'removeCountry'    => __( 'Remove', 'sabdah-contact-form' ),
			'noneSelected'     => __( 'None selected.', 'sabdah-contact-form' ),
			'clearAll'         => __( 'Clear all', 'sabdah-contact-form' ),
			'none2'            => __( '- none -', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Print the editor screen.
	 *
	 * @param array $form Form.
	 */
	public static function render( $form ) {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		$types    = self::types();
		$groups   = array(
			'standard' => __( 'Standard Fields', 'sabdah-contact-form' ),
			'advanced' => __( 'Advanced Fields', 'sabdah-contact-form' ),
		);
		$settings = Sabdah_Admin::url(
			array(
				'id'   => $form['id'],
				'view' => 'settings',
			)
		);
		$entries  = Sabdah_Admin::url(
			array(
				'page' => 'sabdah_entries',
				'id'   => $form['id'],
			)
		);
		$preview  = class_exists( 'Sabdah_Preview' ) && method_exists( 'Sabdah_Preview', 'url' ) ? Sabdah_Preview::url( $form['id'] ) : '';
		$place    = in_array( $form['settings']['labelPlacement'], array( 'top', 'left', 'right' ), true ) ? $form['settings']['labelPlacement'] : 'top';
		?>
		<div class="sabdah-page sabdah-editor" id="sabdah-editor" data-form-id="<?php echo esc_attr( $form['id'] ); ?>">
			<hr class="wp-header-end" />
			<div class="sabdah-ed-bar">
				<?php echo Sabdah_Admin::form_switcher( $form, 'edit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in form_switcher(). ?>
				<nav class="sabdah-ed-bar__links" aria-label="<?php esc_attr_e( 'Form menu', 'sabdah-contact-form' ); ?>">
					<a class="sabdah-ed-bar__link" href="<?php echo esc_url( $settings ); ?>"><?php esc_html_e( 'Settings', 'sabdah-contact-form' ); ?></a>
					<a class="sabdah-ed-bar__link" href="<?php echo esc_url( $entries ); ?>"><?php esc_html_e( 'Entries', 'sabdah-contact-form' ); ?></a>
				</nav>
				<div class="sabdah-ed-bar__end">
					<span class="sabdah-ed-status" id="sabdah-ed-status" aria-hidden="true"></span>
					<?php
					if ( class_exists( 'Sabdah_Embed' ) && method_exists( 'Sabdah_Embed', 'chip' ) ) {
						echo Sabdah_Embed::chip( $form['id'], 'sabdah-chip--bar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in chip().
					}
					if ( class_exists( 'Sabdah_Embed' ) && method_exists( 'Sabdah_Embed', 'button' ) ) {
						echo Sabdah_Embed::button( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by Sabdah_Embed.
					}
					if ( $preview ) {
						echo '<a class="sabdah-btn sabdah-btn--ghost" id="sabdah-ed-preview" href="' . esc_url( $preview ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-visibility" aria-hidden="true"></span> ' . esc_html__( 'Preview', 'sabdah-contact-form' ) . '</a>';
					}
					?>
					<button type="button" class="sabdah-btn sabdah-ed-save" id="sabdah-ed-save" aria-keyshortcuts="Control+S Meta+S">
						<span class="dashicons dashicons-saved" aria-hidden="true"></span>
						<span class="sabdah-ed-save__text"><?php esc_html_e( 'Save Form', 'sabdah-contact-form' ); ?></span>
					</button>
					<button type="button" class="sabdah-btn sabdah-btn--ghost sabdah-ed-sidetoggle" id="sabdah-ed-sidetoggle" aria-controls="sabdah-ed-side" aria-expanded="false">
						<span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Show fields panel', 'sabdah-contact-form' ); ?></span>
					</button>
				</div>
			</div>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- One-time display flag after the form was created.
			if ( isset( $_GET['created'] ) && class_exists( 'Sabdah_Embed' ) && method_exists( 'Sabdah_Embed', 'chip' ) ) :
				?>
			<div class="sabdah-created sabdah-dismissible" role="status">
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<p class="sabdah-created__text">
					<strong><?php esc_html_e( 'Form saved.', 'sabdah-contact-form' ); ?></strong>
					<?php esc_html_e( 'Shortcode:', 'sabdah-contact-form' ); ?>
					<?php echo Sabdah_Embed::chip( $form['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in chip(). ?>
					<span class="sabdah-created__sep" aria-hidden="true">&middot;</span>
					<?php esc_html_e( 'More ways to show it:', 'sabdah-contact-form' ); ?>
					<a class="sabdah-link" href="<?php echo esc_url( Sabdah_Embed::tab_url( $form['id'] ) ); ?>"><?php esc_html_e( 'Embed tab', 'sabdah-contact-form' ); ?></a>
				</p>
				<button type="button" class="sabdah-created__close" data-sabdah-dismiss="1"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Dismiss', 'sabdah-contact-form' ); ?></span></button>
			</div>
			<?php endif; ?>

			<div class="sabdah-ed-main">
				<div class="sabdah-ed-canvas-wrap" id="sabdah-ed-canvas-wrap">
					<div class="sabdah-ed-canvas sabdah-wrap sabdah-wrap--<?php echo esc_attr( $form['id'] ); ?> sabdah-labels--<?php echo esc_attr( $place ); ?>" id="sabdah-ed-canvas">
						<div class="sabdah-ed-heading" id="sabdah-ed-heading" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Edit form title and description', 'sabdah-contact-form' ); ?>">
							<h1 class="sabdah-ed-heading__title" id="sabdah-ed-title"><?php echo esc_html( $form['title'] ); ?></h1>
							<div class="sabdah-ed-heading__desc" id="sabdah-ed-desc"><?php echo wp_kses_post( $form['description'] ); ?></div>
						</div>
						<div class="sabdah-ed-paging sabdah-ed-paging--start" id="sabdah-ed-paging-start" role="button" tabindex="0" hidden></div>
						<div class="sabdah-ed-fields" id="sabdah-ed-fields" role="list" aria-label="<?php esc_attr_e( 'Form fields', 'sabdah-contact-form' ); ?>"></div>
						<div class="sabdah-ed-empty" id="sabdah-ed-empty" hidden>
							<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
							<strong><?php esc_html_e( 'Drag a field here or click a field on the right', 'sabdah-contact-form' ); ?></strong>
							<span><?php esc_html_e( 'Your form has no fields yet.', 'sabdah-contact-form' ); ?></span>
						</div>
						<div class="sabdah-ed-paging sabdah-ed-paging--end" id="sabdah-ed-paging-end" role="button" tabindex="0" hidden></div>
						<div class="sabdah-ed-submit" id="sabdah-ed-submit" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Edit the submit button', 'sabdah-contact-form' ); ?>"></div>
					</div>
				</div>

				<aside class="sabdah-ed-side" id="sabdah-ed-side" aria-label="<?php esc_attr_e( 'Fields and settings', 'sabdah-contact-form' ); ?>">
					<div class="sabdah-ed-search">
						<label class="screen-reader-text" for="sabdah-ed-search"><?php esc_html_e( 'Search for a field', 'sabdah-contact-form' ); ?></label>
						<input type="search" id="sabdah-ed-search" class="sabdah-ed-search__input" placeholder="<?php esc_attr_e( 'Search for a field', 'sabdah-contact-form' ); ?>" autocomplete="off" />
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
					</div>
					<div class="sabdah-ed-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Sidebar', 'sabdah-contact-form' ); ?>">
						<button type="button" role="tab" class="sabdah-ed-tab is-active" id="sabdah-ed-tab-add" aria-controls="sabdah-ed-panel-add" aria-selected="true"><?php esc_html_e( 'Add Fields', 'sabdah-contact-form' ); ?></button>
						<button type="button" role="tab" class="sabdah-ed-tab" id="sabdah-ed-tab-settings" aria-controls="sabdah-ed-panel-settings" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Field Settings', 'sabdah-contact-form' ); ?></button>
					</div>
					<div class="sabdah-ed-panel" id="sabdah-ed-panel-add" role="tabpanel" aria-labelledby="sabdah-ed-tab-add">
						<p class="sabdah-ed-intro">
							<span class="dashicons dashicons-move" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Drag a field into the form, or click it to add it at the end. Then click the field to change its settings.', 'sabdah-contact-form' ); ?></span>
						</p>
						<?php foreach ( $groups as $gkey => $glabel ) : ?>
							<?php
							$in_group = array_filter(
								$types,
								static function ( $t ) use ( $gkey ) {
									return $t['group'] === $gkey;
								}
							);
							if ( ! $in_group ) {
								continue;
							}
							?>
							<section class="sabdah-ed-group is-open" data-group="<?php echo esc_attr( $gkey ); ?>">
								<h2 class="sabdah-ed-group__head">
									<button type="button" class="sabdah-ed-group__toggle" aria-expanded="true" aria-controls="sabdah-ed-group-<?php echo esc_attr( $gkey ); ?>">
										<?php echo esc_html( $glabel ); ?>
										<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
									</button>
								</h2>
								<div class="sabdah-ed-group__body" id="sabdah-ed-group-<?php echo esc_attr( $gkey ); ?>">
									<?php foreach ( $in_group as $t ) : ?>
										<button type="button" class="sabdah-ed-add" data-type="<?php echo esc_attr( $t['type'] ); ?>" data-search="<?php echo esc_attr( strtolower( $t['title'] . ' ' . $t['type'] . ' ' . $t['description'] ) ); ?>" title="<?php echo esc_attr( $t['description'] ? $t['description'] : $t['title'] ); ?>">
											<span class="dashicons <?php echo esc_attr( $t['icon'] ); ?>" aria-hidden="true"></span>
											<span class="sabdah-ed-add__title"><?php echo esc_html( $t['title'] ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endforeach; ?>
						<p class="sabdah-ed-nomatch" id="sabdah-ed-nomatch" hidden><?php esc_html_e( 'No fields match your search.', 'sabdah-contact-form' ); ?></p>
					</div>
					<div class="sabdah-ed-panel" id="sabdah-ed-panel-settings" role="tabpanel" aria-labelledby="sabdah-ed-tab-settings" hidden>
						<div id="sabdah-ed-settings"></div>
					</div>
				</aside>
			</div>
			<div class="screen-reader-text" id="sabdah-ed-live" aria-live="polite" aria-atomic="true"></div>
			<div class="sabdah-ed-toast" id="sabdah-ed-toast" role="status" hidden></div>
			<noscript><p class="sabdah-ed-nojs"><?php esc_html_e( 'The form editor needs JavaScript.', 'sabdah-contact-form' ); ?></p></noscript>
		</div>
		<?php
	}

	/**
	 * Check nonce + capability for editor AJAX; dies on failure.
	 */
	private static function check_ajax() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'sabdah-contact-form' ) ), 403 );
		}
		if ( ! check_ajax_referer( 'sabdah_editor', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page.', 'sabdah-contact-form' ) ), 403 );
		}
	}

	/**
	 * Decode a JSON POST parameter.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	private static function post_json( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in check_ajax(); JSON is sanitized field by field after decoding.
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		return json_decode( $raw, true );
	}

	/**
	 * AJAX: save title, description, fields, button and pagination.
	 */
	public static function ajax_save() {
		self::check_ajax();
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
		$form    = $form_id ? Sabdah_Forms::get( $form_id ) : null;
		if ( ! $form ) {
			wp_send_json_error( array( 'message' => __( 'This form does not exist.', 'sabdah-contact-form' ) ), 404 );
		}
		$data = self::post_json( 'form' );
		if ( ! is_array( $data ) ) {
			wp_send_json_error( array( 'message' => __( 'The form data is not valid.', 'sabdah-contact-form' ) ), 400 );
		}
		$types = self::types();

		$form['title']       = isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : $form['title'];
		$form['description'] = isset( $data['description'] ) ? wp_kses_post( $data['description'] ) : $form['description'];
		if ( isset( $data['fields'] ) && is_array( $data['fields'] ) ) {
			$form['fields'] = self::sanitize_fields( $data['fields'], $types );
		}
		if ( isset( $data['button'] ) && is_array( $data['button'] ) ) {
			$form['settings']['button'] = self::sanitize_submit_button( $data['button'] );
		}
		if ( isset( $data['pagination'] ) && is_array( $data['pagination'] ) ) {
			$form['settings']['pagination'] = self::sanitize_pagination( $data['pagination'] );
		}
		if ( isset( $data['lastPageButton'] ) && is_array( $data['lastPageButton'] ) ) {
			$form['settings']['lastPageButton'] = self::sanitize_button( $data['lastPageButton'], false );
		}

		Sabdah_Forms::save( $form );
		Sabdah_Forms::flush( $form_id );
		$saved = Sabdah_Forms::get( $form_id );
		wp_send_json_success(
			array(
				'message' => __( 'Form saved.', 'sabdah-contact-form' ),
				'title'   => $saved['title'],
				'fields'  => $saved['fields'],
			)
		);
	}

	/**
	 * AJAX: preview markup of one or more fields.
	 * POST: nonce, form_id, fields (JSON array of field arrays). Returns { html: { id: markup } }.
	 */
	public static function ajax_render_field() {
		self::check_ajax();
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
		$form    = $form_id ? Sabdah_Forms::get( $form_id ) : null;
		if ( ! $form ) {
			wp_send_json_error( array( 'message' => __( 'This form does not exist.', 'sabdah-contact-form' ) ), 404 );
		}
		$list = self::post_json( 'fields' );
		if ( ! is_array( $list ) ) {
			$one  = self::post_json( 'field' );
			$list = is_array( $one ) ? array( $one ) : array();
		}
		$fields = self::sanitize_fields( array_slice( $list, 0, 200 ), self::types() );
		// Let the preview see the edited fields (for calculations, logic and labels).
		$by_id = array();
		foreach ( $form['fields'] as $i => $f ) {
			$by_id[ (int) $f['id'] ] = $i;
		}
		foreach ( $fields as $f ) {
			if ( isset( $by_id[ $f['id'] ] ) ) {
				$form['fields'][ $by_id[ $f['id'] ] ] = $f;
			} else {
				$form['fields'][] = $f;
			}
		}
		$html = array();
		foreach ( $fields as $f ) {
			$html[ (string) $f['id'] ] = self::field_preview( $f, $form );
		}
		wp_send_json_success( array( 'html' => (object) $html ) );
	}

	/**
	 * Sanitize a list of fields. Drops fields of unknown types and repeated ids.
	 *
	 * @param array $fields Raw fields.
	 * @param array $types  Known types.
	 * @return array
	 */
	public static function sanitize_fields( $fields, $types ) {
		$out  = array();
		$seen = array();
		foreach ( (array) $fields as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$field = self::sanitize_field( $raw, $types );
			if ( ! $field || isset( $seen[ $field['id'] ] ) ) {
				continue;
			}
			$seen[ $field['id'] ] = true;
			$out[]                = $field;
		}
		return $out;
	}

	/**
	 * Property groups for sanitizing.
	 *
	 * @return array
	 */
	private static function prop_rules() {
		return array(
			'text'  => array( 'label', 'adminLabel', 'placeholder', 'defaultValue', 'errorMessage', 'inputMask', 'autocomplete', 'dateMin', 'dateMax', 'defaultCountry', 'defaultState', 'allowedExtensions', 'calculationFormula', 'linkErrorMessage' ),
			'html'  => array( 'description', 'content', 'consentText', 'consentDescription' ),
			'int'   => array( 'isRequired', 'noDuplicates', 'maxLength', 'minLength', 'enableChoiceValue', 'enableOtherChoice', 'enableSelectAll', 'emailConfirmEnabled', 'maxFileSize', 'multipleFiles', 'maxFiles', 'enableColumns', 'maxRows', 'textareaHeight', 'allowsPrepopulate', 'enableCalculation', 'multiple', 'imageChoiceShowLabel' ),
			'enum'  => array(
				'size'                 => array( 'small', 'medium', 'large' ),
				'visibility'           => array( 'visible', 'hidden', 'administrative' ),
				'labelPlacement'       => array( '', 'top', 'left', 'right', 'hidden' ),
				'descriptionPlacement' => array( '', 'below', 'above' ),
				'subLabelPlacement'    => array( '', 'below', 'above', 'hidden' ),
				'choiceColumns'        => array( '1', '2', '3', 'inline' ),
				'imageChoiceStyle'     => array( 'square', 'circle', 'natural' ),
				'numberFormat'         => array( 'decimal_dot', 'decimal_comma', 'currency' ),
				'dateType'             => array( 'picker', 'field', 'dropdown' ),
				'dateFormat'           => array( 'mdy', 'dmy', 'ymd', 'dmy_dash', 'dmy_dot', 'ymd_slash', 'ymd_dash', 'ymd_dot' ),
				'timeFormat'           => array( '12', '24' ),
				'phoneFormat'          => array( 'international', 'standard' ),
				'addressType'          => array( 'international', 'us', 'canadian' ),
				'nameFormat'           => array( 'simple', 'advanced' ),
				'calculationRounding'  => array( '', '0', '1', '2', '3', '4' ),
				'linkRule'             => array( 'allow', 'block', 'spam' ),
			),
		);
	}

	/**
	 * Sanitize one field by property type.
	 *
	 * @param array $raw   Raw field.
	 * @param array $types Known types.
	 * @return array|null
	 */
	public static function sanitize_field( $raw, $types ) {
		$type = isset( $raw['type'] ) ? sanitize_key( $raw['type'] ) : '';
		$id   = isset( $raw['id'] ) ? absint( $raw['id'] ) : 0;
		if ( ! $id || '' === $type || ( $types && ! isset( $types[ $type ] ) ) ) {
			return null;
		}
		$rules = self::prop_rules();
		$field = array(
			'id'   => $id,
			'type' => $type,
		);
		foreach ( $raw as $key => $value ) {
			$key = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $key );
			if ( '' === $key || 'id' === $key || 'type' === $key ) {
				continue;
			}
			if ( in_array( $key, $rules['text'], true ) ) {
				$field[ $key ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
			} elseif ( in_array( $key, $rules['html'], true ) ) {
				$field[ $key ] = is_scalar( $value ) ? wp_kses_post( (string) $value ) : '';
			} elseif ( in_array( $key, $rules['int'], true ) ) {
				$field[ $key ] = ( '' === $value || null === $value ) && in_array( $key, array( 'maxLength', 'minLength', 'maxFileSize', 'maxFiles', 'maxRows', 'textareaHeight' ), true ) ? '' : absint( $value );
			} elseif ( isset( $rules['enum'][ $key ] ) ) {
				$value         = is_scalar( $value ) ? (string) $value : '';
				$field[ $key ] = in_array( $value, $rules['enum'][ $key ], true ) ? $value : $rules['enum'][ $key ][0];
			} elseif ( 'phoneCountry' === $key ) {
				$value         = is_scalar( $value ) ? strtoupper( (string) $value ) : '';
				$field[ $key ] = 'AUTO' === $value ? 'auto' : ( preg_match( '/^[A-Z]{2}$/', $value ) ? $value : '' );
			} elseif ( 'phonePreferred' === $key || 'phoneOnly' === $key ) {
				$codes = array();
				foreach ( is_array( $value ) ? $value : array() as $code ) {
					$code = is_scalar( $code ) ? strtoupper( (string) $code ) : '';
					if ( preg_match( '/^[A-Z]{2}$/', $code ) ) {
						$codes[ $code ] = $code;
					}
				}
				$field[ $key ] = array_values( $codes );
			} elseif ( 'columnSpan' === $key ) {
				$field[ $key ] = min( 12, max( 1, absint( $value ) ) );
			} elseif ( 'rangeMin' === $key || 'rangeMax' === $key ) {
				$field[ $key ] = is_scalar( $value ) && is_numeric( $value ) ? (string) ( 0 + $value ) : '';
			} elseif ( 'cssClass' === $key ) {
				$field[ $key ] = is_scalar( $value ) ? implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $value ) ) ) ) : '';
			} elseif ( 'inputName' === $key ) {
				$field[ $key ] = is_scalar( $value ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value ) : '';
			} elseif ( 'choices' === $key ) {
				$field[ $key ] = self::sanitize_choices( $value );
			} elseif ( 'inputs' === $key ) {
				$field[ $key ] = self::sanitize_inputs( $value );
			} elseif ( 'listColumns' === $key ) {
				$cols = array();
				foreach ( is_array( $value ) ? $value : array() as $col ) {
					$cols[] = array( 'text' => is_array( $col ) && isset( $col['text'] ) ? sanitize_text_field( (string) $col['text'] ) : '' );
				}
				$field[ $key ] = $cols;
			} elseif ( 'conditionalLogic' === $key ) {
				$field[ $key ] = self::sanitize_logic( $value );
			} elseif ( 'nextButton' === $key || 'previousButton' === $key ) {
				$field[ $key ] = self::sanitize_button( is_array( $value ) ? $value : array(), 'nextButton' === $key );
			} elseif ( 'useRichText' === $key ) {
				$field[ $key ] = 0;
			} else {
				$field[ $key ] = self::sanitize_generic( $value );
			}
		}
		if ( 'page' === $type ) {
			$field['columnSpan'] = 12;
		}
		return $field;
	}

	/**
	 * Sanitize an unknown value (keeps the structure, cleans text).
	 *
	 * @param mixed $value Value.
	 * @param int   $depth Depth.
	 * @return mixed
	 */
	private static function sanitize_generic( $value, $depth = 0 ) {
		if ( is_array( $value ) ) {
			if ( $depth > 4 ) {
				return array();
			}
			$out = array();
			foreach ( $value as $k => $v ) {
				$k         = is_int( $k ) ? $k : preg_replace( '/[^A-Za-z0-9_.\-]/', '', (string) $k );
				$out[ $k ] = self::sanitize_generic( $v, $depth + 1 );
			}
			return $out;
		}
		if ( is_bool( $value ) ) {
			return $value ? 1 : 0;
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return $value;
		}
		if ( null === $value ) {
			return null;
		}
		return sanitize_text_field( (string) $value );
	}

	/**
	 * Sanitize choices.
	 *
	 * @param mixed $value Raw.
	 * @return array
	 */
	private static function sanitize_choices( $value ) {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$text   = isset( $c['text'] ) ? sanitize_text_field( (string) $c['text'] ) : '';
			$choice = array(
				'text'       => $text,
				'value'      => isset( $c['value'] ) ? sanitize_text_field( (string) $c['value'] ) : $text,
				'isSelected' => empty( $c['isSelected'] ) ? 0 : 1,
			);
			if ( ! empty( $c['imageUrl'] ) ) {
				$choice['imageUrl'] = esc_url_raw( (string) $c['imageUrl'] );
			}
			if ( ! empty( $c['imageId'] ) ) {
				$choice['imageId'] = absint( $c['imageId'] );
			}
			$out[] = $choice;
		}
		return $out;
	}

	/**
	 * Sanitize sub inputs.
	 *
	 * @param mixed $value Raw.
	 * @return array
	 */
	private static function sanitize_inputs( $value ) {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $in ) {
			if ( ! is_array( $in ) || ! isset( $in['id'] ) || ! preg_match( '/^\d+\.\d+$/', (string) $in['id'] ) ) {
				continue;
			}
			$input = array( 'id' => (string) $in['id'] );
			foreach ( $in as $k => $v ) {
				$k = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $k );
				if ( 'id' === $k || '' === $k ) {
					continue;
				}
				if ( 'isHidden' === $k ) {
					$input[ $k ] = empty( $v ) ? 0 : 1;
				} elseif ( 'name' === $k ) {
					$input[ $k ] = is_scalar( $v ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $v ) : '';
				} elseif ( 'choices' === $k ) {
					$input[ $k ] = self::sanitize_choices( $v );
				} else {
					$input[ $k ] = self::sanitize_generic( $v, 2 );
				}
			}
			$out[] = $input;
		}
		return $out;
	}

	/**
	 * Sanitize a conditional logic object. Returns null when there is no logic.
	 * Public so other screens (confirmations, notifications) can reuse it.
	 *
	 * @param mixed $logic Raw logic.
	 * @return array|null
	 */
	public static function sanitize_logic( $logic ) {
		if ( ! is_array( $logic ) || empty( $logic['rules'] ) || ! is_array( $logic['rules'] ) ) {
			return null;
		}
		$ops   = array( 'is', 'isnot', '>', '<', 'contains', 'starts_with', 'ends_with' );
		$rules = array();
		foreach ( $logic['rules'] as $r ) {
			if ( ! is_array( $r ) || ! isset( $r['fieldId'] ) || ! preg_match( '/^\d+(\.\d+)?$/', (string) $r['fieldId'] ) ) {
				continue;
			}
			$op      = isset( $r['operator'] ) && in_array( (string) $r['operator'], $ops, true ) ? (string) $r['operator'] : 'is';
			$rules[] = array(
				'fieldId'  => (string) $r['fieldId'],
				'operator' => $op,
				'value'    => isset( $r['value'] ) && is_scalar( $r['value'] ) ? sanitize_text_field( (string) $r['value'] ) : '',
			);
		}
		if ( ! $rules ) {
			return null;
		}
		return array(
			'actionType' => isset( $logic['actionType'] ) && 'hide' === $logic['actionType'] ? 'hide' : 'show',
			'logicType'  => isset( $logic['logicType'] ) && 'any' === $logic['logicType'] ? 'any' : 'all',
			'rules'      => $rules,
		);
	}

	/**
	 * Sanitize a page / previous button.
	 *
	 * @param array $b         Raw.
	 * @param bool  $has_logic Keep conditional logic.
	 * @return array
	 */
	private static function sanitize_button( $b, $has_logic ) {
		$out = array(
			'type'     => isset( $b['type'] ) && 'image' === $b['type'] ? 'image' : 'text',
			'text'     => isset( $b['text'] ) ? sanitize_text_field( (string) $b['text'] ) : '',
			'imageUrl' => isset( $b['imageUrl'] ) ? esc_url_raw( (string) $b['imageUrl'] ) : '',
		);
		if ( $has_logic ) {
			$out['conditionalLogic'] = isset( $b['conditionalLogic'] ) ? self::sanitize_logic( $b['conditionalLogic'] ) : null;
		}
		return $out;
	}

	/**
	 * Sanitize the submit button settings.
	 *
	 * @param array $b Raw.
	 * @return array
	 */
	private static function sanitize_submit_button( $b ) {
		$out             = self::sanitize_button( $b, true );
		$out['width']    = isset( $b['width'] ) && 'full' === $b['width'] ? 'full' : 'auto';
		$out['location'] = isset( $b['location'] ) && 'inline' === $b['location'] ? 'inline' : 'bottom';
		if ( '' === $out['text'] ) {
			$out['text'] = __( 'Submit', 'sabdah-contact-form' );
		}
		return $out;
	}

	/**
	 * Sanitize pagination settings.
	 *
	 * @param array $p Raw.
	 * @return array
	 */
	private static function sanitize_pagination( $p ) {
		$pages = array();
		foreach ( isset( $p['pages'] ) && is_array( $p['pages'] ) ? $p['pages'] : array() as $name ) {
			$pages[] = is_scalar( $name ) ? sanitize_text_field( (string) $name ) : '';
		}
		$color = isset( $p['color'] ) ? sanitize_hex_color( (string) $p['color'] ) : '';
		return array(
			'type'               => isset( $p['type'] ) && in_array( $p['type'], array( 'percentage', 'steps', 'none' ), true ) ? $p['type'] : 'percentage',
			'pages'              => $pages,
			'completionText'     => isset( $p['completionText'] ) ? sanitize_text_field( (string) $p['completionText'] ) : '',
			'showOnConfirmation' => empty( $p['showOnConfirmation'] ) ? 0 : 1,
			'color'              => $color ? $color : '',
		);
	}
}
