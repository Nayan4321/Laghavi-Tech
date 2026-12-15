<?php
/**
 * Form preview page for admins: /?sabdah_preview=ID&_wpnonce=...
 *
 * Also used inside the Design screen (iframe, with &sabdah_design=1) where the
 * admin page sends unsaved design CSS to the page with postMessage.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preview.
 */
class Sabdah_Preview {

	/**
	 * Form id being previewed (0 when not a preview request).
	 *
	 * @var int
	 */
	private static $form_id = 0;

	/**
	 * Sample fields are shown.
	 *
	 * @var bool
	 */
	private static $sample = false;

	/**
	 * The real form has input fields.
	 *
	 * @var bool
	 */
	private static $has_input = true;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 1 );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only hides the toolbar; the page itself checks the nonce.
		if ( isset( $_GET['sabdah_preview'] ) && ! is_admin() ) {
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/**
	 * Preview URL for a form.
	 *
	 * @param int   $form_id Form id.
	 * @param array $args    Extra query args (design, bg, sample).
	 * @return string
	 */
	public static function url( $form_id, $args = array() ) {
		$form_id = absint( $form_id );
		$url     = add_query_arg(
			array_merge(
				array(
					'sabdah_preview' => $form_id,
					'_wpnonce'       => wp_create_nonce( 'sabdah_preview_' . $form_id ),
				),
				(array) $args
			),
			home_url( '/' )
		);
		return $url;
	}

	/**
	 * Is this request a preview.
	 *
	 * @return int Form id or 0.
	 */
	public static function current() {
		return self::$form_id;
	}

	/**
	 * Is the preview inside the Design screen.
	 *
	 * @return bool
	 */
	public static function is_design() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked in maybe_render().
		return self::$form_id && ! empty( $_GET['sabdah_design'] );
	}

	/**
	 * Render the preview page and stop.
	 */
	public static function maybe_render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked below.
		if ( ! isset( $_GET['sabdah_preview'] ) ) {
			return;
		}
		$form_id = absint( $_GET['sabdah_preview'] );
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		// phpcs:enable
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! class_exists( 'Sabdah_Admin' ) || ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to preview this form.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
		if ( ! wp_verify_nonce( $nonce, 'sabdah_preview_' . $form_id ) ) {
			wp_die( esc_html__( 'This preview link has expired. Please open the preview again from the form.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
		self::$form_id = $form_id;
		if ( ! class_exists( 'Sabdah_Forms' ) || ! Sabdah_Forms::exists( $form_id ) ) {
			wp_die( esc_html__( 'This form does not exist.', 'sabdah-contact-form' ), '', array( 'response' => 404 ) );
		}
		// Decide on sample fields before the form is read (the form model caches it).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked above.
		$design    = ! empty( $_GET['sabdah_design'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked above.
		$sample    = ! empty( $_GET['sabdah_sample'] );
		$has_input = self::has_input_fields( $form_id );
		if ( $design && ( $sample || ! $has_input ) ) {
			self::$sample = true;
			add_filter( 'sabdah_form', array( __CLASS__, 'filter_sample' ) );
		}
		self::$has_input = $has_input;
		$form            = Sabdah_Forms::get( $form_id );
		if ( ! $form ) {
			wp_die( esc_html__( 'This form does not exist.', 'sabdah-contact-form' ), '', array( 'response' => 404 ) );
		}
		self::$form_id = $form_id;
		self::render( $form );
		exit;
	}

	/**
	 * Sample fields used in the Design preview when a form has no fields yet.
	 *
	 * @return array
	 */
	public static function sample_fields() {
		return array(
			array(
				'id'         => 9001,
				'type'       => 'text',
				'label'      => __( 'First name', 'sabdah-contact-form' ),
				'isRequired' => 1,
				'columnSpan' => 6,
			),
			array(
				'id'         => 9002,
				'type'       => 'text',
				'label'      => __( 'Last name', 'sabdah-contact-form' ),
				'columnSpan' => 6,
			),
			array(
				'id'          => 9003,
				'type'        => 'email',
				'label'       => __( 'Email', 'sabdah-contact-form' ),
				'isRequired'  => 1,
				'placeholder' => 'you@example.com',
				'description' => __( 'We never share your email.', 'sabdah-contact-form' ),
			),
			array(
				'id'      => 9004,
				'type'    => 'select',
				'label'   => __( 'Topic', 'sabdah-contact-form' ),
				'choices' => array(
					array(
						'text'  => __( 'General question', 'sabdah-contact-form' ),
						'value' => 'general',
					),
					array(
						'text'  => __( 'Support', 'sabdah-contact-form' ),
						'value' => 'support',
					),
				),
			),
			array(
				'id'            => 9005,
				'type'          => 'radio',
				'label'         => __( 'How should we reply?', 'sabdah-contact-form' ),
				'choiceColumns' => 'inline',
				'choices'       => array(
					array(
						'text'       => __( 'Email', 'sabdah-contact-form' ),
						'value'      => 'email',
						'isSelected' => 1,
					),
					array(
						'text'  => __( 'Phone', 'sabdah-contact-form' ),
						'value' => 'phone',
					),
				),
			),
			array(
				'id'          => 9006,
				'type'        => 'textarea',
				'label'       => __( 'Message', 'sabdah-contact-form' ),
				'placeholder' => __( 'Write your message', 'sabdah-contact-form' ),
				'isRequired'  => 1,
			),
		);
	}

	/**
	 * Does a stored form have fields that take input (read straight from the table).
	 *
	 * @param int $form_id Form id.
	 * @return bool
	 */
	private static function has_input_fields( $form_id ) {
		global $wpdb;
		$m = Sabdah_Install::table( 'form_meta' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$json = $wpdb->get_var( $wpdb->prepare( "SELECT display_meta FROM {$m} WHERE form_id = %d", $form_id ) );
		$meta = json_decode( (string) $json, true );
		if ( ! is_array( $meta ) || empty( $meta['fields'] ) || ! is_array( $meta['fields'] ) ) {
			return false;
		}
		foreach ( $meta['fields'] as $f ) {
			if ( isset( $f['type'] ) && ! in_array( $f['type'], array( 'html', 'section', 'page', 'hidden' ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Put sample fields into the previewed form.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function filter_sample( $form ) {
		if ( is_array( $form ) && isset( $form['id'] ) && (int) $form['id'] === self::$form_id ) {
			$form['fields'] = self::sample_fields();
		}
		return $form;
	}

	/**
	 * Output the page.
	 *
	 * @param array $form Form.
	 */
	private static function render( $form ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked in maybe_render().
		$design = ! empty( $_GET['sabdah_design'] );
		$bg     = isset( $_GET['sabdah_bg'] ) ? sanitize_key( wp_unslash( $_GET['sabdah_bg'] ) ) : 'light';
		// phpcs:enable
		if ( ! in_array( $bg, array( 'light', 'white', 'dark', 'gradient' ), true ) ) {
			$bg = 'light';
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'sabdah_count_view', '__return_false' );

		// Page chrome styles.
		wp_register_style( 'sabdah-preview', false, array(), SABDAH_VERSION );
		wp_enqueue_style( 'sabdah-preview' );
		wp_add_inline_style( 'sabdah-preview', self::page_css() );

		if ( $design ) {
			wp_enqueue_script( 'sabdah-preview', SABDAH_URL . 'assets/js/preview.js', array(), SABDAH_VERSION, true );
			wp_localize_script(
				'sabdah-preview',
				'sabdahPreview',
				array(
					'formId'  => (int) $form['id'],
					'origin'  => self::origin( admin_url() ),
					'errText' => __( 'This field is required.', 'sabdah-contact-form' ),
					'errTop'  => __( 'There was a problem with your submission. Please check the fields below.', 'sabdah-contact-form' ),
					'okText'  => __( 'Thanks for contacting us! We will get in touch with you shortly.', 'sabdah-contact-form' ),
				)
			);
		}

		// Render the form first so its styles go into wp_head.
		$html = '';
		if ( function_exists( 'sabdah_get_form' ) ) {
			$html = sabdah_get_form(
				(int) $form['id'],
				array(
					'title'       => true,
					'description' => true,
				)
			);
		} else {
			$html = '<p>' . esc_html__( 'The form view is not available yet.', 'sabdah-contact-form' ) . '</p>';
		}

		$body_class = 'sabdah-preview-page sabdah-preview--' . $bg . ( $design ? ' sabdah-preview--design' : '' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( sprintf( /* translators: %s: form title. */ __( 'Preview: %s', 'sabdah-contact-form' ), $form['title'] ) ); ?></title>
		<?php wp_head(); ?>
</head>
<body class="<?php echo esc_attr( $body_class ); ?>">
		<?php if ( ! $design ) : ?>
<header class="sabdah-preview-bar">
	<strong><?php esc_html_e( 'Preview', 'sabdah-contact-form' ); ?></strong>
	<span class="sabdah-preview-bar__title"><?php echo esc_html( $form['title'] ); ?></span>
	<span class="sabdah-preview-bar__note"><?php esc_html_e( 'Only admins can see this page. Entries sent here are saved like normal entries.', 'sabdah-contact-form' ); ?></span>
</header>
		<?php endif; ?>
<main class="sabdah-preview-main">
		<?php if ( self::$sample && ! self::$has_input ) : ?>
	<p class="sabdah-preview-sample"><?php esc_html_e( 'This form has no fields yet, so we show sample fields.', 'sabdah-contact-form' ); ?></p>
		<?php endif; ?>
		<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form markup is escaped by the renderer. ?>
</main>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/**
	 * Scheme + host + port of a URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function origin( $url ) {
		$p = wp_parse_url( $url );
		if ( empty( $p['host'] ) ) {
			return '';
		}
		return ( isset( $p['scheme'] ) ? $p['scheme'] : 'http' ) . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}

	/**
	 * CSS for the preview page itself.
	 *
	 * @return string
	 */
	private static function page_css() {
		return 'html { margin-top: 0 !important; }
body.sabdah-preview-page { margin: 0; min-height: 100vh; }
body.sabdah-preview--light { background: #f4f5f9; }
body.sabdah-preview--white { background: #ffffff; }
body.sabdah-preview--dark { background: #0e0c1d; }
body.sabdah-preview--gradient { background: linear-gradient(135deg, #8ec5fc 0%, #b8a6ff 45%, #f9b9c9 100%) fixed; }
.sabdah-preview-bar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 12px 24px; background: #1c1640; color: #fff; font: 14px/1.4 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
.sabdah-preview-bar__title { opacity: .9; }
.sabdah-preview-bar__note { margin-inline-start: auto; opacity: .7; font-size: 13px; }
.sabdah-preview-main { box-sizing: border-box; max-width: 860px; margin: 0 auto; padding: 48px 24px 64px; }
.sabdah-preview--design .sabdah-preview-main { max-width: none; padding: 40px 36px 56px; }
.sabdah-preview-sample { margin: 0 0 20px; padding: 8px 12px; border-radius: 6px; background: rgba(91, 61, 245, .08); color: #3b2fb3; font: 13px/1.4 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
.sabdah-preview--dark .sabdah-preview-sample { color: #cfc6ff; background: rgba(143, 123, 255, .15); }';
	}
}
