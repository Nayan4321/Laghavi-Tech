<?php
/**
 * Hardening (Pro): a full hardening suite on its own screen. Every item shows a check (pass, warning,
 * fail) and, where it is safe, a one-click fix:
 * the WordPress version in file addresses and generator tags, readme.html and install.php, the file
 * editor constants, PHP in uploads and core folders (tested for real), wp-config.php and .htaccess
 * permissions and stray copies, sensitive files, HTTP methods, security headers per header, a Content
 * Security Policy with report-only mode and violation reports, HTTPS redirects, mixed content, cookie
 * flags, the table prefix, salts and keys (with regeneration), unused WordPress features and server
 * information in headers. Results also go to Transara's health checks.
 *
 * Files are never changed without a backup in a protected folder, wp-config.php edits are checked for
 * syntax errors before they are saved, and every change can be undone from the same screen.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hardening.
 */
class TRP_Hardening {

	const OPTION  = 'trp_hardening';
	const RESULTS = 'trp_hardening_results';
	const MIXED   = 'trp_hardening_mixed';
	const REPORTS = 'trp_csp_reports';
	const BACKUPS = 'trp_hardening_backups';
	const SALTS   = 'trp_hardening_salts';
	const DIR     = 'trp_hardening_dir';
	const MARKER  = 'Transara Pro';
	const PAGE    = 'transara-hardening';
	const CRON    = 'trp_hardening_daily';

	/**
	 * Settings for this request.
	 *
	 * @var array|null
	 */
	private static $settings = null;

	/*
	 * Settings.
	 */

