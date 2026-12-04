<?php
/**
 * Slow plugin finder: an administrator clicks "Run", and the site loads a few of its own pages
 * (home page, a recent post, the shop page, the dashboard) three times each with a one-time token.
 * Only during those requests, the finder measures how long each plugin takes to load, how long its
 * code runs on the main WordPress hooks, how many database queries it makes and how much memory it
 * uses. Normal visitors are never measured: without a valid token nothing is added.
 *
 * To also measure plugins that load before Transara Pro, a tiny must-use plugin is written just for
 * the test and deleted right after it. When it cannot be written, those plugins' load times are not
 * known (their hooks and queries still are).
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slow plugin finder.
 */
class TRP_Profiler {

	const LAST   = 'trp_profiler_last';
	const ARG    = 'trp_profile';
	const RUNS   = 3;
	const MU     = 'transara-pro-profiler.php';
	const PREFIX = 'trp_prof_';

	/**
	 * Hooks whose callbacks are timed.
	 *
	 * @var string[]
	 */
	private static $hooks = array( 'plugins_loaded', 'after_setup_theme', 'init', 'widgets_init', 'wp_loaded', 'admin_init', 'admin_menu', 'wp', 'template_redirect', 'wp_enqueue_scripts', 'admin_enqueue_scripts', 'wp_head', 'the_content', 'wp_footer' );

	/**
	 * Measurements of this request (only while a test runs).
	 *
	 * @var array|null
	 */
	private static $data = null;

	/**
	 * Token of this request.
	 *
	 * @var string
	 */
	private static $token = '';

	/**
	 * Time and memory at the last plugin mark.
	 *
	 * @var array
	 */
	private static $mark = array( 0, 0 );

	/**
	 * Running timed callbacks: [ start, child time, owner ].
	 *
	 * @var array[]
	 */
	private static $stack = array();

	/**
	 * Hook up the screen.
	 */
	public static function init() {
		add_filter( 'trp_performance_views', array( __CLASS__, 'views' ), 20 );
		add_action( 'admin_post_trp_profiler_run', array( __CLASS__, 'handle_run' ) );
	}

	/**
	 * Plugin deactivated.
	 */
	public static function deactivate() {
		self::remove_mu();
	}

	/**
	 * Plugin deleted.
	 */
	public static function uninstall() {
		self::remove_mu();
		delete_option( self::LAST );
	}

	/*
	 * Measuring (only in a test request).
	 */

	/**
	 * Start measuring when this request carries a valid one-time token.
	 */
	public static function boot() {
		if ( null !== self::$data || empty( $_GET[ self::ARG ] ) || ! function_exists( 'get_transient' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked against a one-time token below.
			return;
		}
		$token = preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked against a one-time token below.
		if ( 32 !== strlen( $token ) || ! get_transient( self::PREFIX . 'tok_' . $token ) ) {
			return;
		}
		// One time only.
		delete_transient( self::PREFIX . 'tok_' . $token );
		self::$token = $token;
		self::$data  = array(
			'early'   => did_action( 'muplugins_loaded' ) ? false : true,
			'owners'  => array(),
			'queries' => 0,
		);
		self::$mark  = array( microtime( true ), memory_get_usage() );
		add_action( 'muplugins_loaded', array( __CLASS__, 'mark_start' ), PHP_INT_MAX );
		add_action( 'plugin_loaded', array( __CLASS__, 'plugin_loaded' ), PHP_INT_MIN );
		add_action( 'network_plugin_loaded', array( __CLASS__, 'plugin_loaded' ), PHP_INT_MIN );
		add_action( 'all', array( __CLASS__, 'on_all' ) );
		add_filter( 'query', array( __CLASS__, 'on_query' ), PHP_INT_MAX );
		add_filter( 'transara_may_cache', '__return_false', PHP_INT_MAX );
		add_action( 'shutdown', array( __CLASS__, 'finish' ), PHP_INT_MAX );
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		}
	}

	/**
	 * Whether this request is being measured.
	 *
	 * @return bool
	 */
	public static function active() {
		return null !== self::$data;
	}

	/**
	 * Must-use plugins are loaded: plugins start now.
	 */
	public static function mark_start() {
		self::$mark = array( microtime( true ), memory_get_usage() );
	}

