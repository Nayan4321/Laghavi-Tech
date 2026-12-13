<?php
/**
 * Fonts and connections: Google Fonts copied into the site (fewer connections, no visitor data sent to
 * Google), text shown while fonts load, early connections to other domains and preloaded fonts.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fonts.
 */
class Transara_Fonts {

	const MAP = 'transara_google_fonts';

	/**
	 * Stylesheets waiting to be copied by the background task.
	 */
	const QUEUE = 'transara_google_fonts_queue';

	/**
	 * Background task that copies Google Fonts.
	 */
	const HOOK = 'transara_google_fonts_copy';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_buffer', array( __CLASS__, 'process' ), 10 );
		add_filter( 'wp_resource_hints', array( __CLASS__, 'hints' ), 10, 2 );
		add_filter( 'wp_preload_resources', array( __CLASS__, 'preload' ) );
		add_action( 'transara_purged_all', array( __CLASS__, 'forget_missing' ) );
		add_action( self::HOOK, array( __CLASS__, 'copy_queued' ) );
	}

	/**
	 * Settings.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'speed',
			array(
				'fonts' => array(
					'title'       => __( 'Fonts and connections', 'laghavi-transara' ),
					'description' => __( 'Fonts from your own site load faster and send no visitor data to Google.', 'laghavi-transara' ),
					'fields'      => array(
						'google_fonts_local' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Host Google Fonts on your site', 'laghavi-transara' ),
							'description' => __( 'Each Google Fonts file your pages use is copied once, in the background, into wp-content/uploads/transara-fonts. Pages use Google\'s files until the copy is ready.', 'laghavi-transara' ),
							'default'     => 0,
						),
						'font_display'       => array(
							'type'        => 'checkbox',
							'label'       => __( 'Show text while Google Fonts load', 'laghavi-transara' ),
							'description' => __( 'Adds display=swap, so text never stays invisible.', 'laghavi-transara' ),
							'default'     => 1,
						),
						'preconnect'         => array(
							'type'        => 'lines',
							'label'       => __( 'Connect early to these domains', 'laghavi-transara' ),
							'description' => __( 'One address per line, for example https://cdn.example.com.', 'laghavi-transara' ),
							'default'     => array(),
						),
						'preload_fonts'      => array(
							'type'        => 'lines',
							'label'       => __( 'Preload these font files', 'laghavi-transara' ),
							'description' => __( 'Full addresses of .woff2 files used at the top of every page, one per line.', 'laghavi-transara' ),
							'default'     => array(),
						),
					),
				),
			),
			'preload'
		);
	}

	/**
	 * Early connections.
	 *
	 * @param array  $urls Hints.
	 * @param string $type Hint type.
	 * @return array
	 */
	public static function hints( $urls, $type ) {
		if ( 'preconnect' === $type ) {
			foreach ( Transara_Settings::lines( 'preconnect' ) as $url ) {
				$urls[] = array(
					'href' => esc_url_raw( $url ),
					'crossorigin',
				);
			}
		}
		if ( Transara_Settings::on( 'google_fonts_local' ) && in_array( $type, array( 'preconnect', 'dns-prefetch' ), true ) ) {
			$urls = array_values(
				array_filter(
					$urls,
					static function ( $u ) {
						$href = is_array( $u ) ? ( isset( $u['href'] ) ? $u['href'] : '' ) : $u;
						return false === strpos( (string) $href, 'fonts.googleapis.com' ) && false === strpos( (string) $href, 'fonts.gstatic.com' );
					}
				)
			);
		}
		return $urls;
	}

	/**
	 * Preloaded fonts, printed by WordPress (wp_preload_resources).
	 *
	 * @param array $resources Resources.
	 * @return array
	 */
	public static function preload( $resources ) {
		if ( ! is_array( $resources ) ) {
			$resources = array();
		}
		foreach ( Transara_Settings::lines( 'preload_fonts' ) as $url ) {
			$ext         = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
			$resources[] = array(
				'href'        => esc_url_raw( $url ),
				'as'          => 'font',
				'type'        => in_array( $ext, array( 'woff2', 'woff', 'ttf', 'otf' ), true ) ? 'font/' . $ext : 'font/woff2',
				'crossorigin' => 'anonymous',
			);
		}
		return $resources;
	}

	/**
	 * Google Fonts links in the page.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function process( $html ) {
		$local = Transara_Settings::on( 'google_fonts_local' );
		$swap  = Transara_Settings::on( 'font_display' );
		if ( ( ! $local && ! $swap ) || false === strpos( $html, 'fonts.googleapis.com' ) ) {
			return $html;
		}
		$queued = 0;
		return (string) preg_replace_callback(
			'#<link\b[^>]*fonts\.googleapis\.com/css[^>]*>#i',
			static function ( $m ) use ( $local, $swap, &$queued ) {
				$tag  = $m[0];
				$href = html_entity_decode( (string) Transara_Html::attr( $tag, 'href' ), ENT_QUOTES );
				if ( 0 === strpos( $href, '//' ) ) {
					$href = 'https:' . $href;
				}
				if ( ! self::is_google_css( $href ) ) {
					return $tag;
				}
				if ( $swap && false === strpos( $href, 'display=' ) ) {
					// Appended as text: add_query_arg() would keep only one of several family= parameters.
					$href .= ( false === strpos( $href, '?' ) ? '?' : '&' ) . 'display=swap';
				}
				if ( $local ) {
					$copy = self::local_copy( $href );
					if ( '' !== $copy ) {
						return Transara_Html::remove( Transara_Html::set( $tag, 'href', $copy ), 'crossorigin' );
					}
					// Not copied yet: the copy is made in the background, and Google's file is used until then.
					if ( $queued < 5 && self::queue( $href ) ) {
						++$queued;
					}
				}
				return Transara_Html::set( $tag, 'href', $href );
			},
			$html
		);
	}

	/**
	 * Whether an address is a Google Fonts stylesheet (https://fonts.googleapis.com/css or /css2).
	 *
	 * @param string $href Address.
	 * @return bool
	 */
	private static function is_google_css( $href ) {
		$parts = wp_parse_url( $href );
		return is_array( $parts )
			&& isset( $parts['host'], $parts['path'] )
			&& 'fonts.googleapis.com' === strtolower( $parts['host'] )
			&& in_array( strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' ), array( 'http', 'https' ), true )
			&& ! isset( $parts['port'] ) && ! isset( $parts['user'] )
			&& (bool) preg_match( '#^/css2?$#', $parts['path'] );
	}

	/**
	 * Key of a stylesheet's copy.
	 *
	 * @param string $href Google Fonts address.
	 * @return string
	 */
	private static function key( $href ) {
		return substr( md5( $href ), 0, 12 );
	}

	/**
	 * Add a stylesheet to the background copy queue.
	 *
	 * @param string $href Google Fonts address.
	 * @return bool Whether it was added now.
	 */
	private static function queue( $href ) {
		$key = self::key( $href );
		if ( get_transient( 'transara_gf_fail_' . $key ) ) {
			return false;
		}
		$queue = get_option( self::QUEUE, array() );
		$queue = is_array( $queue ) ? $queue : array();
		if ( ! isset( $queue[ $key ] ) ) {
			if ( count( $queue ) >= 20 ) {
				return false;
			}
			$queue[ $key ] = $href;
			update_option( self::QUEUE, $queue, false );
		}
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time(), self::HOOK );
		}
		return true;
	}

	/**
	 * Background task: copy the queued stylesheets.
	 */
	public static function copy_queued() {
		// One run at a time; a second run started meanwhile leaves the work to the first.
		if ( get_transient( 'transara_gf_lock' ) ) {
			return;
		}
		set_transient( 'transara_gf_lock', 1, 15 * MINUTE_IN_SECONDS );
		$queue = get_option( self::QUEUE, array() );
		delete_option( self::QUEUE );
		foreach ( is_array( $queue ) ? array_slice( $queue, 0, 5, true ) : array() as $href ) {
			if ( is_string( $href ) && self::is_google_css( $href ) ) {
				self::make_copy( $href );
			}
		}
		delete_transient( 'transara_gf_lock' );
	}

	/**
	 * Folder for copied fonts.
	 *
	 * @return array dir, url.
	 */
	private static function location() {
		$up = wp_upload_dir( null, false );
		return array( $up['basedir'] . '/transara-fonts', set_url_scheme( $up['baseurl'] . '/transara-fonts' ) );
	}

	/**
	 * Address of the local copy of a Google Fonts stylesheet, or '' when there is none yet.
	 *
	 * @param string $href Google Fonts address.
	 * @return string Local URL or ''.
	 */
	public static function local_copy( $href ) {
		list( $dir, $url ) = self::location();
		$key               = self::key( $href );
		$map               = get_option( self::MAP, array() );
		if ( is_array( $map ) && isset( $map[ $key ] ) && is_file( $dir . '/' . $key . '/fonts.css' ) ) {
			return $url . '/' . $key . '/fonts.css';
		}
		return '';
	}

	/**
	 * Copy a Google Fonts stylesheet and its font files into the site.
	 *
	 * @param string $href Google Fonts address.
	 * @return bool
	 */
	private static function make_copy( $href ) {
		list( $dir ) = self::location();
		$key         = self::key( $href );
		if ( '' !== self::local_copy( $href ) || get_transient( 'transara_gf_fail_' . $key ) ) {
			return false;
		}
		$res = wp_safe_remote_get(
			$href,
			array(
				'timeout'     => 10,
				'redirection' => 0,
				// A current browser's name, so Google sends woff2 files.
				'user-agent'  => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
			)
		);
		$css = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
		if ( '' === $css || ! preg_match_all( '#url\((https://fonts\.gstatic\.com/[^)]+)\)#', $css, $files ) ) {
			set_transient( 'transara_gf_fail_' . $key, 1, HOUR_IN_SECONDS );
			return false;
		}
		if ( ! wp_mkdir_p( $dir . '/' . $key ) ) {
			return false;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$fs = Transara_Cache::fs();
		foreach ( array_values( array_unique( $files[1] ) ) as $i => $remote ) {
			$name = $i . '-' . sanitize_file_name( basename( (string) wp_parse_url( $remote, PHP_URL_PATH ) ) );
			$tmp  = download_url( $remote, 15 );
			if ( is_wp_error( $tmp ) ) {
				set_transient( 'transara_gf_fail_' . $key, 1, HOUR_IN_SECONDS );
				return false;
			}
			$fs->move( $tmp, $dir . '/' . $key . '/' . $name, true );
			$css = str_replace( $remote, $name, $css );
		}
		$fs->put_contents( $dir . '/' . $key . '/fonts.css', '/* Google Fonts copied by Transara from ' . esc_url_raw( $href ) . " */\n" . $css );
		$map         = get_option( self::MAP, array() );
		$map         = is_array( $map ) ? $map : array();
		$map[ $key ] = $href;
		update_option( self::MAP, $map, false );
		return true;
	}

	/**
	 * Forget copies whose files were removed.
	 */
	public static function forget_missing() {
		$map = get_option( self::MAP, array() );
		if ( ! is_array( $map ) ) {
			return;
		}
		list( $dir ) = self::location();
		foreach ( array_keys( $map ) as $key ) {
			if ( ! is_file( $dir . '/' . $key . '/fonts.css' ) ) {
				unset( $map[ $key ] );
			}
		}
		update_option( self::MAP, $map, false );
	}
}