	/**
	 * Default settings. Everything that could change how the site works is off.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'ver_mode'          => 'keep',
			'generators'        => 0,
			'readme_auto'       => 0,
			'internals_rules'   => 0,
			'sensitive_rules'   => 0,
			'methods'           => 0,
			'headers_on'        => 0,
			'xfo'               => 'SAMEORIGIN',
			'nosniff'           => 1,
			'referrer'          => 'strict-origin-when-cross-origin',
			'pp'                => array( 'camera', 'microphone', 'geolocation', 'usb', 'browsing-topics' ),
			'coop'              => 'off',
			'corp'              => 'off',
			'hsts'              => 0,
			'hsts_age'          => 31536000,
			'hsts_sub'          => 0,
			'hsts_preload'      => 0,
			'csp_on'            => 0,
			'csp_mode'          => 'report',
			'csp_inline_script' => 1,
			'csp_inline_style'  => 1,
			'csp_eval'          => 0,
			'csp_img_any'       => 1,
			'csp_upgrade'       => 0,
			'csp_presets'       => array(),
			'csp_hosts'         => array(),
			'https_redirect'    => 0,
			'mixed_fix'         => 0,
			'cookie_samesite'   => 0,
			'session_ini'       => 0,
			'salt_age'          => 180,
			'salt_rotate'       => 0,
			'no_oembed'         => 0,
			'no_feeds'          => 0,
			'no_comments'       => 0,
			'no_app_passwords'  => 0,
			'no_head_links'     => 0,
			'no_self_ping'      => 0,
			'no_jq_migrate'     => 0,
			'no_dashicons'      => 0,
			'no_block_css'      => 0,
			'core_updates'      => 'default',
			'clean_headers'     => 0,
		);
	}

	/**
	 * How each setting is cleaned.
	 *
	 * @return array key => type.
	 */
	private static function types() {
		return array(
			'ver_mode'          => array( 'select', array( 'keep', 'remove', 'hash' ) ),
			'generators'        => 'bool',
			'readme_auto'       => 'bool',
			'internals_rules'   => 'bool',
			'sensitive_rules'   => 'bool',
			'methods'           => 'bool',
			'headers_on'        => 'bool',
			'xfo'               => array( 'select', array( 'SAMEORIGIN', 'DENY', 'off' ) ),
			'nosniff'           => 'bool',
			'referrer'          => array( 'select', array_keys( self::referrers() ) ),
			'pp'                => array( 'multi', array_keys( self::pp_features() ) ),
			'coop'              => array( 'select', array( 'off', 'same-origin-allow-popups', 'same-origin' ) ),
			'corp'              => array( 'select', array( 'off', 'cross-origin', 'same-site', 'same-origin' ) ),
			'hsts'              => 'bool',
			'hsts_age'          => array( 'select', array_keys( self::hsts_ages() ) ),
			'hsts_sub'          => 'bool',
			'hsts_preload'      => 'bool',
			'csp_on'            => 'bool',
			'csp_mode'          => array( 'select', array( 'report', 'enforce' ) ),
			'csp_inline_script' => 'bool',
			'csp_inline_style'  => 'bool',
			'csp_eval'          => 'bool',
			'csp_img_any'       => 'bool',
			'csp_upgrade'       => 'bool',
			'csp_presets'       => array( 'multi', array_keys( self::presets() ) ),
			'csp_hosts'         => 'hosts',
			'https_redirect'    => 'bool',
			'mixed_fix'         => 'bool',
			'cookie_samesite'   => 'bool',
			'session_ini'       => 'bool',
			'salt_age'          => array( 'int', 30, 3650 ),
			'salt_rotate'       => array( 'int', 0, 3650 ),
			'no_oembed'         => 'bool',
			'no_feeds'          => 'bool',
			'no_comments'       => 'bool',
			'no_app_passwords'  => 'bool',
			'no_head_links'     => 'bool',
			'no_self_ping'      => 'bool',
			'no_jq_migrate'     => 'bool',
			'no_dashicons'      => 'bool',
			'no_block_css'      => 'bool',
			'core_updates'      => array( 'select', array( 'default', 'minor', 'all', 'off' ) ),
			'clean_headers'     => 'bool',
		);
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		if ( null === self::$settings ) {
			$saved          = get_option( self::OPTION, array() );
			self::$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$settings;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$s = self::settings();
		return isset( $s[ $key ] ) ? $s[ $key ] : null;
	}

	/**
	 * Whether a switch is on.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function on( $key ) {
		return ! empty( self::get( $key ) );
	}

	/**
	 * Save settings (merged with the saved ones).
	 *
	 * @param array $values Clean values.
	 */
	private static function update( $values ) {
		$saved = get_option( self::OPTION, array() );
		update_option( self::OPTION, array_merge( is_array( $saved ) ? $saved : array(), $values ), false );
		self::$settings = null;
	}

	/**
	 * Clean one posted value.
	 *
	 * @param mixed $type Type.
	 * @param mixed $raw  Raw (unslashed) value.
	 * @param mixed $def  Default.
	 * @return mixed
	 */
	private static function clean( $type, $raw, $def ) {
		if ( 'bool' === $type ) {
			return empty( $raw ) ? 0 : 1;
		}
		if ( 'hosts' === $type ) {
			$out = array();
			foreach ( array_keys( self::directives() ) as $dir ) {
				$out[ $dir ] = self::clean_hosts( isset( $raw[ $dir ] ) && is_string( $raw[ $dir ] ) ? $raw[ $dir ] : '' );
			}
			return $out;
		}
		switch ( $type[0] ) {
			case 'select':
				$raw = is_scalar( $raw ) ? (string) $raw : '';
				if ( ! in_array( $raw, array_map( 'strval', $type[1] ), true ) ) {
					return $def;
				}
				return is_int( $def ) ? (int) $raw : $raw;
			case 'multi':
				$raw = is_array( $raw ) ? array_map( 'strval', $raw ) : array();
				return array_values( array_intersect( $type[1], $raw ) );
			case 'int':
				return max( $type[1], min( $type[2], absint( $raw ) ) );
		}
		return $def;
	}

	/**
	 * Clean a list of CSP sources (one per line): host names with an optional *. and port, or
	 * data:, blob:, https:, wss:. Addresses are reduced to their host.
	 *
	 * @param string|array $text Lines.
	 * @return string[]
	 */
	public static function clean_hosts( $text ) {
		$lines = is_array( $text ) ? $text : preg_split( '/[\s,]+/', (string) $text );
		$out   = array();
		foreach ( $lines as $line ) {
			$line = strtolower( trim( sanitize_text_field( (string) $line ) ) );
			if ( '' === $line ) {
				continue;
			}
			if ( in_array( $line, array( 'data:', 'blob:', 'https:', 'wss:', 'mediastream:' ), true ) ) {
				$out[] = $line;
				continue;
			}
			$line = preg_replace( '#^[a-z][a-z0-9+.-]*://#', '', $line );
			$line = preg_replace( '#[/?\#].*$#', '', $line );
			if ( preg_match( '/^(\*\.)?[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*(:(\d{1,5}|\*))?$/', $line ) ) {
				$out[] = $line;
			}
		}
		return array_values( array_unique( array_slice( $out, 0, 200 ) ) );
	}

	/**
	 * Referrer-Policy values.
	 *
	 * @return array
	 */
	private static function referrers() {
		return array(
			'strict-origin-when-cross-origin' => __( 'strict-origin-when-cross-origin (recommended)', 'transara-pro' ),
			'same-origin'                     => 'same-origin',
			'strict-origin'                   => 'strict-origin',
			'no-referrer-when-downgrade'      => 'no-referrer-when-downgrade',
			'origin'                          => 'origin',
			'no-referrer'                     => __( 'no-referrer (other sites never see where visitors came from)', 'transara-pro' ),
			'off'                             => __( 'Don\'t send', 'transara-pro' ),
		);
	}

	/**
	 * Permissions-Policy features that can be turned off.
	 *
	 * @return array
	 */
	private static function pp_features() {
		return array(
			'camera'          => __( 'Camera', 'transara-pro' ),
			'microphone'      => __( 'Microphone', 'transara-pro' ),
			'geolocation'     => __( 'Location', 'transara-pro' ),
			'payment'         => __( 'Payment Request (leave allowed for Apple Pay / Google Pay buttons)', 'transara-pro' ),
			'usb'             => __( 'USB devices', 'transara-pro' ),
			'browsing-topics' => __( 'Interest tracking by the browser (Topics, formerly FLoC)', 'transara-pro' ),
		);
	}

	/**
	 * HSTS durations.
	 *
	 * @return array
	 */
	private static function hsts_ages() {
		return array(
			'300'      => __( '5 minutes (for testing)', 'transara-pro' ),
			'86400'    => __( '1 day', 'transara-pro' ),
			'2592000'  => __( '30 days', 'transara-pro' ),
			'15552000' => __( '6 months', 'transara-pro' ),
			'31536000' => __( '1 year (recommended)', 'transara-pro' ),
			'63072000' => __( '2 years (needed for the preload list)', 'transara-pro' ),
		);
	}

	/**
	 * CSP source lists Transara manages.
	 *
	 * @return array key => directive.
	 */
	public static function directives() {
		return array(
			'script'  => 'script-src',
			'style'   => 'style-src',
			'img'     => 'img-src',
			'font'    => 'font-src',
			'connect' => 'connect-src',
			'frame'   => 'frame-src',
			'media'   => 'media-src',
			'form'    => 'form-action',
		);
	}

	/**
	 * CSP presets for common services.
	 *
	 * @return array key => [ label, directive key => hosts ].
	 */
	public static function presets() {
		return array(
			'google_analytics' => array(
				__( 'Google Analytics and Tag Manager', 'transara-pro' ),
				array(
					'script'  => array( 'www.googletagmanager.com', 'www.google-analytics.com', 'ssl.google-analytics.com' ),
					'connect' => array( 'www.google-analytics.com', '*.google-analytics.com', '*.analytics.google.com', 'www.googletagmanager.com', 'stats.g.doubleclick.net' ),
					'img'     => array( 'www.google-analytics.com', 'www.googletagmanager.com', '*.g.doubleclick.net', 'www.google.com' ),
					'frame'   => array( 'www.googletagmanager.com' ),
				),
			),
			'facebook'         => array(
				__( 'Facebook (Meta) Pixel', 'transara-pro' ),
				array(
					'script'  => array( 'connect.facebook.net' ),
					'connect' => array( 'www.facebook.com', 'connect.facebook.net' ),
					'img'     => array( 'www.facebook.com' ),
					'frame'   => array( 'www.facebook.com' ),
				),
			),
			'youtube'          => array(
				__( 'YouTube videos', 'transara-pro' ),
				array(
					'frame'  => array( 'www.youtube.com', 'www.youtube-nocookie.com' ),
					'script' => array( 'www.youtube.com', 's.ytimg.com' ),
					'img'    => array( 'i.ytimg.com' ),
				),
			),
			'vimeo'            => array(
				__( 'Vimeo videos', 'transara-pro' ),
				array(
					'frame'   => array( 'player.vimeo.com' ),
					'script'  => array( 'player.vimeo.com' ),
					'img'     => array( 'i.vimeocdn.com' ),
					'connect' => array( 'vimeo.com' ),
				),
			),
			'google_fonts'     => array(
				__( 'Google Fonts', 'transara-pro' ),
				array(
					'style' => array( 'fonts.googleapis.com' ),
					'font'  => array( 'fonts.gstatic.com' ),
				),
			),
			'recaptcha'        => array(
				__( 'Google reCAPTCHA', 'transara-pro' ),
				array(
					'script'  => array( 'www.google.com', 'www.gstatic.com', 'www.recaptcha.net' ), // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Host names allowed by the Content Security Policy; nothing is loaded from them.
					'frame'   => array( 'www.google.com', 'www.recaptcha.net' ),
					'connect' => array( 'www.google.com' ),
				),
			),
			'stripe'           => array(
				__( 'Stripe payments', 'transara-pro' ),
				array(
					'script'  => array( 'js.stripe.com' ),
					'frame'   => array( 'js.stripe.com', 'hooks.stripe.com' ),
					'connect' => array( 'api.stripe.com' ),
					'img'     => array( '*.stripe.com' ),
				),
			),
			'paypal'           => array(
				__( 'PayPal payments', 'transara-pro' ),
				array(
					'script'  => array( 'www.paypal.com', '*.paypal.com', 'www.paypalobjects.com' ),
					'frame'   => array( 'www.paypal.com', '*.paypal.com' ),
					'connect' => array( '*.paypal.com' ),
					'img'     => array( '*.paypal.com', 'www.paypalobjects.com' ),
					'form'    => array( 'www.paypal.com' ),
				),
			),
		);
	}

	/*
	 * Runtime.
	 */

	/**
	 * Hook up (runs on plugins_loaded, priority 20, when the license is valid).
	 */
	public static function init() {
		self::early_request();
		add_filter( 'trp_firewall_labels', array( __CLASS__, 'labels' ) );
		add_action( 'init', array( __CLASS__, 'setup' ), 20 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( self::CRON, array( __CLASS__, 'daily' ) );
		add_filter( 'transara_cache_config', array( __CLASS__, 'cache_headers' ), 20 );
		add_filter( 'transara_buffer', array( __CLASS__, 'buffer' ), 95 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_filter( 'transara_health_results', array( __CLASS__, 'health' ) );
		add_action( '_core_updated_successfully', array( __CLASS__, 'after_core_update' ) );
		add_filter( 'transara_admin_pages', array( __CLASS__, 'pages' ), 25 );
		add_action( 'transara_section_after', array( __CLASS__, 'free_headers_note' ) );
		add_action( 'admin_post_trp_hardening', array( __CLASS__, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'refresh_dropin' ) );
		if ( self::on( 'no_jq_migrate' ) && ! is_admin() ) {
			add_action( 'wp_default_scripts', array( __CLASS__, 'no_jquery_migrate' ) );
		}
	}

	/**
	 * Checks that run as soon as this module loads: TRACE/TRACK, other HTTP methods, the HTTPS
	 * redirect, PHP session cookie flags and the X-Powered-By header.
	 */
	private static function early_request() {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || 'cli' === PHP_SAPI ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( preg_replace( '/[^A-Za-z]/', '', sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) ) : 'GET';
		if ( in_array( $method, array( 'TRACE', 'TRACK' ), true ) ) {
			self::refuse( 'http_trace', $method );
		}
		if ( self::on( 'methods' ) && in_array( $method, array( 'PUT', 'DELETE', 'PATCH', 'OPTIONS' ), true ) && ! self::is_api_request() ) {
			self::refuse( 'http_method', $method . ' ' . self::request_path() );
		}
		if ( self::on( 'https_redirect' ) && in_array( $method, array( 'GET', 'HEAD' ), true ) && 0 === strpos( home_url(), 'https://' ) && ! is_ssl() && ! self::forwarded_https() ) {
			$home = wp_parse_url( home_url() );
			$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$uri  = '/' . ltrim( (string) preg_replace( '#^[a-z]+://[^/]+#i', '', $uri ), '/' );
			// The host comes from the site address, never from the request.
			wp_redirect( 'https://' . $home['host'] . ( isset( $home['port'] ) ? ':' . (int) $home['port'] : '' ) . $uri, 301, 'Transara' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Same host as the site address.
			exit;
		}
		if ( self::on( 'session_ini' ) && function_exists( 'session_status' ) && PHP_SESSION_NONE === session_status() && ! headers_sent() ) {
			// phpcs:disable WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- Safer cookie flags for PHP sessions started by other plugins.
			ini_set( 'session.cookie_httponly', '1' );
			ini_set( 'session.use_only_cookies', '1' );
			ini_set( 'session.use_strict_mode', '1' );
			ini_set( 'session.cookie_samesite', 'Lax' );
			if ( is_ssl() ) {
				ini_set( 'session.cookie_secure', '1' );
			}
			// phpcs:enable
		}
		if ( self::on( 'clean_headers' ) && ! headers_sent() ) {
			header_remove( 'X-Powered-By' );
		}
	}

	/**
	 * Whether the request is for the REST API, admin-ajax, the dashboard, cron or XML-RPC (other HTTP
	 * methods are allowed there).
	 *
	 * @return bool
	 */
	private static function is_api_request() {
		if ( isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks which kind of request this is.
			return true;
		}
		$path = self::request_path();
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$rest = trailingslashit( $home ) . rest_get_url_prefix() . '/';
		return 0 === strpos( $path, $rest ) || (bool) preg_match( '#/(wp-admin/|wp-cron\.php|xmlrpc\.php|wp-login\.php)#', $path );
	}

	/**
	 * Path of the request.
	 *
	 * @return string
	 */
	private static function request_path() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return (string) wp_parse_url( $uri, PHP_URL_PATH );
	}

	/**
	 * HTTPS ended at a proxy or CDN in front of the site.
	 *
	 * @return bool
	 */
	private static function forwarded_https() {
		$proto = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) ) : '';
		$ssl   = isset( $_SERVER['HTTP_X_FORWARDED_SSL'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_SSL'] ) ) ) : '';
		$cf    = isset( $_SERVER['HTTP_CF_VISITOR'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_VISITOR'] ) ) ) : '';
		return false !== strpos( $proto, 'https' ) || 'on' === $ssl || false !== strpos( $cf, 'https' );
	}

	/**
	 * Refuse the request (through the firewall, so it shows in its log).
	 *
	 * @param string $rule   Rule.
	 * @param string $detail Detail.
	 */
	private static function refuse( $rule, $detail ) {
		if ( class_exists( 'TRP_Firewall' ) && method_exists( 'TRP_Firewall', 'block' ) ) {
			TRP_Firewall::block( $rule, $detail );
		}
		status_header( 405 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo 'This request method is not allowed.';
		exit;
	}

	/**
	 * Firewall rule names.
	 *
	 * @param array $labels Labels.
	 * @return array
	 */
	public static function labels( $labels ) {
		$labels['http_trace']  = __( 'TRACE request', 'transara-pro' );
		$labels['http_method'] = __( 'HTTP method not allowed', 'transara-pro' );
		return $labels;
	}

	/**
	 * Hooks for the switches that are on (init, priority 20: after the free plugin's hooks).
	 */
	public static function setup() {
		$s = self::settings();

		// WordPress version in file addresses and generator tags.
		if ( 'keep' !== $s['ver_mode'] && ! is_admin() ) {
			add_filter( 'style_loader_src', array( __CLASS__, 'asset_version' ), 98 );
			add_filter( 'script_loader_src', array( __CLASS__, 'asset_version' ), 98 );
		}
		if ( $s['generators'] ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
			add_filter( 'wp_headers', array( __CLASS__, 'drop_generator_header' ) );
			add_action( 'send_headers', array( __CLASS__, 'remove_generator_header' ), 99 );
		}

		// Security headers: Pro replaces the free plugin's basic set when it manages them.
		if ( $s['headers_on'] && class_exists( 'Transara_Hardening' ) ) {
			remove_action( 'send_headers', array( 'Transara_Hardening', 'headers' ) );
			remove_action( 'login_init', array( 'Transara_Hardening', 'headers' ) );
			remove_action( 'admin_init', array( 'Transara_Hardening', 'headers' ) );
		}
		add_action( 'send_headers', array( __CLASS__, 'send_front_headers' ), 20 );
		if ( $s['headers_on'] ) {
			add_action( 'login_init', array( __CLASS__, 'send_login_headers' ) );
			add_action( 'admin_init', array( __CLASS__, 'send_admin_headers' ) );
		}

		// Mixed content.
		if ( $s['mixed_fix'] && 0 === strpos( home_url(), 'https://' ) ) {
			foreach ( array( 'the_content', 'the_excerpt', 'widget_text_content', 'widget_block_content', 'wp_get_custom_css' ) as $hook ) {
				add_filter( $hook, array( __CLASS__, 'https_own_links' ), 999 );
			}
		}

		// Cookies.
		if ( $s['cookie_samesite'] ) {
			add_action( 'set_logged_in_cookie', array( __CLASS__, 'cookie_watch' ), 10, 0 );
			add_filter( 'secure_logged_in_cookie', array( __CLASS__, 'secure_logged_in_cookie' ) );
		}

		// Unused features.
		self::features( $s );

		// Server information in headers.
		if ( $s['clean_headers'] ) {
			add_filter( 'x_redirect_by', '__return_false' );
			add_filter( 'wp_headers', array( __CLASS__, 'drop_pingback_header' ) );
			add_action( 'send_headers', array( __CLASS__, 'remove_powered_by' ), 99 );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}
	}

	/**
	 * Hooks for "Turn off unused features".
	 *
	 * @param array $s Settings.
	 */
	private static function features( $s ) {
		if ( $s['no_oembed'] ) {
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
			add_filter( 'embed_oembed_discover', '__return_false' );
			add_action( 'wp_footer', array( __CLASS__, 'no_embed_script' ), 1 );
		}
		if ( $s['no_feeds'] ) {
			remove_action( 'wp_head', 'feed_links', 2 );
			remove_action( 'wp_head', 'feed_links_extra', 3 );
			foreach ( array( 'do_feed', 'do_feed_rdf', 'do_feed_rss', 'do_feed_rss2', 'do_feed_atom', 'do_feed_rss2_comments', 'do_feed_atom_comments' ) as $hook ) {
				add_action( $hook, array( __CLASS__, 'feed_to_home' ), 1 );
			}
		}
		if ( $s['no_comments'] ) {
			add_filter( 'comments_open', '__return_false', 20 );
			add_filter( 'pings_open', '__return_false', 20 );
			add_filter( 'comments_array', '__return_empty_array', 20 );
			add_filter( 'feed_links_show_comments_feed', '__return_false' );
			add_filter( 'wp_headers', array( __CLASS__, 'drop_pingback_header' ) );
			add_action( 'wp_loaded', array( __CLASS__, 'remove_comment_support' ) );
			add_action( 'admin_menu', array( __CLASS__, 'remove_comment_menu' ), 999 );
			add_action( 'admin_bar_menu', array( __CLASS__, 'remove_comment_bar' ), 999 );
			add_action( 'wp_dashboard_setup', array( __CLASS__, 'remove_comment_widget' ), 999 );
		}
		if ( $s['no_app_passwords'] ) {
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}
		if ( $s['no_head_links'] ) {
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );
			remove_action( 'wp_head', 'wp_shortlink_wp_head' );
			remove_action( 'wp_head', 'rest_output_link_wp_head' );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}
		if ( $s['no_self_ping'] ) {
			add_action( 'pre_ping', array( __CLASS__, 'no_self_ping' ) );
		}
		if ( $s['no_dashicons'] || $s['no_block_css'] ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_styles' ), 100 );
			// Block styles are sometimes added later (blocks found while the page is built).
			add_action( 'wp_print_styles', array( __CLASS__, 'front_styles' ), 100 );
			add_action( 'wp_print_footer_scripts', array( __CLASS__, 'front_styles' ), 1 );
		}
		if ( 'default' !== $s['core_updates'] ) {
			$major = 'all' === $s['core_updates'];
			$minor = 'off' !== $s['core_updates'];
			add_filter( 'allow_major_auto_core_updates', $major ? '__return_true' : '__return_false', 99 );
			add_filter( 'allow_minor_auto_core_updates', $minor ? '__return_true' : '__return_false', 99 );
		}
	}

	/**
	 * Remove or replace the WordPress version in a file address (?ver=6.x).
	 *
	 * @param string $src Address.
	 * @return string
	 */
	public static function asset_version( $src ) {
		if ( ! is_string( $src ) || false === strpos( $src, 'ver=' ) ) {
			return $src;
		}
		$wp    = (string) get_bloginfo( 'version' );
		$query = (string) wp_parse_url( $src, PHP_URL_QUERY );
		wp_parse_str( $query, $args );
		if ( ! isset( $args['ver'] ) || $wp !== (string) $args['ver'] ) {
			return $src;
		}
		if ( 'hash' === self::get( 'ver_mode' ) ) {
			// Still changes after each update, so browsers fetch new files, but reveals nothing.
			return add_query_arg( 'ver', substr( md5( $wp . wp_salt( 'auth' ) ), 0, 8 ), $src );
		}
		return remove_query_arg( 'ver', $src );
	}

	/**
	 * Remove X-Generator from WordPress's headers.
	 *
	 * @param array $headers Headers.
	 * @return array
	 */
	public static function drop_generator_header( $headers ) {
		unset( $headers['X-Generator'] );
		return $headers;
	}

	/**
	 * Remove an X-Generator header set by a plugin.
	 */
	public static function remove_generator_header() {
		if ( ! headers_sent() ) {
			header_remove( 'X-Generator' );
		}
	}

	/**
	 * Remove X-Pingback.
	 *
	 * @param array $headers Headers.
	 * @return array
	 */
	public static function drop_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Remove X-Powered-By (PHP's version).
	 */
	public static function remove_powered_by() {
		if ( ! headers_sent() ) {
			header_remove( 'X-Powered-By' );
		}
	}

	/*
	 * Headers and Content Security Policy.
	 */

	/**
	 * Headers Pro sends.
	 *
	 * @param string $context front, login, admin or cache.
	 * @return string[]
	 */
	public static function header_lines( $context = 'front' ) {
		$s     = self::settings();
		$https = 0 === strpos( home_url(), 'https://' );
		$out   = array();
		if ( $s['headers_on'] ) {
			if ( 'off' !== $s['xfo'] ) {
				// DENY would break the Customizer and page builder previews, which frame the site itself.
				$soft  = ( 'front' !== $context && 'cache' !== $context ) || ( 'front' === $context && self::is_editor_view() );
				$xfo   = ( 'DENY' === $s['xfo'] && $soft ) ? 'SAMEORIGIN' : $s['xfo'];
				$out[] = 'X-Frame-Options: ' . $xfo;
			}
			if ( $s['nosniff'] ) {
				$out[] = 'X-Content-Type-Options: nosniff';
			}
			if ( 'off' !== $s['referrer'] ) {
				$out[] = 'Referrer-Policy: ' . $s['referrer'];
			}
			if ( $s['pp'] ) {
				$out[] = 'Permissions-Policy: ' . implode(
					', ',
					array_map(
						static function ( $f ) {
							return $f . '=()';
						},
						(array) $s['pp']
					)
				);
			}
			// Cross-origin isolation headers can break sign-in pop-ups of plugins in the dashboard.
			if ( 'admin' !== $context ) {
				if ( 'off' !== $s['coop'] ) {
					$out[] = 'Cross-Origin-Opener-Policy: ' . $s['coop'];
				}
				if ( 'off' !== $s['corp'] ) {
					$out[] = 'Cross-Origin-Resource-Policy: ' . $s['corp'];
				}
			}
			if ( $s['hsts'] && $https ) {
				$out[] = 'Strict-Transport-Security: max-age=' . (int) $s['hsts_age'] . ( $s['hsts_sub'] ? '; includeSubDomains' : '' ) . ( $s['hsts_preload'] && $s['hsts_sub'] && (int) $s['hsts_age'] >= 31536000 ? '; preload' : '' );
			}
		}
		if ( 'front' === $context || 'cache' === $context ) {
			$csp = self::csp_line( 'cache' === $context );
			if ( '' !== $csp ) {
				$out[] = $csp;
			}
			if ( $s['csp_upgrade'] && $https && ! ( $s['csp_on'] && 'enforce' === $s['csp_mode'] ) ) {
				$out[] = 'Content-Security-Policy: upgrade-insecure-requests';
			}
		}
		return $out;
	}

	/**
	 * A logged-in editor, the Customizer or a page builder preview.
	 *
	 * @return bool
	 */
	private static function is_editor_view() {
		return ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) || ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() && current_user_can( 'edit_posts' ) );
	}

	/**
	 * Send header lines.
	 *
	 * @param string[] $lines Lines.
	 */
	private static function send( $lines ) {
		if ( headers_sent() ) {
			return;
		}
		foreach ( $lines as $line ) {
			if ( 0 === strpos( $line, 'Strict-Transport-Security' ) && ! is_ssl() ) {
				continue;
			}
			header( $line );
		}
	}

	/**
	 * Headers on the front end.
	 */
	public static function send_front_headers() {
		if ( ! is_admin() ) {
			self::send( self::header_lines( 'front' ) );
		}
	}

	/**
	 * Headers on the login page.
	 */
	public static function send_login_headers() {
		self::send( self::header_lines( 'login' ) );
	}

	/**
	 * Headers in the dashboard.
	 */
	public static function send_admin_headers() {
		if ( ! wp_doing_ajax() ) {
			self::send( self::header_lines( 'admin' ) );
		}
	}

	/**
	 * Cached pages are sent by Transara's drop-in before WordPress loads, with the headers in its
	 * settings. Pro replaces the free plugin's basic headers there and adds its own (and the CSP).
	 *
	 * @param array $config Cache settings.
	 * @return array
	 */
	public static function cache_headers( $config ) {
		$lines = isset( $config['headers'] ) ? (array) $config['headers'] : array();
		if ( self::on( 'headers_on' ) ) {
			$managed = array( 'x-frame-options', 'x-content-type-options', 'referrer-policy', 'permissions-policy', 'strict-transport-security', 'cross-origin-opener-policy', 'cross-origin-resource-policy' );
			$lines   = array_values(
				array_filter(
					$lines,
					static function ( $line ) use ( $managed ) {
						return ! in_array( strtolower( trim( strtok( (string) $line, ':' ) ) ), $managed, true );
					}
				)
			);
		}
		$lines = array_merge( $lines, self::header_lines( 'cache' ) );
		if ( self::on( 'clean_headers' ) ) {
			// An empty header removes it (X-Powered-By is added by PHP itself).
			$lines[] = 'X-Powered-By:';
		}
		$config['headers'] = array_values( array_unique( $lines ) );
		return $config;
	}

	/**
	 * After Pro settings change, or new salts, rewrite the page cache drop-in on the next screen.
	 */
	public static function refresh_dropin() {
		if ( get_option( 'trp_hardening_dropin' ) && current_user_can( Transara_Admin::cap() ) ) {
			delete_option( 'trp_hardening_dropin' );
			self::rewrite_dropin();
		}
	}

	/**
	 * Rewrite the page cache drop-in (it holds the headers for cached pages) and clear the cache.
	 */
	private static function rewrite_dropin() {
		if ( class_exists( 'Transara_Cache' ) ) {
			Transara_Cache::install();
			Transara_Cache::purge_all_quietly();
		}
	}

	/**
	 * The CSP header line ('' when off or for editors).
	 *
	 * @param bool $cached For cached pages (no user).
	 * @return string
	 */
	public static function csp_line( $cached = false ) {
		$s = self::settings();
		if ( ! $s['csp_on'] || ( ! $cached && self::is_editor_view() ) ) {
			return '';
		}
		return ( 'enforce' === $s['csp_mode'] ? 'Content-Security-Policy: ' : 'Content-Security-Policy-Report-Only: ' ) . self::csp_policy();
	}

	/**
	 * Hosts per directive (own lists and presets).
	 *
	 * @return array
	 */
	public static function csp_sources() {
		$s     = self::settings();
		$hosts = is_array( $s['csp_hosts'] ) ? $s['csp_hosts'] : array();
		$out   = array();
		foreach ( array_keys( self::directives() ) as $key ) {
			$out[ $key ] = isset( $hosts[ $key ] ) ? (array) $hosts[ $key ] : array();
		}
		$presets = self::presets();
		foreach ( (array) $s['csp_presets'] as $p ) {
			if ( isset( $presets[ $p ] ) ) {
				foreach ( $presets[ $p ][1] as $key => $list ) {
					$out[ $key ] = array_merge( $out[ $key ], $list );
				}
			}
		}
		return array_map( 'array_unique', $out );
	}

	/**
	 * The policy.
	 *
	 * @return string
	 */
	public static function csp_policy() {
		$s   = self::settings();
		$src = self::csp_sources();
		$dir = array(
			'default-src' => array( "'self'" ),
			'script-src'  => array_merge( array( "'self'" ), $s['csp_inline_script'] ? array( "'unsafe-inline'" ) : array(), $s['csp_eval'] ? array( "'unsafe-eval'" ) : array(), $src['script'] ),
			'style-src'   => array_merge( array( "'self'" ), $s['csp_inline_style'] ? array( "'unsafe-inline'" ) : array(), $src['style'] ),
			'img-src'     => array_merge( array( "'self'", 'data:' ), $s['csp_img_any'] ? array( 'https:' ) : $src['img'] ),
			'font-src'    => array_merge( array( "'self'", 'data:' ), $src['font'] ),
			'connect-src' => array_merge( array( "'self'" ), $src['connect'] ),
			'frame-src'   => array_merge( array( "'self'" ), $src['frame'] ),
			'media-src'   => array_merge( array( "'self'", 'blob:' ), $src['media'] ),
			'worker-src'  => array( "'self'", 'blob:' ),
			'object-src'  => array( "'none'" ),
			'base-uri'    => array( "'self'" ),
			'form-action' => array_merge( array( "'self'" ), $src['form'] ),
		);
		$xfo = self::frame_option();
		if ( 'DENY' === $xfo ) {
			$dir['frame-ancestors'] = array( "'none'" );
		} elseif ( 'SAMEORIGIN' === $xfo ) {
			$dir['frame-ancestors'] = array( "'self'" );
		}
		$parts = array();
		foreach ( $dir as $name => $list ) {
			$parts[] = $name . ' ' . implode( ' ', array_unique( $list ) );
		}
		if ( $s['csp_upgrade'] && 'enforce' === $s['csp_mode'] && 0 === strpos( home_url(), 'https://' ) ) {
			$parts[] = 'upgrade-insecure-requests';
		}
		$parts[] = 'report-uri ' . esc_url_raw( rest_url( 'trp/v1/csp-report' ) );
		return implode( '; ', $parts );
	}

	/**
	 * The X-Frame-Options value in use (Pro's setting, or the free plugin's basic headers).
	 *
	 * @return string SAMEORIGIN, DENY or off.
	 */
	private static function frame_option() {
		if ( self::on( 'headers_on' ) ) {
			return (string) self::get( 'xfo' );
		}
		return class_exists( 'Transara_Settings' ) && Transara_Settings::on( 'headers_basic' ) ? 'SAMEORIGIN' : 'off';
	}

	/*
	 * Page changes.
	 */

	/**
	 * Page HTML (transara_buffer, priority 95): own links to HTTPS, and no generator tags.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function buffer( $html ) {
		if ( self::on( 'mixed_fix' ) && 0 === strpos( home_url(), 'https://' ) ) {
			$html = self::https_own_links( $html );
		}
		if ( self::on( 'generators' ) ) {
			$html = (string) preg_replace( '#<meta\s+name=["\']generator["\'][^>]*>\s*#i', '', $html );
		}
		return $html;
	}

	/**
	 * http://your-site → https://your-site.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function https_own_links( $text ) {
		if ( ! is_string( $text ) || '' === $text ) {
			return $text;
		}
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( '' === $host ) {
			return $text;
		}
		$hosts = array_unique( array( $host, 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : 'www.' . $host ) );
		foreach ( $hosts as $h ) {
			$text = str_ireplace( array( 'http://' . $h, 'http:\/\/' . $h ), array( 'https://' . $h, 'https:\/\/' . $h ), $text );
		}
		return $text;
	}

	/**
	 * Remove jQuery Migrate from jQuery's dependencies (front end).
	 *
	 * @param WP_Scripts $scripts Scripts.
	 */
	public static function no_jquery_migrate( $scripts ) {
		if ( ! is_admin() && isset( $scripts->registered['jquery'] ) && is_array( $scripts->registered['jquery']->deps ) ) {
			$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) ) );
		}
	}

	/**
	 * Dequeue the embed script.
	 */
	public static function no_embed_script() {
		wp_dequeue_script( 'wp-embed' );
	}

	/**
	 * Feeds go to the home page.
	 */
	public static function feed_to_home() {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	/**
	 * No comment support for any post type.
	 */
	public static function remove_comment_support() {
		foreach ( get_post_types() as $type ) {
			if ( post_type_supports( $type, 'comments' ) ) {
				remove_post_type_support( $type, 'comments' );
				remove_post_type_support( $type, 'trackbacks' );
			}
		}
	}

	/**
	 * No Comments menu.
	 */
	public static function remove_comment_menu() {
		remove_menu_page( 'edit-comments.php' );
	}

	/**
	 * No comments in the admin bar.
	 *
	 * @param WP_Admin_Bar $bar Bar.
	 */
	public static function remove_comment_bar( $bar ) {
		$bar->remove_node( 'comments' );
	}

	/**
	 * No recent comments box on the dashboard.
	 */
	public static function remove_comment_widget() {
		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}

	/**
	 * No pingbacks to the site's own posts.
	 *
	 * @param array $links Links (by reference).
	 */
	public static function no_self_ping( &$links ) {
		$home = home_url();
		foreach ( $links as $i => $link ) {
			if ( 0 === strpos( (string) $link, $home ) ) {
				unset( $links[ $i ] );
			}
		}
	}

	/**
	 * Dashicons for visitors, block styles on classic themes.
	 */
	public static function front_styles() {
		if ( self::on( 'no_dashicons' ) && ! is_user_logged_in() && ! is_admin_bar_showing() ) {
			wp_dequeue_style( 'dashicons' );
		}
		if ( self::on( 'no_block_css' ) && function_exists( 'wp_is_block_theme' ) && ! wp_is_block_theme() ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_style( 'classic-theme-styles' );
		}
	}

	/**
	 * Delete readme.html and license.txt again after a WordPress update (when that switch is on).
	 */
	public static function after_core_update() {
		if ( self::on( 'readme_auto' ) ) {
			foreach ( array( 'readme.html', 'license.txt' ) as $file ) {
				if ( is_file( ABSPATH . $file ) ) {
					wp_delete_file( ABSPATH . $file );
				}
			}
		}
	}

	/*
	 * Cookies.
	 */

	/**
	 * Login cookies are about to be set: add SameSite=Lax to them when headers are sent.
	 * PHP keeps one such callback, so it is only registered on requests that log someone in.
	 */
	public static function cookie_watch() {
		if ( ! headers_sent() && function_exists( 'header_register_callback' ) ) {
			header_register_callback( array( __CLASS__, 'samesite_headers' ) );
		}
	}

	/**
	 * Rewrite Set-Cookie lines of WordPress's cookies with SameSite=Lax (others are kept as they are).
	 */
	public static function samesite_headers() {
		$lines   = array();
		$changed = false;
		foreach ( headers_list() as $header ) {
			if ( 0 !== stripos( $header, 'Set-Cookie:' ) ) {
				continue;
			}
			$value = trim( substr( $header, 11 ) );
			$name  = (string) strtok( $value, '=' );
			if ( preg_match( '/^(wordpress_|wp-settings-)/', $name ) && false === stripos( $value, 'samesite=' ) ) {
				$value  .= '; SameSite=Lax';
				$changed = true;
			}
			$lines[] = 'Set-Cookie: ' . $value;
		}
		if ( ! $changed ) {
			return;
		}
		header_remove( 'Set-Cookie' );
		foreach ( $lines as $line ) {
			header( $line, false );
		}
	}

	/**
	 * The logged-in cookie is Secure on HTTPS sites.
	 *
	 * @param bool $secure Secure.
	 * @return bool
	 */
	public static function secure_logged_in_cookie( $secure ) {
		return $secure || ( is_ssl() && 0 === strpos( home_url(), 'https://' ) );
	}

	/*
	 * Files: backups, wp-config.php and .htaccess.
	 */

	/**
	 * Direct file access.
	 *
	 * @return WP_Filesystem_Direct
	 */
	private static function fs() {
		if ( class_exists( 'Transara_Cache' ) ) {
			return Transara_Cache::fs();
		}
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		return new WP_Filesystem_Direct( null );
	}

	/**
	 * The protected folder for backups (random name, no web access, PHP files that exit at once).
	 *
	 * @return string '' when it can't be made.
	 */
	public static function safe_dir() {
		$name = (string) get_option( self::DIR );
		if ( ! preg_match( '/^[a-z0-9]{16}$/', $name ) ) {
			$name = strtolower( wp_generate_password( 16, false ) );
			update_option( self::DIR, $name, false );
		}
		$dir = WP_CONTENT_DIR . '/trp-safe-' . $name;
		$fs  = self::fs();
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		if ( ! is_file( $dir . '/index.php' ) ) {
			$fs->put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n", 0644 );
		}
		if ( ! is_file( $dir . '/.htaccess' ) ) {
			$fs->put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n", 0644 );
		}
		if ( ! is_file( $dir . '/web.config' ) ) {
			$fs->put_contents( $dir . '/web.config', "<?xml version=\"1.0\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n", 0644 );
		}
		return $dir;
	}

	/**
	 * Back up a file into the protected folder.
	 *
	 * @param string $path  File.
	 * @param string $label What it is.
	 * @param string $kind  copy (the file stays) or moved (the file is removed after this).
	 * @return string Backup id, '' on failure.
	 */
	public static function backup( $path, $label, $kind = 'copy' ) {
		$dir = self::safe_dir();
		$fs  = self::fs();
		if ( '' === $dir || ! is_file( $path ) || ! is_readable( $path ) ) {
			return '';
		}
		$content = $fs->get_contents( $path );
		if ( false === $content ) {
			return '';
		}
		$id   = gmdate( 'YmdHis' ) . '-' . strtolower( wp_generate_password( 6, false ) );
		$file = sanitize_file_name( basename( $path ) ) . '-' . $id . '.php';
		// The copy starts with exit, so even if someone reached it, nothing would be shown.
		if ( ! $fs->put_contents( $dir . '/' . $file, "<?php exit; ?>\n" . $content, 0600 ) ) {
			return '';
		}
		$list   = self::backups();
		$list[] = array(
			'id'    => $id,
			'path'  => $path,
			'label' => $label,
			'time'  => time(),
			'file'  => $file,
			'perms' => fileperms( $path ) & 0777,
			'kind'  => $kind,
		);
		// Keep the 30 newest.
		while ( count( $list ) > 30 ) {
			$old = array_shift( $list );
			wp_delete_file( $dir . '/' . $old['file'] );
		}
		update_option( self::BACKUPS, $list, false );
		return $id;
	}

	/**
	 * Backups, oldest first.
	 *
	 * @return array
	 */
	public static function backups() {
		$list = get_option( self::BACKUPS, array() );
		return is_array( $list ) ? array_values( $list ) : array();
	}

	/**
	 * Put a backup back (the current file is backed up first).
	 *
	 * @param string $id Backup id.
	 * @return true|string Error.
	 */
	public static function restore( $id ) {
		$fs = self::fs();
		foreach ( self::backups() as $b ) {
			if ( $b['id'] !== $id ) {
				continue;
			}
			$stored = self::safe_dir() . '/' . $b['file'];
			$data   = is_file( $stored ) ? (string) $fs->get_contents( $stored ) : '';
			$prefix = "<?php exit; ?>\n";
			if ( 0 !== strpos( $data, $prefix ) ) {
				return __( 'The backup file is missing.', 'transara-pro' );
			}
			$data = substr( $data, strlen( $prefix ) );
			if ( preg_match( '/\.php$/', $b['path'] ) && ! self::valid_php( $data ) ) {
				return __( 'The backup is not valid PHP, so it was not restored.', 'transara-pro' );
			}
			if ( is_file( $b['path'] ) ) {
				self::backup( $b['path'], $b['label'] . ' ' . __( '(before restore)', 'transara-pro' ) );
			}
			if ( ! $fs->put_contents( $b['path'], $data, $b['perms'] ? (int) $b['perms'] : 0644 ) ) {
				return __( 'The file could not be written. Check its permissions.', 'transara-pro' );
			}
			return true;
		}
		return __( 'Backup not found.', 'transara-pro' );
	}

	/**
	 * Move a file away: back it up, then delete it (it can be restored from the backups list).
	 *
	 * @param string $path  File.
	 * @param string $label What it is.
	 * @return bool
	 */
	public static function move_away( $path, $label ) {
		if ( ! is_file( $path ) || '' === self::backup( $path, $label, 'moved' ) ) {
			return false;
		}
		return self::fs()->delete( $path );
	}

	/**
	 * Whether code is valid PHP (parsed with the tokenizer; nothing is run).
	 *
	 * @param string $code Code.
	 * @return bool
	 */
	public static function valid_php( $code ) {
		if ( 0 !== strpos( ltrim( (string) $code ), '<?php' ) || ! function_exists( 'token_get_all' ) ) {
			return false;
		}
		try {
			token_get_all( (string) $code, TOKEN_PARSE );
		} catch ( \Throwable $e ) {
			return false;
		}
		return true;
	}

	/**
	 * Path of wp-config.php ('' when not found).
	 *
	 * @return string
	 */
	public static function config_path() {
		if ( is_file( ABSPATH . 'wp-config.php' ) ) {
			return ABSPATH . 'wp-config.php';
		}
		if ( is_file( dirname( ABSPATH ) . '/wp-config.php' ) && ! is_file( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
			return dirname( ABSPATH ) . '/wp-config.php';
		}
		return '';
	}

	/**
	 * Next token that is not white space or a comment.
	 *
	 * @param array $tokens Tokens.
	 * @param int   $i      Start.
	 * @return int|null
	 */
	private static function next_token( $tokens, $i ) {
		$n = count( $tokens );
		for ( ; $i < $n; $i++ ) {
			if ( is_array( $tokens[ $i ] ) && in_array( $tokens[ $i ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				continue;
			}
			return $i;
		}
		return null;
	}

	/**
	 * Where define( 'NAME', … ); is in some PHP code.
	 *
	 * @param string $code Code.
	 * @param string $name Constant.
	 * @return array|null [ start, end ] byte offsets.
	 */
	public static function find_define( $code, $name ) {
		$tokens = token_get_all( $code );
		$offs   = array();
		$pos    = 0;
		foreach ( $tokens as $i => $t ) {
			$offs[ $i ] = $pos;
			$pos       += strlen( is_array( $t ) ? $t[1] : $t );
		}
		$n = count( $tokens );
		for ( $i = 0; $i < $n; $i++ ) {
			$t = $tokens[ $i ];
			if ( ! is_array( $t ) || T_STRING !== $t[0] || 'define' !== strtolower( $t[1] ) ) {
				continue;
			}
			$open = self::next_token( $tokens, $i + 1 );
			if ( null === $open || '(' !== $tokens[ $open ] ) {
				continue;
			}
			$str = self::next_token( $tokens, $open + 1 );
			if ( null === $str || ! is_array( $tokens[ $str ] ) || T_CONSTANT_ENCAPSED_STRING !== $tokens[ $str ][0] || substr( $tokens[ $str ][1], 1, -1 ) !== $name ) {
				continue;
			}
			$depth = 0;
			$close = null;
			for ( $m = $open; $m < $n; $m++ ) {
				if ( '(' === $tokens[ $m ] ) {
					++$depth;
				} elseif ( ')' === $tokens[ $m ] ) {
					--$depth;
					if ( 0 === $depth ) {
						$close = $m;
						break;
					}
				}
			}
			if ( null === $close ) {
				return null;
			}
			$semi = self::next_token( $tokens, $close + 1 );
			$end  = ( null !== $semi && ';' === $tokens[ $semi ] ) ? $offs[ $semi ] + 1 : $offs[ $close ] + 1;
			return array( $offs[ $i ], $end );
		}
		return null;
	}

	/**
	 * Whether wp-config.php itself defines a constant.
	 *
	 * @param string $name Constant.
	 * @return bool
	 */
	public static function config_has( $name ) {
		$path = self::config_path();
		if ( '' === $path || ! is_readable( $path ) ) {
			return false;
		}
		return null !== self::find_define( (string) self::fs()->get_contents( $path ), $name );
	}

	/**
	 * Set constants in wp-config.php: existing define() lines are replaced in place, new ones go above
	 * "That's all, stop editing".
	 *
	 * @param array $values Name => value (string, int or bool).
	 * @return true|string Error.
	 */
	public static function config_set( $values ) {
		return self::config_edit(
			static function ( $code ) use ( $values ) {
				$eol = false !== strpos( $code, "\r\n" ) ? "\r\n" : "\n";
				$add = array();
				foreach ( $values as $name => $value ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Writes a PHP value.
					$line = "define( '" . $name . "', " . var_export( $value, true ) . ' );';
					$span = self::find_define( $code, $name );
					if ( $span ) {
						$code = substr( $code, 0, $span[0] ) . $line . substr( $code, $span[1] );
					} elseif ( defined( $name ) ) {
						/* translators: %s: constant name */
						return sprintf( __( '%s is set outside wp-config.php (by your host or another file), so Transara can\'t change it.', 'transara-pro' ), $name );
					} else {
						$add[] = $line;
					}
				}
				if ( ! $add ) {
					return $code;
				}
				$block = '/* Added by Transara Pro (Hardening). */' . $eol . implode( $eol, $add ) . $eol . $eol;
				foreach ( array( '#^[^\n]*stop editing[^\n]*$#mi', '#^[^\n]*require_once[^\n]*wp-settings\.php[^\n]*$#mi', '#^[^\n]*if\s*\(\s*!\s*defined\s*\(\s*[\'"]ABSPATH[\'"][^\n]*$#mi' ) as $anchor ) {
					if ( preg_match( $anchor, $code, $m, PREG_OFFSET_CAPTURE ) ) {
						return substr( $code, 0, $m[0][1] ) . $block . substr( $code, $m[0][1] );
					}
				}
				return __( 'Transara could not find where to add the setting in wp-config.php.', 'transara-pro' );
			}
		);
	}

	/**
	 * Remove define() lines from wp-config.php.
	 *
	 * @param string[] $names Constants.
	 * @return true|string Error.
	 */
	public static function config_remove( $names ) {
		return self::config_edit(
			static function ( $code ) use ( $names ) {
				foreach ( $names as $name ) {
					$span = self::find_define( $code, $name );
					if ( ! $span ) {
						continue;
					}
					list( $a, $b ) = $span;
					$line_start    = strrpos( substr( $code, 0, $a ), "\n" );
					$line_start    = false === $line_start ? 0 : $line_start + 1;
					if ( '' === trim( substr( $code, $line_start, $a - $line_start ) ) && preg_match( '/^[ \t]*\r?\n/', substr( $code, $b ), $m ) ) {
						$a  = $line_start;
						$b += strlen( $m[0] );
					}
					$code = substr( $code, 0, $a ) . substr( $code, $b );
				}
				return str_replace( array( "/* Added by Transara Pro (Hardening). */\r\n\r\n", "/* Added by Transara Pro (Hardening). */\n\n" ), '', $code );
			}
		);
	}

	/**
	 * Change wp-config.php safely: back it up, check the new code for syntax errors, write it, read it
	 * back, check the site still answers, and put the backup back on any problem.
	 *
	 * @param callable $change Gets the code, returns new code or an error (a string not starting with "<?php").
	 * @return true|string Error.
	 */
	private static function config_edit( $change ) {
		$path = self::config_path();
		$fs   = self::fs();
		if ( '' === $path ) {
			return __( 'wp-config.php was not found.', 'transara-pro' );
		}
		if ( ! wp_is_writable( $path ) ) {
			return __( 'wp-config.php can\'t be changed by WordPress (it is read-only). Ask your host, or add the line yourself.', 'transara-pro' );
		}
		$old = (string) $fs->get_contents( $path );
		if ( ! self::valid_php( $old ) ) {
			return __( 'wp-config.php could not be read safely, so it was not changed.', 'transara-pro' );
		}
		$new = call_user_func( $change, $old );
		if ( ! is_string( $new ) ) {
			return __( 'Nothing was changed.', 'transara-pro' );
		}
		if ( 0 !== strpos( ltrim( $new ), '<?php' ) ) {
			return $new; // An error message.
		}
		if ( $new === $old ) {
			return true;
		}
		if ( ! self::valid_php( $new ) || ( false !== strpos( $old, 'wp-settings.php' ) && false === strpos( $new, 'wp-settings.php' ) ) ) {
			return __( 'The change would have broken wp-config.php, so it was not saved.', 'transara-pro' );
		}
		$perms = fileperms( $path ) & 0777;
		if ( '' === self::backup( $path, 'wp-config.php' ) ) {
			return __( 'wp-config.php could not be backed up, so it was not changed.', 'transara-pro' );
		}
		if ( ! $fs->put_contents( $path, $new, $perms ) || (string) $fs->get_contents( $path ) !== $new ) {
			$fs->put_contents( $path, $old, $perms );
			return __( 'wp-config.php could not be written. The old file was put back.', 'transara-pro' );
		}
		if ( function_exists( 'opcache_invalidate' ) ) {
			opcache_invalidate( $path, true );
		}
		$code = self::probe_status( home_url( '/' ) );
		if ( $code >= 500 ) {
			$fs->put_contents( $path, $old, $perms );
			if ( function_exists( 'opcache_invalidate' ) ) {
				opcache_invalidate( $path, true );
			}
			return __( 'The site stopped working after the change, so the old wp-config.php was put back.', 'transara-pro' );
		}
		return true;
	}

	/**
	 * Status code of a quick request to the site (0 when it can't be reached).
	 *
	 * @param string $url Address.
	 * @return int
	 */
	private static function probe_status( $url ) {
		$res = self::request( add_query_arg( 'trp-check', wp_rand( 1000, 99999 ), $url ), array( 'timeout' => 8 ) );
		return is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	}

	/**
	 * Whether the server reads .htaccess.
	 *
	 * @return bool
	 */
	public static function apache() {
		if ( class_exists( 'Transara_Server_Rules' ) ) {
			return Transara_Server_Rules::apache();
		}
		global $is_apache;
		return (bool) $is_apache;
	}

	/**
	 * Path of the root .htaccess.
	 *
	 * @return string
	 */
	private static function htaccess_path() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		return get_home_path() . '.htaccess';
	}

	/**
	 * WordPress's folder below the site root ('' or 'wp/'), for rewrite rules.
	 *
	 * @return string
	 */
	private static function core_prefix() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$home = wp_normalize_path( get_home_path() );
		$abs  = wp_normalize_path( ABSPATH );
		$rel  = 0 === strpos( $abs, $home ) ? ltrim( substr( $abs, strlen( $home ) ), '/' ) : '';
		return '' === $rel ? '' : preg_quote( trailingslashit( $rel ), '#' );
	}

	/**
	 * Apache / LiteSpeed rules of the "Transara Pro" block. They go at the top of .htaccess, before
	 * WordPress's own rules, so they apply to every request.
	 *
	 * @return string[]
	 */
	public static function rules() {
		$s       = self::settings();
		$core    = self::core_prefix();
		$deny    = array( "\t<IfModule mod_authz_core.c>", "\t\tRequire all denied", "\t</IfModule>", "\t<IfModule !mod_authz_core.c>", "\t\tOrder allow,deny", "\t\tDeny from all", "\t</IfModule>" );
		$rewrite = array(
			'# Refuse TRACE and TRACK requests.',
			'RewriteCond %{REQUEST_METHOD} ^(TRACE|TRACK)$ [NC]',
			'RewriteRule .* - [F,L]',
		);
		if ( $s['https_redirect'] && 0 === strpos( home_url(), 'https://' ) ) {
			$rewrite[] = '# Send visitors from http:// to https://.';
			$rewrite[] = 'RewriteCond %{HTTPS} !=on';
			$rewrite[] = 'RewriteCond %{HTTP:X-Forwarded-Proto} !https [NC]';
			$rewrite[] = 'RewriteCond %{HTTP:X-Forwarded-SSL} !on [NC]';
			$rewrite[] = 'RewriteCond %{HTTP:CF-Visitor} !https [NC]';
			$rewrite[] = 'RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]';
		}
		if ( $s['methods'] ) {
			$rewrite[] = '# Other HTTP methods only for the REST API and the dashboard.';
			$rewrite[] = 'RewriteCond %{REQUEST_METHOD} ^(PUT|DELETE|PATCH|OPTIONS)$ [NC]';
			$rewrite[] = 'RewriteCond %{REQUEST_URI} !(/' . preg_quote( rest_get_url_prefix(), '#' ) . '/|/wp-admin/|xmlrpc\.php|wp-cron\.php) [NC]';
			$rewrite[] = 'RewriteCond %{QUERY_STRING} !rest_route= [NC]';
			$rewrite[] = 'RewriteRule .* - [F,L]';
		}
		if ( $s['internals_rules'] && ! is_multisite() ) {
			$rewrite[] = '# No direct access to WordPress\'s internal PHP files.';
			$rewrite[] = 'RewriteRule ^' . $core . 'wp-admin/includes/ - [F,L]';
			$rewrite[] = 'RewriteRule ^' . $core . 'wp-admin/install\.php$ - [F,L]';
			$rewrite[] = 'RewriteRule ^' . $core . 'wp-includes/[^/]+\.php$ - [F,L]';
			$rewrite[] = 'RewriteRule ^' . $core . 'wp-includes/js/tinymce/langs/.+\.php - [F,L]';
			$rewrite[] = 'RewriteRule ^' . $core . 'wp-includes/theme-compat/ - [F,L]';
		}
		if ( $s['sensitive_rules'] ) {
			$rewrite[] = '# No access to version control folders.';
			$rewrite[] = 'RewriteRule (^|/)\.(git|svn|hg)(/|$) - [F,L]';
		}
		$out = array_merge( array( '<IfModule mod_rewrite.c>', 'RewriteEngine On' ), $rewrite, array( '</IfModule>' ) );
		if ( $s['sensitive_rules'] ) {
			$out[] = '# Sensitive files: settings, logs, database dumps, backups and package lists.';
			$out[] = '<FilesMatch "^(\.env.*|composer\.(json|lock)|package(-lock)?\.json|yarn\.lock|\.user\.ini|php\.ini|error_log|debug\.log|wp-config\.php\..+|.*\.(sql|sql\.gz|log|bak|old|orig|save|swp|dist)|.*~)$">';
			$out   = array_merge( $out, $deny );
			$out[] = '</FilesMatch>';
			if ( class_exists( 'Transara_Settings' ) && Transara_Settings::on( 'trp_disable_xmlrpc' ) ) {
				$out[] = '# XML-RPC is turned off.';
				$out[] = '<Files xmlrpc.php>';
				$out   = array_merge( $out, $deny );
				$out[] = '</Files>';
			}
		}
		if ( $s['clean_headers'] ) {
			$out[] = '# Don\'t tell visitors which PHP version runs the site.';
			$out[] = '<IfModule mod_headers.c>';
			$out[] = "\tHeader always unset X-Powered-By";
			$out[] = "\tHeader unset X-Powered-By";
			$out[] = '</IfModule>';
		}
		/**
		 * Lines of Transara Pro's .htaccess block.
		 *
		 * @param string[] $out Lines.
		 */
		return (array) apply_filters( 'trp_hardening_htaccess', $out );
	}

	/**
	 * .htaccess with the Transara Pro block put at the top (or removed).
	 *
	 * @param string   $text  Current .htaccess.
	 * @param string[] $lines Lines ([] removes the block).
	 * @return string
	 */
	public static function with_block( $text, $lines ) {
		$text = (string) preg_replace( '/^# BEGIN ' . preg_quote( self::MARKER, '/' ) . '\R.*?^# END ' . preg_quote( self::MARKER, '/' ) . '\R*/sm', '', (string) $text );
		if ( ! $lines ) {
			return $text;
		}
		$block = '# BEGIN ' . self::MARKER . "\n# Written by Transara Pro (Transara > Hardening). Turn the options off there to remove these rules.\n" . implode( "\n", $lines ) . "\n# END " . self::MARKER . "\n\n";
		return $block . ltrim( $text, "\r\n" );
	}

	/**
	 * Write the Transara Pro block to .htaccess: a backup first, and the old file is put back when
	 * the site stops answering.
	 *
	 * @param bool $remove Remove the block.
	 * @return true|string Error ('' when the server doesn't read .htaccess).
	 */
	public static function write_rules( $remove = false ) {
		if ( ! self::apache() ) {
			return '';
		}
		$path = self::htaccess_path();
		$fs   = self::fs();
		$old  = is_file( $path ) ? (string) $fs->get_contents( $path ) : '';
		$new  = self::with_block( $old, $remove ? array() : self::rules() );
		if ( $new === $old ) {
			return true;
		}
		if ( ( is_file( $path ) && ! wp_is_writable( $path ) ) || ( ! is_file( $path ) && ! wp_is_writable( dirname( $path ) ) ) ) {
			return __( '.htaccess can\'t be changed by WordPress. Add the rules shown on this screen yourself.', 'transara-pro' );
		}
		if ( is_file( $path ) && '' === self::backup( $path, '.htaccess' ) ) {
			return __( '.htaccess could not be backed up, so it was not changed.', 'transara-pro' );
		}
		$perms = is_file( $path ) ? fileperms( $path ) & 0777 : 0644;
		if ( ! $fs->put_contents( $path, $new, $perms ) ) {
			return __( '.htaccess could not be written.', 'transara-pro' );
		}
		if ( ! $remove && self::probe_status( home_url( '/' ) ) >= 500 ) {
			$fs->put_contents( $path, $old, $perms );
			return __( 'The server could not read the new rules (error 500), so the old .htaccess was put back. Your host may not allow some of them.', 'transara-pro' );
		}
		return true;
	}

	/**
	 * The same protection for Nginx (to give to the host).
	 *
	 * @return string
	 */
	public static function nginx() {
		$s   = self::settings();
		$out = "# Transara Pro – hardening. Add inside your site's server { } block, then reload Nginx.\n\n";
		$out .= "# Refuse TRACE and TRACK requests.\nif (\$request_method ~ ^(TRACE|TRACK)\$) { return 405; }\n\n";
		$out .= "# No PHP in the uploads folder.\nlocation ~* ^/wp-content/uploads/.*\\.(php[0-9]?|phtml|phar|phps)\$ { deny all; }\n\n";
		$out .= "# No direct access to WordPress's internal PHP files.\nlocation ~* ^/wp-admin/includes/ { deny all; }\nlocation = /wp-admin/install.php { deny all; }\nlocation ~* ^/wp-includes/[^/]+\\.php\$ { deny all; }\nlocation ~* ^/wp-includes/js/tinymce/langs/.+\\.php\$ { deny all; }\nlocation ~* ^/wp-includes/theme-compat/ { deny all; }\n\n";
		$out .= "# Sensitive files and folders.\nlocation ~ /\\.(git|svn|hg|env) { deny all; }\nlocation ~* (^|/)(wp-config\\.php\\..+|composer\\.(json|lock)|package(-lock)?\\.json|yarn\\.lock|\\.user\\.ini|php\\.ini|error_log|debug\\.log)\$ { deny all; }\nlocation ~* \\.(sql|log|bak|old|orig|save|swp|dist)\$ { deny all; }\n";
		if ( class_exists( 'Transara_Settings' ) && Transara_Settings::on( 'trp_disable_xmlrpc' ) ) {
			$out .= "location = /xmlrpc.php { deny all; }\n";
		}
		$out .= "\n# Hide version numbers.\nserver_tokens off;\nfastcgi_hide_header X-Powered-By;\n";
		if ( $s['https_redirect'] ) {
			$out .= "\n# HTTPS: in the server block that listens on port 80 instead:\n# return 301 https://\$host\$request_uri;\n";
		}
		$out .= "\n# Security headers and the Content Security Policy are sent by WordPress (and by Transara's page cache), so Nginx needs no lines for them.\n";
		return $out;
	}

	/*
	 * Tests through the site's own address (loopback).
	 */

	/**
	 * A request to the site itself.
	 *
	 * @param string $url  Address.
	 * @param array  $args Arguments.
	 * @return array|WP_Error
	 */
	private static function request( $url, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'timeout'     => 10,
				'redirection' => 0,
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter for requests to the own site.
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'user-agent'  => 'Mozilla/5.0 (compatible; Transara hardening check)',
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		return wp_remote_request( $url, $args );
	}

	/**
	 * Results of the last tests.
	 *
	 * @return array time, tests => key => [ status, detail, extra ].
	 */
	public static function results() {
		$r = get_option( self::RESULTS, array() );
		return is_array( $r ) && isset( $r['tests'] ) ? $r : array(
			'time'  => 0,
			'tests' => array(),
		);
	}

	/**
	 * Save some test results.
	 *
	 * @param array $tests key => result.
	 */
	private static function store( $tests ) {
		$r          = self::results();
		$r['tests'] = array_merge( $r['tests'], $tests );
		$r['time']  = time();
		update_option( self::RESULTS, $r, false );
	}

	/**
	 * Run every test through the site's own address.
	 *
	 * @return array
	 */
	public static function run_tests() {
		$tests = array_merge(
			self::test_uploads(),
			self::test_core_files(),
			self::test_config_readable(),
			self::test_sensitive(),
			self::test_trace(),
			self::test_https(),
			self::test_headers()
		);
		self::store( $tests );
		return $tests;
	}

	/**
	 * Does PHP run in the uploads folder? A tiny test file is written, requested and deleted.
	 *
	 * @return array
	 */
	public static function test_uploads() {
		$up = wp_upload_dir( null, false );
		if ( ! empty( $up['error'] ) || ! wp_is_writable( $up['basedir'] ) ) {
			return array( 'uploads_php' => array( 'info', __( 'The uploads folder could not be written, so this was not tested.', 'transara-pro' ) ) );
		}
		$name = 'trp-test-' . strtolower( wp_generate_password( 12, false ) ) . '.php';
		$path = trailingslashit( $up['basedir'] ) . $name;
		if ( ! self::fs()->put_contents( $path, "<?php\necho 'TRP-PHP-' . 'RAN';\n", 0644 ) ) {
			return array( 'uploads_php' => array( 'info', __( 'The test file could not be written, so this was not tested.', 'transara-pro' ) ) );
		}
		$res = self::request( trailingslashit( $up['baseurl'] ) . $name );
		wp_delete_file( $path );
		if ( is_wp_error( $res ) ) {
			/* translators: %s: error */
			return array( 'uploads_php' => array( 'info', sprintf( __( 'The site could not reach itself to test this: %s', 'transara-pro' ), $res->get_error_message() ) ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = (string) wp_remote_retrieve_body( $res );
		if ( false !== strpos( $body, 'TRP-PHP-RAN' ) ) {
			return array( 'uploads_php' => array( 'fail', __( 'A test PHP file in the uploads folder was run. A planted backdoor there would work too.', 'transara-pro' ) ) );
		}
		if ( 200 === $code && false !== strpos( $body, 'TRP-PHP-' ) ) {
			return array( 'uploads_php' => array( 'pass', __( 'PHP files in uploads are not run (the server sends them as text).', 'transara-pro' ) ) );
		}
		if ( $code >= 400 ) {
			/* translators: %d: HTTP status */
			return array( 'uploads_php' => array( 'pass', sprintf( __( 'PHP files in uploads are refused (status %d).', 'transara-pro' ), $code ) ) );
		}
		/* translators: %d: HTTP status */
		return array( 'uploads_php' => array( 'pass', sprintf( __( 'The test PHP file in uploads did not run (status %d).', 'transara-pro' ), $code ) ) );
	}

	/**
	 * readme.html, install.php, upgrade.php and wp-includes PHP files from the web.
	 *
	 * @return array
	 */
	public static function test_core_files() {
		$out = array();
		foreach (
			array(
				'readme'   => site_url( '/readme.html' ),
				'install'  => admin_url( 'install.php' ),
				'upgrade'  => admin_url( 'upgrade.php' ),
				'includes' => includes_url( 'version.php' ),
			) as $key => $url
		) {
			$res = self::request( $url );
			if ( is_wp_error( $res ) ) {
				$out[ 'web_' . $key ] = array( 'info', $res->get_error_message() );
				continue;
			}
			$code                 = (int) wp_remote_retrieve_response_code( $res );
			$out[ 'web_' . $key ] = array( 200 === $code ? 'open' : 'closed', (string) $code );
		}
		return $out;
	}

	/**
	 * Is wp-config.php readable from the web? It should answer empty or be refused.
	 *
	 * @return array
	 */
	public static function test_config_readable() {
		$res = self::request( site_url( '/wp-config.php' ) );
		if ( is_wp_error( $res ) ) {
			return array( 'config_web' => array( 'info', $res->get_error_message() ) );
		}
		$body = (string) wp_remote_retrieve_body( $res );
		if ( false !== strpos( $body, 'DB_PASSWORD' ) || false !== strpos( $body, 'DB_NAME' ) ) {
			return array( 'config_web' => array( 'fail', __( 'wp-config.php can be downloaded as text, with your database password. Fix this with your host now.', 'transara-pro' ) ) );
		}
		/* translators: %d: HTTP status */
		return array( 'config_web' => array( 'pass', sprintf( __( 'wp-config.php shows nothing from the web (status %d).', 'transara-pro' ), (int) wp_remote_retrieve_response_code( $res ) ) ) );
	}

	/**
	 * Sensitive files: test files (.log, .sql, .bak) are written to the site root, requested and
	 * deleted, and real files that exist (.env, .git, debug.log…) are requested too.
	 *
	 * @return array
	 */
	public static function test_sensitive() {
		$probes = array();
		$open   = array();
		$tested = 0;
		if ( wp_is_writable( ABSPATH ) ) {
			$rand = strtolower( wp_generate_password( 10, false ) );
			foreach ( array( 'log', 'sql', 'bak' ) as $ext ) {
				$file = ABSPATH . 'trp-probe-' . $rand . '.' . $ext;
				if ( self::fs()->put_contents( $file, 'TRP-PROBE', 0644 ) ) {
					$probes[ $file ] = site_url( '/' . basename( $file ) );
				}
			}
		}
		$real = array(
			ABSPATH . '.env'                => site_url( '/.env' ),
			ABSPATH . '.git/config'         => site_url( '/.git/config' ),
			ABSPATH . 'composer.json'       => site_url( '/composer.json' ),
			ABSPATH . 'error_log'           => site_url( '/error_log' ),
			WP_CONTENT_DIR . '/debug.log'   => content_url( '/debug.log' ),
			ABSPATH . 'wp-content/.user.ini' => content_url( '/.user.ini' ),
		);
		foreach ( $probes + $real as $file => $url ) {
			if ( ! is_file( $file ) ) {
				continue;
			}
			$res = self::request( $url );
			++$tested;
			if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) && '' !== (string) wp_remote_retrieve_body( $res ) ) {
				$open[] = isset( $probes[ $file ] ) ? '*.' . pathinfo( $file, PATHINFO_EXTENSION ) : str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $file ) );
			}
		}
		foreach ( array_keys( $probes ) as $file ) {
			wp_delete_file( $file );
		}
		if ( ! $tested ) {
			return array( 'sensitive_web' => array( 'info', __( 'Nothing could be tested (the site root is read-only).', 'transara-pro' ) ) );
		}
		if ( $open ) {
			/* translators: %s: list of files */
			return array( 'sensitive_web' => array( 'fail', sprintf( __( 'These can be downloaded: %s', 'transara-pro' ), implode( ', ', $open ) ) ) );
		}
		/* translators: %d: number of files */
		return array( 'sensitive_web' => array( 'pass', sprintf( _n( '%d file tested; it is refused.', '%d files tested; all are refused.', $tested, 'transara-pro' ), $tested ) ) );
	}

	/**
	 * A TRACE request should be refused.
	 *
	 * @return array
	 */
	public static function test_trace() {
		$res = self::request( home_url( '/' ), array( 'method' => 'TRACE' ) );
		if ( is_wp_error( $res ) ) {
			return array( 'trace' => array( 'info', $res->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		/* translators: %d: HTTP status */
		return array( 'trace' => array( $code >= 400 ? 'pass' : 'fail', sprintf( __( 'A TRACE request got status %d.', 'transara-pro' ), $code ) ) );
	}

	/**
	 * HTTPS: does the certificate work, and are http:// visitors sent to https://?
	 *
	 * @return array
	 */
	public static function test_https() {
		$https = set_url_scheme( home_url( '/' ), 'https' );
		$res   = self::request(
			$https,
			array(
				'sslverify'   => true,
				'redirection' => 3,
			)
		);
		$out   = array();
		if ( is_wp_error( $res ) ) {
			/* translators: %s: error */
			$out['https_works'] = array( 'fail', sprintf( __( 'HTTPS does not work yet: %s', 'transara-pro' ), $res->get_error_message() ) );
		} else {
			$code               = (int) wp_remote_retrieve_response_code( $res );
			/* translators: %d: HTTP status */
			$out['https_works'] = array( $code < 500 ? 'pass' : 'fail', sprintf( __( 'HTTPS answers with a valid certificate (status %d).', 'transara-pro' ), $code ) );
		}
		$res = self::request( set_url_scheme( home_url( '/' ), 'http' ) );
		if ( ! is_wp_error( $res ) ) {
			$loc                   = (string) wp_remote_retrieve_header( $res, 'location' );
			$code                  = (int) wp_remote_retrieve_response_code( $res );
			$out['https_redirect'] = array( in_array( $code, array( 301, 302, 307, 308 ), true ) && 0 === strpos( $loc, 'https://' ) ? 'pass' : 'warn', (string) $code );
		}
		return $out;
	}

	/**
	 * Headers and cookies of the home page (and the login page's cookies), plus generator tags.
	 *
	 * @return array
	 */
	public static function test_headers() {
		$res = self::request( home_url( '/' ), array( 'redirection' => 3 ) );
		if ( is_wp_error( $res ) ) {
			return array( 'headers' => array( 'info', $res->get_error_message(), array() ) );
		}
		$headers = array();
		foreach ( wp_remote_retrieve_headers( $res ) as $name => $value ) {
			$headers[ strtolower( $name ) ] = is_array( $value ) ? implode( ' | ', $value ) : (string) $value;
		}
		$cookies = array();
		$login   = self::request( wp_login_url() );
		foreach ( array( $res, $login ) as $r ) {
			if ( is_wp_error( $r ) ) {
				continue;
			}
			foreach ( (array) wp_remote_retrieve_header( $r, 'set-cookie' ) as $line ) {
				$line = (string) $line;
				if ( '' === $line ) {
					continue;
				}
				$name             = (string) strtok( $line, '=' );
				$cookies[ $name ] = array(
					'httponly' => false !== stripos( $line, 'httponly' ),
					'secure'   => false !== stripos( $line, 'secure' ),
					'samesite' => preg_match( '/samesite=(\w+)/i', $line, $m ) ? $m[1] : '',
				);
			}
		}
		$gen = array();
		if ( preg_match_all( '#<meta\s+name=["\']generator["\']\s+content=["\']([^"\']+)#i', (string) wp_remote_retrieve_body( $res ), $m ) ) {
			$gen = array_unique( $m[1] );
		}
		if ( isset( $headers['x-generator'] ) ) {
			$gen[] = 'X-Generator: ' . $headers['x-generator'];
		}
		return array(
			'headers' => array(
				'done',
				'',
				array(
					'headers'    => $headers,
					'cookies'    => $cookies,
					'generators' => array_values( $gen ),
				),
			),
		);
	}

	/**
	 * Pages to scan: home, the latest posts, the blog page and the shop.
	 *
	 * @return string[]
	 */
	private static function scan_urls() {
		$urls  = array( home_url( '/' ) );
		$posts = get_posts(
			array(
				'numberposts' => 2,
				'post_status' => 'publish',
				'post_type'   => 'post',
			)
		);
		foreach ( $posts as $p ) {
			$urls[] = get_permalink( $p );
		}
		if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_for_posts' ) ) {
			$urls[] = get_permalink( (int) get_option( 'page_for_posts' ) );
		}
		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$urls[] = wc_get_page_permalink( 'shop' );
		}
		return array_slice( array_values( array_unique( array_filter( $urls ) ) ), 0, 5 );
	}

	/**
	 * Files a page loads: [ type, address ] (type = a CSP list key).
	 *
	 * @param string $html Page.
	 * @return array
	 */
	public static function resources( $html ) {
		$out = array();
		if ( ! preg_match_all( '#<(script|link|img|iframe|video|audio|source|track|embed|object|form|input)\b[^>]*>#i', $html, $tags, PREG_SET_ORDER ) ) {
			$tags = array();
		}
		foreach ( $tags as $t ) {
			$tag  = strtolower( $t[1] );
			$attr = static function ( $name ) use ( $t ) {
				return preg_match( '#\s' . $name . '\s*=\s*(["\'])(.*?)\1#is', $t[0], $m ) ? html_entity_decode( $m[2], ENT_QUOTES ) : '';
			};
			switch ( $tag ) {
				case 'script':
					$out[] = array( 'script', $attr( 'src' ) );
					break;
				case 'link':
					$rel = strtolower( $attr( 'rel' ) );
					$as  = strtolower( $attr( 'as' ) );
					if ( false !== strpos( $rel, 'stylesheet' ) || 'style' === $as ) {
						$out[] = array( 'style', $attr( 'href' ) );
					} elseif ( 'font' === $as ) {
						$out[] = array( 'font', $attr( 'href' ) );
					} elseif ( 'script' === $as || 'modulepreload' === $rel ) {
						$out[] = array( 'script', $attr( 'href' ) );
					} elseif ( false !== strpos( $rel, 'icon' ) || 'image' === $as ) {
						$out[] = array( 'img', $attr( 'href' ) );
					}
					break;
				case 'img':
				case 'input':
					$out[] = array( 'img', $attr( 'src' ) );
					foreach ( explode( ',', $attr( 'srcset' ) ) as $part ) {
						$out[] = array( 'img', strtok( trim( $part ), ' ' ) );
					}
					break;
				case 'source':
					if ( '' !== $attr( 'srcset' ) ) {
						foreach ( explode( ',', $attr( 'srcset' ) ) as $part ) {
							$out[] = array( 'img', strtok( trim( $part ), ' ' ) );
						}
					} else {
						$out[] = array( 'media', $attr( 'src' ) );
					}
					break;
				case 'iframe':
				case 'embed':
					$out[] = array( 'frame', $attr( 'src' ) );
					break;
				case 'object':
					$out[] = array( 'frame', $attr( 'data' ) );
					break;
				case 'form':
					$out[] = array( 'form', $attr( 'action' ) );
					break;
				default:
					$out[] = array( 'media', $attr( 'src' ) );
					$out[] = array( 'img', $attr( 'poster' ) );
			}
		}
		if ( preg_match_all( '#url\(\s*["\']?(https?://[^"\')\s]+)#i', $html, $m ) ) {
			foreach ( $m[1] as $u ) {
				$out[] = array( preg_match( '/\.(woff2?|ttf|otf|eot)(\?|$)/i', $u ) ? 'font' : 'img', $u );
			}
		}
		return array_values(
			array_filter(
				$out,
				static function ( $r ) {
					return is_string( $r[1] ) && '' !== trim( $r[1] );
				}
			)
		);
	}

	/**
	 * Fetch the scan pages.
	 *
	 * @return array url => html ('' on failure).
	 */
	private static function fetch_pages() {
		$out = array();
		foreach ( self::scan_urls() as $url ) {
			$res         = self::request( $url, array( 'redirection' => 3 ) );
			$out[ $url ] = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
		}
		return $out;
	}

	/**
	 * Find http:// files on the scan pages, grouped by own site and other sites.
	 *
	 * @return array
	 */
	public static function scan_mixed() {
		$host  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$bare  = preg_replace( '/^www\./', '', $host );
		$https = 0 === strpos( home_url(), 'https://' );
		$pages = array();
		foreach ( self::fetch_pages() as $url => $html ) {
			$row = array(
				'ok'       => '' !== $html,
				'own'      => array(),
				'external' => array(),
			);
			foreach ( self::resources( $html ) as $r ) {
				if ( 0 !== stripos( $r[1], 'http://' ) ) {
					continue;
				}
				$h     = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $r[1], PHP_URL_HOST ) ) );
				$group = $h === $bare ? 'own' : 'external';
				// On an http:// site, WordPress builds its own file addresses from the site address, so
				// they switch with it; only addresses typed into content (uploads) stay on http://.
				if ( 'own' === $group && ! $https && false === strpos( $r[1], '/wp-content/uploads/' ) ) {
					continue;
				}
				if ( count( $row[ $group ] ) < 50 ) {
					$row[ $group ][] = esc_url_raw( $r[1] );
				}
			}
			$row['own']      = array_values( array_unique( $row['own'] ) );
			$row['external'] = array_values( array_unique( $row['external'] ) );
			$pages[ $url ]   = $row;
		}
		$result = array(
			'time'  => time(),
			'https' => $https,
			'pages' => $pages,
		);
		update_option( self::MIXED, $result, false );
		return $result;
	}

