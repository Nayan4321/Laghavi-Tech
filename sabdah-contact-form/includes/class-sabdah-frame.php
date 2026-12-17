<?php
/**
 * Public embed page: /?sabdah_embed=ID (optional &title=0&description=0).
 *
 * A small standalone page with only the form on it. It is made to be shown in an
 * iframe (on this site, on another site or in a static HTML page) and to be opened
 * as a direct link. The page tells its parent window its height, so the HTML code
 * (assets/js/embed-loader.js) can make the iframe as tall as the form.
 *
 * Also: the Custom HTML widget runs [sabdah_form] shortcodes.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Embed page.
 */
class Sabdah_Frame {

	const QUERY = 'sabdah_embed';

	/**
	 * Script and style handles the form queued (kept on the page).
	 *
	 * @var array
	 */
	private static $keep = array(
		'scripts' => array(),
		'styles'  => array(),
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 1 );
		add_filter( 'widget_custom_html_content', array( __CLASS__, 'custom_html_widget' ), 20 );
		if ( self::is_request() && ! is_admin() ) {
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/**
	 * Is this an embed page request.
	 *
	 * @return bool
	 */
	private static function is_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only page.
		return isset( $_GET[ self::QUERY ] );
	}

	/**
	 * Form id asked for in the address.
	 *
	 * @return int
	 */
	private static function requested_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only page.
		return isset( $_GET[ self::QUERY ] ) ? absint( wp_unslash( $_GET[ self::QUERY ] ) ) : 0;
	}

	/**
	 * A yes/no display option from the address (title, description). Missing = yes.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	private static function flag( $key ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display options only.
		foreach ( array( $key, 'sabdah_' . $key ) as $name ) {
			if ( isset( $_GET[ $name ] ) && is_scalar( $_GET[ $name ] ) ) {
				$v = sanitize_key( wp_unslash( $_GET[ $name ] ) );
				return ! in_array( $v, array( '0', 'false', 'no', 'off' ), true );
			}
		}
		// phpcs:enable
		return true;
	}

	/**
	 * Public address of the embed page.
	 *
	 * @param int   $form_id Form id.
	 * @param array $args    title, description (bool; only "false" is added to the address).
	 * @return string
	 */
	public static function url( $form_id, $args = array() ) {
		$query = array( self::QUERY => absint( $form_id ) );
		if ( isset( $args['title'] ) && ! $args['title'] ) {
			$query['title'] = 0;
		}
		if ( isset( $args['description'] ) && ! $args['description'] ) {
			$query['description'] = 0;
		}
		return add_query_arg( $query, home_url( '/' ) );
	}

	/**
	 * Address of the loader script.
	 *
	 * @return string
	 */
	public static function loader_url() {
		return plugins_url( 'assets/js/embed-loader.js', SABDAH_FILE );
	}

	/**
	 * Custom HTML widget: run [sabdah_form] (and only that shortcode).
	 *
	 * @param string $content Widget content.
	 * @return string
	 */
	public static function custom_html_widget( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '[sabdah_form' ) || ! shortcode_exists( 'sabdah_form' ) ) {
			return $content;
		}
		$pattern = get_shortcode_regex( array( 'sabdah_form' ) );
		return preg_replace_callback( "/$pattern/", 'do_shortcode_tag', $content );
	}

	/**
	 * May other websites show the embed page in an iframe.
	 *
	 * @return bool
	 */
	public static function embedding_allowed() {
		return ! class_exists( 'Sabdah_Settings' ) || (bool) Sabdah_Settings::get( 'embed_anywhere' );
	}

	/**
	 * Clean the "allowed websites" text: one entry per line, like https://example.com or *.example.com.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function sanitize_sites( $text ) {
		$out = array();
		foreach ( (array) preg_split( '/[\s,]+/', strtolower( (string) $text ) ) as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) {
				continue;
			}
			if ( preg_match( '#^(https?://)?((?:\*\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)*)(:\d{1,5})?/?$#', $line, $m ) && ( false !== strpos( $m[2], '.' ) || 'localhost' === $m[2] ) ) {
				$out[] = $m[1] . $m[2] . ( isset( $m[3] ) ? $m[3] : '' );
			}
		}
		return implode( "\n", array_unique( $out ) );
	}

	/**
	 * Content-Security-Policy frame-ancestors value ('' = any site may embed the form).
	 *
	 * @return string
	 */
	public static function frame_ancestors() {
		if ( ! self::embedding_allowed() ) {
			$value = "'self'";
		} else {
			$sites = class_exists( 'Sabdah_Settings' ) ? self::sanitize_sites( (string) Sabdah_Settings::get( 'embed_sites' ) ) : '';
			$value = '' === $sites ? '' : "'self' " . str_replace( "\n", ' ', $sites );
		}
		/**
		 * Filter the frame-ancestors list of the embed page. Return '' to allow every site.
		 *
		 * @param string $value Value.
		 */
		return (string) apply_filters( 'sabdah_embed_frame_ancestors', $value );
	}

	/**
	 * Render the embed page and stop.
	 */
	public static function maybe_render() {
		if ( ! self::is_request() || is_admin() || ! class_exists( 'Sabdah_Forms' ) || ! class_exists( 'Sabdah_Render' ) ) {
			return;
		}
		$form_id = self::requested_id();
		$form    = $form_id ? Sabdah_Forms::get( $form_id ) : null;

		header( 'X-Robots-Tag: noindex, nofollow', true );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_filter( 'show_admin_bar', '__return_false' );
		$ancestors = self::frame_ancestors();
		if ( '' !== $ancestors ) {
			header( 'Content-Security-Policy: frame-ancestors ' . $ancestors, true );
		}

		$before = self::queues();
		if ( ! $form || ! empty( $form['is_trash'] ) || empty( $form['is_active'] ) ) {
			status_header( 404 );
			nocache_headers();
			$html  = '<div class="sabdah-embed-missing" role="status"><p>' . esc_html__( 'This form is not available.', 'sabdah-contact-form' ) . '</p></div>';
			$title = __( 'Form not available', 'sabdah-contact-form' );
			$form  = null;
		} else {
			// The main query may have found nothing for this address: the page itself is fine.
			status_header( 200 );
			// Render first: the form queues its CSS and JS (and its design CSS) before wp_head().
			// AJAX is always on here, so the page can resize and a redirect can leave the iframe.
			$html  = Sabdah_Render::get_form(
				(int) $form['id'],
				array(
					'title'       => self::flag( 'title' ),
					'description' => self::flag( 'description' ),
					'ajax'        => true,
				)
			);
			$title = $form['title'];
		}
		$now        = self::queues();
		self::$keep = array(
			'scripts' => array_values( array_diff( $now['scripts'], $before['scripts'] ) ),
			'styles'  => array_values( array_diff( $now['styles'], $before['styles'] ) ),
		);

		$css = 'assets/css/embed-frame.css';
		$js  = 'assets/js/embed-frame.js';
		wp_enqueue_style( 'sabdah-embed-frame', plugins_url( $css, SABDAH_FILE ), array(), self::ver( $css ) );
		wp_enqueue_script(
			'sabdah-embed-frame',
			plugins_url( $js, SABDAH_FILE ),
			array(),
			self::ver( $js ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// Print only Sabdah's files and what the form asked for: no theme, block or global styles.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'prune' ), PHP_INT_MAX );
		add_action( 'wp_print_styles', array( __CLASS__, 'prune' ), PHP_INT_MAX );
		add_action( 'wp_print_scripts', array( __CLASS__, 'prune' ), PHP_INT_MAX );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'prune' ), 1 );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'wp_custom_css_cb', 101 );
		remove_action( 'wp_head', 'wp_print_speculation_rules' );
		remove_action( 'wp_footer', 'wp_print_speculation_rules' );
		remove_action( 'wp_footer', 'the_block_template_skip_link' );
		remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
		remove_action( 'wp_head', 'wp_print_font_faces', 50 );
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );

		self::output( $form, $html, $title );
		exit;
	}

	/**
	 * Print the page.
	 *
	 * @param array|null $form  Form.
	 * @param string     $html  Form HTML.
	 * @param string     $title Title.
	 */
	private static function output( $form, $html, $title ) {
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="sabdah-embed-html">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( $title ); ?></title>
		<?php wp_head(); ?>
</head>
<body class="sabdah-embed-page" data-sabdah-embed="<?php echo esc_attr( $form ? (int) $form['id'] : 0 ); ?>">
<main class="sabdah-embed-main" id="sabdah-embed-main">
		<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form markup is escaped by the renderer. ?>
</main>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/**
	 * Current script and style queues.
	 *
	 * @return array
	 */
	private static function queues() {
		return array(
			'scripts' => (array) wp_scripts()->queue,
			'styles'  => (array) wp_styles()->queue,
		);
	}

	/**
	 * Remove every queued script and style the form did not ask for.
	 */
	public static function prune() {
		/**
		 * Filter the handles kept on the embed page (Sabdah's own "sabdah*" handles are always kept).
		 *
		 * @param array $keep 'scripts' => handles, 'styles' => handles.
		 */
		$keep    = (array) apply_filters( 'sabdah_embed_keep_handles', self::$keep );
		$scripts = isset( $keep['scripts'] ) ? (array) $keep['scripts'] : array();
		$styles  = isset( $keep['styles'] ) ? (array) $keep['styles'] : array();
		foreach ( (array) wp_scripts()->queue as $handle ) {
			if ( 0 !== strpos( (string) $handle, 'sabdah' ) && ! in_array( $handle, $scripts, true ) ) {
				wp_dequeue_script( $handle );
			}
		}
		foreach ( (array) wp_styles()->queue as $handle ) {
			if ( 0 !== strpos( (string) $handle, 'sabdah' ) && ! in_array( $handle, $styles, true ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	/**
	 * Asset version with file time.
	 *
	 * @param string $rel Relative path.
	 * @return string
	 */
	private static function ver( $rel ) {
		$f = SABDAH_DIR . $rel;
		return SABDAH_VERSION . ( is_readable( $f ) ? '.' . filemtime( $f ) : '' );
	}
}
