<?php
/**
 * Security scan: WordPress core, plugin and theme files compared with the originals from
 * WordPress.org, files that changed since the last scan, files searched for known malware patterns, PHP files found in uploads, and installed
 * versions checked against a public vulnerability database. Runs in steps so large sites never time out.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Scanner.
 */
class Transara_Scanner {

	const STATE   = 'transara_scan';
	const IGNORED = 'transara_scan_ignored';
	const CHUNK   = 400;
	const LOCK    = 'transara_scan_lock';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ), 20 );
		add_action( 'transara_scan_continue', array( __CLASS__, 'work' ) );
		add_action( 'transara_scan_daily', array( __CLASS__, 'maybe_start' ) );
		add_action( 'init', array( __CLASS__, 'schedule_events' ) );
		add_action( 'admin_post_transara_scan', array( __CLASS__, 'handle_scan' ) );
		add_action( 'admin_post_transara_scan_ignore', array( __CLASS__, 'handle_ignore' ) );
	}

	/**
	 * Background events.
	 */
	public static function schedule_events() {
		// Automatic scans contact WordPress.org, so they only run once the site owner turns them on.
		$on   = 'off' !== (string) Transara_Settings::get( 'scan_schedule' );
		$next = wp_next_scheduled( 'transara_scan_daily' );
		if ( $on && ! $next ) {
			wp_schedule_event( time() + 3 * HOUR_IN_SECONDS, 'daily', 'transara_scan_daily' );
		} elseif ( ! $on && $next ) {
			wp_clear_scheduled_hook( 'transara_scan_daily' );
		}
	}

	/**
	 * Settings (Security tab).
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'security',
			array(
				'scan' => array(
					'title'       => __( 'Security scan', 'laghavi-transara' ),
					'description' => __( 'Compares WordPress and plugin files with the originals on WordPress.org, looks for known malware, and checks your versions against a public list of known vulnerabilities.', 'laghavi-transara' ),
					'fields'      => array(
						'scan_schedule' => array(
							'type'    => 'select',
							'label'       => __( 'Scan automatically', 'laghavi-transara' ),
							'description' => __( 'The scan downloads the checksums of the original files from WordPress.org. For this it sends your WordPress version, locale, and the names and versions of your plugins. Nothing else is sent. A scan you start yourself does the same.', 'laghavi-transara' ),
							'options'     => array(
								'off'    => __( 'No', 'laghavi-transara' ),
								'daily'  => __( 'Every day', 'laghavi-transara' ),
								'weekly' => __( 'Every week', 'laghavi-transara' ),
							),
							'default'     => 'off',
						),
						'scan_vulns'    => array(
							'type'        => 'checkbox',
							'label'       => __( 'Check for known vulnerabilities', 'laghavi-transara' ),
							'description' => __( 'Sends the names and versions of WordPress, your plugins and themes to wpvulnerability.net (a free public database). Nothing else is sent.', 'laghavi-transara' ),
							'default'     => 0,
						),
						'alert_scan'    => array(
							'type'    => 'checkbox',
							'label'   => __( 'Alert on new findings', 'laghavi-transara' ),
							'default' => 1,
						),
					),
				),
			),
			'activity'
		);
	}

	/**
	 * Current state.
	 *
	 * @return array
	 */
	public static function state() {
		$s = get_option( self::STATE, array() );
		return array_merge(
			array(
				'status'        => 'never',
				'started'       => 0,
				'last_progress' => 0,
				'finished'      => 0,
				'step'          => '',
				'files'         => 0,
				'offset'        => 0,
				'findings'      => array(),
				'counts'        => array(),
				'previous'      => array(),
			),
			is_array( $s ) ? $s : array()
		);
	}

	/**
	 * Whether a scan is marked as running but made no progress for over an hour (the PHP process
	 * that ran it died). Such a scan did not finish and can be started again.
	 *
	 * @param array|null $s State (default: the saved one).
	 * @return bool
	 */
	public static function stuck( $s = null ) {
		$s = null === $s ? self::state() : $s;
		return 'running' === $s['status'] && time() - max( (int) $s['last_progress'], (int) $s['started'] ) > HOUR_IN_SECONDS;
	}

	/**
	 * Save the state.
	 *
	 * @param array $s State.
	 */
	private static function save( $s ) {
		update_option( self::STATE, $s, false );
	}

	/**
	 * Start a scan (a new one replaces one that is running or did not finish).
	 *
	 * @return bool False when a step of a scan is running at this moment.
	 */
	public static function start() {
		if ( get_transient( self::LOCK ) ) {
			// A step is running right now in another request; it continues the scan.
			return false;
		}
		wp_clear_scheduled_hook( 'transara_scan_continue' );
		$old = self::state();
		self::save(
			array(
				'status'        => 'running',
				'started'       => time(),
				'last_progress' => time(),
				'finished'      => 0,
				'step'          => 'core',
				'files'         => 0,
				'offset'        => 0,
				'findings'      => array(),
				'counts'        => array(),
				'previous'      => array_keys( self::keyed( $old['findings'] ) ),
			)
		);
		wp_delete_file( self::snapshot_file( 'new' ) );
		Transara_Activity::log( 'scan', __( 'Started', 'laghavi-transara' ) );
		return true;
	}

	/**
	 * Daily: start when the schedule says so.
	 */
	public static function maybe_start() {
		$when = (string) Transara_Settings::get( 'scan_schedule' );
		$days = 'daily' === $when ? 1 : ( 'weekly' === $when ? 7 : 0 );
		$s    = self::state();
		if ( $days && ( 'running' !== $s['status'] || self::stuck( $s ) ) && time() - (int) $s['finished'] >= $days * DAY_IN_SECONDS - HOUR_IN_SECONDS && self::start() ) {
			self::work();
		}
	}

	/**
	 * Do as much as fits in about 15 seconds, then continue in the background. Every step checks the
	 * time before each request to WordPress.org, so one run stays well below PHP's time limit.
	 */
	public static function work() {
		$s = self::state();
		if ( 'running' !== $s['status'] || get_transient( self::LOCK ) ) {
			return;
		}
		// Only one request works on the scan at a time (cron and "Scan now" can overlap).
		set_transient( self::LOCK, 1, 2 * MINUTE_IN_SECONDS );
		$until = microtime( true ) + 15;
		while ( 'running' === $s['status'] && microtime( true ) < $until ) {
			switch ( $s['step'] ) {
				case 'core':
					$s           = self::scan_core( $s );
					$s['step']   = 'core_extra';
					$s['offset'] = 0;
					break;
				case 'core_extra':
					$s           = self::core_extra( $s );
					$s['step']   = 'plugins';
					$s['offset'] = 0;
					break;
				case 'plugins':
					$s = self::scan_plugins( $s, $until );
					break;
				case 'themes':
					$s = self::scan_themes( $s, $until );
					break;
				case 'list':
					$list        = self::content_files();
					$s['files']  = count( $list );
					$s['offset'] = 0;
					$s['step']   = 'malware';
					Transara_Cache::fs()->put_contents( self::list_file(), implode( "\n", $list ) );
					break;
				case 'malware':
					$s = self::scan_malware( $s, $until );
					break;
				case 'vulns':
					if ( Transara_Settings::on( 'scan_vulns' ) ) {
						$s = self::scan_vulns( $s, $until );
					} else {
						$s['step'] = 'done';
					}
					break;
				default:
					$s             = self::checks_failed( $s );
					$s['status']   = 'done';
					$s['finished'] = time();
					$s['files']    = 0;
					wp_delete_file( self::list_file() );
					self::finish( $s );
			}
			$s['last_progress'] = time();
			self::save( $s );
		}
		delete_transient( self::LOCK );
		if ( 'running' === $s['status'] ) {
			wp_schedule_single_event( time() + 5, 'transara_scan_continue' );
		}
	}

	/**
	 * Remember an item whose original checksums could not be downloaded.
	 *
	 * @param array  $s    State.
	 * @param string $name Name.
	 * @return array
	 */
	private static function sum_failed( $s, $name ) {
		$s['sum_failed']   = isset( $s['sum_failed'] ) ? (array) $s['sum_failed'] : array();
		$s['sum_failed'][] = $name;
		return $s;
	}

	/**
	 * One finding for everything that could not be compared with WordPress.org, so a scan never says
	 * "nothing found" when files were not checked.
	 *
	 * @param array $s State.
	 * @return array
	 */
	private static function checks_failed( $s ) {
		$failed                     = isset( $s['sum_failed'] ) ? (array) $s['sum_failed'] : array();
		$s['counts']['sums_failed'] = count( $failed );
		unset( $s['sum_failed'] );
		if ( $failed ) {
			$s = self::add(
				$s,
				'checksum_check_failed',
				'medium',
				implode( ', ', array_slice( $failed, 0, 10 ) ) . ( count( $failed ) > 10 ? ' …' : '' ),
				/* translators: %d: number of items */
				sprintf( _n( 'The files of %d item could not be compared with the originals (WordPress.org did not answer, or has no checksums for this version). Run the scan again later.', 'The files of %d items could not be compared with the originals (WordPress.org did not answer, or has no checksums for this version). Run the scan again later.', count( $failed ), 'laghavi-transara' ), count( $failed ) ),
				'checksum_check_failed'
			);
		}
		return $s;
	}

	/**
	 * Add a finding.
	 *
	 * @param array  $s        State.
	 * @param string $type     Type.
	 * @param string $severity high, medium or low.
	 * @param string $item     File or item.
	 * @param string $message  What was found.
	 * @param string $extra    Extra key part (for example the file's checksum).
	 * @return array
	 */
	private static function add( $s, $type, $severity, $item, $message, $extra = '' ) {
		$key = substr( md5( $type . '|' . $item . '|' . $extra ), 0, 16 );
		if ( isset( self::ignored()[ $key ] ) ) {
			return $s;
		}
		$s['findings'][] = compact( 'key', 'type', 'severity', 'item', 'message' );
		return $s;
	}

	/**
	 * Findings by key.
	 *
	 * @param array $findings Findings.
	 * @return array
	 */
	private static function keyed( $findings ) {
		$out = array();
		foreach ( (array) $findings as $f ) {
			$out[ $f['key'] ] = $f;
		}
		return $out;
	}

	/**
	 * Findings marked as safe.
	 *
	 * @return array key => true.
	 */
	public static function ignored() {
		$i = get_option( self::IGNORED, array() );
		return is_array( $i ) ? $i : array();
	}

	/*
	 * Core.
	 */

	/**
	 * WordPress files compared with WordPress.org.
	 *
	 * @param array $s State.
	 * @return array
	 */
	private static function scan_core( $s ) {
		global $wp_version, $wp_local_package;
		$sums = get_transient( 'transara_core_sums_' . $wp_version );
		if ( ! is_array( $sums ) ) {
			$res  = wp_remote_get(
				add_query_arg(
					array(
						'version' => $wp_version,
						'locale'  => $wp_local_package ? $wp_local_package : 'en_US',
					),
					'https://api.wordpress.org/core/checksums/1.0/'
				),
				array( 'timeout' => 8 )
			);
			$data = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
			$sums = isset( $data['checksums'] ) && is_array( $data['checksums'] ) ? $data['checksums'] : array();
			if ( ! $sums && $wp_local_package ) {
				$res  = wp_remote_get(
					add_query_arg(
						array(
							'version' => $wp_version,
							'locale'  => 'en_US',
						),
						'https://api.wordpress.org/core/checksums/1.0/'
					),
					array( 'timeout' => 8 )
				);
				$data = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
				$sums = isset( $data['checksums'] ) && is_array( $data['checksums'] ) ? $data['checksums'] : array();
			}
			if ( $sums ) {
				set_transient( 'transara_core_sums_' . $wp_version, $sums, WEEK_IN_SECONDS );
			}
		}
		if ( ! $sums ) {
			$s['counts']['core'] = -1;
			return self::sum_failed( $s, 'WordPress' );
		}
		$checked = 0;
		$root    = Transara_Paths::wordpress();
		if ( '' === $root ) {
			$s['counts']['core'] = -1;
			return self::sum_failed( $s, 'WordPress' );
		}
		foreach ( $sums as $file => $md5 ) {
			if ( 0 === strpos( $file, 'wp-content/' ) || in_array( $file, array( 'readme.html', 'license.txt', 'wp-config-sample.php' ), true ) ) {
				continue;
			}
			$path = $root . $file;
			if ( ! is_file( $path ) ) {
				continue;
			}
			++$checked;
			$have = md5_file( $path );
			if ( $have !== $md5 ) {
				/* translators: %s: file */
				$s = self::add( $s, 'core_modified', 'high', $file, __( 'This WordPress file is different from the original.', 'laghavi-transara' ), (string) $have );
			}
		}
		$s['counts']['core'] = $checked;
		return $s;
	}

	/**
	 * Files in wp-admin and wp-includes that WordPress doesn't ship (needs the checksums kept by scan_core()).
	 *
	 * @param array $s State.
	 * @return array
	 */
	private static function core_extra( $s ) {
		global $wp_version;
		$sums = get_transient( 'transara_core_sums_' . $wp_version );
		if ( ! is_array( $sums ) || ! $sums ) {
			return $s;
		}
		$root = Transara_Paths::wordpress();
		if ( '' === $root ) {
			return $s;
		}
		foreach ( array( 'wp-admin', WPINC ) as $dir ) {
			// CATCH_GET_CHILD: an unreadable folder is skipped instead of stopping the scan.
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
			foreach ( $it as $f ) {
				if ( ! $f->isFile() ) {
					continue;
				}
				$rel = $dir . '/' . str_replace( '\\', '/', substr( $f->getPathname(), strlen( $root . $dir ) + 1 ) );
				if ( ! isset( $sums[ $rel ] ) && preg_match( '/\.(php|phtml|js|html?|ico)$/i', $rel ) ) {
					$s = self::add( $s, 'core_unknown', 'medium', $rel, __( 'This file is not part of WordPress. Files added to wp-admin or wp-includes are often left by attackers.', 'laghavi-transara' ), (string) md5_file( $f->getPathname() ) );
				}
			}
		}
		return $s;
	}

	/*
	 * Plugins.
	 */

	/**
	 * Plugins from WordPress.org: slug => [ file, version, dir ].
	 *
	 * @return array
	 */
	private static function org_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$updates = get_site_transient( 'update_plugins' );
		$org     = array();
		foreach ( array( 'response', 'no_update' ) as $k ) {
			if ( is_object( $updates ) && ! empty( $updates->$k ) ) {
				foreach ( $updates->$k as $file => $info ) {
					$info = (object) $info;
					if ( ! empty( $info->slug ) && ( empty( $info->url ) || false !== strpos( (string) $info->url, 'wordpress.org' ) ) ) {
						$org[ $file ] = (string) $info->slug;
					}
				}
			}
		}
		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			if ( isset( $org[ $file ] ) && false !== strpos( $file, '/' ) ) {
				$out[ $org[ $file ] ] = array( $file, (string) $data['Version'], Transara_Paths::plugins() . '/' . dirname( $file ) );
			}
		}
		return $out;
	}

	/**
	 * Plugin files compared with WordPress.org (a few plugins per step).
	 *
	 * @param array $s     State.
	 * @param float $until Stop time.
	 * @return array
	 */
	private static function scan_plugins( $s, $until ) {
		$plugins = array_slice( self::org_plugins(), (int) $s['offset'], null, true );
		foreach ( $plugins as $slug => $p ) {
			if ( microtime( true ) > $until ) {
				return $s;
			}
			++$s['offset'];
			$res  = wp_remote_get( 'https://downloads.wordpress.org/plugin-checksums/' . rawurlencode( $slug ) . '/' . rawurlencode( $p[1] ) . '.json', array( 'timeout' => 8 ) );
			$data = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
			if ( empty( $data['files'] ) || ! is_array( $data['files'] ) ) {
				$s = self::sum_failed( $s, $slug );
				continue;
			}
			$s['counts']['plugins'] = ( isset( $s['counts']['plugins'] ) ? $s['counts']['plugins'] : 0 ) + 1;
			foreach ( $data['files'] as $file => $hash ) {
				$path = $p[2] . '/' . $file;
				if ( ! is_file( $path ) || preg_match( '#(^|/)readme\.txt$#i', $file ) ) {
					continue;
				}
				$have = md5_file( $path );
				$want = isset( $hash['md5'] ) ? (array) $hash['md5'] : array();
				if ( $want && ! in_array( $have, $want, true ) ) {
					/* translators: %s: plugin */
					$s = self::add( $s, 'plugin_modified', 'high', $slug . '/' . $file, sprintf( __( 'This file of %s is different from the version on WordPress.org.', 'laghavi-transara' ), $slug ), (string) $have );
				}
			}
			$s = self::extra_files( $s, $p[2], $data['files'], 'plugin_unknown', $slug );
		}
		$s['step']   = 'themes';
		$s['offset'] = 0;
		return $s;
	}

	/**
	 * PHP files in a WordPress.org plugin or theme folder that its original doesn't have.
	 *
	 * @param array  $s     State.
	 * @param string $dir   Folder.
	 * @param array  $known Relative paths of the original files.
	 * @param string $type  Finding type.
	 * @param string $name  Plugin or theme slug.
	 * @return array
	 */
	private static function extra_files( $s, $dir, $known, $type, $name ) {
		if ( ! is_dir( $dir ) ) {
			return $s;
		}
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
		$n  = 0;
		foreach ( $it as $f ) {
			if ( ! $f->isFile() || ! preg_match( '/\.(php\d?|phtml|phar)$/i', $f->getFilename() ) ) {
				continue;
			}
			$rel = str_replace( '\\', '/', substr( $f->getPathname(), strlen( $dir ) + 1 ) );
			if ( isset( $known[ $rel ] ) ) {
				continue;
			}
			/* translators: %s: plugin or theme */
			$s = self::add( $s, $type, 'medium', $name . '/' . $rel, sprintf( __( 'This PHP file is not part of the original %s from WordPress.org. Added files are often left by attackers.', 'laghavi-transara' ), $name ), (string) md5_file( $f->getPathname() ) );
			if ( ++$n >= 50 ) {
				break;
			}
		}
		return $s;
	}

	/*
	 * Themes.
	 */

	/**
	 * Themes from WordPress.org: slug => [ version, dir ].
	 *
	 * @return array
	 */
	private static function org_themes() {
		$updates = get_site_transient( 'update_themes' );
		$org     = array();
		if ( is_object( $updates ) ) {
			foreach ( array( 'response', 'no_update' ) as $k ) {
				if ( ! empty( $updates->$k ) && is_array( $updates->$k ) ) {
					foreach ( $updates->$k as $slug => $info ) {
						$info = (array) $info;
						if ( empty( $info['url'] ) || false !== strpos( (string) $info['url'], 'wordpress.org' ) ) {
							$org[ $slug ] = true;
						}
					}
				}
			}
		}
		$out = array();
		foreach ( wp_get_themes() as $slug => $theme ) {
			if ( isset( $org[ $slug ] ) ) {
				$out[ $slug ] = array( (string) $theme->get( 'Version' ), $theme->get_stylesheet_directory() );
			}
		}
		return $out;
	}

	/**
	 * Checksums of a WordPress.org theme, read from its official download (kept for a week).
	 *
	 * @param string $slug    Theme.
	 * @param string $version Version.
	 * @return array relative path => md5, or empty.
	 */
	private static function theme_sums( $slug, $version ) {
		$key  = 'transara_theme_sums_' . md5( $slug . $version );
		$sums = get_transient( $key );
		if ( is_array( $sums ) ) {
			return $sums;
		}
		if ( ! class_exists( 'ZipArchive' ) || ! function_exists( 'download_url' ) ) {
			if ( ! function_exists( 'download_url' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			if ( ! class_exists( 'ZipArchive' ) ) {
				return array();
			}
		}
		$tmp = download_url( 'https://downloads.wordpress.org/theme/' . rawurlencode( $slug ) . '.' . rawurlencode( $version ) . '.zip', 10 );
		if ( is_wp_error( $tmp ) ) {
			return array();
		}
		$sums = array();
		$zip  = new ZipArchive();
		if ( true === $zip->open( $tmp ) ) {
			for ( $i = 0; $i < $zip->numFiles; $i++ ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive property.
				$name = (string) $zip->getNameIndex( $i );
				if ( '/' === substr( $name, -1 ) || 0 !== strpos( $name, $slug . '/' ) ) {
					continue;
				}
				$data = $zip->getFromIndex( $i );
				if ( false !== $data ) {
					$rel          = substr( $name, strlen( $slug ) + 1 );
					$sums[ $rel ] = md5( self::theme_header_free( $rel, $data ) );
				}
			}
			$zip->close();
		}
		wp_delete_file( $tmp );
		if ( $sums ) {
			set_transient( $key, $sums, WEEK_IN_SECONDS );
		}
		return $sums;
	}

	/**
	 * Theme stylesheets without the header lines WordPress updates in bundled themes ("Tested up to").
	 *
	 * @param string $file File.
	 * @param string $data Content.
	 * @return string
	 */
	private static function theme_header_free( $file, $data ) {
		if ( preg_match( '/(^|\/)style(\.min)?\.css$/', $file ) ) {
			$data = (string) preg_replace( '/(Tested up to|Requires at least|Requires PHP)\s*:\s*[0-9.]+/i', '', $data );
		}
		return $data;
	}

	/**
	 * Theme files compared with WordPress.org (one theme per step).
	 *
	 * @param array $s     State.
	 * @param float $until Stop time.
	 * @return array
	 */
	private static function scan_themes( $s, $until ) {
		global $wp_version;
		$themes = array_slice( self::org_themes(), (int) $s['offset'], null, true );
		$core   = get_transient( 'transara_core_sums_' . $wp_version );
		$core   = is_array( $core ) ? $core : array();
		foreach ( $themes as $slug => $t ) {
			if ( microtime( true ) > $until ) {
				return $s;
			}
			++$s['offset'];
			$sums = self::theme_sums( $slug, $t[0] );
			if ( ! $sums ) {
				$s = self::sum_failed( $s, $slug );
				continue;
			}
			$s['counts']['themes'] = ( isset( $s['counts']['themes'] ) ? $s['counts']['themes'] : 0 ) + 1;
			foreach ( $sums as $file => $md5 ) {
				$path = $t[1] . '/' . $file;
				if ( ! is_file( $path ) || preg_match( '#(^|/)readme\.txt$#i', $file ) ) {
					continue;
				}
				// Default themes that come with WordPress can be built a little differently from the
				// WordPress.org download; WordPress's own checksums count as original too.
				$bundled = 'wp-content/themes/' . $slug . '/' . $file;
				if ( isset( $core[ $bundled ] ) && md5_file( $path ) === $core[ $bundled ] ) {
					continue;
				}
				$have = md5( self::theme_header_free( $file, (string) file_get_contents( $path ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file to compare it.
				if ( $have !== $md5 ) {
					/* translators: %s: theme */
					$s = self::add( $s, 'theme_modified', 'high', $slug . '/' . $file, sprintf( __( 'This file of the %s theme is different from the version on WordPress.org.', 'laghavi-transara' ), $slug ), (string) $have );
				}
			}
			$s = self::extra_files( $s, $t[1], $sums, 'theme_unknown', $slug );
		}
		$s['step']   = 'list';
		$s['offset'] = 0;
		return $s;
	}

	/*
	 * Malware.
	 */

	/**
	 * Name of a file in the content folder as it is shown and remembered: "wp-content/" and its place in
	 * that folder, wherever the folder is on the server.
	 *
	 * @param string $path Normalised path.
	 * @return string
	 */
	private static function content_rel( $path ) {
		$root = trailingslashit( Transara_Paths::content() );
		return 0 === strpos( $path, $root ) ? 'wp-content/' . substr( $path, strlen( $root ) ) : ltrim( $path, '/' );
	}

	/**
	 * Files in wp-content that can carry code.
	 *
	 * @return string[]
	 */
	private static function content_files() {
		$out   = array();
		$skip  = wp_normalize_path( TRANSARA_DIR );
		$cache = trailingslashit( wp_normalize_path( Transara_Cache::dir() ) );
		// CATCH_GET_CHILD: an unreadable folder (a root-owned backup, for example) is skipped instead of stopping the scan.
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( Transara_Paths::content(), FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
		foreach ( $it as $f ) {
			$path = wp_normalize_path( $f->getPathname() );
			if ( ! $f->isFile() || 0 === strpos( $path, $skip ) || 0 === strpos( $path, $cache ) ) {
				continue;
			}
			$php = (bool) preg_match( '/\.(php\d?|phtml|phar|inc)$/i', $path );
			// Other cache and node_modules folders: only PHP files (they can hold thousands of pages and scripts).
			if ( ! $php && ( false !== strpos( $path, '/cache/' ) || false !== strpos( $path, '/node_modules/' ) ) ) {
				continue;
			}
			if ( ( $php || preg_match( '/\.(js|html?|svg|ico)$/i', $path ) ) && $f->getSize() < 3 * MB_IN_BYTES ) {
				$out[] = $path;
			}
			if ( count( $out ) >= 60000 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * File that holds the list of files to scan (too long for the database on big sites).
	 *
	 * @return string
	 */
	private static function list_file() {
		$dir = self::work_dir();
		if ( ! is_dir( $dir ) && wp_mkdir_p( $dir ) ) {
			Transara_Cache::fs()->put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
			Transara_Cache::fs()->put_contents( $dir . '/index.html', '' );
			Transara_Cache::fs()->put_contents( $dir . '/.htaccess', "Require all denied\n" );
		}
		// A long name that cannot be guessed and no extension, so no web server shows it as a page.
		return $dir . '/' . substr( wp_hash( 'transara-scan-list' ), 0, 32 ) . '.list';
	}

	/**
	 * Transara's private working folder in uploads.
	 *
	 * @return string
	 */
	public static function work_dir() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . 'transara';
	}

	/**
	 * Known malware patterns: name => [ regex, severity ].
	 *
	 * @return array
	 */
	public static function signatures() {
		$sigs = array(
			__( 'Hidden code runs (eval of encoded text)', 'laghavi-transara' ) => array( '/\b(eval|assert)\s*\(\s*(@?\s*(base64_decode|gzinflate|gzuncompress|gzdecode|str_rot13|strrev|hex2bin|convert_uudecode)\s*\()/i', 'high' ),
			__( 'Runs code sent by visitors', 'laghavi-transara' ) => array( '/\b(eval|assert|create_function)\s*\(\s*(@?\s*stripslashes\s*\(\s*)?\$_(POST|GET|REQUEST|COOKIE|SERVER)/i', 'high' ),
			__( 'Runs server commands sent by visitors', 'laghavi-transara' ) => array( '/\b(system|exec|shell_exec|passthru|popen|proc_open|pcntl_exec)\s*\(\s*(@?\s*(base64_decode|stripslashes)\s*\(\s*)?\$_(POST|GET|REQUEST|COOKIE)/i', 'high' ),
			__( 'Calls a function named by visitors', 'laghavi-transara' ) => array( '/\$_(POST|GET|REQUEST|COOKIE)\s*\[[^\]]{1,40}\]\s*\(\s*\$_(POST|GET|REQUEST|COOKIE)/i', 'high' ),
			__( 'Code execution through preg_replace /e', 'laghavi-transara' ) => array( '/preg_replace\s*\(\s*(["\']).{1,80}\/[a-z]*e[a-z]*\1\s*,/i', 'high' ),
			__( 'Known web shell', 'laghavi-transara' )            => array( '/(FilesMan|WSOsetcookie|c99shell|r57shell|b374k|IndoXploit|Shell by|uname -a.{0,40}passthru)/i', 'high' ),
			__( 'Large encoded block run as code', 'laghavi-transara' ) => array( '/(base64_decode|gzinflate|str_rot13)\s*\(\s*["\'][A-Za-z0-9+\/=\\\\]{2000,}["\']/', 'medium' ),
			__( 'Heavily hex-encoded code', 'laghavi-transara' )   => array( '/(\\\\x[0-9a-f]{2}){80,}/i', 'medium' ),
			__( 'Hidden iframe', 'laghavi-transara' )              => array( '/<iframe[^>]+(width|height)\s*=\s*["\']?0["\'\s>][^>]*>/i', 'medium' ),
			__( 'Obfuscated JavaScript writing to the page', 'laghavi-transara' ) => array( '/document\.write\s*\(\s*(unescape|atob|String\.fromCharCode)\s*\(/i', 'medium' ),
		);
		/**
		 * More malware patterns (Transara Pro adds its own).
		 *
		 * @param array $sigs name => [ regex, severity ].
		 */
		return (array) apply_filters( 'transara_scan_signatures', $sigs );
	}

	/**
	 * Search files for malware patterns.
	 *
	 * @param array $s     State.
	 * @param float $until Stop time.
	 * @return array
	 */
	private static function scan_malware( $s, $until ) {
		$raw   = is_file( self::list_file() ) ? (string) Transara_Cache::fs()->get_contents( self::list_file() ) : '';
		$files = '' === $raw ? array() : explode( "\n", $raw );
		$sigs  = self::signatures();
		$up    = wp_normalize_path( wp_upload_dir( null, false )['basedir'] ) . '/';
		$n     = 0;
		$hash  = array();
		while ( $s['offset'] < count( $files ) && $n < self::CHUNK && microtime( true ) < $until ) {
			$path = $files[ $s['offset'] ];
			++$s['offset'];
			++$n;
			if ( ! is_readable( $path ) ) {
				continue;
			}
			$rel    = self::content_rel( $path );
			$code   = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local files to scan them.
			$hash[] = md5( $code ) . ' ' . $rel;
			if ( 0 === strpos( $path, $up ) && preg_match( '/\.(php\d?|phtml|phar)$/i', $path ) && ! preg_match( '#^<\?php\s*(//[^\n]*\s*)?$#', trim( $code ) ) ) {
				$s = self::add( $s, 'upload_php', 'high', $rel, __( 'A PHP file in the uploads folder. Uploads should only hold images and documents.', 'laghavi-transara' ), md5( $code ) );
			}
			foreach ( $sigs as $name => $sig ) {
				if ( preg_match( $sig[0], $code ) ) {
					$s = self::add( $s, 'malware', $sig[1], $rel, $name, md5( $code ) );
					break;
				}
			}
		}
		if ( $hash ) {
			self::append( self::snapshot_file( 'new' ), implode( "\n", $hash ) . "\n" );
		}
		$s['counts']['files'] = (int) $s['offset'];
		if ( $s['offset'] >= count( $files ) ) {
			$s           = self::compare_snapshots( $s );
			$s['step']   = 'vulns';
			$s['offset'] = 0;
		}
		return $s;
	}

	/*
	 * Changed files since the last scan.
	 */

	/**
	 * File with the checksums of the last scan ('old') or of the scan running now ('new').
	 *
	 * @param string $which old or new.
	 * @return string
	 */
	private static function snapshot_file( $which ) {
		self::list_file(); // Makes sure the protected folder exists.
		return self::work_dir() . '/' . substr( wp_hash( 'transara-scan-snapshot-' . $which ), 0, 32 ) . '.list';
	}

	/**
	 * Add text to a file.
	 *
	 * @param string $file File.
	 * @param string $text Text.
	 */
	private static function append( $file, $text ) {
		$old = is_file( $file ) ? (string) Transara_Cache::fs()->get_contents( $file ) : '';
		Transara_Cache::fs()->put_contents( $file, $old . $text );
	}

	/**
	 * Read a checksum file.
	 *
	 * @param string $file File.
	 * @return array relative path => md5.
	 */
	private static function read_snapshot( $file ) {
		$out = array();
		$raw = is_file( $file ) ? (string) Transara_Cache::fs()->get_contents( $file ) : '';
		foreach ( explode( "\n", $raw ) as $line ) {
			if ( strlen( $line ) > 33 ) {
				$out[ substr( $line, 33 ) ] = substr( $line, 0, 32 );
			}
		}
		return $out;
	}

	/**
	 * Versions of plugins and themes, so files changed by an update are not reported.
	 *
	 * @return array folder => version.
	 */
	private static function versions() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			$out[ 'plugins/' . dirname( $file ) ] = (string) $data['Version'];
		}
		foreach ( wp_get_themes() as $slug => $theme ) {
			$out[ 'themes/' . $slug ] = (string) $theme->get( 'Version' );
		}
		return $out;
	}

	/**
	 * Compare this scan's files with the last scan's: new and changed code files that no update explains.
	 *
	 * @param array $s State.
	 * @return array
	 */
	private static function compare_snapshots( $s ) {
		$old_file = self::snapshot_file( 'old' );
		$new_file = self::snapshot_file( 'new' );
		$old      = self::read_snapshot( $old_file );
		$new      = self::read_snapshot( $new_file );
		$was      = get_option( 'transara_scan_versions', array() );
		$now      = self::versions();
		$content  = 'wp-content/';
		if ( $old && is_array( $was ) ) {
			$added   = 0;
			$changed = 0;
			foreach ( $new as $rel => $md5 ) {
				if ( isset( $old[ $rel ] ) && $old[ $rel ] === $md5 ) {
					continue;
				}
				// A plugin or theme that was updated (or installed) since the last scan.
				$inner = 0 === strpos( $rel, $content ) ? substr( $rel, strlen( $content ) ) : $rel;
				$parts = explode( '/', $inner );
				$owner = count( $parts ) > 2 ? $parts[0] . '/' . $parts[1] : '';
				if ( '' !== $owner && isset( $now[ $owner ] ) && ( ! isset( $was[ $owner ] ) || $was[ $owner ] !== $now[ $owner ] ) ) {
					continue;
				}
				if ( isset( $old[ $rel ] ) ) {
					if ( ++$changed <= 50 ) {
						$s = self::add( $s, 'file_changed', 'low', $rel, __( 'This file changed since the last scan, and no update explains it. Check that you or someone you trust changed it.', 'laghavi-transara' ), $md5 );
					}
				} elseif ( preg_match( '/\.(php\d?|phtml|phar)$/i', $rel ) && ++$added <= 50 ) {
					$s = self::add( $s, 'file_added', 'medium', $rel, __( 'A new PHP file appeared since the last scan, and no install or update explains it.', 'laghavi-transara' ), $md5 );
				}
			}
			$s['counts']['changed'] = $changed + $added;
		}
		if ( is_file( $new_file ) ) {
			Transara_Cache::fs()->move( $new_file, $old_file, true );
		}
		update_option( 'transara_scan_versions', $now, false );
		return $s;
	}

	/*
	 * Vulnerabilities.
	 */

	/**
	 * Ask the vulnerability database.
	 *
	 * Only a valid answer is kept (12 hours). When the service cannot be reached or answers with
	 * something unexpected, nothing is cached and null is returned, so the scan can say the check failed
	 * instead of reporting "no vulnerabilities".
	 *
	 * @param string $kind core, plugin or theme.
	 * @param string $slug Slug (or version for core).
	 * @return array|null Vulnerabilities, or null when the check failed.
	 */
	private static function vuln_lookup( $kind, $slug ) {
		$key  = 'transara_vuln_' . md5( $kind . $slug );
		$data = get_transient( $key );
		if ( is_array( $data ) ) {
			return $data;
		}
		$res = wp_remote_get( 'https://www.wpvulnerability.net/' . $kind . '/' . rawurlencode( $slug ) . '/', array( 'timeout' => 8 ) );
		if ( is_wp_error( $res ) ) {
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 404 === $code ) {
			// Not in the database: nothing known.
			$data = array();
		} else {
			$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			if ( 200 !== $code || ! is_array( $body ) || ! array_key_exists( 'data', $body ) || ( ! empty( $body['error'] ) ) ) {
				return null;
			}
			$list = isset( $body['data']['vulnerability'] ) ? $body['data']['vulnerability'] : array();
			if ( null !== $list && ! is_array( $list ) ) {
				return null;
			}
			$data = (array) $list;
		}
		set_transient( $key, $data, 12 * HOUR_IN_SECONDS );
		return $data;
	}

	/**
	 * Whether a version is affected.
	 *
	 * @param string $version Installed version.
	 * @param array  $v       Vulnerability.
	 * @return bool
	 */
	private static function affected( $version, $v ) {
		$op = isset( $v['operator'] ) && is_array( $v['operator'] ) ? $v['operator'] : array();
		$ok = array( 'lt', 'le', 'gt', 'ge', 'eq' );
		if ( ! empty( $op['min_version'] ) && ! empty( $op['min_operator'] ) && in_array( $op['min_operator'], $ok, true ) && ! version_compare( $version, $op['min_version'], $op['min_operator'] ) ) {
			return false;
		}
		if ( ! empty( $op['max_version'] ) && ! empty( $op['max_operator'] ) && in_array( $op['max_operator'], $ok, true ) ) {
			return version_compare( $version, $op['max_version'], $op['max_operator'] );
		}
		return false;
	}

	/**
	 * Check WordPress, plugins and themes (a few items per step, like the other steps).
	 *
	 * @param array $s     State.
	 * @param float $until Stop time.
	 * @return array
	 */
	private static function scan_vulns( $s, $until ) {
		global $wp_version;
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$items = array( array( 'core', $wp_version, 'WordPress', $wp_version ) );
		foreach ( get_plugins() as $file => $p ) {
			$items[] = array( 'plugin', dirname( $file ), $p['Name'], (string) $p['Version'] );
		}
		foreach ( wp_get_themes() as $slug => $t ) {
			$items[] = array( 'theme', $slug, $t->get( 'Name' ), (string) $t->get( 'Version' ) );
		}
		$sev = array(
			'c' => 'high',
			'h' => 'high',
			'm' => 'medium',
			'l' => 'low',
		);
		$n      = isset( $s['vuln_n'] ) ? (int) $s['vuln_n'] : 0;
		$failed = isset( $s['vuln_failed'] ) ? (array) $s['vuln_failed'] : array();
		foreach ( array_slice( $items, (int) $s['offset'] ) as $it ) {
			if ( microtime( true ) > $until ) {
				$s['vuln_n']      = $n;
				$s['vuln_failed'] = $failed;
				return $s;
			}
			++$s['offset'];
			if ( '.' === $it[1] || '' === $it[3] ) {
				continue;
			}
			++$n;
			$found = self::vuln_lookup( $it[0], $it[1] );
			if ( null === $found ) {
				$failed[] = $it[2];
				continue;
			}
			foreach ( $found as $v ) {
				if ( 'core' !== $it[0] && ! self::affected( $it[3], $v ) ) {
					continue;
				}
				$level = isset( $v['impact']['cvss']['severity'] ) && isset( $sev[ $v['impact']['cvss']['severity'] ] ) ? $sev[ $v['impact']['cvss']['severity'] ] : 'medium';
				$name  = isset( $v['name'] ) ? (string) $v['name'] : __( 'Known vulnerability', 'laghavi-transara' );
				$s     = self::add( $s, 'vuln', $level, $it[2] . ' ' . $it[3], self::fix_message( $name, $v ), $name );
			}
		}
		if ( $failed ) {
			$s = self::add(
				$s,
				'vuln_check_failed',
				'medium',
				implode( ', ', array_slice( $failed, 0, 10 ) ) . ( count( $failed ) > 10 ? ' …' : '' ),
				/* translators: %d: number of items */
				sprintf( _n( 'The vulnerability check could not be done for %d item (the vulnerability database did not answer correctly). Run the scan again later.', 'The vulnerability check could not be done for %d items (the vulnerability database did not answer correctly). Run the scan again later.', count( $failed ), 'laghavi-transara' ), count( $failed ) ),
				'vuln_check_failed'
			);
		}
		$s['counts']['vulns']        = $n - count( $failed );
		$s['counts']['vulns_failed'] = count( $failed );
		unset( $s['vuln_n'], $s['vuln_failed'] );
		$s['step']   = 'done';
		$s['offset'] = 0;
		return $s;
	}

	/**
	 * What to do about a vulnerability: which version fixes it, by the database's operator.
	 *
	 * @param string $name Vulnerability.
	 * @param array  $v    Vulnerability data.
	 * @return string
	 */
	private static function fix_message( $name, $v ) {
		$op  = isset( $v['operator'] ) && is_array( $v['operator'] ) ? $v['operator'] : array();
		$max = isset( $op['max_version'] ) ? (string) $op['max_version'] : '';
		if ( ! empty( $op['unfixed'] ) && '0' !== (string) $op['unfixed'] ) {
			/* translators: %s: vulnerability */
			return sprintf( __( '%s. No fixed version is available yet: consider turning it off or replacing it.', 'laghavi-transara' ), $name );
		}
		if ( '' === $max ) {
			return $name;
		}
		$opr = isset( $op['max_operator'] ) ? (string) $op['max_operator'] : '';
		if ( 'lt' === $opr ) {
			/* translators: 1: vulnerability, 2: version */
			return sprintf( __( '%1$s. Fixed in version %2$s: update to %2$s or newer.', 'laghavi-transara' ), $name, $max );
		}
		/* translators: 1: vulnerability, 2: version */
		return sprintf( __( '%1$s. Update to a version newer than %2$s.', 'laghavi-transara' ), $name, $max );
	}

	/**
	 * Alert on findings that were not there in the previous scan.
	 *
	 * @param array $s State.
	 */
	private static function finish( $s ) {
		Transara_Activity::log( 'scan', __( 'Finished', 'laghavi-transara' ), sprintf( /* translators: %d: number */ _n( '%d finding', '%d findings', count( $s['findings'] ), 'laghavi-transara' ), count( $s['findings'] ) ) );
		/**
		 * Fires when a security scan has finished.
		 *
		 * @param array $s Scan state with findings.
		 */
		do_action( 'transara_scan_finished', $s );
		if ( ! Transara_Settings::on( 'alert_scan' ) ) {
			return;
		}
		$new = array_diff_key( self::keyed( $s['findings'] ), array_flip( (array) $s['previous'] ) );
		if ( ! $new ) {
			return;
		}
		$lines = array( __( 'The security scan found something new on your site.', 'laghavi-transara' ) );
		foreach ( array_slice( $new, 0, 15 ) as $f ) {
			$lines[] = '- ' . $f['item'] . ': ' . $f['message'];
		}
		Transara_Alerts::send(
			'scan',
			/* translators: %d: number */
			sprintf( _n( 'Security scan: %d new finding', 'Security scan: %d new findings', count( $new ), 'laghavi-transara' ), count( $new ) ),
			$lines,
			array( 'findings' => array_values( $new ) )
		);
	}

	/*
	 * Admin actions.
	 */

	/**
	 * Scan now.
	 */
	public static function handle_scan() {
		check_admin_referer( 'transara_scan' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-transara' ), 403 );
		}
		if ( ! self::start() ) {
			Transara_Admin::flash( __( 'A scan is running right now. Reload this screen in a minute to see the results.', 'laghavi-transara' ) );
			Transara_Admin::back();
		}
		self::work();
		$s = self::state();
		Transara_Admin::flash( 'done' === $s['status'] ? __( 'Scan finished.', 'laghavi-transara' ) : __( 'The scan continues in the background. Reload this screen in a minute to see the results.', 'laghavi-transara' ) );
		Transara_Admin::back();
	}

	/**
	 * Mark a finding as safe.
	 */
	public static function handle_ignore() {
		check_admin_referer( 'transara_scan_ignore' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-transara' ), 403 );
		}
		$key = isset( $_GET['key'] ) ? preg_replace( '/[^a-f0-9]/', '', sanitize_key( wp_unslash( $_GET['key'] ) ) ) : '';
		if ( '' !== $key ) {
			$ignored         = self::ignored();
			$ignored[ $key ] = true;
			update_option( self::IGNORED, $ignored, false );
			$s             = self::state();
			$s['findings'] = array_values(
				array_filter(
					$s['findings'],
					static function ( $f ) use ( $key ) {
						return $f['key'] !== $key;
					}
				)
			);
			self::save( $s );
		}
		Transara_Admin::flash( __( 'Marked as safe. It is not reported again unless the file changes.', 'laghavi-transara' ) );
		Transara_Admin::back();
	}
}