	/**
	 * Hosts the site loads files from (for the CSP).
	 *
	 * @return array list key => hosts.
	 */
	public static function scan_hosts() {
		$own   = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$found = array_fill_keys( array_keys( self::directives() ), array() );
		foreach ( self::fetch_pages() as $html ) {
			foreach ( self::resources( $html ) as $r ) {
				$url = $r[1];
				if ( 0 === strpos( $url, '//' ) ) {
					$url = 'https:' . $url;
				}
				$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				if ( '' === $host || $host === $own || ! preg_match( '#^https?://#i', $url ) ) {
					continue;
				}
				$port               = wp_parse_url( $url, PHP_URL_PORT );
				$host              .= $port ? ':' . (int) $port : '';
				$found[ $r[0] ][]   = $host;
				if ( 'script' === $r[0] ) {
					// Scripts usually send data back to where they came from.
					$found['connect'][] = $host;
				}
				if ( 'fonts.googleapis.com' === $host ) {
					$found['font'][] = 'fonts.gstatic.com';
				}
			}
		}
		return array_map(
			static function ( $list ) {
				return array_values( array_unique( $list ) );
			},
			$found
		);
	}

	/*
	 * CSP violation reports.
	 */

	/**
	 * REST route for reports.
	 */
	public static function rest() {
		register_rest_route(
			'trp/v1',
			'/csp-report',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'csp_report' ),
				// Browsers send reports without logging in; reports are rate limited and only counted.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Store a violation report (only counts by directive and blocked host are kept).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function csp_report( $request ) {
		$done = new WP_REST_Response( null, 204 );
		if ( ! self::on( 'csp_on' ) ) {
			return $done;
		}
		$body = (string) $request->get_body();
		if ( '' === $body || strlen( $body ) > 20000 ) {
			return $done;
		}
		$ip     = class_exists( 'TRP_Firewall' ) ? TRP_Firewall::ip() : '';
		$minute = 'trp_csp_rl_' . md5( $ip . gmdate( 'YmdHi' ) );
		$hour   = 'trp_csp_rl_all_' . gmdate( 'YmdH' );
		$mine   = (int) get_transient( $minute );
		$all    = (int) get_transient( $hour );
		if ( $mine >= 20 || $all >= 600 ) {
			return $done;
		}
		set_transient( $minute, $mine + 1, 2 * MINUTE_IN_SECONDS );
		set_transient( $hour, $all + 1, 2 * HOUR_IN_SECONDS );

		$data    = json_decode( $body, true );
		$reports = array();
		if ( isset( $data['csp-report'] ) && is_array( $data['csp-report'] ) ) {
			$r         = $data['csp-report'];
			$reports[] = array(
				isset( $r['effective-directive'] ) ? $r['effective-directive'] : ( isset( $r['violated-directive'] ) ? $r['violated-directive'] : '' ),
				isset( $r['blocked-uri'] ) ? $r['blocked-uri'] : '',
				isset( $r['document-uri'] ) ? $r['document-uri'] : '',
			);
		} elseif ( is_array( $data ) ) {
			foreach ( array_slice( $data, 0, 10 ) as $r ) {
				if ( isset( $r['type'], $r['body'] ) && 'csp-violation' === $r['type'] && is_array( $r['body'] ) ) {
					$b         = $r['body'];
					$reports[] = array( isset( $b['effectiveDirective'] ) ? $b['effectiveDirective'] : '', isset( $b['blockedURL'] ) ? $b['blockedURL'] : '', isset( $b['documentURL'] ) ? $b['documentURL'] : '' );
				}
			}
		}
		$own = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		foreach ( $reports as $r ) {
			$dir  = strtolower( (string) strtok( trim( (string) $r[0] ), ' ' ) );
			$doc  = strtolower( (string) wp_parse_url( (string) $r[2], PHP_URL_HOST ) );
			$host = self::blocked_source( (string) $r[1] );
			if ( '' === $dir || '' === $host || ! preg_match( '/^[a-z-]{3,40}$/', $dir ) || ( '' !== $doc && $doc !== $own ) ) {
				continue;
			}
			self::count_report( $dir, $host, (string) wp_parse_url( (string) $r[2], PHP_URL_PATH ) );
		}
		return $done;
	}

