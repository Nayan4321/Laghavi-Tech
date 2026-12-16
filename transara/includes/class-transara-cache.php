<?php
/**
 * Page cache: the advanced-cache.php drop-in that serves cached pages before WordPress loads, the
 * output buffer that saves pages, clearing when content changes, and cleanup of old files.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/cache-key.php';

/**
 * Page cache.
 */
class Transara_Cache {

	/**
	 * Whether the plugin is being deactivated (nothing new is scheduled then).
	 *
	 * @var bool
	 */
	public static $deactivating = false;

	const MARK = 'Transara page cache drop-in';

	/**
	 * Tracking parameters served from the normal cache.
	 *
	 * @var string[]
	 */
	const IGNORE = array( 'utm_*', 'fbclid', 'gclid', 'gbraid', 'wbraid', 'msclkid', 'dclid', 'mc_cid', 'mc_eid', '_ga', '_gl', 'srsltid', 'ttclid', 'twclid', 'li_fat_id', 'igshid', 'yclid' );

	/**
	 * Response headers of other plugins that are saved with a cached page and sent again with it
	 * (lower case). Cached pages are served before WordPress and plugins run.
	 *
	 * @var string[]
	 */
	const SAVED_HEADERS = array( 'x-robots-tag', 'content-security-policy', 'content-security-policy-report-only', 'link', 'content-language' );

