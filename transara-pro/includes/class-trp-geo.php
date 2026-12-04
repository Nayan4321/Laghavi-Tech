<?php
/**
 * Countries and bad bots: blocks visitors from chosen countries (or lets only chosen countries in),
 * for the whole site, the login and admin pages, or form posts only; blocks AI scrapers, SEO crawlers,
 * empty or fake browser names and fake Googlebot/Bingbot visits.
 *
 * The visitor's country comes from Cloudflare's CF-IPCountry header when the request really comes
 * from Cloudflare, otherwise from a local copy of the free DB-IP "IP to Country Lite" database
 * (CC BY 4.0, https://db-ip.com), downloaded once a month and turned into a small sorted binary
 * file that is searched directly on disk (no database query).
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Country blocking and bad bots.
 */
class TRP_Geo {

	const OPTION = 'trp_geo';
	const DB     = 'trp_geo_db';
	const CRON   = 'trp_geo_update';
	const V4     = 'country-v4.bin';
	const V6     = 'country-v6.bin';

	/**
	 * Whether the checks already ran for this request.
	 *
	 * @var bool
	 */
	private static $done = false;

	/**
	 * Country lookups made in this request: ip => code.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		return array_merge(
			array(
				'on'        => 0,
				'mode'      => 'block',
				'countries' => array(),
				'scope'     => 'site',
				'ai'        => 0,
				'seo'       => 0,
				'fake_ua'   => 0,
				'fake_se'   => 1,
				'custom'    => array(),
			),
			is_array( $s ) ? $s : array()
		);
	}

	/*
	 * Bot lists.
	 */

	/**
	 * AI scrapers. Tokens marked robots-only never appear in a user agent; they are only for robots.txt.
	 *
	 * @return array Token => robots-only.
	 */
	public static function ai_bots() {
		return array(
			'GPTBot'               => false,
			'ChatGPT-User'         => false,
			'OAI-SearchBot'        => false,
			'ClaudeBot'            => false,
			'Claude-Web'           => false,
			'anthropic-ai'         => false,
			'CCBot'                => false,
			'Bytespider'           => false,
			'PerplexityBot'        => false,
			'Perplexity-User'      => false,
			'Amazonbot'            => false,
			'meta-externalagent'   => false,
			'meta-externalfetcher' => false,
			'FacebookBot'          => false,
			'cohere-ai'            => false,
			'Diffbot'              => false,
			'ImagesiftBot'         => false,
			'Omgilibot'            => false,
			'Timpibot'             => false,
			'YouBot'               => false,
			'AI2Bot'               => false,
			'PanguBot'             => false,
			'img2dataset'          => false,
			'Google-Extended'      => true,
			'Applebot-Extended'    => true,
		);
	}

