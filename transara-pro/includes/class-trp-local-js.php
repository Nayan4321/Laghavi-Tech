<?php
/**
 * Local tracking scripts: Google tag (gtag.js), Google Tag Manager, Meta Pixel (fbevents.js), Universal
 * Analytics (analytics.js) and Microsoft Clarity are copied to this site and served from it, which saves
 * a connection to another server. The copies are refreshed daily. When a copy is missing the original
 * address stays, so tracking never stops.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Local tracking scripts.
 */
class TRP_Local_Js {

	const OPTION = 'trp_local_js_files';
	const HOOK   = 'trp_local_js_refresh';
	const DIR    = 'transara-local';
	const MAX    = 20;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_buffer', array( __CLASS__, 'rewrite' ), 45 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( self::HOOK, array( __CLASS__, 'refresh' ) );
		add_action( 'transara_section_after', array( __CLASS__, 'status' ) );
		add_action( 'admin_post_trp_local_js_now', array( __CLASS__, 'handle_now' ) );
	}

	/**
	 * Stop the daily refresh.
	 */
	public static function deactivate() {
		wp_unschedule_hook( self::HOOK );
	}

	/**
	 * Remove the copies, the list and the scheduled refresh.
	 */
	public static function uninstall() {
		wp_unschedule_hook( self::HOOK );
		delete_option( self::OPTION );
		$saved = get_option( 'transara_settings' );
		if ( is_array( $saved ) && isset( $saved['trp_local_js'] ) ) {
			unset( $saved['trp_local_js'] );
			update_option( 'transara_settings', $saved );
		}
		list( $dir ) = self::location();
		if ( is_dir( $dir ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			$fs = new WP_Filesystem_Direct( null );
			$fs->delete( $dir, true );
		}
	}

	/**
	 * Settings in Transara › Speed.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'speed',
			array(
				'trp_local_js' => array(
					'title'       => __( 'Host tracking scripts on your site (Pro)', 'transara-pro' ),
					'description' => __( 'Google Analytics / Google tag, Google Tag Manager, Meta Pixel and Microsoft Clarity scripts are downloaded from Google, Meta and Microsoft once a day and served from your own site. Tracking keeps working the same way; the data is still sent to those services.', 'transara-pro' ),
					'fields'      => array(
						'trp_local_js' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Serve tracking scripts from this site', 'transara-pro' ),
							'description' => __( 'Your choice: turn this on only if you are happy for your site to download these scripts from Google, Meta and Microsoft every day. If a download fails, the last good copy is used; if there is none, the original address stays.', 'transara-pro' ),
							'default'     => 0,
						),
					),
				),
			)
		);
	}

	/**
	 * Daily refresh while the feature is on.
	 */
	public static function schedule() {
		$on   = Transara_Settings::on( 'trp_local_js' );
		$next = wp_next_scheduled( self::HOOK );
		if ( $on && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		} elseif ( ! $on && $next ) {
			wp_unschedule_hook( self::HOOK );
		}
	}

	/**
	 * Folder and address of the copies.
	 *
	 * @return array dir, url.
	 */
	private static function location() {
		$up = wp_upload_dir( null, false );
		return array( $up['basedir'] . '/' . self::DIR, set_url_scheme( $up['baseurl'] . '/' . self::DIR ) );
	}

	/**
	 * Saved list: key => [ url, status, updated, checked, error, size, seen ].
	 *
	 * @return array
	 */
	public static function files() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Local address of a script, or '' when there is no copy yet (the script is then added to the list).
	 *
	 * @param string $key    File key.
	 * @param string $remote Original address.
	 * @return string
	 */
	private static function local( $key, $remote ) {
		$key               = sanitize_file_name( $key );
		list( $dir, $url ) = self::location();
		$file              = $dir . '/' . $key . '.js';
		$list              = self::files();
		if ( ! isset( $list[ $key ] ) || $list[ $key ]['seen'] < time() - DAY_IN_SECONDS ) {
			if ( ! isset( $list[ $key ] ) && count( $list ) >= self::MAX ) {
				return '';
			}
			$list[ $key ] = array_merge(
				array(
					'url'     => $remote,
					'status'  => 'waiting',
					'updated' => 0,
					'checked' => 0,
					'error'   => '',
					'size'    => 0,
				),
				isset( $list[ $key ] ) ? $list[ $key ] : array(),
				array( 'seen' => time() )
			);
			update_option( self::OPTION, $list, false );
			if ( ! is_file( $file ) && ! wp_next_scheduled( self::HOOK, array( 'new' ) ) ) {
				wp_schedule_single_event( time() + 30, self::HOOK, array( 'new' ) );
			}
		}
		return is_file( $file ) ? $url . '/' . $key . '.js?ver=' . filemtime( $file ) : '';
	}

	/**
	 * Point tracking scripts at the local copies.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function rewrite( $html ) {
		if ( ! Transara_Settings::on( 'trp_local_js' ) || ! preg_match( '#googletagmanager\.com|connect\.facebook\.net|google-analytics\.com|clarity\.ms#i', $html ) ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'#<script\b[^>]*>.*?</script\s*>|<link\b[^>]*>#is',
			static function ( $m ) {
				return self::rewrite_tag( $m[0] );
			},
			$html
		);
	}

	/**
	 * One script or link tag.
	 *
	 * @param string $tag Tag.
	 * @return string
	 */
	private static function rewrite_tag( $tag ) {
		if ( ! preg_match( '#googletagmanager\.com|connect\.facebook\.net|google-analytics\.com|clarity\.ms#i', $tag ) ) {
			return $tag;
		}
		// Tag Manager's snippet builds the address from the container ID ('…gtm.js?id='+i+dl).
		if ( preg_match( '#(["\'])https://www\.googletagmanager\.com/gtm\.js\?id=\1\s*\+\s*i\s*\+\s*dl#', $tag, $snip ) && preg_match( '#,\s*(["\'])dataLayer\1\s*,\s*(["\'])(GTM-[A-Z0-9]+)\2\s*\)#', $tag, $id ) ) {
			$local = self::local( 'gtm-' . $id[3], 'https://www.googletagmanager.com/gtm.js?id=' . $id[3] );
			if ( '' !== $local ) {
				$tag = str_replace( $snip[0], $snip[1] . esc_url_raw( $local ) . $snip[1], $tag );
			}
		}
		// Clarity's snippet builds it the same way ("https://www.clarity.ms/tag/"+i).
		if ( preg_match( '#(["\'])https://www\.clarity\.ms/tag/\1\s*\+\s*i\b#', $tag, $snip ) && preg_match( '#(["\'])clarity\1\s*,\s*(["\'])script\2\s*,\s*(["\'])([a-z0-9]{6,16})\3#i', $tag, $id ) ) {
			$local = self::local( 'clarity-' . strtolower( $id[4] ), 'https://www.clarity.ms/tag/' . $id[4] );
			if ( '' !== $local ) {
				$tag = str_replace( $snip[0], $snip[1] . esc_url_raw( $local ) . $snip[1], $tag );
			}
		}
		// Full addresses, in src="" or as a string in an inline loader.
		$patterns = array(
			'#(?:https?:)?//(?:www\.)?googletagmanager\.com/gtag/js\?id=([A-Za-z0-9_\-]+)(?![A-Za-z0-9_\-&]|&amp;)#' => 'gtag',
			'#(?:https?:)?//(?:www\.)?googletagmanager\.com/gtm\.js\?id=(GTM-[A-Z0-9]+)(?![A-Za-z0-9_\-&]|&amp;)#'  => 'gtm',
			'#(?:https?:)?//connect\.facebook\.net/([a-z]{2}_[A-Z]{2})/fbevents\.js(?![\w?])#'                  => 'fbevents',
			'#(?:https?:)?//(?:www|ssl)\.google-analytics\.com/analytics\.js(?![\w?])#'                         => 'analytics',
			'#(?:https?:)?//www\.clarity\.ms/tag/([a-z0-9]{6,16})(?![\w?/])#i'                                   => 'clarity',
		);
		foreach ( $patterns as $regex => $kind ) {
			$tag = (string) preg_replace_callback(
				$regex,
				static function ( $u ) use ( $kind ) {
					switch ( $kind ) {
						case 'gtag':
							$local = self::local( 'gtag-' . $u[1], 'https://www.googletagmanager.com/gtag/js?id=' . $u[1] );
							break;
						case 'gtm':
							$local = self::local( 'gtm-' . $u[1], 'https://www.googletagmanager.com/gtm.js?id=' . $u[1] );
							break;
						case 'fbevents':
							$local = self::local( 'fbevents-' . $u[1], 'https://connect.facebook.net/' . $u[1] . '/fbevents.js' );
							break;
						case 'analytics':
							$local = self::local( 'analytics', 'https://www.google-analytics.com/analytics.js' );
							break;
						default:
							$local = self::local( 'clarity-' . strtolower( $u[1] ), 'https://www.clarity.ms/tag/' . $u[1] );
					}
					return '' !== $local ? esc_url_raw( $local ) : $u[0];
				},
				$tag
			);
		}
		return $tag;
	}

	/**
	 * Download one script. The old copy stays when the download fails.
	 *
	 * @param string $key File key.
	 * @param array  $row List entry.
	 * @return array Updated entry.
	 */
	private static function download( $key, $row ) {
		list( $dir )    = self::location();
		$file           = $dir . '/' . $key . '.js';
		$row['checked'] = time();
		$res            = wp_safe_remote_get(
			$row['url'],
			array(
				'timeout'    => 15,
				'user-agent' => 'Mozilla/5.0 (compatible; TransaraPro)',
			)
		);
		$code           = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		$body           = is_wp_error( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
		$err            = '';
		if ( is_wp_error( $res ) ) {
			$err = $res->get_error_message();
		} elseif ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			$err = sprintf( __( 'The server answered with code %d.', 'transara-pro' ), $code );
		} elseif ( strlen( $body ) < 50 || strlen( $body ) > 3 * MB_IN_BYTES || '<' === substr( ltrim( $body ), 0, 1 ) ) {
			$err = __( 'The download was not a script.', 'transara-pro' );
		}
		if ( '' === $err ) {
			$fs = Transara_Cache::fs();
			if ( ! wp_mkdir_p( $dir ) ) {
				$err = __( 'The uploads folder is not writable.', 'transara-pro' );
			} else {
				if ( ! is_file( $dir . '/index.php' ) ) {
					$fs->put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
				}
				$tmp = $file . '.' . wp_generate_password( 6, false ) . '.tmp';
				if ( $fs->put_contents( $tmp, $body ) && $fs->move( $tmp, $file, true ) ) {
					$row['status']  = 'ok';
					$row['updated'] = time();
					$row['size']    = strlen( $body );
					$row['error']   = '';
					return $row;
				}
				if ( is_file( $tmp ) ) {
					wp_delete_file( $tmp );
				}
				$err = __( 'The file could not be saved.', 'transara-pro' );
			}
		}
		$row['status'] = is_file( $file ) ? 'stale' : 'failed';
		$row['error']  = wp_strip_all_tags( $err );
		return $row;
	}

	/**
	 * Refresh the copies (daily), or fetch only the missing ones ('new').
	 *
	 * @param string $which 'new' for missing copies only.
	 * @return array Counts: ok, failed.
	 */
	public static function refresh( $which = '' ) {
		$list  = self::files();
		$count = array(
			'ok'     => 0,
			'failed' => 0,
		);
		if ( ! $list ) {
			return $count;
		}
		list( $dir ) = self::location();
		$created     = false;
		$start       = time();
		foreach ( $list as $key => $row ) {
			$file = $dir . '/' . $key . '.js';
			// Scripts no longer on the site for 30 days are removed.
			if ( $row['seen'] < time() - 30 * DAY_IN_SECONDS ) {
				if ( is_file( $file ) ) {
					wp_delete_file( $file );
				}
				unset( $list[ $key ] );
				continue;
			}
			if ( ( 'new' === $which && is_file( $file ) ) || time() - $start > 40 ) {
				continue;
			}
			$had          = is_file( $file );
			$list[ $key ] = self::download( $key, $row );
			if ( 'ok' === $list[ $key ]['status'] ) {
				++$count['ok'];
				$created = $created || ! $had;
			} else {
				++$count['failed'];
			}
		}
		update_option( self::OPTION, $list, false );
		// Cached pages still point at the original addresses: clear them so they use the new copies.
		if ( $created ) {
			Transara_Cache::purge_all();
		}
		return $count;
	}

	/**
	 * Download now (button below the setting).
	 */
	public static function handle_now() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_local_js_now' );
		$count = self::refresh();
		if ( ! $count['ok'] && ! $count['failed'] ) {
			Transara_Admin::flash( __( 'No tracking scripts found yet. They are found when visitors open your pages.', 'transara-pro' ), 'info' );
		} elseif ( $count['failed'] ) {
			/* translators: 1: scripts downloaded, 2: scripts that failed. */
			Transara_Admin::flash( sprintf( __( '%1$d scripts downloaded, %2$d failed. Failed scripts keep their last copy or the original address.', 'transara-pro' ), $count['ok'], $count['failed'] ), 'warning' );
		} else {
			/* translators: %d: scripts downloaded. */
			Transara_Admin::flash( sprintf( __( '%d scripts downloaded.', 'transara-pro' ), $count['ok'] ) );
		}
		Transara_Admin::back( 'transara-speed' );
	}

	/**
	 * List of found scripts below the setting.
	 *
	 * @param string $section Section.
	 */
	public static function status( $section ) {
		if ( 'trp_local_js' !== $section ) {
			return;
		}
		$list = self::files();
		if ( ! $list ) {
			echo '<p class="description">' . esc_html__( 'No tracking scripts found yet. They are found when visitors open your pages while this is on.', 'transara-pro' ) . '</p>';
			return;
		}
		$labels = array(
			'ok'      => array( __( 'Served from your site', 'transara-pro' ), 'is-ok' ),
			'stale'   => array( __( 'Last update failed, older copy in use', 'transara-pro' ), 'is-warn' ),
			'failed'  => array( __( 'Download failed, original address in use', 'transara-pro' ), 'is-bad' ),
			'waiting' => array( __( 'Waiting for the first download', 'transara-pro' ), '' ),
		);
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Script', 'transara-pro' ) . '</th><th>' . esc_html__( 'Status', 'transara-pro' ) . '</th><th>' . esc_html__( 'Updated', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $list as $row ) {
			$label = isset( $labels[ $row['status'] ] ) ? $labels[ $row['status'] ] : array( $row['status'], '' );
			echo '<tr><td><code>' . esc_html( $row['url'] ) . '</code></td><td><span class="transara-pill ' . esc_attr( $label[1] ) . '">' . esc_html( $label[0] ) . '</span>' . ( '' !== $row['error'] ? '<br><span class="description">' . esc_html( $row['error'] ) . '</span>' : '' ) . '</td><td>' . esc_html( $row['updated'] ? wp_date( get_option( 'date_format' ) . ' H:i', (int) $row['updated'] ) : '–' ) . '</td></tr>';
		}
		echo '</tbody></table><p>' . Transara_Admin::action_button( 'trp_local_js_now', __( 'Download now', 'transara-pro' ), 'secondary' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
	}
}