	/**
	 * What was blocked: a host, or inline / eval / data / blob ('' to ignore).
	 *
	 * @param string $uri Blocked address.
	 * @return string
	 */
	private static function blocked_source( $uri ) {
		$uri = strtolower( trim( $uri ) );
		if ( in_array( $uri, array( 'inline', 'eval', 'data', 'blob', 'wasm-eval', 'trusted-types-policy' ), true ) ) {
			return $uri;
		}
		if ( preg_match( '/^(data|blob):/', $uri, $m ) ) {
			return $m[1];
		}
		if ( ! preg_match( '#^(https?|wss?)://#', $uri ) ) {
			return ''; // Browser extensions and other noise.
		}
		$host = (string) wp_parse_url( $uri, PHP_URL_HOST );
		$port = wp_parse_url( $uri, PHP_URL_PORT );
		return preg_match( '/^[a-z0-9.-]+$/', $host ) ? $host . ( $port ? ':' . (int) $port : '' ) : '';
	}

	/**
	 * Count one violation.
	 *
	 * @param string $dir  Directive.
	 * @param string $host Blocked host.
	 * @param string $path Page path.
	 */
	private static function count_report( $dir, $host, $path ) {
		$data = get_option( self::REPORTS, array() );
		$data = is_array( $data ) && isset( $data['items'] ) ? $data : array(
			'items' => array(),
			'total' => 0,
			'since' => time(),
		);
		$key  = md5( $dir . '|' . $host );
		if ( ! isset( $data['items'][ $key ] ) ) {
			if ( count( $data['items'] ) >= 300 ) {
				return;
			}
			$data['items'][ $key ] = array(
				'd' => $dir,
				'h' => $host,
				'n' => 0,
				't' => 0,
				'p' => '',
			);
		}
		++$data['items'][ $key ]['n'];
		$data['items'][ $key ]['t'] = time();
		$data['items'][ $key ]['p'] = substr( sanitize_text_field( $path ), 0, 200 );
		++$data['total'];
		update_option( self::REPORTS, $data, false );
	}

	/**
	 * Reports.
	 *
	 * @return array
	 */
	public static function reports() {
		$data = get_option( self::REPORTS, array() );
		return is_array( $data ) && isset( $data['items'] ) ? $data : array(
			'items' => array(),
			'total' => 0,
			'since' => 0,
		);
	}

	/**
	 * The CSP list a directive belongs to ('' when Transara doesn't manage it).
	 *
	 * @param string $dir Directive.
	 * @return string
	 */
	private static function dir_key( $dir ) {
		$dir = preg_replace( '/-(elem|attr)$/', '', strtolower( $dir ) );
		$map = array(
			'script-src'  => 'script',
			'style-src'   => 'style',
			'img-src'     => 'img',
			'font-src'    => 'font',
			'connect-src' => 'connect',
			'frame-src'   => 'frame',
			'child-src'   => 'frame',
			'media-src'   => 'media',
			'form-action' => 'form',
		);
		return isset( $map[ $dir ] ) ? $map[ $dir ] : '';
	}

	/*
	 * Salts and keys.
	 */

	/**
	 * Names of the keys and salts.
	 *
	 * @return string[]
	 */
	public static function salt_names() {
		return array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' );
	}

	/**
	 * Check the keys and salts.
	 *
	 * @return array missing, default, short, duplicate, age (days), since.
	 */
	public static function salt_state() {
		$out    = array(
			'missing'   => array(),
			'default'   => array(),
			'short'     => array(),
			'duplicate' => array(),
		);
		$values = array();
		foreach ( self::salt_names() as $name ) {
			if ( ! defined( $name ) ) {
				$out['missing'][] = $name;
				continue;
			}
			$v               = (string) constant( $name );
			$values[ $name ] = $v;
			if ( '' === $v || 'put your unique phrase here' === $v ) {
				$out['default'][] = $name;
			} elseif ( strlen( $v ) < 32 ) {
				$out['short'][] = $name;
			}
		}
		$counts = array_count_values( array_filter( $values, 'strlen' ) );
		foreach ( $values as $name => $v ) {
			if ( '' !== $v && $counts[ $v ] > 1 ) {
				$out['duplicate'][] = $name;
			}
		}
		// Only a hash is kept, to notice when the keys change.
		$hash = hash( 'sha256', implode( '|', $values ) );
		$seen = get_option( self::SALTS, array() );
		if ( ! is_array( $seen ) || ! isset( $seen['hash'] ) || $seen['hash'] !== $hash ) {
			$seen = array(
				'hash'  => $hash,
				'since' => time(),
				'ours'  => false,
			);
			update_option( self::SALTS, $seen, false );
		}
		$out['since'] = (int) $seen['since'];
		$out['age']   = (int) floor( ( time() - (int) $seen['since'] ) / DAY_IN_SECONDS );
		$out['ours']  = ! empty( $seen['ours'] );
		return $out;
	}

