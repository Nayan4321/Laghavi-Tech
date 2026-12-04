<?php
/**
 * Malware clean-up: action buttons for the findings of the free security scan (repair a WordPress or
 * plugin file from WordPress.org, delete an unknown file, quarantine, strip a known injected block),
 * a quarantine with restore, and a database check for injected scripts, spam links and new admins.
 * Every file or database value is backed up into the protected quarantine folder before it changes.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Clean-up.
 */
class TRP_Cleanup {

	const PAGE     = 'transara-repair';
	const VAULT    = 'trp_cleanup_vault';
	const MANIFEST = 'trp_quarantine';
	const DB       = 'trp_cleanup_db';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_admin_pages', array( __CLASS__, 'register' ), 30 );
		add_action( 'trp_repair_cards', array( __CLASS__, 'findings_card' ), 10 );
		add_action( 'trp_repair_cards', array( __CLASS__, 'db_card' ), 20 );
		add_action( 'trp_repair_cards', array( __CLASS__, 'vault_card' ), 30 );
		add_action( 'transara_section_after', array( __CLASS__, 'scan_section_link' ) );
		add_action( 'update_option_' . Transara_Scanner::STATE, array( __CLASS__, 'scan_saved' ), 10, 2 );
		add_action( 'admin_post_trp_cleanup', array( __CLASS__, 'handle_file' ) );
		add_action( 'admin_post_trp_cleanup_restore', array( __CLASS__, 'handle_restore' ) );
		add_action( 'admin_post_trp_cleanup_forget', array( __CLASS__, 'handle_forget' ) );
		add_action( 'admin_post_trp_cleanup_dbscan', array( __CLASS__, 'handle_db_scan' ) );
		add_action( 'admin_post_trp_cleanup_dbfix', array( __CLASS__, 'handle_db_fix' ) );
	}

	/**
	 * Remove the quarantine folder and the stored data.
	 */
	public static function uninstall() {
		$dir = self::vault_dir( false );
		if ( '' !== $dir && is_dir( $dir ) ) {
			Transara_Cache::fs()->delete( $dir, true );
		}
		delete_option( self::VAULT );
		delete_option( self::MANIFEST );
		delete_option( self::DB );
	}

	/*
	 * The Repair screen (shared with file change alerts and auto-fix).
	 */

	/**
	 * Add the screen.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function register( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Repair', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/**
	 * URL of the screen.
	 *
	 * @param array $args More query arguments.
	 * @return string
	 */
	public static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * The screen.
	 */
	public static function page() {
		Transara_Admin::header( self::PAGE );
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which view to show.
		if ( '' !== $view && has_action( 'trp_repair_view_' . $view ) ) {
			echo '<p><a href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'Back to Repair', 'transara-pro' ) . '</a></p>';
			/**
			 * A full-width view of the Repair screen (for example a file comparison).
			 */
			do_action( 'trp_repair_view_' . $view );
		} else {
			echo '<p class="transara-card__lead">' . esc_html__( 'Fix what the security scan found, see which files changed, and keep plugins with known security holes safe. Every file is backed up before Transara changes it, and you can put it back from the quarantine below.', 'transara-pro' ) . '</p>';
			/**
			 * Cards on the Repair screen.
			 */
			do_action( 'trp_repair_cards' );
		}
		Transara_Admin::footer();
	}

	/**
	 * Link from Transara › Security › Security scan settings.
	 *
	 * @param string $id Section.
	 */
	public static function scan_section_link( $id ) {
		if ( 'scan' === $id ) {
			echo '<p><a class="button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Repair findings (Pro)', 'transara-pro' ) . '</a></p>';
		}
	}

	/**
	 * Stop unless the user may act.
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
	 * Action link with a nonce.
	 *
	 * @param string $action  Action.
	 * @param string $label   Label.
	 * @param array  $args    Arguments.
	 * @param string $confirm Confirmation question.
	 * @param string $class   Button class.
	 * @return string
	 */
	public static function link( $action, $label, $args = array(), $confirm = '', $class = 'button button-small' ) {
		$url = wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action ), $args ), admin_url( 'admin-post.php' ) ), $action );
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( '' !== $confirm ? ' data-transara-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	/*
	 * Protected folder.
	 */

	/**
	 * The quarantine folder (wp-content/transara-quarantine-<random>), with deny rules.
	 *
	 * @param bool $create Create it when missing.
	 * @return string Empty when it cannot be made.
	 */
	public static function vault_dir( $create = true ) {
		$name = (string) get_option( self::VAULT, '' );
		if ( ! preg_match( '/^transara-quarantine-[a-z0-9]{12}$/', $name ) ) {
			if ( ! $create ) {
				return '';
			}
			$name = 'transara-quarantine-' . strtolower( wp_generate_password( 12, false, false ) );
			update_option( self::VAULT, $name, false );
		}
		$dir = wp_normalize_path( WP_CONTENT_DIR ) . '/' . $name;
		if ( $create && ! is_dir( $dir ) ) {
			self::protect( $dir );
		}
		return is_dir( $dir ) || ! $create ? $dir : '';
	}

	/**
	 * Make a folder that the web server never serves.
	 *
	 * @param string $dir Folder.
	 * @return bool
	 */
	public static function protect( $dir ) {
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		$fs = Transara_Cache::fs();
		$fs->put_contents( $dir . '/.htaccess', "# Transara: private folder.\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n" );
		$fs->put_contents( $dir . '/web.config', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n" );
		$fs->put_contents( $dir . '/index.html', '' );
		return true;
	}

	/**
	 * Quarantine and backup entries.
	 *
	 * @return array id => entry.
	 */
	public static function manifest() {
		$m = get_option( self::MANIFEST, array() );
		return is_array( $m ) ? $m : array();
	}

	/**
	 * Save the manifest (also as a file in the folder, so it survives a database restore).
	 *
	 * @param array $m Manifest.
	 */
	private static function save_manifest( $m ) {
		update_option( self::MANIFEST, $m, false );
		$dir = self::vault_dir();
		if ( '' !== $dir ) {
			Transara_Cache::fs()->put_contents( $dir . '/manifest.json', (string) wp_json_encode( $m ) );
		}
	}

	/**
	 * Path relative to the WordPress folder (for display and the manifest).
	 *
	 * @param string $abs Absolute path.
	 * @return string
	 */
	public static function rel( $abs ) {
		$abs  = wp_normalize_path( $abs );
		$root = wp_normalize_path( ABSPATH );
		return 0 === strpos( $abs, $root ) ? substr( $abs, strlen( $root ) ) : $abs;
	}

	/**
	 * A path Transara may change: an existing file inside the site, not in the quarantine folder.
	 *
	 * @param string $abs Absolute path.
	 * @return string Real path, or empty.
	 */
	private static function safe_path( $abs ) {
		$real = realpath( $abs );
		if ( false === $real || ! is_file( $real ) ) {
			return '';
		}
		$real  = wp_normalize_path( $real );
		$roots = array( wp_normalize_path( untrailingslashit( ABSPATH ) ) . '/', wp_normalize_path( WP_CONTENT_DIR ) . '/' );
		$vault = self::vault_dir( false );
		if ( '' !== $vault && 0 === strpos( $real, $vault . '/' ) ) {
			return '';
		}
		foreach ( $roots as $root ) {
			if ( 0 === strpos( $real, $root ) ) {
				return $real;
			}
		}
		return '';
	}

	/**
	 * Keep a copy of something in the quarantine folder.
	 *
	 * @param string $kind    quarantine, backup, deleted, option or post.
	 * @param string $target  File path, option name or post ID.
	 * @param string $content Content to keep.
	 * @param string $reason  Why.
	 * @return string|WP_Error Entry id.
	 */
	public static function keep( $kind, $target, $content, $reason ) {
		$dir = self::vault_dir();
		if ( '' === $dir ) {
			return new WP_Error( 'trp_vault', __( 'The quarantine folder could not be created in wp-content. Check the folder permissions.', 'transara-pro' ) );
		}
		$id   = gmdate( 'YmdHis' ) . '-' . strtolower( wp_generate_password( 6, false, false ) );
		$file = $dir . '/' . $id . '.txt';
		if ( ! Transara_Cache::fs()->put_contents( $file, $content ) || md5_file( $file ) !== md5( $content ) ) {
			return new WP_Error( 'trp_vault', __( 'The backup copy could not be written, so nothing was changed.', 'transara-pro' ) );
		}
		$m        = self::manifest();
		$m[ $id ] = array(
			'kind'   => $kind,
			'target' => (string) $target,
			'time'   => time(),
			'size'   => strlen( $content ),
			'md5'    => md5( $content ),
			'reason' => (string) $reason,
			'user'   => get_current_user_id(),
		);
		self::save_manifest( $m );
		return $id;
	}

	/**
	 * Back up a file before it changes.
	 *
	 * @param string $abs    File.
	 * @param string $kind   backup, quarantine or deleted.
	 * @param string $reason Why.
	 * @return string|WP_Error
	 */
	private static function backup_file( $abs, $kind, $reason ) {
		$code = Transara_Cache::fs()->get_contents( $abs );
		if ( false === $code ) {
			return new WP_Error( 'trp_read', __( 'The file could not be read.', 'transara-pro' ) );
		}
		return self::keep( $kind, self::rel( $abs ), (string) $code, $reason );
	}

	/**
	 * Absolute path of a manifest target.
	 *
	 * @param string $target Target.
	 * @return string
	 */
	private static function abs( $target ) {
		return 0 === strpos( $target, '/' ) || preg_match( '#^[A-Za-z]:/#', $target ) ? $target : wp_normalize_path( ABSPATH ) . $target;
	}

	/*
	 * File actions.
	 */

	/**
	 * Absolute file of a scan finding.
	 *
	 * @param array $f Finding.
	 * @return string
	 */
	private static function finding_path( $f ) {
		if ( in_array( $f['type'], array( 'plugin_modified', 'plugin_unknown' ), true ) ) {
			return wp_normalize_path( WP_PLUGIN_DIR ) . '/' . $f['item'];
		}
		if ( in_array( $f['type'], array( 'theme_modified', 'theme_unknown' ), true ) ) {
			return wp_normalize_path( get_theme_root() ) . '/' . $f['item'];
		}
		return self::abs( $f['item'] );
	}

	/**
	 * Whether a relative path is a WordPress core file (wp-admin, wp-includes or a root file).
	 *
	 * @param string $rel Path relative to the WordPress folder.
	 * @return bool
	 */
	private static function is_core_path( $rel ) {
		return 0 === strpos( $rel, 'wp-admin/' ) || 0 === strpos( $rel, WPINC . '/' ) || ( false === strpos( $rel, '/' ) && 'wp-config.php' !== $rel );
	}

	/**
	 * The org plugin a file belongs to: [ slug, file in plugin ] or empty.
	 *
	 * @param string $abs File.
	 * @return array
	 */
	private static function plugin_of( $abs ) {
		$base = wp_normalize_path( WP_PLUGIN_DIR ) . '/';
		if ( 0 !== strpos( $abs, $base ) ) {
			return array();
		}
		$rest = substr( $abs, strlen( $base ) );
		$pos  = strpos( $rest, '/' );
		return false === $pos ? array() : array( substr( $rest, 0, $pos ), substr( $rest, $pos + 1 ) );
	}

	/**
	 * The theme a file belongs to: [ slug, file in theme ] or empty.
	 *
	 * @param string $abs File.
	 * @return array
	 */
	private static function theme_of( $abs ) {
		$base = wp_normalize_path( get_theme_root() ) . '/';
		if ( 0 !== strpos( $abs, $base ) ) {
			return array();
		}
		$rest = substr( $abs, strlen( $base ) );
		$pos  = strpos( $rest, '/' );
		return false === $pos ? array() : array( substr( $rest, 0, $pos ), substr( $rest, $pos + 1 ) );
	}

	/**
	 * Whether a plugin or theme comes from WordPress.org (so an original exists there).
	 *
	 * @param string $what plugins or themes.
	 * @param string $slug Folder.
	 * @return bool
	 */
	private static function from_org( $what, $slug ) {
		$u = get_site_transient( 'update_' . $what );
		foreach ( array( 'response', 'no_update' ) as $k ) {
			if ( ! is_object( $u ) || empty( $u->$k ) ) {
				continue;
			}
			foreach ( (array) $u->$k as $file => $info ) {
				$info = (object) $info;
				$dir  = 'plugins' === $what ? dirname( $file ) : $file;
				if ( $dir === $slug && ( empty( $info->url ) || false !== strpos( (string) $info->url, 'wordpress.org' ) ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * What can be done with a finding.
	 *
	 * @param array $f Finding.
	 * @return string[] repair, delete, quarantine, clean.
	 */
	public static function actions_for( $f ) {
		$abs = self::finding_path( $f );
		if ( '' === self::safe_path( $abs ) ) {
			return array();
		}
		$rel = self::rel( $abs );
		$out = array();
		switch ( $f['type'] ) {
			case 'core_modified':
			case 'plugin_modified':
			case 'theme_modified':
				$out[] = 'repair';
				break;
			case 'core_unknown':
			case 'plugin_unknown':
			case 'theme_unknown':
				$out = array( 'delete', 'quarantine' );
				break;
			case 'malware':
			case 'upload_php':
			case 'file_added':
			case 'file_changed':
				$plugin = self::plugin_of( $abs );
				$theme  = self::theme_of( $abs );
				if ( self::is_core_path( $rel ) || ( $plugin && self::from_org( 'plugins', $plugin[0] ) ) || ( $theme && self::from_org( 'themes', $theme[0] ) ) ) {
					$out[] = 'repair';
				}
				if ( self::detect_injection( (string) Transara_Cache::fs()->get_contents( $abs ) ) ) {
					$out[] = 'clean';
				}
				$out[] = 'quarantine';
				break;
		}
		return $out;
	}

	/**
	 * Do an action on a scan finding.
	 */
	public static function handle_file() {
		self::check( 'trp_cleanup' );
		$key = isset( $_GET['key'] ) ? preg_replace( '/[^a-f0-9]/', '', sanitize_key( wp_unslash( $_GET['key'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in check().
		$do  = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in check().
		$f   = null;
		foreach ( Transara_Scanner::state()['findings'] as $one ) {
			if ( $one['key'] === $key ) {
				$f = $one;
			}
		}
		if ( ! $f || ! in_array( $do, self::actions_for( $f ), true ) ) {
			Transara_Admin::flash( __( 'This finding is gone or this action is not possible for it. Run the scan again.', 'transara-pro' ), 'error' );
			Transara_Admin::back( self::PAGE );
		}
		$abs = self::safe_path( self::finding_path( $f ) );
		$res = self::run( $do, $abs, $f );
		if ( is_wp_error( $res ) ) {
			Transara_Admin::flash( $res->get_error_message(), 'error' );
		} else {
			self::forget_finding( $key );
			Transara_Admin::flash( $res );
		}
		Transara_Admin::back( self::PAGE );
	}

	/**
	 * Run one file action.
	 *
	 * @param string $do  Action.
	 * @param string $abs File.
	 * @param array  $f   Finding.
	 * @return string|WP_Error Message.
	 */
	public static function run( $do, $abs, $f = array() ) {
		$rel = self::rel( $abs );
		switch ( $do ) {
			case 'repair':
				$plugin = self::plugin_of( $abs );
				$theme  = self::theme_of( $abs );
				if ( $plugin ) {
					$res = self::repair_plugin( $abs, $plugin[0], $plugin[1] );
				} elseif ( $theme ) {
					$res = self::repair_theme( $abs, $theme[0], $theme[1] );
				} else {
					$res = self::repair_core( $abs, $rel );
				}
				$msg    = __( 'Replaced with the original from WordPress.org.', 'transara-pro' );
				break;
			case 'delete':
				$res = self::move_out( $abs, 'deleted', isset( $f['message'] ) ? $f['message'] : '' );
				$msg = __( 'Deleted. A copy is kept in the quarantine in case you need it back.', 'transara-pro' );
				break;
			case 'quarantine':
				$res = self::move_out( $abs, 'quarantine', isset( $f['message'] ) ? $f['message'] : '' );
				$msg = __( 'Moved to the quarantine. It can no longer run.', 'transara-pro' );
				break;
			case 'clean':
				$res = self::clean_file( $abs );
				$msg = __( 'The injected code was removed. The original is kept in the quarantine.', 'transara-pro' );
				break;
			default:
				return new WP_Error( 'trp_action', __( 'Unknown action.', 'transara-pro' ) );
		}
		if ( is_wp_error( $res ) ) {
			Transara_Activity::log( 'scan', $rel, substr( $do . ' failed: ' . $res->get_error_message(), 0, 255 ) );
			return $res;
		}
		Transara_Activity::log( 'scan', $rel, $msg );
		return $msg . ' (' . $rel . ')';
	}

	/**
	 * Remove a finding from the stored scan results (the next scan checks again).
	 *
	 * @param string $key Finding key.
	 */
	private static function forget_finding( $key ) {
		$s = get_option( Transara_Scanner::STATE, array() );
		if ( ! is_array( $s ) || empty( $s['findings'] ) ) {
			return;
		}
		$s['findings'] = array_values(
			array_filter(
				$s['findings'],
				static function ( $f ) use ( $key ) {
					return $f['key'] !== $key;
				}
			)
		);
		update_option( Transara_Scanner::STATE, $s, false );
	}

	/**
	 * Download a file over HTTPS.
	 *
	 * @param string $url Address.
	 * @return string|WP_Error
	 */
	private static function download( $url ) {
		$res = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 2,
			)
		);
		if ( is_wp_error( $res ) ) {
			/* translators: %s: error */
			return new WP_Error( 'trp_download', sprintf( __( 'The original could not be downloaded from WordPress.org (%s). Nothing was changed. Try again later, or quarantine the file.', 'transara-pro' ), $res->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status */
			return new WP_Error( 'trp_download', sprintf( __( 'WordPress.org did not return the original file (error %d). Nothing was changed.', 'transara-pro' ), $code ) );
		}
		return (string) wp_remote_retrieve_body( $res );
	}

	/**
	 * Replace a file with fresh content (after a backup).
	 *
	 * @param string $abs    File.
	 * @param string $body   New content.
	 * @param string $reason Why.
	 * @return true|WP_Error
	 */
	private static function replace( $abs, $body, $reason ) {
		$id = self::backup_file( $abs, 'backup', $reason );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( ! Transara_Cache::fs()->put_contents( $abs, $body ) || md5_file( $abs ) !== md5( $body ) ) {
			return new WP_Error( 'trp_write', __( 'The file could not be written. Check the file permissions.', 'transara-pro' ) );
		}
		if ( function_exists( 'opcache_invalidate' ) ) {
			opcache_invalidate( $abs, true );
		}
		return true;
	}

	/**
	 * Repair a WordPress file from core.svn.wordpress.org, checked against the official checksum.
	 *
	 * @param string $abs File.
	 * @param string $rel Path in WordPress.
	 * @return true|WP_Error
	 */
	private static function repair_core( $abs, $rel ) {
		global $wp_version;
		if ( ! self::is_core_path( $rel ) || false !== strpos( $rel, '..' ) ) {
			return new WP_Error( 'trp_core', __( 'This is not a WordPress file.', 'transara-pro' ) );
		}
		// The checksums the free scan already downloaded.
		$sums = get_transient( 'transara_core_sums_' . $wp_version );
		if ( is_array( $sums ) && ! isset( $sums[ $rel ] ) ) {
			return new WP_Error( 'trp_core', __( 'This file is not part of WordPress, so there is no original to restore. Quarantine it instead.', 'transara-pro' ) );
		}
		$body = self::download( 'https://core.svn.wordpress.org/tags/' . rawurlencode( $wp_version ) . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $rel ) ) ) );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		if ( is_array( $sums ) && md5( $body ) !== $sums[ $rel ] ) {
			return new WP_Error( 'trp_core', __( 'The downloaded file does not match the official checksum (your site may use a translated WordPress package). Nothing was changed.', 'transara-pro' ) );
		}
		return self::replace( $abs, $body, __( 'Before repair from WordPress.org', 'transara-pro' ) );
	}

	/**
	 * Repair a plugin file from plugins.svn.wordpress.org.
	 *
	 * @param string $abs  File.
	 * @param string $slug Plugin folder.
	 * @param string $file File inside the plugin.
	 * @return true|WP_Error
	 */
	private static function repair_plugin( $abs, $slug, $file ) {
		if ( false !== strpos( $file, '..' ) || ! preg_match( '/^[a-z0-9._-]+$/i', $slug ) ) {
			return new WP_Error( 'trp_plugin', __( 'Unknown plugin file.', 'transara-pro' ) );
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$version = '';
		foreach ( get_plugins() as $pfile => $data ) {
			if ( dirname( $pfile ) === $slug ) {
				$version = (string) $data['Version'];
			}
		}
		if ( '' === $version ) {
			return new WP_Error( 'trp_plugin', __( 'The plugin could not be found.', 'transara-pro' ) );
		}
		$readme = WP_PLUGIN_DIR . '/' . $slug . '/readme.txt';
		$stable = '';
		if ( is_readable( $readme ) && preg_match( '/^\s*Stable tag:\s*(\S+)/mi', (string) Transara_Cache::fs()->get_contents( $readme ), $m ) ) {
			$stable = trim( $m[1] );
		}
		$path = 'trunk' === strtolower( $stable ) ? 'trunk' : 'tags/' . rawurlencode( $version );
		$body = self::download( 'https://plugins.svn.wordpress.org/' . rawurlencode( $slug ) . '/' . $path . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $file ) ) ) );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		// Check against the same checksums the scan used, when WordPress.org has them.
		$res  = wp_remote_get( 'https://downloads.wordpress.org/plugin-checksums/' . rawurlencode( $slug ) . '/' . rawurlencode( $version ) . '.json', array( 'timeout' => 15 ) );
		$data = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( isset( $data['files'][ $file ]['md5'] ) && ! in_array( md5( $body ), (array) $data['files'][ $file ]['md5'], true ) ) {
			return new WP_Error( 'trp_plugin', __( 'The downloaded file does not match the official checksum. Nothing was changed.', 'transara-pro' ) );
		}
		return self::replace( $abs, $body, __( 'Before repair from WordPress.org', 'transara-pro' ) );
	}

	/**
	 * Repair a theme file from themes.svn.wordpress.org.
	 *
	 * @param string $abs  File.
	 * @param string $slug Theme folder.
	 * @param string $file File inside the theme.
	 * @return true|WP_Error
	 */
	private static function repair_theme( $abs, $slug, $file ) {
		$theme = wp_get_theme( $slug );
		if ( false !== strpos( $file, '..' ) || ! preg_match( '/^[a-z0-9._-]+$/i', $slug ) || ! $theme->exists() ) {
			return new WP_Error( 'trp_theme', __( 'Unknown theme file.', 'transara-pro' ) );
		}
		$body = self::download( 'https://themes.svn.wordpress.org/' . rawurlencode( $slug ) . '/' . rawurlencode( (string) $theme->get( 'Version' ) ) . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $file ) ) ) );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		return self::replace( $abs, $body, __( 'Before repair from WordPress.org', 'transara-pro' ) );
	}

	/**
	 * Move a file into the quarantine (as .txt, so it cannot run).
	 *
	 * @param string $abs    File.
	 * @param string $kind   quarantine or deleted.
	 * @param string $reason Why.
	 * @return true|WP_Error
	 */
	private static function move_out( $abs, $kind, $reason ) {
		if ( in_array( basename( $abs ), array( 'wp-config.php', 'wp-settings.php', 'wp-load.php', 'index.php' ), true ) && dirname( $abs ) === wp_normalize_path( untrailingslashit( ABSPATH ) ) ) {
			return new WP_Error( 'trp_core', __( 'This file is needed for your site to load, so it cannot be moved. Repair it instead.', 'transara-pro' ) );
		}
		$id = self::backup_file( $abs, $kind, $reason );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( ! Transara_Cache::fs()->delete( $abs ) ) {
			$m = self::manifest();
			unset( $m[ $id ] );
			self::save_manifest( $m );
			wp_delete_file( self::vault_dir() . '/' . $id . '.txt' );
			return new WP_Error( 'trp_write', __( 'The file could not be removed. Check the file permissions.', 'transara-pro' ) );
		}
		return true;
	}

	/*
	 * Injected code.
	 */

	/**
	 * Well-known injections at the start of a PHP file. Only clear shapes are matched; anything else is
	 * left for quarantine.
	 *
	 * @param string $code File content.
	 * @return array|null [ start, length ] of the block to remove.
	 */
	public static function detect_injection( $code ) {
		if ( '' === $code || strlen( $code ) > 3 * MB_IN_BYTES ) {
			return null;
		}
		$enc    = '(?:base64_decode|gzinflate|gzuncompress|gzdecode|str_rot13|strrev|hex2bin)';
		$shapes = array(
			// 1. A whole PHP block before the real code: < ?php eval(base64_decode('...')); ? > or an obfuscated @include.
			'#\A\s*<\?php\s*(?:/\*[a-z0-9]{1,40}\*/\s*)?(?:@?(?:eval|assert)\s*\(\s*(?:@?\s*' . $enc . '\s*\(\s*){1,4}(?:["\'][A-Za-z0-9+/=\\\\]{20,}["\'])\s*\)+\s*;|@?include\s*\(?\s*["\'](?:\\\\x[0-9a-f]{2}|\\\\[0-7]{3}|[^"\'\n]){5,200}["\']\s*\)?\s*;)\s*(?:/\*[a-z0-9]{1,40}\*/\s*)?\?>\s*(?=<\?php|<\?\s)#i',
			// 2. One eval of an encoded string on the first line after the opening tag.
			'#\A\s*<\?php[ \t]*(\r?\n)?\K[ \t]*@?(?:eval|assert)\s*\(\s*(?:@?\s*' . $enc . '\s*\(\s*){1,4}["\'][A-Za-z0-9+/=]{40,}["\']\s*\)+\s*;[ \t]*(?:\r?\n|(?=\S))#i',
		);
		foreach ( $shapes as $re ) {
			if ( preg_match( $re, $code, $m, PREG_OFFSET_CAPTURE ) ) {
				$start = (int) $m[0][1];
				$len   = strlen( $m[0][0] );
				$rest  = substr( $code, 0, $start ) . substr( $code, $start + $len );
				// Leave alone if nothing real is left, or if more malware remains.
				if ( strlen( trim( preg_replace( '#^\s*<\?php#', '', $rest ) ) ) < 10 ) {
					return null;
				}
				foreach ( Transara_Scanner::signatures() as $sig ) {
					if ( preg_match( $sig[0], $rest ) ) {
						return null;
					}
				}
				return array( $start, $len );
			}
		}
		return null;
	}

	/**
	 * Strip a known injection from a file.
	 *
	 * @param string $abs File.
	 * @return true|WP_Error
	 */
	private static function clean_file( $abs ) {
		$code = (string) Transara_Cache::fs()->get_contents( $abs );
		$hit  = self::detect_injection( $code );
		if ( ! $hit ) {
			return new WP_Error( 'trp_clean', __( 'No clear injected block was found. Quarantine the file instead.', 'transara-pro' ) );
		}
		$new = substr( $code, 0, $hit[0] ) . substr( $code, $hit[0] + $hit[1] );
		return self::replace( $abs, $new, __( 'Before removing injected code', 'transara-pro' ) );
	}

	/*
	 * Quarantine.
	 */

	/**
	 * Put a kept copy back.
	 */
	public static function handle_restore() {
		self::check( 'trp_cleanup_restore' );
		$id  = isset( $_GET['id'] ) ? sanitize_file_name( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in check().
		$res = self::restore( $id );
		Transara_Admin::flash( is_wp_error( $res ) ? $res->get_error_message() : __( 'Put back.', 'transara-pro' ), is_wp_error( $res ) ? 'error' : 'success' );
		Transara_Admin::back( self::PAGE );
	}

	/**
	 * Restore one entry.
	 *
	 * @param string $id Entry.
	 * @return true|WP_Error
	 */
	public static function restore( $id ) {
		$m    = self::manifest();
		$file = self::vault_dir( false ) . '/' . $id . '.txt';
		if ( ! isset( $m[ $id ] ) || ! is_file( $file ) ) {
			return new WP_Error( 'trp_restore', __( 'This copy is gone.', 'transara-pro' ) );
		}
		$e    = $m[ $id ];
		$data = (string) Transara_Cache::fs()->get_contents( $file );
		if ( md5( $data ) !== $e['md5'] ) {
			return new WP_Error( 'trp_restore', __( 'The kept copy was changed, so it was not put back.', 'transara-pro' ) );
		}
		switch ( $e['kind'] ) {
			case 'option':
				$value = maybe_unserialize( $data );
				update_option( $e['target'], $value );
				break;
			case 'post':
				global $wpdb;
				$wpdb->update( $wpdb->posts, array( 'post_content' => $data ), array( 'ID' => (int) $e['target'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact content back, without filters.
				clean_post_cache( (int) $e['target'] );
				break;
			case 'meta':
				global $wpdb;
				$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $data ), array( 'meta_id' => (int) $e['target'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Exact value back, by its id.
				wp_cache_flush_group( 'post_meta' );
				break;
			case 'comment':
				wp_update_comment(
					array(
						'comment_ID'      => (int) $e['target'],
						'comment_content' => $data,
					)
				);
				break;
			case 'cron':
				$ev = json_decode( $data, true );
				if ( is_array( $ev ) && isset( $ev['hook'], $ev['time'] ) ) {
					if ( ! empty( $ev['schedule'] ) ) {
						wp_schedule_event( (int) $ev['time'], $ev['schedule'], $ev['hook'], (array) $ev['args'] );
					} else {
						wp_schedule_single_event( (int) $ev['time'], $ev['hook'], (array) $ev['args'] );
					}
				}
				break;
			default:
				$abs = self::abs( $e['target'] );
				$top = array( wp_normalize_path( untrailingslashit( ABSPATH ) ) . '/', wp_normalize_path( WP_CONTENT_DIR ) . '/' );
				if ( false !== strpos( $e['target'], '..' ) || ( 0 !== strpos( $abs, $top[0] ) && 0 !== strpos( $abs, $top[1] ) ) ) {
					return new WP_Error( 'trp_restore', __( 'The original place is outside your site.', 'transara-pro' ) );
				}
				if ( ! is_dir( dirname( $abs ) ) ) {
					wp_mkdir_p( dirname( $abs ) );
				}
				if ( ! Transara_Cache::fs()->put_contents( $abs, $data ) ) {
					return new WP_Error( 'trp_write', __( 'The file could not be written. Check the file permissions.', 'transara-pro' ) );
				}
				if ( function_exists( 'opcache_invalidate' ) ) {
					opcache_invalidate( $abs, true );
				}
		}
		unset( $m[ $id ] );
		self::save_manifest( $m );
		wp_delete_file( $file );
		Transara_Activity::log( 'scan', $e['target'], __( 'Put back from the quarantine', 'transara-pro' ) );
		return true;
	}

	/**
	 * Delete a kept copy for good.
	 */
	public static function handle_forget() {
		self::check( 'trp_cleanup_forget' );
		$id = isset( $_GET['id'] ) ? sanitize_file_name( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in check().
		$m  = self::manifest();
		if ( isset( $m[ $id ] ) ) {
			wp_delete_file( self::vault_dir( false ) . '/' . $id . '.txt' );
			unset( $m[ $id ] );
			self::save_manifest( $m );
			Transara_Admin::flash( __( 'Deleted for good.', 'transara-pro' ) );
		}
		Transara_Admin::back( self::PAGE );
	}

	/*
	 * Database check.
	 */

	/**
	 * Obfuscated inline scripts and hidden iframes.
	 *
	 * @return string[]
	 */
	private static function bad_res() {
		return array(
			'#<script\b[^>]*>(?:(?!</script>).)*?(?:\beval\s*\(|\batob\s*\(|fromCharCode|\bunescape\s*\()(?:(?!</script>).)*?</script\s*>#is',
			'#<iframe\b[^>]*(?:\b(?:width|height)\s*=\s*["\']?[01]["\'\s/>]|style\s*=\s*["\'][^"\']*(?:display\s*:\s*none|visibility\s*:\s*hidden))[^>]*>(?:\s*</iframe\s*>)?#is',
		);
	}

	/**
	 * Whether text holds a bad script or hidden iframe.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	private static function is_bad( $text ) {
		foreach ( self::bad_res() as $re ) {
			if ( preg_match( $re, $text ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Strip bad scripts and hidden iframes from a value (strings inside arrays too).
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	private static function strip( $value ) {
		if ( is_string( $value ) ) {
			return (string) preg_replace( self::bad_res(), '', $value );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $k => $v ) {
				$value[ $k ] = self::strip( $v );
			}
		}
		return $value;
	}

	/**
	 * SQL condition (with placeholders) for a column that may hold a script or iframe worth a closer look.
	 *
	 * @param string $col Column (fixed name).
	 * @return array [ sql, values ].
	 */
	private static function sql_suspect( $col ) {
		return array(
			"( ( {$col} LIKE %s AND ( {$col} LIKE %s OR {$col} LIKE %s OR {$col} LIKE %s OR {$col} LIKE %s ) ) OR {$col} LIKE %s )",
			array( '%<script%', '%eval(%', '%atob(%', '%fromCharCode%', '%unescape(%', '%<iframe%' ),
		);
	}

	/**
	 * Run the database check and keep the results.
	 *
	 * @return array
	 */
	public static function db_scan() {
		global $wpdb;
		$items = array();
		// Site address.
		foreach ( array( 'siteurl', 'home' ) as $name ) {
			$v = (string) get_option( $name );
			if ( '' !== $v && ( preg_match( '/[<>"\'\s]/', $v ) || ! wp_http_validate_url( $v ) ) ) {
				$items[] = array( 'option', $name, __( 'The site address contains code or is not a valid address.', 'transara-pro' ), false );
			}
		}
		// Settings (widgets and others).
		$cond = self::sql_suspect( 'option_value' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s AND " . $cond[0] . ' LIMIT 100', array_merge( array( $wpdb->esc_like( '_transient_' ) . '%', $wpdb->esc_like( '_site_transient_' ) . '%' ), $cond[1] ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Fixed SQL with placeholders; values are prepared.
		foreach ( (array) $rows as $r ) {
			if ( self::is_bad( (string) $r->option_value ) ) {
				$items[] = array( 'option', $r->option_name, __( 'Hidden script or iframe in a setting (often a widget).', 'transara-pro' ), true );
			}
		}
		// PHP code stored in settings that load on every page.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE autoload IN ('yes', 'on', 'auto-on', 'auto') AND option_name NOT LIKE %s AND option_name <> 'cron' AND ( option_value LIKE %s OR option_value LIKE %s OR option_value LIKE %s ) LIMIT 50", $wpdb->esc_like( '_transient_' ) . '%', '%eval(%', '%base64_decode(%', '%gzinflate(%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-off check.
		foreach ( (array) $rows as $r ) {
			if ( preg_match( '/\b(eval|assert)\s*\(\s*(@?\s*(base64_decode|gzinflate|gzuncompress|str_rot13)\s*\()|base64_decode\s*\(\s*["\'][A-Za-z0-9+\/=]{200,}/i', (string) $r->option_value ) ) {
				/* translators: %s: setting name */
				$items[] = array( 'code', $r->option_name, sprintf( __( 'The setting "%s" holds hidden PHP code. Some malware keeps its code in the database and runs it from a small loader file.', 'transara-pro' ), $r->option_name ), false );
			}
		}
		// Posts and pages.
		$cond = self::sql_suspect( 'post_content' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_status NOT IN ('auto-draft', 'inherit', 'trash') AND " . $cond[0] . ' LIMIT 100', $cond[1] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Fixed SQL with placeholders; values are prepared.
		foreach ( (array) $rows as $r ) {
			if ( self::is_bad( (string) $r->post_content ) ) {
				/* translators: %s: title */
				$items[] = array( 'post', (string) $r->ID, sprintf( __( 'Hidden script or iframe in "%s".', 'transara-pro' ), wp_strip_all_tags( $r->post_title ) ), true );
			}
		}
		// Post meta (page builders keep content here).
		$cond = self::sql_suspect( 'meta_value' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE " . $cond[0] . ' LIMIT 100', $cond[1] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Fixed SQL with placeholders; values are prepared.
		foreach ( (array) $rows as $r ) {
			if ( self::is_bad( (string) $r->meta_value ) ) {
				/* translators: 1: field, 2: post title */
				$items[] = array( 'meta', (string) $r->meta_id, sprintf( __( 'Hidden script or iframe in the field "%1$s" of "%2$s".', 'transara-pro' ), $r->meta_key, wp_strip_all_tags( get_the_title( (int) $r->post_id ) ) ), true );
			}
		}
		// Comments.
		$rows = $wpdb->get_results( "SELECT comment_ID, comment_author FROM {$wpdb->comments} WHERE comment_approved NOT IN ('spam', 'trash') AND ( comment_content LIKE '%<script%' OR comment_content LIKE '%<iframe%' ) LIMIT 100" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed SQL, no input.
		foreach ( (array) $rows as $r ) {
			/* translators: %s: author */
			$items[] = array( 'comment', (string) $r->comment_ID, sprintf( __( 'A comment by "%s" contains a script or iframe.', 'transara-pro' ), $r->comment_author ), true );
		}
		// Hidden spam links.
		$spam = 'viagra|cialis|levitra|kamagra|payday loan|casino|porn|xxx|escort|replica watch|essay writ|buy followers';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE %s AND ( post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content REGEXP %s ) LIMIT 100", '%<a %', '%display:none%', '%display: none%', '%left:-%', $spam ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-off check.
		foreach ( (array) $rows as $r ) {
			$c = (string) $r->post_content;
			if ( preg_match( '#<(div|span|p)\b[^>]*style\s*=\s*["\'][^"\']*(display\s*:\s*none|left\s*:\s*-\d{3,}px|visibility\s*:\s*hidden)[^>]*>(?:(?!</\1>).){0,3000}<a\s#is', $c ) || preg_match( '#<a\b[^>]*>[^<]{0,80}(' . $spam . ')#i', $c ) ) {
				/* translators: %s: title */
				$items[] = array( 'spam', (string) $r->ID, sprintf( __( 'Hidden or spam links in "%s".', 'transara-pro' ), wp_strip_all_tags( $r->post_title ) ), false );
			}
		}
		// Scheduled tasks with code in them.
		foreach ( (array) _get_cron_array() as $ts => $hooks ) {
			foreach ( (array) $hooks as $hook => $events ) {
				foreach ( (array) $events as $sig => $event ) {
					$args = isset( $event['args'] ) ? (string) wp_json_encode( $event['args'] ) : '';
					if ( preg_match( '/[^a-z0-9_\-.\/:\\\\]/i', (string) $hook ) || preg_match( '/\b(eval|assert|base64_decode|gzinflate|system|shell_exec|passthru|create_function)\s*\(|<\?php/i', $args ) ) {
						/* translators: %s: task name */
						$items[] = array( 'cron', $ts . '|' . $hook . '|' . $sig, sprintf( __( 'The scheduled task "%s" contains code, which normal plugins never do.', 'transara-pro' ), substr( (string) $hook, 0, 80 ) ), true );
					}
				}
			}
		}
		// Administrators added in the last 14 days.
		foreach ( get_users( array( 'role' => 'administrator', 'fields' => array( 'ID', 'user_login', 'user_registered', 'user_email' ) ) ) as $u ) {
			if ( strtotime( $u->user_registered . ' UTC' ) > time() - 14 * DAY_IN_SECONDS ) {
				/* translators: 1: username, 2: email, 3: date */
				$items[] = array( 'user', (string) $u->ID, sprintf( __( 'New administrator "%1$s" (%2$s), added %3$s. Check that you know this person.', 'transara-pro' ), $u->user_login, $u->user_email, $u->user_registered ), false );
			}
		}
		// Users given powerful rights directly instead of through a role.
		$powerful = array( 'manage_options', 'edit_users', 'promote_users', 'create_users', 'install_plugins', 'activate_plugins', 'edit_plugins', 'edit_themes', 'unfiltered_html', 'unfiltered_upload', 'update_core', 'delete_users' );
		$roles    = wp_roles()->roles;
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s AND ( meta_value LIKE %s OR meta_value LIKE %s OR meta_value LIKE %s OR meta_value LIKE %s ) LIMIT 200", $wpdb->get_blog_prefix() . 'capabilities', '%manage_options%', '%edit_users%', '%promote_users%', '%install_plugins%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-off check.
		foreach ( (array) $rows as $r ) {
			$caps = maybe_unserialize( $r->meta_value );
			if ( ! is_array( $caps ) || ! empty( $caps['administrator'] ) ) {
				continue;
			}
			$extra = array();
			foreach ( $caps as $cap => $on ) {
				if ( $on && ! isset( $roles[ $cap ] ) && in_array( $cap, $powerful, true ) ) {
					$extra[] = $cap;
				}
			}
			if ( $extra ) {
				$u = get_userdata( (int) $r->user_id );
				/* translators: 1: username, 2: rights */
				$items[] = array( 'user', (string) $r->user_id, sprintf( __( 'The user "%1$s" was given administrator rights directly (%2$s) without being an administrator. Attackers do this to hide accounts.', 'transara-pro' ), $u ? $u->user_login : '#' . $r->user_id, implode( ', ', $extra ) ), false );
			}
		}
		$out = array();
		foreach ( $items as $i ) {
			$out[ substr( md5( $i[0] . '|' . $i[1] ), 0, 12 ) ] = array(
				'kind'   => $i[0],
				'target' => $i[1],
				'text'   => $i[2],
				'fix'    => $i[3],
			);
		}
		$data = array(
			'time'  => time(),
			'items' => $out,
		);
		update_option( self::DB, $data, false );
		return $data;
	}

	/**
	 * After the free scan finishes, check the database too.
	 *
	 * @param mixed $old Old state.
	 * @param mixed $new New state.
	 */
	public static function scan_saved( $old, $new ) {
		if ( is_array( $old ) && is_array( $new ) && isset( $old['status'], $new['status'] ) && 'running' === $old['status'] && 'done' === $new['status'] ) {
			$before = get_option( self::DB );
			$data   = self::db_scan();
			$known  = is_array( $before ) && isset( $before['items'] ) ? $before['items'] : array();
			$new    = array_diff_key( $data['items'], $known );
			if ( $new ) {
				$lines = array( __( 'The database check found something new on your site.', 'transara-pro' ) );
				foreach ( array_slice( $new, 0, 15 ) as $i ) {
					$lines[] = '- ' . $i['text'];
				}
				$lines[] = __( 'Review it in Transara › Repair:', 'transara-pro' ) . ' ' . self::url();
				/* translators: %d: number */
				Transara_Alerts::send( 'scan', sprintf( _n( 'Database check: %d new finding', 'Database check: %d new findings', count( $new ), 'transara-pro' ), count( $new ) ), $lines );
			}
		}
	}

	/**
	 * Check the database now.
	 */
	public static function handle_db_scan() {
		self::check( 'trp_cleanup_dbscan' );
		$data = self::db_scan();
		Transara_Admin::flash( $data['items'] ? __( 'Database checked. See the findings below.', 'transara-pro' ) : __( 'Database checked. Nothing suspicious was found.', 'transara-pro' ) );
		Transara_Admin::back( self::PAGE );
	}

	/**
	 * Remove hidden scripts from one option or post.
	 */
	public static function handle_db_fix() {
		self::check( 'trp_cleanup_dbfix' );
		$key  = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in check().
		$data = get_option( self::DB );
		if ( ! is_array( $data ) || empty( $data['items'][ $key ]['fix'] ) ) {
			Transara_Admin::flash( __( 'This finding is gone. Check the database again.', 'transara-pro' ), 'error' );
			Transara_Admin::back( self::PAGE );
		}
		$i   = $data['items'][ $key ];
		$res = self::fix_db_item( $i['kind'], $i['target'] );
		if ( is_wp_error( $res ) ) {
			Transara_Admin::flash( $res->get_error_message(), 'error' );
		} else {
			unset( $data['items'][ $key ] );
			update_option( self::DB, $data, false );
			Transara_Admin::flash( __( 'The hidden script was removed. The previous content is kept in the quarantine.', 'transara-pro' ) );
		}
		Transara_Admin::back( self::PAGE );
	}

	/**
	 * Strip scripts from an option or a post (after a backup).
	 *
	 * @param string $kind   option or post.
	 * @param string $target Option name or post ID.
	 * @return true|WP_Error
	 */
	public static function fix_db_item( $kind, $target ) {
		global $wpdb;
		if ( 'option' === $kind ) {
			$raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $target ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The raw stored value, for an exact backup.
			if ( null === $raw ) {
				return new WP_Error( 'trp_db', __( 'This setting is gone.', 'transara-pro' ) );
			}
			$id = self::keep( 'option', $target, (string) $raw, __( 'Before removing a hidden script', 'transara-pro' ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			update_option( $target, self::strip( maybe_unserialize( $raw ) ) );
		} elseif ( 'post' === $kind ) {
			$post = get_post( (int) $target );
			if ( ! $post ) {
				return new WP_Error( 'trp_db', __( 'This post is gone.', 'transara-pro' ) );
			}
			$id = self::keep( 'post', (string) $post->ID, (string) $post->post_content, __( 'Before removing a hidden script', 'transara-pro' ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$wpdb->update( $wpdb->posts, array( 'post_content' => self::strip( (string) $post->post_content ) ), array( 'ID' => (int) $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact change without content filters.
			clean_post_cache( (int) $post->ID );
		} elseif ( 'meta' === $kind ) {
			$raw = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_id = %d", (int) $target ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The raw stored value, for an exact backup.
			if ( null === $raw ) {
				return new WP_Error( 'trp_db', __( 'This field is gone.', 'transara-pro' ) );
			}
			$id = self::keep( 'meta', (string) (int) $target, (string) $raw, __( 'Before removing a hidden script', 'transara-pro' ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$value = maybe_unserialize( $raw );
			$value = self::strip( $value );
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => maybe_serialize( $value ) ), array( 'meta_id' => (int) $target ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Exact change by id.
			wp_cache_flush_group( 'post_meta' );
		} elseif ( 'comment' === $kind ) {
			$c = get_comment( (int) $target );
			if ( ! $c ) {
				return new WP_Error( 'trp_db', __( 'This comment is gone.', 'transara-pro' ) );
			}
			$id = self::keep( 'comment', (string) $c->comment_ID, (string) $c->comment_content, __( 'Before removing a script', 'transara-pro' ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$clean = (string) preg_replace( array( '#<script\b.*?</script\s*>#is', '#<iframe\b.*?(</iframe\s*>|>)#is' ), '', (string) $c->comment_content );
			wp_update_comment(
				array(
					'comment_ID'      => (int) $c->comment_ID,
					'comment_content' => $clean,
				)
			);
		} elseif ( 'cron' === $kind ) {
			$parts = explode( '|', $target, 3 );
			$crons = _get_cron_array();
			if ( 3 !== count( $parts ) || ! isset( $crons[ $parts[0] ][ $parts[1] ][ $parts[2] ] ) ) {
				return new WP_Error( 'trp_db', __( 'This scheduled task is gone.', 'transara-pro' ) );
			}
			$ev = $crons[ $parts[0] ][ $parts[1] ][ $parts[2] ];
			$id = self::keep(
				'cron',
				$parts[1],
				(string) wp_json_encode(
					array(
						'time'     => (int) $parts[0],
						'hook'     => $parts[1],
						'args'     => isset( $ev['args'] ) ? $ev['args'] : array(),
						'schedule' => isset( $ev['schedule'] ) ? $ev['schedule'] : false,
					)
				),
				__( 'Before removing a scheduled task', 'transara-pro' )
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			wp_unschedule_event( (int) $parts[0], $parts[1], isset( $ev['args'] ) ? (array) $ev['args'] : array() );
		} else {
			return new WP_Error( 'trp_db', __( 'Nothing to remove here.', 'transara-pro' ) );
		}
		Transara_Activity::log( 'scan', $kind . ' ' . $target, __( 'Hidden script removed', 'transara-pro' ) );
		if ( class_exists( 'Transara_Cache' ) ) {
			Transara_Cache::purge_all();
		}
		return true;
	}

	/*
	 * Cards.
	 */

	/**
	 * Scan findings with actions.
	 */
	public static function findings_card() {
		$scan = Transara_Scanner::state();
		$list = array_filter(
			$scan['findings'],
			static function ( $f ) {
				return 'vuln' !== $f['type'];
			}
		);
		echo '<section class="transara-card"><h2>' . esc_html__( 'Fix scan findings', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'transara_scan', __( 'Scan now', 'transara-pro' ), 'secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		if ( 'never' === $scan['status'] ) {
			echo '<p>' . esc_html__( 'The security scan has not run yet.', 'transara-pro' ) . '</p></section>';
			return;
		}
		if ( ! $list ) {
			echo '<p><span class="transara-pill is-ok">' . esc_html__( 'Nothing to fix', 'transara-pro' ) . '</span> <span class="description">' . esc_html__( 'Known vulnerabilities are handled in "Auto-fix" below.', 'transara-pro' ) . '</span></p></section>';
			return;
		}
		$labels = array(
			'repair'     => array( __( 'Repair', 'transara-pro' ), __( 'Replace this file with the original from WordPress.org? A copy of the current file is kept.', 'transara-pro' ) ),
			'clean'      => array( __( 'Remove injected code', 'transara-pro' ), __( 'Remove the injected code from the start of this file? A copy of the current file is kept.', 'transara-pro' ) ),
			'delete'     => array( __( 'Delete', 'transara-pro' ), __( 'Delete this file? It is not part of WordPress. A copy is kept in the quarantine.', 'transara-pro' ) ),
			'quarantine' => array( __( 'Quarantine', 'transara-pro' ), __( 'Move this file to the quarantine? If a plugin or theme needs it, that part of the site may stop working until you put it back.', 'transara-pro' ) ),
		);
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Severity', 'transara-pro' ) . '</th><th>' . esc_html__( 'File', 'transara-pro' ) . '</th><th>' . esc_html__( 'What was found', 'transara-pro' ) . '</th><th>' . esc_html__( 'Fix', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $list as $f ) {
			$cls = 'high' === $f['severity'] ? 'is-bad' : ( 'medium' === $f['severity'] ? 'is-warn' : '' );
			echo '<tr><td><span class="transara-pill ' . esc_attr( $cls ) . '">' . esc_html( ucfirst( $f['severity'] ) ) . '</span></td><td><code>' . esc_html( $f['item'] ) . '</code></td><td>' . esc_html( $f['message'] ) . '</td><td>';
			$acts = self::actions_for( $f );
			foreach ( $acts as $a ) {
				echo self::link( 'trp_cleanup', $labels[ $a ][0], array( 'do' => $a, 'key' => $f['key'] ), $labels[ $a ][1], 'quarantine' === $a || 'delete' === $a ? 'button button-small' : 'button button-small button-primary' ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link().
			}
			if ( ! $acts ) {
				echo '<span class="description">' . esc_html__( 'The file is gone. Scan again.', 'transara-pro' ) . '</span>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html__( '"Remove injected code" is offered only for well-known injections. Otherwise use Quarantine: the file is moved to a private folder as plain text and can be put back.', 'transara-pro' ) . '</p></section>';
	}

	/**
	 * Database findings.
	 */
	public static function db_card() {
		$data = get_option( self::DB );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Database check', 'transara-pro' ) . ' ' . self::link( 'trp_cleanup_dbscan', __( 'Check now', 'transara-pro' ), array(), '', 'button button-secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link().
		echo '<p class="transara-card__lead">' . esc_html__( 'Looks for hidden scripts and iframes in your settings, widgets, posts, page builder data and comments, PHP code kept in settings, scheduled tasks that carry code, hidden spam links, administrators added in the last 14 days and users given administrator rights in a hidden way. Runs after each security scan.', 'transara-pro' ) . '</p>';
		if ( ! is_array( $data ) ) {
			echo '<p>' . esc_html__( 'Not checked yet.', 'transara-pro' ) . '</p></section>';
			return;
		}
		/* translators: %s: time ago */
		echo '<p class="description">' . esc_html( sprintf( __( 'Last checked %s ago.', 'transara-pro' ), human_time_diff( (int) $data['time'] ) ) ) . '</p>';
		if ( empty( $data['items'] ) ) {
			echo '<p><span class="transara-pill is-ok">' . esc_html__( 'Nothing suspicious', 'transara-pro' ) . '</span></p></section>';
			return;
		}
		echo '<table class="transara-table"><tbody>';
		foreach ( $data['items'] as $key => $i ) {
			echo '<tr><td>' . esc_html( $i['text'] ) . '</td><td>';
			if ( $i['fix'] ) {
				$cron = 'cron' === $i['kind'];
				echo self::link( 'trp_cleanup_dbfix', $cron ? __( 'Remove task', 'transara-pro' ) : __( 'Remove script', 'transara-pro' ), array( 'key' => $key ), $cron ? __( 'Remove this scheduled task? A copy is kept so you can put it back.', 'transara-pro' ) : __( 'Remove the hidden script? The current content is kept in the quarantine so you can put it back.', 'transara-pro' ), 'button button-small button-primary' ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link().
			}
			if ( in_array( $i['kind'], array( 'post', 'spam' ), true ) ) {
				echo '<a class="button button-small" href="' . esc_url( (string) get_edit_post_link( (int) $i['target'], 'url' ) ) . '">' . esc_html__( 'Edit', 'transara-pro' ) . '</a>';
			} elseif ( 'comment' === $i['kind'] ) {
				echo '<a class="button button-small" href="' . esc_url( admin_url( 'comment.php?action=editcomment&c=' . (int) $i['target'] ) ) . '">' . esc_html__( 'Edit', 'transara-pro' ) . '</a>';
			} elseif ( 'user' === $i['kind'] ) {
				echo '<a class="button button-small" href="' . esc_url( get_edit_user_link( (int) $i['target'] ) ) . '">' . esc_html__( 'Review user', 'transara-pro' ) . '</a>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	/**
	 * Quarantine and backups.
	 */
	public static function vault_card() {
		$m = self::manifest();
		echo '<section class="transara-card"><h2>' . esc_html__( 'Quarantine and backups', 'transara-pro' ) . '</h2>';
		if ( ! $m ) {
			echo '<p>' . esc_html__( 'Empty. Files that Transara moves, deletes or changes are kept here first.', 'transara-pro' ) . '</p></section>';
			return;
		}
		$kinds = array(
			'quarantine' => __( 'Quarantined', 'transara-pro' ),
			'deleted'    => __( 'Deleted', 'transara-pro' ),
			'backup'     => __( 'Before a change', 'transara-pro' ),
			'option'     => __( 'Setting before a change', 'transara-pro' ),
			'post'       => __( 'Post before a change', 'transara-pro' ),
			'meta'       => __( 'Post field before a change', 'transara-pro' ),
			'comment'    => __( 'Comment before a change', 'transara-pro' ),
			'cron'       => __( 'Removed scheduled task', 'transara-pro' ),
		);
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'When', 'transara-pro' ) . '</th><th>' . esc_html__( 'What', 'transara-pro' ) . '</th><th>' . esc_html__( 'Original place', 'transara-pro' ) . '</th><th>' . esc_html__( 'Why', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( array_reverse( $m, true ) as $id => $e ) {
			echo '<tr><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $e['time'] ) ) . '</td><td>' . esc_html( isset( $kinds[ $e['kind'] ] ) ? $kinds[ $e['kind'] ] : $e['kind'] ) . '</td><td><code>' . esc_html( $e['target'] ) . '</code> <span class="description">' . esc_html( size_format( (int) $e['size'] ) ) . '</span></td><td>' . esc_html( $e['reason'] ) . '</td><td>';
			echo self::link( 'trp_cleanup_restore', __( 'Put back', 'transara-pro' ), array( 'id' => $id ), __( 'Put this back where it was? If it is malware, it can run again.', 'transara-pro' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link().
			echo self::link( 'trp_cleanup_forget', __( 'Delete for good', 'transara-pro' ), array( 'id' => $id ), __( 'Delete this copy for good?', 'transara-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link().
			echo '</td></tr>';
		}
		echo '</tbody></table></section>';
	}
}
