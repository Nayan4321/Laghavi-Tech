<?php
/**
 * Script manager: turn off the CSS and JavaScript files of plugins and themes on pages that don't need
 * them. Administrators see which files a page loads (admin bar › Transara › Scripts on this page) and set
 * a rule per file. Rules can be tried first in test mode, where only an administrator with ?trp_test=1
 * in the address sees the result.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Script manager.
 */
class TRP_Scripts {

	const OPTION = 'trp_scripts';
	const SEEN   = 'trp_scripts_seen';
	const PAGE   = 'transara-scripts';
	const MAX    = 400;

	/**
	 * Files turned off on this request: key => true.
	 *
	 * @var array
	 */
	private static $removed = array();

	/**
	 * Files kept on this request although a rule turns them off: key => reason.
	 *
	 * @var array
	 */
	private static $kept = array();

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_post_trp_scripts_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_trp_scripts_mode', array( __CLASS__, 'handle_mode' ) );
		add_action( 'admin_post_trp_scripts_forget', array( __CLASS__, 'handle_forget' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 91 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'apply' ), 9999 );
		add_action( 'wp_print_scripts', array( __CLASS__, 'apply' ), 1 );
		add_action( 'wp_print_styles', array( __CLASS__, 'apply' ), 1 );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'apply' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'panel_style' ) );
		add_action( 'wp_footer', array( __CLASS__, 'record' ), 99999 );
	}

	/**
	 * Remove the module's data.
	 */
	public static function uninstall() {
		delete_option( self::OPTION );
		delete_option( self::SEEN );
	}

	/*
	 * Settings.
	 */

	/**
	 * Saved settings.
	 *
	 * @return array{live:int,rules:array}
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return array(
			'live'  => empty( $s['live'] ) ? 0 : 1,
			'rules' => isset( $s['rules'] ) && is_array( $s['rules'] ) ? $s['rules'] : array(),
		);
	}

	/**
	 * Files that are never turned off.
	 *
	 * @return string[]
	 */
	public static function protected_handles() {
		/**
		 * Script and style handles the script manager never turns off.
		 *
		 * @param string[] $handles Handles.
		 */
		return (array) apply_filters( 'trp_scripts_protected', array( 'jquery', 'jquery-core', 'jquery-migrate', 'admin-bar', 'wp-polyfill', 'trp-scripts-panel' ) );
	}

	/**
	 * Whether the current visitor is an administrator who may use the panel and test mode.
	 *
	 * @return bool
	 */
	private static function is_manager() {
		return is_user_logged_in() && current_user_can( Transara_Admin::cap() );
	}

	/**
	 * Whether the list on this page was asked for.
	 *
	 * @return bool
	 */
	private static function capturing() {
		return ! is_admin() && isset( $_GET['trp_scripts'] ) && self::is_manager(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view for administrators.
	}

	/**
	 * Whether rules apply on this request.
	 *
	 * @return bool
	 */
	private static function rules_apply() {
		if ( is_admin() || wp_doing_ajax() || is_customize_preview() ) {
			return false;
		}
		$s = self::settings();
		if ( ! $s['rules'] ) {
			return false;
		}
		if ( $s['live'] ) {
			return true;
		}
		return isset( $_GET['trp_test'] ) && self::is_manager(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview for administrators.
	}

	/*
	 * Applying the rules.
	 */

	/**
	 * Whether the current page matches one of the places of a rule.
	 *
	 * @param string[] $where Places: home, archives, search, a post ID, type:post_type or part of the address.
	 * @return bool
	 */
	public static function page_matches( $where ) {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		foreach ( $where as $place ) {
			$place = trim( (string) $place );
			if ( '' === $place ) {
				continue;
			}
			$lower = strtolower( $place );
			if ( 'home' === $lower ) {
				if ( is_front_page() || is_home() ) {
					return true;
				}
			} elseif ( 'archives' === $lower ) {
				if ( is_archive() ) {
					return true;
				}
			} elseif ( 'search' === $lower ) {
				if ( is_search() ) {
					return true;
				}
			} elseif ( ctype_digit( $place ) ) {
				if ( is_singular() && (int) get_queried_object_id() === (int) $place ) {
					return true;
				}
			} elseif ( 0 === strpos( $lower, 'type:' ) ) {
				$type = sanitize_key( substr( $place, 5 ) );
				if ( '' !== $type && ( is_singular( $type ) || is_post_type_archive( $type ) ) ) {
					return true;
				}
			} elseif ( false !== stripos( $uri, $place ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a rule turns its file off on this page.
	 *
	 * @param array $rule Rule: mode (off, except, only) and where.
	 * @return bool
	 */
	public static function rule_removes( $rule ) {
		$where = isset( $rule['where'] ) && is_array( $rule['where'] ) ? $rule['where'] : array();
		switch ( isset( $rule['mode'] ) ? $rule['mode'] : '' ) {
			case 'off':
				return true;
			case 'except':
				return ! self::page_matches( $where );
			case 'only':
				return self::page_matches( $where );
		}
		return false;
	}

	/**
	 * Every handle the given handles need, recursively.
	 *
	 * @param WP_Dependencies $deps    Scripts or styles.
	 * @param string[]        $handles Handles.
	 * @return array handle => the handle that needs it.
	 */
	private static function needed( $deps, $handles ) {
		$need  = array();
		$stack = array();
		foreach ( $handles as $h ) {
			$stack[] = array( $h, $h );
		}
		while ( $stack ) {
			list( $h, $by ) = array_pop( $stack );
			if ( empty( $deps->registered[ $h ] ) ) {
				continue;
			}
			foreach ( (array) $deps->registered[ $h ]->deps as $d ) {
				if ( ! isset( $need[ $d ] ) ) {
					$need[ $d ] = $by;
					$stack[]    = array( $d, $by );
				}
			}
		}
		return $need;
	}

	/**
	 * Turn off files by the rules (runs late on wp_enqueue_scripts and again just before printing).
	 */
	public static function apply() {
		if ( ! self::rules_apply() ) {
			return;
		}
		$rules = self::settings()['rules'];
		foreach ( array(
			'js'  => wp_scripts(),
			'css' => wp_styles(),
		) as $type => $deps ) {
			$queue  = (array) $deps->queue;
			$remove = array();
			foreach ( $queue as $h ) {
				$key = $type . ':' . $h;
				if ( isset( $rules[ $key ] ) && ! in_array( $h, self::protected_handles(), true ) && self::rule_removes( $rules[ $key ] ) ) {
					$remove[] = $h;
				}
			}
			if ( ! $remove ) {
				continue;
			}
			// Files that stay need their dependencies: those are kept.
			$need = self::needed( $deps, array_diff( $queue, $remove ) );
			foreach ( $remove as $h ) {
				$key = $type . ':' . $h;
				if ( isset( $need[ $h ] ) ) {
					/* translators: %s: handle of the file that needs it. */
					self::$kept[ $key ] = sprintf( __( 'Kept: %s needs it.', 'transara-pro' ), $need[ $h ] );
					continue;
				}
				if ( 'js' === $type ) {
					wp_dequeue_script( $h );
				} else {
					wp_dequeue_style( $h );
				}
				self::$removed[ $key ] = true;
			}
		}
	}

	/*
	 * Seeing what a page loads.
	 */

	/**
	 * Admin bar link under Transara.
	 *
	 * @param WP_Admin_Bar $bar Bar.
	 */
	public static function admin_bar( $bar ) {
		if ( is_admin() || ! self::is_manager() ) {
			return;
		}
		$url = home_url( add_query_arg( array() ) );
		$bar->add_node(
			array(
				'parent' => 'transara',
				'id'     => 'trp-scripts',
				'title'  => esc_html__( 'Scripts on this page', 'transara-pro' ),
				'href'   => esc_url_raw( add_query_arg( 'trp_scripts', '1', remove_query_arg( 'trp_scripts', $url ) ) ),
			)
		);
	}

	/**
	 * Installed plugins: folder => name.
	 *
	 * @return array
	 */
	private static function plugin_names() {
		static $plugins = null;
		if ( null === $plugins ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugins = array();
			foreach ( get_plugins() as $file => $data ) {
				$plugins[ dirname( $file ) ] = $data['Name'];
			}
		}
		return $plugins;
	}

	/**
	 * Where a file comes from, worked out from its address.
	 *
	 * @param string $src Address.
	 * @return string
	 */
	public static function source( $src ) {
		static $themes = array();
		if ( '' === $src ) {
			return __( 'WordPress (inline or group)', 'transara-pro' );
		}
		$path = (string) wp_parse_url( $src, PHP_URL_PATH );
		$host = (string) wp_parse_url( $src, PHP_URL_HOST );
		if ( '' !== $host && strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return $host;
		}
		$plug = (string) wp_parse_url( plugins_url(), PHP_URL_PATH );
		$them = (string) wp_parse_url( get_theme_root_uri(), PHP_URL_PATH );
		$mu   = (string) wp_parse_url( WPMU_PLUGIN_URL, PHP_URL_PATH );
		if ( '' !== $plug && 0 === strpos( $path, trailingslashit( $plug ) ) ) {
			$slug    = strtok( substr( $path, strlen( trailingslashit( $plug ) ) ), '/' );
			$plugins = self::plugin_names();
			/* translators: %s: plugin name. */
			return sprintf( __( 'Plugin: %s', 'transara-pro' ), isset( $plugins[ $slug ] ) ? $plugins[ $slug ] : $slug );
		}
		if ( '' !== $them && 0 === strpos( $path, trailingslashit( $them ) ) ) {
			$slug = strtok( substr( $path, strlen( trailingslashit( $them ) ) ), '/' );
			if ( ! isset( $themes[ $slug ] ) ) {
				$theme           = wp_get_theme( $slug );
				$themes[ $slug ] = $theme->exists() ? $theme->get( 'Name' ) : $slug;
			}
			/* translators: %s: theme name. */
			return sprintf( __( 'Theme: %s', 'transara-pro' ), $themes[ $slug ] );
		}
		$upl = (string) wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_PATH );
		if ( '' !== $upl && 0 === strpos( $path, trailingslashit( $upl ) ) ) {
			$slug = strtok( substr( $path, strlen( trailingslashit( $upl ) ) ), '/' );
			foreach ( self::plugin_names() as $dir => $name ) {
				if ( 0 === strcasecmp( $dir, (string) $slug ) ) {
					/* translators: %s: plugin name. */
					return sprintf( __( 'Plugin: %s', 'transara-pro' ), $name );
				}
			}
			return __( 'Uploads folder', 'transara-pro' );
		}
		if ( '' !== $mu && 0 === strpos( $path, trailingslashit( $mu ) ) ) {
			return __( 'Must-use plugin', 'transara-pro' );
		}
		if ( false !== strpos( $path, '/' . WPINC . '/' ) || false !== strpos( $path, '/wp-admin/' ) ) {
			return __( 'WordPress', 'transara-pro' );
		}
		return __( 'Other', 'transara-pro' );
	}

	/**
	 * File on disk for an address of this site (plugins may be symbolic links, so no realpath check).
	 *
	 * @param string $src Address.
	 * @return string
	 */
	private static function local_file( $src ) {
		$host = (string) wp_parse_url( $src, PHP_URL_HOST );
		$path = rawurldecode( (string) wp_parse_url( $src, PHP_URL_PATH ) );
		if ( ( '' !== $host && strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) || false !== strpos( $path, '..' ) ) {
			return '';
		}
		$roots = array(
			(string) wp_parse_url( plugins_url(), PHP_URL_PATH ) => WP_PLUGIN_DIR,
			(string) wp_parse_url( content_url(), PHP_URL_PATH ) => WP_CONTENT_DIR,
			(string) wp_parse_url( includes_url(), PHP_URL_PATH ) => ABSPATH . WPINC,
			(string) wp_parse_url( site_url( '/' ), PHP_URL_PATH ) => ABSPATH,
		);
		foreach ( $roots as $prefix => $dir ) {
			$prefix = trailingslashit( $prefix );
			if ( 0 === strpos( $path, $prefix ) ) {
				$file = trailingslashit( $dir ) . substr( $path, strlen( $prefix ) );
				return preg_match( '/\.(js|css)$/i', $file ) && is_file( $file ) ? $file : '';
			}
		}
		return '';
	}

	/**
	 * Details of one registered file.
	 *
	 * @param WP_Dependencies $deps   Scripts or styles.
	 * @param string          $type   js or css.
	 * @param string          $handle Handle.
	 * @return array
	 */
	private static function details( $deps, $type, $handle ) {
		$src = empty( $deps->registered[ $handle ] ) || ! is_string( $deps->registered[ $handle ]->src ) ? '' : $deps->registered[ $handle ]->src;
		if ( '' !== $src && ! preg_match( '#^(https?:)?//#i', $src ) ) {
			$src = $deps->base_url . $src;
		}
		$file = '' !== $src ? self::local_file( $src ) : '';
		return array(
			'type'   => $type,
			'handle' => $handle,
			'src'    => esc_url_raw( $src ),
			'source' => self::source( $src ),
			'size'   => '' !== $file ? (int) filesize( $file ) : 0,
			'seen'   => time(),
		);
	}

	/**
	 * Files this page loaded (and the ones the rules turned off).
	 *
	 * @return array key => details, plus 'status'.
	 */
	private static function current_files() {
		$out = array();
		foreach ( array(
			'js'  => wp_scripts(),
			'css' => wp_styles(),
		) as $type => $deps ) {
			$handles = array_unique( array_merge( (array) $deps->done, (array) $deps->queue ) );
			foreach ( self::$removed as $key => $unused ) {
				if ( 0 === strpos( $key, $type . ':' ) ) {
					$handles[] = substr( $key, strlen( $type ) + 1 );
				}
			}
			foreach ( array_unique( $handles ) as $h ) {
				if ( 'trp-scripts-panel' === $h ) {
					continue;
				}
				$key           = $type . ':' . $h;
				$row           = self::details( $deps, $type, $h );
				$row['status'] = isset( self::$removed[ $key ] ) ? 'off' : 'on';
				$out[ $key ]   = $row;
			}
		}
		return $out;
	}

	/**
	 * Remember the files administrators' visits load, and show the panel when asked.
	 */
	public static function record() {
		if ( is_admin() || ! self::is_manager() ) {
			return;
		}
		$files = self::current_files();
		$seen  = get_option( self::SEEN, array() );
		$seen  = is_array( $seen ) ? $seen : array();
		$dirty = false;
		foreach ( $files as $key => $row ) {
			unset( $row['status'] );
			// Write only when something is new or changed (or not refreshed for a day).
			if ( ! isset( $seen[ $key ] ) || $seen[ $key ]['src'] !== $row['src'] || $seen[ $key ]['size'] !== $row['size'] || $seen[ $key ]['seen'] < time() - DAY_IN_SECONDS ) {
				$seen[ $key ] = $row;
				$dirty        = true;
			}
		}
		if ( $dirty ) {
			if ( count( $seen ) > self::MAX ) {
				uasort(
					$seen,
					static function ( $a, $b ) {
						return $b['seen'] - $a['seen'];
					}
				);
				$seen = array_slice( $seen, 0, self::MAX, true );
			}
			update_option( self::SEEN, $seen, false );
		}
		if ( self::capturing() ) {
			self::panel( $files );
		}
	}

	/**
	 * Style of the panel.
	 */
	public static function panel_style() {
		if ( ! self::capturing() ) {
			return;
		}
		wp_register_style( 'trp-scripts-panel', false, array(), TRP_VERSION );
		wp_enqueue_style( 'trp-scripts-panel' );
		wp_add_inline_style(
			'trp-scripts-panel',
			'#trp-scripts-panel{position:fixed;right:16px;bottom:16px;z-index:999999;width:min(760px,calc(100vw - 32px));max-height:70vh;overflow:auto;background:#fff;color:#1d2327;border:1px solid #c3c4c7;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.25);font:13px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;padding:14px 16px}'
			. '#trp-scripts-panel h2{font-size:16px;margin:0 0 8px;color:#1d2327}#trp-scripts-panel table{width:100%;border-collapse:collapse}#trp-scripts-panel th,#trp-scripts-panel td{text-align:left;padding:4px 6px;border-bottom:1px solid #eee;vertical-align:top;font-size:12px;color:#1d2327}'
			. '#trp-scripts-panel code{font-size:12px;background:#f0f0f1;padding:0 3px}#trp-scripts-panel .trp-off{color:#b91c1c;font-weight:600}#trp-scripts-panel .trp-kept{color:#b45309}#trp-scripts-panel a{color:#2271b1}#trp-scripts-panel .trp-close{float:right}'
		);
	}

	/**
	 * The panel listing this page's files.
	 *
	 * @param array $files Files.
	 */
	private static function panel( $files ) {
		$rules = self::settings()['rules'];
		$total = 0;
		uasort(
			$files,
			static function ( $a, $b ) {
				return strcmp( $a['source'] . $a['type'] . $a['handle'], $b['source'] . $b['type'] . $b['handle'] );
			}
		);
		echo '<div id="trp-scripts-panel" role="dialog" aria-label="' . esc_attr__( 'Scripts on this page', 'transara-pro' ) . '">';
		echo '<a class="trp-close" href="' . esc_url( remove_query_arg( array( 'trp_scripts' ) ) ) . '">' . esc_html__( 'Close', 'transara-pro' ) . '</a>';
		echo '<h2>' . esc_html__( 'Scripts on this page', 'transara-pro' ) . '</h2>';
		if ( ! self::settings()['live'] && self::settings()['rules'] ) {
			echo '<p>' . esc_html__( 'Your rules are in test mode: visitors still get every file.', 'transara-pro' ) . ' <a href="' . esc_url( add_query_arg( 'trp_test', '1' ) ) . '">' . esc_html__( 'See this page with the rules', 'transara-pro' ) . '</a></p>';
		}
		echo '<table><thead><tr><th>' . esc_html__( 'File', 'transara-pro' ) . '</th><th>' . esc_html__( 'From', 'transara-pro' ) . '</th><th>' . esc_html__( 'Size', 'transara-pro' ) . '</th><th>' . esc_html__( 'Status', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $files as $key => $row ) {
			$total += 'on' === $row['status'] ? $row['size'] : 0;
			if ( 'off' === $row['status'] ) {
				$status = '<span class="trp-off">' . esc_html__( 'Turned off by your rule', 'transara-pro' ) . '</span>';
			} elseif ( isset( self::$kept[ $key ] ) ) {
				$status = '<span class="trp-kept">' . esc_html( self::$kept[ $key ] ) . '</span>';
			} elseif ( isset( $rules[ $key ] ) ) {
				$status = esc_html__( 'Loaded (a rule exists)', 'transara-pro' );
			} else {
				$status = esc_html__( 'Loaded', 'transara-pro' );
			}
			echo '<tr><td>' . esc_html( strtoupper( $row['type'] ) ) . ' <code>' . esc_html( $row['handle'] ) . '</code>' . ( '' !== $row['src'] ? '<br><span title="' . esc_attr( $row['src'] ) . '">' . esc_html( wp_basename( strtok( $row['src'], '?' ) ) ) . '</span>' : '' ) . '</td><td>' . esc_html( $row['source'] ) . '</td><td>' . esc_html( $row['size'] ? size_format( $row['size'], 1 ) : '–' ) . '</td><td>' . $status . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $status is built from escaped parts above.
		}
		echo '</tbody></table>';
		/* translators: %s: total size. */
		echo '<p>' . esc_html( sprintf( __( 'Files from this site loaded on this page: %s.', 'transara-pro' ), size_format( $total, 1 ) ) ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Set rules', 'transara-pro' ) . '</a></p>';
		echo '</div>';
	}

	/*
	 * Admin screen.
	 */

	/**
	 * Add the screen.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function pages( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Scripts', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/**
	 * Stop people who may not manage Transara.
	 */
	private static function check() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
	}

	/**
	 * Clean the places of a rule.
	 *
	 * @param string $raw Text, one place per line.
	 * @return string[]
	 */
	private static function clean_where( $raw ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' !== $line ) {
				$out[] = substr( $line, 0, 200 );
			}
		}
		return array_values( array_unique( array_slice( $out, 0, 50 ) ) );
	}

	/**
	 * Save the rules.
	 */
	public static function save() {
		self::check();
		check_admin_referer( 'trp_scripts_save' );
		$in    = isset( $_POST['trp_rules'] ) && is_array( $_POST['trp_rules'] ) ? wp_unslash( $_POST['trp_rules'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cleaned below.
		$s     = self::settings();
		$rules = array();
		$warn  = false;
		foreach ( $in as $key => $rule ) {
			$key = sanitize_text_field( (string) $key );
			if ( ! preg_match( '/^(js|css):([A-Za-z0-9_.\-\/]+)$/', $key, $k ) || ! is_array( $rule ) ) {
				continue;
			}
			$mode  = isset( $rule['mode'] ) ? sanitize_key( $rule['mode'] ) : '';
			$where = self::clean_where( isset( $rule['where'] ) ? $rule['where'] : '' );
			if ( ! in_array( $mode, array( 'off', 'except', 'only' ), true ) || in_array( $k[2], self::protected_handles(), true ) ) {
				continue;
			}
			if ( 'only' === $mode && ! $where ) {
				$warn = true;
				continue;
			}
			$rules[ $key ] = array(
				'mode'  => $mode,
				'where' => $where,
			);
		}
		$s['rules'] = $rules;
		update_option( self::OPTION, $s, false );
		Transara_Cache::purge_all();
		if ( $warn ) {
			Transara_Admin::flash( __( 'Rules set to "Off only on these pages" without any pages were left out.', 'transara-pro' ), 'warning' );
		}
		Transara_Admin::flash( $s['live'] ? __( 'Rules saved and live. The page cache was cleared.', 'transara-pro' ) : __( 'Rules saved in test mode. Visitors still get every file until you switch the rules live.', 'transara-pro' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Switch between test mode and live.
	 */
	public static function handle_mode() {
		self::check();
		check_admin_referer( 'trp_scripts_mode' );
		$s         = self::settings();
		$s['live'] = isset( $_GET['live'] ) && '1' === sanitize_key( wp_unslash( $_GET['live'] ) ) ? 1 : 0;
		update_option( self::OPTION, $s, false );
		Transara_Cache::purge_all();
		Transara_Admin::flash( $s['live'] ? __( 'Your rules are live for every visitor. The page cache was cleared.', 'transara-pro' ) : __( 'Back in test mode: visitors get every file again.', 'transara-pro' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Forget the list of seen files (rules stay).
	 */
	public static function handle_forget() {
		self::check();
		check_admin_referer( 'trp_scripts_forget' );
		delete_option( self::SEEN );
		Transara_Admin::flash( __( 'The list was cleared. Visit your pages again to fill it.', 'transara-pro' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Screen.
	 */
	public static function page() {
		Transara_Admin::header( self::PAGE );
		$s     = self::settings();
		$seen  = get_option( self::SEEN, array() );
		$seen  = is_array( $seen ) ? $seen : array();
		$rules = $s['rules'];
		// Rules for files not in the list any more still show, so they can be removed.
		foreach ( $rules as $key => $rule ) {
			if ( ! isset( $seen[ $key ] ) ) {
				list( $type, $handle ) = explode( ':', $key, 2 );
				$seen[ $key ]          = array(
					'type'   => $type,
					'handle' => $handle,
					'src'    => '',
					'source' => __( 'Not seen lately', 'transara-pro' ),
					'size'   => 0,
					'seen'   => 0,
				);
			}
		}
		$groups = array();
		foreach ( $seen as $key => $row ) {
			$groups[ $row['source'] ][ $key ] = $row;
		}
		ksort( $groups );

		echo '<div class="transara-grid"><section class="transara-card transara-stat"><h2>' . esc_html__( 'Rules', 'transara-pro' ) . '</h2><p class="transara-big' . ( $s['live'] ? ' is-ok' : '' ) . '">' . esc_html( $s['live'] ? __( 'Live', 'transara-pro' ) : __( 'Test mode', 'transara-pro' ) ) . '</p><p>';
		if ( $s['live'] ) {
			echo esc_html__( 'Every visitor gets your rules.', 'transara-pro' ) . '</p><p>' . Transara_Admin::action_button( 'trp_scripts_mode', __( 'Back to test mode', 'transara-pro' ), 'secondary', array( 'live' => '0' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		} else {
			echo esc_html__( 'Only you see the rules, on pages you open with ?trp_test=1 at the end of the address. Visitors get every file.', 'transara-pro' ) . '</p><p>' . Transara_Admin::action_button( 'trp_scripts_mode', __( 'Switch the rules live', 'transara-pro' ), 'primary', array( 'live' => '1' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		}
		echo '</p></section>';
		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Files found', 'transara-pro' ) . '</h2><p class="transara-big">' . esc_html( number_format_i18n( count( $seen ) ) ) . '</p><p>' . esc_html__( 'Open your pages while logged in to add their files, or use Transara › Scripts on this page in the admin bar.', 'transara-pro' ) . '</p><p>' . Transara_Admin::action_button( 'trp_scripts_forget', __( 'Clear the list', 'transara-pro' ), 'secondary' ) . '</p></section></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().

		echo '<section class="transara-card"><h2>' . esc_html__( 'Before you start', 'transara-pro' ) . '</h2><p class="transara-warn">' . esc_html__( 'Turning off the wrong file can break forms, menus, sliders or the shop. Test each rule in test mode and check the pages it affects before switching live.', 'transara-pro' ) . '</p>';
		echo '<p>' . esc_html__( 'Rules never change the WordPress dashboard, jQuery, or a file that another loaded file needs. Pages to list, one per line:', 'transara-pro' ) . '</p><ul style="list-style:disc;margin-left:20px">';
		echo '<li><code>home</code> ' . esc_html__( 'the home page and the blog page', 'transara-pro' ) . '</li>';
		echo '<li><code>archives</code> ' . esc_html__( 'category, tag, author and date pages', 'transara-pro' ) . '</li>';
		echo '<li><code>search</code> ' . esc_html__( 'search results', 'transara-pro' ) . '</li>';
		echo '<li><code>42</code> ' . esc_html__( 'the post or page with this ID', 'transara-pro' ) . '</li>';
		echo '<li><code>type:product</code> ' . esc_html__( 'every post of this type (post, page, product…)', 'transara-pro' ) . '</li>';
		echo '<li><code>/contact/</code> ' . esc_html__( 'any other text: pages whose address contains it', 'transara-pro' ) . '</li></ul></section>';

		if ( ! $groups ) {
			echo '<section class="transara-card"><p>' . esc_html__( 'No files found yet. Open your home page and a few other pages while logged in, then come back.', 'transara-pro' ) . '</p></section>';
			Transara_Admin::footer();
			return;
		}

		$modes = array(
			''       => __( 'Leave on', 'transara-pro' ),
			'off'    => __( 'Off everywhere', 'transara-pro' ),
			'except' => __( 'Off everywhere except these pages', 'transara-pro' ),
			'only'   => __( 'Off only on these pages', 'transara-pro' ),
		);
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_scripts_save" />';
		wp_nonce_field( 'trp_scripts_save' );
		foreach ( $groups as $source => $rows ) {
			uasort(
				$rows,
				static function ( $a, $b ) {
					return strcmp( $a['type'] . $a['handle'], $b['type'] . $b['handle'] );
				}
			);
			echo '<section class="transara-card"><h2>' . esc_html( $source ) . '</h2><table class="transara-table"><thead><tr><th>' . esc_html__( 'File', 'transara-pro' ) . '</th><th>' . esc_html__( 'Size', 'transara-pro' ) . '</th><th>' . esc_html__( 'Rule', 'transara-pro' ) . '</th><th>' . esc_html__( 'Pages', 'transara-pro' ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $key => $row ) {
				$rule  = isset( $rules[ $key ] ) ? $rules[ $key ] : array(
					'mode'  => '',
					'where' => array(),
				);
				$field = 'trp_rules[' . $key . ']';
				$id    = 'trp-rule-' . md5( $key );
				echo '<tr><td><span class="transara-pill">' . esc_html( strtoupper( $row['type'] ) ) . '</span> <code>' . esc_html( $row['handle'] ) . '</code>';
				if ( '' !== $row['src'] ) {
					echo '<br><span class="description" title="' . esc_attr( $row['src'] ) . '">' . esc_html( wp_basename( strtok( $row['src'], '?' ) ) ) . '</span>';
				}
				echo '</td><td>' . esc_html( $row['size'] ? size_format( $row['size'], 1 ) : '–' ) . '</td><td>';
				if ( in_array( $row['handle'], self::protected_handles(), true ) ) {
					echo '<span class="transara-pill is-ok">' . esc_html__( 'Always kept', 'transara-pro' ) . '</span></td><td></td></tr>';
					continue;
				}
				echo '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Rule', 'transara-pro' ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $field . '[mode]' ) . '">';
				foreach ( $modes as $value => $label ) {
					echo '<option value="' . esc_attr( $value ) . '"' . selected( $rule['mode'], $value, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select></td><td><label class="screen-reader-text" for="' . esc_attr( $id . '-w' ) . '">' . esc_html__( 'Pages', 'transara-pro' ) . '</label><textarea class="code" rows="2" cols="28" id="' . esc_attr( $id . '-w' ) . '" name="' . esc_attr( $field . '[where]' ) . '">' . esc_textarea( implode( "\n", (array) $rule['where'] ) ) . '</textarea></td></tr>';
			}
			echo '</tbody></table></section>';
		}
		echo '<div class="transara-savebar">';
		submit_button( __( 'Save rules', 'transara-pro' ), 'primary', 'submit', false );
		echo '</div></form>';
		Transara_Admin::footer();
	}
}