	/**
	 * SEO crawlers.
	 *
	 * @return string[]
	 */
	public static function seo_bots() {
		return array( 'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'PetalBot', 'BLEXBot', 'DataForSeoBot', 'serpstatbot', 'Barkrowler' );
	}

	/**
	 * Search engines whose crawlers can be checked by reverse DNS: key => [ user agent token, host name endings ].
	 *
	 * @return array
	 */
	public static function search_engines() {
		return array(
			'google' => array( 'googlebot', array( '.googlebot.com', '.google.com', '.googleusercontent' . '.com' ) ), // Split so it is not mistaken for remote content.
			'bing'   => array( 'bingbot', array( '.search.msn.com' ) ),
			'apple'  => array( 'applebot', array( '.applebot.apple.com' ) ),
			'yandex' => array( 'yandexbot', array( '.yandex.ru', '.yandex.net', '.yandex.com' ) ),
		);
	}

	/**
	 * Cloudflare's address ranges (https://www.cloudflare.com/ips/).
	 *
	 * @return string[]
	 */
	public static function cloudflare_ranges() {
		$ranges = array(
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
		 * Cloudflare address ranges trusted for the CF-IPCountry header.
		 *
		 * @param string[] $ranges Ranges.
		 */
		return (array) apply_filters( 'trp_geo_cloudflare_ranges', $ranges );
	}

	/*
	 * Country lookup.
	 */

	/**
	 * Whether this request reached the server through Cloudflare.
	 *
	 * @return bool
	 */
	public static function via_cloudflare() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return '' !== $remote && class_exists( 'TRP_Firewall' ) && TRP_Firewall::in_list( $remote, self::cloudflare_ranges() );
	}

	/**
	 * The visitor's IP (behind Cloudflare: the address Cloudflare saw).
	 *
	 * @return string
	 */
	public static function visitor_ip() {
		if ( self::via_cloudflare() && isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
		return class_exists( 'TRP_Firewall' ) ? TRP_Firewall::ip() : '';
	}

	/**
	 * Country of an IP address: two-letter ISO code, or '' when unknown (or the lookup is not ready).
	 * For the current visitor behind Cloudflare, Cloudflare's own answer is used.
	 *
	 * @param string|null $ip IP (default: the current visitor).
	 * @return string
	 */
	public static function country( $ip = null ) {
		$visitor = self::visitor_ip();
		$ip      = null === $ip ? $visitor : (string) $ip;
		if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}
		if ( isset( self::$cache[ $ip ] ) ) {
			return self::$cache[ $ip ];
		}
		$cc = '';
		if ( $ip === $visitor && isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) && self::via_cloudflare() ) {
			$cc = strtoupper( substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ), 0, 2 ) );
			$cc = preg_match( '/^[A-Z][A-Z0-9]$/', $cc ) && 'XX' !== $cc ? $cc : '';
		}
		if ( '' === $cc ) {
			$cc = self::lookup( $ip );
		}
		self::$cache[ $ip ] = $cc;
		return $cc;
	}

	/**
	 * Folder of the lookup files.
	 *
	 * @return string
	 */
	public static function dir() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . 'transara-geo';
	}

	/**
	 * Whether the local lookup is ready (the files exist; no database query).
	 *
	 * @return bool
	 */
	public static function ready() {
		$file = self::dir() . '/' . self::V4;
		return is_readable( $file ) && filesize( $file ) >= 6;
	}

	/**
	 * Look an IP up in the local files (binary search with fseek, a few reads per lookup).
	 *
	 * @param string $ip IP.
	 * @return string Country code or ''.
	 */
	public static function lookup( $ip ) {
		$bin = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
		if ( false === $bin ) {
			return '';
		}
		// IPv4 written as IPv6 (::ffff:1.2.3.4).
		if ( 16 === strlen( $bin ) && str_repeat( "\0", 10 ) . "\xff\xff" === substr( $bin, 0, 12 ) ) {
			$bin = substr( $bin, 12 );
		}
		$len  = strlen( $bin );
		$file = self::dir() . '/' . ( 4 === $len ? self::V4 : self::V6 );
		if ( ! self::ready() || ! is_readable( $file ) ) {
			return '';
		}
		$rec  = $len + 2;
		$size = (int) filesize( $file );
		$n    = intdiv( $size, $rec );
		if ( $n < 1 ) {
			return '';
		}
		$fh = fopen( $file, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Direct reads of our own binary file.
		if ( ! $fh ) {
			return '';
		}
		$lo    = 0;
		$hi    = $n - 1;
		$found = '';
		while ( $lo <= $hi ) {
			$mid = ( $lo + $hi ) >> 1;
			fseek( $fh, $mid * $rec );
			$row = fread( $fh, $rec ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- See above.
			if ( ! is_string( $row ) || strlen( $row ) !== $rec ) {
				break;
			}
			if ( strcmp( substr( $row, 0, $len ), $bin ) <= 0 ) {
				$found = substr( $row, $len, 2 );
				$lo    = $mid + 1;
			} else {
				$hi = $mid - 1;
			}
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- See above.
		return preg_match( '/^[A-Z]{2}$/', $found ) && 'ZZ' !== $found ? $found : '';
	}

	/**
	 * Turn a DB-IP country CSV (plain or .gz: "start,end,CC" per line) into the two binary files.
	 * Ranges are packed as start address (4 or 16 bytes, big-endian) + 2-byte country, sorted;
	 * gaps are filled with "--" so the last start below an address always gives its country.
	 *
	 * @param string $csv     CSV file.
	 * @param string $dir     Output folder.
	 * @param int    $min_v4  Fewest IPv4 ranges for the result to count as valid.
	 * @return array|WP_Error [ 'v4' => records, 'v6' => records ].
	 */
	public static function build( $csv, $dir, $min_v4 = 10000 ) {
		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'trp_geo_dir', __( 'The uploads folder cannot be written to.', 'transara-pro' ) );
		}
		self::protect( $dir );
		$in = gzopen( $csv, 'rb' );
		if ( ! $in ) {
			return new WP_Error( 'trp_geo_read', __( 'The downloaded file cannot be read.', 'transara-pro' ) );
		}
		$out   = array(
			4  => fopen( $dir . '/' . self::V4 . '.tmp', 'wb' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming write of a large file.
			16 => fopen( $dir . '/' . self::V6 . '.tmp', 'wb' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- See above.
		);
		$state = array(
			4  => array( 'end' => null, 'cc' => null, 'n' => 0 ),
			16 => array( 'end' => null, 'cc' => null, 'n' => 0 ),
		);
		if ( ! $out[4] || ! $out[16] ) {
			gzclose( $in );
			return new WP_Error( 'trp_geo_write', __( 'The uploads folder cannot be written to.', 'transara-pro' ) );
		}
		$write = static function ( $len, $start, $cc ) use ( &$out, &$state ) {
			if ( $state[ $len ]['cc'] === $cc ) {
				return; // Same country as the range before it: nothing new to store.
			}
			fwrite( $out[ $len ], $start . $cc ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- See above.
			$state[ $len ]['cc'] = $cc;
			++$state[ $len ]['n'];
		};
		while ( ! gzeof( $in ) ) {
			$line = gzgets( $in, 512 );
			if ( false === $line ) {
				break;
			}
			$parts = str_getcsv( trim( $line ) );
			if ( count( $parts ) < 3 ) {
				continue;
			}
			$start = @inet_pton( trim( $parts[0] ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
			$end   = @inet_pton( trim( $parts[1] ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
			if ( false === $start || false === $end || strlen( $start ) !== strlen( $end ) || strcmp( $start, $end ) > 0 ) {
				continue;
			}
			$len = strlen( $start );
			$cc  = strtoupper( trim( $parts[2] ) );
			$cc  = preg_match( '/^[A-Z]{2}$/', $cc ) && 'ZZ' !== $cc ? $cc : '--';
			$prev = $state[ $len ]['end'];
			if ( null !== $prev && strcmp( $start, $prev ) <= 0 ) {
				continue; // Overlapping or out of order: skip.
			}
			$expected = null === $prev ? str_repeat( "\0", $len ) : self::inc( $prev );
			if ( strcmp( $start, $expected ) > 0 ) {
				$write( $len, $expected, '--' );
			}
			$write( $len, $start, $cc );
			$state[ $len ]['end'] = $end;
		}
		gzclose( $in );
		foreach ( array( 4, 16 ) as $len ) {
			$end = $state[ $len ]['end'];
			if ( null !== $end && str_repeat( "\xff", $len ) !== $end ) {
				$write( $len, self::inc( $end ), '--' );
			}
			fclose( $out[ $len ] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- See above.
		}
		if ( $state[4]['n'] < $min_v4 ) {
			wp_delete_file( $dir . '/' . self::V4 . '.tmp' );
			wp_delete_file( $dir . '/' . self::V6 . '.tmp' );
			return new WP_Error( 'trp_geo_short', __( 'The downloaded file does not look like a country database.', 'transara-pro' ) );
		}
		foreach ( array( self::V4, self::V6 ) as $name ) {
			rename( $dir . '/' . $name . '.tmp', $dir . '/' . $name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic swap of our own file.
		}
		self::$cache = array();
		return array(
			'v4' => $state[4]['n'],
			'v6' => $state[16]['n'],
		);
	}

	/**
	 * Next address (binary, big-endian).
	 *
	 * @param string $bin Packed address.
	 * @return string
	 */
	private static function inc( $bin ) {
		for ( $i = strlen( $bin ) - 1; $i >= 0; $i-- ) {
			$byte = ord( $bin[ $i ] );
			if ( $byte < 255 ) {
				$bin[ $i ] = chr( $byte + 1 );
				return $bin;
			}
			$bin[ $i ] = "\0";
		}
		return $bin;
	}

	/**
	 * Keep the folder from being listed or served.
	 *
	 * @param string $dir Folder.
	 */
	private static function protect( $dir ) {
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Tiny guard file.
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Tiny guard file.
		}
	}

	/**
	 * Whether the country database is needed (country rules in use, or another plugin asks for it).
	 *
	 * @return bool
	 */
	public static function needs_db() {
		$s = self::settings();
		/**
		 * Whether to keep the country lookup database (for example for another plugin that uses TRP_Geo::country()).
		 *
		 * @param bool $need Whether it is needed.
		 */
		return (bool) apply_filters( 'trp_geo_need_db', ! empty( $s['on'] ) && ! empty( $s['countries'] ) );
	}

	/**
	 * Download this month's (or last month's) DB-IP file and build the lookup files.
	 *
	 * @return true|WP_Error
	 */
	public static function download() {
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Building the file takes a little while.
		}
		$db          = get_option( self::DB, array() );
		$db          = is_array( $db ) ? $db : array();
		$db['tried'] = time();
		$result      = new WP_Error( 'trp_geo_none', __( 'The country database could not be downloaded.', 'transara-pro' ) );
		foreach ( array( 0, 1 ) as $back ) {
			$month = gmdate( 'Y-m', strtotime( gmdate( 'Y-m-01' ) . ' -' . $back . ' month' ) );
			$tmp   = download_url( 'https://download.db-ip.com/free/dbip-country-lite-' . $month . '.csv.gz', 120 );
			if ( is_wp_error( $tmp ) ) {
				$result = $tmp;
				continue;
			}
			$built = self::build( $tmp, self::dir() );
			wp_delete_file( $tmp );
			if ( is_wp_error( $built ) ) {
				$result = $built;
				continue;
			}
			$db = array(
				'ready' => 1,
				'month' => $month,
				'time'  => time(),
				'tried' => time(),
				'v4'    => $built['v4'],
				'v6'    => $built['v6'],
				'error' => '',
			);
			update_option( self::DB, $db, false );
			return true;
		}
		/* translators: %s: error message. */
		$db['error'] = sprintf( __( 'Download failed (your host may block outside connections): %s', 'transara-pro' ), $result->get_error_message() );
		update_option( self::DB, $db, false );
		return $result;
	}

	/**
	 * Daily cron: refresh the database once it is about a month old; retry failed downloads once a day.
	 */
	public static function cron() {
		if ( ! self::needs_db() ) {
			return;
		}
		$db = get_option( self::DB, array() );
		$db = is_array( $db ) ? $db : array();
		if ( self::ready() && ! empty( $db['time'] ) && time() - (int) $db['time'] < 30 * DAY_IN_SECONDS ) {
			return;
		}
		if ( ! empty( $db['tried'] ) && time() - (int) $db['tried'] < 20 * HOUR_IN_SECONDS && ! empty( $db['error'] ) ) {
			return;
		}
		self::download();
	}

	/*
	 * Checks on each request.
	 */

	/**
	 * Run from TRP_Firewall::early() (after its never-block list).
	 *
	 * @param string $ip Visitor IP.
	 */
	public static function early( $ip ) {
		self::$done = true;
		self::check( $ip );
	}

	/**
	 * When the firewall itself is off, run the checks here (still honouring its never-block list).
	 */
	public static function fallback() {
		if ( self::$done || ! class_exists( 'Transara_Settings' ) || ! class_exists( 'TRP_License' ) || ! TRP_License::is_valid() ) {
			return;
		}
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() ) {
			return;
		}
		$fw = TRP_Firewall::settings();
		if ( ! empty( $fw['on'] ) ) {
			return; // The firewall ran trp_firewall_early already (and this request passed or was allowed).
		}
		$ip = TRP_Firewall::ip();
		if ( '' === $ip || TRP_Firewall::in_list( $ip, $fw['allow'] ) ) {
			return;
		}
		self::$done = true;
		self::check( $ip );
	}

	/**
	 * Whether a logged-in administrator sent this request (read from the login cookie, without setting up the user).
	 *
	 * @return bool
	 */
	private static function is_admin_user() {
		$id = wp_validate_auth_cookie( '', 'logged_in' );
		return $id && user_can( (int) $id, 'manage_options' );
	}

	/**
	 * Request path.
	 *
	 * @return string
	 */
	private static function path() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return strtolower( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
	}

	/**
	 * Whether this is a login, admin or XML-RPC request.
	 *
	 * @return bool
	 */
	public static function is_login_request() {
		global $pagenow;
		$path  = self::path();
		$login = 'wp-login.php' === $pagenow || '/wp-login.php' === substr( $path, -13 ) || '/xmlrpc.php' === substr( $path, -11 );
		if ( ! $login && false !== strpos( $path, '/wp-admin' ) ) {
			$login = false === strpos( $path, 'admin-ajax.php' ) && false === strpos( $path, 'admin-post.php' );
		}
		/**
		 * Whether the request is for the login or admin pages (for a moved login page, say yes here).
		 *
		 * @param bool $login Whether it is.
		 */
		return (bool) apply_filters( 'trp_geo_is_login_request', $login );
	}

	/**
	 * Whether this is a form post from the front end (any POST outside the admin pages).
	 *
	 * @return bool
	 */
	public static function is_form_post() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'POST' !== $method ) {
			return false;
		}
		$path = self::path();
		if ( false !== strpos( $path, 'wp-cron.php' ) ) {
			return false;
		}
		if ( false !== strpos( $path, '/wp-admin' ) ) {
			return false !== strpos( $path, 'admin-ajax.php' ) || false !== strpos( $path, 'admin-post.php' );
		}
		return true;
	}

	/**
	 * Search engine named in a user agent.
	 *
	 * @param string $ua Lower-case user agent.
	 * @return string Engine key or ''.
	 */
	private static function claimed_engine( $ua ) {
		foreach ( self::search_engines() as $key => $engine ) {
			if ( false !== strpos( $ua, $engine[0] ) ) {
				return $key;
			}
		}
		return '';
	}

	/**
	 * Whether an IP really belongs to a search engine: reverse DNS name ends with the engine's domain and
	 * that name points back to the same IP. The answer is kept for a day per IP.
	 *
	 * @param string $ip     IP.
	 * @param string $engine Engine key.
	 * @return bool
	 */
	public static function verified_engine( $ip, $engine ) {
		$engines = self::search_engines();
		if ( ! isset( $engines[ $engine ] ) ) {
			return false;
		}
		$key  = 'trp_geo_dns_' . md5( $ip );
		$host = get_transient( $key );
		if ( false === $host ) {
			$host = self::reverse_forward( $ip );
			set_transient( $key, '' === $host ? '-' : $host, DAY_IN_SECONDS );
		}
		$host = '.' . strtolower( (string) $host );
		foreach ( $engines[ $engine ][1] as $end ) {
			if ( substr( $host, -strlen( $end ) ) === $end ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Host name of an IP when reverse and forward DNS agree, else ''.
	 *
	 * @param string $ip IP.
	 * @return string
	 */
	private static function reverse_forward( $ip ) {
		$host = gethostbyaddr( $ip );
		if ( ! is_string( $host ) || '' === $host || $host === $ip ) {
			return '';
		}
		$host = rtrim( strtolower( $host ), '.' );
		if ( false !== strpos( $ip, ':' ) ) {
			$records = dns_get_record( $host, DNS_AAAA );
			foreach ( is_array( $records ) ? $records : array() as $r ) {
				if ( isset( $r['ipv6'] ) && inet_pton( $r['ipv6'] ) === inet_pton( $ip ) ) {
					return $host;
				}
			}
			return '';
		}
		$ips = gethostbynamel( $host );
		return is_array( $ips ) && in_array( $ip, $ips, true ) ? $host : '';
	}

	/**
	 * Whether a user agent contains one of the tokens.
	 *
	 * @param string   $ua     Lower-case user agent.
	 * @param string[] $tokens Tokens.
	 * @return string The token found or ''.
	 */
	private static function has_token( $ua, $tokens ) {
		foreach ( $tokens as $token ) {
			$token = strtolower( trim( (string) $token ) );
			if ( '' !== $token && false !== strpos( $ua, $token ) ) {
				return $token;
			}
		}
		return '';
	}

	/**
	 * Empty or fake browser names: nothing at all, a bare "Mozilla/5.0", ancient Internet Explorer,
	 * or script tools that don't say who they are.
	 *
	 * @param string $ua Lower-case user agent.
	 * @return bool
	 */
	public static function fake_ua( $ua ) {
		$ua = trim( $ua );
		if ( strlen( $ua ) < 8 || preg_match( '#^mozilla/[45]\.0$|msie [2-6]\.#', $ua ) ) {
			return true;
		}
		// Script tools. The REST API and WooCommerce callbacks are left alone: payment services and apps use such tools.
		$path = self::path();
		if ( false !== strpos( $path, '/wp-json/' ) || isset( $_GET['wc-api'] ) || isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks the presence of a parameter.
			return false;
		}
		return (bool) preg_match( '#^(python-requests|python-urllib|go-http-client|libwww-perl|curl/|wget/|scrapy|java/|okhttp|aiohttp|node-fetch|httpclient|php/)#', $ua );
	}

	/**
	 * The checks.
	 *
	 * @param string $ip Visitor IP.
	 */
	public static function check( $ip ) {
		if ( defined( 'TRP_NO_GEO' ) && TRP_NO_GEO ) {
			return;
		}
		$s = self::settings();
		if ( empty( $s['on'] ) || self::is_admin_user() ) {
			return;
		}
		$ua_raw = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$ua     = strtolower( $ua_raw );
		$detail = substr( $ua_raw, 0, 120 );
		$robots = '/robots.txt' === self::path();
		$ip     = self::visitor_ip() ? self::visitor_ip() : $ip;
		$public = (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );

		// Bad bots (robots.txt stays readable so they can see they are not welcome).
		if ( ! $robots ) {
			if ( $s['custom'] && '' !== self::has_token( $ua, $s['custom'] ) ) {
				TRP_Firewall::block( 'custom_bot', $detail );
			}
			if ( ! empty( $s['ai'] ) && '' !== self::has_token( $ua, array_keys( array_filter( self::ai_bots(), array( __CLASS__, 'not_robots_only' ) ) ) ) ) {
				TRP_Firewall::block( 'ai_bot', $detail );
			}
			if ( ! empty( $s['seo'] ) && '' !== self::has_token( $ua, self::seo_bots() ) ) {
				TRP_Firewall::block( 'seo_bot', $detail );
			}
			if ( ! empty( $s['fake_ua'] ) && self::fake_ua( $ua ) ) {
				TRP_Firewall::block( 'fake_ua', '' === $detail ? '(empty)' : $detail );
			}
		}

		// Fake Googlebot / Bingbot. Skipped for private addresses (a proxy in front of the site hides the real one).
		$engine = self::claimed_engine( $ua );
		if ( ! empty( $s['fake_se'] ) && $public && in_array( $engine, array( 'google', 'bing' ), true ) && ! self::verified_engine( $ip, $engine ) ) {
			TRP_Firewall::block( 'fake_search_bot', $detail );
		}

		// Countries.
		if ( empty( $s['countries'] ) ) {
			return;
		}
		$scope = $s['scope'];
		if ( ( 'login' === $scope && ! self::is_login_request() ) || ( 'forms' === $scope && ! self::is_form_post() ) ) {
			return;
		}
		$cc = self::country( $ip );
		if ( '' === $cc ) {
			return; // Unknown (or lookup not ready): never block.
		}
		$listed = in_array( $cc, $s['countries'], true );
		if ( ( 'allow' === $s['mode'] ) === $listed ) {
			return;
		}
		if ( 'site' === $scope && '' !== $engine && $public && self::verified_engine( $ip, $engine ) ) {
			return; // Real search engine crawlers may index the site from anywhere.
		}
		TRP_Firewall::block( 'country', $cc );
	}

	/**
	 * Filter callback: tokens that appear in user agents.
	 *
	 * @param bool $robots_only Robots-only flag.
	 * @return bool
	 */
	public static function not_robots_only( $robots_only ) {
		return ! $robots_only;
	}

	/**
	 * Rule names for the firewall log.
	 *
	 * @param array $labels Labels.
	 * @return array
	 */
	public static function labels( $labels ) {
		$labels['country']         = __( 'Country', 'transara-pro' );
		$labels['ai_bot']          = __( 'AI scraper', 'transara-pro' );
		$labels['seo_bot']         = __( 'SEO crawler', 'transara-pro' );
		$labels['fake_ua']         = __( 'Empty or fake browser name', 'transara-pro' );
		$labels['custom_bot']      = __( 'Bot on your list', 'transara-pro' );
		$labels['fake_search_bot'] = __( 'Fake Googlebot or Bingbot', 'transara-pro' );
		return $labels;
	}

	/**
	 * Disallow lines in robots.txt for the bots being blocked.
	 *
	 * @param string $output Robots.txt.
	 * @param bool   $public Whether the site may be indexed.
	 * @return string
	 */
	public static function robots( $output, $public ) {
		$s = self::settings();
		if ( empty( $s['on'] ) || ! $public ) {
			return $output;
		}
		$agents = array();
		if ( ! empty( $s['ai'] ) ) {
			$agents = array_merge( $agents, array_keys( self::ai_bots() ) );
		}
		if ( ! empty( $s['seo'] ) ) {
			$agents = array_merge( $agents, self::seo_bots() );
		}
		foreach ( $s['custom'] as $token ) {
			if ( preg_match( '/^[A-Za-z0-9._-]+$/', $token ) ) {
				$agents[] = $token;
			}
		}
		$agents = array_unique( $agents );
		if ( ! $agents ) {
			return $output;
		}
		$output = rtrim( (string) $output ) . "\n\n# Transara Pro: bots not welcome on this site\n";
		foreach ( $agents as $agent ) {
			$output .= 'User-agent: ' . $agent . "\n";
		}
		return $output . "Disallow: /\n";
	}

	/*
	 * Setup and admin.
	 */

	/**
	 * Hook up (runs on plugins_loaded, priority 20, with a valid license).
	 */
	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'robots' ), 20, 2 );
		add_action( self::CRON, array( __CLASS__, 'cron' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'trp_firewall_page_after', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_trp_geo', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_trp_geo_download', array( __CLASS__, 'download_now' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Keep the daily check scheduled while the database is needed.
	 */
	public static function schedule() {
		$next = wp_next_scheduled( self::CRON );
		if ( self::needs_db() && ! $next ) {
			wp_schedule_event( time() + 60, 'daily', self::CRON );
		} elseif ( ! self::needs_db() && $next ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/**
	 * Plugin deactivated.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/**
	 * Plugin deleted.
	 */
	public static function uninstall() {
		global $wpdb;
		wp_clear_scheduled_hook( self::CRON );
		delete_option( self::OPTION );
		delete_option( self::DB );
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing our own transients by prefix.
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_trp_geo_dns_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_trp_geo_dns_' ) . '%'
			)
		);
		$dir = self::dir();
		foreach ( array( self::V4, self::V6, self::V4 . '.tmp', self::V6 . '.tmp', 'index.php', '.htaccess' ) as $name ) {
			if ( file_exists( $dir . '/' . $name ) ) {
				wp_delete_file( $dir . '/' . $name );
			}
		}
		if ( is_dir( $dir ) ) {
			rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Our own, now empty, folder.
		}
	}

	/**
	 * Script and styles for the country picker on the Firewall screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'transara-firewall' ) ) {
			return;
		}
		wp_enqueue_script( 'trp-geo-admin', TRP_URL . 'assets/js/geo-admin.js', array(), TRP_VERSION, true );
		wp_add_inline_style(
			'transara-admin',
			'.trp-geo-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:2px 12px;max-height:320px;overflow:auto;border:1px solid #dcdcde;padding:8px;background:#fff;margin-top:6px}.trp-geo-grid label{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.trp-geo-grid label[hidden]{display:none}.trp-geo-warn{color:#b32d2e;font-weight:600}'
		);
	}

	/**
	 * Save.
	 */
	public static function save() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_geo' );
		$in        = isset( $_POST['geo'] ) && is_array( $_POST['geo'] ) ? wp_unslash( $_POST['geo'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value cleaned below.
		$all       = self::countries();
		$countries = array();
		foreach ( isset( $in['countries'] ) ? (array) $in['countries'] : array() as $cc ) {
			$cc = strtoupper( sanitize_key( $cc ) );
			if ( isset( $all[ $cc ] ) ) {
				$countries[] = $cc;
			}
		}
		$custom = array();
		foreach ( preg_split( '/[\r\n]+/', isset( $in['custom'] ) ? (string) $in['custom'] : '' ) as $token ) {
			$token = trim( sanitize_text_field( $token ) );
			if ( strlen( $token ) >= 3 ) {
				$custom[] = substr( $token, 0, 80 );
			}
		}
		$mode  = isset( $in['mode'] ) && 'allow' === $in['mode'] ? 'allow' : 'block';
		$scope = isset( $in['scope'] ) && in_array( $in['scope'], array( 'site', 'login', 'forms' ), true ) ? $in['scope'] : 'site';
		$s     = array(
			'on'        => empty( $in['on'] ) ? 0 : 1,
			'mode'      => $mode,
			'countries' => array_values( array_unique( $countries ) ),
			'scope'     => $scope,
			'ai'        => empty( $in['ai'] ) ? 0 : 1,
			'seo'       => empty( $in['seo'] ) ? 0 : 1,
			'fake_ua'   => empty( $in['fake_ua'] ) ? 0 : 1,
			'fake_se'   => empty( $in['fake_se'] ) ? 0 : 1,
			'custom'    => array_values( array_unique( array_slice( $custom, 0, 100 ) ) ),
		);
		update_option( self::OPTION, $s );
		if ( 'allow' === $mode && $s['on'] && ! $s['countries'] ) {
			Transara_Admin::flash( __( 'No countries are ticked, so country rules do nothing yet.', 'transara-pro' ), 'warning' );
		}
		$mine = self::country();
		if ( $s['on'] && '' !== $mine && $s['countries'] && ( 'allow' === $mode ) !== in_array( $mine, $s['countries'], true ) ) {
			Transara_Admin::flash( __( 'Careful: your own country is blocked by these rules. While you are logged in as an administrator you are never blocked, but you may not be able to log in again from here.', 'transara-pro' ), 'warning' );
		}
		if ( self::needs_db() && ! self::ready() ) {
			wp_schedule_single_event( time(), self::CRON );
		}
		Transara_Admin::flash( __( 'Countries and bots saved.', 'transara-pro' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=transara-firewall#trp-geo' ) );
		exit;
	}

	/**
	 * "Download now" button.
	 */
	public static function download_now() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_geo_download' );
		$result = self::download();
		if ( is_wp_error( $result ) ) {
			/* translators: %s: error message. */
			Transara_Admin::flash( sprintf( __( 'The country database could not be downloaded: %s', 'transara-pro' ), $result->get_error_message() ), 'error' );
		} else {
			Transara_Admin::flash( __( 'The country database is ready.', 'transara-pro' ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=transara-firewall#trp-geo' ) );
		exit;
	}

	/**
	 * Card on the Firewall screen.
	 */
	public static function render() {
		$s     = self::settings();
		$db    = get_option( self::DB, array() );
		$db    = is_array( $db ) ? $db : array();
		$all   = self::countries();
		$ip    = self::visitor_ip();
		asort( $all, SORT_NATURAL | SORT_FLAG_CASE );
		$mine  = self::country();
		$cf    = self::via_cloudflare();
		$ready = self::ready();
		$check = static function ( $key, $label, $desc = '' ) use ( $s ) {
			echo '<tr><th scope="row"></th><td><input type="hidden" name="geo[' . esc_attr( $key ) . ']" value="0" /><label class="transara-switch"><input type="checkbox" name="geo[' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $s[ $key ] ), true, false ) . ' /><span class="transara-switch__ui" aria-hidden="true"></span> ' . esc_html( $label ) . '</label>' . ( '' !== $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>';
		};

		echo '<form method="post" id="trp-geo" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_geo" />';
		wp_nonce_field( 'trp_geo' );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Countries and bad bots', 'transara-pro' ) . '</h2><p class="transara-card__lead">' . esc_html__( 'Keep out visitors from countries you never sell to, AI scrapers, SEO crawlers and fake search engine bots. Logged-in administrators, addresses on the "Never block" list and real Google and Bing crawlers are never blocked by country. Pages served from the page cache are not checked.', 'transara-pro' ) . '</p>';

		// Lookup status.
		echo '<p>';
		if ( $cf ) {
			echo esc_html__( 'Your site is behind Cloudflare: the country Cloudflare reports is used.', 'transara-pro' ) . ' ';
		}
		if ( $ready && empty( $db['month'] ) ) {
			echo esc_html__( 'Country lookup is ready.', 'transara-pro' );
		} elseif ( $ready ) {
			/* translators: 1: month (2026-12), 2: date. */
			echo esc_html( sprintf( __( 'Country lookup is ready (database of %1$s, updated %2$s).', 'transara-pro' ), isset( $db['month'] ) ? $db['month'] : '', wp_date( get_option( 'date_format' ), isset( $db['time'] ) ? (int) $db['time'] : time() ) ) );
		} else {
			echo '<strong>' . esc_html__( 'Country lookup not ready.', 'transara-pro' ) . '</strong> ';
			echo esc_html__( 'Country rules do nothing until the database is downloaded (a few MB, once a month).', 'transara-pro' );
			if ( ! empty( $db['error'] ) ) {
				/* translators: %s: error message. */
				echo ' ' . esc_html( sprintf( __( 'Last try: %s', 'transara-pro' ), $db['error'] ) );
			}
		}
		echo ' ' . wp_kses_post( Transara_Admin::action_button( 'trp_geo_download', $ready ? __( 'Update now', 'transara-pro' ) : __( 'Download now', 'transara-pro' ), 'secondary' ) ) . '</p>';

		echo '<table class="form-table" role="presentation">';
		$check( 'on', __( 'Turn on country and bot rules', 'transara-pro' ) );

		echo '<tr><th scope="row"><label for="trp-geo-mode">' . esc_html__( 'Countries', 'transara-pro' ) . '</label></th><td><select id="trp-geo-mode" name="geo[mode]">';
		echo '<option value="block"' . selected( $s['mode'], 'block', false ) . '>' . esc_html__( 'Block the ticked countries', 'transara-pro' ) . '</option>';
		echo '<option value="allow"' . selected( $s['mode'], 'allow', false ) . '>' . esc_html__( 'Allow only the ticked countries', 'transara-pro' ) . '</option></select> ';
		echo '<select id="trp-geo-scope" name="geo[scope]" aria-label="' . esc_attr__( 'Where', 'transara-pro' ) . '">';
		echo '<option value="site"' . selected( $s['scope'], 'site', false ) . '>' . esc_html__( 'on the whole site', 'transara-pro' ) . '</option>';
		echo '<option value="login"' . selected( $s['scope'], 'login', false ) . '>' . esc_html__( 'on the login and admin pages only', 'transara-pro' ) . '</option>';
		echo '<option value="forms"' . selected( $s['scope'], 'forms', false ) . '>' . esc_html__( 'for form posts only (contact, comments, checkout, login)', 'transara-pro' ) . '</option></select>';

		echo '<p><input type="search" id="trp-geo-search" class="regular-text" placeholder="' . esc_attr__( 'Search countries', 'transara-pro' ) . '" /> <span id="trp-geo-count" aria-live="polite"></span> <button type="button" class="button-link" id="trp-geo-none">' . esc_html__( 'Untick all', 'transara-pro' ) . '</button></p>';
		echo '<div class="trp-geo-grid" id="trp-geo-grid" data-mine="' . esc_attr( $mine ) . '">';
		foreach ( $all as $cc => $name ) {
			echo '<label data-name="' . esc_attr( strtolower( $name . ' ' . $cc ) ) . '"><input type="checkbox" name="geo[countries][]" value="' . esc_attr( $cc ) . '"' . checked( in_array( $cc, $s['countries'], true ), true, false ) . ' /> ' . esc_html( $name ) . ' <span class="description">' . esc_html( $cc ) . '</span></label>';
		}
		echo '</div>';
		if ( '' !== $mine ) {
			/* translators: 1: IP address, 2: country name. */
			echo '<p class="description">' . esc_html( sprintf( __( 'Your address %1$s is in %2$s.', 'transara-pro' ), $ip, isset( $all[ $mine ] ) ? $all[ $mine ] : $mine ) ) . '</p>';
		} else {
			/* translators: %s: IP address. */
			echo '<p class="description">' . esc_html( sprintf( __( 'The country of your address %s is not known.', 'transara-pro' ), $ip ) ) . '</p>';
		}
		echo '<p class="trp-geo-warn" id="trp-geo-warn" hidden>' . esc_html__( 'Your own country would be blocked. You stay in while logged in as an administrator, but you may not be able to log in again from here. Add your address to "Never block" above first.', 'transara-pro' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'Visitors whose country is not known are never blocked. If you lock yourself out, add define( \'TRP_NO_GEO\', true ); to wp-config.php.', 'transara-pro' ) . '</p></td></tr>';

		$check( 'ai', __( 'Block AI scrapers', 'transara-pro' ), __( 'GPTBot, ClaudeBot, CCBot, Bytespider, PerplexityBot, Amazonbot, Meta and others that copy your content to train AI. Google-Extended and Applebot-Extended are asked to stay away in robots.txt.', 'transara-pro' ) );
		$check( 'seo', __( 'Block SEO crawlers', 'transara-pro' ), __( 'AhrefsBot, SemrushBot, MJ12bot, DotBot, PetalBot, BLEXBot, DataForSeoBot and similar. They use your server for other people\'s reports. Leave off if you use these tools for your own site.', 'transara-pro' ) );
		$check( 'fake_ua', __( 'Block empty or fake browser names', 'transara-pro' ), __( 'Visits with no browser name, a bare "Mozilla/5.0", very old Internet Explorer, or script tools such as python-requests, curl and Go-http-client. The REST API and WooCommerce callbacks are left alone. Leave off if an app or service of yours stops working.', 'transara-pro' ) );
		$check( 'fake_se', __( 'Block fake Googlebot and Bingbot', 'transara-pro' ), __( 'Visits that say they are Googlebot or Bingbot are checked with the search engine\'s DNS (once a day per address); impostors are blocked.', 'transara-pro' ) );
		echo '<tr><th scope="row"><label for="trp-geo-custom">' . esc_html__( 'Also block these bots', 'transara-pro' ) . '</label></th><td><textarea class="large-text code" rows="3" id="trp-geo-custom" name="geo[custom]">' . esc_textarea( implode( "\n", $s['custom'] ) ) . '</textarea><p class="description">' . esc_html__( 'Part of the browser name, one per line (for example: BadBot). Matching is not case-sensitive. Single words are also added to robots.txt.', 'transara-pro' ) . '</p></td></tr>';
		echo '</table>';
		echo '<p class="description">' . wp_kses(
			sprintf(
				/* translators: %s: link to DB-IP. */
				__( 'IP to country data: %s, licensed under CC BY 4.0.', 'transara-pro' ),
				'<a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a>'
			),
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		) . '</p>';
		echo '<div class="transara-savebar">';
		submit_button( __( 'Save countries and bots', 'transara-pro' ), 'primary', 'submit', false );
		echo '</div></section></form>';
	}

	/**
	 * Countries (ISO 3166-1 alpha-2), plus Cloudflare's Tor code.
	 *
	 * @return array Code => name.
	 */
	public static function countries() {
		return array(
			'AD' => 'Andorra',
			'AE' => 'United Arab Emirates',
			'AF' => 'Afghanistan',
			'AG' => 'Antigua and Barbuda',
			'AI' => 'Anguilla',
			'AL' => 'Albania',
			'AM' => 'Armenia',
			'AO' => 'Angola',
			'AQ' => 'Antarctica',
			'AR' => 'Argentina',
			'AS' => 'American Samoa',
			'AT' => 'Austria',
			'AU' => 'Australia',
			'AW' => 'Aruba',
			'AX' => 'Åland Islands',
			'AZ' => 'Azerbaijan',
			'BA' => 'Bosnia and Herzegovina',
			'BB' => 'Barbados',
			'BD' => 'Bangladesh',
			'BE' => 'Belgium',
			'BF' => 'Burkina Faso',
			'BG' => 'Bulgaria',
			'BH' => 'Bahrain',
			'BI' => 'Burundi',
			'BJ' => 'Benin',
			'BL' => 'St. Barthélemy',
			'BM' => 'Bermuda',
			'BN' => 'Brunei',
			'BO' => 'Bolivia',
			'BQ' => 'Caribbean Netherlands',
			'BR' => 'Brazil',
			'BS' => 'Bahamas',
			'BT' => 'Bhutan',
			'BV' => 'Bouvet Island',
			'BW' => 'Botswana',
			'BY' => 'Belarus',
			'BZ' => 'Belize',
			'CA' => 'Canada',
			'CC' => 'Cocos (Keeling) Islands',
			'CD' => 'Congo - Kinshasa',
			'CF' => 'Central African Republic',
			'CG' => 'Congo - Brazzaville',
			'CH' => 'Switzerland',
			'CI' => 'Côte d’Ivoire',
			'CK' => 'Cook Islands',
			'CL' => 'Chile',
			'CM' => 'Cameroon',
			'CN' => 'China',
			'CO' => 'Colombia',
			'CR' => 'Costa Rica',
			'CU' => 'Cuba',
			'CV' => 'Cape Verde',
			'CW' => 'Curaçao',
			'CX' => 'Christmas Island',
			'CY' => 'Cyprus',
			'CZ' => 'Czechia',
			'DE' => 'Germany',
			'DJ' => 'Djibouti',
			'DK' => 'Denmark',
			'DM' => 'Dominica',
			'DO' => 'Dominican Republic',
			'DZ' => 'Algeria',
			'EC' => 'Ecuador',
			'EE' => 'Estonia',
			'EG' => 'Egypt',
			'EH' => 'Western Sahara',
			'ER' => 'Eritrea',
			'ES' => 'Spain',
			'ET' => 'Ethiopia',
			'FI' => 'Finland',
			'FJ' => 'Fiji',
			'FK' => 'Falkland Islands',
			'FM' => 'Micronesia',
			'FO' => 'Faroe Islands',
			'FR' => 'France',
			'GA' => 'Gabon',
			'GB' => 'United Kingdom',
			'GD' => 'Grenada',
			'GE' => 'Georgia',
			'GF' => 'French Guiana',
			'GG' => 'Guernsey',
			'GH' => 'Ghana',
			'GI' => 'Gibraltar',
			'GL' => 'Greenland',
			'GM' => 'Gambia',
			'GN' => 'Guinea',
			'GP' => 'Guadeloupe',
			'GQ' => 'Equatorial Guinea',
			'GR' => 'Greece',
			'GS' => 'South Georgia and South Sandwich Islands',
			'GT' => 'Guatemala',
			'GU' => 'Guam',
			'GW' => 'Guinea-Bissau',
			'GY' => 'Guyana',
			'HK' => 'Hong Kong SAR China',
			'HM' => 'Heard and McDonald Islands',
			'HN' => 'Honduras',
			'HR' => 'Croatia',
			'HT' => 'Haiti',
			'HU' => 'Hungary',
			'ID' => 'Indonesia',
			'IE' => 'Ireland',
			'IL' => 'Israel',
			'IM' => 'Isle of Man',
			'IN' => 'India',
			'IO' => 'British Indian Ocean Territory',
			'IQ' => 'Iraq',
			'IR' => 'Iran',
			'IS' => 'Iceland',
			'IT' => 'Italy',
			'JE' => 'Jersey',
			'JM' => 'Jamaica',
			'JO' => 'Jordan',
			'JP' => 'Japan',
			'KE' => 'Kenya',
			'KG' => 'Kyrgyzstan',
			'KH' => 'Cambodia',
			'KI' => 'Kiribati',
			'KM' => 'Comoros',
			'KN' => 'St. Kitts and Nevis',
			'KP' => 'North Korea',
			'KR' => 'South Korea',
			'KW' => 'Kuwait',
			'KY' => 'Cayman Islands',
			'KZ' => 'Kazakhstan',
			'LA' => 'Laos',
			'LB' => 'Lebanon',
			'LC' => 'St. Lucia',
			'LI' => 'Liechtenstein',
			'LK' => 'Sri Lanka',
			'LR' => 'Liberia',
			'LS' => 'Lesotho',
			'LT' => 'Lithuania',
			'LU' => 'Luxembourg',
			'LV' => 'Latvia',
			'LY' => 'Libya',
			'MA' => 'Morocco',
			'MC' => 'Monaco',
			'MD' => 'Moldova',
			'ME' => 'Montenegro',
			'MF' => 'St. Martin',
			'MG' => 'Madagascar',
			'MH' => 'Marshall Islands',
			'MK' => 'North Macedonia',
			'ML' => 'Mali',
			'MM' => 'Myanmar (Burma)',
			'MN' => 'Mongolia',
			'MO' => 'Macao SAR China',
			'MP' => 'Northern Mariana Islands',
			'MQ' => 'Martinique',
			'MR' => 'Mauritania',
			'MS' => 'Montserrat',
			'MT' => 'Malta',
			'MU' => 'Mauritius',
			'MV' => 'Maldives',
			'MW' => 'Malawi',
			'MX' => 'Mexico',
			'MY' => 'Malaysia',
			'MZ' => 'Mozambique',
			'NA' => 'Namibia',
			'NC' => 'New Caledonia',
			'NE' => 'Niger',
			'NF' => 'Norfolk Island',
			'NG' => 'Nigeria',
			'NI' => 'Nicaragua',
			'NL' => 'Netherlands',
			'NO' => 'Norway',
			'NP' => 'Nepal',
			'NR' => 'Nauru',
			'NU' => 'Niue',
			'NZ' => 'New Zealand',
			'OM' => 'Oman',
			'PA' => 'Panama',
			'PE' => 'Peru',
			'PF' => 'French Polynesia',
			'PG' => 'Papua New Guinea',
			'PH' => 'Philippines',
			'PK' => 'Pakistan',
			'PL' => 'Poland',
			'PM' => 'St. Pierre and Miquelon',
			'PN' => 'Pitcairn Islands',
			'PR' => 'Puerto Rico',
			'PS' => 'Palestinian Territories',
			'PT' => 'Portugal',
			'PW' => 'Palau',
			'PY' => 'Paraguay',
			'QA' => 'Qatar',
			'RE' => 'Réunion',
			'RO' => 'Romania',
			'RS' => 'Serbia',
			'RU' => 'Russia',
			'RW' => 'Rwanda',
			'SA' => 'Saudi Arabia',
			'SB' => 'Solomon Islands',
			'SC' => 'Seychelles',
			'SD' => 'Sudan',
			'SE' => 'Sweden',
			'SG' => 'Singapore',
			'SH' => 'St. Helena',
			'SI' => 'Slovenia',
			'SJ' => 'Svalbard and Jan Mayen',
			'SK' => 'Slovakia',
			'SL' => 'Sierra Leone',
			'SM' => 'San Marino',
			'SN' => 'Senegal',
			'SO' => 'Somalia',
			'SR' => 'Suriname',
			'SS' => 'South Sudan',
			'ST' => 'São Tomé and Príncipe',
			'SV' => 'El Salvador',
			'SX' => 'Sint Maarten',
			'SY' => 'Syria',
			'SZ' => 'Eswatini',
			'TC' => 'Turks and Caicos Islands',
			'TD' => 'Chad',
			'TF' => 'French Southern Territories',
			'TG' => 'Togo',
			'TH' => 'Thailand',
			'TJ' => 'Tajikistan',
			'TK' => 'Tokelau',
			'TL' => 'Timor-Leste',
			'TM' => 'Turkmenistan',
			'TN' => 'Tunisia',
			'TO' => 'Tonga',
			'TR' => 'Türkiye',
			'TT' => 'Trinidad and Tobago',
			'TV' => 'Tuvalu',
			'TW' => 'Taiwan',
			'TZ' => 'Tanzania',
			'UA' => 'Ukraine',
			'UG' => 'Uganda',
			'UM' => 'U.S. Outlying Islands',
			'US' => 'United States',
			'UY' => 'Uruguay',
			'UZ' => 'Uzbekistan',
			'VA' => 'Vatican City',
			'VC' => 'St. Vincent and Grenadines',
			'VE' => 'Venezuela',
			'VG' => 'British Virgin Islands',
			'VI' => 'U.S. Virgin Islands',
			'VN' => 'Vietnam',
			'VU' => 'Vanuatu',
			'WF' => 'Wallis and Futuna',
			'WS' => 'Samoa',
			'XK' => 'Kosovo',
			'YE' => 'Yemen',
			'YT' => 'Mayotte',
			'ZA' => 'South Africa',
			'ZM' => 'Zambia',
			'ZW' => 'Zimbabwe',
			'T1' => 'Tor network (only behind Cloudflare)',
		);
	}
}

add_action( 'trp_firewall_early', array( 'TRP_Geo', 'early' ) );
add_action( 'plugins_loaded', array( 'TRP_Geo', 'fallback' ), 2 );
add_filter( 'trp_firewall_labels', array( 'TRP_Geo', 'labels' ) );
