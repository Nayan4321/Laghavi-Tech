<?php
/**
 * Front end form markup: shortcode [sabdah_form], sabdah_get_form(), pages, progress, buttons.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render.
 */
class Sabdah_Render {

	/**
	 * How many times each form was printed on this page (for unique ids).
	 *
	 * @var array
	 */
	private static $instances = array();

	/**
	 * Forms whose assets were enqueued (and the sabdah_enqueue_form action fired).
	 *
	 * @var array
	 */
	private static $enqueued = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'sabdah_form', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'early_enqueue' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
	}

	/**
	 * Register the front style and script.
	 */
	public static function register_assets() {
		if ( wp_script_is( 'sabdah-form', 'registered' ) ) {
			return;
		}
		$css = 'assets/css/form.css';
		$js  = 'assets/js/form.js';
		wp_register_style( 'sabdah-form', SABDAH_URL . $css, array(), self::asset_version( $css ) );
		wp_register_script(
			'sabdah-form',
			SABDAH_URL . $js,
			array(),
			self::asset_version( $js ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'sabdah-form',
			'sabdahForm',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'error'        => __( 'There was a problem with your submission. Please check the fields below.', 'sabdah-contact-form' ),
					'network'      => __( 'The form could not be sent. Please check your connection and try again.', 'sabdah-contact-form' ),
					'sending'      => __( 'Sending...', 'sabdah-contact-form' ),
					/* translators: %s: maximum file size in megabytes. */
					'fileSize'     => __( 'This file is too big. The largest size allowed is %s MB.', 'sabdah-contact-form' ),
					/* translators: %s: list of allowed file extensions. */
					'fileType'     => __( 'This file type is not allowed. Allowed types: %s.', 'sabdah-contact-form' ),
					/* translators: %s: maximum number of files. */
					'fileCount'    => __( 'You can upload up to %s files.', 'sabdah-contact-form' ),
					'removeFile'   => __( 'Remove file', 'sabdah-contact-form' ),
					/* translators: %1$s: characters left, %2$s: maximum characters. */
					'charsLeft'    => __( '%1$s of %2$s characters left', 'sabdah-contact-form' ),
					'emailMatch'   => __( 'The email addresses do not match.', 'sabdah-contact-form' ),
					/* translators: %1$s: current step number, %2$s: total number of steps. */
					'stepOf'       => __( 'Step %1$s of %2$s', 'sabdah-contact-form' ),
					/* translators: %1$s: current page number, %2$s: total number of pages. */
					'pageChanged'  => __( 'Page %1$s of %2$s', 'sabdah-contact-form' ),
					'copied'       => __( 'Link copied.', 'sabdah-contact-form' ),
					'links'        => __( 'Links are not allowed in this field.', 'sabdah-contact-form' ),
					'phoneSearch'  => __( 'Search country or code', 'sabdah-contact-form' ),
					'phoneCountry' => __( 'Country code', 'sabdah-contact-form' ),
					'phoneNone'    => __( 'No country found.', 'sabdah-contact-form' ),
					'errorsCount1' => __( 'There is 1 error. Please check the field below.', 'sabdah-contact-form' ),
					/* translators: %s: number of errors. */
					'errorsCount'  => __( 'There are %s errors. Please check the fields below.', 'sabdah-contact-form' ),
				),
			)
		);
	}

	/**
	 * Version for an asset: plugin version plus file time (busts caches while building).
	 *
	 * @param string $rel Relative path.
	 * @return string
	 */
	private static function asset_version( $rel ) {
		$file = SABDAH_DIR . $rel;
		return SABDAH_VERSION . ( is_readable( $file ) ? '.' . filemtime( $file ) : '' );
	}

	/**
	 * Enqueue in the head when the current post shows a form (avoids a flash of unstyled form).
	 */
	public static function early_enqueue() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! is_string( $post->post_content ) ) {
			return;
		}
		$ids = array();
		if ( false !== strpos( $post->post_content, '[sabdah_form' ) && preg_match_all( '/\[sabdah_form[^\]]*\bid=["\']?(\d+)/', $post->post_content, $m ) ) {
			$ids = array_merge( $ids, $m[1] );
		}
		if ( false !== strpos( $post->post_content, '<!-- wp:sabdah/' ) && preg_match_all( '/<!-- wp:sabdah\/[a-z-]+ \{[^}]*"(?:formId|id)":"?(\d+)/', $post->post_content, $m ) ) {
			$ids = array_merge( $ids, $m[1] );
		}
		foreach ( array_unique( array_map( 'absint', $ids ) ) as $id ) {
			$form = $id ? Sabdah_Forms::get( $id ) : null;
			if ( $form && ! $form['is_trash'] ) {
				self::enqueue( $form );
			}
		}
	}

	/**
	 * Enqueue assets for a form and let the design module add its CSS.
	 *
	 * @param array $form Form.
	 */
	public static function enqueue( $form ) {
		self::register_assets();
		if ( ! self::css_disabled() ) {
			wp_enqueue_style( 'sabdah-form' );
		}
		wp_enqueue_script( 'sabdah-form' );
		$id = (int) $form['id'];
		if ( isset( self::$enqueued[ $id ] ) ) {
			return;
		}
		self::$enqueued[ $id ] = true;
		/**
		 * A form is shown: add design CSS to the 'sabdah-form' style handle here.
		 *
		 * @param array $form Form.
		 */
		do_action( 'sabdah_enqueue_form', $form );
	}

	/**
	 * Is the global "no CSS" option on.
	 *
	 * @return bool
	 */
	public static function css_disabled() {
		return class_exists( 'Sabdah_Settings' ) && (bool) Sabdah_Settings::get( 'disable_css' );
	}

	/**
	 * Shortcode [sabdah_form id="3" title="true" description="true" ajax="true" field_values="a=1&b=2"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'           => 0,
				'title'        => 'true',
				'description'  => 'true',
				'ajax'         => '',
				'field_values' => '',
			),
			$atts,
			'sabdah_form'
		);
		$values = array();
		if ( '' !== (string) $atts['field_values'] ) {
			parse_str( html_entity_decode( (string) $atts['field_values'] ), $values );
		}
		return self::get_form(
			absint( $atts['id'] ),
			array(
				'title'       => self::bool( $atts['title'] ),
				'description' => self::bool( $atts['description'] ),
				'ajax'        => '' === (string) $atts['ajax'] ? null : self::bool( $atts['ajax'] ),
				'values'      => is_array( $values ) ? $values : array(),
			)
		);
	}

	/**
	 * Text to bool.
	 *
	 * @param mixed $v Value.
	 * @return bool
	 */
	private static function bool( $v ) {
		if ( is_bool( $v ) ) {
			return $v;
		}
		return ! in_array( strtolower( trim( (string) $v ) ), array( '0', 'false', 'no', 'off', '' ), true );
	}

	/**
	 * Pages of a form. Index 1-based: array( n => array( 'field' => page field or null, 'fields' => array ) ).
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function pages( $form ) {
		$pages = array(
			1 => array(
				'field'  => null,
				'fields' => array(),
			),
		);
		$n     = 1;
		foreach ( (array) $form['fields'] as $field ) {
			if ( isset( $field['type'] ) && 'page' === $field['type'] ) {
				++$n;
				$pages[ $n ] = array(
					'field'  => $field,
					'fields' => array(),
				);
				continue;
			}
			$pages[ $n ]['fields'][] = $field;
		}
		return $pages;
	}

	/**
	 * Page number of each field id.
	 *
	 * @param array $form Form.
	 * @return array field id => page
	 */
	public static function field_pages( $form ) {
		$out = array();
		foreach ( self::pages( $form ) as $n => $page ) {
			if ( $page['field'] ) {
				$out[ (int) $page['field']['id'] ] = $n;
			}
			foreach ( $page['fields'] as $f ) {
				$out[ (int) $f['id'] ] = $n;
			}
		}
		return $out;
	}

	/**
	 * Name of the honeypot input for a form.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public static function honeypot_name( $form_id ) {
		return 'f' . substr( preg_replace( '/[^a-z0-9]/', '', strtolower( wp_hash( 'sabdah-hp-' . absint( $form_id ) ) ) ), 0, 9 );
	}

	/**
	 * Time token: the time the form was printed, signed.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public static function time_token( $form_id ) {
		$ms = (string) (int) floor( microtime( true ) * 1000 );
		return $ms . '.' . substr( wp_hash( 'sabdah-time-' . absint( $form_id ) . '-' . $ms ), 0, 20 );
	}

	/**
	 * Read a time token. Returns the time in ms or 0 when not valid.
	 *
	 * @param int    $form_id Form id.
	 * @param string $token   Token.
	 * @return int
	 */
	public static function read_time_token( $form_id, $token ) {
		if ( ! preg_match( '/^(\d{10,16})\.([a-z0-9]{20})$/i', (string) $token, $m ) ) {
			return 0;
		}
		$expected = substr( wp_hash( 'sabdah-time-' . absint( $form_id ) . '-' . $m[1] ), 0, 20 );
		return hash_equals( $expected, $m[2] ) ? (int) $m[1] : 0;
	}

	/**
	 * Full form HTML.
	 *
	 * @param int   $id   Form id.
	 * @param array $args title, description, ajax (null = form setting), values (prefill by parameter name).
	 * @return string
	 */
	public static function get_form( $id, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'title'       => true,
				'description' => true,
				'ajax'        => null,
				'values'      => array(),
			)
		);
		$form = Sabdah_Forms::get( $id );
		if ( ! $form ) {
			return self::admin_note( __( 'Sabdah: this form does not exist.', 'sabdah-contact-form' ) );
		}
		$fid = (int) $form['id'];

		self::$instances[ $fid ] = isset( self::$instances[ $fid ] ) ? self::$instances[ $fid ] + 1 : 1;
		$instance                = self::$instances[ $fid ];

		$block = Sabdah_Submit::restriction( $form );
		if ( $block ) {
			if ( 'inactive' === $block['code'] ) {
				return self::admin_note( $block['message'] );
			}
			self::enqueue( $form );
			return self::wrap_open( $form, $instance, $args, 'sabdah-wrap--closed' ) . self::heading( $form, $args ) . '<div class="sabdah-message sabdah-message--closed">' . wp_kses_post( wpautop( $block['message'] ) ) . '</div></div>';
		}

		self::enqueue( $form );

		$state = Sabdah_Submit::result( $fid, $instance );
		if ( $state && ! empty( $state['confirmation'] ) ) {
			return self::confirmation_html( $form, $instance, $args, $state['confirmation'] );
		}
		if ( ! $state ) {
			$state = self::initial_state( $form, $args );
			if ( empty( $state['draft_uuid'] ) && self::should_count_view() ) {
				Sabdah_Forms::add_view( $fid );
			}
		}
		$html = self::form_html( $form, $instance, $args, $state );
		if ( $instance > 1 ) {
			$html = self::suffix_ids( $html, '-' . $instance );
		}
		/**
		 * Filter the full form HTML.
		 *
		 * @param string $html Form HTML.
		 * @param array  $form Form.
		 */
		return apply_filters( 'sabdah_form_html', $html, $form );
	}

	/**
	 * State for a first view: defaults, prefill and saved drafts.
	 *
	 * @param array $form Form.
	 * @param array $args Args.
	 * @return array
	 */
	private static function initial_state( $form, $args ) {
		$state = array(
			'values'     => null,
			'errors'     => array(),
			'message'    => '',
			'page'       => 1,
			'draft_uuid' => '',
			'save_box'   => '',
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public resume link; the uuid is the secret.
		$uuid = isset( $_GET['sabdah_continue'] ) ? sanitize_key( wp_unslash( $_GET['sabdah_continue'] ) ) : '';
		if ( $uuid ) {
			$draft = Sabdah_Submit::get_draft( $uuid );
			if ( $draft && (int) $draft['form_id'] === (int) $form['id'] ) {
				$state['values']     = $draft['values'];
				$state['page']       = max( 1, (int) $draft['page'] );
				$state['draft_uuid'] = $uuid;
				return $state;
			}
		}
		return $state;
	}

	/**
	 * Count a view now? Not for previews, editor renders, admin screens or bots.
	 *
	 * @return bool
	 */
	private static function should_count_view() {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only.
		if ( isset( $_GET['sabdah_preview'] ) || is_preview() ) {
			return false;
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
		if ( '' === $ua || preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|preview|headless|lighthouse|curl|wget|python|scrapy|monitor/', $ua ) ) {
			return false;
		}
		return true;
	}

	/**
	 * A note only admins see.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function admin_note( $text ) {
		$cap = class_exists( 'Sabdah_Admin' ) && defined( 'Sabdah_Admin::CAP' ) ? Sabdah_Admin::CAP : 'manage_options';
		if ( ! current_user_can( $cap ) ) {
			return '';
		}
		return '<div class="sabdah-admin-note"><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Opening wrapper div.
	 *
	 * @param array  $form     Form.
	 * @param int    $instance Instance number.
	 * @param array  $args     Args.
	 * @param string $extra    Extra classes.
	 * @param array  $config   JS config (optional).
	 * @return string
	 */
	private static function wrap_open( $form, $instance, $args, $extra = '', $config = null ) {
		$s       = $form['settings'];
		$fid     = (int) $form['id'];
		$preset  = isset( $form['design']['preset'] ) ? sanitize_html_class( $form['design']['preset'] ) : 'default';
		$classes = array(
			'sabdah-wrap',
			'sabdah-wrap--' . $fid,
			'sabdah-labels--' . ( in_array( $s['labelPlacement'], array( 'top', 'left', 'right' ), true ) ? $s['labelPlacement'] : 'top' ),
			'sabdah-sublabels--' . ( 'above' === $s['subLabelPlacement'] ? 'above' : 'below' ),
			'sabdah-design--' . ( $preset ? $preset : 'default' ),
		);
		if ( 'above' === $s['validationPlacement'] ) {
			$classes[] = 'sabdah-errors--above';
		}
		if ( $extra ) {
			$classes[] = $extra;
		}
		foreach ( preg_split( '/\s+/', (string) $s['cssClass'] ) as $c ) {
			if ( '' !== $c ) {
				$classes[] = sanitize_html_class( $c );
			}
		}
		$color = isset( $s['pagination']['color'] ) ? sanitize_hex_color( $s['pagination']['color'] ) : '';
		$attrs = ' id="sabdah-wrap-' . $fid . ( $instance > 1 ? '-' . (int) $instance : '' ) . '" class="' . esc_attr( implode( ' ', array_unique( $classes ) ) ) . '" data-sabdah-form="' . $fid . '"';
		if ( $color ) {
			$attrs .= ' style="--sabdah-progress:' . esc_attr( $color ) . '"';
		}
		if ( null !== $config ) {
			$attrs .= " data-sabdah-config='" . esc_attr( (string) wp_json_encode( $config ) ) . "'";
		}
		return '<div' . $attrs . '>';
	}

	/**
	 * Title and description.
	 *
	 * @param array $form Form.
	 * @param array $args Args.
	 * @return string
	 */
	private static function heading( $form, $args ) {
		$out = '';
		if ( ! empty( $args['title'] ) && '' !== trim( (string) $form['title'] ) ) {
			$out .= '<h2 class="sabdah-title">' . esc_html( $form['title'] ) . '</h2>';
		}
		if ( ! empty( $args['description'] ) && '' !== trim( (string) $form['description'] ) ) {
			$out .= '<p class="sabdah-description">' . wp_kses_post( $form['description'] ) . '</p>';
		}
		return $out ? '<div class="sabdah-heading">' . $out . '</div>' : '';
	}

	/**
	 * Confirmation in place of the form.
	 *
	 * @param array $form         Form.
	 * @param int   $instance     Instance.
	 * @param array $args         Args.
	 * @param array $confirmation type, message.
	 * @return string
	 */
	private static function confirmation_html( $form, $instance, $args, $confirmation ) {
		$fid = (int) $form['id'];
		$out = self::wrap_open( $form, $instance, $args, 'sabdah-wrap--confirmed' );
		$out .= self::confirmation_inner( $form, $confirmation );
		return $out . '</div>';
	}

	/**
	 * Confirmation box (also used in AJAX replies).
	 *
	 * @param array $form         Form.
	 * @param array $confirmation Confirmation.
	 * @return string
	 */
	public static function confirmation_inner( $form, $confirmation ) {
		$fid = (int) $form['id'];
		$p   = $form['settings']['pagination'];
		$out = '';
		if ( ! empty( $p['showOnConfirmation'] ) && count( self::pages( $form ) ) > 1 && 'percentage' === $p['type'] ) {
			$out .= '<div class="sabdah-progress sabdah-progress--percentage sabdah-progress--done">';
			$text = '' !== (string) $p['completionText'] ? $p['completionText'] : __( 'Completed', 'sabdah-contact-form' );
			$out .= '<div class="sabdah-progress__head"><p class="sabdah-progress__title">' . esc_html( $text ) . '</p><span class="sabdah-progress__pct" aria-hidden="true">100%</span></div>';
			$out .= '<div class="sabdah-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100" aria-label="' . esc_attr__( 'Form progress', 'sabdah-contact-form' ) . '"><span class="sabdah-progress__fill" style="width:100%"></span></div></div>';
		}
		$message = isset( $confirmation['message'] ) ? (string) $confirmation['message'] : '';
		$out    .= '<div id="sabdah-confirmation-' . $fid . '" class="sabdah-confirmation" role="status" tabindex="-1">' . wp_kses_post( $message ) . '</div>';
		return $out;
	}

	/**
	 * The form itself.
	 *
	 * @param array $form     Form.
	 * @param int   $instance Instance.
	 * @param array $args     Args.
	 * @param array $state    values, errors, message, page, draft_uuid, save_box.
	 * @return string
	 */
	private static function form_html( $form, $instance, $args, $state ) {
		$fid      = (int) $form['id'];
		$s        = $form['settings'];
		$pages    = self::pages( $form );
		$count    = count( $pages );
		$values   = is_array( $state['values'] ) ? $state['values'] : array();
		$logic_v  = $values;
		$posted   = is_array( $state['values'] );
		$errors   = isset( $state['errors'] ) ? (array) $state['errors'] : array();
		$current  = max( 1, min( $count, (int) $state['page'] ) );
		$ajax     = null === $args['ajax'] ? ! empty( $s['ajax'] ) : (bool) $args['ajax'];
		$prefill  = isset( $args['values'] ) && is_array( $args['values'] ) ? $args['values'] : array();
		if ( ! $posted ) {
			$logic_v = self::initial_values( $form, $prefill );
		}

		$config = self::config( $form, $instance, $ajax, $current, $pages );
		$out    = self::wrap_open( $form, $instance, $args, '', $config );
		$out   .= self::heading( $form, $args );

		if ( ! empty( $state['save_box'] ) ) {
			return $out . $state['save_box'] . '</div>';
		}

		$out .= self::required_legend( $form );

		$action = remove_query_arg( array( 'sabdah_continue' ), self::current_url() );
		$out   .= '<form id="sabdah-form-' . $fid . '" class="sabdah-form" method="post" enctype="multipart/form-data" novalidate action="' . esc_url( $action . '#sabdah-wrap-' . $fid . ( $instance > 1 ? '-' . $instance : '' ) ) . '">';

		// Form level messages.
		$out .= self::error_box( $form, $errors, isset( $state['message'] ) ? (string) $state['message'] : '', $values );

		// Progress.
		if ( $count > 1 ) {
			$out .= self::progress( $form, $pages, $current, $logic_v );
		}

		foreach ( $pages as $n => $page ) {
			$hidden = $n !== $current;
			$name   = isset( $s['pagination']['pages'][ $n - 1 ] ) ? (string) $s['pagination']['pages'][ $n - 1 ] : '';
			$out   .= '<div id="sabdah-page-' . $fid . '-' . $n . '" class="sabdah-page" data-page="' . (int) $n . '"' . ( $hidden ? ' hidden' : '' ) . ( $count > 1 ? ' role="group" aria-label="' . esc_attr( $name ? $name : sprintf( /* translators: %d: page number. */ __( 'Page %d', 'sabdah-contact-form' ), $n ) ) . '"' : '' ) . '>';
			$inline = $n === $count && 'inline' === $s['button']['location'];
			$out   .= '<div class="sabdah-fields">';
			foreach ( $page['fields'] as $field ) {
				$out .= self::field( $form, $field, $values, $posted, $prefill, $errors, $logic_v );
			}
			if ( $inline ) {
				$span = self::inline_span( $page['fields'] );
				$out .= self::footer( $form, $pages, $n, $logic_v, $span );
			}
			$out .= '</div>';
			if ( ! $inline ) {
				$out .= self::footer( $form, $pages, $n, $logic_v, 0 );
			}
			$out .= '</div>';
		}

		// Hidden inputs.
		$out .= '<input type="hidden" name="sabdah_form_id" value="' . $fid . '">';
		$out .= '<input type="hidden" name="sabdah_instance" value="' . (int) $instance . '">';
		$out .= '<input type="hidden" name="sabdah_page" class="sabdah-current-page" value="' . (int) $current . '">';
		$out .= '<input type="hidden" name="sabdah_target_page" class="sabdah-target-page" value="">';
		$out .= '<input type="hidden" name="sabdah_token" value="' . esc_attr( self::time_token( $fid ) ) . '">';
		$out .= '<input type="hidden" name="sabdah_source_url" class="sabdah-source-url" value="' . esc_url( self::current_url() ) . '">';
		if ( ! empty( $state['draft_uuid'] ) ) {
			$out .= '<input type="hidden" name="sabdah_draft" value="' . esc_attr( $state['draft_uuid'] ) . '">';
		}
		if ( ! empty( $s['honeypot'] ) ) {
			$hp   = self::honeypot_name( $fid );
			$out .= '<div class="sabdah-hp" aria-hidden="true"><label for="sabdah-hp-' . $fid . '">' . esc_html__( 'Leave this field empty', 'sabdah-contact-form' ) . '</label><input type="text" id="sabdah-hp-' . $fid . '" name="' . esc_attr( $hp ) . '" value="" tabindex="-1" autocomplete="off"></div>';
		}
		$out .= '</form></div>';
		return $out;
	}

	/**
	 * First-view values (defaults, selected choices, prefill) used to decide what logic hides.
	 *
	 * @param array $form    Form.
	 * @param array $prefill Prefill values by parameter name.
	 * @return array
	 */
	private static function initial_values( $form, $prefill ) {
		$values = array();
		foreach ( (array) $form['fields'] as $field ) {
			$obj = class_exists( 'Sabdah_Fields' ) && isset( $field['type'] ) ? Sabdah_Fields::get( $field['type'] ) : null;
			if ( ! $obj || ! isset( $field['id'] ) || ( method_exists( $obj, 'has_input' ) && ! $obj->has_input() ) ) {
				continue;
			}
			$v = method_exists( $obj, 'initial_value' ) ? $obj->initial_value( $field, $form, $prefill ) : null;
			if ( null === $v && ! empty( $field['choices'] ) && is_array( $field['choices'] ) ) {
				$sel = array();
				foreach ( $field['choices'] as $c ) {
					if ( ! empty( $c['isSelected'] ) ) {
						$sel[] = isset( $c['value'] ) && '' !== (string) $c['value'] ? (string) $c['value'] : ( isset( $c['text'] ) ? (string) $c['text'] : '' );
					}
				}
				$v = $sel ? ( 1 === count( $sel ) && ! in_array( $field['type'], array( 'checkbox', 'multiselect' ), true ) ? $sel[0] : $sel ) : '';
			}
			$values[ (string) $field['id'] ] = null === $v ? '' : $v;
		}
		return $values;
	}

	/**
	 * Current URL of the request.
	 *
	 * @return string
	 */
	public static function current_url() {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			$ref = wp_get_referer();
			return $ref ? $ref : home_url( '/' );
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$url = set_url_scheme( 'http://' . wp_parse_url( home_url(), PHP_URL_HOST ) . ( wp_parse_url( home_url(), PHP_URL_PORT ) ? ':' . wp_parse_url( home_url(), PHP_URL_PORT ) : '' ) . $uri );
		return $url;
	}

	/**
	 * Required legend at the top.
	 *
	 * @param array $form Form.
	 * @return string
	 */
	private static function required_legend( $form ) {
		$has = false;
		foreach ( (array) $form['fields'] as $f ) {
			if ( ! empty( $f['isRequired'] ) && ( ! isset( $f['visibility'] ) || 'visible' === $f['visibility'] ) ) {
				$has = true;
				break;
			}
		}
		if ( ! $has ) {
			return '';
		}
		$s = $form['settings'];
		switch ( $s['requiredIndicator'] ) {
			case 'asterisk':
				$mark = '*';
				break;
			case 'custom':
				$mark = (string) $s['customRequiredIndicator'];
				break;
			default:
				$mark = __( '(Required)', 'sabdah-contact-form' );
		}
		if ( '' === $mark ) {
			return '';
		}
		/* translators: %s: the required mark, like "*" or "(Required)". */
		$text = sprintf( __( '%s marks required fields', 'sabdah-contact-form' ), '<span class="sabdah-required">' . esc_html( $mark ) . '</span>' );
		return '<p class="sabdah-required-legend">' . $text . '</p>';
	}

	/**
	 * Error box and validation summary.
	 *
	 * @param array  $form    Form.
	 * @param array  $errors  Field errors.
	 * @param string $message Form-level message.
	 * @param array  $values  Values.
	 * @return string
	 */
	private static function error_box( $form, $errors, $message, $values ) {
		$fid = (int) $form['id'];
		if ( ! $errors && '' === $message ) {
			return '<div class="sabdah-message sabdah-message--error" id="sabdah-errors-' . $fid . '" role="alert" tabindex="-1" hidden></div>';
		}
		$out = '<div class="sabdah-message sabdah-message--error" id="sabdah-errors-' . $fid . '" role="alert" tabindex="-1">';
		if ( '' !== $message ) {
			$out .= '<p class="sabdah-message__text">' . wp_kses_post( $message ) . '</p>';
		}
		if ( $errors ) {
			$n = count( $errors );
			/* translators: %s: number of errors. */
			$txt  = 1 === $n ? __( 'There is 1 error. Please check the field below.', 'sabdah-contact-form' ) : sprintf( __( 'There are %s errors. Please check the fields below.', 'sabdah-contact-form' ), number_format_i18n( $n ) );
			$out .= '<p class="sabdah-message__text">' . esc_html( $txt ) . '</p>';
			if ( ! empty( $form['settings']['validationSummary'] ) ) {
				$out .= '<ul class="sabdah-validation-summary">';
				foreach ( $errors as $field_id => $msg ) {
					$field = Sabdah_Forms::field( $form, $field_id );
					$label = $field && isset( $field['label'] ) && '' !== (string) $field['label'] ? $field['label'] : '';
					$out  .= '<li><a href="#sabdah_field_' . $fid . '_' . (int) $field_id . '">' . ( '' !== $label ? esc_html( $label ) . ': ' : '' ) . esc_html( wp_strip_all_tags( (string) $msg ) ) . '</a></li>';
				}
				$out .= '</ul>';
			}
		}
		return $out . '</div>';
	}

	/**
	 * Progress bar or steps.
	 *
	 * @param array $form    Form.
	 * @param array $pages   Pages.
	 * @param int   $current Current page.
	 * @param array $values  Values for page logic.
	 * @return string
	 */
	private static function progress( $form, $pages, $current, $values ) {
		$p    = $form['settings']['pagination'];
		$type = isset( $p['type'] ) ? $p['type'] : 'percentage';
		if ( 'none' === $type ) {
			return '';
		}
		$fid     = (int) $form['id'];
		$visible = array();
		foreach ( array_keys( $pages ) as $n ) {
			if ( ! Sabdah_Conditional::page_hidden( $n, $form, $values ) ) {
				$visible[] = $n;
			}
		}
		$pos   = array_search( $current, $visible, true );
		$pos   = false === $pos ? 0 : $pos;
		$total = max( 1, count( $visible ) );
		if ( 'steps' === $type ) {
			$out = '<ol class="sabdah-progress sabdah-steps" id="sabdah-steps-' . $fid . '">';
			foreach ( array_keys( $pages ) as $n ) {
				$name  = isset( $p['pages'][ $n - 1 ] ) && '' !== (string) $p['pages'][ $n - 1 ] ? (string) $p['pages'][ $n - 1 ] : sprintf( /* translators: %d: step number. */ __( 'Step %d', 'sabdah-contact-form' ), $n );
				$class = 'sabdah-step';
				if ( $n === $current ) {
					$class .= ' is-active';
				} elseif ( $n < $current ) {
					$class .= ' is-done';
				}
				$hidden = ! in_array( $n, $visible, true );
				$num    = array_search( $n, $visible, true );
				$out   .= '<li class="' . esc_attr( $class ) . '" data-page="' . (int) $n . '"' . ( $n === $current ? ' aria-current="step"' : '' ) . ( $hidden ? ' hidden' : '' ) . '><span class="sabdah-step__num" aria-hidden="true">' . ( false === $num ? (int) $n : (int) $num + 1 ) . '</span><span class="sabdah-step__name">' . esc_html( $name ) . '</span></li>';
			}
			return $out . '</ol>';
		}
		$pct  = (int) round( ( $pos + 1 ) / $total * 100 );
		$name = isset( $p['pages'][ $current - 1 ] ) ? (string) $p['pages'][ $current - 1 ] : '';
		$out  = '<div class="sabdah-progress sabdah-progress--percentage" id="sabdah-progress-' . $fid . '">';
		/* translators: 1: current step, 2: number of steps. */
		$step = sprintf( __( 'Step %1$s of %2$s', 'sabdah-contact-form' ), '<span class="sabdah-progress__current">' . (int) ( $pos + 1 ) . '</span>', '<span class="sabdah-progress__total">' . (int) $total . '</span>' );
		$out .= '<div class="sabdah-progress__head"><p class="sabdah-progress__title" aria-live="polite"><span class="sabdah-progress__step">' . $step . '</span><span class="sabdah-progress__name">' . ( '' !== $name ? ' &ndash; ' . esc_html( $name ) : '' ) . '</span></p><span class="sabdah-progress__pct" aria-hidden="true">' . $pct . '%</span></div>';
		$out .= '<div class="sabdah-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $pct . '" aria-valuetext="' . esc_attr( wp_strip_all_tags( $step ) ) . '" aria-label="' . esc_attr__( 'Form progress', 'sabdah-contact-form' ) . '"><span class="sabdah-progress__fill" style="width:' . $pct . '%"></span></div>';
		return $out . '</div>';
	}

	/**
	 * Columns left in the last row of a page (for an inline submit button).
	 *
	 * @param array $fields Fields of the page.
	 * @return int 1-12
	 */
	private static function inline_span( $fields ) {
		$row = 0;
		foreach ( $fields as $f ) {
			if ( isset( $f['visibility'] ) && 'administrative' === $f['visibility'] ) {
				continue;
			}
			if ( isset( $f['type'] ) && 'hidden' === $f['type'] ) {
				continue;
			}
			$span = self::span( $f );
			$row  = $row + $span > 12 ? $span : $row + $span;
			if ( 12 === $row ) {
				$row = 0;
			}
		}
		$left = 12 - $row;
		return $left < 2 ? 12 : $left;
	}

	/**
	 * Column span of a field (1-12).
	 *
	 * @param array $field Field.
	 * @return int
	 */
	private static function span( $field ) {
		$span = isset( $field['columnSpan'] ) ? (int) $field['columnSpan'] : 12;
		return $span >= 1 && $span <= 12 ? $span : 12;
	}

	/**
	 * One field block.
	 *
	 * @param array $form    Form.
	 * @param array $field   Field.
	 * @param array $values  Posted values.
	 * @param bool  $posted  Values come from a submission or draft.
	 * @param array $prefill Prefill values.
	 * @param array $errors  Errors.
	 * @param array $logic_v Values for logic.
	 * @return string
	 */
	private static function field( $form, $field, $values, $posted, $prefill, $errors, $logic_v ) {
		if ( ! isset( $field['id'], $field['type'] ) ) {
			return '';
		}
		$visibility = isset( $field['visibility'] ) ? $field['visibility'] : 'visible';
		if ( 'administrative' === $visibility ) {
			return '';
		}
		$obj = class_exists( 'Sabdah_Fields' ) ? Sabdah_Fields::get( $field['type'] ) : null;
		if ( ! $obj ) {
			return '';
		}
		$key   = (string) $field['id'];
		$value = $posted ? ( array_key_exists( $key, $values ) ? $values[ $key ] : '' ) : null;
		$error = isset( $errors[ $key ] ) ? (string) $errors[ $key ] : '';
		$html  = (string) $obj->field_html( $field, $value, $form, 'front', $error, array( 'values' => $prefill ) );
		if ( '' === trim( $html ) ) {
			return '';
		}
		$hidden = 'hidden' === $visibility || Sabdah_Conditional::field_hidden( $field, $form, $logic_v );
		return self::decorate( $html, $form, $field, $hidden, 'hidden' === $visibility );
	}

	/**
	 * Add our attributes to the outer tag of a field block: id, data-sabdah-id, hidden.
	 *
	 * @param string $html   Field HTML.
	 * @param array  $form   Form.
	 * @param array  $field  Field.
	 * @param bool   $hidden Hidden now.
	 * @param bool   $always Always hidden (visibility hidden).
	 * @return string
	 */
	private static function decorate( $html, $form, $field, $hidden, $always ) {
		$fid = (int) $form['id'];
		$id  = (int) $field['id'];
		return preg_replace_callback(
			'/^(\s*<[a-zA-Z0-9]+)([^>]*)>/',
			static function ( $m ) use ( $fid, $id, $hidden, $always, $field ) {
				$attrs = $m[2];
				$add   = '';
				if ( ! preg_match( '/\sid=["\']/', $attrs ) ) {
					$add .= ' id="sabdah_field_' . $fid . '_' . $id . '"';
				}
				if ( false === strpos( $attrs, 'data-field-id' ) ) {
					$add .= ' data-field-id="' . $id . '"';
				}
				if ( false === strpos( $attrs, 'data-type' ) ) {
					$add .= ' data-type="' . esc_attr( $field['type'] ) . '"';
				}
				if ( $always ) {
					$add .= ' data-sabdah-always-hidden="1"';
				}
				if ( $hidden && ! preg_match( '/\shidden(\s|=|$)/', $attrs ) ) {
					$add .= ' hidden';
				}
				return $m[1] . $attrs . $add . '>';
			},
			$html,
			1
		);
	}

	/**
	 * Page footer: Previous, Next or Submit, Save link.
	 *
	 * @param array $form   Form.
	 * @param array $pages  Pages.
	 * @param int   $n      Page number.
	 * @param array $values Values for logic.
	 * @param int   $span   Grid span when inline (0 = not inline).
	 * @return string
	 */
	private static function footer( $form, $pages, $n, $values, $span ) {
		$s     = $form['settings'];
		$count = count( $pages );
		$class = 'sabdah-footer' . ( $n === $count ? ' sabdah-footer--last' : ' sabdah-footer--page' );
		if ( $span ) {
			$class .= ' sabdah-footer--inline sabdah-span-' . (int) $span;
		}
		if ( 'full' === $s['button']['width'] ) {
			$class .= ' sabdah-footer--full';
		}
		$out = '<div class="' . esc_attr( $class ) . '">';
		if ( $n < $count ) {
			$break = $pages[ $n + 1 ]['field'];
			if ( $n > 1 ) {
				$out .= self::button( isset( $break['previousButton'] ) ? $break['previousButton'] : array(), __( 'Previous', 'sabdah-contact-form' ), 'prev', 'sabdah-button sabdah-button--prev', $values, $form );
			}
			$out .= self::button( isset( $break['nextButton'] ) ? $break['nextButton'] : array(), __( 'Next', 'sabdah-contact-form' ), 'next', 'sabdah-button sabdah-button--next', $values, $form );
		} else {
			if ( $count > 1 ) {
				$out .= self::button( $s['lastPageButton'], __( 'Previous', 'sabdah-contact-form' ), 'prev', 'sabdah-button sabdah-button--prev', $values, $form );
			}
			$submit = self::button( $s['button'], __( 'Submit', 'sabdah-contact-form' ), 'submit', 'sabdah-button sabdah-button--submit' . ( 'full' === $s['button']['width'] ? ' sabdah-button--full' : '' ), $values, $form );
			/**
			 * Filter the submit button HTML (add-ons may print things right before it).
			 *
			 * @param string $submit Button HTML.
			 * @param array  $form   Form.
			 */
			$out .= apply_filters( 'sabdah_submit_button', $submit, $form );
			$out .= '<span class="sabdah-spinner" aria-hidden="true" hidden></span>';
		}
		if ( ! empty( $s['saveEnabled'] ) ) {
			$text = '' !== (string) $s['saveButtonText'] ? $s['saveButtonText'] : __( 'Save and Continue Later', 'sabdah-contact-form' );
			$out .= '<button type="submit" name="sabdah_action" value="save" class="sabdah-save-link">' . esc_html( $text ) . '</button>';
		}
		return $out . '</div>';
	}

	/**
	 * One button (text or image). Submit buttons post sabdah_action.
	 *
	 * @param array  $cfg     type, text, imageUrl, conditionalLogic.
	 * @param string $default Default text.
	 * @param string $action  next|prev|submit.
	 * @param string $class   Classes.
	 * @param array  $values  Values for logic.
	 * @param array  $form    Form.
	 * @return string
	 */
	private static function button( $cfg, $default, $action, $class, $values, $form ) {
		$cfg   = is_array( $cfg ) ? $cfg : array();
		$text  = isset( $cfg['text'] ) && '' !== trim( (string) $cfg['text'] ) ? (string) $cfg['text'] : $default;
		$image = isset( $cfg['type'], $cfg['imageUrl'] ) && 'image' === $cfg['type'] && '' !== (string) $cfg['imageUrl'] ? (string) $cfg['imageUrl'] : '';
		$shown = ! isset( $cfg['conditionalLogic'] ) || 'prev' === $action || Sabdah_Conditional::is_shown( $cfg['conditionalLogic'], $form, $values );
		if ( $image ) {
			$class .= ' sabdah-button--image';
			$inner  = '<img src="' . esc_url( $image ) . '" alt="' . esc_attr( $text ) . '">';
		} else {
			$inner = esc_html( $text );
		}
		return '<button type="submit" name="sabdah_action" value="' . esc_attr( $action ) . '" class="' . esc_attr( $class ) . '"' . ( $shown ? '' : ' hidden' ) . '>' . $inner . '</button>';
	}

	/**
	 * Data for form.js.
	 *
	 * @param array $form     Form.
	 * @param int   $instance Instance.
	 * @param bool  $ajax     AJAX on.
	 * @param int   $current  Current page.
	 * @param array $pages    Pages.
	 * @return array
	 */
	private static function config( $form, $instance, $ajax, $current, $pages ) {
		$s   = $form['settings'];
		$cfg = array(
			'id'        => (int) $form['id'],
			'ajax'      => $ajax ? 1 : 0,
			'animation' => empty( $s['animation'] ) ? '' : ( is_string( $s['animation'] ) && in_array( $s['animation'], array( 'slide', 'fade' ), true ) ? $s['animation'] : 'slide' ),
			'scroll'    => empty( $s['scrollToConfirmation'] ) ? 0 : 1,
			'pages'     => count( $pages ),
			'page'      => (int) $current,
			'progress'  => isset( $s['pagination']['type'] ) ? $s['pagination']['type'] : 'percentage',
			'summary'   => empty( $s['validationSummary'] ) ? 0 : 1,
			'pageNames' => isset( $s['pagination']['pages'] ) ? array_values( array_map( 'strval', (array) $s['pagination']['pages'] ) ) : array(),
			'fields'    => array(),
		);
		$logic = array();
		foreach ( $pages as $n => $page ) {
			if ( $page['field'] ) {
				if ( Sabdah_Conditional::has_rules( isset( $page['field']['conditionalLogic'] ) ? $page['field']['conditionalLogic'] : null ) ) {
					$cfg['pageLogic'][ $n ] = $page['field']['conditionalLogic'];
					$logic[]                = $page['field']['conditionalLogic'];
				}
				if ( isset( $page['field']['nextButton']['conditionalLogic'] ) && Sabdah_Conditional::has_rules( $page['field']['nextButton']['conditionalLogic'] ) ) {
					$cfg['nextLogic'][ $n - 1 ] = $page['field']['nextButton']['conditionalLogic'];
				}
			}
		}
		if ( isset( $s['button']['conditionalLogic'] ) && Sabdah_Conditional::has_rules( $s['button']['conditionalLogic'] ) ) {
			$cfg['submitLogic'] = $s['button']['conditionalLogic'];
		}
		$section = 0;
		foreach ( $pages as $n => $page ) {
			$section = 0;
			foreach ( $page['fields'] as $f ) {
				$type = isset( $f['type'] ) ? $f['type'] : '';
				$item = array(
					't' => $type,
					'p' => (int) $n,
				);
				if ( 'section' === $type ) {
					$section = (int) $f['id'];
				} elseif ( $section ) {
					$item['s'] = $section;
				}
				if ( isset( $f['conditionalLogic'] ) && Sabdah_Conditional::has_rules( $f['conditionalLogic'] ) ) {
					$item['l'] = $f['conditionalLogic'];
				}
				if ( 'fileupload' === $type ) {
					$item['ext']   = isset( $f['allowedExtensions'] ) ? strtolower( preg_replace( '/[^a-z0-9,]/i', '', (string) $f['allowedExtensions'] ) ) : '';
					$item['size']  = self::max_upload_mb( $f );
					$item['multi'] = empty( $f['multipleFiles'] ) ? 0 : 1;
					$item['maxf']  = isset( $f['maxFiles'] ) ? (int) $f['maxFiles'] : 0;
				}
				if ( 'list' === $type && ! empty( $f['maxRows'] ) ) {
					$item['rows'] = (int) $f['maxRows'];
				}
				$cfg['fields'][ (string) $f['id'] ] = $item;
			}
		}
		if ( ! $cfg['fields'] ) {
			$cfg['fields'] = new stdClass();
		}
		/**
		 * Filter the data form.js gets for a form.
		 *
		 * @param array $cfg  Config.
		 * @param array $form Form.
		 */
		return apply_filters( 'sabdah_form_config', $cfg, $form );
	}

	/**
	 * Largest upload size for a file field in MB (field setting capped by the server limit).
	 *
	 * @param array $field Field.
	 * @return float
	 */
	public static function max_upload_mb( $field ) {
		$server = wp_max_upload_size() / 1048576;
		$mb     = isset( $field['maxFileSize'] ) && (float) $field['maxFileSize'] > 0 ? (float) $field['maxFileSize'] : $server;
		return round( min( $mb, $server ), 2 );
	}

	/**
	 * Make every id (and the things that point to ids) unique for a second copy of a form on a page.
	 *
	 * @param string $html   HTML.
	 * @param string $suffix Suffix like "-2".
	 * @return string
	 */
	public static function suffix_ids( $html, $suffix ) {
		$html = preg_replace_callback(
			'/\s(id|for|aria-describedby|aria-labelledby|aria-controls|aria-errormessage|list)=(["\'])([^"\']*)\2/i',
			static function ( $m ) use ( $suffix ) {
				$parts = preg_split( '/\s+/', trim( $m[3] ) );
				foreach ( $parts as &$p ) {
					if ( '' !== $p && ! preg_match( '/^sabdah-wrap-\d+-\d+$/', $p ) ) {
						$p .= $suffix;
					}
				}
				return ' ' . $m[1] . '=' . $m[2] . implode( ' ', $parts ) . $m[2];
			},
			$html
		);
		return preg_replace_callback(
			'/\shref=(["\'])([^"\']*)#([A-Za-z][\w\-:.]*)\1/',
			static function ( $m ) use ( $suffix ) {
				if ( preg_match( '/^sabdah-wrap-\d+-\d+$/', $m[3] ) ) {
					return $m[0];
				}
				return ' href=' . $m[1] . $m[2] . '#' . $m[3] . $suffix . $m[1];
			},
			$html
		);
	}
}

if ( ! function_exists( 'sabdah_get_form' ) ) {
	/**
	 * Get the HTML of a form.
	 *
	 * @param int   $id   Form id.
	 * @param array $args title, description, ajax, values.
	 * @return string
	 */
	function sabdah_get_form( $id, $args = array() ) {
		return Sabdah_Render::get_form( $id, $args );
	}
}

if ( ! function_exists( 'sabdah_form' ) ) {
	/**
	 * Print a form. Template tag for theme files: <?php sabdah_form( 3, array( 'title' => false ) ); ?>
	 *
	 * @param int   $id   Form id.
	 * @param array $args title (bool), description (bool), ajax (bool), values (prefill).
	 */
	function sabdah_form( $id, $args = array() ) {
		echo Sabdah_Render::get_form( $id, (array) $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form markup is escaped by the renderer.
	}
}
