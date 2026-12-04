<?php
/**
 * Web application firewall: a layer on top of the Pro firewall. It looks inside each request (address,
 * parameters, form posts, JSON and cookies) for SQL injection, script injection, file inclusion and
 * command injection; refuses requests for sensitive files and scanner tools; checks visitors against
 * public lists of known attackers; protects XML-RPC, the REST API and comments; turns off trackbacks;
 * limits floods ("under attack" mode with a small browser check); and keeps a searchable event log.
 *
 * The request checks run on the firewall's 'trp_firewall_early' action, so they only run while the
 * firewall is on, never for logged-in administrators, and never for addresses on the "Never block" list.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Web application firewall.
 */
class TRP_Waf {

	const OPTION  = 'trp_waf';
	const RULES   = 'trp_waf_rules';
	const HITS    = 'trp_waf_hits';
	const IPDB    = 'trp_waf_ipdb';
	const ADMINS  = 'trp_waf_admin_ips';
	const ATTACK  = 'trp_waf_attack_until';
	const CRON    = 'trp_waf_daily';
	const END     = 'trp_waf_attack_end';
	const COOKIE  = 'trp_pass';
	const PAGE    = 'transara-firewall';
	const MAXBODY = 65536;

	/**
	 * Logged-in user id read from the login cookie (null = not read yet).
	 *
	 * @var int|null
	 */
	private static $uid = null;

	/**
	 * Rule groups an "allow" custom rule switched off for this request.
	 *
	 * @var string[]
	 */
	private static $skip = array();

	/**
	 * Groups already logged in this request (log-only mode).
	 *
	 * @var array
	 */
	private static $logged = array();

	/**
	 * Whether the outside REST request was checked already.
	 *
	 * @var bool
	 */
	private static $rest_seen = false;

	/**
	 * Settings cache.
	 *
	 * @var array|null
	 */
	private static $settings = null;

	/*
	 * Settings.
	 */

	/**
	 * Built-in rule groups: key => [ label, description, default on, default mode ].
	 *
	 * @return array
	 */
	public static function groups() {
		return array(
			'sqli'       => array( __( 'SQL injection', 'transara-pro' ), __( 'Database attacks such as UNION SELECT, SLEEP(), information_schema and stacked queries, also when hidden with encoding or comments.', 'transara-pro' ), 1, 'block' ),
			'xss'        => array( __( 'Script injection (XSS)', 'transara-pro' ), __( 'Script tags, event handlers such as onload=, javascript: and data:text/html links.', 'transara-pro' ), 1, 'block' ),
			'lfi'        => array( __( 'File inclusion and path traversal', 'transara-pro' ), __( '../../ paths, /etc/passwd, php:// and other wrappers, remote file includes.', 'transara-pro' ), 1, 'block' ),
			'cmd'        => array( __( 'Code and command injection', 'transara-pro' ), __( 'PHP code, eval(), base64_decode(), shell commands such as ;wget, |sh, `...` and $(...).', 'transara-pro' ), 1, 'block' ),
			'url'        => array( __( 'Requests for sensitive files', 'transara-pro' ), __( '.env, .git, wp-config backups, phpinfo, database dumps, known web shells (wso, c99, r57, alfa), adminer.php and the phpunit eval-stdin hole.', 'transara-pro' ), 1, 'block' ),
			'ua_scanner' => array( __( 'Scanner tools', 'transara-pro' ), __( 'Attack scanners such as Nuclei, sqlmap, Nikto, WPScan, ffuf and ZGrab.', 'transara-pro' ), 1, 'block' ),
			'ua_empty'   => array( __( 'Empty browser name', 'transara-pro' ), __( 'Requests that send no user agent at all. Real browsers always send one. Starts in "log only" because some server-to-server calls send none.', 'transara-pro' ), 1, 'log' ),
			'ua_library' => array( __( 'Scripts and code libraries', 'transara-pro' ), __( 'python-requests, curl, Go-http-client, libwww-perl and similar. Off by default: payment services, apps and other integrations often use them.', 'transara-pro' ), 0, 'block' ),
			'iplist'     => array( __( 'Known malicious addresses', 'transara-pro' ), __( 'Addresses on the public block lists chosen in the IP lists tab.', 'transara-pro' ), 1, 'block' ),
		);
	}