	/**
	 * New keys and salts in wp-config.php (made here, no outside service). Everyone is logged out.
	 *
	 * @return true|string Error.
	 */
	public static function regenerate_salts() {
		$values = array();
		foreach ( self::salt_names() as $name ) {
			$values[ $name ] = wp_generate_password( 64, true, true );
		}
		$done = self::config_set( $values );
		if ( true === $done ) {
			update_option(
				self::SALTS,
				array(
					'hash'  => hash( 'sha256', implode( '|', $values ) ),
					'since' => time(),
					'ours'  => true,
				),
				false
			);
			// The page cache drop-in holds a salt; rewrite it on the next request (with the new keys).
			update_option( 'trp_hardening_dropin', 1, false );
			if ( class_exists( 'Transara_Activity' ) ) {
				Transara_Activity::log( 'settings', 'wp-config.php', __( 'New security keys and salts (everyone logged out)', 'transara-pro' ) );
			}
		}
		return $done;
	}

	/*
	 * Background.
	 */

	/**
	 * Daily task: rotate salts when that is on, and refresh the tests once a week.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	/**
	 * The daily task.
	 */
	public static function daily() {
		$days = (int) self::get( 'salt_rotate' );
		if ( $days > 0 ) {
			$state = self::salt_state();
			if ( $state['age'] >= $days ) {
				self::regenerate_salts();
			}
		}
		$r = self::results();
		if ( $r['time'] < time() - 7 * DAY_IN_SECONDS ) {
			self::run_tests();
		}
	}

	/**
	 * Clear the scheduled task, and take the Pro rules out of .htaccess and the cache drop-in.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
		self::write_rules( true );
		remove_filter( 'transara_cache_config', array( __CLASS__, 'cache_headers' ), 20 );
		if ( class_exists( 'Transara_Cache' ) && class_exists( 'Transara_Settings' ) ) {
			Transara_Cache::install();
		}
	}

	/**
	 * Remove everything this module stored. Constants added to wp-config.php stay (they keep the site
	 * safer and WordPress understands them without Transara).
	 */
	public static function uninstall() {
		wp_clear_scheduled_hook( self::CRON );
		self::write_rules( true );
		$dir = WP_CONTENT_DIR . '/trp-safe-' . (string) get_option( self::DIR );
		if ( preg_match( '/^[a-z0-9]{16}$/', (string) get_option( self::DIR ) ) && is_dir( $dir ) ) {
			self::fs()->delete( $dir, true );
		}
		foreach ( array( self::OPTION, self::RESULTS, self::MIXED, self::REPORTS, self::BACKUPS, self::SALTS, self::DIR, 'trp_hardening_dropin', 'trp_hardening_prev', 'trp_hardening_csp_prev' ) as $option ) {
			delete_option( $option );
		}
	}

	/*
	 * Checks.
	 */

	/**
	 * One check.
	 *
	 * @param string $status  pass, warn, fail or info.
	 * @param string $label   Label.
	 * @param string $detail  Detail.
	 * @param array  $buttons Buttons (HTML, already escaped).
	 * @return array
	 */
	private static function item( $status, $label, $detail, $buttons = array() ) {
		return array(
			'status'  => $status,
			'label'   => $label,
			'detail'  => $detail,
			'buttons' => $buttons,
		);
	}

	/**
	 * A stored test result.
	 *
	 * @param string $key Key.
	 * @return array|null
	 */
	private static function test( $key ) {
		$r = self::results();
		return isset( $r['tests'][ $key ] ) ? $r['tests'][ $key ] : null;
	}

