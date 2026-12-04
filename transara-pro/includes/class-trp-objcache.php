<?php
/**
 * Object cache: keeps WordPress's object cache (options, posts, menus, query results) in Redis or
 * Memcached, so it lasts between page loads and pages that are not in the page cache (shop, cart,
 * account, admin) need fewer database queries. Installs Transara's object-cache.php drop-in, which
 * falls back to WordPress's normal in-memory cache when the server cannot be reached.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Object cache.
 */
class TRP_Objcache {

	const OPTION = 'trp_objcache';
	const MARKER = 'Transara-Object-Cache:';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'trp_performance_views', array( __CLASS__, 'views' ), 30 );
		foreach ( array( 'save', 'on', 'off', 'flush' ) as $a ) {
			add_action( 'admin_post_trp_objcache_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
	}

	/**
	 * Plugin deactivated: remove our drop-in and its settings file.
	 */
	public static function deactivate() {
		self::remove_files();
	}

	/**
	 * Plugin deleted.
	 */
	public static function uninstall() {
		self::remove_files();
		delete_option( self::OPTION );
	}

	/*
	 * Files.
	 */

	/**
	 * Drop-in path.
	 *
	 * @return string
	 */
	public static function dropin() {
		return WP_CONTENT_DIR . '/object-cache.php';
	}

	/**
	 * Settings file path.
	 *
	 * @return string
	 */
	public static function config_file() {
		return WP_CONTENT_DIR . '/transara-object-cache-config.php';
	}

	/**
	 * Template of the drop-in.
	 *
	 * @return string
	 */
	public static function template() {
		return TRP_DIR . 'includes/drop-in/object-cache.php';
	}

	/**
	 * What is in wp-content/object-cache.php: none, ours or other.
	 *
	 * @return string
	 */
	public static function dropin_state() {
		if ( ! file_exists( self::dropin() ) ) {
			return 'none';
		}
		$head = (string) file_get_contents( self::dropin(), false, null, 0, 2048 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the start of a local file.
		return false !== strpos( $head, self::MARKER ) ? 'ours' : 'other';
	}

	/**
	 * Remove our drop-in and the settings file (never another plugin's drop-in).
	 */
	public static function remove_files() {
		if ( 'ours' === self::dropin_state() ) {
			wp_delete_file( self::dropin() );
		}
		if ( file_exists( self::config_file() ) ) {
			wp_delete_file( self::config_file() );
		}
	}

	/**
	 * Write the settings file the drop-in reads (a PHP file that returns an array, so visiting it
	 * in a browser shows nothing).
	 *
	 * @return bool
	 */
	private static function write_config() {
		$s    = self::settings();
		$data = array(
			'backend'  => $s['backend'],
			'host'     => $s['host'],
			'port'     => (int) $s['port'],
			'socket'   => $s['socket'],
			'password' => $s['password'],
			'database' => (int) $s['database'],
			'prefix'   => $s['prefix'],
			'timeout'  => 1,
		);
		$code = "<?php\n// Transara Pro object cache settings. Written by Transara › Performance › Object cache; changes here are overwritten.\ndefined( 'ABSPATH' ) || exit;\n\nreturn " . var_export( $data, true ) . ";\n"; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Writes the settings as PHP code.
		return (bool) Transara_Cache::fs()->put_contents( self::config_file(), $code, FS_CHMOD_FILE );
	}

	/**
	 * Copy the drop-in into wp-content.
	 *
	 * @return bool
	 */
	private static function write_dropin() {
		$code = (string) file_get_contents( self::template() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		return '' !== $code && (bool) Transara_Cache::fs()->put_contents( self::dropin(), $code, FS_CHMOD_FILE );
	}

	/*
	 * Settings.
	 */

	/**
	 * Default key prefix: database name and table prefix, so sites on one server never mix.
	 *
	 * @return string
	 */
	public static function default_prefix() {
		global $wpdb;
		return substr( preg_replace( '/[^a-z0-9_]/', '', strtolower( DB_NAME . '_' . $wpdb->prefix ) ), 0, 40 ) . ':';
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION );
		return array_merge(
			array(
				'backend'  => ! class_exists( 'Redis' ) && class_exists( 'Memcached' ) ? 'memcached' : 'redis',
				'host'     => '127.0.0.1',
				'port'     => 0,
				'socket'   => '',
				'password' => '',
				'database' => 0,
				'prefix'   => self::default_prefix(),
			),
			is_array( $s ) ? $s : array()
		);
	}

	/**
	 * Port in use.
	 *
	 * @param array $s Settings.
	 * @return int
	 */
	private static function port( $s ) {
		return (int) $s['port'] ? (int) $s['port'] : ( 'memcached' === $s['backend'] ? 11211 : 6379 );
	}

	/**
	 * Connect with the settings (for tests, flushing and numbers when the drop-in is not active).
	 *
	 * @param array|null $s Settings.
	 * @return Redis|Memcached|WP_Error
	 */
	public static function connect( $s = null ) {
		$s = $s ? $s : self::settings();
		try {
			if ( 'memcached' === $s['backend'] ) {
				if ( ! class_exists( 'Memcached' ) ) {
					return new WP_Error( 'trp_objcache', __( 'The Memcached PHP extension is not installed on this server. Ask your host to add it, or use Redis.', 'transara-pro' ) );
				}
				$m = new Memcached();
				$m->setOption( Memcached::OPT_CONNECT_TIMEOUT, 1000 );
				$m->setOption( Memcached::OPT_POLL_TIMEOUT, 1000 );
				if ( '' !== $s['socket'] ) {
					$m->addServer( $s['socket'], 0 );
				} else {
					$m->addServer( $s['host'], self::port( $s ) );
				}
				$v = $m->getVersion();
				if ( ! is_array( $v ) || ! array_filter(
					$v,
					static function ( $x ) {
						return $x && '255.255.255' !== $x;
					}
				) ) {
					return new WP_Error( 'trp_objcache', __( 'Memcached did not answer at this address.', 'transara-pro' ) );
				}
				return $m;
			}
			if ( ! class_exists( 'Redis' ) ) {
				return new WP_Error( 'trp_objcache', __( 'The Redis PHP extension (phpredis) is not installed on this server. Ask your host to add it, or use Memcached.', 'transara-pro' ) );
			}
			$r  = new Redis();
			$ok = '' !== $s['socket'] ? $r->connect( $s['socket'], 0, 1.0 ) : $r->connect( $s['host'], self::port( $s ), 1.0, null, 0, 1.0 );
			if ( ! $ok ) {
				return new WP_Error( 'trp_objcache', __( 'Redis did not answer at this address.', 'transara-pro' ) );
			}
			if ( '' !== (string) $s['password'] ) {
				$r->auth( (string) $s['password'] );
			}
			if ( (int) $s['database'] ) {
				$r->select( (int) $s['database'] );
			}
			$r->ping();
			return $r;
		} catch ( Throwable $e ) {
			/* translators: %s: error message from the server. */
			return new WP_Error( 'trp_objcache', sprintf( __( 'Could not connect: %s', 'transara-pro' ), $e->getMessage() ) );
		}
	}

	/**
	 * Whether our drop-in is loaded in this request.
	 *
	 * @return bool
	 */
	public static function active() {
		global $wp_object_cache;
		return is_object( $wp_object_cache ) && method_exists( $wp_object_cache, 'info' ) && 'ours' === self::dropin_state();
	}

	/**
	 * Empty this site's keys on the server.
	 *
	 * @return true|WP_Error
	 */
	public static function flush_server() {
		if ( self::active() && $GLOBALS['wp_object_cache']->connected ) {
			return wp_cache_flush() ? true : new WP_Error( 'trp_objcache', __( 'The cache could not be emptied.', 'transara-pro' ) );
		}
		$s = self::settings();
		$c = self::connect( $s );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		try {
			if ( $c instanceof Memcached ) {
				// The drop-in keeps a version number: a new one makes every old key unused.
				if ( false === $c->increment( $s['prefix'] . '__v' ) ) {
					$c->set( $s['prefix'] . '__v', 2 );
				}
				return true;
			}
			$c->setOption( Redis::OPT_SCAN, Redis::SCAN_RETRY );
			$it      = null;
			$pattern = preg_replace( '/([*?\[\]\\\\])/', '\\\\$1', $s['prefix'] ) . '*';
			do {
				$keys = $c->scan( $it, $pattern, 1000 );
				if ( $keys ) {
					$c->del( $keys );
				}
			} while ( $it > 0 );
			return true;
		} catch ( Throwable $e ) {
			return new WP_Error( 'trp_objcache', $e->getMessage() );
		}
	}

	/**
	 * Server numbers: hits, misses, memory.
	 *
	 * @return array|null
	 */
	public static function stats() {
		if ( self::active() ) {
			$info = $GLOBALS['wp_object_cache']->info();
			return $info['server'] ? $info['server'] : null;
		}
		$c = self::connect();
		if ( is_wp_error( $c ) ) {
			return null;
		}
		try {
			if ( $c instanceof Memcached ) {
				foreach ( (array) $c->getStats() as $s ) {
					return array(
						'hits'    => (int) $s['get_hits'],
						'misses'  => (int) $s['get_misses'],
						'memory'  => (int) $s['bytes'],
						'max'     => (int) $s['limit_maxbytes'],
						'keys'    => (int) $s['curr_items'],
						'version' => (string) $s['version'],
						'uptime'  => (int) $s['uptime'],
					);
				}
				return null;
			}
			$s = $c->info();
			return array(
				'hits'    => (int) $s['keyspace_hits'],
				'misses'  => (int) $s['keyspace_misses'],
				'memory'  => (int) $s['used_memory'],
				'max'     => isset( $s['maxmemory'] ) ? (int) $s['maxmemory'] : 0,
				'keys'    => (int) $c->dbSize(),
				'version' => (string) $s['redis_version'],
				'uptime'  => (int) $s['uptime_in_seconds'],
			);
		} catch ( Throwable $e ) {
			return null;
		}
	}

	/*
	 * Actions.
	 */

	/**
	 * Check a button or form.
	 *
	 * @param string $action Nonce action.
	 */
	private static function check( $action ) {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Back to the view.
	 */
	private static function back() {
		wp_safe_redirect( TRP_Rum::url( 'objcache' ) );
		exit;
	}

	/**
	 * Save settings (and test them).
	 */
	public static function handle_save() {
		self::check( 'trp_objcache_save' );
		$old = self::settings();
		$in  = isset( $_POST['trp_oc'] ) && is_array( $_POST['trp_oc'] ) ? wp_unslash( $_POST['trp_oc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce checked in check(); each value is cleaned below.
		$s   = array(
			'backend'  => isset( $in['backend'] ) && 'memcached' === $in['backend'] ? 'memcached' : 'redis',
			'host'     => isset( $in['host'] ) ? preg_replace( '/[^A-Za-z0-9.\-:\[\]]/', '', sanitize_text_field( $in['host'] ) ) : '127.0.0.1',
			'port'     => isset( $in['port'] ) ? min( 65535, absint( $in['port'] ) ) : 0,
			'socket'   => isset( $in['socket'] ) ? sanitize_text_field( $in['socket'] ) : '',
			'password' => isset( $in['password'] ) && '' !== $in['password'] ? sanitize_text_field( $in['password'] ) : $old['password'],
			'database' => isset( $in['database'] ) ? min( 255, absint( $in['database'] ) ) : 0,
			'prefix'   => isset( $in['prefix'] ) ? preg_replace( '/[^A-Za-z0-9_.:\-]/', '', sanitize_text_field( $in['prefix'] ) ) : '',
		);
		if ( ! empty( $in['clear_password'] ) ) {
			$s['password'] = '';
		}
		if ( '' === $s['host'] ) {
			$s['host'] = '127.0.0.1';
		}
		if ( '' === $s['prefix'] ) {
			$s['prefix'] = self::default_prefix();
		}
		if ( '' !== $s['socket'] && '/' !== $s['socket'][0] ) {
			$s['socket'] = '';
		}
		update_option( self::OPTION, $s, false );
		if ( 'ours' === self::dropin_state() ) {
			self::write_config();
		}
		$c = self::connect( $s );
		if ( is_wp_error( $c ) ) {
			Transara_Admin::flash( __( 'Saved, but the connection test failed:', 'transara-pro' ) . ' ' . $c->get_error_message() . ( 'ours' === self::dropin_state() ? ' ' . __( 'Your site keeps working with the normal in-memory cache until the server answers.', 'transara-pro' ) : '' ), 'error' );
		} else {
			Transara_Admin::flash( __( 'Saved. The connection works.', 'transara-pro' ) );
		}
		self::back();
	}

	/**
	 * Turn on.
	 */
	public static function handle_on() {
		self::check( 'trp_objcache_on' );
		if ( 'other' === self::dropin_state() ) {
			Transara_Admin::flash( __( 'Another plugin already uses wp-content/object-cache.php. Turn off or remove that plugin\'s object cache first. Transara will not overwrite it.', 'transara-pro' ), 'error' );
			self::back();
		}
		$c = self::connect();
		if ( is_wp_error( $c ) ) {
			Transara_Admin::flash( $c->get_error_message(), 'error' );
			self::back();
		}
		// Start fresh: data from an earlier time may be out of date.
		self::flush_server();
		if ( ! self::write_config() || ! self::write_dropin() ) {
			self::remove_files();
			Transara_Admin::flash( __( 'Transara could not write to the wp-content folder. Make it writable and try again.', 'transara-pro' ), 'error' );
			self::back();
		}
		Transara_Admin::flash( __( 'The object cache is on.', 'transara-pro' ) );
		self::back();
	}

	/**
	 * Turn off.
	 */
	public static function handle_off() {
		self::check( 'trp_objcache_off' );
		if ( 'other' === self::dropin_state() ) {
			Transara_Admin::flash( __( 'The object-cache.php file belongs to another plugin, so Transara left it alone.', 'transara-pro' ), 'error' );
			self::back();
		}
		self::remove_files();
		Transara_Admin::flash( __( 'The object cache is off.', 'transara-pro' ) );
		self::back();
	}

	/**
	 * Flush.
	 */
	public static function handle_flush() {
		self::check( 'trp_objcache_flush' );
		$r = self::flush_server();
		if ( is_wp_error( $r ) ) {
			Transara_Admin::flash( $r->get_error_message(), 'error' );
		} else {
			Transara_Admin::flash( __( 'The object cache was emptied.', 'transara-pro' ) );
		}
		self::back();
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
		$views['objcache'] = array( __( 'Object cache', 'transara-pro' ), array( __CLASS__, 'view' ) );
		return $views;
	}

	/**
	 * A yes/no pill.
	 *
	 * @param bool   $ok   Good.
	 * @param string $yes  Text when good.
	 * @param string $no   Text when not.
	 * @param string $bad  Class when not good.
	 * @return string
	 */
	private static function pill( $ok, $yes, $no, $bad = 'is-warn' ) {
		return '<span class="transara-pill ' . esc_attr( $ok ? 'is-ok' : $bad ) . '">' . esc_html( $ok ? $yes : $no ) . '</span>';
	}

	/**
	 * Object cache view.
	 */
	public static function view() {
		$s     = self::settings();
		$state = self::dropin_state();
		// Keep our drop-in up to date with the plugin.
		if ( 'ours' === $state && md5_file( self::dropin() ) !== md5_file( self::template() ) ) {
			self::write_dropin();
		}
		$active = self::active();
		$info   = $active ? $GLOBALS['wp_object_cache']->info() : null;
		$conn   = self::connect( $s );

		echo '<section class="transara-card"><h2>' . esc_html__( 'Object cache', 'transara-pro' ) . '</h2>';
		echo '<p class="transara-card__lead">' . esc_html__( 'Keeps the data WordPress looks up all the time (settings, posts, menus, query results) in fast memory with Redis or Memcached, so it is not read from the database on every page. Helps most on pages that cannot be cached as a whole: shop, cart, checkout, member areas and the admin. If the server stops answering, your site keeps working without it.', 'transara-pro' ) . '</p>';
		echo '<table class="transara-table"><tbody>';
		echo '<tr><td style="width:240px">' . esc_html__( 'Object cache', 'transara-pro' ) . '</td><td>';
		if ( 'other' === $state ) {
			echo '<span class="transara-pill is-warn">' . esc_html__( 'Another plugin\'s object cache is installed', 'transara-pro' ) . '</span> <span class="description">' . esc_html__( 'Transara will not overwrite it.', 'transara-pro' ) . '</span>';
		} elseif ( 'ours' === $state ) {
			if ( $info && $info['connected'] ) {
				echo self::pill( true, __( 'On', 'transara-pro' ), '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
			} else {
				echo '<span class="transara-pill is-bad">' . esc_html__( 'On, but the server is not answering', 'transara-pro' ) . '</span> <span class="description">' . esc_html__( 'Your site is using the normal in-memory cache for now.', 'transara-pro' ) . ( $info && '' !== $info['error'] ? ' ' . esc_html( $info['error'] ) : '' ) . '</span>';
			}
		} else {
			echo '<span class="transara-pill">' . esc_html__( 'Off', 'transara-pro' ) . '</span>';
		}
		echo '</td></tr>';
		echo '<tr><td>' . esc_html__( 'Redis PHP extension (phpredis)', 'transara-pro' ) . '</td><td>' . self::pill( class_exists( 'Redis' ), __( 'Installed', 'transara-pro' ), __( 'Not installed', 'transara-pro' ), '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
		echo '<tr><td>' . esc_html__( 'Memcached PHP extension', 'transara-pro' ) . '</td><td>' . self::pill( class_exists( 'Memcached' ), __( 'Installed', 'transara-pro' ), __( 'Not installed', 'transara-pro' ), '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
		$where = '' !== $s['socket'] ? $s['socket'] : $s['host'] . ':' . self::port( $s );
		echo '<tr><td>' . esc_html( 'memcached' === $s['backend'] ? 'Memcached' : 'Redis' ) . ' (' . esc_html( $where ) . ')</td><td>' . self::pill( ! is_wp_error( $conn ), __( 'Reachable', 'transara-pro' ), __( 'Not reachable', 'transara-pro' ), 'is-bad' ) . ( is_wp_error( $conn ) ? ' <span class="description">' . esc_html( $conn->get_error_message() ) . '</span>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
		echo '</tbody></table><p>';
		if ( 'ours' === $state ) {
			echo Transara_Admin::action_button( 'trp_objcache_off', __( 'Turn off', 'transara-pro' ), 'secondary' ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		} elseif ( 'none' === $state ) {
			echo Transara_Admin::action_button( 'trp_objcache_on', __( 'Turn on', 'transara-pro' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		}
		if ( ! is_wp_error( $conn ) ) {
			echo Transara_Admin::action_button( 'trp_objcache_flush', __( 'Empty the object cache', 'transara-pro' ), 'secondary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		}
		echo '</p></section>';

		// Numbers.
		$stats = is_wp_error( $conn ) ? null : self::stats();
		if ( $stats ) {
			$lookups = $stats['hits'] + $stats['misses'];
			$ratio   = $lookups ? 100 * $stats['hits'] / $lookups : null;
			echo '<div class="transara-grid">';
			echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Hit ratio', 'transara-pro' ) . '</h2><p class="transara-big' . ( null !== $ratio && $ratio >= 80 ? ' is-ok' : '' ) . '">' . esc_html( null === $ratio ? '—' : number_format_i18n( $ratio, 1 ) . '%' ) . '</p><p>' . esc_html(
				sprintf(
					/* translators: 1: hits, 2: lookups. */
					__( '%1$s of %2$s lookups found in the cache (whole server, since it started).', 'transara-pro' ),
					number_format_i18n( $stats['hits'] ),
					number_format_i18n( $lookups )
				)
			) . '</p></section>';
			echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Memory', 'transara-pro' ) . '</h2><p class="transara-big">' . esc_html( size_format( $stats['memory'], 1 ) ) . '</p><p>' . esc_html( $stats['max'] ? sprintf( /* translators: %s: size. */ __( 'of %s allowed', 'transara-pro' ), size_format( $stats['max'] ) ) : __( 'No memory limit set on the server', 'transara-pro' ) ) . '</p></section>';
			echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Stored items', 'transara-pro' ) . '</h2><p class="transara-big">' . esc_html( number_format_i18n( $stats['keys'] ) ) . '</p><p>' . esc_html( sprintf( /* translators: 1: version, 2: time. */ __( 'Version %1$s, running for %2$s', 'transara-pro' ), $stats['version'], human_time_diff( time() - $stats['uptime'] ) ) ) . '</p></section>';
			if ( $info && $info['connected'] ) {
				$this_page = $info['hits'] + $info['misses'];
				echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'This page', 'transara-pro' ) . '</h2><p class="transara-big">' . esc_html( $this_page ? number_format_i18n( 100 * $info['hits'] / $this_page, 0 ) . '%' : '—' ) . '</p><p>' . esc_html( sprintf( /* translators: 1: hits, 2: misses. */ __( '%1$s found, %2$s missing', 'transara-pro' ), number_format_i18n( $info['hits'] ), number_format_i18n( $info['misses'] ) ) ) . '</p></section>';
			}
			echo '</div>';
		}

		// Settings.
		echo '<section class="transara-card"><h2>' . esc_html__( 'Connection settings', 'transara-pro' ) . '</h2>';
		echo '<p class="transara-card__lead">' . esc_html__( 'Most hosts that offer Redis or Memcached use the standard address below. Your host can tell you the details.', 'transara-pro' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_objcache_save" />';
		wp_nonce_field( 'trp_objcache_save' );
		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="trp-oc-backend">' . esc_html__( 'Server type', 'transara-pro' ) . '</label></th><td><select id="trp-oc-backend" name="trp_oc[backend]"><option value="redis"' . selected( $s['backend'], 'redis', false ) . '>Redis</option><option value="memcached"' . selected( $s['backend'], 'memcached', false ) . '>Memcached</option></select></td></tr>';
		echo '<tr><th scope="row"><label for="trp-oc-host">' . esc_html__( 'Host', 'transara-pro' ) . '</label></th><td><input type="text" class="regular-text" id="trp-oc-host" name="trp_oc[host]" value="' . esc_attr( $s['host'] ) . '" /></td></tr>';
		echo '<tr><th scope="row"><label for="trp-oc-port">' . esc_html__( 'Port', 'transara-pro' ) . '</label></th><td><input type="number" class="small-text" min="0" max="65535" id="trp-oc-port" name="trp_oc[port]" value="' . esc_attr( (string) ( (int) $s['port'] ? (int) $s['port'] : '' ) ) . '" placeholder="' . esc_attr( (string) self::port( array_merge( $s, array( 'port' => 0 ) ) ) ) . '" /> <span class="description">' . esc_html__( 'Empty = 6379 for Redis, 11211 for Memcached.', 'transara-pro' ) . '</span></td></tr>';
		echo '<tr><th scope="row"><label for="trp-oc-socket">' . esc_html__( 'Socket path (optional)', 'transara-pro' ) . '</label></th><td><input type="text" class="regular-text code" id="trp-oc-socket" name="trp_oc[socket]" value="' . esc_attr( $s['socket'] ) . '" placeholder="/var/run/redis/redis.sock" /><p class="description">' . esc_html__( 'When set, it is used instead of host and port.', 'transara-pro' ) . '</p></td></tr>';
		echo '<tr><th scope="row"><label for="trp-oc-password">' . esc_html__( 'Password (Redis)', 'transara-pro' ) . '</label></th><td><input type="password" class="regular-text" autocomplete="new-password" id="trp-oc-password" name="trp_oc[password]" value="" placeholder="' . esc_attr( '' !== $s['password'] ? __( 'Saved. Leave empty to keep it.', 'transara-pro' ) : '' ) . '" />';
		if ( '' !== $s['password'] ) {
			echo ' <label><input type="checkbox" name="trp_oc[clear_password]" value="1" /> ' . esc_html__( 'Remove the saved password', 'transara-pro' ) . '</label>';
		}
		echo '</td></tr>';
		echo '<tr><th scope="row"><label for="trp-oc-db">' . esc_html__( 'Database number (Redis)', 'transara-pro' ) . '</label></th><td><input type="number" class="small-text" min="0" max="255" id="trp-oc-db" name="trp_oc[database]" value="' . esc_attr( (string) (int) $s['database'] ) . '" /></td></tr>';
		echo '<tr><th scope="row"><label for="trp-oc-prefix">' . esc_html__( 'Key prefix', 'transara-pro' ) . '</label></th><td><input type="text" class="regular-text code" id="trp-oc-prefix" name="trp_oc[prefix]" value="' . esc_attr( $s['prefix'] ) . '" /><p class="description">' . esc_html__( 'Keeps this site\'s data apart from other sites on the same server. Emptying the cache only removes keys with this prefix.', 'transara-pro' ) . '</p></td></tr>';
		echo '</table>';
		submit_button( __( 'Save and test the connection', 'transara-pro' ), 'primary', 'submit', false );
		echo '</form></section>';
	}
}