	/**
	 * URLs cleared during this request (preloaded again at the end).
	 *
	 * @var string[]
	 */
	private static $cleared = array();

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'schedule_events' ) );
		if ( wp_doing_cron() ) {
			add_action( 'shutdown', array( __CLASS__, 'cron_guard' ), 9999 );
		}
		add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), -9999 );
		add_action( 'admin_post_transara_purge_all', array( __CLASS__, 'handle_purge_all' ) );
		add_action( 'admin_post_transara_purge_url', array( __CLASS__, 'handle_purge_url' ) );
		add_action( 'transara_settings_saved', array( __CLASS__, 'install' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'admin_notices', array( __CLASS__, 'problem_notice' ) );
		add_action( 'transara_cache_gc', array( __CLASS__, 'garbage_collect' ) );

		// Content changes.
		add_action( 'transition_post_status', array( __CLASS__, 'on_post_status' ), 10, 3 );
		add_action( 'save_post', array( __CLASS__, 'on_save_post' ), 99, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'purge_post' ) );
		add_action( 'wp_trash_post', array( __CLASS__, 'purge_post' ) );
		add_action( 'comment_post', array( __CLASS__, 'on_comment' ) );
		add_action( 'edit_comment', array( __CLASS__, 'on_comment' ) );
		add_action( 'delete_comment', array( __CLASS__, 'on_comment' ) );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_comment_status' ), 10, 3 );
		add_action( 'edited_term', array( __CLASS__, 'on_term' ), 10, 3 );
		add_action( 'delete_term', array( __CLASS__, 'on_term' ), 10, 3 );
		add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'on_product' ) );
		add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'on_product' ) );
		foreach ( array( 'switch_theme', 'customize_save_after', 'wp_update_nav_menu', 'update_option_sidebars_widgets', 'update_option_permalink_structure', 'update_option_blogname', 'update_option_blogdescription', 'update_option_page_on_front', 'update_option_show_on_front', 'upgrader_process_complete', 'activated_plugin', 'deactivated_plugin', 'elementor/core/files/clear_cache' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'purge_all_quietly' ) );
		}
		add_action( 'shutdown', array( __CLASS__, 'preload_cleared' ) );

		// Transara's own cookie for logged-in visitors (see session_cookie()).
		add_action( 'wp_login', array( __CLASS__, 'on_login' ) );
		add_action( 'clear_auth_cookie', array( __CLASS__, 'clear_session_cookie' ) );
		add_action( 'init', array( __CLASS__, 'ensure_session_cookie' ) );
	}

	/**
	 * Send or remove Transara's cookie for logged-in visitors. It holds a random value made here, so
	 * each logged-in user gets their own cached copies; nothing is taken from WordPress's log-in cookies.
	 *
	 * @param string $value  Value ('' removes it).
	 * @param int    $expire When it ends (0 = when the browser closes; a new one is made on the next visit).
	 */
	private static function session_cookie( $value, $expire ) {
		if ( headers_sent() ) {
			return;
		}
		$name = transara_cache_session_cookie();
		setcookie(
			$name,
			$value,
			array(
				'expires'  => '' === $value ? time() - YEAR_IN_SECONDS : (int) $expire,
				'path'     => COOKIEPATH,
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		if ( '' === $value ) {
			unset( $_COOKIE[ $name ] );
		} else {
			$_COOKIE[ $name ] = $value;
		}
	}

	/**
	 * A user logged in: give them a new random value (only when logged-in pages are cached).
	 */
	public static function on_login() {
		if ( Transara_Settings::on( 'cache_enabled' ) && Transara_Settings::on( 'cache_logged_in' ) ) {
			self::session_cookie( wp_generate_password( 32, false, false ), 0 );
		}
	}

	/**
	 * The user logged out.
	 */
	public static function clear_session_cookie() {
		if ( isset( $_COOKIE[ transara_cache_session_cookie() ] ) ) {
			self::session_cookie( '', 0 );
		}
	}

	/**
	 * Users who were logged in before logged-in caching was turned on get their value on their next
	 * page that is not served from the cache. Until then their pages are not cached.
	 */
	public static function ensure_session_cookie() {
		$has = isset( $_COOKIE[ transara_cache_session_cookie() ] );
		if ( is_user_logged_in() ) {
			if ( ! $has && Transara_Settings::on( 'cache_enabled' ) && Transara_Settings::on( 'cache_logged_in' ) ) {
				self::session_cookie( wp_generate_password( 32, false, false ), 0 );
			}
		} elseif ( $has ) {
			self::session_cookie( '', 0 );
		}
	}

	/**
	 * Background events (scheduled once WordPress is ready).
	 */
	public static function schedule_events() {
		if ( ! wp_next_scheduled( 'transara_cache_gc' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'transara_cache_gc' );
		}
	}

	/*
	 * Install: drop-in, WP_CACHE and the cache folder.
	 */

	/**
	 * Cache folder.
	 *
	 * @return string
	 */
	public static function dir() {
		/**
		 * Folder for cached pages.
		 *
		 * @param string $dir Folder.
		 */
		$up = Transara_Paths::uploads();
		return (string) apply_filters( 'transara_cache_dir', $up['basedir'] . '/transara-cache' );
	}

	/**
	 * Web address of the cache folder (for the minified files and the used CSS it holds).
	 *
	 * @return string
	 */
	public static function url() {
		$dir     = wp_normalize_path( untrailingslashit( self::dir() ) );
		$up      = Transara_Paths::uploads();
		$url     = '';
		if ( 0 === strpos( $dir . '/', $up['basedir'] . '/' ) ) {
			$url = $up['baseurl'] . substr( $dir, strlen( $up['basedir'] ) );
		}
		/**
		 * Web address of the cache folder. Needed when the "transara_cache_dir" filter moves the
		 * folder outside the uploads folder; files are then only served from it when this returns its address.
		 *
		 * @param string $url Address ('' = the folder is not reachable on the web).
		 * @param string $dir Folder.
		 */
		return untrailingslashit( (string) apply_filters( 'transara_cache_url', $url, $dir ) );
	}

	/**
	 * Direct file access (cache files are written on every cache miss, so FTP is not an option).
	 *
	 * @return WP_Filesystem_Direct
	 */
	public static function fs() {
		static $fs = null;
		if ( null === $fs ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			// The same permissions WordPress uses (normally set by WP_Filesystem()).
			$root = Transara_Paths::wordpress();
			if ( ! defined( 'FS_CHMOD_DIR' ) ) {
				define( 'FS_CHMOD_DIR', ( ( '' !== $root ? fileperms( $root ) : 0755 ) & 0777 | 0755 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant.
			}
			if ( ! defined( 'FS_CHMOD_FILE' ) ) {
				define( 'FS_CHMOD_FILE', ( ( '' !== $root && file_exists( $root . 'index.php' ) ? fileperms( $root . 'index.php' ) : 0644 ) & 0777 | 0644 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant.
			}
			$fs = new WP_Filesystem_Direct( null );
		}
		return $fs;
	}

	/**
	 * Settings the drop-in and the buffer use.
	 *
	 * @return array
	 */
	public static function config() {
		$reject_uri = Transara_Settings::lines( 'cache_reject_uri' );
		foreach ( self::woo_pages() as $path ) {
			$reject_uri[] = $path . '(.*)';
		}
		$cookies = array_merge( array( 'wp-postpass_', 'comment_author_', 'wordpress_no_cache', 'woocommerce_items_in_cart', 'edd_items_in_cart' ), Transara_Settings::lines( 'cache_reject_cookies' ) );
		/**
		 * Page cache settings (the drop-in is rewritten when they change).
		 *
		 * @param array $config Config.
		 */
		return (array) apply_filters(
			'transara_cache_config',
			array(
				'enabled'        => Transara_Settings::on( 'cache_enabled' ),
				'mobile'         => Transara_Settings::on( 'cache_mobile' ),
				'logged_in'      => Transara_Settings::on( 'cache_logged_in' ),
				'lifespan'       => self::lifespan(),
				'reject_uri'     => array_values( array_unique( $reject_uri ) ),
				'reject_cookies' => array_values( array_unique( $cookies ) ),
				'reject_ua'      => Transara_Settings::lines( 'cache_reject_ua' ),
				'query_strings'  => Transara_Settings::lines( 'cache_query_strings' ),
				'ignore_params'  => self::IGNORE,
				'dir'            => self::dir(),
				'hosts'          => self::hosts(),
				'key'            => self::cache_key(),
				'key_file'       => TRANSARA_DIR . 'includes/cache-key.php',
			)
		);
	}

	/**
	 * How long a cached page is used, in seconds: 1 to 12 hours, because cached pages contain nonces
	 * that WordPress accepts for 12 to 24 hours. Values saved by older versions (0 = never) become 12.
	 *
	 * @return int
	 */
	public static function lifespan() {
		$hours = (int) Transara_Settings::get( 'cache_lifespan' );
		return ( $hours < 1 || $hours > 12 ? 12 : $hours ) * HOUR_IN_SECONDS;
	}

	/**
	 * Host names whose pages are cached (cache folder names): the site's own host and its www or
	 * non-www twin, and on a network every site's domain. Requests for any other Host are not cached.
	 *
	 * @return string[]
	 */
	public static function hosts() {
		static $cached = array();
		$blog = get_current_blog_id();
		if ( isset( $cached[ $blog ] ) ) {
			return $cached[ $blog ];
		}
		$names = array();
		$parts = wp_parse_url( home_url() );
		if ( ! empty( $parts['host'] ) ) {
			$names[] = $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		}
		if ( is_multisite() ) {
			foreach ( get_sites( array( 'number' => 0 ) ) as $site ) {
				$names[] = $site->domain;
			}
		}
		$hosts = array();
		foreach ( $names as $name ) {
			$host = transara_cache_host( $name );
			if ( '' !== $host ) {
				$hosts[] = $host;
				$hosts[] = 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : 'www.' . $host;
			}
		}
		/**
		 * Host names whose pages are cached (as in the cache folder: lower case, port appended without ":").
		 *
		 * @param string[] $hosts Hosts.
		 */
		$hosts           = (array) apply_filters( 'transara_cache_hosts', $hosts );
		$cached[ $blog ] = array_values( array_unique( array_filter( array_map( 'transara_cache_host', $hosts ), 'strlen' ) ) );
		return $cached[ $blog ];
	}

	/**
	 * Whether this request may change files shared by a whole network (advanced-cache.php, the
	 * WP_CACHE line, the root .htaccess). On a network only super admins (or WP-CLI) may.
	 *
	 * @return bool
	 */
	public static function may_write_network_files() {
		return ! is_multisite() || ( defined( 'WP_CLI' ) && WP_CLI ) || current_user_can( 'manage_network_options' );
	}

	/**
	 * Whether Transara stays active on another site of the network (so the shared files must stay).
	 *
	 * @param bool $network_wide Whether Transara is being deactivated for the whole network.
	 * @return bool
	 */
	private static function active_elsewhere( $network_wide ) {
		if ( ! is_multisite() ) {
			return false;
		}
		$plugin = plugin_basename( TRANSARA_FILE );
		if ( ! $network_wide ) {
			if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			if ( is_plugin_active_for_network( $plugin ) ) {
				return true;
			}
		}
		foreach ( get_sites(
			array(
				'number' => 0,
				'fields' => 'ids',
			)
		) as $id ) {
			if ( ! $network_wide && (int) $id === get_current_blog_id() ) {
				continue;
			}
			if ( in_array( $plugin, (array) get_blog_option( (int) $id, 'active_plugins', array() ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A random key of the plugin's own (not one of WordPress's keys or salts) that gives each logged-in
	 * user a separate cache copy, so the copy's file name cannot be guessed from the log-in cookie.
	 *
	 * @return string
	 */
	private static function cache_key() {
		$key = (string) get_option( 'transara_cache_key', '' );
		if ( strlen( $key ) < 32 ) {
			$key = wp_generate_password( 40, false, false );
			update_option( 'transara_cache_key', $key, true );
		}
		return $key;
	}

	/**
	 * Paths of WooCommerce's cart, checkout and account pages (never cached).
	 *
	 * @return string[]
	 */
	private static function woo_pages() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return array();
		}
		$out = array();
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
			$id = wc_get_page_id( $page );
			if ( $id > 0 ) {
				$path = wp_parse_url( get_permalink( $id ), PHP_URL_PATH );
				if ( $path && '/' !== $path ) {
					$out[] = preg_quote( untrailingslashit( $path ), '#' ) . '/?';
				}
			}
		}
		return $out;
	}

	/**
	 * Path of the drop-in.
	 *
	 * @return string
	 */
	public static function dropin_path() {
		return Transara_Paths::content() . '/advanced-cache.php';
	}

	/**
	 * Whether the drop-in in place is ours (or there is none).
	 *
	 * @return bool
	 */
	public static function dropin_is_ours() {
		$path = self::dropin_path();
		if ( ! file_exists( $path ) ) {
			return true;
		}
		$head = (string) self::fs()->get_contents( $path );
		return false !== strpos( $head, self::MARK );
	}

	/**
	 * Write the drop-in, the folder and WP_CACHE.
	 */
	public static function install() {
		self::protect_dir();
		// advanced-cache.php and wp-config.php are shared by every site of a network: only a super admin changes them there.
		if ( ! self::may_write_network_files() ) {
			return;
		}
		if ( self::dropin_is_ours() ) {
			self::write_atomic( self::dropin_path(), self::dropin_code() );
		}
		// WP_CACHE only loads advanced-cache.php: never switch it on for a drop-in of another plugin.
		if ( Transara_Settings::on( 'cache_enabled' ) && self::dropin_is_ours() && file_exists( self::dropin_path() ) ) {
			self::set_wp_cache( true );
		}
		update_option( 'transara_cache_version', TRANSARA_VERSION, false );
	}

	/**
	 * Create the cache folder and stop direct web access to the cached pages in it. Cached pages are only
	 * ever sent by advanced-cache.php, which reads them from disk; pages of logged-in users must not be
	 * downloadable by their address. The minified files (min/) and used CSS (ucss/) stay reachable.
	 *
	 * Nginx does not read .htaccess; there the same is done with:
	 * location ~* /wp-content/uploads/transara-cache/.+/index[^/]*\.(html|gz|json|tmp)$ { deny all; }
	 * Every folder also gets an index.php, so folders are never listed.
	 */
	private static function protect_dir() {
		$fs  = self::fs();
		$dir = self::dir();
		if ( ! $fs->is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return;
		}
		if ( ! $fs->exists( $dir . '/index.php' ) ) {
			$fs->put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		}
		$rules = "# Transara: cached pages are sent by wp-content/advanced-cache.php only, never directly.\n"
			. "<FilesMatch \"^index.*\\.(html|gz|json|tmp)$\">\n"
			. "\t<IfModule mod_authz_core.c>\n\t\tRequire all denied\n\t</IfModule>\n"
			. "\t<IfModule !mod_authz_core.c>\n\t\tOrder allow,deny\n\t\tDeny from all\n\t</IfModule>\n"
			. "</FilesMatch>\n";
		if ( $fs->get_contents( $dir . '/.htaccess' ) !== $rules ) {
			$fs->put_contents( $dir . '/.htaccess', $rules );
		}
	}

	/**
	 * Create the folders of a cached page, each with an index.php.
	 *
	 * @param string   $root Cache folder.
	 * @param string[] $dirs Folder names below it.
	 * @return bool Whether the last folder exists.
	 */
	private static function make_dirs( $root, $dirs ) {
		$fs = self::fs();
		if ( ! $fs->exists( $root . '/.htaccess' ) ) {
			self::protect_dir();
		}
		$path = $root;
		foreach ( $dirs as $dir ) {
			$path .= '/' . $dir;
			if ( $fs->is_dir( $path ) ) {
				continue;
			}
			if ( ! wp_mkdir_p( $path ) ) {
				return false;
			}
			$fs->put_contents( $path . '/index.php', "<?php\n// Silence is golden.\n" );
		}
		return true;
	}

	/**
	 * Replace a file in one step: write a temporary file in the same folder, then rename it over the
	 * file, so a full disk never leaves a cut-off file and no request reads a half-written one.
	 *
	 * @param string $path     File.
	 * @param string $contents New contents.
	 * @return bool
	 */
	private static function write_atomic( $path, $contents ) {
		$fs   = self::fs();
		$mode = file_exists( $path ) ? ( fileperms( $path ) & 0777 ) : FS_CHMOD_FILE;
		if ( ! wp_is_writable( dirname( $path ) ) ) {
			// No temporary file can be made next to it: the file itself can only be written in place.
			return file_exists( $path ) && $fs->is_writable( $path ) && $fs->put_contents( $path, $contents, $mode );
		}
		// Ends in .php: a temporary file left behind (a crash) is run, never shown, by the web server.
		$tmp = dirname( $path ) . '/' . basename( $path, '.php' ) . '-' . wp_generate_password( 8, false ) . '.tmp.php';
		if ( ! $fs->put_contents( $tmp, $contents, $mode ) ) {
			$fs->delete( $tmp );
			return false;
		}
		return self::replace_file( $tmp, $path );
	}

	/**
	 * Move a temporary file over a file in one step.
	 *
	 * @param string $tmp  Temporary file (same folder).
	 * @param string $dest File.
	 * @return bool
	 */
	private static function replace_file( $tmp, $dest ) {
		// rename() swaps the file in one step. WP_Filesystem_Direct::move() deletes the old file first,
		// which leaves a moment without it (for wp-config.php: WordPress would show its installer).
		if ( @rename( $tmp, $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- Atomic replace in a folder checked as writable; failure is handled below.
			return true;
		}
		$done = self::fs()->move( $tmp, $dest, true );
		if ( ! $done ) {
			self::fs()->delete( $tmp );
		}
		return $done;
	}

	/**
	 * Rewrite the drop-in after an update of the plugin.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'transara_cache_version' ) !== TRANSARA_VERSION && current_user_can( 'manage_options' ) && self::may_write_network_files() ) {
			self::install();
			self::remove_old_dir();
		}
	}

	/**
	 * Before 1.2.3 the cache was kept in wp-content/cache/transara; it now lives in the uploads folder.
	 * The old folder (and wp-content/cache, when Transara left it empty) is removed once.
	 */
	private static function remove_old_dir() {
		$old = Transara_Paths::content() . '/cache/transara';
		if ( wp_normalize_path( untrailingslashit( self::dir() ) ) === $old || ! is_dir( $old ) ) {
			return;
		}
		$fs = self::fs();
		$fs->rmdir( $old, true );
		$parent = dirname( $old );
		if ( is_dir( $parent ) && ! array_diff( (array) scandir( $parent ), array( '.', '..' ) ) ) {
			$fs->rmdir( $parent );
		}
	}

	/**
	 * The drop-in's code.
	 *
	 * @return string
	 */
	private static function dropin_code() {
		$config = self::config();
		// phpcs:disable WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Writes the settings into the drop-in as PHP.
		return "<?php\n/**\n * " . self::MARK . ". Written by Transara; it is removed when Transara is deactivated.\n * Settings are in Transara > Speed.\n */\n\n"
			. "defined( 'ABSPATH' ) || exit;\n\n"
			. "if ( 'cli' === PHP_SAPI || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {\n\treturn;\n}\n\n"
			. '$transara_config = ' . var_export( $config, true ) . ";\n\n"
			. "if ( ! is_file( \$transara_config['key_file'] ) ) {\n\treturn;\n}\n"
			. "require_once \$transara_config['key_file'];\n"
			. "\$transara_ignored = false;\n"
			. "\$transara_file    = transara_cache_request_file( \$transara_config, transara_cache_current_request( \$transara_config ), \$transara_ignored );\n"
			. "if ( '' === \$transara_file ) {\n\treturn;\n}\n"
			. "define( 'TRANSARA_CACHE_FILE', \$transara_file );\n"
			. "if ( \$transara_ignored ) {\n\t// A tracking parameter was ignored: a cached copy may be sent, but this visit's page is not saved.\n\tdefine( 'TRANSARA_CACHE_IGNORED', true );\n}\n"
			. "\$transara_vary = 'Vary: Accept-Encoding, Cookie' . ( empty( \$transara_config['mobile'] ) ? '' : ', User-Agent' );\n"
			. "\$transara_html = \$transara_file . '.html';\n"
			. "if ( ! is_file( \$transara_html ) ) {\n\theader( \$transara_vary );\n\theader( 'X-Transara-Cache: MISS' );\n\treturn;\n}\n"
			. "\$transara_time = (int) filemtime( \$transara_html );\n"
			. "if ( \$transara_config['lifespan'] > 0 && \$transara_time + \$transara_config['lifespan'] < time() ) {\n\theader( \$transara_vary );\n\theader( 'X-Transara-Cache: EXPIRED' );\n\treturn;\n}\n"
			. "\$transara_since = isset( \$_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ? strtotime( (string) \$_SERVER['HTTP_IF_MODIFIED_SINCE'] ) : false;\n"
			. "header( 'Content-Type: text/html; charset=UTF-8' );\n"
			. "header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', \$transara_time ) . ' GMT' );\n"
			. "header( \$transara_vary );\n"
			. "header( 'X-Transara-Cache: HIT' );\n"
			. "foreach ( isset( \$transara_config['headers'] ) ? (array) \$transara_config['headers'] : array() as \$transara_header ) {\n\theader( \$transara_header );\n}\n"
			. "// Headers other plugins sent with the page (X-Robots-Tag, Link…), saved beside it.\n"
			. "if ( is_file( \$transara_file . '.json' ) ) {\n"
			. "\t\$transara_saved = json_decode( (string) file_get_contents( \$transara_file . '.json' ), true );\n"
			. "\tforeach ( is_array( \$transara_saved ) ? \$transara_saved : array() as \$transara_header ) {\n"
			. "\t\tif ( is_string( \$transara_header ) && ! preg_match( '/[\\r\\n]/', \$transara_header ) ) {\n\t\t\theader( \$transara_header, false );\n\t\t}\n\t}\n}\n"
			. "if ( \$transara_since && \$transara_since >= \$transara_time ) {\n\thttp_response_code( 304 );\n\texit;\n}\n"
			. "\$transara_gzip = isset( \$_SERVER['HTTP_ACCEPT_ENCODING'] ) && false !== strpos( (string) \$_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip' ) && is_file( \$transara_html . '.gz' ) && ! ini_get( 'zlib.output_compression' );\n"
			. "if ( \$transara_gzip ) {\n\theader( 'Content-Encoding: gzip' );\n\t\$transara_html .= '.gz';\n}\n"
			. "header( 'Content-Length: ' . filesize( \$transara_html ) );\n"
			. "if ( ! isset( \$_SERVER['REQUEST_METHOD'] ) || 'HEAD' !== \$_SERVER['REQUEST_METHOD'] ) {\n\treadfile( \$transara_html );\n}\n"
			. "exit;\n";
		// phpcs:enable
	}

	/**
	 * The wp-config.php WordPress loaded for this request.
	 *
	 * @return string '' when not found.
	 */
	private static function wp_config_path() {
		$path = Transara_Paths::wp_config();
		/**
		 * Location of wp-config.php, where the WP_CACHE line is added.
		 *
		 * @param string $path File ('' = not found).
		 */
		return (string) apply_filters( 'transara_wp_config_path', $path );
	}

	/**
	 * Add or remove our WP_CACHE line in wp-config.php.
	 *
	 * @param bool $on Add (true) or remove (false).
	 * @return bool Whether wp-config.php is as wanted.
	 */
	public static function set_wp_cache( $on ) {
		$path = self::wp_config_path();
		$fs   = self::fs();
		if ( '' === $path || ! $fs->is_writable( $path ) ) {
			return $on ? ( defined( 'WP_CACHE' ) && WP_CACHE ) : true;
		}
		$code = (string) $fs->get_contents( $path );
		$line = "define( 'WP_CACHE', true ); // Added by Transara";
		if ( $on ) {
			if ( preg_match( '/define\s*\(\s*[\'"]WP_CACHE[\'"]/', $code ) ) {
				return defined( 'WP_CACHE' ) && WP_CACHE;
			}
			// After the opening tag, and after a declare( strict_types=1 ) that must stay the first statement.
			$new = preg_replace( '/^<\?php(\s*declare\s*\([^)]*\)\s*;)?\s*/i', '<?php${1}' . "\n" . $line . "\n", $code, 1 );
			return is_string( $new ) && $new !== $code && self::write_atomic( $path, $new );
		}
		if ( false === strpos( $code, $line ) ) {
			return true;
		}
		return self::write_atomic( $path, str_replace( $line . "\n", '', $code ) );
	}

	/**
	 * Activation.
	 */
	public static function activate() {
		if ( ! class_exists( 'Transara_Settings' ) ) {
			return;
		}
		self::install();
		Transara_Server_Rules::write();
		Transara_Preload::start();
	}

	/**
	 * Deactivation: remove what Transara added.
	 *
	 * @param bool $network_wide Whether Transara is deactivated for the whole network.
	 */
	public static function deactivate( $network_wide = false ) {
		self::$deactivating = true;
		$network_wide       = is_multisite() && $network_wide;
		// Files shared by the whole network stay while Transara is still active on another site.
		$shared = ! self::active_elsewhere( $network_wide );
		if ( $shared ) {
			if ( self::dropin_is_ours() && file_exists( self::dropin_path() ) ) {
				wp_delete_file( self::dropin_path() );
			}
			self::set_wp_cache( false );
			Transara_Server_Rules::remove();
		}
		self::purge_all( $shared );
		$sites = $network_wide ? get_sites(
			array(
				'number' => 0,
				'fields' => 'ids',
			)
		) : array( get_current_blog_id() );
		foreach ( $sites as $site ) {
			if ( $network_wide ) {
				switch_to_blog( (int) $site );
			}
			self::deactivate_site();
			if ( $network_wide ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Deactivation, for one site: its tasks, its state and its uploads rule.
	 */
	private static function deactivate_site() {
		foreach ( self::cron_hooks() as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
		delete_option( 'transara_cache_version' );
		delete_option( 'transara_preload_queue' );
		delete_option( Transara_Server_Rules::FAILED );
		// The rule in the uploads folder that stops PHP from running there.
		if ( class_exists( 'Transara_Hardening' ) && method_exists( 'Transara_Hardening', 'remove_uploads_rules' ) ) {
			Transara_Hardening::remove_uploads_rules();
		}
	}

	/**
	 * Background tasks that were running while Transara was deactivated save WordPress's task list at
	 * the end, with Transara's tasks still in it. Check whether Transara is still active (read fresh
	 * from the database) and remove its tasks if it is not.
	 */
	public static function cron_guard() {
		global $wpdb;
		$plugin = plugin_basename( TRANSARA_FILE );
		$active = maybe_unserialize( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'active_plugins' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Must bypass the cached value from the start of this request.
		if ( in_array( $plugin, (array) $active, true ) ) {
			return;
		}
		if ( is_multisite() ) {
			$network = (array) get_site_option( 'active_sitewide_plugins', array() );
			if ( isset( $network[ $plugin ] ) ) {
				return;
			}
		}
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'cron', 'options' );
		foreach ( self::cron_hooks() as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
	}

	/**
	 * Transara's background tasks.
	 *
	 * @return string[]
	 */
	public static function cron_hooks() {
		return array( 'transara_cache_gc', 'transara_preload_run', 'transara_preload_build', 'transara_monitor_run', 'transara_monitor_daily', 'transara_health_run', 'transara_speed_daily', 'transara_speed_run', 'transara_db_cleanup', 'transara_scan_continue', 'transara_scan_daily', 'transara_google_fonts_copy' );
	}

	/**
	 * Whether pages are being cached.
	 *
	 * @return bool
	 */
	public static function active() {
		return '' === self::problem();
	}

	/**
	 * What stops the cache ('' = nothing).
	 *
	 * @return string
	 */
	public static function problem() {
		if ( ! Transara_Settings::on( 'cache_enabled' ) ) {
			return __( 'The page cache is off.', 'laghavi-transara' );
		}
		if ( ! self::dropin_is_ours() ) {
			return __( 'Another caching plugin is using wp-content/advanced-cache.php. Deactivate it (and delete that file) to use Transara\'s page cache.', 'laghavi-transara' );
		}
		if ( ! file_exists( self::dropin_path() ) ) {
			return __( 'Transara could not write wp-content/advanced-cache.php. Make the wp-content folder writable, then save Transara\'s settings again.', 'laghavi-transara' );
		}
		if ( ! defined( 'WP_CACHE' ) || ! WP_CACHE ) {
			return __( 'Add define( \'WP_CACHE\', true ); near the top of wp-config.php (Transara could not change the file itself).', 'laghavi-transara' );
		}
		return '';
	}

	/**
	 * Show cache problems on Transara and Plugins screens.
	 */
	public static function problem_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! current_user_can( 'manage_options' ) || ( 'plugins' !== $screen->id && false === strpos( $screen->id, 'transara' ) ) || ! Transara_Settings::on( 'cache_enabled' ) ) {
			return;
		}
		$problem = self::problem();
		if ( '' !== $problem ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Transara:', 'laghavi-transara' ) . '</strong> ' . esc_html( $problem ) . '</p></div>';
		}
	}

	/*
	 * Saving pages.
	 */

	/**
	 * Front-end pages: optimise and save the page through WordPress's own template output buffer
	 * (WordPress 6.9+), which WordPress opens and closes itself.
	 */
	public static function start_buffer() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() || is_robots() || is_trackback() || is_embed() ) {
			return;
		}
		add_filter( 'wp_template_enhancement_output_buffer', array( __CLASS__, 'end_buffer' ), 20 );
		// Some plugins (Elementor, for example) turn WordPress's template buffer off; the page cache needs
		// it, so it is turned back on for the pages Transara handles.
		add_filter( 'wp_should_output_buffer_template_for_enhancement', '__return_true', 100 );
	}

	/**
	 * Optimise the page, and save it when it may be cached.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function end_buffer( $html ) {
		if ( strlen( $html ) < 255 || false === stripos( $html, '</html>' ) || ! preg_match( '/<html[\s>]/i', substr( $html, 0, 2000 ) ) ) {
			return $html;
		}
		$optimise = ! is_user_logged_in() || Transara_Settings::on( 'cache_logged_in' );
		if ( $optimise && ! self::skip_optimise() ) {
			/**
			 * Optimise a page (minify, defer, lazy load…).
			 *
			 * @param string $html Page.
			 */
			$html = (string) apply_filters( 'transara_buffer', $html );
		}
		if ( self::may_save() ) {
			self::save_file( TRANSARA_CACHE_FILE, $html );
		}
		return $html;
	}

	/**
	 * Optimisations turned off for this request (?transara=off for logged-in admins, or development mode).
	 *
	 * @return bool
	 */
	private static function skip_optimise() {
		$off = ( isset( $_GET['transara'] ) && 'off' === $_GET['transara'] && current_user_can( 'manage_options' ) ) || self::builder_preview(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only switch for administrators to compare a page.
		/**
		 * Skip all optimisations for this request.
		 *
		 * @param bool $off Skip.
		 */
		return (bool) apply_filters( 'transara_skip_optimise', $off );
	}

	/**
	 * A page builder is showing the page inside its editor (Elementor, Beaver Builder, Divi, Bricks, Oxygen,
	 * Brizy, WPBakery, Thrive, Breakdance, Visual Composer). Never optimise or cache those: the editor needs the
	 * page exactly as WordPress makes it.
	 *
	 * @return bool
	 */
	public static function builder_preview() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only checks whether these keys are present.
		foreach ( array( 'elementor-preview', 'elementor_library', 'fl_builder', 'et_fb', 'bricks', 'ct_builder', 'oxygen_iframe', 'brizy-edit-iframe', 'vc_editable', 'vcv-editable', 'tve', 'breakdance_iframe', 'preview_id' ) as $key ) {
			if ( isset( $_GET[ $key ] ) ) {
				return true;
			}
		}
		// phpcs:enable
		return false;
	}

	/**
	 * Whether this page may be saved.
	 *
	 * @return bool
	 */
	private static function may_save() {
		if ( ! defined( 'TRANSARA_CACHE_FILE' ) || ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) || 200 !== http_response_code() ) {
			return false;
		}
		// The address had a tracking parameter (utm_source…): plugins may have put its value in the page.
		if ( defined( 'TRANSARA_CACHE_IGNORED' ) && TRANSARA_CACHE_IGNORED ) {
			return false;
		}
		if ( is_404() || is_search() || is_preview() || is_customize_preview() || self::builder_preview() || ( is_singular() && post_password_required() ) ) {
			return false;
		}
		// A logged-in user's page is only saved as their own copy, named from Transara's cookie.
		if ( is_user_logged_in() && ( ! Transara_Settings::on( 'cache_logged_in' ) || empty( $_COOKIE[ transara_cache_session_cookie() ] ) ) ) {
			return false;
		}
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			return false;
		}
		foreach ( headers_list() as $header ) {
			if ( 0 === stripos( $header, 'Set-Cookie:' ) && false === stripos( $header, 'wordpress_test_cookie' ) ) {
				return false; // The page sets a personal cookie.
			}
			if ( 0 === stripos( $header, 'Content-Type:' ) && false === stripos( $header, 'text/html' ) ) {
				return false;
			}
			// A plugin marked the page as personal or not to be stored. (WordPress itself sends this to
			// every logged-in user; their pages are saved as separate copies for each user.)
			if ( 0 === stripos( $header, 'Cache-Control:' ) && preg_match( '/no-store|private/i', $header ) && ! is_user_logged_in() ) {
				return false;
			}
		}
		/**
		 * Whether this page may be cached.
		 *
		 * @param bool $save Save.
		 */
		return (bool) apply_filters( 'transara_may_cache', true );
	}

	/**
	 * Write a cached page (and its gzip copy) atomically.
	 *
	 * @param string $base Path without extension.
	 * @param string $html HTML.
	 */
	private static function save_file( $base, $html ) {
		$fs   = self::fs();
		$root = untrailingslashit( wp_normalize_path( self::dir() ) );
		$base = wp_normalize_path( $base );
		if ( 0 !== strpos( $base, $root . '/' ) ) {
			return;
		}
		// Path parts are compared, so "." or ".." can never lead out of the folder of one of the site's hosts.
		$parts = explode( '/', substr( $base, strlen( $root ) + 1 ) );
		if ( count( $parts ) < 2 || array_intersect( $parts, array( '', '.', '..' ) ) || ! in_array( $parts[0], self::hosts(), true ) ) {
			return;
		}
		if ( ! self::make_dirs( $root, array_slice( $parts, 0, -1 ) ) ) {
			return;
		}
		$html .= "\n<!-- " . sprintf( 'Cached by Transara on %s', gmdate( 'Y-m-d H:i:s' ) . ' UTC' ) . ' -->';
		$tmp   = $base . '.' . wp_generate_password( 6, false ) . '.tmp';
		// Headers of other plugins that cached pages must send too.
		$headers = self::headers_to_save();
		if ( $headers ) {
			if ( $fs->put_contents( $tmp, (string) wp_json_encode( $headers ) ) ) {
				self::replace_file( $tmp, $base . '.json' );
			}
		} elseif ( $fs->exists( $base . '.json' ) ) {
			$fs->delete( $base . '.json' );
		}
		if ( $fs->put_contents( $tmp, $html ) ) {
			self::replace_file( $tmp, $base . '.html' );
		}
		if ( function_exists( 'gzencode' ) ) {
			$gz = gzencode( $html, 6 );
			if ( false !== $gz && $fs->put_contents( $tmp, $gz ) ) {
				self::replace_file( $tmp, $base . '.html.gz' );
			}
		}
	}

	/**
	 * The response headers to send again with a cached page (see SAVED_HEADERS), except the ones
	 * Transara itself sends with every cached page.
	 *
	 * @return string[]
	 */
	private static function headers_to_save() {
		$config = self::config();
		$own    = array_map( 'strtolower', array_map( 'trim', isset( $config['headers'] ) ? (array) $config['headers'] : array() ) );
		$out    = array();
		foreach ( headers_list() as $header ) {
			$name = strtolower( trim( (string) strstr( $header, ':', true ) ) );
			if ( in_array( $name, self::SAVED_HEADERS, true ) && ! in_array( strtolower( trim( $header ) ), $own, true ) ) {
				$out[] = $header;
			}
		}
		return $out;
	}

	/*
	 * Clearing.
	 */

	/**
	 * Clear every cached page (the minified files in min/ and the used CSS in ucss/ are kept: pages
	 * still held by browsers, proxies and CDNs link to them).
	 *
	 * @param bool $network Clear the pages of every site of a network, not only of this site.
	 */
	public static function purge_all( $network = false ) {
		$fs   = self::fs();
		$dir  = untrailingslashit( self::dir() );
		$keep = array( 'min', 'ucss' );
		if ( $fs->is_dir( $dir ) ) {
			if ( $network || ! is_multisite() ) {
				$folders = (array) glob( $dir . '/*', GLOB_ONLYDIR );
			} else {
				// One site of a network: its host folder, or on a network of sub-folders its own folder below it.
				$folders = array();
				$path    = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
				$own     = wp_parse_url( home_url() );
				$own     = empty( $own['host'] ) ? '' : transara_cache_host( $own['host'] . ( isset( $own['port'] ) ? ':' . $own['port'] : '' ) );
				foreach ( '' === $own ? array() : array( $own, 0 === strpos( $own, 'www.' ) ? substr( $own, 4 ) : 'www.' . $own ) as $host ) {
					$folders[] = self::url_dir( 'http://' . $host . $path );
				}
			}
			foreach ( $folders as $folder ) {
				if ( is_string( $folder ) && '' !== $folder && untrailingslashit( $folder ) !== $dir && ! in_array( basename( $folder ), $keep, true ) && $fs->is_dir( $folder ) ) {
					$fs->delete( $folder, true );
				}
			}
		}
		delete_transient( 'transara_cache_stats' );
		/**
		 * The whole cache was cleared.
		 */
		do_action( 'transara_purged_all' );
	}

	/**
	 * Clear everything after a site-wide change, and preload again.
	 */
	public static function purge_all_quietly() {
		if ( self::$deactivating ) {
			// Transara itself is being switched off: deactivate() already cleared everything.
			return;
		}
		self::purge_all();
		if ( class_exists( 'Transara_Preload' ) ) {
			Transara_Preload::start();
		}
	}

	/**
	 * Folder of a URL's cached files.
	 *
	 * @param string $url URL.
	 * @return string '' when not in the cache folder.
	 */
	public static function url_dir( $url ) {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) ) {
			return '';
		}
		$file = transara_cache_request_file(
			array_merge(
				self::config(),
				array(
					'enabled'    => true,
					'reject_uri' => array(),
					'mobile'     => false,
				)
			),
			array(
				'host'    => $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ),
				'uri'     => isset( $parts['path'] ) ? $parts['path'] : '/',
				'https'   => false,
				'method'  => 'GET',
				'cookies' => array(),
				'ua'      => '',
			)
		);
		return '' === $file ? '' : dirname( $file );
	}

	/**
	 * Clear one page (all its versions: phone, https, query strings, logged-in), not the pages below it.
	 *
	 * @param string $url URL.
	 */
	public static function purge_url( $url ) {
		$dir = self::url_dir( $url );
		if ( '' === $dir || ! is_dir( $dir ) ) {
			return;
		}
		foreach ( (array) glob( $dir . '/index*' ) as $file ) {
			if ( 'index.php' !== basename( $file ) ) {
				wp_delete_file( $file );
			}
		}
		self::$cleared[] = $url;
		/**
		 * One page was cleared.
		 *
		 * @param string $url URL.
		 */
		do_action( 'transara_purged_url', $url );
	}

	/**
	 * Clear a URL and every page below it (pagination of archives).
	 *
	 * @param string $url URL.
	 */
	public static function purge_tree( $url ) {
		$dir = self::url_dir( $url );
		if ( '' !== $dir && is_dir( $dir ) && untrailingslashit( $dir ) !== untrailingslashit( self::dir() ) && false === strpos( wp_parse_url( $url, PHP_URL_PATH ) . '', '..' ) ) {
			if ( wp_parse_url( $url, PHP_URL_PATH ) && '/' !== wp_parse_url( $url, PHP_URL_PATH ) ) {
				self::fs()->delete( $dir, true );
				self::$cleared[] = $url;
				return;
			}
		}
		self::purge_url( $url );
	}

	/**
	 * Clear a post and the pages that list it.
	 *
	 * @param int|WP_Post $post Post.
	 */
	public static function purge_post( $post ) {
		$post = get_post( $post );
		if ( ! $post || 'revision' === $post->post_type || 'nav_menu_item' === $post->post_type ) {
			return;
		}
		$type = get_post_type_object( $post->post_type );
		if ( ! $type || ! $type->public ) {
			return;
		}
		$link = get_permalink( $post );
		if ( $link ) {
			self::purge_url( $link );
		}
		self::purge_url( home_url( '/' ) );
		$posts_page = (int) get_option( 'page_for_posts' );
		if ( $posts_page ) {
			self::purge_tree( get_permalink( $posts_page ) );
		}
		$archive = get_post_type_archive_link( $post->post_type );
		if ( $archive ) {
			self::purge_tree( $archive );
		}
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
			if ( ! $tax->public ) {
				continue;
			}
			foreach ( (array) wp_get_post_terms( $post->ID, $tax->name ) as $term ) {
				if ( $term instanceof WP_Term ) {
					$url = get_term_link( $term );
					if ( is_string( $url ) ) {
						self::purge_tree( $url );
					}
				}
			}
		}
		if ( post_type_supports( $post->post_type, 'author' ) ) {
			self::purge_tree( get_author_posts_url( (int) $post->post_author ) );
		}
		if ( $post->post_parent ) {
			self::purge_url( get_permalink( $post->post_parent ) );
		}
		foreach ( Transara_Settings::lines( 'cache_always_purge' ) as $url ) {
			self::purge_url( $url );
		}
		delete_transient( 'transara_cache_stats' );
		/**
		 * A post's pages were cleared.
		 *
		 * @param WP_Post $post Post.
		 */
		do_action( 'transara_purged_post', $post );
	}

	/**
	 * Publish, unpublish.
	 *
	 * @param string  $new  New status.
	 * @param string  $old  Old status.
	 * @param WP_Post $post Post.
	 */
	public static function on_post_status( $new, $old, $post ) {
		if ( 'publish' === $old && 'publish' !== $new ) {
			self::purge_post( $post );
		}
	}

	/**
	 * Saving a published post.
	 *
	 * @param int     $id   Post ID.
	 * @param WP_Post $post Post.
	 */
	public static function on_save_post( $id, $post ) {
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || 'publish' !== $post->post_status ) {
			return;
		}
		self::purge_post( $post );
	}

	/**
	 * Comment added, edited or about to be deleted: only approved comments are on the cached pages,
	 * so spam and comments waiting for moderation clear nothing.
	 *
	 * @param int $comment_id Comment.
	 */
	public static function on_comment( $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( $comment && '1' === (string) $comment->comment_approved ) {
			self::purge_post( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * A comment was approved, or an approved comment was unapproved, marked as spam or trashed.
	 * (Deleting is handled before the delete, by on_comment().)
	 *
	 * @param string     $new     New status.
	 * @param string     $old     Old status.
	 * @param WP_Comment $comment Comment.
	 */
	public static function on_comment_status( $new, $old, $comment ) {
		if ( 'delete' !== $new && $new !== $old && in_array( 'approved', array( $new, $old ), true ) && is_object( $comment ) ) {
			self::purge_post( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * Category, tag or other term changed.
	 *
	 * @param int    $term_id  Term.
	 * @param int    $tt_id    Term taxonomy.
	 * @param string $taxonomy Taxonomy.
	 */
	public static function on_term( $term_id, $tt_id, $taxonomy ) {
		unset( $tt_id );
		$url = get_term_link( (int) $term_id, $taxonomy );
		if ( is_string( $url ) ) {
			self::purge_tree( $url );
		}
		self::purge_url( home_url( '/' ) );
	}

	/**
	 * Stock changed.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function on_product( $product ) {
		if ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
			$id = method_exists( $product, 'get_parent_id' ) && $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			self::purge_post( $id );
		}
	}

	/**
	 * Preload the pages cleared during this request.
	 */
	public static function preload_cleared() {
		if ( self::$cleared && class_exists( 'Transara_Preload' ) ) {
			Transara_Preload::add( array_unique( self::$cleared ) );
		}
	}

	/**
	 * Admin action: clear all.
	 */
	public static function handle_purge_all() {
		check_admin_referer( 'transara_purge_all' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-transara' ), 403 );
		}
		self::purge_all();
		Transara_Preload::start();
		Transara_Admin::flash( __( 'The cache was cleared. Pages are cached again as visitors open them, and the preload refills it in the background.', 'laghavi-transara' ) );
		Transara_Admin::back();
	}

	/**
	 * Admin action: clear one page.
	 */
	public static function handle_purge_url() {
		check_admin_referer( 'transara_purge_url' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-transara' ), 403 );
		}
		$url = isset( $_GET['url'] ) ? esc_url_raw( rawurldecode( sanitize_text_field( wp_unslash( $_GET['url'] ) ) ) ) : '';
		if ( '' !== $url && wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			self::purge_url( $url );
			wp_safe_redirect( $url );
			exit;
		}
		Transara_Admin::back();
	}

	/*
	 * Cleanup and numbers.
	 */

	/**
	 * Delete expired files.
	 */
	public static function garbage_collect() {
		$life = self::lifespan();
		$dir  = self::dir();
		if ( $life <= 0 || ! is_dir( $dir ) ) {
			return;
		}
		$limit = time() - $life;
		$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			if ( $file->isFile() && 0 === strpos( $file->getFilename(), 'index' ) && 'index.php' !== $file->getFilename() && $file->getMTime() < $limit ) {
				wp_delete_file( $file->getPathname() );
			}
		}
		delete_transient( 'transara_cache_stats' );
	}

	/**
	 * Number and size of cached pages.
	 *
	 * @return array files, bytes.
	 */
	public static function stats() {
		$stats = get_transient( 'transara_cache_stats' );
		if ( is_array( $stats ) ) {
			return $stats;
		}
		$stats = array(
			'files' => 0,
			'bytes' => 0,
		);
		$dir   = self::dir();
		if ( is_dir( $dir ) ) {
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
			foreach ( $it as $file ) {
				if ( $file->isFile() ) {
					$stats['bytes'] += $file->getSize();
					if ( '.html' === substr( $file->getFilename(), -5 ) ) {
						++$stats['files'];
					}
				}
			}
		}
		set_transient( 'transara_cache_stats', $stats, 5 * MINUTE_IN_SECONDS );
		return $stats;
	}
}