	/**
	 * Every check, by group.
	 *
	 * @param bool $buttons With buttons (the screen) or without (health checks).
	 * @return array group => items.
	 */
	public static function checks( $buttons = true ) {
		$s       = self::settings();
		$https   = 0 === strpos( home_url(), 'https://' );
		$apache  = self::apache();
		$free    = static function ( $key ) {
			return class_exists( 'Transara_Settings' ) && Transara_Settings::on( $key );
		};
		$b       = static function ( $do, $label, $confirm = '', $args = array(), $primary = false ) use ( $buttons ) {
			return $buttons ? self::button( $do, $label, $confirm, $args, $primary ) : '';
		};
		$cfg     = self::config_path();
		$cfg_ok  = '' !== $cfg && wp_is_writable( $cfg );
		$headers = self::test( 'headers' );
		$hdata   = $headers && isset( $headers[2] ) ? $headers[2] : array();
		$out     = array();

		// 1. WordPress version.
		$g = array();
		if ( 'keep' !== $s['ver_mode'] || $free( 'hide_version' ) ) {
			$g[] = self::item( 'pass', __( 'Version in file addresses', 'transara-pro' ), 'hash' === $s['ver_mode'] ? __( 'File addresses carry a coded number instead of the WordPress version.', 'transara-pro' ) : __( 'The WordPress version is removed from file addresses.', 'transara-pro' ) );
		} else {
			$g[] = self::item( 'warn', __( 'Version in file addresses', 'transara-pro' ), __( 'Files end with ?ver= and your WordPress version, which tells attackers which holes to try. Choose "Replace with a code" below.', 'transara-pro' ) );
		}
		$gens = isset( $hdata['generators'] ) ? (array) $hdata['generators'] : array();
		if ( $s['generators'] ) {
			$g[] = self::item( 'pass', __( 'Generator tags', 'transara-pro' ), __( 'Generator tags and X-Generator headers are removed.', 'transara-pro' ) );
		} elseif ( $gens ) {
			/* translators: %s: list */
			$g[] = self::item( 'warn', __( 'Generator tags', 'transara-pro' ), sprintf( __( 'Your pages name the software and versions they run: %s', 'transara-pro' ), implode( ', ', $gens ) ) );
		} else {
			$g[] = self::item( $headers ? 'pass' : 'info', __( 'Generator tags', 'transara-pro' ), $headers ? __( 'No generator tags found on the home page.', 'transara-pro' ) : __( 'Run the tests to check the home page.', 'transara-pro' ) );
		}
		$files = array_values(
			array_filter(
				array( 'readme.html', 'license.txt' ),
				static function ( $f ) {
					return is_file( ABSPATH . $f );
				}
			)
		);
		if ( $files ) {
			$g[] = self::item(
				'warn',
				__( 'readme.html and license.txt', 'transara-pro' ),
				/* translators: %s: file names */
				sprintf( __( '%s can be opened by anyone and show that the site runs WordPress. WordPress puts them back with each update; turn on the switch below to delete them again each time.', 'transara-pro' ), implode( ', ', $files ) ),
				array( $b( 'move_readme', __( 'Delete them (kept as backup)', 'transara-pro' ), __( 'Move readme.html and license.txt to Transara\'s backup folder? You can put them back from the backups list.', 'transara-pro' ) ) )
			);
		} else {
			$g[] = self::item( 'pass', __( 'readme.html and license.txt', 'transara-pro' ), __( 'Not present.', 'transara-pro' ) );
		}
		$inst = self::test( 'web_install' );
		if ( ! $inst ) {
			$g[] = self::item( 'info', __( 'install.php and upgrade.php', 'transara-pro' ), __( 'Run the tests to check them.', 'transara-pro' ) );
		} else {
			$open = 'open' === $inst[0];
			$upg  = self::test( 'web_upgrade' );
			$text = $open ? __( 'wp-admin/install.php can be opened by anyone. It can\'t reinstall your site, but scanners use it to recognise WordPress. Turn on "Block WordPress\'s internal PHP files" below.', 'transara-pro' ) : __( 'wp-admin/install.php is blocked.', 'transara-pro' );
			if ( $upg && 'open' === $upg[0] ) {
				$text .= ' ' . __( 'upgrade.php stays reachable: WordPress needs it after updates, and it does nothing when no update is waiting.', 'transara-pro' );
			}
			$g[] = self::item( $open ? 'warn' : 'pass', __( 'install.php and upgrade.php', 'transara-pro' ), $text );
		}
		$out['version'] = $g;

		// 2. File editing.
		$g = array();
		if ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) {
			$g[] = self::item( 'pass', 'DISALLOW_FILE_EDIT', __( 'The theme and plugin file editor is off for good (set in wp-config.php).', 'transara-pro' ), self::config_has( 'DISALLOW_FILE_EDIT' ) && $cfg_ok ? array( $b( 'file_edit_off', __( 'Remove from wp-config.php', 'transara-pro' ), __( 'Turn the file editor back on by removing DISALLOW_FILE_EDIT from wp-config.php? A backup is made first.', 'transara-pro' ) ) ) : array() );
		} else {
			$btn = $cfg_ok ? array( $b( 'file_edit_on', __( 'Add to wp-config.php', 'transara-pro' ), __( 'Add DISALLOW_FILE_EDIT to wp-config.php? A backup is made first and the file is checked for errors before it is saved.', 'transara-pro' ), array(), true ) ) : array();
			$g[] = $free( 'disable_file_edit' )
				? self::item( 'warn', 'DISALLOW_FILE_EDIT', __( 'Transara\'s switch hides the file editor, but only while Transara is active. The constant in wp-config.php keeps it off whatever happens to plugins.', 'transara-pro' ), $btn )
				: self::item( 'fail', 'DISALLOW_FILE_EDIT', __( 'Anyone who gets an admin password can change your theme and plugin code from the dashboard.', 'transara-pro' ), $btn );
		}
		$g[]         = ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS )
			? self::item( 'pass', 'DISALLOW_FILE_MODS', __( 'On: plugins, themes and WordPress can\'t be installed or updated from the dashboard. Make sure someone updates the site another way.', 'transara-pro' ) )
			: self::item( 'info', 'DISALLOW_FILE_MODS', __( 'Off (normal). When on, nobody can install or update anything from the dashboard – only for sites that a developer updates by other means, so Transara doesn\'t set it.', 'transara-pro' ) );
		$out['editor'] = $g;

		// 3. PHP in uploads and core folders.
		$g  = array();
		$up = self::test( 'uploads_php' );
		$bt = array( $b( 'test_uploads', __( 'Test now', 'transara-pro' ) ) );
		if ( $up && 'fail' === $up[0] && $apache && ! $free( 'block_php_uploads' ) ) {
			$bt[] = $b( 'free_uploads', __( 'Turn on Transara\'s uploads rule', 'transara-pro' ), '', array(), true );
		}
		$detail = $up ? $up[1] : __( 'Not tested yet. A tiny test file is written to uploads, requested and deleted at once.', 'transara-pro' );
		if ( $up && 'fail' === $up[0] && ! $apache ) {
			$detail .= ' ' . __( 'Your server doesn\'t read .htaccess: give your host the Nginx lines at the bottom of this screen.', 'transara-pro' );
		}
		$g[] = self::item( $up ? $up[0] : 'info', __( 'PHP in the uploads folder', 'transara-pro' ), $detail, $bt );
		$inc = self::test( 'web_includes' );
		if ( is_multisite() ) {
			$g[] = self::item( 'info', __( 'Internal PHP files', 'transara-pro' ), __( 'Not offered on multisite: those rules would stop uploaded files from loading.', 'transara-pro' ) );
		} elseif ( $s['internals_rules'] && $apache ) {
			$g[] = self::item( $inc && 'open' === $inc[0] ? 'warn' : 'pass', __( 'Internal PHP files', 'transara-pro' ), $inc && 'open' === $inc[0] ? __( 'The rules are written but wp-includes files still answer. Your server may ignore .htaccess.', 'transara-pro' ) : __( 'wp-includes, wp-admin/includes and install.php can\'t be opened directly.', 'transara-pro' ) );
		} else {
			$g[] = self::item( 'warn', __( 'Internal PHP files', 'transara-pro' ), $apache ? __( 'Files in wp-includes can be requested directly. They do nothing alone, but some old holes started there.', 'transara-pro' ) : __( 'Your server doesn\'t read .htaccess: use the Nginx lines at the bottom of this screen.', 'transara-pro' ) );
		}
		$out['php'] = $g;

		// 4. wp-config.php and .htaccess.
		$g = array();
		if ( '' !== $cfg ) {
			$p    = fileperms( $cfg ) & 0777;
			$fix  = $buttons && self::chmod_safe( $cfg ) ? array( $b( 'chmod_config', __( 'Fix permissions', 'transara-pro' ), __( 'Change wp-config.php permissions? Transara checks the site still works afterwards and changes them back if not.', 'transara-pro' ) ) ) : array();
			$good = in_array( $p, array( 0400, 0440, 0600, 0640 ), true );
			/* translators: 1: permissions, 2: recommended permissions */
			$text = sprintf( __( 'Permissions %1$s. Recommended: %2$s, so other accounts on the server can\'t read your database password.', 'transara-pro' ), decoct( $p ), '400, 440 or 600' );
			$g[]  = self::item( $good ? 'pass' : ( $p & 0002 ? 'fail' : 'warn' ), __( 'wp-config.php permissions', 'transara-pro' ), $text, $good ? array() : $fix );
		}
		$ht = self::htaccess_path();
		if ( is_file( $ht ) ) {
			$p   = fileperms( $ht ) & 0777;
			$bad = (bool) ( $p & 0022 );
			/* translators: %s: permissions */
			$g[] = self::item( $bad ? 'warn' : 'pass', __( '.htaccess permissions', 'transara-pro' ), sprintf( __( 'Permissions %s. Recommended: 644 (only the owner can change it).', 'transara-pro' ), decoct( $p ) ), $bad ? array( $b( 'chmod_htaccess', __( 'Set to 644', 'transara-pro' ), __( 'Change .htaccess permissions to 644?', 'transara-pro' ) ) ) : array() );
		}
		$web = self::test( 'config_web' );
		$g[] = self::item( $web ? $web[0] : 'info', __( 'wp-config.php from the web', 'transara-pro' ), $web ? $web[1] : __( 'Run the tests to check it.', 'transara-pro' ) );
		$copies = self::config_copies();
		if ( $copies ) {
			$bt = array();
			foreach ( $copies as $key => $path ) {
				/* translators: %s: file name */
				$bt[] = $b( 'move_file', sprintf( __( 'Delete %s', 'transara-pro' ), basename( $path ) ), __( 'Move this copy to Transara\'s backup folder? You can put it back from the backups list.', 'transara-pro' ), array( 'file' => $key ) );
			}
			/* translators: %s: file names */
			$g[] = self::item( 'fail', __( 'Copies of wp-config.php', 'transara-pro' ), sprintf( __( 'Found %s. Editors leave these behind; some servers send them as plain text, with your database password.', 'transara-pro' ), implode( ', ', array_map( 'basename', $copies ) ) ), $bt );
		} else {
			$g[] = self::item( 'pass', __( 'Copies of wp-config.php', 'transara-pro' ), __( 'No backup or editor copies found (.bak, .old, .orig, .save, .swp, ~).', 'transara-pro' ) );
		}
		$out['config'] = $g;

		// 5. Sensitive files.
		$g   = array();
		$sen = self::test( 'sensitive_web' );
		if ( $s['sensitive_rules'] && $apache ) {
			$g[] = self::item( 'pass', __( 'Rules for sensitive files', 'transara-pro' ), __( 'On.', 'transara-pro' ) );
		} else {
			$g[] = self::item( 'warn', __( 'Rules for sensitive files', 'transara-pro' ), $apache ? __( 'Off. Turn on below.', 'transara-pro' ) : __( 'Your server doesn\'t read .htaccess: use the Nginx lines at the bottom of this screen.', 'transara-pro' ) );
		}
		$g[]          = self::item( $sen ? $sen[0] : 'info', __( 'Tested from the web', 'transara-pro' ), $sen ? $sen[1] : __( 'Run the tests: test files are written to the site folder, requested and deleted.', 'transara-pro' ) );
		$out['files'] = $g;

		// 6. HTTP methods.
		$g   = array();
		$tr  = self::test( 'trace' );
		$g[] = self::item( $tr ? $tr[0] : 'pass', __( 'TRACE and TRACK requests', 'transara-pro' ), ( $tr ? $tr[1] . ' ' : '' ) . __( 'Always refused by Transara Pro (they can be used to steal cookies).', 'transara-pro' ) );
		$g[] = self::item( $s['methods'] ? 'pass' : 'info', __( 'PUT, DELETE, PATCH and OPTIONS', 'transara-pro' ), $s['methods'] ? __( 'Refused outside the REST API and the dashboard.', 'transara-pro' ) : __( 'Allowed everywhere (normal). Pages never need them; the REST API and dashboard keep them when you turn this on.', 'transara-pro' ) );
		$out['methods'] = $g;

		// 7. Security headers.
		$g = array();
		if ( $s['headers_on'] ) {
			$g[] = self::item( 'pass', __( 'Security headers', 'transara-pro' ), __( 'Managed here (they replace the basic headers of the free plugin).', 'transara-pro' ) );
		} elseif ( $free( 'headers_basic' ) ) {
			$g[] = self::item( 'pass', __( 'Security headers', 'transara-pro' ), __( 'Transara\'s basic headers are on. Turn on "Manage each header" below to choose each value.', 'transara-pro' ) );
		} else {
			$g[] = self::item( 'warn', __( 'Security headers', 'transara-pro' ), __( 'No security headers are sent.', 'transara-pro' ) );
		}
		if ( $https ) {
			$hsts = $s['headers_on'] ? $s['hsts'] : $free( 'headers_hsts' );
			$g[]  = self::item( $hsts ? 'pass' : 'warn', 'HSTS', $hsts ? __( 'Browsers are told to always use HTTPS.', 'transara-pro' ) : __( 'Off. Browsers may still try http:// first, where traffic can be read.', 'transara-pro' ) );
		}
		$expected = array();
		foreach ( self::expected_headers() as $line ) {
			$expected[] = strtolower( trim( strtok( $line, ':' ) ) );
		}
		if ( ! $headers ) {
			$g[] = self::item( 'info', __( 'Headers that arrive', 'transara-pro' ), __( 'Click "Check headers" to see which headers really reach visitors.', 'transara-pro' ), array( $b( 'check_headers', __( 'Check headers', 'transara-pro' ) ) ) );
		} elseif ( 'info' === $headers[0] ) {
			$g[] = self::item( 'info', __( 'Headers that arrive', 'transara-pro' ), $headers[1], array( $b( 'check_headers', __( 'Check headers', 'transara-pro' ) ) ) );
		} else {
			$got     = isset( $hdata['headers'] ) ? (array) $hdata['headers'] : array();
			$missing = array_diff( array_unique( $expected ), array_keys( $got ) );
			$g[]     = $missing
				/* translators: %s: header names */
				? self::item( 'warn', __( 'Headers that arrive', 'transara-pro' ), sprintf( __( 'These were not received on the home page: %s. A CDN, proxy or server setting may remove them, or the page was cached before the change (clear the cache).', 'transara-pro' ), implode( ', ', $missing ) ), array( $b( 'check_headers', __( 'Check headers', 'transara-pro' ) ) ) )
				: self::item( 'pass', __( 'Headers that arrive', 'transara-pro' ), __( 'Every header Transara sends reaches visitors.', 'transara-pro' ), array( $b( 'check_headers', __( 'Check headers', 'transara-pro' ) ) ) );
		}
		$out['headers'] = $g;

		// 8. Content Security Policy.
		$g   = array();
		$rep = self::reports();
		if ( ! $s['csp_on'] ) {
			$g[] = self::item( 'warn', __( 'Content Security Policy', 'transara-pro' ), __( 'Off. A policy tells browsers which sites your pages may load scripts and files from, which limits the damage of injected code.', 'transara-pro' ) );
		} elseif ( 'report' === $s['csp_mode'] ) {
			/* translators: %d: number of reports */
			$g[] = self::item( 'warn', __( 'Content Security Policy', 'transara-pro' ), sprintf( __( 'Report-only: nothing is blocked yet; browsers report what would be blocked (%d reports so far). Allow what you need, then switch to "Block".', 'transara-pro' ), (int) $rep['total'] ) );
		} else {
			$g[] = self::item( 'pass', __( 'Content Security Policy', 'transara-pro' ), __( 'Enforced.', 'transara-pro' ) );
		}
		$out['csp'] = $g;

		// 9. HTTPS.
		$g  = array();
		$hw = self::test( 'https_works' );
		if ( $https ) {
			$g[] = self::item( 'pass', __( 'Site address', 'transara-pro' ), __( 'Your site address uses https://.', 'transara-pro' ) );
		} else {
			$bt = array();
			if ( $hw && 'pass' === $hw[0] && ! defined( 'WP_HOME' ) && ! defined( 'WP_SITEURL' ) && ! is_multisite() ) {
				$bt[] = $b( 'https_urls', __( 'Switch the site to HTTPS', 'transara-pro' ), __( 'Change your site address to https://? You will be logged out and must log in again. Links typed into posts still use http:// – turn on "Fix links to your own site" afterwards. You can switch back from this screen.', 'transara-pro' ), array(), true );
			}
			$g[] = self::item( 'fail', __( 'Site address', 'transara-pro' ), $hw && 'pass' === $hw[0] ? __( 'HTTPS works on this server but your site address still starts with http://.', 'transara-pro' ) : __( 'Your site address starts with http://. Browsers mark it "Not secure". Ask your host for a free certificate.', 'transara-pro' ), $bt );
		}
		if ( get_option( 'trp_hardening_prev' ) ) {
			$g[] = self::item( 'info', __( 'Switched to HTTPS by Transara', 'transara-pro' ), __( 'You can go back to the old addresses if something is wrong.', 'transara-pro' ), array( $b( 'https_urls_back', __( 'Switch back to http://', 'transara-pro' ), __( 'Change the site address back to http://?', 'transara-pro' ) ) ) );
		}
		$g[] = self::item( $hw ? $hw[0] : 'info', __( 'Certificate', 'transara-pro' ), $hw ? $hw[1] : __( 'Not tested yet.', 'transara-pro' ), array( $b( 'test_https', __( 'Test HTTPS', 'transara-pro' ) ) ) );
		if ( $https ) {
			$rd  = self::test( 'https_redirect' );
			$g[] = self::item( $s['https_redirect'] || ( $rd && 'pass' === $rd[0] ) ? 'pass' : 'warn', __( 'http:// to https://', 'transara-pro' ), $s['https_redirect'] ? __( 'Visitors who type http:// are sent to https://.', 'transara-pro' ) : ( $rd && 'pass' === $rd[0] ? __( 'Your server already sends http:// visitors to https://.', 'transara-pro' ) : __( 'Visitors who type http:// stay on the insecure address. Turn on the redirect below.', 'transara-pro' ) ) );
			if ( defined( 'FORCE_SSL_ADMIN' ) && FORCE_SSL_ADMIN ) {
				$g[] = self::item( 'pass', 'FORCE_SSL_ADMIN', __( 'The dashboard and login always use HTTPS.', 'transara-pro' ), self::config_has( 'FORCE_SSL_ADMIN' ) && $cfg_ok ? array( $b( 'ssl_admin_off', __( 'Remove from wp-config.php', 'transara-pro' ), __( 'Remove FORCE_SSL_ADMIN from wp-config.php?', 'transara-pro' ) ) ) : array() );
			} else {
				$g[] = self::item( 'warn', 'FORCE_SSL_ADMIN', __( 'Not set. It makes sure passwords and login cookies are only ever sent over HTTPS.', 'transara-pro' ), $cfg_ok && $hw && 'pass' === $hw[0] ? array( $b( 'ssl_admin_on', __( 'Add to wp-config.php', 'transara-pro' ), __( 'Add FORCE_SSL_ADMIN to wp-config.php? HTTPS was tested and works. A backup is made first.', 'transara-pro' ), array(), true ) ) : array() );
			}
		}
		$out['https'] = $g;

		// 10. Mixed content.
		$g   = array();
		$mix = get_option( self::MIXED, array() );
		$bt  = array( $b( 'scan_mixed', __( 'Scan pages', 'transara-pro' ) ) );
		if ( ! is_array( $mix ) || empty( $mix['time'] ) ) {
			$g[] = self::item( 'info', __( 'Insecure files on pages', 'transara-pro' ), __( 'Not scanned yet. The home page, latest posts and shop are checked for files loaded over http://.', 'transara-pro' ), $bt );
		} else {
			$own = 0;
			$ext = 0;
			foreach ( $mix['pages'] as $row ) {
				$own += count( $row['own'] );
				$ext += count( $row['external'] );
			}
			$fixed = $s['mixed_fix'] && $https;
			if ( ! $own && ! $ext ) {
				$g[] = self::item( 'pass', __( 'Insecure files on pages', 'transara-pro' ), __( 'No files loaded over http:// were found.', 'transara-pro' ), $bt );
			} else {
				/* translators: 1: number of own files, 2: number of files from other sites */
				$text = sprintf( __( '%1$d from your own site, %2$d from other sites (see the list below).', 'transara-pro' ), $own, $ext );
				$text .= $https ? ( $own && ! $fixed ? ' ' . __( 'Turn on "Fix links to your own site".', 'transara-pro' ) : '' ) : ' ' . __( 'Your site uses http:// now; these will show as insecure once you switch to HTTPS.', 'transara-pro' );
				$g[]   = self::item( $ext || ( $own && ! $fixed ) ? 'warn' : 'pass', __( 'Insecure files on pages', 'transara-pro' ), $text, $bt );
			}
		}
		$out['mixed'] = $g;

		// 11. Cookies.
		$g   = array();
		$g[] = $https
			? self::item( 'pass', __( 'Secure login cookies', 'transara-pro' ), __( 'WordPress marks login cookies "Secure" on HTTPS, so they are never sent over http://.', 'transara-pro' ) )
			: self::item( 'warn', __( 'Secure login cookies', 'transara-pro' ), __( 'Without HTTPS, login cookies travel unencrypted.', 'transara-pro' ) );
		$g[] = self::item( $s['cookie_samesite'] ? 'pass' : 'info', __( 'SameSite for login cookies', 'transara-pro' ), $s['cookie_samesite'] ? __( 'Login cookies get SameSite=Lax.', 'transara-pro' ) : __( 'WordPress sets no SameSite flag; browsers then use Lax by default. Turn on below to set it on every browser.', 'transara-pro' ) );
		$cookies = isset( $hdata['cookies'] ) ? (array) $hdata['cookies'] : array();
		if ( $headers && 'done' === $headers[0] ) {
			$weak = array();
			foreach ( $cookies as $name => $c ) {
				$miss = array();
				if ( empty( $c['httponly'] ) ) {
					$miss[] = 'HttpOnly';
				}
				if ( $https && empty( $c['secure'] ) ) {
					$miss[] = 'Secure';
				}
				if ( $miss ) {
					$weak[] = $name . ' (' . implode( ', ', $miss ) . ')';
				}
			}
			$only_test = 1 === count( $weak ) && 0 === strpos( $weak[0], 'wordpress_test_cookie' );
			/* translators: %s: cookie names */
			$g[] = self::item( $weak && ! $only_test ? 'warn' : 'pass', __( 'Cookies without safety flags', 'transara-pro' ), $weak ? sprintf( __( 'The home and login pages set: %s. wordpress_test_cookie holds no data and is harmless; ask the maker of any other plugin to add the flags.', 'transara-pro' ), implode( '; ', $weak ) ) : __( 'The home and login pages set no cookies without HttpOnly / Secure.', 'transara-pro' ) );
		}
		$out['cookies'] = $g;

		// 12. Table prefix.
		global $wpdb;
		$out['prefix'] = array(
			'wp_' === $wpdb->base_prefix
				? self::item( 'warn', __( 'Database table prefix', 'transara-pro' ), __( 'Your tables use the default prefix wp_. Automated SQL injection attacks guess table names with it. This is a small risk on an up-to-date site; changing it needs care (see below), so Transara only advises.', 'transara-pro' ) )
				/* translators: %s: prefix */
				: self::item( 'pass', __( 'Database table prefix', 'transara-pro' ), sprintf( __( 'Your tables use a custom prefix (%s).', 'transara-pro' ), $wpdb->base_prefix ) ),
		);

		// 13. Salts.
		$g     = array();
		$state = self::salt_state();
		$regen = $cfg_ok ? array( $b( 'salts', __( 'Make new keys and salts', 'transara-pro' ), __( 'Make new security keys and salts? EVERYONE is logged out, including you, and must log in again. A backup of wp-config.php is made first.', 'transara-pro' ) ) ) : array();
		$bad   = array_unique( array_merge( $state['missing'], $state['default'], $state['short'], $state['duplicate'] ) );
		if ( $bad ) {
			$why = array();
			if ( $state['missing'] ) {
				/* translators: %s: names */
				$why[] = sprintf( __( 'missing: %s (WordPress keeps a copy in the database instead, which leaks with any database leak)', 'transara-pro' ), implode( ', ', $state['missing'] ) );
			}
			if ( $state['default'] ) {
				/* translators: %s: names */
				$why[] = sprintf( __( 'still "put your unique phrase here": %s', 'transara-pro' ), implode( ', ', $state['default'] ) );
			}
			if ( $state['short'] ) {
				/* translators: %s: names */
				$why[] = sprintf( __( 'shorter than 32 characters: %s', 'transara-pro' ), implode( ', ', $state['short'] ) );
			}
			if ( $state['duplicate'] ) {
				/* translators: %s: names */
				$why[] = sprintf( __( 'the same value is used more than once: %s', 'transara-pro' ), implode( ', ', $state['duplicate'] ) );
			}
			$g[] = self::item( 'fail', __( 'Keys and salts', 'transara-pro' ), ucfirst( implode( '; ', $why ) ) . '.', $regen );
		} else {
			$g[] = self::item( 'pass', __( 'Keys and salts', 'transara-pro' ), __( 'All eight are set, long and different.', 'transara-pro' ) );
		}
		$old = $state['age'] >= (int) $s['salt_age'];
		/* translators: 1: date, 2: days */
		$text = sprintf( __( 'Transara first saw the current keys on %1$s (%2$d days ago).', 'transara-pro' ), wp_date( get_option( 'date_format' ), $state['since'] ), $state['age'] );
		if ( $old ) {
			$text .= ' ' . __( 'Changing them now and then logs out anyone who stole a login cookie.', 'transara-pro' );
		}
		$g[]          = self::item( $old ? 'warn' : 'pass', __( 'Age of the keys', 'transara-pro' ), $text, $bad ? array() : $regen );
		$out['salts'] = $g;

		// 14. Unused features.
		$g = array();
		if ( get_option( 'users_can_register' ) ) {
			$role = (string) get_option( 'default_role' );
			if ( in_array( $role, array( 'administrator', 'editor', 'shop_manager', 'author' ), true ) ) {
				/* translators: %s: role */
				$g[] = self::item( 'fail', __( 'New user registration', 'transara-pro' ), sprintf( __( 'Anyone can register, and new users get the "%s" role. This is a common sign of a hacked site.', 'transara-pro' ), $role ), array( $b( 'reg_fix', __( 'Make new users Subscribers', 'transara-pro' ), __( 'Set the role for new users to Subscriber?', 'transara-pro' ), array(), true ) ) );
			} else {
				/* translators: %s: role */
				$g[] = self::item( 'info', __( 'New user registration', 'transara-pro' ), sprintf( __( 'Anyone can register; new users get the "%s" role. Turn it off in Settings › General if you don\'t need it.', 'transara-pro' ), $role ) );
			}
		} else {
			$g[] = self::item( 'pass', __( 'New user registration', 'transara-pro' ), __( 'Off.', 'transara-pro' ) );
		}
		$out['features'] = $g;

		// 15. Server information.
		$g   = array();
		$got = isset( $hdata['headers'] ) ? (array) $hdata['headers'] : array();
		if ( isset( $got['x-powered-by'] ) ) {
			/* translators: %s: header value */
			$g[] = self::item( 'warn', 'X-Powered-By', sprintf( __( 'Your server says: %s. Turn on the switch below; if it stays, ask your host to set expose_php = Off.', 'transara-pro' ), $got['x-powered-by'] ) );
		} else {
			$g[] = self::item( $headers ? 'pass' : 'info', 'X-Powered-By', $headers ? __( 'Not sent.', 'transara-pro' ) : __( 'Run the tests to check.', 'transara-pro' ) );
		}
		if ( isset( $got['server'] ) && preg_match( '#\d#', $got['server'] ) ) {
			/* translators: %s: header value */
			$g[] = self::item( 'warn', 'Server', sprintf( __( 'Your server names its version: %s. Only your host can change this (ServerTokens Prod and ServerSignature Off for Apache, server_tokens off for Nginx).', 'transara-pro' ), $got['server'] ) );
		}
		if ( isset( $got['x-pingback'] ) ) {
			$g[] = self::item( 'warn', 'X-Pingback', __( 'Points scanners to xmlrpc.php.', 'transara-pro' ) );
		}
		if ( ini_get( 'expose_php' ) && ! $s['clean_headers'] ) {
			$g[] = self::item( 'info', 'expose_php', __( 'PHP is set to add its version to every response. Transara removes it when the switch below is on; your host can turn it off for good (expose_php = Off in php.ini).', 'transara-pro' ) );
		}
		$out['info'] = $g;
		return $out;
	}

	/**
	 * Header lines that should arrive on the home page (for the header check).
	 *
	 * @return string[]
	 */
	private static function expected_headers() {
		$lines = self::header_lines( 'cache' );
		if ( ! self::on( 'headers_on' ) && class_exists( 'Transara_Hardening' ) ) {
			$lines = array_merge( Transara_Hardening::header_lines(), $lines );
		}
		return array_filter(
			$lines,
			static function ( $l ) {
				return 0 !== strpos( $l, 'X-Powered-By' ) && ( 0 !== strpos( $l, 'Strict-Transport-Security' ) || 0 === strpos( home_url(), 'https://' ) );
			}
		);
	}

	/**
	 * Copies of wp-config.php that editors and backups leave behind.
	 *
	 * @return array key => path.
	 */
	public static function config_copies() {
		$out  = array();
		$cfg  = self::config_path();
		$text = '' !== $cfg ? (string) self::fs()->get_contents( $cfg ) : '';
		foreach ( array_unique( array( ABSPATH, trailingslashit( dirname( ABSPATH ) ) ) ) as $i => $dir ) {
			$list = @scandir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- The parent folder may be closed by open_basedir.
			foreach ( is_array( $list ) ? $list : array() as $name ) {
				if ( in_array( $name, array( 'wp-config.php', 'wp-config-sample.php' ), true ) || ! preg_match( '/^\.?wp-config.*(\.(bak|old|orig|save|swp|swo|tmp|txt|backup|dist|copy|php[0-9]?)|~|\.php\.\w+|-(old|backup|bak|copy)\.php)$/i', $name ) ) {
					continue;
				}
				// A file wp-config.php loads itself is in use, not a stray copy.
				if ( false !== strpos( $text, $name ) || ! is_file( $dir . $name ) ) {
					continue;
				}
				$out[ $i . ':' . $name ] = $dir . $name;
			}
		}
		return $out;
	}

	/**
	 * Whether wp-config.php permissions can be tightened without locking PHP out of it.
	 *
	 * @param string $path File.
	 * @return bool
	 */
	private static function chmod_safe( $path ) {
		return function_exists( 'posix_geteuid' ) && is_file( $path ) && fileowner( $path ) === posix_geteuid();
	}

	/**
	 * Counts.
	 *
	 * @param array $checks Checks.
	 * @return array pass, warn, fail, info.
	 */
	public static function score( $checks ) {
		$n = array(
			'pass' => 0,
			'warn' => 0,
			'fail' => 0,
			'info' => 0,
		);
		foreach ( $checks as $items ) {
			foreach ( $items as $item ) {
				$st = isset( $n[ $item['status'] ] ) ? $item['status'] : 'info';
				++$n[ $st ];
			}
		}
		return $n;
	}

	/**
	 * Results for Transara's health checks (and alerts).
	 *
	 * @param array $results Results.
	 * @return array
	 */
	public static function health( $results ) {
		$checks = self::checks( false );
		$n      = self::score( $checks );
		$label  = __( 'Hardening', 'transara-pro' );
		/* translators: 1: passed, 2: warnings, 3: failed */
		$detail                    = sprintf( __( '%1$d passed, %2$d warnings, %3$d failed (Transara › Hardening).', 'transara-pro' ), $n['pass'], $n['warn'], $n['fail'] );
		$results['trp_hardening'] = array( $n['fail'] || $n['warn'] ? 'warn' : 'ok', $label, $detail );
		// The serious ones are reported on their own, so they are alerted.
		foreach ( array(
			'config_web'  => __( 'wp-config.php readable', 'transara-pro' ),
			'uploads_php' => __( 'PHP runs in uploads', 'transara-pro' ),
		) as $key => $name ) {
			$t = self::test( $key );
			if ( $t && 'fail' === $t[0] ) {
				$results[ 'trp_hardening_' . $key ] = array( 'bad', $name, $t[1] );
			}
		}
		if ( get_option( 'users_can_register' ) && in_array( get_option( 'default_role' ), array( 'administrator', 'editor' ), true ) ) {
			$results['trp_hardening_register'] = array( 'bad', __( 'New users get high rights', 'transara-pro' ), __( 'Anyone can register as administrator or editor. Check Settings › General.', 'transara-pro' ) );
		}
		return $results;
	}

	/*
	 * Admin.
	 */

	/**
	 * Add the Hardening screen.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function pages( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Hardening', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/**
	 * Script for the screen (asks before risky switches are saved).
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE ) ) {
			wp_enqueue_script( 'trp-hardening', TRP_URL . 'assets/js/hardening-admin.js', array(), TRP_VERSION, true );
		}
	}

	/**
	 * Note under the free plugin's header switches when Pro manages the headers.
	 *
	 * @param string $id Section.
	 */
	public static function free_headers_note( $id ) {
		if ( 'headers' === $id && self::on( 'headers_on' ) ) {
			echo '<p class="transara-warn">' . esc_html__( 'Transara Pro manages the security headers (Transara › Hardening), so these two switches have no effect right now.', 'transara-pro' ) . '</p>';
		}
	}

	/**
	 * Address of an action.
	 *
	 * @param string $do   Action.
	 * @param array  $args More arguments.
	 * @return string
	 */
	private static function url( $do, $args = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'trp_hardening', 'do' => $do ), $args ), admin_url( 'admin-post.php' ) ), 'trp_hardening_' . $do );
	}

	/**
	 * A button for an action.
	 *
	 * @param string $do      Action.
	 * @param string $label   Label.
	 * @param string $confirm Question asked first ('' = none).
	 * @param array  $args    More arguments.
	 * @param bool   $primary Primary.
	 * @return string
	 */
	private static function button( $do, $label, $confirm = '', $args = array(), $primary = false ) {
		return '<a class="button button-small' . ( $primary ? ' button-primary' : '' ) . '" href="' . esc_url( self::url( $do, $args ) ) . '"' . ( '' !== $confirm ? ' data-transara-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	/**
	 * Groups on the screen.
	 *
	 * @return array key => [ title, lead ].
	 */
	private static function groups() {
		return array(
			'version'  => array( __( 'WordPress version', 'transara-pro' ), __( 'Attackers look for the version first, then try the holes known for it.', 'transara-pro' ) ),
			'editor'   => array( __( 'File editing', 'transara-pro' ), __( 'Constants in wp-config.php that keep code changes out of the dashboard.', 'transara-pro' ) ),
			'php'      => array( __( 'PHP in uploads and core folders', 'transara-pro' ), __( 'Uploaded files should never run as code.', 'transara-pro' ) ),
			'config'   => array( __( 'wp-config.php and .htaccess', 'transara-pro' ), __( 'wp-config.php holds your database password and secret keys.', 'transara-pro' ) ),
			'files'    => array( __( 'Sensitive files', 'transara-pro' ), __( 'Files that developers and servers leave behind: settings, logs, database dumps and backups.', 'transara-pro' ) ),
			'methods'  => array( __( 'HTTP methods', 'transara-pro' ), __( 'Visitors only need GET and POST.', 'transara-pro' ) ),
			'headers'  => array( __( 'Security headers', 'transara-pro' ), __( 'Instructions your site sends to browsers with every page, login and dashboard screen.', 'transara-pro' ) ),
			'csp'      => array( __( 'Content Security Policy', 'transara-pro' ), __( 'A list of the sites your pages may load files from. Start in report-only mode: nothing is blocked while you collect reports.', 'transara-pro' ) ),
			'https'    => array( __( 'HTTPS', 'transara-pro' ), __( 'Encrypted connections for every page and the dashboard.', 'transara-pro' ) ),
			'mixed'    => array( __( 'Mixed content', 'transara-pro' ), __( 'Images, scripts or styles loaded over http:// on an https:// page: browsers block them or remove the padlock.', 'transara-pro' ) ),
			'cookies'  => array( __( 'Cookies', 'transara-pro' ), __( 'Flags that keep login cookies away from scripts and insecure connections.', 'transara-pro' ) ),
			'prefix'   => array( __( 'Database table prefix', 'transara-pro' ), '' ),
			'salts'    => array( __( 'Security keys and salts', 'transara-pro' ), __( 'Secret values in wp-config.php that protect login cookies.', 'transara-pro' ) ),
			'features' => array( __( 'Unused features', 'transara-pro' ), __( 'Each feature you don\'t use is one less door. All switches are off until you turn them on.', 'transara-pro' ) ),
			'info'     => array( __( 'Server information in headers', 'transara-pro' ), __( 'Version numbers in headers help attackers pick their tools.', 'transara-pro' ) ),
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		Transara_Admin::header( self::PAGE );
		$checks = self::checks();
		$n      = self::score( $checks );
		$groups = self::groups();
		$r      = self::results();
		$total  = max( 1, $n['pass'] + $n['warn'] + $n['fail'] );
		$pct    = (int) round( 100 * ( $n['pass'] + 0.5 * $n['warn'] ) / $total );

		echo '<div class="transara-grid transara-grid--wide"><section class="transara-card transara-stat"><h2>' . esc_html__( 'Hardening score', 'transara-pro' ) . '</h2><p class="transara-big ' . esc_attr( $pct >= 85 ? 'is-ok' : ( $pct < 60 ? 'is-bad' : '' ) ) . '">' . esc_html( (string) $pct ) . '<span style="font-size:16px">/100</span></p>';
		echo '<p><span class="transara-pill is-ok">' . esc_html( sprintf( /* translators: %d: number */ __( '%d passed', 'transara-pro' ), $n['pass'] ) ) . '</span> <span class="transara-pill is-warn">' . esc_html( sprintf( /* translators: %d: number */ __( '%d warnings', 'transara-pro' ), $n['warn'] ) ) . '</span> <span class="transara-pill is-bad">' . esc_html( sprintf( /* translators: %d: number */ __( '%d failed', 'transara-pro' ), $n['fail'] ) ) . '</span></p>';
		echo '<p>' . self::button( 'run_tests', __( 'Run all tests', 'transara-pro' ), '', array(), true ) . ' <span class="description">' . esc_html( $r['time'] ? sprintf( /* translators: %s: time ago */ __( 'Last run %s ago.', 'transara-pro' ), human_time_diff( (int) $r['time'] ) ) : __( 'The tests request your own site a few times (about 20 requests).', 'transara-pro' ) ) . '</span></p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		echo '<section class="transara-card"><h2>' . esc_html__( 'To fix first', 'transara-pro' ) . '</h2>';
		$todo = array();
		foreach ( $checks as $g => $items ) {
			foreach ( $items as $item ) {
				if ( 'fail' === $item['status'] ) {
					$todo[] = '<li><a href="#trp-h-' . esc_attr( $g ) . '">' . esc_html( $groups[ $g ][0] ) . '</a>: ' . esc_html( $item['label'] ) . '</li>';
				}
			}
		}
		echo $todo ? '<ul style="margin:0 0 0 18px;list-style:disc">' . implode( '', $todo ) . '</ul>' : '<p>' . esc_html__( 'Nothing failed. Look at the warnings below when you have time.', 'transara-pro' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		echo '</section></div>';

		echo '<div class="transara-layout"><nav class="transara-side" aria-label="' . esc_attr__( 'Sections', 'transara-pro' ) . '">';
		foreach ( $groups as $g => $info ) {
			echo '<a href="#trp-h-' . esc_attr( $g ) . '">' . esc_html( $info[0] ) . '</a>';
		}
		echo '<a href="#trp-h-rules">' . esc_html__( 'Server rules', 'transara-pro' ) . '</a><a href="#trp-h-backups">' . esc_html__( 'Backups and undo', 'transara-pro' ) . '</a></nav><div class="transara-main">';
		foreach ( $groups as $g => $info ) {
			echo '<section class="transara-card" id="trp-h-' . esc_attr( $g ) . '"><h2>' . esc_html( $info[0] ) . '</h2>';
			if ( '' !== $info[1] ) {
				echo '<p class="transara-card__lead">' . esc_html( $info[1] ) . '</p>';
			}
			self::items( $checks[ $g ] );
			$method = 'section_' . $g;
			if ( method_exists( __CLASS__, $method ) ) {
				call_user_func( array( __CLASS__, $method ) );
			}
			echo '</section>';
		}
		self::rules_card();
		self::backups_card();
		echo '</div></div>';
		Transara_Admin::footer();
	}

	/**
	 * A list of checks.
	 *
	 * @param array $items Items.
	 */
	private static function items( $items ) {
		$pills = array(
			'pass' => array( 'is-ok', __( 'Pass', 'transara-pro' ) ),
			'warn' => array( 'is-warn', __( 'Warning', 'transara-pro' ) ),
			'fail' => array( 'is-bad', __( 'Fail', 'transara-pro' ) ),
			'info' => array( '', __( 'Info', 'transara-pro' ) ),
		);
		echo '<table class="transara-table"><tbody>';
		foreach ( $items as $item ) {
			$p = isset( $pills[ $item['status'] ] ) ? $pills[ $item['status'] ] : $pills['info'];
			echo '<tr><td style="width:80px"><span class="transara-pill ' . esc_attr( $p[0] ) . '">' . esc_html( $p[1] ) . '</span></td><td><strong>' . esc_html( $item['label'] ) . '</strong><br /><span class="description">' . esc_html( $item['detail'] ) . '</span></td><td style="text-align:right">' . implode( ' ', array_filter( $item['buttons'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Buttons are escaped in button().
		}
		echo '</tbody></table>';
	}

	/**
	 * Start a settings form.
	 */
	private static function form_open() {
		echo '<form class="trp-hard-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_hardening" /><input type="hidden" name="do" value="save" />';
		wp_nonce_field( 'trp_hardening_save' );
		echo '<table class="form-table" role="presentation">';
	}

	/**
	 * End a settings form.
	 */
	private static function form_close() {
		echo '</table><p>';
		submit_button( __( 'Save', 'transara-pro' ), 'primary', 'submit', false );
		echo '</p></form>';
	}

	/**
	 * A switch.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $desc  Description.
	 * @param string $risky Question asked before it is turned on ('' = none).
	 */
	private static function check( $key, $label, $desc = '', $risky = '' ) {
		echo '<tr><th scope="row"></th><td><input type="hidden" name="h[' . esc_attr( $key ) . ']" value="0" /><label class="transara-switch"><input type="checkbox" name="h[' . esc_attr( $key ) . ']" value="1"' . checked( self::on( $key ), true, false ) . ( '' !== $risky ? ' data-trp-risky="' . esc_attr( $risky ) . '"' : '' ) . ' /><span class="transara-switch__ui" aria-hidden="true"></span> ' . esc_html( $label ) . '</label>' . ( '' !== $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>';
	}

	/**
	 * A select.
	 *
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $options Options.
	 * @param string $desc    Description.
	 * @param array  $risky   Value => question.
	 */
	private static function select( $key, $label, $options, $desc = '', $risky = array() ) {
		$value = (string) self::get( $key );
		echo '<tr><th scope="row"><label for="trp-h-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><select id="trp-h-' . esc_attr( $key ) . '" name="h[' . esc_attr( $key ) . ']"' . ( $risky ? ' data-trp-risky-values="' . esc_attr( (string) wp_json_encode( $risky ) ) . '"' : '' ) . '>';
		foreach ( $options as $k => $l ) {
			echo '<option value="' . esc_attr( (string) $k ) . '"' . selected( $value, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>' . ( '' !== $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>';
	}

	/**
	 * Check boxes for a list.
	 *
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $options Options.
	 * @param string $desc    Description.
	 */
	private static function multi( $key, $label, $options, $desc = '' ) {
		$value = (array) self::get( $key );
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><input type="hidden" name="h[' . esc_attr( $key ) . '][]" value="" />';
		foreach ( $options as $k => $l ) {
			echo '<label style="display:block;margin:2px 0"><input type="checkbox" name="h[' . esc_attr( $key ) . '][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $value, true ), true, false ) . ' /> ' . esc_html( $l ) . '</label>';
		}
		echo ( '' !== $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>';
	}

	/**
	 * A number.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $unit  Unit.
	 */
	private static function number( $key, $label, $unit ) {
		echo '<tr><th scope="row"><label for="trp-h-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input type="number" class="small-text" min="0" id="trp-h-' . esc_attr( $key ) . '" name="h[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) self::get( $key ) ) . '" /> <span>' . esc_html( $unit ) . '</span></td></tr>';
	}

	/**
	 * Settings: version.
	 */
	private static function section_version() {
		self::form_open();
		self::select(
			'ver_mode',
			__( 'Version in file addresses', 'transara-pro' ),
			array(
				'keep'   => __( 'Leave as it is', 'transara-pro' ),
				'hash'   => __( 'Replace with a code (recommended: browsers still get new files after updates)', 'transara-pro' ),
				'remove' => __( 'Remove', 'transara-pro' ),
			),
			__( 'Applies to files whose version is the WordPress version (WordPress\'s own files and plugins that don\'t set their own). Visitors only; the dashboard is unchanged.', 'transara-pro' )
		);
		self::check( 'generators', __( 'Remove generator tags', 'transara-pro' ), __( 'Removes <meta name="generator"> tags (WordPress, WooCommerce, page builders…) and X-Generator headers.', 'transara-pro' ) );
		self::check( 'readme_auto', __( 'Delete readme.html and license.txt after each WordPress update', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Settings: PHP in core folders.
	 */
	private static function section_php() {
		if ( ! self::apache() || is_multisite() ) {
			return;
		}
		self::form_open();
		self::check( 'internals_rules', __( 'Block WordPress\'s internal PHP files', 'transara-pro' ), __( 'PHP files directly in wp-includes, wp-admin/includes and wp-admin/install.php can no longer be opened from a browser. WordPress loads them itself, so nothing changes for you. (Plugin and theme files are not touched: too many of them are opened directly.)', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Settings: sensitive files.
	 */
	private static function section_files() {
		if ( ! self::apache() ) {
			return;
		}
		self::form_open();
		self::check( 'sensitive_rules', __( 'Block sensitive files', 'transara-pro' ), __( '.git, .svn, .env, composer.json/lock, package.json, *.sql, *.log, *.bak, *.old, *.swp, error_log, debug.log, .user.ini, php.ini, copies of wp-config.php, and xmlrpc.php when XML-RPC is turned off. Adds to the free plugin\'s "Block access to sensitive files".', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Settings: HTTP methods.
	 */
	private static function section_methods() {
		self::form_open();
		self::check( 'methods', __( 'Refuse PUT, DELETE, PATCH and OPTIONS on pages', 'transara-pro' ), __( 'Still allowed for the REST API, admin-ajax and the dashboard. Leave off if an app or service talks to your site in an unusual way.', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Settings: headers.
	 */
	private static function section_headers() {
		self::form_open();
		self::check( 'headers_on', __( 'Manage each header here', 'transara-pro' ), __( 'Replaces the free plugin\'s "Basic security headers" and HSTS switches with the choices below, on pages (also cached ones), the login page and the dashboard.', 'transara-pro' ) );
		self::select(
			'xfo',
			__( 'Framing (X-Frame-Options)', 'transara-pro' ),
			array(
				'SAMEORIGIN' => __( 'Only your own site may show your pages in a frame (recommended)', 'transara-pro' ),
				'DENY'       => __( 'No site may show your pages in a frame', 'transara-pro' ),
				'off'        => __( 'Don\'t send', 'transara-pro' ),
			),
			__( 'Stops other sites from hiding your pages in a frame to trick clicks. With "No site", the dashboard, Customizer and page builders still get "your own site" so their previews keep working. Also sets frame-ancestors in the Content Security Policy.', 'transara-pro' )
		);
		self::check( 'nosniff', __( 'Don\'t let browsers guess file types (X-Content-Type-Options: nosniff)', 'transara-pro' ) );
		self::select( 'referrer', __( 'Referrer-Policy', 'transara-pro' ), self::referrers(), __( 'How much of your page address other sites see when a visitor clicks a link.', 'transara-pro' ) );
		self::multi( 'pp', __( 'Turn off for your pages and embedded content (Permissions-Policy)', 'transara-pro' ), self::pp_features(), __( 'Only turn off what your site never uses: a store with Apple Pay or Google Pay buttons needs Payment Request.', 'transara-pro' ) );
		self::select(
			'coop',
			__( 'Cross-Origin-Opener-Policy', 'transara-pro' ),
			array(
				'off'                      => __( 'Don\'t send (default)', 'transara-pro' ),
				'same-origin-allow-popups' => __( 'same-origin-allow-popups (safe for payment and login pop-ups)', 'transara-pro' ),
				'same-origin'              => __( 'same-origin (can break PayPal and social login pop-ups)', 'transara-pro' ),
			),
			__( 'Separates your pages from windows opened by other sites. Not sent in the dashboard.', 'transara-pro' )
		);
		self::select(
			'corp',
			__( 'Cross-Origin-Resource-Policy', 'transara-pro' ),
			array(
				'off'          => __( 'Don\'t send (default)', 'transara-pro' ),
				'cross-origin' => 'cross-origin',
				'same-site'    => 'same-site',
				'same-origin'  => __( 'same-origin (other sites can\'t embed your pages)', 'transara-pro' ),
			),
			__( 'Which sites may load your pages. Images and files are served by your server directly and are not affected.', 'transara-pro' )
		);
		if ( 0 === strpos( home_url(), 'https://' ) ) {
			self::check( 'hsts', __( 'Always use HTTPS (HSTS)', 'transara-pro' ), __( 'Browsers remember to use only HTTPS for the time chosen below. If HTTPS stops working (an expired certificate), visitors can\'t reach your site at all until it is fixed. Start with a short time.', 'transara-pro' ), __( 'Turn on HSTS? Browsers will refuse to open your site over http:// for the time chosen, even if your certificate breaks. Make sure HTTPS works on every page first.', 'transara-pro' ) );
			self::select( 'hsts_age', __( 'HSTS time', 'transara-pro' ), self::hsts_ages() );
			self::check( 'hsts_sub', __( 'Include subdomains', 'transara-pro' ), __( 'Every subdomain (shop., mail., old test sites…) must also have working HTTPS, or it becomes unreachable.', 'transara-pro' ), __( 'Include all subdomains in HSTS? Every subdomain must have working HTTPS, or browsers will refuse to open it.', 'transara-pro' ) );
			self::check( 'hsts_preload', __( 'Allow preloading', 'transara-pro' ), __( 'Adds "preload" (only with subdomains and at least 1 year) so you can submit your domain to hstspreload.org. Browsers then ship with your domain built in; removal takes months. Only for sites that will use HTTPS forever.', 'transara-pro' ), __( 'Allow HSTS preloading? Once your domain is on the preload list, removing it takes months and any subdomain without HTTPS stops working.', 'transara-pro' ) );
		} else {
			echo '<tr><th scope="row">HSTS</th><td><p class="description">' . esc_html__( 'Available once your site address uses https://.', 'transara-pro' ) . '</p></td></tr>';
		}
		self::form_close();
	}

	/**
	 * Settings and reports: CSP.
	 */
	private static function section_csp() {
		$s = self::settings();
		self::form_open();
		self::check( 'csp_on', __( 'Turn on the Content Security Policy', 'transara-pro' ), __( 'Sent on pages for visitors (also cached pages). Not sent in the dashboard, or to logged-in editors, so page builders keep working.', 'transara-pro' ) );
		self::select(
			'csp_mode',
			__( 'Mode', 'transara-pro' ),
			array(
				'report'  => __( 'Report only: nothing is blocked (start here)', 'transara-pro' ),
				'enforce' => __( 'Block: browsers refuse everything not allowed', 'transara-pro' ),
			),
			__( 'Switch to "Block" when no new reports arrive for a few days of normal visits.', 'transara-pro' ),
			array( 'enforce' => __( 'Start blocking? Anything not in the policy (a new chat widget, an ad script…) will stop working. Check the reports first.', 'transara-pro' ) )
		);
		self::check( 'csp_inline_script', __( 'Allow inline scripts (\'unsafe-inline\')', 'transara-pro' ), __( 'Almost every WordPress site needs this: themes and plugins print small scripts into the page. The safer alternative (nonces) changes on every visit and can\'t work with a page cache, so Transara doesn\'t use it.', 'transara-pro' ) );
		self::check( 'csp_inline_style', __( 'Allow inline styles (\'unsafe-inline\')', 'transara-pro' ), __( 'Needed by the block editor, page builders and most themes.', 'transara-pro' ) );
		self::check( 'csp_eval', __( 'Allow eval (\'unsafe-eval\')', 'transara-pro' ), __( 'Only when reports show "eval" being blocked (some sliders and builders need it).', 'transara-pro' ) );
		self::check( 'csp_img_any', __( 'Allow images from any https:// site', 'transara-pro' ), __( 'Images can\'t run code, and this avoids reports for every embedded picture.', 'transara-pro' ) );
		self::multi(
			'csp_presets',
			__( 'Services you use', 'transara-pro' ),
			array_map(
				static function ( $p ) {
					return $p[0];
				},
				self::presets()
			)
		);
		$hosts = isset( $s['csp_hosts'] ) && is_array( $s['csp_hosts'] ) ? $s['csp_hosts'] : array();
		foreach ( self::directives() as $key => $dir ) {
			echo '<tr><th scope="row"><label for="trp-csp-' . esc_attr( $key ) . '"><code>' . esc_html( $dir ) . '</code></label></th><td><textarea class="large-text code" rows="2" id="trp-csp-' . esc_attr( $key ) . '" name="h[csp_hosts][' . esc_attr( $key ) . ']">' . esc_textarea( implode( "\n", isset( $hosts[ $key ] ) ? (array) $hosts[ $key ] : array() ) ) . '</textarea></td></tr>';
		}
		echo '<tr><th scope="row"></th><td><p class="description">' . esc_html__( 'One site per line (cdn.example.com or *.example.com). Your own site is always allowed.', 'transara-pro' ) . '</p></td></tr>';
		self::form_close();
		echo '<p>' . self::button( 'csp_scan', __( 'Fill in from your pages', 'transara-pro' ), '', array(), true ) . ' <span class="description">' . esc_html__( 'Looks at the home page, latest posts and shop and adds every outside site they load files from.', 'transara-pro' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		if ( get_option( 'trp_hardening_csp_prev' ) ) {
			echo ' ' . self::button( 'csp_undo', __( 'Undo the last change to the lists', 'transara-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		}
		echo '</p>';
		if ( $s['csp_on'] ) {
			echo '<p class="description">' . esc_html__( 'Policy sent now:', 'transara-pro' ) . '</p><textarea class="large-text code" rows="4" readonly>' . esc_textarea( self::csp_policy() ) . '</textarea>';
		}
		self::reports_table();
		echo '<p class="description">' . esc_html__( 'Cached pages: Transara\'s page cache sends the policy with cached pages too. If a server cache or CDN in front of your site keeps old pages, clear it after changes.', 'transara-pro' ) . '</p>';
	}

	/**
	 * Violation reports.
	 */
	private static function reports_table() {
		$data = self::reports();
		echo '<h3>' . esc_html__( 'Reports from browsers', 'transara-pro' ) . '</h3>';
		if ( ! $data['items'] ) {
			echo '<p>' . esc_html( self::on( 'csp_on' ) ? __( 'No reports yet. They appear as visitors browse your site.', 'transara-pro' ) : __( 'Reports are collected while the policy is on.', 'transara-pro' ) ) . '</p>';
			return;
		}
		$items = $data['items'];
		uasort(
			$items,
			static function ( $a, $b ) {
				return $b['n'] - $a['n'];
			}
		);
		$by = array();
		foreach ( $items as $it ) {
			$by[ $it['d'] ] = ( isset( $by[ $it['d'] ] ) ? $by[ $it['d'] ] : 0 ) + $it['n'];
		}
		arsort( $by );
		echo '<p>';
		foreach ( $by as $dir => $count ) {
			echo '<span class="transara-pill">' . esc_html( $dir . ': ' . number_format_i18n( $count ) ) . '</span> ';
		}
		echo self::button( 'csp_clear', __( 'Clear reports', 'transara-pro' ), __( 'Delete all reports?', 'transara-pro' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Blocked', 'transara-pro' ) . '</th><th>' . esc_html__( 'Rule', 'transara-pro' ) . '</th><th>' . esc_html__( 'Times', 'transara-pro' ) . '</th><th>' . esc_html__( 'Last page', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( array_slice( $items, 0, 60, true ) as $key => $it ) {
			$list  = self::dir_key( $it['d'] );
			$allow = '';
			if ( in_array( $it['h'], array( 'inline', 'eval' ), true ) && in_array( $list, array( 'script', 'style' ), true ) ) {
				$allow = self::button( 'csp_allow', 'eval' === $it['h'] ? __( 'Allow eval', 'transara-pro' ) : __( 'Allow inline', 'transara-pro' ), '', array( 'key' => $key ) );
			} elseif ( '' !== $list && ! in_array( $it['h'], array( 'inline', 'eval', 'wasm-eval', 'trusted-types-policy' ), true ) ) {
				$allow = self::button( 'csp_allow', __( 'Allow this site', 'transara-pro' ), '', array( 'key' => $key ), true );
			}
			echo '<tr><td><code>' . esc_html( $it['h'] ) . '</code></td><td><code>' . esc_html( $it['d'] ) . '</code></td><td>' . esc_html( number_format_i18n( $it['n'] ) ) . '</td><td class="description">' . esc_html( $it['p'] ) . ' · ' . esc_html( human_time_diff( (int) $it['t'] ) ) . '</td><td style="text-align:right">' . $allow . ' ' . self::button( 'csp_dismiss', __( 'Dismiss', 'transara-pro' ), '', array( 'key' => $key ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		}
		echo '</tbody></table>';
	}

	/**
	 * Settings: HTTPS.
	 */
	private static function section_https() {
		if ( 0 !== strpos( home_url(), 'https://' ) ) {
			return;
		}
		self::form_open();
		self::check( 'https_redirect', __( 'Send http:// visitors to https://', 'transara-pro' ), __( 'In WordPress and, on Apache and LiteSpeed, in .htaccess (so files and cached pages are covered too). Transara checks the redirect after saving and turns it off again if it loops.', 'transara-pro' ), __( 'Send every http:// visitor to https://? HTTPS was tested; Transara turns this off again if the site starts redirecting in a loop.', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Settings and list: mixed content.
	 */
	private static function section_mixed() {
		self::form_open();
		self::check( 'mixed_fix', __( 'Fix links to your own site', 'transara-pro' ), __( 'http:// addresses of your own site become https:// in pages, post content and widgets as they are shown. Nothing in the database is changed (that would be risky for settings saved by plugins), so turning this off undoes it. Only works when your site address uses https://.', 'transara-pro' ) );
		self::check( 'csp_upgrade', __( 'Ask browsers to load every file over HTTPS (upgrade-insecure-requests)', 'transara-pro' ), __( 'Fixes files from other sites that also work over https://. Files that only exist over http:// stop loading. Sent on HTTPS sites only.', 'transara-pro' ) );
		self::form_close();
		$mix = get_option( self::MIXED, array() );
		if ( ! is_array( $mix ) || empty( $mix['pages'] ) ) {
			return;
		}
		/* translators: %s: time ago */
		echo '<p class="description">' . esc_html( sprintf( __( 'Scanned %s ago.', 'transara-pro' ), human_time_diff( (int) $mix['time'] ) ) ) . '</p><table class="transara-table"><thead><tr><th>' . esc_html__( 'Page', 'transara-pro' ) . '</th><th>' . esc_html__( 'Your site', 'transara-pro' ) . '</th><th>' . esc_html__( 'Other sites', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $mix['pages'] as $url => $row ) {
			$list = static function ( $urls ) {
				return $urls ? '<details><summary>' . esc_html( number_format_i18n( count( $urls ) ) ) . '</summary><code style="display:block;white-space:pre-wrap;word-break:break-all">' . esc_html( implode( "\n", $urls ) ) . '</code></details>' : '0';
			};
			echo '<tr><td><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( (string) wp_parse_url( $url, PHP_URL_PATH ) ) . '</a>' . ( $row['ok'] ? '' : ' <span class="description">' . esc_html__( '(could not be loaded)', 'transara-pro' ) . '</span>' ) . '</td><td>' . $list( $row['own'] ) . '</td><td>' . $list( $row['external'] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $list.
		}
		echo '</tbody></table><p class="description">' . esc_html__( 'Files from other sites: change the address to https:// in the post or widget, or remove them if that site has no HTTPS.', 'transara-pro' ) . '</p>';
	}

	/**
	 * Settings: cookies.
	 */
	private static function section_cookies() {
		self::form_open();
		self::check( 'cookie_samesite', __( 'SameSite=Lax for login cookies', 'transara-pro' ), __( 'Login cookies are not sent when another site submits a form to yours, which blocks a whole class of attacks. Also marks the logged-in cookie Secure on HTTPS.', 'transara-pro' ) );
		self::check( 'session_ini', __( 'Safe flags for PHP sessions', 'transara-pro' ), __( 'For plugins that use PHP sessions: HttpOnly, SameSite=Lax, Secure on HTTPS, and strict mode.', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Advice: table prefix.
	 */
	private static function section_prefix() {
		global $wpdb;
		if ( 'wp_' !== $wpdb->base_prefix ) {
			return;
		}
		echo '<details><summary>' . esc_html__( 'How to change the prefix safely (by hand)', 'transara-pro' ) . '</summary><ol style="margin-left:18px">';
		foreach ( array(
			__( 'Make a full backup of the database and files, and put the site in maintenance mode.', 'transara-pro' ),
			__( 'Rename every table that starts with wp_ to the new prefix (for example wp7k_) in phpMyAdmin or with RENAME TABLE.', 'transara-pro' ),
			__( 'In the new options table, rename the option wp_user_roles to wp7k_user_roles.', 'transara-pro' ),
			__( 'In the new usermeta table, rename every meta_key that starts with wp_ (wp_capabilities, wp_user_level and others) to the new prefix.', 'transara-pro' ),
			__( 'Change $table_prefix in wp-config.php to the new prefix.', 'transara-pro' ),
			__( 'Log in and check the site. If anything is wrong, restore the backup.', 'transara-pro' ),
		) as $step ) {
			echo '<li>' . esc_html( $step ) . '</li>';
		}
		echo '</ol><p class="description">' . esc_html__( 'Transara doesn\'t do this automatically: one mistake locks everyone out. On a site that is kept up to date, the gain is small.', 'transara-pro' ) . '</p></details>';
	}

	/**
	 * Settings: salts.
	 */
	private static function section_salts() {
		self::form_open();
		self::number( 'salt_age', __( 'Warn when the keys are older than', 'transara-pro' ), __( 'days', 'transara-pro' ) );
		self::number( 'salt_rotate', __( 'Make new keys automatically every', 'transara-pro' ), __( 'days (0 = never). Everyone is logged out each time.', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Settings: unused features.
	 */
	private static function section_features() {
		self::form_open();
		self::check( 'no_oembed', __( 'Turn off embed discovery', 'transara-pro' ), __( 'Removes the oEmbed links and the embed script, so other sites can\'t embed your posts. YouTube and other embeds in your own posts still work.', 'transara-pro' ) );
		self::check( 'no_feeds', __( 'Turn off RSS feeds', 'transara-pro' ), __( 'Feed addresses go to the home page. Leave on if people or services (podcasts, newsletters) read your feed.', 'transara-pro' ) );
		self::check( 'no_comments', __( 'Turn off comments on the whole site', 'transara-pro' ), __( 'Closes comments and pingbacks everywhere, hides existing comments and removes Comments from the dashboard menu. Comments stay in the database; turn this off to bring them back.', 'transara-pro' ) );
		self::check( 'no_app_passwords', __( 'Turn off application passwords', 'transara-pro' ), __( 'Apps and services can\'t log in with application passwords. Leave on if you use the WordPress app, Zapier or similar.', 'transara-pro' ) );
		self::check( 'no_head_links', __( 'Remove extra links from page headers', 'transara-pro' ), __( 'RSD, Windows Live Writer, shortlink and REST API links in the page source and headers.', 'transara-pro' ) );
		self::check( 'no_self_ping', __( 'No pingbacks to your own posts', 'transara-pro' ), __( 'Linking to your own post no longer adds a comment to it.', 'transara-pro' ) );
		self::check( 'no_jq_migrate', __( 'Remove jQuery Migrate for visitors', 'transara-pro' ), __( 'A helper for very old jQuery code. Check your pages after turning it off: old sliders or menus may stop working.', 'transara-pro' ) );
		self::check( 'no_dashicons', __( 'Don\'t load Dashicons for visitors', 'transara-pro' ), __( 'The dashboard icon font, loaded on pages by some themes without need. Kept when a plugin depends on it.', 'transara-pro' ) );
		if ( function_exists( 'wp_is_block_theme' ) && ! wp_is_block_theme() ) {
			self::check( 'no_block_css', __( 'Don\'t load block styles (classic theme)', 'transara-pro' ), __( 'Your theme is a classic theme. Only turn this on if your posts were not written with the block editor, or they will lose their layout.', 'transara-pro' ) );
		}
		self::select(
			'core_updates',
			__( 'Automatic WordPress updates', 'transara-pro' ),
			array(
				'default' => __( 'Leave as WordPress decides', 'transara-pro' ),
				'minor'   => __( 'Security and maintenance updates only', 'transara-pro' ),
				'all'     => __( 'All updates, also new major versions', 'transara-pro' ),
				'off'     => __( 'None (not recommended: security fixes wait for you)', 'transara-pro' ),
			),
			__( 'Emojis and the Heartbeat are in the free plugin (Speed › Files and Housekeeping).', 'transara-pro' ),
			array( 'off' => __( 'Turn off automatic WordPress updates? Security fixes will then only arrive when you update by hand.', 'transara-pro' ) )
		);
		self::form_close();
	}

	/**
	 * Settings: server information.
	 */
	private static function section_info() {
		self::form_open();
		self::check( 'clean_headers', __( 'Remove version information from headers', 'transara-pro' ), __( 'X-Powered-By (PHP version), X-Pingback, the shortlink and REST API Link headers and X-Redirect-By. On Apache and LiteSpeed also through .htaccess, so files are covered too.', 'transara-pro' ) );
		self::form_close();
		echo '<p class="description">' . esc_html__( 'Your host can also hide the server version (Apache: ServerTokens Prod and ServerSignature Off; Nginx: server_tokens off) and PHP\'s (expose_php = Off). These settings are not allowed in .htaccess on most hosts, so Transara doesn\'t write them.', 'transara-pro' ) . '</p>';
	}

	/**
	 * Server rules: what is in .htaccess, or the Nginx lines.
	 */
	private static function rules_card() {
		echo '<section class="transara-card" id="trp-h-rules"><h2>' . esc_html__( 'Server rules', 'transara-pro' ) . '</h2>';
		if ( self::apache() ) {
			$ht      = self::htaccess_path();
			$text    = is_file( $ht ) ? (string) self::fs()->get_contents( $ht ) : '';
			$written = false !== strpos( $text, '# BEGIN ' . self::MARKER );
			echo '<p class="transara-card__lead">' . esc_html( $written ? __( 'These rules are at the top of your .htaccess file, in the "Transara Pro" block (before WordPress\'s own rules, so they apply to every request). They follow your choices on this screen.', 'transara-pro' ) : __( 'Nothing is written yet. The block is written the next time you save on this screen.', 'transara-pro' ) ) . '</p>';
			echo '<textarea class="large-text code" rows="12" readonly>' . esc_textarea( implode( "\n", self::rules() ) ) . '</textarea><p>';
			echo self::button( 'rules_write', __( 'Write the rules now', 'transara-pro' ), __( 'Write the Transara Pro block to .htaccess? A backup is made first, and the old file is put back if the site stops working.', 'transara-pro' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
			if ( $written ) {
				echo self::button( 'rules_remove', __( 'Remove the block', 'transara-pro' ), __( 'Remove the Transara Pro block from .htaccess?', 'transara-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
			}
			echo '</p><details><summary>' . esc_html__( 'The same rules for Nginx', 'transara-pro' ) . '</summary>';
		} else {
			echo '<p class="transara-card__lead">' . esc_html__( 'Your server (Nginx or another) doesn\'t read .htaccess. Ask your host to add these lines; Transara\'s PHP-level protections (HTTP methods, headers, the policy, HTTPS redirect for WordPress pages) work without them.', 'transara-pro' ) . '</p><details open><summary>' . esc_html__( 'Nginx', 'transara-pro' ) . '</summary>';
		}
		echo '<textarea class="large-text code" rows="16" readonly>' . esc_textarea( self::nginx() ) . '</textarea></details></section>';
	}

	/**
	 * Backups and undo.
	 */
	private static function backups_card() {
		echo '<section class="transara-card" id="trp-h-backups"><h2>' . esc_html__( 'Backups and undo', 'transara-pro' ) . '</h2><p class="transara-card__lead">' . esc_html__( 'Every file Transara changes or deletes here is copied first to a protected folder (wp-content/trp-safe-…, closed to the web). Put any of them back with one click.', 'transara-pro' ) . '</p>';
		$list = array_reverse( self::backups() );
		if ( ! $list ) {
			echo '<p>' . esc_html__( 'No backups yet.', 'transara-pro' ) . '</p></section>';
			return;
		}
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'File', 'transara-pro' ) . '</th><th>' . esc_html__( 'When', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $list as $b ) {
			$moved = 'moved' === $b['kind'];
			echo '<tr><td><code>' . esc_html( str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $b['path'] ) ) ) . '</code> <span class="description">' . esc_html( $moved ? __( '(deleted by Transara)', 'transara-pro' ) : __( '(copy before a change)', 'transara-pro' ) ) . '</span></td><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' H:i', (int) $b['time'] ) ) . '</td><td style="text-align:right">' . self::button( 'restore', $moved ? __( 'Put back', 'transara-pro' ) : __( 'Restore this version', 'transara-pro' ), __( 'Put this version back? The current file is backed up first.', 'transara-pro' ), array( 'id' => $b['id'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		}
		echo '</tbody></table></section>';
	}

	/*
	 * Actions.
	 */

	/**
	 * All actions of the screen.
	 */
	public static function handle() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		$do = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked right below for this action.
		check_admin_referer( 'trp_hardening_' . $do );
		$back  = admin_url( 'admin.php?page=' . self::PAGE );
		$flash = static function ( $result, $ok, $anchor = '' ) use ( &$back ) {
			if ( true === $result ) {
				Transara_Admin::flash( $ok );
			} elseif ( is_string( $result ) && '' !== $result ) {
				Transara_Admin::flash( $result, 'error' );
			}
			if ( '' !== $anchor ) {
				$back .= '#trp-h-' . $anchor;
			}
		};
		switch ( $do ) {
			case 'save':
				$anchor = self::save();
				$back  .= '' !== $anchor ? '#trp-h-' . $anchor : '';
				break;
			case 'run_tests':
				self::run_tests();
				Transara_Admin::flash( __( 'Tests done.', 'transara-pro' ) );
				break;
			case 'test_uploads':
				self::store( self::test_uploads() );
				$flash( true, __( 'Uploads folder tested. The test file was deleted.', 'transara-pro' ), 'php' );
				break;
			case 'check_headers':
				self::store( self::test_headers() );
				$flash( true, __( 'Headers checked.', 'transara-pro' ), 'headers' );
				break;
			case 'test_https':
				self::store( self::test_https() );
				$flash( true, __( 'HTTPS tested.', 'transara-pro' ), 'https' );
				break;
			case 'scan_mixed':
				self::scan_mixed();
				$flash( true, __( 'Pages scanned.', 'transara-pro' ), 'mixed' );
				break;
			case 'free_uploads':
				if ( class_exists( 'Transara_Settings' ) ) {
					Transara_Settings::update( array( 'block_php_uploads' => 1 ) );
					self::store( self::test_uploads() );
				}
				$flash( true, __( 'Transara\'s "Block PHP files in the uploads folder" is on, and the folder was tested again.', 'transara-pro' ), 'php' );
				break;
			case 'move_readme':
				foreach ( array( 'readme.html', 'license.txt' ) as $file ) {
					self::move_away( ABSPATH . $file, $file );
				}
				$flash( true, __( 'readme.html and license.txt were moved to the backup folder.', 'transara-pro' ), 'version' );
				break;
			case 'move_file':
				$key    = isset( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : '';
				$copies = self::config_copies();
				$flash( isset( $copies[ $key ] ) && self::move_away( $copies[ $key ], basename( $copies[ $key ] ) ) ? true : __( 'The file could not be moved.', 'transara-pro' ), __( 'The copy was moved to the backup folder.', 'transara-pro' ), 'config' );
				break;
			case 'restore':
				$id = isset( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : '';
				$flash( self::restore( $id ), __( 'The file was put back.', 'transara-pro' ), 'backups' );
				break;
			case 'file_edit_on':
				$flash( self::config_set( array( 'DISALLOW_FILE_EDIT' => true ) ), __( 'DISALLOW_FILE_EDIT was added to wp-config.php.', 'transara-pro' ), 'editor' );
				break;
			case 'file_edit_off':
				$flash( self::config_remove( array( 'DISALLOW_FILE_EDIT' ) ), __( 'DISALLOW_FILE_EDIT was removed from wp-config.php.', 'transara-pro' ), 'editor' );
				break;
			case 'ssl_admin_on':
				$t = self::test_https();
				self::store( $t );
				$ok = isset( $t['https_works'] ) && 'pass' === $t['https_works'][0];
				$flash( $ok ? self::config_set( array( 'FORCE_SSL_ADMIN' => true ) ) : __( 'HTTPS does not work right now, so FORCE_SSL_ADMIN was not added.', 'transara-pro' ), __( 'FORCE_SSL_ADMIN was added to wp-config.php.', 'transara-pro' ), 'https' );
				break;
			case 'ssl_admin_off':
				$flash( self::config_remove( array( 'FORCE_SSL_ADMIN' ) ), __( 'FORCE_SSL_ADMIN was removed from wp-config.php.', 'transara-pro' ), 'https' );
				break;
			case 'https_urls':
				$back = self::switch_https( $back );
				break;
			case 'https_urls_back':
				$prev = get_option( 'trp_hardening_prev' );
				if ( is_array( $prev ) && ! empty( $prev['home'] ) && ! empty( $prev['siteurl'] ) ) {
					update_option( 'home', esc_url_raw( $prev['home'] ) );
					update_option( 'siteurl', esc_url_raw( $prev['siteurl'] ) );
					delete_option( 'trp_hardening_prev' );
					self::update(
						array(
							'https_redirect' => 0,
							'hsts'           => 0,
						)
					);
					self::write_rules();
					self::rewrite_dropin();
					Transara_Admin::flash( __( 'The site address is back to http://.', 'transara-pro' ) );
					$back = set_url_scheme( $back, 'http' );
				}
				break;
			case 'chmod_config':
				$flash( self::fix_perms( self::config_path(), array( 0600, 0640 ) ), __( 'wp-config.php permissions were tightened.', 'transara-pro' ), 'config' );
				break;
			case 'chmod_htaccess':
				$flash( self::fix_perms( self::htaccess_path(), array( 0644 ) ), __( '.htaccess permissions were set to 644.', 'transara-pro' ), 'config' );
				break;
			case 'salts':
				$done = self::regenerate_salts();
				if ( true === $done ) {
					Transara_Admin::flash( __( 'New keys and salts are in wp-config.php. Everyone was logged out; please log in again.', 'transara-pro' ) );
					wp_safe_redirect( wp_login_url( $back . '#trp-h-salts' ) );
					exit;
				}
				$flash( $done, '', 'salts' );
				break;
			case 'reg_fix':
				update_option( 'default_role', 'subscriber' );
				$flash( true, __( 'New users now get the Subscriber role.', 'transara-pro' ), 'features' );
				break;
			case 'rules_write':
				$flash( self::write_rules(), __( 'The rules were written to .htaccess.', 'transara-pro' ), 'rules' );
				break;
			case 'rules_remove':
				$flash( self::write_rules( true ), __( 'The Transara Pro block was removed from .htaccess.', 'transara-pro' ), 'rules' );
				break;
			case 'csp_scan':
				$found = self::scan_hosts();
				$added = self::csp_add( $found );
				/* translators: %d: number of sites */
				$flash( true, $added ? sprintf( _n( '%d outside site was added to the policy lists.', '%d outside sites were added to the policy lists.', $added, 'transara-pro' ), $added ) : __( 'No new outside sites found.', 'transara-pro' ), 'csp' );
				break;
			case 'csp_undo':
				$prev = get_option( 'trp_hardening_csp_prev' );
				if ( is_array( $prev ) ) {
					self::update( $prev );
					delete_option( 'trp_hardening_csp_prev' );
					self::after_change();
				}
				$flash( true, __( 'The policy lists are back as they were.', 'transara-pro' ), 'csp' );
				break;
			case 'csp_allow':
			case 'csp_dismiss':
				$key  = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
				$data = self::reports();
				if ( isset( $data['items'][ $key ] ) ) {
					$it = $data['items'][ $key ];
					if ( 'csp_allow' === $do ) {
						self::csp_allow( $it['d'], $it['h'] );
					}
					unset( $data['items'][ $key ] );
					update_option( self::REPORTS, $data, false );
				}
				$flash( true, 'csp_allow' === $do ? __( 'Allowed. Reports for it will stop.', 'transara-pro' ) : __( 'Report dismissed.', 'transara-pro' ), 'csp' );
				break;
			case 'csp_clear':
				delete_option( self::REPORTS );
				$flash( true, __( 'Reports cleared.', 'transara-pro' ), 'csp' );
				break;
		}
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Save a settings form.
	 *
	 * @return string Section to go back to.
	 */
	private static function save() {
		$in    = isset( $_POST['h'] ) && is_array( $_POST['h'] ) ? wp_unslash( $_POST['h'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in handle(); each value is cleaned by its type below.
		$old   = self::settings();
		$def   = self::defaults();
		$new   = array();
		$first = '';
		foreach ( self::types() as $key => $type ) {
			if ( array_key_exists( $key, $in ) ) {
				$new[ $key ] = self::clean( $type, $in[ $key ], $def[ $key ] );
				$first       = '' === $first ? $key : $first;
			}
		}
		$https = 0 === strpos( home_url(), 'https://' );
		if ( ! empty( $new['https_redirect'] ) && empty( $old['https_redirect'] ) ) {
			$t = self::test_https();
			self::store( $t );
			if ( ! $https || ! isset( $t['https_works'] ) || 'pass' !== $t['https_works'][0] ) {
				$new['https_redirect'] = 0;
				Transara_Admin::flash( __( 'HTTPS does not work right now, so the redirect was not turned on.', 'transara-pro' ), 'error' );
			}
		}
		if ( ! empty( $new['hsts'] ) && ! $https ) {
			$new['hsts'] = 0;
		}
		self::update( $new );
		self::after_change();
		// Check the redirect doesn't loop; turn it off again when it does.
		if ( ! empty( $new['https_redirect'] ) && empty( $old['https_redirect'] ) ) {
			$res = self::request( set_url_scheme( home_url( '/' ), 'http' ), array( 'redirection' => 5 ) );
			if ( is_wp_error( $res ) && false !== stripos( $res->get_error_message(), 'redirect' ) ) {
				self::update( array( 'https_redirect' => 0 ) );
				self::after_change();
				Transara_Admin::flash( __( 'The site started redirecting in a loop (your host or CDN may already handle HTTPS), so the redirect was turned off again.', 'transara-pro' ), 'error' );
			}
		}
		Transara_Admin::flash( __( 'Saved. The cache was cleared so visitors get the change.', 'transara-pro' ) );
		$map = array(
			'ver_mode'        => 'version',
			'internals_rules' => 'php',
			'sensitive_rules' => 'files',
			'methods'         => 'methods',
			'headers_on'      => 'headers',
			'csp_on'          => 'csp',
			'https_redirect'  => 'https',
			'mixed_fix'       => 'mixed',
			'cookie_samesite' => 'cookies',
			'salt_age'        => 'salts',
			'no_oembed'       => 'features',
			'clean_headers'   => 'info',
		);
		return isset( $map[ $first ] ) ? $map[ $first ] : '';
	}

	/**
	 * After settings change: .htaccess block, the cache drop-in (headers of cached pages), the cache.
	 */
	private static function after_change() {
		$done = self::write_rules();
		if ( is_string( $done ) && '' !== $done ) {
			Transara_Admin::flash( $done, 'warning' );
		}
		self::rewrite_dropin();
	}

	/**
	 * Add hosts to the CSP lists (the old lists are kept for "undo").
	 *
	 * @param array $found List key => hosts.
	 * @return int Number added.
	 */
	private static function csp_add( $found ) {
		$s     = self::settings();
		$hosts = is_array( $s['csp_hosts'] ) ? $s['csp_hosts'] : array();
		$have  = self::csp_sources();
		$added = 0;
		foreach ( $found as $key => $list ) {
			if ( ! isset( $have[ $key ] ) || ( 'img' === $key && $s['csp_img_any'] ) ) {
				continue;
			}
			foreach ( self::clean_hosts( $list ) as $h ) {
				if ( ! in_array( $h, $have[ $key ], true ) ) {
					$hosts[ $key ]   = isset( $hosts[ $key ] ) ? (array) $hosts[ $key ] : array();
					$hosts[ $key ][] = $h;
					$have[ $key ][]  = $h;
					++$added;
				}
			}
		}
		if ( $added ) {
			update_option( 'trp_hardening_csp_prev', array( 'csp_hosts' => $s['csp_hosts'] ), false );
			self::update( array( 'csp_hosts' => $hosts ) );
			self::after_change();
		}
		return $added;
	}

	/**
	 * Allow what a report blocked.
	 *
	 * @param string $dir  Directive.
	 * @param string $host Host or inline / eval / data / blob.
	 */
	private static function csp_allow( $dir, $host ) {
		$key = self::dir_key( $dir );
		if ( 'inline' === $host && in_array( $key, array( 'script', 'style' ), true ) ) {
			self::update( array( 'csp_inline_' . $key => 1 ) );
		} elseif ( 'eval' === $host && 'script' === $key ) {
			self::update( array( 'csp_eval' => 1 ) );
		} elseif ( '' !== $key ) {
			self::csp_add( array( $key => array( in_array( $host, array( 'data', 'blob' ), true ) ? $host . ':' : $host ) ) );
			return;
		}
		self::after_change();
	}

	/**
	 * Tighten permissions: try each mode, keep the first that leaves the file readable and the site
	 * working, otherwise put the old permissions back.
	 *
	 * @param string $path  File.
	 * @param int[]  $modes Modes to try.
	 * @return true|string Error.
	 */
	private static function fix_perms( $path, $modes ) {
		if ( '' === $path || ! is_file( $path ) ) {
			return __( 'File not found.', 'transara-pro' );
		}
		$fs  = self::fs();
		$old = fileperms( $path ) & 0777;
		foreach ( $modes as $mode ) {
			if ( ! $fs->chmod( $path, $mode ) ) {
				continue;
			}
			clearstatcache( true, $path );
			if ( is_readable( $path ) && self::probe_status( home_url( '/' ) ) < 500 ) {
				return true;
			}
		}
		$fs->chmod( $path, $old );
		return __( 'The permissions could not be changed safely (the server may need others). They were left as they were; ask your host.', 'transara-pro' );
	}

	/**
	 * Switch the site address to https:// after testing that HTTPS works.
	 *
	 * @param string $back Return address.
	 * @return string Return address.
	 */
	private static function switch_https( $back ) {
		$t = self::test_https();
		self::store( $t );
		if ( ! isset( $t['https_works'] ) || 'pass' !== $t['https_works'][0] || defined( 'WP_HOME' ) || defined( 'WP_SITEURL' ) || is_multisite() ) {
			Transara_Admin::flash( __( 'HTTPS was tested and does not work (or the address is set in wp-config.php), so nothing was changed.', 'transara-pro' ), 'error' );
			return $back;
		}
		update_option(
			'trp_hardening_prev',
			array(
				'home'    => get_option( 'home' ),
				'siteurl' => get_option( 'siteurl' ),
			),
			false
		);
		update_option( 'home', set_url_scheme( get_option( 'home' ), 'https' ) );
		update_option( 'siteurl', set_url_scheme( get_option( 'siteurl' ), 'https' ) );
		self::rewrite_dropin();
		Transara_Admin::flash( __( 'Your site now uses https://. If something looks wrong, click "Switch back to http://" on the Hardening screen.', 'transara-pro' ) );
		return set_url_scheme( $back, 'https' );
	}
}
