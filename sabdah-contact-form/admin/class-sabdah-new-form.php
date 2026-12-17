<?php
/**
 * New Form window: template library, title step and the AJAX call that creates the form.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * New form.
 */
class Sabdah_New_Form {

	/**
	 * Loaded templates (request cache).
	 *
	 * @var array|null
	 */
	private static $templates = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_sabdah_create_form', array( __CLASS__, 'ajax_create' ) );
	}

	/**
	 * Template categories.
	 *
	 * @return array slug => label
	 */
	public static function categories() {
		return array(
			'all'          => __( 'All templates', 'sabdah-contact-form' ),
			'contact'      => __( 'Contact', 'sabdah-contact-form' ),
			'business'     => __( 'Business', 'sabdah-contact-form' ),
			'events'       => __( 'Events', 'sabdah-contact-form' ),
			'feedback'     => __( 'Feedback & Surveys', 'sabdah-contact-form' ),
			'registration' => __( 'Registration', 'sabdah-contact-form' ),
			'support'      => __( 'Support', 'sabdah-contact-form' ),
			'marketing'    => __( 'Marketing', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Build a field array for a template. Multi-input types get their sub inputs.
	 *
	 * Choices may be given as plain strings, or as array( text, value, isSelected ).
	 *
	 * @param int    $id    Field id.
	 * @param string $type  Field type.
	 * @param string $label Label.
	 * @param array  $args  Other field keys.
	 * @return array
	 */
	public static function field( $id, $type, $label, $args = array() ) {
		$id    = (int) $id;
		$field = array(
			'id'    => $id,
			'type'  => $type,
			'label' => $label,
		);
		if ( isset( $args['choices'] ) && is_array( $args['choices'] ) ) {
			$choices = array();
			foreach ( $args['choices'] as $c ) {
				if ( is_array( $c ) ) {
					$text  = (string) $c[0];
					$value = isset( $c[1] ) && '' !== (string) $c[1] ? (string) $c[1] : $text;
					$sel   = ! empty( $c[2] );
				} else {
					$text  = (string) $c;
					$value = $text;
					$sel   = false;
				}
				$choices[] = array(
					'text'       => $text,
					'value'      => $value,
					'isSelected' => $sel,
					'imageUrl'   => '',
				);
			}
			$args['choices'] = $choices;
		}
		switch ( $type ) {
			case 'name':
				$field['nameFormat'] = 'advanced';
				$field['inputs']     = array(
					self::input( $id . '.2', __( 'Prefix', 'sabdah-contact-form' ), array( 'isHidden' => true, 'autocomplete' => 'honorific-prefix' ) ),
					self::input( $id . '.3', __( 'First', 'sabdah-contact-form' ), array( 'autocomplete' => 'given-name' ) ),
					self::input( $id . '.4', __( 'Middle', 'sabdah-contact-form' ), array( 'isHidden' => true, 'autocomplete' => 'additional-name' ) ),
					self::input( $id . '.6', __( 'Last', 'sabdah-contact-form' ), array( 'autocomplete' => 'family-name' ) ),
					self::input( $id . '.8', __( 'Suffix', 'sabdah-contact-form' ), array( 'isHidden' => true, 'autocomplete' => 'honorific-suffix' ) ),
				);
				break;
			case 'address':
				$field['addressType'] = 'international';
				$field['inputs']      = array(
					self::input( $id . '.1', __( 'Street Address', 'sabdah-contact-form' ), array( 'autocomplete' => 'address-line1' ) ),
					self::input( $id . '.2', __( 'Address Line 2', 'sabdah-contact-form' ), array( 'autocomplete' => 'address-line2' ) ),
					self::input( $id . '.3', __( 'City', 'sabdah-contact-form' ), array( 'autocomplete' => 'address-level2' ) ),
					self::input( $id . '.4', __( 'State / Province / Region', 'sabdah-contact-form' ), array( 'autocomplete' => 'address-level1' ) ),
					self::input( $id . '.5', __( 'ZIP / Postal Code', 'sabdah-contact-form' ), array( 'autocomplete' => 'postal-code' ) ),
					self::input( $id . '.6', __( 'Country', 'sabdah-contact-form' ), array( 'autocomplete' => 'country-name' ) ),
				);
				break;
			case 'consent':
				$field['inputs'] = array(
					self::input( $id . '.1', __( 'Consent', 'sabdah-contact-form' ) ),
					self::input( $id . '.2', __( 'Text', 'sabdah-contact-form' ), array( 'isHidden' => true ) ),
					self::input( $id . '.3', __( 'Description', 'sabdah-contact-form' ), array( 'isHidden' => true ) ),
				);
				if ( ! isset( $args['consentText'] ) ) {
					$args['consentText'] = __( 'I agree to the privacy policy.', 'sabdah-contact-form' );
				}
				break;
			case 'checkbox':
				$inputs = array();
				$n      = 0;
				foreach ( isset( $args['choices'] ) ? $args['choices'] : array() as $c ) {
					++$n;
					if ( 0 === $n % 10 ) {
						++$n;
					}
					$inputs[] = self::input( $id . '.' . $n, $c['text'] );
				}
				$field['inputs'] = $inputs;
				break;
			case 'textarea':
				// Anti-spam: message fields have a length limit and refuse links (templates may change it).
				$field['maxLength'] = 1000;
				$field['linkRule']  = 'block';
				break;
			case 'page':
				$field['label'] = '';
				break;
		}
		foreach ( (array) $args as $k => $v ) {
			$field[ $k ] = $v;
		}
		return $field;
	}

	/**
	 * Sub input.
	 *
	 * @param string $id    Input id like 1.3.
	 * @param string $label Label.
	 * @param array  $more  Other keys.
	 * @return array
	 */
	private static function input( $id, $label, $more = array() ) {
		return array_merge(
			array(
				'id'           => (string) $id,
				'label'        => $label,
				'customLabel'  => '',
				'placeholder'  => '',
				'defaultValue' => '',
				'isHidden'     => false,
				'autocomplete' => '',
			),
			$more
		);
	}

	/**
	 * Conditional logic block.
	 *
	 * @param array  $rules  List of array( fieldId, operator, value ).
	 * @param string $action show|hide.
	 * @param string $type   all|any.
	 * @return array
	 */
	public static function logic( $rules, $action = 'show', $type = 'all' ) {
		$out = array();
		foreach ( $rules as $r ) {
			$out[] = array(
				'fieldId'  => (string) $r[0],
				'operator' => (string) $r[1],
				'value'    => (string) $r[2],
			);
		}
		return array(
			'actionType' => $action,
			'logicType'  => $type,
			'rules'      => $out,
		);
	}

	/**
	 * All templates: slug => template array.
	 *
	 * @return array
	 */
	public static function templates() {
		if ( null !== self::$templates ) {
			return self::$templates;
		}
		$dir   = SABDAH_DIR . 'includes/templates/';
		$slugs = is_readable( $dir . 'index.php' ) ? include $dir . 'index.php' : array();
		$out   = array();
		foreach ( (array) $slugs as $slug ) {
			$slug = sanitize_key( $slug );
			$file = $dir . $slug . '.php';
			if ( '' === $slug || ! is_readable( $file ) ) {
				continue;
			}
			$tpl = include $file;
			if ( ! is_array( $tpl ) || empty( $tpl['fields'] ) ) {
				continue;
			}
			$tpl['slug']  = $slug;
			$out[ $slug ] = $tpl;
		}
		/**
		 * Filter the form templates in the New Form window.
		 *
		 * @param array $templates slug => template array (title, summary, categories, icon, description,
		 *                         fields, settings, confirmation, notification, user_notification).
		 */
		self::$templates = (array) apply_filters( 'sabdah_form_templates', $out );
		return self::$templates;
	}

	/**
	 * One template.
	 *
	 * @param string $slug Slug.
	 * @return array|null
	 */
	public static function template( $slug ) {
		$all = self::templates();
		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * Fill field keys from the field type's defaults, when the fields registry is loaded.
	 *
	 * @param array $fields Fields.
	 * @return array
	 */
	private static function complete_fields( $fields ) {
		$out = array();
		foreach ( (array) $fields as $field ) {
			if ( class_exists( 'Sabdah_Fields' ) && method_exists( 'Sabdah_Fields', 'get' ) ) {
				$obj = Sabdah_Fields::get( $field['type'] );
				if ( $obj && method_exists( $obj, 'defaults' ) ) {
					$defaults = (array) $obj->defaults();
					unset( $defaults['id'] );
					$field = $field + $defaults; // Template keys win.
				}
			}
			$out[] = $field;
		}
		return $out;
	}

	/**
	 * Create a form from a template (or blank when $slug is '' or 'blank').
	 *
	 * @param string $slug        Template slug.
	 * @param string $title       Title.
	 * @param string $description Description ('' keeps the template's own).
	 * @return int Form id, 0 on failure.
	 */
	public static function create( $slug, $title, $description = '' ) {
		$tpl = ( '' === $slug || 'blank' === $slug ) ? null : self::template( $slug );
		if ( ! $tpl ) {
			return (int) Sabdah_Forms::create( $title, $description );
		}
		$extra = array();
		if ( ! empty( $tpl['settings'] ) ) {
			$extra['settings'] = $tpl['settings'];
		}
		$c = Sabdah_Forms::default_confirmation();
		if ( ! empty( $tpl['confirmation'] ) ) {
			$c['message'] = $tpl['confirmation'];
		}
		$extra['confirmations'] = array( $c['id'] => $c );

		$n = Sabdah_Forms::default_notification();
		if ( ! empty( $tpl['notification'] ) ) {
			$n = array_merge( $n, (array) $tpl['notification'] );
		}
		$notifications = array( $n['id'] => $n );
		if ( ! empty( $tpl['user_notification'] ) ) {
			$u                    = Sabdah_Forms::default_notification();
			$u['name']            = __( 'Email to the visitor', 'sabdah-contact-form' );
			$u['toType']          = 'field';
			$u['to']              = '';
			$u['fromName']        = '{site_title}';
			$u                    = array_merge( $u, (array) $tpl['user_notification'] );
			$notifications[ $u['id'] ] = $u;
		}
		$extra['notifications'] = $notifications;
		if ( '' === $description && isset( $tpl['description'] ) ) {
			$description = $tpl['description'];
		}
		$id = (int) Sabdah_Forms::create( $title, $description, self::complete_fields( $tpl['fields'] ), $extra );
		/**
		 * A form was made from a template.
		 *
		 * @param int    $id   Form id.
		 * @param string $slug Template slug.
		 */
		do_action( 'sabdah_form_created_from_template', $id, $slug );
		return $id;
	}

	/**
	 * Is there a form (not in the trash) with this title.
	 *
	 * @param string $title Title.
	 * @return bool
	 */
	public static function title_exists( $title ) {
		global $wpdb;
		$f = Sabdah_Install::table( 'forms' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$f} WHERE title = %s AND is_trash = 0 LIMIT 1", $title ) );
	}

	/**
	 * AJAX: create the form and return the editor address.
	 */
	public static function ajax_create() {
		check_ajax_referer( 'sabdah_create_form' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'sabdah-contact-form' ) ), 403 );
		}
		$slug  = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : 'blank';
		$title = isset( $_POST['title'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['title'] ) ) ) : '';
		$desc  = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a form title.', 'sabdah-contact-form' ) ) );
		}
		if ( self::title_exists( $title ) ) {
			wp_send_json_error( array( 'message' => __( 'A form with this title already exists. Please choose another title.', 'sabdah-contact-form' ) ) );
		}
		if ( 'blank' !== $slug && ! self::template( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'This template was not found.', 'sabdah-contact-form' ) ) );
		}
		$id = self::create( $slug, $title, $desc );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'The form could not be created. Please try again.', 'sabdah-contact-form' ) ) );
		}
		wp_send_json_success(
			array(
				'id'  => $id,
				'url' => Sabdah_Admin::url(
					array(
						'id'      => $id,
						'created' => 1,
					)
				),
			)
		);
	}

	/**
	 * Mini picture of a template's fields (pure HTML/CSS).
	 *
	 * @param array $fields Fields.
	 * @return string HTML.
	 */
	public static function art( $fields ) {
		$rows = array();
		$row  = array();
		$used = 0;
		foreach ( (array) $fields as $f ) {
			$type = isset( $f['type'] ) ? $f['type'] : 'text';
			if ( in_array( $type, array( 'hidden', 'html', 'section' ), true ) ) {
				continue;
			}
			if ( 'page' === $type ) {
				if ( $row ) {
					$rows[] = $row;
				}
				$rows[] = array( array( 'page', 12 ) );
				$row    = array();
				$used   = 0;
				continue;
			}
			$span = isset( $f['columnSpan'] ) ? max( 1, min( 12, (int) $f['columnSpan'] ) ) : 12;
			if ( $used + $span > 12 && $row ) {
				$rows[] = $row;
				$row    = array();
				$used   = 0;
			}
			$row[] = array( $type, $span );
			$used += $span;
		}
		if ( $row ) {
			$rows[] = $row;
		}
		$rows = array_slice( $rows, 0, 5 );
		$out  = '<div class="sabdah-tpl-art__paper">';
		foreach ( $rows as $r ) {
			$out .= '<div class="sabdah-tpl-art__row">';
			foreach ( $r as $cell ) {
				list( $type, $span ) = $cell;
				$out .= '<div class="sabdah-tpl-art__cell" style="--span:' . (int) $span . '">';
				if ( 'page' === $type ) {
					$out .= '<span class="sabdah-tpl-art__page"></span></div>';
					continue;
				}
				$out .= '<span class="sabdah-tpl-art__label"></span>';
				switch ( $type ) {
					case 'name':
						$out .= '<span class="sabdah-tpl-art__pair"><span class="sabdah-tpl-art__input"></span><span class="sabdah-tpl-art__input"></span></span>';
						break;
					case 'textarea':
						$out .= '<span class="sabdah-tpl-art__input sabdah-tpl-art__input--area"></span>';
						break;
					case 'select':
					case 'multiselect':
						$out .= '<span class="sabdah-tpl-art__input sabdah-tpl-art__input--select"></span>';
						break;
					case 'radio':
					case 'checkbox':
					case 'image_choice':
						$out .= '<span class="sabdah-tpl-art__choices sabdah-tpl-art__choices--' . esc_attr( 'checkbox' === $type ? 'check' : 'radio' ) . '"><i></i><i></i><i></i></span>';
						break;
					case 'consent':
						$out .= '<span class="sabdah-tpl-art__choices sabdah-tpl-art__choices--check"><i></i></span>';
						break;
					case 'fileupload':
						$out .= '<span class="sabdah-tpl-art__input sabdah-tpl-art__input--file"></span>';
						break;
					case 'address':
						$out .= '<span class="sabdah-tpl-art__input"></span><span class="sabdah-tpl-art__pair"><span class="sabdah-tpl-art__input"></span><span class="sabdah-tpl-art__input"></span></span>';
						break;
					case 'date':
					case 'time':
						$out .= '<span class="sabdah-tpl-art__input sabdah-tpl-art__input--date"></span>';
						break;
					default:
						$out .= '<span class="sabdah-tpl-art__input"></span>';
				}
				$out .= '</div>';
			}
			$out .= '</div>';
		}
		$out .= '<div class="sabdah-tpl-art__row"><span class="sabdah-tpl-art__button"></span></div>';
		$out .= '</div>';
		return $out;
	}

	/**
	 * Data for the script.
	 *
	 * @return array
	 */
	public static function script_data() {
		$list = array();
		foreach ( self::templates() as $slug => $t ) {
			$list[ $slug ] = array(
				'title'       => isset( $t['title'] ) ? $t['title'] : $slug,
				'description' => isset( $t['description'] ) ? $t['description'] : '',
			);
		}
		return array(
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( 'sabdah_create_form' ),
			'templates' => $list,
			'i18n'      => array(
				'blank'    => __( 'Blank form', 'sabdah-contact-form' ),
				'creating' => __( 'Creating…', 'sabdah-contact-form' ),
				'create'   => __( 'Create form', 'sabdah-contact-form' ),
				'error'    => __( 'Something went wrong. Please try again.', 'sabdah-contact-form' ),
				'none'     => __( 'No templates match your search.', 'sabdah-contact-form' ),
				'needs'    => __( 'Please enter a form title.', 'sabdah-contact-form' ),
			),
		);
	}

	/**
	 * Print the New Form window (hidden until opened).
	 */
	public static function modal() {
		$cats   = self::categories();
		$counts = array( 'all' => count( self::templates() ) );
		foreach ( self::templates() as $t ) {
			foreach ( isset( $t['categories'] ) ? (array) $t['categories'] : array() as $c ) {
				$counts[ $c ] = isset( $counts[ $c ] ) ? $counts[ $c ] + 1 : 1;
			}
		}
		?>
		<div class="sabdah-modal sabdah-newform" id="sabdah-newform" hidden role="dialog" aria-modal="true" aria-labelledby="sabdah-newform-title">
			<div class="sabdah-modal__box sabdah-newform__box">
				<div class="sabdah-newform__head">
					<div>
						<h2 class="sabdah-newform__title" id="sabdah-newform-title"><?php esc_html_e( 'Create a new form', 'sabdah-contact-form' ); ?></h2>
						<p class="sabdah-newform__intro"><?php esc_html_e( 'Start from a ready-made template, or start blank and build your own form.', 'sabdah-contact-form' ); ?></p>
					</div>
					<button type="button" class="sabdah-modal__close" data-sabdah-close="1"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Close', 'sabdah-contact-form' ); ?></span></button>
				</div>

				<div class="sabdah-newform__library" data-step="library">
					<aside class="sabdah-newform__side">
						<label class="screen-reader-text" for="sabdah-tpl-search"><?php esc_html_e( 'Search templates', 'sabdah-contact-form' ); ?></label>
						<div class="sabdah-newform__search">
							<span class="dashicons dashicons-search" aria-hidden="true"></span>
							<input type="search" id="sabdah-tpl-search" placeholder="<?php esc_attr_e( 'Search templates', 'sabdah-contact-form' ); ?>" autocomplete="off" />
						</div>
						<ul class="sabdah-newform__cats" role="list">
							<?php foreach ( $cats as $slug => $label ) : ?>
								<li><button type="button" class="sabdah-newform__cat<?php echo 'all' === $slug ? ' is-active' : ''; ?>" data-cat="<?php echo esc_attr( $slug ); ?>" aria-pressed="<?php echo 'all' === $slug ? 'true' : 'false'; ?>"><span><?php echo esc_html( $label ); ?></span><span class="sabdah-newform__count"><?php echo esc_html( number_format_i18n( isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0 ) ); ?></span></button></li>
							<?php endforeach; ?>
						</ul>
					</aside>
					<div class="sabdah-newform__main">
						<div class="sabdah-newform__grid" role="list">
							<div class="sabdah-tpl sabdah-tpl--blank" role="listitem" data-template="blank" data-cats="all" data-search="<?php echo esc_attr( strtolower( __( 'Blank form start from scratch empty', 'sabdah-contact-form' ) ) ); ?>">
								<button type="button" class="sabdah-tpl__button" data-sabdah-pick="blank">
									<span class="sabdah-tpl__art sabdah-tpl__art--blank" aria-hidden="true"><span class="sabdah-tpl__plus">+</span></span>
									<span class="sabdah-tpl__info">
										<span class="sabdah-tpl__name"><?php esc_html_e( 'Blank form', 'sabdah-contact-form' ); ?></span>
										<span class="sabdah-tpl__desc"><?php esc_html_e( 'Start from scratch and add the fields you need.', 'sabdah-contact-form' ); ?></span>
									</span>
								</button>
							</div>
							<?php
							foreach ( self::templates() as $slug => $t ) :
								$tcats  = isset( $t['categories'] ) ? (array) $t['categories'] : array();
								$search = strtolower( $t['title'] . ' ' . ( isset( $t['summary'] ) ? $t['summary'] : '' ) . ' ' . implode( ' ', array_intersect_key( $cats, array_flip( $tcats ) ) ) );
								$main   = $tcats ? reset( $tcats ) : 'contact';
								?>
								<div class="sabdah-tpl sabdah-tpl--<?php echo esc_attr( $main ); ?>" role="listitem" data-template="<?php echo esc_attr( $slug ); ?>" data-cats="<?php echo esc_attr( implode( ' ', $tcats ) ); ?>" data-search="<?php echo esc_attr( $search ); ?>">
									<button type="button" class="sabdah-tpl__button" data-sabdah-pick="<?php echo esc_attr( $slug ); ?>">
										<span class="sabdah-tpl__art" aria-hidden="true">
											<span class="sabdah-tpl__icon dashicons <?php echo esc_attr( isset( $t['icon'] ) ? $t['icon'] : 'dashicons-feedback' ); ?>"></span>
											<?php echo self::art( $t['fields'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup built in art(). ?>
										</span>
										<span class="sabdah-tpl__info">
											<span class="sabdah-tpl__name"><?php echo esc_html( $t['title'] ); ?></span>
											<span class="sabdah-tpl__desc"><?php echo esc_html( isset( $t['summary'] ) ? $t['summary'] : '' ); ?></span>
										</span>
									</button>
								</div>
							<?php endforeach; ?>
						</div>
						<p class="sabdah-newform__none" hidden><?php esc_html_e( 'No templates match your search.', 'sabdah-contact-form' ); ?></p>
					</div>
				</div>

				<form class="sabdah-newform__details" data-step="details" hidden novalidate>
					<button type="button" class="sabdah-newform__back" data-sabdah-back="1"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span> <?php esc_html_e( 'All templates', 'sabdah-contact-form' ); ?></button>
					<div class="sabdah-newform__chosen">
						<span class="sabdah-newform__chosen-art" aria-hidden="true"></span>
						<div>
							<p class="sabdah-newform__chosen-kicker"><?php esc_html_e( 'Template', 'sabdah-contact-form' ); ?></p>
							<p class="sabdah-newform__chosen-name"></p>
						</div>
					</div>
					<input type="hidden" name="template" value="blank" />
					<div class="sabdah-row">
						<label for="sabdah-new-title"><?php esc_html_e( 'Form title', 'sabdah-contact-form' ); ?> <span class="sabdah-req">*</span></label>
						<input type="text" class="sabdah-wide" id="sabdah-new-title" name="title" maxlength="255" required aria-required="true" />
					</div>
					<div class="sabdah-row sabdah-newform__desc-row">
						<label for="sabdah-new-desc"><?php esc_html_e( 'Form description', 'sabdah-contact-form' ); ?></label>
						<textarea class="sabdah-wide" id="sabdah-new-desc" name="description" rows="3" placeholder="<?php esc_attr_e( 'Optional. Shown under the title on your form.', 'sabdah-contact-form' ); ?>"></textarea>
					</div>
					<div class="sabdah-newform__error sabdah-notice sabdah-notice--error" role="alert" hidden><p></p></div>
					<div class="sabdah-newform__actions">
						<button type="button" class="sabdah-btn sabdah-btn--ghost" data-sabdah-back="1"><?php esc_html_e( 'Cancel', 'sabdah-contact-form' ); ?></button>
						<button type="submit" class="sabdah-btn sabdah-newform__submit"><?php esc_html_e( 'Create form', 'sabdah-contact-form' ); ?></button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}
}
