<?php
/**
 * Visitor IP address and approximate location (city, region, country).
 *
 * Sources, all on your own server: Cloudflare's visitor location headers, a MaxMind GeoLite2 City
 * database file, and WooCommerce's geolocation. No visitor IP address is sent to any outside service.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Geolocation.
 */
class Parichaya_Geo {

	const DB_URL  = 'https://download.maxmind.com/geoip/databases/GeoLite2-City/download?suffix=tar.gz';
	const STATUS  = 'parichaya_geo_status';
	const CRON    = 'parichaya_geo_update';
	const DB_FILE = 'GeoLite2-City.mmdb';

	/**
	 * Cloudflare's published address ranges (https://www.cloudflare.com/ips/).
	 *
	 * @var string[]
	 */
	private static $cloudflare = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( self::CRON, array( __CLASS__, 'update_database' ) );
		add_action( 'admin_post_parichaya_geo_update', array( __CLASS__, 'manual_update' ) );
		$keyed = '' !== Parichaya_Settings::get( 'maxmind_key' );
		$next  = wp_next_scheduled( self::CRON );
		if ( $keyed && ! $next ) {
			wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'weekly', self::CRON );
		} elseif ( ! $keyed && $next ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/**
	 * Is an address inside a CIDR range?
	 *
	 * @param string $ip   Address.
	 * @param string $cidr Range.
	 * @return bool
	 */
	public static function in_range( $ip, $cidr ) {
		list( $net, $bits ) = array_pad( explode( '/', $cidr, 2 ), 2, '' );
		$a                  = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
		$b                  = @inet_pton( $net ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
		if ( false === $a || false === $b || strlen( $a ) !== strlen( $b ) ) {
			return false;
		}
		$bits  = '' === $bits ? strlen( $a ) * 8 : (int) $bits;
		$bytes = intdiv( $bits, 8 );
		if ( substr( $a, 0, $bytes ) !== substr( $b, 0, $bytes ) ) {
			return false;
		}
		$rest = $bits % 8;
		if ( ! $rest ) {
			return true;
		}
		$mask = ( 0xff << ( 8 - $rest ) ) & 0xff;
		return ( ord( $a[ $bytes ] ) & $mask ) === ( ord( $b[ $bytes ] ) & $mask );
	}

	/**
	 * Did this request come through Cloudflare? (Checked against Cloudflare's own addresses, so the
	 * headers cannot be faked by a visitor connecting directly.)
	 *
	 * @return bool
	 */
	public static function via_cloudflare() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( '' === $remote || empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			return false;
		}
		/**
		 * Cloudflare address ranges.
		 *
		 * @param string[] $ranges CIDR ranges.
		 */
		foreach ( (array) apply_filters( 'parichaya_cloudflare_ranges', self::$cloudflare ) as $cidr ) {
			if ( self::in_range( $remote, $cidr ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The visitor's IP address.
	 *
	 * @return string
	 */
	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( self::via_cloudflare() && isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		} else {
			$header = Parichaya_Settings::get( 'ip_header' );
			$key    = 'x-real-ip' === $header ? 'HTTP_X_REAL_IP' : ( 'x-forwarded-for' === $header ? 'HTTP_X_FORWARDED_FOR' : '' );
			if ( $key && ! empty( $_SERVER[ $key ] ) ) {
				// The left-most address is the visitor; the rest are proxies.
				$first = trim( current( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) ) ) );
				if ( filter_var( $first, FILTER_VALIDATE_IP ) ) {
					$ip = $first;
				}
			}
		}
		/**
		 * The visitor's IP address.
		 *
		 * @param string $ip Address.
		 */
		$ip = (string) apply_filters( 'parichaya_visitor_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * Country name from an ISO code.
	 *
	 * @param string $code Two letters.
	 * @return string
	 */
	public static function country_name( $code ) {
		static $list = null;
		$code        = strtoupper( (string) $code );
		if ( ! preg_match( '/^[A-Z]{2}$/', $code ) || in_array( $code, array( 'XX', 'T1' ), true ) ) {
			return '';
		}
		if ( function_exists( 'WC' ) && WC()->countries ) {
			$wc = WC()->countries->get_countries();
			if ( isset( $wc[ $code ] ) ) {
				return html_entity_decode( $wc[ $code ], ENT_QUOTES, 'UTF-8' );
			}
		}
		if ( null === $list ) {
			$list = include PARICHAYA_DIR . 'includes/countries.php';
		}
		return isset( $list[ $code ] ) ? $list[ $code ] : $code;
	}

	/**
	 * Path of the GeoLite2 City database.
	 *
	 * @return string
	 */
	public static function db_path() {
		$up = wp_upload_dir( null, false );
		/**
		 * Where the MaxMind GeoLite2 City (or GeoIP2 City) database is.
		 *
		 * @param string $path File path.
		 */
		return (string) apply_filters( 'parichaya_mmdb_path', trailingslashit( $up['basedir'] ) . 'parichaya/' . self::DB_FILE );
	}

	/**
	 * Name in the site's language when the database has it, else English.
	 *
	 * @param array $names Names by language.
	 * @return string
	 */
	private static function pick( $names ) {
		if ( ! is_array( $names ) ) {
			return '';
		}
		$loc = str_replace( '_', '-', get_locale() );
		foreach ( array( $loc, substr( $loc, 0, 2 ), 'en' ) as $l ) {
			if ( ! empty( $names[ $l ] ) && is_string( $names[ $l ] ) ) {
				return $names[ $l ];
			}
		}
		return '';
	}

	/**
	 * Look an address up in the database file.
	 *
	 * @param string $ip Address.
	 * @return array city, region, country.
	 */
	public static function from_database( $ip ) {
		$file = self::db_path();
		if ( '' === $ip || ! is_readable( $file ) ) {
			return array();
		}
		try {
			$db  = new Parichaya_Mmdb( $file );
			$rec = $db->get( $ip );
		} catch ( Exception $e ) {
			return array();
		}
		if ( ! $rec ) {
			return array();
		}
		$country = isset( $rec['country'] ) ? $rec['country'] : ( isset( $rec['registered_country'] ) ? $rec['registered_country'] : array() );
		return array(
			'city'    => isset( $rec['city']['names'] ) ? self::pick( $rec['city']['names'] ) : '',
			'region'  => isset( $rec['subdivisions'][0]['names'] ) ? self::pick( $rec['subdivisions'][0]['names'] ) : '',
			'country' => isset( $country['names'] ) ? self::pick( $country['names'] ) : ( isset( $country['iso_code'] ) ? self::country_name( $country['iso_code'] ) : '' ),
		);
	}

	/**
	 * Cloudflare's location headers (country is on by default; city and region need the
	 * "Add visitor location headers" managed transform).
	 *
	 * @return array
	 */
	public static function from_cloudflare() {
		if ( ! self::via_cloudflare() ) {
			return array();
		}
		$h = function ( $k ) {
			return isset( $_SERVER[ $k ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $k ] ) ) : '';
		};
		return array(
			'city'    => $h( 'HTTP_CF_IPCITY' ),
			'region'  => $h( 'HTTP_CF_REGION' ),
			'country' => self::country_name( $h( 'HTTP_CF_IPCOUNTRY' ) ),
		);
	}

	/**
	 * WooCommerce's geolocation (country, and region where its provider gives one).
	 *
	 * @param string $ip Address.
	 * @return array
	 */
	public static function from_woocommerce( $ip ) {
		if ( '' === $ip || ! class_exists( 'WC_Geolocation' ) ) {
			return array();
		}
		try {
			$g = WC_Geolocation::geolocate_ip( $ip, true, false );
		} catch ( Exception $e ) {
			return array();
		}
		$cc     = isset( $g['country'] ) ? $g['country'] : '';
		$region = isset( $g['state'] ) ? (string) $g['state'] : '';
		if ( '' !== $region && $cc && WC()->countries ) {
			$states = WC()->countries->get_states( $cc );
			if ( is_array( $states ) && isset( $states[ $region ] ) ) {
				$region = html_entity_decode( $states[ $region ], ENT_QUOTES, 'UTF-8' );
			}
		}
		return array(
			'city'    => isset( $g['city'] ) ? (string) $g['city'] : '',
			'region'  => $region,
			'country' => self::country_name( $cc ),
		);
	}

	/**
	 * Approximate location of an address. Each source fills what the earlier ones left empty.
	 *
	 * @param string $ip Address.
	 * @return array city, region, country.
	 */
	public static function locate( $ip ) {
		$out     = array(
			'city'    => '',
			'region'  => '',
			'country' => '',
		);
		$private = '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		$sources = array( self::from_cloudflare() );
		if ( ! $private ) {
			$sources[] = self::from_database( $ip );
		}
		$need = function () use ( &$out ) {
			return '' === $out['city'] || '' === $out['region'] || '' === $out['country'];
		};
		foreach ( $sources as $src ) {
			foreach ( $out as $k => $v ) {
				if ( '' === $v && ! empty( $src[ $k ] ) ) {
					$out[ $k ] = $src[ $k ];
				}
			}
		}
		if ( ! $private && $need() ) {
			foreach ( self::from_woocommerce( $ip ) as $k => $v ) {
				if ( '' === $out[ $k ] && '' !== $v ) {
					$out[ $k ] = $v;
				}
			}
		}
		/**
		 * Approximate location of a visitor.
		 *
		 * @param array  $out city, region, country.
		 * @param string $ip  Address.
		 */
		$out = (array) apply_filters( 'parichaya_locate', $out, $ip );
		foreach ( array( 'city', 'region', 'country' ) as $k ) {
			$out[ $k ] = isset( $out[ $k ] ) ? substr( sanitize_text_field( (string) $out[ $k ] ), 0, 100 ) : '';
		}
		return $out;
	}

	/**
	 * "City, Region, Country" (empty parts left out).
	 *
	 * @param object|array $row Visitor.
	 * @return string
	 */
	public static function label( $row ) {
		$row   = (array) $row;
		$parts = array();
		foreach ( array( 'city', 'region', 'country' ) as $k ) {
			if ( ! empty( $row[ $k ] ) && ! in_array( $row[ $k ], $parts, true ) ) {
				$parts[] = $row[ $k ];
			}
		}
		return implode( ', ', $parts );
	}

	/**
	 * IP and location for the current visitor, as the owner's settings allow.
	 *
	 * @return array ip, city, region, country.
	 */
	public static function visitor() {
		$ip  = self::ip();
		$out = array( 'ip' => Parichaya_Settings::get( 'store_ip' ) ? $ip : '' );
		if ( Parichaya_Settings::get( 'store_location' ) ) {
			$out += self::locate( $ip );
		}
		return $out;
	}

	/**
	 * Status of the database file.
	 *
	 * @return array exists, size, built, updated, error.
	 */
	public static function status() {
		$file = self::db_path();
		$st   = (array) get_option( self::STATUS, array() );
		$out  = array(
			'exists'  => is_readable( $file ),
			'size'    => is_readable( $file ) ? (int) filesize( $file ) : 0,
			'built'   => 0,
			'updated' => isset( $st['updated'] ) ? (int) $st['updated'] : 0,
			'error'   => isset( $st['error'] ) ? (string) $st['error'] : '',
		);
		if ( $out['exists'] ) {
			try {
				$db           = new Parichaya_Mmdb( $file );
				$out['built'] = isset( $db->meta['build_epoch'] ) ? (int) $db->meta['build_epoch'] : 0;
			} catch ( Exception $e ) {
				$out['exists'] = false;
				$out['error']  = __( 'The database file is damaged. Download it again.', 'parichaya' );
			}
		}
		return $out;
	}

	/**
	 * Remember the result of an update.
	 *
	 * @param string $error Error, '' on success.
	 * @return bool Success.
	 */
	private static function result( $error ) {
		$st = (array) get_option( self::STATUS, array() );
		if ( '' === $error ) {
			$st['updated'] = time();
		}
		$st['error'] = $error;
		update_option( self::STATUS, $st, false );
		return '' === $error;
	}

	/**
	 * Download the GeoLite2 City database with the owner's free MaxMind licence key.
	 *
	 * @return bool
	 */
	public static function update_database() {
		$account = trim( (string) Parichaya_Settings::get( 'maxmind_account' ) );
		$key     = trim( (string) Parichaya_Settings::get( 'maxmind_key' ) );
		if ( '' === $account || '' === $key ) {
			return self::result( __( 'Add your MaxMind account ID and licence key first.', 'parichaya' ) );
		}
		$dir = dirname( self::db_path() );
		if ( ! wp_mkdir_p( $dir ) ) {
			return self::result( __( 'Could not create the folder for the database.', 'parichaya' ) );
		}
		foreach ( array(
			'index.php' => "<?php\n// Silence is golden.\n",
			'.htaccess' => "Require all denied\n",
		) as $name => $body ) {
			if ( ! file_exists( $dir . '/' . $name ) ) {
				file_put_contents( $dir . '/' . $name, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small guard files in our uploads folder.
			}
		}
		// MaxMind answers with a redirect to its storage; follow it without sending the key there.
		$res = wp_remote_get(
			self::DB_URL,
			array(
				'timeout'     => 30,
				'redirection' => 0,
				'headers'     => array( 'Authorization' => 'Basic ' . base64_encode( $account . ':' . $key ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP basic authentication.
			)
		);
		if ( is_wp_error( $res ) ) {
			return self::result( $res->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$url  = self::DB_URL;
		if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
			$url = (string) wp_remote_retrieve_header( $res, 'location' );
		} elseif ( 401 === $code || 403 === $code ) {
			return self::result( __( 'MaxMind did not accept the account ID and licence key.', 'parichaya' ) );
		} elseif ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return self::result( sprintf( __( 'MaxMind answered with error %d. Try again later.', 'parichaya' ), $code ) );
		}
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp = wp_tempnam( 'parichaya-geo' );
		if ( 200 === $code ) {
			file_put_contents( $tmp, wp_remote_retrieve_body( $res ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temporary download.
		} else {
			$res = wp_safe_remote_get(
				$url,
				array(
					'timeout'  => 300,
					'stream'   => true,
					'filename' => $tmp,
				)
			);
			if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
				wp_delete_file( $tmp );
				return self::result( is_wp_error( $res ) ? $res->get_error_message() : __( 'The download failed. Try again later.', 'parichaya' ) );
			}
		}
		$new = self::db_path() . '.new';
		$ok  = self::extract( $tmp, $new );
		wp_delete_file( $tmp );
		if ( ! $ok ) {
			wp_delete_file( $new );
			return self::result( __( 'The downloaded file did not contain a GeoLite2 City database.', 'parichaya' ) );
		}
		try {
			$db = new Parichaya_Mmdb( $new );
			unset( $db );
		} catch ( Exception $e ) {
			wp_delete_file( $new );
			return self::result( __( 'The downloaded database could not be read.', 'parichaya' ) );
		}
		if ( ! rename( $new, self::db_path() ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic replace inside our uploads folder.
			wp_delete_file( $new );
			return self::result( __( 'Could not save the database file.', 'parichaya' ) );
		}
		return self::result( '' );
	}

	/**
	 * Take the .mmdb file out of a .tar.gz archive (streamed, so memory stays low).
	 *
	 * @param string $archive Archive path.
	 * @param string $dest    Destination.
	 * @return bool
	 */
	public static function extract( $archive, $dest ) {
		$in = gzopen( $archive, 'rb' );
		if ( ! $in ) {
			return false;
		}
		$found = false;
		while ( ! gzeof( $in ) ) {
			$head = gzread( $in, 512 );
			if ( strlen( $head ) < 512 || "\0" === $head[0] ) {
				break;
			}
			$name = rtrim( substr( $head, 0, 100 ), "\0" );
			$pre  = rtrim( substr( $head, 345, 155 ), "\0" );
			$name = '' !== $pre ? $pre . '/' . $name : $name;
			$size = octdec( trim( substr( $head, 124, 12 ), "\0 " ) );
			$type = $head[156];
			$pad  = ( 512 - $size % 512 ) % 512;
			if ( ( '0' === $type || "\0" === $type ) && '.mmdb' === substr( $name, -5 ) ) {
				$out = fopen( $dest, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streamed binary write.
				if ( ! $out ) {
					break;
				}
				$left = $size;
				while ( $left > 0 && ! gzeof( $in ) ) {
					$chunk = gzread( $in, (int) min( 1048576, $left ) );
					if ( false === $chunk || '' === $chunk ) {
						break;
					}
					fwrite( $out, $chunk ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streamed binary write.
					$left -= strlen( $chunk );
				}
				fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streamed binary write.
				$found = 0 === $left;
				break;
			}
			// Skip this entry.
			$skip = $size + $pad;
			while ( $skip > 0 && ! gzeof( $in ) ) {
				$n     = (int) min( 1048576, $skip );
				$skip -= strlen( gzread( $in, $n ) );
			}
		}
		gzclose( $in );
		return $found;
	}

	/**
	 * "Download now" button.
	 */
	public static function manual_update() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'parichaya' ) );
		}
		check_admin_referer( 'parichaya_geo_update' );
		$ok = self::update_database();
		wp_safe_redirect( add_query_arg( 'parichaya_geo', $ok ? 'ok' : 'fail', admin_url( 'admin.php?page=parichaya-settings' ) ) . '#parichaya-location' );
		exit;
	}
}