	/**
	 * Public block lists: key => [ label, address, on by default, request headers (optional) ].
	 *
	 * @return array
	 */
	public static function sources() {
		/**
		 * Public block lists: key => [ label, address, on by default ].
		 *
		 * @param array $sources Sources.
		 */
		return (array) apply_filters( 'trp_waf_sources', array(
			'firehol'  => array( 'FireHOL level 1', 'https://iplists.firehol.org/files/firehol_level1.netset', 1 ),
			'spamhaus' => array( 'Spamhaus DROP', 'https://www.spamhaus.org/drop/drop.txt', 1 ),
			// Through GitHub's API (the raw file host is the same list).
			'ipsum'    => array( 'IPsum (level 3 and up)', 'https://api.github.com/repos/stamparm/ipsum/contents/levels/3.txt', 0, array( 'Accept' => 'application/vnd.github.raw' ) ),
			'et'       => array( 'Emerging Threats compromised IPs', 'https://rules.emergingthreats.net/blockrules/compromised-ips.txt', 0 ),
			)
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		// Kept free of translated text: settings are read before translations may load.
		$g = array();
		foreach ( array( 'sqli' => 1, 'xss' => 1, 'lfi' => 1, 'cmd' => 1, 'url' => 1, 'ua_scanner' => 1, 'ua_empty' => 'log', 'ua_library' => 0, 'iplist' => 1 ) as $key => $on ) {
			$g[ $key ] = array(
				'on'   => $on ? 1 : 0,
				'mode' => 'log' === $on ? 'log' : 'block',
			);
		}
		$sources = array();
		foreach ( self::sources() as $key => $source ) {
			$sources[ $key ] = $source[2];
		}
		return array(
			'g'             => $g,
			'excl'          => array( '/wc-api/', 'wc-api=', '/wp-json/wc/', '/wp-json/wc-', '/wp-json/wc-stripe/', '/wp-json/stripe', '/wp-json/paypal', '/wp-json/razorpay', 'paypal_ipn', '/wp-json/mollie' ),
			'ua_allow'      => array( 'WordPress/', 'WooCommerce', 'Jetpack', 'Stripe', 'PayPal' ),
			'sources'       => $sources,
			'xr_multicall'  => 1,
			'xr_login'      => 5,
			'xr_pingback'   => 1,
			'xr_jetpack'    => 0,
			'rest_mode'     => 'open',
			'rest_allow'    => array( 'contact-form-7', 'wc/store', 'oembed' ),
			'rest_block'    => array(),
			'rest_index'    => 0,
			'rest_rate'     => 0,
			'cm_on'         => 1,
			'cm_honeypot'   => 1,
			'cm_time'       => 1,
			'cm_direct'     => 0,
			'cm_links'      => 5,
			'cm_words'      => array(),
			'cm_iplist'     => 1,
			'cm_close_days' => 0,
			'pings_off'     => 0,
			'dd_page'       => 0,
			'dd_post'       => 60,
			'dd_login'      => 20,
			'dd_search'     => 30,
			'dd_cron'       => 30,
			'dd_ajax'       => 0,
			'dd_subnet'     => 0,
			'attack'        => 0,
			'attack_auto'   => 0,
			'cron_block'    => 0,
			'log_days'      => 30,
			'log_max'       => 60,
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		if ( null !== self::$settings ) {
			return self::$settings;
		}
		$d = self::defaults();
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		$out = array_merge( $d, $s );
		foreach ( array( 'g', 'sources' ) as $key ) {
			$out[ $key ] = array_merge( $d[ $key ], isset( $s[ $key ] ) && is_array( $s[ $key ] ) ? $s[ $key ] : array() );
		}
		foreach ( $d['g'] as $key => $group ) {
			$out['g'][ $key ] = array_merge( $group, is_array( $out['g'][ $key ] ) ? $out['g'][ $key ] : array() );
		}
		self::$settings = $out;
		return $out;
	}

	/**
	 * Save settings.
	 *
	 * @param array $s Settings.
	 */
	private static function put( $s ) {
		update_option( self::OPTION, $s );
		self::$settings = null;
	}

	/**
	 * Whether a rule group is on.
	 *
	 * @param string $key Group.
	 * @return bool
	 */
	private static function group_on( $key ) {
		$s = self::settings();
		return ! empty( $s['g'][ $key ]['on'] ) && ! in_array( $key, self::$skip, true );
	}

	/*
	 * Hooks.
	 */

	/**
	 * Hook up (runs on plugins_loaded, priority 20, when the license is valid).
	 */
	public static function init() {
		$s = self::settings();
		add_filter( 'trp_firewall_tabs', array( __CLASS__, 'tabs' ) );
		add_action( 'trp_firewall_overview', array( __CLASS__, 'overview' ) );
		add_filter( 'trp_fw_events_max', array( __CLASS__, 'events_max' ) );
		add_action( self::CRON, array( __CLASS__, 'daily' ) );
		add_action( self::END, array( __CLASS__, 'attack_end' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'admin_init', array( __CLASS__, 'remember_admin' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		foreach ( array( 'save', 'rule_save', 'rule_do', 'rules_export', 'rules_import', 'ipdb_update', 'ip', 'exception', 'csv', 'log_clear', 'pings_close', 'attack' ) as $action ) {
			add_action( 'admin_post_trp_waf_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}

		// XML-RPC (when it is not fully turned off).
		add_filter( 'xmlrpc_methods', array( __CLASS__, 'xmlrpc_methods' ), 99 );
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			add_action( 'init', array( __CLASS__, 'xmlrpc_guard' ), 1 );
			add_action( 'wp_login_failed', array( __CLASS__, 'xmlrpc_failed' ) );
		}

		// REST API.
		if ( 'open' !== $s['rest_mode'] || ! empty( $s['rest_rate'] ) ) {
			add_filter( 'rest_pre_dispatch', array( __CLASS__, 'rest_guard' ), 0, 3 );
		}
		if ( ! empty( $s['rest_index'] ) ) {
			add_filter( 'rest_index', array( __CLASS__, 'rest_index' ), 99 );
			add_filter( 'rest_namespace_index', array( __CLASS__, 'rest_index' ), 99 );
		}

		// Comments.
		if ( ! empty( $s['cm_on'] ) ) {
			add_action( 'comment_form', array( __CLASS__, 'comment_fields' ) );
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'comment_script' ) );
			add_action( 'wp_ajax_trp_cts', array( __CLASS__, 'comment_token' ) );
			add_action( 'wp_ajax_nopriv_trp_cts', array( __CLASS__, 'comment_token' ) );
			add_filter( 'preprocess_comment', array( __CLASS__, 'comment_check' ), 1 );
		}
		if ( ! empty( $s['cm_close_days'] ) ) {
			add_filter( 'comments_open', array( __CLASS__, 'close_old' ), 20, 2 );
			add_filter( 'pings_open', array( __CLASS__, 'close_old' ), 20, 2 );
		}

		// Trackbacks and pingbacks.
		if ( ! empty( $s['pings_off'] ) ) {
			add_filter( 'pre_option_default_ping_status', array( __CLASS__, 'closed' ) );
			add_filter( 'pre_option_default_pingback_flag', array( __CLASS__, 'zero' ) );
			add_filter( 'pings_open', '__return_false', 99 );
			add_filter( 'wp_headers', array( __CLASS__, 'no_pingback_header' ) );
			add_filter( 'get_to_ping', '__return_empty_array' );
			add_action( 'pre_ping', array( __CLASS__, 'no_self_ping' ) );
			add_action( 'init', array( __CLASS__, 'trackback_guard' ), 1 );
			add_action( 'template_redirect', array( __CLASS__, 'trackback_guard' ), 0 );
		}

		// Outside calls to wp-cron.php.
		if ( wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) && isset( $_SERVER['REQUEST_URI'] ) ) {
			self::cron_guard();
		}
	}

	/**
	 * Schedule the daily update.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 300, 'daily', self::CRON );
		}
	}

	/**
	 * Remove scheduled tasks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
		wp_clear_scheduled_hook( self::END );
	}

	/**
	 * Remove everything.
	 */
	public static function uninstall() {
		self::deactivate();
		foreach ( array( self::OPTION, self::RULES, self::HITS, self::IPDB, self::ADMINS, self::ATTACK, 'trp_fw_events_db' ) as $option ) {
			delete_option( $option );
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'trp_fw_events' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Removing the plugin's own table.
		$dir = self::dir();
		if ( is_dir( $dir ) ) {
			foreach ( (array) glob( $dir . '/*' ) as $file ) {
				wp_delete_file( $file );
			}
			foreach ( array( '.htaccess' ) as $file ) {
				wp_delete_file( $dir . '/' . $file );
			}
			@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Folder may already be gone.
		}
	}

	/**
	 * Events written to the log a minute at most.
	 *
	 * @return int
	 */
	public static function events_max() {
		$s = self::settings();
		return max( 1, (int) $s['log_max'] );
	}

	/**
	 * Rule names for the log.
	 *
	 * @param array $labels Labels.
	 * @return array
	 */
	public static function labels( $labels ) {
		foreach ( self::groups() as $key => $group ) {
			$labels[ 'waf_' . $key ] = $group[0];
		}
		return array_merge(
			$labels,
			array(
				'custom'      => __( 'Custom rule', 'transara-pro' ),
				'rate_page'   => __( 'Too many page views', 'transara-pro' ),
				'rate_post'   => __( 'Too many form posts', 'transara-pro' ),
				'rate_login'  => __( 'Too many login attempts', 'transara-pro' ),
				'rate_search' => __( 'Too many searches', 'transara-pro' ),
				'rate_cron'   => __( 'Too many wp-cron calls', 'transara-pro' ),
				'rate_ajax'   => __( 'Too many admin-ajax calls', 'transara-pro' ),
				'rate_subnet' => __( 'Too many requests from one network', 'transara-pro' ),
				'rate_rest'   => __( 'Too many REST API calls', 'transara-pro' ),
				'rate_custom' => __( 'Custom rate limit', 'transara-pro' ),
				'xmlrpc'      => __( 'XML-RPC attack', 'transara-pro' ),
				'rest'        => __( 'REST API blocked', 'transara-pro' ),
				'comment'     => __( 'Comment spam', 'transara-pro' ),
				'trackback'   => __( 'Trackback or pingback', 'transara-pro' ),
				'cron'        => __( 'wp-cron.php from outside', 'transara-pro' ),
			)
		);
	}

	/**
	 * The WAF replaces the firewall's simple address patterns.
	 *
	 * @return bool
	 */
	public static function no_simple_patterns() {
		return false;
	}

	/*
	 * Request helpers.
	 */

	/**
	 * Id of the logged-in user, read from the login cookie without setting up the current user
	 * (so plugins that log users in later in the load still work).
	 *
	 * @return int
	 */
	public static function user_id() {
		if ( null === self::$uid ) {
			self::$uid = did_action( 'set_current_user' ) ? get_current_user_id() : (int) wp_validate_auth_cookie( '', 'logged_in' );
		}
		return self::$uid;
	}

	/**
	 * Whether the logged-in user has a capability.
	 *
	 * @param string $cap Capability.
	 * @return bool
	 */
	private static function can( $cap ) {
		$id = self::user_id();
		return $id > 0 && user_can( $id, $cap );
	}

	/**
	 * Server value.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function server( $key ) {
		return isset( $_SERVER[ $key ] ) ? (string) wp_unslash( $_SERVER[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only matched against rules, never output or stored without cleaning.
	}

	/**
	 * Request path (decoded, lower case).
	 *
	 * @return string
	 */
	private static function path() {
		return strtolower( rawurldecode( (string) wp_parse_url( self::server( 'REQUEST_URI' ), PHP_URL_PATH ) ) );
	}

	/**
	 * Request method.
	 *
	 * @return string
	 */
	private static function method() {
		$m = strtoupper( self::server( 'REQUEST_METHOD' ) );
		return '' === $m ? 'GET' : $m;
	}

	/**
	 * Whether the request is a REST API call.
	 *
	 * @return bool
	 */
	private static function is_rest() {
		return false !== strpos( self::path(), '/wp-json/' ) || isset( $_GET['rest_route'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks the presence of a parameter.
	}

	/**
	 * Whether the request is an admin-ajax or WooCommerce ajax call.
	 *
	 * @return bool
	 */
	private static function is_ajax() {
		return '/admin-ajax.php' === substr( self::path(), -15 ) || isset( $_GET['wc-ajax'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks the presence of a parameter.
	}

	/**
	 * Whether the address is on the exclusions list (payment callbacks, WooCommerce webhooks).
	 *
	 * @return bool
	 */
	private static function excluded() {
		$s   = self::settings();
		$uri = strtolower( rawurldecode( self::server( 'REQUEST_URI' ) ) );
		foreach ( (array) $s['excl'] as $entry ) {
			$entry = strtolower( trim( (string) $entry ) );
			if ( '' !== $entry && false !== strpos( $uri, $entry ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Lower-case user agent.
	 *
	 * @return string
	 */
	private static function ua() {
		return strtolower( trim( self::server( 'HTTP_USER_AGENT' ) ) );
	}

	/**
	 * Undo the usual ways attackers hide a payload: URL encoding (also twice), HTML entities, \u and \x
	 * escapes, SQL comments, null bytes kept, upper case and extra spaces.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	public static function normalize( $v ) {
		$v = substr( (string) $v, 0, self::MAXBODY );
		for ( $i = 0; $i < 3; $i++ ) {
			$prev = $v;
			if ( preg_match( '/%[0-9a-f]{2}|%u[0-9a-f]{4}/i', $v ) ) {
				$v = preg_replace_callback(
					'/%u([0-9a-f]{4})/i',
					static function ( $m ) {
						return html_entity_decode( '&#x' . $m[1] . ';', ENT_QUOTES, 'UTF-8' );
					},
					$v
				);
				$v = rawurldecode( $v );
			}
			if ( false !== strpos( $v, '&' ) ) {
				$v = preg_replace( '/&#(x[0-9a-f]+|\d+)(?![0-9a-f;])/i', '&#$1;', $v );
				$v = html_entity_decode( $v, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
			if ( false !== strpos( $v, '\\' ) ) {
				$v = preg_replace_callback(
					'/\\\\(?:u([0-9a-f]{4})|x([0-9a-f]{2}))/i',
					static function ( $m ) {
						return html_entity_decode( '&#x' . ( '' !== $m[1] ? $m[1] : $m[2] ) . ';', ENT_QUOTES, 'UTF-8' );
					},
					$v
				);
			}
			if ( $v === $prev ) {
				break;
			}
		}
		$v = strtolower( (string) $v );
		if ( false !== strpos( $v, '/*' ) ) {
			$v = preg_replace( '#/\*!\d*#', ' ', $v );
			$v = preg_replace( '#/\*.*?(\*/|$)#s', ' ', $v );
			$v = str_replace( '*/', ' ', $v );
		}
		return (string) preg_replace( '/[\s\x0b]+/', ' ', (string) $v );
	}

	/**
	 * Attack patterns per group: group => [ name => regex ]. Text is normalized first.
	 *
	 * @return array
	 */
	public static function patterns() {
		return array(
			'sqli' => array(
				'union select'       => '/\bunion(\s|\()+(all\s+|distinct\s+)?\(*\s*select\b/',
				'information_schema' => '/\binformation_schema\b|\bmysql\.(user|db)\b|\bpg_catalog\b|\bsysobjects\b/',
				'time based'         => '/\bsleep\s*\(\s*\d+(\.\d+)?\s*\)|\bbenchmark\s*\(\s*\d+\s*,|\bpg_sleep\s*\(|\bwaitfor\s+delay\s+[\'"]/',
				'boolean'            => '/[\'"`)]\s*(or|and|xor|\|\||&&)\s+[\'"(]?(\d+|\'[^\']*\'|"[^"]*"|true|false|null)[\'")]?\s*(=|<>|!=|<|>|like)\s*[\'"(]?(\d+|\'[^\']*|"[^"]*|true|false|null)|\b(or|and)\s+(\d+)\s*=\s*\6\s*(--|#|$)/',
				'stacked query'      => '/;\s*(drop\s+(table|database)|delete\s+from|insert\s+into|update\s+\w+\s+set|truncate\s+table|alter\s+table|create\s+(table|user)|exec(ute)?\s+(xp_|sp_|master\.)|declare\s+@|shutdown\b|select\s.{0,80}\bfrom\b)/',
				'comment ending'     => '/[\'"]\s*\)*\s*(--|#)\s*-*\s*$/',
				'sql function'       => '/\b(load_file|extractvalue|updatexml|group_concat|unhex)\s*\(|\binto\s+(out|dump)file\b|\bchar\s*\(\s*\d+\s*(,\s*\d+\s*){2,}\)/',
			),
			'xss'  => array(
				'script tag'    => '/<\s*\/?\s*script\b/',
				'event handler' => '/<[a-z!\/?][^>]*[\s\/"\']on[a-z]{3,20}\s*=|["\'][\s\/]*on[a-z]{3,20}\s*=\s*["\'a-z(]/',
				'javascript:'   => '/(^|["\'=(`])\s*(java|vb)script\s*:(?=\S)|(href|src|action|formaction|data|url)\s*=?\s*\(?\s*["\']?\s*(java|vb)script\s*:/',
				'data:text/html' => '/data\s*:\s*(text\/html|image\/svg\+xml|application\/x-javascript)/',
				'dangerous tag' => '/<\s*(iframe|object|embed|applet|base|svg|math)\b|<\s*meta\s[^>]*http-equiv/',
				'dom access'    => '/document\.(cookie|domain|write)\b|window\.location\s*=|\.innerhtml\s*=|\b(alert|prompt|confirm)\s*\(\s*(document|\d|[\'"`])|\bexpression\s*\(|fromcharcode\s*\(/',
			),
			'lfi'  => array(
				'path traversal' => '/(\.\.[\/\\\\]){2,}|\.\.[\/\\\\].{0,40}(etc\/|wp-config|\.env|windows|boot\.ini)/',
				'system file'    => '/\/etc\/(passwd|shadow|hosts|group|issue)\b|\/proc\/self\/|c:\\\\windows|\bboot\.ini\b|\bwin\.ini\b/',
				'stream wrapper' => '/\b(php|zip|phar|expect|glob|data|zlib|compress\.zlib|file|ogg|rar|ssh2)\s*:\/\//',
				'null byte'      => '/\x00/',
				'remote include' => '/^(https?|ftps?):\/\/[^\s?]+\?+$|\.(txt|php\d?|phtml)\?+$/',
			),
			'cmd'  => array(
				'php code'      => '/<\?(php|=)/',
				'php function'  => '/\b(base64_decode|gzinflate|gzuncompress|str_rot13|shell_exec|proc_open|popen|pcntl_exec|passthru|create_function|call_user_func(_array)?|file_put_contents|move_uploaded_file)\s*\(|\b(eval|assert|system|exec|phpinfo)\(/',
				'shell command' => '/(;|\||&&|`)\s*(wget|curl|lynx|fetch)\s+(-\w|https?:|ftp:|\$)|\|\s*(ba|z|k|da)?sh\b|;\s*(ba)?sh\s+-c\b|(;|\||&&|`)\s*(cat|more|head|tail)\s+\/(etc|proc|var|tmp)\/|(;|\||&&|`)\s*(id|whoami|uname\s+-a|ifconfig|ipconfig)\s*($|[;|&`#])|\b(nc|ncat|netcat)\s+(-[a-z]*e\b|\d{1,3}(\.\d{1,3}){3}\s+\d+)|\bchmod\s+[0-7]{3,4}\s|\brm\s+-rf\s+\//',
				'subshell'      => '/`\s*(id|whoami|uname|cat|ls|wget|curl|nc|bash|sh|ping|sleep|echo|nslookup)\b[^`]*`|\$\(\s*(id|whoami|uname|cat|ls|wget|curl|nc|bash|sh|ping|sleep|echo|nslookup|printf)\b/',
				'template'      => '/\$\{\s*(jndi|env|sys|java|lower|upper|::-)\s*[:}]|\$\{ifs\}/',
			),
		);
	}

	/**
	 * Sensitive file patterns (matched against the decoded, lower-case path).
	 *
	 * @return array
	 */
	public static function url_patterns() {
		return array(
			'hidden file'      => '#/\.(env|git|svn|hg|bzr|aws|ssh|docker|vscode|idea|ds_store|htpasswd|htaccess|user\.ini|npmrc|bash_history|ftpconfig|sftp-config)(\b|/|$)#',
			'wp-config backup' => '#/wp-config[^/]*\.(bak|old|save|orig|original|txt|swp|swo|zip|tar|gz|tgz|rar|7z|backup|copy|dist|inc|tmp|sql|\d)$|/wp-config\.php[~\#._-]|/wp-config\.php$#',
			'phpinfo'          => '#/(phpinfo|php_?info|info)\.php$#',
			'web shell'        => '#/(wso\d*|c99|c100|r57|alfa|alfa-?rex|alfa_?data|b374k|indoxploit|webshell|wshell|sh3ll|priv8|marijuana|xleet|lufix|shell)\.php\d?$#',
			'adminer'          => '#/adminer[^/]*\.php#',
			'phpunit'          => '#/phpunit/.*eval-stdin\.php|/vendor/phpunit/#',
			'backup file'      => '#\.(sql|sql\.gz|sql\.zip|bak|old|swp)$|/(backup|backups|db|database|dump|site|www|wordpress|htdocs|public_html)\.(zip|tar|tar\.gz|tgz|rar|7z)$#',
			'log file'         => '#/debug\.log$|/error_log$|/php_errors?\.log$#',
			'admin tool'       => '#/(phpmyadmin|pma|myadmin|mysqladmin|sqladmin|dbadmin)(/|$)|/cgi-bin/|/server-status$#',
		);
	}

	/*
	 * The checks (on 'trp_firewall_early').
	 */

	/**
	 * Run the checks.
	 *
	 * @param string $ip Visitor IP.
	 */
	public static function early( $ip ) {
		if ( self::can( 'manage_options' ) || self::can( Transara_Admin::cap() ) ) {
			return; // Never lock out an administrator.
		}
		$s     = self::settings();
		$rules = self::rules();
		$path  = self::path();

		// Custom "allow" rules go first.
		foreach ( $rules as $rule ) {
			if ( 'allow' === $rule['action'] && ! empty( $rule['on'] ) && self::rule_matches( $rule, $ip ) ) {
				self::hit( $rule, true );
				if ( '' === $rule['skip'] ) {
					return;
				}
				self::$skip[] = $rule['skip'];
			}
		}
		$excluded  = self::excluded();
		$logged_in = self::user_id() > 0;

		self::auto_attack();
		if ( ! $excluded && ! $logged_in ) {
			self::challenge( $ip );
		}

		// Known malicious addresses.
		if ( self::group_on( 'iplist' ) && ! self::is_admin_ip( $ip ) && self::listed( $ip ) ) {
			self::act( 'iplist', 'ip list', $ip );
		}

		if ( ! $excluded && ! $logged_in ) {
			self::limits( $ip );
		}

		// Custom block, rate limit and log rules.
		foreach ( $rules as $rule ) {
			if ( 'allow' === $rule['action'] || empty( $rule['on'] ) || in_array( 'custom', self::$skip, true ) || ! self::rule_matches( $rule, $ip ) ) {
				continue;
			}
			/* translators: %d: rule number. */
			$name = sprintf( __( 'Rule #%d', 'transara-pro' ), $rule['id'] ) . ( '' !== $rule['note'] ? ': ' . $rule['note'] : '' );
			if ( 'block' === $rule['action'] ) {
				self::hit( $rule );
				TRP_Firewall::block( 'custom', $rule['value'], $name );
			} elseif ( 'rate' === $rule['action'] ) {
				$n = TRP_Firewall::count( 'cr' . $rule['id'] . md5( $ip ) . gmdate( 'YmdHi' ), 90 );
				if ( $n > max( 1, (int) $rule['rate'] ) ) {
					self::hit( $rule );
					TRP_Firewall::block( 'rate_custom', $n . ' / min', $name );
				}
			} else {
				self::hit( $rule, true );
				TRP_Firewall::log_event( 'custom', $rule['value'], $name );
			}
		}

		// Requests for sensitive files.
		if ( self::group_on( 'url' ) ) {
			foreach ( self::url_patterns() as $name => $re ) {
				if ( preg_match( $re, $path ) ) {
					self::act( 'url', $name, $path );
					break;
				}
			}
		}

		if ( $excluded || ( $logged_in && self::is_ajax() ) ) {
			return;
		}

		// User agents.
		$ua = self::ua();
		if ( self::group_on( 'ua_empty' ) && ( '' === $ua || '-' === $ua ) ) {
			self::act( 'ua_empty', 'empty user agent', '' );
		}
		if ( '' !== $ua && self::group_on( 'ua_scanner' ) && preg_match( '/(sqlmap|nikto|acunetix|nessus|openvas|netsparker|nuclei|zgrab|masscan|wpscan|nmap scripting|dirbuster|gobuster|feroxbuster|\bffuf\b|fuzz faster|wfuzz|whatweb|jaeles|commix|arachni|skipfish|w3af|zmeu|morfeus|havij|fimap|jorgee|burpcollaborator|l9explore|l9tcpid|xray\/)/', $ua, $m ) ) {
			self::act( 'ua_scanner', $m[1], $ua );
		}
		if ( '' !== $ua && self::group_on( 'ua_library' ) && preg_match( '/(python-requests|python-urllib|python-httpx|aiohttp|go-http-client|libwww-perl|lwp::simple|^curl\/|^wget\/|^java\/|okhttp|apache-httpclient|scrapy|node-fetch|axios\/|guzzlehttp|winhttp|powershell|^ruby|http_request2|mechanize)/', $ua, $m ) && ! self::ua_allowed( $ua ) ) {
			self::act( 'ua_library', $m[1], $ua );
		}

		// Look inside the request.
		$groups = array();
		foreach ( array_keys( self::patterns() ) as $g ) {
			if ( self::group_on( $g ) ) {
				$groups[] = $g;
			}
		}
		if ( ! $groups ) {
			return;
		}
		self::inspect( 'path', array( $path ), $groups );
		self::inspect( 'query', self::flatten( $_GET ), $groups ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only to look for attacks.
		$cookies = array();
		foreach ( $_COOKIE as $name => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read only to look for attacks.
			if ( ! preg_match( '/^(wordpress_|wp-settings|wp_woocommerce_session|woocommerce_|comment_author|wp-postpass|' . self::COOKIE . ')/', (string) $name ) ) {
				$cookies[] = is_array( $value ) ? implode( ' ', self::flatten( $value ) ) : (string) $value;
			}
		}
		self::inspect( 'cookie', $cookies, $groups );
		// Editors and authors post HTML and code on purpose: their form posts are not inspected.
		if ( 'POST' === self::method() && ! self::can( 'edit_posts' ) ) {
			self::inspect( 'body', self::body(), $groups );
		}
	}

	/**
	 * Values of a nested array, keys included, at most 64 KB in all.
	 *
	 * @param mixed $data Data.
	 * @return string[]
	 */
	private static function flatten( $data ) {
		$out  = array();
		$size = 0;
		$walk = static function ( $value, $key ) use ( &$out, &$size, &$walk ) {
			if ( $size > self::MAXBODY ) {
				return;
			}
			if ( ! is_numeric( $key ) && strlen( (string) $key ) > 2 ) {
				$out[] = (string) $key;
			}
			if ( is_array( $value ) || is_object( $value ) ) {
				foreach ( (array) $value as $k => $v ) {
					$walk( $v, $k );
				}
				return;
			}
			if ( is_scalar( $value ) && '' !== (string) $value ) {
				$value  = substr( (string) $value, 0, self::MAXBODY - $size );
				$size  += strlen( $value );
				$out[]  = $value;
			}
		};
		foreach ( (array) $data as $k => $v ) {
			$walk( $v, $k );
		}
		return $out;
	}

	/**
	 * Posted values: form fields, or the JSON body (first 64 KB).
	 *
	 * @return string[]
	 */
	private static function body() {
		$type = strtolower( self::server( 'CONTENT_TYPE' ) );
		if ( false !== strpos( $type, 'json' ) ) {
			$raw  = (string) file_get_contents( 'php://input', false, null, 0, self::MAXBODY ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the request body.
			$json = json_decode( $raw, true );
			return is_array( $json ) ? self::flatten( $json ) : array( $raw );
		}
		return self::flatten( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read only to look for attacks.
	}

	/**
	 * Check values against the attack patterns.
	 *
	 * @param string   $where  Where the values come from.
	 * @param string[] $values Values.
	 * @param string[] $groups Groups to check.
	 */
	private static function inspect( $where, $values, $groups ) {
		$patterns = self::patterns();
		foreach ( $values as $raw ) {
			$raw = (string) $raw;
			if ( '' === $raw || ( strlen( $raw ) < 4 && ! preg_match( '/[^a-z0-9_-]/i', $raw ) ) ) {
				continue;
			}
			$v = self::normalize( $raw );
			foreach ( $groups as $g ) {
				if ( isset( self::$logged[ $g ] ) || in_array( $g, self::$skip, true ) ) {
					continue;
				}
				foreach ( $patterns[ $g ] as $name => $re ) {
					if ( 'path' === $where && 'remote include' === $name ) {
						continue;
					}
					if ( preg_match( $re, $v, $m, PREG_OFFSET_CAPTURE ) ) {
						$pos = max( 0, (int) $m[0][1] - 20 );
						self::act( $g, $where . ': ' . $name, substr( $v, $pos, 100 ) );
						break;
					}
				}
			}
		}
	}

	/**
	 * Block or log a match, by the group's mode.
	 *
	 * @param string $group   Group.
	 * @param string $sub     What matched.
	 * @param string $snippet Matched text.
	 */
	private static function act( $group, $sub, $snippet ) {
		if ( in_array( $group, self::$skip, true ) || in_array( 'waf_' . $group, self::$skip, true ) ) {
			return;
		}
		$s = self::settings();
		if ( isset( $s['g'][ $group ]['mode'] ) && 'log' === $s['g'][ $group ]['mode'] ) {
			if ( ! isset( self::$logged[ $group ] ) ) {
				self::$logged[ $group ] = true;
				TRP_Firewall::log_event( 'waf_' . $group, $snippet, $sub );
			}
			return;
		}
		TRP_Firewall::block( 'waf_' . $group, $snippet, $sub );
	}

	/**
	 * Whether a user agent is on the allow list for scripts and libraries.
	 *
	 * @param string $ua Lower-case user agent.
	 * @return bool
	 */
	private static function ua_allowed( $ua ) {
		$s = self::settings();
		foreach ( (array) $s['ua_allow'] as $entry ) {
			$entry = strtolower( trim( (string) $entry ) );
			if ( '' !== $entry && false !== strpos( $ua, $entry ) ) {
				return true;
			}
		}
		return false;
	}

	/*
	 * Rate limits and "under attack" mode.
	 */

	/**
	 * Whether a fast counter store (APCu or a persistent object cache) is there.
	 *
	 * @return bool
	 */
	private static function fast() {
		return ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) || wp_using_ext_object_cache();
	}

	/**
	 * Per-visitor limits by request type, and per-network bursts.
	 *
	 * @param string $ip Visitor IP.
	 */
	private static function limits( $ip ) {
		$s      = self::settings();
		$path   = self::path();
		$method = self::method();
		$types  = array();
		$ajax   = self::is_ajax();
		$rest   = self::is_rest();
		if ( 'POST' === $method && '/wp-login.php' === substr( $path, -13 ) ) {
			$types['login'] = (int) $s['dd_login'];
		}
		if ( 'POST' === $method ) {
			$types['post'] = (int) $s['dd_post'];
		}
		if ( isset( $_GET['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks the presence of a search.
			$types['search'] = (int) $s['dd_search'];
		}
		if ( $ajax && '/admin-ajax.php' === substr( $path, -15 ) ) {
			$types['ajax'] = (int) $s['dd_ajax'];
		}
		if ( 'GET' === $method && ! $ajax && ! $rest && false === strpos( $path, '/wp-admin/' ) ) {
			$types['page'] = (int) $s['dd_page'];
		}
		$types = array_filter( $types );
		$min   = gmdate( 'YmdHi' );
		if ( $types ) {
			$over = '';
			$n    = 0;
			if ( self::fast() ) {
				foreach ( $types as $type => $limit ) {
					$c = TRP_Firewall::count( 'd' . $type . md5( $ip ) . $min, 90 );
					if ( $c > $limit && '' === $over ) {
						$over = $type;
						$n    = $c;
					}
				}
			} else {
				$key   = 'trp_c_dd' . md5( $ip . $min );
				$count = get_transient( $key );
				$count = is_array( $count ) ? $count : array();
				foreach ( $types as $type => $limit ) {
					$count[ $type ] = ( isset( $count[ $type ] ) ? (int) $count[ $type ] : 0 ) + 1;
					if ( $count[ $type ] > $limit && '' === $over ) {
						$over = $type;
						$n    = $count[ $type ];
					}
				}
				set_transient( $key, $count, 90 );
			}
			if ( '' !== $over ) {
				TRP_Firewall::ban( $ip );
				TRP_Firewall::block( 'rate_' . $over, $n . ' / min' );
			}
		}
		if ( ! empty( $s['dd_subnet'] ) ) {
			$net = self::subnet( $ip );
			$c   = TRP_Firewall::count( 'sn' . md5( $net ) . $min, 90 );
			if ( $c > (int) $s['dd_subnet'] ) {
				TRP_Firewall::block( 'rate_subnet', $net . ': ' . $c . ' / min' );
			}
		}
	}

	/**
	 * The /24 network of an IPv4 address, or the /64 of an IPv6 one.
	 *
	 * @param string $ip IP.
	 * @return string
	 */
	public static function subnet( $ip ) {
		if ( false === strpos( $ip, ':' ) ) {
			return preg_replace( '/\.\d+$/', '.0/24', $ip );
		}
		$bin = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
		return false === $bin ? $ip : inet_ntop( substr( $bin, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
	}

	/**
	 * Whether "under attack" mode is on (by hand or automatically).
	 *
	 * @return bool
	 */
	public static function under_attack() {
		$s = self::settings();
		return ! empty( $s['attack'] ) || (int) get_option( self::ATTACK, 0 ) > time();
	}

	/**
	 * Count all requests; turn "under attack" mode on when there are too many a minute.
	 */
	private static function auto_attack() {
		$s = self::settings();
		$t = (int) $s['attack_auto'];
		if ( $t <= 0 ) {
			return;
		}
		// Without a fast store, count one request in ten (ten at a time) to keep database writes low.
		if ( self::fast() ) {
			$n = TRP_Firewall::count( 'g' . gmdate( 'YmdHi' ), 90 );
		} elseif ( 1 === wp_rand( 1, 10 ) ) {
			$n = TRP_Firewall::count( 'g' . gmdate( 'YmdHi' ), 90, 10 );
		} else {
			return;
		}
		if ( $n <= $t || self::under_attack() ) {
			return;
		}
		$until = time() + 30 * MINUTE_IN_SECONDS;
		update_option( self::ATTACK, $until, false );
		wp_schedule_single_event( $until + 30, self::END );
		if ( class_exists( 'Transara_Alerts' ) ) {
			Transara_Alerts::send(
				'firewall_attack',
				__( 'Under attack: browser check turned on', 'transara-pro' ),
				array(
					/* translators: 1: requests a minute, 2: site address. */
					sprintf( __( '%1$d requests a minute reached %2$s, more than the limit you set.', 'transara-pro' ), $n, home_url( '/' ) ),
					__( 'Visitors now get a short browser check before the site loads. Logged-in users and search engines are not affected. It turns off by itself in 30 minutes.', 'transara-pro' ),
				)
			);
		}
	}

	/**
	 * Automatic "under attack" mode has ended.
	 */
	public static function attack_end() {
		$until = (int) get_option( self::ATTACK, 0 );
		if ( $until > time() ) {
			wp_schedule_single_event( $until + 30, self::END );
			return;
		}
		if ( $until > 0 ) {
			delete_option( self::ATTACK );
			if ( class_exists( 'Transara_Alerts' ) ) {
				Transara_Alerts::send( 'firewall_attack', __( 'Attack over: browser check turned off', 'transara-pro' ), array( __( 'Traffic is back below the limit and the automatic browser check has been turned off.', 'transara-pro' ) ) );
			}
		}
	}

	/**
	 * Secret for signed values.
	 *
	 * @return string
	 */
	private static function key() {
		return wp_salt( 'nonce' ) . 'trp-waf';
	}

	/**
	 * Signed browser-check cookie value.
	 *
	 * @param int $exp Expiry time.
	 * @return string
	 */
	private static function pass_value( $exp ) {
		return $exp . '.' . substr( hash_hmac( 'sha256', $exp . '|' . md5( self::ua() ), self::key() ), 0, 32 );
	}

	/**
	 * Whether the visitor has a valid browser-check cookie.
	 *
	 * @return bool
	 */
	private static function has_pass() {
		$c = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		if ( ! preg_match( '/^(\d{10})\.[0-9a-f]{32}$/', $c, $m ) || (int) $m[1] < time() ) {
			return false;
		}
		return hash_equals( self::pass_value( (int) $m[1] ), $c );
	}

	/**
	 * Whether the visitor is a real search engine crawler (checked by reverse DNS).
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	private static function verified_bot( $ip ) {
		$ua      = self::ua();
		$engines = array(
			'google' => array( 'googlebot', array( '.googlebot.com', '.google.com' ) ),
			'bing'   => array( 'bingbot', array( '.search.msn.com' ) ),
			'apple'  => array( 'applebot', array( '.applebot.apple.com' ) ),
			'yandex' => array( 'yandexbot', array( '.yandex.ru', '.yandex.net', '.yandex.com' ) ),
		);
		foreach ( $engines as $key => $engine ) {
			if ( false === strpos( $ua, $engine[0] ) ) {
				continue;
			}
			if ( class_exists( 'TRP_Geo' ) && method_exists( 'TRP_Geo', 'verified_engine' ) ) {
				return (bool) TRP_Geo::verified_engine( $ip, $key );
			}
			$tkey = 'trp_waf_dns_' . md5( $ip );
			$host = get_transient( $tkey );
			if ( false === $host ) {
				$host = gethostbyaddr( $ip );
				$ips  = is_string( $host ) && $host !== $ip ? gethostbynamel( $host ) : false;
				$host = is_array( $ips ) && in_array( $ip, $ips, true ) ? strtolower( (string) $host ) : '-';
				set_transient( $tkey, $host, DAY_IN_SECONDS );
			}
			foreach ( $engine[1] as $end ) {
				if ( substr( '.' . $host, -strlen( $end ) ) === $end ) {
					return true;
				}
			}
			return false;
		}
		return false;
	}

	/**
	 * "Under attack": visitors without the check cookie get a small page that sets it with JavaScript
	 * and reloads. Tools that can't run JavaScript stop here. Only page views (GET and HEAD) are checked;
	 * REST, ajax, XML-RPC and excluded addresses are left alone.
	 *
	 * @param string $ip Visitor IP.
	 */
	private static function challenge( $ip ) {
		if ( ! self::under_attack() || ! in_array( self::method(), array( 'GET', 'HEAD' ), true ) || self::is_rest() || self::is_ajax() ) {
			return;
		}
		if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || self::has_pass() || self::verified_bot( $ip ) ) {
			return;
		}
		$path = self::path();
		if ( preg_match( '#/(feed|robots\.txt|sitemap[^/]*\.xml|wp-sitemap[^/]*\.xml)#', $path ) ) {
			return;
		}
		$value = self::pass_value( time() + 12 * HOUR_IN_SECONDS );
		$parts = array_reverse( str_split( $value, 5 ) );
		nocache_headers();
		status_header( 503 );
		header( 'Retry-After: 5' );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html__( 'Checking your browser', 'transara-pro' ) . '</title>';
		echo '<style>body{font:16px/1.5 system-ui,sans-serif;color:#1d2327;background:#f6f7f7;display:flex;min-height:90vh;align-items:center;justify-content:center;margin:0}main{max-width:28em;padding:2em;text-align:center}</style></head><body><main>';
		echo '<h1>' . esc_html__( 'One moment…', 'transara-pro' ) . '</h1><p id="m">' . esc_html__( 'We are checking your browser before opening the site. This takes a second.', 'transara-pro' ) . '</p>';
		echo '<noscript><p>' . esc_html__( 'Please turn on JavaScript and cookies to continue.', 'transara-pro' ) . '</p></noscript></main>';
		echo '<script>(function(){var p=' . wp_json_encode( $parts ) . ';var n=+(sessionStorage.getItem("trpTry")||0);if(n>2){document.getElementById("m").textContent=' . wp_json_encode( __( 'Please turn on cookies to continue.', 'transara-pro' ) ) . ';return;}sessionStorage.setItem("trpTry",n+1);document.cookie="' . esc_js( self::COOKIE ) . '="+p.reverse().join("")+";path=/;max-age=43200;SameSite=Lax"+(location.protocol==="https:"?";Secure":"");setTimeout(function(){location.reload();},400);})();</script>';
		echo '</body></html>';
		exit;
	}

	/**
	 * Calls to wp-cron.php from outside the server, and too many of them.
	 */
	private static function cron_guard() {
		if ( '/wp-cron.php' !== substr( self::path(), -12 ) ) {
			return;
		}
		$s  = self::settings();
		$ip = TRP_Firewall::ip();
		if ( '' === $ip || self::is_local( $ip ) ) {
			return;
		}
		$fw = TRP_Firewall::settings();
		if ( TRP_Firewall::in_list( $ip, $fw['allow'] ) ) {
			return;
		}
		if ( ! empty( $s['cron_block'] ) ) {
			TRP_Firewall::block( 'cron', $ip );
		}
		if ( ! empty( $s['dd_cron'] ) && ! empty( $fw['on'] ) ) {
			$n = TRP_Firewall::count( 'dc' . md5( $ip ) . gmdate( 'YmdHi' ), 90 );
			if ( $n > (int) $s['dd_cron'] ) {
				TRP_Firewall::block( 'rate_cron', $n . ' / min' );
			}
		}
	}

	/**
	 * Whether an IP is the server itself.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	private static function is_local( $ip ) {
		if ( in_array( $ip, array( '127.0.0.1', '::1', self::server( 'SERVER_ADDR' ) ), true ) ) {
			return true;
		}
		$own = get_transient( 'trp_waf_own_ips' );
		if ( ! is_array( $own ) ) {
			$host = (string) wp_parse_url( site_url(), PHP_URL_HOST );
			$own  = $host ? gethostbynamel( $host ) : array();
			$own  = is_array( $own ) ? $own : array();
			set_transient( 'trp_waf_own_ips', $own, DAY_IN_SECONDS );
		}
		return in_array( $ip, $own, true );
	}

	/*
	 * Known malicious addresses.
	 */

	/**
	 * Folder of the block list files.
	 *
	 * @return string
	 */
	public static function dir() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . 'transara-waf';
	}

	/**
	 * Same as listed(); the name Sarala Login Page Pro looks for.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public static function is_malicious( $ip ) {
		return self::listed( (string) $ip );
	}

	/**
	 * Whether an IPv4 address is in the compiled block list (binary search over sorted ranges).
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public static function listed( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
		$data = self::ranges();
		$n    = intdiv( strlen( $data ), 8 );
		if ( 0 === $n ) {
			return false;
		}
		$x  = (int) sprintf( '%u', ip2long( $ip ) );
		$lo = 0;
		$hi = $n - 1;
		while ( $lo <= $hi ) {
			$mid = ( $lo + $hi ) >> 1;
			$r   = unpack( 'Na/Nb', substr( $data, $mid * 8, 8 ) );
			if ( $x < $r['a'] ) {
				$hi = $mid - 1;
			} elseif ( $x > $r['b'] ) {
				$lo = $mid + 1;
			} else {
				return true;
			}
		}
		return false;
	}

	/**
	 * The compiled ranges (8 bytes each: start, end), kept in APCu between requests when there.
	 *
	 * @return string
	 */
	private static function ranges() {
		static $data = null;
		if ( null !== $data ) {
			return $data;
		}
		$meta = get_option( self::IPDB, array() );
		$file = is_array( $meta ) && ! empty( $meta['file'] ) ? (string) $meta['file'] : '';
		$data = '';
		if ( '' === $file || ! is_readable( $file ) ) {
			return $data;
		}
		$key = 'trp_waf_ipdb_' . md5( $file . filemtime( $file ) );
		$apc = function_exists( 'apcu_fetch' ) && function_exists( 'apcu_enabled' ) && apcu_enabled();
		if ( $apc ) {
			$hit = apcu_fetch( $key );
			if ( is_string( $hit ) ) {
				$data = $hit;
				return $data;
			}
		}
		$data = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		if ( $apc ) {
			apcu_store( $key, $data, DAY_IN_SECONDS );
		}
		return $data;
	}

	/**
	 * Parse a block list into [ start, end ] ranges. Private, reserved and very wide ranges are left out.
	 *
	 * @param string $body List text.
	 * @return array
	 */
	public static function parse( $body ) {
		$out = array();
		preg_match_all( '/^\s*(\d{1,3}(?:\.\d{1,3}){3})(?:\/(\d{1,2}))?/m', (string) $body, $m, PREG_SET_ORDER );
		foreach ( $m as $row ) {
			$bits = isset( $row[2] ) && '' !== $row[2] ? (int) $row[2] : 32;
			if ( $bits < 8 || $bits > 32 || ! filter_var( $row[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				continue;
			}
			$start = (int) sprintf( '%u', ip2long( $row[1] ) );
			$size  = 2 ** ( 32 - $bits );
			$start = $start - ( $start % $size );
			$out[] = array( $start, $start + $size - 1 );
		}
		return $out;
	}

	/**
	 * Sort and merge ranges into the compact binary form.
	 *
	 * @param array $ranges Ranges.
	 * @return string
	 */
	public static function pack( $ranges ) {
		usort(
			$ranges,
			static function ( $a, $b ) {
				return $a[0] <=> $b[0];
			}
		);
		$merged = array();
		foreach ( $ranges as $r ) {
			$last = count( $merged ) - 1;
			if ( $last >= 0 && $r[0] <= $merged[ $last ][1] + 1 ) {
				$merged[ $last ][1] = max( $merged[ $last ][1], $r[1] );
			} else {
				$merged[] = $r;
			}
		}
		$bin = '';
		foreach ( $merged as $r ) {
			$bin .= pack( 'N2', $r[0], $r[1] );
		}
		return $bin;
	}

	/**
	 * Make the folder (not readable from the web).
	 *
	 * @return string Folder or '' when it can't be made.
	 */
	private static function make_dir() {
		$dir = self::dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small local file.
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small local file.
		}
		return $dir;
	}

	/**
	 * Download the chosen lists. A list that fails keeps its last good copy. Then rebuild the file.
	 *
	 * @return array Source => result text.
	 */
	public static function update_lists() {
		$dir = self::make_dir();
		if ( '' === $dir ) {
			return array();
		}
		$s      = self::settings();
		$meta   = get_option( self::IPDB, array() );
		$meta   = is_array( $meta ) ? $meta : array();
		$status = isset( $meta['sources'] ) && is_array( $meta['sources'] ) ? $meta['sources'] : array();
		foreach ( self::sources() as $key => $source ) {
			if ( empty( $s['sources'][ $key ] ) ) {
				continue;
			}
			$res = wp_remote_get(
				$source[1],
				array(
					'timeout'             => 20,
					'limit_response_size' => 8 * MB_IN_BYTES,
					'user-agent'          => 'Transara/' . ( defined( 'TRP_VERSION' ) ? TRP_VERSION : '1' ),
					'headers'             => isset( $source[3] ) && is_array( $source[3] ) ? $source[3] : array(),
				)
			);
			$code   = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
			$ranges = 200 === $code ? self::parse( wp_remote_retrieve_body( $res ) ) : array();
			$old    = isset( $status[ $key ] ) ? $status[ $key ] : array();
			if ( count( $ranges ) >= 5 ) {
				file_put_contents( $dir . '/src-' . $key . '.bin', self::pack( $ranges ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Own data file.
				$status[ $key ] = array(
					'ok'    => time(),
					'count' => count( $ranges ),
					'error' => '',
				);
			} else {
				$status[ $key ] = array_merge(
					array(
						'ok'    => 0,
						'count' => 0,
					),
					$old,
					array( 'error' => is_wp_error( $res ) ? $res->get_error_message() : ( 200 === $code ? __( 'The list was empty.', 'transara-pro' ) : 'HTTP ' . $code ) )
				);
			}
		}
		$meta['sources'] = $status;
		update_option( self::IPDB, $meta, true );
		self::compile();
		return $status;
	}

	/**
	 * Merge the saved lists of the chosen sources into one sorted file.
	 *
	 * @return int Ranges.
	 */
	public static function compile() {
		$dir = self::make_dir();
		if ( '' === $dir ) {
			return 0;
		}
		$s      = self::settings();
		$ranges = array();
		foreach ( array_keys( self::sources() ) as $key ) {
			$file = $dir . '/src-' . $key . '.bin';
			if ( empty( $s['sources'][ $key ] ) || ! is_readable( $file ) ) {
				continue;
			}
			$bin = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
			for ( $i = 0, $n = intdiv( strlen( $bin ), 8 ); $i < $n; $i++ ) {
				$r        = unpack( 'Na/Nb', substr( $bin, $i * 8, 8 ) );
				$ranges[] = array( $r['a'], $r['b'] );
			}
		}
		$meta = get_option( self::IPDB, array() );
		$meta = is_array( $meta ) ? $meta : array();
		$bin  = self::pack( $ranges );
		$file = $dir . '/ips.bin';
		if ( false !== file_put_contents( $file . '.tmp', $bin ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Own data file.
			rename( $file . '.tmp', $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Swap in the new file at once.
			$meta['file']    = $file;
			$meta['ranges']  = intdiv( strlen( $bin ), 8 );
			$meta['updated'] = time();
			update_option( self::IPDB, $meta, true );
		}
		return intdiv( strlen( $bin ), 8 );
	}

	/**
	 * Remember the addresses administrators use, so the block lists never block them.
	 */
	public static function remember_admin() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			return;
		}
		$ip   = TRP_Firewall::ip();
		$list = get_option( self::ADMINS, array() );
		$list = is_array( $list ) ? $list : array();
		if ( '' === $ip || in_array( $ip, $list, true ) ) {
			return;
		}
		array_unshift( $list, $ip );
		update_option( self::ADMINS, array_slice( $list, 0, 5 ), true );
	}

	/**
	 * Whether an administrator used this address lately.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	private static function is_admin_ip( $ip ) {
		$list = get_option( self::ADMINS, array() );
		return is_array( $list ) && in_array( $ip, $list, true );
	}

	/**
	 * Daily: refresh the lists, prune the log.
	 */
	public static function daily() {
		$s  = self::settings();
		$fw = TRP_Firewall::settings();
		if ( ! empty( $fw['on'] ) && ! empty( $s['g']['iplist']['on'] ) ) {
			self::update_lists();
		}
		if ( '1' === (string) get_option( 'trp_fw_events_db' ) ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE time < %d', TRP_Firewall::table(), time() - max( 1, (int) $s['log_days'] ) * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
	}

	/*
	 * Custom rules.
	 */

	/**
	 * Fields a custom rule can look at.
	 *
	 * @return array
	 */
	public static function fields() {
		$f = array(
			'url'       => __( 'Full address (path and query)', 'transara-pro' ),
			'path'      => __( 'Path', 'transara-pro' ),
			'query'     => __( 'Query string', 'transara-pro' ),
			'param_any' => __( 'Any parameter value', 'transara-pro' ),
			'param'     => __( 'Parameter (by name)', 'transara-pro' ),
			'ua'        => __( 'User agent', 'transara-pro' ),
			'referer'   => __( 'Referer', 'transara-pro' ),
			'ip'        => __( 'IP address or range', 'transara-pro' ),
			'method'    => __( 'Method (GET, POST…)', 'transara-pro' ),
			'cookie'    => __( 'Cookie', 'transara-pro' ),
			'header'    => __( 'Header (by name)', 'transara-pro' ),
		);
		if ( class_exists( 'TRP_Geo' ) && method_exists( 'TRP_Geo', 'country' ) ) {
			$f['country'] = __( 'Country (two-letter code)', 'transara-pro' );
		}
		return $f;
	}

	/**
	 * Operators.
	 *
	 * @return array
	 */
	public static function operators() {
		return array(
			'contains' => __( 'contains', 'transara-pro' ),
			'equals'   => __( 'equals', 'transara-pro' ),
			'starts'   => __( 'starts with', 'transara-pro' ),
			'regex'    => __( 'matches regex', 'transara-pro' ),
			'in'       => __( 'is in list', 'transara-pro' ),
		);
	}

	/**
	 * Actions.
	 *
	 * @return array
	 */
	public static function actions() {
		return array(
			'block' => __( 'Block', 'transara-pro' ),
			'allow' => __( 'Allow (skip the firewall rules)', 'transara-pro' ),
			'log'   => __( 'Log only', 'transara-pro' ),
			'rate'  => __( 'Rate limit', 'transara-pro' ),
		);
	}

	/**
	 * Custom rules, cleaned.
	 *
	 * @return array
	 */
	public static function rules() {
		$rules = get_option( self::RULES, array() );
		$out   = array();
		foreach ( is_array( $rules ) ? $rules : array() as $rule ) {
			$rule = self::clean_rule( $rule );
			if ( $rule ) {
				$out[] = $rule;
			}
		}
		return $out;
	}

	/**
	 * Clean one rule; null when it is not valid.
	 *
	 * @param mixed $r Rule.
	 * @return array|null
	 */
	public static function clean_rule( $r ) {
		if ( ! is_array( $r ) ) {
			return null;
		}
		$field  = isset( $r['field'] ) ? sanitize_key( $r['field'] ) : '';
		$op     = isset( $r['op'] ) ? sanitize_key( $r['op'] ) : 'contains';
		$action = isset( $r['action'] ) ? sanitize_key( $r['action'] ) : 'block';
		$value  = isset( $r['value'] ) ? trim( (string) $r['value'] ) : '';
		$value  = 'regex' === $op ? substr( wp_check_invalid_utf8( $value ), 0, 500 ) : sanitize_textarea_field( substr( $value, 0, 2000 ) );
		if ( ! isset( self::fields()[ $field ] ) && 'country' !== $field ) {
			return null;
		}
		if ( ! isset( self::operators()[ $op ] ) || ! isset( self::actions()[ $action ] ) || '' === $value ) {
			return null;
		}
		if ( 'regex' === $op && ! self::valid_regex( $value ) ) {
			return null;
		}
		return array(
			'id'     => isset( $r['id'] ) ? absint( $r['id'] ) : 0,
			'on'     => empty( $r['on'] ) ? 0 : 1,
			'field'  => $field,
			'name'   => isset( $r['name'] ) ? substr( sanitize_text_field( (string) $r['name'] ), 0, 100 ) : '',
			'op'     => $op,
			'value'  => $value,
			'action' => $action,
			'rate'   => isset( $r['rate'] ) ? max( 1, min( 100000, absint( $r['rate'] ) ) ) : 60,
			'note'   => isset( $r['note'] ) ? substr( sanitize_text_field( (string) $r['note'] ), 0, 200 ) : '',
			'skip'   => isset( $r['skip'] ) ? sanitize_key( $r['skip'] ) : '',
		);
	}

	/**
	 * Whether a regular expression compiles.
	 *
	 * @param string $re Pattern (without delimiters).
	 * @return bool
	 */
	public static function valid_regex( $re ) {
		return false !== @preg_match( self::regex( $re ), '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A bad pattern returns false.
	}

	/**
	 * Pattern with delimiters.
	 *
	 * @param string $re Pattern.
	 * @return string
	 */
	private static function regex( $re ) {
		return '~' . str_replace( '~', '\~', $re ) . '~i';
	}

	/**
	 * Values a rule's field has in this request.
	 *
	 * @param array $rule Rule.
	 * @return string[]
	 */
	private static function field_values( $rule ) {
		$name = $rule['name'];
		switch ( $rule['field'] ) {
			case 'url':
				return array( rawurldecode( self::server( 'REQUEST_URI' ) ) );
			case 'path':
				return array( self::path() );
			case 'query':
				return array( rawurldecode( self::server( 'QUERY_STRING' ) ) );
			case 'param_any':
				return array_merge( self::flatten( $_GET ), 'POST' === self::method() ? self::body() : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only to match rules.
			case 'param':
				$out = array();
				foreach ( array( $_GET, $_POST ) as $src ) { // phpcs:ignore WordPress.Security.NonceVerification -- Read only to match rules.
					if ( '' !== $name && isset( $src[ $name ] ) ) {
						$out = array_merge( $out, self::flatten( array( wp_unslash( $src[ $name ] ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read only to match rules.
					}
				}
				return $out;
			case 'ua':
				return array( self::server( 'HTTP_USER_AGENT' ) );
			case 'referer':
				return array( self::server( 'HTTP_REFERER' ) );
			case 'method':
				return array( self::method() );
			case 'cookie':
				if ( '' !== $name ) {
					return isset( $_COOKIE[ $name ] ) ? self::flatten( array( wp_unslash( $_COOKIE[ $name ] ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read only to match rules.
				}
				return self::flatten( wp_unslash( $_COOKIE ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read only to match rules.
			case 'header':
				return '' === $name ? array() : array( self::server( 'HTTP_' . strtoupper( str_replace( '-', '_', $name ) ) ) );
			case 'country':
				return class_exists( 'TRP_Geo' ) && method_exists( 'TRP_Geo', 'country' ) ? array( (string) TRP_Geo::country() ) : array();
		}
		return array();
	}

	/**
	 * Whether a custom rule matches this request.
	 *
	 * @param array  $rule Rule.
	 * @param string $ip   Visitor IP.
	 * @return bool
	 */
	public static function rule_matches( $rule, $ip ) {
		$list = array_filter( array_map( 'trim', preg_split( '/[\r\n,]+/', $rule['value'] ) ) );
		if ( 'ip' === $rule['field'] ) {
			if ( in_array( $rule['op'], array( 'equals', 'in' ), true ) ) {
				return TRP_Firewall::in_list( $ip, $list );
			}
			$values = array( $ip );
		} else {
			$values = self::field_values( $rule );
		}
		$needle = strtolower( $rule['value'] );
		foreach ( $values as $v ) {
			$v = (string) $v;
			$l = strtolower( $v );
			switch ( $rule['op'] ) {
				case 'contains':
					$hit = '' !== $needle && false !== strpos( $l, $needle );
					break;
				case 'equals':
					$hit = $l === $needle;
					break;
				case 'starts':
					$hit = 0 === strpos( $l, $needle );
					break;
				case 'regex':
					$hit = (bool) @preg_match( self::regex( $rule['value'] ), $v ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Checked when saved.
					break;
				default:
					$hit = in_array( $l, array_map( 'strtolower', $list ), true );
			}
			if ( $hit ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Count a rule hit. Rules that may match often (allow, log) are counted one time in ten.
	 *
	 * @param array $rule    Rule.
	 * @param bool  $sampled Count only sometimes.
	 */
	private static function hit( $rule, $sampled = false ) {
		$by = 1;
		if ( $sampled ) {
			if ( 1 !== wp_rand( 1, 10 ) ) {
				return;
			}
			$by = 10;
		}
		$hits = get_option( self::HITS, array() );
		$hits = is_array( $hits ) ? $hits : array();
		$id   = (int) $rule['id'];
		$hits[ $id ] = ( isset( $hits[ $id ] ) ? (int) $hits[ $id ] : 0 ) + $by;
		update_option( self::HITS, $hits, false );
	}

	/*
	 * XML-RPC.
	 */

	/**
	 * Jetpack's address ranges (https://jetpack.com/support/how-to-add-jetpack-ips-allowlist/).
	 *
	 * @return string[]
	 */
	public static function jetpack_ranges() {
		/**
		 * Jetpack's address ranges.
		 *
		 * @param string[] $ranges Ranges.
		 */
		return (array) apply_filters( 'trp_waf_jetpack_ranges', array( '122.248.245.244/32', '54.217.201.243/32', '54.232.116.4/32', '192.0.80.0/20', '192.0.96.0/20', '192.0.112.0/20', '195.234.108.0/22', '192.0.64.0/18' ) );
	}

	/**
	 * Remove the multicall and pingback methods.
	 *
	 * @param array $methods Methods.
	 * @return array
	 */
	public static function xmlrpc_methods( $methods ) {
		$s = self::settings();
		if ( ! empty( $s['xr_multicall'] ) && ! self::from_jetpack() ) {
			unset( $methods['system.multicall'] );
		}
		if ( ! empty( $s['xr_pingback'] ) || ! empty( $s['pings_off'] ) ) {
			unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		}
		return $methods;
	}

	/**
	 * Whether the request comes from Jetpack.
	 *
	 * @return bool
	 */
	private static function from_jetpack() {
		$ip = TRP_Firewall::ip();
		return '' !== $ip && TRP_Firewall::in_list( $ip, self::jetpack_ranges() );
	}

	/**
	 * Refuse attacks on xmlrpc.php before WordPress answers them.
	 */
	public static function xmlrpc_guard() {
		if ( class_exists( 'Transara_Settings' ) && Transara_Settings::on( 'trp_disable_xmlrpc' ) ) {
			return; // Fully off already.
		}
		$s  = self::settings();
		$ip = TRP_Firewall::ip();
		$fw = TRP_Firewall::settings();
		if ( '' === $ip || TRP_Firewall::in_list( $ip, $fw['allow'] ) || 'POST' !== self::method() ) {
			return;
		}
		$jetpack = self::from_jetpack();
		if ( ! empty( $s['xr_jetpack'] ) && ! $jetpack ) {
			TRP_Firewall::block( 'xmlrpc', $ip, 'not Jetpack' );
		}
		$raw    = (string) file_get_contents( 'php://input', false, null, 0, self::MAXBODY ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the request body.
		$method = preg_match( '#<methodName>\s*([\w.]+)\s*</methodName>#i', $raw, $m ) ? strtolower( $m[1] ) : '';
		if ( 'system.multicall' === $method && ! empty( $s['xr_multicall'] ) && ! $jetpack ) {
			TRP_Firewall::block( 'xmlrpc', 'system.multicall', 'multicall' );
		}
		if ( 0 === strpos( $method, 'pingback.' ) && ( ! empty( $s['xr_pingback'] ) || ! empty( $s['pings_off'] ) ) ) {
			TRP_Firewall::block( 'xmlrpc', $method, 'pingback' );
		}
		if ( ! empty( $s['xr_login'] ) && '' !== $method && ! preg_match( '/^(system\.|pingback\.|demo\.)/', $method ) ) {
			$fails = TRP_Firewall::count( 'xf' . md5( $ip ), 10 * MINUTE_IN_SECONDS, 0 );
			if ( $fails >= (int) $s['xr_login'] ) {
				TRP_Firewall::block( 'xmlrpc', $method, 'too many failed logins' );
			}
		}
	}

	/**
	 * Count a failed XML-RPC login.
	 */
	public static function xmlrpc_failed() {
		$ip = TRP_Firewall::ip();
		if ( '' !== $ip ) {
			TRP_Firewall::count( 'xf' . md5( $ip ), 10 * MINUTE_IN_SECONDS );
		}
	}

	/*
	 * REST API.
	 */

	/**
	 * Namespaces Transara and Aarye need: always open.
	 *
	 * @return string[]
	 */
	public static function rest_always() {
		/**
		 * REST namespaces that are never restricted.
		 *
		 * @param string[] $namespaces Namespaces.
		 */
		return (array) apply_filters( 'trp_waf_rest_always', array( 'transara/v1', 'trp/v1', 'aarye/v1', 'aarye-pro/v1' ) );
	}

	/**
	 * Whether a route is under one of the namespaces or routes in a list.
	 *
	 * @param string   $route Route (/ns/v1/...).
	 * @param string[] $list  Entries.
	 * @return bool
	 */
	private static function route_in( $route, $list ) {
		$route = strtolower( '/' . ltrim( $route, '/' ) );
		foreach ( (array) $list as $entry ) {
			$entry = strtolower( '/' . trim( (string) $entry, " /\t" ) );
			if ( '/' !== $entry && ( $route === $entry || 0 === strpos( $route, $entry . '/' ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Restrict the REST API for visitors and limit calls per address.
	 *
	 * @param mixed           $result  Result so far.
	 * @param WP_REST_Server  $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function rest_guard( $result, $server, $request ) {
		// Only real REST calls from outside; requests WordPress or plugins make internally (rest_do_request) are left alone.
		if ( null !== $result || is_user_logged_in() || ! defined( 'REST_REQUEST' ) || ! REST_REQUEST || self::$rest_seen ) {
			return $result;
		}
		self::$rest_seen = true;
		$s     = self::settings();
		$route = (string) $request->get_route();
		$ip    = TRP_Firewall::ip();
		$fw    = TRP_Firewall::settings();
		if ( '' === $ip || TRP_Firewall::in_list( $ip, $fw['allow'] ) || self::route_in( $route, self::rest_always() ) || self::excluded() ) {
			return $result;
		}
		if ( ! empty( $s['rest_rate'] ) ) {
			$n = TRP_Firewall::count( 'rr' . md5( $ip ) . gmdate( 'YmdHi' ), 90 );
			if ( $n > (int) $s['rest_rate'] ) {
				if ( $n === (int) $s['rest_rate'] + 1 ) {
					TRP_Firewall::record( 'rate_rest', $n . ' / min', 'blocked', $route );
				}
				return new WP_Error( 'trp_rest_rate', __( 'Too many requests. Please wait a minute.', 'transara-pro' ), array( 'status' => 429 ) );
			}
		}
		if ( 'private' === $s['rest_mode'] && ! self::route_in( $route, $s['rest_allow'] ) ) {
			TRP_Firewall::record( 'rest', '', 'blocked', substr( $route, 0, 100 ) );
			return new WP_Error( 'rest_login_required', __( 'Please log in to use this part of the site.', 'transara-pro' ), array( 'status' => 401 ) );
		}
		if ( 'block' === $s['rest_mode'] && self::route_in( $route, $s['rest_block'] ) ) {
			TRP_Firewall::record( 'rest', '', 'blocked', substr( $route, 0, 100 ) );
			return new WP_Error( 'rest_forbidden', __( 'This part of the site is not available.', 'transara-pro' ), array( 'status' => 403 ) );
		}
		return $result;
	}

	/**
	 * Hide the list of routes from visitors.
	 *
	 * @param WP_REST_Response $response Response.
	 * @return WP_REST_Response
	 */
	public static function rest_index( $response ) {
		if ( is_user_logged_in() || ! $response instanceof WP_REST_Response ) {
			return $response;
		}
		$data = $response->get_data();
		if ( is_array( $data ) ) {
			unset( $data['routes'], $data['namespaces'], $data['authentication'] );
			$response->set_data( $data );
		}
		return $response;
	}

	/*
	 * Comments.
	 */

	/**
	 * Honeypot field, marker and time token in the comment form.
	 */
	public static function comment_fields() {
		if ( is_user_logged_in() ) {
			return;
		}
		echo '<p class="trp-hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"><label>' . esc_html__( 'Leave this field empty', 'transara-pro' ) . ' <input type="text" name="trp_hp_url" value="" tabindex="-1" autocomplete="off" /></label></p>';
		echo '<input type="hidden" name="trp_hp" value="1" /><input type="hidden" name="trp_cts" value="" />';
	}

	/**
	 * Script that fetches the signed time when the visitor starts writing (works on cached pages).
	 */
	public static function comment_script() {
		if ( ! is_singular() || ! comments_open() || is_user_logged_in() ) {
			return;
		}
		wp_enqueue_script( 'trp-comments', TRP_URL . 'assets/js/trp-comments.js', array(), TRP_VERSION, array( 'strategy' => 'defer' ) );
		wp_add_inline_script( 'trp-comments', 'window.trpCts=' . wp_json_encode( array( 'url' => admin_url( 'admin-ajax.php?action=trp_cts' ) ) ) . ';', 'before' );
	}

	/**
	 * Signed time token.
	 *
	 * @param int $t Time.
	 * @return string
	 */
	private static function cts( $t ) {
		return $t . '.' . substr( hash_hmac( 'sha256', 'cts|' . $t, self::key() ), 0, 20 );
	}

	/**
	 * Hand out a signed time token.
	 */
	public static function comment_token() {
		nocache_headers();
		wp_send_json_success( self::cts( time() ) );
	}

	/**
	 * Reject comment spam before it is saved. Only counts are logged, never the comment text.
	 *
	 * @param array $data Comment data.
	 * @return array
	 */
	public static function comment_check( $data ) {
		if ( is_user_logged_in() || ( isset( $data['comment_type'] ) && in_array( $data['comment_type'], array( 'pingback', 'trackback' ), true ) ) ) {
			return $data;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Comment forms have no nonce for visitors; these are spam checks.
		$s      = self::settings();
		$ip     = isset( $data['comment_author_IP'] ) ? (string) $data['comment_author_IP'] : TRP_Firewall::ip();
		$posted = isset( $_POST['comment_post_ID'] );
		if ( ! empty( $s['cm_iplist'] ) && self::listed( $ip ) && ! self::is_admin_ip( $ip ) ) {
			self::comment_stop( 'known malicious address' );
		}
		if ( $posted && ! empty( $s['cm_honeypot'] ) && ! empty( $_POST['trp_hp_url'] ) ) {
			self::comment_stop( 'honeypot' );
		}
		if ( $posted && ! empty( $s['cm_direct'] ) ) {
			$ref  = (string) wp_get_raw_referer();
			$home = (string) wp_parse_url( home_url(), PHP_URL_HOST );
			if ( empty( $_POST['trp_hp'] ) || '' === $ref || strtolower( (string) wp_parse_url( $ref, PHP_URL_HOST ) ) !== strtolower( $home ) ) {
				self::comment_stop( 'posted directly' );
			}
		}
		if ( $posted && ! empty( $s['cm_time'] ) ) {
			$token = isset( $_POST['trp_cts'] ) ? sanitize_text_field( wp_unslash( $_POST['trp_cts'] ) ) : '';
			if ( '' === $token ) {
				add_filter( 'pre_comment_approved', array( __CLASS__, 'hold' ), 99 );
			} elseif ( ! preg_match( '/^(\d{10})\.[0-9a-f]{20}$/', $token, $m ) || ! hash_equals( self::cts( (int) $m[1] ), $token ) ) {
				self::comment_stop( 'bad time token' );
			} elseif ( time() - (int) $m[1] < 3 ) {
				self::comment_stop( 'too fast' );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$text = ( isset( $data['comment_content'] ) ? (string) $data['comment_content'] : '' ) . ' ' . ( isset( $data['comment_author_url'] ) ? (string) $data['comment_author_url'] : '' );
		if ( ! empty( $s['cm_links'] ) && preg_match_all( '#(https?://|www\.)#i', $text ) > (int) $s['cm_links'] ) {
			self::comment_stop( 'too many links' );
		}
		if ( ! empty( $s['cm_words'] ) ) {
			$all = strtolower( $text . ' ' . ( isset( $data['comment_author'] ) ? $data['comment_author'] : '' ) . ' ' . ( isset( $data['comment_author_email'] ) ? $data['comment_author_email'] : '' ) );
			foreach ( (array) $s['cm_words'] as $word ) {
				$word = strtolower( trim( (string) $word ) );
				if ( '' !== $word && false !== strpos( $all, $word ) ) {
					self::comment_stop( 'banned word' );
				}
			}
		}
		return $data;
	}

	/**
	 * Hold a comment for moderation.
	 *
	 * @param mixed $approved Status.
	 * @return mixed
	 */
	public static function hold( $approved ) {
		return 'spam' === $approved || 'trash' === $approved ? $approved : 0;
	}

	/**
	 * Refuse a comment.
	 *
	 * @param string $reason Why.
	 */
	private static function comment_stop( $reason ) {
		TRP_Firewall::record( 'comment', '', 'blocked', $reason );
		wp_die( esc_html__( 'Your comment could not be posted because it looks like spam. If you are a person, please go back, wait a few seconds and try again.', 'transara-pro' ), esc_html__( 'Comment not posted', 'transara-pro' ), array( 'response' => 403, 'back_link' => true ) );
	}

	/**
	 * Close comments and pings on old posts.
	 *
	 * @param bool        $open Open.
	 * @param int|WP_Post $post Post.
	 * @return bool
	 */
	public static function close_old( $open, $post ) {
		if ( ! $open ) {
			return $open;
		}
		$s    = self::settings();
		$post = get_post( $post );
		if ( $post && 'post' === $post->post_type && strtotime( $post->post_date_gmt . ' UTC' ) < time() - (int) $s['cm_close_days'] * DAY_IN_SECONDS ) {
			return false;
		}
		return $open;
	}

	/*
	 * Trackbacks and pingbacks.
	 */

	/**
	 * Option value "closed".
	 *
	 * @return string
	 */
	public static function closed() {
		return 'closed';
	}

	/**
	 * Option value "0".
	 *
	 * @return string
	 */
	public static function zero() {
		return '0';
	}

	/**
	 * No X-Pingback header.
	 *
	 * @param array $headers Headers.
	 * @return array
	 */
	public static function no_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Send no pingbacks.
	 *
	 * @param array $links Links (by reference).
	 */
	public static function no_self_ping( &$links ) {
		$links = array();
	}

	/**
	 * Refuse wp-trackback.php and /trackback/ addresses.
	 */
	public static function trackback_guard() {
		$path = self::path();
		if ( '/wp-trackback.php' === substr( $path, -17 ) || ( 'template_redirect' === current_action() && is_trackback() ) ) {
			TRP_Firewall::block( 'trackback', $path );
		}
	}

	/*
	 * Admin.
	 */

	/**
	 * Firewall screen tabs.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tabs( $tabs ) {
		return array_merge(
			$tabs,
			array(
				'rules'    => array( __( 'Rules', 'transara-pro' ), array( __CLASS__, 'tab_rules' ) ),
				'custom'   => array( __( 'Custom rules', 'transara-pro' ), array( __CLASS__, 'tab_custom' ) ),
				'iplists'  => array( __( 'IP lists', 'transara-pro' ), array( __CLASS__, 'tab_iplists' ) ),
				'xmlrpc'   => array( __( 'XML-RPC & REST', 'transara-pro' ), array( __CLASS__, 'tab_xmlrpc' ) ),
				'comments' => array( __( 'Comments', 'transara-pro' ), array( __CLASS__, 'tab_comments' ) ),
				'ddos'     => array( __( 'Floods (DDoS)', 'transara-pro' ), array( __CLASS__, 'tab_ddos' ) ),
				'log'      => array( __( 'Log', 'transara-pro' ), array( __CLASS__, 'tab_log' ) ),
			)
		);
	}

	/**
	 * Admin styles on the firewall screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function admin_assets( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE ) ) {
			wp_enqueue_style( 'trp-waf', TRP_URL . 'assets/css/trp-waf.css', array(), TRP_VERSION );
		}
	}

	/**
	 * Only Transara managers may use the firewall screens (each handler then checks its nonce).
	 */
	private static function check() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
	}

	/**
	 * Back to a tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args More query arguments.
	 */
	private static function back( $tab, $args = array() ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => self::PAGE, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Link to a tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args More query arguments.
	 * @return string
	 */
	private static function url( $tab, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Action link with a nonce.
	 *
	 * @param string $action Action (without trp_waf_).
	 * @param array  $args   Arguments.
	 * @return string
	 */
	private static function action_url( $action, $args = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'trp_waf_' . $action ), $args ), admin_url( 'admin-post.php' ) ), 'trp_waf_' . $action );
	}

	/**
	 * Note when the firewall is off.
	 */
	private static function off_note() {
		$fw = TRP_Firewall::settings();
		if ( empty( $fw['on'] ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The firewall is off, so the request checks on this tab do not run yet. Turn it on in the Overview tab.', 'transara-pro' ) . '</p></div>';
		}
	}

	/**
	 * Start a settings form.
	 *
	 * @param string $tab   Tab.
	 * @param string $title Card title.
	 * @param string $lead  Lead text.
	 */
	private static function form_open( $tab, $title, $lead = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_waf_save" /><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '" />';
		wp_nonce_field( 'trp_waf_save' );
		echo '<section class="transara-card"><h2>' . esc_html( $title ) . '</h2>' . ( '' !== $lead ? '<p class="transara-card__lead">' . esc_html( $lead ) . '</p>' : '' ) . '<table class="form-table" role="presentation">';
	}

	/**
	 * End a settings form.
	 */
	private static function form_close() {
		echo '</table><div class="transara-savebar">';
		submit_button( __( 'Save changes', 'transara-pro' ), 'primary', 'submit', false );
		echo '</div></section></form>';
	}

	/**
	 * Switch row.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label.
	 * @param string $desc  Description.
	 */
	private static function row_check( $key, $label, $desc = '' ) {
		$s = self::settings();
		echo '<tr><th scope="row"></th><td><input type="hidden" name="waf[' . esc_attr( $key ) . ']" value="0" /><label class="transara-switch"><input type="checkbox" name="waf[' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $s[ $key ] ), true, false ) . ' /><span class="transara-switch__ui" aria-hidden="true"></span> ' . esc_html( $label ) . '</label>' . ( '' !== $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>';
	}

	/**
	 * Number row.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label.
	 * @param string $after Text after the box.
	 */
	private static function row_number( $key, $label, $after = '' ) {
		$s = self::settings();
		echo '<tr><th scope="row"><label for="trp-waf-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input type="number" min="0" class="small-text" id="trp-waf-' . esc_attr( $key ) . '" name="waf[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) (int) $s[ $key ] ) . '" /> <span class="description">' . esc_html( $after ) . '</span></td></tr>';
	}

	/**
	 * Lines row.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label.
	 * @param string $desc  Description.
	 */
	private static function row_lines( $key, $label, $desc = '' ) {
		$s = self::settings();
		echo '<tr><th scope="row"><label for="trp-waf-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><textarea class="large-text code" rows="4" id="trp-waf-' . esc_attr( $key ) . '" name="waf[' . esc_attr( $key ) . ']">' . esc_textarea( implode( "\n", (array) $s[ $key ] ) ) . '</textarea>' . ( '' !== $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>';
	}

	/**
	 * Overview cards: chart, top addresses and countries, "under attack" switch.
	 */
	public static function overview() {
		global $wpdb;
		if ( '1' !== (string) get_option( 'trp_fw_events_db' ) ) {
			return;
		}
		$t      = TRP_Firewall::table();
		$since  = time() - 30 * DAY_IN_SECONDS;
		$offset = (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own table, read for the admin screen.
		$days = $wpdb->get_results( $wpdb->prepare( 'SELECT FLOOR((time + %d) / 86400) AS d, SUM(action = %s) AS b, SUM(action = %s) AS l FROM %i WHERE time >= %d GROUP BY d', $offset, 'blocked', 'logged', $t, $since ), ARRAY_A );
		$ips  = $wpdb->get_results( $wpdb->prepare( 'SELECT ip, MAX(country) AS country, COUNT(*) AS n FROM %i WHERE time >= %d AND action = %s GROUP BY ip ORDER BY n DESC LIMIT 10', $t, $since, 'blocked' ), ARRAY_A );
		$ccs  = $wpdb->get_results( $wpdb->prepare( 'SELECT country, COUNT(*) AS n FROM %i WHERE time >= %d AND action = %s AND country <> %s GROUP BY country ORDER BY n DESC LIMIT 10', $t, $since, 'blocked', '' ), ARRAY_A );
		$top  = $wpdb->get_results( $wpdb->prepare( 'SELECT grp, COUNT(*) AS n FROM %i WHERE time >= %d GROUP BY grp ORDER BY n DESC LIMIT 8', $t, $since ), ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		$by = array();
		foreach ( (array) $days as $row ) {
			$by[ (int) $row['d'] ] = array( (int) $row['b'], (int) $row['l'] );
		}
		$today = (int) floor( ( time() + $offset ) / DAY_IN_SECONDS );
		$max   = 1;
		foreach ( $by as $v ) {
			$max = max( $max, $v[0] + $v[1] );
		}
		$labels = TRP_Firewall::labels();

		$attack = self::under_attack();
		$s      = self::settings();
		echo '<div class="transara-grid">';
		echo '<section class="transara-card' . ( $attack ? ' trp-waf-alert' : '' ) . '"><h2>' . esc_html__( 'Under attack mode', 'transara-pro' ) . '</h2><p>' . esc_html( $attack ? __( 'On: visitors get a short browser check before the site loads.', 'transara-pro' ) : __( 'Off. Turn it on during a flood of requests: visitors get a one-second browser check, bots that cannot run JavaScript are stopped.', 'transara-pro' ) ) . '</p><p>';
		if ( $attack ) {
			echo '<a class="button" href="' . esc_url( self::action_url( 'attack', array( 'to' => 0 ) ) ) . '">' . esc_html__( 'Turn off', 'transara-pro' ) . '</a>';
		} else {
			echo '<a class="button button-primary" href="' . esc_url( self::action_url( 'attack', array( 'to' => 1 ) ) ) . '">' . esc_html__( 'Turn on now', 'transara-pro' ) . '</a>';
		}
		echo '</p>' . ( empty( $s['attack_auto'] ) ? '' : '<p class="description">' . esc_html__( 'Turns on by itself when traffic goes over the limit set in the Floods tab.', 'transara-pro' ) . '</p>' ) . '</section>';

		echo '<section class="transara-card trp-waf-wide"><h2>' . esc_html__( 'Last 30 days', 'transara-pro' ) . '</h2><div class="trp-waf-chart" role="img" aria-label="' . esc_attr__( 'Blocked and logged requests a day, last 30 days', 'transara-pro' ) . '">';
		for ( $d = $today - 29; $d <= $today; $d++ ) {
			$v     = isset( $by[ $d ] ) ? $by[ $d ] : array( 0, 0 );
			$title = wp_date( get_option( 'date_format' ), $d * DAY_IN_SECONDS - $offset + 43200 ) . ': ' . $v[0] . ' ' . __( 'blocked', 'transara-pro' ) . ', ' . $v[1] . ' ' . __( 'logged', 'transara-pro' );
			echo '<span class="trp-waf-bar" title="' . esc_attr( $title ) . '"><i class="b" style="height:' . esc_attr( (string) round( 100 * $v[0] / $max ) ) . '%"></i><i class="l" style="height:' . esc_attr( (string) round( 100 * $v[1] / $max ) ) . '%"></i></span>';
		}
		echo '</div><p class="description"><span class="trp-waf-key b"></span> ' . esc_html__( 'blocked', 'transara-pro' ) . ' &nbsp; <span class="trp-waf-key l"></span> ' . esc_html__( 'logged only', 'transara-pro' ) . '</p></section>';
		echo '</div><div class="transara-grid">';

		echo '<section class="transara-card"><h2>' . esc_html__( 'Top blocked addresses', 'transara-pro' ) . '</h2>';
		if ( $ips ) {
			echo '<table class="widefat striped"><tbody>';
			foreach ( $ips as $row ) {
				echo '<tr><td><a href="' . esc_url( self::url( 'log', array( 'ip' => $row['ip'] ) ) ) . '"><code>' . esc_html( $row['ip'] ) . '</code></a> ' . esc_html( $row['country'] ) . '</td><td>' . esc_html( number_format_i18n( (int) $row['n'] ) ) . '</td><td><a class="button button-small" href="' . esc_url( self::action_url( 'ip', array( 'do' => 'block', 'ip' => $row['ip'] ) ) ) . '">' . esc_html__( 'Block', 'transara-pro' ) . '</a></td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'Nothing blocked in the last 30 days.', 'transara-pro' ) . '</p>';
		}
		echo '</section><section class="transara-card"><h2>' . esc_html__( 'Top countries', 'transara-pro' ) . '</h2>';
		if ( $ccs ) {
			echo '<table class="widefat striped"><tbody>';
			foreach ( $ccs as $row ) {
				echo '<tr><td>' . esc_html( $row['country'] ) . '</td><td>' . esc_html( number_format_i18n( (int) $row['n'] ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'No country data yet (countries are shown when the country lookup in this screen is set up).', 'transara-pro' ) . '</p>';
		}
		echo '</section><section class="transara-card"><h2>' . esc_html__( 'Top rules', 'transara-pro' ) . '</h2>';
		if ( $top ) {
			echo '<table class="widefat striped"><tbody>';
			foreach ( $top as $row ) {
				echo '<tr><td><a href="' . esc_url( self::url( 'log', array( 'grp' => $row['grp'] ) ) ) . '">' . esc_html( isset( $labels[ $row['grp'] ] ) ? $labels[ $row['grp'] ] : $row['grp'] ) . '</a></td><td>' . esc_html( number_format_i18n( (int) $row['n'] ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'No events yet.', 'transara-pro' ) . '</p>';
		}
		echo '</section></div>';
	}

	/**
	 * Rules tab.
	 */
	public static function tab_rules() {
		self::off_note();
		$s = self::settings();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_waf_save" /><input type="hidden" name="tab" value="rules" />';
		wp_nonce_field( 'trp_waf_save' );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Built-in rules', 'transara-pro' ) . '</h2><p class="transara-card__lead">' . esc_html__( 'The firewall looks inside every request: the address, its parameters, form posts, JSON and cookies. "Log only" lets you see what a rule would block before you let it block. Logged-in administrators are never checked, and form posts from editors and authors are not inspected, so saving posts with HTML or code always works.', 'transara-pro' ) . '</p>';
		echo '<table class="widefat striped trp-waf-groups"><thead><tr><th>' . esc_html__( 'Rule', 'transara-pro' ) . '</th><th>' . esc_html__( 'On', 'transara-pro' ) . '</th><th>' . esc_html__( 'When it matches', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( self::groups() as $key => $group ) {
			$g = $s['g'][ $key ];
			echo '<tr><td><strong>' . esc_html( $group[0] ) . '</strong><p class="description">' . esc_html( $group[1] ) . '</p></td>';
			echo '<td><input type="hidden" name="waf[g][' . esc_attr( $key ) . '][on]" value="0" /><label class="transara-switch"><input type="checkbox" name="waf[g][' . esc_attr( $key ) . '][on]" value="1"' . checked( ! empty( $g['on'] ), true, false ) . ' /><span class="transara-switch__ui" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $group[0] ) . '</span></label></td>';
			echo '<td><select name="waf[g][' . esc_attr( $key ) . '][mode]"><option value="block"' . selected( $g['mode'], 'block', false ) . '>' . esc_html__( 'Block', 'transara-pro' ) . '</option><option value="log"' . selected( $g['mode'], 'log', false ) . '>' . esc_html__( 'Log only', 'transara-pro' ) . '</option></select></td></tr>';
		}
		echo '</tbody></table><table class="form-table" role="presentation">';
		self::row_lines( 'excl', __( 'Never inspect these addresses', 'transara-pro' ), __( 'Payment callbacks and webhooks. One per line; any address that contains the text is skipped by the inspection and browser rules (the IP lists still apply).', 'transara-pro' ) );
		self::row_lines( 'ua_allow', __( 'Allowed scripts', 'transara-pro' ), __( 'For "Scripts and code libraries": user agents that contain any of these words are allowed. One per line.', 'transara-pro' ) );
		echo '</table><div class="transara-savebar">';
		submit_button( __( 'Save changes', 'transara-pro' ), 'primary', 'submit', false );
		echo '</div></section></form>';
	}

	/**
	 * Custom rules tab.
	 */
	public static function tab_custom() {
		self::off_note();
		$rules  = self::rules();
		$hits   = get_option( self::HITS, array() );
		$hits   = is_array( $hits ) ? $hits : array();
		$fields = self::fields();
		$ops    = self::operators();
		$acts   = self::actions();
		$labels = TRP_Firewall::labels();
		$edit   = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a rule to show.
		$cur    = array(
			'id'     => 0,
			'on'     => 1,
			'field'  => 'path',
			'name'   => '',
			'op'     => 'contains',
			'value'  => '',
			'action' => 'block',
			'rate'   => 60,
			'note'   => '',
			'skip'   => '',
		);
		foreach ( $rules as $r ) {
			if ( $r['id'] === $edit ) {
				$cur = $r;
			}
		}

		echo '<section class="transara-card"><h2>' . esc_html__( 'Custom rules', 'transara-pro' ) . '</h2><p class="transara-card__lead">' . esc_html__( '"Allow" rules are checked first and let a request skip the firewall rules (the never-block and always-block lists still apply). Then block, rate limit and log rules run in the order shown.', 'transara-pro' ) . '</p>';
		if ( $rules ) {
			echo '<table class="widefat striped"><thead><tr><th>#</th><th>' . esc_html__( 'If', 'transara-pro' ) . '</th><th>' . esc_html__( 'Then', 'transara-pro' ) . '</th><th>' . esc_html__( 'Note', 'transara-pro' ) . '</th><th>' . esc_html__( 'Hits', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rules as $r ) {
				$then = $acts[ $r['action'] ];
				if ( 'rate' === $r['action'] ) {
					/* translators: %d: requests a minute. */
					$then = sprintf( __( 'Rate limit: %d a minute', 'transara-pro' ), $r['rate'] );
				} elseif ( 'allow' === $r['action'] && '' !== $r['skip'] ) {
					/* translators: %s: rule name. */
					$then = sprintf( __( 'Allow (skip: %s)', 'transara-pro' ), isset( $labels[ $r['skip'] ] ) ? $labels[ $r['skip'] ] : $r['skip'] );
				}
				echo '<tr' . ( $r['on'] ? '' : ' class="trp-waf-off"' ) . '><td>' . esc_html( (string) $r['id'] ) . '</td><td>' . esc_html( $fields[ $r['field'] ] ?? $r['field'] ) . ( '' !== $r['name'] ? ' <code>' . esc_html( $r['name'] ) . '</code>' : '' ) . ' ' . esc_html( $ops[ $r['op'] ] ) . ' <code>' . esc_html( mb_substr( $r['value'], 0, 80 ) ) . '</code></td><td>' . esc_html( $then ) . '</td><td>' . esc_html( $r['note'] ) . '</td><td>' . esc_html( number_format_i18n( isset( $hits[ $r['id'] ] ) ? (int) $hits[ $r['id'] ] : 0 ) ) . '</td><td class="trp-waf-actions">';
				echo '<a href="' . esc_url( self::url( 'custom', array( 'edit' => $r['id'] ) ) ) . '">' . esc_html__( 'Edit', 'transara-pro' ) . '</a> | <a href="' . esc_url( self::action_url( 'rule_do', array( 'do' => 'toggle', 'id' => $r['id'] ) ) ) . '">' . esc_html( $r['on'] ? __( 'Turn off', 'transara-pro' ) : __( 'Turn on', 'transara-pro' ) ) . '</a> | <a href="' . esc_url( self::action_url( 'rule_do', array( 'do' => 'up', 'id' => $r['id'] ) ) ) . '" aria-label="' . esc_attr__( 'Move up', 'transara-pro' ) . '">↑</a> <a href="' . esc_url( self::action_url( 'rule_do', array( 'do' => 'down', 'id' => $r['id'] ) ) ) . '" aria-label="' . esc_attr__( 'Move down', 'transara-pro' ) . '">↓</a> | <a class="trp-waf-delete" href="' . esc_url( self::action_url( 'rule_do', array( 'do' => 'delete', 'id' => $r['id'] ) ) ) . '">' . esc_html__( 'Delete', 'transara-pro' ) . '</a></td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'No custom rules yet.', 'transara-pro' ) . '</p>';
		}
		echo '</section>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_waf_rule_save" /><input type="hidden" name="rule[id]" value="' . esc_attr( (string) $cur['id'] ) . '" /><input type="hidden" name="rule[skip]" value="' . esc_attr( $cur['skip'] ) . '" />';
		wp_nonce_field( 'trp_waf_rule_save' );
		echo '<section class="transara-card"><h2>' . esc_html( $cur['id'] ? __( 'Edit rule', 'transara-pro' ) : __( 'Add a rule', 'transara-pro' ) ) . '</h2><table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="trp-r-field">' . esc_html__( 'Look at', 'transara-pro' ) . '</label></th><td><select id="trp-r-field" name="rule[field]">';
		foreach ( $fields as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur['field'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <label>' . esc_html__( 'Name (for parameter, cookie or header):', 'transara-pro' ) . ' <input type="text" name="rule[name]" class="regular-text" value="' . esc_attr( $cur['name'] ) . '" /></label></td></tr>';
		echo '<tr><th scope="row"><label for="trp-r-op">' . esc_html__( 'Condition', 'transara-pro' ) . '</label></th><td><select id="trp-r-op" name="rule[op]">';
		foreach ( $ops as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur['op'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th scope="row"><label for="trp-r-value">' . esc_html__( 'Value', 'transara-pro' ) . '</label></th><td><textarea id="trp-r-value" name="rule[value]" class="large-text code" rows="2">' . esc_textarea( $cur['value'] ) . '</textarea><p class="description">' . esc_html__( 'Not case sensitive. For "is in list", one value per line or separated by commas. For IP addresses, ranges such as 203.0.113.0/24 work with "equals" and "is in list". Regex is written without delimiters, for example ^/old-page/.', 'transara-pro' ) . '</p></td></tr>';
		echo '<tr><th scope="row"><label for="trp-r-action">' . esc_html__( 'Then', 'transara-pro' ) . '</label></th><td><select id="trp-r-action" name="rule[action]">';
		foreach ( $acts as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur['action'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <label>' . esc_html__( 'Rate limit:', 'transara-pro' ) . ' <input type="number" min="1" class="small-text" name="rule[rate]" value="' . esc_attr( (string) $cur['rate'] ) . '" /> ' . esc_html__( 'requests a minute per visitor', 'transara-pro' ) . '</label></td></tr>';
		echo '<tr><th scope="row"><label for="trp-r-note">' . esc_html__( 'Note', 'transara-pro' ) . '</label></th><td><input type="text" id="trp-r-note" name="rule[note]" class="regular-text" value="' . esc_attr( $cur['note'] ) . '" /></td></tr>';
		echo '<tr><th scope="row"></th><td><input type="hidden" name="rule[on]" value="0" /><label class="transara-switch"><input type="checkbox" name="rule[on]" value="1"' . checked( ! empty( $cur['on'] ), true, false ) . ' /><span class="transara-switch__ui" aria-hidden="true"></span> ' . esc_html__( 'Rule is on', 'transara-pro' ) . '</label></td></tr>';
		echo '</table><div class="transara-savebar">';
		submit_button( $cur['id'] ? __( 'Save rule', 'transara-pro' ) : __( 'Add rule', 'transara-pro' ), 'primary', 'submit', false );
		if ( $cur['id'] ) {
			echo ' <a class="button" href="' . esc_url( self::url( 'custom' ) ) . '">' . esc_html__( 'Cancel', 'transara-pro' ) . '</a>';
		}
		echo '</div></section></form>';

		echo '<section class="transara-card"><h2>' . esc_html__( 'Import and export', 'transara-pro' ) . '</h2><p><a class="button" href="' . esc_url( self::action_url( 'rules_export' ) ) . '">' . esc_html__( 'Export rules (JSON)', 'transara-pro' ) . '</a></p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_waf_rules_import" />';
		wp_nonce_field( 'trp_waf_rules_import' );
		echo '<p><label for="trp-r-import">' . esc_html__( 'Paste exported rules:', 'transara-pro' ) . '</label><br /><textarea id="trp-r-import" name="json" class="large-text code" rows="4"></textarea></p><p><label><input type="checkbox" name="replace" value="1" /> ' . esc_html__( 'Replace the current rules (otherwise they are added)', 'transara-pro' ) . '</label></p>';
		submit_button( __( 'Import', 'transara-pro' ), 'secondary', 'submit', false );
		echo '</form></section>';
	}

	/**
	 * IP lists tab.
	 */
	public static function tab_iplists() {
		self::off_note();
		$s    = self::settings();
		$meta = get_option( self::IPDB, array() );
		$meta = is_array( $meta ) ? $meta : array();
		$st   = isset( $meta['sources'] ) && is_array( $meta['sources'] ) ? $meta['sources'] : array();
		$fmt  = get_option( 'date_format' ) . ' H:i';
		self::form_open( 'iplists', __( 'Known malicious addresses', 'transara-pro' ), __( 'Public lists of addresses that attack websites are downloaded once a day and checked on every request. Turn the rule on or off in the Rules tab. Your own address and addresses on the "Never block" list are never blocked.', 'transara-pro' ) );
		echo '<tr><th scope="row">' . esc_html__( 'Lists', 'transara-pro' ) . '</th><td>';
		foreach ( self::sources() as $key => $source ) {
			$info = isset( $st[ $key ] ) ? $st[ $key ] : array();
			echo '<p><input type="hidden" name="waf[sources][' . esc_attr( $key ) . ']" value="0" /><label class="transara-switch"><input type="checkbox" name="waf[sources][' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $s['sources'][ $key ] ), true, false ) . ' /><span class="transara-switch__ui" aria-hidden="true"></span> ' . esc_html( $source[0] ) . '</label> <span class="description">';
			if ( ! empty( $info['ok'] ) ) {
				/* translators: 1: number of ranges, 2: date. */
				echo esc_html( sprintf( __( '%1$s ranges, updated %2$s', 'transara-pro' ), number_format_i18n( (int) $info['count'] ), wp_date( $fmt, (int) $info['ok'] ) ) );
			}
			if ( ! empty( $info['error'] ) ) {
				/* translators: %s: error message. */
				echo ' <span class="trp-waf-err">' . esc_html( sprintf( __( 'Last download failed (%s); the previous copy is kept.', 'transara-pro' ), $info['error'] ) ) . '</span>';
			}
			echo '</span></p>';
		}
		echo '<p class="description">' . esc_html__( 'FireHOL level 1 and Spamhaus DROP are made to have almost no false alarms. IPsum and Emerging Threats are larger and may include shared addresses.', 'transara-pro' ) . '</p></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Now in use', 'transara-pro' ) . '</th><td>';
		if ( ! empty( $meta['updated'] ) ) {
			/* translators: 1: number of ranges, 2: date. */
			echo esc_html( sprintf( __( '%1$s address ranges (built %2$s).', 'transara-pro' ), number_format_i18n( (int) $meta['ranges'] ), wp_date( $fmt, (int) $meta['updated'] ) ) );
		} else {
			echo esc_html__( 'Not downloaded yet.', 'transara-pro' );
		}
		$admins = get_option( self::ADMINS, array() );
		if ( is_array( $admins ) && $admins ) {
			/* translators: %s: IP addresses. */
			echo '<p class="description">' . esc_html( sprintf( __( 'Never blocked (addresses administrators used lately): %s', 'transara-pro' ), implode( ', ', $admins ) ) ) . '</p>';
		}
		echo '</td></tr>';
		self::form_close();
		echo '<p><a class="button" href="' . esc_url( self::action_url( 'ipdb_update' ) ) . '">' . esc_html__( 'Download the lists now', 'transara-pro' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'Lists: FireHOL (iplists.firehol.org), Spamhaus DROP (spamhaus.org), IPsum (github.com/stamparm/ipsum), Emerging Threats (rules.emergingthreats.net). Only the list files are downloaded; nothing about your site or visitors is sent.', 'transara-pro' ) . '</p>';
		echo '<p>' . esc_html__( 'Your own block and allow lists are in the Overview tab.', 'transara-pro' ) . '</p>';
	}

	/**
	 * XML-RPC and REST tab.
	 */
	public static function tab_xmlrpc() {
		$s = self::settings();
		if ( Transara_Settings::on( 'trp_disable_xmlrpc' ) ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'XML-RPC is fully turned off in Security › Hardening, so the XML-RPC settings below are not needed.', 'transara-pro' ) . '</p></div>';
		}
		self::form_open( 'xmlrpc', __( 'XML-RPC', 'transara-pro' ), __( 'For sites that keep XML-RPC on (the WordPress app, Jetpack, some publishing tools). These work even when the firewall is off.', 'transara-pro' ) );
		self::row_check( 'xr_multicall', __( 'Block system.multicall', 'transara-pro' ), __( 'Attackers use it to try hundreds of passwords in one request. Jetpack is not affected.', 'transara-pro' ) );
		self::row_number( 'xr_login', __( 'Failed XML-RPC logins', 'transara-pro' ), __( 'per address in 10 minutes before XML-RPC logins are refused (0 = no limit)', 'transara-pro' ) );
		self::row_check( 'xr_pingback', __( 'Turn off pingback methods', 'transara-pro' ), __( 'pingback.ping is used to attack other sites through yours.', 'transara-pro' ) );
		self::row_check( 'xr_jetpack', __( 'Only allow XML-RPC from Jetpack', 'transara-pro' ), __( 'Turn on if Jetpack is the only thing that uses XML-RPC. The WordPress app will stop working with this site.', 'transara-pro' ) );
		echo '</table><h2>' . esc_html__( 'REST API', 'transara-pro' ) . '</h2><table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="trp-waf-rest_mode">' . esc_html__( 'Access for visitors', 'transara-pro' ) . '</label></th><td><select id="trp-waf-rest_mode" name="waf[rest_mode]">';
		foreach (
			array(
				'open'    => __( 'Open (WordPress default)', 'transara-pro' ),
				'private' => __( 'Logged-in users only, except the namespaces below', 'transara-pro' ),
				'block'   => __( 'Block only the routes listed below', 'transara-pro' ),
			) as $k => $label
		) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['rest_mode'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		/* translators: %s: namespaces. */
		echo '</select><p class="description">' . esc_html( sprintf( __( 'Logged-in users (the block editor, Elementor) are never restricted. Always open: %s and the "Never inspect" addresses.', 'transara-pro' ), implode( ', ', self::rest_always() ) ) ) . '</p></td></tr>';
		self::row_lines( 'rest_allow', __( 'Open to visitors', 'transara-pro' ), __( 'With "Logged-in users only": namespaces or routes visitors may still use, one per line (contact-form-7, wc/store, oembed). Add wp/v2 if your theme or a plugin reads posts through the REST API.', 'transara-pro' ) );
		self::row_lines( 'rest_block', __( 'Blocked for visitors', 'transara-pro' ), __( 'With "Block only the routes listed": one per line, for example wp/v2/users or wp/v2/comments.', 'transara-pro' ) );
		self::row_check( 'rest_index', __( 'Hide the list of routes from visitors', 'transara-pro' ), __( '/wp-json/ no longer shows every route of every plugin to visitors.', 'transara-pro' ) );
		self::row_number( 'rest_rate', __( 'REST requests a minute', 'transara-pro' ), __( 'per visitor (0 = no limit). Logged-in users are not counted.', 'transara-pro' ) );
		self::form_close();
	}

	/**
	 * Comments tab.
	 */
	public static function tab_comments() {
		global $wpdb;
		$s     = self::settings();
		$count = 0;
		if ( '1' === (string) get_option( 'trp_fw_events_db' ) ) {
			$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE grp = %s AND time >= %d', TRP_Firewall::table(), 'comment', time() - 30 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
		echo '<div class="transara-grid"><section class="transara-card transara-stat"><h2>' . esc_html__( 'Spam comments stopped in 30 days', 'transara-pro' ) . '</h2><p class="transara-big">' . esc_html( number_format_i18n( $count ) ) . '</p><p class="description">' . esc_html__( 'Only the count and the reason are kept, never the comment.', 'transara-pro' ) . '</p></section></div>';
		self::form_open( 'comments', __( 'Comment spam', 'transara-pro' ), __( 'Checks comments from visitors before they are saved. Logged-in users are not checked. These work even when the firewall is off.', 'transara-pro' ) );
		self::row_check( 'cm_on', __( 'Protect comments', 'transara-pro' ) );
		self::row_check( 'cm_honeypot', __( 'Hidden trap field', 'transara-pro' ), __( 'A field people cannot see. Bots fill it in and are stopped.', 'transara-pro' ) );
		self::row_check( 'cm_time', __( 'Time trap', 'transara-pro' ), __( 'Comments sent less than 3 seconds after the visitor started writing are stopped. Works with cached pages. Comments from browsers without JavaScript wait for your approval instead.', 'transara-pro' ) );
		self::row_check( 'cm_direct', __( 'Stop comments sent straight to wp-comments-post.php', 'transara-pro' ), __( 'Comments must come from your own comment form (with your site as the referer). Leave off if you use a comment plugin with its own form.', 'transara-pro' ) );
		self::row_number( 'cm_links', __( 'Most links in a comment', 'transara-pro' ), __( 'more links than this and the comment is stopped (0 = no limit)', 'transara-pro' ) );
		self::row_lines( 'cm_words', __( 'Banned words', 'transara-pro' ), __( 'Comments that contain any of these (in the text, name, email or website) are stopped. One per line.', 'transara-pro' ) );
		self::row_check( 'cm_iplist', __( 'Stop comments from known malicious addresses', 'transara-pro' ), __( 'Uses the IP lists, once they are downloaded.', 'transara-pro' ) );
		self::row_number( 'cm_close_days', __( 'Close comments after', 'transara-pro' ), __( 'days on posts (0 = never)', 'transara-pro' ) );
		echo '</table><h2>' . esc_html__( 'Trackbacks and pingbacks', 'transara-pro' ) . '</h2><table class="form-table" role="presentation">';
		self::row_check( 'pings_off', __( 'Turn off trackbacks and pingbacks', 'transara-pro' ), __( 'Your site stops sending and receiving them: new posts have pings closed, the X-Pingback header and the pingback methods are removed, and wp-trackback.php is blocked. Almost all trackbacks today are spam.', 'transara-pro' ) );
		self::form_close();
		echo '<p><a class="button" href="' . esc_url( self::action_url( 'pings_close' ) ) . '">' . esc_html__( 'Close pings on all existing posts', 'transara-pro' ) . '</a></p>';
	}

	/**
	 * Floods tab.
	 */
	public static function tab_ddos() {
		self::off_note();
		$fw = TRP_Firewall::settings();
		self::form_open( 'ddos', __( 'Request limits', 'transara-pro' ), __( 'Limits per visitor address a minute (0 = no limit). A visitor over a limit is blocked for the time set in the Overview tab. Logged-in users, the "Never block" list and the "Never inspect" addresses are not limited. Pages served from the page cache are not counted.', 'transara-pro' ) );
		echo '<tr><th scope="row"><label for="trp-fw-rate">' . esc_html__( 'All requests', 'transara-pro' ) . '</label></th><td><input type="number" min="0" class="small-text" id="trp-fw-rate" name="fw[rate]" value="' . esc_attr( (string) (int) $fw['rate'] ) . '" /> <span class="description">' . esc_html__( 'a minute (120 suits most sites)', 'transara-pro' ) . '</span></td></tr>';
		self::row_number( 'dd_page', __( 'Page views', 'transara-pro' ), __( 'a minute', 'transara-pro' ) );
		self::row_number( 'dd_post', __( 'Form posts', 'transara-pro' ), __( 'a minute (POST requests)', 'transara-pro' ) );
		self::row_number( 'dd_login', __( 'Login attempts', 'transara-pro' ), __( 'a minute', 'transara-pro' ) );
		self::row_number( 'dd_search', __( 'Searches', 'transara-pro' ), __( 'a minute', 'transara-pro' ) );
		self::row_number( 'dd_ajax', __( 'admin-ajax calls from visitors', 'transara-pro' ), __( 'a minute', 'transara-pro' ) );
		self::row_number( 'dd_cron', __( 'wp-cron.php calls from outside', 'transara-pro' ), __( 'a minute', 'transara-pro' ) );
		echo '<tr><th scope="row"><label for="trp-fw-scan">' . esc_html__( '"Not found" pages', 'transara-pro' ) . '</label></th><td><input type="number" min="0" class="small-text" id="trp-fw-scan" name="fw[scan]" value="' . esc_attr( (string) (int) $fw['scan'] ) . '" /> <span class="description">' . esc_html__( 'a minute', 'transara-pro' ) . '</span></td></tr>';
		self::row_number( 'dd_subnet', __( 'Requests from one network', 'transara-pro' ), __( 'a minute from the same /24 network (0 = no limit; offices and mobile networks share addresses, so keep this high, such as 600)', 'transara-pro' ) );
		echo '</table><h2>' . esc_html__( 'Under attack mode', 'transara-pro' ) . '</h2><table class="form-table" role="presentation">';
		self::row_check( 'attack', __( 'Under attack mode is on', 'transara-pro' ), __( 'Visitors without a pass get a one-second browser check page that sets a signed cookie and reloads. Bots that cannot run JavaScript are stopped. Logged-in users and real search engines are not affected. Pages already in the page cache are still served without the check.', 'transara-pro' ) );
		self::row_number( 'attack_auto', __( 'Turn on by itself above', 'transara-pro' ), __( 'requests a minute for the whole site (0 = never). It turns off again after 30 minutes and you get an alert both times.', 'transara-pro' ) );
		self::row_check( 'cron_block', __( 'Block wp-cron.php calls from outside', 'transara-pro' ), __( 'Only the server itself may start scheduled tasks. Leave off if an outside cron service calls wp-cron.php for you.', 'transara-pro' ) );
		self::form_close();
		echo '<p class="description">' . esc_html( self::fast() ? __( 'Counters are kept in fast memory (APCu or object cache).', 'transara-pro' ) : __( 'Counters are kept in the database. Installing APCu or a persistent object cache makes them faster.', 'transara-pro' ) ) . '</p>';
	}

	/**
	 * Log filters from the address.
	 *
	 * @return array
	 */
	private static function log_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$f = array(
			'grp'    => isset( $_GET['grp'] ) ? sanitize_key( wp_unslash( $_GET['grp'] ) ) : '',
			'ip'     => isset( $_GET['ip'] ) ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '',
			'act'    => isset( $_GET['act'] ) ? sanitize_key( wp_unslash( $_GET['act'] ) ) : '',
			'from'   => isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
			'to'     => isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
			'q'      => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
			'paged'  => isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1,
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$f['from'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['from'] ) ? $f['from'] : '';
		$f['to']   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['to'] ) ? $f['to'] : '';
		return $f;
	}

	/**
	 * WHERE clause and its values for the log filters.
	 *
	 * @param array $f Filters.
	 * @return array [ sql, args ]
	 */
	private static function log_where( $f ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( '' !== $f['grp'] ) {
			$where[] = 'grp = %s';
			$args[]  = $f['grp'];
		}
		if ( '' !== $f['ip'] ) {
			$where[] = 'ip = %s';
			$args[]  = $f['ip'];
		}
		if ( in_array( $f['act'], array( 'blocked', 'logged' ), true ) ) {
			$where[] = 'action = %s';
			$args[]  = $f['act'];
		}
		$tz = wp_timezone();
		if ( '' !== $f['from'] ) {
			$where[] = 'time >= %d';
			$args[]  = ( new DateTime( $f['from'] . ' 00:00:00', $tz ) )->getTimestamp();
		}
		if ( '' !== $f['to'] ) {
			$where[] = 'time <= %d';
			$args[]  = ( new DateTime( $f['to'] . ' 23:59:59', $tz ) )->getTimestamp();
		}
		if ( '' !== $f['q'] ) {
			$like    = '%' . $wpdb->esc_like( $f['q'] ) . '%';
			$where[] = '(url LIKE %s OR ua LIKE %s OR snippet LIKE %s OR rule LIKE %s OR ip LIKE %s)';
			array_push( $args, $like, $like, $like, $like, $like );
		}
		return array( implode( ' AND ', $where ), $args );
	}

	/**
	 * Log tab.
	 */
	public static function tab_log() {
		global $wpdb;
		if ( '1' !== (string) get_option( 'trp_fw_events_db' ) ) {
			echo '<p>' . esc_html__( 'The log is not ready yet.', 'transara-pro' ) . '</p>';
			return;
		}
		$f      = self::log_filters();
		$labels = TRP_Firewall::labels();
		$per    = 50;
		list( $where, $args ) = self::log_where( $f );
		$t = TRP_Firewall::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table; $where is built from fixed SQL with placeholders and its values are passed to prepare().
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE $where", array_merge( array( $t ), $args ) ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE $where ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( array( $t ), $args, array( $per, ( $f['paged'] - 1 ) * $per ) ) ), ARRAY_A );
		$grps  = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT grp FROM %i ORDER BY grp', $t ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter

		echo '<form method="get" class="trp-waf-filters"><input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '" /><input type="hidden" name="tab" value="log" />';
		echo '<label>' . esc_html__( 'Rule', 'transara-pro' ) . ' <select name="grp"><option value="">' . esc_html__( 'All', 'transara-pro' ) . '</option>';
		foreach ( (array) $grps as $g ) {
			echo '<option value="' . esc_attr( $g ) . '"' . selected( $f['grp'], $g, false ) . '>' . esc_html( isset( $labels[ $g ] ) ? $labels[ $g ] : $g ) . '</option>';
		}
		echo '</select></label> <label>' . esc_html__( 'Address', 'transara-pro' ) . ' <input type="text" name="ip" size="15" value="' . esc_attr( $f['ip'] ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Action', 'transara-pro' ) . ' <select name="act"><option value="">' . esc_html__( 'All', 'transara-pro' ) . '</option><option value="blocked"' . selected( $f['act'], 'blocked', false ) . '>' . esc_html__( 'Blocked', 'transara-pro' ) . '</option><option value="logged"' . selected( $f['act'], 'logged', false ) . '>' . esc_html__( 'Logged only', 'transara-pro' ) . '</option></select></label> ';
		echo '<label>' . esc_html__( 'From', 'transara-pro' ) . ' <input type="date" name="from" value="' . esc_attr( $f['from'] ) . '" /></label> <label>' . esc_html__( 'To', 'transara-pro' ) . ' <input type="date" name="to" value="' . esc_attr( $f['to'] ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Search', 'transara-pro' ) . ' <input type="search" name="q" value="' . esc_attr( $f['q'] ) . '" /></label> ';
		submit_button( __( 'Filter', 'transara-pro' ), 'secondary', '', false );
		$csv = self::action_url( 'csv', array_filter( array( 'grp' => $f['grp'], 'ip' => $f['ip'], 'act' => $f['act'], 'from' => $f['from'], 'to' => $f['to'], 'q' => $f['q'] ) ) );
		echo ' <a class="button" href="' . esc_url( $csv ) . '">' . esc_html__( 'Download CSV', 'transara-pro' ) . '</a></form>';

		/* translators: %s: number of events. */
		echo '<p>' . esc_html( sprintf( _n( '%s event', '%s events', $total, 'transara-pro' ), number_format_i18n( $total ) ) ) . '</p>';
		if ( $rows ) {
			$fw = TRP_Firewall::settings();
			echo '<table class="widefat striped trp-waf-log"><thead><tr><th>' . esc_html__( 'When', 'transara-pro' ) . '</th><th>' . esc_html__( 'Address', 'transara-pro' ) . '</th><th>' . esc_html__( 'Rule', 'transara-pro' ) . '</th><th>' . esc_html__( 'Action', 'transara-pro' ) . '</th><th>' . esc_html__( 'Request', 'transara-pro' ) . '</th><th>' . esc_html__( 'Matched', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				echo '<tr><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' H:i:s', (int) $r['time'] ) ) . '</td>';
				echo '<td><a href="' . esc_url( self::url( 'log', array( 'ip' => $r['ip'] ) ) ) . '"><code>' . esc_html( $r['ip'] ) . '</code></a> ' . esc_html( $r['country'] ) . '</td>';
				echo '<td>' . esc_html( isset( $labels[ $r['grp'] ] ) ? $labels[ $r['grp'] ] : $r['grp'] ) . ( '' !== $r['rule'] ? '<br /><span class="description">' . esc_html( $r['rule'] ) . '</span>' : '' ) . '</td>';
				echo '<td>' . esc_html( 'logged' === $r['action'] ? __( 'Logged only', 'transara-pro' ) : __( 'Blocked', 'transara-pro' ) ) . '</td>';
				echo '<td class="trp-waf-req"><code>' . esc_html( $r['method'] ) . '</code> ' . esc_html( $r['url'] ) . '<br /><span class="description">' . esc_html( $r['ua'] ) . '</span></td>';
				echo '<td><code>' . esc_html( $r['snippet'] ) . '</code></td><td class="trp-waf-actions">';
				if ( '' !== $r['ip'] && ! TRP_Firewall::in_list( $r['ip'], $fw['block'] ) ) {
					echo '<a href="' . esc_url( self::action_url( 'ip', array( 'do' => 'block', 'ip' => $r['ip'] ) ) ) . '">' . esc_html__( 'Block this IP', 'transara-pro' ) . '</a><br />';
				}
				if ( '' !== $r['ip'] && ! TRP_Firewall::in_list( $r['ip'], $fw['allow'] ) ) {
					echo '<a href="' . esc_url( self::action_url( 'ip', array( 'do' => 'allow', 'ip' => $r['ip'] ) ) ) . '">' . esc_html__( 'Allow this IP', 'transara-pro' ) . '</a><br />';
				}
				if ( 0 === strpos( $r['grp'], 'waf_' ) || 'custom' === $r['grp'] ) {
					echo '<a href="' . esc_url( self::action_url( 'exception', array( 'id' => $r['id'] ) ) ) . '">' . esc_html__( 'Allow this rule on this address', 'transara-pro' ) . '</a>';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';
			$pages = (int) ceil( $total / $per );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $f['paged'],
							'total'   => $pages,
						)
					)
				) . '</div></div>';
			}
		}

		$s = self::settings();
		self::form_open( 'log', __( 'Log settings', 'transara-pro' ) );
		self::row_number( 'log_days', __( 'Keep events for', 'transara-pro' ), __( 'days', 'transara-pro' ) );
		self::row_number( 'log_max', __( 'Most events written', 'transara-pro' ), __( 'a minute (during a flood the rest are blocked but not written, so the log stays small)', 'transara-pro' ) );
		self::form_close();
		echo '<p><a class="button trp-waf-delete" href="' . esc_url( self::action_url( 'log_clear' ) ) . '">' . esc_html__( 'Empty the log', 'transara-pro' ) . '</a></p>';
	}

	/*
	 * Admin actions.
	 */

	/**
	 * Clean a list of lines.
	 *
	 * @param mixed $raw Text.
	 * @param int   $max Most lines.
	 * @return string[]
	 */
	private static function lines( $raw, $max = 200 ) {
		$out = array();
		foreach ( preg_split( '/[\r\n]+/', (string) $raw ) as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' !== $line ) {
				$out[] = substr( $line, 0, 200 );
			}
		}
		return array_slice( array_values( array_unique( $out ) ), 0, $max );
	}

	/**
	 * Save a settings tab.
	 */
	public static function handle_save() {
		self::check();
		check_admin_referer( 'trp_waf_save' );
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		$in  = isset( $_POST['waf'] ) && is_array( $_POST['waf'] ) ? wp_unslash( $_POST['waf'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cleaned below.
		$s   = self::settings();
		$num = static function ( $key, $max = 100000 ) use ( $in, &$s ) {
			if ( isset( $in[ $key ] ) ) {
				$s[ $key ] = min( $max, absint( $in[ $key ] ) );
			}
		};
		$chk = static function ( $key ) use ( $in, &$s ) {
			if ( isset( $in[ $key ] ) ) {
				$s[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
			}
		};
		switch ( $tab ) {
			case 'rules':
				foreach ( array_keys( self::groups() ) as $key ) {
					if ( isset( $in['g'][ $key ] ) && is_array( $in['g'][ $key ] ) ) {
						$s['g'][ $key ] = array(
							'on'   => empty( $in['g'][ $key ]['on'] ) ? 0 : 1,
							'mode' => isset( $in['g'][ $key ]['mode'] ) && 'log' === $in['g'][ $key ]['mode'] ? 'log' : 'block',
						);
					}
				}
				$s['excl']     = self::lines( isset( $in['excl'] ) ? $in['excl'] : '' );
				$s['ua_allow'] = self::lines( isset( $in['ua_allow'] ) ? $in['ua_allow'] : '' );
				break;
			case 'iplists':
				foreach ( array_keys( self::sources() ) as $key ) {
					$s['sources'][ $key ] = empty( $in['sources'][ $key ] ) ? 0 : 1;
				}
				break;
			case 'xmlrpc':
				foreach ( array( 'xr_multicall', 'xr_pingback', 'xr_jetpack', 'rest_index' ) as $key ) {
					$chk( $key );
				}
				$num( 'xr_login', 1000 );
				$num( 'rest_rate' );
				$s['rest_mode']  = isset( $in['rest_mode'] ) && in_array( $in['rest_mode'], array( 'open', 'private', 'block' ), true ) ? $in['rest_mode'] : 'open';
				$s['rest_allow'] = self::lines( isset( $in['rest_allow'] ) ? $in['rest_allow'] : '' );
				$s['rest_block'] = self::lines( isset( $in['rest_block'] ) ? $in['rest_block'] : '' );
				break;
			case 'comments':
				foreach ( array( 'cm_on', 'cm_honeypot', 'cm_time', 'cm_direct', 'cm_iplist', 'pings_off' ) as $key ) {
					$chk( $key );
				}
				$num( 'cm_links', 1000 );
				$num( 'cm_close_days', 36500 );
				$s['cm_words'] = self::lines( isset( $in['cm_words'] ) ? $in['cm_words'] : '', 500 );
				break;
			case 'ddos':
				foreach ( array( 'attack', 'cron_block' ) as $key ) {
					$chk( $key );
				}
				foreach ( array( 'dd_page', 'dd_post', 'dd_login', 'dd_search', 'dd_cron', 'dd_ajax', 'dd_subnet', 'attack_auto' ) as $key ) {
					$num( $key, 1000000 );
				}
				$fw_in = isset( $_POST['fw'] ) && is_array( $_POST['fw'] ) ? wp_unslash( $_POST['fw'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned below.
				$fw    = get_option( TRP_Firewall::OPTION, array() );
				$fw    = is_array( $fw ) ? $fw : array();
				if ( isset( $fw_in['rate'] ) ) {
					$fw['rate'] = min( 10000, absint( $fw_in['rate'] ) );
				}
				if ( isset( $fw_in['scan'] ) ) {
					$fw['scan'] = min( 1000, absint( $fw_in['scan'] ) );
				}
				update_option( TRP_Firewall::OPTION, $fw );
				if ( empty( $s['attack'] ) ) {
					delete_option( self::ATTACK );
				}
				break;
			case 'log':
				$num( 'log_days', 3650 );
				$num( 'log_max', 100000 );
				$s['log_days'] = max( 1, (int) $s['log_days'] );
				$s['log_max']  = max( 1, (int) $s['log_max'] );
				break;
			default:
				self::back( 'rules' );
		}
		self::put( $s );
		Transara_Admin::flash( __( 'Firewall saved.', 'transara-pro' ) );
		self::back( $tab );
	}

	/**
	 * Add or edit a custom rule.
	 */
	public static function handle_rule_save() {
		self::check();
		check_admin_referer( 'trp_waf_rule_save' );
		$in   = isset( $_POST['rule'] ) && is_array( $_POST['rule'] ) ? wp_unslash( $_POST['rule'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by clean_rule().
		$rule = self::clean_rule( $in );
		if ( ! $rule ) {
			$bad = isset( $in['op'] ) && 'regex' === $in['op'] && ! empty( $in['value'] ) && ! self::valid_regex( trim( (string) $in['value'] ) );
			Transara_Admin::flash( $bad ? __( 'The regular expression is not valid. The rule was not saved.', 'transara-pro' ) : __( 'Please fill in a value. The rule was not saved.', 'transara-pro' ), 'error' );
			self::back( 'custom' );
		}
		self::save_rule( $rule );
		Transara_Admin::flash( __( 'Rule saved.', 'transara-pro' ) );
		self::back( 'custom' );
	}

	/**
	 * Store a rule (new when its id is 0).
	 *
	 * @param array $rule Rule.
	 * @return int Rule id.
	 */
	public static function save_rule( $rule ) {
		$rules = self::rules();
		if ( $rule['id'] ) {
			foreach ( $rules as $i => $r ) {
				if ( $r['id'] === $rule['id'] ) {
					$rules[ $i ] = $rule;
					update_option( self::RULES, $rules );
					return $rule['id'];
				}
			}
		}
		$max = 0;
		foreach ( $rules as $r ) {
			$max = max( $max, $r['id'] );
		}
		$rule['id'] = $max + 1;
		$rules[]    = $rule;
		update_option( self::RULES, array_slice( $rules, 0, 500 ) );
		return $rule['id'];
	}

	/**
	 * Toggle, move or delete a rule.
	 */
	public static function handle_rule_do() {
		self::check();
		check_admin_referer( 'trp_waf_rule_do' );
		$id    = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$do    = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$rules = self::rules();
		foreach ( $rules as $i => $r ) {
			if ( $r['id'] !== $id ) {
				continue;
			}
			if ( 'toggle' === $do ) {
				$rules[ $i ]['on'] = $r['on'] ? 0 : 1;
			} elseif ( 'delete' === $do ) {
				unset( $rules[ $i ] );
				$hits = get_option( self::HITS, array() );
				if ( is_array( $hits ) ) {
					unset( $hits[ $id ] );
					update_option( self::HITS, $hits, false );
				}
			} elseif ( 'up' === $do && $i > 0 ) {
				$rules[ $i ]     = $rules[ $i - 1 ];
				$rules[ $i - 1 ] = $r;
			} elseif ( 'down' === $do && $i < count( $rules ) - 1 ) {
				$rules[ $i ]     = $rules[ $i + 1 ];
				$rules[ $i + 1 ] = $r;
			}
			break;
		}
		update_option( self::RULES, array_values( $rules ) );
		self::back( 'custom' );
	}

	/**
	 * Download the rules as JSON.
	 */
	public static function handle_rules_export() {
		self::check();
		check_admin_referer( 'trp_waf_rules_export' );
		$rules = array();
		foreach ( self::rules() as $r ) {
			unset( $r['id'] );
			$rules[] = $r;
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="transara-firewall-rules-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode(
			array(
				'transara_firewall_rules' => 1,
				'rules'                   => $rules,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
		);
		exit;
	}

	/**
	 * Import rules from JSON.
	 */
	public static function handle_rules_import() {
		self::check();
		check_admin_referer( 'trp_waf_rules_import' );
		$raw  = isset( $_POST['json'] ) ? (string) wp_unslash( $_POST['json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded and each rule cleaned.
		$data = json_decode( $raw, true );
		$list = is_array( $data ) && isset( $data['rules'] ) && is_array( $data['rules'] ) ? $data['rules'] : ( is_array( $data ) && isset( $data[0] ) ? $data : null );
		if ( null === $list ) {
			Transara_Admin::flash( __( 'That is not a rules export.', 'transara-pro' ), 'error' );
			self::back( 'custom' );
		}
		if ( ! empty( $_POST['replace'] ) ) {
			update_option( self::RULES, array() );
		}
		$n = 0;
		foreach ( $list as $r ) {
			$rule = self::clean_rule( is_array( $r ) ? array_merge( $r, array( 'id' => 0 ) ) : null );
			if ( $rule ) {
				self::save_rule( $rule );
				++$n;
			}
		}
		/* translators: %d: number of rules. */
		Transara_Admin::flash( sprintf( _n( '%d rule imported.', '%d rules imported.', $n, 'transara-pro' ), $n ) );
		self::back( 'custom' );
	}

	/**
	 * Download the block lists now.
	 */
	public static function handle_ipdb_update() {
		self::check();
		check_admin_referer( 'trp_waf_ipdb_update' );
		$status = self::update_lists();
		$failed = array();
		foreach ( $status as $key => $st ) {
			if ( ! empty( $st['error'] ) ) {
				$failed[] = self::sources()[ $key ][0];
			}
		}
		if ( $failed ) {
			/* translators: %s: list names. */
			Transara_Admin::flash( sprintf( __( 'Some lists could not be downloaded: %s. The previous copies are kept.', 'transara-pro' ), implode( ', ', $failed ) ), 'warning' );
		} else {
			Transara_Admin::flash( __( 'The lists were downloaded.', 'transara-pro' ) );
		}
		self::back( 'iplists' );
	}

	/**
	 * Block or allow an address from the log.
	 */
	public static function handle_ip() {
		self::check();
		check_admin_referer( 'trp_waf_ip' );
		$ip = isset( $_GET['ip'] ) ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '';
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$fw = get_option( TRP_Firewall::OPTION, array() );
			$fw = array_merge( TRP_Firewall::settings(), is_array( $fw ) ? $fw : array() );
			if ( 'block' === $do ) {
				if ( $ip === TRP_Firewall::ip() || self::is_admin_ip( $ip ) ) {
					Transara_Admin::flash( __( 'That is your own address (or one an administrator used), so it was not blocked.', 'transara-pro' ), 'error' );
					Transara_Admin::back( self::PAGE );
				}
				$fw['block'][] = $ip;
				$fw['allow']   = array_values( array_diff( (array) $fw['allow'], array( $ip ) ) );
				/* translators: %s: IP address. */
				Transara_Admin::flash( sprintf( __( '%s is now blocked.', 'transara-pro' ), $ip ) );
			} else {
				$fw['allow'][] = $ip;
				$fw['block']   = array_values( array_diff( (array) $fw['block'], array( $ip ) ) );
				delete_transient( 'trp_fw_ban_' . md5( $ip ) );
				/* translators: %s: IP address. */
				Transara_Admin::flash( sprintf( __( '%s is now on the "Never block" list.', 'transara-pro' ), $ip ) );
			}
			$fw['block'] = array_values( array_unique( (array) $fw['block'] ) );
			$fw['allow'] = array_values( array_unique( (array) $fw['allow'] ) );
			update_option( TRP_Firewall::OPTION, $fw );
		}
		Transara_Admin::back( self::PAGE );
	}

	/**
	 * Allow one rule on one address (from a log row): adds an "allow" custom rule.
	 */
	public static function handle_exception() {
		global $wpdb;
		self::check();
		check_admin_referer( 'trp_waf_exception' );
		$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT grp, url FROM %i WHERE id = %d', TRP_Firewall::table(), $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		if ( ! $row ) {
			self::back( 'log' );
		}
		$path   = (string) wp_parse_url( (string) $row['url'], PHP_URL_PATH );
		$labels = TRP_Firewall::labels();
		$rule   = self::clean_rule(
			array(
				'on'     => 1,
				'field'  => 'path',
				'op'     => 'equals',
				'value'  => strtolower( rawurldecode( '' !== $path ? $path : '/' ) ),
				'action' => 'allow',
				'skip'   => 0 === strpos( $row['grp'], 'waf_' ) ? substr( $row['grp'], 4 ) : ( 'custom' === $row['grp'] ? 'custom' : '' ),
				/* translators: %s: rule name. */
				'note'   => sprintf( __( 'Exception for %s', 'transara-pro' ), isset( $labels[ $row['grp'] ] ) ? $labels[ $row['grp'] ] : $row['grp'] ),
			)
		);
		if ( $rule ) {
			self::save_rule( $rule );
			Transara_Admin::flash( __( 'Exception added. You can change it in Custom rules.', 'transara-pro' ) );
		}
		self::back( 'custom' );
	}

	/**
	 * Download the log as CSV.
	 */
	public static function handle_csv() {
		global $wpdb;
		self::check();
		check_admin_referer( 'trp_waf_csv' );
		list( $where, $args ) = self::log_where( self::log_filters() );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT time, ip, country, grp, rule, action, method, url, ua, snippet FROM %i WHERE $where ORDER BY id DESC LIMIT 50000", array_merge( array( TRP_Firewall::table() ), $args ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table; $where is fixed SQL with placeholders.
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="transara-firewall-log-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the download.
		fputcsv( $out, array( 'time', 'ip', 'country', 'rule', 'detail', 'action', 'method', 'url', 'user_agent', 'matched' ) );
		foreach ( (array) $rows as $r ) {
			$r['time'] = gmdate( 'c', (int) $r['time'] );
			foreach ( $r as $k => $v ) {
				$r[ $k ] = preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : $v; // No spreadsheet formulas.
			}
			fputcsv( $out, array_values( $r ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming the download.
		exit;
	}

	/**
	 * Empty the log.
	 */
	public static function handle_log_clear() {
		global $wpdb;
		self::check();
		check_admin_referer( 'trp_waf_log_clear' );
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', TRP_Firewall::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		delete_transient( TRP_Firewall::LOG );
		Transara_Admin::flash( __( 'The log is empty.', 'transara-pro' ) );
		self::back( 'log' );
	}

	/**
	 * Close pings on all existing posts.
	 */
	public static function handle_pings_close() {
		global $wpdb;
		self::check();
		check_admin_referer( 'trp_waf_pings_close' );
		$n = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET ping_status = %s WHERE ping_status = %s", 'closed', 'open' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One bulk update; caches are cleared below.
		wp_cache_flush_group( 'posts' );
		/* translators: %d: number of posts. */
		Transara_Admin::flash( sprintf( _n( 'Pings closed on %d post.', 'Pings closed on %d posts.', $n, 'transara-pro' ), $n ) );
		self::back( 'comments' );
	}

	/**
	 * Turn "under attack" mode on or off by hand.
	 */
	public static function handle_attack() {
		self::check();
		check_admin_referer( 'trp_waf_attack' );
		$s           = self::settings();
		$s['attack'] = empty( $_GET['to'] ) ? 0 : 1;
		if ( ! $s['attack'] ) {
			delete_option( self::ATTACK );
		}
		self::put( $s );
		Transara_Admin::flash( $s['attack'] ? __( 'Under attack mode is on.', 'transara-pro' ) : __( 'Under attack mode is off.', 'transara-pro' ) );
		Transara_Admin::back( self::PAGE );
	}
}

// The request checks run inside the firewall, which starts before Pro modules' init().
add_action( 'trp_firewall_early', array( 'TRP_Waf', 'early' ), 20 );
add_filter( 'trp_firewall_patterns', array( 'TRP_Waf', 'no_simple_patterns' ) );
add_filter( 'trp_firewall_labels', array( 'TRP_Waf', 'labels' ) );