	/**
	 * One plugin finished loading: the time since the previous one is its load time.
	 *
	 * @param string $file Plugin main file.
	 */
	public static function plugin_loaded( $file ) {
		$now   = microtime( true );
		$mem   = memory_get_usage();
		$owner = self::owner( $file );
		self::add( $owner, 'load', ( $now - self::$mark[0] ) * 1000 );
		self::add( $owner, 'mem', max( 0, $mem - self::$mark[1] ) );
		self::$data['owners'][ $owner ]['loaded'] = 1;
		self::$mark                               = array( microtime( true ), memory_get_usage() );
	}

	/**
	 * Add to a measurement.
	 *
	 * @param string $owner Owner.
	 * @param string $what  load, hook, queries or mem.
	 * @param float  $v     Amount.
	 */
	private static function add( $owner, $what, $v ) {
		if ( ! isset( self::$data['owners'][ $owner ] ) ) {
			self::$data['owners'][ $owner ] = array(
				'load'    => 0,
				'hook'    => 0,
				'queries' => 0,
				'mem'     => 0,
			);
		}
		self::$data['owners'][ $owner ][ $what ] += $v;
	}

	/**
	 * Before a hook runs: wrap its callbacks in timers (once each).
	 *
	 * @param string $hook Hook name.
	 */
	public static function on_all( $hook ) {
		global $wp_filter;
		if ( ! in_array( $hook, self::$hooks, true ) || ! isset( $wp_filter[ $hook ] ) || ! $wp_filter[ $hook ] instanceof WP_Hook ) {
			return;
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $idx => $cb ) {
				if ( ! empty( $cb['trp'] ) || ! isset( $cb['function'] ) ) {
					continue;
				}
				$orig  = $cb['function'];
				$owner = self::callback_owner( $orig );
				if ( 'self' === $owner ) {
					continue;
				}
				$wp_filter[ $hook ]->callbacks[ $priority ][ $idx ]['function'] = static function () use ( $orig, $owner ) {
					return TRP_Profiler::timed( $orig, $owner, func_get_args() );
				};
				$wp_filter[ $hook ]->callbacks[ $priority ][ $idx ]['trp']      = 1;
			}
		}
	}

	/**
	 * Run a callback and keep its own time (time of timed callbacks inside it is not counted twice).
	 *
	 * @param callable $cb    Callback.
	 * @param string   $owner Owner.
	 * @param array    $args  Arguments.
	 * @return mixed
	 */
	public static function timed( $cb, $owner, $args ) {
		self::$stack[] = array( microtime( true ), 0.0, $owner );
		try {
			return call_user_func_array( $cb, $args );
		} finally {
			self::pop();
		}
	}

	/**
	 * End the innermost timer.
	 */
	private static function pop() {
		$frame   = array_pop( self::$stack );
		$elapsed = microtime( true ) - $frame[0];
		self::add( $frame[2], 'hook', max( 0, $elapsed - $frame[1] ) * 1000 );
		if ( self::$stack ) {
			self::$stack[ count( self::$stack ) - 1 ][1] += $elapsed;
		}
	}

	/**
	 * Count a database query for the plugin that made it.
	 *
	 * @param string $sql Query.
	 * @return string
	 */
	public static function on_query( $sql ) {
		++self::$data['queries'];
		$owner = 'core';
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 40 ) as $f ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Only in a test request started by an administrator, to know which plugin made a query.
			if ( empty( $f['file'] ) ) {
				continue;
			}
			if ( __FILE__ === $f['file'] ) {
				// Reached a timed callback: the query belongs to it.
				if ( self::$stack ) {
					$owner = self::$stack[ count( self::$stack ) - 1 ][2];
					break;
				}
				continue;
			}
			$o = self::owner( $f['file'] );
			if ( 'core' !== $o && 'dropin' !== $o && 'self' !== $o ) {
				$owner = $o;
				break;
			}
		}
		self::add( $owner, 'queries', 1 );
		return $sql;
	}

	/**
	 * The file a callback lives in.
	 *
	 * @param mixed $cb Callback.
	 * @return string Owner.
	 */
	private static function callback_owner( $cb ) {
		try {
			if ( is_string( $cb ) && false !== strpos( $cb, '::' ) ) {
				$cb = explode( '::', $cb, 2 );
			}
			if ( is_array( $cb ) && 2 === count( $cb ) ) {
				$r = new ReflectionMethod( $cb[0], $cb[1] );
			} elseif ( is_object( $cb ) && ! $cb instanceof Closure ) {
				$r = new ReflectionMethod( $cb, '__invoke' );
			} else {
				$r = new ReflectionFunction( $cb );
			}
			$file = $r->getFileName();
		} catch ( Exception $e ) {
			return 'core';
		}
		return $file ? self::owner( $file ) : 'core';
	}

	/**
	 * Who owns a file: plugin:folder, theme:folder, mu:name, dropin, core or self (the finder).
	 *
	 * @param string $file Path.
	 * @return string
	 */
	public static function owner( $file ) {
		static $cache = array(), $roots = null, $seen = -1;
		global $wp_plugin_paths;
		$file = wp_normalize_path( (string) $file );
		if ( wp_normalize_path( __FILE__ ) === $file || basename( $file ) === self::MU ) {
			return 'self';
		}
		$count = is_array( $wp_plugin_paths ) ? count( $wp_plugin_paths ) : 0;
		if ( null === $roots || $count !== $seen ) {
			$seen  = $count;
			$cache = array();
			$roots = array();
			// Plugins in folders that are links to somewhere else.
			foreach ( (array) $wp_plugin_paths as $dir => $real ) {
				$roots[ trailingslashit( wp_normalize_path( $real ) ) ] = 'plugin:' . basename( $dir );
			}
			$roots[ trailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) ) ]    = 'plugin:*';
			$roots[ trailingslashit( wp_normalize_path( WPMU_PLUGIN_DIR ) ) ]  = 'mu:*';
			$roots[ trailingslashit( wp_normalize_path( get_theme_root() ) ) ] = 'theme:*';
			$real_themes = realpath( get_theme_root() );
			if ( $real_themes ) {
				$roots[ trailingslashit( wp_normalize_path( $real_themes ) ) ] = 'theme:*';
			}
			$roots[ trailingslashit( wp_normalize_path( ABSPATH ) ) . 'wp-includes/' ] = 'core';
			$roots[ trailingslashit( wp_normalize_path( ABSPATH ) ) . 'wp-admin/' ]    = 'core';
			$roots[ trailingslashit( wp_normalize_path( WP_CONTENT_DIR ) ) ]           = 'dropin';
			// Longest path first.
			uksort(
				$roots,
				static function ( $a, $b ) {
					return strlen( $b ) - strlen( $a );
				}
			);
		}
		if ( isset( $cache[ $file ] ) ) {
			return $cache[ $file ];
		}
		$owner = 'core';
		foreach ( $roots as $root => $who ) {
			if ( 0 !== strpos( $file, $root ) ) {
				continue;
			}
			if ( '*' === substr( $who, -1 ) ) {
				$first = strtok( substr( $file, strlen( $root ) ), '/' );
				$first = preg_replace( '/\.php$/', '', (string) $first );
				$owner = substr( $who, 0, -1 ) . $first;
			} else {
				$owner = $who;
			}
			break;
		}
		$cache[ $file ] = $owner;
		return $owner;
	}

	/**
	 * End of the request: keep the measurements for the test runner.
	 */
	public static function finish() {
		// Callbacks that never returned (a plugin stopped the page early).
		while ( self::$stack ) {
			self::pop();
		}
		$start = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );
		remove_filter( 'query', array( __CLASS__, 'on_query' ), PHP_INT_MAX );
		unset( self::$data['owners']['self'] );
		set_transient(
			self::PREFIX . 'res_' . self::$token,
			array(
				'total_ms' => ( microtime( true ) - $start ) * 1000,
				'queries'  => self::$data['queries'],
				'peak'     => memory_get_peak_usage(),
				'early'    => self::$data['early'],
				'owners'   => self::$data['owners'],
			),
			10 * MINUTE_IN_SECONDS
		);
	}

	/*
	 * Running a test (administrator).
	 */

	/**
	 * Pages to test: label => [ url, needs login ].
	 *
	 * @return array
	 */
	public static function targets() {
		$out  = array( __( 'Home page', 'transara-pro' ) => array( home_url( '/' ), false ) );
		$post = get_posts(
			array(
				'numberposts' => 1,
				'post_status' => 'publish',
				'post_type'   => 'post',
				'fields'      => 'ids',
			)
		);
		if ( $post ) {
			$out[ __( 'Recent post', 'transara-pro' ) ] = array( get_permalink( $post[0] ), false );
		}
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
			$out[ __( 'Shop page', 'transara-pro' ) ] = array( get_permalink( wc_get_page_id( 'shop' ) ), false );
		}
		if ( get_current_user_id() ) {
			$out[ __( 'Dashboard (logged in)', 'transara-pro' ) ] = array( admin_url( 'index.php' ), true );
		}
		return $out;
	}

	/**
	 * The temporary must-use plugin that starts the finder before other plugins load.
	 *
	 * @return bool Whether it is in place.
	 */
	private static function add_mu() {
		$fs  = Transara_Cache::fs();
		$dir = WPMU_PLUGIN_DIR;
		if ( ! is_dir( $dir ) && ! $fs->mkdir( $dir, FS_CHMOD_DIR ) ) {
			return false;
		}
		$path = strtr(
			wp_normalize_path( __FILE__ ),
			array(
				'\\' => '\\\\',
				"'"  => "\\'",
			)
		);
		$code = "<?php\n/**\n * Transara Pro: starts the slow plugin finder early during a test started by an administrator.\n * Added for the test and deleted right after it. Does nothing for normal visitors.\n *\n * @package TransaraPro\n */\n\ndefined( 'ABSPATH' ) || exit;\n\n"
			. "if ( ! empty( \$_GET['" . self::ARG . "'] ) && is_readable( '" . $path . "' ) ) {\n\trequire_once '" . $path . "';\n}\n";
		return (bool) $fs->put_contents( trailingslashit( $dir ) . self::MU, $code, FS_CHMOD_FILE );
	}

	/**
	 * Delete the temporary must-use plugin.
	 */
	private static function remove_mu() {
		$file = trailingslashit( WPMU_PLUGIN_DIR ) . self::MU;
		if ( is_file( $file ) ) {
			wp_delete_file( $file );
		}
	}

	/**
	 * Test every page three times and keep the averages.
	 *
	 * @return array Result.
	 */
	public static function run() {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Up to 12 page loads in one click; WordPress core raises the limit the same way for updates.
		}
		$mu      = self::add_mu();
		$targets = self::targets();
		$cookies = array();
		$session = '';
		$user    = get_current_user_id();
		if ( $user ) {
			// A short-lived login just for the dashboard test; removed below.
			$manager = WP_Session_Tokens::get_instance( $user );
			$expires = time() + 10 * MINUTE_IN_SECONDS;
			$session = $manager->create( $expires );
			$secure  = 'https' === wp_parse_url( admin_url(), PHP_URL_SCHEME );
			$cookies[ $secure ? SECURE_AUTH_COOKIE : AUTH_COOKIE ] = wp_generate_auth_cookie( $user, $expires, $secure ? 'secure_auth' : 'auth', $session );
			$cookies[ LOGGED_IN_COOKIE ]                           = wp_generate_auth_cookie( $user, $expires, 'logged_in', $session );
		}
		$pages  = array();
		$errors = array();
		for ( $run = 0; $run < self::RUNS; $run++ ) {
			foreach ( $targets as $label => $t ) {
				if ( $t[1] && ! $cookies ) {
					continue;
				}
				$r = self::one( $t[0], $t[1] ? $cookies : array() );
				if ( is_wp_error( $r ) ) {
					$errors[ $label ] = $r->get_error_message();
					continue;
				}
				$pages[ $label ]['url']    = $t[0];
				$pages[ $label ]['runs'][] = $r;
			}
		}
		if ( $session ) {
			WP_Session_Tokens::get_instance( $user )->destroy( $session );
		}
		self::remove_mu();
		$result           = self::summarise( $pages );
		$result['errors'] = $errors;
		$result['mu']     = $mu;
		update_option( self::LAST, $result, false );
		return $result;
	}

	/**
	 * Load one page with a fresh token and fetch what was measured.
	 *
	 * @param string $url     Address.
	 * @param array  $cookies Cookies.
	 * @return array|WP_Error
	 */
	private static function one( $url, $cookies ) {
		$token = wp_generate_password( 32, false, false );
		set_transient( self::PREFIX . 'tok_' . $token, 1, 2 * MINUTE_IN_SECONDS );
		$res = wp_remote_get(
			add_query_arg( self::ARG, $token, $url ),
			array(
				'timeout'     => 30,
				'redirection' => 0,
				'cookies'     => $cookies,
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
				/** This filter is documented in wp-includes/class-wp-http-streams.php */
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter for requests to this site.
			)
		);
		delete_transient( self::PREFIX . 'tok_' . $token );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		// The page may save its numbers just after the response is sent.
		$data = false;
		for ( $i = 0; $i < 15 && false === $data; $i++ ) {
			$data = get_transient( self::PREFIX . 'res_' . $token );
			if ( false === $data ) {
				usleep( 200000 );
				wp_cache_delete( '_transient_' . self::PREFIX . 'res_' . $token, 'options' );
			}
		}
		delete_transient( self::PREFIX . 'res_' . $token );
		if ( ! is_array( $data ) ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'trp_profiler', sprintf( __( 'The page answered with code %d but could not be measured.', 'transara-pro' ), (int) wp_remote_retrieve_response_code( $res ) ) );
		}
		return $data;
	}

	/**
	 * Averages per page and per plugin.
	 *
	 * @param array $pages label => [ url, runs ].
	 * @return array
	 */
	public static function summarise( $pages ) {
		$owners = array();
		$out    = array(
			'time'   => time(),
			'pages'  => array(),
			'owners' => array(),
			'early'  => false,
		);
		foreach ( $pages as $label => $p ) {
			$n   = count( $p['runs'] );
			$avg = array(
				'url'      => $p['url'],
				'runs'     => $n,
				'total_ms' => 0,
				'queries'  => 0,
				'peak'     => 0,
			);
			$own = array();
			foreach ( $p['runs'] as $r ) {
				$avg['total_ms'] += $r['total_ms'] / $n;
				$avg['queries']  += $r['queries'] / $n;
				$avg['peak']      = max( $avg['peak'], $r['peak'] );
				$out['early']     = $out['early'] || ! empty( $r['early'] );
				foreach ( $r['owners'] as $o => $v ) {
					foreach ( array( 'load', 'hook', 'queries', 'mem' ) as $k ) {
						$own[ $o ][ $k ] = ( isset( $own[ $o ][ $k ] ) ? $own[ $o ][ $k ] : 0 ) + ( isset( $v[ $k ] ) ? $v[ $k ] : 0 ) / $n;
					}
				}
			}
			$out['pages'][ $label ] = $avg;
			foreach ( $own as $o => $v ) {
				foreach ( $v as $k => $x ) {
					$owners[ $o ][ $k ] = ( isset( $owners[ $o ][ $k ] ) ? $owners[ $o ][ $k ] : 0 ) + $x / count( $pages );
				}
			}
		}
		$total = 0;
		foreach ( $out['pages'] as $p ) {
			$total += $p['total_ms'] / max( 1, count( $out['pages'] ) );
		}
		foreach ( $owners as $o => $v ) {
			$v['time']    = $v['load'] + $v['hook'];
			$v['share']   = $total > 0 ? min( 100, 100 * $v['time'] / $total ) : 0;
			$owners[ $o ] = $v;
		}
		uasort(
			$owners,
			static function ( $a, $b ) {
				return $b['time'] <=> $a['time'];
			}
		);
		$out['owners']   = $owners;
		$out['total_ms'] = $total;
		return $out;
	}

	/**
	 * Run button.
	 */
	public static function handle_run() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_profiler_run' );
		$r = self::run();
		if ( ! $r['owners'] ) {
			Transara_Admin::flash( __( 'The test could not measure your pages. Your server may block requests to itself (loopback requests). Ask your host to allow them.', 'transara-pro' ), 'error' );
		} else {
			Transara_Admin::flash( __( 'Test finished.', 'transara-pro' ) );
		}
		wp_safe_redirect( TRP_Rum::url( 'plugins' ) );
		exit;
	}

	/*
	 * Screen.
	 */

	/**
	 * This module's view.
	 *
	 * @param array $views Views.
	 * @return array
	 */
	public static function views( $views ) {
		$views['plugins'] = array( __( 'Slow plugins', 'transara-pro' ), array( __CLASS__, 'view' ) );
		return $views;
	}

	/**
	 * Name of an owner.
	 *
	 * @param string $owner Owner.
	 * @return string
	 */
	public static function name( $owner ) {
		static $plugins = null;
		if ( null === $plugins ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugins = array();
			foreach ( get_plugins() as $file => $p ) {
				$plugins[ preg_replace( '/\.php$/', '', strtok( $file, '/' ) ) ] = $p['Name'];
			}
		}
		list( $type, $slug ) = array_pad( explode( ':', $owner, 2 ), 2, '' );
		switch ( $type ) {
			case 'plugin':
				return isset( $plugins[ $slug ] ) ? $plugins[ $slug ] : $slug;
			case 'theme':
				$theme = wp_get_theme( $slug );
				/* translators: %s: theme name. */
				return sprintf( __( 'Theme: %s', 'transara-pro' ), $theme->exists() ? $theme->get( 'Name' ) : $slug );
			case 'mu':
				/* translators: %s: file name. */
				return sprintf( __( 'Must-use plugin: %s', 'transara-pro' ), $slug );
			case 'dropin':
				return __( 'Drop-ins (object-cache.php and similar)', 'transara-pro' );
			default:
				return __( 'WordPress itself', 'transara-pro' );
		}
	}

	/**
	 * Plain advice for one row.
	 *
	 * @param string $owner Owner.
	 * @param array  $v     Averages.
	 * @return string
	 */
	public static function advice( $owner, $v ) {
		if ( 0 !== strpos( $owner, 'plugin:' ) ) {
			if ( 0 === strpos( $owner, 'theme:' ) && $v['share'] >= 25 ) {
				return __( 'Your theme does a lot of work on each page. A lighter theme can make a big difference.', 'transara-pro' );
			}
			return '';
		}
		$tips = array();
		if ( $v['share'] >= 25 ) {
			$tips[] = __( 'Takes a big part of every page load. Check whether you really need it, or look for a lighter plugin that does the same.', 'transara-pro' );
		} elseif ( $v['share'] >= 10 ) {
			$tips[] = __( 'Noticeable. Look through its settings and turn off features you do not use.', 'transara-pro' );
		}
		if ( $v['load'] >= 50 && $v['load'] > 2 * $v['hook'] ) {
			$tips[] = __( 'Slow to start, even before the page is built. Often a sign of a big plugin loading everything on every page.', 'transara-pro' );
		}
		if ( $v['queries'] >= 30 ) {
			$tips[] = __( 'Asks the database many times per page. An object cache (see Object cache) can help.', 'transara-pro' );
		}
		return $tips ? implode( ' ', $tips ) : __( 'Fine.', 'transara-pro' );
	}

	/**
	 * Slow plugins view.
	 */
	public static function view() {
		$last = get_option( self::LAST );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Slow plugins', 'transara-pro' ) . '</h2>';
		echo '<p class="transara-card__lead">' . esc_html__( 'Finds out which plugins slow your site down. Your site loads a few of its own pages (home page, a recent post, the shop and the dashboard) three times each and measures every plugin: how long it takes to load, how long its code runs while the page is built, how many database queries it makes and how much memory it uses. Visitors are not affected.', 'transara-pro' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_profiler_run" />';
		wp_nonce_field( 'trp_profiler_run' );
		submit_button( $last ? __( 'Run again', 'transara-pro' ) : __( 'Run the test', 'transara-pro' ), 'primary', 'submit', false );
		echo ' <span class="description">' . esc_html__( 'Takes up to a minute.', 'transara-pro' ) . '</span></form>';
		echo '</section>';
		if ( ! is_array( $last ) || empty( $last['owners'] ) ) {
			if ( is_array( $last ) && ! empty( $last['errors'] ) ) {
				self::errors( $last['errors'] );
			}
			return;
		}

		echo '<section class="transara-card"><h2>' . esc_html__( 'Results', 'transara-pro' ) . '</h2>';
		/* translators: 1: date, 2: page time. */
		echo '<p class="transara-card__lead">' . esc_html( sprintf( __( 'Tested %1$s. Average time to build a page on your server: %2$s. Times are averages per page over three runs.', 'transara-pro' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] ), self::ms( $last['total_ms'] ) ) ) . '</p>';
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Plugin', 'transara-pro' ) . '</th><th>' . esc_html__( 'Load time', 'transara-pro' ) . '</th><th>' . esc_html__( 'Hook time', 'transara-pro' ) . '</th><th>' . esc_html__( 'Queries', 'transara-pro' ) . '</th><th>' . esc_html__( 'Memory', 'transara-pro' ) . '</th><th>' . esc_html__( 'Share of page time', 'transara-pro' ) . '</th><th>' . esc_html__( 'What to do', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $last['owners'] as $owner => $v ) {
			$plugin = 0 === strpos( $owner, 'plugin:' );
			$grade  = $v['share'] >= 25 ? 'is-bad' : ( $v['share'] >= 10 ? 'is-warn' : 'is-ok' );
			echo '<tr><td>' . ( $plugin ? '<strong>' . esc_html( self::name( $owner ) ) . '</strong>' : esc_html( self::name( $owner ) ) ) . '</td>';
			echo '<td>' . ( $plugin || 'mu' === strtok( $owner, ':' ) ? esc_html( self::ms( $v['load'] ) ) : '—' ) . '</td>';
			echo '<td>' . esc_html( self::ms( $v['hook'] ) ) . '</td>';
			echo '<td>' . esc_html( number_format_i18n( $v['queries'], 0 ) ) . '</td>';
			echo '<td>' . esc_html( $v['mem'] > 0 ? size_format( $v['mem'], 1 ) : '—' ) . '</td>';
			echo '<td>' . ( $plugin ? '<span class="transara-pill ' . esc_attr( $grade ) . '">' . esc_html( number_format_i18n( $v['share'], 1 ) . '%' ) . '</span>' : esc_html( number_format_i18n( $v['share'], 1 ) . '%' ) ) . '</td>';
			echo '<td>' . esc_html( self::advice( $owner, $v ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'Load time: starting the plugin. Hook time: its code running while WordPress builds the page (init, header, content, footer and similar). Memory: what it needs when it loads. The rest of the page time is WordPress itself, your theme templates and the database.', 'transara-pro' ) . '</p>';
		if ( empty( $last['early'] ) ) {
			echo '<p class="transara-warn">' . esc_html__( 'The test could not add its helper to wp-content/mu-plugins, so plugins that load before Transara Pro show no load time.', 'transara-pro' ) . '</p>';
		}
		echo '</section>';

		echo '<section class="transara-card"><h2>' . esc_html__( 'Pages tested', 'transara-pro' ) . '</h2><table class="transara-table"><thead><tr><th>' . esc_html__( 'Page', 'transara-pro' ) . '</th><th>' . esc_html__( 'Time to build', 'transara-pro' ) . '</th><th>' . esc_html__( 'Queries', 'transara-pro' ) . '</th><th>' . esc_html__( 'Peak memory', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $last['pages'] as $label => $p ) {
			echo '<tr><td>' . esc_html( $label ) . '<br /><span class="description">' . esc_html( $p['url'] ) . '</span></td><td>' . esc_html( self::ms( $p['total_ms'] ) ) . '</td><td>' . esc_html( number_format_i18n( $p['queries'], 0 ) ) . '</td><td>' . esc_html( size_format( $p['peak'], 1 ) ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
		if ( ! empty( $last['errors'] ) ) {
			self::errors( $last['errors'] );
		}
	}

	/**
	 * Pages that could not be measured.
	 *
	 * @param array $errors label => message.
	 */
	private static function errors( $errors ) {
		echo '<section class="transara-card"><h2>' . esc_html__( 'Not measured', 'transara-pro' ) . '</h2><ul>';
		foreach ( $errors as $label => $msg ) {
			echo '<li><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $msg ) . '</li>';
		}
		echo '</ul></section>';
	}

	/**
	 * Milliseconds for people.
	 *
	 * @param float $ms Milliseconds.
	 * @return string
	 */
	private static function ms( $ms ) {
		return $ms >= 1000 ? number_format_i18n( $ms / 1000, 2 ) . ' s' : number_format_i18n( $ms, $ms < 10 ? 1 : 0 ) . ' ms';
	}
}

// A test request: start measuring as early as possible (does nothing without a valid one-time token).
TRP_Profiler::boot();
